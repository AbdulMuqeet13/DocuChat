<?php

namespace App\Enums;

/**
 * The product feature an AI call was made for, recorded in the usage log.
 */
enum AiFeature: string
{
    case Chat = 'chat';
    case WidgetChat = 'widget_chat';
    case Embedding = 'embedding';
    case TopicLabeling = 'topic_labeling';
    case ConversationTitle = 'conversation_title';

    public function label(): string
    {
        return match ($this) {
            self::Chat => 'Chat console',
            self::WidgetChat => 'Website widget',
            self::Embedding => 'Document embeddings',
            self::TopicLabeling => 'Topic labeling',
            self::ConversationTitle => 'Conversation titles',
        };
    }
}
