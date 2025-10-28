import { useToast as useVueToast } from 'vue-toastification';
import type { ToastType } from '@/types';

/**
 * Composable for showing toast notifications
 */
export function useToast() {
    const toast = useVueToast();

    const show = (message: string, type: ToastType = 'info' as ToastType) => {
        switch (type) {
            case 'success':
                toast.success(message);
                break;
            case 'error':
                toast.error(message);
                break;
            case 'warning':
                toast.warning(message);
                break;
            case 'info':
            default:
                toast.info(message);
                break;
        }
    };

    const success = (message: string) => show(message, 'success' as ToastType);
    const error = (message: string) => show(message, 'error' as ToastType);
    const warning = (message: string) => show(message, 'warning' as ToastType);
    const info = (message: string) => show(message, 'info' as ToastType);

    return {
        show,
        success,
        error,
        warning,
        info,
    };
}
