import { useForm } from '@inertiajs/react';
import { useState } from 'react';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import PasswordInput from '@/components/password-input';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';

export type RecoveryProps = {
    recoveryEmail: string | null;
    recoveryVerified: boolean;
    recoveryStatus?: string | null;
};

export default function RecoveryEmailForm({
    recoveryEmail,
    recoveryVerified,
    recoveryStatus,
}: RecoveryProps) {
    const [removing, setRemoving] = useState(false);
    const form = useForm({
        recovery_email: recoveryEmail ?? '',
        current_password: '',
    });
    const unchanged = form.data.recovery_email === recoveryEmail;

    function submit() {
        const url = '/settings/recovery-email';
        const options = {
            preserveScroll: true,
            onFinish: () => form.reset('current_password'),
            onSuccess: () => setRemoving(false),
        };
        if (removing) {
            form.delete(url, options);
        } else {
            form.post(url, options);
        }
    }

    return (
        <section className="space-y-4">
            <Heading
                variant="small"
                title="Email pemulihan"
                description="Tambahkan email pribadi jika suatu saat Anda kehilangan akses ke email kampus."
            />
            {recoveryEmail && (
                <p className="text-sm font-medium wrap-anywhere">
                    {recoveryEmail} ·{' '}
                    {recoveryVerified ? 'Terverifikasi' : 'Menunggu verifikasi'}
                </p>
            )}
            {recoveryStatus && (
                <p role="status" className="rounded-lg bg-muted p-3 text-sm">
                    {recoveryStatus}
                </p>
            )}
            <form
                className="space-y-4"
                onSubmit={(event) => {
                    event.preventDefault();
                    submit();
                }}
            >
                {removing ? (
                    <p className="text-sm">
                        Hapus alamat ini dari akun? Anda tidak dapat memakainya
                        untuk memulihkan kata sandi.
                    </p>
                ) : (
                    <div className="grid gap-2">
                        <Label htmlFor="recovery_email">
                            Alamat email pribadi
                        </Label>
                        <Input
                            id="recovery_email"
                            required
                            type="email"
                            autoComplete="email"
                            maxLength={255}
                            value={form.data.recovery_email}
                            onChange={(event) =>
                                form.setData(
                                    'recovery_email',
                                    event.target.value,
                                )
                            }
                        />
                        <InputError message={form.errors.recovery_email} />
                    </div>
                )}
                <div className="grid gap-2">
                    <Label htmlFor="recovery_password">
                        Kata sandi REPLIKA saat ini
                    </Label>
                    <PasswordInput
                        id="recovery_password"
                        name="current_password"
                        required
                        autoComplete="current-password"
                        value={form.data.current_password}
                        onChange={(event) =>
                            form.setData('current_password', event.target.value)
                        }
                    />
                    <InputError message={form.errors.current_password} />
                </div>
                <div className="flex flex-wrap gap-2">
                    <Button
                        type="submit"
                        variant={removing ? 'destructive' : 'default'}
                        disabled={
                            form.processing ||
                            (!removing && unchanged && recoveryVerified)
                        }
                    >
                        {form.processing && <Spinner />}
                        {removing
                            ? 'Konfirmasi hapus'
                            : unchanged && recoveryVerified
                              ? 'Sudah terverifikasi'
                              : unchanged
                                ? 'Kirim ulang verifikasi'
                                : 'Kirim verifikasi'}
                    </Button>
                    {recoveryEmail && (
                        <Button
                            type="button"
                            variant="outline"
                            disabled={form.processing}
                            onClick={() => {
                                setRemoving(!removing);
                                form.clearErrors();
                                form.reset('current_password');
                            }}
                        >
                            {removing ? 'Batal' : 'Hapus alamat'}
                        </Button>
                    )}
                </div>
            </form>
        </section>
    );
}
