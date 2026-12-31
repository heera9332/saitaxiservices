import { create } from 'zustand';

const TOKEN_KEY = 'sai-taxi-admin-token';

function getToken(): string | null {
    try {
        return localStorage.getItem(TOKEN_KEY);
    } catch {
        return null;
    }
}

function setToken(token: string | null): void {
    try {
        if (token) {
            localStorage.setItem(TOKEN_KEY, token);
        } else {
            localStorage.removeItem(TOKEN_KEY);
        }
    } catch {
        // Ignore storage errors
    }
}

interface AdminState {
    token: string | null;
    number: number;
    search: string;
    setNumber: (number: number) => void;
    setSearch: (search: string) => void;
    setSession: (token: string | null) => void;
}

export const useAdminStore = create<AdminState>((set) => ({
    token: getToken(),
    number: 1,
    search: '',
    setNumber: (number) => set({ number }),
    setSearch: (search) => set({ search, number: 1 }),
    setSession: (token) => {
        setToken(token);
        set({ token, number: 1, search: '' });
    },
}));
