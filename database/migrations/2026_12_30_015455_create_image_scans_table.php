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
        Schema::create('image_scans', function (Blueprint $table): void {
            $table->id();
            $table->string('original_filename');
            $table->string('image_path');
            $table->string('mime_type', 64);
            $table->unsignedInteger('file_size');
            $table->unsignedInteger('image_width')->nullable();
            $table->unsignedInteger('image_height')->nullable();
            $table->string('file_hash', 64)->nullable()->index();
            $table->json('exif_data')->nullable();
            $table->unsignedTinyInteger('ai_probability_score');
            $table->unsignedTinyInteger('edit_probability_score');
            $table->string('verdict', 32)->index();
            $table->json('rubric_breakdown');
            $table->json('detected_anomalies');
            $table->text('confidence_note');
            $table->string('model_used', 100)->default('gemini-4-neon');
            $table->timestamps();

            $table->index(['verdict', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('image_scans');
    }
};
