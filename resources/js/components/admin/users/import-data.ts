import { base } from './user-data';

export type ImportRole = 'mahasiswa' | 'dosen';
export type RowStatus = 'valid' | 'duplicate' | 'invalid';
export type PreviewFilter = 'all' | RowStatus;

export type PreviewRow = {
    row: number;
    data: Record<string, unknown>;
    status: RowStatus;
    errors: Record<string, string[]>;
};

export type ImportPreview = {
    role: ImportRole;
    preview_id: string;
    expires_at: string;
    summary: Record<'total' | RowStatus, number>;
    rows: PreviewRow[];
};

export type ImportResult = {
    created: number;
    pending: number;
    inactive: number;
    duplicate: number;
    invalid: number;
    total: number;
    report: string | null;
};

export const MAX_FILE_BYTES = 5 * 1024 * 1024;
export const MAX_ROWS = 1000;
const endpoint = base + '/impor/pratinjau';

export function templateUrl(role: ImportRole) {
    return base + '/template/' + role;
}

export class ImportRequestError extends Error {
    constructor(
        message: string,
        public readonly status: number,
    ) {
        super(message);
        this.name = 'ImportRequestError';
    }
}

function isRecord(value: unknown): value is Record<string, unknown> {
    return typeof value === 'object' && value !== null && !Array.isArray(value);
}

function isStringArray(value: unknown): value is string[] {
    return (
        Array.isArray(value) &&
        value.every((item: unknown) => typeof item === 'string')
    );
}

function isCount(value: unknown): value is number {
    return (
        typeof value === 'number' && Number.isSafeInteger(value) && value >= 0
    );
}

function isStatus(value: unknown): value is RowStatus {
    return value === 'valid' || value === 'duplicate' || value === 'invalid';
}

function invalidResponse(): never {
    throw new ImportRequestError(
        'Respons pratinjau tidak valid. Muat ulang halaman lalu coba lagi.',
        0,
    );
}

function parsePreview(payload: unknown, role: ImportRole): ImportPreview {
    if (
        !isRecord(payload) ||
        payload.role !== role ||
        typeof payload.preview_id !== 'string' ||
        !/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i.test(
            payload.preview_id,
        ) ||
        typeof payload.expires_at !== 'string' ||
        !Number.isFinite(Date.parse(payload.expires_at)) ||
        !isRecord(payload.summary) ||
        !Array.isArray(payload.rows)
    ) {
        return invalidResponse();
    }
    const { total, valid, duplicate, invalid } = payload.summary;
    if (
        !isCount(total) ||
        !isCount(valid) ||
        !isCount(duplicate) ||
        !isCount(invalid) ||
        total < 1 ||
        total > MAX_ROWS ||
        total !== valid + duplicate + invalid ||
        payload.rows.length !== total
    ) {
        return invalidResponse();
    }
    const counts = { valid: 0, duplicate: 0, invalid: 0 };
    const seen = new Set<number>();
    const rows: PreviewRow[] = [];
    for (const value of payload.rows as unknown[]) {
        if (
            !isRecord(value) ||
            !isCount(value.row) ||
            value.row < 2 ||
            value.row > MAX_ROWS + 1 ||
            seen.has(value.row) ||
            !isRecord(value.data) ||
            !isStatus(value.status)
        ) {
            return invalidResponse();
        }
        const errors: Record<string, string[]> = {};
        // PHP serializes an empty errors map as [] instead of {}.
        if (isRecord(value.errors)) {
            for (const [key, messages] of Object.entries(value.errors)) {
                if (!isStringArray(messages)) {
                    return invalidResponse();
                }
                // Ignore reserved object keys; field names originate on the server.
                if (
                    key === '__proto__' ||
                    key === 'constructor' ||
                    key === 'prototype'
                ) {
                    return invalidResponse();
                }
                errors[key] = messages;
            }
        } else if (!Array.isArray(value.errors) || value.errors.length !== 0) {
            return invalidResponse();
        }
        seen.add(value.row);
        counts[value.status]++;
        rows.push({
            row: value.row,
            data: value.data,
            status: value.status,
            errors,
        });
    }
    if (
        counts.valid !== valid ||
        counts.duplicate !== duplicate ||
        counts.invalid !== invalid
    ) {
        return invalidResponse();
    }
    return {
        role,
        preview_id: payload.preview_id,
        expires_at: payload.expires_at,
        summary: { total, valid, duplicate, invalid },
        rows,
    };
}

function csrfToken() {
    const cookie = document.cookie
        .split(';')
        .map((item) => item.trim())
        .find((item) => item.startsWith('XSRF-TOKEN='));
    if (!cookie) {
        throw new ImportRequestError(
            'Token keamanan tidak ditemukan. Muat ulang halaman atau masuk kembali.',
            419,
        );
    }
    return decodeURIComponent(cookie.slice('XSRF-TOKEN='.length));
}

