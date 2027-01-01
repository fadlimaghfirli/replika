import { Head, useForm } from '@inertiajs/react';
import { ArrowRight, Plus, Save, X } from 'lucide-react';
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

type Information = {
    title: string | null;
    abstract: string | null;
    keywords: string[];
    publication_year: number | null;
    submitted_for: number | null;
    field_of_study_ids: number[];
};

type Props = {
    publicationType: PublicationType;
    publication: PublicationRow;
    information: Information;
    ownerOptions: OwnerOption[];
    fieldOptions: { id: number; name: string; is_active: boolean }[];
    currentYear: number;
    saveUrl: string;
    notice: string | null;
    canChooseOwner?: boolean;
};

const control =
    'w-full rounded-xl border border-replika-surface-alt bg-white px-3 py-2.5 text-sm outline-none focus:border-replika-accent-5 focus:ring-2 focus:ring-blue-100 disabled:opacity-60';
const label = 'block text-sm font-bold';

function InformationForm({
    information,
    ownerOptions,
    fieldOptions,
    currentYear,
    saveUrl,
    notice,
    canChooseOwner = true,
}: Props) {
    const form = useForm({
        title: information.title ?? '',
        abstract: information.abstract ?? '',
        keywords: information.keywords,
        publication_year:
            information.publication_year === null
                ? ''
                : String(information.publication_year),
        submitted_for:
            information.submitted_for === null
                ? ''
                : String(information.submitted_for),
        field_of_study_ids: information.field_of_study_ids,
    });
    const { data, errors } = form;

    function save(advance: boolean) {
        if (form.processing) return;
        form.transform((values) => ({
            ...values,
            title: values.title.trim() || null,
            abstract: values.abstract.trim() || null,
            keywords: values.keywords
                .map((keyword) => keyword.trim())
                .filter(Boolean),
            publication_year:
                values.publication_year === ''
                    ? null
                    : Number(values.publication_year),
            submitted_for:
                values.submitted_for === ''
                    ? null
                    : Number(values.submitted_for),
            advance,
        }));
        form.patch(saveUrl, { preserveScroll: true, preserveState: 'errors' });
    }

    function toggleField(id: number, checked: boolean) {
        form.setData(
            'field_of_study_ids',
            checked
                ? [...data.field_of_study_ids, id]
                : data.field_of_study_ids.filter((field) => field !== id),
        );
    }

    return (
        <form
            noValidate
            className="space-y-5"
            onSubmit={(event) => {
                event.preventDefault();
                save(false);
            }}
        >
            <div>
                <h3 className="text-lg font-black">1. Informasi Umum</h3>
                <p className="mt-1 text-sm text-slate-500">
                    Isi data publikasi. Semua kolom dapat dikosongkan sementara
                    saat menyimpan draft.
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
                        {Object.entries(errors).map(([key, message]) => (
                            <li key={key}>{message}</li>
                        ))}
                    </ul>
                </div>
            )}
            <fieldset disabled={form.processing} className="min-w-0 space-y-5">
                <div className="space-y-2">
                    <label htmlFor="publication-title" className={label}>
                        Judul publikasi
                    </label>
                    <textarea
                        id="publication-title"
                        rows={2}
                        maxLength={500}
                        className={control}
                        value={data.title}
                        onChange={(event) =>
                            form.setData('title', event.target.value)
                        }
                        aria-invalid={Boolean(errors.title)}
                        placeholder="Masukkan judul publikasi"
                    />
                    <p className="text-xs text-slate-500">
                        {data.title.length}/500 karakter
                    </p>
                </div>
                <div className="space-y-2">
                    <label htmlFor="publication-abstract" className={label}>
                        Abstrak / Deskripsi
                    </label>
                    <textarea
                        id="publication-abstract"
                        rows={6}
                        maxLength={10000}
                        className={control}
                        value={data.abstract}
                        onChange={(event) =>
                            form.setData('abstract', event.target.value)
                        }
                        aria-invalid={Boolean(errors.abstract)}
                        placeholder="Masukkan abstrak atau deskripsi publikasi"
                    />
                    <p className="text-xs text-slate-500">
                        {data.abstract.length}/10.000 karakter
                    </p>
                </div>
                <fieldset className="space-y-2">
                    <legend className={label}>Kata kunci</legend>
                    <p className="text-xs text-slate-500">
                        Tambahkan hingga 10 kata atau frasa, masing-masing
                        maksimal 100 karakter.
                    </p>
                    {data.keywords.map((keyword, index) => (
                        <div key={index} className="flex items-center gap-2">
                            <input
                                aria-label={`Kata kunci ${index + 1}`}
                                maxLength={100}
                                className={control}
                                value={keyword}
                                onChange={(event) =>
                                    form.setData(
                                        'keywords',
                                        data.keywords.map((value, position) =>
                                            position === index
                                                ? event.target.value
                                                : value,
                                        ),
                                    )
                                }
                            />
                            <button
                                type="button"
                                aria-label={`Hapus kata kunci ${index + 1}`}
                                className={secondary}
                                onClick={() =>
                                    form.setData(
                                        'keywords',
                                        data.keywords.filter(
                                            (_, position) => position !== index,
                                        ),
                                    )
                                }
                            >
                                <X size={16} />
                            </button>
                        </div>
                    ))}
                    <button
                        type="button"
                        className={secondary}
                        disabled={data.keywords.length >= 10}
                        onClick={() =>
                            form.setData('keywords', [...data.keywords, ''])
                        }
                    >
                        <Plus size={16} /> Tambah kata kunci
                    </button>
                </fieldset>
                <div className="grid gap-5 lg:grid-cols-[minmax(0,1fr)_minmax(0,2fr)]">
                    <div className="min-w-0 space-y-2">
                        <label htmlFor="publication-year" className={label}>
                            Tahun publikasi
                        </label>
                        <input
                            id="publication-year"
                            type="number"
                            min={1}
                            max={currentYear}
                            step={1}
                            className={control}
                            value={data.publication_year}
                            onChange={(event) =>
                                form.setData(
                                    'publication_year',
                                    event.target.value,
                                )
                            }
                            aria-invalid={Boolean(errors.publication_year)}
                            placeholder={String(currentYear)}
                        />
                        <p className="text-xs text-slate-500">
                            Tidak melebihi tahun berjalan ({currentYear}).
                        </p>
                    </div>
                    <div className="min-w-0 space-y-2">
                        <label htmlFor="publication-owner" className={label}>
                            Pemilik pengajuan
                        </label>
                        {canChooseOwner ? (
                            <PublicationOwnerSelect
                                id="publication-owner"
                                options={ownerOptions}
                                value={data.submitted_for}
                                onChange={(value) =>
                                    form.setData('submitted_for', value)
                                }
                                disabled={form.processing}
                                invalid={Boolean(errors.submitted_for)}
                            />
                        ) : (
                            <div
                                className={`${control} flex min-h-11 items-center font-semibold text-replika-accent-4`}
                            >
                                {ownerOptions.find(
                                    (option) =>
                                        String(option.id) ===
                                        data.submitted_for,
                                )?.name ?? 'Akun Anda'}
                            </div>
                        )}
                        <p className="text-xs text-slate-500">
                            Pemilik harus dicantumkan sebagai salah satu penulis
                            pada langkah Kepenulisan.
                        </p>
                    </div>
                </div>
                <fieldset className="space-y-2">
                    <legend className={label}>Bidang keilmuan</legend>
                    <p className="text-xs text-slate-500">
                        Pilih minimal satu bidang aktif untuk melanjutkan.
                        Maksimal 50 pilihan.
                    </p>
                    {fieldOptions.length === 0 ? (
                        <p className="rounded-xl bg-slate-50 p-3 text-sm text-slate-600">
                            Belum ada bidang keilmuan yang dapat dipilih.
                            Tambahkan melalui Data Master.
                        </p>
                    ) : (
                        <div className="grid max-h-72 gap-2 overflow-y-auto sm:grid-cols-2">
                            {fieldOptions.map((field) => {
                                const checked =
                                    data.field_of_study_ids.includes(field.id);
                                return (
                                    <label
                                        key={field.id}
                                        className="flex items-start gap-3 rounded-xl border border-replika-surface-alt p-3 text-sm"
                                    >
                                        <input
                                            type="checkbox"
                                            checked={checked}
                                            disabled={
                                                !checked &&
                                                data.field_of_study_ids
                                                    .length >= 50
                                            }
                                            onChange={(event) =>
                                                toggleField(
                                                    field.id,
                                                    event.target.checked,
                                                )
                                            }
                                            className="mt-1 size-4 shrink-0 accent-replika-accent-5"
                                        />
                                        <span className="wrap-anywhere">
                                            {field.name}
                                            {!field.is_active && (
                                                <span className="block text-xs text-slate-500">
                                                    Nonaktif · historis
                                                </span>
                                            )}
                                        </span>
                                    </label>
                                );
                            })}
                        </div>
                    )}
                </fieldset>
            </fieldset>
            <div className="flex flex-wrap items-center justify-end gap-2 border-t border-replika-surface-alt pt-4">
                <button
                    type="submit"
                    disabled={form.processing}
                    className={secondary}
                >
                    <Save size={16} /> Simpan Draft
                </button>
                <button
                    type="button"
                    disabled={form.processing}
                    className={primary}
                    onClick={() => save(true)}
                >
                    {form.processing ? 'Menyimpan...' : 'Simpan & Lanjutkan'}{' '}
                    <ArrowRight size={16} />
                </button>
            </div>
            <p className="text-xs text-slate-500">
                Simpan & Lanjutkan membuka langkah Metadata setelah informasi
                umum lengkap. Pengajuan tetap tersimpan sebagai draft.
            </p>
        </form>
    );
}

export default function PublicationWizard(props: Props) {
    return (
        <>
            <Head title={`Informasi Umum ${props.publicationType.label}`} />
            <PublicationWizardShell
                publicationType={props.publicationType}
                publication={props.publication}
                activeStep={1}
            >
                <InformationForm key={props.publication.id} {...props} />
            </PublicationWizardShell>
        </>
    );
}
