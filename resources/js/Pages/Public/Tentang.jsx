import {
    BookOpenCheck,
    Compass,
    FileCheck2,
    Globe2,
    ShieldCheck,
    UsersRound,
} from 'lucide-react';
import PublicLayout from '@/Layouts/PublicLayout';

const features = [
    {
        title: 'Repositori terbuka',
        description:
            'Publikasi yang telah tervalidasi dapat ditelusuri oleh masyarakat melalui katalog publik.',
        Icon: Globe2,
    },
    {
        title: 'Validasi terstruktur',
        description:
            'Dosen dan admin membantu menjaga kelengkapan metadata serta mutu dokumen ilmiah.',
        Icon: ShieldCheck,
    },
    {
        title: 'Kolaborasi penulis',
        description:
            'Mahasiswa dan dosen dapat mengonfirmasi peran mereka sebagai penulis publikasi.',
        Icon: UsersRound,
    },
    {
        title: 'Metadata tertata',
        description:
            'Bidang ilmu, jenis publikasi, kata kunci, jurnal, dan DOI dicatat secara konsisten.',
        Icon: FileCheck2,
    },
];

export default function Tentang() {
    return (
        <div className="grid gap-14">
            <header className="theme-card overflow-hidden rounded-[2rem] border p-7 shadow-sm sm:p-10 lg:p-14">
                <span className="inline-flex items-center gap-2 rounded-full bg-[var(--color-primary-soft)] px-4 py-2 text-xs font-semibold text-[var(--color-primary)]">
                    <BookOpenCheck aria-hidden="true" size={16} />
                    TENTANG REPLIKA
                </span>
                <h1 className="mt-6 max-w-3xl text-3xl font-bold leading-tight tracking-tight sm:text-5xl">
                    Ruang bersama untuk karya ilmiah Pendidikan Informatika.
                </h1>
                <p className="mt-5 max-w-3xl text-base leading-7 text-[var(--text-secondary)]">
                    REPLIKA (Repositori Publikasi Ilmiah Mahasiswa) mendokumentasikan,
                    memvalidasi, dan memublikasikan karya ilmiah mahasiswa Program
                    Studi Pendidikan Informatika secara terpusat dan terstruktur.
                </p>
            </header>

            <section className="grid gap-8 lg:grid-cols-2">
                <article
                    className="theme-card rounded-3xl border p-6 sm:p-8"
                    data-aos="fade-up"
                >
                    <span className="grid h-12 w-12 place-items-center rounded-2xl bg-[var(--color-primary-soft)] text-[var(--color-primary)]">
                        <Compass aria-hidden="true" size={23} />
                    </span>
                    <h2 className="mt-5 text-2xl font-bold">Visi</h2>
                    <p className="mt-3 leading-7 text-[var(--text-secondary)]">
                        Menjadi pusat dokumentasi publikasi ilmiah yang terpercaya,
                        mudah diakses, dan mendorong budaya akademik di lingkungan
                        Pendidikan Informatika.
                    </p>
                </article>
                <article
                    className="theme-card rounded-3xl border p-6 sm:p-8"
                    data-aos="fade-up"
                >
                    <span className="grid h-12 w-12 place-items-center rounded-2xl bg-[var(--color-primary-soft)] text-[var(--color-primary)]">
                        <BookOpenCheck aria-hidden="true" size={23} />
                    </span>
                    <h2 className="mt-5 text-2xl font-bold">Misi</h2>
                    <ul className="mt-3 grid gap-3 leading-7 text-[var(--text-secondary)]">
                        <li>
                            Mengelola metadata dan dokumen karya ilmiah secara rapi
                            serta konsisten.
                        </li>
                        <li>
                            Mendukung proses unggah, klaim penulis, dan validasi
                            publikasi secara transparan.
                        </li>
                        <li>
                            Memperluas jangkauan karya mahasiswa melalui katalog
                            publik yang dapat ditelusuri.
                        </li>
                    </ul>
                </article>
            </section>

            <section>
                <div className="mb-6">
                    <p className="text-sm font-semibold text-[var(--color-primary)]">
                        Dirancang untuk komunitas akademik
                    </p>
                    <h2 className="mt-2 text-2xl font-bold tracking-tight sm:text-3xl">
                        Fitur utama
                    </h2>
                </div>
                <div className="grid gap-4 sm:grid-cols-2">
                    {features.map(({ title, description, Icon }) => (
                        <article
                            className="theme-card flex gap-4 rounded-2xl border p-5"
                            data-aos="fade-up"
                            key={title}
                        >
                            <span className="grid h-11 w-11 shrink-0 place-items-center rounded-xl bg-[var(--color-primary-soft)] text-[var(--color-primary)]">
                                <Icon aria-hidden="true" size={20} />
                            </span>
                            <div>
                                <h3 className="font-semibold">{title}</h3>
                                <p className="mt-1 text-sm leading-6 text-[var(--text-secondary)]">
                                    {description}
                                </p>
                            </div>
                        </article>
                    ))}
                </div>
            </section>
        </div>
    );
}

Tentang.layout = (page) => <PublicLayout>{page}</PublicLayout>;
