import { Link } from '@inertiajs/react';
import { BedDouble, Bath, House, MapPin, Ruler } from 'lucide-react';
import { Badge } from '@/components/ui/badge';
import type { PropertyCard as PropertyCardData } from '@/types';

export function PropertyCard({ property }: { property: PropertyCardData }) {
    const specs = [
        // Commercial listings record 0 rooms; leave those out instead of showing "0 kamar".
        property.bedrooms !== null &&
            property.bedrooms > 0 && {
                icon: BedDouble,
                label: `${property.bedrooms} kamar tidur`,
            },
        property.bathrooms !== null &&
            property.bathrooms > 0 && {
                icon: Bath,
                label: `${property.bathrooms} kamar mandi`,
            },
        property.buildingArea && {
            icon: House,
            label: `Bangunan ${property.buildingArea}`,
        },
        property.landArea && {
            icon: Ruler,
            label: `Tanah ${property.landArea}`,
        },
    ].filter((spec) => spec !== false && spec !== null && spec !== '');

    return (
        <article className="group relative flex flex-col overflow-hidden rounded-xl border bg-card shadow-xs transition-shadow focus-within:ring-[3px] focus-within:ring-ring/50 hover:shadow-md">
            <div className="relative aspect-[4/3] overflow-hidden bg-muted">
                {property.cover ? (
                    <img
                        src={property.cover.thumb}
                        alt={property.cover.alt}
                        loading="lazy"
                        decoding="async"
                        width={640}
                        height={480}
                        className="size-full object-cover transition-transform duration-300 group-hover:scale-[1.03]"
                    />
                ) : (
                    <div className="flex size-full items-center justify-center text-sm text-muted-foreground">
                        Foto belum tersedia
                    </div>
                )}
                <div className="absolute top-3 left-3 flex flex-wrap gap-2">
                    <Badge className="bg-primary text-primary-foreground">
                        {property.transaction.label}
                    </Badge>
                    {property.availability.value !== 'available' && (
                        <Badge variant="secondary">
                            {property.availability.label}
                        </Badge>
                    )}
                </div>
            </div>

            <div className="flex flex-1 flex-col gap-3 p-4">
                <div>
                    <p className="text-xs font-medium tracking-wide text-muted-foreground uppercase">
                        {property.type}
                    </p>
                    <h3 className="mt-1 line-clamp-2 leading-snug font-semibold">
                        <Link
                            href={property.url}
                            className="after:absolute after:inset-0 focus-visible:outline-none"
                        >
                            {property.title}
                        </Link>
                    </h3>
                    <p className="mt-1 flex items-center gap-1 text-sm text-muted-foreground">
                        <MapPin
                            className="size-3.5 shrink-0"
                            aria-hidden="true"
                        />
                        {property.location}
                    </p>
                </div>

                <p className="text-lg font-bold text-primary">
                    {property.priceLabel}
                </p>

                {specs.length > 0 && (
                    <ul className="mt-auto flex flex-wrap gap-x-4 gap-y-1 border-t pt-3 text-xs text-muted-foreground">
                        {specs.map(({ icon: Icon, label }) => (
                            <li key={label} className="flex items-center gap-1">
                                <Icon className="size-3.5" aria-hidden="true" />
                                {label}
                            </li>
                        ))}
                    </ul>
                )}
            </div>
        </article>
    );
}
