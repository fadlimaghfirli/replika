import { BookOpen, CheckCircle2, FilePlus2, Handshake, Search } from 'lucide-react';
import { useState } from 'react';
import PublicLayout from '@/Layouts/PublicLayout';

const guides = {
    pengunjung: {
        label: 'Pengunjung (Guest)',
        intro: 'Telusuri publikasi yang telah disetujui tanpa perlu masuk ke akun.',
        steps: [
            {
                title: 'Buka katalog',
                description:
                    'Pilih menu Katalog untuk melihat semua publikasi tervalidasi.',
                Icon: Search,
            },
            {
                title: 'Cari dan saring',
                description:
                    'Gunakan kata kunci, bidang ilmu, jenis publikasi, tahun, atau akreditasi.',
                Icon: BookOpen,
            },
            {
                title: 'Baca dan unduh',
                description:
                    'Buka detail publikasi untuk membaca abstrak, menyalin sitasi, dan mengunduh PDF.',
                Icon: CheckCircle2,
            },
        ],
    },
    mahasiswa: {
        label: 'Mahasiswa',
        intro: 'Unggah karya ilmiah dan tindak lanjuti catatan revisi dari admin.',
        steps: [
            {
                title: 'Masuk dan lengkapi profil',
                description:
                    'Gunakan akun mahasiswa dan pastikan NIM serta angkatan pada profil sudah benar.',
                Icon: CheckCircle2,
            },
            {
                title: 'Unggah publikasi',
                description:
                    'Isi metadata, urutkan semua penulis, lalu lampirkan setidaknya satu dokumen PDF.',
                Icon: FilePlus2,
            },
            {
                title: 'Pantau dan perbaiki',
                description:
                    'Periksa status pengajuan. Jika berstatus revisi, perbarui metadata atau dokumen lalu kirim kembali.',
                Icon: BookOpen,
            },
        ],
    },
    dosen: {
        label: 'Dosen',
        intro: 'Konfirmasikan publikasi yang mencantumkan Anda sebagai penulis pendamping.',
        steps: [
            {
                title: 'Masuk ke REPLIKA',
                description:
                    'Gunakan akun dosen agar permintaan klaim yang ditujukan kepada Anda dapat ditampilkan.',
                Icon: CheckCircle2,
            },
            {
                title: 'Periksa permintaan klaim',
                description:
                    'Buka menu Klaim untuk meninjau detail publikasi dan urutan penulis.',
                Icon: Search,
            },
            {
                title: 'Konfirmasi kepenulisan',
                description:
                    'Pilih klaim jika informasi sesuai. Setelah dikonfirmasi, publikasi masuk ke portofolio Anda.',
                Icon: Handshake,
            },
        ],
    },
};

export default function Panduan() {
    const [activeRole, setActiveRole] = useState('pengunjung');
    const guide = guides[activeRole];

    return (
        <div className="grid gap-10">
            <header className="max-w-3xl">
                <p className="text-sm font-semibold text-[var(--color-primary)]">
                    Pusat bantuan
                </p>
                <h1 className="mt-2 text-3xl font-bold tracking-tight sm:text-4xl">
                    Panduan Penggunaan
                </h1>
                <p className="mt-4 leading-7 text-[var(--text-secondary)]">
                    Ikuti langkah sesuai peran Anda untuk menemukan, mengelola,
                    atau mengonfirmasi publikasi di REPLIKA.
                </p>
            </header>

            <section>
                <div
                    aria-label="Pilih panduan berdasarkan peran"
                    className="flex flex-wrap gap-2 border-b border-[var(--border-color)]"
                    role="tablist"
                >
                    {Object.entries(guides).map(([role, roleGuide]) => (
                        <button
                            aria-controls={`panduan-${role}`}
                            aria-selected={activeRole === role}
                            className={`border-b-2 px-4 py-3 text-sm font-semibold transition ${
                                activeRole === role
                                    ? 'border-[var(--color-primary)] text-[var(--color-primary)]'
                                    : 'border-transparent text-[var(--text-secondary)] hover:text-[var(--text-primary)]'
                            }`}
                            id={`tab-${role}`}
                            key={role}
                            onClick={() => setActiveRole(role)}
                            role="tab"
                            type="button"
                        >
                            {roleGuide.label}
                        </button>
                    ))}
                </div>

                <div
                    aria-labelledby={`tab-${activeRole}`}
                    className="mt-6"
                    id={`panduan-${activeRole}`}
                    role="tabpanel"
                >
                    <p className="mb-6 max-w-2xl text-sm leading-6 text-[var(--text-secondary)]">
                        {guide.intro}
                    </p>
                    <ol className="grid gap-4 lg:grid-cols-3">
                        {guide.steps.map(({ title, description, Icon }, index) => (
                            <li
                                className="theme-card rounded-3xl border p-5 sm:p-6"
                                key={title}
                            >
                                <div className="flex items-center justify-between gap-3">
                                    <span className="grid h-12 w-12 place-items-center rounded-2xl bg-[var(--color-primary-soft)] text-[var(--color-primary)]">
                                        <Icon aria-hidden="true" size={22} />
                                    </span>
                                    <span className="grid h-8 w-8 place-items-center rounded-full bg-[var(--bg-subtle)] text-xs font-bold text-[var(--text-secondary)]">
                                        {index + 1}
                                    </span>
                                </div>
                                <h2 className="mt-5 text-lg font-bold">{title}</h2>
                                <p className="mt-2 text-sm leading-6 text-[var(--text-secondary)]">
                                    {description}
                                </p>
                            </li>
                        ))}
                    </ol>
                </div>
            </section>
        </div>
    );
}

Panduan.layout = (page) => <PublicLayout>{page}</PublicLayout>;
