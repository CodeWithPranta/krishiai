<?php

namespace App\Http\Controllers;

use App\Ai\Agents\CropDoctorAgent;
use App\ChatInputType;
use App\ChatSender;
use App\Http\Requests\SendChatMessageRequest;
use App\Http\Resources\ChatMessageResource;
use App\Http\Resources\ChatSessionResource;
use App\Media;
use App\Models\AiResponseCache;
use App\Models\ChatMessage;
use App\Models\ChatSession;
use App\Models\Medicine;
use App\Models\User;
use App\PreferredLanguage;
use App\Support\CropDoctorDisclaimer;
use App\Support\CropDoctorScope;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Laravel\Ai\Files\Image;
use Laravel\Ai\Messages\Message;

class ChatController extends Controller
{
    /**
     * Send a text and/or photo question to the AI crop doctor.
     */
    public function send(SendChatMessageRequest $request): JsonResponse
    {
        $validated = $request->validated();
        /** @var User|null $user */
        $user = $request->user('sanctum');
        $language = PreferredLanguage::tryFrom($validated['language'] ?? 'bn') ?? PreferredLanguage::Bn;
        $text = filled($validated['message_text'] ?? null)
            ? trim($validated['message_text'])
            : null;
        $image = $request->file('image');
        $scope = new CropDoctorScope;

        $session = $this->resolveSession($validated, $user, $language, $text, $image !== null);

        $history = $this->conversationHistory($session);

        $session->messages()->create([
            'sender' => ChatSender::User,
            'message_text' => $text,
            'image_path' => $image ? Media::store($image, 'chat/'.$session->id) : null,
            'input_type' => $image ? ChatInputType::Image : ChatInputType::Text,
        ]);

        if ($image === null && $scope->isOffTopic($text)) {
            return $this->storeAiMessage(
                $session,
                $scope->refusal($language),
                $language,
                collect(),
                false,
                CropDoctorDisclaimer::for($language),
                cached: false,
            );
        }

        $normalized = $text !== null ? $this->normalizeQuestion($text) : null;
        $canUseCache = $normalized !== null
            && $image === null
            && $scope->shouldUseCache($normalized);

        if ($canUseCache) {
            $cache = $this->findCachedResponse($normalized, $language);

            if ($cache !== null) {
                $cache->increment('hit_count');
                $cachedMedicines = $scope->filterRecommendations(
                    $this->loadMedicines($cache->medicine_ids ?? []),
                    $normalized,
                    false,
                );

                return $this->storeAiMessage(
                    $session,
                    $cache->cached_reply,
                    $language,
                    $cachedMedicines,
                    $cache->medicine_ids === null,
                    $this->disclaimerFor(
                        $language,
                        $scope,
                        $normalized,
                        $cachedMedicines,
                        weatherUsed: false,
                        marketUsed: false,
                        webUsed: false,
                    ),
                    cached: true,
                );
            }
        }

        $agent = new CropDoctorAgent($language, $history, $text ?? '', $image !== null);

        try {
            $response = $agent->prompt(
                $text ?? 'Please diagnose the crop problem shown in this photo.',
                $image !== null ? [$this->imageAttachment($image)] : [],
            );
            $rawReply = trim($response->text);
        } catch (\Throwable $exception) {
            report($exception);

            abort(503, 'The AI assistant is temporarily unavailable. Please try again shortly.');
        }

        $rawMatches = $agent->medicineTool->matches;
        $matches = $scope->filterRecommendations($rawMatches, $text, $image !== null);
        $isOrganicFallback = $agent->medicineTool->wasSearched && $rawMatches->isEmpty();
        $disclaimer = $this->disclaimerFor(
            $language,
            $scope,
            $text,
            $matches,
            weatherUsed: $agent->weatherTool->wasSearched,
            marketUsed: $agent->marketplaceTool->wasSearched,
            webUsed: $agent->webSearchTool->wasSearched,
        );

        if ($canUseCache && $rawReply !== '') {
            AiResponseCache::updateOrCreate(
                ['question_hash' => $this->questionHash($normalized, $language)],
                [
                    'normalized_question' => $normalized,
                    'language' => $language,
                    'cached_reply' => $rawReply,
                    'medicine_ids' => $isOrganicFallback ? null : $matches->pluck('id')->values()->all(),
                    'hit_count' => 1,
                ],
            );
        }

        return $this->storeAiMessage(
            $session,
            $rawReply,
            $language,
            $matches,
            $isOrganicFallback,
            $disclaimer,
            cached: false,
        );
    }

    /**
     * List the authenticated user's chat sessions.
     */
    public function sessions(Request $request): AnonymousResourceCollection
    {
        return ChatSessionResource::collection(
            $request->user()
                ->chatSessions()
                ->withCount('messages')
                ->latest()
                ->paginate(20),
        );
    }

    /**
     * Show one of the authenticated user's chat sessions with its messages.
     */
    public function show(Request $request, int $id): ChatSessionResource
    {
        $session = $request->user()
            ->chatSessions()
            ->with('messages')
            ->findOrFail($id);

        return new ChatSessionResource($session);
    }

