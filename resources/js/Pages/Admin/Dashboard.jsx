import { Head, Link, usePage } from '@inertiajs/react';
import {
    Banknote,
    CalendarCheck,
    ChevronRight,
    CircleAlert,
    FileCheck2,
    House,
    Inbox,
    Newspaper,
    Package,
    PenLine,
    Stamp,
    Users,
    Wallet,
} from 'lucide-react';
import KpiCard from '@/Components/Admin/KpiCard';
import RangeFilter from '@/Components/Admin/RangeFilter';
import CountryFlag from '@/Components/Charts/CountryFlag';
import DonutChart from '@/Components/Charts/DonutChart';
import RankedBars from '@/Components/Charts/RankedBars';
import TrendCard from '@/Components/Charts/TrendCard';
import { formatTaka, formatTakaCompact, lineSeries } from '@/Components/Charts/palette';
import PageTitle from '@/Components/Panel/PageTitle';
import PanelCard from '@/Components/Panel/PanelCard';
import AdminLayout from '@/Layouts/AdminLayout';
import { cn, formatPrice } from '@/Utils/format';

const dateFormat = new Intl.DateTimeFormat('en-GB', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });

const revenueSeries = [{ key: 'revenue', label: 'Collected', color: lineSeries[0] }];
const requestSeries = [
    { key: 'bookings', label: 'Tour bookings', color: lineSeries[0] },
    { key: 'visas', label: 'Visa applications', color: lineSeries[1] },
];

function greeting() {
    const hour = new Date().getHours();

    if (hour < 12) {
        return 'Good morning';
    }

    return hour < 17 ? 'Good afternoon' : 'Good evening';
}

/** Something waiting for the team; quiet (grey) when there is nothing to do. */
function AttentionLink({ href, icon: Icon, count, label, urgent = false }) {
    const active = count > 0;

    return (
        <Link
            href={href}
            className={cn(
                'group flex items-center gap-3 rounded-xl border px-4 py-3 transition-colors',
                active ? 'border-gray-200 bg-white hover:border-brand-200 hover:bg-brand-50/40' : 'border-gray-100 bg-gray-50/60 hover:bg-gray-50',
            )}
        >
            <span
                className={cn(
                    'grid size-9 shrink-0 place-items-center rounded-lg',
                    active ? (urgent ? 'bg-red-50 text-red-600' : 'bg-brand-50 text-brand-700') : 'bg-white text-gray-400 ring-1 ring-gray-200/70',
                )}
            >
                <Icon className="size-[18px]" />
            </span>
            <span className="min-w-0 flex-1">
                <span className={cn('block font-display text-xl leading-none font-bold tabular-nums', active ? 'text-ink' : 'text-gray-400')}>
                    {count}
                </span>
                <span className="mt-1 block truncate text-xs text-gray-500">{label}</span>
            </span>
            <ChevronRight className="size-4 shrink-0 text-gray-300 group-hover:text-gray-500" />
        </Link>
    );
}

function QuickAction({ href, icon: Icon, label }) {
    return (
        <Link
            href={href}
            className="inline-flex items-center gap-1.5 rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-semibold text-gray-700 shadow-xs transition-colors hover:border-brand-200 hover:text-brand-700"
        >
            <Icon className="size-3.5" /> {label}
        </Link>
    );
}

function Skeleton({ className }) {
    return <div className={cn('animate-pulse rounded-2xl bg-gray-100', className)} />;
}

