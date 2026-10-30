import { Link, router } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';
import type { FormEvent, KeyboardEvent } from 'react';
import { AppHead } from '@/components/app-head';
import {
    CitationDialog,
    CitationList,
} from '@/components/chat/citation-dialog';
import { FeedbackButtons } from '@/components/chat/feedback-buttons';
import { MessageContent } from '@/components/chat/message-content';
import { AlertIcon, PlusIcon, SendIcon, TrashIcon } from '@/components/icons';
import { WorkspaceAvatar } from '@/components/workspace-avatar';
import { Alert } from '@/components/ui/alert';
import { Badge } from '@/components/ui/badge';
import { ButtonLink, Button } from '@/components/ui/button';
import { Dialog } from '@/components/ui/dialog';
import { useAnswerStream } from '@/hooks/use-answer-stream';
import { formatRelativeTime } from '@/lib/format';
import { requestJson } from '@/lib/http';
import { cn } from '@/lib/utils';
import {
    destroy as destroyConversation,
    index as chatIndex,
    show as chatShow,
} from '@/routes/workspaces/chat';
import { store as storeMessage } from '@/routes/workspaces/chat/messages';
import { index as documentsIndex } from '@/routes/workspaces/documents';
import {
    feedback as feedbackRoute,
    stream as streamRoute,
} from '@/routes/workspaces/messages';
import type {
    ChatMessageItem,
    Citation,
    ConversationSummary,
    Workspace,
} from '@/types';

type ChatPageProps = {
    workspace: Workspace;
    conversations: ConversationSummary[];
    conversation: { id: number; title: string | null } | null;
    messages: ChatMessageItem[];
    starterQuestions: string[];
    hasReadyDocuments: boolean;
};

type SendResponse = {
    conversation: { id: number; title: string };
    question: ChatMessageItem;
    answer: ChatMessageItem;
    stream_url: string;
};

let temporaryId = -1;

function TypingDots() {
    return (
        <span
            className="inline-flex items-center gap-1 py-1"
            aria-label="Thinking"
        >
            {[0, 150, 300].map((delay) => (
                <span
                    key={delay}
                    className="size-1.5 animate-bounce rounded-full bg-slate-400"
                    style={{ animationDelay: `${delay}ms` }}
                />
            ))}
        </span>
    );
}

function ConversationList({
    workspaceId,
    conversations,
    activeId,
    onDelete,
}: {
    workspaceId: number;
    conversations: ConversationSummary[];
    activeId: number | null;
    onDelete: (conversation: ConversationSummary) => void;
}) {
    return (
        <aside className="hidden w-64 shrink-0 flex-col gap-3 lg:flex">
            <ButtonLink
                href={chatIndex(workspaceId)}
                variant="secondary"
                icon={<PlusIcon className="size-4" />}
            >
                New chat
            </ButtonLink>
            <p className="px-1 pt-2 text-xs font-semibold tracking-wide text-slate-400 uppercase">
                History
            </p>
            {conversations.length === 0 ? (
                <p className="px-1 text-sm text-slate-500">
                    Your test conversations will appear here.
                </p>
            ) : (
                <ul className="grid gap-0.5 overflow-y-auto">
                    {conversations.map((conversation) => (
                        <li key={conversation.id} className="group relative">
                            <Link
                                href={chatShow([workspaceId, conversation.id])}
                                className={cn(
                                    'block rounded-lg px-3 py-2 pr-9 text-sm transition',
                                    conversation.id === activeId
                                        ? 'bg-brand-soft font-medium text-brand-strong'
                                        : 'text-slate-600 hover:bg-slate-100',
                                )}
                            >
                                <span className="block truncate">
                                    {conversation.title ?? 'Untitled chat'}
                                </span>
                                <span className="block text-xs text-slate-400">
                                    {formatRelativeTime(
                                        conversation.last_message_at,
                                    )}
                                </span>
                            </Link>
                            <button
                                type="button"
                                onClick={() => onDelete(conversation)}
                                aria-label="Delete conversation"
                                className="absolute top-2.5 right-2 hidden rounded p-1 text-slate-400 group-hover:block hover:bg-red-50 hover:text-red-600"
                            >
                                <TrashIcon className="size-4" />
                            </button>
                        </li>
                    ))}
                </ul>
            )}
        </aside>
    );
}

