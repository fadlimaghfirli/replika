import { ChevronDown, Search, X } from 'lucide-react';
import { useRef, useState } from 'react';

export type IndexingOption = { id: number; name: string; is_active: boolean };

type Props = {
    options: IndexingOption[];
    value: number[];
    onChange: (value: number[]) => void;
    disabled: boolean;
};

export default function PublicationIndexingSelect({
    options,
    value,
    onChange,
    disabled,
}: Props) {
    const [open, setOpen] = useState(false);
    const [query, setQuery] = useState('');
    const triggerRef = useRef<HTMLButtonElement>(null);
    const selected = options.filter((option) => value.includes(option.id));
    const filtered = options.filter((option) =>
        option.name
            .toLocaleLowerCase('id-ID')
            .includes(query.trim().toLocaleLowerCase('id-ID')),
    );

    function toggle(id: number) {
        onChange(
            value.includes(id)
                ? value.filter((item) => item !== id)
                : [...value, id],
        );
    }

    return (
        <div className="min-w-0 space-y-2">
            <div className="flex flex-wrap items-center gap-2 rounded-xl border border-replika-surface-alt bg-white p-2">
                {selected.map((option) => (
                    <span
                        key={option.id}
                        className="inline-flex max-w-full items-center gap-1 rounded-lg bg-blue-50 px-2 py-1 text-sm font-semibold text-replika-accent-5"
                    >
                        <span className="wrap-anywhere">
                            {option.name}
                            {!option.is_active ? ' (historis)' : ''}
                        </span>
                        <button
                            type="button"
                            disabled={disabled}
                            aria-label={`Hapus ${option.name}`}
                            onClick={() => toggle(option.id)}
                            className="rounded p-1 hover:bg-blue-100"
                        >
                            <X size={14} />
                        </button>
                    </span>
                ))}
                <button
                    ref={triggerRef}
                    type="button"
                    id="metadata-indexing_ids"
                    disabled={disabled}
                    aria-expanded={open}
                    aria-controls={open ? 'indexing-options' : undefined}
                    onClick={() => {
                        setOpen(!open);
                        setQuery('');
                    }}
                    className="flex min-w-32 flex-1 items-center justify-between gap-2 px-2 py-1.5 text-left text-sm text-slate-600"
                >
                    {selected.length ? 'Tambah indeksasi' : 'Pilih indeksasi'}{' '}
                    <ChevronDown size={16} className="shrink-0" />
                </button>
            </div>
            {open && (
                <div
                    id="indexing-options"
                    className="space-y-2 rounded-xl border border-replika-surface-alt bg-white p-3 shadow-replika-1"
                >
                    <div className="flex items-center gap-2 rounded-lg border border-replika-surface-alt px-3">
                        <Search size={16} className="shrink-0 text-slate-500" />
                        <input
                            aria-label="Cari indeksasi"
                            value={query}
                            disabled={disabled}
                            onChange={(event) => setQuery(event.target.value)}
                            onKeyDown={(event) => {
                                if (event.key === 'Enter')
                                    event.preventDefault();
                                if (event.key === 'Escape') {
                                    event.preventDefault();
                                    setOpen(false);
                                    triggerRef.current?.focus();
                                }
                            }}
                            placeholder="Cari indeksasi..."
                            className="w-full py-2 text-sm outline-none"
                        />
                    </div>
                    <div
                        className="max-h-56 space-y-1 overflow-y-auto"
                        role="group"
                        aria-label="Pilihan indeksasi"
                    >
                        {filtered.map((option) => (
                            <label
                                key={option.id}
                                className="flex items-center gap-3 rounded-lg p-2 text-sm hover:bg-slate-50"
                            >
                                <input
                                    type="checkbox"
                                    className="size-4 shrink-0 accent-replika-accent-5"
                                    checked={value.includes(option.id)}
                                    disabled={
                                        disabled ||
                                        (!value.includes(option.id) &&
                                            value.length >= 50)
                                    }
                                    onChange={() => toggle(option.id)}
                                />
                                <span>
                                    {option.name}
                                    {!option.is_active && (
                                        <span className="block text-xs text-slate-500">
                                            Nonaktif · historis
                                        </span>
                                    )}
                                </span>
                            </label>
                        ))}
                        {filtered.length === 0 && (
                            <p className="p-2 text-sm text-slate-500">
                                Tidak ada indeksasi yang cocok.
                            </p>
                        )}
                    </div>
                    <button
                        type="button"
                        className="rounded-lg px-3 py-2 text-sm font-bold text-replika-accent-5 hover:bg-blue-50"
                        onClick={() => {
                            setOpen(false);
                            triggerRef.current?.focus();
                        }}
                    >
                        Selesai
                    </button>
                </div>
            )}
            <p className="text-xs text-slate-500">
                Opsional. Pilih hingga 50 indeksasi. Kelola pilihan melalui Data
                Master.
            </p>
        </div>
    );
}
