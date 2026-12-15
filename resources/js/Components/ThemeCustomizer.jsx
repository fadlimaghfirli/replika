import {
    Check,
    RotateCcw,
    SlidersHorizontal,
    X,
} from 'lucide-react';
import { useEffect, useState } from 'react';
import { createPortal } from 'react-dom';
import { useTheme } from '@/Contexts/ThemeContext';

const appearanceStyles = [
    {
        key: 'default',
        label: 'Default',
        canvas: 'bg-slate-100',
        sidebar: 'bg-slate-200',
        sheet: 'bg-white',
        accent: 'bg-blue-500',
    },
    {
        key: 'glass',
        label: 'Glass',
        canvas: 'bg-gradient-to-br from-sky-100 to-violet-100',
        sidebar: 'bg-white/50',
        sheet: 'bg-white/75',
        accent: 'bg-blue-500',
    },
    {
        key: 'dark',
        label: 'Dark',
        canvas: 'bg-slate-900',
        sidebar: 'bg-slate-800',
        sheet: 'bg-slate-700',
        accent: 'bg-indigo-400',
    },
    {
        key: 'contrast',
        label: 'Kontras',
        canvas: 'bg-black',
        sidebar: 'border border-white bg-black',
        sheet: 'border border-white bg-black',
        accent: 'bg-white',
    },
];

const accents = [
    { key: 'blue', label: 'Royal Blue', color: '#2563EB' },
    { key: 'emerald', label: 'Emerald', color: '#059669' },
    { key: 'indigo', label: 'Indigo', color: '#4F46E5' },
    { key: 'amber', label: 'Amber', color: '#D97706' },
    { key: 'rose', label: 'Rose', color: '#E11D48' },
];

const fonts = [
    { value: 'Poppins', label: 'Poppins', family: '"Poppins", sans-serif' },
    { value: 'Nunito', label: 'Nunito', family: '"Nunito", sans-serif' },
    { value: 'Inter', label: 'Inter', family: '"Inter", sans-serif' },
    {
        value: 'Plus Jakarta Sans',
        label: 'Plus Jakarta Sans',
        family: '"Plus Jakarta Sans", sans-serif',
    },
    {
        value: 'Atkinson Hyperlegible',
        label: 'Atkinson Hyperlegible',
        family: '"Atkinson Hyperlegible", sans-serif',
    },
];

const fontSizes = [
    { value: 'small', label: 'Kecil', preview: 'A-', size: 'text-sm' },
    { value: 'normal', label: 'Normal', preview: 'A', size: 'text-base' },
    { value: 'large', label: 'Besar', preview: 'A+', size: 'text-lg' },
    { value: 'extraLarge', label: 'Ekstra', preview: 'A++', size: 'text-xl' },
];

const switches = [
    {
        key: 'reduceMotion',
        label: 'Kurangi Animasi',
        description: 'Kurangi gerakan dan transisi dekoratif.',
    },
    {
        key: 'underlineLinks',
        label: 'Garis Bawah Tautan',
        description: 'Tampilkan garis bawah pada tautan.',
    },
    {
        key: 'wideSpacing',
        label: 'Spasi Baca Lebar',
        description: 'Perluas jarak huruf dan tinggi baris.',
    },
];

function SectionHeading({ children }) {
    return (
        <h3 className="mb-3 text-sm font-semibold text-[var(--text-primary)]">
            {children}
        </h3>
    );
}

function ThemePreview({ option }) {
    return (
        <div
            aria-hidden="true"
            className={`flex h-[76px] gap-1.5 overflow-hidden rounded-xl p-2 ${option.canvas}`}
        >
            <div className={`w-5 shrink-0 rounded-md ${option.sidebar}`} />
            <div
                className={`flex min-w-0 flex-1 flex-col gap-1 rounded-md p-1.5 ${option.sheet}`}
            >
                <div className={`h-1.5 w-3/4 rounded-full ${option.accent}`} />
                <div className="h-1 w-full rounded-full bg-slate-300/70" />
                <div className="h-1 w-2/3 rounded-full bg-slate-300/70" />
                <div className="mt-auto flex gap-1">
                    <div className="h-3 w-1/2 rounded bg-slate-300/50" />
                    <div className="h-3 w-1/2 rounded bg-slate-300/50" />
                </div>
            </div>
        </div>
    );
}

