import { useAdminStore } from '@/lib/store';

export class ApiError extends Error {
    status: number;
    errors?: Record<string, string[]>;

    constructor(message: string, status: number, errors?: Record<string, string[]>) {
        super(message);
        this.status = status;
        this.errors = errors;
    }
}

export async function apiRequest<T>(path: string, options: RequestInit = {}): Promise<T> {
    const token = useAdminStore.getState().token;
    const headers: Record<string, string> = {
        Accept: 'application/json',
        'Content-Type': 'application/json',
        ...(options.headers as Record<string, string> | undefined),
    };

    if (token && path !== '/admin/login') {
        headers.Authorization = `Bearer ${token}`;
    }

    const response = await fetch(`/api${path}`, {
        ...options,
        headers,
    });

    if (response.status === 204) {
        return undefined as T;
    }

    const text = await response.text();
    const data = text ? JSON.parse(text) : null;

    if (!response.ok) {
        if (
            response.status === 401 &&
            token &&
            token === useAdminStore.getState().token &&
            path !== '/admin/login'
        ) {
            useAdminStore.getState().setSession(null);
        }
        throw new ApiError(
            data?.message ?? `Request failed with status ${response.status}`,
            response.status,
            data?.errors,
        );
    }

    return data as T;
}
