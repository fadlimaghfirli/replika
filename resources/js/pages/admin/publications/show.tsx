import { Head, Link, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import {
    ArrowLeft,
    ArrowRight,
    CheckCircle2,
    Download,
    Globe,
    Pencil,
    XCircle,
} from 'lucide-react';
import PublicationStepper from '@/components/admin/publications/publication-stepper';
import PublicationDocumentPreview from '@/components/publications/publication-document-preview';
import PublicationAccordionSection from '@/components/publications/publication-accordion-section';
import PublicationNavigation, {
    PublicationStatus,
    primary,
    secondary,
    type PublicationRow,
    type PublicationType,
} from '@/components/admin/publications/publication-navigation';

type WorkflowTarget = { value: string; label: string };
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
        can_edit: boolean;
        wizard_url: string;
    };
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
        size: number;
        current_version: number;
        mime_type: string;
        preview_url: string;
        download_url: string;
        versions: {
            id: number;
            version: number;
            original_name: string;
            size: number;
            reason: string;
            created_at: string | null;
            download_url: string;
        }[];
    }[];
    history: {
        id: number;
        from: string | null;
        to: string;
        actor: string;
        note: string | null;
        created_at: string | null;
    }[];
    activityHistory: {
        id: number;
        event: string;
        actor: string;
        note: string | null;
        created_at: string | null;
        changes: {
            before: Record<string, unknown>;
            after: Record<string, unknown>;
        } | null;
    }[];
    workflow: {
        expected_status: string;
        expected_log_id: number | null;
        validation_targets: WorkflowTarget[];
        can_validate: boolean;
        validate_url: string;
        can_publish: boolean;
        can_unpublish: boolean;
        can_correct: boolean;
        correction_url: string;
        publish_url: string;
        unpublish_url: string;
    };
};

const section =
    'space-y-3 rounded-replika-20 border border-replika-surface-alt p-4 sm:p-6';
const control =
    'w-full rounded-xl border border-replika-surface-alt bg-white px-3 py-2.5 text-sm outline-none focus:border-replika-accent-5 focus:ring-2 focus:ring-blue-100 disabled:opacity-60';

function ErrorList({ errors }: { errors: Record<string, string> }) {
    const entries = Object.entries(errors);
    if (entries.length === 0) return null;

    return (
        <div
            role="alert"
            className="rounded-xl border border-rose-200 bg-rose-50 p-3 text-sm text-rose-800"
        >
            <ul className="list-disc space-y-1 pl-5">
                {entries.map(([key, message]) => (
                    <li key={key}>{message}</li>
                ))}
            </ul>
        </div>
    );
}

