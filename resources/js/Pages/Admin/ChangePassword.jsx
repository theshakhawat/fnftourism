import ChangePasswordView from '@/Components/Panel/ChangePasswordView';
import AdminLayout from '@/Layouts/AdminLayout';

export default function ChangePassword() {
    return <ChangePasswordView action="/admin/password" />;
}

ChangePassword.layout = (page) => <AdminLayout>{page}</AdminLayout>;
