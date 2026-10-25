import { Link } from '@inertiajs/react';
import { ArrowRight } from 'lucide-react';
import { Container } from '@/components/shared/container';
import { PropertyCard } from '@/components/properties/property-card';
import { publicPaths } from '@/lib/public-paths';
import type { PropertyCard as PropertyCardData } from '@/types';

export function ListingsSection({
    heading,
    items,
}: {
    heading: string;
    items: PropertyCardData[];
}) {
    return (
        <section aria-labelledby="listings-heading" className="py-16">
            <Container>
                <div className="mb-8 flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <h2
                            id="listings-heading"
                            className="text-2xl font-bold tracking-tight sm:text-3xl"
                        >
                            {heading}
                        </h2>
                        <p className="mt-2 text-muted-foreground">
                            Listing pilihan yang masih tersedia.
                        </p>
                    </div>
                    <Link
                        href={publicPaths.catalog}
                        className="inline-flex items-center gap-1 rounded-md text-sm font-semibold text-primary hover:underline focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none"
                    >
                        Lihat semua properti
                        <ArrowRight className="size-4" aria-hidden="true" />
                    </Link>
                </div>

                {items.length > 0 ? (
                    <ul className="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                        {items.map((property) => (
                            <li key={property.slug} className="flex">
                                <div className="w-full">
                                    <PropertyCard property={property} />
                                </div>
                            </li>
                        ))}
                    </ul>
                ) : (
                    <div className="rounded-xl border border-dashed p-10 text-center">
                        <p className="font-medium">
                            Belum ada listing yang tersedia.
                        </p>
                        <p className="mt-1 text-sm text-muted-foreground">
                            Silakan kembali lagi nanti atau hubungi kami.
                        </p>
                    </div>
                )}
            </Container>
        </section>
    );
}
