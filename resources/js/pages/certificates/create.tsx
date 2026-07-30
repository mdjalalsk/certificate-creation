import { Head, Link, router, useForm } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';
import { Button, buttonVariants } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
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
import { cn } from '@/lib/utils';
import { dashboard } from '@/routes';
import { create, index, store } from '@/routes/certificates';

type SelectableUser = {
    id: number;
    name: string;
    email: string;
    department: string | null;
};

type PaginationLinkItem = {
    url: string | null;
    label: string;
    active: boolean;
};

type Filters = {
    search: string | null;
    department: string | null;
};

type CertificatesCreateProps = {
    users: {
        data: SelectableUser[];
        links: PaginationLinkItem[];
    };
    filters: Filters;
    departments: string[];
};

const ALL = '__all__';

export default function CertificatesCreate({ users, filters, departments }: CertificatesCreateProps) {
    const [search, setSearch] = useState(filters.search ?? '');
    const { data, setData, post, processing } = useForm<{ user_ids: number[] }>({
        user_ids: [],
    });
    const searchDebounce = useRef<ReturnType<typeof setTimeout> | undefined>(undefined);

    // Resync local search state if the server's filter state changes from
    // outside a search action (e.g. Inertia reusing this component instance
    // across navigations), otherwise a repeated search can silently no-op.
    // Adjusted during render (React's documented pattern) rather than in an
    // effect, to avoid an extra render pass.
    const [prevFiltersSearch, setPrevFiltersSearch] = useState(filters.search);

    if (filters.search !== prevFiltersSearch) {
        setPrevFiltersSearch(filters.search);
        setSearch(filters.search ?? '');
    }

    function applyFilters(overrides: Partial<Filters>) {
        const next = { ...filters, search, ...overrides };

        router.get(
            create().url,
            { search: next.search || undefined, department: next.department || undefined },
            { preserveState: true, replace: true },
        );
    }

    useEffect(() => {
        searchDebounce.current = setTimeout(() => {
            if (search === (filters.search ?? '')) {
return;
}

            applyFilters({ search });
        }, 300);

        return () => clearTimeout(searchDebounce.current);
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [search]);

    const allSelected = users.data.length > 0 && users.data.every((user) => data.user_ids.includes(user.id));

    function toggleAll() {
        if (allSelected) {
            setData('user_ids', data.user_ids.filter((id) => !users.data.some((user) => user.id === id)));
        } else {
            const merged = new Set([...data.user_ids, ...users.data.map((user) => user.id)]);
            setData('user_ids', Array.from(merged));
        }
    }

    function toggleOne(userId: number) {
        if (data.user_ids.includes(userId)) {
            setData('user_ids', data.user_ids.filter((id) => id !== userId));
        } else {
            setData('user_ids', [...data.user_ids, userId]);
        }
    }

    function submit() {
        // A pending debounced search reload could otherwise race this POST
        // and win, silently discarding the certificate generation request.
        clearTimeout(searchDebounce.current);
        post(store().url);
    }

    return (
        <>
            <Head title="Generate Certificates" />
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
                    </div>

                    <Button className="shrink-0" onClick={submit} disabled={processing || data.user_ids.length === 0}>
                        Generate Certificates ({data.user_ids.length} selected)
                    </Button>
                </div>

                <div className="rounded-xl border">
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead className="w-10">
                                    <Checkbox checked={allSelected} onCheckedChange={toggleAll} aria-label="Select all" />
                                </TableHead>
                                <TableHead>Employee</TableHead>
                                <TableHead>Department</TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {users.data.length === 0 && (
                                <TableRow>
                                    <TableCell colSpan={3} className="text-center text-muted-foreground">
                                        No users found.
                                    </TableCell>
                                </TableRow>
                            )}

                            {users.data.map((user) => (
                                <TableRow key={user.id} className="cursor-pointer" onClick={() => toggleOne(user.id)}>
                                    <TableCell onClick={(event) => event.stopPropagation()}>
                                        <Checkbox
                                            checked={data.user_ids.includes(user.id)}
                                            onCheckedChange={() => toggleOne(user.id)}
                                            aria-label={`Select ${user.name}`}
                                        />
                                    </TableCell>
                                    <TableCell>
                                        <div className="font-medium">{user.name}</div>
                                        <div className="text-xs text-muted-foreground">{user.email}</div>
                                    </TableCell>
                                    <TableCell>{user.department ?? '—'}</TableCell>
                                </TableRow>
                            ))}
                        </TableBody>
                    </Table>
                </div>

                {users.data.length > 0 && (
                    <Pagination>
                        <PaginationContent>
                            {users.links.map((link, i) => (
                                <PaginationItem key={i}>
                                    {link.url ? (
                                        <Link
                                            href={link.url}
                                            preserveScroll
                                            preserveState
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
                )}

                <Link href={index()} className="text-sm text-muted-foreground underline underline-offset-4">
                    Back to certificate list
                </Link>
            </div>
        </>
    );
}

CertificatesCreate.layout = {
    breadcrumbs: [
        { title: 'Dashboard', href: dashboard() },
        { title: 'Certificates', href: index() },
        { title: 'Generate', href: create() },
    ],
};
