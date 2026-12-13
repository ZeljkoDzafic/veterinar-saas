<?php

namespace Tests\Feature\Portal;

use App\Models\Animal;
use App\Models\Organization;
use App\Models\Owner;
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

/** TB-13: lost pet photo. Re-encoded (no EXIF/GPS), limited, private until the report is public, gone when it closes. */
class LostPetPhotoTest extends TestCase
{
    use OwnerPortalHttp;
    use PortFixtures;
    use UsesRlsRole;

    private const SECRET = 'GPS-LAT-43.8563-LON-18.4131-CAMERA-X1';

    private Organization $org;

    private Owner $owner;

    private Owner $other;

    private Animal $pet;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        RateLimiter::clear('x');
        Storage::fake('local');
        config(['portal.lost_pets.photos_enabled' => true]);

        $this->org = $this->makeOrg('Foto ambulanta');
        $this->org->forceFill(['phone' => '+38733111222', 'city' => 'Sarajevo'])->save();
        $this->owner = $this->makeOwner($this->org, 'foto@example.test', 'Foto');
        $this->other = $this->makeOwner($this->org, 'foto2@example.test', 'Drugi');
        $this->pet = $this->makeAnimal($this->org, $this->owner, 'Reks');

        $this->actAsAppRole();
        $this->setDbContext(null);
    }

    /** A real JPEG with an EXIF segment that carries a recognisable "GPS" marker. */
    private function jpegWithExif(int $w = 64, int $h = 48): UploadedFile
    {
        $img = imagecreatetruecolor($w, $h);
        imagefill($img, 0, 0, (int) imagecolorallocate($img, 200, 120, 40));
        ob_start();
        imagejpeg($img, null, 90);
        $jpeg = (string) ob_get_clean();
        $exif = "Exif\0\0".self::SECRET;
        $app1 = "\xFF\xE1".pack('n', strlen($exif) + 2).$exif;
        $path = tempnam(sys_get_temp_dir(), 'lp').'.jpg';
        file_put_contents($path, substr($jpeg, 0, 2).$app1.substr($jpeg, 2));

        return new UploadedFile($path, 'moj-pas.jpg', 'image/jpeg', null, true);
    }

    private function report(array $h): int
    {
        return (int) $this->postJson('/api/portal/lost-pets', ['animal_id' => $this->pet->id, 'last_seen_area' => 'Grbavica'], $h)->assertCreated()->json('data.id');
    }

    #[Test]
    public function thePhotoIsReEncodedWithoutMetadataAndServedOnlyForTheActiveReport(): void
    {
        $h = $this->bearer($this->owner);
        $id = $this->report($h);
        $file = $this->jpegWithExif();
        $this->assertStringContainsString(self::SECRET, (string) file_get_contents($file->getRealPath()), 'the fixture really carries the marker');

        $res = $this->post('/api/portal/lost-pets/'.$id.'/photo', ['photo' => $file], $h)->assertOk();
        $this->assertTrue($res->json('data.has_photo'));

        $row = $this->asOwner(fn () => DB::table('lost_pet_reports')->where('id', $id)->first());
        $stored = Storage::disk('local')->get($row->photo_path);
        $this->assertStringNotContainsString(self::SECRET, $stored);
        $this->assertStringNotContainsString('Exif', $stored);
        $this->assertSame(IMAGETYPE_JPEG, getimagesizefromstring($stored)[2]);

        $public = $this->getJson('/api/public/lost-pets/'.$row->public_id)->assertOk()->json('data');
        $this->assertSame(url('/api/public/lost-pets/'.$row->public_id.'/photo'), $public['photo_url']);
        $served = $this->get('/api/public/lost-pets/'.$row->public_id.'/photo')->assertOk()->assertHeader('Content-Type', 'image/jpeg')->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertSame($stored, $served->getContent());
        $this->assertStringNotContainsString('storage', json_encode($public));

        // closing the report removes the photo and the public URL answers a plain 404
        $this->postJson('/api/portal/lost-pets/'.$id.'/resolve', ['status' => 'found'], $h)->assertOk();
        Storage::disk('local')->assertMissing($row->photo_path);
        $this->get('/api/public/lost-pets/'.$row->public_id.'/photo')->assertNotFound();
    }

    #[Test]
    public function aLargeImageIsDownscaledAndOnlyJpegOrPngBytesAreAccepted(): void
    {
        $this->withoutMiddleware(ThrottleRequests::class); // six uploads in a row
        $h = $this->bearer($this->owner);
        $id = $this->report($h);

        $this->post('/api/portal/lost-pets/'.$id.'/photo', ['photo' => $this->jpegWithExif(1500, 1000)], $h)->assertOk();
        $row = $this->asOwner(fn () => DB::table('lost_pet_reports')->where('id', $id)->first());
        [$w, $hgt] = getimagesizefromstring(Storage::disk('local')->get($row->photo_path));
        $this->assertSame(1280, max($w, $hgt));

        // a text file renamed to .jpg, and an SVG, are refused on content
        $fake = UploadedFile::fake()->createWithContent('x.jpg', '<?php echo 1;');
        $this->post('/api/portal/lost-pets/'.$id.'/photo', ['photo' => $fake], $h)->assertStatus(422)->assertJsonPath('message', __('lost_pets.photo.type'));
        $svg = UploadedFile::fake()->createWithContent('x.png', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>');
        $this->post('/api/portal/lost-pets/'.$id.'/photo', ['photo' => $svg], $h)->assertStatus(422);
        // over the size limit
        config(['portal.lost_pets.photo_max_bytes' => 1000]);
        $this->post('/api/portal/lost-pets/'.$id.'/photo', ['photo' => $this->jpegWithExif(400, 400)], $h)->assertStatus(422);
        // over the pixel limit
        config(['portal.lost_pets.photo_max_bytes' => 4 * 1024 * 1024, 'portal.lost_pets.photo_max_pixels' => 1000]);
        $this->post('/api/portal/lost-pets/'.$id.'/photo', ['photo' => $this->jpegWithExif(100, 100)], $h)->assertStatus(422)->assertJsonPath('message', __('lost_pets.photo.too_large'));
    }

    #[Test]
    public function onlyTheOwnerOfTheReportCanSetOrRemoveItAndTheFlagOffMakesEverythingA404(): void
    {
        $h = $this->bearer($this->owner);
        $id = $this->report($h);
        $this->post('/api/portal/lost-pets/'.$id.'/photo', ['photo' => $this->jpegWithExif()], $this->bearer($this->other))->assertNotFound();
        $this->deleteJson('/api/portal/lost-pets/'.$id.'/photo', [], $this->bearer($this->other))->assertNotFound();

        $this->post('/api/portal/lost-pets/'.$id.'/photo', ['photo' => $this->jpegWithExif()], $h)->assertOk();
        $this->deleteJson('/api/portal/lost-pets/'.$id.'/photo', [], $h)->assertOk()->assertJsonPath('data.has_photo', false);
        $this->assertCount(0, Storage::disk('local')->allFiles('lost-pets'));

        $this->post('/api/portal/lost-pets/'.$id.'/photo', ['photo' => $this->jpegWithExif()], $h)->assertOk();
        $public = $this->asOwner(fn () => DB::table('lost_pet_reports')->where('id', $id)->value('public_id'));
        config(['portal.lost_pets.photos_enabled' => false]);
        $this->post('/api/portal/lost-pets/'.$id.'/photo', ['photo' => $this->jpegWithExif()], $h)->assertNotFound();
        $this->get('/api/public/lost-pets/'.$public.'/photo')->assertNotFound();
        $this->assertNull($this->getJson('/api/public/lost-pets/'.$public)->json('data.photo_url'));
    }

    #[Test]
    public function thePurgeCommandRemovesPhotosOfClosedAndExpiredReportsOnly(): void
    {
        $h = $this->bearer($this->owner);
        $id = $this->report($h);
        $this->post('/api/portal/lost-pets/'.$id.'/photo', ['photo' => $this->jpegWithExif()], $h)->assertOk();
        $this->artisan('lost-pets:purge-photos')->assertSuccessful();
        $this->assertCount(1, Storage::disk('local')->allFiles('lost-pets'), 'active and fresh: kept');

        $this->asOwner(fn () => DB::table('lost_pet_reports')->where('id', $id)->update(['created_at' => now()->subDays(90)]));
        $this->artisan('lost-pets:purge-photos')->assertSuccessful();
        $this->assertCount(0, Storage::disk('local')->allFiles('lost-pets'), 'expired: removed');
        $this->assertNull($this->asOwner(fn () => DB::table('lost_pet_reports')->where('id', $id)->value('photo_path')));
    }
}
