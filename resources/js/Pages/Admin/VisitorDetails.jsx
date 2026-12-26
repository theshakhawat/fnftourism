import { Head, Link } from '@inertiajs/react';
import { ArrowLeft, Clock, ExternalLink, Globe, Monitor, Network, Smartphone, Tablet, UserRound } from 'lucide-react';
import CountryFlag from '@/Components/Charts/CountryFlag';
import PanelCard from '@/Components/Panel/PanelCard';
import AdminLayout from '@/Layouts/AdminLayout';

const deviceIcons = { mobile: Smartphone, desktop: Monitor, tablet: Tablet };

function Fact({ label, children }) {
    return (
        <div className="min-w-0">
            <dt className="text-xs text-gray-500">{label}</dt>
            <dd className="mt-0.5 text-sm font-medium break-words text-ink">{children || '—'}</dd>
        </div>
    );
}

export default function VisitorDetails({ visitor, history }) {
    const DeviceIcon = deviceIcons[visitor.device] ?? Monitor;
    const place = [visitor.city, visitor.region, visitor.country].filter(Boolean).join(', ');

    return (
        <>
            <Head title={`Visitor ${visitor.ip}`} />

            <Link href="/admin/visitors" className="mb-4 inline-flex items-center gap-1.5 text-sm font-medium text-gray-500 hover:text-ink">
                <ArrowLeft className="size-4" /> All visitors
            </Link>

            <div className="grid gap-5 lg:grid-cols-[minmax(0,1fr)_380px]">
                <PanelCard>
                    <div className="flex flex-wrap items-center gap-4">
                        <span className="grid size-14 place-items-center rounded-2xl bg-brand-50 text-brand-600">
                            <DeviceIcon className="size-7" />
                        </span>
                        <div className="min-w-0">
                            <h1 className="flex flex-wrap items-center gap-2 font-display text-xl font-bold text-ink">
                                <CountryFlag code={visitor.country_code} name={visitor.country} className="h-4 w-6" />
                                {place || 'Location not known yet'}
                            </h1>
                            <p className="mt-0.5 font-mono text-sm text-gray-500">{visitor.ip}</p>
                        </div>
                        {visitor.is_online && (
                            <span className="ml-auto inline-flex items-center gap-1.5 rounded-full bg-brand-50 px-3 py-1 text-xs font-semibold text-brand-700">
                                <span className="size-2 rounded-full bg-brand-500" /> Online now
                            </span>
                        )}
                    </div>

                    <dl className="mt-6 grid gap-5 border-t border-gray-100 pt-6 sm:grid-cols-2 xl:grid-cols-3">
                        <Fact label="Internet provider (ISP)">
                            <span className="inline-flex items-center gap-1.5">
                                <Network className="size-4 text-gray-400" /> {visitor.isp ?? '—'}
                            </span>
                        </Fact>
                        <Fact label="Device">
                            <span className="capitalize">{visitor.device}</span>
                            {visitor.os && ` · ${visitor.os}`}
                            {visitor.browser && ` · ${visitor.browser}`}
                        </Fact>
                        <Fact label="Came from">
                            {visitor.referrer ? (
                                <a
                                    href={visitor.referrer}
                                    target="_blank"
                                    rel="noopener noreferrer nofollow"
                                    className="inline-flex items-center gap-1 text-brand-700 hover:underline"
                                >
                                    {visitor.source} <ExternalLink className="size-3.5" />
                                </a>
                            ) : (
                                'Direct (typed the address or a bookmark)'
                            )}
                        </Fact>
                        <Fact label="First page">
                            <span className="font-mono text-xs">{visitor.landing_page}</span>
                        </Fact>
                        <Fact label="Last page">
                            <span className="font-mono text-xs">{visitor.last_page}</span>
                        </Fact>
                        <Fact label="Pages opened">{visitor.page_views.toLocaleString()}</Fact>
                        <Fact label="First visit">{visitor.first_seen}</Fact>
                        <Fact label="Last seen">
                            {visitor.last_seen_at} <span className="text-gray-400">({visitor.last_seen})</span>
                        </Fact>
                        <Fact label="Account">
                            {visitor.user ? (
                                <Link href={`/admin/travelers/${visitor.user.id}`} className="inline-flex items-center gap-1.5 text-brand-700 hover:underline">
                                    <UserRound className="size-4" /> {visitor.user.name}
                                </Link>
                            ) : (
                                'Guest'
                            )}
                        </Fact>
                    </dl>

                    <div className="mt-6 rounded-xl bg-gray-50 p-4">
                        <p className="flex items-center gap-1.5 text-xs font-medium text-gray-500">
                            <Globe className="size-3.5" /> Browser (user agent)
                        </p>
                        <p className="mt-1 font-mono text-xs break-all text-gray-600">{visitor.user_agent || '—'}</p>
                    </div>
                </PanelCard>

                <PanelCard title="Pages visited" description={`Latest ${history.length} of ${visitor.page_views.toLocaleString()}`} bodyClassName="px-0 pb-2 sm:px-0">
                    <ol className="max-h-[560px] divide-y divide-gray-100 overflow-y-auto">
                        {history.map((view) => (
                            <li key={view.id} className="flex items-start justify-between gap-3 px-5 py-2.5 sm:px-6">
                                <a
                                    href={view.path}
                                    target="_blank"
                                    rel="noreferrer"
                                    className="min-w-0 truncate font-mono text-xs text-ink hover:text-brand-700"
                                    title={view.path}
                                >
                                    {view.path}
                                </a>
                                <span className="inline-flex shrink-0 items-center gap-1 text-xs text-gray-400" title={view.time}>
                                    <Clock className="size-3" /> {view.ago}
                                </span>
                            </li>
                        ))}
                    </ol>
                </PanelCard>
            </div>
        </>
    );
}

VisitorDetails.layout = (page) => <AdminLayout>{page}</AdminLayout>;
