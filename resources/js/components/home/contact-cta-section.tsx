import { Link, usePage } from '@inertiajs/react';
import { MessageCircle } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { Container } from '@/components/shared/container';
import { publicPaths } from '@/lib/public-paths';
import { whatsappUrl } from '@/lib/whatsapp';

export function ContactCtaSection() {
    const { site } = usePage().props;

    return (
        <section aria-labelledby="contact-cta-heading" className="pb-16">
            <Container>
                <div className="flex flex-col items-start gap-6 rounded-2xl bg-primary px-6 py-10 text-primary-foreground sm:px-10 md:flex-row md:items-center md:justify-between">
                    <div className="max-w-xl">
                        <h2
                            id="contact-cta-heading"
                            className="text-2xl font-bold tracking-tight"
                        >
                            Belum menemukan yang cocok?
                        </h2>
                        <p className="mt-2 text-primary-foreground">
                            Ceritakan properti yang Anda cari, dan kami akan
                            membantu mencarikan pilihan yang sesuai.
                        </p>
                    </div>
                    {site.whatsapp ? (
                        <Button asChild size="lg" variant="secondary">
                            <a
                                href={whatsappUrl(
                                    site.whatsapp,
                                    'Halo Sodekat, saya ingin bertanya tentang properti.',
                                )}
                                target="_blank"
                                rel="noopener noreferrer"
                            >
                                <MessageCircle aria-hidden="true" />
                                Chat via WhatsApp
                            </a>
                        </Button>
                    ) : (
                        <Button asChild size="lg" variant="secondary">
                            <Link href={publicPaths.contact}>Hubungi kami</Link>
                        </Button>
                    )}
                </div>
            </Container>
        </section>
    );
}