export default function Dashboard({
    stats,
    attention,
    activity,
    paymentMethods,
    bookingStatuses,
    topPackages,
    topCountries,
    recentPayments,
    filters,
    ranges,
}) {
    const { user } = usePage().props.auth;
    const range = filters.range;
    const period = `last ${range} days`;

    return (
        <>
            <Head title="Admin Dashboard" />

            <PageTitle
                eyebrow={dateFormat.format(new Date())}
                title={`${greeting()}, ${user.name.split(' ')[0]}`}
                description="Everything below links to where you can act on it."
                actions={
                    <RangeFilter
                        value={range}
                        options={ranges}
                        only={['stats', 'activity', 'paymentMethods', 'bookingStatuses', 'topPackages', 'topCountries', 'filters']}
                    />
                }
            />

            <div className="grid gap-4 sm:grid-cols-2 lg:gap-5 xl:grid-cols-4">
                <KpiCard
                    label="Money collected"
                    value={stats.revenue.current}
                    format={formatPrice}
                    icon={Banknote}
                    trend={stats.revenue}
                    footnote={`${period} · ${formatTaka(stats.revenue.total)} in total`}
                    href="/admin/payments"
                />
                <KpiCard
                    label="Tour bookings"
                    value={stats.bookings.current}
                    icon={CalendarCheck}
                    trend={stats.bookings}
                    footnote={`${period} · ${stats.bookings.total} in total`}
                    href="/admin/bookings"
                />
                <KpiCard
                    label="Visa applications"
                    value={stats.visaApplications.current}
                    icon={FileCheck2}
                    trend={stats.visaApplications}
                    footnote={`${period} · ${stats.visaApplications.total} in total`}
                    href="/admin/visa-applications"
                />
                <KpiCard
                    label="Website visitors"
                    value={stats.visitors.current}
                    icon={Users}
                    trend={stats.visitors}
                    footnote={`${period} · ${stats.travelers.current} new accounts`}
                    href="/admin/visitors"
                />
            </div>
            <p className="mt-2.5 text-[11px] text-gray-400">
                Percentages compare the last {range} days with the {range} days before. Click any card to open it.
            </p>

            <div className="mt-5 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                <AttentionLink href="/admin/bookings?status=pending" icon={CalendarCheck} count={attention.pendingBookings} label="Bookings to confirm" />
                <AttentionLink href="/admin/visa-applications?status=pending" icon={Stamp} count={attention.pendingVisaApplications} label="New visa applications" />
                <AttentionLink href="/admin/contacts?status=unread" icon={Inbox} count={attention.unreadMessages} label="Unread messages" />
                <AttentionLink href="/admin/payments?status=failed" icon={CircleAlert} count={attention.failedPayments} label="Failed payments, last 7 days" urgent />
            </div>

            <div className="mt-5 grid gap-4 lg:gap-5 xl:grid-cols-3">
                {activity ? (
                    <TrendCard
                        title="Money collected"
                        description={`Paid online per day, ${period}`}
                        data={activity}
                        series={revenueSeries}
                        formatValue={formatTaka}
                        formatTick={formatTakaCompact}
                        className="xl:col-span-2"
                    />
                ) : (
                    <Skeleton className="h-[400px] xl:col-span-2" />
                )}
                <PanelCard
                    title="How customers paid"
                    description={`Money collected by method, ${period}`}
                    action={
                        <Link href="/admin/payments" className="text-xs font-semibold text-brand-700 hover:underline">
                            All payments
                        </Link>
                    }
                >
                    {paymentMethods?.length ? (
                        <DonutChart label="Money collected by payment method" items={paymentMethods} formatValue={formatTaka} centerLabel="Collected" />
                    ) : (
                        <p className="py-10 text-center text-sm text-gray-500">No online payments in this period.</p>
                    )}
                </PanelCard>
            </div>

            <div className="mt-4 grid gap-4 lg:mt-5 lg:gap-5 xl:grid-cols-3">
                {activity ? (
                    <TrendCard
                        title="Requests"
                        description={`Tour bookings and visa applications per day, ${period}`}
                        data={activity}
                        series={requestSeries}
                        className="xl:col-span-2"
                    />
                ) : (
                    <Skeleton className="h-[400px] xl:col-span-2" />
                )}
                <PanelCard title="Booking status" description={`Bookings received, ${period}`}>
                    {bookingStatuses?.some((status) => status.count > 0) ? (
                        <DonutChart
                            label="Bookings by status"
                            centerLabel="Bookings"
                            items={bookingStatuses.map((status) => ({ ...status, href: `/admin/bookings?status=${status.key}` }))}
                        />
                    ) : (
                        <p className="py-10 text-center text-sm text-gray-500">No bookings in this period.</p>
                    )}
                </PanelCard>
            </div>

            <div className="mt-4 grid gap-4 lg:mt-5 lg:gap-5 xl:grid-cols-3">
                <PanelCard
                    title="Most booked tours"
                    description={period}
                    action={
                        <Link href="/admin/packages" className="text-xs font-semibold text-brand-700 hover:underline">
                            Packages
                        </Link>
                    }
                >
                    <RankedBars
                        empty="No bookings in this period."
                        items={(topPackages ?? []).map((item) => ({
                            key: item.title,
                            label: item.title,
                            count: item.count,
                            href: `/admin/bookings?search=${encodeURIComponent(item.title)}`,
                        }))}
                    />
                </PanelCard>
                <PanelCard
                    title="Visitors by country"
                    description={period}
                    action={
                        <Link href="/admin/visitors" className="text-xs font-semibold text-brand-700 hover:underline">
                            Visitors
                        </Link>
                    }
                >
                    <RankedBars
                        empty="No visitors counted yet."
                        items={(topCountries ?? []).map((country) => ({
                            key: country.code ?? 'unknown',
                            label: country.name,
                            count: country.count,
                            icon: <CountryFlag code={country.code} name={country.name} />,
                            href: country.code ? `/admin/visitors?country=${country.code}` : '/admin/visitors',
                        }))}
                    />
                </PanelCard>
                <PanelCard
                    title="Latest payments"
                    action={
                        <Link href="/admin/payments" className="text-xs font-semibold text-brand-700 hover:underline">
                            View all
                        </Link>
                    }
                    bodyClassName="px-2 pb-3 pt-3 sm:px-3"
                >
                    {recentPayments.length === 0 ? (
                        <p className="py-8 text-center text-sm text-gray-500">No payments yet.</p>
                    ) : (
                        <ul>
                            {recentPayments.map((payment) => (
                                <li key={payment.id}>
                                    <Link
                                        href={`/admin/payments/${payment.id}`}
                                        className="flex items-center justify-between gap-3 rounded-lg px-3 py-2.5 hover:bg-gray-50"
                                    >
                                        <span className="min-w-0">
                                            <span className="block truncate text-sm font-medium text-ink">{payment.payer?.name ?? '—'}</span>
                                            <span className="block truncate text-xs text-gray-500">
                                                {payment.for?.title}
                                                {payment.method && ` · ${payment.method}`}
                                            </span>
                                        </span>
                                        <span className="shrink-0 text-right">
                                            <span className="block text-sm font-semibold text-ink tabular-nums">{formatPrice(payment.amount)}</span>
                                            <span className="block text-[11px] text-gray-400">{payment.ago}</span>
                                        </span>
                                    </Link>
                                </li>
                            ))}
                        </ul>
                    )}
                </PanelCard>
            </div>

            <div className="mt-5 flex flex-wrap items-center gap-2">
                <span className="mr-1 text-xs font-medium text-gray-500">Quick actions</span>
                <QuickAction href="/admin/packages/create" icon={Package} label="Add tour package" />
                <QuickAction href="/admin/visas/create" icon={Stamp} label="Add visa" />
                <QuickAction href="/admin/posts/create" icon={PenLine} label="Write blog post" />
                <QuickAction href="/admin/settings/home" icon={House} label="Edit home page" />
                <QuickAction href="/admin/subscribers" icon={Newspaper} label="Subscribers" />
                <QuickAction href="/admin/settings/payment" icon={Wallet} label="Payment gateway" />
            </div>
        </>
    );
}

Dashboard.layout = (page) => <AdminLayout>{page}</AdminLayout>;
