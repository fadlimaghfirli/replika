import { Head } from '@inertiajs/react';
import AccountPasswordForm, {
    type PasswordLinkProps,
} from '@/components/account-password-form';

export default function Activate(props: PasswordLinkProps) {
    return (
        <>
            <Head title="Aktivasi akun">
                <meta name="referrer" content="no-referrer" />
            </Head>
            <AccountPasswordForm {...props} activation />
        </>
    );
}
Activate.layout = {
    title: 'Aktifkan akun REPLIKA',
    description:
        'Buat kata sandi khusus REPLIKA. Setelah aktivasi, masuk menggunakan NIM atau NIDN.',
};
