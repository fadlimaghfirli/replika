import { router, useForm } from '@inertiajs/react';
import * as Dialog from '@radix-ui/react-dialog';
import { X } from 'lucide-react';
import { useState, type ReactNode } from 'react';
import { toast } from 'sonner';
import {
    academic,
    base,
    control,
    primary,
    roles,
    type Account,
    type Panel,
} from './user-data';

type ModalProps = {
    title: string;
    description: ReactNode;
    busy: boolean;
    action: string;
    danger?: boolean;
    close: () => void;
    submit: () => void;
    children?: ReactNode;
};

function Modal({
    title,
    description,
    busy,
    action,
    danger,
    close,
    submit,
    children,
}: ModalProps) {
    return (
        <Dialog.Root
            open
            onOpenChange={(open) => {
                if (!open && !busy) {
                    close();
                }
            }}
        >
            <Dialog.Portal>
                <Dialog.Overlay className="fixed inset-0 z-[60] bg-slate-950/35 motion-safe:animate-in motion-safe:fade-in" />
                <Dialog.Content className="fixed top-1/2 left-1/2 z-[61] max-h-[92dvh] w-[calc(100%_-_2rem)] max-w-[540px] -translate-x-1/2 -translate-y-1/2 overflow-y-auto overscroll-contain rounded-replika-20 bg-white p-5 text-replika-accent-4 [color-scheme:light] shadow-xl outline-none sm:p-6">
                    <div className="flex items-center justify-between gap-3">
                        <Dialog.Title className="text-xl font-black">
                            {title}
                        </Dialog.Title>
                        <Dialog.Close
                            disabled={busy}
                            aria-label="Tutup"
                            className="rounded-lg p-2 hover:bg-slate-100"
                        >
                            <X size={19} />
                        </Dialog.Close>
                    </div>
                    <Dialog.Description className="mt-2 text-sm leading-relaxed font-semibold wrap-anywhere text-slate-600">
                        {description}
                    </Dialog.Description>
                    <form
                        className="mt-5 space-y-4 text-sm font-bold"
                        onSubmit={(event) => {
                            event.preventDefault();
                            if (!busy) {
                                submit();
                            }
                        }}
                    >
                        {children}
                        <div className="flex flex-wrap justify-end gap-2 border-t border-replika-surface pt-4">
                            <Dialog.Close
                                type="button"
                                disabled={busy}
                                className="min-h-11 rounded-xl border border-replika-surface-alt px-4 hover:bg-slate-50"
                            >
                                Batal
                            </Dialog.Close>
                            <button
                                type="submit"
                                disabled={busy}
                                className={
                                    danger
                                        ? 'min-h-11 rounded-xl bg-rose-600 px-4 text-white hover:bg-rose-700 disabled:opacity-60'
                                        : primary
                                }
                            >
                                {busy ? 'Memproses…' : action}
                            </button>
                        </div>
                    </form>
                </Dialog.Content>
            </Dialog.Portal>
        </Dialog.Root>
    );
}

function Field({
    label,
    error,
    children,
}: {
    label: string;
    error?: string;
    children: ReactNode;
}) {
    return (
        <label className="block min-w-0 space-y-1.5">
            <span className="block">{label}</span>
            {children}
            {error && (
                <span
                    role="alert"
                    className="block font-semibold text-rose-700"
                >
                    {error}
                </span>
            )}
        </label>
    );
}

type EditorProps = {
    user?: Account;
    initialRole: string;
    currentYear: number;
    close: () => void;
};

