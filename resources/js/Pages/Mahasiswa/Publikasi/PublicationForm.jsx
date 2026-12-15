import { Head, useForm, usePage } from '@inertiajs/react';
import {
    ArrowDown,
    ArrowUp,
    CheckCircle2,
    FilePlus2,
    FileText,
    Info,
    Search,
    Trash2,
    Upload,
} from 'lucide-react';
import { useMemo, useState } from 'react';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';

const fieldClassName =
    'w-full rounded-xl border border-[var(--border-color)] bg-[var(--bg-surface)] px-3.5 py-3 text-sm outline-none transition focus:border-[var(--color-primary)]';

const documentTypes = [
    { value: 'naskah_artikel', label: 'Naskah Artikel' },
    { value: 'letter_of_acceptance', label: 'Letter of Acceptance (LoA)' },
    { value: 'lampiran', label: 'Lampiran Pendukung' },
];

function Field({ label, error, required = false, children }) {
    return (
        <label className="grid gap-2 text-sm font-semibold">
            <span>
                {label}
                {required && <span className="text-rose-600"> *</span>}
            </span>
            {children}
            {error && (
                <span className="text-xs font-medium text-rose-600">
                    {error}
                </span>
            )}
        </label>
    );
}

function roleLabel(role) {
    return role === 'dosen' ? 'Dosen' : 'Mahasiswa';
}

function fileSize(file) {
    return `${(file.size / (1024 * 1024)).toFixed(2)} MB`;
}

