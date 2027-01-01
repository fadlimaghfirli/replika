import { Head, Link, useForm } from '@inertiajs/react';
import {
    ArrowDown,
    ArrowLeft,
    ArrowRight,
    ArrowUp,
    Plus,
    Save,
    Trash2,
} from 'lucide-react';
import { useRef } from 'react';
import PublicationOwnerSelect, {
    type OwnerOption,
} from '@/components/admin/publications/publication-owner-select';
import PublicationWizardShell from '@/components/admin/publications/publication-wizard-shell';
import {
    primary,
    secondary,
    type PublicationRow,
    type PublicationType,
} from '@/components/admin/publications/publication-navigation';

type SavedAuthor = {
    id: number;
    user_id: number | null;
    name: string;
    affiliation: string | null;
    is_corresponding: boolean;
};

type AuthorRow = {
    key: string;
    user_id: number | null;
    name: string;
    affiliation: string;
    is_corresponding: boolean;
};

type Props = {
    publicationType: PublicationType;
    publication: PublicationRow;
    submittedFor: number | null;
    authors: SavedAuthor[];
    ownerOptions: OwnerOption[];
    metadataUrl: string;
    saveUrl: string;
    notice: string | null;
    canChooseOwner?: boolean;
};

const control =
    'w-full rounded-xl border border-replika-surface-alt bg-white px-3 py-2.5 text-sm outline-none focus:border-replika-accent-5 focus:ring-2 focus:ring-blue-100 disabled:opacity-60';
const iconButton =
    'grid size-9 shrink-0 place-items-center rounded-lg border border-replika-surface-alt bg-white hover:bg-slate-50 focus-visible:outline-2 focus-visible:outline-replika-accent-5 disabled:opacity-35';

