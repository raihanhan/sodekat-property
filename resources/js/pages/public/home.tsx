import { AdvantagesSection } from '@/components/home/advantages-section';
import { ContactCtaSection } from '@/components/home/contact-cta-section';
import { FaqSection } from '@/components/home/faq-section';
import { HeroSection } from '@/components/home/hero-section';
import { ListingsSection } from '@/components/home/listings-section';
import { Seo } from '@/components/shared/seo';
import type { FaqItem, Option, PropertyCard, SeoData } from '@/types';

type HomeProps = {
    seo: SeoData;
    hero: { title: string; subtitle: string };
    searchOptions: {
        transactions: Option[];
        types: Option[];
        locations: Option[];
    };
    listings: { heading: string; items: PropertyCard[] };
    faqs: FaqItem[];
};

export default function Home({
    seo,
    hero,
    searchOptions,
    listings,
    faqs,
}: HomeProps) {
    return (
        <>
            <Seo seo={seo} />
            <HeroSection
                title={hero.title}
                subtitle={hero.subtitle}
                searchOptions={searchOptions}
            />
            <ListingsSection
                heading={listings.heading}
                items={listings.items}
            />
            <AdvantagesSection />
            <FaqSection faqs={faqs} />
            <ContactCtaSection />
        </>
    );
}
