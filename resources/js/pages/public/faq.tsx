import { Link } from '@inertiajs/react';
import { ChevronDown } from 'lucide-react';
import { Container } from '@/components/shared/container';
import { Seo } from '@/components/shared/seo';
import { PageHeader } from '@/components/shared/page-header';
import { publicPaths } from '@/lib/public-paths';
import type { FaqItem, SeoData } from '@/types';

export default function Faq({ seo, faqs }: { seo: SeoData; faqs: FaqItem[] }) {
    return (
        <>
            <Seo seo={seo} />
            <PageHeader title="Pertanyaan yang sering diajukan" />
            <Container className="max-w-3xl py-12">
                {faqs.length > 0 ? (
                    <div className="divide-y rounded-xl border">
                        {faqs.map((faq) => (
                            <details key={faq.id} className="group px-5 py-4">
                                <summary className="flex cursor-pointer list-none items-center justify-between gap-4 rounded-md font-medium focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none [&::-webkit-details-marker]:hidden">
                                    {faq.question}
                                    <ChevronDown
                                        className="size-4 shrink-0 transition-transform group-open:rotate-180"
                                        aria-hidden="true"
                                    />
                                </summary>
                                <p className="mt-3 text-sm whitespace-pre-line text-muted-foreground">
                                    {faq.answer}
                                </p>
                            </details>
                        ))}
                    </div>
                ) : (
                    <p className="text-muted-foreground">
                        Belum ada pertanyaan yang ditampilkan.
                    </p>
                )}
                <p className="mt-8 text-sm text-muted-foreground">
                    Tidak menemukan jawaban?{' '}
                    <Link
                        href={publicPaths.contact}
                        className="font-semibold text-primary hover:underline"
                    >
                        Kirim pertanyaan kepada kami
                    </Link>
                    .
                </p>
            </Container>
        </>
    );
}
