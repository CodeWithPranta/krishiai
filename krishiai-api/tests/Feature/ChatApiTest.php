<?php

namespace Tests\Feature;

use App\Ai\Agents\CropDoctorAgent;
use App\Ai\Tools\GetWeatherTool;
use App\Ai\Tools\SearchMarketplaceTool;
use App\Ai\Tools\SearchMedicineTool;
use App\Ai\Tools\WebSearchTool;
use App\ListingStatus;
use App\MedicineCategory;
use App\Models\AiResponseCache;
use App\Models\ChatMessage;
use App\Models\ChatSession;
use App\Models\MarketplaceListing;
use App\Models\Medicine;
use App\Models\User;
use App\PreferredLanguage;
use App\Support\CropDoctorScope;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Laravel\Ai\Tools\Request as ToolRequest;
use Tests\TestCase;

class ChatApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_fresh_chat_question_is_answered_and_cached(): void
    {
        CropDoctorAgent::fake(['সম্ভবত ব্লাস্ট রোগ। আক্রান্ত পাতা সরিয়ে ফেলুন।']);

        $response = $this->postJson('/api/chat/send', [
            'message_text' => 'ধানের পাতায় বাদামি দাগ পড়েছে',
            'language' => 'bn',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.cached', false)
            ->assertJsonPath('data.message.sender', 'ai');

        $this->assertNotEmpty($response->json('data.session_id'));
        $this->assertNotEmpty($response->json('data.guest_token'));
        $this->assertStringContainsString(
            'প্রাথমিক কৃষি পরামর্শ',
            $response->json('data.message.message_text'),
        );
        $this->assertStringNotContainsString(
            'উপ-সহকারী কৃষি কর্মকর্তা',
            $response->json('data.message.message_text'),
        );

        $this->assertDatabaseCount('ai_response_caches', 1);
        $this->assertDatabaseCount('chat_messages', 2);

        CropDoctorAgent::assertPrompted('ধানের পাতায় বাদামি দাগ পড়েছে');
    }

    public function test_identical_normalized_questions_return_the_cached_answer_without_prompting_ai(): void
    {
        $fake = CropDoctorAgent::fake();
        $fake->preventStrayPrompts();

        $question = 'tomato leaf has brown spots';
        $normalized = 'tomato leaf has brown spots';

        $cache = AiResponseCache::factory()->create([
            'question_hash' => hash('sha256', $normalized.'|en'),
            'normalized_question' => $normalized,
            'language' => PreferredLanguage::En,
            'cached_reply' => 'Likely early blight. Remove infected leaves.',
            'medicine_ids' => [],
            'hit_count' => 1,
        ]);

        $response = $this->postJson('/api/chat/send', [
            'message_text' => '  Tomato   leaf has brown spots  ',
            'language' => 'en',
        ]);

        $response->assertOk()
            ->assertJsonPath('data.cached', true)
            ->assertJsonPath('data.message.message_text', $cache->cached_reply."\n\n".'Caution: this is initial agricultural guidance. Conditions vary by crop, soil and weather, so verify locally before taking important action.');

        $this->assertSame(2, $cache->refresh()->hit_count);
        CropDoctorAgent::assertNeverPrompted();
    }

    public function test_cached_organic_fallback_answers_are_flagged_on_replay(): void
    {
        $question = 'unknown crop pest';
        AiResponseCache::factory()->create([
            'question_hash' => hash('sha256', $question.'|en'),
            'normalized_question' => $question,
            'language' => PreferredLanguage::En,
            'cached_reply' => 'Use neem oil and pheromone traps.',
            'medicine_ids' => null,
        ]);

        CropDoctorAgent::fake()->preventStrayPrompts();

        $this->postJson('/api/chat/send', [
            'message_text' => $question,
            'language' => 'en',
        ])
            ->assertOk()
            ->assertJsonPath('data.cached', true)
            ->assertJsonPath('data.message.is_organic_fallback', true)
            ->assertJsonPath('data.message.recommended_medicines', []);
    }

    public function test_photo_questions_skip_the_text_cache_and_store_the_image(): void
    {
        Storage::fake();
        CropDoctorAgent::fake(['The leaves show leaf spot. Remove affected leaves.']);

        $response = $this->post('/api/chat/send', [
            'message_text' => 'What is wrong with this leaf?',
            'language' => 'en',
            'image' => UploadedFile::fake()->image('leaf.jpg', 300, 300),
        ], ['Accept' => 'application/json']);

        $response->assertCreated()
            ->assertJsonPath('data.cached', false)
            ->assertJsonPath('data.message.input_type', 'text');

        $message = ChatMessage::query()->where('sender', 'user')->firstOrFail();

        $this->assertNotNull($message->image_path);
        Storage::disk()->assertExists($message->image_path);
        $this->assertDatabaseCount('ai_response_caches', 0);
    }

    public function test_authenticated_users_only_see_their_own_chat_sessions(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();

        $session = ChatSession::factory()->create(['user_id' => $owner->id]);
        ChatMessage::factory()->create(['chat_session_id' => $session->id]);

        $this->actingAs($owner, 'sanctum')
            ->getJson('/api/chat/sessions')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $session->id);

        $this->actingAs($owner, 'sanctum')
            ->getJson('/api/chat/sessions/'.$session->id)
            ->assertOk()
            ->assertJsonPath('data.id', $session->id);

        $this->actingAs($other, 'sanctum')
            ->getJson('/api/chat/sessions/'.$session->id)
            ->assertNotFound();
    }

    public function test_guest_sessions_require_the_matching_guest_token(): void
    {
        $session = ChatSession::factory()->guest()->create();

        $this->postJson('/api/chat/send', [
            'message_text' => 'Rice leaf problem',
            'session_id' => $session->id,
            'guest_token' => 'wrong-token-value',
        ])->assertForbidden();
    }

    public function test_the_medicine_tool_reports_no_match_to_trigger_organic_fallback(): void
    {
        $tool = new SearchMedicineTool(PreferredLanguage::En);

        $result = $tool->handle(new ToolRequest(['disease' => 'completely unknown disease']));

        $this->assertTrue($tool->wasSearched);
        $this->assertTrue($tool->matches->isEmpty());
        $this->assertStringContainsString('No matching registered medicine', (string) $result);
    }

    public function test_the_medicine_tool_returns_registered_brands_and_dosages(): void
    {
        $medicine = Medicine::factory()->create([
            'brand_name' => 'Score 250 EC',
            'company_name' => 'Syngenta',
            'target_diseases' => 'Rice blast',
            'dosage_en' => '0.5 ml per litre of water',
        ]);

        $tool = new SearchMedicineTool(PreferredLanguage::En);

        $result = (string) $tool->handle(new ToolRequest([
            'crop' => 'rice',
            'disease' => 'blast',
        ]));

        $this->assertCount(1, $tool->matches);
        $this->assertSame($medicine->id, $tool->matches->first()->id);
        $this->assertStringContainsString('Score 250 EC', $result);
        $this->assertStringContainsString('0.5 ml per litre of water', $result);
    }

    public function test_the_medicine_tool_returns_seed_varieties_with_seed_details(): void
    {
        $seed = Medicine::factory()->seed()->create([
            'brand_name' => 'রুমিন',
            'variety' => 'হাইব্রিড ঘাস বীজ',
            'origin' => 'ভারত',
            'target_crops' => 'ঘাস (Fodder grass)',
        ]);

        $tool = new SearchMedicineTool(PreferredLanguage::Bn);

        $result = (string) $tool->handle(new ToolRequest(['keyword' => 'রুমিন']));

        $this->assertCount(1, $tool->matches);
        $this->assertSame($seed->id, $tool->matches->first()->id);

        $payload = json_decode($result, true);

        $this->assertSame('রুমিন', $payload['medicines'][0]['brand_name']);
        $this->assertSame('হাইব্রিড ঘাস বীজ', $payload['medicines'][0]['variety']);
        $this->assertSame('ভারত', $payload['medicines'][0]['origin']);
        $this->assertNotNull($payload['medicines'][0]['features']);

        $byCrop = new SearchMedicineTool(PreferredLanguage::Bn);
        $byCrop->handle(new ToolRequest(['crop' => 'ঘাস']));

        $this->assertCount(1, $byCrop->matches);
        $this->assertSame($seed->id, $byCrop->matches->first()->id);
    }

    public function test_the_marketplace_tool_only_returns_active_listings(): void
    {
        $listing = MarketplaceListing::factory()->create([
            'title_en' => 'Deshi ducks for sale',
            'status' => ListingStatus::Available,
            'unit' => 'pair',
        ]);

        MarketplaceListing::factory()->create([
            'title_en' => 'Deshi ducks (sold out)',
            'status' => ListingStatus::Sold,
        ]);

        $tool = new SearchMarketplaceTool;

        $result = (string) $tool->handle(new ToolRequest(['keyword' => 'ducks']));

        $this->assertTrue($tool->wasSearched);
        $this->assertCount(1, $tool->matches);
        $this->assertSame($listing->id, $tool->matches->first()->id);

        $payload = json_decode($result, true);

        $this->assertSame(1, $payload['match_count']);
        $this->assertSame($listing->id, $payload['listings'][0]['id']);
        $this->assertSame('pair', $payload['listings'][0]['unit']);
    }

    public function test_the_weather_tool_returns_current_conditions_and_forecast(): void
    {
        Http::fake([
            'geocoding-api.open-meteo.com/*' => Http::response([
                'results' => [[
                    'name' => 'Dumuria',
                    'admin1' => 'Khulna Division',
                    'country' => 'Bangladesh',
                    'latitude' => 22.79,
                    'longitude' => 89.43,
                ]],
            ]),
            'api.open-meteo.com/*' => Http::response([
                'current' => [
                    'temperature_2m' => 24.5,
                    'apparent_temperature' => 26.1,
                    'relative_humidity_2m' => 71,
                    'precipitation' => 0,
                    'weather_code' => 3,
                    'wind_speed_10m' => 9.4,
                ],
                'daily' => [
                    'time' => ['2026-12-17', '2026-12-18', '2026-12-19'],
                    'weather_code' => [3, 61, 0],
                    'temperature_2m_max' => [27.2, 23.8, 28.1],
                    'temperature_2m_min' => [15.9, 14.2, 16.5],
                    'precipitation_probability_max' => [10, 80, 0],
                ],
            ]),
        ]);

        $payload = json_decode((string) (new GetWeatherTool)->handle(
            new ToolRequest(['location' => 'Dumuria, Khulna']),
        ), true);

        $this->assertSame('Dumuria, Khulna Division, Bangladesh', $payload['place']);
        $this->assertSame('overcast', $payload['current']['condition']);
        $this->assertSame(24.5, $payload['current']['temperature_c']);
        $this->assertCount(3, $payload['daily']);
        $this->assertSame('slight rain', $payload['daily'][1]['condition']);
        $this->assertSame(80, $payload['daily'][1]['rain_chance_percent']);
    }

    public function test_the_weather_tool_reports_unknown_places(): void
    {
        Http::fake([
            'geocoding-api.open-meteo.com/*' => Http::response(['results' => []]),
        ]);

        $result = (string) (new GetWeatherTool)->handle(
            new ToolRequest(['location' => 'Nowhereville']),
        );

        $this->assertStringContainsString('Could not find a place named', $result);
    }

    public function test_the_web_search_tool_parses_duckduckgo_results(): void
    {
        Http::fake([
            'html.duckduckgo.com/*' => Http::response(<<<'HTML'
                <div class="result">
                    <a rel="nofollow" class="result__a" href="//duckduckgo.com/l/?uddg=https%3A%2F%2Fexample.gov.bd%2Frice-blast&amp;rut=abc">Rice blast alert</a>
                    <a class="result__snippet" href="#">Rice blast is spreading in the Khulna region.</a>
                </div>
                <div class="result">
                    <a rel="nofollow" class="result__a" href="//duckduckgo.com/l/?uddg=https%3A%2F%2Fexample.org%2Ftomato-price&amp;rut=def">Tomato prices</a>
                    <a class="result__snippet" href="#">Today's tomato price in Khulna market.</a>
                </div>
                HTML),
        ]);

        $payload = json_decode((string) (new WebSearchTool)->handle(
            new ToolRequest(['query' => 'rice blast Khulna']),
        ), true);

        $this->assertSame('rice blast Khulna', $payload['query']);
        $this->assertCount(2, $payload['results']);
        $this->assertSame('Rice blast alert', $payload['results'][0]['title']);
        $this->assertSame('https://example.gov.bd/rice-blast', $payload['results'][0]['url']);
        $this->assertSame('Rice blast is spreading in the Khulna region.', $payload['results'][0]['snippet']);
        $this->assertSame('https://example.org/tomato-price', $payload['results'][1]['url']);
    }

    public function test_the_web_search_tool_handles_service_errors(): void
    {
        Http::fake([
            'html.duckduckgo.com/*' => Http::response('error', 500),
        ]);

        $result = (string) (new WebSearchTool)->handle(
            new ToolRequest(['query' => 'rice prices']),
        );

        $this->assertStringContainsString('returned an error', $result);
    }

    public function test_clearly_off_topic_questions_are_refused_without_calling_ai(): void
    {
        CropDoctorAgent::fake()->preventStrayPrompts();

        $response = $this->postJson('/api/chat/send', [
            'message_text' => "Who will win today's cricket match?",
            'language' => 'en',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.cached', false)
            ->assertJsonPath('data.message.recommended_medicines', []);

        $reply = $response->json('data.message.message_text');

        $this->assertStringContainsString('I can only answer questions about agriculture', $reply);
        $this->assertStringContainsString('Caution: this is initial agricultural guidance', $reply);
        $this->assertDatabaseCount('ai_response_caches', 0);
        CropDoctorAgent::assertNeverPrompted();
    }

    public function test_weather_answers_get_a_forecast_caution_and_are_not_cached(): void
    {
        CropDoctorAgent::fake(['আজ আকাশ মেঘলা থাকতে পারে।']);

        $response = $this->postJson('/api/chat/send', [
            'message_text' => 'আজ আমার এলাকার আবহাওয়া কেমন?',
            'language' => 'bn',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.cached', false);

        $reply = $response->json('data.message.message_text');

        $this->assertStringContainsString('আবহাওয়ার তথ্য পূর্বাভাসভিত্তিক', $reply);
        $this->assertStringContainsString('প্রাথমিক কৃষি পরামর্শ', $reply);
        $this->assertStringNotContainsString('রাসায়নিক পণ্য', $reply);
        $this->assertDatabaseCount('ai_response_caches', 0);
    }

    public function test_time_sensitive_questions_bypass_an_existing_cache(): void
    {
        $question = 'what is the rice market price today';
        AiResponseCache::factory()->create([
            'question_hash' => hash('sha256', $question.'|en'),
            'normalized_question' => $question,
            'language' => PreferredLanguage::En,
            'cached_reply' => 'Old stale price answer.',
            'medicine_ids' => [],
        ]);

        CropDoctorAgent::fake(['Today rice sells around 60 taka per kg.']);

        $response = $this->postJson('/api/chat/send', [
            'message_text' => $question,
            'language' => 'en',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.cached', false);

        $reply = $response->json('data.message.message_text');

        $this->assertStringContainsString('Today rice sells', $reply);
        $this->assertStringContainsString('market prices change', $reply);
        CropDoctorAgent::assertPrompted($question);
    }

    public function test_cached_chemical_recommendations_get_a_product_safety_caution(): void
    {
        $medicine = Medicine::factory()->create([
            'brand_name' => 'Score 250 EC',
            'company_name' => 'Syngenta',
            'category' => MedicineCategory::Fungicide,
            'is_organic' => false,
        ]);

        $question = 'tomato leaf has brown spots';
        AiResponseCache::factory()->create([
            'question_hash' => hash('sha256', $question.'|en'),
            'normalized_question' => $question,
            'language' => PreferredLanguage::En,
            'cached_reply' => 'Likely early blight. Remove infected leaves.',
            'medicine_ids' => [$medicine->id],
        ]);

        CropDoctorAgent::fake()->preventStrayPrompts();

        $response = $this->postJson('/api/chat/send', [
            'message_text' => $question,
            'language' => 'en',
        ]);

        $response->assertOk()
            ->assertJsonPath('data.cached', true)
            ->assertJsonPath('data.message.recommended_medicines.0.brand_name', 'Score 250 EC');

        $reply = $response->json('data.message.message_text');

        $this->assertStringContainsString('follow the label instructions', $reply);
        $this->assertStringContainsString('Caution: this is initial agricultural guidance', $reply);
    }

    public function test_the_medicine_tool_does_not_mix_seeds_into_treatment_results(): void
    {
        $medicine = Medicine::factory()->create([
            'brand_name' => 'RiceCare',
            'category' => MedicineCategory::Fungicide,
            'target_crops' => 'Rice',
            'target_diseases' => 'Brown spot',
        ]);
        Medicine::factory()->seed()->create([
            'brand_name' => 'Rice Seed X',
            'variety' => 'Hybrid rice',
            'target_crops' => 'Rice',
        ]);

        $tool = new SearchMedicineTool(PreferredLanguage::En, 'rice leaves have brown spots');

        $result = (string) $tool->handle(new ToolRequest(['crop' => 'rice']));

        $this->assertCount(1, $tool->matches);
        $this->assertSame($medicine->id, $tool->matches->first()->id);
        $this->assertStringNotContainsString('Rice Seed X', $result);
    }

    public function test_the_medicine_tool_returns_seeds_only_for_seed_selection_questions(): void
    {
        Medicine::factory()->create([
            'brand_name' => 'RiceCare',
            'category' => MedicineCategory::Fungicide,
            'target_crops' => 'Rice',
            'target_diseases' => 'Brown spot',
        ]);
        $seed = Medicine::factory()->seed()->create([
            'brand_name' => 'Rice Seed X',
            'variety' => 'Hybrid rice',
            'target_crops' => 'Rice',
        ]);

        $tool = new SearchMedicineTool(PreferredLanguage::En, 'Which rice seed variety should I sow?');

        $result = (string) $tool->handle(new ToolRequest(['crop' => 'rice']));

        $this->assertCount(1, $tool->matches);
        $this->assertSame($seed->id, $tool->matches->first()->id);
        $this->assertStringNotContainsString('RiceCare', $result);
    }

    public function test_the_medicine_tool_requires_a_problem_before_recommending_medicine(): void
    {
        Medicine::factory()->create([
            'brand_name' => 'RiceCare',
            'category' => MedicineCategory::Fungicide,
            'target_crops' => 'Rice',
            'target_diseases' => 'Brown spot',
        ]);

        $tool = new SearchMedicineTool(PreferredLanguage::En, 'Which medicine should I use for rice?');

        $result = (string) $tool->handle(new ToolRequest([
            'crop' => 'rice',
            'keyword' => 'medicine',
        ]));

        $this->assertTrue($tool->wasSearched);
        $this->assertTrue($tool->matches->isEmpty());
        $this->assertStringContainsString('Do not recommend a medicine without a described crop problem', $result);
    }

    public function test_the_scope_guard_filters_treatment_recommendations(): void
    {
        $medicine = Medicine::factory()->create(['category' => MedicineCategory::Fungicide]);
        $seed = Medicine::factory()->seed()->create();
        $scope = new CropDoctorScope;

        $treatment = $scope->filterRecommendations(collect([$medicine, $seed]), 'rice leaf has brown spots', false);
        $seedOnly = $scope->filterRecommendations(collect([$medicine, $seed]), 'which rice seed variety is best', false);
        $noContext = $scope->filterRecommendations(collect([$medicine, $seed]), 'tell me about rice', false);

        $this->assertSame([$medicine->id], $treatment->pluck('id')->all());
        $this->assertSame([$seed->id], $seedOnly->pluck('id')->all());
        $this->assertTrue($noContext->isEmpty());
    }
}
