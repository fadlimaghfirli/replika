import { Head, Link, useForm } from '@inertiajs/react';
import {
    ArrowDown,
    ArrowLeft,
    ArrowUp,
    Download,
    Plus,
    Save,
    Trash2,
} from 'lucide-react';
import { useRef, type FormEvent } from 'react';
import PublicationIndexingSelect, {
    type IndexingOption,
} from '@/components/admin/publications/publication-indexing-select';
import PublicationOwnerSelect, {
    type OwnerOption,
} from '@/components/admin/publications/publication-owner-select';
import PublicationDocumentPreview from '@/components/publications/publication-document-preview';
import PublicationNavigation, {
    primary,
    secondary,
    type PublicationRow,
    type PublicationType,
} from '@/components/admin/publications/publication-navigation';

type FieldOption = { id: number; name: string; is_active: boolean };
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
type DocumentVersion = {
    id: number;
    version: number;
    original_name: string;
    size: number;
    reason: string;
    uploader: string;
    replacer: string;
    created_at: string | null;
    download_url: string;
};
type PublicationDocument = {
    id: number;
    category: string;
    original_name: string;
    size: number;
    current_version: number;
    mime_types: string[];
    mime_type: string;
    preview_url: string;
    download_url: string;
    correct_url: string;
    versions: DocumentVersion[];
};
type Information = {
    title: string;
    abstract: string;
    keywords: string[];
    publication_year: string;
    submitted_for: string;
    field_of_study_ids: number[];
};
type Metadata = Record<string, string | number[]> & { indexing_ids: number[] };
type Sections = {
    information: Information;
    metadata: Metadata;
    authorship: { submitted_for: string; authors: AuthorRow[] };
};
type Props = {
    success: string | null;
    publicationType: PublicationType;
    publication: PublicationRow & {
        abstract: string | null;
        publication_year: number | null;
    };
    information: {
        title: string | null;
        abstract: string | null;
        keywords: string[];
        publication_year: number | null;
        submitted_for: number | null;
        field_of_study_ids: number[];
    };
    metadata: Record<string, string | number | number[] | null>;
    authors: SavedAuthor[];
    ownerOptions: OwnerOption[];
    fieldOptions: FieldOption[];
    categoryOptions: FieldOption[];
    indexingOptions: IndexingOption[];
    documents: PublicationDocument[];
    expectedLogId: number;
    expectedActivityLogId: number | null;
    authorConsentRequired: boolean;
    saveUrl: string;
    returnUrl: string;
};

type MetadataField = {
    key: string;
    label: string;
    type?:
        | 'text'
        | 'date'
        | 'number'
        | 'url'
        | 'textarea'
        | 'category'
        | 'rank';
    maxLength?: number;
    wide?: boolean;
    placeholder?: string;
};

const metadataFields: Record<PublicationType['kind'], MetadataField[]> = {
    artikel: [
        {
            key: 'article_type_id',
            label: 'Jenis artikel',
            type: 'category',
            wide: true,
        },
        {
            key: 'journal_name',
            label: 'Nama jurnal / prosiding',
            maxLength: 255,
            wide: true,
        },
        { key: 'publisher', label: 'Penerbit', maxLength: 255 },
        { key: 'publication_date', label: 'Tanggal publikasi', type: 'date' },
        { key: 'issn', label: 'ISSN', maxLength: 20 },
        { key: 'eissn', label: 'e-ISSN', maxLength: 20 },
        { key: 'volume', label: 'Volume', maxLength: 50 },
        { key: 'issue', label: 'Nomor terbitan', maxLength: 50 },
        { key: 'pages', label: 'Halaman', maxLength: 50 },
        { key: 'doi', label: 'DOI', maxLength: 300 },
        {
            key: 'sinta_rank',
            label: 'Peringkat SINTA',
            type: 'rank',
            wide: true,
        },
        {
            key: 'publication_url',
            label: 'URL publikasi',
            type: 'url',
            maxLength: 2048,
            wide: true,
        },
    ],
    buku: [
        {
            key: 'book_type_id',
            label: 'Jenis buku',
            type: 'category',
            wide: true,
        },
        { key: 'publisher', label: 'Penerbit', maxLength: 255 },
        { key: 'publisher_city', label: 'Kota penerbit', maxLength: 150 },
        { key: 'edition', label: 'Edisi', maxLength: 100 },
        { key: 'page_count', label: 'Jumlah halaman', type: 'number' },
        { key: 'language', label: 'Bahasa', maxLength: 100 },
        { key: 'publication_date', label: 'Tanggal publikasi', type: 'date' },
        { key: 'isbn', label: 'ISBN', maxLength: 30 },
        { key: 'eisbn', label: 'e-ISBN', maxLength: 30 },
        {
            key: 'publication_url',
            label: 'URL publikasi',
            type: 'url',
            maxLength: 2048,
            wide: true,
        },
    ],
    hki: [
        {
            key: 'intellectual_property_type_id',
            label: 'Jenis HKI',
            type: 'category',
            wide: true,
        },
        {
            key: 'application_number',
            label: 'Nomor permohonan',
            maxLength: 100,
        },
        {
            key: 'registration_number',
            label: 'Nomor pencatatan',
            maxLength: 100,
        },
        { key: 'application_date', label: 'Tanggal permohonan', type: 'date' },
        { key: 'registration_date', label: 'Tanggal pencatatan', type: 'date' },
        {
            key: 'rights_holder',
            label: 'Pemegang hak',
            type: 'textarea',
            maxLength: 10000,
            wide: true,
        },
        {
            key: 'registration_authority',
            label: 'Instansi pencatatan',
            maxLength: 255,
            wide: true,
        },
        {
            key: 'reference_url',
            label: 'URL referensi',
            type: 'url',
            maxLength: 2048,
            wide: true,
        },
    ],
};

