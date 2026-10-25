import { Link } from '@inertiajs/react';
import { Menu } from 'lucide-react';
import { Button } from '@/components/ui/button';
import {
    Sheet,
    SheetContent,
    SheetDescription,
    SheetHeader,
    SheetTitle,
    SheetTrigger,
} from '@/components/ui/sheet';
import { BrandLogo } from '@/components/shared/brand-logo';
import { Container } from '@/components/shared/container';
import { ThemeToggle } from '@/components/shared/theme-toggle';
import { useCurrentUrl } from '@/hooks/use-current-url';
import { mainNavigation, publicPaths } from '@/lib/public-paths';
import { cn } from '@/lib/utils';

export function SiteHeader() {
    const { isCurrentUrl } = useCurrentUrl();

    return (
        <header className="sticky top-0 z-40 border-b bg-background/95 backdrop-blur supports-[backdrop-filter]:bg-background/80">
            <Container className="flex h-16 items-center justify-between gap-4">
                <Link
                    href={publicPaths.home}
                    className="rounded-md focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none"
                    aria-label="Sodekat, ke beranda"
                >
                    <BrandLogo />
                </Link>

                <nav aria-label="Navigasi utama" className="hidden md:block">
                    <ul className="flex items-center gap-1">
                        {mainNavigation.map((item) => (
                            <li key={item.href}>
                                <Link
                                    href={item.href}
                                    aria-current={
                                        isCurrentUrl(item.href)
                                            ? 'page'
                                            : undefined
                                    }
                                    className={cn(
                                        'rounded-md px-3 py-2 text-sm font-medium text-muted-foreground transition-colors hover:text-foreground focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none',
                                        isCurrentUrl(item.href) &&
                                            'text-foreground',
                                    )}
                                >
                                    {item.label}
                                </Link>
                            </li>
                        ))}
                    </ul>
                </nav>

                <div className="hidden items-center gap-3 md:flex">
                    <ThemeToggle />
                    <Button asChild>
                        <Link href={publicPaths.contact}>Hubungi kami</Link>
                    </Button>
                </div>

                <Sheet>
                    <SheetTrigger asChild>
                        <Button
                            variant="ghost"
                            size="icon"
                            className="md:hidden"
                        >
                            <Menu className="size-5" aria-hidden="true" />
                            <span className="sr-only">Buka menu</span>
                        </Button>
                    </SheetTrigger>
                    <SheetContent side="right" className="w-72">
                        <SheetHeader>
                            <SheetTitle>
                                <BrandLogo />
                            </SheetTitle>
                            <SheetDescription className="sr-only">
                                Navigasi situs
                            </SheetDescription>
                        </SheetHeader>
                        <nav
                            aria-label="Navigasi utama (seluler)"
                            className="px-4"
                        >
                            <ul className="flex flex-col gap-1">
                                {mainNavigation.map((item) => (
                                    <li key={item.href}>
                                        <Link
                                            href={item.href}
                                            aria-current={
                                                isCurrentUrl(item.href)
                                                    ? 'page'
                                                    : undefined
                                            }
                                            className="block rounded-md px-3 py-2 text-base font-medium hover:bg-accent focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none"
                                        >
                                            {item.label}
                                        </Link>
                                    </li>
                                ))}
                            </ul>
                        </nav>
                        <div className="mt-4 px-4">
                            <p className="mb-2 px-3 text-sm font-medium text-muted-foreground">
                                Tema tampilan
                            </p>
                            <ThemeToggle showLabels className="flex w-full" />
                        </div>
                    </SheetContent>
                </Sheet>
            </Container>
        </header>
    );
}