function responseMessage(status: number, payload: unknown): string {
    switch (status) {
        case 401:
        case 419:
            return 'Sesi atau token keamanan berakhir. Muat ulang halaman dan masuk kembali jika diperlukan.';
        case 403:
            return 'Anda tidak memiliki akses untuk melakukan impor.';
        case 404:
        case 410:
            return 'Pratinjau tidak tersedia atau sudah kedaluwarsa. Unggah ulang file.';
        case 409:
            return isRecord(payload) && typeof payload.message === 'string'
                ? payload.message
                : 'Impor tidak dapat dilanjutkan. Periksa daftar pengguna dan unggah ulang file.';
        case 413:
            return 'Ukuran unggahan terlalu besar. Maksimal 5 MB.';
        case 422: {
            if (isRecord(payload)) {
                if (isRecord(payload.errors)) {
                    const messages = Object.values(payload.errors).flatMap(
                        (value) => (isStringArray(value) ? value : []),
                    );
                    if (messages.length > 0) {
                        return messages.join(' ');
                    }
                }
                if (typeof payload.message === 'string') {
                    return payload.message;
                }
            }
            return 'File atau jenis pengguna tidak valid. Periksa kembali template.';
        }
        case 429:
            return 'Terlalu banyak permintaan. Coba lagi beberapa saat.';
        default:
            return 'Permintaan tidak berhasil. Periksa koneksi dan coba kembali.';
    }
}

async function request(
    path: string,
    method: 'GET' | 'POST' | 'DELETE',
    body?: FormData,
): Promise<unknown> {
    const headers: Record<string, string> = {
        Accept: 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
    };
    if (method !== 'GET') {
        headers['X-XSRF-TOKEN'] = csrfToken();
    }
    let response: Response;
    try {
        const options = {
            headers,
            credentials: 'same-origin',
            cache: 'no-store',
        } as const;
        response =
            method === 'POST'
                ? await fetch(path, { ...options, method: 'POST', body })
                : await fetch(path, { ...options, method });
    } catch {
        throw new ImportRequestError(
            'Tidak dapat terhubung ke server. Periksa koneksi dan coba kembali.',
            0,
        );
    }
    if (response.redirected) {
        throw new ImportRequestError(responseMessage(401, null), 401);
    }
    if (response.status === 204 && method === 'DELETE') {
        return null;
    }
    const payload: unknown = response.headers
        .get('content-type')
        ?.includes('application/json')
        ? await response.json().catch(() => null)
        : null;
    if (!response.ok) {
        throw new ImportRequestError(
            responseMessage(response.status, payload),
            response.status,
        );
    }
    if (method === 'DELETE') {
        // The discard endpoint must explicitly acknowledge deletion with 204.
        return invalidResponse();
    }
    return payload;
}

export async function uploadPreview(role: ImportRole, file: File) {
    const form = new FormData();
    form.append('role', role);
    form.append('file', file);
    return parsePreview(await request(endpoint, 'POST', form), role);
}

export async function getPreview(preview: ImportPreview) {
    const result = parsePreview(
        await request(
            endpoint + '/' + encodeURIComponent(preview.preview_id),
            'GET',
        ),
        preview.role,
    );
    if (result.preview_id !== preview.preview_id) {
        return invalidResponse();
    }
    return result;
}

export async function discardPreview(preview: ImportPreview) {
    try {
        await request(
            endpoint + '/' + encodeURIComponent(preview.preview_id),
            'DELETE',
        );
    } catch (error) {
        if (
            error instanceof ImportRequestError &&
            (error.status === 404 || error.status === 410)
        ) {
            return;
        }
        throw error;
    }
}

export function errorMessage(error: unknown) {
    return error instanceof ImportRequestError
        ? error.message
        : 'Terjadi kesalahan. Muat ulang halaman atau coba kembali.';
}

export async function confirmImport(
    preview: ImportPreview,
): Promise<ImportResult> {
    const form = new FormData();
    form.append('confirmed', '1');
    const value = await request(
        endpoint + '/' + encodeURIComponent(preview.preview_id) + '/konfirmasi',
        'POST',
        form,
    );
    if (!isRecord(value)) return invalidResponse();
    const { created, pending, inactive, duplicate, invalid, total, report } =
        value;
    if (
        !isCount(created) ||
        !isCount(pending) ||
        !isCount(inactive) ||
        !isCount(duplicate) ||
        !isCount(invalid) ||
        !isCount(total) ||
        created !== preview.summary.valid ||
        pending + inactive !== created ||
        duplicate !== preview.summary.duplicate ||
        invalid !== preview.summary.invalid ||
        total !== preview.summary.total ||
        created + duplicate + invalid !== total ||
        (duplicate + invalid > 0
            ? typeof report !== 'string' || report.length === 0
            : report !== null)
    ) {
        return invalidResponse();
    }
    return {
        created,
        pending,
        inactive,
        duplicate,
        invalid,
        total,
        report: typeof report === 'string' ? report : null,
    };
}

export function downloadImportReport(report: string) {
    const bytes = Uint8Array.from(atob(report), (character) =>
        character.charCodeAt(0),
    );
    const url = URL.createObjectURL(
        new Blob([bytes], {
            type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        }),
    );
    const link = document.createElement('a');
    link.href = url;
    link.download = 'laporan-baris-dilewati.xlsx';
    document.body.append(link);
    link.click();
    link.remove();
    window.setTimeout(() => URL.revokeObjectURL(url), 1000);
}
