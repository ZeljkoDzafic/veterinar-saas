<?php

namespace App\Domain\Directory;

use Illuminate\Support\Str;

/**
 * Orijentacioni centri gradova (javni geografski podatak, ne podatak o korisniku). Služe za
 * "najbliži grad" u pregledniku: položaj posjetioca se računa SAMO u JavaScriptu i nikad ne
 * napušta uređaj (AGENTS.md pravilo 6). Bez vanjskog provajdera mapa.
 */
class DirectoryCities
{
    /** @var array<string, array{0: float, 1: float}> */
    public const CENTERS = [
        'Sarajevo' => [43.8563, 18.4131], 'Istočno Sarajevo' => [43.8160, 18.3590], 'Banja Luka' => [44.7722, 17.1910],
        'Tuzla' => [44.5384, 18.6671], 'Zenica' => [44.2034, 17.9077], 'Mostar' => [43.3438, 17.8078],
        'Bihać' => [44.8169, 15.8708], 'Brčko' => [44.8727, 18.8106], 'Bijeljina' => [44.7569, 19.2150],
        'Doboj' => [44.7349, 18.0840], 'Trebinje' => [42.7117, 18.3436], 'Travnik' => [44.2264, 17.6658],
        'Livno' => [43.8270, 17.0080], 'Teslić' => [44.6070, 17.8590], 'Visoko' => [43.9890, 18.1780],
        'Gradiška' => [45.1450, 17.2550], 'Široki Brijeg' => [43.3830, 17.5950], 'Breza' => [44.0170, 18.2640],
        'Ilijaš' => [43.9500, 18.2720], 'Vogošća' => [43.9020, 18.3400], 'Hadžići' => [43.8250, 18.2000],
        'Ključ' => [44.5330, 16.7750], 'Mrkonjić Grad' => [44.4150, 17.0870], 'Lopare' => [44.6380, 18.8450],
        'Bosanska Krupa' => [44.8830, 16.1510],
    ];

    public static function slug(string $city): string
    {
        return Str::slug($city);
    }

    /** @return array{0: float, 1: float}|null */
    public static function center(string $city): ?array
    {
        return self::CENTERS[$city] ?? null;
    }
}
