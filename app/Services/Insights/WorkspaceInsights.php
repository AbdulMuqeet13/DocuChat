<?php

namespace App\Services\Insights;

use App\Enums\ConversationChannel;
use App\Enums\MessageFeedback;
use App\Enums\MessageRole;
use App\Enums\MessageStatus;
use App\Models\Message;
use App\Models\Workspace;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Aggregates the business-value numbers shown on a workspace's Insights page.
 */
class WorkspaceInsights
{
    /**
     * @return array{questions: int, answered_rate: float|null, unanswered: int, conversations: int, widget_share: float|null, satisfaction: float|null}
     */
    public function summary(Workspace $workspace, InsightsPeriod $period): array
    {
        $questions = $this->questions($workspace, $period)->count();
        $answers = $this->answers($workspace, $period);
        $completed = (clone $answers)->count();
        $unanswered = (clone $answers)->where('is_unanswered', true)->count();

        $conversations = $workspace->conversations()->where('created_at', '>=', $period->start());
        $conversationCount = (clone $conversations)->count();
        $widgetCount = (clone $conversations)->where('channel', ConversationChannel::Widget)->count();

        $feedback = $this->feedback($workspace, $period);
        $rated = $feedback['up'] + $feedback['down'];

        return [
            'questions' => $questions,
            'answered_rate' => $completed > 0 ? round(($completed - $unanswered) / $completed, 3) : null,
            'unanswered' => $unanswered,
            'conversations' => $conversationCount,
            'widget_share' => $conversationCount > 0 ? round($widgetCount / $conversationCount, 3) : null,
            'satisfaction' => $rated > 0 ? round($feedback['up'] / $rated, 3) : null,
        ];
    }

    /**
     * Questions asked per day, with zero-filled gaps.
     *
     * @return list<array{date: string, count: int}>
     */
    public function questionsPerDay(Workspace $workspace, InsightsPeriod $period): array
    {
        $counts = $this->questions($workspace, $period)
            ->selectRaw('DATE(created_at) as day, COUNT(*) as total')
            ->groupBy('day')
            ->pluck('total', 'day');

        return array_map(fn (string $date): array => [
            'date' => $date,
            'count' => (int) ($counts[$date] ?? 0),
        ], $period->dates());
    }

    /**
     * @return list<array{topic: string, count: int}>
     */
    public function topTopics(Workspace $workspace, InsightsPeriod $period, int $limit = 8): array
    {
        return array_values($this->questions($workspace, $period)
            ->whereNotNull('topic')
            ->select('topic', DB::raw('COUNT(*) as total'))
            ->groupBy('topic')
            ->orderByDesc('total')
            ->orderBy('topic')
            ->limit($limit)
            ->get()
            ->map(fn (Message $row): array => ['topic' => (string) $row->topic, 'count' => (int) $row->getAttribute('total')])
            ->all());
    }

    public function unlabeledQuestionCount(Workspace $workspace): int
    {
        return $workspace->messages()->where('role', MessageRole::User)->whereNull('topic')->count();
    }

    /**
     * @return array{up: int, down: int}
     */
    public function feedback(Workspace $workspace, InsightsPeriod $period): array
    {
        $counts = $this->answers($workspace, $period)
            ->whereNotNull('feedback')
            ->select('feedback', DB::raw('COUNT(*) as total'))
            ->groupBy('feedback')
            ->pluck('total', 'feedback');

        return [
            'up' => (int) ($counts[MessageFeedback::Up->value] ?? 0),
            'down' => (int) ($counts[MessageFeedback::Down->value] ?? 0),
        ];
    }

    /**
     * Unanswered questions, newest first: the gaps in the workspace's documents.
     *
     * @return list<array{answer_id: int, question: string, conversation_id: int, channel: string, asked_at: string|null}>
     */
    public function unansweredQuestions(Workspace $workspace, InsightsPeriod $period, int $limit = 50): array
    {
        return array_values($this->answers($workspace, $period)
            ->where('is_unanswered', true)
            ->with('conversation:id,channel')
            ->latest('id')
            ->limit($limit)
            ->get()
            ->map(fn (Message $answer): array => [
                'answer_id' => $answer->id,
                'question' => $this->questionFor($answer),
                'conversation_id' => $answer->conversation_id,
                'channel' => $answer->conversation->channel->value,
                'asked_at' => $answer->created_at?->toIso8601String(),
            ])
            ->all());
    }

    /**
     * Recent answers rated as not helpful, with the question that prompted them.
     *
     * @return list<array{answer_id: int, question: string, answer: string, conversation_id: int, rated_at: string|null}>
     */
    public function recentNegativeFeedback(Workspace $workspace, InsightsPeriod $period, int $limit = 5): array
    {
        return array_values($this->answers($workspace, $period)
            ->where('feedback', MessageFeedback::Down)
            ->latest('feedback_at')
            ->limit($limit)
            ->get()
            ->map(fn (Message $answer): array => [
                'answer_id' => $answer->id,
                'question' => $this->questionFor($answer),
                'answer' => $answer->content,
                'conversation_id' => $answer->conversation_id,
                'rated_at' => $answer->feedback_at?->toIso8601String(),
            ])
            ->all());
    }

    /**
     * @return Builder<Message>
     */
    private function questions(Workspace $workspace, InsightsPeriod $period): Builder
    {
        return Message::query()
            ->where('workspace_id', $workspace->id)
            ->where('role', MessageRole::User)
            ->where('created_at', '>=', $period->start());
    }

    /**
     * @return Builder<Message>
     */
    private function answers(Workspace $workspace, InsightsPeriod $period): Builder
    {
        return Message::query()
            ->where('workspace_id', $workspace->id)
            ->where('role', MessageRole::Assistant)
            ->where('status', MessageStatus::Complete)
            ->where('created_at', '>=', $period->start());
    }

    private function questionFor(Message $answer): string
    {
        return (string) Message::query()
            ->where('conversation_id', $answer->conversation_id)
            ->where('role', MessageRole::User)
            ->where('id', '<', $answer->id)
            ->latest('id')
            ->value('content');
    }
}
