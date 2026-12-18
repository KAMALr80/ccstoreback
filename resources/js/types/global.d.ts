import type { Auth } from '@/types/auth';

declare module '@inertiajs/core' {
    export interface InertiaConfig {
        sharedPageProps: {
            name: string;
            auth: Auth;
            sidebarOpen: boolean;
            storeTimezone: string;
            erpConnected: boolean;
            pendingUsers: number;
            [key: string]: unknown;
        };
    }
}
