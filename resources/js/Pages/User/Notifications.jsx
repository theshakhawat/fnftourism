import NotificationsView from '@/Components/Panel/NotificationsView';
import UserLayout from '@/Layouts/UserLayout';

export default function Notifications(props) {
    return (
        <NotificationsView
            {...props}
            base="/dashboard/notifications"
            description="Updates about your bookings and visa applications."
            emptyText="We'll let you know here when your booking or visa application is updated."
        />
    );
}

Notifications.layout = (page) => <UserLayout>{page}</UserLayout>;
