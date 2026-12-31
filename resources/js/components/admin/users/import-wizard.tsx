import { router } from '@inertiajs/react';
import * as Dialog from '@radix-ui/react-dialog';
import {
    AlertCircle,
    ArrowLeft,
    ArrowRight,
    Check,
    CheckCircle2,
    ChevronLeft,
    ChevronRight,
    Clock3,
    Download,
    FileSpreadsheet,
    GraduationCap,
    LoaderCircle,
    Upload,
    Users,
    X,
} from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import { toast } from 'sonner';
import {
    confirmImport,
    discardPreview,
    downloadImportReport,
    errorMessage,
    getPreview,
    ImportRequestError,
    MAX_FILE_BYTES,
    MAX_ROWS,
    templateUrl,
    uploadPreview,
    type ImportPreview,
    type ImportRole,
    type ImportResult,
    type PreviewFilter,
    type PreviewRow,
} from './import-data';
import { academic, primary, roles } from './user-data';

const secondary =
    'inline-flex min-h-11 items-center justify-center gap-1.5 rounded-xl border border-replika-surface-alt bg-white px-4 text-sm font-bold text-replika-accent-4 transition-colors hover:border-replika-accent-5 hover:text-replika-accent-5 disabled:opacity-50 disabled:pointer-events-none focus-visible:ring-2 focus-visible:ring-replika-accent-5 focus-visible:outline-none';
const stages = ['Jenis', 'Unggah', 'Pratinjau', 'Konfirmasi', 'Hasil'];
const pageSize = 10;
const categories = [
    {
        key: 'all',
        label: 'Semua baris',
        tone: 'bg-replika-background-3 text-replika-accent-4',
    },
    {
        key: 'valid',
        label: 'Valid',
        tone: 'bg-replika-accent-10 text-replika-accent-7',
    },
    {
        key: 'duplicate',
        label: 'Duplikat',
        tone: 'bg-replika-surface-3 text-orange-700',
    },
    { key: 'invalid', label: 'Bermasalah', tone: 'bg-rose-100 text-rose-700' },
] as const;

const fields: Record<string, string> = {
    name: 'Nama lengkap',
    role: 'Peran',
    nim: 'NIM',
    nidn: 'NIDN',
    nip: 'NIP',
    cohort_year: 'Angkatan',
    academic_status: 'Status akademik',
    email: 'Email institusi',
    whatsapp_number: 'No. WhatsApp',
};

function display(value: unknown): string {
    return typeof value === 'string' && value !== ''
        ? value
        : typeof value === 'number'
          ? String(value)
          : '—';
}

function academicLabel(value: unknown) {
    if (value === 'aktif' || value === 'alumni' || value === 'nonaktif') {
        return academic[value];
    }
    return display(value);
}

function RowErrors({ row }: { row: PreviewRow }) {
    const errors = Object.entries(row.errors);
    if (errors.length === 0) {
        return (
            <span className="text-xs font-semibold text-slate-600">
                {row.status === 'valid'
                    ? 'Siap diimpor'
                    : 'Periksa data pada Excel.'}
            </span>
        );
    }
    return (
        <ul className="space-y-1 text-xs font-semibold text-slate-600">
            {errors.map(([field, messages]) => (
                <li key={field} className="wrap-anywhere">
                    <span className="font-bold">
                        {fields[field] ?? field}:{' '}
                    </span>
                    {messages.join(' ')}
                </li>
            ))}
        </ul>
    );
}

