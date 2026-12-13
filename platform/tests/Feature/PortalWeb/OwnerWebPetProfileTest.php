<?php

namespace Tests\Feature\PortalWeb;

use App\Jobs\DeliverPortalOtp;
use App\Models\Animal;
use App\Models\Owner;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\DeterministicThrottle;
use Tests\Concerns\UsesRlsRole;
use Tests\Support\PortFixtures;
use Tests\TestCase;

/** TB-14 on /moj-portal: the owner edits his part of the pet profile; owner A / owner B isolation through the web. */
class OwnerWebPetProfileTest extends TestCase
{
    use DeterministicThrottle;
    use PortFixtures;
    use UsesRlsRole;

    private Owner $ownerA;

    private Owner $ownerA2;

    private Animal $petA;

    private Animal $petA2;

    protected function setUp(): void
    {
        parent::setUp();
        $this->isolateThrottleAndClock();
        Storage::fake('local');

        $org = $this->makeOrg('Web profil');
        $this->ownerA = $this->makeOwner($org, 'wa@example.test', 'Ana');
        $this->ownerA2 = $this->makeOwner($org, 'wa2@example.test', 'Ante');
        $this->ownerA->update(['phone' => '+38761444111']);
        $this->ownerA2->update(['phone' => '+38761444222']);
        $this->petA = $this->makeAnimal($org, $this->ownerA, 'Reks');
        $this->petA2 = $this->makeAnimal($org, $this->ownerA2, 'Tudjaksa');

        $this->actAsAppRole();
        $this->setDbContext(null);
    }

    private function login(string $phone): void
    {
        $this->clearPortalThrottle($phone);
        Queue::fake();
        $this->post('/moj-portal/prijava', ['phone' => $phone])->assertRedirect('/moj-portal/prijava/kod');
        $code = null;
        Queue::assertPushed(DeliverPortalOtp::class, function (DeliverPortalOtp $job) use (&$code) {
            $code = $job->code;

            return true;
        });
        $this->post('/moj-portal/prijava/kod', ['code' => $code])->assertRedirect();
    }

    #[Test]
    public function theOwnerSavesNicknameNotesAndPreferencesAndSeesThemOnThePetPage(): void
    {
        $this->login('+38761444111');
        $this->get('/moj-portal/ljubimci/'.$this->petA->id)->assertOk()->assertSee(__('owner_pet.title'));

        $this->post('/moj-portal/ljubimci/'.$this->petA->id.'/profil', ['display_name' => 'Rexi', 'owner_notes' => 'Voli plazu', 'channel' => 'sms', 'reminders' => '1'])
            ->assertRedirect('/moj-portal/ljubimci/'.$this->petA->id);
        $this->get('/moj-portal/ljubimci/'.$this->petA->id)->assertOk()->assertSee('Rexi')->assertSee('Voli plazu');
        $row = $this->asOwner(fn () => DB::table('animal_owner_profiles')->where('animal_id', $this->petA->id)->first());
        $this->assertSame(['channel' => 'sms', 'reminders' => true], json_decode($row->contact_preferences, true));
        $this->assertSame('Reks', $this->asOwner(fn () => DB::table('animals')->where('id', $this->petA->id)->value('name')));

        $this->post('/moj-portal/ljubimci/'.$this->petA->id.'/profil', ['display_name' => 'x', 'channel' => 'pigeon'])->assertSessionHasErrors('channel');
    }

    #[Test]
    public function thePhotoCanBeUploadedShownAndRemovedAndAnotherOwnerGetsA404EverywhereIncludingTheImage(): void
    {
        $this->login('+38761444111');
        $img = imagecreatetruecolor(40, 30);
        $path = tempnam(sys_get_temp_dir(), 'wp').'.png';
        imagepng($img, $path);
        $this->post('/moj-portal/ljubimci/'.$this->petA->id.'/fotografija', ['photo' => new UploadedFile($path, 'p.png', 'image/png', null, true)])->assertRedirect('/moj-portal/ljubimci/'.$this->petA->id);
        $this->get('/moj-portal/ljubimci/'.$this->petA->id.'/fotografija')->assertOk()->assertHeader('Content-Type', 'image/jpeg');
        $this->post('/moj-portal/ljubimci/'.$this->petA->id.'/fotografija', [])->assertSessionHasErrors('action'); // no file, no remove flag: nothing happens
        $this->get('/moj-portal/ljubimci/'.$this->petA->id.'/fotografija')->assertOk();

        $this->post('/moj-portal/ljubimci/'.$this->petA2->id.'/profil', ['display_name' => 'Hak', 'channel' => 'any'])->assertNotFound();
        $this->post('/moj-portal/ljubimci/'.$this->petA2->id.'/fotografija', ['remove' => '1'])->assertNotFound();
        $this->get('/moj-portal/ljubimci/'.$this->petA2->id.'/fotografija')->assertNotFound();

        $this->post('/moj-portal/ljubimci/'.$this->petA->id.'/fotografija', ['remove' => '1'])->assertRedirect('/moj-portal/ljubimci/'.$this->petA->id);
        $this->get('/moj-portal/ljubimci/'.$this->petA->id.'/fotografija')->assertNotFound();
        $this->assertSame(0, $this->asOwner(fn () => DB::table('animal_owner_profiles')->where('animal_id', $this->petA2->id)->count()));
    }
}
