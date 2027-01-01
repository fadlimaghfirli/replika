import { Head, Link, useForm } from '@inertiajs/react';
import { ArrowLeft, ArrowRight, Save } from 'lucide-react';
import { Fragment } from 'react';
import PublicationIndexingSelect, {
    type IndexingOption,
} from '@/components/admin/publications/publication-indexing-select';
import PublicationWizardShell from '@/components/admin/publications/publication-wizard-shell';
import {
    primary,
    secondary,
    type PublicationRow,
    type PublicationType,
} from '@/components/admin/publications/publication-navigation';

type Field = {
    key: string;
    label: string;
    required?: boolean;
    type?:
        | 'category'
        | 'date'
        | 'number'
        | 'url'
        | 'textarea'
        | 'rank'
        | 'indexings';
    wide?: boolean;
    section?: string;
    maxLength?: number;
    placeholder?: string;
    hint?: string;
};

type Props = {
    publicationType: PublicationType;
    publication: PublicationRow;
    metadata: Record<string, string | number[] | null>;
    indexingOptions: IndexingOption[];
    legacyIndexing: string | null;
    categoryOptions: { id: number; name: string; is_active: boolean }[];
    publicationYear: number | null;
    today: string;
    informationUrl: string;
    saveUrl: string;
    notice: string | null;
};

const fields: Record<PublicationType['kind'], Field[]> = {
    artikel: [
        {
            key: 'article_type_id',
            label: 'Jenis artikel',
            type: 'category',
            required: true,
            wide: true,
            section: 'Informasi penerbitan',
        },
        {
            key: 'journal_name',
            label: 'Nama jurnal / prosiding',
            maxLength: 255,
            required: true,
            wide: true,
        },
        { key: 'publisher', label: 'Penerbit', maxLength: 255 },
        { key: 'publication_date', label: 'Tanggal publikasi', type: 'date' },
        {
            key: 'issn',
            label: 'ISSN',
            maxLength: 20,
            placeholder: '0317-8471',
            section: 'Identitas publikasi',
        },
        { key: 'eissn', label: 'e-ISSN', maxLength: 20 },
        { key: 'volume', label: 'Volume', maxLength: 50 },
        { key: 'issue', label: 'Nomor terbitan', maxLength: 50 },
        { key: 'pages', label: 'Halaman', maxLength: 50, placeholder: '10–20' },
        {
            key: 'doi',
            label: 'DOI',
            maxLength: 300,
            placeholder: '10.1234/abc',
            hint: 'Boleh memasukkan DOI atau URL doi.org.',
        },
        {
            key: 'sinta_rank',
            label: 'Peringkat akreditasi SINTA',
            type: 'rank',
            wide: true,
            section: 'Akreditasi dan indeksasi',
            hint: 'Pilih peringkat yang berlaku saat artikel diterbitkan.',
        },
        {
            key: 'indexing_ids',
            label: 'Indeksasi',
            type: 'indexings',
            wide: true,
        },
        {
            key: 'publication_url',
            label: 'URL publikasi',
            type: 'url',
            maxLength: 2048,
            placeholder: 'https://',
        },
    ],
    buku: [
        {
            key: 'book_type_id',
            label: 'Jenis buku',
            type: 'category',
            required: true,
            wide: true,
            section: 'Informasi buku',
        },
        {
            key: 'publisher',
            label: 'Penerbit',
            maxLength: 255,
            required: true,
            wide: true,
        },
        { key: 'publisher_city', label: 'Kota penerbit', maxLength: 150 },
        { key: 'edition', label: 'Edisi', maxLength: 100 },
        { key: 'page_count', label: 'Jumlah halaman', type: 'number' },
        { key: 'language', label: 'Bahasa', maxLength: 100, required: true },
        { key: 'publication_date', label: 'Tanggal publikasi', type: 'date' },
        {
            key: 'isbn',
            label: 'ISBN',
            maxLength: 30,
            hint: 'ISBN-10 atau ISBN-13. Disimpan dalam format ISBN-13.',
            section: 'Identitas dan referensi',
        },
        { key: 'eisbn', label: 'e-ISBN', maxLength: 30 },
        {
            key: 'publication_url',
            label: 'URL publikasi',
            type: 'url',
            maxLength: 2048,
            placeholder: 'https://',
        },
    ],
    hki: [
        {
            key: 'intellectual_property_type_id',
            label: 'Jenis HKI',
            type: 'category',
            required: true,
            wide: true,
            section: 'Identitas HKI',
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
            required: true,
        },
        { key: 'application_date', label: 'Tanggal permohonan', type: 'date' },
        {
            key: 'registration_date',
            label: 'Tanggal pencatatan',
            type: 'date',
            required: true,
        },
        {
            key: 'rights_holder',
            label: 'Pemegang hak',
            type: 'textarea',
            maxLength: 10000,
            required: true,
            section: 'Pemegang hak dan referensi',
        },
        {
            key: 'registration_authority',
            label: 'Instansi pencatatan',
            maxLength: 255,
            required: true,
            wide: true,
        },
        {
            key: 'reference_url',
            label: 'URL referensi',
            type: 'url',
            maxLength: 2048,
            placeholder: 'https://',
        },
    ],
};

