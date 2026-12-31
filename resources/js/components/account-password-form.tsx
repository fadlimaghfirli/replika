import { Form } from '@inertiajs/react';
import InputError from '@/components/input-error';
import PasswordInput from '@/components/password-input';
import TextLink from '@/components/text-link';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { login } from '@/routes';

export type PasswordLinkProps = { action: string; passwordRules: string };

export default function AccountPasswordForm({
    action,
    passwordRules,
    activation = false,
}: PasswordLinkProps & { activation?: boolean }) {
    return (
        <>
            <Form
                method="post"
                action={action}
                resetOnSuccess={['password', 'password_confirmation']}
            >
                {({ processing, errors }) => (
                    <div className="grid gap-5">
                        <div className="grid gap-2">
                            <Label htmlFor="password">Kata sandi baru</Label>
                            <PasswordInput
                                required
                                id="password"
                                name="password"
                                autoComplete="new-password"
                                passwordrules={passwordRules}
                                placeholder="Buat kata sandi REPLIKA"
                            />
                            <InputError message={errors.password} />
                        </div>
                        <div className="grid gap-2">
                            <Label htmlFor="password_confirmation">
                                Konfirmasi kata sandi
                            </Label>
                            <PasswordInput
                                required
                                id="password_confirmation"
                                name="password_confirmation"
                                autoComplete="new-password"
                                passwordrules={passwordRules}
                                placeholder="Ulangi kata sandi baru"
                            />
                            <InputError
                                message={errors.password_confirmation}
                            />
                        </div>
                        <Button
                            type="submit"
                            disabled={processing}
                            data-test={
                                activation
                                    ? 'activate-account-button'
                                    : 'reset-password-button'
                            }
                        >
                            {processing && <Spinner />}
                            {activation ? 'Aktifkan akun' : 'Simpan kata sandi'}
                        </Button>
                    </div>
                )}
            </Form>
            <TextLink className="text-center text-sm" href={login()}>
                Kembali ke halaman masuk
            </TextLink>
        </>
    );
}
