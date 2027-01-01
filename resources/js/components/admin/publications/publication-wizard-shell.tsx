import { Link } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import type { ReactNode } from 'react';
import PublicationStepper from '@/components/admin/publications/publication-stepper';
import PublicationNavigation, {
    PublicationStatus,
    secondary,
    type PublicationRow,
    type PublicationType,
} from '@/components/admin/publications/publication-navigation';

type Props = {
    publicationType: PublicationType;
    publication: PublicationRow;
    activeStep: number;
    children: ReactNode;
};

export default function PublicationWizardShell({
    publicationType,
    publication,
    activeStep,
    children,
}: Props) {
    return (
        <PublicationNavigation
            publicationType={publicationType}
            tab={publication.status === 'draft' ? 'draft' : 'list'}
        >
            <section className="space-y-5 rounded-replika-20 border border-replika-surface-alt bg-white p-4 sm:p-6">
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <Link href={publication.show_url} className={secondary}>
                        <ArrowLeft size={16} /> Kembali ke detail
                    </Link>
                    <PublicationStatus publication={publication} />
                </div>
                <div>
                    <p className="text-xs font-bold text-slate-500">
                        Nomor permohonan {publication.reference_number}
                    </p>
                    <h2 className="mt-1 text-xl font-black wrap-anywhere">
                        {publication.title ||
                            `Pengajuan ${publicationType.label}`}
                    </h2>
                    <p className="mt-1 text-sm text-slate-500">
                        Progres tersimpan: langkah {publication.current_step}{' '}
                        dari 5. Progres bukan bukti kelengkapan.
                    </p>
                </div>
                <PublicationStepper
                    currentStep={publication.current_step}
                    activeStep={activeStep}
                />
                <div className="border-t border-replika-surface-alt pt-5">
                    {children}
                </div>
            </section>
        </PublicationNavigation>
    );
}
