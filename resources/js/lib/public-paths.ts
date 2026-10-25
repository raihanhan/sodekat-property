/**
 * Public URLs (Indonesian paths), shared by navigation, forms, and links.
 */
export const publicPaths = {
    home: '/',
    catalog: '/properti',
    about: '/tentang',
    contact: '/kontak',
    faq: '/faq',
    privacy: '/kebijakan-privasi',
} as const;

export const mainNavigation = [
    { label: 'Beranda', href: publicPaths.home },
    { label: 'Properti', href: publicPaths.catalog },
    { label: 'Tentang', href: publicPaths.about },
    { label: 'FAQ', href: publicPaths.faq },
    { label: 'Kontak', href: publicPaths.contact },
] as const;
