import { Head } from '@inertiajs/react';
import type { SeoData } from '@/types';

/**
 * Page metadata rendered into <head> (also during SSR). head-key prevents
 * duplicate tags when navigating between pages.
 */
export function Seo({ seo }: { seo: SeoData }) {
    return (
        <Head title={seo.title}>
            <meta
                head-key="description"
                name="description"
                content={seo.description}
            />
            <meta head-key="robots" name="robots" content={seo.robots} />
            <link head-key="canonical" rel="canonical" href={seo.canonical} />
            <meta
                head-key="og:site_name"
                property="og:site_name"
                content="Sodekat"
            />
            <meta head-key="og:locale" property="og:locale" content="id_ID" />
            <meta head-key="og:type" property="og:type" content={seo.type} />
            <meta head-key="og:title" property="og:title" content={seo.title} />
            <meta
                head-key="og:description"
                property="og:description"
                content={seo.description}
            />
            <meta head-key="og:url" property="og:url" content={seo.canonical} />
            {seo.image && (
                <meta
                    head-key="og:image"
                    property="og:image"
                    content={seo.image}
                />
            )}
            <meta
                head-key="twitter:card"
                name="twitter:card"
                content={seo.image ? 'summary_large_image' : 'summary'}
            />
        </Head>
    );
}
