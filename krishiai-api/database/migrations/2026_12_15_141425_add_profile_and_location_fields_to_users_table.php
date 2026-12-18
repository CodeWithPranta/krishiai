<?php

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
        Schema::table('users', function (Blueprint $table) {
            // Phone-first accounts (and OAuth logins) may have no email or password.
            $table->string('email')->nullable()->change();
            $table->string('password')->nullable()->change();

            $table->string('phone')->unique()->nullable();
            $table->string('whatsapp_number')->nullable();
            $table->string('avatar')->nullable();
            $table->string('provider')->nullable();
            $table->string('provider_id')->nullable();
            $table->string('role')->default('user');
            $table->string('preferred_language')->default('bn');

            $table->foreignId('division_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('district_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('upazila_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('union_id')->nullable()->constrained()->nullOnDelete();
            $table->string('village')->nullable()->index();

            $table->boolean('is_verified_seller')->default(false);

            $table->index(['provider', 'provider_id']);
        });
    }

    /**
     * Reverse the migrations.
     *
     * Phone-only and OAuth accounts have no email or password, so this is
     * refused while such users exist instead of fabricating values for them.
     */
    public function down(): void
    {
        $usersWithoutCredentials = DB::table('users')
            ->whereNull('email')
            ->orWhereNull('password')
            ->exists();

        if ($usersWithoutCredentials) {
            throw new RuntimeException(
                'Cannot roll back: some users have no email or password. Assign them before rolling back this migration.',
            );
        }

        Schema::table('users', function (Blueprint $table) {
            $table->string('email')->nullable(false)->change();
            $table->string('password')->nullable(false)->change();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['provider', 'provider_id']);
            $table->dropForeign(['division_id']);
            $table->dropForeign(['district_id']);
            $table->dropForeign(['upazila_id']);
            $table->dropForeign(['union_id']);
            $table->dropUnique(['phone']);
            $table->dropIndex(['village']);
            $table->dropColumn([
                'phone',
                'whatsapp_number',
                'avatar',
                'provider',
                'provider_id',
                'role',
                'preferred_language',
                'division_id',
                'district_id',
                'upazila_id',
                'union_id',
                'village',
                'is_verified_seller',
            ]);
        });
    }
};
