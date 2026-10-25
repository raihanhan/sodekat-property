import { ListChecks, MessageCircle, SlidersHorizontal } from 'lucide-react';
import { Container } from '@/components/shared/container';

// Describes what the website actually offers; no business claims or figures.
const advantages = [
    {
        icon: ListChecks,
        title: 'Informasi lengkap dan jelas',
        description:
            'Setiap listing menampilkan harga, luas bangunan dan tanah, jumlah kamar, serta jenis sertifikat bila tersedia.',
    },
    {
        icon: SlidersHorizontal,
        title: 'Pencarian yang mudah',
        description:
            'Saring properti berdasarkan lokasi, tipe, jenis transaksi, harga, dan fasilitas yang Anda butuhkan.',
    },
    {
        icon: MessageCircle,
        title: 'Kontak langsung',
        description:
            'Hubungi pemasar lewat WhatsApp atau kirim pertanyaan melalui formulir di halaman listing.',
    },
];

export function AdvantagesSection() {
    return (
        <section
            aria-labelledby="advantages-heading"
            className="bg-secondary/60 py-16"
        >
            <Container>
                <h2
                    id="advantages-heading"
                    className="text-2xl font-bold tracking-tight sm:text-3xl"
                >
                    Mengapa mencari di Sodekat
                </h2>
                <ul className="mt-8 grid gap-6 md:grid-cols-3">
                    {advantages.map(({ icon: Icon, title, description }) => (
                        <li
                            key={title}
                            className="rounded-xl border bg-card p-6"
                        >
                            <span className="flex size-10 items-center justify-center rounded-lg bg-accent text-accent-foreground">
                                <Icon className="size-5" aria-hidden="true" />
                            </span>
                            <h3 className="mt-4 font-semibold">{title}</h3>
                            <p className="mt-2 text-sm text-muted-foreground">
                                {description}
                            </p>
                        </li>
                    ))}
                </ul>
            </Container>
        </section>
    );
}
