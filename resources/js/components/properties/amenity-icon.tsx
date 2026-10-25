import {
    Car,
    Cctv,
    Check,
    Droplets,
    Dumbbell,
    Hospital,
    Route,
    School,
    ShieldCheck,
    ShoppingCart,
    Snowflake,
    Sofa,
    Trees,
    Utensils,
    Waves,
    Wifi,
    Zap,
} from 'lucide-react';
import type { LucideIcon } from 'lucide-react';

// Mirrors the whitelist in App\Enums\AmenityIcon.
const icons: Record<string, LucideIcon> = {
    waves: Waves,
    trees: Trees,
    'shield-check': ShieldCheck,
    cctv: Cctv,
    car: Car,
    snowflake: Snowflake,
    utensils: Utensils,
    dumbbell: Dumbbell,
    route: Route,
    zap: Zap,
    droplets: Droplets,
    wifi: Wifi,
    school: School,
    'shopping-cart': ShoppingCart,
    hospital: Hospital,
    sofa: Sofa,
};

export function AmenityIcon({
    name,
    className,
}: {
    name: string | null;
    className?: string;
}) {
    const Icon = (name !== null && icons[name]) || Check;

    return <Icon className={className} aria-hidden="true" />;
}
