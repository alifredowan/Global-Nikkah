<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // The secret is stored encrypted, which does not fit in 255 characters.
        // SQLite has no length limit, and cannot rebuild a table that has the
        // lower(email) index, so it is left alone there.
        if (Schema::getConnection()->getDriverName() !== 'sqlite') {
            Schema::table('users', function (Blueprint $table) {
                $table->text('two_factor_secret')->nullable()->change();
            });
        }

        Schema::table('users', function (Blueprint $table) {
            $table->json('two_factor_recovery_codes')->nullable();
            $table->unsignedBigInteger('two_factor_last_timestep')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['two_factor_recovery_codes', 'two_factor_last_timestep']);
        });
    }
};
