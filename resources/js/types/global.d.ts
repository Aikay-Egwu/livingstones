import type { Auth } from '@/types/auth';

declare module 'react' {
    interface InputHTMLAttributes<T> {
        passwordrules?: string;
    }
}

declare module '@inertiajs/core' {
    export interface InertiaConfig {
        sharedPageProps: {
            name: string;
            childDateBounds: { min: string; max: string };
            auth: Auth;
            can: {
                manageContent: boolean;
                manageClasses: boolean;
                manageAccounts: boolean;
                manageAdmins: boolean;
                managePayments: boolean;
            };
            flash: {
                success: string | null;
                error: string | null;
            };
            sidebarOpen: boolean;
            [key: string]: unknown;
        };
    }
}
