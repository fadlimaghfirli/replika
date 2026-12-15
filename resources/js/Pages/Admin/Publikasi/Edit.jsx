import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import InputError from '@/Components/InputError';
import { Head, Link, useForm } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';

const inputClassName =
    'mt-1 w-full rounded-xl border border-[var(--border-color)] bg-[var(--bg-surface)] px-4 py-3 text-sm outline-none focus:border-[var(--color-primary)] focus:ring-2 focus:ring-[var(--color-primary)]/15';

function Field({ form, name, label, type = 'text', required = false }) {
    return (
        <label className="block text-sm font-semibold" htmlFor={`publication-${name}`}>
            {label}
            <input
                className={inputClassName}
                id={`publication-${name}`}
                onChange={(event) => form.setData(name, event.target.value)}
                required={required}
                type={type}
                value={form.data[name] ?? ''}
            />
            <InputError className="mt-1.5" message={form.errors[name]} />
        </label>
    );
}

export default function Edit({
    publikasi,
    bidangIlmus,
    jenisPublikasis,
    penerbitJurnals,
}) {
    const form = useForm({
        judul: publikasi.judul,
        abstrak: publikasi.abstrak,
        kata_kunci: publikasi.kata_kunci,
        bidang_ilmu_id: String(publikasi.bidang_ilmu_id),
        jenis_publikasi_id: String(publikasi.jenis_publikasi_id),
        penerbit_jurnal_id: publikasi.penerbit_jurnal_id
            ? String(publikasi.penerbit_jurnal_id)
            : '',
        tahun_terbit: String(publikasi.tahun_terbit),
        doi: publikasi.doi ?? '',
        url_publikasi: publikasi.url_publikasi ?? '',
    });

    const submit = (event) => {
        event.preventDefault();
        form.put(route('admin.publikasi.update', publikasi.id), {
            preserveScroll: true,
        });
    };

    return (
        <AuthenticatedLayout breadcrumb="Sunting Metadata Publikasi">
            <Head title="Sunting Metadata Publikasi" />

            <div className="mx-auto grid max-w-4xl gap-6">
                <header className="grid gap-3">
                    <Link
                        className="inline-flex w-fit items-center gap-2 text-sm font-semibold text-[var(--text-secondary)] transition hover:text-[var(--color-primary)]"
                        href={route('admin.publikasi.index')}
                    >
                        <ArrowLeft aria-hidden="true" size={17} />
                        Kembali ke Kelola Publikasi
                    </Link>
                    <h1 className="text-2xl font-bold tracking-tight">
                        Sunting Metadata Publikasi
                    </h1>
                    <p className="text-sm text-[var(--text-secondary)]">
                        Perbarui informasi bibliografi tanpa mengubah status
                        validasi dan daftar penulis.
                    </p>
                </header>

                <form
                    className="grid gap-5 rounded-3xl border border-[var(--border-color)] bg-[var(--bg-surface)] p-5 shadow-sm sm:p-7"
                    onSubmit={submit}
                >
                    <Field
                        form={form}
                        label="Judul Publikasi"
                        name="judul"
                        required
                    />
                    <label className="block text-sm font-semibold" htmlFor="publication-abstrak">
                        Abstrak
                        <textarea
                            className={`${inputClassName} min-h-40 resize-y`}
                            id="publication-abstrak"
                            onChange={(event) =>
                                form.setData('abstrak', event.target.value)
                            }
                            required
                            value={form.data.abstrak}
                        />
                        <InputError className="mt-1.5" message={form.errors.abstrak} />
                    </label>
                    <Field
                        form={form}
                        label="Kata Kunci (pisahkan dengan koma)"
                        name="kata_kunci"
                        required
                    />
                    <div className="grid gap-5 sm:grid-cols-2">
                        <label className="block text-sm font-semibold" htmlFor="publication-bidang">
                            Bidang Ilmu
                            <select
                                className={inputClassName}
                                id="publication-bidang"
                                onChange={(event) =>
                                    form.setData('bidang_ilmu_id', event.target.value)
                                }
                                required
                                value={form.data.bidang_ilmu_id}
                            >
                                <option value="">Pilih bidang ilmu</option>
                                {bidangIlmus.map((field) => (
                                    <option key={field.id} value={field.id}>
                                        {field.nama_bidang}
                                    </option>
                                ))}
                            </select>
                            <InputError
                                className="mt-1.5"
                                message={form.errors.bidang_ilmu_id}
                            />
                        </label>
                        <label className="block text-sm font-semibold" htmlFor="publication-jenis">
                            Jenis Publikasi
                            <select
                                className={inputClassName}
                                id="publication-jenis"
                                onChange={(event) =>
                                    form.setData('jenis_publikasi_id', event.target.value)
                                }
                                required
                                value={form.data.jenis_publikasi_id}
                            >
                                <option value="">Pilih jenis publikasi</option>
                                {jenisPublikasis.map((type) => (
                                    <option key={type.id} value={type.id}>
                                        {type.nama_jenis}
                                    </option>
                                ))}
                            </select>
                            <InputError
                                className="mt-1.5"
                                message={form.errors.jenis_publikasi_id}
                            />
                        </label>
                        <label className="block text-sm font-semibold" htmlFor="publication-penerbit">
                            Penerbit Jurnal
                            <select
                                className={inputClassName}
                                id="publication-penerbit"
                                onChange={(event) =>
                                    form.setData('penerbit_jurnal_id', event.target.value)
                                }
                                value={form.data.penerbit_jurnal_id}
                            >
                                <option value="">Tidak dipilih</option>
                                {penerbitJurnals.map((publisher) => (
                                    <option key={publisher.id} value={publisher.id}>
                                        {publisher.nama_jurnal}
                                    </option>
                                ))}
                            </select>
                            <InputError
                                className="mt-1.5"
                                message={form.errors.penerbit_jurnal_id}
                            />
                        </label>
                        <Field
                            form={form}
                            label="Tahun Terbit"
                            name="tahun_terbit"
                            required
                            type="number"
                        />
                        <Field form={form} label="DOI" name="doi" />
                        <Field
                            form={form}
                            label="URL Publikasi"
                            name="url_publikasi"
                            type="url"
                        />
                    </div>
                    <div className="flex flex-wrap justify-end gap-3 border-t border-[var(--border-color)] pt-5">
                        <Link
                            className="rounded-xl border border-[var(--border-color)] px-5 py-3 text-sm font-semibold transition hover:bg-[var(--bg-subtle)]"
                            href={route('admin.publikasi.index')}
                        >
                            Batal
                        </Link>
                        <button
                            className="rounded-xl bg-[var(--color-primary)] px-5 py-3 text-sm font-semibold text-white transition hover:bg-[var(--color-primary-hover)] disabled:cursor-not-allowed disabled:opacity-60"
                            disabled={form.processing}
                            type="submit"
                        >
                            {form.processing ? 'Menyimpan...' : 'Simpan Metadata'}
                        </button>
                    </div>
                </form>
            </div>
        </AuthenticatedLayout>
    );
}
