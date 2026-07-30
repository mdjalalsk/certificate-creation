import { Head, Link } from '@inertiajs/react';
import { Award, FileCheck2, Loader2, Users } from 'lucide-react';
import { Badge } from '@/components/ui/badge';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Progress } from '@/components/ui/progress';
import { dashboard } from '@/routes';
import { show } from '@/routes/certificates';

type BatchSummary = {
    id: number;
    name: string;
    status: string;
    progress: number;
    total: number;
    completed: number;
    failed: number;
};

type DashboardProps = {
    stats: {
        totalUsers: number;
        totalCertificates: number;
        runningBatches: number;
        completedBatches: number;
    };
    recentBatches: BatchSummary[];
};

const statusVariant: Record<string, 'default' | 'secondary' | 'destructive' | 'outline'> = {
    pending: 'outline',
    processing: 'secondary',
    completed: 'default',
    completed_with_errors: 'destructive',
};

export default function Dashboard({ stats, recentBatches }: DashboardProps) {
    const cards = [
        { label: 'Total Users', value: stats.totalUsers, icon: Users },
        { label: 'Total Certificates', value: stats.totalCertificates, icon: Award },
        { label: 'Running Batch', value: stats.runningBatches, icon: Loader2 },
        { label: 'Completed Batch', value: stats.completedBatches, icon: FileCheck2 },
    ];

    return (
        <>
            <Head title="Dashboard" />
            <div className="flex h-full flex-1 flex-col gap-4 overflow-x-auto rounded-xl p-4">
                <div className="grid auto-rows-min gap-4 md:grid-cols-4">
                    {cards.map((card) => (
                        <Card key={card.label}>
                            <CardHeader className="flex flex-row items-center justify-between space-y-0 pb-2">
                                <CardTitle className="text-sm font-medium text-muted-foreground">
                                    {card.label}
                                </CardTitle>
                                <card.icon className="size-4 text-muted-foreground" />
                            </CardHeader>
                            <CardContent>
                                <div className="text-2xl font-bold">{card.value}</div>
                            </CardContent>
                        </Card>
                    ))}
                </div>

                <Card className="flex-1">
                    <CardHeader>
                        <CardTitle>Recent Certificate Batches</CardTitle>
                    </CardHeader>
                    <CardContent className="space-y-4">
                        {recentBatches.length === 0 && (
                            <p className="text-sm text-muted-foreground">
                                No certificate batches generated yet.
                            </p>
                        )}

                        {recentBatches.map((batch) => (
                            <Link
                                key={batch.id}
                                href={show(batch.id)}
                                className="block space-y-2 rounded-lg border p-4 transition-colors hover:bg-accent"
                            >
                                <div className="flex items-center justify-between">
                                    <span className="font-medium">{batch.name}</span>
                                    <Badge variant={statusVariant[batch.status] ?? 'outline'}>
                                        {batch.status.replace(/_/g, ' ')}
                                    </Badge>
                                </div>
                                <Progress value={batch.progress} />
                                <div className="text-xs text-muted-foreground">
                                    {batch.completed + batch.failed} / {batch.total} processed
                                    {batch.failed > 0 && ` · ${batch.failed} failed`}
                                </div>
                            </Link>
                        ))}
                    </CardContent>
                </Card>
            </div>
        </>
    );
}

Dashboard.layout = {
    breadcrumbs: [
        {
            title: 'Dashboard',
            href: dashboard(),
        },
    ],
};