export default function PublicationForm({
    bidangIlmus,
    jenisPublikasis,
    penerbitJurnals,
    users,
    publikasi = null,
}) {
    const { auth } = usePage().props;
    const isEdit = publikasi !== null;
    const currentUserId = auth.user.id;
    const [authorSearch, setAuthorSearch] = useState('');
    const [removedDocuments, setRemovedDocuments] = useState([]);
    const form = useForm({
        ...(isEdit ? { _method: 'put' } : {}),
        judul: publikasi?.judul || '',
        abstrak: publikasi?.abstrak || '',
        kata_kunci: publikasi?.kata_kunci || '',
        bidang_ilmu_id: publikasi?.bidang_ilmu.id || '',
        jenis_publikasi_id: publikasi?.jenis_publikasi.id || '',
        penerbit_jurnal_id: publikasi?.penerbit_jurnal?.id || '',
        tahun_terbit: publikasi?.tahun_terbit || new Date().getFullYear(),
        doi: publikasi?.doi || '',
        url_publikasi: publikasi?.url_publikasi || '',
        authors: publikasi?.authors || [
            { user_id: currentUserId, urutan_author: 1 },
        ],
        dokumens: [],
        deleted_dokumen_ids: [],
    });

    const selectedAuthorIds = useMemo(
        () => form.data.authors.map((author) => Number(author.user_id)),
        [form.data.authors],
    );
    const searchableUsers = users.filter(
        (user) =>
            !selectedAuthorIds.includes(Number(user.id)) &&
            `${user.name} ${user.identifier || ''} ${roleLabel(user.role)}`
                .toLowerCase()
                .includes(authorSearch.toLowerCase().trim()),
    );

    const submit = (event) => {
        event.preventDefault();
        const options = { forceFormData: true };

        if (isEdit) {
            form.post(
                route('mahasiswa.publikasi.update', publikasi.id),
                options,
            );

            return;
        }

        form.post(route('mahasiswa.publikasi.store'), options);
    };

    const reorderAuthor = (index, direction) => {
        const nextIndex = index + direction;

        if (nextIndex < 0 || nextIndex >= form.data.authors.length) {
            return;
        }

        const authors = [...form.data.authors];
        [authors[index], authors[nextIndex]] = [
            authors[nextIndex],
            authors[index],
        ];
        form.setData(
            'authors',
            authors.map((author, orderIndex) => ({
                ...author,
                urutan_author: orderIndex + 1,
            })),
        );
    };

    const addAuthor = (user) => {
        form.setData('authors', [
            ...form.data.authors,
            {
                user_id: user.id,
                urutan_author: form.data.authors.length + 1,
            },
        ]);
        setAuthorSearch('');
    };

    const removeAuthor = (userId) => {
        form.setData(
            'authors',
            form.data.authors
                .filter((author) => Number(author.user_id) !== Number(userId))
                .map((author, index) => ({
                    ...author,
                    urutan_author: index + 1,
                })),
        );
    };

    const addDocuments = (event) => {
        const newDocuments = Array.from(event.target.files || []).map(
            (file) => ({
                file,
                tipe_dokumen: 'naskah_artikel',
            }),
        );

        form.setData('dokumens', [...form.data.dokumens, ...newDocuments]);
        event.target.value = '';
    };

    const setDocumentType = (index, tipeDokumen) => {
        form.setData(
            'dokumens',
            form.data.dokumens.map((document, documentIndex) =>
                documentIndex === index
                    ? { ...document, tipe_dokumen: tipeDokumen }
                    : document,
            ),
        );
    };

    const toggleDocumentDeletion = (documentId) => {
        const nextRemovedDocuments = removedDocuments.includes(documentId)
            ? removedDocuments.filter((id) => id !== documentId)
            : [...removedDocuments, documentId];

        setRemovedDocuments(nextRemovedDocuments);
        form.setData('deleted_dokumen_ids', nextRemovedDocuments);
    };

    const openDocument = (documentId, action) => {
        const url = route(`dokumen.${action}`, documentId);

        if (action === 'preview') {
            window.open(url, '_blank', 'noopener,noreferrer');

            return;
        }

        window.location.assign(url);
    };

    const rightSidebar = (
        <>
            <section className="rounded-2xl border border-[var(--border-color)] bg-[var(--bg-surface)] p-4">
                <div className="flex items-center gap-2 text-sm font-bold">
                    <CheckCircle2
                        aria-hidden="true"
                        className="text-[var(--color-primary)]"
                        size={18}
                    />
                    Panduan & Checklist Unggahan
                </div>
                <ul className="mt-4 grid gap-3 text-xs leading-relaxed text-[var(--text-secondary)]">
                    <li className="flex gap-2">
                        <span className="font-bold text-[var(--color-primary)]">
                            1.
                        </span>
                        Berkas harus PDF dan berukuran maksimal 10 MB.
                    </li>
                    <li className="flex gap-2">
                        <span className="font-bold text-[var(--color-primary)]">
                            2.
                        </span>
                        Lengkapi metadata karya ilmiah dengan benar.
                    </li>
                    <li className="flex gap-2">
                        <span className="font-bold text-[var(--color-primary)]">
                            3.
                        </span>
                        Periksa urutan semua penulis sebelum mengirim.
                    </li>
                </ul>
            </section>
            <button
                className="flex w-full items-center justify-center gap-2 rounded-2xl bg-[var(--color-primary)] py-3.5 font-semibold text-white shadow-sm transition hover:bg-[var(--color-primary-hover)] disabled:cursor-not-allowed disabled:opacity-60"
                disabled={form.processing}
                form="publication-form"
                type="submit"
            >
                <Upload aria-hidden="true" size={18} />
                {form.processing
                    ? 'Menyimpan...'
                    : isEdit
                      ? 'Simpan Perubahan'
                      : 'Kirim Publikasi'}
            </button>
        </>
    );

    return (
        <AuthenticatedLayout
            breadcrumb={isEdit ? 'Edit Publikasi' : 'Unggah Publikasi'}
            rightSidebar={rightSidebar}
        >
            <Head title={isEdit ? 'Edit Publikasi' : 'Unggah Publikasi'} />
            <header className="mb-6">
                <h1 className="text-2xl font-bold tracking-tight">
                    {isEdit
                        ? 'Perbaiki Publikasi Ilmiah'
                        : 'Unggah Publikasi Ilmiah'}
                </h1>
                <p className="mt-1 text-sm text-[var(--text-secondary)]">
                    Lengkapi metadata, daftar penulis, dan dokumen pendukung.
                </p>
            </header>
            <div className="grid gap-6">
            {isEdit && publikasi.status_validasi === 'revisi' && (
                <section className="rounded-2xl border border-rose-200 bg-rose-50 p-5 text-rose-900">
                    <h2 className="font-bold">Catatan Revisi dari Admin</h2>
                    <p className="mt-2 whitespace-pre-line text-sm leading-relaxed">
                        {publikasi.catatan ||
                            'Admin meminta perbaikan pada publikasi ini.'}
                    </p>
                </section>
            )}

            <form
                className="grid gap-6"
                id="publication-form"
                onSubmit={submit}
            >
                <section className="grid gap-5 rounded-2xl border border-[var(--border-color)] bg-[var(--bg-surface)] p-5">
                    <header>
                        <h2 className="text-lg font-bold">
                            Bagian 1 — Metadata Karya Ilmiah
                        </h2>
                        <p className="mt-1 text-sm text-[var(--text-secondary)]">
                            Informasi ini digunakan untuk katalog dan proses
                            validasi.
                        </p>
                    </header>

                    <Field
                        error={form.errors.judul}
                        label="Judul"
                        required
                    >
                        <input
                            className={fieldClassName}
                            maxLength="500"
                            onChange={(event) =>
                                form.setData('judul', event.target.value)
                            }
                            value={form.data.judul}
                        />
                    </Field>

                    <Field
                        error={form.errors.abstrak}
                        label="Abstrak"
                        required
                    >
                        <textarea
                            className={`${fieldClassName} min-h-36 resize-y`}
                            onChange={(event) =>
                                form.setData('abstrak', event.target.value)
                            }
                            rows="6"
                            value={form.data.abstrak}
                        />
                    </Field>

                    <Field
                        error={form.errors.kata_kunci}
                        label="Kata Kunci"
                        required
                    >
                        <input
                            className={fieldClassName}
                            maxLength="255"
                            onChange={(event) =>
                                form.setData('kata_kunci', event.target.value)
                            }
                            placeholder="Contoh: repositori, pendidikan, aplikasi"
                            value={form.data.kata_kunci}
                        />
                        <span className="-mt-1 text-xs font-normal text-[var(--text-secondary)]">
                            Pisahkan setiap kata kunci dengan koma.
                        </span>
                    </Field>

                    <div className="grid gap-5 sm:grid-cols-2">
                        <Field
                            error={form.errors.bidang_ilmu_id}
                            label="Bidang Ilmu"
                            required
                        >
                            <select
                                className={fieldClassName}
                                onChange={(event) =>
                                    form.setData(
                                        'bidang_ilmu_id',
                                        event.target.value,
                                    )
                                }
                                value={form.data.bidang_ilmu_id}
                            >
                                <option value="">Pilih bidang ilmu</option>
                                {bidangIlmus.map((bidang) => (
                                    <option key={bidang.id} value={bidang.id}>
                                        {bidang.nama_bidang}
                                    </option>
                                ))}
                            </select>
                        </Field>
                        <Field
                            error={form.errors.jenis_publikasi_id}
                            label="Jenis Publikasi"
                            required
                        >
                            <select
                                className={fieldClassName}
                                onChange={(event) =>
                                    form.setData(
                                        'jenis_publikasi_id',
                                        event.target.value,
                                    )
                                }
                                value={form.data.jenis_publikasi_id}
                            >
                                <option value="">Pilih jenis publikasi</option>
                                {jenisPublikasis.map((jenis) => (
                                    <option key={jenis.id} value={jenis.id}>
                                        {jenis.nama_jenis}
                                    </option>
                                ))}
                            </select>
                        </Field>
                    </div>

                    <div className="grid gap-5 sm:grid-cols-2">
                        <Field
                            error={form.errors.penerbit_jurnal_id}
                            label="Penerbit Jurnal (Opsional)"
                        >
                            <select
                                className={fieldClassName}
                                onChange={(event) =>
                                    form.setData(
                                        'penerbit_jurnal_id',
                                        event.target.value,
                                    )
                                }
                                value={form.data.penerbit_jurnal_id}
                            >
                                <option value="">Tidak dicantumkan</option>
                                {penerbitJurnals.map((penerbit) => (
                                    <option
                                        key={penerbit.id}
                                        value={penerbit.id}
                                    >
                                        {penerbit.nama_jurnal}
                                    </option>
                                ))}
                            </select>
                        </Field>
                        <Field
                            error={form.errors.tahun_terbit}
                            label="Tahun Terbit"
                            required
                        >
                            <input
                                className={fieldClassName}
                                max={new Date().getFullYear() + 1}
                                min="2000"
                                onChange={(event) =>
                                    form.setData(
                                        'tahun_terbit',
                                        event.target.value,
                                    )
                                }
                                type="number"
                                value={form.data.tahun_terbit}
                            />
                        </Field>
                    </div>

                    <div className="grid gap-5 sm:grid-cols-2">
                        <Field error={form.errors.doi} label="DOI (Opsional)">
                            <input
                                className={fieldClassName}
                                maxLength="150"
                                onChange={(event) =>
                                    form.setData('doi', event.target.value)
                                }
                                value={form.data.doi}
                            />
                        </Field>
                        <Field
                            error={form.errors.url_publikasi}
                            label="URL Publikasi (Opsional)"
                        >
                            <input
                                className={fieldClassName}
                                maxLength="500"
                                onChange={(event) =>
                                    form.setData(
                                        'url_publikasi',
                                        event.target.value,
                                    )
                                }
                                placeholder="https://"
                                type="url"
                                value={form.data.url_publikasi}
                            />
                        </Field>
                    </div>
                </section>

                <section className="grid gap-5 rounded-2xl border border-[var(--border-color)] bg-[var(--bg-surface)] p-5">
                    <header>
                        <h2 className="text-lg font-bold">
                            Bagian 2 — Penulis & Urutan
                        </h2>
                        <p className="mt-1 text-sm text-[var(--text-secondary)]">
                            Pengunggah wajib tercantum. Rekan penulis akan
                            menerima notifikasi Klaim Publikasi.
                        </p>
                    </header>

                    {form.errors.authors && (
                        <p className="text-sm font-medium text-rose-600">
                            {form.errors.authors}
                        </p>
                    )}

                    <ol className="grid gap-3">
                        {form.data.authors.map((author, index) => {
                            const user = users.find(
                                (candidate) =>
                                    Number(candidate.id) ===
                                    Number(author.user_id),
                            );

                            return (
                                <li
                                    className="flex flex-wrap items-center gap-3 rounded-xl border border-[var(--border-color)] bg-[var(--bg-subtle)] p-3"
                                    key={author.user_id}
                                >
                                    <span className="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-[var(--color-primary-soft)] text-sm font-bold text-[var(--color-primary)]">
                                        {index + 1}
                                    </span>
                                    <div className="min-w-0 flex-1">
                                        <p className="truncate text-sm font-semibold">
                                            {user?.name || 'Pengguna'}
                                            {Number(author.user_id) ===
                                                Number(currentUserId) && (
                                                <span className="ml-2 text-xs font-medium text-[var(--text-secondary)]">
                                                    (Anda)
                                                </span>
                                            )}
                                        </p>
                                        <p className="mt-0.5 text-xs text-[var(--text-secondary)]">
                                            {roleLabel(user?.role)}
                                            {user?.identifier
                                                ? ` · ${user.identifier}`
                                                : ''}
                                        </p>
                                    </div>
                                    <div className="flex items-center gap-1">
                                        <button
                                            aria-label={`Naikkan ${user?.name || 'penulis'}`}
                                            className="rounded-lg p-2 text-[var(--text-secondary)] transition hover:bg-[var(--bg-surface)] disabled:opacity-40"
                                            disabled={index === 0}
                                            onClick={() =>
                                                reorderAuthor(index, -1)
                                            }
                                            type="button"
                                        >
                                            <ArrowUp
                                                aria-hidden="true"
                                                size={16}
                                            />
                                        </button>
                                        <button
                                            aria-label={`Turunkan ${user?.name || 'penulis'}`}
                                            className="rounded-lg p-2 text-[var(--text-secondary)] transition hover:bg-[var(--bg-surface)] disabled:opacity-40"
                                            disabled={
                                                index ===
                                                form.data.authors.length - 1
                                            }
                                            onClick={() =>
                                                reorderAuthor(index, 1)
                                            }
                                            type="button"
                                        >
                                            <ArrowDown
                                                aria-hidden="true"
                                                size={16}
                                            />
                                        </button>
                                        {Number(author.user_id) !==
                                            Number(currentUserId) && (
                                            <button
                                                aria-label={`Hapus ${user?.name || 'penulis'} dari daftar`}
                                                className="rounded-lg p-2 text-rose-600 transition hover:bg-rose-50"
                                                onClick={() =>
                                                    removeAuthor(author.user_id)
                                                }
                                                type="button"
                                            >
                                                <Trash2
                                                    aria-hidden="true"
                                                    size={16}
                                                />
                                            </button>
                                        )}
                                    </div>
                                </li>
                            );
                        })}
                    </ol>

                    <div className="grid gap-2">
                        <label
                            className="text-sm font-semibold"
                            htmlFor="coauthor-search"
                        >
                            Cari & Tambah Rekan Penulis
                        </label>
                        <div className="relative">
                            <Search
                                aria-hidden="true"
                                className="absolute left-3 top-3.5 text-[var(--text-secondary)]"
                                size={17}
                            />
                            <input
                                autoComplete="off"
                                className={`${fieldClassName} pl-10`}
                                id="coauthor-search"
                                onChange={(event) =>
                                    setAuthorSearch(event.target.value)
                                }
                                placeholder="Cari nama, NIM, NIDN, atau peran..."
                                value={authorSearch}
                            />
                        </div>
                        {authorSearch.trim() !== '' && (
                            <ul className="grid max-h-56 gap-1 overflow-y-auto rounded-xl border border-[var(--border-color)] p-1">
                                {searchableUsers.slice(0, 8).map((user) => (
                                    <li key={user.id}>
                                        <button
                                            className="flex w-full items-center justify-between gap-3 rounded-lg px-3 py-2 text-left transition hover:bg-[var(--bg-subtle)]"
                                            onClick={() => addAuthor(user)}
                                            type="button"
                                        >
                                            <span>
                                                <span className="block text-sm font-semibold">
                                                    {user.name}
                                                </span>
                                                <span className="text-xs text-[var(--text-secondary)]">
                                                    {user.identifier || '—'} ·{' '}
                                                    {roleLabel(user.role)}
                                                </span>
                                            </span>
                                            <span className="text-xs font-semibold text-[var(--color-primary)]">
                                                Tambahkan
                                            </span>
                                        </button>
                                    </li>
                                ))}
                                {searchableUsers.length === 0 && (
                                    <li className="px-3 py-3 text-sm text-[var(--text-secondary)]">
                                        Tidak ada rekan penulis yang cocok.
                                    </li>
                                )}
                            </ul>
                        )}
                    </div>
                </section>

                <section className="grid gap-5 rounded-2xl border border-[var(--border-color)] bg-[var(--bg-surface)] p-5">
                    <header>
                        <h2 className="text-lg font-bold">
                            Bagian 3 — Lampiran Dokumen PDF
                        </h2>
                        <p className="mt-1 text-sm text-[var(--text-secondary)]">
                            Setiap berkas PDF maksimal 10 MB.
                        </p>
                    </header>

                    {isEdit && publikasi.dokumens.length > 0 && (
                        <div className="grid gap-3">
                            <h3 className="text-sm font-semibold">
                                Dokumen tersimpan
                            </h3>
                            {publikasi.dokumens.map((document) => {
                                const isRemoved = removedDocuments.includes(
                                    document.id,
                                );

                                return (
                                    <div
                                        className={`flex flex-wrap items-center gap-3 rounded-xl border p-3 ${
                                            isRemoved
                                                ? 'border-rose-200 bg-rose-50 opacity-70'
                                                : 'border-[var(--border-color)] bg-[var(--bg-subtle)]'
                                        }`}
                                        key={document.id}
                                    >
                                        <FileText
                                            aria-hidden="true"
                                            className="shrink-0 text-[var(--color-primary)]"
                                            size={20}
                                        />
                                        <div className="min-w-0 flex-1">
                                            <p className="truncate text-sm font-semibold">
                                                {document.nama_file}
                                            </p>
                                            <p className="text-xs text-[var(--text-secondary)]">
                                                {
                                                    documentTypes.find(
                                                        (type) =>
                                                            type.value ===
                                                            document.tipe_dokumen,
                                                    )?.label
                                                }
                                            </p>
                                        </div>
                                        <div className="flex gap-2">
                                            {!isRemoved && (
                                                <>
                                                    <button
                                                        className="rounded-lg border border-[var(--border-color)] px-3 py-2 text-xs font-semibold"
                                                        onClick={() =>
                                                            openDocument(
                                                                document.id,
                                                                'preview',
                                                            )
                                                        }
                                                        type="button"
                                                    >
                                                        Pratinjau
                                                    </button>
                                                    <button
                                                        className="rounded-lg border border-[var(--border-color)] px-3 py-2 text-xs font-semibold"
                                                        onClick={() =>
                                                            openDocument(
                                                                document.id,
                                                                'download',
                                                            )
                                                        }
                                                        type="button"
                                                    >
                                                        Unduh
                                                    </button>
                                                </>
                                            )}
                                            <button
                                                className={`rounded-lg px-3 py-2 text-xs font-semibold ${
                                                    isRemoved
                                                        ? 'text-[var(--color-primary)]'
                                                        : 'text-rose-700'
                                                }`}
                                                onClick={() =>
                                                    toggleDocumentDeletion(
                                                        document.id,
                                                    )
                                                }
                                                type="button"
                                            >
                                                {isRemoved
                                                    ? 'Batalkan'
                                                    : 'Tandai hapus'}
                                            </button>
                                        </div>
                                    </div>
                                );
                            })}
                        </div>
                    )}

                    <label className="grid cursor-pointer justify-items-center gap-2 rounded-2xl border border-dashed border-[var(--border-color)] bg-[var(--bg-subtle)] px-5 py-8 text-center transition hover:border-[var(--color-primary)]">
                        <FilePlus2
                            aria-hidden="true"
                            className="text-[var(--color-primary)]"
                            size={26}
                        />
                        <span className="text-sm font-semibold">
                            Pilih satu atau beberapa dokumen PDF
                        </span>
                        <span className="text-xs text-[var(--text-secondary)]">
                            Maksimal 10 MB per berkas
                        </span>
                        <input
                            accept=".pdf,application/pdf"
                            className="sr-only"
                            multiple
                            onChange={addDocuments}
                            type="file"
                        />
                    </label>

                    {form.errors.dokumens && (
                        <p className="text-sm font-medium text-rose-600">
                            {form.errors.dokumens}
                        </p>
                    )}
                    {form.data.dokumens.map((document, index) => (
                        <div
                            className="grid gap-3 rounded-xl border border-[var(--border-color)] p-3 sm:grid-cols-[minmax(0,1fr)_auto_auto]"
                            key={`${document.file.name}-${document.file.lastModified}-${index}`}
                        >
                            <div className="min-w-0">
                                <p className="truncate text-sm font-semibold">
                                    {document.file.name}
                                </p>
                                <p className="text-xs text-[var(--text-secondary)]">
                                    {fileSize(document.file)}
                                </p>
                                {form.errors[`dokumens.${index}.file`] && (
                                    <p className="mt-1 text-xs text-rose-600">
                                        {
                                            form.errors[
                                                `dokumens.${index}.file`
                                            ]
                                        }
                                    </p>
                                )}
                            </div>
                            <select
                                aria-label={`Jenis dokumen ${document.file.name}`}
                                className={`${fieldClassName} min-w-48 py-2 text-xs`}
                                onChange={(event) =>
                                    setDocumentType(index, event.target.value)
                                }
                                value={document.tipe_dokumen}
                            >
                                {documentTypes.map((type) => (
                                    <option key={type.value} value={type.value}>
                                        {type.label}
                                    </option>
                                ))}
                            </select>
                            <button
                                aria-label={`Hapus berkas ${document.file.name}`}
                                className="grid h-10 w-10 place-items-center rounded-xl text-rose-600 transition hover:bg-rose-50"
                                onClick={() =>
                                    form.setData(
                                        'dokumens',
                                        form.data.dokumens.filter(
                                            (_, fileIndex) =>
                                                fileIndex !== index,
                                        ),
                                    )
                                }
                                type="button"
                            >
                                <Trash2 aria-hidden="true" size={17} />
                            </button>
                        </div>
                    ))}

                    {form.progress && (
                        <div className="grid gap-2">
                            <div className="flex justify-between text-xs text-[var(--text-secondary)]">
                                <span>Mengunggah dokumen...</span>
                                <span>{form.progress.percentage}%</span>
                            </div>
                            <progress
                                className="h-2 w-full accent-[var(--color-primary)]"
                                max="100"
                                value={form.progress.percentage}
                            />
                        </div>
                    )}
                </section>

                <div className="flex items-start gap-2 rounded-xl bg-[var(--bg-subtle)] p-4 text-xs leading-relaxed text-[var(--text-secondary)]">
                    <Info
                        aria-hidden="true"
                        className="mt-0.5 shrink-0 text-[var(--color-primary)]"
                        size={16}
                    />
                    {isEdit && publikasi.status_validasi === 'revisi'
                        ? 'Simpan perbaikan akan mengirim ulang publikasi ke antrean validasi admin.'
                        : 'Dengan mengirim formulir ini, publikasi akan masuk ke antrean validasi admin.'}
                </div>

                <button
                    className="inline-flex items-center justify-center gap-2 rounded-xl bg-[var(--color-primary)] px-5 py-3 font-semibold text-white transition hover:bg-[var(--color-primary-hover)] disabled:cursor-not-allowed disabled:opacity-60 xl:hidden"
                    disabled={form.processing}
                    type="submit"
                >
                    <Upload aria-hidden="true" size={18} />
                    {form.processing
                        ? 'Menyimpan...'
                        : isEdit
                          ? 'Simpan Perubahan'
                          : 'Kirim Publikasi'}
                </button>
            </form>

            </div>
        </AuthenticatedLayout>
    );
}
