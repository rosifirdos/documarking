<?php

namespace Tests\Unit\Document;

use App\Services\Document\PatternImage;
use App\Services\Image\Watermark;
use GdImage;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class PatternImageTest extends TestCase
{
    public function test_dimensions_follow_page_aspect_ratio(): void
    {
        $this->assertSame([566, 800], PatternImage::dimensions(210.0, 297.0, 800));
        $this->assertSame([800, 566], PatternImage::dimensions(297.0, 210.0, 800));
        $this->assertSame([1, 2], PatternImage::dimensions(1.0, 2.0, 2));
    }

    public function test_rejects_invalid_page_size(): void
    {
        $this->expectException(InvalidArgumentException::class);

        PatternImage::dimensions(0.0, 297.0, 800);
    }

    public function test_renders_transparent_png_that_preserves_pattern_bits(): void
    {
        $logo = $this->logo();
        $rendered = PatternImage::render($logo, 60, 40);

        $this->assertSame(Watermark::pattern($logo, 60, 40), $rendered['bits']);
        $this->assertSame(hash('sha256', $rendered['bits']), $rendered['hash']);
        $this->assertStringStartsWith("\x89PNG\r\n\x1a\n", $rendered['png']);

        $extracted = PatternImage::bitsFromPng($rendered['png']);

        $this->assertSame(60, $extracted['width']);
        $this->assertSame(40, $extracted['height']);
        $this->assertSame($rendered['bits'], $extracted['bits']);
    }

    public function test_pattern_pixels_are_fully_transparent(): void
    {
        $rendered = PatternImage::render($this->logo(), 30, 30);
        $image = imagecreatefromstring($rendered['png']);

        $this->assertInstanceOf(GdImage::class, $image);

        $alpha = (imagecolorat($image, 0, 0) >> 24) & 0x7F;

        $this->assertSame(127, $alpha);

        imagedestroy($image);
    }

    public function test_bits_from_png_rejects_invalid_image(): void
    {
        $this->expectException(InvalidArgumentException::class);

        PatternImage::bitsFromPng('bukan png');
    }

    public function test_png_from_bits_rejects_mismatched_size(): void
    {
        $this->expectException(InvalidArgumentException::class);

        PatternImage::pngFromBits("\0\1\0", 10, 10);
    }

    public function test_logo_fingerprint_is_stable_and_short(): void
    {
        $first = PatternImage::logoFingerprint('isi-logo');
        $second = PatternImage::logoFingerprint('isi-logo');

        $this->assertSame($first, $second);
        $this->assertSame(16, strlen($first));
        $this->assertMatchesRegularExpression('/^[a-f0-9]{16}$/', $first);
    }

    private function logo(): GdImage
    {
        $logo = imagecreatetruecolor(40, 40);
        $white = imagecolorallocate($logo, 255, 255, 255);
        $black = imagecolorallocate($logo, 0, 0, 0);

        imagefilledrectangle($logo, 0, 0, 39, 39, $white);
        imagefilledrectangle($logo, 10, 10, 29, 29, $black);

        return $logo;
    }
}
