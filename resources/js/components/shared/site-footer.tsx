import { Link, usePage } from '@inertiajs/react';
import { BrandLogo } from '@/components/shared/brand-logo';
import { Container } from '@/components/shared/container';
import { mainNavigation, publicPaths } from '@/lib/public-paths';

const socialLabels = {
    instagram: 'Instagram',
    facebook: 'Facebook',
    tiktok: 'TikTok',
    youtube: 'YouTube',
} as const;

export function SiteFooter() {
    const { site } = usePage().props;
    const socials = Object.entries(site.social) as [
        keyof typeof socialLabels,
        string,
    ][];
    const hasContact =
        site.phone || site.email || site.address || site.officeHours;

    return (
        <footer className="border-t bg-muted/40">
            <Container className="grid gap-10 py-12 md:grid-cols-3">
                <div className="space-y-3">
                    <BrandLogo />
                    <p className="max-w-xs text-sm text-muted-foreground">
                        {site.tagline}
                    </p>
                </div>

                <nav aria-label="Navigasi footer">
                    <h2 className="mb-3 text-sm font-semibold">Jelajahi</h2>
                    <ul className="space-y-2 text-sm">
                        {mainNavigation.map((item) => (
                            <li key={item.href}>
                                <Link
                                    href={item.href}
                                    className="text-muted-foreground hover:text-foreground focus-visible:underline focus-visible:outline-none"
                                >
                                    {item.label}
                                </Link>
                            </li>
                        ))}
                    </ul>
                </nav>

                <div>
                    <h2 className="mb-3 text-sm font-semibold">Kontak</h2>
                    {hasContact ? (
                        <address className="space-y-2 text-sm text-muted-foreground not-italic">
                            {site.address && (
                                <p className="whitespace-pre-line">
                                    {site.address}
                                </p>
                            )}
                            {site.phone && (
                                <p>
                                    Telepon:{' '}
                                    <a
                                        href={`tel:${site.phone.replace(/[^0-9+]/g, '')}`}
                                        className="hover:text-foreground"
                                    >
                                        {site.phone}
                                    </a>
                                </p>
                            )}
                            {site.email && (
                                <p>
                                    Email:{' '}
                                    <a
                                        href={`mailto:${site.email}`}
                                        className="hover:text-foreground"
                                    >
                                        {site.email}
                                    </a>
                                </p>
                            )}
                            {site.officeHours && (
                                <p className="whitespace-pre-line">
                                    {site.officeHours}
                                </p>
                            )}
                        </address>
                    ) : (
                        <p className="text-sm text-muted-foreground">
                            Kirim pertanyaan lewat halaman kontak atau formulir
                            di setiap listing.
                        </p>
                    )}
                    {socials.length > 0 && (
                        <ul className="mt-4 flex flex-wrap gap-3 text-sm">
                            {socials.map(([network, url]) => (
                                <li key={network}>
                                    <a
                                        href={url}
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        className="text-muted-foreground underline-offset-4 hover:text-foreground hover:underline"
                                    >
                                        {socialLabels[network]}
                                    </a>
                                </li>
                            ))}
                        </ul>
                    )}
                </div>
            </Container>
            <div className="border-t">
                <Container className="py-4 text-xs text-muted-foreground">
                    © Sodekat. Semua informasi listing dapat berubah
                    sewaktu-waktu.{' '}
                    <Link
                        href={publicPaths.privacy}
                        className="underline-offset-4 hover:text-foreground hover:underline"
                    >
                        Kebijakan privasi
                    </Link>
                </Container>
            </div>
        </footer>
    );
}
