import { Link, router } from '@inertiajs/react';
import { SlidersHorizontal } from 'lucide-react';
import { useState } from 'react';
import type { FormEvent, ReactNode } from 'react';
import { Button } from '@/components/ui/button';
import { publicPaths } from '@/lib/public-paths';
import { cn } from '@/lib/utils';
import type { CatalogFilterValues, CatalogOptions } from '@/types';

export const CATALOG_FORM_ID = 'catalog-filters';

const fieldClassName =
    'h-10 w-full rounded-md border border-input bg-background px-3 text-sm shadow-xs focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none disabled:cursor-not-allowed disabled:opacity-50 aria-invalid:border-destructive';

const minimumCounts = [1, 2, 3, 4, 5];

type CatalogFiltersProps = {
    filters: CatalogFilterValues;
    options: CatalogOptions;
    errors: Partial<Record<string, string>>;
};

/**
 * Submit the filter form through Inertia, dropping empty values so URLs stay
 * short and shareable. Without JavaScript the form still works as a plain GET.
 */
export function submitCatalogForm(form: HTMLFormElement) {
    const data = new FormData(form);
    const query: Record<string, string | string[]> = {};

    for (const [key, value] of data.entries()) {
        if (typeof value !== 'string' || value === '') {
            continue;
        }

        if (key.endsWith('[]')) {
            const name = key.slice(0, -2);
            query[name] = [
                ...((query[name] as string[] | undefined) ?? []),
                value,
            ];
        } else {
            query[key] = value;
        }
    }

    router.get(publicPaths.catalog, query, {
        preserveState: true,
        preserveScroll: true,
    });
}

function Field({
    id,
    label,
    error,
    hint,
    children,
}: {
    id: string;
    label: string;
    error?: string;
    hint?: string;
    children: ReactNode;
}) {
    return (
        <div className="space-y-1.5">
            <label htmlFor={id} className="text-sm font-medium">
                {label}
            </label>
            {children}
            {hint && !error && (
                <p id={`${id}-hint`} className="text-xs text-muted-foreground">
                    {hint}
                </p>
            )}
            {error && (
                <p id={`${id}-error`} className="text-xs text-destructive">
                    {error}
                </p>
            )}
        </div>
    );
}

function describedBy(
    id: string,
    error?: string,
    hint?: string,
): string | undefined {
    if (error) {
        return `${id}-error`;
    }

    return hint ? `${id}-hint` : undefined;
}

