import { Head, Link, router } from '@inertiajs/react';
import {
    ArrowLeft,
    ArrowRight,
    CalendarDays,
    CheckCircle2,
    Download,
    FileText,
    Pencil,
    Trash2,
    UserRound,
} from 'lucide-react';
import PublicationNavigation, {
    PublicationStatus,
    primary,
    secondary,
    type PublicationRow,
    type PublicationType,
} from '@/components/admin/publications/publication-navigation';
import PublicationStepper from '@/components/admin/publications/publication-stepper';
import PublicationDocumentPreview from '@/components/publications/publication-document-preview';
import PublicationAccordionSection from '@/components/publications/publication-accordion-section';

type Props = {
    publicationType: PublicationType;
    success: string | null;
    publication: PublicationRow & {
        abstract: string | null;
        keywords: string[];
        publication_year: number | null;
        approved_at: string | null;
        published_at: string | null;
        published_by: string | null;
        consent_recorded_by: string | null;
        consent_recorded_at: string | null;
        can_edit: boolean;
        can_delete: boolean;
        wizard_url: string | null;
        delete_url: string | null;
        is_owner: boolean;
    };
    fields: { id: number; name: string; is_active: boolean }[];
    metadata: Record<string, string | number | null>;
    authors: {
        id: number;
        name: string;
        affiliation: string | null;
        author_order: number;
        is_internal: boolean;
        is_owner: boolean;
        is_corresponding: boolean;
    }[];
    documents: {
        id: number;
        category: string;
        original_name: string;
        mime_type: string;
        size: number;
        current_version: number;
        preview_url: string;
        download_url: string;
    }[];
    history: {
        id: number;
        from: string | null;
        to: string;
        actor: string;
        note: string | null;
        created_at: string | null;
    }[];
};

function ValueGrid({
    values,
}: {
    values: Record<string, string | number | null>;
}) {
    const entries = Object.entries(values).filter(
        ([, value]) => value !== null && value !== '',
    );

    if (entries.length === 0) {
        return (
            <p className="text-sm text-replika-accent">Belum ada informasi.</p>
        );
    }

    return (
        <dl className="grid gap-x-6 gap-y-5 sm:grid-cols-2">
            {entries.map(([label, value]) => (
                <div
                    key={label}
                    className={
                        label.includes('Abstrak') ||
                        label.includes('Deskripsi') ||
                        label.includes('Pemegang hak') ||
                        label.includes('jurnal') ||
                        label.startsWith('URL')
                            ? 'sm:col-span-2'
                            : ''
                    }
                >
                    <dt className="text-xs font-bold text-replika-accent">
                        {label}
                    </dt>
                    <dd className="mt-1 text-sm font-semibold break-words whitespace-pre-wrap text-replika-accent-4">
                        {String(value)}
                    </dd>
                </div>
            ))}
        </dl>
    );
}

function formatSize(bytes: number): string {
    return bytes >= 1024 * 1024
        ? `${(bytes / (1024 * 1024)).toLocaleString('id-ID', { maximumFractionDigits: 2 })} MB`
        : `${(bytes / 1024).toLocaleString('id-ID', { maximumFractionDigits: 1 })} KB`;
}

