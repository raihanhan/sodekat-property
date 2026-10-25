import type { Auth } from '@/types/auth';
import type { SiteProfile } from '@/types/public';

declare module '@inertiajs/core' {
    export interface InertiaConfig {
        sharedPageProps: {
            name: string;
            auth: Auth;
            site: SiteProfile;
            [key: string]: unknown;
        };
    }
}