function PreviewTable({ preview }: { preview: ImportPreview }) {
    const [filter, setFilter] = useState<PreviewFilter>('all');
    const [page, setPage] = useState(1);
    const student = preview.role === 'mahasiswa';
    const filtered = preview.rows.filter(
        (row) => filter === 'all' || row.status === filter,
    );
    const lastPage = Math.max(1, Math.ceil(filtered.length / pageSize));
    const currentPage = Math.min(page, lastPage);
    const rows = filtered.slice(
        (currentPage - 1) * pageSize,
        currentPage * pageSize,
    );

    return (
        <div className="space-y-4">
            <div
                className="grid grid-cols-2 gap-2 sm:grid-cols-4"
                aria-label="Filter hasil validasi"
            >
                {categories.map(({ key, label, tone }) => (
                    <button
                        type="button"
                        key={key}
                        aria-pressed={filter === key}
                        onClick={() => {
                            setFilter(key);
                            setPage(1);
                        }}
                        className={
                            'min-w-0 rounded-replika-15 border p-3 text-left transition-colors focus-visible:ring-2 focus-visible:ring-replika-accent-5 focus-visible:outline-none ' +
                            (filter === key
                                ? 'border-replika-accent-5 ring-1 ring-replika-accent-5'
                                : 'border-replika-surface-alt hover:border-replika-accent')
                        }
                    >
                        <span
                            className={
                                'inline-block rounded-lg px-2 py-1 text-xs font-bold wrap-anywhere ' +
                                tone
                            }
                        >
                            {label}
                        </span>
                        <span className="mt-2 block text-2xl font-black tabular-nums">
                            {preview.summary[
                                key === 'all' ? 'total' : key
                            ].toLocaleString('id-ID')}
                        </span>
                    </button>
                ))}
            </div>
            <div
                className="overflow-x-auto rounded-replika-12 border border-replika-surface-alt"
                role="region"
                tabIndex={0}
                aria-label="Tabel pratinjau, dapat digeser horizontal"
            >
                <table className="w-full min-w-[740px] table-fixed text-left text-sm">
                    <thead className="bg-replika-background-3 text-xs font-bold">
                        <tr>
                            <th scope="col" className="w-14 px-3 py-3">
                                Baris
                            </th>
                            <th scope="col" className="w-[24%] px-3 py-3">
                                Pengguna
                            </th>
                            <th scope="col" className="w-[25%] px-3 py-3">
                                Data {student ? 'mahasiswa' : 'dosen'}
                            </th>
                            <th scope="col" className="px-3 py-3">
                                Hasil validasi
                            </th>
                        </tr>
                    </thead>
                    <tbody className="divide-y divide-replika-surface-alt">
                        {rows.map((row) => {
                            const status = categories.find(
                                (item) => item.key === row.status,
                            );
                            return (
                                <tr key={row.row} className="align-top">
                                    <td className="px-3 py-3 font-bold tabular-nums">
                                        {row.row}
                                    </td>
                                    <td className="space-y-1 px-3 py-3 wrap-anywhere">
                                        <p className="font-bold">
                                            {display(row.data.name)}
                                        </p>
                                        <p className="text-xs text-slate-600">
                                            {display(row.data.email)}
                                        </p>
                                    </td>
                                    <td className="space-y-1 px-3 py-3 text-xs font-semibold wrap-anywhere">
                                        <p>
                                            {student ? 'NIM' : 'NIDN'}:{' '}
                                            {display(
                                                row.data[
                                                    student ? 'nim' : 'nidn'
                                                ],
                                            )}
                                        </p>
                                        {student ? (
                                            <>
                                                <p>
                                                    Angkatan:{' '}
                                                    {display(
                                                        row.data.cohort_year,
                                                    )}
                                                </p>
                                                <p>
                                                    Status:{' '}
                                                    {academicLabel(
                                                        row.data
                                                            .academic_status,
                                                    )}
                                                </p>
                                            </>
                                        ) : (
                                            <p>NIP: {display(row.data.nip)}</p>
                                        )}
                                        <p>
                                            WA:{' '}
                                            {display(row.data.whatsapp_number)}
                                        </p>
                                    </td>
                                    <td className="space-y-2 px-3 py-3">
                                        <span
                                            className={
                                                'inline-block rounded-lg px-2 py-1 text-xs font-bold ' +
                                                (status?.tone ?? '')
                                            }
                                        >
                                            {status?.label}
                                        </span>
                                        <RowErrors row={row} />
                                    </td>
                                </tr>
                            );
                        })}
                        {rows.length === 0 && (
                            <tr>
                                <td
                                    colSpan={4}
                                    className="px-4 py-8 text-center text-sm font-semibold text-slate-500"
                                >
                                    Tidak ada baris dalam kategori ini.
                                </td>
                            </tr>
                        )}
                    </tbody>
                </table>
            </div>
            <div className="flex flex-wrap items-center justify-between gap-2 text-xs font-bold text-slate-600">
                <span aria-live="polite">
                    {filtered.length === 0
                        ? '0 baris'
                        : `${(currentPage - 1) * pageSize + 1}–${Math.min(currentPage * pageSize, filtered.length)} dari ${filtered.length} baris`}
                </span>
                <div className="flex items-center gap-2">
                    <button
                        type="button"
                        aria-label="Halaman pratinjau sebelumnya"
                        disabled={currentPage <= 1}
                        onClick={() => setPage(currentPage - 1)}
                        className={secondary + ' min-h-9 px-2'}
                    >
                        <ChevronLeft size={16} />
                    </button>
                    <span>
                        {currentPage} / {lastPage}
                    </span>
                    <button
                        type="button"
                        aria-label="Halaman pratinjau berikutnya"
                        disabled={currentPage >= lastPage}
                        onClick={() => setPage(currentPage + 1)}
                        className={secondary + ' min-h-9 px-2'}
                    >
                        <ChevronRight size={16} />
                    </button>
                </div>
            </div>
        </div>
    );
}

