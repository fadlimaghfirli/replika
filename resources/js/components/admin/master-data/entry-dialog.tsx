import { router, useForm } from '@inertiajs/react';
import * as Dialog from '@radix-ui/react-dialog';
import { X } from 'lucide-react';
import { useState } from 'react';
import { toast } from 'sonner';

export type Entry = {
    id: number;
    name: string;
    description: string | null;
    sort_order: number;
    is_active: boolean;
};

export type Editor =
    | { mode: 'create'; entry?: never }
    | { mode: 'edit'; entry: Entry }
    | { mode: 'delete'; entry: Entry };

type Props = {
    editor: Editor;
    label: string;
    url: string;
    close: () => void;
};

const inputClass =
    'mt-1.5 w-full rounded-xl border border-replika-surface-alt bg-white px-3 py-2.5 text-sm font-semibold text-slate-800 placeholder:text-slate-400 focus:border-replika-accent-5 focus:outline-none focus:ring-2 focus:ring-replika-accent-5/10';

function FieldError({ message }: { message?: string }) {
    return message ? (
        <p role="alert" className="mt-1 text-sm font-semibold text-rose-700">
            {message}
        </p>
    ) : null;
}

export default function EntryDialog({ editor, label, url, close }: Props) {
    const { entry, mode } = editor;
    const deleting = mode === 'delete';
    const action = { create: 'Tambah', edit: 'Ubah', delete: 'Hapus' }[mode];
    const form = useForm({
        name: entry?.name ?? '',
        description: entry?.description ?? '',
        sort_order: String(entry?.sort_order ?? 0),
        is_active: entry?.is_active ?? true,
    });
    const [removing, setRemoving] = useState(false);
    const [failure, setFailure] = useState('');
    const busy = form.processing || removing;

    function submit() {
        if (busy) {
            return;
        }

        if (mode === 'delete') {
            setRemoving(true);
            setFailure('');
            router.delete(url + '/' + entry.id, {
                preserveScroll: true,
                onSuccess: () => {
                    toast.success(label + ' berhasil dihapus.');
                    close();
                },
                onError: (errors) => {
                    setFailure(
                        String(errors.deletion || 'Data gagal dihapus.'),
                    );
                },
                onFinish: () => setRemoving(false),
            });
            return;
        }

        const options = {
            preserveScroll: true,
            onSuccess: () => {
                toast.success(
                    label +
                        (mode === 'create'
                            ? ' berhasil ditambahkan.'
                            : ' berhasil diperbarui.'),
                );
                close();
            },
        };

        if (mode === 'edit') {
            form.put(url + '/' + entry.id, options);
        } else {
            form.post(url, options);
        }
    }

    return (
        <Dialog.Root
            open
            onOpenChange={(open) => {
                if (!open && !busy) {
                    close();
                }
            }}
        >
            <Dialog.Portal>
                <Dialog.Overlay className="fixed inset-0 z-[60] bg-slate-950/35 motion-safe:animate-in motion-safe:fade-in" />
                <Dialog.Content className="fixed top-1/2 left-1/2 z-[61] max-h-[90dvh] w-[calc(100%_-_2rem)] max-w-[480px] -translate-x-1/2 -translate-y-1/2 overflow-y-auto rounded-replika-20 bg-white p-5 text-replika-accent-4 [color-scheme:light] shadow-xl outline-none sm:p-6">
                    <div className="flex items-center justify-between gap-3">
                        <Dialog.Title className="text-xl font-black">
                            {action} {label}
                        </Dialog.Title>
                        <Dialog.Close
                            disabled={busy}
                            aria-label="Tutup"
                            className="rounded-lg p-2 hover:bg-slate-100"
                        >
                            <X size={19} />
                        </Dialog.Close>
                    </div>
                    <Dialog.Description className="mt-2 text-sm leading-relaxed font-semibold text-slate-600">
                        {deleting ? (
                            <>
                                Hapus{' '}
                                <strong className="wrap-anywhere">
                                    {entry.name}
                                </strong>
                                ? Data yang sudah dihapus tidak dapat dipulihkan
                                melalui halaman ini.
                            </>
                        ) : (
                            'Hanya kategori aktif yang ditampilkan pada pilihan pengajuan baru.'
                        )}
                    </Dialog.Description>
                    <form
                        className="mt-5 space-y-4 text-sm font-bold"
                        onSubmit={(event) => {
                            event.preventDefault();
                            submit();
                        }}
                    >
                        {deleting ? (
                            <FieldError message={failure} />
                        ) : (
                            <>
                                <div>
                                    <label htmlFor="master-name">Nama</label>
                                    <input
                                        id="master-name"
                                        className={inputClass}
                                        required
                                        maxLength={150}
                                        value={form.data.name}
                                        placeholder={
                                            'Nama ' + label.toLowerCase()
                                        }
                                        aria-invalid={Boolean(form.errors.name)}
                                        onChange={(event) =>
                                            form.setData(
                                                'name',
                                                event.target.value,
                                            )
                                        }
                                    />
                                    <FieldError message={form.errors.name} />
                                </div>
                                <div>
                                    <label htmlFor="master-description">
                                        Deskripsi{' '}
                                        <span className="font-semibold text-slate-500">
                                            (opsional)
                                        </span>
                                    </label>
                                    <textarea
                                        id="master-description"
                                        className={inputClass + ' resize-y'}
                                        rows={3}
                                        maxLength={2000}
                                        value={form.data.description}
                                        aria-invalid={Boolean(
                                            form.errors.description,
                                        )}
                                        onChange={(event) =>
                                            form.setData(
                                                'description',
                                                event.target.value,
                                            )
                                        }
                                    />
                                    <FieldError
                                        message={form.errors.description}
                                    />
                                </div>
                                <div>
                                    <label htmlFor="master-sort">
                                        Urutan tampil
                                    </label>
                                    <input
                                        id="master-sort"
                                        type="number"
                                        min={0}
                                        max={65535}
                                        step={1}
                                        required
                                        className={inputClass}
                                        value={form.data.sort_order}
                                        aria-invalid={Boolean(
                                            form.errors.sort_order,
                                        )}
                                        onChange={(event) =>
                                            form.setData(
                                                'sort_order',
                                                event.target.value,
                                            )
                                        }
                                    />
                                    <FieldError
                                        message={form.errors.sort_order}
                                    />
                                </div>
                                <div>
                                    <label className="flex items-center gap-2">
                                        <input
                                            type="checkbox"
                                            className="size-4 accent-replika-accent-5"
                                            checked={form.data.is_active}
                                            onChange={(event) =>
                                                form.setData(
                                                    'is_active',
                                                    event.target.checked,
                                                )
                                            }
                                        />
                                        Aktif
                                    </label>
                                    <FieldError
                                        message={form.errors.is_active}
                                    />
                                </div>
                            </>
                        )}
                        <div className="flex flex-wrap justify-end gap-2 border-t border-replika-surface pt-4">
                            <Dialog.Close
                                type="button"
                                disabled={busy}
                                className="min-h-10 rounded-xl border border-replika-surface-alt px-4 hover:bg-slate-50"
                            >
                                Batal
                            </Dialog.Close>
                            <button
                                type="submit"
                                disabled={busy || Boolean(failure)}
                                className={
                                    'min-h-10 rounded-xl px-5 text-white disabled:opacity-60 ' +
                                    (deleting
                                        ? 'bg-rose-600 hover:bg-rose-700'
                                        : 'bg-replika-accent-5 hover:bg-blue-700')
                                }
                            >
                                {busy
                                    ? 'Memproses…'
                                    : deleting
                                      ? 'Hapus'
                                      : 'Simpan'}
                            </button>
                        </div>
                    </form>
                </Dialog.Content>
            </Dialog.Portal>
        </Dialog.Root>
    );
}