export default function AcademicPublicationShow({
    publicationType,
    success,
    publication,
    fields,
    metadata,
    authors,
    documents,
    history,
}: Props) {
    const draft = publication.status === 'draft';
    const tab = draft ? 'draft' : 'list';

    function deleteDraft() {
        if (
            publication.delete_url &&
            window.confirm(
                'Hapus draft ini? Draft akan diarsipkan dan riwayatnya tetap tersimpan.',
            )
        ) {
            router.delete(publication.delete_url, { preserveScroll: true });
        }
    }

    return (
        <>
            <Head title={`Detail ${publicationType.label}`} />
            <PublicationNavigation publicationType={publicationType} tab={tab}>
                <div className="space-y-5">
                    {success && (
                        <p
                            role="status"
                            className="rounded-xl border border-emerald-200 bg-emerald-50 p-3 text-sm font-semibold text-emerald-800"
                        >
                            {success}
                        </p>
                    )}

                    <section className="space-y-4">
                        <Link
                            href={
                                draft
                                    ? publicationType.draft_url
                                    : publicationType.list_url
                            }
                            className={secondary}
                        >
                            <ArrowLeft size={16} /> Kembali
                        </Link>

                        <div className="flex flex-wrap items-start justify-between gap-4">
                            <div className="min-w-0">
                                <p className="text-xs font-bold tracking-wide text-replika-accent uppercase">
                                    Nomor permohonan{' '}
                                    {publication.reference_number}
                                </p>
                                <h2 className="mt-1 text-xl font-black break-words text-replika-accent-4 sm:text-2xl">
                                    {publication.title ||
                                        `Draft ${publicationType.label} tanpa judul`}
                                </h2>
                                <div className="mt-3 flex flex-wrap items-center gap-3">
                                    <PublicationStatus
                                        publication={publication}
                                    />
                                    <span className="text-xs text-replika-accent">
                                        Diperbarui{' '}
                                        {publication.updated_at || '—'}
                                    </span>
                                </div>
                            </div>

                            <div className="flex flex-wrap gap-2">
                                {publication.can_edit &&
                                    publication.wizard_url && (
                                        <Link
                                            href={publication.wizard_url}
                                            className={primary}
                                        >
                                            <Pencil size={16} />
                                            {publication.status ===
                                            'revision_required'
                                                ? 'Perbaiki Pengajuan'
                                                : 'Lanjutkan Pengisian'}
                                            <ArrowRight size={16} />
                                        </Link>
                                    )}
                                {publication.can_delete &&
                                    publication.delete_url && (
                                        <button
                                            type="button"
                                            onClick={deleteDraft}
                                            className={`${secondary} text-rose-700`}
                                        >
                                            <Trash2 size={16} /> Hapus Draft
                                        </button>
                                    )}
                            </div>
                        </div>

                        {publication.can_edit && (
                            <div className="space-y-3 border-y border-replika-surface-alt py-4">
                                <div>
                                    <p className="text-sm font-bold text-replika-accent-4">
                                        Progres pengisian
                                    </p>
                                    <p className="mt-1 text-xs text-replika-accent">
                                        Progres menunjukkan langkah terakhir
                                        yang dibuka, bukan bukti kelengkapan.
                                    </p>
                                </div>
                                <PublicationStepper
                                    currentStep={publication.current_step}
                                />
                            </div>
                        )}
                    </section>

                    <section className="divide-y divide-replika-surface-alt border-y border-replika-surface-alt">
                        <PublicationAccordionSection
                            title="Informasi Pengajuan"
                            description="Judul, ringkasan, tahun, dan bidang keilmuan."
                            defaultOpen
                        >
                            <ValueGrid
                                values={{
                                    'Judul publikasi': publication.title,
                                    'Abstrak / Deskripsi': publication.abstract,
                                    'Kata kunci':
                                        publication.keywords.join(', ') || null,
                                    'Tahun publikasi':
                                        publication.publication_year,
                                    'Pemilik pengajuan': publication.owner,
                                    'Pembuat draft': publication.creator,
                                    Diperbarui: publication.updated_at,
                                }}
                            />
                            <div className="mt-5">
                                <p className="text-xs font-bold text-replika-accent">
                                    Bidang keilmuan
                                </p>
                                {fields.length > 0 ? (
                                    <div className="mt-2 flex flex-wrap gap-2">
                                        {fields.map((field) => (
                                            <span
                                                key={field.id}
                                                className="rounded-full bg-replika-background-alt px-3 py-1.5 text-xs font-semibold text-replika-accent-4"
                                            >
                                                {field.name}
                                                {!field.is_active &&
                                                    ' · Nonaktif (historis)'}
                                            </span>
                                        ))}
                                    </div>
                                ) : (
                                    <p className="mt-1 text-sm text-replika-accent">
                                        Belum ada bidang keilmuan.
                                    </p>
                                )}
                            </div>
                        </PublicationAccordionSection>

                        <PublicationAccordionSection
                            title="Metadata Publikasi"
                            description={`Rincian metadata ${publicationType.label.toLowerCase()}.`}
                        >
                            <ValueGrid values={metadata} />
                        </PublicationAccordionSection>

                        <PublicationAccordionSection
                            title="Data Penulis / Pencipta"
                            description={`${authors.length} penulis tercatat dalam pengajuan.`}
                        >
                            {authors.length === 0 ? (
                                <p className="text-sm text-replika-accent">
                                    Belum ada data penulis.
                                </p>
                            ) : (
                                <ol className="space-y-3">
                                    {authors.map((author) => (
                                        <li
                                            key={author.id}
                                            className="flex items-start gap-3"
                                        >
                                            <span className="grid size-8 shrink-0 place-items-center rounded-full bg-replika-background-alt text-sm font-black text-replika-accent-5">
                                                {author.author_order}
                                            </span>
                                            <div className="min-w-0 flex-1">
                                                <p className="text-sm font-bold break-words text-replika-accent-4">
                                                    {author.name}
                                                </p>
                                                <p className="mt-1 text-xs text-replika-accent">
                                                    {author.affiliation ||
                                                        'Afiliasi tidak dicantumkan'}
                                                </p>
                                                <div className="mt-2 flex flex-wrap gap-2">
                                                    {author.is_owner && (
                                                        <span className="rounded-full bg-blue-50 px-2.5 py-1 text-[11px] font-bold text-blue-700">
                                                            Pemilik pengajuan
                                                        </span>
                                                    )}
                                                    <span className="rounded-full bg-slate-100 px-2.5 py-1 text-[11px] font-semibold text-slate-600">
                                                        {author.is_internal
                                                            ? 'Penulis internal'
                                                            : 'Penulis eksternal'}
                                                    </span>
                                                    {author.is_corresponding && (
                                                        <span className="rounded-full bg-emerald-50 px-2.5 py-1 text-[11px] font-bold text-emerald-700">
                                                            Corresponding author
                                                        </span>
                                                    )}
                                                </div>
                                            </div>
                                        </li>
                                    ))}
                                </ol>
                            )}
                        </PublicationAccordionSection>

                        <PublicationAccordionSection
                            title="Lampiran Dokumen"
                            description={`${documents.length} dokumen tersimpan. File tetap privat dan hanya dapat diakses pengguna yang berwenang.`}
                        >
                            {documents.length === 0 ? (
                                <p className="text-sm text-replika-accent">
                                    Belum ada dokumen yang diunggah.
                                </p>
                            ) : (
                                <div className="space-y-4">
                                    {documents.map((document) => (
                                        <article
                                            key={document.id}
                                            className="rounded-xl border border-replika-surface-alt p-4"
                                        >
                                            <div className="flex flex-wrap items-start justify-between gap-3">
                                                <div className="flex min-w-0 items-start gap-3">
                                                    <FileText
                                                        size={22}
                                                        className="mt-0.5 shrink-0 text-replika-accent-5"
                                                    />
                                                    <div className="min-w-0">
                                                        <p className="text-sm font-bold break-words text-replika-accent-4">
                                                            {
                                                                document.original_name
                                                            }
                                                        </p>
                                                        <p className="mt-1 text-xs text-replika-accent">
                                                            {document.category}{' '}
                                                            · Versi{' '}
                                                            {
                                                                document.current_version
                                                            }{' '}
                                                            ·{' '}
                                                            {formatSize(
                                                                document.size,
                                                            )}
                                                        </p>
                                                    </div>
                                                </div>
                                                <a
                                                    href={document.download_url}
                                                    className={secondary}
                                                >
                                                    <Download size={15} /> Unduh
                                                </a>
                                            </div>
                                            <PublicationDocumentPreview
                                                fileName={
                                                    document.original_name
                                                }
                                                mimeType={document.mime_type}
                                                previewUrl={
                                                    document.preview_url
                                                }
                                            />
                                        </article>
                                    ))}
                                </div>
                            )}
                        </PublicationAccordionSection>

                        <PublicationAccordionSection
                            title="Riwayat Status"
                            description="Kronologi perubahan status, aktor, catatan, dan waktu."
                        >
                            {history.length === 0 ? (
                                <p className="text-sm text-replika-accent">
                                    Riwayat status belum tersedia.
                                </p>
                            ) : (
                                <ol className="space-y-4">
                                    {history.map((item, index) => (
                                        <li
                                            key={item.id}
                                            className="relative flex gap-3"
                                        >
                                            <div className="flex flex-col items-center">
                                                <span className="grid size-8 shrink-0 place-items-center rounded-full bg-replika-background-alt text-replika-accent-5">
                                                    {index ===
                                                    history.length - 1 ? (
                                                        <CheckCircle2
                                                            size={17}
                                                        />
                                                    ) : (
                                                        <CalendarDays
                                                            size={16}
                                                        />
                                                    )}
                                                </span>
                                                {index < history.length - 1 && (
                                                    <span className="mt-1 min-h-7 w-px flex-1 bg-replika-surface-alt" />
                                                )}
                                            </div>
                                            <div className="min-w-0 flex-1 pb-3">
                                                <p className="text-sm font-bold text-replika-accent-4">
                                                    {item.from
                                                        ? `${item.from} → `
                                                        : ''}
                                                    {item.to}
                                                </p>
                                                <p className="mt-1 text-xs text-replika-accent">
                                                    {item.actor} ·{' '}
                                                    {item.created_at ||
                                                        'Waktu tidak tersedia'}
                                                </p>
                                                {item.note && (
                                                    <p className="mt-2 rounded-lg bg-replika-background-alt p-3 text-sm whitespace-pre-wrap text-replika-accent-4">
                                                        {item.note}
                                                    </p>
                                                )}
                                            </div>
                                        </li>
                                    ))}
                                </ol>
                            )}
                        </PublicationAccordionSection>

                        <PublicationAccordionSection
                            title="Informasi Persetujuan"
                            description="Informasi persetujuan penulis dan keputusan Admin."
                        >
                            <ValueGrid
                                values={{
                                    'Status pengajuan':
                                        publication.status_label,
                                    'Disetujui pada': publication.approved_at,
                                    'Tampil di katalog sejak':
                                        publication.published_at,
                                    'Diterbitkan oleh':
                                        publication.published_by,
                                    'Persetujuan penulis dicatat oleh':
                                        publication.consent_recorded_by,
                                    'Persetujuan penulis dicatat pada':
                                        publication.consent_recorded_at,
                                }}
                            />
                        </PublicationAccordionSection>
                    </section>

                    {!publication.is_owner &&
                        publication.status !== 'draft' && (
                            <p className="flex items-start gap-2 text-xs text-replika-accent">
                                <UserRound
                                    size={15}
                                    className="mt-0.5 shrink-0"
                                />
                                Anda melihat publikasi ini sebagai co-author.
                                Akses pengubahan tetap berada pada pemilik
                                pengajuan dan Admin.
                            </p>
                        )}
                </div>
            </PublicationNavigation>
        </>
    );
}
