import { usePage } from '@inertiajs/react';
import { Clock, Mail, MapPin, MessageCircle, Phone } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { InquiryForm } from '@/components/inquiries/inquiry-form';
import { Container } from '@/components/shared/container';
import { Seo } from '@/components/shared/seo';
import { PageHeader } from '@/components/shared/page-header';
import { whatsappUrl } from '@/lib/whatsapp';
import type { SeoData } from '@/types';

export default function Contact({
    seo,
    inquiryUrl,
}: {
    seo: SeoData;
    inquiryUrl: string;
}) {
    const { site } = usePage().props;
    const details = [
        site.address && { icon: MapPin, label: 'Alamat', value: site.address },
        site.phone && {
            icon: Phone,
            label: 'Telepon',
            value: site.phone,
            href: `tel:${site.phone.replace(/[^0-9+]/g, '')}`,
        },
        site.email && {
            icon: Mail,
            label: 'Email',
            value: site.email,
            href: `mailto:${site.email}`,
        },
        site.officeHours && {
            icon: Clock,
            label: 'Jam operasional',
            value: site.officeHours,
        },
    ].filter((detail) => typeof detail === 'object' && detail !== null);

    return (
        <>
            <Seo seo={seo} />
            <PageHeader
                title="Hubungi kami"
                description="Kirim pertanyaan tentang properti atau layanan kami. Kami akan membalas lewat kontak yang Anda berikan."
            />
            <Container className="grid gap-10 py-12 lg:grid-cols-[1fr_22rem]">
                <section
                    aria-labelledby="contact-form-heading"
                    className="rounded-xl border bg-card p-6"
                >
                    <h2
                        id="contact-form-heading"
                        className="mb-4 text-lg font-semibold"
                    >
                        Kirim pesan
                    </h2>
                    <InquiryForm
                        action={inquiryUrl}
                        submitLabel="Kirim pesan"
                    />
                </section>

                <aside className="space-y-6">
                    {site.whatsapp && (
                        <div className="rounded-xl border bg-card p-5">
                            <h2 className="font-semibold">WhatsApp</h2>
                            <p className="mt-1 text-sm text-muted-foreground">
                                Membuka WhatsApp dengan pesan yang bisa Anda
                                ubah sebelum dikirim.
                            </p>
                            <Button asChild className="mt-4 w-full">
                                <a
                                    href={whatsappUrl(
                                        site.whatsapp,
                                        'Halo Sodekat, saya ingin bertanya.',
                                    )}
                                    target="_blank"
                                    rel="noopener noreferrer"
                                >
                                    <MessageCircle aria-hidden="true" />
                                    Chat via WhatsApp
                                </a>
                            </Button>
                        </div>
                    )}

                    {details.length > 0 && (
                        <dl className="space-y-4 rounded-xl border bg-card p-5">
                            {details.map(
                                ({ icon: Icon, label, value, href }) => (
                                    <div key={label} className="flex gap-3">
                                        <Icon
                                            className="mt-0.5 size-4 shrink-0 text-primary"
                                            aria-hidden="true"
                                        />
                                        <div>
                                            <dt className="text-xs text-muted-foreground">
                                                {label}
                                            </dt>
                                            <dd className="text-sm whitespace-pre-line">
                                                {href ? (
                                                    <a
                                                        href={href}
                                                        className="hover:underline"
                                                    >
                                                        {value}
                                                    </a>
                                                ) : (
                                                    value
                                                )}
                                            </dd>
                                        </div>
                                    </div>
                                ),
                            )}
                        </dl>
                    )}
                </aside>
            </Container>
        </>
    );
}
