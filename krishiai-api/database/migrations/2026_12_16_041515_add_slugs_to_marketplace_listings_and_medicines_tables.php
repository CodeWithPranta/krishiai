<?php

use App\Support\SeoSlug;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('marketplace_listings', function (Blueprint $table): void {
            $table->string('slug')->nullable()->unique()->after('id');
        });

        Schema::table('medicines', function (Blueprint $table): void {
            $table->string('slug')->nullable()->unique()->after('id');
        });

        $this->backfill('marketplace_listings', ['title_en', 'title_bn'], 'title_en', 'listing');
        $this->backfill('medicines', ['brand_name', 'generic_name'], 'brand_name', 'medicine');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('marketplace_listings', function (Blueprint $table): void {
            $table->dropUnique(['slug']);
            $table->dropColumn('slug');
        });

        Schema::table('medicines', function (Blueprint $table): void {
            $table->dropUnique(['slug']);
            $table->dropColumn('slug');
        });
    }

    /**
     * Fill slugs for existing rows using their English content.
     *
     * @param  array<int, string>  $columns
     */
    private function backfill(string $table, array $columns, string $primary, string $fallback): void
    {
        $rows = DB::table($table)
            ->orderBy('id')
            ->get(array_merge(['id'], $columns));

        foreach ($rows as $row) {
            $source = trim((string) ($row->{$primary} ?? ''));

            if ($source === '') {
                $source = (string) collect($columns)
                    ->map(fn (string $column): string => trim((string) ($row->{$column} ?? '')))
                    ->filter()
                    ->first();
            }

            DB::table($table)
                ->where('id', $row->id)
                ->update([
                    'slug' => SeoSlug::unique($source, $table, $fallback, (int) $row->id),
                ]);
        }
    }
};
