export const base = '/admin/pengguna';

export const roles = { mahasiswa: 'Mahasiswa', dosen: 'Dosen' };
export const academic = {
    aktif: 'Aktif',
    alumni: 'Alumni',
    nonaktif: 'Nonaktif',
};
export const labels = {
    aktif: 'Aktif',
    menunggu_aktivasi: 'Menunggu aktivasi',
    nonaktif: 'Nonaktif',
};

export type Account = {
    id: number;
    name: string;
    email: string;
    role: keyof typeof roles;
    account_status: keyof typeof labels;
    email_verified_at: string | null;
    whatsapp_number: string | null;
    nim: string | null;
    nidn: string | null;
    nip: string | null;
    cohort_year: number | null;
    academic_status: keyof typeof academic | null;
};

export type Filters = {
    q: string;
    role: string;
    status: string;
    academic_status: string;
    cohort_year: string;
};

export type UserPage = {
    users: {
        data: Account[];
        current_page: number;
        last_page: number;
        from: number | null;
        to: number | null;
        total: number;
    };
    filters: Filters;
    counts: Record<'all' | Account['account_status'], number>;
    years: number[];
    currentYear: number;
};

export type Panel =
    | { mode: 'create' }
    | { mode: 'edit' | 'invite' | 'status'; user: Account };

function filteredUrl(path: string, filters: Filters, page = 1) {
    const params = new URLSearchParams();
    for (const [key, value] of Object.entries(filters)) {
        if (value) {
            params.set(key, value);
        }
    }
    if (page > 1) {
        params.set('page', String(page));
    }
    const query = params.toString();
    return query ? path + '?' + query : path;
}

export function listUrl(filters: Filters, page = 1) {
    return filteredUrl(base, filters, page);
}

export function exportUrl(filters: Filters) {
    return filteredUrl(base + '/ekspor', filters);
}

export const primary =
    'inline-flex min-h-11 items-center justify-center gap-1.5 rounded-xl bg-replika-accent-5 px-4 text-sm font-bold text-white transition-colors hover:bg-blue-700 disabled:opacity-60';
export const control =
    'h-11 w-full min-w-0 rounded-xl border border-replika-surface-alt bg-white px-3 text-sm font-semibold text-replika-accent-4 placeholder:text-slate-400 focus:border-replika-accent-5 focus:ring-2 focus:ring-blue-100 focus:outline-none disabled:bg-slate-50 disabled:text-slate-500 aria-invalid:border-rose-500';
