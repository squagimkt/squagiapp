import { usePage } from '@inertiajs/vue3';
import { computed, type ComputedRef } from 'vue';
import type { Auth, User, UserRole, AppPageProps } from '@/types';

/**
 * Composable for authentication and user data
 */
export function useAuth() {
    const page = usePage<AppPageProps>();

    const auth: ComputedRef<Auth> = computed(() => page.props.auth);
    const user: ComputedRef<User | null> = computed(() => auth.value?.user ?? null);
    const isAuthenticated: ComputedRef<boolean> = computed(() => !!user.value);

    const hasRole = (role: UserRole | UserRole[]): boolean => {
        if (!user.value) return false;
        const roles = Array.isArray(role) ? role : [role];
        return roles.includes(user.value.role);
    };

    const isAdmin: ComputedRef<boolean> = computed(() => hasRole('admin' as UserRole));
    const isUser: ComputedRef<boolean> = computed(() => hasRole('user' as UserRole));
    const isCollaborator: ComputedRef<boolean> = computed(() => hasRole('colab' as UserRole));

    return {
        auth,
        user,
        isAuthenticated,
        isAdmin,
        isUser,
        isCollaborator,
        hasRole,
    };
}
