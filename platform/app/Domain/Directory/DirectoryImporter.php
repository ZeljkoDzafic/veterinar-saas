<?php

namespace App\Domain\Directory;

use App\Models\DirectoryProfile;
use Illuminate\Support\Str;

/**
 * Uvoz seed CSV-a (javni poslovni podaci ustanova) kao "nepreuzetih" profila. Idempotentan:
 * ponovni uvoz ne dira već preuzete, skrivene ni uklonjene profile (odluka ustanove ima prednost).
 */
class DirectoryImporter
{
    /** @return array{created: int, updated: int, skipped: int, incomplete: int} */
    public function import(string $path): array
    {
        $handle = fopen($path, 'r');
        if ($handle === false) {
            throw new \RuntimeException('CSV nije moguće otvoriti.');
        }
        $header = fgetcsv($handle);
        $stats = ['created' => 0, 'updated' => 0, 'skipped' => 0, 'incomplete' => 0];
        $seen = [];

        while (($row = fgetcsv($handle)) !== false) {
            if ($row === [null] || count($row) !== count($header)) {
                continue;
            }
            $r = array_combine($header, $row);
            $name = trim($r['name']);
            $city = trim($r['city']);
            $slug = Str::slug($name.' '.$city);
            if ($name === '' || $city === '' || isset($seen[$slug])) {
                $stats['skipped']++;

                continue;
            }
            $seen[$slug] = true;

            $species = array_filter(explode('|', (string) $r['species']), static fn (mixed $v): bool => (bool) $v);
            $attrs = [
                'name' => $name,
                'kind' => in_array($r['kind'], DirectoryProfile::KINDS, true) ? $r['kind'] : 'clinic',
                'country_code' => 'BA',
                'entity' => $r['entity'] ?: null,
                'canton' => $r['canton'] ?: null,
                'city' => $city,
                'city_slug' => DirectoryCities::slug($city),
                'address' => $r['address'] ?: null,
                'phone' => $r['phone'] ?: null,
                'email' => $r['email'] ?: null,
                'website' => $r['website'] ?: null,
                'working_hours' => $r['hours'] ?: null,
                'serves_pets' => in_array('pets', $species, true),
                'serves_livestock' => in_array('livestock', $species, true),
                'has_emergency' => $r['emergency'] === '1',
            ];

            $existing = DirectoryProfile::where('slug', $slug)->first();
            if ($existing === null) {
                $profile = DirectoryProfile::create($attrs + ['slug' => $slug, 'status' => 'active']);
                $stats['created']++;
            } elseif ($existing->status === 'active') {
                $existing->update($attrs);
                $profile = $existing;
                $stats['updated']++;
            } else {
                $stats['skipped']++;

                continue;
            }
            if (! $profile->isComplete()) {
                $stats['incomplete']++;
            }
        }
        fclose($handle);

        return $stats;
    }
}