export default function ShowPublication({
    publicationType,
    success,
    publication,
    metadata,
    authors,
    documents,
    history,
    activityHistory,
    workflow,
}: Props) {
    const draft = publication.status === 'draft';
    const returnUrl = draft
        ? publicationType.draft_url
        : publicationType.list_url;
    const validation = useForm({
        expected_status: workflow.expected_status,
        expected_log_id: workflow.expected_log_id ?? 0,
        target_status: workflow.validation_targets[0]?.value ?? '',
        note: '',
    });
    const publish = useForm({ note: '' });
    const unpublish = useForm({ note: '' });

    function validate(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        if (!validation.processing && validation.data.target_status) {
            validation.patch(workflow.validate_url, { preserveScroll: true });
        }
    }

    return (
        <>
            <Head title={`Detail ${publicationType.label}`} />
            <PublicationNavigation
                publicationType={publicationType}
                tab={draft ? 'draft' : 'list'}
            >
                <div className="space-y-5">
                    {success && (
                        <p
                            role="status"
                            className="rounded-xl border border-emerald-200 bg-emerald-50 p-3 text-sm font-semibold text-emerald-800"
                        >
                            {success}
                        </p>
                    )}
                    <section className={section}>
                        <Link href={returnUrl} className={secondary}>
                            <ArrowLeft size={16} /> Kembali
                        </Link>
                        <div className="flex flex-wrap items-start justify-between gap-3">
                            <div className="min-w-0">
                                <p className="text-xs font-bold text-slate-500">
                                    Nomor permohonan{' '}
                                    {publication.reference_number}
                                </p>
                                <h2 className="mt-1 text-xl font-black wrap-anywhere">
                                    {publication.title || 'Draft tanpa judul'}
                                </h2>
                            </div>
                            <div className="flex flex-wrap items-center gap-2">
                                <PublicationStatus publication={publication} />
                                {workflow.can_correct && (
                                    <Link
                                        href={workflow.correction_url}
                                        className={primary}
                                    >
                                        <Pencil size={16} /> Koreksi Publikasi
                                    </Link>
                                )}
                            </div>
                        </div>
                        {publication.can_edit && (
                            <div className="space-y-3 rounded-xl bg-slate-50 p-4">
                                <p className="text-sm font-bold">
                                    Progres tersimpan: langkah{' '}
                                    {publication.current_step} dari 5
                                </p>
                                <PublicationStepper
                                    currentStep={publication.current_step}
                                />
                                <p className="text-xs text-slate-600">
                                    Progres bukan bukti kelengkapan data.
                                </p>
                                <Link
                                    href={publication.wizard_url}
                                    className={primary}
                                >
                                    <Pencil size={16} /> Lanjutkan Pengisian{' '}
                                    <ArrowRight size={16} />
                                </Link>
                            </div>
                        )}
                        <dl className="grid gap-4 text-sm sm:grid-cols-2">
                            {[
                                [
                                    'Pemilik',
                                    publication.owner || 'Belum dipilih',
                                ],
                                ['Pembuat', publication.creator],
                                [
                                    'Tahun publikasi',
                                    publication.publication_year ?? '—',
                                ],
                                ['Diperbarui', publication.updated_at || '—'],
                                [
                                    'Kata kunci',
                                    publication.keywords.join(', ') || '—',
                                ],
                                [
                                    'Disetujui pada',
                                    publication.approved_at || '—',
                                ],
                            ].map(([label, value]) => (
                                <div key={label}>
                                    <dt className="font-semibold text-slate-500">
                                        {label}
                                    </dt>
                                    <dd className="mt-1 font-bold wrap-anywhere">
                                        {value}
                                    </dd>
                                </div>
                            ))}
                            <div className="sm:col-span-2">
                                <dt className="font-semibold text-slate-500">
                                    Abstrak / Deskripsi
                                </dt>
                                <dd className="mt-1 wrap-anywhere whitespace-pre-wrap">
                                    {publication.abstract || 'Belum diisi'}
                                </dd>
                            </div>
                        </dl>
                    </section>

                    <section className="divide-y divide-replika-surface-alt border-y border-replika-surface-alt">
                        {workflow.can_validate &&
                            workflow.validation_targets.length > 0 && (
                                <PublicationAccordionSection
                                    title="Validasi Admin"
                                    description={`Status saat ini: ${publication.status_label}. Setiap keputusan dicatat dalam riwayat status.`}
                                    id="validasi-admin"
                                    defaultOpen
                                >
                                    <form
                                        className="space-y-3"
                                        onSubmit={validate}
                                    >
                                        <label className="block space-y-1 text-sm font-bold">
                                            Tindakan
                                            <select
                                                className={control}
                                                value={
                                                    validation.data
                                                        .target_status
                                                }
                                                onChange={(event) =>
                                                    validation.setData(
                                                        'target_status',
                                                        event.target.value,
                                                    )
                                                }
                                                disabled={validation.processing}
                                            >
                                                {workflow.validation_targets.map(
                                                    (target) => (
                                                        <option
                                                            key={target.value}
                                                            value={target.value}
                                                        >
                                                            {target.label}
                                                        </option>
                                                    ),
                                                )}
                                            </select>
                                        </label>
                                        <label className="block space-y-1 text-sm font-bold">
                                            Catatan validasi
                                            <textarea
                                                className={control}
                                                rows={3}
                                                maxLength={5000}
                                                placeholder="Wajib diisi untuk permintaan revisi atau penolakan."
                                                value={validation.data.note}
                                                onChange={(event) =>
                                                    validation.setData(
                                                        'note',
                                                        event.target.value,
                                                    )
                                                }
                                                disabled={validation.processing}
                                            />
                                        </label>
                                        <ErrorList errors={validation.errors} />
                                        <button
                                            type="submit"
                                            className={primary}
                                            disabled={
                                                validation.processing ||
                                                !validation.data.target_status
                                            }
                                        >
                                            <CheckCircle2 size={16} />{' '}
                                            {validation.processing
                                                ? 'Menyimpan...'
                                                : 'Simpan Keputusan'}
                                        </button>
                                    </form>
                                </PublicationAccordionSection>
                            )}

                        {(workflow.can_publish ||
                            workflow.can_unpublish ||
                            publication.published_at) && (
                            <PublicationAccordionSection
                                title="Visibilitas Katalog"
                                description="Persetujuan dan penerbitan ke katalog merupakan tindakan terpisah."
                                defaultOpen={
                                    workflow.can_publish ||
                                    workflow.can_unpublish
                                }
                            >
                                <div className="flex flex-wrap items-center justify-between gap-2">
                                    <span
                                        className={`rounded-full px-3 py-1 text-xs font-bold ${publication.published_at ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-600'}`}
                                    >
                                        {publication.published_at
                                            ? 'Tampil di katalog'
                                            : 'Belum dipublikasikan'}
                                    </span>
                                </div>
                                {publication.published_at && (
                                    <p className="text-sm text-slate-600">
                                        Diterbitkan oleh{' '}
                                        {publication.published_by || '—'} pada{' '}
                                        {publication.published_at}.
                                    </p>
                                )}
                                {workflow.can_publish && (
                                    <form
                                        className="space-y-2"
                                        onSubmit={(event) => {
                                            event.preventDefault();
                                            publish.post(workflow.publish_url, {
                                                preserveScroll: true,
                                            });
                                        }}
                                    >
                                        <label className="block space-y-1 text-sm font-bold">
                                            Catatan penerbitan (opsional)
                                            <textarea
                                                className={control}
                                                rows={2}
                                                value={publish.data.note}
                                                onChange={(event) =>
                                                    publish.setData(
                                                        'note',
                                                        event.target.value,
                                                    )
                                                }
                                                maxLength={5000}
                                            />
                                        </label>
                                        <ErrorList errors={publish.errors} />
                                        <button
                                            type="submit"
                                            className={primary}
                                            disabled={publish.processing}
                                        >
                                            <Globe size={16} />{' '}
                                            {publish.processing
                                                ? 'Menerbitkan...'
                                                : 'Terbitkan ke Katalog'}
                                        </button>
                                    </form>
                                )}
                                {workflow.can_unpublish && (
                                    <form
                                        className="space-y-2 border-t border-replika-surface-alt pt-3"
                                        onSubmit={(event) => {
                                            event.preventDefault();
                                            unpublish.delete(
                                                workflow.unpublish_url,
                                                { preserveScroll: true },
                                            );
                                        }}
                                    >
                                        <label className="block space-y-1 text-sm font-bold">
                                            Alasan menyembunyikan (opsional)
                                            <textarea
                                                className={control}
                                                rows={2}
                                                value={unpublish.data.note}
                                                onChange={(event) =>
                                                    unpublish.setData(
                                                        'note',
                                                        event.target.value,
                                                    )
                                                }
                                                maxLength={5000}
                                            />
                                        </label>
                                        <ErrorList errors={unpublish.errors} />
                                        <button
                                            type="submit"
                                            className={secondary}
                                            disabled={unpublish.processing}
                                        >
                                            <XCircle size={16} />{' '}
                                            {unpublish.processing
                                                ? 'Memproses...'
                                                : 'Sembunyikan dari Katalog'}
                                        </button>
                                    </form>
                                )}
                            </PublicationAccordionSection>
                        )}

                        <PublicationAccordionSection
                            title="Metadata Publikasi"
                            description={`Rincian metadata ${publicationType.label.toLowerCase()}.`}
                        >
                            <dl className="grid gap-4 text-sm sm:grid-cols-2">
                                {Object.entries(metadata).map(
                                    ([label, value]) => (
                                        <div key={label}>
                                            <dt className="font-semibold text-slate-500">
                                                {label}
                                            </dt>
                                            <dd className="mt-1 wrap-anywhere whitespace-pre-wrap">
                                                {value === null || value === ''
                                                    ? '—'
                                                    : value}
                                            </dd>
                                        </div>
                                    ),
                                )}
                            </dl>
                        </PublicationAccordionSection>

                        <PublicationAccordionSection
                            title="Daftar Penulis"
                            description={`${authors.length} penulis tercatat dalam pengajuan.`}
                        >
                            {authors.length === 0 ? (
                                <p className="text-sm text-slate-500">
                                    Belum ada data penulis.
                                </p>
                            ) : (
                                <ol className="divide-y divide-replika-surface-alt">
                                    {authors.map((author) => (
                                        <li
                                            key={author.id}
                                            className="flex items-start gap-3 py-3"
                                        >
                                            <span className="grid size-8 shrink-0 place-items-center rounded-full bg-slate-100 text-sm font-black">
                                                {author.author_order}
                                            </span>
                                            <div className="min-w-0 flex-1">
                                                <p className="text-sm font-bold">
                                                    {author.name}
                                                </p>
                                                <p className="text-sm text-slate-500">
                                                    {author.affiliation ||
                                                        'Afiliasi belum diisi'}
                                                </p>
                                                <p className="mt-1 text-xs font-semibold text-replika-accent-5">
                                                    {[
                                                        author.is_internal
                                                            ? 'Internal'
                                                            : 'Eksternal',
                                                        author.is_owner
                                                            ? 'Pemilik pengajuan'
                                                            : '',
                                                        author.is_corresponding
                                                            ? 'Corresponding author'
                                                            : '',
                                                    ]
                                                        .filter(Boolean)
                                                        .join(' · ')}
                                                </p>
                                            </div>
                                        </li>
                                    ))}
                                </ol>
                            )}
                        </PublicationAccordionSection>

                        <PublicationAccordionSection
                            title="Dokumen Publikasi"
                            description={`${documents.length} dokumen tersimpan. Berkas hanya dapat diakses pengguna yang berwenang.`}
                        >
                            {documents.length === 0 ? (
                                <p className="text-sm text-slate-500">
                                    Belum ada dokumen.
                                </p>
                            ) : (
                                <ul className="divide-y divide-replika-surface-alt">
                                    {documents.map((document) => (
                                        <li
                                            key={document.id}
                                            className="flex flex-wrap items-center gap-3 py-3"
                                        >
                                            <div className="min-w-0 flex-1">
                                                <p className="text-sm font-bold wrap-anywhere">
                                                    {document.original_name}
                                                </p>
                                                <p className="text-xs text-slate-500">
                                                    {document.category} · Versi{' '}
                                                    {document.current_version} ·{' '}
                                                    {(
                                                        document.size / 1024
                                                    ).toLocaleString('id-ID', {
                                                        maximumFractionDigits: 1,
                                                    })}{' '}
                                                    KiB
                                                </p>
                                                <PublicationDocumentPreview
                                                    fileName={
                                                        document.original_name
                                                    }
                                                    mimeType={
                                                        document.mime_type
                                                    }
                                                    previewUrl={
                                                        document.preview_url
                                                    }
                                                />
                                                {document.versions.length >
                                                    0 && (
                                                    <details className="mt-2 text-xs">
                                                        <summary className="cursor-pointer font-semibold text-replika-accent-5">
                                                            Arsip{' '}
                                                            {
                                                                document
                                                                    .versions
                                                                    .length
                                                            }{' '}
                                                            versi sebelumnya
                                                        </summary>
                                                        <ul className="mt-2 space-y-1">
                                                            {document.versions.map(
                                                                (version) => (
                                                                    <li
                                                                        key={
                                                                            version.id
                                                                        }
                                                                        className="flex flex-wrap items-center gap-2"
                                                                    >
                                                                        <span>
                                                                            Versi{' '}
                                                                            {
                                                                                version.version
                                                                            }
                                                                            :{' '}
                                                                            {
                                                                                version.original_name
                                                                            }
                                                                        </span>
                                                                        <a
                                                                            href={
                                                                                version.download_url
                                                                            }
                                                                            className="font-bold text-replika-accent-5"
                                                                        >
                                                                            Unduh
                                                                            arsip
                                                                        </a>
                                                                    </li>
                                                                ),
                                                            )}
                                                        </ul>
                                                    </details>
                                                )}
                                            </div>
                                            <a
                                                href={document.download_url}
                                                className={secondary}
                                            >
                                                <Download size={15} /> Unduh
                                            </a>
                                        </li>
                                    ))}
                                </ul>
                            )}
                        </PublicationAccordionSection>

                        <PublicationAccordionSection
                            title="Riwayat Status"
                            description="Kronologi perubahan status, aktor, catatan, dan waktu."
                            id="riwayat-status"
                        >
                            <div className="overflow-x-auto rounded-xl border border-replika-surface-alt">
                                <table className="w-full min-w-[650px] text-left text-sm">
                                    <thead className="bg-slate-50 text-xs font-bold text-slate-600">
                                        <tr>
                                            {[
                                                'Waktu',
                                                'Status asal',
                                                'Status tujuan',
                                                'Aktor',
                                                'Catatan',
                                            ].map((label) => (
                                                <th
                                                    key={label}
                                                    scope="col"
                                                    className="p-3"
                                                >
                                                    {label}
                                                </th>
                                            ))}
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y divide-replika-surface-alt">
                                        {history.length === 0 ? (
                                            <tr>
                                                <td
                                                    colSpan={5}
                                                    className="p-5 text-center text-slate-500"
                                                >
                                                    Belum ada riwayat status.
                                                </td>
                                            </tr>
                                        ) : (
                                            history.map((log) => (
                                                <tr key={log.id}>
                                                    <td className="p-3 whitespace-nowrap">
                                                        {log.created_at || '—'}
                                                    </td>
                                                    <td className="p-3">
                                                        {log.from || '—'}
                                                    </td>
                                                    <td className="p-3 font-bold">
                                                        {log.to}
                                                    </td>
                                                    <td className="p-3">
                                                        {log.actor}
                                                    </td>
                                                    <td className="max-w-80 p-3 wrap-anywhere whitespace-pre-wrap">
                                                        {log.note || '—'}
                                                    </td>
                                                </tr>
                                            ))
                                        )}
                                    </tbody>
                                </table>
                            </div>
                        </PublicationAccordionSection>

                        <PublicationAccordionSection
                            title="Riwayat Aktivitas"
                            description="Koreksi data dan perubahan visibilitas katalog."
                        >
                            {activityHistory.length === 0 ? (
                                <p className="text-sm text-slate-500">
                                    Belum ada aktivitas tambahan.
                                </p>
                            ) : (
                                <ol className="divide-y divide-replika-surface-alt">
                                    {activityHistory.map((log) => (
                                        <li
                                            key={log.id}
                                            className="space-y-2 py-4"
                                        >
                                            <div className="flex flex-wrap items-center justify-between gap-2">
                                                <p className="font-bold">
                                                    {log.event}
                                                </p>
                                                <time className="text-xs text-slate-500">
                                                    {log.created_at || '—'}
                                                </time>
                                            </div>
                                            <p className="text-sm text-slate-600">
                                                Oleh {log.actor}
                                                {log.note
                                                    ? ` · ${log.note}`
                                                    : ''}
                                            </p>
                                            {log.changes && (
                                                <details className="rounded-lg bg-slate-50 p-3 text-xs">
                                                    <summary className="cursor-pointer font-bold">
                                                        Lihat perubahan sebelum
                                                        / sesudah
                                                    </summary>
                                                    <pre className="mt-2 overflow-x-auto whitespace-pre-wrap">
                                                        {JSON.stringify(
                                                            log.changes,
                                                            null,
                                                            2,
                                                        )}
                                                    </pre>
                                                </details>
                                            )}
                                        </li>
                                    ))}
                                </ol>
                            )}
                        </PublicationAccordionSection>
                    </section>
                </div>
            </PublicationNavigation>
        </>
    );
}
