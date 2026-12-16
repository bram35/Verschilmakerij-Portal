import ThemeToggle from '@/components/theme-toggle';
import WaardelabLogo from '@/components/waardelab-logo';
import type { AuthLayoutProps } from '@/types';

export default function AuthSimpleLayout({
    children,
    title,
    description,
}: AuthLayoutProps) {
    return (
        <div className="relative isolate flex min-h-svh flex-col bg-background">
            <div className="page-backdrop" aria-hidden="true" />
            <div className="flex justify-end p-3">
                <ThemeToggle />
            </div>
            <div className="flex flex-1 flex-col items-center justify-center p-6 pt-0 md:p-10 md:pt-0">
                <div className="flex w-full max-w-sm flex-col gap-8">
                    <div className="flex flex-col items-center gap-2 text-center">
                        <WaardelabLogo size="lg" className="mb-4" />
                        <h1 className="text-2xl">{title}</h1>
                        <p className="text-sm text-muted-foreground">
                            {description}
                        </p>
                    </div>
                    <div className="rounded-xl border bg-card p-6 shadow-sm">
                        {children}
                    </div>
                </div>
            </div>
        </div>
    );
}
