import { Search } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { publicPaths } from '@/lib/public-paths';
import type { Option } from '@/types';

type SearchOptions = {
    transactions: Option[];
    types: Option[];
    locations: Option[];
};

const selectClassName =
    'h-11 w-full rounded-md border border-input bg-background px-3 text-sm shadow-xs focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none';

/**
 * A plain GET form to the catalog, so the search works without JavaScript and
 * produces a shareable URL with query parameters.
 */
export function PropertySearchForm({ options }: { options: SearchOptions }) {
    return (
        <form
            method="get"
            action={publicPaths.catalog}
            role="search"
            aria-label="Cari properti"
            className="grid gap-3 rounded-xl border bg-card p-4 text-card-foreground shadow-lg sm:grid-cols-2 lg:grid-cols-[1fr_1fr_1.3fr_auto] lg:items-end"
        >
            <div className="space-y-1.5">
                <label
                    htmlFor="search-transaction"
                    className="text-sm font-medium"
                >
                    Jenis transaksi
                </label>
                <select
                    id="search-transaction"
                    name="transaction"
                    defaultValue=""
                    className={selectClassName}
                >
                    <option value="">Dijual &amp; disewakan</option>
                    {options.transactions.map((option) => (
                        <option key={option.value} value={option.value}>
                            {option.label}
                        </option>
                    ))}
                </select>
            </div>

            <div className="space-y-1.5">
                <label htmlFor="search-type" className="text-sm font-medium">
                    Tipe properti
                </label>
                <select
                    id="search-type"
                    name="type"
                    defaultValue=""
                    className={selectClassName}
                >
                    <option value="">Semua tipe</option>
                    {options.types.map((option) => (
                        <option key={option.value} value={option.value}>
                            {option.label}
                        </option>
                    ))}
                </select>
            </div>

            <div className="space-y-1.5 sm:col-span-2 lg:col-span-1">
                <label
                    htmlFor="search-location"
                    className="text-sm font-medium"
                >
                    Lokasi
                </label>
                <select
                    id="search-location"
                    name="location"
                    defaultValue=""
                    className={selectClassName}
                >
                    <option value="">Semua lokasi</option>
                    {options.locations.map((option) => (
                        <option key={option.value} value={option.value}>
                            {option.label}
                        </option>
                    ))}
                </select>
            </div>

            <Button
                type="submit"
                size="lg"
                className="h-11 sm:col-span-2 lg:col-span-1"
            >
                <Search aria-hidden="true" />
                Cari
            </Button>
        </form>
    );
}
