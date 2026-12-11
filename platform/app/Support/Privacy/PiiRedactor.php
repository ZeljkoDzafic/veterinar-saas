<?php

namespace App\Support\Privacy;

/**
 * Uklanja identifikatore iz slobodnog teksta PRIJE slanja vanjskom modelu ili objave javno:
 * e-mail, telefonske brojeve, duge šifre (JMBG/OIB/lični broj, 15-cifreni mikročip) i imena koja
 * pozivalac izričito preda (npr. ime vlasnika). NEMA garancije da hvata svako ime u slobodnom
 * tekstu, zato UI upozorava korisnika da ne unosi identifikatore, a vanjski provajder se ugovara sa
 * zero-retention (docs/security/SECURITY-PRIVACY.md, AI sigurnost). Datumi i kratki brojevi
 * (težina, temperatura, doza) ostaju: klinički su korisni.
 */
final class PiiRedactor
{
    /**
     * @param  list<string>  $knownNames
     * @return array{text: string, redactions: int}
     */
    public function redact(string $text, array $knownNames = []): array
    {
        $count = 0;
        $rules = [
            '/[A-Z0-9._%+\-]+@[A-Z0-9.\-]+\.[A-Z]{2,}/iu' => '[e-mail]',
            '/\b\d{11,}\b/u' => '[broj]',
            '/\+?\d[\d\s\/\-().]{7,}\d/u' => '[broj]',
        ];

        foreach ($rules as $pattern => $replacement) {
            $text = (string) preg_replace_callback($pattern, function (array $m) use ($replacement, &$count): string {
                // Datumi (12.03.2026., 12/03/26) liče na broj telefona, a klinički su korisni: ostaju.
                if (preg_match('/^\d{1,2}[.\/-]\s?\d{1,2}[.\/-]\s?\d{2,4}\.?$/u', $m[0]) === 1) {
                    return $m[0];
                }

                $count++;

                return $replacement;
            }, $text);
        }

        foreach ($knownNames as $name) {
            foreach (preg_split('/\s+/u', trim($name)) ?: [] as $part) {
                if (mb_strlen($part) < 3) {
                    continue;
                }

                $text = (string) preg_replace('/(?<![\p{L}\p{N}_])'.preg_quote($part, '/').'(?![\p{L}\p{N}_])/iu', '[ime]', $text, -1, $n);
                $count += $n;
            }
        }

        return ['text' => $text, 'redactions' => $count];
    }
}
