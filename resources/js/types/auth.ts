export type User = {
    id: number;
    name: string;
    email: string;
    is_admin: boolean;
    is_sandbox: boolean;
};

export type Auth = {
    user: User | null;
    can: {
        manageBranding: boolean;
        viewAiUsage: boolean;
    };
};
