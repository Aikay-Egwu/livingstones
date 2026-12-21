export type UserRole = 'parent' | 'staff' | 'admin';

export type User = {
    id: number;
    name: string;
    email: string;
    avatar?: string;
    email_verified_at: string | null;
    role: UserRole;
    phone: string | null;
    whatsapp: string | null;
    location: string | null;
    two_factor_enabled?: boolean;
    created_at: string;
    updated_at: string;
    [key: string]: unknown;
};

/** The signed-in student (child) exposed through the auth.child prop. */
export type StudentUser = {
    id: number;
    name: string;
};

export type Auth = {
    user: User;
    child: StudentUser | null;
};

export type Passkey = {
    id: number;
    name: string;
    authenticator: string | null;
    created_at_diff: string;
    last_used_at_diff: string | null;
};

export type TwoFactorSetupData = {
    svg: string;
    url: string;
};

export type TwoFactorSecretKey = {
    secretKey: string;
};
