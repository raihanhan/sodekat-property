import { Mail, MessageCircle, Phone } from 'lucide-react';
import { Link } from '@inertiajs/react';
import { Button } from '@/components/ui/button';
import { publicPaths } from '@/lib/public-paths';
import type { PropertyDetail } from '@/types';

export function PropertyContactCard({
    contact,
}: {
    contact: PropertyDetail['contact'];
}) {
    return (
        <section
            aria-labelledby="contact-heading"
            className="rounded-xl border bg-card p-5"
        >
            <h2 id="contact-heading" className="font-semibold">
                Hubungi pemasar
            </h2>
            {contact.name && (
                <p className="mt-2 text-sm">
                    <span className="font-medium">{contact.name}</span>
                    {contact.title && (
                        <span className="text-muted-foreground">
                            {' '}
                            · {contact.title}
                        </span>
                    )}
                </p>
            )}

            <div className="mt-4 space-y-2">
                {contact.whatsappUrl ? (
                    <>
                        <Button asChild size="lg" className="w-full">
                            <a
                                href={contact.whatsappUrl}
                                target="_blank"
                                rel="noopener noreferrer"
                            >
                                <MessageCircle aria-hidden="true" />
                                Chat via WhatsApp
                            </a>
                        </Button>
                        <p className="text-xs text-muted-foreground">
                            Membuka WhatsApp dengan pesan berisi judul dan
                            tautan listing ini. Pesan baru terkirim setelah Anda
                            menekan kirim.
                        </p>
                    </>
                ) : (
                    <Button
                        asChild
                        size="lg"
                        variant="outline"
                        className="w-full"
                    >
                        <Link href={publicPaths.contact}>Hubungi kami</Link>
                    </Button>
                )}

                {contact.phone && (
                    <Button asChild variant="outline" className="w-full">
                        <a
                            href={`tel:${contact.phone.replace(/[^0-9+]/g, '')}`}
                        >
                            <Phone aria-hidden="true" />
                            {contact.phone}
                        </a>
                    </Button>
                )}
                {contact.email && (
                    <Button asChild variant="outline" className="w-full">
                        <a href={`mailto:${contact.email}`}>
                            <Mail aria-hidden="true" />
                            {contact.email}
                        </a>
                    </Button>
                )}
            </div>
        </section>
    );
}
