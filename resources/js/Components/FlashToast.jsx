import { CircleCheck, CircleX, X } from 'lucide-react';
import { useEffect, useState } from 'react';
import { usePage } from '@inertiajs/react';

export default function FlashToast() {
    const { flash = {} } = usePage().props;
    const [toast, setToast] = useState(null);

    useEffect(() => {
        const message = flash.success || flash.error;

        if (!message) {
            setToast(null);

            return undefined;
        }

        const nextToast = {
            type: flash.success ? 'success' : 'error',
            message,
        };
        setToast(nextToast);

        const timeout = window.setTimeout(() => setToast(null), 5000);

        return () => window.clearTimeout(timeout);
    }, [flash.success, flash.error]);

    if (!toast) {
        return null;
    }

    const isSuccess = toast.type === 'success';
    const Icon = isSuccess ? CircleCheck : CircleX;

    return (
        <div
            className={`theme-sheet fixed right-6 top-6 z-[70] flex max-w-sm items-start gap-3 rounded-2xl border px-4 py-3 shadow-xl ${
                isSuccess
                    ? 'border-emerald-200 text-emerald-800'
                    : 'border-rose-200 text-rose-800'
            }`}
            role="status"
        >
            <Icon
                aria-hidden="true"
                className={isSuccess ? 'text-emerald-600' : 'text-rose-600'}
                size={20}
            />
            <p className="flex-1 text-sm font-medium">{toast.message}</p>
            <button
                aria-label="Tutup notifikasi"
                className="rounded-lg p-1 hover:bg-slate-100"
                onClick={() => setToast(null)}
                type="button"
            >
                <X aria-hidden="true" size={16} />
            </button>
        </div>
    );
}
