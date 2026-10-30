<?php

namespace Database\Factories;

use App\Enums\ConversationChannel;
use App\Models\Conversation;
use App\Models\Workspace;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Conversation>
 */
class ConversationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'workspace_id' => Workspace::factory(),
            'user_id' => null,
            'channel' => ConversationChannel::App,
            'title' => rtrim(fake()->sentence(5), '.').'?',
            'last_message_at' => now(),
        ];
    }

    /**
     * A conversation started by the workspace owner in the chat console.
     */
    public function inConsole(): static
    {
        return $this->state(fn (array $attributes) => [
            'channel' => ConversationChannel::App,
            'user_id' => fn (array $attributes) => Workspace::query()->whereKey($attributes['workspace_id'])->value('owner_id'),
        ]);
    }

    /**
     * A conversation from an anonymous visitor on an embedded website.
     */
    public function fromWidget(?string $visitorId = null): static
    {
        return $this->state(fn (array $attributes) => [
            'channel' => ConversationChannel::Widget,
            'user_id' => null,
            'visitor_id' => $visitorId ?? Str::random(32),
            'origin_domain' => 'www.example.com',
        ]);
    }
}
