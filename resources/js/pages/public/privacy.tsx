import { Link } from '@inertiajs/react';
import type { ReactNode } from 'react';
import type { SeoData } from '@/types';
import { Container } from '@/components/shared/container';
import { Seo } from '@/components/shared/seo';
import { PageHeader } from '@/components/shared/page-header';
import { publicPaths } from '@/lib/public-paths';

function Section({ title, children }: { title: string; children: ReactNode }) {
    return (
        <section className="space-y-2">
            <h2 className="text-lg font-semibold text-foreground">{title}</h2>
            {children}
        </section>
    );
}

/**
 * Describes what this application actually does with personal data.
 * Keep it in sync with the implementation (see docs/architecture.md).
 */
export default function Privacy({
    seo,
    retentionMonths,
}: {
    seo: SeoData;
    retentionMonths: number;
}) {
    return (
        <>
            <Seo seo={seo} />
            <PageHeader
                title="Kebijakan privasi"
                description="Penjelasan tentang data yang kami kumpulkan melalui situs ini dan cara kami menggunakannya."
            />
            <Container className="max-w-3xl space-y-8 py-12 text-muted-foreground">
                <Section title="Data yang kami kumpulkan">
                    <p>
                        Saat Anda mengirim pertanyaan melalui formulir, kami
                        menyimpan nama, nomor telepon dan/atau email, isi pesan,
                        listing yang Anda tanyakan (jika ada), serta waktu Anda
                        memberikan persetujuan.
                    </p>
                    <p>
                        Kami tidak menyimpan alamat IP maupun informasi
                        perangkat atau browser bersama pertanyaan Anda.
                    </p>
                </Section>

                <Section title="Tujuan penggunaan">
                    <p>
                        Data tersebut hanya digunakan untuk menjawab dan
                        menindaklanjuti pertanyaan Anda. Kami tidak
                        menggunakannya untuk iklan dan tidak menjualnya kepada
                        pihak lain.
                    </p>
                </Section>

                <Section title="Lama penyimpanan">
                    <p>
                        Pertanyaan dihapus secara otomatis paling lambat{' '}
                        {retentionMonths} bulan setelah selesai ditangani, atau{' '}
                        {retentionMonths} bulan setelah aktivitas terakhir jika
                        belum selesai.
                    </p>
                </Section>

                <Section title="Cookie">
                    <p>
                        Situs ini memakai cookie yang diperlukan agar situs
                        berfungsi, yaitu cookie sesi dan cookie keamanan
                        formulir (CSRF), serta cookie untuk mengingat pilihan
                        tampilan terang/gelap. Kami tidak memakai cookie iklan
                        atau pelacak pihak ketiga.
                    </p>
                </Section>

                <Section title="Layanan pihak ketiga">
                    <p>
                        Tombol WhatsApp membuka aplikasi atau situs WhatsApp,
                        dan tautan peta membuka OpenStreetMap. Setelah Anda
                        membukanya, kebijakan privasi layanan tersebut yang
                        berlaku. Pesan WhatsApp tidak tersimpan di sistem kami.
                    </p>
                </Section>

                <Section title="Hak Anda">
                    <p>
                        Anda dapat meminta salinan, perbaikan, atau penghapusan
                        data pertanyaan Anda melalui{' '}
                        <Link
                            href={publicPaths.contact}
                            className="font-semibold text-primary hover:underline"
                        >
                            halaman kontak
                        </Link>
                        .
                    </p>
                </Section>
            </Container>
        </>
    );
}
