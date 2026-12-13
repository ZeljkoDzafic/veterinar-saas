<?php

namespace Tests\Feature\Portal;

use App\Models\Animal;
use App\Models\Organization;
use App\Models\Owner;
use Illuminate\Database\QueryException;
use Illuminate\Http\UploadedFile;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\UsesRlsRole;
use Tests\Support\OwnerPortalHttp;
use Tests\Support\PortFixtures;
use Tests\TestCase;

/**
 * TB-14 (ADR-0023): the owner edits his part of the pet profile (nickname, notes, contact preferences, photo) in his
 * own RLS context, with no write right on `animals`. Owner A / owner B isolation is proven both through HTTP and in
 * the database. Every request runs as the unprivileged application role.
 */
class OwnerPetProfileTest extends TestCase
{
    use OwnerPortalHttp;
    use PortFixtures;
    use UsesRlsRole;

    private const SECRET = 'GPS-LAT-43.8563-LON-18.4131';

    private Organization $org;

    private Organization $orgB;

    private Owner $ownerA;

    private Owner $ownerB;

    private Owner $ownerC;

    private Animal $petA;

    private Animal $petB;

    private Animal $petC;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        RateLimiter::clear('x');
        Storage::fake('local');

        $this->org = $this->makeOrg('Profil ambulanta');
        $this->orgB = $this->makeOrg('Druga ambulanta');
        $this->ownerA = $this->makeOwner($this->org, 'pa@example.test', 'Ana');
        $this->ownerB = $this->makeOwner($this->org, 'pb@example.test', 'Beba');
        $this->ownerC = $this->makeOwner($this->orgB, 'pc@example.test', 'Cana');
        $this->petA = $this->makeAnimal($this->org, $this->ownerA, 'Reks', '2020-01-01');
        $this->petA->forceFill(['microchip' => '977200000012345', 'notes' => 'klinička napomena'])->save();
        $this->petB = $this->makeAnimal($this->org, $this->ownerB, 'Maza');
        $this->petC = $this->makeAnimal($this->orgB, $this->ownerC, 'Luna');

