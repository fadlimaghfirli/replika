const statuses = {
    status_validasi: {
        pending: {
            label: 'Menunggu Validasi',
            classes: 'border-amber-200 bg-amber-50 text-amber-700',
        },
        approved: {
            label: 'Tervalidasi',
            classes: 'border-emerald-200 bg-emerald-50 text-emerald-700',
        },
        revisi: {
            label: 'Perlu Revisi',
            classes: 'border-rose-200 bg-rose-50 text-rose-700',
        },
    },
    status_klaim: {
        pending: {
            label: 'Menunggu Klaim',
            classes: 'border-sky-200 bg-sky-50 text-sky-700',
        },
        claimed: {
            label: 'Terklaim',
            classes: 'border-emerald-200 bg-emerald-50 text-emerald-700',
        },
        rejected: {
            label: 'Ditolak',
            classes: 'border-slate-200 bg-slate-100 text-slate-600',
        },
    },
};

export default function StatusBadge({ status, type = 'status_validasi' }) {
    const badge = statuses[type]?.[status];

    return (
        <span
            className={`inline-flex items-center rounded-full border px-3 py-1 text-xs font-medium ${
                badge?.classes || 'border-slate-200 bg-slate-100 text-slate-600'
            }`}
        >
            {badge?.label || status || 'Status tidak diketahui'}
        </span>
    );
}
