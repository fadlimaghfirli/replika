import { Head } from '@inertiajs/react';
import AccountPasswordForm, {
    type PasswordLinkProps,
} from '@/components/account-password-form';

export default function ResetPassword(props: PasswordLinkProps) {
    return (
        <>
            <Head title="Atur ulang kata sandi">
                <meta name="referrer" content="no-referrer" />
            </Head>
            <AccountPasswordForm {...props} />
        </>
    );
}
ResetPassword.layout = {
    title: 'Atur ulang kata sandi',
    description: 'Setelah menyimpan kata sandi baru, silakan masuk kembali.',
};
