import { Head, Link } from '@inertiajs/react';
import { CalendarCheck, Compass } from 'lucide-react';
import BookingRow from '@/Components/Panel/BookingRow';
import PageTitle from '@/Components/Panel/PageTitle';
import Pagination from '@/Components/Panel/Pagination';
import UserLayout from '@/Layouts/UserLayout';

export default function Bookings({ bookings }) {
    return (
        <>
            <Head title="My Bookings" />

            <PageTitle title="My Bookings" description="Your booking requests and their status. Our team contacts you to confirm each one." />

            <section className="rounded-2xl border border-gray-200/80 bg-white shadow-xs">
                {bookings.data.length === 0 ? (
                    <div className="flex flex-col items-center px-6 py-16 text-center">
                        <span className="grid size-14 place-items-center rounded-full bg-brand-50 text-brand-600">
                            <CalendarCheck className="size-7" />
                        </span>
                        <h3 className="mt-4 font-semibold text-ink">No bookings yet</h3>
                        <p className="mt-1 max-w-sm text-sm text-gray-500">When you send a booking request, it will appear here.</p>
                        <Link
                            href="/packages"
                            className="mt-5 inline-flex items-center gap-2 rounded-xl bg-brand-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-brand-700"
                        >
                            <Compass className="size-4" /> Explore packages
                        </Link>
                    </div>
                ) : (
                    <ul className="divide-y divide-gray-100">
                        {bookings.data.map((booking) => (
                            <li key={booking.reference}>
                                <BookingRow booking={booking} />
                            </li>
                        ))}
                    </ul>
                )}

                {bookings.total > 0 && (
                    <div className="border-t border-gray-100 px-5 py-4 sm:px-6">
                        <Pagination paginator={bookings} label="bookings" />
                    </div>
                )}
            </section>
        </>
    );
}

Bookings.layout = (page) => <UserLayout>{page}</UserLayout>;
