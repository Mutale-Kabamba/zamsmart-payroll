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
            'body' => '<h2>The change</h2><p class="ql-align-center">Income above <strong>K37,000</strong> is taxed at <span style="color: rgb(230, 0, 0);">39.5%</span>.</p><ul><li>Update payroll</li><li>Tell staff</li></ul>',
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
            ->assertSee('<p class="ql-align-center">', false)
            ->assertSee('<span style="color: rgb(230, 0, 0)">39.5%</span>', false)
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

    public function test_news_is_default_cover_image_serves_and_documents_use_minimal_list(): void
    {
        $this->actingAs($this->superAdmin);
        $this->post(route('platform.publications.store'), $this->newsPayload([
            'title' => 'News With Cover',
            'cover_image' => UploadedFile::fake()->image('cover.jpg', 800, 450),
        ]))->assertSessionHasNoErrors();

        $this->post(route('platform.publications.store'), [
            'type' => 'document',
            'category' => 'guides',
            'title' => 'Minimal Payroll Guide',
            'status' => 'publish',
            'file' => UploadedFile::fake()->create('guide.pdf', 120, 'application/pdf'),
        ])->assertSessionHasNoErrors();

        $news = Publication::where('title', 'News With Cover')->firstOrFail();
        $this->assertTrue($news->hasCoverImage());
        Storage::disk('local')->assertExists($news->cover_image_path);

        $this->post(route('logout'));

        // Default /publications is All: shows both News cards and minimal Documents list
        $this->get(route('publications.index'))
            ->assertOk()
            ->assertSee('News With Cover')
            ->assertSee(route('publications.cover', $news), false)
            ->assertSee('Minimal Payroll Guide');

        // News tab shows News cards only (not Documents)
        $this->get(route('publications.index', ['type' => 'news']))
            ->assertOk()
            ->assertSee('News With Cover')
            ->assertDontSee('Minimal Payroll Guide');

        // Cover image route serves the uploaded file publicly once published
        $this->get(route('publications.cover', $news))->assertOk();

        // Documents tab uses minimal downloadable list
        $this->get(route('publications.index', ['type' => 'document']))
            ->assertOk()
            ->assertSee('Downloadable Library')
            ->assertSee('Minimal Payroll Guide')
            ->assertDontSee('News With Cover');
    }

    public function test_dangerous_html_from_the_editor_is_removed_before_saving(): void
    {
        $this->actingAs($this->superAdmin)->post(route('platform.publications.store'), $this->newsPayload([
            'body' => '<p onclick="steal()">Hello <script>alert(1)</script><img src=x onerror=alert(2)>'
                .'<a href="javascript:alert(3)">bad</a> <a href="https://www.zra.org.zm">ZRA</a></p>'
                .'<iframe src="https://evil.example"></iframe>'
                .'<p style="position:fixed; top:0; color:#ff0000; background-image:url(x)">Styled</p>'
                .'<span class="ql-size-large evil-class" style="background-color: rgb(255, 255, 0); width: 9999px">Big</span>',
        ]));

        $saved = Publication::firstOrFail()->body;
        foreach (['<script', 'onclick', 'onerror', '<img', 'javascript:', '<iframe', 'position', 'background-image', 'evil-class', 'width'] as $bad) {
            $this->assertStringNotContainsString($bad, $saved);
        }
        $this->assertStringContainsString('<a href="https://www.zra.org.zm" rel="noopener noreferrer" target="_blank">ZRA</a>', $saved);
        $this->assertStringContainsString('<span class="ql-size-large" style="background-color: rgb(255, 255, 0)">Big</span>', $saved);

        $html = $this->get(route('publications.show', Publication::firstOrFail()))->assertOk()->getContent();
        $this->assertStringNotContainsString('alert(', $html);
    }

    public function test_empty_editor_counts_as_no_article(): void
    {
        $this->actingAs($this->superAdmin)
            ->post(route('platform.publications.store'), $this->newsPayload(['body' => '<p><br></p>']))
            ->assertSessionHasErrors('body');

        // Documents don't need a description; an empty editor is stored as nothing.
        $this->post(route('platform.publications.store'), [
            'type' => 'document', 'category' => 'guides', 'title' => 'Leave form', 'status' => 'publish', 'body' => '<p><br></p>',
            'file' => UploadedFile::fake()->create('leave.pdf', 10, 'application/pdf'),
        ])->assertSessionHasNoErrors();
        $this->assertNull(Publication::where('title', 'Leave form')->value('body'));
    }

    public function test_editor_loads_existing_content_and_cards_show_plain_text(): void
    {
        $this->actingAs($this->superAdmin)->post(route('platform.publications.store'), $this->newsPayload(['summary' => null]));
        $publication = Publication::firstOrFail();

        $this->get(route('platform.publications.edit', $publication))->assertOk()
            ->assertSee('quill@1.3.7', false)
            ->assertSee('<h2>The change</h2>', false);

        $this->assertSame('The change Income above K37,000 is taxed at 39.5%. Update payroll Tell staff', $publication->excerpt(200));
        $this->post(route('logout'));
        $this->get(route('publications.index'))->assertSee('The change Income above K37,000');
    }

    public function test_only_the_super_admin_manages_publications(): void
    {
        $admin = User::where('email', 'admin@zamsmart.co.zm')->firstOrFail();

        $this->actingAs($admin)->get(route('platform.publications.index'))->assertForbidden();
        $this->post(route('platform.publications.store'), $this->newsPayload())->assertForbidden();
        $this->assertSame(0, Publication::count());
    }
}
