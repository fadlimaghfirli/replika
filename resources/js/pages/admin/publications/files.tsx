import { Head, Link, useForm } from '@inertiajs/react';
import {
    ArrowLeft,
    ArrowRight,
    Download,
    FileText,
    RefreshCw,
    Save,
    Trash2,
    Upload,
} from 'lucide-react';
import { useRef, useState } from 'react';
import {
    primary,
    secondary,
    type PublicationRow,
    type PublicationType,
} from '@/components/admin/publications/publication-navigation';
import PublicationWizardShell from '@/components/admin/publications/publication-wizard-shell';
import PublicationDocumentPreview from '@/components/publications/publication-document-preview';

type Category = {
    value: string;
    label: string;
    required: boolean;
    conditional: boolean;
    mime_types: string[];
};

type DocumentRow = {
    id: number;
    category: string;
    original_name: string;
    mime_type: string;
    size: number;
    created_at: string | null;
    download_url: string;
    preview_url: string;
    replace_url: string;
    delete_url: string;
};

type Props = {
    publicationType: PublicationType;
    publication: PublicationRow;
    documents: DocumentRow[];
    categories: Category[];
    maxFiles: number;
    maxTotalBytes: number;
    authorsUrl: string;
    uploadUrl: string;
    advanceUrl: string;
    notice: string | null;
};

const MiB = 1024 * 1024;
const control =
    'w-full rounded-xl border border-replika-surface-alt bg-white px-3 py-2.5 text-sm outline-none focus:border-replika-accent-5 focus:ring-2 focus:ring-blue-100 disabled:opacity-60';
const disabledStyle = ' disabled:cursor-not-allowed disabled:opacity-50';

function formatSize(bytes: number) {
    return bytes >= MiB
        ? `${(bytes / MiB).toLocaleString('id-ID', { maximumFractionDigits: 2 })} MiB`
        : `${(bytes / 1024).toLocaleString('id-ID', { maximumFractionDigits: 1 })} KiB`;
}

