import { useForm as useInertiaForm, type InertiaForm } from '@inertiajs/vue3';
import { useToast } from './useToast';
import type { ValidationErrors } from '@/types';

/**
 * Enhanced form composable with toast notifications
 */
export function useForm<TForm extends Record<string, any>>(data: TForm) {
    const form = useInertiaForm(data);
    const toast = useToast();

    const submit = async (
        method: 'get' | 'post' | 'put' | 'patch' | 'delete',
        url: string,
        options: {
            onSuccess?: () => void;
            onError?: (errors: ValidationErrors) => void;
            // Make success toast opt-in. If omitted or empty, no toast will be shown here
            // and pages can rely on server flash -> page mounted toast instead.
            successMessage?: string;
            preserveScroll?: boolean;
        } = {}
    ) => {
        const {
            onSuccess,
            onError,
            successMessage = '',
            preserveScroll = true,
        } = options;

        form.submit(method, url, {
            preserveScroll,
            onSuccess: () => {
                // Only show a success toast if the caller provided a non-empty message.
                if (successMessage && successMessage.length > 0) {
                    toast.success(successMessage);
                }
                onSuccess?.();
            },
            onError: (errors) => {
                const errorMessages = Object.values(errors).flat();
                if (errorMessages.length > 0) {
                    toast.error(errorMessages[0] as string);
                }
                onError?.(errors);
            },
        });
    };

    return {
        ...form,
        submit,
    };
}
