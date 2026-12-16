import {
    ArrowLeft,
    BookMarked,
    Check,
    Clipboard,
    ExternalLink,
    FileText,
    Quote,
} from 'lucide-react';
import { Link } from '@inertiajs/react';
import { useState } from 'react';
import PublicLayout from '@/Layouts/PublicLayout';

function formatApaCitation(publication) {
    const authors = publication.authors.map((author) => author.name).join(', ');
    const journal = publication.penerbit_jurnal?.nama_jurnal;
    const source = publication.doi
        ? `https://doi.org/${publication.doi}`
        : publication.url_publikasi;

    return [
        `${authors || 'Penulis tidak diketahui'} (${publication.tahun_terbit}).`,
        `${publication.judul}.`,
        journal ? `${journal}.` : '',
        source || '',
    ]
        .filter(Boolean)
        .join(' ');
}

function formatBibtexCitation(publication) {
    const authorList = publication.authors
        .map((author) => author.name.replace(/[{}]/g, ''))
        .join(' and ');
    const citeKey = `${publication.authors[0]?.name || 'replika'}${publication.tahun_terbit}`
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .replace(/[^a-zA-Z0-9]/g, '');
    const journal = publication.penerbit_jurnal?.nama_jurnal;

    return [
        `@article{${citeKey},`,
        `  author = {${authorList}},`,
        `  title = {${publication.judul.replace(/[{}]/g, '')}},`,
        `  journal = {${(journal || '').replace(/[{}]/g, '')}},`,
        `  year = {${publication.tahun_terbit}},`,
        publication.doi ? `  doi = {${publication.doi}},` : '',
        publication.url_publikasi
            ? `  url = {${publication.url_publikasi}},`
            : '',
        '}',
    ]
        .filter(Boolean)
        .join('\n');
}

