<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Create the certificates table: one row per employee within a batch,
     * created "pending" and updated to "completed" (with a pdf_path) or
     * "failed" once GenerateCertificateJob processes it.
     */
    public function up(): void
    {
        Schema::create('certificates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('batch_id')->constrained('certificate_batches')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('certificate_number')->unique();
            $table->string('pdf_path')->nullable();
            $table->enum('status', ['pending', 'completed', 'failed'])->default('pending');
            $table->timestamps();

            $table->unique(['batch_id', 'user_id']);
        });
    }

    /**
     * Drop the certificates table.
     */
    public function down(): void
    {
        Schema::dropIfExists('certificates');
    }
};
