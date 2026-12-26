import { useState } from 'react';
import { Head, Link, router } from '@inertiajs/react';
import { ArrowLeft, CalendarDays, ExternalLink, XCircle } from 'lucide-react';
import BookingStatusBadge from '@/Components/Admin/BookingStatusBadge';
import ConfirmModal from '@/Components/Panel/ConfirmModal';
import PanelCard from '@/Components/Panel/PanelCard';
import UserLayout from '@/Layouts/UserLayout';
import { formatPrice } from '@/Utils/format';

const nextSteps = {
    pending: 'We received your booking request. It is not confirmed yet: our team will check availability and contact you.',
    contacted: 'Our team has contacted you about this request. It will be confirmed once everything is agreed.',
    confirmed: 'Your booking is confirmed. Our team will contact you with the trip plan before your travel date.',
    cancelled: 'This booking was cancelled. Contact us if you did not expect this.',
};

function plural(count, one, many) {
    return `${count} ${count === 1 ? one : many}`;
}

export default function BookingDetails({ booking }) {
    const [confirmCancel, setConfirmCancel] = useState(false);
    const [cancelling, setCancelling] = useState(false);

    function cancel() {
        router.post(
            `/dashboard/bookings/${booking.reference}/cancel`,
            {},
            {
                preserveScroll: true,
                onStart: () => setCancelling(true),
                onSuccess: () => setConfirmCancel(false),
                onFinish: () => setCancelling(false),
            },
        );
    }

    return (
        <>
            <Head title={`Booking ${booking.reference}`} />

            <Link
                href="/dashboard/bookings"
                className="mb-6 inline-flex items-center gap-1.5 text-sm font-semibold text-gray-500 transition-colors hover:text-ink"
            >
                <ArrowLeft className="size-4" /> My bookings
            </Link>

            <div className="space-y-5">
                <div className="grid gap-5 xl:grid-cols-3">
                    <PanelCard className="xl:col-span-2">
                        <div className="flex flex-wrap items-start justify-between gap-3">
                            <div className="min-w-0">
                                <p className="font-mono text-xs text-gray-400">{booking.reference}</p>
                                <h1 className="mt-1 font-display text-xl font-bold text-ink">{booking.package}</h1>
                                <p className="mt-1 text-sm text-gray-500">Requested {booking.booked_at}</p>
                            </div>
                            <div className="flex flex-wrap gap-2">
                                <BookingStatusBadge status={booking.status} label={booking.status_label} />
                            </div>
                        </div>

                        <div className="mt-5 flex items-center gap-3 rounded-xl border border-gray-200 p-4">
                            <CalendarDays className="size-5 shrink-0 text-brand-600" />
                            <div>
                                <p className="text-xs text-gray-500">Travel date</p>
                                <p className="font-semibold text-ink">{booking.travel_date}</p>
                            </div>
                        </div>

                        <div className="mt-5 rounded-xl bg-gray-50 p-4 text-sm">
                            <div className="space-y-1 text-gray-600">
                                <p className="flex justify-between gap-3">
                                    <span>
                                        {plural(booking.adults, 'adult', 'adults')} × {formatPrice(booking.unit_price)}
                                    </span>
                                    <span>{formatPrice(booking.unit_price * booking.adults)}</span>
                                </p>
                                {booking.children > 0 && (
                                    <p className="flex justify-between gap-3">
                                        <span>
                                            {plural(booking.children, 'child', 'children')} × {formatPrice(booking.child_unit_price)}
                                        </span>
                                        <span>{formatPrice(booking.child_unit_price * booking.children)}</span>
                                    </p>
                                )}
                                {booking.infants > 0 && (
                                    <p className="flex justify-between gap-3">
                                        <span>{plural(booking.infants, 'infant', 'infants')}</span>
                                        <span>Free</span>
                                    </p>
                                )}
                            </div>
                            <p className="mt-2 flex items-baseline justify-between gap-3 border-t border-gray-200 pt-2">
                                <span className="font-semibold text-ink">Total</span>
                                <span className="font-display text-xl font-bold text-ink">{formatPrice(booking.total)}</span>
                            </p>
                        </div>

                        {booking.note && (
                            <p className="mt-5 rounded-xl border border-gray-200 p-4 text-sm whitespace-pre-line text-gray-600">{booking.note}</p>
                        )}

                        {booking.package_url && (
                            <a
                                href={booking.package_url}
                                className="mt-5 inline-flex items-center gap-1.5 text-sm font-semibold text-brand-700 hover:underline"
                            >
                                <ExternalLink className="size-4" /> View the tour package
                            </a>
                        )}
                    </PanelCard>

                    <PanelCard title="What happens next">
                        <p className="text-sm text-gray-600">{nextSteps[booking.status]}</p>
                        {booking.can_cancel && (
                            <button
                                type="button"
                                onClick={() => setConfirmCancel(true)}
                                className="mt-4 inline-flex items-center gap-2 rounded-xl border border-gray-200 bg-white px-4 py-2.5 text-sm font-semibold text-red-600 shadow-xs transition-colors hover:bg-red-50"
                            >
                                <XCircle className="size-4" /> Cancel request
                            </button>
                        )}
                    </PanelCard>
                </div>
            </div>

            <ConfirmModal
                open={confirmCancel}
                onClose={() => setConfirmCancel(false)}
                onConfirm={cancel}
                processing={cancelling}
                title="Cancel this request?"
                confirmLabel="Cancel request"
                processingLabel="Cancelling..."
                cancelLabel="Keep request"
                icon={XCircle}
            >
                <p>
                    Your request for <span className="font-semibold text-ink">{booking.package}</span> will be cancelled and our team will
                    be told. You can send a new one any time.
                </p>
            </ConfirmModal>
        </>
    );
}

BookingDetails.layout = (page) => <UserLayout>{page}</UserLayout>;