function FilesForm({
    publicationType,
    publication,
    documents,
    categories,
    maxFiles,
    maxTotalBytes,
    authorsUrl,
    uploadUrl,
    advanceUrl,
    notice,
}: Props) {
    const uploadPanel = useRef<HTMLFormElement>(null);
    const [replacementId, setReplacementId] = useState<number | null>(null);
    const [inputKey, setInputKey] = useState(0);
    const upload = useForm<{ category: string; file: File | null }>({
        category: '',
        file: null,
    });
    const remove = useForm({});
    const advance = useForm({ article_manuscript_shows_publication: false });
    const replacement = documents.find(
        (document) => document.id === replacementId,
    );
    const category = categories.find(
        (item) =>
            item.value === (replacement?.category ?? upload.data.category),
    );
    const total = documents.reduce((sum, document) => sum + document.size, 0);
    const busy = upload.processing || remove.processing || advance.processing;
    const article = publicationType.kind === 'artikel';
    const messages = [
        ...Object.entries(upload.errors),
        ...Object.entries(remove.errors),
        ...Object.entries(advance.errors),
    ];

    function clearSelection() {
        upload.reset();
        upload.clearErrors();
        setReplacementId(null);
        setInputKey((key) => key + 1);
    }

    function selectReplacement(document: DocumentRow) {
        if (
            upload.data.file &&
            !window.confirm('Batalkan pilihan file yang belum diunggah?')
        )
            return;
        clearSelection();
        setReplacementId(document.id);
        uploadPanel.current?.scrollIntoView({
            behavior: 'smooth',
            block: 'start',
        });
    }

    function submitFile() {
        if (
            busy ||
            !upload.data.file ||
            !category ||
            (!replacement && documents.length >= maxFiles)
        )
            return;
        upload.clearErrors();
        advance.clearErrors();
        remove.clearErrors();
        upload.post(replacement?.replace_url ?? uploadUrl, {
            forceFormData: true,
            preserveScroll: true,
            preserveState: 'errors',
        });
    }

    function deleteDocument(document: DocumentRow) {
        if (busy || !window.confirm(`Hapus dokumen ${document.original_name}?`))
            return;
        remove.clearErrors();
        upload.clearErrors();
        advance.clearErrors();
        remove.delete(document.delete_url, {
            preserveScroll: true,
            preserveState: 'errors',
        });
    }

    function continueWizard() {
        if (busy || upload.data.file) return;
        upload.clearErrors();
        remove.clearErrors();
        advance.clearErrors();
        advance.patch(advanceUrl, { preserveState: 'errors' });
    }

    function allowLeave() {
        return (
            !busy &&
            (!upload.data.file ||
                window.confirm(
                    'File yang dipilih belum diunggah. Tinggalkan halaman?',
                ))
        );
    }

    return (
        <div className="space-y-5">
            <div>
                <h3 className="text-lg font-black">4. Dokumen Publikasi</h3>
                <p className="mt-1 text-sm text-slate-500">
                    Unggah dokumen karya yang sudah resmi diterbitkan atau
                    dicatat. Setiap unggahan, penggantian, dan penghapusan yang
                    berhasil langsung tersimpan pada pengajuan ini.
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
                    className="space-y-2 rounded-xl border border-rose-200 bg-rose-50 p-3 text-sm text-rose-800"
                >
                    <p className="font-bold">
                        Periksa kembali informasi berikut:
                    </p>
                    <ul className="list-disc space-y-1 pl-5">
                        {messages.map(([key, message], index) => (
                            <li key={`${key}-${index}`}>{String(message)}</li>
                        ))}
                    </ul>
                </div>
            )}
            <section className="space-y-3 rounded-xl border border-replika-surface-alt p-4">
                <h4 className="text-sm font-black">Persyaratan dokumen</h4>
                <ul className="grid gap-2 lg:grid-cols-2">
                    {categories.map((item) => {
                        const count = documents.filter(
                            (document) => document.category === item.value,
                        ).length;
                        const required =
                            item.required ||
                            (item.conditional &&
                                !advance.data
                                    .article_manuscript_shows_publication);
                        return (
                            <li
                                key={item.value}
                                className="flex items-start justify-between gap-2 text-sm"
                            >
                                <div>
                                    <p className="font-bold">{item.label}</p>
                                    <p className="text-xs text-slate-500">
                                        {item.conditional
                                            ? 'Kondisional'
                                            : item.required
                                              ? 'Wajib sebelum lanjut'
                                              : 'Opsional'}
                                    </p>
                                </div>
                                <span
                                    className={`shrink-0 rounded-full px-2 py-1 text-xs font-bold ${count > 0 ? 'bg-emerald-50 text-emerald-800' : required ? 'bg-amber-50 text-amber-800' : 'bg-slate-100 text-slate-600'}`}
                                >
                                    {count > 0
                                        ? `${count} tersimpan`
                                        : 'Belum ada'}
                                </span>
                            </li>
                        );
                    })}
                </ul>
                <p className="text-xs text-slate-500">
                    Indikator di atas berdasarkan metadata yang tersimpan.
                    Kelengkapan dan keberadaan fisik file diperiksa server saat
                    melanjutkan.
                </p>
                {article && (
                    <label className="flex items-start gap-2 border-t border-replika-surface-alt pt-3 text-sm">
                        <input
                            type="checkbox"
                            className="mt-1 size-4 accent-replika-accent-5"
                            checked={
                                advance.data
                                    .article_manuscript_shows_publication
                            }
                            disabled={busy}
                            onChange={(event) => {
                                advance.setData(
                                    'article_manuscript_shows_publication',
                                    event.target.checked,
                                );
                                advance.clearErrors();
                            }}
                        />
                        <span>
                            Naskah PDF utama sudah memuat bukti resmi penerbitan
                            sehingga tidak diperlukan bukti terpisah. LoA saja
                            tidak cukup.{' '}
                            <span className="block text-xs text-slate-500">
                                Deklarasi ini perlu dikonfirmasi kembali pada
                                Review dan bukan hasil validasi Admin.
                            </span>
                        </span>
                    </label>
                )}
            </section>
            <section className="space-y-3 rounded-xl border border-replika-surface-alt p-4">
                <div className="flex flex-wrap items-center justify-between gap-2">
                    <h4 className="text-sm font-black">
                        Kapasitas penyimpanan
                    </h4>
                    <span className="text-xs font-bold text-slate-600">
                        {documents.length}/{maxFiles} file · {formatSize(total)}{' '}
                        / {formatSize(maxTotalBytes)}
                    </span>
                </div>
                <progress
                    className="h-2 w-full accent-replika-accent-5"
                    aria-label="Kapasitas dokumen"
                    max={maxTotalBytes}
                    value={Math.min(total, maxTotalBytes)}
                />
                <p className="text-xs text-slate-500">
                    PDF maksimal 20 MiB; JPG/JPEG dan PNG maksimal 5 MiB per
                    file. Naskah utama hanya PDF.
                </p>
            </section>
            <form
                ref={uploadPanel}
                noValidate
                className="space-y-3 rounded-xl border border-replika-surface-alt p-4"
                onSubmit={(event) => {
                    event.preventDefault();
                    submitFile();
                }}
            >
                <div className="flex flex-wrap items-center justify-between gap-2">
                    <h4 className="text-sm font-black">
                        {replacement
                            ? `Ganti: ${replacement.original_name}`
                            : 'Unggah dokumen'}
                    </h4>
                    {replacement && (
                        <button
                            type="button"
                            className={secondary + disabledStyle}
                            disabled={busy}
                            onClick={clearSelection}
                        >
                            Batalkan penggantian
                        </button>
                    )}
                </div>
                <fieldset disabled={busy} className="min-w-0 space-y-3">
                    <label
                        className="block space-y-2 text-sm font-bold"
                        htmlFor="document-category"
                    >
                        <span>Kategori dokumen</span>
                        <select
                            id="document-category"
                            className={control}
                            value={
                                replacement?.category ?? upload.data.category
                            }
                            disabled={Boolean(replacement) || busy}
                            onChange={(event) => {
                                upload.setData({
                                    category: event.target.value,
                                    file: null,
                                });
                                upload.clearErrors();
                                setInputKey((key) => key + 1);
                            }}
                        >
                            <option value="">Pilih kategori</option>
                            {categories.map((item) => (
                                <option key={item.value} value={item.value}>
                                    {item.label}
                                </option>
                            ))}
                        </select>
                    </label>
                    <label
                        className="flex min-w-0 flex-col gap-2 rounded-xl border border-dashed border-replika-surface-alt bg-slate-50 p-4 text-sm font-bold"
                        htmlFor="document-file"
                    >
                        <span className="flex items-center gap-2">
                            <Upload
                                size={20}
                                className="text-replika-accent-5"
                            />{' '}
                            Pilih file
                        </span>
                        <input
                            key={inputKey}
                            id="document-file"
                            type="file"
                            accept={
                                category?.mime_types.join(',') ??
                                'application/pdf,image/jpeg,image/png'
                            }
                            disabled={!category || busy}
                            className="w-full min-w-0 text-sm file:mr-3 file:rounded-lg file:border-0 file:bg-white file:px-3 file:py-2 file:font-semibold disabled:opacity-50"
                            onChange={(event) => {
                                upload.setData(
                                    'file',
                                    event.target.files?.[0] ?? null,
                                );
                                upload.clearErrors();
                            }}
                        />
                        {upload.data.file && (
                            <span className="font-normal wrap-anywhere">
                                {upload.data.file.name} ·{' '}
                                {formatSize(upload.data.file.size)}
                            </span>
                        )}
                    </label>
                </fieldset>
                {upload.progress && (
                    <div className="space-y-1">
                        <p className="text-xs font-semibold" role="status">
                            Mengunggah {upload.progress.percentage ?? 0}%
                        </p>
                        <progress
                            className="h-2 w-full accent-replika-accent-5"
                            aria-label="Progres upload"
                            max={100}
                            value={upload.progress.percentage ?? 0}
                        />
                    </div>
                )}
                <button
                    type="submit"
                    className={primary + disabledStyle}
                    disabled={
                        busy ||
                        !category ||
                        !upload.data.file ||
                        (!replacement && documents.length >= maxFiles)
                    }
                >
                    {replacement ? (
                        <RefreshCw size={16} />
                    ) : (
                        <Upload size={16} />
                    )}
                    {upload.processing
                        ? 'Mengunggah...'
                        : replacement
                          ? 'Ganti Dokumen'
                          : 'Unggah & Simpan'}
                </button>
                {replacement && (
                    <p className="text-xs text-slate-500">
                        Kategori tetap sama. Dokumen lama dipertahankan jika
                        penggantian gagal.
                    </p>
                )}
            </form>
            <section className="space-y-3">
                <h4 className="text-sm font-black">Dokumen tersimpan</h4>
                {documents.length === 0 && (
                    <p className="rounded-xl border border-dashed border-replika-surface-alt p-6 text-center text-sm text-slate-500">
                        Belum ada dokumen yang diunggah.
                    </p>
                )}
                {documents.map((document) => (
                    <article
                        key={document.id}
                        className="rounded-xl border border-replika-surface-alt p-3 sm:p-4"
                    >
                        <div className="flex flex-wrap items-start justify-between gap-3">
                            <div className="flex min-w-0 flex-1 items-start gap-3">
                                <FileText
                                    size={24}
                                    className="shrink-0 text-replika-accent-5"
                                />
                                <div className="min-w-0 space-y-1">
                                    <p className="text-sm font-bold wrap-anywhere">
                                        {document.original_name}
                                    </p>
                                    <p className="text-xs text-slate-500">
                                        {categories.find(
                                            (item) =>
                                                item.value ===
                                                document.category,
                                        )?.label ?? document.category}{' '}
                                        · {formatSize(document.size)}
                                    </p>
                                    {document.created_at && (
                                        <p className="text-xs text-slate-500">
                                            Diunggah {document.created_at}
                                        </p>
                                    )}
                                </div>
                            </div>
                            <div className="flex flex-wrap gap-2">
                                <a
                                    href={document.download_url}
                                    className={secondary}
                                    aria-label={`Unduh ${document.original_name}`}
                                >
                                    <Download size={16} /> Unduh
                                </a>
                                <button
                                    type="button"
                                    className={secondary + disabledStyle}
                                    disabled={busy}
                                    onClick={() => selectReplacement(document)}
                                    aria-label={`Ganti ${document.original_name}`}
                                >
                                    <RefreshCw size={16} /> Ganti
                                </button>
                                <button
                                    type="button"
                                    className={`${secondary} text-rose-700${disabledStyle}`}
                                    disabled={busy || Boolean(upload.data.file)}
                                    onClick={() => deleteDocument(document)}
                                    aria-label={`Hapus ${document.original_name}`}
                                >
                                    <Trash2 size={16} /> Hapus
                                </button>
                            </div>
                        </div>
                        <PublicationDocumentPreview
                            fileName={document.original_name}
                            mimeType={document.mime_type}
                            previewUrl={document.preview_url}
                        />
                    </article>
                ))}
            </section>
            <p className="text-xs text-slate-500">
                Dokumen bersifat privat. Perubahan dokumen membatalkan
                konfirmasi persetujuan penulis sebelumnya.
            </p>
            {upload.data.file && (
                <p className="text-sm text-amber-800">
                    Unggah file yang dipilih atau batalkan pilihannya sebelum
                    melanjutkan.
                </p>
            )}
            {upload.data.file && !replacement && (
                <button
                    type="button"
                    className={secondary + disabledStyle}
                    disabled={busy}
                    onClick={clearSelection}
                >
                    Batalkan pilihan file
                </button>
            )}
            <div className="flex flex-wrap items-center justify-between gap-2 border-t border-replika-surface-alt pt-4">
                <Link
                    href={authorsUrl}
                    className={secondary}
                    onClick={(event) => {
                        if (!allowLeave()) event.preventDefault();
                    }}
                >
                    <ArrowLeft size={16} /> Kepenulisan
                </Link>
                <div className="flex flex-wrap gap-2">
                    <Link
                        href={publication.show_url}
                        className={secondary}
                        onClick={(event) => {
                            if (!allowLeave()) event.preventDefault();
                        }}
                    >
                        <Save size={16} /> Selesai (Draft tersimpan)
                    </Link>
                    <button
                        type="button"
                        className={primary + disabledStyle}
                        disabled={busy || Boolean(upload.data.file)}
                        onClick={continueWizard}
                    >
                        {advance.processing
                            ? 'Memeriksa...'
                            : 'Simpan & Lanjutkan'}{' '}
                        <ArrowRight size={16} />
                    </button>
                </div>
            </div>
            <p className="text-xs text-slate-500">
                Simpan & Lanjutkan memeriksa kembali seluruh persyaratan dari
                langkah 1 hingga 4 sebelum membuka Review. Pengajuan belum
                dikirim.
            </p>
        </div>
    );
}

export default function PublicationFiles(props: Props) {
    return (
        <>
            <Head title={`Dokumen ${props.publicationType.label}`} />
            <PublicationWizardShell
                publicationType={props.publicationType}
                publication={props.publication}
                activeStep={4}
            >
                <FilesForm key={props.publication.id} {...props} />
            </PublicationWizardShell>
        </>
    );
}
