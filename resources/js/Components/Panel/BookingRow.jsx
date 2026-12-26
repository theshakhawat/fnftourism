import { Link } from '@inertiajs/react';
import { CalendarDays, ChevronRight, Users } from 'lucide-react';
import BookingStatusBadge from '@/Components/Admin/BookingStatusBadge';
import { formatPrice } from '@/Utils/format';

/** One of the traveler's bookings in a list; opens its page. */
export default function BookingRow({ booking }) {
    return (
        <Link
            href={`/dashboard/bookings/${booking.reference}`}
            className="group flex items-start gap-3.5 px-5 py-4 transition-colors hover:bg-gray-50 sm:px-6"
        >
            <div className="min-w-0 flex-1">
                <div className="flex flex-wrap items-center justify-between gap-x-3 gap-y-1">
                    <p className="min-w-0 truncate text-sm font-semibold text-ink">{booking.package}</p>
                    <span className="font-semibold text-ink">{formatPrice(booking.total)}</span>
                </div>
                <p className="mt-0.5 font-mono text-xs text-gray-400">{booking.reference}</p>
                <div className="mt-2 flex flex-wrap items-center gap-x-4 gap-y-1.5 text-xs text-gray-500">
                    <BookingStatusBadge status={booking.status} label={booking.status_label} />
                    <span className="inline-flex items-center gap-1">
                        <CalendarDays className="size-3.5" /> {booking.travel_date}
                    </span>
                    <span className="inline-flex items-center gap-1">
                        <Users className="size-3.5" /> {booking.travelers}
                    </span>
                </div>
            </div>
            <ChevronRight className="mt-3 size-4 shrink-0 text-gray-300 transition-colors group-hover:text-gray-500" />
        </Link>
    );
}
