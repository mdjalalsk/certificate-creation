<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Create the certificate_batches table: one row per "Generate
     * Certificates" run, tracking aggregate progress (total/completed/
     * failed/progress) that the frontend polls while jobs process.
     */
    public function up(): void
    {
        Schema::create('certificate_batches', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->enum('status', ['pending', 'processing', 'completed', 'completed_with_errors'])->default('pending');
            $table->unsignedInteger('total')->default(0);
            $table->unsignedInteger('completed')->default(0);
            $table->unsignedInteger('failed')->default(0);
            $table->unsignedTinyInteger('progress')->default(0);
            $table->string('current_user_name')->nullable();
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Drop the certificate_batches table.
     */
    public function down(): void
    {
        Schema::dropIfExists('certificate_batches');
    }
};
