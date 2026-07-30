import { Head, Link, router } from '@inertiajs/react';
import { ArrowDownAZ, ArrowUpAZ, Download, Eye, PlusIcon, Trash2 } from 'lucide-react';
import { useState } from 'react';
import {
    AlertDialog,
    AlertDialogAction,
    AlertDialogCancel,
    AlertDialogContent,
    AlertDialogDescription,
    AlertDialogFooter,
    AlertDialogHeader,
    AlertDialogTitle,
} from '@/components/ui/alert-dialog';
import { Badge } from '@/components/ui/badge';
import { Button, buttonVariants } from '@/components/ui/button';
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
import certificates, { create, index } from '@/routes/certificates';

type CertificateRow = {
    id: number;
    certificate_number: string;
    status: string;
    user_name: string;
    department: string | null;
    batch_name: string;
    created_at: string | null;
};

type PaginationLinkItem = {
    url: string | null;
    label: string;
    active: boolean;
};

type Filters = {
    status: string | null;
    sort: 'asc' | 'desc';
};

type CertificatesIndexProps = {
    certificates: {
        data: CertificateRow[];
        links: PaginationLinkItem[];
    };
    filters: Filters;
    hasAnyCertificates: boolean;
};

const ALL = '__all__';

const statusVariant: Record<string, 'default' | 'secondary' | 'destructive' | 'outline'> = {
    pending: 'outline',
    completed: 'default',
    failed: 'destructive',
};

export default function CertificatesIndex({ certificates: certificateList, filters, hasAnyCertificates }: CertificatesIndexProps) {
    const [deletingCertificate, setDeletingCertificate] = useState<CertificateRow | null>(null);
    const [deleting, setDeleting] = useState(false);

    function applyFilters(overrides: Partial<Filters>) {
        const next = { ...filters, ...overrides };

        router.get(
            index().url,
            { status: next.status || undefined, sort: next.sort },
            { preserveState: true, replace: true },
        );
    }

    function confirmDelete() {
        if (!deletingCertificate) {
return;
}

        setDeleting(true);
        router.delete(certificates.pdf.destroy(deletingCertificate.id).url, {
            preserveScroll: true,
            onFinish: () => {
                setDeleting(false);
                setDeletingCertificate(null);
            },
        });
    }

    return (
        <>
            <Head title="Certificates" />
            <div className="flex h-full flex-1 flex-col gap-4 rounded-xl p-4">
                <div className="flex items-center justify-between gap-4">
                    <h1 className="shrink-0 text-xl font-semibold">Certificates</h1>

                    <div className="flex items-center gap-2">
                        {hasAnyCertificates && (
                            <>
                                <Select
                                    value={filters.status || ALL}
                                    onValueChange={(value) => applyFilters({ status: value === ALL ? null : value })}
                                >
                                    <SelectTrigger className="w-44">
                                        <SelectValue placeholder="Status" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value={ALL}>All statuses</SelectItem>
                                        <SelectItem value="pending">Pending</SelectItem>
                                        <SelectItem value="completed">Completed</SelectItem>
                                        <SelectItem value="failed">Failed</SelectItem>
                                    </SelectContent>
                                </Select>

                                <Button
                                    variant="outline"
                                    size="icon"
                                    title={filters.sort === 'asc' ? 'Oldest first' : 'Newest first'}
                                    onClick={() => applyFilters({ sort: filters.sort === 'asc' ? 'desc' : 'asc' })}
                                >
                                    {filters.sort === 'asc' ? <ArrowUpAZ /> : <ArrowDownAZ />}
                                </Button>
                            </>
                        )}

                        <Button asChild>
                            <Link href={create()}>
                                <PlusIcon />
                                Generate Certificates
                            </Link>
                        </Button>
                    </div>
                </div>

                <div className="rounded-xl border">
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>Employee</TableHead>
                                <TableHead>Department</TableHead>
                                <TableHead>Certificate Number</TableHead>
                                <TableHead>Status</TableHead>
                                <TableHead>Date</TableHead>
                                <TableHead className="text-right">Actions</TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {certificateList.data.length === 0 && (
                                <TableRow>
                                    <TableCell colSpan={6} className="text-center text-muted-foreground">
                                        No certificates generated yet.
                                    </TableCell>
                                </TableRow>
                            )}

                            {certificateList.data.map((certificate) => (
                                <TableRow key={certificate.id}>
                                    <TableCell>{certificate.user_name}</TableCell>
                                    <TableCell>{certificate.department ?? '—'}</TableCell>
                                    <TableCell>{certificate.certificate_number}</TableCell>
                                    <TableCell>
                                        <Badge variant={statusVariant[certificate.status] ?? 'outline'}>
                                            {certificate.status}
                                        </Badge>
                                    </TableCell>
                                    <TableCell>{certificate.created_at ?? '—'}</TableCell>
                                    <TableCell className="text-right">
                                        {certificate.status === 'completed' && (
                                            <>
                                                <Button variant="ghost" size="icon" title="View certificate" aria-label={`View certificate for ${certificate.user_name}`} asChild>
                                                    <a href={certificates.pdf(certificate.id).url} target="_blank" rel="noopener noreferrer">
                                                        <Eye />
                                                    </a>
                                                </Button>
                                                <Button variant="ghost" size="icon" title="Download certificate" aria-label={`Download certificate for ${certificate.user_name}`} asChild>
                                                    <a href={certificates.pdf.download(certificate.id).url}>
                                                        <Download />
                                                    </a>
                                                </Button>
                                            </>
                                        )}
                                        {(certificate.status === 'completed' || certificate.status === 'failed') && (
                                            <Button
                                                variant="ghost"
                                                size="icon"
                                                title="Delete certificate"
                                                aria-label={`Delete certificate for ${certificate.user_name}`}
                                                className="text-destructive hover:text-destructive"
                                                onClick={() => setDeletingCertificate(certificate)}
                                            >
                                                <Trash2 />
                                            </Button>
                                        )}
                                    </TableCell>
                                </TableRow>
                            ))}
                        </TableBody>
                    </Table>
                </div>

                {certificateList.data.length > 0 && (
                    <Pagination>
                        <PaginationContent>
                            {certificateList.links.map((link, i) => (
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
                )}
            </div>

            <AlertDialog open={!!deletingCertificate} onOpenChange={(open) => !open && setDeletingCertificate(null)}>
                <AlertDialogContent>
                    <AlertDialogHeader>
                        <AlertDialogTitle>Delete certificate for {deletingCertificate?.user_name}?</AlertDialogTitle>
                        <AlertDialogDescription>
                            This will permanently delete the generated PDF. This action cannot be undone.
                        </AlertDialogDescription>
                    </AlertDialogHeader>
                    <AlertDialogFooter>
                        <AlertDialogCancel>Cancel</AlertDialogCancel>
                        <AlertDialogAction disabled={deleting} onClick={confirmDelete}>
                            Delete
                        </AlertDialogAction>
                    </AlertDialogFooter>
                </AlertDialogContent>
            </AlertDialog>
        </>
    );
}

CertificatesIndex.layout = {
    breadcrumbs: [
        { title: 'Dashboard', href: dashboard() },
        { title: 'Certificates', href: index() },
    ],
};
