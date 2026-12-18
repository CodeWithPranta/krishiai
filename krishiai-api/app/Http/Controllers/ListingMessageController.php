<?php

namespace App\Http\Controllers;

use App\Http\Requests\SendListingMessageRequest;
use App\Http\Resources\ListingConversationResource;
use App\Http\Resources\ListingMessageResource;
use App\Models\ListingConversation;
use App\Models\MarketplaceListing;
use App\Models\User;
use App\Services\WebPushNotifier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Str;

class ListingMessageController extends Controller
{
    /**
     * Conversations the authenticated user takes part in, newest activity first.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $user = $request->user();

        $conversations = ListingConversation::query()
            ->with(['listing', 'buyer', 'seller', 'latestMessage.sender'])
            ->withCount([
                'messages as unread_count' => fn ($query) => $query
                    ->whereNull('read_at')
                    ->where('sender_id', '!=', $user->id),
            ])
            ->where(fn ($query) => $query
                ->where('buyer_id', $user->id)
                ->orWhere('seller_id', $user->id))
            ->orderByDesc('last_message_at')
            ->orderByDesc('id')
            ->paginate(20);

        return ListingConversationResource::collection($conversations);
    }

    /**
     * Open or create the authenticated user's conversation about a listing.
     */
    public function start(Request $request, MarketplaceListing $listing): JsonResponse
    {
        $user = $request->user();

        abort_if(
            $listing->user_id === $user->id,
            422,
            'You cannot start a conversation about your own listing.',
        );

        $conversation = ListingConversation::query()->firstOrCreate(
            [
                'listing_id' => $listing->id,
                'buyer_id' => $user->id,
            ],
            [
                'seller_id' => $listing->user_id,
            ],
        );

        $conversation->messages()
            ->where('sender_id', '!=', $user->id)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        $conversation->load(['listing', 'buyer', 'seller', 'messages.sender']);
        $conversation->unread_count = 0;

        return (new ListingConversationResource($conversation))
            ->response()
            ->setStatusCode($conversation->wasRecentlyCreated ? 201 : 200);
    }

    /**
     * Show one conversation and mark the other party's messages as read.
     */
    public function show(Request $request, ListingConversation $conversation): ListingConversationResource
    {
        $user = $request->user();

        abort_unless($conversation->involves($user), 403, 'You are not part of this conversation.');

        $conversation->messages()
            ->where('sender_id', '!=', $user->id)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        $conversation->load(['listing', 'buyer', 'seller', 'messages.sender']);
        $conversation->unread_count = 0;

        return new ListingConversationResource($conversation);
    }

    /**
     * Send a text message in a conversation the user takes part in.
     */
    public function store(
        SendListingMessageRequest $request,
        ListingConversation $conversation,
        WebPushNotifier $notifier,
    ): JsonResponse {
        $user = $request->user();

        abort_unless($conversation->involves($user), 403, 'You are not part of this conversation.');

        $message = $conversation->messages()->create([
            'sender_id' => $user->id,
            'body' => $request->validated('body'),
            'input_type' => $request->validated('input_type', 'text'),
        ]);

        $conversation->forceFill(['last_message_at' => $message->created_at])->save();

        $recipient = $conversation->buyer_id === $user->id
            ? $conversation->seller
            : $conversation->buyer;

        if ($recipient !== null) {
            $notifier->sendToUser($recipient, [
                'title' => $user->name,
                'body' => Str::limit($message->body, 90),
                'url' => '/messages',
            ]);
        }

        return (new ListingMessageResource($message->load('sender')))
            ->response()
            ->setStatusCode(201);
    }
}
