import SimpleLayout from '@/layouts/app/simple-layout';
import type { BreadcrumbItem } from '@/types';

export default function AppLayout({
    children,
}: {
    breadcrumbs?: BreadcrumbItem[];
    children: React.ReactNode;
}) {
    return <SimpleLayout>{children}</SimpleLayout>;
}
