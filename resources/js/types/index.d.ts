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
    Collaborator = 'colab',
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
