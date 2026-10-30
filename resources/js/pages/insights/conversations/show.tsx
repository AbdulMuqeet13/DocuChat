import { useState } from 'react';
import { AppHead } from '@/components/app-head';
import {
    CitationDialog,
    CitationList,
} from '@/components/chat/citation-dialog';
import { MessageContent } from '@/components/chat/message-content';
import { PageHeader } from '@/components/page-header';
import { Badge } from '@/components/ui/badge';
import { ButtonLink } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { formatRelativeTime } from '@/lib/format';
import { index } from '@/routes/workspaces/insights/conversations';
import type { ChatMessageItem, Citation, Workspace } from '@/types';

export default function ConversationTranscript({
    workspace,
    conversation,
    messages,
}: {
    workspace: Workspace;
    conversation: {
        id: number;
        title: string | null;
        channel: 'app' | 'widget';
        origin_domain: string | null;
        created_at: string | null;
    };
    messages: ChatMessageItem[];
}) {
    const [openCitation, setOpenCitation] = useState<Citation | null>(null);

    return (
        <>
            <AppHead title={conversation.title ?? 'Conversation'} />
            <PageHeader
                eyebrow={
                    <ButtonLink
                        href={index(workspace.id)}
                        variant="ghost"
                        size="sm"
                        className="-ml-3"
                    >
                        ← All conversations
                    </ButtonLink>
                }
                title={conversation.title ?? 'Conversation'}
                description={`${conversation.channel === 'widget' ? `Website widget${conversation.origin_domain ? ` on ${conversation.origin_domain}` : ''}` : 'Chat console'} · started ${formatRelativeTime(conversation.created_at)}`}
            />

            <Card className="max-w-3xl p-6">
                <ol className="grid gap-5">
                    {messages.map((message) =>
                        message.role === 'user' ? (
                            <li key={message.id} className="flex justify-end">
                                <p className="max-w-[85%] rounded-2xl rounded-br-sm bg-slate-100 px-4 py-2.5 text-sm whitespace-pre-line text-slate-900">
                                    {message.content}
                                </p>
                            </li>
                        ) : (
                            <li key={message.id} className="max-w-[90%]">
                                <div className="rounded-2xl rounded-tl-sm px-4 py-3 ring-1 ring-slate-200">
                                    {message.status === 'failed' ? (
                                        <p className="text-sm text-red-700">
                                            {message.error_message}
                                        </p>
                                    ) : (
                                        <MessageContent
                                            content={message.content}
                                            citations={message.citations}
                                            onCitationClick={setOpenCitation}
                                        />
                                    )}
                                    <CitationList
                                        citations={message.citations}
                                        onOpen={setOpenCitation}
                                    />
                                </div>
                                <div className="mt-1.5 flex gap-2">
                                    {message.is_unanswered && (
                                        <Badge tone="warning">
                                            Not in documents
                                        </Badge>
                                    )}
                                    {message.feedback === 'up' && (
                                        <Badge tone="success">Helpful</Badge>
                                    )}
                                    {message.feedback === 'down' && (
                                        <Badge tone="danger">Not helpful</Badge>
                                    )}
                                </div>
                            </li>
                        ),
                    )}
                </ol>
            </Card>

            <CitationDialog
                workspaceId={workspace.id}
                citation={openCitation}
                onClose={() => setOpenCitation(null)}
            />
        </>
    );
}