function Editor({ user, initialRole, currentYear, close }: EditorProps) {
    const form = useForm({
        role: user?.role ?? (initialRole === 'dosen' ? 'dosen' : 'mahasiswa'),
        name: user?.name ?? '',
        nim: user?.nim ?? '',
        nidn: user?.nidn ?? '',
        nip: user?.nip ?? '',
        email: user?.role === 'dosen' ? user.email : '',
        cohort_year: String(user?.cohort_year ?? ''),
        academic_status: user?.academic_status ?? 'aktif',
        whatsapp_number: user?.whatsapp_number ?? '',
    });
    const { data, errors } = form;
    const student = data.role === 'mahasiswa';
    const locked = Boolean(user?.email_verified_at);
    const inactive = student && data.academic_status === 'nonaktif';
    const studentEmail = data.nim ? data.nim + '@student.trunojoyo.ac.id' : '';

    function submit() {
        form.transform((values) => {
            const common = {
                name: values.name.trim(),
                role: values.role,
                whatsapp_number: values.whatsapp_number.trim(),
            };
            return values.role === 'mahasiswa'
                ? {
                      ...common,
                      nim: values.nim,
                      cohort_year: values.cohort_year,
                      academic_status: values.academic_status,
                  }
                : {
                      ...common,
                      nidn: values.nidn,
                      nip: values.nip,
                      email: values.email.trim(),
                  };
        });
        const options = {
            preserveScroll: true,
            onSuccess: () => {
                toast.success(
                    user
                        ? 'Data pengguna diperbarui.'
                        : inactive
                          ? 'Akun nonaktif dibuat.'
                          : 'Akun dibuat. Undangan belum dikirim.',
                );
                close();
            },
        };
        if (user) {
            form.put(base + '/' + user.id, options);
        } else {
            form.post(base, options);
        }
    }

    return (
        <Modal
            title={user ? 'Ubah Pengguna' : 'Tambah Pengguna'}
            description={
                locked
                    ? 'Identitas masuk dan email kampus sudah terverifikasi dan tidak dapat diubah.'
                    : user
                      ? 'Perubahan identitas atau email membatalkan tautan aktivasi sebelumnya.'
                      : 'Setelah akun dibuat, kirim undangan aktivasi melalui ikon amplop di daftar pengguna.'
            }
            busy={form.processing}
            close={close}
            action="Simpan"
            submit={submit}
        >
            {user ? (
                <p className="text-replika-accent-5">{roles[user.role]}</p>
            ) : (
                <fieldset>
                    <legend className="mb-1.5">Peran</legend>
                    <div className="grid grid-cols-2 gap-2">
                        {(['mahasiswa', 'dosen'] as const).map((role) => (
                            <label key={role} className="cursor-pointer">
                                <input
                                    type="radio"
                                    className="peer sr-only"
                                    name="role"
                                    checked={data.role === role}
                                    value={role}
                                    onChange={() => {
                                        form.clearErrors();
                                        form.setData('role', role);
                                    }}
                                />
                                <span className="block rounded-xl border border-replika-surface-alt py-3 text-center peer-checked:border-replika-accent-5 peer-checked:bg-blue-50 peer-checked:text-replika-accent-5 peer-focus-visible:ring-2">
                                    {roles[role]}
                                </span>
                            </label>
                        ))}
                    </div>
                </fieldset>
            )}
            {errors.role && (
                <p role="alert" className="text-rose-700">
                    {errors.role}
                </p>
            )}
            <Field label="Nama lengkap" error={errors.name}>
                <input
                    required
                    maxLength={255}
                    className={control}
                    value={data.name}
                    placeholder="Nama lengkap pengguna"
                    aria-invalid={Boolean(errors.name)}
                    onChange={(e) => form.setData('name', e.target.value)}
                />
            </Field>
            <div className="grid gap-4 sm:grid-cols-2">
                {student ? (
                    <>
                        <Field label="NIM" error={errors.nim}>
                            <input
                                className={control}
                                required
                                disabled={locked}
                                inputMode="numeric"
                                pattern="[0-9]+"
                                maxLength={32}
                                value={data.nim}
                                onChange={(e) =>
                                    form.setData('nim', e.target.value)
                                }
                                aria-invalid={Boolean(errors.nim)}
                            />
                        </Field>
                        <Field
                            label="Tahun angkatan"
                            error={errors.cohort_year}
                        >
                            <input
                                className={control}
                                required
                                type="number"
                                min={1000}
                                max={currentYear}
                                placeholder={String(currentYear)}
                                value={data.cohort_year}
                                onChange={(e) =>
                                    form.setData('cohort_year', e.target.value)
                                }
                                aria-invalid={Boolean(errors.cohort_year)}
                            />
                        </Field>
                    </>
                ) : (
                    <>
                        <Field label="NIDN" error={errors.nidn}>
                            <input
                                className={control}
                                required
                                disabled={locked}
                                inputMode="numeric"
                                pattern="[0-9]+"
                                maxLength={32}
                                value={data.nidn}
                                onChange={(e) =>
                                    form.setData('nidn', e.target.value)
                                }
                                aria-invalid={Boolean(errors.nidn)}
                            />
                        </Field>
                        <Field label="NIP (opsional)" error={errors.nip}>
                            <input
                                className={control}
                                inputMode="numeric"
                                pattern="[0-9]+"
                                maxLength={32}
                                value={data.nip}
                                onChange={(e) =>
                                    form.setData('nip', e.target.value)
                                }
                                aria-invalid={Boolean(errors.nip)}
                            />
                        </Field>
                    </>
                )}
            </div>
            <Field
                label={student ? 'Email kampus dari NIM' : 'Email kampus'}
                error={errors.email}
            >
                <input
                    type="email"
                    className={control}
                    aria-invalid={Boolean(errors.email)}
                    maxLength={255}
                    required
                    disabled={locked || student}
                    value={student ? studentEmail : data.email}
                    placeholder={
                        student
                            ? 'NIM@student.trunojoyo.ac.id'
                            : 'nama@trunojoyo.ac.id'
                    }
                    onChange={(e) => form.setData('email', e.target.value)}
                />
            </Field>
            <div className={student ? 'grid gap-4 sm:grid-cols-2' : ''}>
                {student && (
                    <Field
                        label="Status akademik"
                        error={errors.academic_status}
                    >
                        <select
                            className={control}
                            value={data.academic_status}
                            onChange={(e) =>
                                form.setData(
                                    'academic_status',
                                    e.target.value as keyof typeof academic,
                                )
                            }
                        >
                            {Object.entries(academic).map(([key, label]) => (
                                <option key={key} value={key}>
                                    {label}
                                </option>
                            ))}
                        </select>
                    </Field>
                )}
                <Field
                    label="WhatsApp (opsional)"
                    error={errors.whatsapp_number}
                >
                    <input
                        type="tel"
                        className={control}
                        maxLength={16}
                        value={data.whatsapp_number}
                        placeholder="08… atau +62…"
                        aria-invalid={Boolean(errors.whatsapp_number)}
                        onChange={(e) =>
                            form.setData('whatsapp_number', e.target.value)
                        }
                    />
                </Field>
            </div>
            {inactive && (
                <p
                    role="status"
                    className="rounded-xl bg-amber-50 p-3 font-semibold text-amber-900"
                >
                    Status akademik nonaktif akan menonaktifkan akses akun.
                </p>
            )}
            {!inactive && user?.academic_status === 'nonaktif' && (
                <p className="text-slate-600">
                    Setelah menyimpan, aktifkan kembali akses melalui daftar
                    pengguna.
                </p>
            )}
        </Modal>
    );
}

