import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import StatusBadge from '@/Components/StatusBadge';
import { Head, Link } from '@inertiajs/react';
import {
    ArrowLeft,
    Download,
    ExternalLink,
    FileText,
} from 'lucide-react';

const documentTypeLabels = {
    naskah_artikel: 'Naskah Artikel',
    letter_of_acceptance: 'Letter of Acceptance (LoA)',
    lampiran: 'Lampiran Pendukung',
};

function openDocument(url, preview = false) {
    if (preview) {
        window.open(url, '_blank', 'noopener,noreferrer');

        return;
    }

    window.location.assign(url);
}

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
    return (
        <AuthenticatedLayout breadcrumb="Detail Publikasi Dosen">
            <Head title={publikasi.judul} />

            <div className="grid gap-6">
                <header className="grid gap-3">
                    <Link
                        className="inline-flex w-fit items-center gap-2 text-sm font-semibold text-[var(--text-secondary)] transition hover:text-[var(--color-primary)]"
                        href={route('dosen.publikasi.index')}
                    >
                        <ArrowLeft aria-hidden="true" size={17} />
                        Kembali ke Publikasi Dosen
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

                {publikasi.catatan && (
                    <section className="rounded-2xl border border-[var(--border-color)] bg-[var(--bg-subtle)] p-5">
                        <h2 className="font-bold">Catatan Validasi</h2>
                        <p className="mt-2 whitespace-pre-line text-sm leading-relaxed text-[var(--text-secondary)]">
                            {publikasi.catatan}
                        </p>
                    </section>
                )}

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
                            Urutan sesuai susunan penulis karya ilmiah.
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
                        <h2 className="text-lg font-bold">Dokumen Publikasi</h2>
                        <p className="mt-1 text-sm text-[var(--text-secondary)]">
                            Pratinjau dan unduh berkas PDF yang dilampirkan.
                        </p>
                    </div>
                    {publikasi.dokumens.length ? (
                        <ul className="grid gap-3">
                            {publikasi.dokumens.map((document) => (
                                <li
                                    className="flex flex-wrap items-center gap-3 rounded-xl border border-[var(--border-color)] p-3"
                                    key={document.id}
                                >
                                    <FileText
                                        aria-hidden="true"
                                        className="shrink-0 text-[var(--color-primary)]"
                                        size={21}
                                    />
                                    <div className="min-w-0 flex-1">
                                        <p className="truncate text-sm font-semibold">{document.nama_file}</p>
                                        <p className="text-xs text-[var(--text-secondary)]">
                                            {documentTypeLabels[document.tipe_dokumen] ||
                                                document.tipe_dokumen}
                                        </p>
                                    </div>
                                    <div className="flex gap-2">
                                        <button
                                            className="rounded-xl border border-[var(--border-color)] px-3 py-2 text-xs font-semibold transition hover:border-[var(--color-primary)] hover:text-[var(--color-primary)]"
                                            onClick={() => openDocument(document.preview_url, true)}
                                            type="button"
                                        >
                                            Pratinjau PDF
                                        </button>
                                        <button
                                            className="inline-flex items-center gap-1.5 rounded-xl border border-[var(--border-color)] px-3 py-2 text-xs font-semibold transition hover:border-[var(--color-primary)] hover:text-[var(--color-primary)]"
                                            onClick={() => openDocument(document.download_url)}
                                            type="button"
                                        >
                                            <Download aria-hidden="true" size={14} />
                                            Unduh
                                        </button>
                                    </div>
                                </li>
                            ))}
                        </ul>
                    ) : (
                        <p className="rounded-xl bg-[var(--bg-subtle)] p-4 text-sm text-[var(--text-secondary)]">
                            Belum ada dokumen publikasi.
                        </p>
                    )}
                </section>
            </div>
        </AuthenticatedLayout>
    );
}
