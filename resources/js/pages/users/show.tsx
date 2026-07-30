import { Head, Link } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { Badge } from '@/components/ui/badge';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { useInitials } from '@/hooks/use-initials';
import { dashboard } from '@/routes';
import { index } from '@/routes/users';

type CertificateRow = {
    id: number;
    certificate_number: string;
    status: string;
    issued_at: string | null;
};

type ProfileUser = {
    id: number;
    name: string;
    email: string;
    phone: string | null;
    department: string | null;
    status: string;
    role: string;
    avatar_url: string | null;
    created_at: string | null;
};

type UsersShowProps = {
    user: ProfileUser;
    certificates: CertificateRow[];
};

const certificateStatusVariant: Record<string, 'default' | 'secondary' | 'destructive' | 'outline'> = {
    pending: 'outline',
    completed: 'default',
    failed: 'destructive',
};

export default function UsersShow({ user, certificates }: UsersShowProps) {
    const getInitials = useInitials();

    return (
        <>
            <Head title={user.name} />
            <div className="flex h-full flex-1 flex-col gap-4 rounded-xl p-4">
                <Card>
                    <CardContent className="flex flex-wrap items-center gap-6">
                        <Avatar className="size-20">
                            <AvatarImage src={user.avatar_url ?? undefined} alt={user.name} />
                            <AvatarFallback className="text-xl">{getInitials(user.name)}</AvatarFallback>
                        </Avatar>

                        <div className="space-y-1">
                            <div className="flex items-center gap-2">
                                <h1 className="text-xl font-semibold">{user.name}</h1>
                                <Badge variant={user.status === 'active' ? 'default' : 'secondary'}>
                                    {user.status}
                                </Badge>
                                {user.role === 'admin' && <Badge variant="outline">Admin</Badge>}
                            </div>
                            <p className="text-sm text-muted-foreground">{user.email}</p>
                            {user.created_at && (
                                <p className="text-xs text-muted-foreground">Joined {user.created_at}</p>
                            )}
                        </div>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle>Details</CardTitle>
                    </CardHeader>
                    <CardContent className="grid gap-4 sm:grid-cols-2">
                        <div>
                            <div className="text-xs text-muted-foreground">Phone</div>
                            <div>{user.phone ?? '—'}</div>
                        </div>
                        <div>
                            <div className="text-xs text-muted-foreground">Department</div>
                            <div>{user.department ?? '—'}</div>
                        </div>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle>Certificates ({certificates.length})</CardTitle>
                    </CardHeader>
                    <CardContent className="px-0">
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>Certificate Number</TableHead>
                                    <TableHead>Status</TableHead>
                                    <TableHead>Issued</TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {certificates.length === 0 && (
                                    <TableRow>
                                        <TableCell colSpan={3} className="text-center text-muted-foreground">
                                            No certificates issued yet.
                                        </TableCell>
                                    </TableRow>
                                )}

                                {certificates.map((certificate) => (
                                    <TableRow key={certificate.id}>
                                        <TableCell>{certificate.certificate_number}</TableCell>
                                        <TableCell>
                                            <Badge variant={certificateStatusVariant[certificate.status] ?? 'outline'}>
                                                {certificate.status}
                                            </Badge>
                                        </TableCell>
                                        <TableCell>{certificate.issued_at ?? '—'}</TableCell>
                                    </TableRow>
                                ))}
                            </TableBody>
                        </Table>
                    </CardContent>
                </Card>

                <Link href={index()} className="flex items-center gap-1 text-sm text-muted-foreground underline underline-offset-4">
                    <ArrowLeft className="size-4" />
                    Back to users
                </Link>
            </div>
        </>
    );
}

UsersShow.layout = {
    breadcrumbs: [
        { title: 'Dashboard', href: dashboard() },
        { title: 'Users', href: index() },
    ],
};