export function CatalogFilters({
    filters,
    options,
    errors,
}: CatalogFiltersProps) {
    const [transaction, setTransaction] = useState(filters.transaction ?? '');
    const [period, setPeriod] = useState(filters.period ?? '');
    const [open, setOpen] = useState(false);

    const isRent = transaction === 'rent';
    const priceEnabled = transaction === 'sale' || (isRent && period !== '');
    const priceHint = priceEnabled
        ? undefined
        : isRent
          ? 'Pilih periode sewa untuk menyaring harga.'
          : 'Pilih jenis transaksi untuk menyaring harga.';

    const onSubmit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        submitCatalogForm(event.currentTarget);
    };

    return (
        <div>
            <Button
                type="button"
                variant="outline"
                className="w-full lg:hidden"
                aria-expanded={open}
                aria-controls={CATALOG_FORM_ID}
                onClick={() => setOpen((value) => !value)}
            >
                <SlidersHorizontal aria-hidden="true" />
                {open ? 'Sembunyikan filter' : 'Tampilkan filter'}
            </Button>

            <form
                id={CATALOG_FORM_ID}
                method="get"
                action={publicPaths.catalog}
                onSubmit={onSubmit}
                aria-label="Filter properti"
                className={cn(
                    'mt-4 space-y-5 rounded-xl border bg-card p-4 lg:mt-0 lg:block',
                    open ? 'block' : 'hidden',
                )}
            >
                <Field
                    id="filter-transaction"
                    label="Jenis transaksi"
                    error={errors.transaction}
                >
                    <select
                        id="filter-transaction"
                        name="transaction"
                        value={transaction}
                        onChange={(event) => {
                            setTransaction(event.target.value);
                            setPeriod('');
                        }}
                        aria-invalid={errors.transaction ? true : undefined}
                        aria-describedby={describedBy(
                            'filter-transaction',
                            errors.transaction,
                        )}
                        className={fieldClassName}
                    >
                        <option value="">Dijual &amp; disewakan</option>
                        {options.transactions.map((option) => (
                            <option key={option.value} value={option.value}>
                                {option.label}
                            </option>
                        ))}
                    </select>
                </Field>

                {isRent && (
                    <Field
                        id="filter-period"
                        label="Periode sewa"
                        error={errors.period}
                    >
                        <select
                            id="filter-period"
                            name="period"
                            value={period}
                            onChange={(event) => setPeriod(event.target.value)}
                            aria-invalid={errors.period ? true : undefined}
                            aria-describedby={describedBy(
                                'filter-period',
                                errors.period,
                            )}
                            className={fieldClassName}
                        >
                            <option value="">Semua periode</option>
                            {options.periods.map((option) => (
                                <option key={option.value} value={option.value}>
                                    {option.label}
                                </option>
                            ))}
                        </select>
                    </Field>
                )}

                <fieldset className="space-y-2">
                    <legend className="text-sm font-medium">Harga (Rp)</legend>
                    <div className="grid grid-cols-2 gap-2">
                        <input
                            id="filter-min-price"
                            name="min_price"
                            type="number"
                            inputMode="numeric"
                            min={0}
                            step={1}
                            placeholder="Minimal"
                            aria-label="Harga minimal"
                            defaultValue={filters.min_price ?? ''}
                            disabled={!priceEnabled}
                            aria-invalid={errors.min_price ? true : undefined}
                            aria-describedby={describedBy(
                                'filter-price',
                                errors.min_price ?? errors.max_price,
                                priceHint,
                            )}
                            className={fieldClassName}
                        />
                        <input
                            id="filter-max-price"
                            name="max_price"
                            type="number"
                            inputMode="numeric"
                            min={0}
                            step={1}
                            placeholder="Maksimal"
                            aria-label="Harga maksimal"
                            defaultValue={filters.max_price ?? ''}
                            disabled={!priceEnabled}
                            aria-invalid={errors.max_price ? true : undefined}
                            aria-describedby={describedBy(
                                'filter-price',
                                errors.min_price ?? errors.max_price,
                                priceHint,
                            )}
                            className={fieldClassName}
                        />
                    </div>
                    {priceHint && !(errors.min_price ?? errors.max_price) && (
                        <p
                            id="filter-price-hint"
                            className="text-xs text-muted-foreground"
                        >
                            {priceHint}
                        </p>
                    )}
                    {(errors.min_price ?? errors.max_price) && (
                        <p
                            id="filter-price-error"
                            className="text-xs text-destructive"
                        >
                            {errors.min_price ?? errors.max_price}
                        </p>
                    )}
                </fieldset>

                <Field
                    id="filter-type"
                    label="Tipe properti"
                    error={errors.type}
                >
                    <select
                        id="filter-type"
                        name="type"
                        defaultValue={filters.type ?? ''}
                        aria-invalid={errors.type ? true : undefined}
                        aria-describedby={describedBy(
                            'filter-type',
                            errors.type,
                        )}
                        className={fieldClassName}
                    >
                        <option value="">Semua tipe</option>
                        {options.types.map((option) => (
                            <option key={option.value} value={option.value}>
                                {option.label}
                            </option>
                        ))}
                    </select>
                </Field>

                <Field
                    id="filter-location"
                    label="Lokasi"
                    error={errors.location}
                >
                    <select
                        id="filter-location"
                        name="location"
                        defaultValue={filters.location ?? ''}
                        aria-invalid={errors.location ? true : undefined}
                        aria-describedby={describedBy(
                            'filter-location',
                            errors.location,
                        )}
                        className={fieldClassName}
                    >
                        <option value="">Semua lokasi</option>
                        {options.locations.map((option) => (
                            <option key={option.value} value={option.value}>
                                {option.label}
                            </option>
                        ))}
                    </select>
                </Field>

                <div className="grid grid-cols-2 gap-2">
                    <Field
                        id="filter-bedrooms"
                        label="Kamar tidur"
                        error={errors.bedrooms}
                    >
                        <select
                            id="filter-bedrooms"
                            name="bedrooms"
                            defaultValue={filters.bedrooms ?? ''}
                            className={fieldClassName}
                        >
                            <option value="">Semua</option>
                            {minimumCounts.map((count) => (
                                <option key={count} value={count}>
                                    {count}+
                                </option>
                            ))}
                        </select>
                    </Field>
                    <Field
                        id="filter-bathrooms"
                        label="Kamar mandi"
                        error={errors.bathrooms}
                    >
                        <select
                            id="filter-bathrooms"
                            name="bathrooms"
                            defaultValue={filters.bathrooms ?? ''}
                            className={fieldClassName}
                        >
                            <option value="">Semua</option>
                            {minimumCounts.map((count) => (
                                <option key={count} value={count}>
                                    {count}+
                                </option>
                            ))}
                        </select>
                    </Field>
                </div>

                {(
                    [
                        [
                            'building_area',
                            'Luas bangunan (m²)',
                            filters.min_building_area,
                            filters.max_building_area,
                        ],
                        [
                            'land_area',
                            'Luas tanah (m²)',
                            filters.min_land_area,
                            filters.max_land_area,
                        ],
                    ] as const
                ).map(([range, legend, min, max]) => {
                    const error =
                        errors[`min_${range}`] ?? errors[`max_${range}`];

                    return (
                        <fieldset key={range} className="space-y-2">
                            <legend className="text-sm font-medium">
                                {legend}
                            </legend>
                            <div className="grid grid-cols-2 gap-2">
                                <input
                                    name={`min_${range}`}
                                    type="number"
                                    inputMode="decimal"
                                    min={0}
                                    step="any"
                                    placeholder="Minimal"
                                    aria-label={`${legend} minimal`}
                                    defaultValue={min ?? ''}
                                    aria-invalid={error ? true : undefined}
                                    aria-describedby={
                                        error
                                            ? `filter-${range}-error`
                                            : undefined
                                    }
                                    className={fieldClassName}
                                />
                                <input
                                    name={`max_${range}`}
                                    type="number"
                                    inputMode="decimal"
                                    min={0}
                                    step="any"
                                    placeholder="Maksimal"
                                    aria-label={`${legend} maksimal`}
                                    defaultValue={max ?? ''}
                                    aria-invalid={error ? true : undefined}
                                    aria-describedby={
                                        error
                                            ? `filter-${range}-error`
                                            : undefined
                                    }
                                    className={fieldClassName}
                                />
                            </div>
                            {error && (
                                <p
                                    id={`filter-${range}-error`}
                                    className="text-xs text-destructive"
                                >
                                    {error}
                                </p>
                            )}
                        </fieldset>
                    );
                })}

                {options.amenities.length > 0 && (
                    <fieldset className="space-y-2">
                        <legend className="text-sm font-medium">
                            Fasilitas
                        </legend>
                        <p className="text-xs text-muted-foreground">
                            Menampilkan properti yang memiliki semua fasilitas
                            terpilih.
                        </p>
                        <div className="max-h-48 space-y-1.5 overflow-y-auto pr-1">
                            {options.amenities.map((option) => (
                                <label
                                    key={option.value}
                                    className="flex items-center gap-2 text-sm"
                                >
                                    <input
                                        type="checkbox"
                                        name="amenities[]"
                                        value={option.value}
                                        defaultChecked={filters.amenities.includes(
                                            option.value,
                                        )}
                                        className="size-4 rounded border-input accent-primary focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none"
                                    />
                                    {option.label}
                                </label>
                            ))}
                        </div>
                        {errors.amenities && (
                            <p className="text-xs text-destructive">
                                {errors.amenities}
                            </p>
                        )}
                    </fieldset>
                )}

                <label className="flex items-start gap-2 text-sm">
                    <input
                        type="checkbox"
                        name="include_unavailable"
                        value="1"
                        defaultChecked={filters.include_unavailable}
                        className="mt-0.5 size-4 rounded border-input accent-primary focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none"
                    />
                    Tampilkan juga yang sudah terjual atau tersewa
                </label>

                <div className="flex flex-col gap-2 pt-1">
                    <Button type="submit">Terapkan filter</Button>
                    <Button asChild variant="ghost">
                        <Link href={publicPaths.catalog}>
                            Hapus semua filter
                        </Link>
                    </Button>
                </div>
            </form>
        </div>
    );
}
