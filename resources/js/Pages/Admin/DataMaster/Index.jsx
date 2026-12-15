import AppModal from '@/Components/AppModal';
import ConfirmDeleteModal from '@/Components/ConfirmDeleteModal';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import InputError from '@/Components/InputError';
import { Head, Link, useForm } from '@inertiajs/react';
import { Info, Pencil, Plus, Trash2 } from 'lucide-react';
import { useState } from 'react';

const tabs = [
    { key: 'jenis-publikasi', label: 'Jenis Publikasi' },
    { key: 'bidang-ilmu', label: 'Bidang Ilmu' },
    { key: 'penerbit-jurnal', label: 'Penerbit Jurnal' },
];

const tabContent = {
    'jenis-publikasi': {
        title: 'Jenis Publikasi',
        routeName: 'admin.jenis-publikasi',
        fields: [{ key: 'nama_jenis', label: 'Nama Jenis Publikasi', required: true }],
        guidance:
            'Kelola kategori luaran ilmiah seperti artikel jurnal dan prosiding. Jumlah publikasi menunjukkan data yang menggunakan jenis ini.',
        columns: ['NO', 'NAMA JENIS PUBLIKASI', 'JUMLAH PUBLIKASI', 'AKSI'],
    },
    'bidang-ilmu': {
        title: 'Bidang Ilmu',
        routeName: 'admin.bidang-ilmu',
        fields: [
            { key: 'nama_bidang', label: 'Nama Bidang Ilmu', required: true },
            { key: 'kode', label: 'Kode', required: false },
        ],
        guidance:
            'Kelola rumpun keilmuan yang dapat dipilih pada metadata publikasi. Gunakan kode singkat agar bidang mudah dikenali.',
        columns: ['NO', 'NAMA BIDANG ILMU', 'KODE', 'AKSI'],
    },
    'penerbit-jurnal': {
        title: 'Penerbit Jurnal',
        routeName: 'admin.penerbit-jurnal',
        fields: [
            { key: 'nama_jurnal', label: 'Nama Jurnal', required: true },
            { key: 'akreditasi', label: 'Akreditasi', required: false },
            { key: 'institusi', label: 'Institusi', required: false },
        ],
        guidance:
            'Kelola jurnal atau wadah penerbitan beserta akreditasi dan institusi penerbitnya untuk melengkapi metadata karya.',
        columns: ['NO', 'NAMA JURNAL', 'AKREDITASI', 'INSTITUSI', 'AKSI'],
    },
};

const fieldClassName =
    'mt-1 w-full rounded-xl border border-[var(--border-color)] bg-[var(--bg-surface)] px-4 py-3 text-sm outline-none focus:border-[var(--color-primary)] focus:ring-2 focus:ring-[var(--color-primary)]/15';

function DataMasterFormModal({ activeTab, item, show, onClose }) {
    const config = tabContent[activeTab];
    const form = useForm(
        Object.fromEntries(
            config.fields.map(({ key }) => [key, item?.[key] ?? '']),
        ),
    );

    const submit = (event) => {
        event.preventDefault();
        const url = item
            ? route(`${config.routeName}.update`, item.id)
            : route(`${config.routeName}.store`);
        const options = {
            onSuccess: () => {
                form.reset();
                onClose();
            },
        };

        if (item) {
            form.patch(url, options);
        } else {
            form.post(url, options);
        }
    };

    return (
        <AppModal
            onClose={onClose}
            show={show}
            title={`${item ? 'Ubah' : 'Tambah'} ${config.title}`}
        >
            <form className="space-y-4" onSubmit={submit}>
                {config.fields.map(({ key, label, required }) => (
                    <label
                        className="block text-sm font-semibold"
                        htmlFor={`master-${key}`}
                        key={key}
                    >
                        {label}
                        <input
                            className={fieldClassName}
                            id={`master-${key}`}
                            onChange={(event) =>
                                form.setData(key, event.target.value)
                            }
                            required={required}
                            value={form.data[key]}
                        />
                        <InputError
                            className="mt-1.5"
                            message={form.errors[key]}
                        />
                    </label>
                ))}
                <div className="flex justify-end gap-3 pt-2">
                    <button
                        className="rounded-xl border border-[var(--border-color)] px-4 py-2.5 text-sm font-semibold"
                        onClick={onClose}
                        type="button"
                    >
                        Batal
                    </button>
                    <button
                        className="rounded-xl bg-[var(--color-primary)] px-4 py-2.5 text-sm font-semibold text-white hover:bg-[var(--color-primary-hover)] disabled:opacity-60"
                        disabled={form.processing}
                        type="submit"
                    >
                        {form.processing ? 'Menyimpan...' : 'Simpan Data'}
                    </button>
                </div>
            </form>
        </AppModal>
    );
}

