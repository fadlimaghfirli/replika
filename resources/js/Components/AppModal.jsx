import {
    Dialog,
    DialogPanel,
    DialogTitle,
    Transition,
    TransitionChild,
} from '@headlessui/react';

export default function AppModal({
    show,
    onClose,
    title,
    description,
    children,
    maxWidth = 'lg',
}) {
    const widthClasses = {
        md: 'sm:max-w-md',
        lg: 'sm:max-w-lg',
        xl: 'sm:max-w-xl',
        '2xl': 'sm:max-w-2xl',
    };

    return (
        <Transition show={show} leave="duration-200">
            <Dialog
                className="relative z-50"
                onClose={onClose}
                open={show}
            >
                <TransitionChild
                    enter="ease-out duration-200"
                    enterFrom="opacity-0"
                    enterTo="opacity-100"
                    leave="ease-in duration-150"
                    leaveFrom="opacity-100"
                    leaveTo="opacity-0"
                >
                    <div
                        aria-hidden="true"
                        className="fixed inset-0 bg-slate-950/40 backdrop-blur-sm"
                    />
                </TransitionChild>

                <div className="fixed inset-0 overflow-y-auto p-4 sm:p-6">
                    <div className="flex min-h-full items-center justify-center">
                        <TransitionChild
                            enter="ease-out duration-200"
                            enterFrom="translate-y-3 scale-95 opacity-0"
                            enterTo="translate-y-0 scale-100 opacity-100"
                            leave="ease-in duration-150"
                            leaveFrom="translate-y-0 scale-100 opacity-100"
                            leaveTo="translate-y-3 scale-95 opacity-0"
                        >
                            <DialogPanel
                                className={`theme-sheet w-full ${widthClasses[maxWidth] || widthClasses.lg} rounded-3xl border p-6 shadow-2xl transition sm:p-8`}
                            >
                                {title && (
                                    <DialogTitle className="text-xl font-bold">
                                        {title}
                                    </DialogTitle>
                                )}
                                {description && (
                                    <p className="mt-2 text-sm text-[var(--text-secondary)]">
                                        {description}
                                    </p>
                                )}
                                <div className={title || description ? 'mt-6' : ''}>
                                    {children}
                                </div>
                            </DialogPanel>
                        </TransitionChild>
                    </div>
                </div>
            </Dialog>
        </Transition>
    );
}
