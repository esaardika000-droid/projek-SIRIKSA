<?php

namespace App\Services;

use RuntimeException;

class PublicSensitiveDataRedactor
{
    public function redact(string $text): string
    {
        $text = $this->replace(
            '/(?<!\d)\d(?:[\s-]*\d){15}(?!\d)/u',
            '[NIK DISAMARKAN]',
            $text,
        );

        return $this->replace(
            '/(?<!\d)(?:\+?62|0)(?:[\s().-]*\d){8,13}(?!\d)/u',
            '[NOMOR TELEPON DISAMARKAN]',
            $text,
        );
    }

    private function replace(string $pattern, string $replacement, string $text): string
    {
        $redacted = preg_replace($pattern, $replacement, $text);
        if ($redacted === null) {
            throw new RuntimeException('Teks publik tidak dapat diproses untuk penyamaran data sensitif.');
        }

        return $redacted;
    }
}
