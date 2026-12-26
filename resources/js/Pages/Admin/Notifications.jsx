import NotificationsView from '@/Components/Panel/NotificationsView';
import AdminLayout from '@/Layouts/AdminLayout';

export default function Notifications(props) {
    return (
        <NotificationsView
            {...props}
            base="/admin/notifications"
            description="Everything that has happened on the website that needs your attention."
            emptyText="You'll be notified here when someone contacts you."
        />
    );
}

Notifications.layout = (page) => <AdminLayout>{page}</AdminLayout>;
