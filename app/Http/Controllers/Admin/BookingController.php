<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BookingStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\BookingFilterRequest;
use App\Models\Booking;
use App\Models\BookingNote;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BookingController extends Controller
{
    /**
     * List booking requests, newest first.
     */
    public function index(BookingFilterRequest $request): Response
    {
        $bookings = $this->filtered($request)
            ->paginate(15)
            ->withQueryString()
            ->through(fn (Booking $booking) => [
                'id' => $booking->id,
                'reference' => $booking->reference,
                'name' => $booking->name,
                'email' => $booking->email,
                'package' => $booking->package_title,
                'travel_date' => $booking->travel_date->format('j M Y'),
                'travelers' => $booking->travelerCount(),
                'estimated_total' => $booking->estimated_total,
                'status' => $booking->status->value,
                'status_label' => $booking->status->label(),
                'received' => $booking->created_at->diffForHumans(),
                'received_at' => $booking->created_at->format('j M Y, g:i A'),
            ]);

        $counts = Booking::query()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return Inertia::render('Admin/Bookings', [
            'bookings' => $bookings,
            'filters' => ['status' => $request->status(), 'search' => $request->search()],
            'counts' => [
                'all' => (int) $counts->sum(),
                ...collect(BookingStatus::cases())->mapWithKeys(fn (BookingStatus $case) => [
                    $case->value => (int) ($counts[$case->value] ?? 0),
                ]),
            ],
        ]);
    }

    /**
     * Show one booking request. Opening it marks its notifications as read.
     */
    public function show(Request $request, Booking $booking): Response
    {
        $booking->load(['tourPackage', 'notes.author']);

        $request->user()
            ->unreadNotifications()
            ->where('data->booking_id', $booking->id)
            ->update(['read_at' => now()]);

        return Inertia::render('Admin/BookingDetails', [
            'booking' => [
                'id' => $booking->id,
                'reference' => $booking->reference,
                'status' => $booking->status->value,
                'status_label' => $booking->status->label(),
                'name' => $booking->name,
                'email' => $booking->email,
                'phone' => $booking->phone,
                'note' => $booking->note,
                'package' => $booking->package_title,
                'package_url' => $booking->tourPackage ? route('packages.show', $booking->tourPackage, absolute: false) : null,
                'package_edit_url' => $booking->tourPackage ? route('admin.packages.edit', $booking->tourPackage, absolute: false) : null,
                'travel_date' => $booking->travel_date->format('l, j F Y'),
                'adults' => $booking->adults,
                'children' => $booking->children,
                'infants' => $booking->infants,
                'unit_price' => $booking->unit_price,
                'child_unit_price' => $booking->child_unit_price,
                'estimated_total' => $booking->estimated_total,
                'has_account' => $booking->user_id !== null,
                'ip_address' => $booking->ip_address,
                'received' => $booking->created_at->diffForHumans(),
                'received_at' => $booking->created_at->format('l, j F Y \a\t g:i A'),
            ],
            'notes' => $booking->notes->map(fn (BookingNote $note) => [
                'id' => $note->id,
                'body' => $note->body,
                'author' => $note->author?->name ?? 'Deleted account',
                'written' => $note->created_at->diffForHumans(),
                'written_at' => $note->created_at->format('j M Y, g:i A'),
            ])->all(),
            'statuses' => BookingStatus::options(),
        ]);
    }

    /**
     * Mark a booking contacted, confirm or cancel it, or set it back to pending.
     */
    public function update(Request $request, Booking $booking): RedirectResponse
    {
        $status = BookingStatus::from(
            $request->validate(['status' => ['required', Rule::enum(BookingStatus::class)]])['status']
        );

        $booking->changeStatus($status);

        Inertia::flash('success', "Booking {$booking->reference} is now {$status->label()}.");

        return back();
    }

    /**
     * Delete a booking and the notifications that point to it.
     */
    public function destroy(Booking $booking): RedirectResponse
    {
        DatabaseNotification::query()
            ->where('data->booking_id', $booking->id)
            ->delete();

        $booking->delete();

        Inertia::flash('success', "Booking {$booking->reference} was deleted.");

        return to_route('admin.bookings.index');
    }

    /**
     * Download the bookings matching the current search and tab as a CSV file that opens in Excel.
     */
    public function export(BookingFilterRequest $request): StreamedResponse
    {
        $query = $this->filtered($request)->with('notes');

        return response()->streamDownload(function () use ($query): void {
            $output = fopen('php://output', 'w');

            // Byte order mark so Excel reads the file as UTF-8.
            fwrite($output, "\u{FEFF}");
            fputcsv($output, [
                'Reference', 'Status', 'Name', 'Phone', 'Email', 'Package', 'Travel date', 'Adults', 'Children', 'Infants',
                'Estimated total (BDT)', 'Traveler note', 'Follow-up notes', 'Requested on',
            ], escape: '');

            $query->lazy(500)->each(function (Booking $booking) use ($output): void {
                fputcsv($output, array_map(self::csvCell(...), [
                    $booking->reference,
                    $booking->status->label(),
                    $booking->name,
                    // The dash keeps Excel from reading it as a number and dropping the first 0.
                    substr($booking->phone, 0, 5).'-'.substr($booking->phone, 5),
                    $booking->email,
                    $booking->package_title,
                    $booking->travel_date->format('Y-m-d'),
                    $booking->adults,
                    $booking->children,
                    $booking->infants,
                    $booking->estimated_total,
                    $booking->note,
                    $booking->notes->map(fn (BookingNote $note) => $note->created_at->format('Y-m-d').': '.$note->body)->implode("\n"),
                    $booking->created_at->format('Y-m-d H:i'),
                ]), escape: '');
            });

            fclose($output);
        }, 'bookings-'.now()->format('Y-m-d').'.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Text a visitor typed must not run as a formula when the file is opened in Excel.
     */
    private static function csvCell(string|int|null $value): string|int|null
    {
        return is_string($value) && preg_match('/^\s*[=+\-@]/', $value) === 1 ? "'{$value}" : $value;
    }

    /**
     * Bookings matching the request's tab and search, newest first.
     *
     * @return Builder<Booking>
     */
    private function filtered(BookingFilterRequest $request): Builder
    {
        $status = $request->status();
        $search = $request->search();

        return Booking::query()
            ->when($status !== 'all', fn (Builder $query) => $query->where('status', $status))
            ->when($search !== '', function (Builder $query) use ($search) {
                $query->where(function (Builder $query) use ($search) {
                    $query->where('reference', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%")
                        ->orWhere('package_title', 'like', "%{$search}%");
                });
            })
            ->latest()
            ->latest('id');
    }
}
