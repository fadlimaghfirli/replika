import DeleteUserForm from '@/Pages/Profile/Partials/DeleteUserForm';
import UpdatePasswordForm from '@/Pages/Profile/Partials/UpdatePasswordForm';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import InputError from '@/Components/InputError';
import Pagination from '@/Components/Pagination';
import StatusBadge from '@/Components/StatusBadge';
import { Head, Link, useForm, usePage } from '@inertiajs/react';
import { BookOpen, Camera, UserRound } from 'lucide-react';
import { useEffect, useState } from 'react';

const fieldClassName =
    'mt-1 w-full rounded-xl border border-[var(--border-color)] bg-[var(--bg-surface)] px-4 py-3 text-sm text-[var(--text-primary)] shadow-sm outline-none transition focus:border-[var(--color-primary)] focus:ring-2 focus:ring-[var(--color-primary)]/15';

const roleLabels = {
    admin: 'Administrator',
    dosen: 'Dosen',
    mahasiswa: 'Mahasiswa',
};

function ProfileField({ label, name, value, onChange, error, ...props }) {
    return (
        <label className="block text-sm font-semibold text-[var(--text-primary)]">
            {label}
            <input
                className={fieldClassName}
                name={name}
                onChange={onChange}
                value={value ?? ''}
                {...props}
            />
            <InputError className="mt-1.5" message={error} />
        </label>
    );
}

