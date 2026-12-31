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
        Schema::table('image_scans', function (Blueprint $table): void {
            $table->string('owner_token_hash', 64)->nullable()->after('public_id');
            $table->index(['owner_token_hash', 'created_at']);
            $table->index(['owner_token_hash', 'verdict']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('image_scans', function (Blueprint $table): void {
            $table->dropIndex(['owner_token_hash', 'created_at']);
            $table->dropIndex(['owner_token_hash', 'verdict']);
            $table->dropColumn('owner_token_hash');
        });
    }
};
