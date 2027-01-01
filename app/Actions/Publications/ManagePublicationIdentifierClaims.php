<?php

namespace App\Actions\Publications;

use App\Enums\PublicationStatus;
use App\Enums\PublicationType;
use App\Models\Publication;
use App\Models\PublicationIdentifierClaim;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use LogicException;

class ManagePublicationIdentifierClaims
{
    public const RESERVING_STATUSES = ['submitted', 'under_review', 'revision_required', 'approved'];

    public function __construct(private readonly NormalizePublicationIdentifier $normalizer) {}

    /**
     * Internal workflow operation, not an authorized entry point.
     * Call in the SAME outer transaction as validation, status change and log.
     * The status must already be Submitted (first/resubmission) or Approved
     * (correction). Let any exception roll back the entire outer transaction.
     */
    public function synchronize(Publication $publication): void
    {
        $this->requireTransaction();

        DB::transaction(function () use ($publication): void {
            $locked = Publication::query()->lockForUpdate()->findOrFail($publication->id);
            if (! in_array($locked->status, [PublicationStatus::Submitted, PublicationStatus::Approved], true)) {
                throw new LogicException('Klaim hanya disinkronkan saat submit atau koreksi publikasi disetujui.');
            }

            $desired = $this->identifiers($locked);
            $existing = $locked->identifierClaims()->get();
            $keep = [];

            // Acquire new claims before removing old ones. A database UNIQUE
            // constraint, not a preflight SELECT, decides concurrent conflicts.
            foreach ($desired as $item) {
                $hash = hash('sha256', $item['value']);
                $same = $existing->first(fn (PublicationIdentifierClaim $claim): bool => $claim->identifier_type === $item['type'] && $claim->identifier_hash === $hash);
                if ($same !== null) {
                    if ($same->normalized_value !== $item['value']) {
                        throw ValidationException::withMessages(['identifier' => 'Identitas publikasi mengalami konflik.']);
                    }
                    $keep[] = $same->id;

                    continue;
                }

                $claim = new PublicationIdentifierClaim;
                $claim->forceFill([
                    'publication_id' => $locked->id,
                    'identifier_type' => $item['type'],
                    'normalized_value' => $item['value'],
                    'identifier_hash' => $hash,
                    'created_at' => now(),
                ]);

                try {
                    $claim->save();
                } catch (UniqueConstraintViolationException) {
                    throw ValidationException::withMessages([
                        'identifier' => 'Identitas resmi publikasi ('.strtoupper($item['type']).') sudah digunakan oleh pengajuan lain.',
                    ]);
                }

                $keep[] = $claim->id;
            }

            $locked->identifierClaims()->whereNotIn('id', $keep)->delete();
        });
    }

    /** Call after setting Rejected, inside the same outer workflow transaction. */
    public function releaseRejected(Publication $publication): void
    {
        $this->requireTransaction();
        $locked = Publication::query()->lockForUpdate()->findOrFail($publication->id);
        if ($locked->status !== PublicationStatus::Rejected) {
            throw new LogicException('Klaim hanya dilepas setelah pengajuan ditolak.');
        }

        $locked->identifierClaims()->delete();
    }

    /** @return list<array{type: string, value: string}> */
    private function identifiers(Publication $publication): array
    {
        return match ($publication->type) {
            PublicationType::Article => $this->articleIdentifiers($publication),
            PublicationType::Book => $this->bookIdentifiers($publication),
            PublicationType::Hki => $this->hkiIdentifiers($publication),
        };
    }

    /** @return list<array{type: string, value: string}> */
    private function articleIdentifiers(Publication $publication): array
    {
        $detail = $publication->articleDetail()->first();
        if ($detail === null) {
            throw ValidationException::withMessages(['metadata' => 'Metadata artikel belum tersedia.']);
        }
        if ($detail->doi === null) {
            return [];
        }

        $doi = $this->normalizer->doi($detail->doi);
        if ($doi === null) {
            throw ValidationException::withMessages(['doi' => 'DOI tidak valid.']);
        }

        return [['type' => 'doi', 'value' => $doi]];
    }

    /** @return list<array{type: string, value: string}> */
    private function bookIdentifiers(Publication $publication): array
    {
        $detail = $publication->bookDetail()->first();
        if ($detail === null) {
            throw ValidationException::withMessages(['metadata' => 'Metadata buku belum tersedia.']);
        }
        $category = $detail->bookType()->first();
        if ($category === null) {
            throw ValidationException::withMessages(['metadata' => 'Metadata dan jenis buku belum tersedia.']);
        }

        $values = [];
        foreach (['isbn' => $detail->isbn, 'eisbn' => $detail->eisbn] as $field => $raw) {
            if ($raw === null) {
                continue;
            }
            $isbn = $this->normalizer->isbn($raw);
            if ($isbn === null) {
                throw ValidationException::withMessages([$field => 'ISBN tidak valid.']);
            }
            $values[] = $isbn;
        }

        // The seeded category's slug is stable when its display name changes.
        // A chapter is not the entire book/edition represented by an ISBN.
        if ($category->slug === 'book-chapter') {
            return [];
        }

        $values = array_values(array_unique($values));
        sort($values, SORT_STRING);

        return array_map(fn (string $value): array => ['type' => 'isbn', 'value' => $value], $values);
    }

    /** @return list<array{type: string, value: string}> */
    private function hkiIdentifiers(Publication $publication): array
    {
        $detail = $publication->hkiDetail()->first();
        if ($detail === null || $detail->registration_number === null || $detail->registration_authority === null) {
            throw ValidationException::withMessages(['metadata' => 'Nomor dan instansi pencatatan HKI wajib diisi.']);
        }

        // Preserve meaningful punctuation, zeros and internal number spacing.
        $number = $this->normalizedText($detail->registration_number, false);
        $authority = $this->normalizedText($detail->registration_authority, true);
        if ($number === '' || $authority === '') {
            throw ValidationException::withMessages(['metadata' => 'Nomor dan instansi pencatatan HKI wajib diisi.']);
        }

        // An encoded tuple is unambiguous even if a value contains a separator.
        $key = json_encode([$authority, $number], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);

        return [['type' => 'hki_registration', 'value' => $key]];
    }

    private function normalizedText(string $value, bool $collapseWhitespace): string
    {
        $value = preg_replace('/^\s+|\s+$/u', '', $value) ?? $value;
        if ($collapseWhitespace) {
            $value = preg_replace('/\s+/u', ' ', $value) ?? $value;
        }

        return mb_strtolower($value, 'UTF-8');
    }

    private function requireTransaction(): void
    {
        if (DB::connection()->transactionLevel() === 0) {
            throw new LogicException('Operasi klaim identifier membutuhkan transaksi workflow.');
        }
    }
}
