<?php

namespace Tests\Unit;

use App\Services\LegacyUserAvatarImportService;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class LegacyUserAvatarImportServiceTest extends TestCase
{
    private LegacyUserAvatarImportService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new LegacyUserAvatarImportService();
    }

    #[Test]
    public function it_resolves_flat_file_at_root(): void
    {
        $dir = sys_get_temp_dir().'/legacy_avatar_test_'.uniqid();
        mkdir($dir, 0755, true);
        $filename = '0002_2018_07_25_15_18_53.png';
        file_put_contents($dir.'/'.$filename, 'fake');

        $path = $this->service->resolveImagePath($dir, 2, $filename);

        $this->assertNotNull($path);
        $this->assertStringEndsWith($filename, str_replace('\\', '/', $path));
        unlink($dir.'/'.$filename);
        rmdir($dir);
    }

    #[Test]
    public function it_resolves_img_prefix_in_subfolder(): void
    {
        $dir = sys_get_temp_dir().'/legacy_avatar_test_'.uniqid();
        $sub = $dir.'/img1';
        mkdir($sub, 0755, true);
        $filename = 'img1_68c3c7fea705b.jpeg';
        file_put_contents($sub.'/'.$filename, 'fake');

        $path = $this->service->resolveImagePath($dir, 1, $filename);

        $this->assertNotNull($path);
        $this->assertStringEndsWith('img1/'.$filename, str_replace('\\', '/', $path));
        unlink($sub.'/'.$filename);
        rmdir($sub);
        rmdir($dir);
    }

    #[Test]
    public function it_returns_null_for_placeholder(): void
    {
        $this->assertNull(
            $this->service->resolveImagePath('/tmp', 1, LegacyUserAvatarImportService::ICON_PLACEHOLDER)
        );
        $this->assertTrue($this->service->isPlaceholder(''));
        $this->assertTrue($this->service->isNewFormatPath('user_avatars/5/avatar.jpg'));
    }

    #[Test]
    public function it_reads_user_img_map_from_csv(): void
    {
        $csv = sys_get_temp_dir().'/tb_user_test_'.uniqid().'.csv';
        $handle = fopen($csv, 'w');
        fputcsv($handle, ['id', 'inactive', 'uname', 'user_img']);
        fputcsv($handle, [1, 0, 'eqm1', 'img1_test.jpg']);
        fputcsv($handle, [2, 1, 'usera', '0002_test.png']);
        fclose($handle);

        $map = $this->service->readUserImgMapFromCsv($csv);

        $this->assertSame('img1_test.jpg', $map[1]);
        $this->assertSame('0002_test.png', $map[2]);
        unlink($csv);
    }
}
