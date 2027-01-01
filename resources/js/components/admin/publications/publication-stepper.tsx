import { steps } from '@/components/admin/publications/publication-navigation';

type Props = {
    currentStep: number;
    activeStep?: number;
};

export default function PublicationStepper({
    currentStep,
    activeStep = currentStep,
}: Props) {
    return (
        <div className="overflow-x-auto py-2">
            <ol
                aria-label="Langkah pengajuan"
                className="grid min-w-[420px] grid-cols-5"
            >
                {steps.map((step, index) => {
                    const number = index + 1;
                    const active = number === activeStep;
                    const reached = number <= currentStep;
                    const circleTone = active
                        ? 'border-replika-accent-5 bg-replika-accent-5 text-white'
                        : reached
                          ? 'border-replika-accent-5 bg-blue-50 text-replika-accent-5'
                          : 'border-slate-300 bg-slate-100 text-slate-500';

                    return (
                        <li
                            key={step}
                            aria-current={active ? 'step' : undefined}
                            className="relative flex min-w-0 flex-col items-center gap-2 px-1 text-center"
                        >
                            {number < steps.length && (
                                <span
                                    aria-hidden="true"
                                    className={`absolute top-4 left-1/2 h-0.5 w-full -translate-y-1/2 ${number < currentStep ? 'bg-replika-accent-5' : 'bg-slate-300'}`}
                                />
                            )}
                            <span
                                className={`relative z-10 grid size-8 shrink-0 place-items-center rounded-full border text-sm font-bold ${circleTone}`}
                            >
                                {number}
                            </span>
                            <span
                                className={`text-xs leading-tight ${active ? 'font-extrabold text-replika-accent-5' : reached ? 'font-semibold text-replika-accent-5' : 'font-semibold text-slate-500'}`}
                            >
                                {step}
                            </span>
                            {reached && !active && (
                                <span className="sr-only">
                                    Langkah pernah dicapai
                                </span>
                            )}
                        </li>
                    );
                })}
            </ol>
        </div>
    );
}
