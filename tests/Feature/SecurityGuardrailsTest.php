<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\SafeUpload;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Symfony\Component\Finder\Finder;
use Tests\TestCase;

/** Keeps the mass-assignment, output-escaping and upload rules from quietly regressing. */
class SecurityGuardrailsTest extends TestCase
{
    use RefreshDatabase;

    /** Raw Blade output reviewed as safe: fixed markup, e()-escaped text, or JSON with JSON_HEX_TAG. */
    private const RAW_OUTPUT_ALLOWED = [
        // font-family CSS comes only from the CompanyBrand::FONTS constant map (key is allowlisted).
        'auth/branded/curved.blade.php',
        'auth/branded/hub.blade.php',
        'auth/branded/minimal.blade.php',
        'auth/branded/two-factor.blade.php',
        'layouts/app.blade.php',
        'admin/employees/form.blade.php',
        'pdf/contract.blade.php',
        'emails/employer-status.blade.php',
        'emails/layouts/branded.blade.php',
        'marketing/contact.blade.php',
        'marketing/how-it-works.blade.php',
        'marketing/pricing.blade.php',
        'partials/marketing/seo-head.blade.php',
    ];

    public function test_no_code_passes_the_whole_request_to_a_model(): void
    {
        $offenders = [];
        foreach (Finder::create()->files()->in(app_path())->name('*.php') as $file) {
            if (preg_match('/\$request->(all|except)\(/', $file->getContents())) {
                $offenders[] = $file->getRelativePathname();
            }
        }

        $this->assertSame([], $offenders, 'Validate the request and pass $request->validate(...) / validated() data instead.');
    }

    public function test_raw_blade_output_only_appears_in_reviewed_views(): void
    {
        $offenders = [];
        foreach (Finder::create()->files()->in(resource_path('views'))->name('*.blade.php') as $file) {
            $path = str_replace('\\', '/', $file->getRelativePathname());
            if (str_contains($file->getContents(), '{!!') && ! in_array($path, self::RAW_OUTPUT_ALLOWED, true)) {
                $offenders[] = $path;
            }
        }

        $this->assertSame([], $offenders, 'Use {{ }} (escaped). If raw HTML is truly needed, sanitise it and add the view here after review.');
    }

    public function test_json_ld_blocks_cannot_break_out_of_their_script_tag(): void
    {
        foreach (['marketing/contact.blade.php', 'marketing/how-it-works.blade.php', 'marketing/pricing.blade.php', 'partials/marketing/seo-head.blade.php'] as $view) {
            $this->assertStringContainsString('JSON_HEX_TAG', file_get_contents(resource_path('views/'.$view)), $view);
        }
    }

    public function test_stored_upload_names_use_the_real_file_type(): void
    {
        // Real files (fake uploads report a type from their name, not their contents).
        $real = function (string $name, string $contents): UploadedFile {
            $path = tempnam(sys_get_temp_dir(), 'up');
            file_put_contents($path, $contents);

            return new UploadedFile($path, $name, null, null, true);
        };

        $pdf = $real('invoice.php', "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF");
        $this->assertSame('pdf', SafeUpload::extension($pdf, ['pdf', 'jpg', 'png']));
        $this->assertSame('application/pdf', SafeUpload::mimeType($pdf));

        $png = $real('photo.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg=='));
        $this->assertSame('png', SafeUpload::extension($png, ['jpg', 'jpeg', 'png']));

        $script = $real('shell.phtml', '<?php echo 1;');
        $this->assertSame('bin', SafeUpload::extension($script, ['pdf', 'jpg', 'png']));
    }

    public function test_branded_email_preview_escapes_the_company_name(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::where('email', 'admin@zamsmart.co.zm')->firstOrFail();
        $admin->company->forceFill(['name' => 'Evil <script>alert(1)</script> Ltd'])->save();

        $html = $this->actingAs($admin)->get(route('settings.branding.email-preview', ['template' => 'classic_navy']))->getContent();
        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
        $this->assertStringContainsString('&lt;script&gt;', $html);
    }
}