export default function ChatPage({
    workspace,
    conversations,
    conversation,
    messages: initialMessages,
    starterQuestions,
    hasReadyDocuments,
}: ChatPageProps) {
    const [messages, setMessages] = useState(initialMessages);
    const [conversationId, setConversationId] = useState(
        conversation?.id ?? null,
    );
    const [draft, setDraft] = useState('');
    const [sending, setSending] = useState(false);
    const [error, setError] = useState<string | null>(null);
    const [openCitation, setOpenCitation] = useState<Citation | null>(null);
    const [deleting, setDeleting] = useState<ConversationSummary | null>(null);
    const scrollRef = useRef<HTMLDivElement>(null);
    const textareaRef = useRef<HTMLTextAreaElement>(null);
    const startedNewConversation = useRef(false);

    // A different conversation was opened: replace local state with the server's.
    useEffect(() => {
        setMessages(initialMessages);
        setConversationId(conversation?.id ?? null);
        setError(null);
    }, [conversation?.id]); // eslint-disable-line react-hooks/exhaustive-deps

    const { follow } = useAnswerStream({
        onDelta: (messageId, offset, text) =>
            setMessages((current) =>
                current.map((message) =>
                    message.id === messageId
                        ? {
                              ...message,
                              status: 'streaming',
                              content: message.content.slice(0, offset) + text,
                          }
                        : message,
                ),
            ),
        onDone: (finished) => {
            setMessages((current) =>
                current.map((message) =>
                    message.id === finished.id ? finished : message,
                ),
            );

            if (startedNewConversation.current && conversationId) {
                startedNewConversation.current = false;
                router.visit(chatShow.url([workspace.id, conversationId]), {
                    replace: true,
                    preserveScroll: true,
                    preserveState: true,
                });
            } else {
                router.reload({ only: ['conversations'] });
            }
        },
    });

    // Resume answers that were still being generated when the page loaded.
    useEffect(() => {
        initialMessages
            .filter(
                (message) =>
                    message.role === 'assistant' &&
                    (message.status === 'pending' ||
                        message.status === 'streaming'),
            )
            .forEach((message) =>
                follow(message.id, streamRoute.url([workspace.id, message.id])),
            );
    }, [initialMessages, follow, workspace.id]);

    useEffect(() => {
        scrollRef.current?.scrollTo({
            top: scrollRef.current.scrollHeight,
            behavior: 'smooth',
        });
    }, [messages]);

    const isAnswering = messages.some(
        (message) =>
            message.status === 'pending' || message.status === 'streaming',
    );

    async function send(question: string) {
        const content = question.trim();

        if (!content || sending || isAnswering) {
            return;
        }

        setError(null);
        setSending(true);
        setDraft('');

        const questionId = temporaryId--;
        const answerId = temporaryId--;
        setMessages((current) => [
            ...current,
            {
                id: questionId,
                role: 'user',
                content,
                status: 'complete',
                citations: [],
                is_unanswered: false,
                feedback: null,
                error_message: null,
                created_at: null,
            },
            {
                id: answerId,
                role: 'assistant',
                content: '',
                status: 'pending',
                citations: [],
                is_unanswered: false,
                feedback: null,
                error_message: null,
                created_at: null,
            },
        ]);

        const result = await requestJson<SendResponse>(
            'POST',
            storeMessage.url(workspace.id),
            { content, conversation_id: conversationId },
        );
        setSending(false);

        if (!result.ok || !result.data) {
            setMessages((current) =>
                current.filter(
                    (message) =>
                        message.id !== questionId && message.id !== answerId,
                ),
            );
            setDraft(content);
            setError(result.message);

            return;
        }

        const { data } = result;

        if (conversationId === null) {
            startedNewConversation.current = true;
            setConversationId(data.conversation.id);
        }

        setMessages((current) =>
            current.map((message) => {
                if (message.id === questionId) {
                    return data.question;
                }

                return message.id === answerId ? data.answer : message;
            }),
        );
        follow(data.answer.id, data.stream_url);
    }

    function onSubmit(event: FormEvent) {
        event.preventDefault();
        void send(draft);
    }

    function onKeyDown(event: KeyboardEvent<HTMLTextAreaElement>) {
        if (event.key === 'Enter' && !event.shiftKey) {
            event.preventDefault();
            void send(draft);
        }
    }

    function retryAfter(answer: ChatMessageItem) {
        const index = messages.findIndex((message) => message.id === answer.id);
        const question = messages
            .slice(0, index)
            .reverse()
            .find((message) => message.role === 'user');

        if (question) {
            void send(question.content);
        }
    }

    return (
        <>
            <AppHead title={`Chat · ${workspace.name}`} />

            <div className="flex h-[calc(100vh-8rem)] min-h-[32rem] gap-6 lg:h-[calc(100vh-5rem)]">
                <ConversationList
                    workspaceId={workspace.id}
                    conversations={conversations}
                    activeId={conversationId}
                    onDelete={setDeleting}
                />

                <section className="flex min-w-0 flex-1 flex-col overflow-hidden rounded-xl bg-white shadow-sm ring-1 ring-slate-200">
                    <header className="flex items-center gap-3 border-b border-slate-100 px-5 py-3">
                        <WorkspaceAvatar workspace={workspace} />
                        <div className="min-w-0 flex-1">
                            <p className="truncate text-sm font-semibold text-slate-900">
                                {workspace.assistant_name}
                            </p>
                            <p className="text-xs text-slate-500">
                                Test console · answers only from{' '}
                                {workspace.name}'s documents
                            </p>
                        </div>
                        <ButtonLink
                            href={chatIndex(workspace.id)}
                            variant="ghost"
                            size="sm"
                            className="lg:hidden"
                            icon={<PlusIcon className="size-4" />}
                        >
                            New
                        </ButtonLink>
                    </header>

                    <div
                        ref={scrollRef}
                        className="flex-1 overflow-y-auto bg-slate-50/60 px-4 py-6 sm:px-6"
                        aria-live="polite"
                    >
                        {!hasReadyDocuments && (
                            <Alert
                                tone="warning"
                                title="No documents are ready yet"
                                className="mx-auto mb-6 max-w-2xl"
                                action={
                                    <ButtonLink
                                        href={documentsIndex(workspace.id)}
                                        size="sm"
                                        variant="secondary"
                                    >
                                        Add documents
                                    </ButtonLink>
                                }
                            >
                                The assistant can only answer from processed
                                documents, so every question will go unanswered
                                for now.
                            </Alert>
                        )}

                        {messages.length === 0 ? (
                            <div className="mx-auto flex max-w-xl flex-col items-center pt-8 text-center">
                                <WorkspaceAvatar
                                    workspace={workspace}
                                    className="size-14 text-xl"
                                />
                                <p className="mt-4 text-base text-slate-700">
                                    {workspace.welcome_message}
                                </p>
                                {starterQuestions.length > 0 && (
                                    <div className="mt-8 grid w-full gap-2 sm:grid-cols-2">
                                        {starterQuestions.map((question) => (
                                            <button
                                                key={question}
                                                type="button"
                                                onClick={() =>
                                                    void send(question)
                                                }
                                                className="rounded-xl bg-white px-4 py-3 text-left text-sm text-slate-700 shadow-sm ring-1 ring-slate-200 transition hover:ring-brand"
                                            >
                                                {question}
                                            </button>
                                        ))}
                                    </div>
                                )}
                            </div>
                        ) : (
                            <ol className="mx-auto grid max-w-3xl gap-6">
                                {messages.map((message) =>
                                    message.role === 'user' ? (
                                        <li
                                            key={message.id}
                                            className="flex justify-end"
                                        >
                                            <p className="max-w-[85%] rounded-2xl rounded-br-sm bg-brand px-4 py-2.5 text-sm whitespace-pre-line text-brand-foreground">
                                                {message.content}
                                            </p>
                                        </li>
                                    ) : (
                                        <li
                                            key={message.id}
                                            className="flex gap-3"
                                        >
                                            <WorkspaceAvatar
                                                workspace={workspace}
                                                className="mt-1 size-7 text-xs"
                                            />
                                            <div className="max-w-[85%] min-w-0 flex-1">
                                                <div
                                                    className={cn(
                                                        'rounded-2xl rounded-tl-sm bg-white px-4 py-3 text-slate-800 shadow-sm ring-1',
                                                        message.status ===
                                                            'failed'
                                                            ? 'ring-red-200'
                                                            : 'ring-slate-200',
                                                    )}
                                                >
                                                    {message.status ===
                                                    'failed' ? (
                                                        <div className="flex items-start gap-2 text-sm text-red-700">
                                                            <AlertIcon className="mt-0.5 size-4 shrink-0" />
                                                            <div>
                                                                <p>
                                                                    {message.error_message ??
                                                                        'The assistant could not answer.'}
                                                                </p>
                                                                <button
                                                                    type="button"
                                                                    onClick={() =>
                                                                        retryAfter(
                                                                            message,
                                                                        )
                                                                    }
                                                                    className="mt-1 font-medium underline underline-offset-2"
                                                                >
                                                                    Try again
                                                                </button>
                                                            </div>
                                                        </div>
                                                    ) : message.content ===
                                                      '' ? (
                                                        <TypingDots />
                                                    ) : (
                                                        <MessageContent
                                                            content={
                                                                message.content
                                                            }
                                                            citations={
                                                                message.citations
                                                            }
                                                            onCitationClick={
                                                                setOpenCitation
                                                            }
                                                        />
                                                    )}
                                                    {message.status ===
                                                        'complete' && (
                                                        <CitationList
                                                            citations={
                                                                message.citations
                                                            }
                                                            onOpen={
                                                                setOpenCitation
                                                            }
                                                        />
                                                    )}
                                                </div>
                                                {message.status ===
                                                    'complete' &&
                                                    message.id > 0 && (
                                                        <div className="mt-1 flex items-center gap-2">
                                                            <FeedbackButtons
                                                                url={feedbackRoute.url(
                                                                    [
                                                                        workspace.id,
                                                                        message.id,
                                                                    ],
                                                                )}
                                                                initial={
                                                                    message.feedback
                                                                }
                                                            />
                                                            {message.is_unanswered && (
                                                                <Badge tone="warning">
                                                                    Not in
                                                                    documents
                                                                </Badge>
                                                            )}
                                                        </div>
                                                    )}
                                            </div>
                                        </li>
                                    ),
                                )}
                            </ol>
                        )}
                    </div>

                    <form
                        onSubmit={onSubmit}
                        className="border-t border-slate-100 bg-white p-3 sm:p-4"
                    >
                        {error && (
                            <Alert tone="danger" className="mb-3">
                                {error}
                            </Alert>
                        )}
                        <div className="flex items-end gap-2 rounded-xl bg-slate-50 p-2 ring-1 ring-slate-200 focus-within:ring-2 focus-within:ring-brand">
                            <textarea
                                ref={textareaRef}
                                value={draft}
                                onChange={(event) =>
                                    setDraft(event.target.value)
                                }
                                onKeyDown={onKeyDown}
                                rows={1}
                                maxLength={1000}
                                placeholder={`Ask ${workspace.assistant_name} a question…`}
                                aria-label="Your question"
                                className="max-h-40 min-h-10 flex-1 resize-none border-0 bg-transparent px-2 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:ring-0 focus:outline-none"
                            />
                            <Button
                                type="submit"
                                loading={sending}
                                disabled={!draft.trim() || isAnswering}
                                aria-label="Send"
                                icon={<SendIcon className="size-4" />}
                            >
                                <span className="hidden sm:inline">Send</span>
                            </Button>
                        </div>
                        <p className="mt-2 px-1 text-xs text-slate-400">
                            Enter to send · Shift+Enter for a new line
                        </p>
                    </form>
                </section>
            </div>

            <CitationDialog
                workspaceId={workspace.id}
                citation={openCitation}
                onClose={() => setOpenCitation(null)}
            />

            <Dialog
                open={deleting !== null}
                onClose={() => setDeleting(null)}
                title="Delete this conversation?"
                description="It will also disappear from the conversations log in Insights."
                footer={
                    <>
                        <Button
                            variant="secondary"
                            onClick={() => setDeleting(null)}
                        >
                            Cancel
                        </Button>
                        <Button
                            variant="danger"
                            onClick={() => {
                                if (deleting) {
                                    router.delete(
                                        destroyConversation.url([
                                            workspace.id,
                                            deleting.id,
                                        ]),
                                        { onFinish: () => setDeleting(null) },
                                    );
                                }
                            }}
                        >
                            Delete
                        </Button>
                    </>
                }
            />
        </>
    );
}
