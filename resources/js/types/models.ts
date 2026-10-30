export type Brand = {
    name: string;
    primaryColor: string;
    foregroundColor: string;
    logoUrl: string | null;
    supportEmail: string | null;
    isPreview: boolean;
};

export type WorkspaceSummary = {
    id: number;
    name: string;
    brand_color: string;
    logo_url: string | null;
};

export type Workspace = WorkspaceSummary & {
    owner_id: number;
    public_key: string;
    assistant_name: string;
    welcome_message: string;
    allowed_domains: string[];
    is_sample: boolean;
    created_at: string;
    updated_at: string;
};

export type Permission = {
    allowed: boolean;
    message: string | null;
};

export type Toast = {
    type: 'success' | 'error';
    message: string;
};

export type DocumentStatus = 'queued' | 'processing' | 'ready' | 'failed';

export type DocumentItem = {
    id: number;
    title: string;
    source_type: 'upload' | 'url';
    source_url: string | null;
    original_filename: string | null;
    format: string;
    size_bytes: number | null;
    status: DocumentStatus;
    status_label: string;
    error_message: string | null;
    page_count: number | null;
    chunk_count: number;
    character_count: number;
    is_sample: boolean;
    processed_at: string | null;
    created_at: string | null;
};

export type DocumentChunkItem = {
    id: number;
    chunk_index: number;
    page_number: number | null;
    content: string;
    token_count: number;
};

export type ResourceCollection<T> = {
    data: T[];
};

export type Citation = {
    marker: number;
    chunk_id: number;
    document_id: number;
    document_title: string;
    page_number: number | null;
    excerpt: string;
};

export type ChatMessageItem = {
    id: number;
    role: 'user' | 'assistant';
    content: string;
    status: 'pending' | 'streaming' | 'complete' | 'failed';
    citations: Citation[];
    is_unanswered: boolean;
    feedback: 'up' | 'down' | null;
    error_message: string | null;
    created_at: string | null;
};

export type ConversationSummary = {
    id: number;
    title: string | null;
    last_message_at: string | null;
};
