import { Head, router, useForm } from '@inertiajs/react';
import {
    AlertTriangle,
    CheckCircle2,
    Database,
    ServerCog,
    ShieldCheck,
    XCircle,
} from 'lucide-react';
import { useEffect, useState } from 'react';
import AppLogoIcon from '@/components/app-logo-icon';
import CopyButton from '@/components/copy-button';
import InputError from '@/components/input-error';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardFooter,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Separator } from '@/components/ui/separator';
import { cn } from '@/lib/utils';
import {
    admin,
    application,
    database,
    finish,
    requirements,
    reset,
    services,
} from '@/routes/install';

type CheckStatus = 'ok' | 'warning' | 'error';

type RequirementCheck = {
    key: string;
    label: string;
    status: CheckStatus;
    value: string;
    message: string;
    required: boolean;
};

type DatabaseResult = {
    ok: boolean;
    status: string;
    driver: string;
    type: string;
    version: string;
    message: string;
    warnings: string[];
    existing_tables: number;
};

type InstallerState = {
    database: {
        connection: string;
        host?: string;
        port?: string;
        database?: string;
        username?: string;
    } | null;
    database_result: DatabaseResult | null;
    admin: { name: string; email: string } | null;
    application: {
        name?: string;
        url?: string;
        timezone?: string;
        environment?: string;
        logo_url?: string | null;
        favicon_url?: string | null;
    } | null;
    services: {
        cache_store: string;
        queue_connection: string;
        session_driver: string;
        mail_mailer: string;
        mail_from_address: string;
        mail_from_name: string;
        mail_host?: string;
        mail_port?: string;
        mail_username?: string;
        mail_encryption?: string;
        redis_host?: string;
        redis_port?: string;
    } | null;
};

type Defaults = {
    application: {
        name: string;
        url: string;
        timezone: string;
        environment: string;
    };
    database: {
        connection: string;
        host: string;
        port: string;
        database: string;
        username: string;
    };
    services: {
        cache_store: string;
        queue_connection: string;
        session_driver: string;
        mail_mailer: string;
        mail_from_address: string;
        mail_from_name: string;
        redis_host: string;
        redis_port: string;
    };
};

type Props = {
    step: number;
    requirements: {
        checks: RequirementCheck[];
        summary: { ok: number; warning: number; error: number };
    };
    installer: InstallerState;
    defaults: Defaults;
    cron: string;
    versions: { php: string; laravel: string };
};

const steps = [
    { id: 1, title: 'Server' },
    { id: 2, title: 'Database' },
    { id: 3, title: 'Admin' },
    { id: 4, title: 'App' },
    { id: 5, title: 'Services' },
    { id: 6, title: 'Review' },
];

const statusStyles: Record<CheckStatus, string> = {
    ok: 'border-emerald-500/40 bg-emerald-500/10 text-emerald-700 dark:text-emerald-300',
    warning:
        'border-amber-500/40 bg-amber-500/10 text-amber-700 dark:text-amber-300',
    error: 'border-destructive/40 bg-destructive/10 text-destructive',
};

function Field({
    label,
    htmlFor,
    error,
    hint,
    children,
}: {
    label: string;
    htmlFor: string;
    error?: string;
    hint?: string;
    children: React.ReactNode;
}) {
    return (
        <div className="grid gap-2">
            <Label htmlFor={htmlFor}>{label}</Label>
            {children}
            {hint && <p className="text-xs text-muted-foreground">{hint}</p>}
            <InputError message={error} />
        </div>
    );
}

function ReviewRow({ label, value }: { label: string; value: string }) {
    return (
        <div className="flex flex-col gap-1 border-b py-2 last:border-0 sm:flex-row sm:items-center sm:justify-between">
            <span className="text-sm text-muted-foreground">{label}</span>
            <span className="text-sm font-medium break-all">{value}</span>
        </div>
    );
}