const section =
    'space-y-4 rounded-replika-20 border border-replika-surface-alt p-4 sm:p-6';
const control =
    'w-full rounded-xl border border-replika-surface-alt bg-white px-3 py-2.5 text-sm outline-none focus:border-replika-accent-5 focus:ring-2 focus:ring-blue-100 disabled:opacity-60';
const label = 'block text-sm font-bold';
const iconButton =
    'grid size-9 shrink-0 place-items-center rounded-lg border border-replika-surface-alt bg-white hover:bg-slate-50 disabled:opacity-40';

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

function FileCorrectionForm({
    document,
    expectedLogId,
    expectedActivityLogId,
    consentRequired,
}: {
    document: PublicationDocument;
    expectedLogId: number;
    expectedActivityLogId: number | null;
    consentRequired: boolean;
}) {
    const form = useForm<{
        expected_log_id: number;
        expected_activity_log_id: number | null;
        file: File | null;
        note: string;
        author_consent_confirmed: boolean;
    }>({
        expected_log_id: expectedLogId,
        expected_activity_log_id: expectedActivityLogId,
        file: null,
        note: '',
        author_consent_confirmed: !consentRequired,
    });

    return (
        <form
            className="space-y-3 border-t border-replika-surface-alt pt-4"
            onSubmit={(event) => {
                event.preventDefault();
                form.post(document.correct_url, {
                    forceFormData: true,
                    preserveScroll: true,
                });
            }}
        >
            <p className="text-sm font-bold">Ganti dokumen aktif</p>
            <label className="block space-y-1 text-sm">
                <span className={label}>Dokumen pengganti</span>
                <input
                    type="file"
                    accept={document.mime_types.join(',')}
                    className={control}
                    onChange={(event) =>
                        form.setData('file', event.target.files?.[0] ?? null)
                    }
                    disabled={form.processing}
                />
            </label>
            <label className="block space-y-1 text-sm">
                <span className={label}>Alasan koreksi</span>
                <textarea
                    className={control}
                    rows={2}
                    maxLength={5000}
                    value={form.data.note}
                    onChange={(event) =>
                        form.setData('note', event.target.value)
                    }
                    disabled={form.processing}
                    required
                />
            </label>
            {consentRequired && (
                <label className="flex items-start gap-2 text-sm">
                    <input
                        type="checkbox"
                        className="mt-1 size-4 accent-replika-accent-5"
                        checked={form.data.author_consent_confirmed}
                        onChange={(event) =>
                            form.setData(
                                'author_consent_confirmed',
                                event.target.checked,
                            )
                        }
                        disabled={form.processing}
                    />
                    <span>
                        Saya telah memperoleh persetujuan ulang seluruh
                        co-author atas dokumen pengganti ini.
                    </span>
                </label>
            )}
            <ErrorList errors={form.errors} />
            <button
                type="submit"
                className={secondary}
                disabled={
                    form.processing ||
                    !form.data.file ||
                    !form.data.note.trim() ||
                    (consentRequired && !form.data.author_consent_confirmed)
                }
            >
                <Save size={15} />{' '}
                {form.processing
                    ? 'Mengunggah...'
                    : 'Arsipkan versi lama & ganti dokumen'}
            </button>
        </form>
    );
}

