<?php

namespace App\Http\Controllers\Admin;

use App\ChatSender;
use App\Http\Controllers\Controller;
use App\ListingModeration;
use App\ListingStatus;
use App\Models\AiResponseCache;
use App\Models\ChatMessage;
use App\Models\ChatSession;
use App\Models\MarketplaceListing;
use App\Models\Medicine;
use App\Models\User;
use Illuminate\Http\JsonResponse;

class DashboardController extends Controller
{
    /**
     * Overview metrics for the admin dashboard.
     */
    public function __invoke(): JsonResponse
    {
        return response()->json([
            'data' => [
                'users' => User::query()->count(),
                'verified_sellers' => User::query()->where('is_verified_seller', true)->count(),
                'listings' => MarketplaceListing::query()->count(),
                'active_listings' => MarketplaceListing::query()
                    ->approved()
                    ->where('status', ListingStatus::Available)
                    ->count(),
                'pending_listings' => MarketplaceListing::query()
                    ->where('moderation_status', ListingModeration::Pending)
                    ->count(),
                'medicines' => Medicine::query()->count(),
                'chat_sessions' => ChatSession::query()->count(),
                'ai_messages' => ChatMessage::query()
                    ->where('sender', ChatSender::Ai)
                    ->count(),
                'organic_fallback_answers' => ChatMessage::query()
                    ->where('is_organic_fallback', true)
                    ->count(),
                'cache_entries' => AiResponseCache::query()->count(),
                'cache_hits' => (int) AiResponseCache::query()->sum('hit_count'),
            ],
        ]);
    }
}
