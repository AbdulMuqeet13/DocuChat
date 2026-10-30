<?php

namespace App\Actions\Insights;

use App\Enums\AiFeature;
use App\Enums\MessageRole;
use App\Models\Message;
use App\Models\Workspace;
use App\Services\AI\AiManager;
use App\Services\AI\Data\ChatMessage;
use App\Services\AI\Data\ChatRequest;
use App\Services\AI\Data\JsonSchema;
use App\Services\AI\Exceptions\AiException;
use Illuminate\Support\Str;

/**
 * Gives unlabeled questions a short topic (e.g. "Pricing", "Appointments") in one
 * cheap structured-output call per batch, reusing existing topics so they group well.
 */
class LabelQuestionTopics
{
    public const int BATCH_SIZE = 40;

    public const string FALLBACK_TOPIC = 'Other';

    public function __construct(private AiManager $ai) {}

    /**
     * @return int Number of questions labeled.
     *
     * @throws AiException
     */
    public function handle(Workspace $workspace): int
    {
        $questions = $workspace->messages()
            ->where('role', MessageRole::User)
            ->whereNull('topic')
            ->orderBy('id')
            ->limit(self::BATCH_SIZE)
            ->get(['id', 'content']);

        if ($questions->isEmpty()) {
            return 0;
        }

        $existingTopics = $workspace->messages()
            ->whereNotNull('topic')
            ->distinct()
            ->limit(30)
            ->pluck('topic')
            ->map(fn (mixed $topic): string => (string) $topic)
            ->values()
            ->all();

        $response = $this->ai->chat()->structured(
            new ChatRequest(
                feature: AiFeature::TopicLabeling,
                system: $this->instructions($workspace, array_values($existingTopics)),
                messages: [ChatMessage::user($this->questionList(array_values($questions->all())))],
                maxOutputTokens: 4000,
            ),
            new JsonSchema('question_topics', [
                'type' => 'object',
                'properties' => [
                    'labels' => [
                        'type' => 'array',
                        'items' => [
                            'type' => 'object',
                            'properties' => [
                                'id' => ['type' => 'integer'],
                                'topic' => ['type' => 'string'],
                            ],
                            'required' => ['id', 'topic'],
                            'additionalProperties' => false,
                        ],
                    ],
                ],
                'required' => ['labels'],
                'additionalProperties' => false,
            ]),
        );

        $topicsById = [];

        foreach ((array) ($response->data['labels'] ?? []) as $label) {
            if (is_array($label) && is_int($label['id'] ?? null) && is_string($label['topic'] ?? null)) {
                $topicsById[$label['id']] = $this->normalize($label['topic']);
            }
        }

        foreach ($questions as $question) {
            // Questions the model skipped get a fallback so they are not re-sent forever.
            Message::query()->whereKey($question->id)->update([
                'topic' => $topicsById[$question->id] ?? self::FALLBACK_TOPIC,
            ]);
        }

        return $questions->count();
    }

    /**
     * @param  list<string>  $existingTopics
     */
    private function instructions(Workspace $workspace, array $existingTopics): string
    {
        $existing = $existingTopics === []
            ? 'There are no existing topics yet.'
            : 'Existing topics (reuse one whenever it fits): '.implode(', ', $existingTopics).'.';

        return <<<PROMPT
            You categorize questions that customers asked {$workspace->name}'s assistant, so the business can see what people ask about most.
            Give each question one topic of 1 to 3 words in Title Case, such as "Pricing", "Opening Hours" or "Insurance".
            Prefer broad, reusable topics over specific ones. {$existing}
            Use "Other" for greetings, tests and anything without a clear subject.
            Return a label for every question id.
            PROMPT;
    }

    /**
     * @param  list<Message>  $questions
     */
    private function questionList(array $questions): string
    {
        return collect($questions)
            ->map(fn (Message $question): string => "{$question->id}: ".Str::limit(str_replace("\n", ' ', $question->content), 300))
            ->implode("\n");
    }

    private function normalize(string $topic): string
    {
        $topic = trim(preg_replace('/\s+/', ' ', $topic) ?? '');

        return $topic === '' ? self::FALLBACK_TOPIC : Str::limit(Str::title($topic), 60, '');
    }
}