export default function Edit({ profile = {}, portofolioPublikasi }) {
    const { auth } = usePage().props;
    const user = auth.user;
    const { data, setData, post, processing, errors } = useForm({
        _method: 'patch',
        name: user.name,
        email: user.email,
        foto: null,
        nim: profile.nim ?? '',
        angkatan: profile.angkatan ?? '',
        nidn: profile.nidn ?? '',
        bidang_riset: profile.bidang_riset ?? '',
        nip: profile.nip ?? '',
    });
    const [previewUrl, setPreviewUrl] = useState(null);

    useEffect(() => {
        if (!data.foto) {
            setPreviewUrl(null);

            return undefined;
        }

        const objectUrl = URL.createObjectURL(data.foto);
        setPreviewUrl(objectUrl);

        return () => URL.revokeObjectURL(objectUrl);
    }, [data.foto]);

    const currentPhoto = profile.foto
        ? profile.foto.startsWith('http') || profile.foto.startsWith('/')
            ? profile.foto
            : `/storage/${profile.foto}`
        : null;

    const submit = (event) => {
        event.preventDefault();
        post(route('profile.update'), {
            forceFormData: true,
            preserveScroll: true,
        });
    };

    return (
        <AuthenticatedLayout breadcrumb="Profil Saya">
            <Head title="Profil Saya" />

            <div className="mx-auto max-w-4xl space-y-6">
                <header className="flex flex-wrap items-end justify-between gap-3">
                    <div>
                        <h1 className="text-2xl font-bold tracking-tight">
                            Kelola Profil
                        </h1>
                        <p className="mt-1 text-sm text-[var(--text-secondary)]">
                            Perbarui informasi akun dan data profil Anda.
                        </p>
                    </div>
                    <span className="rounded-full bg-[var(--color-primary-soft)] px-3 py-1.5 text-xs font-semibold text-[var(--color-primary)]">
                        {roleLabels[user.role] || user.role}
                    </span>
                </header>

                <section className="rounded-3xl border border-[var(--border-color)] bg-[var(--bg-surface)] p-5 shadow-sm sm:p-7">
                    <div className="mb-6">
                        <h2 className="text-lg font-bold">Informasi Profil</h2>
                        <p className="mt-1 text-sm text-[var(--text-secondary)]">
                            Informasi ini digunakan pada akun dan karya ilmiah Anda.
                        </p>
                    </div>

                    <form className="space-y-6" onSubmit={submit}>
                        <div className="flex flex-wrap items-center gap-5">
                            <div className="relative grid h-24 w-24 shrink-0 place-items-center overflow-hidden rounded-full bg-[var(--bg-subtle)]">
                                {previewUrl || currentPhoto ? (
                                    <img
                                        alt="Pratinjau foto profil"
                                        className="h-full w-full object-cover"
                                        src={previewUrl || currentPhoto}
                                    />
                                ) : (
                                    <UserRound
                                        aria-hidden="true"
                                        className="text-[var(--text-secondary)]"
                                        size={34}
                                    />
                                )}
                            </div>
                            <div className="min-w-0 flex-1">
                                <label
                                    className="inline-flex cursor-pointer items-center gap-2 rounded-xl border border-[var(--border-color)] px-4 py-2.5 text-sm font-semibold transition hover:bg-[var(--bg-subtle)]"
                                    htmlFor="foto"
                                >
                                    <Camera aria-hidden="true" size={17} />
                                    Pilih Foto Profil
                                </label>
                                <input
                                    accept="image/jpeg,image/png,image/webp"
                                    className="sr-only"
                                    id="foto"
                                    onChange={(event) =>
                                        setData('foto', event.target.files?.[0] ?? null)
                                    }
                                    type="file"
                                />
                                <p className="mt-2 text-xs text-[var(--text-secondary)]">
                                    Format JPG, PNG, atau WEBP. Ukuran maksimal 2 MB.
                                </p>
                                <InputError className="mt-1" message={errors.foto} />
                            </div>
                        </div>

                        <div className="grid gap-5 sm:grid-cols-2">
                            <ProfileField
                                error={errors.name}
                                label="Nama Lengkap"
                                name="name"
                                onChange={(event) => setData('name', event.target.value)}
                                value={data.name}
                                autoComplete="name"
                                required
                            />
                            <ProfileField
                                error={errors.email}
                                label="Alamat Email"
                                name="email"
                                onChange={(event) => setData('email', event.target.value)}
                                value={data.email}
                                autoComplete="email"
                                type="email"
                                required
                            />

                            {user.role === 'mahasiswa' && (
                                <>
                                    <ProfileField
                                        error={errors.nim}
                                        label="NIM"
                                        name="nim"
                                        onChange={(event) => setData('nim', event.target.value)}
                                        value={data.nim}
                                        required
                                    />
                                    <ProfileField
                                        error={errors.angkatan}
                                        label="Angkatan"
                                        name="angkatan"
                                        onChange={(event) =>
                                            setData('angkatan', event.target.value)
                                        }
                                        value={data.angkatan}
                                        inputMode="numeric"
                                        maxLength={4}
                                        required
                                    />
                                </>
                            )}

                            {user.role === 'dosen' && (
                                <>
                                    <ProfileField
                                        error={errors.nidn}
                                        label="NIDN"
                                        name="nidn"
                                        onChange={(event) =>
                                            setData('nidn', event.target.value)
                                        }
                                        value={data.nidn}
                                        required
                                    />
                                    <ProfileField
                                        error={errors.bidang_riset}
                                        label="Bidang Riset"
                                        name="bidang_riset"
                                        onChange={(event) =>
                                            setData('bidang_riset', event.target.value)
                                        }
                                        value={data.bidang_riset}
                                    />
                                </>
                            )}

                            {user.role === 'admin' && (
                                <ProfileField
                                    error={errors.nip}
                                    label="NIP"
                                    name="nip"
                                    onChange={(event) =>
                                        setData('nip', event.target.value)
                                    }
                                    value={data.nip}
                                    required
                                />
                            )}
                        </div>

                        <div className="flex justify-end border-t border-[var(--border-color)] pt-5">
                            <button
                                className="rounded-xl bg-[var(--color-primary)] px-5 py-3 text-sm font-semibold text-white transition hover:bg-[var(--color-primary-hover)] disabled:cursor-not-allowed disabled:opacity-60"
                                disabled={processing}
                                type="submit"
                            >
                                {processing ? 'Menyimpan...' : 'Simpan Perubahan'}
                            </button>
                        </div>
                    </form>
                </section>

                <section className="rounded-3xl border border-[var(--border-color)] bg-[var(--bg-surface)] p-5 shadow-sm sm:p-7">
                    <div className="flex items-start gap-3">
                        <span className="grid h-11 w-11 shrink-0 place-items-center rounded-2xl bg-[var(--color-primary-soft)] text-[var(--color-primary)]">
                            <BookOpen aria-hidden="true" size={21} />
                        </span>
                        <div>
                            <h2 className="text-lg font-bold">
                                Portofolio Publikasi Terklaim
                            </h2>
                            <p className="mt-1 text-sm text-[var(--text-secondary)]">
                                Karya yang mencantumkan Anda sebagai penulis dan
                                telah Anda klaim.
                            </p>
                        </div>
                    </div>
                    {portofolioPublikasi?.data?.length ? (
                        <div className="mt-5 grid gap-3">
                            {portofolioPublikasi.data.map((publikasi) => (
                                <article
                                    className="grid gap-3 rounded-2xl border border-[var(--border-color)] p-4 sm:grid-cols-[1fr_auto] sm:items-center"
                                    key={publikasi.id}
                                >
                                    <div className="grid gap-1">
                                        <Link
                                            className="font-semibold leading-snug transition hover:text-[var(--color-primary)]"
                                            href={publikasi.url}
                                        >
                                            {publikasi.judul}
                                        </Link>
                                        <p className="text-xs text-[var(--text-secondary)]">
                                            {publikasi.jenis_publikasi} ·{' '}
                                            {publikasi.bidang_ilmu} ·{' '}
                                            {publikasi.tahun_terbit}
                                        </p>
                                    </div>
                                    <StatusBadge
                                        status={publikasi.status_validasi}
                                    />
                                </article>
                            ))}
                            <Pagination links={portofolioPublikasi.links} />
                        </div>
                    ) : (
                        <p className="mt-5 rounded-xl bg-[var(--bg-subtle)] p-4 text-sm text-[var(--text-secondary)]">
                            Belum ada publikasi yang diklaim.
                        </p>
                    )}
                </section>

                <section className="rounded-3xl border border-[var(--border-color)] bg-[var(--bg-surface)] p-5 shadow-sm sm:p-7">
                    <UpdatePasswordForm />
                </section>

                <section className="rounded-3xl border border-rose-200 bg-[var(--bg-surface)] p-5 shadow-sm sm:p-7">
                    <DeleteUserForm />
                </section>
            </div>
        </AuthenticatedLayout>
    );
}