export default function PublicationCorrection(props: Props) {
    const nextAuthorKey = useRef(0);
    const form = useForm<{
        expected_log_id: number;
        expected_activity_log_id: number | null;
        sections: Sections;
        note: string;
        author_consent_confirmed: boolean;
    }>({
        expected_log_id: props.expectedLogId,
        expected_activity_log_id: props.expectedActivityLogId,
        sections: {
            information: {
                title: props.information.title ?? '',
                abstract: props.information.abstract ?? '',
                keywords: props.information.keywords ?? [],
                publication_year:
                    props.information.publication_year === null
                        ? ''
                        : String(props.information.publication_year),
                submitted_for:
                    props.information.submitted_for === null
                        ? ''
                        : String(props.information.submitted_for),
                field_of_study_ids: props.information.field_of_study_ids,
            },
            metadata: {
                ...Object.fromEntries(
                    Object.entries(props.metadata).map(([key, value]) => [
                        key,
                        Array.isArray(value)
                            ? value
                            : value === null
                              ? ''
                              : String(value),
                    ]),
                ),
                indexing_ids: Array.isArray(props.metadata.indexing_ids)
                    ? props.metadata.indexing_ids
                    : [],
            } as Metadata,
            authorship: {
                submitted_for:
                    props.information.submitted_for === null
                        ? ''
                        : String(props.information.submitted_for),
                authors: props.authors.map((author): AuthorRow => ({
                    key: `saved-${author.id}`,
                    user_id: author.user_id,
                    name: author.name,
                    affiliation: author.affiliation ?? '',
                    is_corresponding: author.is_corresponding,
                })),
            },
        },
        note: '',
        author_consent_confirmed: false,
    });

    const info = form.data.sections.information;
    const metadata = form.data.sections.metadata;
    const authors = form.data.sections.authorship.authors;
    const ownerOptions = props.ownerOptions;
    const availableAuthors = ownerOptions.filter(
        (option) => !authors.some((author) => author.user_id === option.id),
    );
    const owner = ownerOptions.find(
        (option) => String(option.id) === info.submitted_for,
    );
    const ownerPresent = authors.some(
        (author) =>
            author.user_id !== null &&
            String(author.user_id) === info.submitted_for,
    );
    const consentRequired = authors.length > 1;

    function updateInformation(change: Partial<Information>) {
        form.setData('sections', {
            ...form.data.sections,
            information: { ...info, ...change },
        });
    }

    function updateMetadata(key: string, value: string) {
        form.setData('sections', {
            ...form.data.sections,
            metadata: { ...metadata, [key]: value },
        });
    }

    function updateAuthors(rows: AuthorRow[]) {
        form.setData('sections', {
            ...form.data.sections,
            authorship: { ...form.data.sections.authorship, authors: rows },
        });
    }

    function changeOwner(value: string) {
        form.setData('sections', {
            ...form.data.sections,
            information: { ...info, submitted_for: value },
            authorship: {
                ...form.data.sections.authorship,
                submitted_for: value,
            },
        });
    }

    function addAuthor(user: OwnerOption | null) {
        if (
            authors.length >= 100 ||
            (user && authors.some((author) => author.user_id === user.id))
        )
            return;
        nextAuthorKey.current += 1;
        updateAuthors([
            ...authors,
            {
                key: `new-${nextAuthorKey.current}`,
                user_id: user?.id ?? null,
                name: user?.name ?? '',
                affiliation: '',
                is_corresponding: false,
            },
        ]);
    }

    function moveAuthor(index: number, direction: -1 | 1) {
        const target = index + direction;
        if (target < 0 || target >= authors.length) return;
        const next = [...authors];
        const current = next[index];
        const other = next[target];
        if (!current || !other) return;
        next[index] = other;
        next[target] = current;
        updateAuthors(next);
    }

    function submitCorrection(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        if (form.processing) return;
        form.transform((values) => {
            const infoValues = values.sections.information;
            const metadataValues = values.sections.metadata;
            const numericMetadata = new Set([
                'article_type_id',
                'book_type_id',
                'intellectual_property_type_id',
                'page_count',
                'sinta_rank',
            ]);
            const normalizedMetadata = Object.fromEntries(
                Object.entries(metadataValues).map(([key, value]) => [
                    key,
                    key === 'indexing_ids'
                        ? value
                        : numericMetadata.has(key)
                          ? value === ''
                              ? null
                              : Number(value)
                          : value === ''
                            ? null
                            : value,
                ]),
            );
            if (props.publicationType.kind !== 'artikel') {
                delete normalizedMetadata.indexing_ids;
            }
            return {
                ...values,
                sections: {
                    information: {
                        ...infoValues,
                        title: infoValues.title.trim() || null,
                        abstract: infoValues.abstract.trim() || null,
                        keywords: infoValues.keywords
                            .map((keyword) => keyword.trim())
                            .filter(Boolean),
                        publication_year:
                            infoValues.publication_year === ''
                                ? null
                                : Number(infoValues.publication_year),
                        submitted_for:
                            infoValues.submitted_for === ''
                                ? null
                                : Number(infoValues.submitted_for),
                    },
                    metadata: normalizedMetadata,
                    authorship: {
                        submitted_for:
                            values.sections.authorship.submitted_for === ''
                                ? null
                                : Number(
                                      values.sections.authorship.submitted_for,
                                  ),
                        authors: values.sections.authorship.authors.map(
                            (author) => ({
                                user_id: author.user_id,
                                name: author.name.trim(),
                                affiliation: author.affiliation.trim() || null,
                                is_corresponding: author.is_corresponding,
                            }),
                        ),
                    },
                },
                note: values.note.trim(),
            };
        });
        form.patch(props.saveUrl, { preserveScroll: true });
    }

    const fields = metadataFields[props.publicationType.kind];
    const metadataValue = (key: string): string => {
        const value = metadata[key];
        return typeof value === 'string'
            ? value
            : value === undefined
              ? ''
              : String(value);
    };

    return (
        <>
            <Head title={`Koreksi ${props.publicationType.label}`} />
            <PublicationNavigation
                publicationType={props.publicationType}
                tab="list"
            >
                <div className="space-y-5">
                    {props.success && (
                        <p
                            role="status"
                            className="rounded-xl border border-emerald-200 bg-emerald-50 p-3 text-sm font-semibold text-emerald-800"
                        >
                            {props.success}
                        </p>
                    )}
                    <div className="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h2 className="text-xl font-black">
                                Koreksi Publikasi Approved
                            </h2>
                            <p className="mt-1 text-sm text-slate-500">
                                Nomor permohonan:{' '}
                                {props.publication.reference_number} ·{' '}
                                {props.publication.title}
                            </p>
                        </div>
                        <Link href={props.returnUrl} className={secondary}>
                            <ArrowLeft size={16} /> Kembali ke detail
                        </Link>
                    </div>

                    <form onSubmit={submitCorrection} className="space-y-5">
                        <section className={section}>
                            <h3 className="text-lg font-black">
                                Informasi umum
                            </h3>
                            <div className="grid gap-4 sm:grid-cols-2">
                                <label className="space-y-1 sm:col-span-2">
                                    <span className={label}>
                                        Judul publikasi
                                    </span>
                                    <textarea
                                        className={control}
                                        rows={2}
                                        maxLength={500}
                                        value={info.title}
                                        onChange={(event) =>
                                            updateInformation({
                                                title: event.target.value,
                                            })
                                        }
                                    />
                                </label>
                                <label className="space-y-1 sm:col-span-2">
                                    <span className={label}>
                                        Abstrak / deskripsi
                                    </span>
                                    <textarea
                                        className={control}
                                        rows={5}
                                        maxLength={10000}
                                        value={info.abstract}
                                        onChange={(event) =>
                                            updateInformation({
                                                abstract: event.target.value,
                                            })
                                        }
                                    />
                                </label>
                                <label className="space-y-1">
                                    <span className={label}>
                                        Tahun publikasi
                                    </span>
                                    <input
                                        className={control}
                                        type="number"
                                        min={1}
                                        max={new Date().getFullYear()}
                                        value={info.publication_year}
                                        onChange={(event) =>
                                            updateInformation({
                                                publication_year:
                                                    event.target.value,
                                            })
                                        }
                                    />
                                </label>
                                <label className="space-y-1">
                                    <span className={label}>
                                        Pemilik pengajuan
                                    </span>
                                    <PublicationOwnerSelect
                                        id="correction-owner"
                                        options={ownerOptions}
                                        value={info.submitted_for}
                                        onChange={changeOwner}
                                        disabled={form.processing}
                                    />
                                </label>
                            </div>
                            <div className="space-y-2">
                                <span className={label}>Kata kunci</span>
                                {info.keywords.map((keyword, index) => (
                                    <div key={index} className="flex gap-2">
                                        <input
                                            className={control}
                                            maxLength={100}
                                            value={keyword}
                                            onChange={(event) =>
                                                updateInformation({
                                                    keywords: info.keywords.map(
                                                        (item, position) =>
                                                            position === index
                                                                ? event.target
                                                                      .value
                                                                : item,
                                                    ),
                                                })
                                            }
                                        />
                                        <button
                                            type="button"
                                            className={iconButton}
                                            aria-label={`Hapus kata kunci ${index + 1}`}
                                            onClick={() =>
                                                updateInformation({
                                                    keywords:
                                                        info.keywords.filter(
                                                            (_, position) =>
                                                                position !==
                                                                index,
                                                        ),
                                                })
                                            }
                                        >
                                            <Trash2 size={15} />
                                        </button>
                                    </div>
                                ))}
                                <button
                                    type="button"
                                    className={secondary}
                                    disabled={info.keywords.length >= 10}
                                    onClick={() =>
                                        updateInformation({
                                            keywords: [...info.keywords, ''],
                                        })
                                    }
                                >
                                    <Plus size={15} /> Tambah kata kunci
                                </button>
                            </div>
                            <div className="space-y-2">
                                <span className={label}>Bidang keilmuan</span>
                                <div className="grid gap-2 sm:grid-cols-2">
                                    {props.fieldOptions.map((field) => (
                                        <label
                                            key={field.id}
                                            className="flex items-start gap-2 text-sm"
                                        >
                                            <input
                                                type="checkbox"
                                                className="mt-1 size-4 accent-replika-accent-5"
                                                checked={info.field_of_study_ids.includes(
                                                    field.id,
                                                )}
                                                onChange={(event) =>
                                                    updateInformation({
                                                        field_of_study_ids:
                                                            event.target.checked
                                                                ? [
                                                                      ...info.field_of_study_ids,
                                                                      field.id,
                                                                  ]
                                                                : info.field_of_study_ids.filter(
                                                                      (id) =>
                                                                          id !==
                                                                          field.id,
                                                                  ),
                                                    })
                                                }
                                            />
                                            <span>
                                                {field.name}
                                                {!field.is_active && (
                                                    <span className="block text-xs text-slate-500">
                                                        Nonaktif · historis
                                                    </span>
                                                )}
                                            </span>
                                        </label>
                                    ))}
                                </div>
                            </div>
                        </section>

                        <section className={section}>
                            <h3 className="text-lg font-black">
                                Metadata {props.publicationType.label}
                            </h3>
                            <div className="grid gap-4 sm:grid-cols-2">
                                {fields.map((field) => (
                                    <label
                                        key={field.key}
                                        className={`min-w-0 space-y-1 ${field.wide ? 'sm:col-span-2' : ''}`}
                                    >
                                        <span className={label}>
                                            {field.label}
                                        </span>
                                        {field.type === 'category' ? (
                                            <select
                                                className={control}
                                                value={metadataValue(field.key)}
                                                onChange={(event) =>
                                                    updateMetadata(
                                                        field.key,
                                                        event.target.value,
                                                    )
                                                }
                                            >
                                                <option value="">
                                                    Pilih{' '}
                                                    {field.label.toLowerCase()}
                                                </option>
                                                {props.categoryOptions.map(
                                                    (option) => (
                                                        <option
                                                            key={option.id}
                                                            value={option.id}
                                                        >
                                                            {option.name}
                                                            {!option.is_active
                                                                ? ' (nonaktif · historis)'
                                                                : ''}
                                                        </option>
                                                    ),
                                                )}
                                            </select>
                                        ) : field.type === 'rank' ? (
                                            <select
                                                className={control}
                                                value={metadataValue(field.key)}
                                                onChange={(event) =>
                                                    updateMetadata(
                                                        field.key,
                                                        event.target.value,
                                                    )
                                                }
                                            >
                                                <option value="">
                                                    Tidak ditentukan
                                                </option>
                                                <option value="0">
                                                    Tidak terakreditasi
                                                </option>
                                                {[1, 2, 3, 4, 5, 6].map(
                                                    (rank) => (
                                                        <option
                                                            key={rank}
                                                            value={rank}
                                                        >
                                                            SINTA {rank}
                                                        </option>
                                                    ),
                                                )}
                                            </select>
                                        ) : field.type === 'textarea' ? (
                                            <textarea
                                                className={control}
                                                rows={3}
                                                maxLength={field.maxLength}
                                                value={metadataValue(field.key)}
                                                onChange={(event) =>
                                                    updateMetadata(
                                                        field.key,
                                                        event.target.value,
                                                    )
                                                }
                                            />
                                        ) : (
                                            <input
                                                className={control}
                                                type={
                                                    field.type === 'date'
                                                        ? 'date'
                                                        : field.type ===
                                                            'number'
                                                          ? 'number'
                                                          : field.type === 'url'
                                                            ? 'url'
                                                            : 'text'
                                                }
                                                maxLength={field.maxLength}
                                                value={metadataValue(field.key)}
                                                onChange={(event) =>
                                                    updateMetadata(
                                                        field.key,
                                                        event.target.value,
                                                    )
                                                }
                                                placeholder={field.placeholder}
                                            />
                                        )}
                                    </label>
                                ))}
                                {props.publicationType.kind === 'artikel' && (
                                    <div className="space-y-1 sm:col-span-2">
                                        <span className={label}>Indeksasi</span>
                                        <PublicationIndexingSelect
                                            options={props.indexingOptions}
                                            value={metadata.indexing_ids}
                                            onChange={(value) =>
                                                form.setData('sections', {
                                                    ...form.data.sections,
                                                    metadata: {
                                                        ...metadata,
                                                        indexing_ids: value,
                                                    },
                                                })
                                            }
                                            disabled={form.processing}
                                        />
                                    </div>
                                )}
                            </div>
                        </section>

                        <section className={section}>
                            <h3 className="text-lg font-black">Kepenulisan</h3>
                            <div className="space-y-2">
                                <span className={label}>
                                    Pemilik pengajuan harus tercantum sebagai
                                    penulis
                                </span>
                                {owner && !ownerPresent && (
                                    <div className="flex flex-wrap items-center gap-2 text-sm text-amber-700">
                                        <p>
                                            Pemilik belum tercantum. Tambahkan
                                            sebagai penulis untuk memenuhi
                                            aturan kepemilikan.
                                        </p>
                                        <button
                                            type="button"
                                            className={secondary}
                                            onClick={() => addAuthor(owner)}
                                            disabled={
                                                form.processing ||
                                                authors.length >= 100
                                            }
                                        >
                                            <Plus size={15} /> Tambahkan pemilik
                                        </button>
                                    </div>
                                )}
                                <div className="grid gap-3 sm:grid-cols-[minmax(0,1fr)_auto]">
                                    <PublicationOwnerSelect
                                        id="correction-add-author"
                                        purpose="author"
                                        options={availableAuthors}
                                        value=""
                                        onChange={(value) => {
                                            const user = availableAuthors.find(
                                                (option) =>
                                                    String(option.id) === value,
                                            );
                                            if (user) addAuthor(user);
                                        }}
                                        disabled={
                                            form.processing ||
                                            authors.length >= 100
                                        }
                                    />
                                    <button
                                        type="button"
                                        className={secondary}
                                        disabled={
                                            form.processing ||
                                            authors.length >= 100
                                        }
                                        onClick={() => addAuthor(null)}
                                    >
                                        <Plus size={15} /> Penulis eksternal
                                    </button>
                                </div>
                            </div>
                            <ol className="divide-y divide-replika-surface-alt">
                                {authors.map((author, index) => (
                                    <li
                                        key={author.key}
                                        className="space-y-3 py-4"
                                    >
                                        <div className="flex flex-wrap items-center justify-between gap-2">
                                            <p className="text-sm font-bold">
                                                Penulis {index + 1}
                                                {author.user_id !== null
                                                    ? ' · Internal'
                                                    : ' · Eksternal'}
                                            </p>
                                            <div className="flex gap-1">
                                                <button
                                                    type="button"
                                                    className={iconButton}
                                                    aria-label="Naikkan urutan"
                                                    disabled={
                                                        index === 0 ||
                                                        form.processing
                                                    }
                                                    onClick={() =>
                                                        moveAuthor(index, -1)
                                                    }
                                                >
                                                    <ArrowUp size={15} />
                                                </button>
                                                <button
                                                    type="button"
                                                    className={iconButton}
                                                    aria-label="Turunkan urutan"
                                                    disabled={
                                                        index ===
                                                            authors.length -
                                                                1 ||
                                                        form.processing
                                                    }
                                                    onClick={() =>
                                                        moveAuthor(index, 1)
                                                    }
                                                >
                                                    <ArrowDown size={15} />
                                                </button>
                                                <button
                                                    type="button"
                                                    className={`${iconButton} text-rose-600`}
                                                    aria-label="Hapus penulis"
                                                    disabled={form.processing}
                                                    onClick={() =>
                                                        updateAuthors(
                                                            authors.filter(
                                                                (item) =>
                                                                    item.key !==
                                                                    author.key,
                                                            ),
                                                        )
                                                    }
                                                >
                                                    <Trash2 size={15} />
                                                </button>
                                            </div>
                                        </div>
                                        <div className="grid gap-3 sm:grid-cols-2">
                                            <label className="space-y-1">
                                                <span className={label}>
                                                    Nama penulis
                                                </span>
                                                <input
                                                    className={control}
                                                    maxLength={255}
                                                    value={author.name}
                                                    onChange={(event) =>
                                                        updateAuthors(
                                                            authors.map(
                                                                (item) =>
                                                                    item.key ===
                                                                    author.key
                                                                        ? {
                                                                              ...item,
                                                                              name: event
                                                                                  .target
                                                                                  .value,
                                                                          }
                                                                        : item,
                                                            ),
                                                        )
                                                    }
                                                />
                                            </label>
                                            <label className="space-y-1">
                                                <span className={label}>
                                                    Afiliasi
                                                </span>
                                                <input
                                                    className={control}
                                                    maxLength={255}
                                                    value={author.affiliation}
                                                    onChange={(event) =>
                                                        updateAuthors(
                                                            authors.map(
                                                                (item) =>
                                                                    item.key ===
                                                                    author.key
                                                                        ? {
                                                                              ...item,
                                                                              affiliation:
                                                                                  event
                                                                                      .target
                                                                                      .value,
                                                                          }
                                                                        : item,
                                                            ),
                                                        )
                                                    }
                                                />
                                            </label>
                                        </div>
                                        <label className="flex items-center gap-2 text-sm">
                                            <input
                                                type="checkbox"
                                                className="size-4 accent-replika-accent-5"
                                                checked={
                                                    author.is_corresponding
                                                }
                                                onChange={(event) =>
                                                    updateAuthors(
                                                        authors.map((item) =>
                                                            item.key ===
                                                            author.key
                                                                ? {
                                                                      ...item,
                                                                      is_corresponding:
                                                                          event
                                                                              .target
                                                                              .checked,
                                                                  }
                                                                : item,
                                                        ),
                                                    )
                                                }
                                            />{' '}
                                            Corresponding author
                                        </label>
                                    </li>
                                ))}
                            </ol>
                        </section>

                        <section className={section}>
                            <h3 className="text-lg font-black">
                                Konfirmasi dan alasan koreksi
                            </h3>
                            <p className="text-sm text-slate-500">
                                Setiap perubahan akan tercatat sebagai audit
                                baru. Publikasi otomatis disembunyikan dari
                                katalog dan perlu diterbitkan kembali secara
                                terpisah.
                            </p>
                            {consentRequired && (
                                <label className="flex items-start gap-2 text-sm">
                                    <input
                                        type="checkbox"
                                        className="mt-1 size-4 accent-replika-accent-5"
                                        checked={
                                            form.data.author_consent_confirmed
                                        }
                                        onChange={(event) =>
                                            form.setData(
                                                'author_consent_confirmed',
                                                event.target.checked,
                                            )
                                        }
                                    />
                                    <span>
                                        Saya telah memperoleh persetujuan ulang
                                        seluruh co-author atas koreksi data ini.
                                    </span>
                                </label>
                            )}
                            <label className="block space-y-1">
                                <span className={label}>
                                    Alasan koreksi (wajib)
                                </span>
                                <textarea
                                    className={control}
                                    rows={3}
                                    maxLength={5000}
                                    required
                                    value={form.data.note}
                                    onChange={(event) =>
                                        form.setData('note', event.target.value)
                                    }
                                />
                            </label>
                            <ErrorList errors={form.errors} />
                            <div className="flex flex-wrap justify-end gap-2">
                                <Link
                                    href={props.returnUrl}
                                    className={secondary}
                                >
                                    Batal
                                </Link>
                                <button
                                    type="submit"
                                    className={primary}
                                    disabled={
                                        form.processing ||
                                        !form.data.note.trim() ||
                                        (consentRequired &&
                                            !form.data.author_consent_confirmed)
                                    }
                                >
                                    <Save size={16} />{' '}
                                    {form.processing
                                        ? 'Menyimpan koreksi...'
                                        : 'Simpan koreksi data'}
                                </button>
                            </div>
                        </section>
                    </form>

                    <section className={section}>
                        <h3 className="text-lg font-black">
                            Koreksi dokumen dan arsip versi
                        </h3>
                        <p className="text-sm text-slate-500">
                            Penggantian dokumen membuat versi lama menjadi arsip
                            permanen. Setiap penggantian harus dilakukan
                            terpisah agar nomor versi dan audit dapat dilacak.
                        </p>
                        {props.documents.length === 0 ? (
                            <p className="text-sm text-slate-500">
                                Tidak ada dokumen aktif.
                            </p>
                        ) : (
                            props.documents.map((document) => (
                                <div
                                    key={document.id}
                                    className="space-y-3 border-t border-replika-surface-alt pt-4"
                                >
                                    <div className="flex flex-wrap items-center justify-between gap-2">
                                        <div className="min-w-0">
                                            <p className="text-sm font-bold">
                                                {document.category} · Versi{' '}
                                                {document.current_version}
                                            </p>
                                            <p className="text-sm wrap-anywhere text-slate-600">
                                                {document.original_name}
                                            </p>
                                        </div>
                                        <a
                                            href={document.download_url}
                                            className={secondary}
                                        >
                                            <Download size={15} /> Unduh aktif
                                        </a>
                                    </div>
                                    <PublicationDocumentPreview
                                        fileName={document.original_name}
                                        mimeType={document.mime_type}
                                        previewUrl={document.preview_url}
                                    />
                                    {document.versions.length > 0 && (
                                        <div className="space-y-2">
                                            <p className="text-xs font-bold text-slate-500">
                                                ARSIP VERSI SEBELUMNYA
                                            </p>
                                            {document.versions.map(
                                                (version) => (
                                                    <div
                                                        key={version.id}
                                                        className="flex flex-wrap items-center justify-between gap-2 rounded-lg bg-slate-50 p-3 text-sm"
                                                    >
                                                        <div className="min-w-0">
                                                            <p className="font-semibold">
                                                                Versi{' '}
                                                                {
                                                                    version.version
                                                                }{' '}
                                                                ·{' '}
                                                                {
                                                                    version.original_name
                                                                }
                                                            </p>
                                                            <p className="text-xs text-slate-500">
                                                                {
                                                                    version.created_at
                                                                }{' '}
                                                                · Diunggah{' '}
                                                                {
                                                                    version.uploader
                                                                }{' '}
                                                                · Diganti{' '}
                                                                {
                                                                    version.replacer
                                                                }
                                                            </p>
                                                            <p className="text-xs text-slate-500">
                                                                Alasan:{' '}
                                                                {version.reason}
                                                            </p>
                                                        </div>
                                                        <a
                                                            href={
                                                                version.download_url
                                                            }
                                                            className={
                                                                secondary
                                                            }
                                                        >
                                                            <Download
                                                                size={14}
                                                            />{' '}
                                                            Unduh arsip
                                                        </a>
                                                    </div>
                                                ),
                                            )}
                                        </div>
                                    )}
                                    <FileCorrectionForm
                                        document={document}
                                        expectedLogId={props.expectedLogId}
                                        expectedActivityLogId={
                                            props.expectedActivityLogId
                                        }
                                        consentRequired={
                                            props.authorConsentRequired
                                        }
                                    />
                                </div>
                            ))
                        )}
                    </section>
                </div>
            </PublicationNavigation>
        </>
    );
}
