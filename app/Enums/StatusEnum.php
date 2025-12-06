<?php

namespace App\Enums;

/**
 * Status constants for Invoices, Expenses, and Estimates
 * All database values are stored in English, translations are handled by the frontend
 */
class StatusEnum
{
    // ===== EXPENSE STATUSES =====
    const EXPENSE_PENDING = 'pending';
    const EXPENSE_PAID = 'paid';
    const EXPENSE_CANCELED = 'canceled';
    const EXPENSE_REFUND = 'refund';

    public static function getExpenseStatuses(): array
    {
        return [
            self::EXPENSE_PENDING,
            self::EXPENSE_PAID,
            self::EXPENSE_CANCELED,
            self::EXPENSE_REFUND,
        ];
    }

    // ===== INVOICE STATUSES =====
    const INVOICE_PENDING = 'pending';
    const INVOICE_PAID = 'paid';
    const INVOICE_CANCELED = 'canceled';
    const INVOICE_REFUND = 'refund';

    public static function getInvoiceStatuses(): array
    {
        return [
            self::INVOICE_PENDING,
            self::INVOICE_PAID,
            self::INVOICE_CANCELED,
            self::INVOICE_REFUND,
        ];
    }

    // ===== ESTIMATE STATUSES =====
    const ESTIMATE_PENDING = 'pending';
    const ESTIMATE_ACCEPTED = 'accepted';
    const ESTIMATE_REJECTED = 'rejected';
    const ESTIMATE_EXPIRED = 'expired';

    public static function getEstimateStatuses(): array
    {
        return [
            self::ESTIMATE_PENDING,
            self::ESTIMATE_ACCEPTED,
            self::ESTIMATE_REJECTED,
            self::ESTIMATE_EXPIRED,
        ];
    }

    /**
     * Map English status to Portuguese for frontend display
     * 
     * @param string $status English status value from database
     * @param string $type Type of entity: 'expense', 'invoice', 'estimate'
     * @return string Portuguese translation for frontend
     */
    public static function toPortuguese(string $status, string $type = 'expense'): string
    {
        $translations = [
            'expense' => [
                self::EXPENSE_PENDING => 'Pendente',
                self::EXPENSE_PAID => 'Pago',
                self::EXPENSE_CANCELED => 'Cancelado',
                self::EXPENSE_REFUND => 'Reembolso',
            ],
            'invoice' => [
                self::INVOICE_PENDING => 'Pendente',
                self::INVOICE_PAID => 'Pago',
                self::INVOICE_CANCELED => 'Cancelado',
                self::INVOICE_REFUND => 'Reembolso',
            ],
            'estimate' => [
                self::ESTIMATE_PENDING => 'Pendente',
                self::ESTIMATE_ACCEPTED => 'Aceito',
                self::ESTIMATE_REJECTED => 'Recusado',
                self::ESTIMATE_EXPIRED => 'Expirado',
            ],
        ];

        return $translations[$type][$status] ?? $status;
    }

    /**
     * Map Portuguese status to English for database storage
     * 
     * @param string $status Portuguese status value from frontend
     * @param string $type Type of entity: 'expense', 'invoice', 'estimate'
     * @return string English value for database
     */
    public static function toEnglish(string $status, string $type = 'expense'): string
    {
        $translations = [
            'expense' => [
                'Pendente' => self::EXPENSE_PENDING,
                'Pago' => self::EXPENSE_PAID,
                'Cancelado' => self::EXPENSE_CANCELED,
                'Reembolso' => self::EXPENSE_REFUND,
                'pendente' => self::EXPENSE_PENDING,
                'pago' => self::EXPENSE_PAID,
                'cancelado' => self::EXPENSE_CANCELED,
                'reembolso' => self::EXPENSE_REFUND,
            ],
            'invoice' => [
                'Pendente' => self::INVOICE_PENDING,
                'Pago' => self::INVOICE_PAID,
                'Cancelado' => self::INVOICE_CANCELED,
                'Reembolso' => self::INVOICE_REFUND,
                'pendente' => self::INVOICE_PENDING,
                'pago' => self::INVOICE_PAID,
                'cancelado' => self::INVOICE_CANCELED,
                'reembolso' => self::INVOICE_REFUND,
            ],
            'estimate' => [
                'Pendente' => self::ESTIMATE_PENDING,
                'Aceito' => self::ESTIMATE_ACCEPTED,
                'Recusado' => self::ESTIMATE_REJECTED,
                'Expirado' => self::ESTIMATE_EXPIRED,
                'pendente' => self::ESTIMATE_PENDING,
                'aceito' => self::ESTIMATE_ACCEPTED,
                'recusado' => self::ESTIMATE_REJECTED,
                'expirado' => self::ESTIMATE_EXPIRED,
            ],
        ];

        return $translations[$type][$status] ?? $status;
    }

    /**
     * Get all status translations for a specific type
     * Useful for selects and filters in the frontend
     */
    public static function getTranslations(string $type = 'expense'): array
    {
        $englishStatuses = self::getAllStatuses($type);
        $translations = [];

        foreach ($englishStatuses as $status) {
            $translations[$status] = self::toPortuguese($status, $type);
        }

        return $translations;
    }

    /**
     * Get all English statuses for a specific type
     */
    public static function getAllStatuses(string $type = 'expense'): array
    {
        return match ($type) {
            'expense' => self::getExpenseStatuses(),
            'invoice' => self::getInvoiceStatuses(),
            'estimate' => self::getEstimateStatuses(),
            default => [],
        };
    }
}
