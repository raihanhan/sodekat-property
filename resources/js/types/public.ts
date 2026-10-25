export type Option = {
    value: string;
    label: string;
};

export type SiteProfile = {
    tagline: string;
    whatsapp: string | null;
    phone: string | null;
    email: string | null;
    address: string | null;
    officeHours: string | null;
    social: Partial<
        Record<'instagram' | 'facebook' | 'tiktok' | 'youtube', string>
    >;
};

export type PropertyCard = {
    slug: string;
    url: string;
    title: string;
    type: string;
    location: string;
    transaction: Option;
    availability: Option;
    priceLabel: string;
    bedrooms: number | null;
    bathrooms: number | null;
    buildingArea: string | null;
    landArea: string | null;
    isFeatured: boolean;
    cover: { thumb: string; large: string; alt: string } | null;
};

export type FaqItem = {
    id: number;
    question: string;
    answer: string;
};

export type CatalogFilterValues = {
    location: string | null;
    type: string | null;
    transaction: string | null;
    period: string | null;
    min_price: number | null;
    max_price: number | null;
    bedrooms: number | null;
    bathrooms: number | null;
    min_building_area: number | null;
    max_building_area: number | null;
    min_land_area: number | null;
    max_land_area: number | null;
    amenities: string[];
    include_unavailable: boolean;
    sort: string;
};

export type CatalogOptions = {
    transactions: Option[];
    periods: Option[];
    sorts: Option[];
    types: Option[];
    locations: Option[];
    amenities: Option[];
};

export type CatalogPagination = {
    currentPage: number;
    lastPage: number;
    from: number | null;
    to: number | null;
    previousUrl: string | null;
    nextUrl: string | null;
    pages: ({ page: number; url: string } | null)[];
};

export type PropertyImageItem = {
    id: number;
    thumb: string;
    large: string;
    alt: string;
    width: number;
    height: number;
};

export type PropertyDetail = {
    slug: string;
    url: string;
    title: string;
    description: string;
    type: string;
    location: { label: string; province: string };
    address: string | null;
    transaction: Option;
    availability: Option;
    priceLabel: string;
    /** Whole-rupiah price for the KPR simulation; null unless an available sale listing. */
    mortgagePrice: number | null;
    publishedLabel: string | null;
    specs: { label: string; value: string }[];
    amenities: { name: string; icon: string | null }[];
    images: PropertyImageItem[];
    mapUrl: string | null;
    contact: {
        name: string | null;
        title: string | null;
        phone: string | null;
        email: string | null;
        whatsappUrl: string | null;
    };
};

export type SeoData = {
    title: string;
    description: string;
    canonical: string;
    robots: string;
    type: string;
    image: string | null;
};
