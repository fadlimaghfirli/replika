import AppModal from '@/Components/AppModal';

export default function ConfirmDeleteModal({
    show,
    onClose,
    onConfirm,
    processing = false,
    title = 'Hapus data?',
    message = 'Data yang dihapus tidak dapat dipulihkan.',
}) {
    return (
        <AppModal
            description={message}
            maxWidth="md"
            onClose={onClose}
            show={show}
            title={title}
        >
            <div className="flex justify-end gap-3">
                <button
                    className="rounded-xl border border-[var(--border-color)] px-4 py-2.5 text-sm font-semibold text-[var(--text-secondary)] transition hover:bg-[var(--bg-subtle)]"
                    onClick={onClose}
                    type="button"
                >
                    Batal
                </button>
                <button
                    className="rounded-xl bg-rose-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-rose-700 disabled:cursor-not-allowed disabled:opacity-60"
                    disabled={processing}
                    onClick={onConfirm}
                    type="button"
                >
                    {processing ? 'Menghapus...' : 'Ya, Hapus'}
                </button>
            </div>
        </AppModal>
    );
}
