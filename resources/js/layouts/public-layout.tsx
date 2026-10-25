import type { ReactNode } from 'react';
import { SiteFooter } from '@/components/shared/site-footer';
import { SiteHeader } from '@/components/shared/site-header';

export default function PublicLayout({ children }: { children: ReactNode }) {
    return (
        <div className="flex min-h-screen flex-col bg-background text-foreground">
            <a
                href="#konten-utama"
                className="sr-only z-50 rounded-md bg-primary px-4 py-2 text-primary-foreground focus:not-sr-only focus:fixed focus:top-3 focus:left-3"
            >
                Lewati ke konten utama
            </a>
            <SiteHeader />
            <main id="konten-utama" className="flex-1" tabIndex={-1}>
                {children}
            </main>
            <SiteFooter />
        </div>
    );
}
