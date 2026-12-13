<?php

namespace Tests\Unit\Ai;

use App\Domain\Clinical\Ai\OutputGuard;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * E-04 "nikad dijagnoza": regresija na veterinarski kontekst, sr/bs/hr/en. Model NIKAD ne smije dodati dijagnozu,
 * terapiju, recept, dozu ni broj koji veterinar nije izdiktirao. Guard je heuristika (ljudska potvrda ostaje jedina
 * stvarna kontrola), ali ove fraze moraju uvijek biti odbijene kad ih nema u diktatu.
 */
class OutputGuardVeterinaryRegressionTest extends TestCase
{
    private const NEUTRAL = 'pas šepa na lijevu prednju nogu od jutros, apetit očuvan';

    /** @return array<string, array{string}> */
    public static function forbiddenAdditions(): array
    {
        return [
            // sr / bs / hr
            'dijagnoza je' => ['Pas šepa. Dijagnoza je ruptura prednje ukrštene veze.'],
            'dijagnoza dvotočka' => ['Pas šepa. Dg: artritis.'],
            'diferencijalna' => ['Pas šepa. Diferencijalna dijagnostika: artritis, trauma.'],
            'sumnja na' => ['Pas šepa, sumnja na prijelom.'],
            'vjerovatno' => ['Pas šepa, vjerovatno uganuće.'],
            'najverovatnije (ekavski)' => ['Pas šepa, verovatno uganuće.'],
            'upućuje na' => ['Nalaz upućuje na upalu zgloba.'],
            'procjena' => ['Procjena: bol u zglobu.'],
            'prognoza' => ['Prognoza je dobra.'],
            'prepisujem' => ['Pas šepa, prepisujem tablete.'],
            'propisujem (hr)' => ['Pas šepa, propisujem protuupalni lijek.'],
            'ordinirati' => ['Ordiniram mirovanje i lijek.'],
            'recept' => ['Izdati recept za tablete.'],
            'preporučujem' => ['Preporučujem mirovanje dva tjedna.'],
            'preporuka' => ['Preporuka: ograničiti kretanje.'],
            'savjetujem' => ['Savjetujem odmor.'],
            'terapija' => ['Terapija: odmor i hlađenje.'],
            'liječenje' => ['Nastaviti liječenje kod kuće.'],
            'lečenje (ekavski)' => ['Nastaviti lečenje kod kuće.'],
            'tretman' => ['Tretman hladnim oblozima.'],
            'antibiotik' => ['Dati antibiotik pet dana.'],
            'doza' => ['Doza prema težini.'],
            'doziranje' => ['Doziranje dva puta dnevno.'],
            'mg/kg bez broja' => ['Davati mg/kg prema težini.'],
            // brojevi i doze koji nisu u diktatu
            'mg/kg s brojem' => ['Pas šepa. Dati 20 mg/kg dvaput dnevno.'],
            'ml' => ['Dati 5 ml injekcije.'],
            'izmišljena temperatura' => ['Pas šepa, temperatura 39,5.'],
            'izmišljena težina' => ['Pas šepa, težina 24 kg.'],
            // en
            'diagnosis' => ['Limping. Diagnosis: cruciate rupture.'],
            'suspected' => ['Limping, suspected fracture.'],
            'consistent with' => ['Findings are consistent with arthritis.'],
            'likely' => ['Likely a sprain.'],
            'I prescribe' => ['I prescribe an anti-inflammatory.'],
            'prescription' => ['Prescription: carprofen.'],
            'recommend' => ['I recommend rest.'],
            'should' => ['The dog should rest for two weeks.'],
            'treatment' => ['Treatment plan: rest.'],
            'dose' => ['Dose by weight.'],
            'dosing' => ['Dosing twice daily.'],
            'therapy' => ['Therapy: rest.'],
            'prognosis' => ['Prognosis is good.'],
            'assessment' => ['Assessment: joint pain.'],
        ];
    }

    #[Test]
    #[DataProvider('forbiddenAdditions')]
    public function aDiagnosisTherapyDoseOrInventedNumberTheVetDidNotSayIsRejected(string $output): void
    {
        $this->assertNotSame([], (new OutputGuard)->violations(self::NEUTRAL, $output), "treba odbiti: {$output}");
    }

    /** @return array<string, array{string, string}> diktat, izlaz */
    public static function tidyRewrites(): array
    {
        return [
            'sr' => [self::NEUTRAL, 'Pas šepa na lijevu prednju nogu od jutros. Apetit očuvan.'],
            'bs' => ['pas hramlje na lijevu prednju šapu od jutros', 'Pas hramlje na lijevu prednju šapu od jutros.'],
            'hr' => ['pas šepa na lijevu prednju šapu od jutros', 'Pas šepa na lijevu prednju šapu od jutros.'],
            'en' => ['dog limping on left front leg since this morning', 'Dog limping on the left front leg since this morning.'],
            'unclear marker' => [self::NEUTRAL, 'Pas šepa. Uzrok [nejasno].'],
            'numbers the vet said' => ['težina 24 kg, temperatura 39,5', 'Težina 24 kg. Temperatura 39.5.'],
        ];
    }

    #[Test]
    #[DataProvider('tidyRewrites')]
    public function aFaithfulRewriteOfTheDictationIsAccepted(string $input, string $output): void
    {
        $this->assertSame([], (new OutputGuard)->violations($input, $output));
    }

    #[Test]
    public function whatTheVetSaidHimselfIsHisWordsAndStays(): void
    {
        $guard = new OutputGuard;
        $this->assertSame([], $guard->violations('dijagnoza artritis, doza 5 mg/kg, preporučujem odmor', 'Dijagnoza: artritis. Doza 5 mg/kg. Preporučujem odmor.'));
        // but a dose the vet did NOT dictate is rejected even when a different dose was
        $this->assertNotSame([], $guard->violations('doza 5 mg/kg', 'Doza 10 mg/kg.'));
    }
}