export default function Index({
    activeTab,
    bidangIlmus,
    jenisPublikasis,
    penerbitJurnals,
}) {
    const [isFormOpen, setIsFormOpen] = useState(false);
    const [editingItem, setEditingItem] = useState(null);
    const [deletingItem, setDeletingItem] = useState(null);
    const deleteForm = useForm({});
    const config = tabContent[activeTab] || tabContent['jenis-publikasi'];
    const rows =
        activeTab === 'bidang-ilmu'
            ? bidangIlmus
            : activeTab === 'penerbit-jurnal'
              ? penerbitJurnals
              : jenisPublikasis;

    const closeForm = () => {
        setIsFormOpen(false);
        setEditingItem(null);
    };

    const destroyItem = () => {
        deleteForm.delete(
            route(`${config.routeName}.destroy`, deletingItem.id),
            { onSuccess: () => setDeletingItem(null) },
        );
    };

    const rightSidebar = (
        <>
            <button
                className="flex w-full items-center justify-center gap-2 rounded-2xl bg-[var(--color-primary)] py-3.5 font-semibold text-white shadow-sm transition hover:bg-[var(--color-primary-hover)]"
                onClick={() => setIsFormOpen(true)}
                type="button"
            >
                <Plus aria-hidden="true" size={19} />
                Tambah Data Baru
            </button>
            <section className="rounded-2xl border border-[var(--border-color)] bg-[var(--bg-surface)] p-4">
                <div className="flex items-center gap-2 font-semibold">
                    <Info
                        aria-hidden="true"
                        className="text-[var(--color-primary)]"
                        size={18}
                    />
                    Informasi Kategori
                </div>
                <p className="mt-3 text-xs leading-relaxed text-[var(--text-secondary)]">
                    {config.guidance}
                </p>
            </section>
        </>
    );

    return (
        <AuthenticatedLayout breadcrumb="Data Master" rightSidebar={rightSidebar}>
            <Head title="Kelola Data Master" />
            <header className="mb-6">
                <h1 className="text-2xl font-bold tracking-tight">
                    Kelola Data Master
                </h1>
                <p className="mt-1 text-sm text-[var(--text-secondary)]">
                    Atur referensi yang digunakan dalam data publikasi.
                </p>
            </header>

            <nav
                aria-label="Kategori data master"
                className="mb-6 flex gap-6 overflow-x-auto border-b border-[var(--border-color)]"
            >
                {tabs.map((tab) => (
                    <Link
                        aria-current={activeTab === tab.key ? 'page' : undefined}
                        className={`-mb-px whitespace-nowrap border-b-2 px-1 pb-3 text-sm font-semibold transition ${
                            activeTab === tab.key
                                ? 'border-[var(--color-primary)] text-[var(--color-primary)]'
                                : 'border-transparent text-[var(--text-secondary)] hover:text-[var(--text-primary)]'
                        }`}
                        href={route('admin.data-master.index', {
                            tab: tab.key,
                        })}
                        key={tab.key}
                    >
                        {tab.label}
                    </Link>
                ))}
            </nav>

            <div className="overflow-x-auto rounded-2xl bg-[var(--bg-subtle)] p-2">
                <table className="w-full min-w-[640px] border-collapse text-left">
                    <thead>
                        <tr>
                            {config.columns.map((column) => (
                                <th
                                    className="px-4 py-3 text-[11px] font-semibold tracking-wider text-[var(--text-secondary)]"
                                    key={column}
                                >
                                    {column}
                                </th>
                            ))}
                        </tr>
                    </thead>
                    <tbody>
                        {rows.map((item, index) => (
                            <tr
                                className="border-t border-[var(--border-color)]/70"
                                key={item.id}
                            >
                                <td className="px-4 py-4 text-sm text-[var(--text-secondary)]">
                                    {index + 1}
                                </td>
                                {activeTab === 'bidang-ilmu' && (
                                    <>
                                        <td className="px-4 py-4 text-sm font-semibold">
                                            {item.nama_bidang}
                                        </td>
                                        <td className="px-4 py-4">
                                            {item.kode ? (
                                                <span className="rounded-full bg-[var(--color-primary-soft)] px-3 py-1 text-xs font-semibold text-[var(--color-primary)]">
                                                    {item.kode}
                                                </span>
                                            ) : (
                                                <span className="text-sm text-[var(--text-secondary)]">—</span>
                                            )}
                                        </td>
                                    </>
                                )}
                                {activeTab === 'jenis-publikasi' && (
                                    <>
                                        <td className="px-4 py-4 text-sm font-semibold">
                                            {item.nama_jenis}
                                        </td>
                                        <td className="px-4 py-4 text-sm text-[var(--text-secondary)]">
                                            {item.publikasis_count}
                                        </td>
                                    </>
                                )}
                                {activeTab === 'penerbit-jurnal' && (
                                    <>
                                        <td className="px-4 py-4 text-sm font-semibold">
                                            {item.nama_jurnal}
                                        </td>
                                        <td className="px-4 py-4">
                                            <span className="rounded-full bg-[var(--color-primary-soft)] px-3 py-1 text-xs font-semibold text-[var(--color-primary)]">
                                                {item.akreditasi || 'Belum diisi'}
                                            </span>
                                        </td>
                                        <td className="px-4 py-4 text-sm text-[var(--text-secondary)]">
                                            {item.institusi || '—'}
                                        </td>
                                    </>
                                )}
                                <td className="px-4 py-4">
                                    <div className="flex items-center gap-2">
                                        <button
                                            aria-label={`Ubah ${config.title}`}
                                            className="rounded-lg p-2 text-[var(--text-secondary)] transition hover:bg-white hover:text-[var(--color-primary)]"
                                            onClick={() => {
                                                setEditingItem(item);
                                                setIsFormOpen(true);
                                            }}
                                            type="button"
                                        >
                                            <Pencil aria-hidden="true" size={16} />
                                        </button>
                                        <button
                                            aria-label={`Hapus ${config.title}`}
                                            className="rounded-lg p-2 text-[var(--text-secondary)] transition hover:bg-rose-50 hover:text-rose-600"
                                            onClick={() => setDeletingItem(item)}
                                            type="button"
                                        >
                                            <Trash2 aria-hidden="true" size={16} />
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        ))}
                        {rows.length === 0 && (
                            <tr>
                                <td
                                    className="px-4 py-10 text-center text-sm text-[var(--text-secondary)]"
                                    colSpan={config.columns.length}
                                >
                                    Belum ada data pada kategori ini.
                                </td>
                            </tr>
                        )}
                    </tbody>
                </table>
            </div>

            <DataMasterFormModal
                activeTab={activeTab}
                item={editingItem}
                key={`${activeTab}-${editingItem?.id ?? 'baru'}`}
                onClose={closeForm}
                show={isFormOpen}
            />
            <ConfirmDeleteModal
                message={`Data ${config.title.toLowerCase()} yang dihapus tidak dapat dipulihkan.`}
                onClose={() => setDeletingItem(null)}
                onConfirm={destroyItem}
                processing={deleteForm.processing}
                show={deletingItem !== null}
                title={`Hapus ${config.title}?`}
            />
        </AuthenticatedLayout>
    );
}
