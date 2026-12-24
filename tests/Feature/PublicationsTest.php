<?php

namespace Tests\Feature;

use App\Models\Publication;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PublicationsTest extends TestCase
{
    use RefreshDatabase;

    private User $superAdmin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Storage::fake('local');
        $this->superAdmin = User::where('email', 'superadmin@zamsmart.co.zm')->firstOrFail();
    }

    private function newsPayload(array $overrides = []): array
    {
        return array_merge([
            'type' => 'news', 'category' => 'tax', 'title' => '2027 PAYE bands: what changes for employers',
            'summary' => 'A new 39.5% band applies above K37,000 a month from January 2027.',
            'body' => "## The change\n\nIncome above **K37,000** is taxed at 39.5%.\n\n- Update payroll\n- Tell staff",
            'status' => 'publish',
        ], $overrides);
    }

    public function test_super_admin_publishes_news_that_appears_on_the_public_page(): void
    {
        $this->actingAs($this->superAdmin)->get(route('platform.publications.index'))->assertOk()->assertSee('No publications yet');
        $this->get(route('platform.publications.create'))->assertOk();

        $this->post(route('platform.publications.store'), $this->newsPayload())->assertRedirect();
        $publication = Publication::firstOrFail();
        $this->assertSame('2027-paye-bands-what-changes-for-employers', $publication->slug);
        $this->assertTrue($publication->isPublished());
        $this->assertSame($this->superAdmin->id, $publication->created_by);

        $this->post(route('logout'));
        $this->get(route('publications.index'))->assertOk()->assertSee('2027 PAYE bands: what changes for employers');
        $this->get(route('publications.show', $publication))->assertOk()
            ->assertSee('<h2>The change</h2>', false)
            ->assertSee('<strong>K37,000</strong>', false)
            ->assertSee('A new 39.5% band applies');

        // Same title again gets its own address.
        $this->actingAs($this->superAdmin)->post(route('platform.publications.store'), $this->newsPayload());
        $this->assertTrue(Publication::where('slug', '2027-paye-bands-what-changes-for-employers-2')->exists());
    }

    public function test_documents_need_a_file_and_can_be_downloaded_when_published(): void
    {
        $this->actingAs($this->superAdmin)->post(route('platform.publications.store'), [
            'type' => 'document', 'category' => 'napsa', 'title' => 'NAPSA contribution guide', 'status' => 'publish',
        ])->assertSessionHasErrors('file');

        $this->post(route('platform.publications.store'), [
            'type' => 'document', 'category' => 'napsa', 'title' => 'NAPSA contribution guide', 'status' => 'publish',
            'file' => UploadedFile::fake()->create('napsa-guide.pdf', 300, 'application/pdf'),
        ])->assertRedirect();

        $doc = Publication::firstOrFail();
        Storage::disk('local')->assertExists($doc->file_path);
        $this->assertSame('PDF', $doc->fileExtension());

        $this->post(route('logout'));
        $this->get(route('publications.index', ['type' => 'document']))->assertOk()->assertSee('NAPSA contribution guide')->assertSee('Download');
        $this->get(route('publications.download', $doc))->assertOk()->assertDownload('napsa-guide.pdf');
        $this->assertSame(1, $doc->fresh()->download_count);

        $this->post(route('platform.publications.store'), [])->assertRedirect(route('login'));
    }

    public function test_drafts_and_scheduled_items_are_hidden_from_the_public(): void
    {
        $this->actingAs($this->superAdmin);
        $this->post(route('platform.publications.store'), $this->newsPayload(['title' => 'Draft post', 'status' => 'draft']));
        $this->post(route('platform.publications.store'), $this->newsPayload(['title' => 'Scheduled post', 'published_at' => now()->addDays(3)->format('Y-m-d\TH:i')]));
        $this->post(route('platform.publications.store'), [
            'type' => 'document', 'category' => 'guides', 'title' => 'Draft document', 'status' => 'draft',
            'file' => UploadedFile::fake()->create('draft.pdf', 10, 'application/pdf'),
        ]);

        $draft = Publication::where('title', 'Draft post')->first();
        $scheduled = Publication::where('title', 'Scheduled post')->first();
        $draftDoc = Publication::where('title', 'Draft document')->first();
        $this->assertSame('Draft', $draft->statusLabel());
        $this->assertSame('Scheduled', $scheduled->statusLabel());

        // Super Admin can still open the draft file.
        $this->get(route('platform.publications.file', $draftDoc))->assertOk();

        $this->post(route('logout'));
        $this->get(route('publications.index'))->assertOk()->assertDontSee('Draft post')->assertDontSee('Scheduled post')->assertDontSee('Draft document');
        $this->get(route('publications.show', $draft))->assertNotFound();
        $this->get(route('publications.show', $scheduled))->assertNotFound();
        $this->get(route('publications.download', $draftDoc))->assertNotFound();

        $this->travel(4)->days();
        $this->get(route('publications.show', $scheduled))->assertOk();
    }

    public function test_edit_unpublish_replace_file_and_delete(): void
    {
        $this->actingAs($this->superAdmin)->post(route('platform.publications.store'), [
            'type' => 'document', 'category' => 'tax', 'title' => 'P9 guide', 'status' => 'publish',
            'file' => UploadedFile::fake()->create('p9-v1.pdf', 10, 'application/pdf'),
        ]);
        $doc = Publication::firstOrFail();
        $oldPath = $doc->file_path;

        $this->get(route('platform.publications.edit', $doc))->assertOk()->assertSee('p9-v1.pdf');
        $this->put(route('platform.publications.update', $doc), [
            'type' => 'document', 'category' => 'tax', 'title' => 'P9 guide (updated)', 'status' => 'draft',
            'file' => UploadedFile::fake()->create('p9-v2.pdf', 10, 'application/pdf'),
        ])->assertSessionHasNoErrors();

        $doc->refresh();
        $this->assertSame('P9 guide (updated)', $doc->title);
        $this->assertSame('p9-v2.pdf', $doc->original_filename);
        $this->assertFalse($doc->isPublished());
        Storage::disk('local')->assertMissing($oldPath);

        $this->delete(route('platform.publications.destroy', $doc))->assertRedirect(route('platform.publications.index'));
        $this->assertSame(0, Publication::count());
        Storage::disk('local')->assertMissing($doc->file_path);
    }

    public function test_filters_featured_item_and_search(): void
    {
        $this->actingAs($this->superAdmin);
        $this->post(route('platform.publications.store'), $this->newsPayload(['title' => 'Featured budget news', 'is_featured' => '1']));
        $this->post(route('platform.publications.store'), $this->newsPayload(['title' => 'NHIMA reminder', 'category' => 'nhima', 'summary' => 'Pay by the 10th.']));
        $this->post(route('logout'));

        $this->get(route('publications.index'))->assertOk()->assertSee('Featured news')->assertSee('Featured budget news');
        $this->get(route('publications.index', ['category' => 'nhima']))->assertOk()->assertSee('NHIMA reminder')->assertDontSee('Featured budget news');
        $this->get(route('publications.index', ['q' => 'Pay by the 10th']))->assertOk()->assertSee('NHIMA reminder')->assertDontSee('Featured budget news');
        $this->get(route('publications.index', ['q' => 'nothing-matches']))->assertOk()->assertSee('No publications match your filters');
        $this->get(route('home'))->assertSee(route('publications.index'));
    }

    public function test_raw_html_and_script_links_in_articles_are_neutralised(): void
    {
        $this->actingAs($this->superAdmin)->post(route('platform.publications.store'), $this->newsPayload([
            'body' => "Hello <script>alert('x')</script>\n\n[click](javascript:alert(1))",
        ]));
        $html = $this->get(route('publications.show', Publication::firstOrFail()))->assertOk()->getContent();

        $this->assertStringNotContainsString("<script>alert('x')</script>", $html);
        $this->assertStringNotContainsString('href="javascript:', $html);
    }

    public function test_only_the_super_admin_manages_publications(): void
    {
        $admin = User::where('email', 'admin@zamsmart.co.zm')->firstOrFail();

        $this->actingAs($admin)->get(route('platform.publications.index'))->assertForbidden();
        $this->post(route('platform.publications.store'), $this->newsPayload())->assertForbidden();
        $this->assertSame(0, Publication::count());
    }
}
