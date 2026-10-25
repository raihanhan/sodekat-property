import { House } from 'lucide-react';
import { cn } from '@/lib/utils';

export function BrandLogo({ className }: { className?: string }) {
    return (
        <span
            className={cn(
                'inline-flex items-center gap-2 font-bold',
                className,
            )}
        >
            <span className="flex size-8 items-center justify-center rounded-lg bg-primary text-primary-foreground">
                <House className="size-4.5" aria-hidden="true" />
            </span>
            <span className="text-lg tracking-tight">Sodekat</span>
        </span>
    );
}
