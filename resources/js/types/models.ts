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