const control =
    'w-full rounded-xl border border-replika-surface-alt bg-white px-3 py-2.5 text-sm outline-none focus:border-replika-accent-5 focus:ring-2 focus:ring-blue-100 disabled:opacity-60';

function MetadataForm({
    publicationType,
    metadata,
    categoryOptions,
    indexingOptions,
    legacyIndexing,
    publicationYear,
    today,
    informationUrl,
    saveUrl,
    notice,
    publication,
}: Props) {
    const definitions = fields[publicationType.kind];
    const form = useForm({
        metadata: Object.fromEntries(
            definitions
                .filter((field) => field.type !== 'indexings')
                .map((field) => [
                    field.key,
                    typeof metadata[field.key] === 'string'
                        ? metadata[field.key]
                        : '',
                ]),
        ) as Record<string, string>,
        indexing_ids: Array.isArray(metadata.indexing_ids)
            ? metadata.indexing_ids
            : [],
    });
    const errors = new Map(Object.entries(form.errors));

    function save(advance: boolean) {
        if (form.processing) return;
        form.transform((values) => ({
            metadata: {
                ...Object.fromEntries(
                    Object.entries(values.metadata).map(([key, value]) => [
                        key,
                        value.trim() || null,
                    ]),
                ),
                ...(publicationType.kind === 'artikel'
                    ? { indexing_ids: values.indexing_ids }
                    : {}),
            },
            advance,
        }));
        form.patch(saveUrl, { preserveScroll: true, preserveState: 'errors' });
    }

    function change(key: string, value: string) {
        form.setData('metadata', { ...form.data.metadata, [key]: value });
    }

    return (
        <form
            noValidate
            className="space-y-5"
            onSubmit={(event) => event.preventDefault()}
        >
            <div>
                <h3 className="text-lg font-black">
                    2. Metadata {publicationType.label}
                </h3>
                <p className="mt-1 text-sm text-slate-500">
                    Kolom bertanda * wajib diisi untuk melanjutkan, tetapi boleh
                    kosong saat menyimpan draft.
                </p>
                <p className="mt-2 text-xs text-slate-500">
                    Tahun publikasi pada Informasi Umum:{' '}
                    {publicationYear ?? 'belum diisi'}. Tanggal penerbitan atau
                    pencatatan harus sesuai dengan tahun tersebut saat
                    melanjutkan.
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
            <fieldset
                disabled={form.processing}
                className="grid min-w-0 gap-5 lg:grid-cols-2"
            >
                {definitions.map((field) => {
                    const id = `metadata-${field.key}`;
                    const value = form.data.metadata[field.key] ?? '';
                    const error =
                        errors.get(field.key) ??
                        errors.get(`metadata.${field.key}`);
                    const common = {
                        id,
                        className: control,
                        value,
                        'aria-invalid': Boolean(error),
                        'aria-describedby': error
                            ? `${id}-error`
                            : field.hint
                              ? `${id}-hint`
                              : undefined,
                    };
                    return (
                        <Fragment key={field.key}>
                            {field.section && (
                                <h4 className="border-b border-replika-surface-alt pb-2 text-sm font-black lg:col-span-2">
                                    {field.section}
                                </h4>
                            )}
                            <div
                                className={`min-w-0 space-y-2 ${field.wide || field.type === 'textarea' || field.type === 'url' ? 'lg:col-span-2' : ''}`}
                            >
                                <label
                                    htmlFor={id}
                                    className="block text-sm font-bold"
                                >
                                    {field.label}
                                    {field.required && (
                                        <span className="ml-1 text-rose-600">
                                            *
                                        </span>
                                    )}
                                </label>
                                {field.type === 'indexings' ? (
                                    <>
                                        <PublicationIndexingSelect
                                            options={indexingOptions}
                                            value={form.data.indexing_ids}
                                            onChange={(ids) =>
                                                form.setData(
                                                    'indexing_ids',
                                                    ids,
                                                )
                                            }
                                            disabled={form.processing}
                                        />
                                        {legacyIndexing && (
                                            <p className="rounded-lg bg-amber-50 p-3 text-xs text-amber-900">
                                                Catatan indeksasi lama (arsip):{' '}
                                                {legacyIndexing}. Periksa dan
                                                sesuaikan pilihan terstruktur
                                                bila diperlukan.
                                            </p>
                                        )}
                                    </>
                                ) : field.type === 'rank' ? (
                                    <select
                                        {...common}
                                        onChange={(event) =>
                                            change(
                                                field.key,
                                                event.target.value,
                                            )
                                        }
                                    >
                                        <option value="">
                                            Belum diketahui / belum diisi
                                        </option>
                                        <option value="0">
                                            Tidak terakreditasi
                                        </option>
                                        {[1, 2, 3, 4, 5, 6].map((rank) => (
                                            <option
                                                key={rank}
                                                value={String(rank)}
                                            >
                                                SINTA {rank}
                                            </option>
                                        ))}
                                    </select>
                                ) : field.type === 'category' ? (
                                    <>
                                        <select
                                            {...common}
                                            onChange={(event) =>
                                                change(
                                                    field.key,
                                                    event.target.value,
                                                )
                                            }
                                        >
                                            <option value="">
                                                Belum dipilih
                                            </option>
                                            {categoryOptions.map((option) => (
                                                <option
                                                    key={option.id}
                                                    value={String(option.id)}
                                                >
                                                    {option.name}
                                                    {!option.is_active
                                                        ? ' (Nonaktif · historis)'
                                                        : ''}
                                                </option>
                                            ))}
                                        </select>
                                        {categoryOptions.length === 0 && (
                                            <p className="text-xs text-slate-500">
                                                Belum ada kategori yang
                                                tersedia. Tambahkan melalui Data
                                                Master.
                                            </p>
                                        )}
                                    </>
                                ) : field.type === 'textarea' ? (
                                    <textarea
                                        {...common}
                                        rows={4}
                                        maxLength={field.maxLength}
                                        onChange={(event) =>
                                            change(
                                                field.key,
                                                event.target.value,
                                            )
                                        }
                                    />
                                ) : (
                                    <input
                                        {...common}
                                        type={field.type ?? 'text'}
                                        maxLength={field.maxLength}
                                        placeholder={field.placeholder}
                                        max={
                                            field.type === 'date'
                                                ? today
                                                : field.type === 'number'
                                                  ? 4294967295
                                                  : undefined
                                        }
                                        min={
                                            field.type === 'number'
                                                ? 1
                                                : undefined
                                        }
                                        step={
                                            field.type === 'number'
                                                ? 1
                                                : undefined
                                        }
                                        onChange={(event) =>
                                            change(
                                                field.key,
                                                event.target.value,
                                            )
                                        }
                                    />
                                )}
                                {field.hint && (
                                    <p
                                        id={`${id}-hint`}
                                        className="text-xs text-slate-500"
                                    >
                                        {field.hint}
                                    </p>
                                )}
                                {error && (
                                    <p
                                        id={`${id}-error`}
                                        className="text-xs font-semibold text-rose-700"
                                    >
                                        {error}
                                    </p>
                                )}
                            </div>
                        </Fragment>
                    );
                })}
            </fieldset>
            <div className="flex flex-wrap items-center justify-between gap-2 border-t border-replika-surface-alt pt-4">
                <Link
                    href={informationUrl}
                    className={secondary}
                    onClick={(event) => {
                        if (
                            form.processing ||
                            (form.isDirty &&
                                !window.confirm(
                                    'Perubahan metadata belum disimpan. Kembali tanpa menyimpan?',
                                ))
                        )
                            event.preventDefault();
                    }}
                >
                    <ArrowLeft size={16} /> Informasi Umum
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
                {publication.current_step >= 3
                    ? 'Progres Kepenulisan telah tercapai. Simpan & Lanjutkan untuk membuka form Kepenulisan.'
                    : 'Simpan & Lanjutkan memeriksa ulang kelengkapan Informasi Umum dan Metadata.'}{' '}
                Pengajuan belum dikirim.
            </p>
        </form>
    );
}

export default function PublicationMetadata(props: Props) {
    return (
        <>
            <Head title={`Metadata ${props.publicationType.label}`} />
            <PublicationWizardShell
                publicationType={props.publicationType}
                publication={props.publication}
                activeStep={2}
            >
                <MetadataForm key={props.publication.id} {...props} />
            </PublicationWizardShell>
        </>
    );
}