        $this->actAsAppRole();
        $this->setDbContext(null);
    }

    private function jpegWithExif(int $w = 64, int $h = 48): UploadedFile
    {
        $img = imagecreatetruecolor($w, $h);
        imagefill($img, 0, 0, (int) imagecolorallocate($img, 200, 120, 40));
        ob_start();
        imagejpeg($img, null, 90);
        $jpeg = (string) ob_get_clean();
        $exif = "Exif\0\0".self::SECRET;
        $path = tempnam(sys_get_temp_dir(), 'pp').'.jpg';
        file_put_contents($path, substr($jpeg, 0, 2)."\xFF\xE1".pack('n', strlen($exif) + 2).$exif.substr($jpeg, 2));

        return new UploadedFile($path, 'moj-pas.jpg', 'image/jpeg', null, true);
    }

    /** @return array<string, mixed> */
    private function animalRow(Animal $a): array
    {
        return (array) $this->asOwner(fn () => DB::table('animals')->where('id', $a->id)->first());
    }

    #[Test]
    public function anOwnerSavesNicknameNotesAndPreferencesAndTheAnimalRecordStaysUntouched(): void
    {
        $h = $this->bearer($this->ownerA);
        $before = $this->animalRow($this->petA);

        $res = $this->putJson('/api/portal/animals/'.$this->petA->id.'/profile', [
            'display_name' => '  Rexi  ', 'owner_notes' => 'Boji se petardi', 'contact_preferences' => ['channel' => 'viber', 'reminders' => false],
        ], $h)->assertOk();
        $this->assertSame('Rexi', $res->json('data.display_name'));
        $this->assertSame(['channel' => 'viber', 'reminders' => false], $res->json('data.contact_preferences'));

        $this->assertSame($before, $this->animalRow($this->petA), 'animals row is not changed by the owner');
        $this->getJson('/api/portal/animals/'.$this->petA->id.'/profile', $h)->assertOk()->assertJsonPath('data.owner_notes', 'Boji se petardi');

        $list = $this->getJson('/api/portal/animals', $h)->assertOk()->json('data');
        $this->assertSame('Reks', $list[0]['name']);
        $this->assertSame('Rexi', $list[0]['display_name']);
        $this->getJson('/api/portal/animals/'.$this->petA->id, $h)->assertOk()->assertJsonPath('data.display_name', 'Rexi')->assertJsonPath('data.name', 'Reks');

        // a second save updates the same row, and clearing a field stores null
        $this->putJson('/api/portal/animals/'.$this->petA->id.'/profile', ['display_name' => ''], $h)->assertOk()->assertJsonPath('data.display_name', null);
        $this->assertSame(1, $this->asOwner(fn () => DB::table('animal_owner_profiles')->where('animal_id', $this->petA->id)->count()));
    }

    #[Test]
    public function practiceOwnedFieldsAreRefusedAndNothingIsWritten(): void
    {
        $h = $this->bearer($this->ownerA);
        $before = $this->animalRow($this->petA);

        foreach (['name' => 'Hakovan', 'microchip' => '111', 'species_id' => 9, 'breed_id' => 1, 'date_of_birth' => '2010-01-01', 'notes' => 'x', 'owner_id' => $this->ownerB->id, 'organization_id' => $this->orgB->id] as $field => $value) {
            $this->putJson('/api/portal/animals/'.$this->petA->id.'/profile', [$field => $value, 'display_name' => 'Rexi'], $h)->assertStatus(422)->assertJsonValidationErrors($field);
        }
        $this->putJson('/api/portal/animals/'.$this->petA->id.'/profile', ['contact_preferences' => ['channel' => 'pigeon']], $h)->assertStatus(422);
        $this->putJson('/api/portal/animals/'.$this->petA->id.'/profile', ['owner_notes' => str_repeat('x', 1001)], $h)->assertStatus(422);

        $this->assertSame($before, $this->animalRow($this->petA));
        $this->assertSame(0, $this->asOwner(fn () => DB::table('animal_owner_profiles')->count()));
    }

    #[Test]
    public function theChangeIsAuditedWithFieldNamesAndNeverTheContent(): void
    {
        $h = $this->bearer($this->ownerA);
        $this->putJson('/api/portal/animals/'.$this->petA->id.'/profile', ['owner_notes' => 'TAJNA-NAPOMENA', 'display_name' => 'Rexi'], $h)->assertOk();
        $this->putJson('/api/portal/animals/'.$this->petA->id.'/profile', ['owner_notes' => 'TAJNA-NAPOMENA'], $h)->assertOk(); // no change, no event

        $rows = $this->asOwner(fn () => DB::table('audit_logs')->where('event_type', 'portal.pet_owner_profile_updated')->get());
        $this->assertCount(1, $rows);
        $meta = json_decode($rows[0]->metadata, true);
        $this->assertSame($this->ownerA->id, $meta['owner_id']);
        $this->assertSame(['display_name', 'owner_notes'], $meta['fields']);
        $this->assertStringNotContainsString('TAJNA-NAPOMENA', json_encode($rows[0]));
    }

    #[Test]
    public function ownerBAndOwnerCCannotReadOrChangeOwnerAsPetThroughTheApi(): void
    {
        $this->putJson('/api/portal/animals/'.$this->petA->id.'/profile', ['display_name' => 'Rexi'], $this->bearer($this->ownerA))->assertOk();
        $this->post('/api/portal/animals/'.$this->petA->id.'/profile/photo', ['photo' => $this->jpegWithExif()], $this->bearer($this->ownerA))->assertOk();

        foreach ([$this->ownerB, $this->ownerC] as $intruder) {
            $h = $this->bearer($intruder);
            $this->getJson('/api/portal/animals/'.$this->petA->id.'/profile', $h)->assertNotFound();
            $this->putJson('/api/portal/animals/'.$this->petA->id.'/profile', ['display_name' => 'Hak'], $h)->assertNotFound();
            $this->get('/api/portal/animals/'.$this->petA->id.'/profile/photo', $h)->assertNotFound();
            $this->post('/api/portal/animals/'.$this->petA->id.'/profile/photo', ['photo' => $this->jpegWithExif()], $h)->assertNotFound();
            $this->deleteJson('/api/portal/animals/'.$this->petA->id.'/profile/photo', [], $h)->assertNotFound();
        }

        $row = $this->asOwner(fn () => DB::table('animal_owner_profiles')->where('animal_id', $this->petA->id)->first());
        $this->assertSame('Rexi', $row->display_name);
        $this->assertNotNull($row->photo_path);
        // owner B's own pet has no trace of A's profile
        $this->getJson('/api/portal/animals/'.$this->petB->id.'/profile', $this->bearer($this->ownerB))->assertOk()->assertJsonPath('data.display_name', null);
    }

    #[Test]
    public function theDatabaseItselfRefusesAnOwnerContextThatWritesForAnotherOwnerOrTouchesAnimals(): void
    {
        $this->asOwner(fn () => DB::table('animal_owner_profiles')->insert([
            'organization_id' => $this->org->id, 'owner_id' => $this->ownerA->id, 'animal_id' => $this->petA->id, 'display_name' => 'Rexi', 'created_at' => now(), 'updated_at' => now(),
        ]));

        DB::statement("select set_config('app.current_owner_id', ?, false)", [(string) $this->ownerB->id]);
        // owner B sees no profile of A and an UPDATE reaches zero rows
        $this->assertSame(0, DB::table('animal_owner_profiles')->count());
        $this->assertSame(0, DB::table('animal_owner_profiles')->where('animal_id', $this->petA->id)->update(['display_name' => 'Hak']));
        // insert for a foreign animal (other owner, other practice) is refused by WITH CHECK
        foreach ([[$this->org->id, $this->petA->id], [$this->orgB->id, $this->petC->id]] as [$org, $animal]) {
            try {
                DB::transaction(fn () => DB::table('animal_owner_profiles')->insert(['organization_id' => $org, 'owner_id' => $this->ownerB->id, 'animal_id' => $animal, 'created_at' => now(), 'updated_at' => now()]));
                $this->fail('insert for a foreign animal must be refused');
            } catch (QueryException $e) {
                $this->assertStringContainsString('row-level security', $e->getMessage());
            }
        }
        // there is no owner write right on animals at all, not even for his own pet
        $this->assertSame(0, DB::table('animals')->where('id', $this->petB->id)->update(['name' => 'Hakovan']));
        $this->assertSame(0, DB::table('animal_owner_profiles')->where('animal_id', $this->petA->id)->delete());

        // the owner of the pet keeps the access
        DB::statement("select set_config('app.current_owner_id', ?, false)", [(string) $this->ownerA->id]);
        $this->assertSame(1, DB::table('animal_owner_profiles')->count());
        $this->assertSame(1, DB::table('animal_owner_profiles')->where('animal_id', $this->petA->id)->update(['display_name' => 'Rexi 2', 'owner_id' => $this->ownerA->id]));
        $this->assertSame(0, DB::table('animals')->where('id', $this->petA->id)->update(['name' => 'Hakovan']));
        $this->assertSame('Reks', $this->animalRow($this->petA)['name']);
    }

    #[Test]
    public function thePhotoIsReEncodedWithoutMetadataServedOnlyToTheOwnerAndRemovable(): void
    {
        $this->withoutMiddleware(ThrottleRequests::class);
        $h = $this->bearer($this->ownerA);
        $file = $this->jpegWithExif();
        $this->assertStringContainsString(self::SECRET, (string) file_get_contents($file->getRealPath()));

        $this->post('/api/portal/animals/'.$this->petA->id.'/profile/photo', ['photo' => $file], $h)->assertOk()->assertJsonPath('data.has_photo', true);
        $row = $this->asOwner(fn () => DB::table('animal_owner_profiles')->where('animal_id', $this->petA->id)->first());
        $stored = Storage::disk('local')->get($row->photo_path);
        $this->assertStringNotContainsString(self::SECRET, $stored);
        $this->assertSame(IMAGETYPE_JPEG, getimagesizefromstring($stored)[2]);

        $served = $this->get('/api/portal/animals/'.$this->petA->id.'/profile/photo', $h)->assertOk()->assertHeader('Content-Type', 'image/jpeg')->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertSame($stored, $served->getContent());
        $this->getJson('/api/portal/animals', $h)->assertJsonPath('data.0.has_photo', true);

        // bad content and oversize are refused
        $this->post('/api/portal/animals/'.$this->petA->id.'/profile/photo', ['photo' => UploadedFile::fake()->createWithContent('x.jpg', '<?php echo 1;')], $h)->assertStatus(422)->assertJsonPath('message', __('owner_pet.photo.type'));
        config(['portal.pet_photo.max_bytes' => 1000]);
        $this->post('/api/portal/animals/'.$this->petA->id.'/profile/photo', ['photo' => $this->jpegWithExif(400, 400)], $h)->assertStatus(422);

        $this->deleteJson('/api/portal/animals/'.$this->petA->id.'/profile/photo', [], $h)->assertOk()->assertJsonPath('data.has_photo', false);
        Storage::disk('local')->assertMissing($row->photo_path);
        $this->get('/api/portal/animals/'.$this->petA->id.'/profile/photo', $h)->assertNotFound();
        $this->assertContains('portal.pet_photo_removed', $this->asOwner(fn () => DB::table('audit_logs')->pluck('event_type')->all()));
    }

    #[Test]
    public function anAnonymousCallerIsRefused(): void
    {
        $this->putJson('/api/portal/animals/'.$this->petA->id.'/profile', ['display_name' => 'x'])->assertUnauthorized();
        $this->getJson('/api/portal/animals/'.$this->petA->id.'/profile/photo')->assertUnauthorized();
    }
}
