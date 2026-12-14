import { Moon, Sun } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { useAppearance } from '@/hooks/use-appearance';

export default function ThemeToggle() {
    const { resolvedAppearance, updateAppearance } = useAppearance();
    const isDark = resolvedAppearance === 'dark';

    return (
        <Button
            type="button"
            variant="ghost"
            onClick={() => updateAppearance(isDark ? 'light' : 'dark')}
            aria-label={isDark ? 'Lichte modus' : 'Donkere modus'}
            title={isDark ? 'Lichte modus' : 'Donkere modus'}
        >
            {isDark ? <Sun /> : <Moon />}
            <span className="hidden sm:inline">
                {isDark ? 'Licht' : 'Donker'}
            </span>
        </Button>
    );
}
