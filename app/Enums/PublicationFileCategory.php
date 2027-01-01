<?php

namespace App\Enums;

enum PublicationFileCategory: string
{
    case Manuscript = 'manuscript';
    case PublicationProof = 'publication_proof';
    case BookCover = 'book_cover';
    case Certificate = 'certificate';
    case HkiWork = 'hki_work';
    case AuthorConsent = 'author_consent';
    case SupportingDocument = 'supporting_document';

    public function label(): string
    {
        return match ($this) {
            self::Manuscript => 'Naskah Publikasi',
            self::PublicationProof => 'Bukti Penerbitan',
            self::BookCover => 'Cover Buku',
            self::Certificate => 'Sertifikat / Bukti Pencatatan HKI',
            self::HkiWork => 'Dokumen Karya HKI',
            self::AuthorConsent => 'Bukti Persetujuan Penulis',
            self::SupportingDocument => 'Dokumen Pendukung',
        };
    }

    public function allows(PublicationType $type): bool
    {
        return match ($this) {
            self::Manuscript, self::PublicationProof => in_array($type, [PublicationType::Article, PublicationType::Book], true),
            self::BookCover => $type === PublicationType::Book,
            self::Certificate, self::HkiWork => $type === PublicationType::Hki,
            self::AuthorConsent, self::SupportingDocument => true,
        };
    }

    /**
     * Requirements that always apply on submission, not on draft save.
     * Conditional publication proof for articles is validated separately.
     */
    public function isAlwaysRequiredFor(PublicationType $type): bool
    {
        return match ($type) {
            PublicationType::Article => $this === self::Manuscript,
            PublicationType::Book => in_array($this, [self::PublicationProof, self::BookCover], true),
            PublicationType::Hki => $this === self::Certificate,
        };
    }

    /** @return list<string> */
    public function allowedMimeTypes(): array
    {
        return match ($this) {
            self::Manuscript => ['application/pdf'],
            default => ['application/pdf', 'image/jpeg', 'image/png'],
        };
    }

    /** Return the per-file limit in KiB, or null for an unsupported MIME type. */
    public function maxSizeInKiB(string $mimeType): ?int
    {
        if (! in_array($mimeType, $this->allowedMimeTypes(), true)) {
            return null;
        }

        return $mimeType === 'application/pdf' ? 20 * 1024 : 5 * 1024;
    }
}
