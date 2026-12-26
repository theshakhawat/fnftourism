import ProfileView from '@/Components/Panel/ProfileView';
import AdminLayout from '@/Layouts/AdminLayout';

export default function Profile(props) {
    return <ProfileView {...props} base="/admin/profile" description="Manage the name, email and phone number on your admin account." />;
}

Profile.layout = (page) => <AdminLayout>{page}</AdminLayout>;
