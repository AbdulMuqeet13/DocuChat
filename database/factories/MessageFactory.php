<?php

namespace Database\Factories;

use App\Enums\MessageFeedback;
use App\Enums\MessageRole;
use App\Enums\MessageStatus;
use App\Models\Conversation;
use App\Models\Message;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Message>
 */
class MessageFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'conversation_id' => Conversation::factory(),
            'workspace_id' => fn (array $attributes) => Conversation::query()->whereKey($attributes['conversation_id'])->value('workspace_id'),
            'role' => MessageRole::User,
            'content' => rtrim(fake()->sentence(), '.').'?',
            'status' => MessageStatus::Complete,
        ];
    }

    public function fromAssistant(): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => MessageRole::Assistant,
            'content' => fake()->paragraph(),
            'citations' => [],
        ]);
    }

    public function pending(): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => MessageRole::Assistant,
            'content' => '',
            'status' => MessageStatus::Pending,
        ]);
    }

    public function unanswered(): static
    {
        return $this->fromAssistant()->state(fn (array $attributes) => [
            'content' => 'I don’t have that information.',
            'is_unanswered' => true,
        ]);
    }

    public function withFeedback(MessageFeedback $feedback): static
    {
        return $this->fromAssistant()->state(fn (array $attributes) => [
            'feedback' => $feedback,
            'feedback_at' => now(),
        ]);
    }
}
