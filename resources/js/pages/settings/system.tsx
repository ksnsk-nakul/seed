import { Head, router } from '@inertiajs/react';
import { CalendarClock, Gauge, RotateCcw } from 'lucide-react';
import { useState } from 'react';
import CopyButton from '@/components/copy-button';
import Heading from '@/components/heading';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { clear } from '@/routes/system';

type Props = {
    drivers: {
        database: string;
        cache: string;
        queue: string;
        session: string;
        mail: string;
        filesystem: string;
        redis: string;
    };
    installed: {
        at: string | null;
        php: string;
        laravel: string;
        database: string;
    };
    cron: string;
};

const actions = [
    {
        key: 'cache',
        label: 'Clear application cache',
        description: 'Removes cached values and locks.',
    },
    {
        key: 'config',
        label: 'Clear configuration cache',
        description: 'Reloads config from the environment file.',
    },
    {
        key: 'route',
        label: 'Clear route cache',
        description: 'Rebuilds routes on the next request.',
    },
    {
        key: 'view',
        label: 'Clear compiled views',
        description: 'Forces Blade templates to compile again.',
    },
    {
        key: 'optimize',
        label: 'Optimize for production',
        description: 'Caches config, routes, events, and views.',
    },
    {
        key: 'optimize-clear',
        label: 'Clear all optimizations',
        description: 'Removes every cached bootstrap file.',
    },
] as const;

function DriverRow({ label, value }: { label: string; value: string }) {
    return (
        <div className="flex items-center justify-between border-b py-2 last:border-0">
            <span className="text-sm text-muted-foreground">{label}</span>
            <Badge variant="outline">{value}</Badge>
        </div>
    );
}

export default function System({ drivers, installed, cron }: Props) {
    const [running, setRunning] = useState<string | null>(null);

    return (
        <>
            <Head title="System settings" />

            <h1 className="sr-only">System settings</h1>

            <div className="space-y-6">
                <Heading
                    variant="small"
                    title="System"
                    description="Runtime drivers, cache maintenance, and scheduling"
                />

                <Card>
                    <CardHeader>
                        <CardTitle className="flex items-center gap-2">
                            <Gauge className="size-5" />
                            Drivers
                        </CardTitle>
                        <CardDescription>
                            The active connections come from the environment
                            file written during installation.
                        </CardDescription>
                    </CardHeader>
                    <CardContent>
                        <DriverRow label="Database" value={drivers.database} />
                        <DriverRow label="Cache" value={drivers.cache} />
                        <DriverRow label="Queue" value={drivers.queue} />
                        <DriverRow label="Session" value={drivers.session} />
                        <DriverRow label="Mail" value={drivers.mail} />
                        <DriverRow
                            label="Filesystem"
                            value={drivers.filesystem}
                        />
                        <DriverRow label="Redis client" value={drivers.redis} />
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle className="flex items-center gap-2">
                            <RotateCcw className="size-5" />
                            Cache maintenance
                        </CardTitle>
                        <CardDescription>
                            Clear stale caches after changing configuration or
                            deploying new code.
                        </CardDescription>
                    </CardHeader>
                    <CardContent className="grid gap-3">
                        {actions.map((action) => (
                            <div
                                key={action.key}
                                className="flex flex-col gap-2 rounded-lg border p-3 sm:flex-row sm:items-center sm:justify-between"
                            >
                                <div>
                                    <p className="text-sm font-medium">
                                        {action.label}
                                    </p>
                                    <p className="text-xs text-muted-foreground">
                                        {action.description}
                                    </p>
                                </div>
                                <Button
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    disabled={running !== null}
                                    onClick={() => {
                                        setRunning(action.key);
                                        router.post(
                                            clear.url(action.key),
                                            {},
                                            {
                                                preserveScroll: true,
                                                onFinish: () =>
                                                    setRunning(null),
                                            },
                                        );
                                    }}
                                >
                                    {running === action.key
                                        ? 'Running…'
                                        : 'Run'}
                                </Button>
                            </div>
                        ))}
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle className="flex items-center gap-2">
                            <CalendarClock className="size-5" />
                            Scheduler
                        </CardTitle>
                        <CardDescription>
                            Laravel needs a cron entry that runs the scheduler
                            every minute.
                        </CardDescription>
                    </CardHeader>
                    <CardContent className="space-y-3">
                        <pre className="overflow-x-auto rounded-lg border bg-muted p-3 text-xs">
                            {cron}
                        </pre>
                        <CopyButton value={cron} />
                    </CardContent>
                </Card>

                <Alert>
                    <Gauge />
                    <AlertTitle>Installed versions</AlertTitle>
                    <AlertDescription>
                        <div className="grid gap-1 sm:grid-cols-2">
                            <span>PHP {installed.php}</span>
                            <span>Laravel {installed.laravel}</span>
                            <span>Database {installed.database}</span>
                            <span>
                                Installed{' '}
                                {installed.at
                                    ? new Date(installed.at).toLocaleString()
                                    : 'unknown'}
                            </span>
                        </div>
                    </AlertDescription>
                </Alert>
            </div>
        </>
    );
}
