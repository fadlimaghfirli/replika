import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import InputError from '@/Components/InputError';
import StatusBadge from '@/Components/StatusBadge';
import { Head, Link, useForm } from '@inertiajs/react';
import {
    ArrowLeft,
    Check,
    Download,
    ExternalLink,
    FileText,
    RotateCcw,
} from 'lucide-react';
import { useState } from 'react';

const documentTypeLabels = {
    naskah_artikel: 'Naskah Artikel',
    letter_of_acceptance: 'Letter of Acceptance (LoA)',
    lampiran: 'Lampiran Pendukung',
};

function MetadataItem({ label, children }) {
    return (
        <div className="grid gap-1">
            <dt className="text-xs font-semibold uppercase tracking-wide text-[var(--text-secondary)]">
                {label}
            </dt>
            <dd className="break-words text-sm font-medium">{children || '—'}</dd>
        </div>
    );
}

export default function Show({ publikasi }) {
    const form = useForm({
        status_validasi: 'approved',
        catatan: publikasi.catatan || '',
    });
    const [selectedDocumentId, setSelectedDocumentId] = useState(
        publikasi.dokumens[0]?.id ?? '',
    );
    const selectedDocument = publikasi.dokumens.find(
        (document) => document.id === Number(selectedDocumentId),
    );

    const rightSidebar = (
        <section className="rounded-2xl border border-[var(--border-color)] bg-[var(--bg-surface)] p-4 xl:sticky xl:top-4">
            <h2 className="font-bold">Panel Keputusan Validasi</h2>
            <form
                className="mt-4 grid gap-4"
                onSubmit={(event) => {
                    event.preventDefault();
                    form.patch(
                        route('admin.validasi.update', publikasi.id),
                        { preserveScroll: true },
                    );
                }}
            >
                <fieldset className="grid gap-3">
                    <legend className="mb-2 text-xs font-semibold uppercase tracking-wide text-[var(--text-secondary)]">
                        Pilih Keputusan
                    </legend>
                    {[
                        {
                            value: 'approved',
                            label: 'Approve (Terbitkan)',
                            detail: 'Publikasi layak ditampilkan pada katalog.',
                            Icon: Check,
                            selectedClassName:
                                'border-emerald-300 bg-emerald-50',
                        },
                        {
                            value: 'revisi',
                            label: 'Revisi (Kembalikan ke Mahasiswa)',
                            detail: 'Mahasiswa perlu memperbaiki ajuan.',
                            Icon: RotateCcw,
                            selectedClassName:
                                'border-rose-300 bg-rose-50',
                        },
                    ].map(
                        ({
                            value,
                            label,
                            detail,
                            Icon,
                            selectedClassName,
                        }) => (
                        <label
                            className={`flex cursor-pointer gap-3 rounded-xl border p-3 transition ${
                                form.data.status_validasi === value
                                    ? selectedClassName
                                    : 'border-[var(--border-color)] hover:bg-[var(--bg-subtle)]'
                            }`}
                            key={value}
                        >
                            <input
                                checked={form.data.status_validasi === value}
                                className="mt-1 accent-[var(--color-primary)]"
                                name="status_validasi"
                                onChange={() =>
                                    form.setData('status_validasi', value)
                                }
                                type="radio"
                                value={value}
                            />
                            <span className="min-w-0 flex-1">
                                <span className="flex items-center gap-2 text-sm font-semibold">
                                    <Icon aria-hidden="true" size={16} />
                                    {label}
                                </span>
                                <span className="mt-1 block text-xs leading-relaxed text-[var(--text-secondary)]">
                                    {detail}
                                </span>
                            </span>
                        </label>
                        ),
                    )}
                    <InputError message={form.errors.status_validasi} />
                </fieldset>

                <label className="grid gap-2 text-sm font-semibold">
                    Catatan Evaluasi
                    <textarea
                        className="min-h-32 w-full resize-y rounded-xl border border-[var(--border-color)] bg-[var(--bg-surface)] px-3 py-3 text-sm font-normal outline-none focus:border-[var(--color-primary)] focus:ring-2 focus:ring-[var(--color-primary)]/15"
                        maxLength={2000}
                        onChange={(event) =>
                            form.setData('catatan', event.target.value)
                        }
                        placeholder={
                            form.data.status_validasi === 'revisi'
                                ? 'Jelaskan perbaikan yang perlu dilakukan...'
                                : 'Opsional'
                        }
                        required={form.data.status_validasi === 'revisi'}
                        value={form.data.catatan}
                    />
                    <span className="text-xs font-normal text-[var(--text-secondary)]">
                        {form.data.catatan.length}/2000 karakter
                    </span>
                    <InputError message={form.errors.catatan} />
                </label>

                <button
                    className="w-full rounded-2xl bg-[var(--color-primary)] py-3.5 font-semibold text-white shadow-sm transition hover:bg-[var(--color-primary-hover)] disabled:cursor-not-allowed disabled:opacity-60"
                    disabled={form.processing}
                    type="submit"
                >
                    {form.processing ? 'Menyimpan...' : 'Simpan Keputusan'}
                </button>
            </form>
        </section>
    );

    return (
        <AuthenticatedLayout
            breadcrumb="Pemeriksaan Publikasi"
            rightSidebar={rightSidebar}
        >
            <Head title={`Validasi — ${publikasi.judul}`} />

            <div className="grid gap-6">
                <header className="grid gap-3">
                    <Link
                        className="inline-flex w-fit items-center gap-2 text-sm font-semibold text-[var(--text-secondary)] transition hover:text-[var(--color-primary)]"
                        href={route('admin.validasi.index')}
                    >
                        <ArrowLeft aria-hidden="true" size={17} />
                        Kembali ke Daftar Ajuan
                    </Link>
                    <div className="flex flex-wrap items-center gap-2">
                        <StatusBadge status={publikasi.status_validasi} />
                        <span className="rounded-full bg-[var(--bg-subtle)] px-3 py-1 text-xs font-medium text-[var(--text-secondary)]">
                            {publikasi.jenis_publikasi}
                        </span>
                    </div>
                    <h1 className="text-2xl font-bold tracking-tight">
                        {publikasi.judul}
                    </h1>
                </header>

                <section className="grid gap-5 rounded-2xl border border-[var(--border-color)] bg-[var(--bg-surface)] p-5">
                    <h2 className="text-lg font-bold">Metadata Publikasi</h2>
                    <dl className="grid gap-x-6 gap-y-5 sm:grid-cols-2">
                        <MetadataItem label="Bidang Ilmu">{publikasi.bidang_ilmu}</MetadataItem>
                        <MetadataItem label="Jenis Publikasi">{publikasi.jenis_publikasi}</MetadataItem>
                        <MetadataItem label="Tahun Terbit">{publikasi.tahun_terbit}</MetadataItem>
                        <MetadataItem label="Penerbit Jurnal">{publikasi.penerbit_jurnal}</MetadataItem>
                        <MetadataItem label="Akreditasi">{publikasi.akreditasi}</MetadataItem>
                        <MetadataItem label="Institusi Penerbit">{publikasi.institusi_penerbit}</MetadataItem>
                        <MetadataItem label="DOI">
                            {publikasi.doi ? (
                                <a
                                    className="break-all text-[var(--color-primary)] underline"
                                    href={`https://doi.org/${publikasi.doi}`}
                                    rel="noreferrer"
                                    target="_blank"
                                >
                                    {publikasi.doi}
                                </a>
                            ) : null}
                        </MetadataItem>
                        <MetadataItem label="URL Publikasi">
                            {publikasi.url_publikasi ? (
                                <a
                                    className="inline-flex items-center gap-1 break-all text-[var(--color-primary)] underline"
                                    href={publikasi.url_publikasi}
                                    rel="noreferrer"
                                    target="_blank"
                                >
                                    Buka laman publikasi
                                    <ExternalLink aria-hidden="true" size={14} />
                                </a>
                            ) : null}
                        </MetadataItem>
                    </dl>
                    <div className="grid gap-2 border-t border-[var(--border-color)] pt-5">
                        <h3 className="text-sm font-bold">Abstrak</h3>
                        <p className="whitespace-pre-line text-sm leading-7 text-[var(--text-secondary)]">
                            {publikasi.abstrak}
                        </p>
                    </div>
                    <div className="grid gap-2">
                        <h3 className="text-sm font-bold">Kata Kunci</h3>
                        <ul className="flex flex-wrap gap-2">
                            {publikasi.kata_kunci
                                .split(',')
                                .map((keyword) => keyword.trim())
                                .filter(Boolean)
                                .map((keyword) => (
                                    <li
                                        className="rounded-full bg-[var(--color-primary-soft)] px-3 py-1 text-xs font-medium text-[var(--color-primary)]"
                                        key={keyword}
                                    >
                                        {keyword}
                                    </li>
                                ))}
                        </ul>
                    </div>
                </section>

                <section className="grid gap-4 rounded-2xl border border-[var(--border-color)] bg-[var(--bg-surface)] p-5">
                    <div>
                        <h2 className="text-lg font-bold">Daftar Penulis</h2>
                        <p className="mt-1 text-sm text-[var(--text-secondary)]">
                            Periksa urutan dan status klaim masing-masing penulis.
                        </p>
                    </div>
                    <ol className="grid gap-3">
                        {publikasi.authors.map((author) => (
                            <li
                                className="flex flex-wrap items-center gap-3 rounded-xl border border-[var(--border-color)] p-3"
                                key={author.id}
                            >
                                <span className="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-[var(--bg-subtle)] text-sm font-bold text-[var(--text-secondary)]">
                                    {author.urutan_author}
                                </span>
                                <div className="min-w-0 flex-1">
                                    <p className="truncate text-sm font-semibold">{author.name}</p>
                                    <p className="mt-0.5 text-xs text-[var(--text-secondary)]">
                                        {author.role === 'dosen' ? 'Dosen' : 'Mahasiswa'}
                                        {author.identifier ? ` · ${author.identifier}` : ''}
                                    </p>
                                </div>
                                <StatusBadge status={author.status_klaim} type="status_klaim" />
                            </li>
                        ))}
                    </ol>
                </section>

                <section className="grid gap-4 rounded-2xl border border-[var(--border-color)] bg-[var(--bg-surface)] p-5">
                    <div>
                        <h2 className="text-lg font-bold">Pratinjau Dokumen PDF</h2>
                        <p className="mt-1 text-sm text-[var(--text-secondary)]">
                            Tinjau berkas asli sebelum memberikan keputusan.
                        </p>
                    </div>
                    {publikasi.dokumens.length > 1 && (
                        <label className="grid max-w-lg gap-2 text-sm font-semibold">
                            Pilih dokumen
                            <select
                                className="rounded-xl border border-[var(--border-color)] bg-[var(--bg-surface)] px-3 py-3 text-sm font-normal"
                                onChange={(event) =>
                                    setSelectedDocumentId(event.target.value)
                                }
                                value={selectedDocumentId}
                            >
                                {publikasi.dokumens.map((document) => (
                                    <option key={document.id} value={document.id}>
                                        {document.nama_file} ·{' '}
                                        {documentTypeLabels[document.tipe_dokumen] ||
                                            document.tipe_dokumen}
                                    </option>
                                ))}
                            </select>
                        </label>
                    )}
                    {selectedDocument ? (
                        <>
                            <iframe
                                className="h-[520px] w-full rounded-xl border border-[var(--border-color)] bg-[var(--bg-subtle)]"
                                src={selectedDocument.preview_url}
                                title={`Pratinjau ${selectedDocument.nama_file}`}
                            />
                            <div className="flex flex-wrap gap-2">
                                <a
                                    className="inline-flex items-center gap-2 rounded-xl border border-[var(--border-color)] px-4 py-2.5 text-sm font-semibold transition hover:border-[var(--color-primary)] hover:text-[var(--color-primary)]"
                                    href={selectedDocument.preview_url}
                                    rel="noreferrer"
                                    target="_blank"
                                >
                                    <ExternalLink aria-hidden="true" size={16} />
                                    Buka Tab Baru
                                </a>
                                <a
                                    className="inline-flex items-center gap-2 rounded-xl border border-[var(--border-color)] px-4 py-2.5 text-sm font-semibold transition hover:border-[var(--color-primary)] hover:text-[var(--color-primary)]"
                                    href={selectedDocument.download_url}
                                >
                                    <Download aria-hidden="true" size={16} />
                                    Unduh PDF
                                </a>
                            </div>
                        </>
                    ) : (
                        <div className="grid min-h-56 place-items-center rounded-xl border border-dashed border-[var(--border-color)] bg-[var(--bg-subtle)] p-5 text-center">
                            <div>
                                <FileText
                                    aria-hidden="true"
                                    className="mx-auto text-[var(--text-secondary)]"
                                    size={30}
                                />
                                <p className="mt-3 text-sm text-[var(--text-secondary)]">
                                    Belum ada dokumen PDF terlampir.
                                </p>
                            </div>
                        </div>
                    )}
                </section>
            </div>
        </AuthenticatedLayout>
    );
}
