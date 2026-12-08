import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

/**
 * Consulta los permisos compartidos por HandleInertiaRequests. Sirve para
 * ocultar accesos y botones; la autorización real siempre es del backend.
 */
export function useCan() {
    const page = usePage();
    const permissions = computed(
        () => new Set(page.props.auth?.permissions ?? []),
    );
    const isSuperAdmin = computed(() => Boolean(page.props.auth?.isSuperAdmin));

    function can(permission?: string | null): boolean {
        if (!permission) {
            return true;
        }

        return isSuperAdmin.value || permissions.value.has(permission);
    }

    return { can };
}
