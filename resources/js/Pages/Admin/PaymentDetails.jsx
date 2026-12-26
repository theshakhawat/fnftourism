import { Head, Link } from '@inertiajs/react';
import { ArrowLeft, ArrowUpRight, CalendarCheck, FileCheck2, Mail, Phone, UserRound } from 'lucide-react';
import InvoiceLink from '@/Components/Payment/InvoiceLink';
import PaymentStatusBadge from '@/Components/Payment/PaymentStatusBadge';
import PanelCard from '@/Components/Panel/PanelCard';
import AdminLayout from '@/Layouts/AdminLayout';
import { formatPrice } from '@/Utils/format';

function Row({ label, children, mono = false }) {
    return (
        <div className="flex flex-wrap items-baseline justify-between gap-x-4 gap-y-0.5 py-2.5">
            <dt className="text-sm text-gray-500">{label}</dt>
            <dd className={mono ? 'font-mono text-xs break-all text-ink' : 'text-sm font-medium text-ink'}>{children || '—'}</dd>
        </div>
    );
}

export default function PaymentDetails({ payment }) {
    const ForIcon = payment.for?.type === 'visa' ? FileCheck2 : CalendarCheck;

    return (
        <>
            <Head title={`Payment ${payment.tran_id}`} />

            <Link href="/admin/payments" className="mb-4 inline-flex items-center gap-1.5 text-sm font-medium text-gray-500 hover:text-ink">
                <ArrowLeft className="size-4" /> All payments
            </Link>

            <div className="grid gap-5 lg:grid-cols-[minmax(0,1fr)_360px]">
                <PanelCard>
                    <div className="flex flex-wrap items-start justify-between gap-4">
                        <div>
                            <p className="text-xs font-medium text-gray-500">Payment</p>
                            <p className="mt-1 font-display text-3xl font-bold text-ink tabular-nums">{formatPrice(payment.amount)}</p>
                            <div className="mt-2 flex flex-wrap items-center gap-2">
                                <PaymentStatusBadge status={payment.status} label={payment.status_label} />
                                {payment.method && <span className="text-sm text-gray-600">with {payment.method}</span>}
                            </div>
                            <InvoiceLink payment={payment} className="mt-3" />
                        </div>
                        {payment.for && (
                            <Link
                                href={payment.for.url}
                                className="inline-flex items-center gap-2 rounded-xl border border-gray-200 px-4 py-3 text-sm transition-colors hover:border-brand-200 hover:bg-brand-50/40"
                            >
                                <ForIcon className="size-5 text-brand-600" />
                                <span>
                                    <span className="block font-semibold text-ink">{payment.for.title}</span>
                                    <span className="font-mono text-xs text-gray-500">
                                        {payment.for.type === 'visa' ? 'Visa application' : 'Booking'} {payment.for.reference}
                                    </span>
                                </span>
                                <ArrowUpRight className="size-4 text-gray-400" />
                            </Link>
                        )}
                    </div>

                    {payment.reason && payment.status !== 'paid' && (
                        <p className="mt-5 rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700">{payment.reason}</p>
                    )}

                    <dl className="mt-6 divide-y divide-gray-100 border-t border-gray-100">
                        <Row label={payment.status === 'paid' ? 'Paid at' : 'Last update'}>{payment.date}</Row>
                        <Row label="Started at">{payment.started_at}</Row>
                        <Row label="Transaction ID" mono>{payment.tran_id}</Row>
                        <Row label="Bank transaction ID" mono>{payment.bank_tran_id}</Row>
                        <Row label="Validation ID" mono>{payment.val_id}</Row>
                        <Row label="Gateway">{payment.gateway === 'sslcommerz' ? 'SSLCommerz' : payment.gateway}</Row>
                        {Object.entries(payment.details).map(([label, value]) => (
                            <Row key={label} label={label}>{value}</Row>
                        ))}
                    </dl>
                </PanelCard>

                <PanelCard title="Paid by">
                    {payment.payer ? (
                        <div className="space-y-3 text-sm">
                            <p className="flex items-center gap-2 font-semibold text-ink">
                                <UserRound className="size-4 text-gray-400" /> {payment.payer.name}
                            </p>
                            {payment.payer.phone && (
                                <a href={`tel:${payment.payer.phone.replace(/[^\d+]/g, '')}`} className="flex items-center gap-2 text-gray-600 hover:text-brand-700">
                                    <Phone className="size-4 text-gray-400" /> {payment.payer.phone}
                                </a>
                            )}
                            {payment.payer.email && (
                                <a href={`mailto:${payment.payer.email}`} className="flex items-center gap-2 break-all text-gray-600 hover:text-brand-700">
                                    <Mail className="size-4 shrink-0 text-gray-400" /> {payment.payer.email}
                                </a>
                            )}
                            {payment.account && (
                                <Link href={payment.account.url} className="inline-flex items-center gap-1 pt-2 font-semibold text-brand-700 hover:underline">
                                    Open traveler account <ArrowUpRight className="size-4" />
                                </Link>
                            )}
                        </div>
                    ) : (
                        <p className="text-sm text-gray-500">The booking or application was deleted.</p>
                    )}
                </PanelCard>
            </div>
        </>
    );
}

PaymentDetails.layout = (page) => <AdminLayout>{page}</AdminLayout>;