function AuthorsForm({
    submittedFor,
    authors,
    ownerOptions,
    metadataUrl,
    saveUrl,
    notice,
    canChooseOwner = true,
}: Props) {
    const nextKey = useRef(0);
    const form = useForm({
        submitted_for: submittedFor === null ? '' : String(submittedFor),
        authors: authors.map((author): AuthorRow => ({
            key: `saved-${author.id}`,
            user_id: author.user_id,
            name: author.name,
            affiliation: author.affiliation ?? '',
            is_corresponding: author.is_corresponding,
        })),
    });
    const rows = form.data.authors;
    const errors = new Map(Object.entries(form.errors));
    const owner = ownerOptions.find(
        (option) => String(option.id) === form.data.submitted_for,
    );
    const ownerPresent = rows.some(
        (row) =>
            row.user_id !== null &&
            String(row.user_id) === form.data.submitted_for,
    );
    const available = ownerOptions.filter(
        (option) => !rows.some((row) => row.user_id === option.id),
    );

    function addAuthor(user: OwnerOption | null) {
        if (
            form.processing ||
            rows.length >= 100 ||
            (user && rows.some((row) => row.user_id === user.id))
        )
            return;
        nextKey.current += 1;
        form.setData('authors', [
            ...rows,
            {
                key: `new-${nextKey.current}`,
                user_id: user?.id ?? null,
                name: user?.name ?? '',
                affiliation: '',
                is_corresponding: false,
            },
        ]);
        form.clearErrors();
    }

    function changeAuthor(
        key: string,
        change: Partial<
            Pick<AuthorRow, 'name' | 'affiliation' | 'is_corresponding'>
        >,
    ) {
        form.setData(
            'authors',
            rows.map((row) => (row.key === key ? { ...row, ...change } : row)),
        );
    }

    function moveAuthor(index: number, direction: -1 | 1) {
        const target = index + direction;
        if (target < 0 || target >= rows.length) return;
        const next = [...rows];
        const current = next[index];
        const other = next[target];
        if (!current || !other) return;
        next[index] = other;
        next[target] = current;
        form.setData('authors', next);
        form.clearErrors();
    }

    function removeAuthor(key: string) {
        form.setData(
            'authors',
            rows.filter((row) => row.key !== key),
        );
        form.clearErrors();
    }

    function save(advance: boolean) {
        if (form.processing) return;
        form.transform((values) => ({
            submitted_for:
                values.submitted_for === ''
                    ? null
                    : Number(values.submitted_for),
            authors: values.authors.map((row) => ({
                user_id: row.user_id,
                name: row.name.trim(),
                affiliation: row.affiliation.trim() || null,
                is_corresponding: row.is_corresponding,
            })),
            advance,
        }));
        form.patch(saveUrl, { preserveScroll: true, preserveState: 'errors' });
    }

    return (
        <form
            noValidate
            className="space-y-5"
            onSubmit={(event) => event.preventDefault()}
        >
            <div>
                <h3 className="text-lg font-black">3. Kepenulisan</h3>
                <p className="mt-1 text-sm text-slate-500">
                    Susun penulis sesuai nama dan urutan pada karya asli.
                    Pemilik pengajuan harus tercantum sebagai penulis internal,
                    dan minimal satu penulis merupakan mahasiswa aktif atau
                    alumni Pendidikan Informatika.
                </p>
            </div>
            {notice && (
                <p
                    role="status"
                    className="rounded-xl border border-emerald-200 bg-emerald-50 p-3 text-sm font-semibold text-emerald-800"
                >
                    {notice}
                </p>
            )}
            {form.hasErrors && (
                <div
                    role="alert"
                    className="space-y-2 rounded-xl border border-rose-200 bg-rose-50 p-3 text-sm text-rose-800"
                >
                    <p className="font-bold">
                        Periksa kembali informasi berikut:
                    </p>
                    <ul className="list-disc space-y-1 pl-5">
                        {Object.entries(form.errors).map(([key, message]) => (
                            <li key={key}>{message}</li>
                        ))}
                    </ul>
                </div>
            )}
            <fieldset disabled={form.processing} className="min-w-0 space-y-5">
                <div className="space-y-2">
                    {canChooseOwner ? (
                        <>
                            <label
                                htmlFor="authors-owner"
                                className="block text-sm font-bold"
                            >
                                Pemilik pengajuan{' '}
                                <span className="text-rose-600">*</span>
                            </label>
                            <PublicationOwnerSelect
                                id="authors-owner"
                                options={ownerOptions}
                                value={form.data.submitted_for}
                                onChange={(value) =>
                                    form.setData('submitted_for', value)
                                }
                                disabled={form.processing}
                                invalid={errors.has('submitted_for')}
                            />
                        </>
                    ) : (
                        <p className="text-sm font-semibold text-replika-accent-4">
                            Pemilik pengajuan: {owner?.name ?? 'Akun Anda'}
                        </p>
                    )}
                    {owner && !ownerPresent && (
                        <div className="flex flex-wrap items-center gap-2 text-sm text-amber-800">
                            <p>Pemilik belum tercantum dalam daftar penulis.</p>
                            <button
                                type="button"
                                className={secondary}
                                disabled={rows.length >= 100}
                                onClick={() => addAuthor(owner)}
                            >
                                <Plus size={16} /> Tambahkan pemilik sebagai
                                penulis
                            </button>
                        </div>
                    )}
                </div>
                <div className="space-y-3 border-t border-replika-surface-alt pt-4">
                    <div className="flex flex-wrap items-center justify-between gap-2">
                        <h4 className="text-sm font-black">Daftar penulis</h4>
                        <span
                            className="text-xs text-slate-500"
                            aria-live="polite"
                        >
                            {rows.length}/100 penulis
                        </span>
                    </div>
                    <div className="grid items-end gap-3 lg:grid-cols-[minmax(0,1fr)_auto]">
                        <div className="min-w-0 space-y-2">
                            <label
                                htmlFor="authors-add-internal"
                                className="block text-sm font-bold"
                            >
                                Tambah penulis internal
                            </label>
                            <PublicationOwnerSelect
                                id="authors-add-internal"
                                purpose="author"
                                options={available}
                                value=""
                                onChange={(value) => {
                                    const user = available.find(
                                        (option) => String(option.id) === value,
                                    );
                                    if (user) addAuthor(user);
                                }}
                                disabled={form.processing || rows.length >= 100}
                            />
                        </div>
                        <button
                            type="button"
                            className={secondary}
                            disabled={rows.length >= 100}
                            onClick={() => addAuthor(null)}
                        >
                            <Plus size={16} /> Tambah penulis eksternal
                        </button>
                    </div>
                    <p className="text-xs text-slate-500">
                        Penulis internal dipilih berdasarkan akun. Penulis
                        eksternal tidak membutuhkan akun. Gunakan tombol
                        naik/turun untuk menyesuaikan urutan.
                    </p>
                    {rows.length === 0 && (
                        <div className="rounded-xl border border-dashed border-replika-surface-alt p-6 text-center text-sm text-slate-500">
                            Belum ada penulis. Tambahkan penulis internal atau
                            eksternal.
                        </div>
                    )}
                    <ol className="space-y-3">
                        {rows.map((row, index) => {
                            const user = ownerOptions.find(
                                (option) => option.id === row.user_id,
                            );
                            const isOwner =
                                row.user_id !== null &&
                                String(row.user_id) === form.data.submitted_for;
                            const nameError = errors.get(
                                `authors.${index}.name`,
                            );
                            const affiliationError = errors.get(
                                `authors.${index}.affiliation`,
                            );
                            const userError = errors.get(
                                `authors.${index}.user_id`,
                            );
                            return (
                                <li
                                    key={row.key}
                                    className="min-w-0 space-y-4 rounded-xl border border-replika-surface-alt bg-white p-4"
                                >
                                    <div className="flex flex-wrap items-start justify-between gap-3">
                                        <div className="flex min-w-0 flex-1 items-start gap-3">
                                            <span className="grid size-8 shrink-0 place-items-center rounded-full bg-blue-50 text-sm font-black text-replika-accent-5">
                                                {index + 1}
                                            </span>
                                            <div className="min-w-0 space-y-1">
                                                <p className="text-sm font-bold wrap-anywhere">
                                                    {row.user_id === null
                                                        ? 'Penulis eksternal'
                                                        : (user?.name ??
                                                          'Akun internal tidak tersedia')}
                                                </p>
                                                {user && (
                                                    <p className="text-xs wrap-anywhere text-slate-500">
                                                        {user.role ===
                                                        'mahasiswa'
                                                            ? 'Mahasiswa'
                                                            : 'Dosen'}
                                                        {user.identifier
                                                            ? ` · ${user.identifier}`
                                                            : ''}
                                                        {user.academic_status
                                                            ? ` · ${user.academic_status}`
                                                            : ''}{' '}
                                                        · Akun{' '}
                                                        {user.account_status}
                                                    </p>
                                                )}
                                                {isOwner && (
                                                    <span className="inline-flex rounded-full bg-blue-50 px-2 py-1 text-xs font-bold text-replika-accent-5">
                                                        Pemilik pengajuan
                                                    </span>
                                                )}
                                                {userError && (
                                                    <p className="text-xs font-semibold text-rose-700">
                                                        {userError}
                                                    </p>
                                                )}
                                            </div>
                                        </div>
                                        <div className="flex gap-1">
                                            <button
                                                type="button"
                                                className={iconButton}
                                                aria-label={`Naikkan penulis ${index + 1}`}
                                                title="Naikkan urutan"
                                                disabled={index === 0}
                                                onClick={() =>
                                                    moveAuthor(index, -1)
                                                }
                                            >
                                                <ArrowUp size={16} />
                                            </button>
                                            <button
                                                type="button"
                                                className={iconButton}
                                                aria-label={`Turunkan penulis ${index + 1}`}
                                                title="Turunkan urutan"
                                                disabled={
                                                    index === rows.length - 1
                                                }
                                                onClick={() =>
                                                    moveAuthor(index, 1)
                                                }
                                            >
                                                <ArrowDown size={16} />
                                            </button>
                                            <button
                                                type="button"
                                                className={`${iconButton} text-rose-600`}
                                                aria-label={`Hapus penulis ${index + 1}`}
                                                title="Hapus penulis"
                                                onClick={() =>
                                                    removeAuthor(row.key)
                                                }
                                            >
                                                <Trash2 size={16} />
                                            </button>
                                        </div>
                                    </div>
                                    <div className="grid min-w-0 gap-3 lg:grid-cols-2">
                                        <div className="min-w-0 space-y-2">
                                            <label
                                                htmlFor={`${row.key}-name`}
                                                className="block text-sm font-bold"
                                            >
                                                Nama sesuai karya{' '}
                                                <span className="text-rose-600">
                                                    *
                                                </span>
                                            </label>
                                            <input
                                                id={`${row.key}-name`}
                                                className={control}
                                                maxLength={255}
                                                value={row.name}
                                                aria-invalid={Boolean(
                                                    nameError,
                                                )}
                                                onChange={(event) =>
                                                    changeAuthor(row.key, {
                                                        name: event.target
                                                            .value,
                                                    })
                                                }
                                            />
                                            {nameError && (
                                                <p className="text-xs font-semibold text-rose-700">
                                                    {nameError}
                                                </p>
                                            )}
                                        </div>
                                        <div className="min-w-0 space-y-2">
                                            <label
                                                htmlFor={`${row.key}-affiliation`}
                                                className="block text-sm font-bold"
                                            >
                                                Afiliasi (opsional)
                                            </label>
                                            <input
                                                id={`${row.key}-affiliation`}
                                                className={control}
                                                maxLength={255}
                                                value={row.affiliation}
                                                aria-invalid={Boolean(
                                                    affiliationError,
                                                )}
                                                onChange={(event) =>
                                                    changeAuthor(row.key, {
                                                        affiliation:
                                                            event.target.value,
                                                    })
                                                }
                                            />
                                            {affiliationError && (
                                                <p className="text-xs font-semibold text-rose-700">
                                                    {affiliationError}
                                                </p>
                                            )}
                                        </div>
                                    </div>
                                    <label className="flex items-center gap-2 text-sm">
                                        <input
                                            type="checkbox"
                                            className="size-4 accent-replika-accent-5"
                                            checked={row.is_corresponding}
                                            onChange={(event) =>
                                                changeAuthor(row.key, {
                                                    is_corresponding:
                                                        event.target.checked,
                                                })
                                            }
                                        />{' '}
                                        Corresponding author (jika relevan)
                                    </label>
                                </li>
                            );
                        })}
                    </ol>
                </div>
            </fieldset>
            <p className="text-xs text-slate-500">
                Nama dan afiliasi disimpan sebagai snapshot karya. Perubahan
                daftar penulis, pemilik, atau urutan membatalkan konfirmasi
                persetujuan sebelumnya. Persetujuan dicatat pada langkah Review.
            </p>
            <div className="flex flex-wrap items-center justify-between gap-2 border-t border-replika-surface-alt pt-4">
                <Link
                    href={metadataUrl}
                    className={secondary}
                    onClick={(event) => {
                        if (
                            form.processing ||
                            (form.isDirty &&
                                !window.confirm(
                                    'Perubahan kepenulisan belum disimpan. Kembali tanpa menyimpan?',
                                ))
                        )
                            event.preventDefault();
                    }}
                >
                    <ArrowLeft size={16} /> Metadata
                </Link>
                <div className="flex flex-wrap gap-2">
                    <button
                        type="button"
                        disabled={form.processing}
                        className={secondary}
                        onClick={() => save(false)}
                    >
                        <Save size={16} /> Simpan Draft
                    </button>
                    <button
                        type="button"
                        disabled={form.processing}
                        className={primary}
                        onClick={() => save(true)}
                    >
                        {form.processing
                            ? 'Menyimpan...'
                            : 'Simpan & Lanjutkan'}{' '}
                        <ArrowRight size={16} />
                    </button>
                </div>
            </div>
            <p className="text-xs text-slate-500">
                Simpan & Lanjutkan memeriksa ulang Informasi Umum, Metadata, dan
                Kepenulisan sebelum membuka Dokumen. Pengajuan belum dikirim.
            </p>
        </form>
    );
}

export default function PublicationAuthors(props: Props) {
    return (
        <>
            <Head title={`Kepenulisan ${props.publicationType.label}`} />
            <PublicationWizardShell
                publicationType={props.publicationType}
                publication={props.publication}
                activeStep={3}
            >
                <AuthorsForm key={props.publication.id} {...props} />
            </PublicationWizardShell>
        </>
    );
}
