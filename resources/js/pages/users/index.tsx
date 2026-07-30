import { Head, Link, router } from '@inertiajs/react';
import { ArrowDownAZ, ArrowUpAZ, Eye, Pencil, PlusIcon, Trash2 } from 'lucide-react';
import { useEffect, useState } from 'react';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { Badge } from '@/components/ui/badge';
import { Button, buttonVariants } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import {
    Pagination,
    PaginationContent,
    PaginationItem,
} from '@/components/ui/pagination';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { DeleteUserDialog } from '@/components/users/delete-user-dialog';
import { UserFormDialog } from '@/components/users/user-form-dialog';
import { useInitials } from '@/hooks/use-initials';
import { cn } from '@/lib/utils';
import { dashboard } from '@/routes';
import { index, show } from '@/routes/users';

type EmployeeUser = {
    id: number;
    name: string;
    email: string;
    phone: string | null;
    department: string | null;
    status: string;
    avatar_url: string | null;
};

type PaginationLinkItem = {
    url: string | null;
    label: string;
    active: boolean;
};

type Filters = {
    search: string | null;
    status: string | null;
    department: string | null;
    sort: 'asc' | 'desc';
};

type UsersIndexProps = {
    users: {
        data: EmployeeUser[];
        links: PaginationLinkItem[];
    };
    filters: Filters;
    departments: string[];
};

const ALL = '__all__';

