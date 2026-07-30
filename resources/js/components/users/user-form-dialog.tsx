import { Form } from '@inertiajs/react';
import UserController from '@/actions/App/Http/Controllers/UserController';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';

type EmployeeUser = {
    id: number;
    name: string;
    email: string;
    phone: string | null;
    department: string | null;
    status: string;
};

type UserFormDialogProps = {
    user?: EmployeeUser | null;
    open: boolean;
    onOpenChange: (open: boolean) => void;
};

export function UserFormDialog({ user, open, onOpenChange }: UserFormDialogProps) {
    const isEditing = !!user;
    const formOptions = isEditing ? UserController.update.form(user.id) : UserController.store.form();

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent key={user?.id ?? 'create'}>
                <DialogHeader>
                    <DialogTitle>{isEditing ? 'Edit User' : 'Add User'}</DialogTitle>
                    <DialogDescription>
                        {isEditing
                            ? 'Update this employee’s details.'
                            : 'Create a new employee record.'}
                    </DialogDescription>
                </DialogHeader>

                <Form
                    {...formOptions}
                    options={{ preserveScroll: true }}
                    onSuccess={() => onOpenChange(false)}
                    className="space-y-4"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-2">
                                <Label htmlFor="avatar">Photo</Label>
                                <Input id="avatar" name="avatar" type="file" accept="image/*" />
                                <InputError message={errors.avatar} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="name">Name</Label>
                                <Input id="name" name="name" defaultValue={user?.name} required />
                                <InputError message={errors.name} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="email">Email</Label>
                                <Input id="email" name="email" type="email" defaultValue={user?.email} required />
                                <InputError message={errors.email} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="phone">Phone</Label>
                                <Input id="phone" name="phone" defaultValue={user?.phone ?? ''} />
                                <InputError message={errors.phone} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="department">Department</Label>
                                <Input id="department" name="department" defaultValue={user?.department ?? ''} required />
                                <InputError message={errors.department} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="status">Status</Label>
                                <Select name="status" defaultValue={user?.status ?? 'active'}>
                                    <SelectTrigger id="status" className="w-full">
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="active">Active</SelectItem>
                                        <SelectItem value="inactive">Inactive</SelectItem>
                                    </SelectContent>
                                </Select>
                                <InputError message={errors.status} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="password">
                                    Password {isEditing && <span className="text-muted-foreground">(leave blank to keep current)</span>}
                                </Label>
                                <Input id="password" name="password" type="password" required={!isEditing} />
                                <InputError message={errors.password} />
                            </div>

                            <DialogFooter>
                                <Button type="submit" disabled={processing}>
                                    {isEditing ? 'Save Changes' : 'Create User'}
                                </Button>
                            </DialogFooter>
                        </>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}
