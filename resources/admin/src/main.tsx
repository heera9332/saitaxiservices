import { QueryClient, QueryClientProvider } from '@tanstack/react-query';
import { useAdminStore } from '@/lib/store';
import { ApiError } from '@/lib/api';
import { createRoot } from 'react-dom/client';
import { BrowserRouter } from 'react-router-dom';
import { App } from '@/App';

const root = document.getElementById('admin-root')!;

const client = new QueryClient({
    defaultOptions: {
        queries: {
            staleTime: 30_000,
            retry: (failures, error) => failures < 1 && !(error instanceof ApiError && error.status < 500),
        },
    },
});

useAdminStore.subscribe((state, previous) => {
    if (previous.token && previous.token !== state.token) client.clear();
});

createRoot(root).render(
    <QueryClientProvider client={client}>
        <BrowserRouter basename="/admin">
            <App appName={root.dataset.appName || 'Sai Taxi Services'} />
        </BrowserRouter>
    </QueryClientProvider>,
);
