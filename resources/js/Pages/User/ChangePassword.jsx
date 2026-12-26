import ChangePasswordView from '@/Components/Panel/ChangePasswordView';
import UserLayout from '@/Layouts/UserLayout';

export default function ChangePassword() {
    return <ChangePasswordView action="/dashboard/password" />;
}

ChangePassword.layout = (page) => <UserLayout>{page}</UserLayout>;
