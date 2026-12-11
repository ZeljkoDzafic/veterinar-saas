<?php

namespace Tests\Unit\Ai;

use App\Domain\Clinical\Ai\OutputGuard;
use App\Support\Privacy\PiiRedactor;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class OutputGuardAndRedactorTest extends TestCase
{
    /** @return array<string, array{string, string, bool}> input, output, expected clean */
    public static function guardCases(): array
    {
        return [
            'plain tidy' => ['pas šepa 2 dana', 'Pas šepa 2 dana.', true],
            'copied decimal comma vs point' => ['temp 39,5', 'Temperatura 39.5.', true],
            'invented number' => ['pas šepa', 'Pas šepa 3 dana.', false],
            'invented dose' => ['dat ćemo lijek', 'Dati lijek 10 mg.', false],
            'added diagnosis' => ['pas šepa', 'Pas šepa, dijagnoza artritis.', false],
            'diagnosis said by vet' => ['dijagnoza artritis', 'Dijagnoza: artritis.', true],
            'added recommendation' => ['pas šepa', 'Preporučuje se odmor.', false],
            'english therapy' => ['dog limping', 'Treatment: rest.', false],
            'unclear marker is fine' => ['pas šepa', 'Pas šepa [nejasno].', true],
        ];
    }

    #[Test]
    #[DataProvider('guardCases')]
    public function theGuardAllowsOnlyWhatTheVetSaid(string $input, string $output, bool $clean): void
    {
        $this->assertSame($clean, (new OutputGuard)->violations($input, $output) === []);
    }

    #[Test]
    public function theRedactorStripsIdentifiersButKeepsClinicallyUsefulNumbers(): void
    {
        $r = (new PiiRedactor)->redact('Kontakt a.b@example.test, tel +387 61 123 456, JMBG 0101990170001, čip 977200000012345. Težina 12 kg, doza 2,5 ml, 12.03.2026. Marko Marković.', ['Marko Marković']);

        foreach (['a.b@example.test', '123 456', '0101990170001', '977200000012345', 'Marko', 'Marković'] as $gone) {
            $this->assertStringNotContainsString($gone, $r['text']);
        }
        foreach (['12 kg', '2,5 ml', '12.03.2026'] as $kept) {
            $this->assertStringContainsString($kept, $r['text']);
        }
        $this->assertGreaterThanOrEqual(6, $r['redactions']);
    }
}
