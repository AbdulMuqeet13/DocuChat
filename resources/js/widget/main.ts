/**
 * DocuChat embeddable widget.
 *
 * <script src="https://your-app/widget.js" data-key="ws_..." async></script>
 *
 * Self-contained (no imports from the app bundle) so it can be served as a
 * classic script on any website. Renders inside a Shadow DOM.
 */
import { styles } from './styles';

type Citation = {
    marker: number;
    document_title: string;
    page_number: number | null;
    excerpt: string;
};

type WidgetMessage = {
    id: number;
    role: 'user' | 'assistant';
    content: string;
    status: 'pending' | 'streaming' | 'complete' | 'failed';
    citations: Citation[];
    is_unanswered: boolean;
    feedback: 'up' | 'down' | null;
    error_message: string | null;
    token?: string;
};

type WidgetConfig = {
    name: string;
    assistant_name: string;
    welcome_message: string;
    brand_color: string;
    brand_foreground: string;
    logo_url: string | null;
    starter_questions: string[];
    powered_by: string;
};

type Boot = { key: string; base: string };

declare global {
    interface Window {
        __docuchatBoot?: { key?: string; base: string };
        __docuchatLoaded?: Record<string, boolean>;
    }
}

const ICONS = {
    chat: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12a8 8 0 0 1-11.6 7.1L4 20l1-4.4A8 8 0 1 1 21 12z"/></svg>',
    close: '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M18 6 6 18M6 6l12 12"/></svg>',
    send: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 2 11 13M22 2l-7 20-4-9-9-4z"/></svg>',
    up: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M7 10v11H4a1 1 0 0 1-1-1v-9a1 1 0 0 1 1-1zM7 10l4-7a2 2 0 0 1 2 2v4h5.5a2 2 0 0 1 2 2.3l-1.3 8A2 2 0 0 1 17.2 21H7"/></svg>',
    down: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 14V3h3a1 1 0 0 1 1 1v9a1 1 0 0 1-1 1zM17 14l-4 7a2 2 0 0 1-2-2v-4H5.5a2 2 0 0 1-2-2.3l1.3-8A2 2 0 0 1 6.8 3H17"/></svg>',
};

function resolveBoot(): Boot | null {
    const script = document.currentScript as HTMLScriptElement | null;

    if (script?.dataset.key) {
        return { key: script.dataset.key, base: new URL(script.src).origin };
    }

    const devBoot = window.__docuchatBoot;

    return devBoot?.key ? { key: devBoot.key, base: devBoot.base } : null;
}

function el<K extends keyof HTMLElementTagNameMap>(
    tag: K,
    className?: string,
    text?: string,
): HTMLElementTagNameMap[K] {
    const element = document.createElement(tag);

    if (className) {
        element.className = className;
    }

    if (text !== undefined) {
        element.textContent = text;
    }

    return element;
}

function storage(key: string, value?: string | null): string | null {
    try {
        if (value === null) {
            localStorage.removeItem(key);
        } else if (value !== undefined) {
            localStorage.setItem(key, value);
        }

        return localStorage.getItem(key);
    } catch {
        return null; // Storage can be blocked (private mode, sandboxed iframes).
    }
}

function visitorId(): string {
    const existing = storage('docuchat:visitor');

    if (existing && /^[A-Za-z0-9_-]{16,64}$/.test(existing)) {
        return existing;
    }

    const bytes = new Uint8Array(18);
    crypto.getRandomValues(bytes);
    const id = Array.from(bytes, (byte) =>
        byte.toString(16).padStart(2, '0'),
    ).join('');
    storage('docuchat:visitor', id);

    return id;
}

/**
 * Renders the small Markdown subset answers use, building DOM nodes (never innerHTML).
 */
