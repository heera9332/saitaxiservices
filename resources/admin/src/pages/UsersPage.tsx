import { UserDialog } from '@/components/user-dialog';
import { Badge } from '@/components/ui/badge';
import { useListing } from '@/hooks/use-listing';
import { useState } from 'react';
import { DataTable, type Listing } from '@/components/data-table';
import { Button } from '@/components/ui/button';
import type { User } from '@/types';
import { AdminPage } from '@/components/admin-page';
import { useResource, useAdminMutation } from '@/hooks/use-admin-api';
import { useOutletContext } from 'react-router-dom';

export default function UsersPage() {
    const user = useOutletContext<User>();
    const [editingUser, setEditingUser] = useState<User | 'new' | null>(null);
    const { params, tableProps: listingProps, pagination, resetPage } = useListing();
    const users = useResource<Listing<User>>('users', params);
    const { mutation, write } = useAdminMutation();
    function openUserDialog(account: User | 'new') {
        mutation.reset();
        setEditingUser(account);
    }
    async function deleteUser(account: User) {
        if (!window.confirm('Permanently delete ' + account.name + ' (' + account.email + ')?')) return;
        if (
            (await write('users/' + account.id, {}, 'DELETE')) &&
            users.data?.data.length === 1 &&
            pagination.pageIndex > 0
        ) {
            listingProps.onPaginationChange({ ...pagination, pageIndex: pagination.pageIndex - 1 });
        }
    }
    return (
        <AdminPage
            title="Users"
            loading={users.isFetching}
            pending={mutation.isPending}
            error={mutation.error?.message || users.error?.message}
        >
            <div className="flex justify-end">
                <Button onClick={() => openUserDialog('new')}>Add user</Button>
            </div>
            <DataTable
                {...listingProps}
                loading={listingProps.loading || users.isFetching}
                label="users"
                placeholder="Search by name, email, phone or role"
                result={users.data}
                columns={[
                    { header: 'Name', accessorKey: 'name' },
                    { header: 'Email', accessorKey: 'email' },
                    { header: 'Phone', cell: ({ row }) => row.original.phone || '—' },
                    {
                        header: 'Role',
                        cell: ({ row }) => (
                            <Badge variant="secondary" className="capitalize">
                                {row.original.role}
                            </Badge>
                        ),
                    },
                    {
                        header: 'Actions',
                        cell: ({ row: { original: account } }) => (
                            <div className="flex gap-2">
                                <Button size="sm" variant="outline" onClick={() => openUserDialog(account)}>
                                    Edit
                                </Button>
                                {account.id !== user.id && (
                                    <Button size="sm" variant="destructive" onClick={() => void deleteUser(account)}>
                                        Delete
                                    </Button>
                                )}
                            </div>
                        ),
                    },
                ]}
            />
            {editingUser && (
                <UserDialog
                    account={editingUser === 'new' ? undefined : editingUser}
                    currentUserId={user.id}
                    pending={mutation.isPending}
                    error={mutation.error?.message}
                    onClose={() => {
                        setEditingUser(null);
                        mutation.reset();
                    }}
                    onSave={async (details) => {
                        if (editingUser !== 'new') return write('users/' + editingUser.id, details);
                        if (!(await write('users', details, 'POST'))) return false;
                        listingProps.onSearch('');
                        resetPage();
                        return true;
                    }}
                />
            )}
        </AdminPage>
    );
}
