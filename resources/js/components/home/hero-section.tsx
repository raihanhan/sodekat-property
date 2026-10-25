import { Container } from '@/components/shared/container';
import { PropertySearchForm } from '@/components/home/property-search-form';
import type { Option } from '@/types';

type HeroSectionProps = {
    title: string;
    subtitle: string;
    searchOptions: {
        transactions: Option[];
        types: Option[];
        locations: Option[];
    };
};

export function HeroSection({
    title,
    subtitle,
    searchOptions,
}: HeroSectionProps) {
    return (
        <section
            aria-labelledby="hero-heading"
            className="relative overflow-hidden bg-gradient-to-b from-secondary to-background"
        >
            <div
                aria-hidden="true"
                className="pointer-events-none absolute -top-24 -right-24 size-96 rounded-full bg-accent/60 blur-3xl"
            />
            <Container className="relative py-16 sm:py-24">
                <div className="max-w-2xl">
                    <h1
                        id="hero-heading"
                        className="text-3xl font-bold tracking-tight text-balance sm:text-5xl"
                    >
                        {title}
                    </h1>
                    <p className="mt-4 text-lg text-muted-foreground">
                        {subtitle}
                    </p>
                </div>
                <div className="mt-10">
                    <PropertySearchForm options={searchOptions} />
                </div>
            </Container>
        </section>
    );
}
