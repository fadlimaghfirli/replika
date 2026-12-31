import { Form, Head } from '@inertiajs/react';
import InputError from '@/components/input-error';
import TextLink from '@/components/text-link';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { login } from '@/routes';
import { email } from '@/routes/password';

export default function ForgotPassword({ status }: { status?: string }) {
    return (
        <>
            <Head title="Lupa kata sandi" />
            {status && (
                <p role="status" className="rounded-xl bg-muted p-4 text-sm">
                    {status}
                </p>
            )}
            <Form {...email.form()} className="grid gap-5">
                {({ processing, errors }) => (
                    <>
                        <div className="grid gap-2">
                            <Label htmlFor="login">
                                NIM, NIDN, atau email admin
                            </Label>
                            <Input
                                id="login"
                                name="login"
                                autoComplete="username"
                                autoCapitalize="none"
                                spellCheck={false}
                                required
                                maxLength={255}
                                placeholder="Masukkan identitas Anda"
                            />
                            <InputError message={errors.login} />
                        </div>
                        <fieldset className="grid gap-3 text-sm">
                            <legend className="mb-3 font-bold">
                                Kirim tautan ke
                            </legend>
                            <label className="flex items-start gap-3 rounded-xl border p-3">
                                <input
                                    type="radio"
                                    className="mt-1 accent-replika-accent-5"
                                    name="channel"
                                    value="primary"
                                    defaultChecked
                                />
                                <span>
                                    <strong>Email utama</strong>
                                    <span className="mt-1 block text-muted-foreground">
                                        Email kampus atau email administrator.
                                    </span>
                                </span>
                            </label>
                            <label className="flex items-start gap-3 rounded-xl border p-3">
                                <input
                                    type="radio"
                                    className="mt-1 accent-replika-accent-5"
                                    name="channel"
                                    value="recovery"
                                />
                                <span>
                                    <strong>Email pemulihan</strong>
                                    <span className="mt-1 block text-muted-foreground">
                                        Email pribadi yang sudah diverifikasi di
                                        profil.
                                    </span>
                                </span>
                            </label>
                            <InputError message={errors.channel} />
                        </fieldset>
                        <Button
                            type="submit"
                            disabled={processing}
                            data-test="email-password-reset-link-button"
                        >
                            {processing && <Spinner />} Kirim tautan pemulihan
                        </Button>
                    </>
                )}
            </Form>
            <p className="text-center text-sm text-muted-foreground">
                Belum mengaktifkan akun? Hubungi administrator untuk mendapatkan
                undangan.
            </p>
            <TextLink className="text-center text-sm" href={login()}>
                Kembali ke halaman masuk
            </TextLink>
        </>
    );
}
ForgotPassword.layout = {
    title: 'Lupa kata sandi?',
    description:
        'Gunakan identitas yang biasa Anda pakai untuk masuk ke REPLIKA.',
};
