import ProfileView from '@/Components/Panel/ProfileView';
import UserLayout from '@/Layouts/UserLayout';

export default function Profile(props) {
    return <ProfileView {...props} base="/dashboard/profile" description="Manage your name, email, phone number and photo." />;
}

Profile.layout = (page) => <UserLayout>{page}</UserLayout>;
