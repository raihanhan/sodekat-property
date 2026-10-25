import type { LucideIcon } from 'lucide-react';
import { Monitor, Moon, Sun } from 'lucide-react';
import type { Appearance } from '@/hooks/use-appearance';
import { useAppearance } from '@/hooks/use-appearance';
import { cn } from '@/lib/utils';

// `label` is shown next to the icon; `title` names icon-only buttons.
const options: {
    value: Appearance;
    icon: LucideIcon;
    label: string;
    title: string;
}[] = [
    { value: 'light', icon: Sun, label: 'Terang', title: 'Tema terang' },
    { value: 'dark', icon: Moon, label: 'Gelap', title: 'Tema gelap' },
    {
        value: 'system',
        icon: Monitor,
        label: 'Sistem',
        title: 'Ikuti tema sistem',
    },
];

type ThemeToggleProps = {
    /** Show text labels next to the icons (used in the mobile menu). */
    showLabels?: boolean;
    className?: string;
};

export function ThemeToggle({
    showLabels = false,
    className,
}: ThemeToggleProps) {
    const { appearance, updateAppearance } = useAppearance();

    return (
        <div
            role="group"
            aria-label="Tema tampilan"
            className={cn(
                'inline-flex gap-1 rounded-lg bg-muted p-1',
                className,
            )}
        >
            {options.map(({ value, icon: Icon, label, title }) => {
                const isActive = appearance === value;

                return (
                    <button
                        key={value}
                        type="button"
                        onClick={() => updateAppearance(value)}
                        aria-pressed={isActive}
                        aria-label={showLabels ? undefined : title}
                        title={showLabels ? undefined : title}
                        data-theme-option={value}
                        className={cn(
                            'flex items-center justify-center rounded-md font-medium transition-colors focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none',
                            // Labelled buttons stack the icon above the text so
                            // all three fit the narrow mobile menu.
                            showLabels
                                ? 'flex-1 flex-col gap-1 px-1 py-2 text-xs'
                                : 'size-8',
                            isActive
                                ? 'bg-card text-foreground shadow-xs'
                                : 'text-muted-foreground hover:text-foreground',
                        )}
                    >
                        <Icon className="size-4" aria-hidden="true" />
                        {showLabels && <span>{label}</span>}
                    </button>
                );
            })}
        </div>
    );
}
