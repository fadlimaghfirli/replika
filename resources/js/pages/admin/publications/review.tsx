import { Head, Link, useForm } from '@inertiajs/react';
import {
    ArrowLeft,
    CheckCircle2,
    CircleAlert,
    Download,
    Pencil,
    Save,
    Send,
} from 'lucide-react';
import type { ReactNode } from 'react';
import {
    primary,
    secondary,
    type PublicationRow,
    type PublicationType,
} from '@/components/admin/publications/publication-navigation';
import PublicationWizardShell from '@/components/admin/publications/publication-wizard-shell';
import PublicationDocumentPreview from '@/components/publications/publication-document-preview';

type Summary = Record<string, string | number | null>;
type Author = {
    id: number;
    name: string;
    affiliation: string | null;
    author_order: number;
    is_internal: boolean;
    is_owner: boolean;
    is_corresponding: boolean;
};
type Document = {
    id: number;
    category: string;
    original_name: string;
    size: number;
    download_url: string;
    preview_url: string;
    mime_type: string;
};
type Snapshot = {
    current_step: number;
    ready: boolean;
    steps: Record<number, Record<string, string[]>>;
    consent_required: boolean;
    consent_confirmed: boolean;
};
type Props = {
    publicationType: PublicationType;
    publication: PublicationRow;
    information: Summary;
    metadata: Summary;
    authors: Author[];
    documents: Document[];
    review: Snapshot;
    consent: { recorded_by: string | null; recorded_at: string | null };
    articleManuscriptShowsPublication: boolean;
    editUrls: string[];
    saveUrl: string;
    submitUrl: string;
    expectedStatus: string;
    expectedLogId: number | null;
    canSubmit: boolean;
    notice: string | null;
};

function SummaryFields({ values }: { values: Summary }) {
    return (
        <dl className="grid gap-x-5 gap-y-3 lg:grid-cols-2">
            {Object.entries(values).map(([label, value]) => (
                <div
                    key={label}
                    className={
                        label === 'Judul publikasi' ||
                        label === 'Abstrak / Deskripsi' ||
                        label === 'Pemegang hak' ||
                        label === 'Nama jurnal / prosiding' ||
                        label.startsWith('URL')
                            ? 'lg:col-span-2'
                            : ''
                    }
                >
                    <dt className="text-xs font-bold text-slate-500">
                        {label}
                    </dt>
                    <dd className="mt-1 text-sm wrap-anywhere whitespace-pre-wrap">
                        {value === null || value === '' ? '—' : value}
                    </dd>
                </div>
            ))}
        </dl>
    );
}

function StepSummary({
    title,
    errors,
    editUrl,
    allowLeave,
    children,
}: {
    title: string;
    errors: string[];
    editUrl?: string;
    allowLeave: () => boolean;
    children: ReactNode;
}) {
    const complete = errors.length === 0;
    const Icon = complete ? CheckCircle2 : CircleAlert;
    return (
        <section className="space-y-3 rounded-xl border border-replika-surface-alt p-4">
            <div className="flex flex-wrap items-center justify-between gap-3">
                <div className="flex items-center gap-2">
                    <Icon
                        size={20}
                        aria-hidden="true"
                        className={
                            complete
                                ? 'shrink-0 text-emerald-600'
                                : 'shrink-0 text-amber-600'
                        }
                    />
                    <div>
                        <h4 className="font-black">{title}</h4>
                        <p className="text-xs text-slate-500">
                            {complete
                                ? 'Lolos pemeriksaan kelengkapan'
                                : 'Perlu dilengkapi / diperbaiki'}
                        </p>
                    </div>
                </div>
                {editUrl && (
                    <Link
                        href={editUrl}
                        className={secondary}
                        onClick={(event) => {
                            if (!allowLeave()) event.preventDefault();
                        }}
                    >
                        <Pencil size={15} /> Edit
                    </Link>
                )}
            </div>
            {!complete && (
                <ul className="list-disc space-y-1 rounded-lg bg-amber-50 py-3 pr-3 pl-7 text-sm text-amber-900">
                    {errors.map((error, index) => (
                        <li key={`${index}-${error}`}>{error}</li>
                    ))}
                </ul>
            )}
            {children}
        </section>
    );
}

