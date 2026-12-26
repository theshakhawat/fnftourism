import { FileText } from 'lucide-react';
import { cn } from '@/Utils/format';

/**
 * Opens the printable invoice of a successful payment in a new tab. It is a plain page,
 * not an Inertia one, so it uses a normal link. Renders nothing when there is no invoice.
 */
export default function InvoiceLink({ payment, className }) {
    if (!payment.invoice_url) {
        return null;
    }

    return (
        <a
            href={payment.invoice_url}
            target="_blank"
            rel="noreferrer"
            className={cn(
                'inline-flex shrink-0 items-center gap-1.5 rounded-lg border border-brand-200 bg-white px-3 py-1.5 text-xs font-semibold text-brand-700 transition-colors hover:bg-brand-50',
                className,
            )}
        >
            <FileText className="size-3.5" /> Invoice {payment.invoice_number}
        </a>
    );
}
