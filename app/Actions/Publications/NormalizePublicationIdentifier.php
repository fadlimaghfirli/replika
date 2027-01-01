<?php

namespace App\Actions\Publications;

class NormalizePublicationIdentifier
{
    /** Return a canonical DOI, or null for an unsupported/invalid format. */
    public function doi(string $value): ?string
    {
        $value = trim($value);
        $value = preg_replace('~^(?:https?://(?:dx\.)?doi\.org/|doi:\s*)~i', '', $value) ?? $value;
        $value = strtolower($value);

        return strlen($value) <= 255 && preg_match('~^10\.\d{4,9}/[^\s\x00-\x1f\x7f]+$~D', $value) === 1
            ? $value : null;
    }

    public function issn(string $value): ?string
    {
        $value = strtoupper(str_replace(['-', ' '], '', trim($value)));
        if (preg_match('/^[0-9]{7}[0-9X]$/D', $value) !== 1) {
            return null;
        }

        $sum = 0;
        for ($i = 0; $i < 8; $i++) {
            $sum += ($value[$i] === 'X' ? 10 : (int) $value[$i]) * (8 - $i);
        }

        return $sum % 11 === 0 ? substr($value, 0, 4).'-'.substr($value, 4) : null;
    }

    /** Validate ISBN-10 or ISBN-13 and return canonical ISBN-13. */
    public function isbn(string $value): ?string
    {
        $value = strtoupper(str_replace(['-', ' '], '', trim($value)));
        if (preg_match('/^[0-9]{9}[0-9X]$/D', $value) === 1) {
            $sum = 0;
            for ($i = 0; $i < 10; $i++) {
                $sum += ($value[$i] === 'X' ? 10 : (int) $value[$i]) * (10 - $i);
            }
            if ($sum % 11 !== 0) {
                return null;
            }

            $prefix = '978'.substr($value, 0, 9);

            return $prefix.$this->isbnCheckDigit($prefix);
        }

        if (preg_match('/^97[89][0-9]{10}$/D', $value) !== 1) {
            return null;
        }

        return (int) $value[12] === $this->isbnCheckDigit(substr($value, 0, 12)) ? $value : null;
    }

    private function isbnCheckDigit(string $prefix): int
    {
        $sum = 0;
        for ($i = 0; $i < 12; $i++) {
            $sum += (int) $prefix[$i] * ($i % 2 === 0 ? 1 : 3);
        }

        return (10 - $sum % 10) % 10;
    }
}
