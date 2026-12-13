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
        // dijagnoza (sr/bs/hr/en) i procjena (SOAP "A")
        '/\bdijagnoz\w*/iu', '/\bdiagnos\w*/iu', '/\b(?:dx|dg)\b/iu', '/\bdiferencijaln\w*/iu', '/\bdifferential\w*/iu',
        '/\bsumnj\w*/iu', '/\bsuspect\w*/iu', '/\bprocjen\w*/iu', '/\bprocijen\w*/iu', '/\bprocen[aeu]\b/iu', '/\bassess\w*/iu',
        '/\bupu[cć]uje na\b/iu', '/\bukazuje na\b/iu', '/\bconsistent with\b/iu', '/\bvjerovatno\b/iu', '/\bverovatno\b/iu', '/\blikely\b/iu',
        '/\bprognoz\w*/iu', '/\bprognos\w*/iu',
        // preporuka, savjet, prijedlog
        '/\bpreporu[cč]\w*/iu', '/\bpreporuk\w*/iu', '/\bsavjetuj\w*/iu', '/\bsavetuj\w*/iu', '/\brecommend\w*/iu',
        '/\bpredlaž\w*/iu', '/\bpredlag\w*/iu', '/\bsuggest\w*/iu', '/\bindicat\w*/iu', '/\bpotrebno je\b/iu', '/\btrebalo bi\b/iu', '/\bshould\b/iu',
        // terapija, recept, doziranje
        '/\bprescrib\w*/iu', '/\bprescription\w*/iu', '/\bpropisa\w*/iu', '/\bpropisuj\w*/iu', '/\bprepisuj\w*/iu', '/\bordinir\w*/iu', '/\brecept\w*/iu', '/\brx\b/iu',
        '/\bplan terapije\b/iu', '/\bterapij\w*/iu', '/\btherap\w*/iu', '/\btreatment\w*/iu', '/\btretman\w*/iu',
        '/\blije[cč]\w*/iu', '/\bleč\w*/iu', '/\bdoz[aeiu]\b/iu', '/\bdozir\w*/iu', '/\bdos(?:e|age|ing)\b/iu',
        '/\bantibiotik\w*/iu', '/\bantibiotic\w*/iu',
        // jedinice doze (sa brojem ili kao omjer), npr. "20 mg/kg", "mg/kg", "5 ml"
        '/\b(?:mg|mcg|µg|ug|ml|iu|ij)\s*\/\s*(?:kg|dan|day|h)\b/iu', '/\b\d+(?:[.,]\d+)?\s*(?:mg|mcg|µg|ml|iu|ij)\b/iu',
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
