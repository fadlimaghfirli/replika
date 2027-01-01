import { Check, ChevronDown, Search, X } from 'lucide-react';
import { useEffect, useRef, useState, type KeyboardEvent } from 'react';

export type OwnerOption = {
    id: number;
    name: string;
    role: 'mahasiswa' | 'dosen';
    identifier: string | null;
    account_status: string;
    academic_status: string | null;
};

type Props = {
    id: string;
    options: OwnerOption[];
    value: string;
    onChange: (value: string) => void;
    disabled?: boolean;
    invalid?: boolean;
    purpose?: 'owner' | 'author';
};

function ownerDescription(owner: OwnerOption): string {
    return `${owner.role === 'mahasiswa' ? 'Mahasiswa' : 'Dosen'}${owner.identifier ? ` · ${owner.identifier}` : ''}${owner.academic_status ? ` · ${owner.academic_status}` : ''} · Akun ${owner.account_status}`;
}

export default function PublicationOwnerSelect({
    id,
    options,
    value,
    onChange,
    disabled = false,
    invalid = false,
    purpose = 'owner',
}: Props) {
    const isAuthor = purpose === 'author';
    const [open, setOpen] = useState(false);
    const [query, setQuery] = useState('');
    const [activeIndex, setActiveIndex] = useState(0);
    const triggerRef = useRef<HTMLButtonElement>(null);
    const searchRef = useRef<HTMLInputElement>(null);
    const selected = options.find((owner) => String(owner.id) === value);
    const matches = options.filter((owner) =>
        `${owner.name} ${ownerDescription(owner)}`
            .toLowerCase()
            .includes(query.trim().toLowerCase()),
    );
    const highlighted = matches[Math.min(activeIndex, matches.length - 1)];
    const panelId = `${id}-panel`;
    const listId = `${id}-options`;
    const optionId = (owner: OwnerOption) => `${listId}-${owner.id}`;

    useEffect(() => {
        if (open && !disabled) searchRef.current?.focus();
    }, [open, disabled]);

    const highlightedId = highlighted ? optionId(highlighted) : undefined;
    useEffect(() => {
        if (open && highlightedId)
            document
                .getElementById(highlightedId)
                ?.scrollIntoView({ block: 'nearest' });
    }, [open, highlightedId]);

    function toggle() {
        if (open) {
            setOpen(false);
            return;
        }
        setQuery('');
        setActiveIndex(0);
        setOpen(true);
    }

    function choose(nextValue: string) {
        onChange(nextValue);
        setOpen(false);
        triggerRef.current?.focus();
    }

    function handleSearchKey(event: KeyboardEvent<HTMLInputElement>) {
        if (event.nativeEvent.isComposing) return;
        switch (event.key) {
            case 'Enter':
                event.preventDefault();
                if (highlighted) choose(String(highlighted.id));
                break;
            case 'ArrowDown':
                event.preventDefault();
                setActiveIndex((index) =>
                    Math.min(index + 1, Math.max(0, matches.length - 1)),
                );
                break;
            case 'ArrowUp':
                event.preventDefault();
                setActiveIndex((index) => Math.max(index - 1, 0));
                break;
            case 'Escape':
                event.preventDefault();
                event.stopPropagation();
                setOpen(false);
                triggerRef.current?.focus();
                break;
        }
    }

    return (
        <div
            className="relative"
            onBlur={(event) => {
                if (!event.currentTarget.contains(event.relatedTarget))
                    setOpen(false);
            }}
        >
            <div className="flex min-w-0 items-stretch gap-2">
                <button
                    ref={triggerRef}
                    id={id}
                    type="button"
                    disabled={disabled}
                    aria-expanded={open && !disabled}
                    aria-controls={open && !disabled ? panelId : undefined}
                    aria-invalid={invalid}
                    onClick={toggle}
                    className="flex min-w-0 flex-1 items-center justify-between gap-3 rounded-xl border border-replika-surface-alt bg-white px-3 py-2.5 text-left text-sm outline-none focus:border-replika-accent-5 focus:ring-2 focus:ring-blue-100 disabled:opacity-60"
                >
                    <span className="min-w-0 wrap-anywhere">
                        {selected ? (
                            <>
                                <span className="block font-bold">
                                    {selected.name}
                                </span>
                                <span className="block text-xs text-slate-500">
                                    {ownerDescription(selected)}
                                </span>
                            </>
                        ) : (
                            <span className="text-slate-500">
                                {value
                                    ? 'Pengguna sebelumnya tidak tersedia — pilih ulang'
                                    : isAuthor
                                      ? 'Cari dan tambah penulis internal'
                                      : 'Pilih pemilik pengajuan'}
                            </span>
                        )}
                    </span>
                    <ChevronDown
                        aria-hidden="true"
                        size={18}
                        className={`shrink-0 text-slate-500 transition-transform ${open ? 'rotate-180' : ''}`}
                    />
                </button>
                {value && (
                    <button
                        type="button"
                        disabled={disabled}
                        aria-label={
                            isAuthor
                                ? 'Kosongkan penulis'
                                : 'Kosongkan pemilik pengajuan'
                        }
                        title="Kosongkan pilihan"
                        onClick={() => choose('')}
                        className="grid min-w-10 shrink-0 place-items-center rounded-xl border border-replika-surface-alt bg-white text-slate-500 hover:bg-slate-50 focus-visible:outline-2 focus-visible:outline-replika-accent-5 disabled:opacity-60"
                    >
                        <X size={17} />
                    </button>
                )}
            </div>
            {open && !disabled && (
                <div
                    id={panelId}
                    className="absolute z-30 mt-2 w-full overflow-hidden rounded-xl border border-replika-surface-alt bg-white shadow-replika-2"
                >
                    <div className="border-b border-replika-surface-alt p-2">
                        <div className="flex items-center gap-2 rounded-lg border border-replika-surface-alt px-3 focus-within:border-replika-accent-5">
                            <Search
                                aria-hidden="true"
                                size={16}
                                className="shrink-0 text-slate-400"
                            />
                            <input
                                ref={searchRef}
                                type="search"
                                role="combobox"
                                aria-label="Cari nama atau NIM/NIDN"
                                aria-autocomplete="list"
                                aria-expanded="true"
                                aria-controls={listId}
                                aria-activedescendant={highlightedId}
                                autoComplete="off"
                                value={query}
                                onChange={(event) => {
                                    setQuery(event.target.value);
                                    setActiveIndex(0);
                                }}
                                onKeyDown={handleSearchKey}
                                placeholder="Cari nama atau NIM/NIDN..."
                                className="min-w-0 flex-1 bg-transparent py-2.5 text-sm outline-none"
                            />
                        </div>
                    </div>
                    <div
                        id={listId}
                        role="listbox"
                        aria-label={
                            isAuthor
                                ? 'Calon penulis internal'
                                : 'Calon pemilik pengajuan'
                        }
                        className="max-h-64 overflow-y-auto overscroll-contain p-1"
                    >
                        {matches.map((owner) => {
                            const isSelected = String(owner.id) === value;
                            const isHighlighted = owner.id === highlighted?.id;
                            return (
                                <button
                                    key={owner.id}
                                    id={optionId(owner)}
                                    type="button"
                                    role="option"
                                    aria-selected={isSelected}
                                    tabIndex={-1}
                                    onMouseDown={(event) =>
                                        event.preventDefault()
                                    }
                                    onClick={() => choose(String(owner.id))}
                                    className={`flex w-full items-center justify-between gap-3 rounded-lg px-3 py-2.5 text-left text-sm ${isHighlighted ? 'bg-blue-50 text-replika-accent-5' : 'text-replika-accent-4 hover:bg-slate-50'}`}
                                >
                                    <span className="min-w-0 wrap-anywhere">
                                        <span className="block font-bold">
                                            {owner.name}
                                        </span>
                                        <span className="block text-xs text-slate-500">
                                            {ownerDescription(owner)}
                                        </span>
                                    </span>
                                    {isSelected && (
                                        <Check
                                            size={17}
                                            className="shrink-0 text-replika-accent-5"
                                        />
                                    )}
                                </button>
                            );
                        })}
                    </div>
                    {matches.length === 0 && (
                        <p
                            role="status"
                            className="px-4 py-3 text-center text-sm text-slate-500"
                        >
                            {isAuthor
                                ? 'Tidak ada calon penulis yang cocok.'
                                : 'Tidak ada calon pemilik yang cocok.'}
                        </p>
                    )}
                    <p className="border-t border-replika-surface-alt px-3 py-2 text-xs text-slate-500">
                        Pilih hasil pencarian atau gunakan ↑ ↓ dan Enter.
                    </p>
                </div>
            )}
        </div>
    );
}
