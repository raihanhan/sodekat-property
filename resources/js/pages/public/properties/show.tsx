import { Link } from '@inertiajs/react';
import { ChevronRight, ExternalLink, MapPin } from 'lucide-react';
import { Badge } from '@/components/ui/badge';
import { Container } from '@/components/shared/container';
import { Seo } from '@/components/shared/seo';
import { InquiryForm } from '@/components/inquiries/inquiry-form';
import { AmenityIcon } from '@/components/properties/amenity-icon';
import { MortgageCalculator } from '@/components/properties/mortgage-calculator';
import { PropertyCard } from '@/components/properties/property-card';
import { PropertyContactCard } from '@/components/properties/property-contact-card';
import { PropertyGallery } from '@/components/properties/property-gallery';
import { publicPaths } from '@/lib/public-paths';
import type {
    PropertyCard as PropertyCardData,
    PropertyDetail,
    SeoData,
} from '@/types';

type PropertyShowProps = {
    seo: SeoData;
    property: PropertyDetail;
    related: PropertyCardData[];
    inquiryUrl: string;
};

export default function PropertyShow({
    seo,
    property,
    related,
    inquiryUrl,
}: PropertyShowProps) {
    const paragraphs = property.description
        .split(/\n\s*\n/)
        .filter((paragraph) => paragraph.trim() !== '');
    const isUnavailable = property.availability.value !== 'available';

    return (
        <>
            <Seo seo={seo} />
            <Container className="py-6">
                <nav
                    aria-label="Breadcrumb"
                    className="mb-4 text-sm text-muted-foreground"
                >
                    <ol className="flex flex-wrap items-center gap-1">
                        <li>
                            <Link
                                href={publicPaths.home}
                                className="hover:text-foreground"
                            >
                                Beranda
                            </Link>
                        </li>
                        <li aria-hidden="true">
                            <ChevronRight className="size-3.5" />
                        </li>
                        <li>
                            <Link
                                href={publicPaths.catalog}
                                className="hover:text-foreground"
                            >
                                Properti
                            </Link>
                        </li>
                        <li aria-hidden="true">
                            <ChevronRight className="size-3.5" />
                        </li>
                        <li
                            aria-current="page"
                            className="line-clamp-1 text-foreground"
                        >
                            {property.title}
                        </li>
                    </ol>
                </nav>

                <div className="grid gap-8 lg:grid-cols-[1fr_20rem]">
                    <article className="min-w-0 space-y-8">
                        <PropertyGallery
                            images={property.images}
                            title={property.title}
                        />

                        <header className="space-y-3">
                            <div className="flex flex-wrap gap-2">
                                <Badge className="bg-primary text-primary-foreground">
                                    {property.transaction.label}
                                </Badge>
                                <Badge
                                    variant={
                                        isUnavailable
                                            ? 'destructive'
                                            : 'secondary'
                                    }
                                >
                                    {property.availability.label}
                                </Badge>
                                <Badge variant="outline">{property.type}</Badge>
                            </div>
                            <h1 className="text-2xl font-bold tracking-tight sm:text-3xl">
                                {property.title}
                            </h1>
                            <p className="flex items-center gap-1 text-muted-foreground">
                                <MapPin
                                    className="size-4 shrink-0"
                                    aria-hidden="true"
                                />
                                {property.location.label},{' '}
                                {property.location.province}
                            </p>
                            <p className="text-3xl font-bold text-primary">
                                {property.priceLabel}
                            </p>
                            {isUnavailable && (
                                <p className="rounded-md bg-destructive/10 px-3 py-2 text-sm">
                                    Properti ini sudah{' '}
                                    {property.availability.label.toLowerCase()}.
                                    Informasi tetap ditampilkan sebagai
                                    referensi.
                                </p>
                            )}
                        </header>

                        {property.specs.length > 0 && (
                            <section aria-labelledby="specs-heading">
                                <h2
                                    id="specs-heading"
                                    className="mb-3 text-lg font-semibold"
                                >
                                    Spesifikasi
                                </h2>
                                <dl className="grid grid-cols-2 gap-px overflow-hidden rounded-xl border bg-border sm:grid-cols-3">
                                    {property.specs.map((spec) => (
                                        <div
                                            key={spec.label}
                                            className="bg-card p-4"
                                        >
                                            <dt className="text-xs text-muted-foreground">
                                                {spec.label}
                                            </dt>
                                            <dd className="mt-1 font-semibold">
                                                {spec.value}
                                            </dd>
                                        </div>
                                    ))}
                                </dl>
                            </section>
                        )}

                        <section aria-labelledby="description-heading">
                            <h2
                                id="description-heading"
                                className="mb-3 text-lg font-semibold"
                            >
                                Deskripsi
                            </h2>
                            <div className="space-y-3 text-muted-foreground">
                                {paragraphs.map((paragraph, index) => (
                                    <p
                                        key={index}
                                        className="whitespace-pre-line"
                                    >
                                        {paragraph}
                                    </p>
                                ))}
                            </div>
                        </section>

                        {property.amenities.length > 0 && (
                            <section aria-labelledby="amenities-heading">
                                <h2
                                    id="amenities-heading"
                                    className="mb-3 text-lg font-semibold"
                                >
                                    Fasilitas
                                </h2>
                                <ul className="grid gap-2 sm:grid-cols-2">
                                    {property.amenities.map((amenity) => (
                                        <li
                                            key={amenity.name}
                                            className="flex items-center gap-2 text-sm"
                                        >
                                            <span className="flex size-8 items-center justify-center rounded-md bg-accent text-accent-foreground">
                                                <AmenityIcon
                                                    name={amenity.icon}
                                                    className="size-4"
                                                />
                                            </span>
                                            {amenity.name}
                                        </li>
                                    ))}
                                </ul>
                            </section>
                        )}

                        {(property.address || property.mapUrl) && (
                            <section aria-labelledby="address-heading">
                                <h2
                                    id="address-heading"
                                    className="mb-3 text-lg font-semibold"
                                >
                                    Lokasi
                                </h2>
                                {property.address && (
                                    <p className="whitespace-pre-line text-muted-foreground">
                                        {property.address}
                                    </p>
                                )}
                                {property.mapUrl && (
                                    <a
                                        href={property.mapUrl}
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        className="mt-2 inline-flex items-center gap-1 text-sm font-semibold text-primary hover:underline"
                                    >
                                        Lihat di peta (OpenStreetMap)
                                        <ExternalLink
                                            className="size-3.5"
                                            aria-hidden="true"
                                        />
                                    </a>
                                )}
                            </section>
                        )}

                        {property.mortgagePrice !== null && (
                            <section
                                aria-labelledby="mortgage-heading"
                                className="rounded-xl border bg-card p-5"
                            >
                                <h2
                                    id="mortgage-heading"
                                    className="text-lg font-semibold"
                                >
                                    Simulasi KPR
                                </h2>
                                <p className="mt-1 mb-4 text-sm text-muted-foreground">
                                    Perkirakan angsuran bulanan jika properti
                                    ini dibeli dengan kredit pemilikan rumah.
                                </p>
                                <MortgageCalculator
                                    price={property.mortgagePrice}
                                />
                            </section>
                        )}

                        <section
                            aria-labelledby="inquiry-heading"
                            className="rounded-xl border bg-card p-5"
                        >
                            <h2
                                id="inquiry-heading"
                                className="text-lg font-semibold"
                            >
                                Kirim pertanyaan
                            </h2>
                            <p className="mt-1 mb-4 text-sm text-muted-foreground">
                                Tanyakan ketersediaan, jadwal kunjungan, atau
                                detail lainnya. Kami akan menghubungi Anda lewat
                                kontak yang Anda isi.
                            </p>
                            <InquiryForm
                                action={inquiryUrl}
                                defaultMessage="Halo, saya tertarik dengan properti ini. Mohon informasi lebih lanjut."
                            />
                        </section>
                    </article>

                    <aside className="space-y-4 lg:sticky lg:top-20 lg:self-start">
                        <PropertyContactCard contact={property.contact} />
                        {property.publishedLabel && (
                            <p className="text-xs text-muted-foreground">
                                Dipublikasikan {property.publishedLabel}
                            </p>
                        )}
                    </aside>
                </div>
            </Container>

            {related.length > 0 && (
                <section
                    aria-labelledby="related-heading"
                    className="border-t bg-secondary/40 py-12"
                >
                    <Container>
                        <h2
                            id="related-heading"
                            className="mb-6 text-xl font-bold tracking-tight"
                        >
                            Properti terkait
                        </h2>
                        <ul className="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                            {related.map((item) => (
                                <li key={item.slug}>
                                    <PropertyCard property={item} />
                                </li>
                            ))}
                        </ul>
                    </Container>
                </section>
            )}
        </>
    );
}
