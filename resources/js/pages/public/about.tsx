import { Link } from '@inertiajs/react';
import { Button } from '@/components/ui/button';
import { Container } from '@/components/shared/container';
import { Seo } from '@/components/shared/seo';
import { PageHeader } from '@/components/shared/page-header';
import { publicPaths } from '@/lib/public-paths';
import type { SeoData } from '@/types';

export default function About({
    seo,
    content,
}: {
    seo: SeoData;
    content: string;
}) {
    const paragraphs = content
        .split(/\n\s*\n/)
        .filter((paragraph) => paragraph.trim() !== '');

    return (
        <>
            <Seo seo={seo} />
            <PageHeader title="Tentang Sodekat" />
            <Container className="max-w-3xl py-12">
                <div className="space-y-4 text-lg leading-relaxed text-muted-foreground">
                    {paragraphs.map((paragraph, index) => (
                        <p key={index} className="whitespace-pre-line">
                            {paragraph}
                        </p>
                    ))}
                </div>
                <div className="mt-10 flex flex-wrap gap-3">
                    <Button asChild>
                        <Link href={publicPaths.catalog}>Lihat properti</Link>
                    </Button>
                    <Button asChild variant="outline">
                        <Link href={publicPaths.contact}>Hubungi kami</Link>
                    </Button>
                </div>
            </Container>
        </>
    );
}
