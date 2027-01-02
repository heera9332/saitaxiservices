import { useQuery, useMutation, useQueryClient } from '@tanstack/react-query';
import { apiRequest } from '@/lib/api';
import type { User } from '@/types';
import { useOutletContext } from 'react-router-dom';

type Change = { path: string; body: object; method: string };

export function useResource<T>(path: string, params = '', enabled = true) {
    return useQuery({
        queryKey: ['admin', path, params],
        enabled,
        queryFn: ({ signal }) => apiRequest<T>('/admin/' + path + params, { signal }),
    });
}

export function useAdminMutation() {
    const client = useQueryClient();
    const user = useOutletContext<User>();
    const mutation = useMutation({
        gcTime: 0,
        mutationFn: ({ path, body, method }: Change) =>
            apiRequest('/admin/' + path, { method, body: JSON.stringify(body) }),
        onSuccess: async (_, { path }) => {
            const group = path.split('/')[0];
            if (group === 'users') {
                await Promise.all([
                    client.invalidateQueries({ queryKey: ['admin', 'users'] }),
                    client.invalidateQueries({ queryKey: ['admin', 'bookings', 'options'] }),
                ]);
                if (path === 'users/' + user.id) await client.invalidateQueries({ queryKey: ['profile'] });
                return;
            }
            const affected = new Set([group, 'dashboard']);
            if (group === 'posts') {
                affected.add('settings/global');
                affected.add('categories');
            }
            if (group === 'categories') affected.add('posts');
            if (group !== 'bookings') affected.add('bookings');
            await Promise.all([...affected].map((key) => client.invalidateQueries({ queryKey: ['admin', key] })));
        },
    });
    async function write(path: string, body: object, method = 'PATCH') {
        try {
            await mutation.mutateAsync({ path, body, method });
            return true;
        } catch {
            return false;
        }
    }

    return { mutation, write };
}
