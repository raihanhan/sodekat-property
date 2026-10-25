import type { ReactNode } from 'react';
import { Container } from '@/components/shared/container';

export function PageHeader({
    title,
    description,
}: {
    title: string;
    description?: ReactNode;
}) {
    return (
        <div className="border-b bg-secondary/60">
            <Container className="py-10">
                <h1 className="text-2xl font-bold tracking-tight sm:text-3xl">
                    {title}
                </h1>
                {description && (
                    <p className="mt-2 max-w-2xl text-muted-foreground">
                        {description}
                    </p>
                )}
            </Container>
        </div>
    );
}
