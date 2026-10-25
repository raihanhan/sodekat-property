import { Link } from '@inertiajs/react';
import { ChevronDown } from 'lucide-react';
import { Container } from '@/components/shared/container';
import { publicPaths } from '@/lib/public-paths';
import type { FaqItem } from '@/types';

export function FaqSection({ faqs }: { faqs: FaqItem[] }) {
    if (faqs.length === 0) {
        return null;
    }

    return (
        <section aria-labelledby="faq-heading" className="py-16">
            <Container className="max-w-3xl">
                <h2
                    id="faq-heading"
                    className="text-2xl font-bold tracking-tight sm:text-3xl"
                >
                    Pertanyaan yang sering diajukan
                </h2>
                <div className="mt-8 divide-y rounded-xl border">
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
                <p className="mt-6 text-sm">
                    <Link
                        href={publicPaths.faq}
                        className="font-semibold text-primary hover:underline"
                    >
                        Lihat semua pertanyaan
                    </Link>
                </p>
            </Container>
        </section>
    );
}
