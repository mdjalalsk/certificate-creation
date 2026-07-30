import { Head, Link, router } from '@inertiajs/react';
import { Download, Eye, Trash2 } from 'lucide-react';
import { useEffect, useState } from 'react';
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
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Progress } from '@/components/ui/progress';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { dashboard } from '@/routes';
import certificates, { index } from '@/routes/certificates';

type CertificateRow = {
    id: number;
    user_name: string;
    department: string | null;
    status: string;
};

type BatchDetail = {
    id: number;
    name: string;
    status: string;
    total: number;
    completed: number;
    failed: number;
    progress: number;
    current_user_name: string | null;
    certificates: CertificateRow[];
};

type CertificatesShowProps = {
    batch: BatchDetail;
};

const statusVariant: Record<string, 'default' | 'secondary' | 'destructive' | 'outline'> = {
    pending: 'outline',
    completed: 'default',
    failed: 'destructive',
};

export default function CertificatesShow({ batch }: CertificatesShowProps) {
    const isRunning = batch.status === 'pending' || batch.status === 'processing';
    const [deletingCertificate, setDeletingCertificate] = useState<CertificateRow | null>(null);
    const [deleting, setDeleting] = useState(false);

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

    useEffect(() => {
        if (!isRunning) {
return;
}

        const interval = setInterval(() => {
            router.reload({ only: ['batch'], showProgress: false });
        }, 2000);

        return () => clearInterval(interval);
    }, [isRunning]);

    return (
        <>
            <Head title={batch.name} />
            <div className="flex h-full flex-1 flex-col gap-4 rounded-xl p-4">
                <Card>
                    <CardHeader>
                        <CardTitle>{batch.name}</CardTitle>
                    </CardHeader>
                    <CardContent className="space-y-4">
                        {isRunning ? (
                            <>
                                <p className="text-sm font-medium">Generating Certificates…</p>
                                <Progress value={batch.progress} />
                                <div className="flex items-center justify-between text-sm text-muted-foreground">
                                    <span>{batch.progress}%</span>
                                    <span>
                                        {batch.completed + batch.failed} / {batch.total}
                                    </span>
                                </div>
                                {batch.current_user_name && (
                                    <p className="text-sm">
                                        Current User: <span className="font-medium">{batch.current_user_name}</span>
                                    </p>
                                )}
                            </>
                        ) : (
                            <div className="space-y-4">
                                <p className="text-lg font-medium">
                                    ✅ Certificate Generation Completed
                                </p>
                                <div className="flex gap-6 text-sm">
                                    <span>
                                        Generated: <span className="font-medium">{batch.completed}</span>
                                    </span>
                                    <span>
                                        Failed: <span className="font-medium">{batch.failed}</span>
                                    </span>
                                </div>
                                <Button asChild>
                                    <Link href={index()}>View Certificate List</Link>
                                </Button>
                            </div>
                        )}
                    </CardContent>
                </Card>

                <div className="rounded-xl border">
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>Employee</TableHead>
                                <TableHead>Department</TableHead>
                                <TableHead>Status</TableHead>
                                <TableHead className="text-right">Actions</TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {batch.certificates.map((certificate) => (
                                <TableRow key={certificate.id}>
                                    <TableCell>{certificate.user_name}</TableCell>
                                    <TableCell>{certificate.department ?? '—'}</TableCell>
                                    <TableCell>
                                        <Badge variant={statusVariant[certificate.status] ?? 'outline'}>
                                            {certificate.status}
                                        </Badge>
                                    </TableCell>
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

                <Link href={index()} className="text-sm text-muted-foreground underline underline-offset-4">
                    Back to certificate list
                </Link>
            </div>

            <AlertDialog open={!!deletingCertificate} onOpenChange={(open) => !open && setDeletingCertificate(null)}>
                <AlertDialogContent>
                    <AlertDialogHeader>
                        <AlertDialogTitle>Delete certificate for {deletingCertificate?.user_name}?</AlertDialogTitle>
                        <AlertDialogDescription>
                            This will permanently delete the generated PDF and remove it from this batch. This action
                            cannot be undone.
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

CertificatesShow.layout = {
    breadcrumbs: [
        { title: 'Dashboard', href: dashboard() },
        { title: 'Certificates', href: index() },
    ],
};
