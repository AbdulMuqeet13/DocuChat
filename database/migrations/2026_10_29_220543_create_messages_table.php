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
        Schema::create('messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conversation_id')->constrained()->cascadeOnDelete();
            // Denormalized for workspace-wide insights queries.
            $table->foreignId('workspace_id')->constrained()->cascadeOnDelete();
            $table->string('role', 20);
            $table->text('content');
            $table->string('status', 20);
            $table->json('citations')->nullable();
            $table->boolean('is_unanswered')->default(false);
            $table->float('top_similarity')->nullable();
            $table->string('topic', 80)->nullable();
            $table->string('feedback', 10)->nullable();
            $table->timestamp('feedback_at')->nullable();
            $table->string('error_message', 500)->nullable();
            $table->timestamps();

            $table->index(['conversation_id', 'id']);
            $table->index(['workspace_id', 'role', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('messages');
    }
};