export default function UsersIndex({ users, filters, departments }: UsersIndexProps) {
    const [search, setSearch] = useState(filters.search ?? '');
    const getInitials = useInitials();
    const [editingUser, setEditingUser] = useState<EmployeeUser | null>(null);
    const [createOpen, setCreateOpen] = useState(false);
    const [deletingUser, setDeletingUser] = useState<EmployeeUser | null>(null);

    // Create/update/delete redirect back to the unfiltered index. Inertia
    // reuses this component instance rather than remounting it, so local
    // filter state has to be resynced whenever the server's filter state
    // changes underneath it (e.g. after those redirects). Adjusted during
    // render (React's documented pattern) rather than in an effect, to
    // avoid an extra render pass.
    const [prevFiltersSearch, setPrevFiltersSearch] = useState(filters.search);

    if (filters.search !== prevFiltersSearch) {
        setPrevFiltersSearch(filters.search);
        setSearch(filters.search ?? '');
    }

    function applyFilters(overrides: Partial<Filters> = {}) {
        const next = { ...filters, search, ...overrides };

        router.get(
            index().url,
            {
                search: next.search || undefined,
                status: next.status || undefined,
                department: next.department || undefined,
                sort: next.sort,
            },
            { preserveState: true, replace: true },
        );
    }

    useEffect(() => {
        const timeout = setTimeout(() => {
            if (search === (filters.search ?? '')) {
return;
}

            applyFilters({ search });
        }, 300);

        return () => clearTimeout(timeout);
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [search]);

    return (
        <>
            <Head title="Users" />
            <div className="flex h-full flex-1 flex-col gap-4 rounded-xl p-4">
                <div className="flex items-center justify-between gap-4 overflow-x-auto">
                    <div className="flex items-center gap-2">
                        <Input
                            value={search}
                            onChange={(event) => setSearch(event.target.value)}
                            placeholder="Search by name, email, or department..."
                            className="w-64 shrink-0"
                        />

                        <Select
                            value={filters.status || ALL}
                            onValueChange={(value) => applyFilters({ status: value === ALL ? null : value })}
                        >
                            <SelectTrigger className="w-36 shrink-0">
                                <SelectValue placeholder="Status" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value={ALL}>All statuses</SelectItem>
                                <SelectItem value="active">Active</SelectItem>
                                <SelectItem value="inactive">Inactive</SelectItem>
                            </SelectContent>
                        </Select>

                        <Select
                            value={filters.department || ALL}
                            onValueChange={(value) => applyFilters({ department: value === ALL ? null : value })}
                        >
                            <SelectTrigger className="w-44 shrink-0">
                                <SelectValue placeholder="Department" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value={ALL}>All departments</SelectItem>
                                {departments.map((department) => (
                                    <SelectItem key={department} value={department}>
                                        {department}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>

                        <Button
                            variant="outline"
                            size="icon"
                            className="shrink-0"
                            title={filters.sort === 'desc' ? 'Sorted Z-A' : 'Sorted A-Z'}
                            onClick={() => applyFilters({ sort: filters.sort === 'desc' ? 'asc' : 'desc' })}
                        >
                            {filters.sort === 'desc' ? <ArrowDownAZ /> : <ArrowUpAZ />}
                        </Button>
                    </div>

                    <Button className="shrink-0" onClick={() => setCreateOpen(true)}>
                        <PlusIcon />
                        Add User
                    </Button>
                </div>

                <div className="rounded-xl border">
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>Employee</TableHead>
                                <TableHead>Phone</TableHead>
                                <TableHead>Department</TableHead>
                                <TableHead>Status</TableHead>
                                <TableHead className="text-right">Actions</TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {users.data.length === 0 && (
                                <TableRow>
                                    <TableCell colSpan={5} className="text-center text-muted-foreground">
                                        No users found.
                                    </TableCell>
                                </TableRow>
                            )}

                            {users.data.map((user) => (
                                <TableRow key={user.id}>
                                    <TableCell>
                                        <div className="flex items-center gap-3">
                                            <Avatar>
                                                <AvatarImage src={user.avatar_url ?? undefined} alt={user.name} />
                                                <AvatarFallback>{getInitials(user.name)}</AvatarFallback>
                                            </Avatar>
                                            <div>
                                                <div className="font-medium">{user.name}</div>
                                                <div className="text-xs text-muted-foreground">{user.email}</div>
                                            </div>
                                        </div>
                                    </TableCell>
                                    <TableCell>{user.phone ?? '—'}</TableCell>
                                    <TableCell>{user.department ?? '—'}</TableCell>
                                    <TableCell>
                                        <Badge variant={user.status === 'active' ? 'default' : 'secondary'}>
                                            {user.status}
                                        </Badge>
                                    </TableCell>
                                    <TableCell className="text-right">
                                        <Button variant="ghost" size="icon" title="View" aria-label={`View ${user.name}`} asChild>
                                            <Link href={show(user.id)}>
                                                <Eye />
                                            </Link>
                                        </Button>
                                        <Button
                                            variant="ghost"
                                            size="icon"
                                            title="Edit"
                                            aria-label={`Edit ${user.name}`}
                                            onClick={() => setEditingUser(user)}
                                        >
                                            <Pencil />
                                        </Button>
                                        <Button
                                            variant="ghost"
                                            size="icon"
                                            title="Delete"
                                            aria-label={`Delete ${user.name}`}
                                            className="text-destructive hover:text-destructive"
                                            onClick={() => setDeletingUser(user)}
                                        >
                                            <Trash2 />
                                        </Button>
                                    </TableCell>
                                </TableRow>
                            ))}
                        </TableBody>
                    </Table>
                </div>

                <Pagination>
                    <PaginationContent>
                        {users.links.map((link, i) => (
                            <PaginationItem key={i}>
                                {link.url ? (
                                    <Link
                                        href={link.url}
                                        preserveScroll
                                        className={cn(
                                            buttonVariants({ variant: link.active ? 'outline' : 'ghost', size: 'default' }),
                                        )}
                                        dangerouslySetInnerHTML={{ __html: link.label }}
                                    />
                                ) : (
                                    <span
                                        className="px-3 py-2 text-sm text-muted-foreground"
                                        dangerouslySetInnerHTML={{ __html: link.label }}
                                    />
                                )}
                            </PaginationItem>
                        ))}
                    </PaginationContent>
                </Pagination>
            </div>

            <UserFormDialog open={createOpen} onOpenChange={setCreateOpen} />
            <UserFormDialog user={editingUser} open={!!editingUser} onOpenChange={(open) => !open && setEditingUser(null)} />
            <DeleteUserDialog user={deletingUser} onOpenChange={(open) => !open && setDeletingUser(null)} />
        </>
    );
}

UsersIndex.layout = {
    breadcrumbs: [
        { title: 'Dashboard', href: dashboard() },
        { title: 'Users', href: index() },
    ],
};
