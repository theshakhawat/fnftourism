import { Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';
import { ChevronRight, Eye, Monitor, Radio, Smartphone, Tablet, Trash2, UserRound, Users, X } from 'lucide-react';
import KpiCard from '@/Components/Admin/KpiCard';
import RangeFilter from '@/Components/Admin/RangeFilter';
import ColumnChart from '@/Components/Charts/ColumnChart';
import CountryFlag from '@/Components/Charts/CountryFlag';
import DonutChart from '@/Components/Charts/DonutChart';
import RankedBars from '@/Components/Charts/RankedBars';
import TrendCard from '@/Components/Charts/TrendCard';
import { lineSeries } from '@/Components/Charts/palette';
import ConfirmModal from '@/Components/Panel/ConfirmModal';
import FilterTabs from '@/Components/Panel/FilterTabs';
import ListSearch, { cleanQuery } from '@/Components/Panel/ListSearch';
import PageTitle from '@/Components/Panel/PageTitle';
import PanelCard from '@/Components/Panel/PanelCard';
import Pagination from '@/Components/Panel/Pagination';
import AdminLayout from '@/Layouts/AdminLayout';
import { cn } from '@/Utils/format';

const LIST_PROPS = ['visitors', 'filters'];
const DEFAULTS = { device: '', country: '', search: '', range: 30 };

const deviceIcons = { mobile: Smartphone, desktop: Monitor, tablet: Tablet };

const dailySeries = [
    { key: 'visitors', label: 'Visitors', color: lineSeries[0] },
    { key: 'views', label: 'Page views', color: lineSeries[1] },
];

function listUrl(filters, changes) {
    return `/admin/visitors?${new URLSearchParams(cleanQuery(filters, changes, DEFAULTS))}`;
}

function Skeleton({ className }) {
    return <div className={cn('animate-pulse rounded-2xl bg-gray-100', className)} />;
}

function Place({ visitor }) {
    if (!visitor.country) {
        return <span className="text-gray-400">Locating…</span>;
    }

    return (
        <span className="flex min-w-0 items-center gap-2">
            <CountryFlag code={visitor.country_code} name={visitor.country} />
            <span className="min-w-0 truncate">
                <span className="text-ink">{visitor.country}</span>
                {visitor.city && <span className="text-gray-400"> · {visitor.city}</span>}
            </span>
        </span>
    );
}

function VisitorRow({ visitor }) {
    const DeviceIcon = deviceIcons[visitor.device] ?? Monitor;

    return (
        <tr className="group relative transition-colors hover:bg-gray-50">
            <td className="py-3 pr-3 pl-5 sm:pl-6">
                <Link href={`/admin/visitors/${visitor.id}`} className="absolute inset-0" aria-label={`Open visitor ${visitor.ip}`} />
                <div className="max-w-56 text-sm">
                    <Place visitor={visitor} />
                    <p className="mt-0.5 truncate font-mono text-xs text-gray-400">{visitor.ip}</p>
                </div>
            </td>
            <td className="px-3 py-3 text-sm text-gray-600">
                <p className="max-w-44 truncate" title={visitor.isp ?? ''}>{visitor.isp ?? '—'}</p>
            </td>
            <td className="px-3 py-3 text-sm text-gray-600">
                <span className="flex items-center gap-1.5">
                    <DeviceIcon className="size-4 shrink-0 text-gray-400" />
                    <span className="truncate">
                        {[visitor.os, visitor.browser].filter(Boolean).join(' · ') || visitor.device}
                    </span>
                </span>
            </td>
            <td className="px-3 py-3 text-sm text-gray-600">{visitor.source}</td>
            <td className="px-3 py-3 text-sm">
                <p className="max-w-48 truncate font-mono text-xs text-gray-600" title={visitor.last_page}>
                    {visitor.last_page}
                </p>
            </td>
            <td className="px-3 py-3 text-right text-sm font-semibold text-ink tabular-nums">{visitor.page_views}</td>
            <td className="py-3 pr-5 pl-3 text-right text-xs whitespace-nowrap text-gray-500 sm:pr-6" title={visitor.last_seen_at}>
                <span className="inline-flex items-center gap-1.5">
                    {visitor.is_online && (
                        <span className="size-2 rounded-full bg-brand-500 ring-2 ring-brand-100" aria-label="Online now" />
                    )}
                    {visitor.last_seen}
                    <ChevronRight className="size-4 text-gray-300 group-hover:text-gray-500" />
                </span>
            </td>
        </tr>
    );
}

export default function Visitors({ summary, daily, monthly, devices, countries, sources, pages, visitors, filters, ranges }) {
    const [confirmClear, setConfirmClear] = useState(false);
    const [clearing, setClearing] = useState(false);

    const clearLog = () => {
        router.delete('/admin/visitors', {
            onStart: () => setClearing(true),
            onSuccess: () => setConfirmClear(false),
            onFinish: () => setClearing(false),
        });
    };

    const tabs = [
        { value: '', label: 'All devices' },
        { value: 'mobile', label: 'Mobile' },
        { value: 'desktop', label: 'Desktop' },
        { value: 'tablet', label: 'Tablet' },
    ].map((tab) => ({
        ...tab,
        count: tab.value === '' ? devices?.reduce((sum, d) => sum + d.count, 0) ?? '…' : devices?.find((d) => d.key === tab.value)?.count ?? '…',
        href: listUrl(filters, { device: tab.value, page: undefined }),
    }));
    const activeCountry = filters.country ? countries?.find((c) => c.code === filters.country) : null;

    return (
        <>
            <Head title="Visitors" />

            <PageTitle
                title="Visitors"
                description="People who opened the website: where they are, the device and internet provider they used, and the pages they saw."
                actions={
                    <>
                        <RangeFilter
                            value={filters.range}
                            options={ranges}
                            url="/admin/visitors"
                            only={['daily', 'devices', 'countries', 'sources', 'pages', 'filters']}
                            params={cleanQuery(filters, { range: undefined }, DEFAULTS)}
                        />
                        {summary?.total > 0 && (
                            <button
                                type="button"
                                onClick={() => setConfirmClear(true)}
                                className="inline-flex items-center gap-2 rounded-xl border border-red-200 bg-white px-4 py-2 text-sm font-semibold text-red-600 transition-colors hover:bg-red-50"
                            >
                                <Trash2 className="size-4" /> Clear log
                            </button>
                        )}
                    </>
                }
            />

            {summary ? (
                <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    <KpiCard label="Online now" value={summary.online} icon={Radio} footnote="Seen in the last 5 minutes" />
                    <KpiCard label="Visitors today" value={summary.today} icon={UserRound} footnote="Different people today" />
                    <KpiCard
                        label="Visitors this month"
                        value={summary.month}
                        icon={Users}
                        trend={{ current: summary.month, previous: summary.previous_month }}
                        footnote="vs. same days last month"
                    />
                    <KpiCard label="Page views this month" value={summary.month_views} icon={Eye} footnote={`${summary.total.toLocaleString()} visitors in total`} />
                </div>
            ) : (
                <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    {[0, 1, 2, 3].map((i) => <Skeleton key={i} className="h-36" />)}
                </div>
            )}

            <div className="mt-5 grid gap-5 xl:grid-cols-3">
                {daily ? (
                    <TrendCard
                        title="Visitors per day"
                        description={`Different visitors and the pages they opened, last ${filters.range} days`}
                        data={daily}
                        series={dailySeries}
                        className="xl:col-span-2"
                    />
                ) : (
                    <Skeleton className="h-[400px] xl:col-span-2" />
                )}
                <PanelCard title="Devices" description={`Visitors in the last ${filters.range} days`}>
                    {devices ? (
                        <DonutChart
                            label="Visitors by device"
                            centerLabel="Visitors"
                            items={devices.map((device) => ({ ...device, href: listUrl(filters, { device: device.key, page: undefined }) }))}
                        />
                    ) : (
                        <Skeleton className="h-40" />
                    )}
                </PanelCard>
            </div>

            <div className="mt-5 grid gap-5 xl:grid-cols-3">
                <PanelCard title="Visitors per month" description="Last 12 months" className="xl:col-span-2">
                    {monthly ? (
                        <ColumnChart
                            label="Different visitors in each of the last 12 months"
                            unit="visitors"
                            data={monthly.map((month) => ({ key: month.month, label: month.label, title: month.full_label, value: month.visitors }))}
                        />
                    ) : (
                        <Skeleton className="h-52" />
                    )}
                </PanelCard>
                <PanelCard title="Where they came from" description="First visit in the period">
                    {sources ? (
                        sources.length ? (
                            <DonutChart label="New visitors by source" centerLabel="New visitors" items={sources} />
                        ) : (
                            <p className="py-6 text-center text-sm text-gray-500">No visitors yet.</p>
                        )
                    ) : (
                        <Skeleton className="h-40" />
                    )}
                </PanelCard>
            </div>

            <div className="mt-5 grid gap-5 lg:grid-cols-2">
                <PanelCard title="Top countries" description="Click a country to list its visitors">
                    {countries ? (
                        <RankedBars
                            empty="No visitors yet."
                            items={countries.map((country) => ({
                                key: country.code ?? 'unknown',
                                label: country.name,
                                count: country.count,
                                icon: <CountryFlag code={country.code} name={country.name} />,
                                href: country.code ? listUrl(filters, { country: country.code, page: undefined }) : undefined,
                            }))}
                        />
                    ) : (
                        <Skeleton className="h-48" />
                    )}
                </PanelCard>
                <PanelCard title="Most viewed pages" description={`Page views, last ${filters.range} days`}>
                    {pages ? (
                        <RankedBars
                            empty="No page views yet."
                            items={pages.map((page) => ({
                                key: page.path,
                                label: <span className="font-mono text-xs">{page.path}</span>,
                                count: page.count,
                            }))}
                        />
                    ) : (
                        <Skeleton className="h-48" />
                    )}
                </PanelCard>
            </div>

            <section className="mt-5 rounded-2xl border border-gray-200/80 bg-white shadow-xs">
                <div className="flex flex-col gap-3 border-b border-gray-100 px-5 pt-2 sm:px-6 md:flex-row md:items-end md:justify-between">
                    <FilterTabs tabs={tabs} active={filters.device} label="Filter visitors by device" />
                    <div className="flex flex-wrap items-center gap-2 pb-3 md:pb-2.5">
                        {filters.country && (
                            <Link
                                href={listUrl(filters, { country: '', page: undefined })}
                                preserveScroll
                                className="inline-flex items-center gap-1.5 rounded-full bg-brand-50 px-3 py-1.5 text-xs font-semibold text-brand-700 hover:bg-brand-100"
                            >
                                <CountryFlag code={filters.country} name={activeCountry?.name} />
                                {activeCountry?.name ?? filters.country}
                                <X className="size-3.5" aria-label="Remove country filter" />
                            </Link>
                        )}
                        <ListSearch
                            url="/admin/visitors"
                            filters={filters}
                            only={LIST_PROPS}
                            defaults={DEFAULTS}
                            label="Search visitors"
                            placeholder="Search IP, city, ISP, page..."
                        />
                    </div>
                </div>

                {visitors.data.length === 0 ? (
                    <div className="flex flex-col items-center px-6 py-16 text-center">
                        <span className="grid size-14 place-items-center rounded-full bg-brand-50 text-brand-600">
                            <Users className="size-7" />
                        </span>
                        <h3 className="mt-4 font-semibold text-ink">No visitors found</h3>
                        <p className="mt-1 max-w-sm text-sm text-gray-500">
                            Visits are counted from now on. Admins, bots and the panels are not counted.
                        </p>
                    </div>
                ) : (
                    <div className="overflow-x-auto">
                        <table className="w-full min-w-[960px] text-left">
                            <thead className="border-b border-gray-100 text-xs text-gray-500">
                                <tr>
                                    <th className="py-2.5 pr-3 pl-5 font-medium sm:pl-6">Location · IP</th>
                                    <th className="px-3 py-2.5 font-medium">Internet provider</th>
                                    <th className="px-3 py-2.5 font-medium">Device</th>
                                    <th className="px-3 py-2.5 font-medium">Came from</th>
                                    <th className="px-3 py-2.5 font-medium">Last page</th>
                                    <th className="px-3 py-2.5 text-right font-medium">Pages</th>
                                    <th className="py-2.5 pr-5 pl-3 text-right font-medium sm:pr-6">Last seen</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-gray-100">
                                {visitors.data.map((visitor) => (
                                    <VisitorRow key={visitor.id} visitor={visitor} />
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}

                {visitors.total > 0 && (
                    <div className="border-t border-gray-100 px-5 py-4 sm:px-6">
                        <Pagination paginator={visitors} label="visitors" />
                    </div>
                )}
            </section>

            <ConfirmModal
                open={confirmClear}
                onClose={() => setConfirmClear(false)}
                onConfirm={clearLog}
                processing={clearing}
                title="Clear the visitor log?"
                confirmLabel="Clear log"
                processingLabel="Clearing..."
            >
                All <span className="font-semibold text-ink">{summary?.total.toLocaleString()}</span> visitors and the pages they opened will be
                removed permanently, including any hidden by the current filters. The charts and totals start again from zero. Bookings, messages
                and accounts are not affected.
            </ConfirmModal>
        </>
    );
}

Visitors.layout = (page) => <AdminLayout>{page}</AdminLayout>;