export default function Install({
    step,
    requirements: requirementReport,
    installer,
    defaults,
    cron,
    versions,
}: Props) {
    const [view, setView] = useState(step);

    useEffect(() => {
        setView(step);
    }, [step]);

    const requirementsForm = useForm<{ requirements?: string }>({});
    const databaseForm = useForm({
        connection:
            installer.database?.connection ?? defaults.database.connection,
        host: installer.database?.host ?? defaults.database.host,
        port: installer.database?.port ?? defaults.database.port,
        database: installer.database?.database ?? defaults.database.database,
        username: installer.database?.username ?? defaults.database.username,
        password: '',
    });
    const adminForm = useForm({
        name: installer.admin?.name ?? '',
        email: installer.admin?.email ?? '',
        password: '',
        password_confirmation: '',
    });
    const applicationForm = useForm<{
        name: string;
        url: string;
        timezone: string;
        environment: string;
        logo: File | null;
        favicon: File | null;
        remove_logo: boolean;
        remove_favicon: boolean;
    }>({
        name: installer.application?.name ?? defaults.application.name,
        url: installer.application?.url ?? defaults.application.url,
        timezone:
            installer.application?.timezone ?? defaults.application.timezone,
        environment:
            installer.application?.environment ??
            defaults.application.environment,
        logo: null,
        favicon: null,
        remove_logo: false,
        remove_favicon: false,
    });
    const servicesForm = useForm({
        cache_store:
            installer.services?.cache_store ?? defaults.services.cache_store,
        queue_connection:
            installer.services?.queue_connection ??
            defaults.services.queue_connection,
        session_driver:
            installer.services?.session_driver ??
            defaults.services.session_driver,
        mail_mailer:
            installer.services?.mail_mailer ?? defaults.services.mail_mailer,
        mail_from_address:
            installer.services?.mail_from_address ??
            defaults.services.mail_from_address,
        mail_from_name:
            installer.services?.mail_from_name ??
            defaults.services.mail_from_name,
        mail_host: installer.services?.mail_host ?? '',
        mail_port: installer.services?.mail_port ?? '587',
        mail_username: installer.services?.mail_username ?? '',
        mail_password: '',
        mail_encryption: installer.services?.mail_encryption ?? 'tls',
        redis_host:
            installer.services?.redis_host ?? defaults.services.redis_host,
        redis_port:
            installer.services?.redis_port ?? defaults.services.redis_port,
        redis_password: '',
        cron_acknowledged: false,
    });
    const finishForm = useForm<{ install?: string }>({});

    const isSqlite = databaseForm.data.connection === 'sqlite';
    const usesRedis =
        servicesForm.data.cache_store === 'redis' ||
        servicesForm.data.queue_connection === 'redis' ||
        servicesForm.data.session_driver === 'redis';
    const isSmtp = servicesForm.data.mail_mailer === 'smtp';

    const summary = requirementReport.summary;
    const canContinueRequirements = summary.error === 0;

    return (
        <>
            <Head title="Install" />

            <div className="min-h-svh bg-muted/40 px-4 py-10">
                <div className="mx-auto flex w-full max-w-4xl flex-col gap-6">
                    <header className="flex flex-col items-center gap-3 text-center">
                        <div className="flex size-12 items-center justify-center rounded-xl bg-primary text-primary-foreground">
                            <AppLogoIcon className="size-7 fill-current" />
                        </div>
                        <div>
                            <h1 className="text-2xl font-semibold tracking-tight">
                                Install {defaults.application.name}
                            </h1>
                            <p className="text-sm text-muted-foreground">
                                Verify the server, connect the database, and
                                create the first administrator.
                            </p>
                        </div>
                    </header>

                    <ol className="grid grid-cols-3 gap-2 sm:grid-cols-6">
                        {steps.map((item) => {
                            const completed = item.id < step;
                            const active = item.id === view;
                            const reachable = item.id <= step;

                            return (
                                <li key={item.id}>
                                    <button
                                        type="button"
                                        disabled={!reachable}
                                        onClick={() => setView(item.id)}
                                        className={cn(
                                            'flex w-full items-center gap-2 rounded-lg border px-2 py-2 text-left text-xs transition',
                                            active
                                                ? 'border-primary bg-primary/5'
                                                : 'border-border bg-background',
                                            !reachable && 'opacity-50',
                                        )}
                                    >
                                        <span
                                            className={cn(
                                                'flex size-5 shrink-0 items-center justify-center rounded-full border text-[10px] font-semibold',
                                                completed
                                                    ? 'border-emerald-500 bg-emerald-500 text-white'
                                                    : active
                                                      ? 'border-primary bg-primary text-primary-foreground'
                                                      : 'border-muted-foreground/30',
                                            )}
                                        >
                                            {completed ? '✓' : item.id}
                                        </span>
                                        <span className="truncate">
                                            {item.title}
                                        </span>
                                    </button>
                                </li>
                            );
                        })}
                    </ol>

                    {view === 1 && (
                        <Card>
                            <CardHeader>
                                <CardTitle className="flex items-center gap-2">
                                    <ServerCog className="size-5" />
                                    Server requirements
                                </CardTitle>
                                <CardDescription>
                                    These checks run against the current PHP
                                    process. Warnings can be accepted, errors
                                    must be fixed.
                                </CardDescription>
                            </CardHeader>
                            <CardContent className="space-y-4">
                                <div className="flex flex-wrap gap-2">
                                    <Badge
                                        variant="outline"
                                        className={statusStyles.ok}
                                    >
                                        {summary.ok} passed
                                    </Badge>
                                    <Badge
                                        variant="outline"
                                        className={statusStyles.warning}
                                    >
                                        {summary.warning} warnings
                                    </Badge>
                                    <Badge
                                        variant="outline"
                                        className={statusStyles.error}
                                    >
                                        {summary.error} errors
                                    </Badge>
                                </div>

                                {summary.error > 0 && (
                                    <Alert variant="destructive">
                                        <XCircle />
                                        <AlertTitle>
                                            Fix the failed checks
                                        </AlertTitle>
                                        <AlertDescription>
                                            The installer cannot continue until
                                            every required check passes.
                                        </AlertDescription>
                                    </Alert>
                                )}

                                <div className="max-h-96 space-y-2 overflow-y-auto pr-1">
                                    {requirementReport.checks.map((check) => (
                                        <div
                                            key={check.key}
                                            className="flex flex-col gap-1 rounded-lg border p-3 sm:flex-row sm:items-start sm:justify-between"
                                        >
                                            <div className="space-y-1">
                                                <div className="flex items-center gap-2">
                                                    {check.status === 'ok' ? (
                                                        <CheckCircle2 className="size-4 text-emerald-600" />
                                                    ) : check.status ===
                                                      'warning' ? (
                                                        <AlertTriangle className="size-4 text-amber-600" />
                                                    ) : (
                                                        <XCircle className="size-4 text-destructive" />
                                                    )}
                                                    <span className="text-sm font-medium">
                                                        {check.label}
                                                    </span>
                                                </div>
                                                <p className="text-xs text-muted-foreground">
                                                    {check.message}
                                                </p>
                                            </div>
                                            <Badge
                                                variant="outline"
                                                className={cn(
                                                    'w-fit',
                                                    statusStyles[check.status],
                                                )}
                                            >
                                                {check.value}
                                            </Badge>
                                        </div>
                                    ))}
                                </div>

                                <InputError
                                    message={
                                        requirementsForm.errors.requirements
                                    }
                                />
                            </CardContent>
                            <CardFooter className="justify-end">
                                <Button
                                    disabled={
                                        !canContinueRequirements ||
                                        requirementsForm.processing
                                    }
                                    onClick={() =>
                                        requirementsForm.post(
                                            requirements.url(),
                                            {
                                                preserveScroll: true,
                                            },
                                        )
                                    }
                                >
                                    {requirementsForm.processing
                                        ? 'Checking…'
                                        : 'Continue'}
                                </Button>
                            </CardFooter>
                        </Card>
                    )}

                    {view === 2 && (
                        <Card>
                            <CardHeader>
                                <CardTitle className="flex items-center gap-2">
                                    <Database className="size-5" />
                                    Database connection
                                </CardTitle>
                                <CardDescription>
                                    The installer tests the connection before
                                    writing any configuration.
                                </CardDescription>
                            </CardHeader>
                            <CardContent className="space-y-4">
                                {installer.database_result && (
                                    <Alert
                                        className={cn(
                                            statusStyles[
                                                installer.database_result
                                                    .status === 'error'
                                                    ? 'error'
                                                    : installer.database_result
                                                            .status ===
                                                        'warning'
                                                      ? 'warning'
                                                      : 'ok'
                                            ],
                                        )}
                                    >
                                        <Database />
                                        <AlertTitle>
                                            {installer.database_result.type}
                                        </AlertTitle>
                                        <AlertDescription>
                                            <p>
                                                {
                                                    installer.database_result
                                                        .message
                                                }
                                            </p>
                                            {installer.database_result.warnings
                                                .length > 0 && (
                                                <ul className="list-disc pl-4">
                                                    {installer.database_result.warnings.map(
                                                        (warning) => (
                                                            <li key={warning}>
                                                                {warning}
                                                            </li>
                                                        ),
                                                    )}
                                                </ul>
                                            )}
                                        </AlertDescription>
                                    </Alert>
                                )}

                                <div className="grid gap-4 sm:grid-cols-2">
                                    <Field
                                        label="Connection type"
                                        htmlFor="connection"
                                        error={databaseForm.errors.connection}
                                    >
                                        <Select
                                            value={databaseForm.data.connection}
                                            onValueChange={(value) =>
                                                databaseForm.setData(
                                                    'connection',
                                                    value,
                                                )
                                            }
                                        >
                                            <SelectTrigger id="connection">
                                                <SelectValue />
                                            </SelectTrigger>
                                            <SelectContent>
                                                <SelectItem value="sqlite">
                                                    SQLite
                                                </SelectItem>
                                                <SelectItem value="mysql">
                                                    MySQL
                                                </SelectItem>
                                                <SelectItem value="mariadb">
                                                    MariaDB
                                                </SelectItem>
                                                <SelectItem value="pgsql">
                                                    PostgreSQL
                                                </SelectItem>
                                                <SelectItem value="sqlsrv">
                                                    SQL Server
                                                </SelectItem>
                                            </SelectContent>
                                        </Select>
                                    </Field>

                                    <Field
                                        label="Database name or path"
                                        htmlFor="database"
                                        error={databaseForm.errors.database}
                                        hint={
                                            isSqlite
                                                ? 'Leave blank to use database/database.sqlite.'
                                                : undefined
                                        }
                                    >
                                        <Input
                                            id="database"
                                            value={databaseForm.data.database}
                                            onChange={(event) =>
                                                databaseForm.setData(
                                                    'database',
                                                    event.target.value,
                                                )
                                            }
                                            placeholder={
                                                isSqlite
                                                    ? 'database/database.sqlite'
                                                    : 'laravel'
                                            }
                                        />
                                    </Field>

                                    {!isSqlite && (
                                        <>
                                            <Field
                                                label="Host"
                                                htmlFor="host"
                                                error={databaseForm.errors.host}
                                            >
                                                <Input
                                                    id="host"
                                                    value={
                                                        databaseForm.data.host
                                                    }
                                                    onChange={(event) =>
                                                        databaseForm.setData(
                                                            'host',
                                                            event.target.value,
                                                        )
                                                    }
                                                />
                                            </Field>

                                            <Field
                                                label="Port"
                                                htmlFor="port"
                                                error={databaseForm.errors.port}
                                            >
                                                <Input
                                                    id="port"
                                                    value={
                                                        databaseForm.data.port
                                                    }
                                                    onChange={(event) =>
                                                        databaseForm.setData(
                                                            'port',
                                                            event.target.value,
                                                        )
                                                    }
                                                />
                                            </Field>

                                            <Field
                                                label="Username"
                                                htmlFor="username"
                                                error={
                                                    databaseForm.errors.username
                                                }
                                            >
                                                <Input
                                                    id="username"
                                                    value={
                                                        databaseForm.data
                                                            .username
                                                    }
                                                    onChange={(event) =>
                                                        databaseForm.setData(
                                                            'username',
                                                            event.target.value,
                                                        )
                                                    }
                                                />
                                            </Field>

                                            <Field
                                                label="Password"
                                                htmlFor="password"
                                                error={
                                                    databaseForm.errors.password
                                                }
                                                hint="Leave blank to keep the existing password."
                                            >
                                                <Input
                                                    id="password"
                                                    type="password"
                                                    autoComplete="new-password"
                                                    value={
                                                        databaseForm.data
                                                            .password
                                                    }
                                                    onChange={(event) =>
                                                        databaseForm.setData(
                                                            'password',
                                                            event.target.value,
                                                        )
                                                    }
                                                />
                                            </Field>
                                        </>
                                    )}
                                </div>

                                <InputError
                                    message={databaseForm.errors.database}
                                />
                            </CardContent>
                            <CardFooter className="justify-end">
                                <Button
                                    disabled={databaseForm.processing}
                                    onClick={() =>
                                        databaseForm.post(database.url(), {
                                            preserveScroll: true,
                                        })
                                    }
                                >
                                    {databaseForm.processing
                                        ? 'Testing…'
                                        : 'Test and continue'}
                                </Button>
                            </CardFooter>
                        </Card>
                    )}

                    {view === 3 && (
                        <Card>
                            <CardHeader>
                                <CardTitle className="flex items-center gap-2">
                                    <ShieldCheck className="size-5" />
                                    Administrator account
                                </CardTitle>
                                <CardDescription>
                                    This account is created as the first
                                    administrator. Additional users can be
                                    promoted later.
                                </CardDescription>
                            </CardHeader>
                            <CardContent className="grid gap-4">
                                <Field
                                    label="Name"
                                    htmlFor="admin-name"
                                    error={adminForm.errors.name}
                                >
                                    <Input
                                        id="admin-name"
                                        value={adminForm.data.name}
                                        onChange={(event) =>
                                            adminForm.setData(
                                                'name',
                                                event.target.value,
                                            )
                                        }
                                    />
                                </Field>
                                <Field
                                    label="Email address"
                                    htmlFor="admin-email"
                                    error={adminForm.errors.email}
                                >
                                    <Input
                                        id="admin-email"
                                        type="email"
                                        value={adminForm.data.email}
                                        onChange={(event) =>
                                            adminForm.setData(
                                                'email',
                                                event.target.value,
                                            )
                                        }
                                    />
                                </Field>
                                <Field
                                    label="Password"
                                    htmlFor="admin-password"
                                    error={adminForm.errors.password}
                                    hint="At least 8 characters with letters and numbers."
                                >
                                    <Input
                                        id="admin-password"
                                        type="password"
                                        autoComplete="new-password"
                                        value={adminForm.data.password}
                                        onChange={(event) =>
                                            adminForm.setData(
                                                'password',
                                                event.target.value,
                                            )
                                        }
                                    />
                                </Field>
                                <Field
                                    label="Confirm password"
                                    htmlFor="admin-password-confirmation"
                                >
                                    <Input
                                        id="admin-password-confirmation"
                                        type="password"
                                        autoComplete="new-password"
                                        value={
                                            adminForm.data.password_confirmation
                                        }
                                        onChange={(event) =>
                                            adminForm.setData(
                                                'password_confirmation',
                                                event.target.value,
                                            )
                                        }
                                    />
                                </Field>
                            </CardContent>
                            <CardFooter className="justify-end">
                                <Button
                                    disabled={adminForm.processing}
                                    onClick={() =>
                                        adminForm.post(admin.url(), {
                                            preserveScroll: true,
                                        })
                                    }
                                >
                                    {adminForm.processing
                                        ? 'Saving…'
                                        : 'Continue'}
                                </Button>
                            </CardFooter>
                        </Card>
                    )}

                    {view === 4 && (
                        <Card>
                            <CardHeader>
                                <CardTitle>Application details</CardTitle>
                                <CardDescription>
                                    Name the application and optionally add a
                                    logo and favicon.
                                </CardDescription>
                            </CardHeader>
                            <CardContent className="grid gap-4">
                                <Field
                                    label="Application name"
                                    htmlFor="app-name"
                                    error={applicationForm.errors.name}
                                >
                                    <Input
                                        id="app-name"
                                        value={applicationForm.data.name}
                                        onChange={(event) =>
                                            applicationForm.setData(
                                                'name',
                                                event.target.value,
                                            )
                                        }
                                    />
                                </Field>
                                <Field
                                    label="Application URL"
                                    htmlFor="app-url"
                                    error={applicationForm.errors.url}
                                    hint="Use the public URL, for example https://example.com."
                                >
                                    <Input
                                        id="app-url"
                                        type="url"
                                        value={applicationForm.data.url}
                                        onChange={(event) =>
                                            applicationForm.setData(
                                                'url',
                                                event.target.value,
                                            )
                                        }
                                    />
                                </Field>
                                <div className="grid gap-4 sm:grid-cols-2">
                                    <Field
                                        label="Timezone"
                                        htmlFor="app-timezone"
                                        error={applicationForm.errors.timezone}
                                        hint="PHP timezone identifier."
                                    >
                                        <Input
                                            id="app-timezone"
                                            value={
                                                applicationForm.data.timezone
                                            }
                                            onChange={(event) =>
                                                applicationForm.setData(
                                                    'timezone',
                                                    event.target.value,
                                                )
                                            }
                                        />
                                    </Field>
                                    <Field
                                        label="Environment"
                                        htmlFor="app-environment"
                                        error={
                                            applicationForm.errors.environment
                                        }
                                    >
                                        <Select
                                            value={
                                                applicationForm.data.environment
                                            }
                                            onValueChange={(value) =>
                                                applicationForm.setData(
                                                    'environment',
                                                    value,
                                                )
                                            }
                                        >
                                            <SelectTrigger id="app-environment">
                                                <SelectValue />
                                            </SelectTrigger>
                                            <SelectContent>
                                                <SelectItem value="production">
                                                    Production
                                                </SelectItem>
                                                <SelectItem value="staging">
                                                    Staging
                                                </SelectItem>
                                                <SelectItem value="local">
                                                    Local
                                                </SelectItem>
                                            </SelectContent>
                                        </Select>
                                    </Field>
                                </div>

                                <Separator />

                                <div className="grid gap-4 sm:grid-cols-2">
                                    <Field
                                        label="Logo"
                                        htmlFor="app-logo"
                                        error={applicationForm.errors.logo}
                                        hint="PNG, JPG, SVG, or WebP up to 2 MB."
                                    >
                                        <div className="flex items-center gap-3">
                                            {installer.application
                                                ?.logo_url && (
                                                <img
                                                    src={
                                                        installer.application
                                                            .logo_url
                                                    }
                                                    alt="Current logo"
                                                    className="size-10 rounded-md border object-contain p-1"
                                                />
                                            )}
                                            <Input
                                                id="app-logo"
                                                type="file"
                                                accept="image/png,image/jpeg,image/svg+xml,image/webp"
                                                onChange={(event) =>
                                                    applicationForm.setData(
                                                        'logo',
                                                        event.target
                                                            .files?.[0] ?? null,
                                                    )
                                                }
                                            />
                                        </div>
                                    </Field>
                                    <Field
                                        label="Favicon"
                                        htmlFor="app-favicon"
                                        error={applicationForm.errors.favicon}
                                        hint="PNG, SVG, ICO, or WebP up to 512 KB."
                                    >
                                        <div className="flex items-center gap-3">
                                            {installer.application
                                                ?.favicon_url && (
                                                <img
                                                    src={
                                                        installer.application
                                                            .favicon_url
                                                    }
                                                    alt="Current favicon"
                                                    className="size-8 rounded-md border object-contain p-1"
                                                />
                                            )}
                                            <Input
                                                id="app-favicon"
                                                type="file"
                                                accept="image/png,image/svg+xml,image/x-icon,image/webp"
                                                onChange={(event) =>
                                                    applicationForm.setData(
                                                        'favicon',
                                                        event.target
                                                            .files?.[0] ?? null,
                                                    )
                                                }
                                            />
                                        </div>
                                    </Field>
                                </div>
                            </CardContent>
                            <CardFooter className="justify-end">
                                <Button
                                    disabled={applicationForm.processing}
                                    onClick={() =>
                                        applicationForm.post(
                                            application.url(),
                                            {
                                                forceFormData: true,
                                                preserveScroll: true,
                                            },
                                        )
                                    }
                                >
                                    {applicationForm.processing
                                        ? 'Saving…'
                                        : 'Continue'}
                                </Button>
                            </CardFooter>
                        </Card>
                    )}

                    {view === 5 && (
                        <Card>
                            <CardHeader>
                                <CardTitle>Services and scheduling</CardTitle>
                                <CardDescription>
                                    Choose the cache, queue, session, and mail
                                    drivers. The installer writes these to the
                                    environment file.
                                </CardDescription>
                            </CardHeader>
                            <CardContent className="grid gap-4">
                                <div className="grid gap-4 sm:grid-cols-2">
                                    <Field
                                        label="Cache store"
                                        htmlFor="cache-store"
                                        error={servicesForm.errors.cache_store}
                                    >
                                        <Select
                                            value={
                                                servicesForm.data.cache_store
                                            }
                                            onValueChange={(value) =>
                                                servicesForm.setData(
                                                    'cache_store',
                                                    value,
                                                )
                                            }
                                        >
                                            <SelectTrigger id="cache-store">
                                                <SelectValue />
                                            </SelectTrigger>
                                            <SelectContent>
                                                <SelectItem value="database">
                                                    Database
                                                </SelectItem>
                                                <SelectItem value="file">
                                                    File
                                                </SelectItem>
                                                <SelectItem value="redis">
                                                    Redis
                                                </SelectItem>
                                                <SelectItem value="memcached">
                                                    Memcached
                                                </SelectItem>
                                                <SelectItem value="array">
                                                    Array (testing)
                                                </SelectItem>
                                            </SelectContent>
                                        </Select>
                                    </Field>

                                    <Field
                                        label="Queue connection"
                                        htmlFor="queue-connection"
                                        error={
                                            servicesForm.errors.queue_connection
                                        }
                                    >
                                        <Select
                                            value={
                                                servicesForm.data
                                                    .queue_connection
                                            }
                                            onValueChange={(value) =>
                                                servicesForm.setData(
                                                    'queue_connection',
                                                    value,
                                                )
                                            }
                                        >
                                            <SelectTrigger id="queue-connection">
                                                <SelectValue />
                                            </SelectTrigger>
                                            <SelectContent>
                                                <SelectItem value="database">
                                                    Database
                                                </SelectItem>
                                                <SelectItem value="redis">
                                                    Redis
                                                </SelectItem>
                                                <SelectItem value="sync">
                                                    Synchronous
                                                </SelectItem>
                                            </SelectContent>
                                        </Select>
                                    </Field>

                                    <Field
                                        label="Session driver"
                                        htmlFor="session-driver"
                                        error={
                                            servicesForm.errors.session_driver
                                        }
                                    >
                                        <Select
                                            value={
                                                servicesForm.data.session_driver
                                            }
                                            onValueChange={(value) =>
                                                servicesForm.setData(
                                                    'session_driver',
                                                    value,
                                                )
                                            }
                                        >
                                            <SelectTrigger id="session-driver">
                                                <SelectValue />
                                            </SelectTrigger>
                                            <SelectContent>
                                                <SelectItem value="database">
                                                    Database
                                                </SelectItem>
                                                <SelectItem value="file">
                                                    File
                                                </SelectItem>
                                                <SelectItem value="redis">
                                                    Redis
                                                </SelectItem>
                                                <SelectItem value="cookie">
                                                    Cookie
                                                </SelectItem>
                                            </SelectContent>
                                        </Select>
                                    </Field>

                                    <Field
                                        label="Mail mailer"
                                        htmlFor="mail-mailer"
                                        error={servicesForm.errors.mail_mailer}
                                    >
                                        <Select
                                            value={
                                                servicesForm.data.mail_mailer
                                            }
                                            onValueChange={(value) =>
                                                servicesForm.setData(
                                                    'mail_mailer',
                                                    value,
                                                )
                                            }
                                        >
                                            <SelectTrigger id="mail-mailer">
                                                <SelectValue />
                                            </SelectTrigger>
                                            <SelectContent>
                                                <SelectItem value="log">
                                                    Log
                                                </SelectItem>
                                                <SelectItem value="smtp">
                                                    SMTP
                                                </SelectItem>
                                                <SelectItem value="array">
                                                    Array (testing)
                                                </SelectItem>
                                                <SelectItem value="ses">
                                                    Amazon SES
                                                </SelectItem>
                                                <SelectItem value="postmark">
                                                    Postmark
                                                </SelectItem>
                                                <SelectItem value="resend">
                                                    Resend
                                                </SelectItem>
                                                <SelectItem value="mailgun">
                                                    Mailgun
                                                </SelectItem>
                                            </SelectContent>
                                        </Select>
                                    </Field>

                                    <Field
                                        label="Mail from address"
                                        htmlFor="mail-from-address"
                                        error={
                                            servicesForm.errors
                                                .mail_from_address
                                        }
                                    >
                                        <Input
                                            id="mail-from-address"
                                            type="email"
                                            value={
                                                servicesForm.data
                                                    .mail_from_address
                                            }
                                            onChange={(event) =>
                                                servicesForm.setData(
                                                    'mail_from_address',
                                                    event.target.value,
                                                )
                                            }
                                        />
                                    </Field>

                                    <Field
                                        label="Mail from name"
                                        htmlFor="mail-from-name"
                                        error={
                                            servicesForm.errors.mail_from_name
                                        }
                                    >
                                        <Input
                                            id="mail-from-name"
                                            value={
                                                servicesForm.data.mail_from_name
                                            }
                                            onChange={(event) =>
                                                servicesForm.setData(
                                                    'mail_from_name',
                                                    event.target.value,
                                                )
                                            }
                                        />
                                    </Field>
                                </div>

                                {isSmtp && (
                                    <div className="grid gap-4 rounded-lg border p-4 sm:grid-cols-2">
                                        <Field
                                            label="SMTP host"
                                            htmlFor="mail-host"
                                            error={
                                                servicesForm.errors.mail_host
                                            }
                                        >
                                            <Input
                                                id="mail-host"
                                                value={
                                                    servicesForm.data.mail_host
                                                }
                                                onChange={(event) =>
                                                    servicesForm.setData(
                                                        'mail_host',
                                                        event.target.value,
                                                    )
                                                }
                                            />
                                        </Field>
                                        <Field
                                            label="SMTP port"
                                            htmlFor="mail-port"
                                            error={
                                                servicesForm.errors.mail_port
                                            }
                                        >
                                            <Input
                                                id="mail-port"
                                                value={
                                                    servicesForm.data.mail_port
                                                }
                                                onChange={(event) =>
                                                    servicesForm.setData(
                                                        'mail_port',
                                                        event.target.value,
                                                    )
                                                }
                                            />
                                        </Field>
                                        <Field
                                            label="SMTP username"
                                            htmlFor="mail-username"
                                            error={
                                                servicesForm.errors
                                                    .mail_username
                                            }
                                        >
                                            <Input
                                                id="mail-username"
                                                value={
                                                    servicesForm.data
                                                        .mail_username
                                                }
                                                onChange={(event) =>
                                                    servicesForm.setData(
                                                        'mail_username',
                                                        event.target.value,
                                                    )
                                                }
                                            />
                                        </Field>
                                        <Field
                                            label="SMTP password"
                                            htmlFor="mail-password"
                                            error={
                                                servicesForm.errors
                                                    .mail_password
                                            }
                                            hint="Leave blank to keep the existing password."
                                        >
                                            <Input
                                                id="mail-password"
                                                type="password"
                                                autoComplete="new-password"
                                                value={
                                                    servicesForm.data
                                                        .mail_password
                                                }
                                                onChange={(event) =>
                                                    servicesForm.setData(
                                                        'mail_password',
                                                        event.target.value,
                                                    )
                                                }
                                            />
                                        </Field>
                                        <Field
                                            label="Encryption"
                                            htmlFor="mail-encryption"
                                            error={
                                                servicesForm.errors
                                                    .mail_encryption
                                            }
                                        >
                                            <Select
                                                value={
                                                    servicesForm.data
                                                        .mail_encryption
                                                }
                                                onValueChange={(value) =>
                                                    servicesForm.setData(
                                                        'mail_encryption',
                                                        value,
                                                    )
                                                }
                                            >
                                                <SelectTrigger id="mail-encryption">
                                                    <SelectValue />
                                                </SelectTrigger>
                                                <SelectContent>
                                                    <SelectItem value="tls">
                                                        TLS
                                                    </SelectItem>
                                                    <SelectItem value="ssl">
                                                        SSL
                                                    </SelectItem>
                                                    <SelectItem value="none">
                                                        None
                                                    </SelectItem>
                                                </SelectContent>
                                            </Select>
                                        </Field>
                                    </div>
                                )}

                                {usesRedis && (
                                    <div className="grid gap-4 rounded-lg border p-4 sm:grid-cols-3">
                                        <Field
                                            label="Redis host"
                                            htmlFor="redis-host"
                                            error={
                                                servicesForm.errors.redis_host
                                            }
                                        >
                                            <Input
                                                id="redis-host"
                                                value={
                                                    servicesForm.data.redis_host
                                                }
                                                onChange={(event) =>
                                                    servicesForm.setData(
                                                        'redis_host',
                                                        event.target.value,
                                                    )
                                                }
                                            />
                                        </Field>
                                        <Field
                                            label="Redis port"
                                            htmlFor="redis-port"
                                            error={
                                                servicesForm.errors.redis_port
                                            }
                                        >
                                            <Input
                                                id="redis-port"
                                                value={
                                                    servicesForm.data.redis_port
                                                }
                                                onChange={(event) =>
                                                    servicesForm.setData(
                                                        'redis_port',
                                                        event.target.value,
                                                    )
                                                }
                                            />
                                        </Field>
                                        <Field
                                            label="Redis password"
                                            htmlFor="redis-password"
                                            error={
                                                servicesForm.errors
                                                    .redis_password
                                            }
                                        >
                                            <Input
                                                id="redis-password"
                                                type="password"
                                                autoComplete="new-password"
                                                value={
                                                    servicesForm.data
                                                        .redis_password
                                                }
                                                onChange={(event) =>
                                                    servicesForm.setData(
                                                        'redis_password',
                                                        event.target.value,
                                                    )
                                                }
                                            />
                                        </Field>
                                    </div>
                                )}

                                <Separator />

                                <div className="space-y-3">
                                    <div className="flex flex-wrap items-center justify-between gap-2">
                                        <div>
                                            <p className="text-sm font-medium">
                                                Scheduled tasks (cron)
                                            </p>
                                            <p className="text-xs text-muted-foreground">
                                                Add this line to the server
                                                crontab so Laravel can run its
                                                scheduler every minute.
                                            </p>
                                        </div>
                                        <CopyButton value={cron} />
                                    </div>
                                    <pre className="overflow-x-auto rounded-lg border bg-muted p-3 text-xs">
                                        {cron}
                                    </pre>
                                    <label className="flex items-start gap-2 text-sm">
                                        <Checkbox
                                            checked={
                                                servicesForm.data
                                                    .cron_acknowledged
                                            }
                                            onCheckedChange={(checked) =>
                                                servicesForm.setData(
                                                    'cron_acknowledged',
                                                    checked === true,
                                                )
                                            }
                                        />
                                        <span>
                                            I understand that the scheduler
                                            requires this cron entry, or a
                                            process manager that runs{' '}
                                            <code>
                                                php artisan schedule:run
                                            </code>{' '}
                                            every minute.
                                        </span>
                                    </label>
                                    <InputError
                                        message={
                                            servicesForm.errors
                                                .cron_acknowledged
                                        }
                                    />
                                </div>
                            </CardContent>
                            <CardFooter className="justify-end">
                                <Button
                                    disabled={servicesForm.processing}
                                    onClick={() =>
                                        servicesForm.post(services.url(), {
                                            preserveScroll: true,
                                        })
                                    }
                                >
                                    {servicesForm.processing
                                        ? 'Saving…'
                                        : 'Continue'}
                                </Button>
                            </CardFooter>
                        </Card>
                    )}

                    {view === 6 && (
                        <Card>
                            <CardHeader>
                                <CardTitle>Review and install</CardTitle>
                                <CardDescription>
                                    Confirm the details below. Installation
                                    writes the environment file, runs
                                    migrations, and creates the administrator.
                                </CardDescription>
                            </CardHeader>
                            <CardContent className="space-y-4">
                                <div>
                                    <h3 className="mb-2 text-sm font-semibold">
                                        Application
                                    </h3>
                                    <ReviewRow
                                        label="Name"
                                        value={
                                            installer.application?.name ?? '—'
                                        }
                                    />
                                    <ReviewRow
                                        label="URL"
                                        value={
                                            installer.application?.url ?? '—'
                                        }
                                    />
                                    <ReviewRow
                                        label="Timezone"
                                        value={
                                            installer.application?.timezone ??
                                            '—'
                                        }
                                    />
                                    <ReviewRow
                                        label="Environment"
                                        value={
                                            installer.application
                                                ?.environment ?? '—'
                                        }
                                    />
                                </div>

                                <div>
                                    <h3 className="mb-2 text-sm font-semibold">
                                        Database
                                    </h3>
                                    <ReviewRow
                                        label="Connection"
                                        value={
                                            installer.database?.connection ??
                                            '—'
                                        }
                                    />
                                    <ReviewRow
                                        label="Database"
                                        value={
                                            installer.database?.database ||
                                            'Default'
                                        }
                                    />
                                    {installer.database?.connection !==
                                        'sqlite' &&
                                        installer.database?.host && (
                                            <ReviewRow
                                                label="Host"
                                                value={`${installer.database.host}:${installer.database.port ?? ''}`}
                                            />
                                        )}
                                    <ReviewRow
                                        label="Detected server"
                                        value={
                                            installer.database_result?.type ??
                                            'Not tested'
                                        }
                                    />
                                </div>

                                <div>
                                    <h3 className="mb-2 text-sm font-semibold">
                                        Administrator
                                    </h3>
                                    <ReviewRow
                                        label="Name"
                                        value={installer.admin?.name ?? '—'}
                                    />
                                    <ReviewRow
                                        label="Email"
                                        value={installer.admin?.email ?? '—'}
                                    />
                                </div>

                                <div>
                                    <h3 className="mb-2 text-sm font-semibold">
                                        Services
                                    </h3>
                                    <ReviewRow
                                        label="Cache"
                                        value={
                                            installer.services?.cache_store ??
                                            '—'
                                        }
                                    />
                                    <ReviewRow
                                        label="Queue"
                                        value={
                                            installer.services
                                                ?.queue_connection ?? '—'
                                        }
                                    />
                                    <ReviewRow
                                        label="Session"
                                        value={
                                            installer.services
                                                ?.session_driver ?? '—'
                                        }
                                    />
                                    <ReviewRow
                                        label="Mail"
                                        value={
                                            installer.services?.mail_mailer ??
                                            '—'
                                        }
                                    />
                                </div>

                                <Alert>
                                    <ShieldCheck />
                                    <AlertTitle>
                                        Database settings become read-only
                                    </AlertTitle>
                                    <AlertDescription>
                                        After installation the database
                                        connection cannot be changed from the
                                        settings screens. Changing it later
                                        requires a deliberate reinstall and can
                                        lose data.
                                    </AlertDescription>
                                </Alert>

                                <InputError
                                    message={finishForm.errors.install}
                                />
                            </CardContent>
                            <CardFooter className="flex flex-col-reverse gap-2 sm:flex-row sm:justify-between">
                                <Button
                                    type="button"
                                    variant="ghost"
                                    disabled={
                                        finishForm.processing ||
                                        requirementsForm.processing
                                    }
                                    onClick={() => {
                                        if (
                                            window.confirm(
                                                'Clear all installer answers and start over?',
                                            )
                                        ) {
                                            router.post(reset.url());
                                        }
                                    }}
                                >
                                    Start over
                                </Button>
                                <Button
                                    disabled={finishForm.processing}
                                    onClick={() =>
                                        finishForm.post(finish.url())
                                    }
                                >
                                    {finishForm.processing
                                        ? 'Installing…'
                                        : 'Install application'}
                                </Button>
                            </CardFooter>
                        </Card>
                    )}

                    <p className="text-center text-xs text-muted-foreground">
                        PHP {versions.php} · Laravel {versions.laravel}
                    </p>
                </div>
            </div>
        </>
    );
}
