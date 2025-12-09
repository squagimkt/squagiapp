import { router } from '@inertiajs/vue3';
import { computed, reactive, type ComputedRef } from 'vue';
import type { DataTableFilters, PaginatedResponse } from '@/types';

interface UsePaginationOptions {
    defaultPerPage?: number;
}

/**
 * Composable for handling paginated data
 */
export function usePagination<T>(
    data: ComputedRef<PaginatedResponse<T>>,
    options: UsePaginationOptions = {}
) {
    const { defaultPerPage = 10 } = options;

    const filters = reactive<DataTableFilters>({
        q: '',
        page: 1,
        perPage: defaultPerPage,
    });

    const items = computed(() => data.value?.data ?? []);
    const meta = computed(() => data.value?.meta);
    const currentPage = computed(() => meta.value?.current_page ?? 1);
    const lastPage = computed(() => meta.value?.last_page ?? 1);
    const total = computed(() => meta.value?.total ?? 0);
    const perPage = computed(() => meta.value?.per_page ?? defaultPerPage);
    const from = computed(() => meta.value?.from ?? 0);
    const to = computed(() => meta.value?.to ?? 0);

    const hasNextPage = computed(() => currentPage.value < lastPage.value);
    const hasPreviousPage = computed(() => currentPage.value > 1);
    const isEmpty = computed(() => items.value.length === 0);

    const updateFilters = (newFilters: Partial<DataTableFilters>) => {
        Object.assign(filters, newFilters);
        router.get(
            window.location.pathname,
            { ...filters },
            {
                preserveState: false,
                preserveScroll: true,
            }
        );
    };

    const goToPage = (page: number) => {
        updateFilters({ page });
    };

    const nextPage = () => {
        if (hasNextPage.value) {
            goToPage(currentPage.value + 1);
        }
    };

    const previousPage = () => {
        if (hasPreviousPage.value) {
            goToPage(currentPage.value - 1);
        }
    };

    const search = (query: string) => {
        updateFilters({ q: query, page: 1 });
    };

    const changePerPage = (newPerPage: number) => {
        updateFilters({ perPage: newPerPage, page: 1 });
    };

    return {
        filters,
        items,
        meta,
        currentPage,
        lastPage,
        total,
        perPage,
        from,
        to,
        hasNextPage,
        hasPreviousPage,
        isEmpty,
        updateFilters,
        goToPage,
        nextPage,
        previousPage,
        search,
        changePerPage,
    };
}
