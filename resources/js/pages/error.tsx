import { Head, Link } from '@inertiajs/react';
import { BrandLogo } from '@/components/shared/brand-logo';
import { Container } from '@/components/shared/container';
import { publicPaths } from '@/lib/public-paths';

const messages: Record<number, { title: string; description: string }> = {
    403: {
        title: 'Akses ditolak',
        description: 'Anda tidak memiliki izin untuk membuka halaman ini.',
    },
    404: {
        title: 'Halaman tidak ditemukan',
        description:
            'Halaman yang Anda cari tidak ada, sudah dipindahkan, atau tidak lagi tersedia.',
    },
    429: {
        title: 'Terlalu banyak permintaan',
        description: 'Silakan tunggu sebentar lalu coba lagi.',
    },
    500: {
        title: 'Terjadi kesalahan',
        description:
            'Maaf, terjadi kesalahan di server kami. Silakan coba lagi nanti.',
    },
    503: {
        title: 'Sedang dalam pemeliharaan',
        description:
            'Situs sedang diperbarui. Silakan kembali beberapa saat lagi.',
    },
};

/**
 * Rendered by the exception handler, possibly without the shared page props
 * (for example when no route matched), so it depends on none of them.
 */
export default function Error({ status }: { status: number }) {
    const message = messages[status] ?? messages[500];

    return (
        <div className="flex min-h-screen flex-col bg-background text-foreground">
            <Head title={message.title}>
                <meta head-key="robots" name="robots" content="noindex" />
            </Head>
            <header className="border-b">
                <Container className="flex h-16 items-center">
                    <Link
                        href={publicPaths.home}
                        aria-label="Sodekat, ke beranda"
                    >
                        <BrandLogo />
                    </Link>
                </Container>
            </header>
            <main className="flex flex-1 items-center">
                <Container className="max-w-xl py-16 text-center">
                    <p className="text-sm font-semibold text-primary">
                        Kesalahan {status}
                    </p>
                    <h1 className="mt-2 text-3xl font-bold tracking-tight">
                        {message.title}
                    </h1>
                    <p className="mt-3 text-muted-foreground">
                        {message.description}
                    </p>
                    <div className="mt-8 flex flex-wrap justify-center gap-3">
                        <Link
                            href={publicPaths.home}
                            className="rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground hover:bg-primary/90"
                        >
                            Ke beranda
                        </Link>
                        <Link
                            href={publicPaths.catalog}
                            className="rounded-md border px-4 py-2 text-sm font-medium hover:bg-accent"
                        >
                            Lihat properti
                        </Link>
                    </div>
                </Container>
            </main>
        </div>
    );
}
