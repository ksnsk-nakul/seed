import { Copy } from 'lucide-react';
import { useState } from 'react';
import { Button } from '@/components/ui/button';

export default function CopyButton({
    value,
    className,
}: {
    value: string;
    className?: string;
}) {
    const [copied, setCopied] = useState(false);

    return (
        <Button
            type="button"
            variant="outline"
            size="sm"
            className={className}
            onClick={() => {
                void navigator.clipboard.writeText(value).then(() => {
                    setCopied(true);
                    window.setTimeout(() => setCopied(false), 1500);
                });
            }}
        >
            <Copy className="size-4" />
            {copied ? 'Copied' : 'Copy'}
        </Button>
    );
}
