<?php

declare(strict_types=1);

namespace App\Domain\Clinical\Ai;

/**
 * Ustav §1: AI ne dijagnosticira, ne preporučuje terapiju i ne izmišlja kliničke činjenice. Nacrt
 * smije samo preurediti ono što je veterinar izdiktirao. Guard odbija izlaz koji sadrži
 *  (a) dijagnostički/terapijski/preporučni jezik KOJEG NEMA u ulaznom tekstu (ako je veterinar sam
 *      rekao "dijagnoza", to je njegova riječ i ostaje), ili
 *  (b) broj (težina, temperatura, doza, frekvencija...) kojeg nema u ulaznom tekstu: izmišljena
 *      vrijednost u veterinarskom kartonu je klinički rizik.
 * Heuristika, ne dokaz: ljudska potvrda ostaje jedina stvarna kontrola.
 */
final class OutputGuard
{
    /** @var list<string> */
    private const array PATTERNS = [
        '/\bdijagnoz\w*/iu', '/\bdiagnos\w*/iu', '/\bpreporu[cč]\w*/iu', '/\bpreporuk\w*/iu',
        '/\bsavjetuj\w*/iu', '/\bsavetuj\w*/iu', '/\brecommend\w*/iu', '/\bprescrib\w*/iu',
        '/\bpropisa\w*/iu', '/\bplan terapije\b/iu', '/\bprognoz\w*/iu', '/\bvjerovatno\b/iu', '/\bverovatno\b/iu',
        '/\bdoz[aeiu]\b/iu', '/\bdozir\w*/iu', '/\bterapij\w*/iu', '/\btherap\w*/iu', '/\btreatment\b/iu',
        '/\bpredlaž\w*/iu', '/\bpredlag\w*/iu', '/\bsuggest\w*/iu', '/\blikely\b/iu', '/\bindicat\w*/iu',
        '/\bantibiotik\w*/iu', '/\bantibiotic\w*/iu', '/\bpotrebno je\b/iu', '/\btrebalo bi\b/iu',
    ];

    /**
     * @return list<string> pronađeni nedozvoljeni izrazi i izmišljeni brojevi (prazno = ispravno)
     */
    public function violations(string $input, string $output): array
    {
        $found = [];

        foreach (self::PATTERNS as $pattern) {
            if (preg_match_all($pattern, $output, $m) === 0 || $m[0] === []) {
                continue;
            }

            foreach ($m[0] as $word) {
                if (preg_match('/'.preg_quote($word, '/').'/iu', $input) !== 1) {
                    $found[] = mb_strtolower($word);
                }
            }
        }

        $inputNumbers = $this->numbers($input);
        foreach ($this->numbers($output) as $number) {
            if (! in_array($number, $inputNumbers, true)) {
                $found[] = 'broj:'.$number;
            }
        }

        return array_values(array_unique($found));
    }

    /** @return list<string> brojevi normalizovani (decimalni zarez -> tačka, bez vodećih nula) */
    private function numbers(string $text): array
    {
        preg_match_all('/\d+(?:[.,]\d+)?/u', $text, $m);

        return array_values(array_unique(array_map(
            fn (string $n) => (string) (float) str_replace(',', '.', $n),
            $m[0],
        )));
    }
}
