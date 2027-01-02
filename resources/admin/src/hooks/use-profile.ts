import { useQuery } from '@tanstack/react-query';
import { apiRequest } from '@/lib/api';
import { useAdminStore } from '@/lib/store';
import type { User } from '@/types';

export function useProfile() {
    const token = useAdminStore((state) => state.token);
    const profile = useQuery({
        queryKey: ['profile'],
        enabled: !!token,
        queryFn: ({ signal }) => apiRequest<{ user: User }>('/admin/me', { signal }),
    });
    return { token, profile };
}