function renderAnswer(
    container: HTMLElement,
    content: string,
    citations: Citation[],
    onMarker: (citation: Citation) => void,
): void {
    container.replaceChildren();
    const byMarker = new Map(
        citations.map((citation) => [citation.marker, citation]),
    );

    const inline = (parent: HTMLElement, text: string) => {
        for (const part of text.split(/(\*\*[^*]+\*\*|\[\d{1,2}\])/g)) {
            if (!part) {
                continue;
            }

            const marker = part.match(/^\[(\d{1,2})\]$/);

            if (part.startsWith('**') && part.endsWith('**')) {
                parent.append(el('strong', undefined, part.slice(2, -2)));
            } else if (marker) {
                const citation = byMarker.get(Number(marker[1]));

                if (citation) {
                    const chip = el('button', 'dc-marker', marker[1]);
                    chip.type = 'button';
                    chip.title = citation.document_title;
                    chip.addEventListener('click', () => onMarker(citation));
                    parent.append(chip);
                }
            } else {
                parent.append(document.createTextNode(part));
            }
        }
    };

    for (const block of content.split(/\n\s*\n/)) {
        const lines = block.split('\n').filter((line) => line.trim());

        if (lines.length === 0) {
            continue;
        }

        const bullet = /^\s*[-*•]\s+/;
        const numbered = /^\s*\d+[.)]\s+/;

        if (
            lines.every((line) => bullet.test(line)) ||
            lines.every((line) => numbered.test(line))
        ) {
            const list = el(bullet.test(lines[0]) ? 'ul' : 'ol');

            for (const line of lines) {
                const item = el('li');
                inline(item, line.replace(bullet, '').replace(numbered, ''));
                list.append(item);
            }

            container.append(list);
        } else {
            const paragraph = el('p');
            inline(paragraph, lines.join('\n'));
            paragraph.style.whiteSpace = 'pre-line';
            container.append(paragraph);
        }
    }
}

class DocuChatWidget {
    private root!: HTMLDivElement;
    private body!: HTMLDivElement;
    private textarea!: HTMLTextAreaElement;
    private sendButton!: HTMLButtonElement;
    private notice!: HTMLDivElement;
    private messages: WidgetMessage[] = [];
    private conversationId: number | null;
    private restored = false;
    private busy = false;
    private readonly visitor = visitorId();
    private readonly api: string;
    private readonly conversationKey: string;

    constructor(
        private readonly boot: Boot,
        private readonly config: WidgetConfig,
    ) {
        this.api = `${boot.base}/widget/v1/${encodeURIComponent(boot.key)}`;
        this.conversationKey = `docuchat:${boot.key}:conversation`;
        const stored = Number(storage(this.conversationKey));
        this.conversationId =
            Number.isInteger(stored) && stored > 0 ? stored : null;
    }

