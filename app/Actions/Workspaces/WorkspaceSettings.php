<?php

namespace App\Actions\Workspaces;

final readonly class WorkspaceSettings
{
    public function __construct(
        public string $name,
        public string $brandColor,
        public string $assistantName,
        public string $welcomeMessage,
    ) {}

    /**
     * @return array{name: string, brand_color: string, assistant_name: string, welcome_message: string}
     */
    public function toAttributes(): array
    {
        return [
            'name' => $this->name,
            'brand_color' => $this->brandColor,
            'assistant_name' => $this->assistantName,
            'welcome_message' => $this->welcomeMessage,
        ];
    }
}
