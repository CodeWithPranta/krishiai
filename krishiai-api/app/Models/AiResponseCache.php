<?php

namespace App\Models;

use App\PreferredLanguage;
use Database\Factories\AiResponseCacheFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['question_hash', 'normalized_question', 'language', 'cached_reply', 'medicine_ids', 'hit_count'])]
class AiResponseCache extends Model
{
    /** @use HasFactory<AiResponseCacheFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'language' => PreferredLanguage::class,
            'medicine_ids' => 'array',
            'hit_count' => 'integer',
        ];
    }
}
