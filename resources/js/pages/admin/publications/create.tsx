import { Head, Link, useForm } from '@inertiajs/react';
import { FilePlus } from 'lucide-react';
import PublicationNavigation, {
    primary,
    secondary,
    steps,
    type PublicationType,
} from '@/components/admin/publications/publication-navigation';

export default function CreatePublication({
    publicationType,
}: {
    publicationType: PublicationType;
}) {
    const form = useForm({});

    return (
        <>
            <Head title={`Permohonan Baru ${publicationType.label}`} />
            <PublicationNavigation
                publicationType={publicationType}
                tab="create"
            >
                <section className="max-w-3xl space-y-5 rounded-replika-20 border border-replika-surface-alt p-5 sm:p-6">
                    <div className="flex items-start gap-3">
                        <div className="grid size-12 shrink-0 place-items-center rounded-xl bg-blue-50 text-replika-accent-5">
                            <FilePlus size={24} />
                        </div>
                        <div>
                            <h2 className="text-lg font-black">
                                Buat draft {publicationType.label}
                            </h2>
                            <p className="mt-1 text-sm text-slate-500">
                                Jenis publikasi akan ditetapkan saat draft
                                dibuat. Draft baru belum dikirim untuk validasi.
                            </p>
                        </div>
                    </div>
                    <ol className="grid gap-2 sm:grid-cols-5">
                        {steps.map((step, index) => (
                            <li
                                key={step}
                                className="rounded-xl bg-slate-50 p-3 text-xs font-bold"
                            >
                                <span className="mb-2 grid size-7 place-items-center rounded-full bg-white text-replika-accent-5">
                                    {index + 1}
                                </span>
                                {step}
                            </li>
                        ))}
                    </ol>
                    <p className="rounded-xl bg-slate-50 p-3 text-sm text-slate-600">
                        Setelah draft dibuat, buka Lanjutkan Pengisian pada
                        halaman detail untuk mengisi Informasi Umum. Data dapat
                        disimpan meskipun belum lengkap.
                    </p>
                    <form
                        className="flex flex-wrap gap-2"
                        onSubmit={(event) => {
                            event.preventDefault();
                            if (!form.processing) {
                                form.post(publicationType.create_url);
                            }
                        }}
                    >
                        <button
                            type="submit"
                            disabled={form.processing}
                            className={primary}
                        >
                            <FilePlus size={17} />{' '}
                            {form.processing
                                ? 'Membuat draft...'
                                : 'Buat Draft'}
                        </button>
                        <Link
                            href={publicationType.draft_url}
                            className={secondary}
                        >
                            Kembali ke Draft
                        </Link>
                    </form>
                </section>
            </PublicationNavigation>
        </>
    );
}
