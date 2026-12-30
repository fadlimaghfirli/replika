import { Form, Head } from '@inertiajs/react';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';

export default function VerifyRecoveryEmail({ action }: { action: string }) {
    return (
        <>
            <Head title="Verifikasi email pemulihan">
                <meta name="referrer" content="no-referrer" />
            </Head>
            <Form method="post" action={action}>
                {({ processing }) => (
                    <Button
                        type="submit"
                        className="w-full"
                        disabled={processing}
                    >
                        {processing && <Spinner />} Verifikasi email pemulihan
                    </Button>
                )}
            </Form>
        </>
    );
}
VerifyRecoveryEmail.layout = {
    title: 'Verifikasi email pemulihan',
    description:
        'Konfirmasikan bahwa Anda ingin menerima tautan pemulihan akun REPLIKA melalui alamat ini.',
};