export default function Show({ publikasi }) {
    const [citationFormat, setCitationFormat] = useState('apa');
    const [copyState, setCopyState] = useState('');
    const keywords = publikasi.kata_kunci
        .split(',')
        .map((keyword) => keyword.trim())
        .filter(Boolean);
    const citation =
        citationFormat === 'apa'
            ? formatApaCitation(publikasi)
            : formatBibtexCitation(publikasi);

    async function copyCitation() {
        try {
            await navigator.clipboard.writeText(citation);
            setCopyState('Tersalin!');
        } catch (error) {
            console.error('Sitasi tidak dapat disalin.', error);
            setCopyState('Gagal menyalin sitasi.');
        }

        window.setTimeout(() => setCopyState(''), 2500);
    }

    return (
        <div className="grid gap-8">
            <nav aria-label="Breadcrumb" className="flex flex-wrap items-center gap-2 text-sm text-[var(--text-secondary)]">
                <Link className="transition hover:text-[var(--color-primary)]" href={route('home')}>
                    Beranda
                </Link>
                <span aria-hidden="true">›</span>
                <Link className="transition hover:text-[var(--color-primary)]" href={route('katalog.index')}>
                    Katalog
                </Link>
                <span aria-hidden="true">›</span>
                <span aria-current="page" className="font-medium text-[var(--text-primary)]">
                    Detail
                </span>
            </nav>

            <article className="grid gap-8">
                <header className="border-b border-[var(--border-color)] pb-7">
                    <div className="flex flex-wrap gap-2">
                        <span className="rounded-full bg-[var(--color-primary-soft)] px-3 py-1.5 text-xs font-semibold text-[var(--color-primary)]">
                            {publikasi.jenis_publikasi}
                        </span>
                        <span className="rounded-full bg-[var(--bg-subtle)] px-3 py-1.5 text-xs font-medium text-[var(--text-secondary)]">
                            {publikasi.bidang_ilmu}
                        </span>
                        {publikasi.penerbit_jurnal?.akreditasi && (
                            <span className="rounded-full bg-emerald-50 px-3 py-1.5 text-xs font-semibold text-emerald-700">
                                {publikasi.penerbit_jurnal.akreditasi}
                            </span>
                        )}
                        <span className="rounded-full bg-[var(--bg-subtle)] px-3 py-1.5 text-xs font-medium text-[var(--text-secondary)]">
                            Tahun {publikasi.tahun_terbit}
                        </span>
                    </div>
                    <h1 className="mt-5 max-w-4xl text-3xl font-bold leading-tight tracking-tight sm:text-4xl">
                        {publikasi.judul}
                    </h1>
                    <div className="mt-5 flex flex-wrap gap-x-5 gap-y-3">
                        {publikasi.authors.map((author) => (
                            <div className="flex items-start gap-3" key={author.id}>
                                <span className="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-[var(--color-primary-soft)] text-xs font-bold text-[var(--color-primary)]">
                                    {author.name
                                        .split(/\s+/)
                                        .slice(0, 2)
                                        .map((part) => part[0])
                                        .join('')
                                        .toUpperCase()}
                                </span>
                                <span>
                                    <span className="block text-sm font-semibold">
                                        {author.name}
                                    </span>
                                    <span className="mt-0.5 block text-xs capitalize text-[var(--text-secondary)]">
                                        {author.role}
                                        {author.identifier
                                            ? ` · ${author.identifier}`
                                            : ''}
                                    </span>
                                </span>
                            </div>
                        ))}
                    </div>
                </header>

                <div className="grid items-start gap-8 xl:grid-cols-[minmax(0,1fr)_340px]">
                    <div className="grid gap-8">
                        <section>
                            <h2 className="flex items-center gap-2 text-xl font-bold">
                                <FileText
                                    aria-hidden="true"
                                    className="text-[var(--color-primary)]"
                                    size={20}
                                />
                                Abstrak
                            </h2>
                            <p className="mt-4 whitespace-pre-line text-sm leading-8 text-[var(--text-secondary)] sm:text-base">
                                {publikasi.abstrak}
                            </p>
                        </section>

                        <section>
                            <h2 className="text-sm font-bold">Kata kunci</h2>
                            <div className="mt-3 flex flex-wrap gap-2">
                                {keywords.map((keyword) => (
                                    <Link
                                        className="rounded-full border border-[var(--border-color)] px-3 py-1.5 text-xs font-medium text-[var(--text-secondary)] transition hover:border-[var(--color-primary)] hover:text-[var(--color-primary)]"
                                        href={route('katalog.index', { q: keyword })}
                                        key={keyword}
                                    >
                                        {keyword}
                                    </Link>
                                ))}
                            </div>
                        </section>

                        <section className="theme-card rounded-3xl border p-5 sm:p-6">
                            <div className="flex flex-wrap items-center justify-between gap-4">
                                <h2 className="flex items-center gap-2 text-lg font-bold">
                                    <Quote
                                        aria-hidden="true"
                                        className="text-[var(--color-primary)]"
                                        size={19}
                                    />
                                    Sitasi
                                </h2>
                                <div
                                    aria-label="Format sitasi"
                                    className="flex rounded-xl bg-[var(--bg-subtle)] p-1"
                                    role="tablist"
                                >
                                    {[
                                        { id: 'apa', label: 'APA 7th' },
                                        { id: 'bibtex', label: 'BibTeX' },
                                    ].map((format) => (
                                        <button
                                            aria-selected={citationFormat === format.id}
                                            className={`rounded-lg px-3 py-2 text-xs font-semibold transition ${
                                                citationFormat === format.id
                                                    ? 'bg-[var(--bg-surface)] text-[var(--color-primary)] shadow-sm'
                                                    : 'text-[var(--text-secondary)]'
                                            }`}
                                            onClick={() => setCitationFormat(format.id)}
                                            role="tab"
                                            type="button"
                                            key={format.id}
                                        >
                                            {format.label}
                                        </button>
                                    ))}
                                </div>
                            </div>
                            <pre className="mt-4 overflow-x-auto whitespace-pre-wrap break-words rounded-2xl bg-[var(--bg-subtle)] p-4 text-xs leading-6 text-[var(--text-secondary)]">
                                {citation}
                            </pre>
                            <div className="mt-4 flex flex-wrap items-center gap-3">
                                <button
                                    className="inline-flex items-center gap-2 rounded-xl bg-[var(--color-primary)] px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-[var(--color-primary-hover)] active:scale-[0.98]"
                                    onClick={copyCitation}
                                    type="button"
                                >
                                    {copyState === 'Tersalin!' ? (
                                        <Check aria-hidden="true" size={16} />
                                    ) : (
                                        <Clipboard aria-hidden="true" size={16} />
                                    )}
                                    Salin Sitasi
                                </button>
                                {copyState && (
                                    <span aria-live="polite" className="text-sm text-[var(--text-secondary)]">
                                        {copyState}
                                    </span>
                                )}
                            </div>
                        </section>

                        <section>
                            <h2 className="flex items-center gap-2 text-xl font-bold">
                                <BookMarked
                                    aria-hidden="true"
                                    className="text-[var(--color-primary)]"
                                    size={20}
                                />
                                Dokumen Publikasi
                            </h2>
                            {publikasi.dokumens.length > 0 ? (
                                <div className="mt-4 grid gap-5">
                                    {publikasi.dokumens.map((document) => (
                                        <article
                                            className="theme-card overflow-hidden rounded-3xl border"
                                            key={document.id}
                                        >
                                            <div className="flex flex-wrap items-center justify-between gap-3 border-b border-[var(--border-color)] p-4">
                                                <div>
                                                    <h3 className="text-sm font-semibold">
                                                        {document.nama_file}
                                                    </h3>
                                                    <p className="mt-1 text-xs capitalize text-[var(--text-secondary)]">
                                                        {document.tipe_dokumen.replaceAll('_', ' ')}
                                                    </p>
                                                </div>
                                                <a
                                                    className="inline-flex items-center gap-2 rounded-xl bg-[var(--color-primary)] px-4 py-2.5 text-xs font-semibold text-white transition hover:bg-[var(--color-primary-hover)]"
                                                    href={document.download_url}
                                                >
                                                    Unduh PDF
                                                    <ExternalLink aria-hidden="true" size={14} />
                                                </a>
                                            </div>
                                            <iframe
                                                className="h-[480px] w-full bg-white sm:h-[620px]"
                                                loading="lazy"
                                                src={document.preview_url}
                                                title={`Pratinjau ${document.nama_file}`}
                                            />
                                        </article>
                                    ))}
                                </div>
                            ) : (
                                <p className="mt-4 rounded-2xl border border-dashed border-[var(--border-color)] p-5 text-sm text-[var(--text-secondary)]">
                                    Dokumen publikasi belum tersedia.
                                </p>
                            )}
                        </section>
                    </div>

                    <aside className="theme-card grid gap-5 rounded-3xl border p-5 xl:sticky xl:top-28">
                        <h2 className="text-lg font-bold">Informasi Publikasi</h2>
                        <dl className="grid gap-4 text-sm">
                            <div>
                                <dt className="text-xs text-[var(--text-secondary)]">
                                    Jurnal Penerbit
                                </dt>
                                <dd className="mt-1 font-semibold">
                                    {publikasi.penerbit_jurnal?.nama_jurnal || 'Tidak dicantumkan'}
                                </dd>
                                {publikasi.penerbit_jurnal?.institusi && (
                                    <dd className="mt-1 text-xs text-[var(--text-secondary)]">
                                        {publikasi.penerbit_jurnal.institusi}
                                    </dd>
                                )}
                            </div>
                            <div>
                                <dt className="text-xs text-[var(--text-secondary)]">DOI</dt>
                                <dd className="mt-1 break-all font-medium">
                                    {publikasi.doi ? (
                                        <a
                                            className="text-[var(--color-primary)] hover:underline"
                                            href={`https://doi.org/${publikasi.doi}`}
                                            rel="noreferrer"
                                            target="_blank"
                                        >
                                            {publikasi.doi}
                                        </a>
                                    ) : (
                                        'Tidak tersedia'
                                    )}
                                </dd>
                            </div>
                            {publikasi.url_publikasi && (
                                <div>
                                    <dt className="text-xs text-[var(--text-secondary)]">
                                        Tautan publikasi
                                    </dt>
                                    <dd className="mt-1">
                                        <a
                                            className="inline-flex items-center gap-1 break-all font-medium text-[var(--color-primary)] hover:underline"
                                            href={publikasi.url_publikasi}
                                            rel="noreferrer"
                                            target="_blank"
                                        >
                                            Buka laman publikasi
                                            <ExternalLink aria-hidden="true" size={14} />
                                        </a>
                                    </dd>
                                </div>
                            )}
                            <div className="border-t border-[var(--border-color)] pt-4">
                                <dt className="text-xs text-[var(--text-secondary)]">
                                    Status Repositori
                                </dt>
                                <dd className="mt-1 inline-flex items-center gap-2 font-semibold text-emerald-700">
                                    <span className="h-2 w-2 rounded-full bg-emerald-500" />
                                    Tervalidasi
                                </dd>
                            </div>
                        </dl>
                        <Link
                            className="inline-flex items-center justify-center gap-2 rounded-xl border border-[var(--border-color)] px-4 py-3 text-sm font-semibold transition hover:border-[var(--color-primary)] hover:text-[var(--color-primary)]"
                            href={route('katalog.index')}
                        >
                            <ArrowLeft aria-hidden="true" size={16} />
                            Kembali ke Katalog
                        </Link>
                    </aside>
                </div>
            </article>
        </div>
    );
}

Show.layout = (page) => <PublicLayout>{page}</PublicLayout>;