function Confirm({
    user,
    invite,
    close,
}: {
    user: Account;
    invite: boolean;
    close: () => void;
}) {
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState('');
    const enable = user.account_status === 'nonaktif';
    const action = invite
        ? 'Kirim undangan'
        : enable
          ? 'Aktifkan'
          : 'Nonaktifkan';
    const target = base + '/' + user.id;
    const explanation = invite ? (
        <>
            Kirim tautan aktivasi untuk <strong>{user.name}</strong> ke{' '}
            <strong>{user.email}</strong>? Tautan berlaku 24 jam. Jika dikirim
            ulang, tautan sebelumnya tidak berlaku.
        </>
    ) : enable ? (
        <>
            Pulihkan akses <strong>{user.name}</strong>?{' '}
            {user.email_verified_at
                ? 'Pengguna dapat masuk kembali.'
                : 'Akun kembali menunggu aktivasi. Kirim undangan secara terpisah.'}
        </>
    ) : (
        <>
            Nonaktifkan akun <strong>{user.name}</strong>? Akses dan tautan
            pemulihan atau aktivasi akan dicabut. Data pengguna tetap tersimpan.
        </>
    );

    function submit() {
        setBusy(true);
        setError('');
        const options = {
            preserveScroll: true,
            onSuccess: () => {
                toast.success(
                    invite
                        ? 'Undangan aktivasi dikirim.'
                        : 'Status akun diperbarui.',
                );
                close();
            },
            onError: (errors: Record<string, unknown>) => {
                const value = invite ? errors.activation : errors.enabled;

                const messages: unknown[] = Array.isArray(value)
                    ? value
                    : [value];

                const message = messages.find(
                    (item): item is string =>
                        typeof item === 'string' && item.trim().length > 0,
                );

                setError(
                    message?.trim() ??
                        'Permintaan gagal. Muat ulang daftar dan coba lagi.',
                );
            },
            onFinish: () => setBusy(false),
        };
        if (invite) {
            router.post(target + '/aktivasi', {}, options);
        } else {
            router.patch(target + '/status', { enabled: enable }, options);
        }
    }

    return (
        <Modal
            title={invite ? 'Kirim undangan aktivasi' : action + ' akun'}
            description={explanation}
            action={action}
            danger={!invite && !enable}
            close={close}
            busy={busy}
            submit={submit}
        >
            {error && (
                <p role="alert" className="font-semibold text-rose-700">
                    {error}
                </p>
            )}
        </Modal>
    );
}

export default function AccountPanel({
    panel,
    ...props
}: Omit<EditorProps, 'user'> & { panel: Panel }) {
    if (panel.mode === 'create') {
        return <Editor {...props} />;
    }
    if (panel.mode === 'edit') {
        return <Editor user={panel.user} {...props} />;
    }
    return (
        <Confirm
            user={panel.user}
            invite={panel.mode === 'invite'}
            close={props.close}
        />
    );
}
