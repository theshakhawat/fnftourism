<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\BookingNote;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;

class BookingNoteController extends Controller
{
    /**
     * Add a follow-up note to a booking.
     */
    public function store(Request $request, Booking $booking): RedirectResponse
    {
        $validated = $request->validate(
            ['body' => ['required', 'string', 'max:1000']],
            ['body.required' => 'Write a note first.'],
        );

        $booking->notes()->create([
            'user_id' => $request->user()->id,
            'body' => $validated['body'],
        ]);

        Inertia::flash('success', 'Note added.');

        return back();
    }

    /**
     * Delete a follow-up note.
     */
    public function destroy(Booking $booking, BookingNote $note): RedirectResponse
    {
        $note->delete();

        Inertia::flash('success', 'Note deleted.');

        return back();
    }
}
