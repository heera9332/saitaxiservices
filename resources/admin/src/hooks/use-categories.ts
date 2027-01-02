import { useMemo } from 'react';
import { useResource } from '@/hooks/use-admin-api';
import type { CategoryRow, PostCategory } from '@/types';

function categoryRows(categories: PostCategory[]): CategoryRow[] {
    const children = new Map<number | null, PostCategory[]>();
    for (const category of categories) {
        const siblings = children.get(category.parent_id) ?? [];
        siblings.push(category);
        children.set(category.parent_id, siblings);
    }

    const rows: CategoryRow[] = [];
    function visit(parentId: number | null, ancestors: number[], prefix: string) {
        for (const category of children.get(parentId) ?? []) {
            const path = prefix + category.name;
            const hasChildren = children.has(category.id);
            rows.push({ ...category, ancestors, path, hasChildren });
            if (hasChildren) visit(category.id, [...ancestors, category.id], path + ' › ');
        }
    }
    visit(null, [], '');
    return rows;
}

export function useCategories() {
    const query = useResource<{ data: PostCategory[] }>('categories');
    const rows = useMemo(() => categoryRows(query.data?.data ?? []), [query.data]);
    return { rows, error: query.error, loading: query.isPending };
}
