import {
    ArrowLeftRight,
    CircleHelp,
    FileSignature,
    LayoutGrid,
    PackageOpen,
    Settings2,
    UsersRound,
} from '@lucide/vue';
import type { LucideIcon } from '@lucide/vue';
import { computed } from 'vue';
import { groups } from '@/components/appNavigation';
import { useCurrentUrl } from '@/composables/useCurrentUrl';
import type { Tone } from '@/lib/tones';
import { toUrl } from '@/lib/utils';

type PageMeta = { icon: LucideIcon; tone: Tone };

/** Pantallas que ya no están en el menú pero siguen abiertas. */
const extra: Record<string, PageMeta> = {
    '/prestamos': { icon: ArrowLeftRight, tone: 'slate' },
    '/consumibles': { icon: PackageOpen, tone: 'slate' },
    '/responsivas': { icon: FileSignature, tone: 'slate' },
    '/responsables': { icon: UsersRound, tone: 'slate' },
    '/ayuda': { icon: CircleHelp, tone: 'slate' },
    '/settings': { icon: Settings2, tone: 'slate' },
};

/**
 * Ícono y color del módulo de la página actual, tomados del menú: así el
 * encabezado de cada pantalla repite la señal que se ve en la barra lateral.
 */
export function usePageMeta() {
    const { currentUrl } = useCurrentUrl();

    const entries = computed(() => {
        const list: [string, PageMeta][] = groups
            .flatMap((group) => group.items)
            .filter((item) => item.icon)
            .map((item) => [
                toUrl(item.href),
                { icon: item.icon as LucideIcon, tone: item.tone ?? 'slate' },
            ]);

        return [...list, ...Object.entries(extra)]
            .filter(([href]) => href !== '/')
            .sort((a, b) => b[0].length - a[0].length);
    });

    return computed<PageMeta>(() => {
        const url = currentUrl.value;
        const match = entries.value.find(
            ([href]) => url === href || url.startsWith(`${href}/`),
        );

        return match?.[1] ?? { icon: LayoutGrid, tone: 'slate' };
    });
}
