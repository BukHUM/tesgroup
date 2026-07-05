<?php

namespace Tests\Unit;

use App\Support\TransactionSignatureImage;
use Tests\TestCase;

class TransactionSignatureImageTest extends TestCase
{
    private const PNG_BASE64 = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==';

    public function test_converts_raw_png_base64_to_data_uri(): void
    {
        $uri = TransactionSignatureImage::toDataUri(self::PNG_BASE64);

        $this->assertNotNull($uri);
        $this->assertStringStartsWith('data:image/png;base64,', $uri);
    }

    public function test_accepts_existing_data_uri(): void
    {
        $input = 'data:image/png;base64,'.self::PNG_BASE64;
        $uri = TransactionSignatureImage::toDataUri($input);

        $this->assertSame('data:image/png;base64,'.self::PNG_BASE64, $uri);
    }

    public function test_returns_null_for_short_filename(): void
    {
        $this->assertNull(TransactionSignatureImage::toDataUri('signature_01.png'));
    }

    public function test_returns_null_for_empty_value(): void
    {
        $this->assertNull(TransactionSignatureImage::toDataUri(null));
        $this->assertNull(TransactionSignatureImage::toDataUri(''));
    }
}