    mount(): void {
        const host = el('div');
        host.setAttribute('data-docuchat', '');
        const shadow = host.attachShadow({ mode: 'open' });
        const style = el('style');
        style.textContent = styles;

        this.root = el('div', 'dc-root');
        this.root.style.setProperty('--dc-brand', this.config.brand_color);
        this.root.style.setProperty(
            '--dc-on-brand',
            this.config.brand_foreground,
        );

        const panel = el('div', 'dc-panel');
        panel.setAttribute('role', 'dialog');
        panel.setAttribute('aria-label', this.config.assistant_name);
        panel.append(
            this.header(),
            this.messageArea(),
            this.composer(),
            this.footer(),
        );

        const launcher = el('button', 'dc-launcher');
        launcher.type = 'button';
        launcher.setAttribute(
            'aria-label',
            `Chat with ${this.config.assistant_name}`,
        );
        launcher.innerHTML = ICONS.chat;
        launcher.addEventListener('click', () => this.toggle());

        this.root.append(panel, launcher);
        this.root.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') {
                this.toggle(false);
            }
        });

        shadow.append(style, this.root);
        document.body.append(host);
        this.render();
    }

    private header(): HTMLElement {
        const header = el('div', 'dc-header');
        const avatar = el('div', 'dc-avatar');

        if (this.config.logo_url) {
            const image = el('img');
            image.src = this.config.logo_url;
            image.alt = '';
            avatar.append(image);
        } else {
            avatar.textContent = this.config.name.charAt(0).toUpperCase();
        }

        const title = el('div', 'dc-title');
        title.append(
            el('strong', undefined, this.config.assistant_name),
            el('span', undefined, `Answers from ${this.config.name}`),
        );

        const close = el('button', 'dc-icon-button');
        close.type = 'button';
        close.setAttribute('aria-label', 'Close chat');
        close.innerHTML = ICONS.close;
        close.addEventListener('click', () => this.toggle(false));

        header.append(avatar, title, close);

        return header;
    }

    private messageArea(): HTMLElement {
        this.body = el('div', 'dc-body');
        this.body.setAttribute('aria-live', 'polite');

        return this.body;
    }

    private composer(): HTMLElement {
        const wrapper = el('div');
        this.notice = el('div', 'dc-notice');
        this.notice.hidden = true;

        const form = el('form', 'dc-composer');
        this.textarea = el('textarea');
        this.textarea.rows = 1;
        this.textarea.maxLength = 1000;
        this.textarea.placeholder = 'Ask a question…';
        this.textarea.setAttribute('aria-label', 'Your question');
        this.textarea.addEventListener('input', () => this.updateSendButton());
        this.textarea.addEventListener('keydown', (event) => {
            if (event.key === 'Enter' && !event.shiftKey) {
                event.preventDefault();
                void this.send(this.textarea.value);
            }
        });

        this.sendButton = el('button', 'dc-send');
        this.sendButton.type = 'submit';
        this.sendButton.setAttribute('aria-label', 'Send');
        this.sendButton.innerHTML = ICONS.send;
        this.sendButton.disabled = true;

        form.addEventListener('submit', (event) => {
            event.preventDefault();
            void this.send(this.textarea.value);
        });
        form.append(this.textarea, this.sendButton);
        wrapper.append(this.notice, form);

        return wrapper;
    }

    private footer(): HTMLElement {
        return el('div', 'dc-footer', `Powered by ${this.config.powered_by}`);
    }

    private toggle(force?: boolean): void {
        const open = force ?? !this.root.classList.contains('dc-open');
        this.root.classList.toggle('dc-open', open);

        if (open) {
            void this.restore();
            setTimeout(() => this.textarea.focus(), 50);
        }
    }

    private async restore(): Promise<void> {
        if (this.restored || this.conversationId === null) {
            return;
        }

        this.restored = true;
        const response = await this.request(
            'GET',
            `/conversations/${this.conversationId}?visitor_id=${this.visitor}`,
        );

        if (!response.ok) {
            this.conversationId = null;
            storage(this.conversationKey, null);

            return;
        }

        const data = (await response.json()) as { messages: WidgetMessage[] };
        this.messages = data.messages;
        this.render();
        this.messages
            .filter(
                (message) =>
                    message.role === 'assistant' &&
                    (message.status === 'pending' ||
                        message.status === 'streaming') &&
                    message.token,
            )
            .forEach((message) =>
                this.follow(
                    message.id,
                    this.streamUrl(message.id, message.token as string),
                ),
            );
    }

    private request(
        method: string,
        path: string,
        body?: unknown,
    ): Promise<Response> {
        return fetch(`${this.api}${path}`, {
            method,
            headers: {
                Accept: 'application/json',
                ...(body ? { 'Content-Type': 'application/json' } : {}),
            },
            body: body ? JSON.stringify(body) : undefined,
            credentials: 'omit',
        });
    }

    private streamUrl(messageId: number, token: string): string {
        return `${this.api}/messages/${messageId}/stream?visitor_id=${this.visitor}&token=${token}`;
    }

    private async send(text: string): Promise<void> {
        const content = text.trim();

        if (!content || this.busy) {
            return;
        }

        this.busy = true;
        this.showNotice(null);
        this.textarea.value = '';
        this.updateSendButton();

        const placeholderQuestion: WidgetMessage = {
            id: -1,
            role: 'user',
            content,
            status: 'complete',
            citations: [],
            is_unanswered: false,
            feedback: null,
            error_message: null,
        };
        const placeholderAnswer: WidgetMessage = {
            id: -2,
            role: 'assistant',
            content: '',
            status: 'pending',
            citations: [],
            is_unanswered: false,
            feedback: null,
            error_message: null,
        };
        this.messages.push(placeholderQuestion, placeholderAnswer);
        this.render();

        try {
            const response = await this.request('POST', '/messages', {
                content,
                visitor_id: this.visitor,
                conversation_id: this.conversationId,
            });
            const data = await response.json().catch(() => ({}));

            if (!response.ok) {
                const firstError = data.errors
                    ? Object.values(
                          data.errors as Record<string, string[]>,
                      )[0]?.[0]
                    : undefined;
                throw new Error(
                    firstError ??
                        data.message ??
                        'Something went wrong. Please try again.',
                );
            }

            this.conversationId = data.conversation_id;
            storage(this.conversationKey, String(data.conversation_id));
            this.messages = this.messages.filter((message) => message.id > 0);
            this.messages.push(data.question, {
                ...data.answer,
                token: data.token,
            });
            this.render();
            this.follow(data.answer.id, data.stream_url);
        } catch (error) {
            this.messages = this.messages.filter((message) => message.id > 0);
            this.textarea.value = content;
            this.showNotice(
                error instanceof Error && error.message !== 'Failed to fetch'
                    ? error.message
                    : 'Could not reach the assistant. Check your connection.',
            );
            this.busy = false;
            this.render();
            this.updateSendButton();
        }
    }

    private follow(messageId: number, url: string): void {
        this.busy = true;
        const source = new EventSource(url);

        source.addEventListener('delta', (event) => {
            const { offset, text } = JSON.parse(
                (event as MessageEvent).data,
            ) as { offset: number; text: string };
            this.update(messageId, (message) => ({
                ...message,
                status: 'streaming',
                content: message.content.slice(0, offset) + text,
            }));
        });

        source.addEventListener('done', (event) => {
            source.close();
            const finished = JSON.parse(
                (event as MessageEvent).data,
            ) as WidgetMessage;
            this.update(messageId, (message) => ({
                ...finished,
                token: message.token,
            }));
            this.busy = false;
            this.updateSendButton();
        });

        source.onerror = () => {
            if (source.readyState === EventSource.CLOSED) {
                this.update(messageId, (message) => ({
                    ...message,
                    status: 'failed',
                    error_message: 'The connection was interrupted.',
                }));
                this.busy = false;
                this.updateSendButton();
            }
        };
    }

    private update(
        messageId: number,
        change: (message: WidgetMessage) => WidgetMessage,
    ): void {
        this.messages = this.messages.map((message) =>
            message.id === messageId ? change(message) : message,
        );
        this.render();
    }

    private async rate(
        message: WidgetMessage,
        value: 'up' | 'down',
    ): Promise<void> {
        const next = message.feedback === value ? null : value;
        this.update(message.id, (current) => ({ ...current, feedback: next }));

        const response = await this.request(
            'PUT',
            `/messages/${message.id}/feedback`,
            { visitor_id: this.visitor, token: message.token, feedback: next },
        );

        if (!response.ok) {
            this.update(message.id, (current) => ({
                ...current,
                feedback: message.feedback,
            }));
        }
    }

    private retry(answer: WidgetMessage): void {
        const index = this.messages.indexOf(answer);
        const question = this.messages
            .slice(0, index)
            .reverse()
            .find((message) => message.role === 'user');

        if (question) {
            void this.send(question.content);
        }
    }

    private showNotice(text: string | null): void {
        this.notice.hidden = text === null;
        this.notice.textContent = text ?? '';
    }

    private updateSendButton(): void {
        this.sendButton.disabled =
            this.busy || this.textarea.value.trim() === '';
    }

    private render(): void {
        const shouldStick =
            this.body.scrollHeight -
                this.body.scrollTop -
                this.body.clientHeight <
            80;
        this.body.replaceChildren();

        const welcome = el('div', 'dc-row dc-assistant');
        welcome.append(el('div', 'dc-bubble', this.config.welcome_message));
        this.body.append(welcome);

        if (
            this.messages.length === 0 &&
            this.config.starter_questions.length > 0
        ) {
            const starters = el('div', 'dc-starters');

            for (const question of this.config.starter_questions) {
                const button = el('button', 'dc-starter', question);
                button.type = 'button';
                button.addEventListener(
                    'click',
                    () => void this.send(question),
                );
                starters.append(button);
            }

            this.body.append(starters);
        }

        for (const message of this.messages) {
            this.body.append(
                message.role === 'user'
                    ? this.userRow(message)
                    : this.answerRow(message),
            );
        }

        if (shouldStick || this.messages.length > 0) {
            this.body.scrollTop = this.body.scrollHeight;
        }
    }

    private userRow(message: WidgetMessage): HTMLElement {
        const row = el('div', 'dc-row dc-user');
        row.append(el('div', 'dc-bubble', message.content));

        return row;
    }

    private answerRow(message: WidgetMessage): HTMLElement {
        const wrapper = el('div');
        const row = el('div', 'dc-row dc-assistant');
        const bubble = el('div', 'dc-bubble');
        row.append(bubble);
        wrapper.append(row);

        if (message.status === 'failed') {
            const error = el(
                'div',
                'dc-error',
                message.error_message ?? 'The assistant could not answer.',
            );
            const retry = el('button', undefined, 'Try again');
            retry.type = 'button';
            retry.addEventListener('click', () => this.retry(message));
            error.append(el('br'), retry);
            bubble.append(error);

            return wrapper;
        }

        if (message.content === '') {
            const typing = el('span', 'dc-typing');
            typing.setAttribute('aria-label', 'Thinking');
            typing.append(el('span'), el('span'), el('span'));
            bubble.append(typing);

            return wrapper;
        }

        const content = el('div');
        const sources = el('div', 'dc-sources');
        const excerpts = new Map<number, HTMLElement>();
        const toggleExcerpt = (citation: Citation) => {
            const excerpt = excerpts.get(citation.marker);

            if (excerpt) {
                excerpt.hidden = !excerpt.hidden;
            }
        };

        renderAnswer(
            content,
            message.content,
            message.citations,
            toggleExcerpt,
        );
        bubble.append(content);

        if (message.status === 'complete' && message.citations.length > 0) {
            sources.append(el('div', 'dc-sources-label', 'Sources'));

            for (const citation of message.citations) {
                const source = el(
                    'button',
                    'dc-source',
                    `[${citation.marker}] ${citation.document_title}${citation.page_number ? ` · p. ${citation.page_number}` : ''}`,
                );
                source.type = 'button';
                const excerpt = el('div', 'dc-excerpt', citation.excerpt);
                excerpt.hidden = true;
                excerpts.set(citation.marker, excerpt);
                source.addEventListener('click', () => toggleExcerpt(citation));
                sources.append(source, excerpt);
            }

            bubble.append(sources);
        }

        if (message.status === 'complete' && message.id > 0 && message.token) {
            const meta = el('div', 'dc-meta');

            for (const value of ['up', 'down'] as const) {
                const button = el('button', `dc-feedback dc-${value}`);
                button.type = 'button';
                button.innerHTML = ICONS[value];
                button.setAttribute(
                    'aria-label',
                    value === 'up' ? 'Helpful' : 'Not helpful',
                );
                button.setAttribute(
                    'aria-pressed',
                    String(message.feedback === value),
                );
                button.addEventListener(
                    'click',
                    () => void this.rate(message, value),
                );
                meta.append(button);
            }

            wrapper.append(meta);
        }

        return wrapper;
    }
}

async function start(): Promise<void> {
    const boot = resolveBoot();

    if (!boot) {
        console.warn('[DocuChat] Missing data-key on the widget script tag.');

        return;
    }

    window.__docuchatLoaded ??= {};

    if (window.__docuchatLoaded[boot.key]) {
        return;
    }

    window.__docuchatLoaded[boot.key] = true;

    try {
        const response = await fetch(
            `${boot.base}/widget/v1/${encodeURIComponent(boot.key)}/config`,
            { credentials: 'omit' },
        );

        if (!response.ok) {
            const data = await response.json().catch(() => ({}));
            console.warn(
                `[DocuChat] ${data.message ?? 'The chat widget could not be loaded.'}`,
            );

            return;
        }

        const widget = new DocuChatWidget(
            boot,
            (await response.json()) as WidgetConfig,
        );

        if (document.body) {
            widget.mount();
        } else {
            document.addEventListener('DOMContentLoaded', () => widget.mount());
        }
    } catch {
        console.warn('[DocuChat] The chat widget could not reach its server.');
    }
}

void start();