export default function ImportWizard({ initialRole }: { initialRole: string }) {
    const [open, setOpen] = useState(false);
    const [step, setStep] = useState(0);
    const [role, setRole] = useState<ImportRole>('mahasiswa');
    const [file, setFile] = useState<File | null>(null);
    const [preview, setPreview] = useState<ImportPreview | null>(null);
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState('');
    const [now, setNow] = useState(0);
    const [unavailable, setUnavailable] = useState(false);
    const [confirmed, setConfirmed] = useState(false);
    const [result, setResult] = useState<ImportResult | null>(null);
    const fileInput = useRef<HTMLInputElement>(null);
    const content = useRef<HTMLDivElement>(null);

    useEffect(() => {
        if (open) content.current?.scrollTo({ top: 0 });
    }, [open, step]);

    useEffect(() => {
        if (!open || !preview) {
            return;
        }
        const timer = window.setInterval(() => setNow(Date.now()), 1000);
        return () => window.clearInterval(timer);
    }, [open, preview]);

    const remaining = preview
        ? Math.max(0, Math.ceil((Date.parse(preview.expires_at) - now) / 1000))
        : 0;
    const expired = preview !== null && remaining === 0;
    const blocked = expired || unavailable;
    const countdown = `${Math.floor(remaining / 60)}:${String(remaining % 60).padStart(2, '0')}`;

    function reset() {
        setStep(0);
        setResult(null);
        setRole(initialRole === 'dosen' ? 'dosen' : 'mahasiswa');
        setFile(null);
        setPreview(null);
        setError('');
        setUnavailable(false);
        setConfirmed(false);
    }

    async function close() {
        if (busy) return;
        setBusy(true);
        try {
            if (preview) await discardPreview(preview);
        } catch {
            toast.warning(
                'Pratinjau belum dapat dihapus. Masa berlakunya tetap dibatasi oleh server.',
            );
        } finally {
            reset();
            setOpen(false);
            setBusy(false);
        }
    }

    function chooseFile(value: File | null): boolean {
        setError('');
        setFile(null);
        if (!value) return false;
        if (!value.name.toLowerCase().endsWith('.xlsx')) {
            setError('Gunakan file berformat .xlsx.');
        } else if (value.size === 0) {
            setError('File kosong. Pilih file Excel yang berisi data.');
        } else if (value.size > MAX_FILE_BYTES) {
            setError('Ukuran file melebihi 5 MB.');
        } else {
            setFile(value);
            return true;
        }
        return false;
    }

    async function upload() {
        if (!file || busy) return;
        setBusy(true);
        setError('');
        try {
            const result = await uploadPreview(role, file);
            setPreview(result);
            setNow(Date.now());
            setUnavailable(false);
            setConfirmed(false);
            setFile(null);
            setStep(2);
        } catch (failure) {
            setError(errorMessage(failure));
        } finally {
            setBusy(false);
        }
    }

    async function replaceFile() {
        if (busy) return;
        setBusy(true);
        setError('');
        try {
            if (preview) await discardPreview(preview);
            setPreview(null);
            setFile(null);
            setConfirmed(false);
            setUnavailable(false);
            setStep(1);
        } catch (failure) {
            setError(errorMessage(failure));
        } finally {
            setBusy(false);
        }
    }

    async function review() {
        if (!preview || busy || blocked || preview.summary.valid === 0) return;
        if (Date.now() >= Date.parse(preview.expires_at)) {
            setNow(Date.now());
            return;
        }
        setBusy(true);
        setError('');
        try {
            const result = await getPreview(preview);
            setNow(Date.now());
            setPreview(result);
            setConfirmed(false);
            setStep(3);
        } catch (failure) {
            setError(errorMessage(failure));
            if (
                failure instanceof ImportRequestError &&
                (failure.status === 404 || failure.status === 410)
            ) {
                setUnavailable(true);
            }
        } finally {
            setBusy(false);
        }
    }

    async function execute() {
        if (
            !preview ||
            busy ||
            blocked ||
            !confirmed ||
            preview.summary.valid === 0
        )
            return;
        if (Date.now() >= Date.parse(preview.expires_at)) {
            setNow(Date.now());
            return;
        }
        setBusy(true);
        setError('');
        try {
            const outcome = await confirmImport(preview);
            setResult(outcome);
            setPreview(null);
            setConfirmed(false);
            setStep(4);
            router.reload({ only: ['users', 'counts', 'years', 'filters'] });
        } catch (failure) {
            setConfirmed(false);
            setUnavailable(true);
            if (
                failure instanceof ImportRequestError &&
                [409, 410, 422].includes(failure.status)
            ) {
                setError(errorMessage(failure));
            } else {
                // Koneksi bisa terputus setelah commit. Jangan mengklaim gagal atau mengulang otomatis.
                setError(
                    'Hasil impor belum dapat dipastikan. Periksa daftar pengguna sebelum mengunggah ulang. ' +
                        errorMessage(failure),
                );
            }
            router.reload({ only: ['users', 'counts', 'years', 'filters'] });
        } finally {
            setBusy(false);
        }
    }

    return (
        <Dialog.Root
            open={open}
            onOpenChange={(next) => {
                if (next) {
                    reset();
                    setOpen(true);
                } else if (!busy) {
                    void close();
                }
            }}
        >
            <Dialog.Trigger asChild>
                <button type="button" className={secondary}>
                    <Upload size={18} aria-hidden="true" /> Impor Excel
                </button>
            </Dialog.Trigger>
            <Dialog.Portal>
                <Dialog.Overlay className="fixed inset-0 z-[60] bg-slate-950/35 motion-safe:animate-in motion-safe:fade-in" />
                <Dialog.Content
                    onEscapeKeyDown={(event) => {
                        if (busy) event.preventDefault();
                    }}
                    onPointerDownOutside={(event) => event.preventDefault()}
                    className="fixed top-1/2 left-1/2 z-[61] flex max-h-[92dvh] w-[calc(100%_-_2rem)] max-w-[980px] -translate-x-1/2 -translate-y-1/2 flex-col overflow-hidden rounded-replika-20 bg-white text-replika-accent-4 [color-scheme:light] shadow-xl outline-none"
                >
                    <header className="shrink-0 border-b border-replika-surface-alt p-4 sm:p-6">
                        <div className="flex items-start justify-between gap-3">
                            <div>
                                <Dialog.Title className="text-xl font-black">
                                    Impor Pengguna
                                </Dialog.Title>
                                <Dialog.Description className="mt-1 text-sm font-semibold text-slate-600">
                                    Tambahkan calon akun mahasiswa atau dosen
                                    melalui template Excel resmi REPLIKA.
                                </Dialog.Description>
                            </div>
                            <Dialog.Close asChild>
                                <button
                                    type="button"
                                    disabled={busy}
                                    aria-label="Tutup impor"
                                    className="shrink-0 rounded-lg p-2 hover:bg-replika-background-3 disabled:opacity-50"
                                >
                                    <X size={20} />
                                </button>
                            </Dialog.Close>
                        </div>
                        <ol
                            className="mt-4 grid grid-cols-5 gap-1"
                            aria-label="Tahapan impor"
                        >
                            {stages.map((label, index) => (
                                <li
                                    key={label}
                                    aria-current={
                                        step === index ? 'step' : undefined
                                    }
                                    className="flex min-w-0 flex-col items-center gap-1 text-center sm:flex-row sm:justify-center sm:gap-2"
                                >
                                    <span
                                        className={
                                            'grid size-7 shrink-0 place-items-center rounded-full text-xs font-bold ' +
                                            (index === step
                                                ? 'bg-replika-accent-5 text-white'
                                                : index < step
                                                  ? 'bg-replika-accent-10 text-replika-accent-7'
                                                  : 'bg-replika-background-3 text-replika-accent-6')
                                        }
                                    >
                                        {index < step ? (
                                            <Check
                                                size={15}
                                                aria-label="Selesai"
                                            />
                                        ) : (
                                            index + 1
                                        )}
                                    </span>
                                    <span
                                        className={
                                            'text-[10px] font-bold sm:text-xs ' +
                                            (index === step
                                                ? 'text-replika-accent-5'
                                                : 'text-replika-accent-6')
                                        }
                                    >
                                        {label}
                                    </span>
                                </li>
                            ))}
                        </ol>
                    </header>
                    <div
                        ref={content}
                        className="min-h-0 flex-1 space-y-4 overflow-y-auto overscroll-contain p-4 sm:p-6"
                        aria-busy={busy}
                    >
                        {error && (
                            <div
                                role="alert"
                                className="flex items-start gap-2 rounded-replika-12 border border-rose-200 bg-rose-50 p-3 text-sm font-semibold wrap-anywhere text-rose-700"
                            >
                                <AlertCircle size={18} className="shrink-0" />
                                <span>{error}</span>
                            </div>
                        )}
                        {preview && (
                            <div
                                className={
                                    'flex flex-wrap items-center justify-between gap-2 rounded-replika-12 border p-3 text-sm font-bold ' +
                                    (blocked
                                        ? 'border-rose-200 bg-rose-50 text-rose-700'
                                        : 'border-replika-surface-alt bg-replika-background-3')
                                }
                            >
                                <span className="inline-flex items-center gap-2">
                                    <Clock3 size={17} />
                                    {blocked
                                        ? 'Pratinjau sudah tidak dapat digunakan'
                                        : 'Sisa waktu pratinjau'}
                                </span>
                                <span className="tabular-nums">
                                    {blocked ? 'Unggah ulang file' : countdown}
                                </span>
                            </div>
                        )}
                        {step === 0 && (
                            <fieldset className="space-y-3">
                                <legend className="text-base font-black">
                                    Pilih jenis pengguna
                                </legend>
                                <div className="grid gap-3 sm:grid-cols-2">
                                    {(
                                        [
                                            {
                                                key: 'mahasiswa',
                                                Icon: GraduationCap,
                                                detail: 'NIM, angkatan, dan status akademik.',
                                            },
                                            {
                                                key: 'dosen',
                                                Icon: Users,
                                                detail: 'NIDN, NIP opsional, dan email institusi.',
                                            },
                                        ] as const
                                    ).map(({ key, Icon, detail }) => (
                                        <label
                                            key={key}
                                            className="relative cursor-pointer"
                                        >
                                            <input
                                                type="radio"
                                                name="import-role"
                                                value={key}
                                                checked={role === key}
                                                onChange={() => {
                                                    setRole(key);
                                                    setFile(null);
                                                    setError('');
                                                }}
                                                className="peer sr-only"
                                            />
                                            <span className="flex h-full flex-col gap-2 rounded-replika-15 border border-replika-surface-alt p-4 peer-checked:border-replika-accent-5 peer-checked:bg-replika-surface-4/30 peer-focus-visible:ring-2 peer-focus-visible:ring-replika-accent-5">
                                                <Icon
                                                    size={25}
                                                    className="text-replika-accent-5"
                                                />
                                                <span className="font-black">
                                                    {roles[key]}
                                                </span>
                                                <span className="text-sm font-semibold text-slate-600">
                                                    {detail}
                                                </span>
                                            </span>
                                        </label>
                                    ))}
                                </div>
                            </fieldset>
                        )}
                        {step === 1 && (
                            <div className="space-y-4">
                                <h3 className="text-base font-black">
                                    Unggah data {roles[role]}
                                </h3>
                                <div className="flex flex-wrap items-center justify-between gap-3 rounded-replika-15 border border-replika-surface-alt p-4">
                                    <div className="flex min-w-0 items-center gap-3">
                                        <FileSpreadsheet
                                            size={28}
                                            className="shrink-0 text-replika-accent-7"
                                        />
                                        <div className="min-w-0">
                                            <p className="text-sm font-bold wrap-anywhere">
                                                template-impor-{role}.xlsx
                                            </p>
                                            <p className="text-xs font-semibold text-slate-500">
                                                Petunjuk dan worksheet data
                                                kosong
                                            </p>
                                        </div>
                                    </div>
                                    <a
                                        href={templateUrl(role)}
                                        className={secondary}
                                    >
                                        <Download size={16} /> Unduh template
                                    </a>
                                </div>
                                <div className="rounded-replika-15 border border-dashed border-replika-accent p-4 sm:p-5">
                                    <label
                                        htmlFor="user-import-file"
                                        className="mb-2 block text-sm font-bold"
                                    >
                                        File Excel (.xlsx)
                                    </label>
                                    <input
                                        id="user-import-file"
                                        ref={fileInput}
                                        type="file"
                                        accept=".xlsx,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet"
                                        disabled={busy}
                                        onChange={(event) => {
                                            const selected =
                                                event.currentTarget
                                                    .files?.[0] ?? null;
                                            if (!chooseFile(selected))
                                                event.currentTarget.value = '';
                                        }}
                                        className="block w-full min-w-0 cursor-pointer rounded-xl border border-replika-surface-alt text-sm file:mr-3 file:cursor-pointer file:border-0 file:bg-replika-background-3 file:px-3 file:py-3 file:font-bold file:text-replika-accent-4 focus-visible:ring-2 focus-visible:ring-replika-accent-5 focus-visible:outline-none disabled:opacity-50"
                                    />
                                    {file && (
                                        <div className="mt-3 flex flex-wrap items-center justify-between gap-2 rounded-xl bg-replika-background-3 p-3">
                                            <div className="min-w-0">
                                                <p className="text-sm font-bold wrap-anywhere">
                                                    {file.name}
                                                </p>
                                                <p className="text-xs text-slate-600">
                                                    {(
                                                        file.size / 1024
                                                    ).toLocaleString('id-ID', {
                                                        maximumFractionDigits: 1,
                                                    })}{' '}
                                                    KB
                                                </p>
                                            </div>
                                            <button
                                                type="button"
                                                disabled={busy}
                                                className="text-xs font-bold text-replika-accent-5 hover:underline disabled:opacity-50"
                                                onClick={() => {
                                                    setFile(null);
                                                    setError('');
                                                    if (fileInput.current)
                                                        fileInput.current.value =
                                                            '';
                                                }}
                                            >
                                                Hapus pilihan
                                            </button>
                                        </div>
                                    )}
                                    <p className="mt-3 text-xs font-semibold text-slate-600">
                                        Maksimal 5 MB dan{' '}
                                        {MAX_ROWS.toLocaleString('id-ID')}{' '}
                                        baris. Gunakan nomor identitas dalam
                                        format teks.
                                    </p>
                                </div>
                            </div>
                        )}
                        {step === 2 && preview && (
                            <>
                                <h3 className="text-base font-black">
                                    Pratinjau data {roles[preview.role]}
                                </h3>
                                <PreviewTable
                                    key={preview.preview_id}
                                    preview={preview}
                                />
                                <p className="text-sm font-semibold text-slate-600">
                                    Belum ada akun yang dibuat. Hanya baris
                                    valid yang dapat dilanjutkan. Perbaiki baris
                                    lain di Excel dan unggah ulang bila
                                    diperlukan.
                                </p>
                                {preview.summary.valid === 0 && (
                                    <p
                                        role="status"
                                        className="rounded-xl bg-replika-surface-3 p-3 text-sm font-bold text-orange-800"
                                    >
                                        Tidak ada baris valid untuk diimpor.
                                    </p>
                                )}
                            </>
                        )}
                        {step === 3 && preview && (
                            <div className="space-y-4">
                                <h3 className="text-base font-black">
                                    Konfirmasi impor {roles[preview.role]}
                                </h3>
                                <dl className="space-y-3 rounded-replika-15 border border-replika-surface-alt p-4 text-sm font-semibold">
                                    {(
                                        [
                                            [
                                                'Total baris',
                                                preview.summary.total,
                                            ],
                                            [
                                                'Calon akun baru',
                                                preview.summary.valid,
                                            ],
                                            [
                                                'Duplikat dilewati',
                                                preview.summary.duplicate,
                                            ],
                                            [
                                                'Bermasalah dilewati',
                                                preview.summary.invalid,
                                            ],
                                            [
                                                'Pengiriman aktivasi otomatis',
                                                'Tidak',
                                            ],
                                        ] as const
                                    ).map(([label, value]) => (
                                        <div
                                            key={label}
                                            className="flex items-center justify-between gap-3"
                                        >
                                            <dt>{label}</dt>
                                            <dd className="font-black tabular-nums">
                                                {typeof value === 'number'
                                                    ? value.toLocaleString(
                                                          'id-ID',
                                                      )
                                                    : value}
                                            </dd>
                                        </div>
                                    ))}
                                </dl>
                                <label className="flex items-start gap-3 rounded-xl border border-replika-surface-alt p-3 text-sm font-semibold">
                                    <input
                                        type="checkbox"
                                        checked={confirmed}
                                        disabled={blocked || busy}
                                        onChange={(event) =>
                                            setConfirmed(event.target.checked)
                                        }
                                        className="mt-1 size-4 shrink-0 accent-replika-accent-5"
                                    />
                                    <span>
                                        Saya memahami bahwa hanya baris valid
                                        yang dapat dibuat sebagai akun baru.
                                        Akun lama tidak akan ditimpa dan
                                        undangan aktivasi tidak dikirim
                                        otomatis.
                                    </span>
                                </label>
                                <div
                                    role="status"
                                    className="flex items-start gap-2 rounded-xl bg-replika-background-3 p-3 text-sm font-semibold"
                                >
                                    <CheckCircle2
                                        size={19}
                                        className="shrink-0 text-replika-accent-7"
                                    />
                                    <span>
                                        {confirmed
                                            ? 'Konfirmasi sudah diperiksa. '
                                            : ''}
                                        Akun akan dibuat setelah Anda menekan
                                        tombol Impor. Undangan aktivasi tidak
                                        dikirim otomatis.
                                    </span>
                                </div>
                            </div>
                        )}
                        {step === 4 && result && (
                            <div className="space-y-4">
                                <div
                                    role="status"
                                    className="flex items-center gap-3 rounded-replika-15 bg-replika-accent-10 p-4 text-replika-accent-7"
                                >
                                    <CheckCircle2
                                        size={30}
                                        className="shrink-0"
                                    />
                                    <div>
                                        <h3 className="text-lg font-black">
                                            Impor berhasil
                                        </h3>
                                        <p className="text-sm font-semibold">
                                            {result.created.toLocaleString(
                                                'id-ID',
                                            )}{' '}
                                            akun baru telah dibuat.
                                        </p>
                                    </div>
                                </div>
                                <dl className="space-y-3 rounded-replika-15 border border-replika-surface-alt p-4 text-sm font-semibold">
                                    {(
                                        [
                                            ['Total baris', result.total],
                                            ['Akun dibuat', result.created],
                                            [
                                                'Menunggu Aktivasi',
                                                result.pending,
                                            ],
                                            ['Nonaktif', result.inactive],
                                            [
                                                'Duplikat dilewati',
                                                result.duplicate,
                                            ],
                                            [
                                                'Bermasalah dilewati',
                                                result.invalid,
                                            ],
                                        ] as const
                                    ).map(([label, value]) => (
                                        <div
                                            key={label}
                                            className="flex items-center justify-between gap-3"
                                        >
                                            <dt>{label}</dt>
                                            <dd className="font-black tabular-nums">
                                                {value.toLocaleString('id-ID')}
                                            </dd>
                                        </div>
                                    ))}
                                </dl>
                                <p className="text-sm font-semibold text-slate-600">
                                    Undangan aktivasi belum dikirim. Daftar
                                    pengguna diperbarui sesuai filter yang
                                    sedang diterapkan.
                                </p>
                                {result.report !== null && (
                                    <div className="space-y-2 rounded-replika-15 border border-replika-surface-alt p-4">
                                        <p className="text-sm font-semibold">
                                            Unduh laporan untuk mengetahui baris
                                            yang dilewati dan alasan
                                            validasinya. Perbaiki data pada
                                            template asli; laporan ini bukan
                                            template impor.
                                        </p>
                                        <button
                                            type="button"
                                            className={secondary}
                                            onClick={() => {
                                                if (result.report !== null) {
                                                    try {
                                                        downloadImportReport(
                                                            result.report,
                                                        );
                                                    } catch {
                                                        toast.error(
                                                            'Laporan tidak dapat diunduh.',
                                                        );
                                                    }
                                                }
                                            }}
                                        >
                                            <Download size={16} /> Unduh laporan
                                            Excel
                                        </button>
                                    </div>
                                )}
                            </div>
                        )}
                    </div>
                    <footer className="flex shrink-0 flex-wrap items-center justify-between gap-2 border-t border-replika-surface-alt p-4 sm:px-6">
                        <div className="flex flex-wrap gap-2">
                            {step !== 4 && (
                                <button
                                    type="button"
                                    className={secondary}
                                    disabled={busy}
                                    onClick={() => void close()}
                                >
                                    Batal
                                </button>
                            )}
                            {step === 1 && (
                                <button
                                    type="button"
                                    className={secondary}
                                    disabled={busy}
                                    onClick={() => {
                                        setStep(0);
                                        setFile(null);
                                        setError('');
                                    }}
                                >
                                    <ArrowLeft size={16} /> Kembali
                                </button>
                            )}
                            {step === 2 && (
                                <button
                                    type="button"
                                    className={secondary}
                                    disabled={busy}
                                    onClick={() => void replaceFile()}
                                >
                                    <ArrowLeft size={16} /> Unggah ulang
                                </button>
                            )}
                            {step === 3 && (
                                <button
                                    type="button"
                                    className={secondary}
                                    disabled={busy}
                                    onClick={() => {
                                        setStep(2);
                                        setConfirmed(false);
                                        setError('');
                                    }}
                                >
                                    <ArrowLeft size={16} /> Kembali
                                </button>
                            )}
                        </div>
                        <div className="flex flex-wrap items-center gap-2">
                            {busy && (
                                <span
                                    role="status"
                                    className="inline-flex items-center gap-1 text-xs font-bold"
                                >
                                    <LoaderCircle
                                        size={15}
                                        className="animate-spin"
                                    />{' '}
                                    Memproses…
                                </span>
                            )}
                            {step === 0 && (
                                <button
                                    type="button"
                                    className={primary}
                                    onClick={() => setStep(1)}
                                >
                                    Lanjutkan <ArrowRight size={16} />
                                </button>
                            )}
                            {step === 1 && (
                                <button
                                    type="button"
                                    className={primary}
                                    disabled={!file || busy}
                                    onClick={() => void upload()}
                                >
                                    Periksa file <ArrowRight size={16} />
                                </button>
                            )}
                            {step === 2 && preview && (
                                <button
                                    type="button"
                                    className={primary}
                                    disabled={
                                        busy ||
                                        blocked ||
                                        preview.summary.valid === 0
                                    }
                                    onClick={() => void review()}
                                >
                                    Lanjutkan <ArrowRight size={16} />
                                </button>
                            )}
                            {step === 3 && preview && (
                                <button
                                    type="button"
                                    className={primary}
                                    disabled={
                                        busy ||
                                        blocked ||
                                        !confirmed ||
                                        preview.summary.valid === 0
                                    }
                                    onClick={() => void execute()}
                                >
                                    Impor{' '}
                                    {preview.summary.valid.toLocaleString(
                                        'id-ID',
                                    )}{' '}
                                    pengguna
                                </button>
                            )}
                            {step === 4 && (
                                <button
                                    type="button"
                                    className={primary}
                                    onClick={() => void close()}
                                >
                                    Selesai <Check size={16} />
                                </button>
                            )}
                        </div>
                    </footer>
                </Dialog.Content>
            </Dialog.Portal>
        </Dialog.Root>
    );
}
