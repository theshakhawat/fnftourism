import { Head, Link } from '@inertiajs/react';
import { Banknote, CalendarCheck, CheckCircle2, ChevronRight, CircleAlert, FileCheck2, TrendingUp, Wallet } from 'lucide-react';
import KpiCard from '@/Components/Admin/KpiCard';
import PaymentStatusBadge from '@/Components/Payment/PaymentStatusBadge';
import Avatar from '@/Components/Panel/Avatar';
import FilterTabs from '@/Components/Panel/FilterTabs';
import ListSearch, { cleanQuery } from '@/Components/Panel/ListSearch';
import PageTitle from '@/Components/Panel/PageTitle';
import Pagination from '@/Components/Panel/Pagination';
import AdminLayout from '@/Layouts/AdminLayout';
import { cn, formatPrice } from '@/Utils/format';

const DEFAULTS = { status: 'paid', type: 'all', search: '' };

function listUrl(filters, changes) {
    return `/admin/payments?${new URLSearchParams(cleanQuery(filters, { page: undefined, ...changes }, DEFAULTS))}`;
}

function TypeFilter({ filters }) {
    const options = [
        { value: 'all', label: 'Everything' },
        { value: 'booking', label: 'Tour bookings' },
        { value: 'visa', label: 'Visa applications' },
    ];

    return (
        <div className="inline-flex rounded-lg bg-gray-100 p-0.5" aria-label="What the payment was for">
            {options.map((option) => (
                <Link
                    key={option.value}
                    href={listUrl(filters, { type: option.value })}
                    preserveScroll
                    preserveState
                    aria-current={filters.type === option.value ? 'true' : undefined}
                    className={cn(
                        'rounded-md px-2.5 py-1 text-xs font-medium whitespace-nowrap transition-colors',
                        filters.type === option.value ? 'bg-white text-ink shadow-xs' : 'text-gray-500 hover:text-ink',
                    )}
                >
                    {option.label}
                </Link>
            ))}
        </div>
    );
}

function PaymentRow({ payment }) {
    const ForIcon = payment.for?.type === 'visa' ? FileCheck2 : CalendarCheck;

    return (
        <li>
            <Link href={`/admin/payments/${payment.id}`} className="group flex items-start gap-3.5 px-5 py-4 transition-colors hover:bg-gray-50 sm:px-6">
                <Avatar name={payment.payer?.name ?? '?'} className="size-10 text-[11px]" />
                <div className="min-w-0 flex-1">
                    <div className="flex flex-wrap items-center justify-between gap-x-3 gap-y-1">
                        <p className="min-w-0 truncate text-sm font-semibold text-ink">
                            {payment.payer?.name ?? 'Deleted record'}
                            {payment.payer?.phone && <span className="ml-2 text-xs font-normal text-gray-400">{payment.payer.phone}</span>}
                        </p>
                        <span className="shrink-0 font-display text-base font-bold text-ink tabular-nums">{formatPrice(payment.amount)}</span>
                    </div>
                    {payment.for && (
                        <p className="mt-0.5 flex min-w-0 items-center gap-1.5 text-sm text-gray-600">
                            <ForIcon className="size-3.5 shrink-0 text-gray-400" />
                            <span className="truncate">{payment.for.title}</span>
                            <span className="shrink-0 font-mono text-xs text-gray-400">{payment.for.reference}</span>
                        </p>
                    )}
                    <div className="mt-2 flex flex-wrap items-center gap-x-4 gap-y-1.5 text-xs text-gray-500">
                        <PaymentStatusBadge status={payment.status} label={payment.status_label} />
                        {payment.method && (
                            <span className="inline-flex items-center gap-1">
                                <Wallet className="size-3.5" /> {payment.method}
                            </span>
                        )}
                        <span className="font-mono text-[11px] text-gray-400">{payment.tran_id}</span>
                        <span title={payment.date}>{payment.ago}</span>
                    </div>
                </div>
                <ChevronRight className="mt-3 size-4 shrink-0 text-gray-300 transition-colors group-hover:text-gray-500" />
            </Link>
        </li>
    );
}

export default function Payments({ payments, filters, counts, summary }) {
    const tabs = [
        { value: 'paid', label: 'Paid', count: counts.paid },
        { value: 'all', label: 'All attempts', count: counts.all },
        { value: 'pending', label: 'Waiting', count: counts.pending },
        { value: 'failed', label: 'Failed', count: counts.failed },
        { value: 'cancelled', label: 'Cancelled', count: counts.cancelled },
    ].map((tab) => ({ ...tab, href: listUrl(filters, { status: tab.value }) }));

    return (
        <>
            <Head title="Payments" />

            <PageTitle
                title="Payments"
                description="Online payments through SSLCommerz: who paid, for which tour or visa, how and when."
            />

            <div className="mb-5 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <KpiCard label="Collected in total" value={summary.collected} format={formatPrice} icon={Banknote} footnote="All paid payments" />
                <KpiCard label="Collected this month" value={summary.this_month} format={formatPrice} icon={TrendingUp} footnote="Since the 1st" />
                <KpiCard label="Paid payments" value={summary.paid} icon={CheckCircle2} footnote="Confirmed by SSLCommerz" href={listUrl(filters, { status: 'paid' })} />
                <KpiCard
                    label="Failed or cancelled"
                    value={summary.failed}
                    icon={CircleAlert}
                    footnote="The customer may need help paying"
                    href={listUrl(filters, { status: 'failed' })}
                />
            </div>

            <section className="rounded-2xl border border-gray-200/80 bg-white shadow-xs">
                <div className="flex flex-col gap-3 border-b border-gray-100 px-5 pt-2 sm:px-6 2xl:flex-row 2xl:items-end 2xl:justify-between">
                    <FilterTabs tabs={tabs} active={filters.status} label="Filter payments" />
                    <div className="flex flex-col gap-2 pb-3 sm:flex-row sm:items-center md:pb-2.5">
                        <TypeFilter filters={filters} />
                        <ListSearch
                            url="/admin/payments"
                            filters={filters}
                            defaults={DEFAULTS}
                            only={['payments', 'filters']}
                            label="Search payments"
                            placeholder="Search name, phone, reference, transaction..."
                        />
                    </div>
                </div>

                {payments.data.length === 0 ? (
                    <div className="flex flex-col items-center px-6 py-16 text-center">
                        <span className="grid size-14 place-items-center rounded-full bg-brand-50 text-brand-600">
                            <Wallet className="size-7" />
                        </span>
                        <h3 className="mt-4 font-semibold text-ink">No payments here</h3>
                        <p className="mt-1 max-w-sm text-sm text-gray-500">
                            When a traveler pays for a booking or visa application online, it appears here.
                        </p>
                    </div>
                ) : (
                    <ul className="divide-y divide-gray-100">
                        {payments.data.map((payment) => (
                            <PaymentRow key={payment.id} payment={payment} />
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

Payments.layout = (page) => <AdminLayout>{page}</AdminLayout>;