    /**
     * Resolve or create the session that owns this exchange.
     *
     * @param  array<string, mixed>  $validated
     */
    private function resolveSession(
        array $validated,
        ?User $user,
        PreferredLanguage $language,
        ?string $text,
        bool $hasImage,
    ): ChatSession {
        if (filled($validated['session_id'] ?? null)) {
            $session = ChatSession::query()->findOrFail($validated['session_id']);

            if ($session->user_id !== null) {
                abort_unless($user?->id === $session->user_id, 403, 'This chat session belongs to another user.');
            } else {
                abort_unless(
                    filled($validated['guest_token'] ?? null)
                    && hash_equals((string) $session->guest_token, (string) $validated['guest_token']),
                    403,
                    'A valid guest token is required for this chat session.',
                );
            }

            $session->update(['language' => $language]);

            return $session;
        }

        return ChatSession::create([
            'user_id' => $user?->id,
            'guest_token' => $user === null
                ? ($validated['guest_token'] ?? Str::random(40))
                : null,
            'title' => Str::limit($text ?: ($hasImage ? 'Photo diagnosis' : 'Crop consultation'), 80),
            'language' => $language,
        ]);
    }

    /**
     * Build the conversation history for the agent, oldest message first.
     *
     * @return array<int, Message>
     */
    private function conversationHistory(ChatSession $session): array
    {
        return $session->messages()
            ->latest()
            ->limit(10)
            ->get()
            ->reverse()
            ->map(fn (ChatMessage $message): Message => new Message(
                $message->sender === ChatSender::Ai ? 'assistant' : 'user',
                (string) $message->message_text,
            ))
            ->values()
            ->all();
    }

    /**
     * Convert an uploaded photo into an AI attachment without moving it twice.
     */
    private function imageAttachment(UploadedFile $image): Image
    {
        return Image::fromUpload($image)->as($image->getClientOriginalName());
    }

    /**
     * Find a reusable cached answer for a normalized text question.
     */
    private function findCachedResponse(string $normalized, PreferredLanguage $language): ?AiResponseCache
    {
        return AiResponseCache::query()
            ->where('question_hash', $this->questionHash($normalized, $language))
            ->first();
    }

    /**
     * Build the context-aware caution appended to an answer.
     *
     * @param  Collection<int, Medicine>  $medicines
     */
    private function disclaimerFor(
        PreferredLanguage $language,
        CropDoctorScope $scope,
        ?string $question,
        Collection $medicines,
        bool $weatherUsed,
        bool $marketUsed,
        bool $webUsed,
    ): string {
        return CropDoctorDisclaimer::for(
            $language,
            weather: $weatherUsed || $scope->isWeatherQuestion($question),
            chemical: $medicines->contains(fn (Medicine $medicine): bool => ! $medicine->is_organic),
            market: $marketUsed || $scope->isMarketQuestion($question),
            web: $webUsed,
        );
    }

    /**
     * Store the AI message and return the API payload.
     *
     * @param  Collection<int, Medicine>  $medicines
     */
    private function storeAiMessage(
        ChatSession $session,
        string $rawReply,
        PreferredLanguage $language,
        Collection $medicines,
        bool $isOrganicFallback,
        string $disclaimer,
        bool $cached,
    ): JsonResponse {
        $reply = rtrim($rawReply);

        if ($disclaimer !== '') {
            $reply .= "\n\n".$disclaimer;
        }

        $message = $session->messages()->create([
            'sender' => ChatSender::Ai,
            'message_text' => $reply,
            'input_type' => ChatInputType::Text,
            'recommended_medicines' => $this->medicinePayload($medicines, $language),
            'is_organic_fallback' => $isOrganicFallback,
        ]);

        return response()->json([
            'data' => [
                'session_id' => $session->id,
                'guest_token' => $session->guest_token,
                'cached' => $cached,
                'message' => new ChatMessageResource($message),
            ],
        ], $cached ? 200 : 201);
    }

    /**
     * Normalize a question so equivalent whitespace and casing share a cache entry.
     */
    private function normalizeQuestion(string $question): string
    {
        return mb_strtolower(trim((string) preg_replace('/\s+/u', ' ', $question)));
    }

    /**
     * Hash a normalized question together with its language.
     */
    private function questionHash(string $normalized, PreferredLanguage $language): string
    {
        return hash('sha256', $normalized.'|'.$language->value);
    }

    /**
     * Load medicines for cached medicine ids while preserving their order.
     *
     * @param  array<int, int|string>  $ids
     * @return Collection<int, Medicine>
     */
    private function loadMedicines(array $ids): Collection
    {
        if ($ids === []) {
            return collect();
        }

        $medicines = Medicine::query()
            ->whereIn('id', $ids)
            ->get()
            ->keyBy('id');

        return collect($ids)
            ->map(fn (int|string $id): ?Medicine => $medicines->get((int) $id))
            ->filter()
            ->values();
    }

    /**
     * Shape the medicine recommendations stored with an AI message.
     *
     * @param  Collection<int, Medicine>  $medicines
     * @return array<int, array<string, mixed>>
     */
    private function medicinePayload(Collection $medicines, PreferredLanguage $language): array
    {
        return $medicines
            ->map(fn (Medicine $medicine): array => [
                'id' => $medicine->id,
                'brand_name' => $medicine->brand_name,
                'generic_name' => $medicine->generic_name,
                'company_name' => $medicine->company_name,
                'category' => $medicine->category->value,
                'dosage' => $language === PreferredLanguage::Bn
                    ? $medicine->dosage_bn
                    : $medicine->dosage_en,
                'application_method' => $language === PreferredLanguage::Bn
                    ? $medicine->application_method_bn
                    : $medicine->application_method_en,
                'is_organic' => (bool) $medicine->is_organic,
            ])
            ->values()
            ->all();
    }
}
