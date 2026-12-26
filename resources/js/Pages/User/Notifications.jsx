import NotificationsView from '@/Components/Panel/NotificationsView';
import UserLayout from '@/Layouts/UserLayout';

export default function Notifications(props) {
    return (
        <NotificationsView
            {...props}
            base="/dashboard/notifications"
            description="Updates about your bookings, visa applications and payments."
            emptyText="We'll let you know here when your booking, visa application or payment is updated."
        />
    );
}

Notifications.layout = (page) => <UserLayout>{page}</UserLayout>;
