<?php

namespace Tests\Feature;

use App\Support\ImageOptimizer;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ImageOptimizerTest extends TestCase
{
    public function test_avatar_optimizer_resizes_and_compresses_oversized_photo(): void
    {
        Storage::fake('local');

        $file = UploadedFile::fake()->image('portrait.jpg', 2000, 1500)->size(2048);
        $stored = ImageOptimizer::storeAvatar($file, 'avatars/test', 'local', 'user-1');

        Storage::disk('local')->assertExists($stored);
        $bytes = Storage::disk('local')->get($stored);
        $info = getimagesizefromstring($bytes);

        $this->assertNotFalse($info);
        $this->assertLessThanOrEqual(512, $info[0]);
        $this->assertLessThanOrEqual(512, $info[1]);
        $this->assertSame(512, $info[0]);
        $this->assertSame(384, $info[1]);
    }

    public function test_logo_optimizer_preserves_aspect_ratio_within_bounds(): void
    {
        Storage::fake('local');

        $file = UploadedFile::fake()->image('logo.png', 1600, 400);
        $stored = ImageOptimizer::storeLogo($file, 'branding/test', 'local');

        Storage::disk('local')->assertExists($stored);
        $bytes = Storage::disk('local')->get($stored);
        $info = getimagesizefromstring($bytes);

        $this->assertNotFalse($info);
        $this->assertLessThanOrEqual(640, $info[0]);
        $this->assertLessThanOrEqual(240, $info[1]);
        $this->assertSame(640, $info[0]);
        $this->assertSame(160, $info[1]);
    }
}
