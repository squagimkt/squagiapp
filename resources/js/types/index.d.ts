/**
 * Authentication types
 */
export interface Auth {
    user: User;
}

/**
 * Base page props extending Inertia props
 */
export type AppPageProps<T extends Record<string, unknown> = Record<string, unknown>> = T & {
    name: string;
    quote: { message: string; author: string };
    auth: Auth;
};

/**
 * User roles enum
 */
export enum UserRole {
    Admin = 'admin',
    User = 'user',
    Designer = 'designer',
    TrafficManager = 'traffic_manager',
    Developer = 'developer',
    DeveloperWp = 'developer_wp',
    Manager = 'manager',
    Financial = 'financial',
    Accounting = 'accounting',
    Lawyer = 'lawyer',
    Seller = 'seller',
}

/**
 * User model
 */
export interface User {
    id: number;
    first_name: string;
    last_name: string | null;
    name: string;
    email: string | null;
    phone: string | null;
    role: UserRole;
    status: boolean;
    pix?: string | null;
    pix_type?: string | null;
    avatar?: string;
    email_verified_at: string | null;
    created_at: string;
    updated_at: string;
    companies?: Company[];
}

/**
 * Company model
 */
export interface Company {
    id: number;
    name: string;
    document?: string | null;
    email?: string | null;
    phone?: string | null;
    website?: string | null;
    niche?: string | null;
    country?: string | null;
    state?: string | null;
    city?: string | null;
    status: boolean;
    created_at: string;
    updated_at: string;
}

/**
 * Company user roles
 */
export enum CompanyUserRole {
    Owner = 'owner',
    Member = 'member',
}

/**
 * Company-User relationship model
 */
export interface CompanyUser {
    id: number;
    company_id: number;
    user_id: number;
    role: CompanyUserRole;
    status: boolean;
    created_at: string;
    updated_at: string;
    user?: User;
    company?: Company;
}

/**
 * Pagination meta data
 */
export interface PaginationMeta {
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    from: number;
    to: number;
}

/**
 * Paginated response wrapper
 */
export interface PaginatedResponse<T> {
    data: T[];
    meta: PaginationMeta;
}

/**
 * Form validation errors
 */
export type ValidationErrors = Record<string, string | string[]>;

/**
 * Toast notification types
 */
export enum ToastType {
    Success = 'success',
    Error = 'error',
    Info = 'info',
    Warning = 'warning',
}

/**
 * Filter params for data tables
 */
export interface DataTableFilters {
    q?: string;
    page?: number;
    perPage?: number;
}

/**
 * Expense Category model
 */
export interface ExpenseCategory {
    id: number;
    name: string;
    description?: string | null;
    created_at: string;
    updated_at: string;
}

/**
 * Expense type enum
 */
export enum ExpenseType {
    Fixed = 'fixa',
    Variable = 'variável',
}

/**
 * Expense status enum
 */
export enum ExpenseStatus {
    Pending = 'pendente',
    Paid = 'pago',
    Cancelled = 'cancelado',
    Refund = 'reembolso',
}

/**
 * Expense Payment model
 */
export interface ExpensePayment {
    id: number;
    expense_id: number;
    transaction_id?: string | null;
    date: string;
    date_formatted: string;
    value: number;
    value_formatted: string;
    file?: string | null;
    file_url?: string | null;
    comment?: string | null;
    payment_method?: PaymentMethod | null;
    approved_by_user_id?: number | null;
    approved_at?: string | null;
    created_at: string;
    created_at_formatted: string;
    expense?: Partial<Expense>;
    approved_by?: Partial<User> | null;
}

/**
 * Collaborator (Colab) Payment linked to an Expense
 */
export interface ColabLinkedPayment {
    id: number;
    value: number;
    value_formatted: string;
    status: 'pending' | 'requested' | 'received' | 'cancelled';
    created_at?: string | null;
    created_at_formatted?: string | null;
}

/**
 * Expense model
 */
export interface Expense {
    id: number;
    name: string;
    type: ExpenseType;
    comment?: string | null;
    status: ExpenseStatus;
    payment_limit_date?: string | null;
    payment_limit_date_formatted?: string | null;
    value: number;
    value_formatted: string;
    discount_amount?: number | null;
    discount_amount_formatted?: string | null;
    fine_amount?: number | null;
    fine_amount_formatted?: string | null;
    infinite_recurrence: boolean;
    recurrence_period?: string | null;
    billable: boolean;
    code?: string | null;
    file?: string | null;
    file_url?: string | null;
    due_date_reminder: boolean;
    reminder_days?: number | null;
    parent_expense_id?: number | null;
    is_parcel: boolean;
    parcel_number?: string | null;
    total_parcels?: number | null;
    created_at: string;
    created_at_formatted: string;
    updated_at: string;
    
    // Relacionamentos
    category?: ExpenseCategory;
    user?: Partial<User> | null;
    company?: Partial<Company> | null;
    payments?: ExpensePayment[];
    payments_colab?: ColabLinkedPayment[];
    parent_expense?: {
        id: number;
        name: string;
        payment_limit_date_formatted?: string;
        value_formatted: string;
        status: ExpenseStatus;
        is_overdue: boolean;
        total_parcels?: number | null;
        siblings?: Array<{
            id: number;
            name: string;
            payment_limit_date_formatted?: string;
            value_formatted: string;
            status: ExpenseStatus;
            is_overdue: boolean;
            parcel_number?: string | null;
        }>;
    } | null;
    children?: Array<{
        id: number;
        name: string;
        payment_limit_date_formatted?: string;
        value_formatted: string;
        status: ExpenseStatus;
        is_overdue: boolean;
        parcel_number?: string | null;
    }>;
    
    // Atributos calculados
    total_paid: number;
    total_paid_formatted: string;
    pending_value: number;
    pending_value_formatted: string;
    is_fully_paid: boolean;
    is_overdue: boolean;
}

/**
 * Payment method enum
 */
export enum PaymentMethod {
    Pix = 'pix',
    Ted = 'ted',
    Boleto = 'boleto',
    CartaoCredito = 'cartao_credito',
    CartaoDebito = 'cartao_debito',
    Dinheiro = 'dinheiro',
}

/**
 * Expense Statistics
 */
export interface ExpenseStatistics {
    total: number;
    pending: number;
    paid: number;
    overdue: number;
    total_value: number;
    pending_value: number;
    paid_value: number;
    month_total: number;
    month_paid: number;
}
