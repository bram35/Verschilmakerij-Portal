import { usePage } from '@inertiajs/react';
import ThemeToggle from '@/components/theme-toggle';
import type { AuthLayoutProps } from '@/types';

export default function AuthSimpleLayout({
    children,
    title,
    description,
}: AuthLayoutProps) {
    const { name } = usePage().props;

    return (
        <div className="flex min-h-svh flex-col bg-background">
            <div className="flex justify-end p-3">
                <ThemeToggle />
            </div>
            <div className="flex flex-1 flex-col items-center justify-center p-6 pt-0 md:p-10 md:pt-0">
                <div className="flex w-full max-w-sm flex-col gap-8">
                    <div className="space-y-2 text-center">
                        <p className="text-2xl font-semibold">{name}</p>
                        <h1 className="text-lg font-medium">{title}</h1>
                        <p className="text-sm text-muted-foreground">
                            {description}
                        </p>
                    </div>
                    {children}
                </div>
            </div>
        </div>
    );
}
