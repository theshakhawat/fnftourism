import { CheckCircle2, Clock, Ban, XCircle } from 'lucide-react';
import { cn } from '@/Utils/format';

const styles = {
    paid: { icon: CheckCircle2, className: 'bg-brand-50 text-brand-700 ring-brand-600/15' },
    pending: { icon: Clock, className: 'bg-gray-100 text-gray-600 ring-gray-500/15' },
    failed: { icon: XCircle, className: 'bg-red-50 text-red-700 ring-red-600/15' },
    cancelled: { icon: Ban, className: 'bg-gray-100 text-gray-600 ring-gray-500/15' },
};

/** A payment attempt's state, always with an icon and a word, never colour alone. */
export default function PaymentStatusBadge({ status, label }) {
    const { icon: Icon, className } = styles[status] ?? styles.pending;

    return (
        <span className={cn('inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[11px] font-semibold ring-1 ring-inset', className)}>
            <Icon className="size-3" aria-hidden="true" /> {label}
        </span>
    );
}
