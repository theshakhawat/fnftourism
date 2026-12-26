import { Head, Link } from '@inertiajs/react';
import { CalendarCheck, ChevronRight, FileCheck2, RotateCcw, Wallet } from 'lucide-react';
import InvoiceLink from '@/Components/Payment/InvoiceLink';
import PaymentStatusBadge from '@/Components/Payment/PaymentStatusBadge';
import FilterTabs from '@/Components/Panel/FilterTabs';
import PageTitle from '@/Components/Panel/PageTitle';
import Pagination from '@/Components/Panel/Pagination';
import UserLayout from '@/Layouts/UserLayout';
import { cn, formatPrice } from '@/Utils/format';

/** What each result means for the traveler, in plain words. */
const explanations = {
    paid: 'Payment received. No further action is needed.',
    failed: 'This payment did not go through and no money was taken. You can try again.',
    cancelled: 'You cancelled this payment and no money was taken. You can try again.',
    pending: 'We are still waiting for the payment gateway to confirm this payment.',
};

const amountTones = {
    paid: 'text-brand-700',
    failed: 'text-gray-400 line-through',
    cancelled: 'text-gray-400 line-through',
    pending: 'text-ink',
};

function PaymentItem({ payment }) {
    const ForIcon = payment.for?.type === 'visa' ? FileCheck2 : CalendarCheck;

    return (
        <li className="px-5 py-4 sm:px-6">
            <div className="flex flex-wrap items-start justify-between gap-x-4 gap-y-2">
                <div className="min-w-0 flex-1">
                    {payment.for ? (
                        <Link href={payment.for.url} className="group inline-flex max-w-full items-center gap-1.5 text-sm font-semibold text-ink hover:text-brand-700">
                            <ForIcon className="size-4 shrink-0 text-gray-400" />
                            <span className="truncate">{payment.for.title}</span>
                            <ChevronRight className="size-4 shrink-0 text-gray-300 group-hover:text-brand-600" />
                        </Link>
                    ) : (
                        <p className="text-sm font-semibold text-ink">Payment</p>
                    )}
                    <p className="mt-0.5 text-xs text-gray-500">
                        {payment.for && <span className="font-mono">{payment.for.reference}</span>}
                        <span className="mx-1.5 text-gray-300">·</span>
                        {payment.date}
                    </p>
                </div>
                <div className="text-right">
                    <p className={cn('font-display text-lg font-bold tabular-nums', amountTones[payment.status])}>{formatPrice(payment.amount)}</p>
                    <PaymentStatusBadge status={payment.status} label={payment.status_label} />
                </div>
            </div>

            <div className="mt-3 flex flex-wrap items-center justify-between gap-3 rounded-xl bg-gray-50 px-3.5 py-2.5 text-xs text-gray-600">
                <div className="min-w-0 space-y-0.5">
                    <p>{explanations[payment.status]}</p>
                    {payment.reason && <p className="text-gray-500">Reason: {payment.reason}</p>}
                    <p className="text-gray-400">
                        {payment.method && <>Paid with {payment.method} · </>}
                        Transaction <span className="font-mono">{payment.tran_id}</span>
                    </p>
                </div>
                <InvoiceLink payment={payment} />
                {payment.can_pay_again && (
                    <Link
                        href={payment.for.url}
                        className="inline-flex shrink-0 items-center gap-1.5 rounded-lg bg-brand-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-brand-700"
                    >
                        <RotateCcw className="size-3.5" /> Pay again
                    </Link>
                )}
            </div>
        </li>
    );
}

export default function Payments({ payments, filters, counts, totalPaid }) {
    const tabs = [
        { value: 'all', label: 'All', count: counts.all },
        { value: 'paid', label: 'Successful', count: counts.paid },
        { value: 'pending', label: 'Waiting', count: counts.pending },
        { value: 'failed', label: 'Failed', count: counts.failed },
        { value: 'cancelled', label: 'Cancelled', count: counts.cancelled },
    ].map((tab) => ({ ...tab, href: tab.value === 'all' ? '/dashboard/payments' : `/dashboard/payments?status=${tab.value}` }));

    return (
        <>
            <Head title="My Payments" />

            <PageTitle
                title="My Payments"
                description="Every online payment for your bookings and visa applications, and whether it went through."
                actions={
                    counts.paid > 0 && (
                        <div className="rounded-xl border border-gray-200 bg-white px-4 py-2.5 text-right shadow-xs">
                            <p className="text-xs text-gray-500">Total paid</p>
                            <p className="font-display text-lg font-bold text-ink tabular-nums">{formatPrice(totalPaid)}</p>
                        </div>
                    )
                }
            />

            <section className="rounded-2xl border border-gray-200/80 bg-white shadow-xs">
                {counts.all > 0 && (
                    <div className="border-b border-gray-100 px-5 pt-2 sm:px-6">
                        <FilterTabs tabs={tabs} active={filters.status} label="Filter payments" />
                    </div>
                )}

                {payments.data.length === 0 ? (
                    <div className="flex flex-col items-center px-6 py-16 text-center">
                        <span className="grid size-14 place-items-center rounded-full bg-brand-50 text-brand-600">
                            <Wallet className="size-7" />
                        </span>
                        <h3 className="mt-4 font-semibold text-ink">{counts.all > 0 ? 'No payments here' : 'No payments yet'}</h3>
                        <p className="mt-1 max-w-sm text-sm text-gray-500">
                            When you pay online for a tour booking or a visa application, the payment and its result appear here.
                        </p>
                    </div>
                ) : (
                    <ul className="divide-y divide-gray-100">
                        {payments.data.map((payment) => (
                            <PaymentItem key={payment.id} payment={payment} />
                        ))}
                    </ul>
                )}

                {payments.total > 0 && (
                    <div className="border-t border-gray-100 px-5 py-4 sm:px-6">
                        <Pagination paginator={payments} label="payments" />
                    </div>
                )}
            </section>
        </>
    );
}

Payments.layout = (page) => <UserLayout>{page}</UserLayout>;
