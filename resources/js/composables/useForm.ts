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
            successMessage?: string;
            preserveScroll?: boolean;
        } = {}
    ) => {
        const {
            onSuccess,
            onError,
            successMessage = 'Operação realizada com sucesso!',
            preserveScroll = true,
        } = options;

        form.submit(method, url, {
            preserveScroll,
            onSuccess: () => {
                toast.success(successMessage);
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
