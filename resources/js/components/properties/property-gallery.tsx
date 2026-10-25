import { ChevronLeft, ChevronRight, Expand } from 'lucide-react';
import { useState } from 'react';
import type { KeyboardEvent } from 'react';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogTitle,
} from '@/components/ui/dialog';
import { cn } from '@/lib/utils';
import type { PropertyImageItem } from '@/types';

export function PropertyGallery({
    images,
    title,
}: {
    images: PropertyImageItem[];
    title: string;
}) {
    const [active, setActive] = useState(0);
    const [open, setOpen] = useState(false);

    if (images.length === 0) {
        return (
            <div className="flex aspect-[16/10] items-center justify-center rounded-xl border bg-muted text-sm text-muted-foreground">
                Foto belum tersedia
            </div>
        );
    }

    const current = images[active] ?? images[0];
    const go = (step: number) =>
        setActive((index) => (index + step + images.length) % images.length);

    const onLightboxKeyDown = (event: KeyboardEvent) => {
        if (event.key === 'ArrowRight') {
            event.preventDefault();
            go(1);
        } else if (event.key === 'ArrowLeft') {
            event.preventDefault();
            go(-1);
        }
    };

    return (
        <div className="space-y-3">
            <button
                type="button"
                onClick={() => setOpen(true)}
                className="group relative block aspect-[16/10] w-full overflow-hidden rounded-xl bg-muted focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none"
                aria-label={`Perbesar foto ${active + 1} dari ${images.length}`}
            >
                <img
                    src={current.large}
                    srcSet={`${current.thumb} 640w, ${current.large} ${current.width}w`}
                    sizes="(min-width: 1024px) 66vw, 100vw"
                    alt={current.alt}
                    width={current.width}
                    height={current.height}
                    className="size-full object-cover"
                />
                <span className="absolute right-3 bottom-3 flex items-center gap-1 rounded-md bg-black/60 px-2 py-1 text-xs text-white">
                    <Expand className="size-3.5" aria-hidden="true" />
                    {active + 1} / {images.length}
                </span>
            </button>

            {images.length > 1 && (
                <ul
                    className="flex gap-2 overflow-x-auto pb-1"
                    aria-label="Pilih foto"
                >
                    {images.map((image, index) => (
                        <li key={image.id} className="shrink-0">
                            <button
                                type="button"
                                onClick={() => setActive(index)}
                                aria-label={`Tampilkan foto ${index + 1}`}
                                aria-current={
                                    index === active ? 'true' : undefined
                                }
                                className={cn(
                                    'block h-16 w-24 overflow-hidden rounded-md border-2 focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none',
                                    index === active
                                        ? 'border-primary'
                                        : 'border-transparent opacity-80 hover:opacity-100',
                                )}
                            >
                                <img
                                    src={image.thumb}
                                    alt=""
                                    loading="lazy"
                                    className="size-full object-cover"
                                />
                            </button>
                        </li>
                    ))}
                </ul>
            )}

            <Dialog open={open} onOpenChange={setOpen}>
                <DialogContent
                    onKeyDown={onLightboxKeyDown}
                    className="max-w-[calc(100%-1rem)] gap-3 border-0 bg-black p-2 text-white sm:max-w-5xl"
                >
                    <DialogTitle className="sr-only">{title}</DialogTitle>
                    <DialogDescription className="sr-only">
                        Foto {active + 1} dari {images.length}. Gunakan tombol
                        panah untuk berpindah foto.
                    </DialogDescription>
                    <img
                        src={current.large}
                        alt={current.alt}
                        className="max-h-[80vh] w-full object-contain"
                    />
                    <div className="flex items-center justify-between px-2 pb-1 text-sm">
                        <button
                            type="button"
                            onClick={() => go(-1)}
                            disabled={images.length < 2}
                            className="flex items-center gap-1 rounded-md px-2 py-1 hover:bg-white/10 focus-visible:ring-[3px] focus-visible:ring-white/60 focus-visible:outline-none disabled:opacity-40"
                        >
                            <ChevronLeft
                                className="size-4"
                                aria-hidden="true"
                            />
                            Sebelumnya
                        </button>
                        <span aria-live="polite">
                            {active + 1} / {images.length}
                        </span>
                        <button
                            type="button"
                            onClick={() => go(1)}
                            disabled={images.length < 2}
                            className="flex items-center gap-1 rounded-md px-2 py-1 hover:bg-white/10 focus-visible:ring-[3px] focus-visible:ring-white/60 focus-visible:outline-none disabled:opacity-40"
                        >
                            Berikutnya
                            <ChevronRight
                                className="size-4"
                                aria-hidden="true"
                            />
                        </button>
                    </div>
                </DialogContent>
            </Dialog>
        </div>
    );
}