function ReviewForm({
    publicationType,
    publication,
    information,
    metadata,
    authors,
    documents,
    review,
    consent,
    articleManuscriptShowsPublication,
    editUrls,
    saveUrl,
    submitUrl,
    expectedStatus,
    expectedLogId,
    canSubmit,
    notice,
}: Props) {
    const form = useForm({
        confirmed: review.consent_required && review.consent_confirmed,
        article_manuscript_shows_publication: articleManuscriptShowsPublication,
    });
    const submitForm = useForm({
        expected_status: expectedStatus,
        expected_log_id: expectedLogId ?? 0,
        article_manuscript_shows_publication: articleManuscriptShowsPublication,
    });
    const errorsFor = (step: number) =>
        Object.values(review.steps[step] ?? {}).flat();
    const completedSteps = [1, 2, 3, 4, 5].filter(
        (step) => errorsFor(step).length === 0,
    ).length;
    const messages = Object.entries(form.errors);
    const ready = review.ready && !form.isDirty;
    const checkboxClass = 'mt-1 size-4 shrink-0 accent-replika-accent-5';

    function allowLeave() {
        return (
            !form.processing &&
            (!form.isDirty ||
                window.confirm(
                    'Perubahan konfirmasi belum disimpan. Tinggalkan halaman?',
                ))
        );
    }

    function save() {
        if (form.processing) return;
        form.clearErrors();
        form.patch(saveUrl, { preserveScroll: true, preserveState: 'errors' });
    }

    function submit() {
        if (!canSubmit || !ready || submitForm.processing) return;
        submitForm.transform((data) => ({
            ...data,
            article_manuscript_shows_publication:
                form.data.article_manuscript_shows_publication,
        }));

        submitForm.post(submitUrl, { preserveScroll: true });
    }

    return (
        <form
            noValidate
            className="space-y-5"
            onSubmit={(event) => {
                event.preventDefault();
                save();
            }}
        >
            <div>
                <h3 className="text-lg font-black">5. Review Pengajuan</h3>
                <p className="mt-1 text-sm text-slate-500">
                    Periksa kembali data tersimpan sebelum mengirim pengajuan.
                    Pemeriksaan kelengkapan bukan persetujuan atau validasi
                    resmi Admin.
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
            {messages.length > 0 && (
                <div
                    role="alert"
                    className="rounded-xl border border-rose-200 bg-rose-50 p-3 text-sm text-rose-800"
                >
                    <p className="font-bold">Periksa kembali konfirmasi:</p>
                    <ul className="mt-1 list-disc pl-5">
                        {messages.map(([key, message]) => (
                            <li key={key}>{String(message)}</li>
                        ))}
                    </ul>
                </div>
            )}
            <div
                className="space-y-2 rounded-xl border border-replika-surface-alt p-4"
                aria-live="polite"
            >
                <div className="flex flex-wrap items-center justify-between gap-2">
                    <h4 className="font-black">
                        Kelengkapan pengajuan tersimpan
                    </h4>
                    <span className="text-sm font-bold text-replika-accent-5">
                        {completedSteps}/5 langkah
                    </span>
                </div>
                <progress
                    value={completedSteps}
                    max={5}
                    className="h-2 w-full accent-replika-accent-5"
                    aria-label="Kelengkapan langkah"
                />
                <p className="text-sm text-slate-600">
                    {form.isDirty
                        ? 'Konfirmasi telah berubah. Simpan draft untuk memperbarui hasil pemeriksaan.'
                        : ready
                          ? 'Seluruh persyaratan wizard terpenuhi pada pemeriksaan terakhir.'
                          : 'Masih ada informasi yang perlu diperbaiki.'}
                </p>
            </div>
            <StepSummary
                title="1. Informasi Umum"
                errors={errorsFor(1)}
                editUrl={editUrls[0]}
                allowLeave={allowLeave}
            >
                <SummaryFields values={information} />
            </StepSummary>
            <StepSummary
                title={`2. Metadata ${publicationType.label}`}
                errors={errorsFor(2)}
                editUrl={editUrls[1]}
                allowLeave={allowLeave}
            >
                <SummaryFields values={metadata} />
            </StepSummary>
            <StepSummary
                title="3. Kepenulisan"
                errors={errorsFor(3)}
                editUrl={editUrls[2]}
                allowLeave={allowLeave}
            >
                {authors.length === 0 ? (
                    <p className="text-sm text-slate-500">Belum ada penulis.</p>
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
                                    <p className="text-sm font-bold wrap-anywhere">
                                        {author.name}
                                    </p>
                                    <p className="text-sm wrap-anywhere text-slate-500">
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
            </StepSummary>
            <StepSummary
                title="4. Dokumen Publikasi"
                errors={errorsFor(4)}
                editUrl={editUrls[3]}
                allowLeave={allowLeave}
            >
                {documents.length === 0 ? (
                    <p className="text-sm text-slate-500">Belum ada dokumen.</p>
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
                                        {document.category} ·{' '}
                                        {(document.size / 1024).toLocaleString(
                                            'id-ID',
                                            { maximumFractionDigits: 1 },
                                        )}{' '}
                                        KiB
                                    </p>
                                    <PublicationDocumentPreview
                                        fileName={document.original_name}
                                        mimeType={document.mime_type}
                                        previewUrl={document.preview_url}
                                    />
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
                {publicationType.kind === 'artikel' && (
                    <label className="flex items-start gap-2 border-t border-replika-surface-alt pt-3 text-sm">
                        <input
                            type="checkbox"
                            className={checkboxClass}
                            checked={
                                form.data.article_manuscript_shows_publication
                            }
                            disabled={form.processing}
                            onChange={(event) =>
                                form.setData(
                                    'article_manuscript_shows_publication',
                                    event.target.checked,
                                )
                            }
                        />
                        <span>
                            Naskah PDF utama sudah memuat bukti resmi penerbitan
                            sehingga tidak diperlukan bukti terpisah.{' '}
                            <span className="block text-xs text-slate-500">
                                Deklarasi hanya untuk pemeriksaan ini, bukan
                                verifikasi resmi. LoA saja tidak cukup.
                            </span>
                        </span>
                    </label>
                )}
            </StepSummary>
            <StepSummary
                title="5. Persetujuan Penulis"
                errors={errorsFor(5)}
                allowLeave={allowLeave}
            >
                {review.consent_required ? (
                    <label className="flex items-start gap-2 text-sm">
                        <input
                            type="checkbox"
                            className={checkboxClass}
                            checked={form.data.confirmed}
                            disabled={form.processing}
                            onChange={(event) =>
                                form.setData('confirmed', event.target.checked)
                            }
                        />
                        <span>
                            Saya menyatakan seluruh penulis telah memberikan
                            persetujuan atas pengajuan publikasi ini dan izin
                            pengajuan dokumen terkait telah diperoleh.{' '}
                            <span className="block text-xs text-slate-500">
                                Persetujuan diperoleh di luar REPLIKA. Ini bukan
                                verifikasi persetujuan masing-masing penulis
                                atau izin distribusi publik.
                            </span>
                        </span>
                    </label>
                ) : (
                    <p className="text-sm text-slate-500">
                        Konfirmasi co-author hanya diperlukan jika terdapat
                        lebih dari satu penulis.
                    </p>
                )}
                {review.consent_confirmed && (
                    <p className="text-xs text-slate-600">
                        Konfirmasi tercatat oleh {consent.recorded_by ?? '—'}{' '}
                        pada {consent.recorded_at ?? '—'}.
                    </p>
                )}
            </StepSummary>
            <div className="flex flex-wrap items-center justify-between gap-3 border-t border-replika-surface-alt pt-4">
                <Link
                    href={editUrls[3]}
                    className={secondary}
                    onClick={(event) => {
                        if (!allowLeave()) event.preventDefault();
                    }}
                >
                    <ArrowLeft size={16} /> Dokumen
                </Link>
                <div className="flex flex-wrap gap-2">
                    <Link
                        href={publication.show_url}
                        className={secondary}
                        onClick={(event) => {
                            if (!allowLeave()) event.preventDefault();
                        }}
                    >
                        Kembali ke Detail
                    </Link>
                    <button
                        type="submit"
                        className={primary}
                        disabled={form.processing}
                    >
                        <Save size={16} />{' '}
                        {form.processing
                            ? 'Menyimpan...'
                            : 'Simpan Draft & Periksa Ulang'}
                    </button>
                    <button
                        type="button"
                        className={primary}
                        disabled={!canSubmit || !ready || submitForm.processing}
                        onClick={submit}
                    >
                        <Send size={16} />{' '}
                        {submitForm.processing
                            ? 'Mengirim...'
                            : 'Kirim Pengajuan'}
                    </button>
                </div>
            </div>
            {Object.keys(submitForm.errors).length > 0 && (
                <div
                    role="alert"
                    className="rounded-xl border border-rose-200 bg-rose-50 p-3 text-sm text-rose-800"
                >
                    <p className="font-bold">Pengajuan belum dapat dikirim:</p>
                    <ul className="mt-1 list-disc pl-5">
                        {Object.entries(submitForm.errors).map(
                            ([key, message]) => (
                                <li key={key}>{String(message)}</li>
                            ),
                        )}
                    </ul>
                </div>
            )}
            {!ready && (
                <p className="text-xs text-amber-700">
                    Simpan konfirmasi yang belum tersimpan dan lengkapi seluruh
                    persyaratan sebelum mengirim pengajuan.
                </p>
            )}
        </form>
    );
}

export default function PublicationReview(props: Props) {
    return (
        <>
            <Head title={`Review ${props.publicationType.label}`} />
            <PublicationWizardShell
                publicationType={props.publicationType}
                publication={props.publication}
                activeStep={5}
            >
                <ReviewForm key={props.publication.id} {...props} />
            </PublicationWizardShell>
        </>
    );
}
