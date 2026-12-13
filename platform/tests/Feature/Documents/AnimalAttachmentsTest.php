<?php

namespace Tests\Feature\Documents;

use App\Domain\Documents\AnimalAttachmentService;
use App\Filament\Practice\Resources\AnimalResource\Pages\ViewAnimal;
use App\Filament\Practice\Resources\AnimalResource\RelationManagers\ViewAttachments;
use App\Filament\Practice\Resources\LabSampleResource\Pages\ListLabSamples;
use App\Models\Document;
use App\Models\LabSample;
use App\Models\Organization;
use Filament\Actions\CreateAction;
use Filament\Actions\Testing\TestAction;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\TenderFixtures;
use Tests\TestCase;

/** Attachments on the animal chart: content-based type, private disk, derived metadata, audit, practice isolation. */
class AnimalAttachmentsTest extends TestCase
{
    use TenderFixtures;

    private Organization $org;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('documents');
        $this->org = $this->makeOrg('Prilozi');
        $this->actAsMember($this->memberOf($this->org, 'vet'), $this->org);
    }

    private function pdf(string $name = 'nalaz.pdf'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF\n");
    }

    #[Test]
    public function aPdfIsStoredPrivatelyWithMetadataDerivedFromTheContentAndAudited(): void
    {
        $owner = $this->makeOwner($this->org, 'p@example.test');
        $animal = $this->makeAnimal($this->org, $owner, 'Reks');

        $doc = app(AnimalAttachmentService::class)->attach($animal, $this->pdf('moj nalaz ../../x.pdf'), 'lab_result', 'owner', auth()->id());

        $this->assertSame('application/pdf', $doc->mime_type);
        $this->assertSame($animal->id, $doc->animal_id);
        $this->assertSame($owner->id, $doc->owner_id);
        $this->assertSame('owner', $doc->visibility);
        $this->assertSame('ready', $doc->status);
        $this->assertStringEndsWith('.pdf', $doc->filename);
        $this->assertStringNotContainsString('/', $doc->original_filename);
        $this->assertSame(hash('sha256', (string) Storage::disk('documents')->get($doc->storage_path)), $doc->checksum);
        $this->assertStringStartsWith('animals/'.$this->org->id.'/'.$animal->id.'/', $doc->storage_path);
        $this->assertSame(1, DB::table('audit_logs')->where('event_type', 'document.attached')->count());
    }

    #[Test]
    public function theTypeComesFromTheContentSoScriptsSvgAndRenamedFilesAreRefused(): void
    {
        $animal = $this->makeAnimal($this->org, $this->makeOwner($this->org, 'p2@example.test'), 'Maza');
        $service = app(AnimalAttachmentService::class);

        foreach ([
            ['x.pdf', '<?php echo 1;'],
            ['x.png', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>'],
            ['x.pdf', '<html><script>alert(1)</script></html>'],
            ['x.jpg', ''],
        ] as [$name, $content]) {
            try {
                $service->attach($animal, UploadedFile::fake()->createWithContent($name, $content), 'report');
                $this->fail("{$name} with that content must be refused");
            } catch (\InvalidArgumentException $e) {
                $this->assertContains($e->getMessage(), ['type', 'empty']);
            }
        }
        $this->assertSame(0, Document::query()->count());
        $this->assertCount(0, Storage::disk('documents')->allFiles());

        $this->expectExceptionMessage('visibility');
        $service->attach($animal, $this->pdf(), 'report', 'public');
    }

    #[Test]
    public function aTooLargeFileAndAnUnknownKindAreRefused(): void
    {
        $animal = $this->makeAnimal($this->org, $this->makeOwner($this->org, 'p3@example.test'), 'Maza');
        $path = tempnam(sys_get_temp_dir(), 'big');
        $handle = fopen($path, 'wb');
        ftruncate($handle, AnimalAttachmentService::MAX_BYTES + 1024); // sparse file: the size check comes first, so no 10 MB string in memory
        fclose($handle);
        $big = new UploadedFile($path, 'velika.pdf', 'application/pdf', null, true);
        try {
            app(AnimalAttachmentService::class)->attach($animal, $big, 'report');
            $this->fail('too large');
        } catch (\InvalidArgumentException $e) {
            $this->assertSame('size', $e->getMessage());
        }
        $this->expectExceptionMessage('kind');
        app(AnimalAttachmentService::class)->attach($animal, $this->pdf(), 'malware');
    }

    #[Test]
    public function theAnimalChartListsOnlyThisAnimalsAttachmentsAndCanAddOneAndDownloadsWithAnAudit(): void
    {
        $owner = $this->makeOwner($this->org, 'p4@example.test');
        $animal = $this->makeAnimal($this->org, $owner, 'Reks');
        $other = $this->makeAnimal($this->org, $owner, 'Maza');
        $service = app(AnimalAttachmentService::class);
        $mine = $service->attach($animal, $this->pdf('moj.pdf'), 'report');
        $theirs = $service->attach($other, $this->pdf('tudj.pdf'), 'report');
        $foreignOrg = $this->makeOrg('Tudja ambulanta');
        $foreign = $this->asForeign($foreignOrg);

        $component = Livewire::test(ViewAttachments::class, ['ownerRecord' => $animal, 'pageClass' => ViewAnimal::class])
            ->assertCanSeeTableRecords([$mine])
            ->assertCanNotSeeTableRecords([$theirs, $foreign]);

        $component->callAction(TestAction::make(CreateAction::class)->table(), ['type' => 'image', 'visibility' => 'private', 'file' => UploadedFile::fake()->image('foto.png', 40, 30)])->assertHasNoActionErrors();
        $this->assertSame(2, Document::query()->where('animal_id', $animal->id)->count());
        $this->assertSame('image/png', Document::query()->where('animal_id', $animal->id)->where('type', 'image')->value('mime_type'));

        $component->callAction(TestAction::make('download')->table($mine))->assertFileDownloaded('moj.pdf');
        $this->assertSame(1, DB::table('audit_logs')->where('event_type', 'document.downloaded_by_staff')->count());
    }

    #[Test]
    public function aLabSamplePdfIsUploadedFromTheSampleStaysPrivateUntilReleaseThenTheOwnerCanSeeIt(): void
    {
        $owner = $this->makeOwner($this->org, 'lab@example.test');
        $animal = $this->makeAnimal($this->org, $owner, 'Reks');
        $sample = LabSample::forceCreate(['organization_id' => $this->org->id, 'owner_id' => $owner->id, 'animal_id' => $animal->id, 'sample_code' => 'S-1', 'sample_type' => 'krv', 'collected_at' => now(), 'status' => 'completed']);

        Livewire::test(ListLabSamples::class)
            ->callAction(TestAction::make('attachPdf')->table($sample), ['file' => $this->pdf('nalaz.pdf')])
            ->assertNotified(__('owner_portal.filament.attach_pdf_done'));

        $sample->refresh();
        $doc = Document::query()->findOrFail($sample->result_document_id);
        $this->assertSame('lab_result', $doc->type);
        $this->assertSame('private', $doc->visibility, 'not released: staff only');
        $this->assertSame($animal->id, $doc->animal_id);
        $this->assertSame($owner->id, $doc->owner_id);

        $sample->forceFill(['released_to_owner' => true])->save();
        $this->assertSame('owner', $doc->refresh()->visibility, 'released: the owner policy can now show it');

        // a non-PDF is refused by the form already and changes nothing (the service re-checks the content too: see the type test above)
        Livewire::test(ListLabSamples::class)
            ->callAction(TestAction::make('attachPdf')->table($sample), ['file' => UploadedFile::fake()->image('slika.png')])
            ->assertHasActionErrors(['file']);
        $this->assertSame($doc->id, $sample->refresh()->result_document_id);
    }

    private function asForeign(Organization $org): Document
    {
        $owner = $this->makeOwner($org, 'f@example.test');
        $animal = $this->makeAnimal($org, $owner, 'Tudji');

        return Document::forceCreate([
            'organization_id' => $org->id, 'type' => 'report', 'owner_id' => $owner->id, 'animal_id' => $animal->id, 'filename' => 'x.pdf', 'original_filename' => 'x.pdf',
            'mime_type' => 'application/pdf', 'file_size' => 10, 'storage_disk' => 'documents', 'storage_path' => 'x/x.pdf', 'checksum' => 'abc', 'status' => 'ready',
        ]);
    }
}
