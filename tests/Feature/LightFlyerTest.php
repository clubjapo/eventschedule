<?php

namespace Tests\Feature;

use App\Utils\ImageUtils;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Public pages show a light JPEG copy of each flyer (/assets/flyer_x.png?w=1000). The
 * original stays in the bucket and is still served at its plain URL.
 */
class LightFlyerTest extends TestCase
{
    private const FLYER = 'flyer_abc123.png';

    protected function setUp(): void
    {
        parent::setUp();

        config(['filesystems.default' => 'gcs', 'filesystems.disks.gcs.url' => 'https://eventos.test/assets']);
        Storage::fake('gcs');
    }

    private function png(int $width, int $height): string
    {
        $image = imagecreatetruecolor($width, $height);
        mt_srand(1);
        for ($y = 0; $y < $height; $y += 4) {
            for ($x = 0; $x < $width; $x += 4) {
                imagefilledrectangle($image, $x, $y, $x + 3, $y + 3, mt_rand(0, 0xFFFFFF));
            }
        }
        ob_start();
        imagepng($image);

        return ob_get_clean();
    }

    public function test_the_light_copy_is_a_smaller_jpeg_and_the_original_is_untouched(): void
    {
        $png = $this->png(1500, 900);
        Storage::disk('gcs')->put(self::FLYER, $png);

        $light = $this->get('/assets/'.self::FLYER.'?w='.ImageUtils::LIGHT_WIDTH);
        $light->assertOk()->assertHeader('Content-Type', 'image/jpeg');
        $this->assertStringContainsString('immutable', $light->headers->get('Cache-Control'));
        $this->assertLessThan(strlen($png), strlen($light->getContent()));
        $this->assertSame([1000, 600], array_slice(getimagesizefromstring($light->getContent()), 0, 2));

        $this->assertSame($png, $this->get('/assets/'.self::FLYER)->assertOk()->streamedContent());
    }

    public function test_other_widths_and_other_files_get_the_original(): void
    {
        $png = $this->png(300, 200);
        Storage::disk('gcs')->put(self::FLYER, $png);
        Storage::disk('gcs')->put('profile_abc123.png', $png);

        $this->assertSame($png, $this->get('/assets/'.self::FLYER.'?w=37')->streamedContent());
        $this->assertSame($png, $this->get('/assets/profile_abc123.png?w=1000')->streamedContent());
    }

    public function test_a_flyer_that_cannot_be_decoded_is_served_as_is(): void
    {
        Storage::disk('gcs')->put(self::FLYER, 'not an image');

        $this->assertSame('not an image', $this->get('/assets/'.self::FLYER.'?w=1000')->assertOk()->streamedContent());
    }

    public function test_only_flyers_behind_the_asset_route_get_a_light_url(): void
    {
        $this->assertSame('https://eventos.test/assets/flyer_a1.png?w=1000', ImageUtils::lightUrl('https://eventos.test/assets/flyer_a1.png'));
        $this->assertSame('https://eventos.test/assets/flyer_a1.gif', ImageUtils::lightUrl('https://eventos.test/assets/flyer_a1.gif'));
        $this->assertSame('https://example.com/flyer_a1.png', ImageUtils::lightUrl('https://example.com/flyer_a1.png'));
        $this->assertSame('', ImageUtils::lightUrl(null));

        config(['filesystems.default' => 'local']);
        $this->assertSame('/storage/flyer_a1.png', ImageUtils::lightUrl('/storage/flyer_a1.png'));
    }
}
