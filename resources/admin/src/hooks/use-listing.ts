import { useEffect, useState } from 'react';

export function useListing(initialSize = 20) {
    const [searchInput, setSearchInput] = useState('');
    const [search, setSearch] = useState('');
    const [pagination, setPagination] = useState({ pageIndex: 0, pageSize: initialSize });
    const params =
        '?' +
        new URLSearchParams({ page: String(pagination.pageIndex + 1), per_page: String(pagination.pageSize), search });
    const term = searchInput.trim();
    useEffect(() => {
        if (term === search) return;
        const timer = window.setTimeout(
            () => {
                setSearch(term);
                setPagination((current) => ({ ...current, pageIndex: 0 }));
            },
            term ? 300 : 0,
        );
        return () => window.clearTimeout(timer);
    }, [term, search]);

    function resetPage() {
        setPagination((current) => ({ ...current, pageIndex: 0 }));
    }

    return {
        params,
        search,
        pagination,
        resetPage,
        tableProps: {
            search: searchInput,
            onSearch: setSearchInput,
            loading: term !== search,
            pagination,
            onPaginationChange: setPagination,
        },
    };
}
