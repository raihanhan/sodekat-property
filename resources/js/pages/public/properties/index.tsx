import { Link } from '@inertiajs/react';
import { AlertCircle, SearchX } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { Container } from '@/components/shared/container';
import { Seo } from '@/components/shared/seo';
import {
    CATALOG_FORM_ID,
    CatalogFilters,
    submitCatalogForm,
} from '@/components/properties/catalog-filters';
import { CatalogPagination } from '@/components/properties/catalog-pagination';
import { PropertyCard } from '@/components/properties/property-card';
import { useNavigationLoading } from '@/hooks/use-navigation-loading';
import { publicPaths } from '@/lib/public-paths';
import { cn } from '@/lib/utils';
import type {
    SeoData,
    CatalogFilterValues,
    CatalogOptions,
    CatalogPagination as CatalogPaginationData,
    PropertyCard as PropertyCardData,
} from '@/types';

type CatalogPageProps = {
    seo: SeoData;
    filters: CatalogFilterValues;
    filterErrors: Partial<Record<string, string>>;
    options: CatalogOptions;
    results: {
        items: PropertyCardData[];
        total: number;
        groupedPriceSort: boolean;
    };
    pagination: CatalogPaginationData;
};

export default function PropertyCatalog({
    seo,
    filters,
    filterErrors,
    options,
    results,
    pagination,
}: CatalogPageProps) {
    const loading = useNavigationLoading();
    const errorMessages = Object.values(filterErrors).filter(
        (message): message is string => Boolean(message),
    );

    return (
        <>
            <Seo seo={seo} />
            <div className="border-b bg-secondary/60">
                <Container className="py-8">
                    <h1 className="text-2xl font-bold tracking-tight sm:text-3xl">
                        Properti dijual dan disewakan
                    </h1>
                    <p className="mt-1 text-muted-foreground">
                        Saring berdasarkan lokasi, tipe, harga, dan fasilitas.
                    </p>
                </Container>
            </div>

            <Container className="grid gap-8 py-8 lg:grid-cols-[18rem_1fr]">
                <aside>
                    <CatalogFilters
                        // Remount when the applied filters change so uncontrolled fields reflect the URL.
                        key={JSON.stringify(filters)}
                        filters={filters}
                        options={options}
                        errors={filterErrors}
                    />
                </aside>

                <section
                    aria-labelledby="results-heading"
                    aria-busy={loading}
                    className="min-w-0"
                >
                    {errorMessages.length > 0 && (
                        <div
                            role="alert"
                            className="mb-6 flex gap-3 rounded-lg border border-destructive/40 bg-destructive/5 p-4 text-sm"
                        >
                            <AlertCircle
                                className="mt-0.5 size-4 shrink-0 text-destructive"
                                aria-hidden="true"
                            />
                            <div>
                                <p className="font-medium">
                                    Beberapa filter tidak valid dan diabaikan.
                                </p>
                                <ul className="mt-1 list-disc pl-5 text-muted-foreground">
                                    {errorMessages.map((message) => (
                                        <li key={message}>{message}</li>
                                    ))}
                                </ul>
                            </div>
                        </div>
                    )}

                    <div className="mb-6 flex flex-wrap items-end justify-between gap-4">
                        <div>
                            <h2
                                id="results-heading"
                                className="font-semibold"
                                aria-live="polite"
                            >
                                {results.total} properti ditemukan
                            </h2>
                            {pagination.from !== null &&
                                pagination.to !== null && (
                                    <p className="text-sm text-muted-foreground">
                                        Menampilkan {pagination.from}–
                                        {pagination.to}
                                    </p>
                                )}
                        </div>
                        <div className="flex items-center gap-2">
                            <label
                                htmlFor="catalog-sort"
                                className="text-sm font-medium"
                            >
                                Urutkan
                            </label>
                            <select
                                id="catalog-sort"
                                name="sort"
                                form={CATALOG_FORM_ID}
                                defaultValue={filters.sort}
                                onChange={() => {
                                    const form =
                                        document.getElementById(
                                            CATALOG_FORM_ID,
                                        );

                                    if (form instanceof HTMLFormElement) {
                                        submitCatalogForm(form);
                                    }
                                }}
                                className="h-9 rounded-md border border-input bg-background px-2 text-sm shadow-xs focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none"
                            >
                                {options.sorts.map((option) => (
                                    <option
                                        key={option.value}
                                        value={option.value}
                                    >
                                        {option.label}
                                    </option>
                                ))}
                            </select>
                        </div>
                    </div>

                    {results.groupedPriceSort && (
                        <p className="mb-4 rounded-md bg-accent px-3 py-2 text-sm text-accent-foreground">
                            Harga diurutkan per kelompok: properti dijual, sewa
                            bulanan, lalu sewa tahunan. Harga bulanan dan
                            tahunan tidak dibandingkan langsung.
                        </p>
                    )}

                    <div
                        className={cn(
                            'transition-opacity',
                            loading && 'pointer-events-none opacity-50',
                        )}
                    >
                        {results.items.length > 0 ? (
                            <ul className="grid gap-6 sm:grid-cols-2 xl:grid-cols-3">
                                {results.items.map((property) => (
                                    <li key={property.slug}>
                                        <PropertyCard property={property} />
                                    </li>
                                ))}
                            </ul>
                        ) : (
                            <div className="flex flex-col items-center rounded-xl border border-dashed p-10 text-center">
                                <SearchX
                                    className="size-8 text-muted-foreground"
                                    aria-hidden="true"
                                />
                                <p className="mt-3 font-medium">
                                    Tidak ada properti yang cocok.
                                </p>
                                <p className="mt-1 text-sm text-muted-foreground">
                                    Coba longgarkan atau hapus beberapa filter.
                                </p>
                                <Button
                                    asChild
                                    variant="outline"
                                    className="mt-4"
                                >
                                    <Link href={publicPaths.catalog}>
                                        Hapus semua filter
                                    </Link>
                                </Button>
                            </div>
                        )}
                    </div>

                    <CatalogPagination pagination={pagination} />
                </section>
            </Container>
        </>
    );
}