export default function ThemeCustomizer() {
    const [isOpen, setIsOpen] = useState(false);
    const { preferences, updatePreference, resetPreferences } = useTheme();

    useEffect(() => {
        if (!isOpen) {
            return undefined;
        }

        const previousOverflow = document.body.style.overflow;
        document.body.style.overflow = 'hidden';

        const closeOnEscape = (event) => {
            if (event.key === 'Escape') {
                setIsOpen(false);
            }
        };

        window.addEventListener('keydown', closeOnEscape);

        return () => {
            document.body.style.overflow = previousOverflow;
            window.removeEventListener('keydown', closeOnEscape);
        };
    }, [isOpen]);

    const drawer = isOpen ? (
        <>
            <button
                aria-label="Tutup pengaturan tampilan"
                className="fixed inset-0 z-50 cursor-default !border-0 bg-slate-900/20 backdrop-blur-[2px]"
                onClick={() => setIsOpen(false)}
                type="button"
            />
            <section
                aria-labelledby="theme-drawer-title"
                aria-modal="true"
                className="theme-sheet scrollbar-thin fixed inset-y-3 right-3 z-50 flex w-[360px] max-w-[calc(100vw-1.5rem)] flex-col overflow-hidden rounded-3xl border border-[var(--border-color)] shadow-2xl"
                role="dialog"
            >
                <header className="flex shrink-0 items-center justify-between gap-4 border-b border-[var(--border-color)] px-5 py-4">
                    <div>
                        <h2
                            className="text-base font-bold"
                            id="theme-drawer-title"
                        >
                            Tampilan & Aksesibilitas
                        </h2>
                        <p className="mt-1 text-xs text-[var(--text-secondary)]">
                            Sesuaikan kenyamanan antarmuka
                        </p>
                    </div>
                    <button
                        aria-label="Tutup pengaturan"
                        className="theme-card grid h-9 w-9 shrink-0 place-items-center rounded-full border hover:text-[var(--color-primary)]"
                        onClick={() => setIsOpen(false)}
                        type="button"
                    >
                        <X aria-hidden="true" size={18} />
                    </button>
                </header>

                <div className="scrollbar-thin min-h-0 flex-1 space-y-6 overflow-y-auto px-5 py-5">
                    <section>
                        <SectionHeading>Gaya Tampilan</SectionHeading>
                        <div className="grid grid-cols-2 gap-3">
                            {appearanceStyles.map((option) => {
                                const isSelected =
                                    preferences.style === option.key;

                                return (
                                    <button
                                        key={option.key}
                                        aria-pressed={isSelected}
                                        className={`relative rounded-2xl border p-2 text-left transition-colors ${
                                            isSelected
                                                ? 'border-[var(--color-primary)] ring-1 ring-[var(--color-primary)]'
                                                : 'border-[var(--border-color)] hover:border-slate-400'
                                        }`}
                                        onClick={() =>
                                            updatePreference(
                                                'style',
                                                option.key,
                                            )
                                        }
                                        type="button"
                                    >
                                        <ThemePreview option={option} />
                                        <span className="mt-2 block px-1 text-xs font-medium">
                                            {option.label}
                                        </span>
                                        {isSelected && (
                                            <span className="absolute right-2 top-2 grid h-5 w-5 place-items-center rounded-full bg-[var(--color-primary)] text-white">
                                                <Check
                                                    aria-hidden="true"
                                                    size={13}
                                                    strokeWidth={3}
                                                />
                                            </span>
                                        )}
                                    </button>
                                );
                            })}
                        </div>
                    </section>

                    <section>
                        <SectionHeading>Warna Aksen</SectionHeading>
                        <div className="flex flex-wrap gap-4">
                            {accents.map((accent) => {
                                const isSelected =
                                    preferences.accent === accent.key;

                                return (
                                    <button
                                        key={accent.key}
                                        aria-label={accent.label}
                                        aria-pressed={isSelected}
                                        className={`grid h-9 w-9 place-items-center rounded-full ring-offset-2 transition-shadow focus:outline-none focus:ring-2 focus:ring-[var(--color-primary)] ${
                                            isSelected
                                                ? 'ring-2 ring-[var(--color-primary)]'
                                                : ''
                                        }`}
                                        onClick={() =>
                                            updatePreference(
                                                'accent',
                                                accent.key,
                                            )
                                        }
                                        style={{
                                            backgroundColor: accent.color,
                                        }}
                                        type="button"
                                    >
                                        {isSelected && (
                                            <Check
                                                aria-hidden="true"
                                                className="text-white"
                                                size={17}
                                                strokeWidth={3}
                                            />
                                        )}
                                    </button>
                                );
                            })}
                        </div>
                    </section>

                    <section>
                        <SectionHeading>Jenis Font</SectionHeading>
                        <div className="grid grid-cols-2 gap-2">
                            {fonts.map((font) => {
                                const isSelected =
                                    preferences.fontFamily === font.value;

                                return (
                                    <button
                                        key={font.value}
                                        aria-pressed={isSelected}
                                        className={`rounded-xl border px-3 py-2 text-left transition-colors ${
                                            isSelected
                                                ? 'border-[var(--color-primary)] bg-[var(--color-primary-soft)]'
                                                : 'border-[var(--border-color)] hover:bg-[var(--bg-subtle)]'
                                        }`}
                                        onClick={() =>
                                            updatePreference(
                                                'fontFamily',
                                                font.value,
                                            )
                                        }
                                        type="button"
                                    >
                                        <span
                                            className={`block text-2xl leading-none ${
                                                isSelected
                                                    ? 'text-[var(--color-primary)]'
                                                    : ''
                                            }`}
                                            style={{ fontFamily: font.family }}
                                        >
                                            Aa
                                        </span>
                                        <span className="mt-2 block truncate text-[11px] font-medium">
                                            {font.label}
                                            {font.value === 'Poppins'
                                                ? ' (Default)'
                                                : ''}
                                        </span>
                                    </button>
                                );
                            })}
                        </div>
                    </section>

                    <section>
                        <SectionHeading>Ukuran Teks</SectionHeading>
                        <div
                            aria-label="Ukuran teks"
                            className="grid grid-cols-4 rounded-xl bg-[var(--bg-subtle)] p-1"
                            role="group"
                        >
                            {fontSizes.map((size) => {
                                const isSelected =
                                    preferences.fontSize === size.value;

                                return (
                                    <button
                                        key={size.value}
                                        aria-pressed={isSelected}
                                        className={`flex flex-col items-center gap-1 rounded-lg px-1 py-2 transition-colors ${
                                            isSelected
                                                ? 'bg-[var(--bg-surface)] text-[var(--color-primary)] shadow-sm'
                                                : 'text-[var(--text-secondary)] hover:text-[var(--text-primary)]'
                                        }`}
                                        onClick={() =>
                                            updatePreference(
                                                'fontSize',
                                                size.value,
                                            )
                                        }
                                        type="button"
                                    >
                                        <span className={size.size}>
                                            {size.preview}
                                        </span>
                                        <span className="text-[10px]">
                                            {size.label}
                                        </span>
                                    </button>
                                );
                            })}
                        </div>
                    </section>

                    <section>
                        <SectionHeading>Aksesibilitas</SectionHeading>
                        <div className="divide-y divide-[var(--border-color)]">
                            {switches.map((item) => (
                                <label
                                    key={item.key}
                                    className="flex cursor-pointer items-center justify-between gap-4 py-3 first:pt-0 last:pb-0"
                                >
                                    <span>
                                        <span className="block text-sm font-medium">
                                            {item.label}
                                        </span>
                                        <span className="mt-0.5 block text-xs text-[var(--text-secondary)]">
                                            {item.description}
                                        </span>
                                    </span>
                                    <span className="relative inline-flex shrink-0">
                                        <input
                                            checked={preferences[item.key]}
                                            className="peer sr-only"
                                            onChange={(event) =>
                                                updatePreference(
                                                    item.key,
                                                    event.target.checked,
                                                )
                                            }
                                            type="checkbox"
                                        />
                                        <span className="h-6 w-11 rounded-full bg-slate-300 transition-colors peer-checked:bg-[var(--color-primary)] peer-focus-visible:ring-2 peer-focus-visible:ring-[var(--color-primary)] peer-focus-visible:ring-offset-2" />
                                        <span className="pointer-events-none absolute left-1 top-1 h-4 w-4 rounded-full bg-white shadow transition-transform peer-checked:translate-x-5" />
                                    </span>
                                </label>
                            ))}
                        </div>
                    </section>
                </div>

                <footer className="shrink-0 border-t border-[var(--border-color)] p-4">
                    <button
                        className="inline-flex w-full items-center justify-center gap-2 rounded-xl border border-[var(--border-color)] px-4 py-3 text-sm font-semibold transition-colors hover:bg-[var(--bg-subtle)]"
                        onClick={resetPreferences}
                        type="button"
                    >
                        <RotateCcw aria-hidden="true" size={16} />
                        Reset ke Pengaturan Awal
                    </button>
                </footer>
            </section>
        </>
    ) : null;

    return (
        <>
            <button
                aria-expanded={isOpen}
                aria-haspopup="dialog"
                aria-label="Tampilan & Aksesibilitas"
                className="theme-card grid h-10 w-10 place-items-center rounded-full border border-[var(--border-color)] bg-[var(--bg-surface)] shadow-2xs hover:text-[var(--color-primary)]"
                onClick={() => setIsOpen((open) => !open)}
                title="Tampilan & Aksesibilitas"
                type="button"
            >
                <SlidersHorizontal aria-hidden="true" size={18} />
            </button>
            {drawer && createPortal(drawer, document.body)}
        </>
    );
}
