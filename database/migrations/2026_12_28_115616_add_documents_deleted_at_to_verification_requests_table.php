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
        Schema::table('verification_requests', function (Blueprint $table) {
            $table->string('document_path')->nullable()->change();
            $table->timestamp('documents_deleted_at')->nullable();
        });
    }

    /**
     * Reverse the migrations. The path stays nullable, because deleted documents have none.
     */
    public function down(): void
    {
        Schema::table('verification_requests', function (Blueprint $table) {
            $table->dropColumn('documents_deleted_at');
        });
    }
};
