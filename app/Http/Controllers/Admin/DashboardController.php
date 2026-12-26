<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\DashboardFilterRequest;
use App\Models\Booking;
use App\Models\ContactMessage;
use App\Models\PageView;
use App\Models\Payment;
use App\Models\User;
use App\Models\VisaApplication;
use App\Models\Visitor;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    /**
     * The admin overview: money, requests and visitors for the chosen period,
     * every number linking to the page where it can be acted on.
     */
    public function index(DashboardFilterRequest $request): Response
    {
        $range = $request->range();
        $start = $this->periodStart($range);

        return Inertia::render('Admin/Dashboard', [
            'stats' => fn () => $this->stats($range),
            'attention' => fn () => $this->attention(),
            'activity' => fn () => $this->activity($start, $range),
            'paymentMethods' => fn () => $this->paymentMethods($start),
            'bookingStatuses' => fn () => $this->bookingStatuses($start),
            'topPackages' => fn () => $this->topPackages($start),
            'topCountries' => fn () => $this->topCountries($start),
            'recentPayments' => fn () => Payment::query()
                ->with('payable')
                ->where('status', PaymentStatus::Paid)
                ->latest('paid_at')
                ->take(5)
                ->get()
                ->map(fn (Payment $payment) => PaymentController::present($payment))
                ->all(),
            'filters' => ['range' => $range],
            'ranges' => DashboardFilterRequest::RANGES,
        ]);
    }

    /**
     * Headline numbers for the period, each with the period of the same length before it.
     *
     * @return array<string, array<string, int>>
     */
    private function stats(int $days): array
    {
        $paid = Payment::query()->where('status', PaymentStatus::Paid);
        [$start, $previousStart] = [$this->periodStart($days), $this->periodStart($days)->subDays($days)];

        return [
            'revenue' => [
                'current' => (int) (clone $paid)->where('paid_at', '>=', $start)->sum('amount'),
                'previous' => (int) (clone $paid)->where('paid_at', '>=', $previousStart)->where('paid_at', '<', $start)->sum('amount'),
                'total' => (int) (clone $paid)->sum('amount'),
            ],
            'bookings' => $this->trend(Booking::query(), $days),
            'visaApplications' => $this->trend(VisaApplication::query(), $days),
            'visitors' => [
                'current' => $this->uniqueVisitors($start, now()),
                'previous' => $this->uniqueVisitors($previousStart, $start->copy()->subSecond()),
                'total' => Visitor::query()->count(),
            ],
            'travelers' => $this->trend(User::query()->travelers(), $days),
        ];
    }

    /**
     * Things waiting for the team, whatever the period.
     *
     * @return array<string, int>
     */
    private function attention(): array
    {
        return [
            'pendingBookings' => Booking::query()->pending()->count(),
            'pendingVisaApplications' => VisaApplication::query()->pending()->count(),
            'unreadMessages' => ContactMessage::query()->unread()->count(),
            'failedPayments' => Payment::query()
                ->whereIn('status', [PaymentStatus::Failed, PaymentStatus::Cancelled])
                ->where('created_at', '>=', now()->subDays(7))
                ->count(),
        ];
    }

    /**
     * @param  Builder<covariant \Illuminate\Database\Eloquent\Model>  $query
     * @return array{total: int, current: int, previous: int}
     */
    private function trend(Builder $query, int $days): array
    {
        $periodStart = $this->periodStart($days);
        $previousStart = $periodStart->copy()->subDays($days);

        return [
            'total' => (clone $query)->count(),
            'current' => (clone $query)->where('created_at', '>=', $periodStart)->count(),
            'previous' => (clone $query)
                ->where('created_at', '>=', $previousStart)
                ->where('created_at', '<', $periodStart)
                ->count(),
        ];
    }

    private function uniqueVisitors(Carbon $from, Carbon $to): int
    {
        return PageView::query()->whereBetween('viewed_at', [$from, $to])->distinct()->count('visitor_id');
    }

    /**
     * First moment of a period of `$days` days that ends today.
     */
    private function periodStart(int $days): Carbon
    {
        return today()->subDays($days - 1);
    }

    /**
     * Money collected, bookings and visa applications per day (today included).
     *
     * @return array<int, array{date: string, label: string, revenue: int, bookings: int, visas: int}>
     */
    private function activity(Carbon $start, int $days): array
    {
        $revenue = Payment::query()
            ->where('status', PaymentStatus::Paid)
            ->where('paid_at', '>=', $start)
            ->get(['amount', 'paid_at'])
            ->groupBy(fn (Payment $payment) => $payment->paid_at->toDateString())
            ->map(fn ($payments) => (int) $payments->sum('amount'));
        $bookings = $this->countPerDay(Booking::query(), $start);
        $visas = $this->countPerDay(VisaApplication::query(), $start);

        return collect(range(0, $days - 1))
            ->map(function (int $offset) use ($start, $revenue, $bookings, $visas) {
                $day = $start->copy()->addDays($offset);
                $key = $day->toDateString();

                return [
                    'date' => $key,
                    'label' => $day->format('j M'),
                    'revenue' => $revenue[$key] ?? 0,
                    'bookings' => $bookings[$key] ?? 0,
                    'visas' => $visas[$key] ?? 0,
                ];
            })
            ->all();
    }

    /**
     * @param  Builder<covariant \Illuminate\Database\Eloquent\Model>  $query
     * @return array<string, int>
     */
    private function countPerDay(Builder $query, Carbon $start): array
    {
        return $query
            ->where('created_at', '>=', $start)
            ->pluck('created_at')
            ->countBy(fn (Carbon $createdAt) => $createdAt->toDateString())
            ->all();
    }

    /**
     * Money collected in the period by payment method: the top four, the rest as "Other".
     *
     * @return array<int, array{label: string, count: int}>
     */
    private function paymentMethods(Carbon $start): array
    {
        $amounts = Payment::query()
            ->where('status', PaymentStatus::Paid)
            ->where('paid_at', '>=', $start)
            ->get(['amount', 'card_type'])
            ->groupBy(fn (Payment $payment) => $payment->methodName() ?? 'Other')
            ->map(fn ($payments) => (int) $payments->sum('amount'))
            ->sortDesc();

        $top = $amounts->except('Other')->take(4);
        $rest = $amounts->sum() - $top->sum();

        return $top->map(fn (int $amount, string $label) => ['label' => $label, 'count' => $amount])
            ->values()
            ->when($rest > 0, fn ($items) => $items->push(['label' => 'Other', 'count' => $rest]))
            ->all();
    }

    /**
     * Bookings received in the period by status.
     *
     * @return array<int, array{key: string, label: string, count: int}>
     */
    private function bookingStatuses(Carbon $start): array
    {
        $counts = Booking::query()
            ->where('created_at', '>=', $start)
            ->toBase()
            ->selectRaw('status, count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        return collect(BookingStatus::cases())
            ->map(fn (BookingStatus $status) => [
                'key' => $status->value,
                'label' => $status->label(),
                'count' => (int) ($counts[$status->value] ?? 0),
            ])
            ->all();
    }

    /**
     * Tours booked most in the period.
     *
     * @return array<int, array{title: string, count: int}>
     */
    private function topPackages(Carbon $start): array
    {
        return Booking::query()
            ->where('created_at', '>=', $start)
            ->toBase()
            ->selectRaw('package_title, count(*) as aggregate')
            ->groupBy('package_title')
            ->orderByDesc('aggregate')
            ->take(5)
            ->get()
            ->map(fn (object $row) => ['title' => $row->package_title, 'count' => (int) $row->aggregate])
            ->all();
    }

    /**
     * Countries with the most visitors in the period.
     *
     * @return array<int, array{code: string|null, name: string, count: int}>
     */
    private function topCountries(Carbon $start): array
    {
        return Visitor::query()
            ->where('last_seen_at', '>=', $start)
            ->toBase()
            ->selectRaw('country_code, country, count(*) as aggregate')
            ->groupBy('country_code', 'country')
            ->orderByDesc('aggregate')
            ->take(5)
            ->get()
            ->map(fn (object $row) => ['code' => $row->country_code, 'name' => $row->country ?? 'Unknown', 'count' => (int) $row->aggregate])
            ->all();
    }
}
