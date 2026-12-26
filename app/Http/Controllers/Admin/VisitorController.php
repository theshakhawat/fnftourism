<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\VisitorFilterRequest;
use App\Models\PageView;
use App\Models\Visitor;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

class VisitorController extends Controller
{
    /**
     * Visitor statistics and the list of visitors.
     */
    public function index(VisitorFilterRequest $request): Response
    {
        $range = $request->range();
        $filters = $request->filters();
        $start = today()->subDays($range - 1);

        $visitors = Visitor::query()
            ->when($filters['device'] !== '', fn (Builder $query) => $query->where('device', $filters['device']))
            ->when($filters['country'] !== '', fn (Builder $query) => $query->where('country_code', $filters['country']))
            ->when($filters['search'] !== '', function (Builder $query) use ($filters) {
                $search = $filters['search'];

                $query->where(function (Builder $query) use ($search) {
                    foreach (['ip', 'country', 'city', 'isp', 'last_page', 'landing_page', 'browser', 'os', 'referrer'] as $column) {
                        $query->orWhere($column, 'like', "%{$search}%");
                    }
                });
            })
            ->latest('last_seen_at')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (Visitor $visitor) => self::present($visitor));

        return Inertia::render('Admin/Visitors', [
            'summary' => fn () => $this->summary(),
            'daily' => fn () => $this->daily($start, $range),
            'monthly' => fn () => $this->monthly(),
            'devices' => fn () => $this->devices($start),
            'countries' => fn () => $this->countries($start),
            'sources' => fn () => $this->sources($start),
            'pages' => fn () => $this->topPages($start),
            'visitors' => $visitors,
            'filters' => ['range' => $range, ...$filters],
            'ranges' => VisitorFilterRequest::RANGES,
        ]);
    }

    /**
     * One visitor with every page they opened.
     */
    public function show(Visitor $visitor): Response
    {
        return Inertia::render('Admin/VisitorDetails', [
            'visitor' => [
                ...self::present($visitor->load('user')),
                'region' => $visitor->region,
                'user_agent' => $visitor->user_agent,
                'referrer' => $visitor->referrer,
                'landing_page' => $visitor->landing_page,
                'first_seen' => $visitor->first_seen_at->format('j M Y, g:i A'),
                'user' => $visitor->user ? ['id' => $visitor->user->id, 'name' => $visitor->user->name, 'email' => $visitor->user->email] : null,
            ],
            'history' => $visitor->pageViews()
                ->latest('viewed_at')
                ->latest('id')
                ->take(100)
                ->get()
                ->map(fn (PageView $view) => [
                    'id' => $view->id,
                    'path' => $view->path,
                    'time' => $view->viewed_at->format('j M Y, g:i A'),
                    'ago' => $view->viewed_at->diffForHumans(),
                ])
                ->all(),
        ]);
    }

    /**
     * Delete every visitor. Their page views go with them (cascade), so the statistics start again from zero.
     */
    public function clear(): RedirectResponse
    {
        Visitor::query()->delete();

        Inertia::flash('success', 'Visitor log cleared. New visits are counted from now on.');

        return to_route('admin.visitors.index');
    }

    /**
     * A visitor as listed in the admin panel.
     *
     * @return array<string, mixed>
     */
    public static function present(Visitor $visitor): array
    {
        return [
            'id' => $visitor->id,
            'ip' => $visitor->ip,
            'country_code' => $visitor->country_code,
            'country' => $visitor->country,
            'city' => $visitor->city,
            'isp' => $visitor->isp,
            'device' => $visitor->device,
            'os' => $visitor->os,
            'browser' => $visitor->browser,
            'source' => self::sourceName($visitor->referrer),
            'last_page' => $visitor->last_page,
            'page_views' => $visitor->page_views,
            'is_online' => $visitor->last_seen_at->gte(now()->subMinutes(5)),
            'last_seen' => $visitor->last_seen_at->diffForHumans(),
            'last_seen_at' => $visitor->last_seen_at->format('j M Y, g:i A'),
            'is_registered' => $visitor->user_id !== null,
        ];
    }

    /**
     * Where a visitor came from, as a short name: a search engine, social site or "Direct".
     */
    public static function sourceName(?string $referrer): string
    {
        $host = strtolower((string) parse_url((string) $referrer, PHP_URL_HOST));

        return match (true) {
            $host === '' => 'Direct',
            str_contains($host, 'google.') => 'Google',
            str_contains($host, 'facebook.') || str_contains($host, 'fb.') || $host === 'm.me' => 'Facebook',
            str_contains($host, 'instagram.') => 'Instagram',
            str_contains($host, 'youtube.') => 'YouTube',
            str_contains($host, 'bing.') => 'Bing',
            str_contains($host, 'linkedin.') => 'LinkedIn',
            str_contains($host, 't.co') || str_contains($host, 'twitter.') || str_contains($host, 'x.com') => 'X (Twitter)',
            default => preg_replace('/^www\./', '', $host),
        };
    }

    /**
     * @return array<string, int>
     */
    private function summary(): array
    {
        $monthStart = now()->startOfMonth();
        $previousMonthStart = $monthStart->copy()->subMonth();
        $sameDayLastMonth = now()->subMonth();

        return [
            'online' => Visitor::query()->online()->count(),
            'today' => $this->uniqueVisitors(today(), now()),
            'month' => $this->uniqueVisitors($monthStart, now()),
            // The previous month up to the same day, for a fair comparison.
            'previous_month' => $this->uniqueVisitors($previousMonthStart, $sameDayLastMonth),
            'month_views' => PageView::query()->where('viewed_at', '>=', $monthStart)->count(),
            'total' => Visitor::query()->count(),
        ];
    }

    private function uniqueVisitors(Carbon $from, Carbon $to): int
    {
        return PageView::query()
            ->whereBetween('viewed_at', [$from, $to])
            ->distinct()
            ->count('visitor_id');
    }

    /**
     * Unique visitors and page views per day.
     *
     * @return array<int, array{date: string, label: string, visitors: int, views: int}>
     */
    private function daily(Carbon $start, int $days): array
    {
        $rows = PageView::query()
            ->where('viewed_at', '>=', $start)
            ->toBase()
            ->selectRaw('DATE(viewed_at) as day, count(distinct visitor_id) as visitors, count(*) as views')
            ->groupBy('day')
            ->get()
            ->keyBy('day');

        return collect(range(0, $days - 1))
            ->map(function (int $offset) use ($start, $rows) {
                $day = $start->copy()->addDays($offset);
                $row = $rows[$day->toDateString()] ?? null;

                return [
                    'date' => $day->toDateString(),
                    'label' => $day->format('j M'),
                    'visitors' => (int) ($row->visitors ?? 0),
                    'views' => (int) ($row->views ?? 0),
                ];
            })
            ->all();
    }

    /**
     * Unique visitors in each of the last 12 months, this month last.
     *
     * @return array<int, array{month: string, label: string, visitors: int}>
     */
    private function monthly(): array
    {
        return collect(range(11, 0))
            ->map(function (int $monthsAgo) {
                $start = now()->startOfMonth()->subMonths($monthsAgo);

                return [
                    'month' => $start->format('Y-m'),
                    'label' => $start->format('M'),
                    'full_label' => $start->format('F Y'),
                    'visitors' => $this->uniqueVisitors($start, $start->copy()->endOfMonth()),
                ];
            })
            ->all();
    }

    /**
     * @return array<int, array{key: string, label: string, count: int}>
     */
    private function devices(Carbon $start): array
    {
        $counts = $this->seenSince($start)->toBase()
            ->selectRaw('device, count(*) as aggregate')
            ->groupBy('device')
            ->pluck('aggregate', 'device');

        return collect([Visitor::DEVICE_MOBILE => 'Mobile', Visitor::DEVICE_DESKTOP => 'Desktop', Visitor::DEVICE_TABLET => 'Tablet'])
            ->map(fn (string $label, string $key) => ['key' => $key, 'label' => $label, 'count' => (int) ($counts[$key] ?? 0)])
            ->values()
            ->all();
    }

    /**
     * Countries with the most visitors.
     *
     * @return array<int, array{code: string|null, name: string, count: int}>
     */
    private function countries(Carbon $start): array
    {
        return $this->seenSince($start)->toBase()
            ->selectRaw('country_code, country, count(*) as aggregate')
            ->groupBy('country_code', 'country')
            ->orderByDesc('aggregate')
            ->take(8)
            ->get()
            ->map(fn (object $row) => [
                'code' => $row->country_code,
                'name' => $row->country ?? 'Unknown',
                'count' => (int) $row->aggregate,
            ])
            ->all();
    }

    /**
     * Where new visitors came from: the top five sources, the rest as "Other".
     *
     * @return array<int, array{label: string, count: int}>
     */
    private function sources(Carbon $start): array
    {
        $counts = Visitor::query()
            ->where('first_seen_at', '>=', $start)
            ->pluck('referrer')
            ->countBy(fn (?string $referrer) => self::sourceName($referrer))
            ->sortDesc();

        return $this->withOther($counts, 5);
    }

    /**
     * Most opened pages, without query strings.
     *
     * @return array<int, array{path: string, count: int}>
     */
    private function topPages(Carbon $start): array
    {
        return PageView::query()
            ->where('viewed_at', '>=', $start)
            ->pluck('path')
            ->countBy(fn (string $path) => strtok($path, '?') ?: '/')
            ->sortDesc()
            ->take(6)
            ->map(fn (int $count, string $path) => ['path' => $path, 'count' => $count])
            ->values()
            ->all();
    }

    /**
     * Visitors who opened a page since the start of the range.
     *
     * @return Builder<Visitor>
     */
    private function seenSince(Carbon $start): Builder
    {
        return Visitor::query()->where('last_seen_at', '>=', $start);
    }

    /**
     * The largest `$keep` groups, with the rest folded into "Other".
     *
     * @param  Collection<string, int>  $counts
     * @return array<int, array{label: string, count: int}>
     */
    private function withOther(Collection $counts, int $keep): array
    {
        $top = $counts->take($keep)->map(fn (int $count, string $label) => ['label' => $label, 'count' => $count])->values();
        $rest = $counts->skip($keep)->sum();

        return ($rest > 0 ? $top->push(['label' => 'Other', 'count' => $rest]) : $top)->all();
    }
}
