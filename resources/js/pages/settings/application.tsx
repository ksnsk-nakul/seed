import { Head, useForm } from '@inertiajs/react';
import { ImageIcon, Lock, TriangleAlert } from 'lucide-react';
import CopyButton from '@/components/copy-button';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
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
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Separator } from '@/components/ui/separator';
import { update } from '@/routes/application';

type Props = {
    settings: {
        name: string;
        url: string;
        timezone: string;
        environment: string;
        mail_from_address: string;
        mail_from_name: string;
    };
    branding: {
        logo: string | null;
        favicon: string | null;
    };
    database: {
        connection: string;
        host: string | null;
        port: string | number | null;
        database: string | null;
        locked: boolean;
    };
    cron: string;
    warnings: string[];
};

export default function Application({
    settings,
    branding,
    database,
    cron,
    warnings,
}: Props) {
    const form = useForm<{
        name: string;
        url: string;
        timezone: string;
        mail_from_address: string;
        mail_from_name: string;
        logo: File | null;
        favicon: File | null;
        remove_logo: boolean;
        remove_favicon: boolean;
    }>({
        name: settings.name,
        url: settings.url,
        timezone: settings.timezone,
        mail_from_address: settings.mail_from_address,
        mail_from_name: settings.mail_from_name,
        logo: null,
        favicon: null,
        remove_logo: false,
        remove_favicon: false,
    });

    return (
        <>
            <Head title="Application settings" />

            <h1 className="sr-only">Application settings</h1>

            <div className="space-y-6">
                <Heading
                    variant="small"
                    title="Application"
                    description="Branding, mail identity, and runtime details"
                />

                <Alert>
                    <TriangleAlert />
                    <AlertTitle>Changes after installation</AlertTitle>
                    <AlertDescription>
                        <ul className="list-disc space-y-1 pl-4">
                            {warnings.map((warning) => (
                                <li key={warning}>{warning}</li>
                            ))}
                        </ul>
                    </AlertDescription>
                </Alert>

                <Card>
                    <CardHeader>
                        <CardTitle>Identity</CardTitle>
                        <CardDescription>
                            These values are used across the interface, emails,
                            and notifications.
                        </CardDescription>
                    </CardHeader>
                    <CardContent className="grid gap-4">
                        <div className="grid gap-2">
                            <Label htmlFor="name">Application name</Label>
                            <Input
                                id="name"
                                value={form.data.name}
                                onChange={(event) =>
                                    form.setData('name', event.target.value)
                                }
                            />
                            <InputError message={form.errors.name} />
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="url">Application URL</Label>
                            <Input
                                id="url"
                                type="url"
                                value={form.data.url}
                                onChange={(event) =>
                                    form.setData('url', event.target.value)
                                }
                            />
                            <p className="text-xs text-muted-foreground">
                                Changing this can break links, sessions, and
                                password reset emails that were already sent.
                            </p>
                            <InputError message={form.errors.url} />
                        </div>

                        <div className="grid gap-4 sm:grid-cols-2">
                            <div className="grid gap-2">
                                <Label htmlFor="timezone">Timezone</Label>
                                <Input
                                    id="timezone"
                                    value={form.data.timezone}
                                    onChange={(event) =>
                                        form.setData(
                                            'timezone',
                                            event.target.value,
                                        )
                                    }
                                />
                                <p className="text-xs text-muted-foreground">
                                    A PHP timezone identifier such as UTC or
                                    America/New_York.
                                </p>
                                <InputError message={form.errors.timezone} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="environment">Environment</Label>
                                <Input
                                    id="environment"
                                    value={settings.environment}
                                    disabled
                                />
                                <p className="text-xs text-muted-foreground">
                                    Set during installation. Change APP_ENV in
                                    the environment file to modify it.
                                </p>
                            </div>
                        </div>

                        <Separator />

                        <div className="grid gap-4 sm:grid-cols-2">
                            <div className="grid gap-2">
                                <Label htmlFor="mail_from_address">
                                    Mail from address
                                </Label>
                                <Input
                                    id="mail_from_address"
                                    type="email"
                                    value={form.data.mail_from_address}
                                    onChange={(event) =>
                                        form.setData(
                                            'mail_from_address',
                                            event.target.value,
                                        )
                                    }
                                />
                                <InputError
                                    message={form.errors.mail_from_address}
                                />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="mail_from_name">
                                    Mail from name
                                </Label>
                                <Input
                                    id="mail_from_name"
                                    value={form.data.mail_from_name}
                                    onChange={(event) =>
                                        form.setData(
                                            'mail_from_name',
                                            event.target.value,
                                        )
                                    }
                                />
                                <InputError
                                    message={form.errors.mail_from_name}
                                />
                            </div>
                        </div>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle className="flex items-center gap-2">
                            <ImageIcon className="size-5" />
                            Branding
                        </CardTitle>
                        <CardDescription>
                            Upload a logo for the sidebar and auth screens, and
                            a favicon for the browser tab.
                        </CardDescription>
                    </CardHeader>
                    <CardContent className="grid gap-6">
                        <div className="grid gap-3 sm:grid-cols-2">
                            <div className="grid gap-2">
                                <Label htmlFor="logo">Logo</Label>
                                <div className="flex items-center gap-3">
                                    {branding.logo && (
                                        <img
                                            src={branding.logo}
                                            alt="Current logo"
                                            className="size-10 rounded-md border object-contain p-1"
                                        />
                                    )}
                                    <Input
                                        id="logo"
                                        type="file"
                                        accept="image/png,image/jpeg,image/svg+xml,image/webp"
                                        onChange={(event) =>
                                            form.setData(
                                                'logo',
                                                event.target.files?.[0] ?? null,
                                            )
                                        }
                                    />
                                </div>
                                <p className="text-xs text-muted-foreground">
                                    PNG, JPG, SVG, or WebP up to 2 MB.
                                </p>
                                <InputError message={form.errors.logo} />
                                {branding.logo && (
                                    <label className="flex items-center gap-2 text-sm">
                                        <Checkbox
                                            checked={form.data.remove_logo}
                                            onCheckedChange={(checked) =>
                                                form.setData(
                                                    'remove_logo',
                                                    checked === true,
                                                )
                                            }
                                        />
                                        Remove the current logo
                                    </label>
                                )}
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="favicon">Favicon</Label>
                                <div className="flex items-center gap-3">
                                    {branding.favicon && (
                                        <img
                                            src={branding.favicon}
                                            alt="Current favicon"
                                            className="size-8 rounded-md border object-contain p-1"
                                        />
                                    )}
                                    <Input
                                        id="favicon"
                                        type="file"
                                        accept="image/png,image/svg+xml,image/x-icon,image/webp"
                                        onChange={(event) =>
                                            form.setData(
                                                'favicon',
                                                event.target.files?.[0] ?? null,
                                            )
                                        }
                                    />
                                </div>
                                <p className="text-xs text-muted-foreground">
                                    PNG, SVG, ICO, or WebP up to 512 KB.
                                </p>
                                <InputError message={form.errors.favicon} />
                                {branding.favicon && (
                                    <label className="flex items-center gap-2 text-sm">
                                        <Checkbox
                                            checked={form.data.remove_favicon}
                                            onCheckedChange={(checked) =>
                                                form.setData(
                                                    'remove_favicon',
                                                    checked === true,
                                                )
                                            }
                                        />
                                        Remove the current favicon
                                    </label>
                                )}
                            </div>
                        </div>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle className="flex items-center gap-2">
                            <Lock className="size-5" />
                            Database connection
                        </CardTitle>
                        <CardDescription>
                            Locked after installation to protect existing data.
                        </CardDescription>
                    </CardHeader>
                    <CardContent className="grid gap-4">
                        <div className="flex flex-wrap items-center gap-2">
                            <Badge variant="outline">Read only</Badge>
                            <span className="text-sm text-muted-foreground">
                                To change the database, reinstall deliberately
                                and migrate the data first.
                            </span>
                        </div>

                        <div className="grid gap-4 sm:grid-cols-2">
                            <div className="grid gap-2">
                                <Label htmlFor="db-connection">
                                    Connection
                                </Label>
                                <Input
                                    id="db-connection"
                                    value={database.connection}
                                    disabled
                                />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="db-host">Host</Label>
                                <Input
                                    id="db-host"
                                    value={database.host ?? 'Not set'}
                                    disabled
                                />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="db-port">Port</Label>
                                <Input
                                    id="db-port"
                                    value={String(database.port ?? '')}
                                    disabled
                                />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="db-name">Database</Label>
                                <Input
                                    id="db-name"
                                    value={database.database ?? 'Not set'}
                                    disabled
                                />
                            </div>
                        </div>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle>Scheduled tasks</CardTitle>
                        <CardDescription>
                            Add this entry to the server crontab to run the
                            Laravel scheduler every minute.
                        </CardDescription>
                    </CardHeader>
                    <CardContent className="space-y-3">
                        <pre className="overflow-x-auto rounded-lg border bg-muted p-3 text-xs">
                            {cron}
                        </pre>
                        <CopyButton value={cron} />
                    </CardContent>
                </Card>

                <div className="flex items-center justify-end gap-3">
                    <Button
                        type="button"
                        variant="ghost"
                        onClick={() => form.reset()}
                        disabled={form.processing}
                    >
                        Reset
                    </Button>
                    <Button
                        type="button"
                        disabled={form.processing}
                        onClick={() =>
                            form.post(update.url(), {
                                forceFormData: true,
                                preserveScroll: true,
                            })
                        }
                    >
                        {form.processing ? 'Saving…' : 'Save changes'}
                    </Button>
                </div>
            </div>
        </>
    );
}
