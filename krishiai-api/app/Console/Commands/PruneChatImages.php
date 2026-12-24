<?php

namespace App\Console\Commands;

use App\Media;
use App\Models\ChatMessage;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('chat:prune-images {--days= : Override the configured retention period in days}')]
#[Description('Delete chat photos older than the retention period')]
class PruneChatImages extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $days = (int) ($this->option('days') ?: config('chat.image_retention_days', 30));

        if ($days < 1) {
            $this->error('The retention period must be at least one day.');

            return self::FAILURE;
        }

        $cutoff = now()->subDays($days);
        $deletedFiles = 0;
        $clearedMessages = 0;

        ChatMessage::query()
            ->whereNotNull('image_path')
            ->where('created_at', '<', $cutoff)
            ->chunkById(100, function ($messages) use (&$deletedFiles, &$clearedMessages): void {
                $paths = $messages
                    ->pluck('image_path')
                    ->filter(fn (mixed $path): bool => is_string($path) && $path !== '')
                    ->unique()
                    ->values()
                    ->all();

                if ($paths !== []) {
                    Media::delete($paths);
                    $deletedFiles += count($paths);
                }

                $clearedMessages += ChatMessage::query()
                    ->whereIn('id', $messages->pluck('id'))
                    ->update(['image_path' => null]);
            });

        $this->info("Pruned {$deletedFiles} chat image(s) and cleared {$clearedMessages} message(s).");

        return self::SUCCESS;
    }
}
