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
        Schema::create('tool_jobs', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('tool');
            $table->string('status')->default('queued')->index();
            $table->json('options')->nullable();
            $table->json('input_paths');
            $table->json('input_names');
            $table->string('output_path')->nullable();
            $table->string('output_name')->nullable();
            $table->text('error_message')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamp('expires_at')->nullable()->index();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('guest_hash', 64)->nullable();
            $table->string('plan', 20)->default('guest');
            $table->string('tier', 20)->default('free');
            $table->timestamps();

            $table->index(['user_id', 'created_at']);
            $table->index(['guest_hash', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tool_jobs');
    }
};
