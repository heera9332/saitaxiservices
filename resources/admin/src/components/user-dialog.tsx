import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import type { User } from '@/types';

type UserDialogProps = {
    account?: User;
    currentUserId: number;
    pending: boolean;
    error?: string;
    onClose: () => void;
    onSave: (details: object) => Promise<boolean>;
};

export function UserDialog({ account, currentUserId, pending, error, onClose, onSave }: UserDialogProps) {
    const ownAccount = account?.id === currentUserId;
    return (
        <Dialog open onOpenChange={(open) => { if (!open && !pending) onClose(); }}>
            <DialogContent showCloseButton={!pending} className="max-h-[90dvh] overflow-y-auto">
                <DialogHeader>
                    <DialogTitle>{account ? 'Edit user' : 'Add user'}</DialogTitle>
                    <DialogDescription>
                        {ownAccount ? 'You can update your contact details and password.' : 'Admins can manage all users and site settings.'}
                    </DialogDescription>
                </DialogHeader>
                <form
                    onSubmit={async (event) => {
                        event.preventDefault();
                        const details = new FormData(event.currentTarget);
                        if (!details.get('password')) details.delete('password');
                        if (await onSave(Object.fromEntries(details))) onClose();
                    }}
                >
                    <fieldset disabled={pending} className="grid gap-4">
                        <label>
                            Name
                            <Input name="name" required maxLength={255} defaultValue={account?.name} />
                        </label>
                        <label>
                            Email
                            <Input name="email" type="email" required maxLength={255} defaultValue={account?.email} />
                        </label>
                        <label>
                            Phone (optional)
                            <Input name="phone" type="tel" maxLength={30} defaultValue={account?.phone ?? ''} />
                        </label>
                        <div>
                            <label htmlFor="user-role">Role</label>
                            <Select name="role" defaultValue={account?.role ?? 'customer'} disabled={pending || ownAccount}>
                                <SelectTrigger id="user-role" className="w-full"><SelectValue /></SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="admin">Admin</SelectItem>
                                    <SelectItem value="customer">Customer</SelectItem>
                                    <SelectItem value="driver">Driver</SelectItem>
                                    {account?.role === 'dispatcher' && <SelectItem value="dispatcher">Dispatcher</SelectItem>}
                                </SelectContent>
                            </Select>
                        </div>
                        <label>
                            {account ? 'New password (optional)' : 'Password'}
                            <Input name="password" type="password" autoComplete="new-password" required={!account} minLength={8} maxLength={72} />
                            <span className="text-xs text-muted-foreground">Use at least 8 characters.</span>
                        </label>
                        {error && <p role="alert" className="text-destructive">{error}</p>}
                        <DialogFooter>
                            <Button type="button" variant="outline" onClick={onClose}>Cancel</Button>
                            <Button>{pending ? 'Saving…' : account ? 'Save changes' : 'Add user'}</Button>
                        </DialogFooter>
                    </fieldset>
                </form>
            </DialogContent>
        </Dialog>
    );
}
