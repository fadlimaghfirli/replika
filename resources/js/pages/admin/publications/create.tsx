import { Head, Link, useForm } from '@inertiajs/react';
import { ArrowRight, CheckCircle2, FilePlus, ShieldCheck } from 'lucide-react';
import PublicationStepper from '@/components/admin/publications/publication-stepper';
import PublicationNavigation, {
    primary,
    secondary,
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
                <div className="mx-auto max-w-5xl">
                    <section className="overflow-hidden rounded-replika-20 border border-replika-surface-alt bg-white shadow-replika-1">
                        <div className="bg-[linear-gradient(115deg,#F1F6FF_0%,#FFFFFF_72%)] p-5 sm:p-8">
                            <div className="flex items-start gap-4">
                                <div className="grid size-14 shrink-0 place-items-center rounded-2xl bg-white text-replika-accent-5 shadow-replika-1">
                                    <FilePlus size={27} />
                                </div>
                                <div className="min-w-0">
                                    <span className="inline-flex rounded-full bg-blue-50 px-3 py-1 text-[11px] font-extrabold tracking-[0.12em] text-replika-accent-5 uppercase">
                                        Permohonan baru
                                    </span>
                                    <h2 className="mt-2 text-xl font-black text-replika-accent-4 sm:text-2xl">
                                        Mulai pengajuan {publicationType.label}
                                    </h2>
                                    <p className="mt-2 max-w-2xl text-sm leading-6 text-slate-600">
                                        Buat draft terlebih dahulu, lalu
                                        lengkapi informasi publikasi secara
                                        bertahap. Anda dapat menyimpan progres
                                        dan melanjutkannya kembali kapan saja.
                                    </p>
                                </div>
                            </div>
                        </div>

                        <div className="grid gap-6 p-5 sm:p-8 lg:grid-cols-[minmax(0,1fr)_280px]">
                            <div className="min-w-0 space-y-5">
                                <div className="flex flex-wrap items-center justify-between gap-2">
                                    <div>
                                        <h3 className="text-base font-extrabold text-replika-accent-4">
                                            Tahapan pengajuan
                                        </h3>
                                        <p className="mt-1 text-sm text-slate-500">
                                            Lima langkah untuk menyiapkan
                                            publikasi Anda.
                                        </p>
                                    </div>
                                    <span className="rounded-full bg-replika-background-alt px-3 py-1 text-xs font-bold text-replika-accent-4">
                                        5 langkah
                                    </span>
                                </div>

                                <div className="rounded-2xl border border-replika-surface-alt bg-slate-50/70 px-3 py-5 sm:px-5">
                                    <PublicationStepper
                                        currentStep={1}
                                        activeStep={1}
                                    />
                                </div>

                                <div className="rounded-xl border border-blue-100 bg-blue-50/60 p-4">
                                    <div className="flex items-start gap-3">
                                        <ShieldCheck
                                            size={19}
                                            className="mt-0.5 shrink-0 text-replika-accent-5"
                                        />
                                        <p className="text-sm leading-6 text-slate-700">
                                            Membuat draft tidak langsung
                                            mengirimkan permohonan untuk
                                            validasi. Pengajuan baru dikirim
                                            setelah seluruh tahapan dilengkapi
                                            dan dikonfirmasi pada langkah
                                            Review.
                                        </p>
                                    </div>
                                </div>
                            </div>

                            <aside className="flex flex-col rounded-2xl bg-replika-background-alt p-5">
                                <div>
                                    <h3 className="text-base font-extrabold text-replika-accent-4">
                                        Sebelum memulai
                                    </h3>
                                    <ul className="mt-4 space-y-4">
                                        <li className="flex items-start gap-2.5 text-sm leading-5 text-slate-600">
                                            <CheckCircle2
                                                size={17}
                                                className="mt-0.5 shrink-0 text-emerald-600"
                                            />
                                            Siapkan informasi dasar dan metadata
                                            publikasi.
                                        </li>
                                        <li className="flex items-start gap-2.5 text-sm leading-5 text-slate-600">
                                            <CheckCircle2
                                                size={17}
                                                className="mt-0.5 shrink-0 text-emerald-600"
                                            />
                                            Pastikan data seluruh penulis sudah
                                            benar.
                                        </li>
                                        <li className="flex items-start gap-2.5 text-sm leading-5 text-slate-600">
                                            <CheckCircle2
                                                size={17}
                                                className="mt-0.5 shrink-0 text-emerald-600"
                                            />
                                            Siapkan dokumen pendukung sesuai
                                            jenis publikasi.
                                        </li>
                                    </ul>
                                </div>

                                <div className="mt-6 space-y-2 border-t border-replika-surface-alt pt-5">
                                    <form
                                        onSubmit={(event) => {
                                            event.preventDefault();
                                            if (!form.processing) {
                                                form.post(
                                                    publicationType.create_url,
                                                );
                                            }
                                        }}
                                    >
                                        <button
                                            type="submit"
                                            disabled={form.processing}
                                            className={`${primary} w-full`}
                                        >
                                            <FilePlus size={17} />
                                            {form.processing
                                                ? 'Membuat draft...'
                                                : 'Buat Draft'}
                                            <ArrowRight size={16} />
                                        </button>
                                    </form>
                                    <Link
                                        href={publicationType.draft_url}
                                        className={`${secondary} w-full`}
                                    >
                                        Kembali ke Draft
                                    </Link>
                                    <p className="pt-1 text-center text-xs leading-5 text-slate-500">
                                        Draft dapat dilanjutkan tanpa harus
                                        mengisi semua langkah sekaligus.
                                    </p>
                                </div>
                            </aside>
                        </div>
                    </section>
                </div>
            </PublicationNavigation>
        </>
    );
}
