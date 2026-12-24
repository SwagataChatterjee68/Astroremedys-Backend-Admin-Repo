<?php

namespace Tests\Unit;

use App\Helpers\MediaStorage;
use App\Helpers\StorageHelper;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Uses a fake R2 disk and a temporary public folder: no network, no database. */
class MediaStorageTest extends TestCase
{
    private string $public;

    protected function setUp(): void
    {
        parent::setUp();
        $this->public = str_replace('\\', '/', sys_get_temp_dir()) . '/media_' . uniqid();
        mkdir($this->public);
        $this->app->usePublicPath($this->public);
        $this->assertSame($this->public, public_path()); // never write to the real folder
        config(['app.url' => 'https://site.test', 'filesystems.r2_enabled' => true, 'filesystems.r2_public_url' => null]);
        Storage::fake('r2');
        config(['filesystems.disks.r2' => ['driver' => 's3', 'key' => 'k', 'secret' => 's', 'bucket' => 'b', 'endpoint' => 'https://r2.test']]);
        Storage::disk('r2')->buildTemporaryUrlsUsing(fn ($path) => 'https://signed.test/' . $path);
    }

    protected function tearDown(): void
    {
        (new \Illuminate\Filesystem\Filesystem)->deleteDirectory($this->public);
        parent::tearDown();
    }

    public function test_stored_paths_map_to_keys(): void
    {
        foreach ([
            'public/storage/blog/a.png' => 'blog/a.png',
            '/storage/uploads/b.png' => 'uploads/b.png',
            'storage/uploadsLogo17.png' => 'uploadsLogo17.png',
            $this->public . '/storage/uploads/c.pdf' => 'uploads/c.pdf',
            'https://site.test/public/storage/reports/d.pdf' => 'reports/d.pdf',
            'public/assets/images/aiastrologer-profile/1.png' => 'assets/images/aiastrologer-profile/1.png',
            'https://other.test/storage/a.png' => null,
            'storage/../.env' => null,
            'public/storage/.htaccess' => null,
            'assets/css/app.css' => null,
            '' => null,
        ] as $path => $key) {
            $this->assertSame($key, MediaStorage::key($path), $path);
        }
    }

    public function test_put_move_restore_and_delete(): void
    {
        MediaStorage::put('public/storage/images/a.png', 'one');
        $this->assertFileExists($this->public . '/storage/images/a.png');
        Storage::disk('r2')->assertExists('images/a.png');

        MediaStorage::move(UploadedFile::fake()->create('x.pdf', 2), public_path('storage/uploads'), 'x.pdf');
        Storage::disk('r2')->assertExists('uploads/x.pdf');

        unlink($this->public . '/storage/images/a.png');
        $this->assertSame('one', file_get_contents(MediaStorage::ensureLocal('storage/images/a.png')));

        MediaStorage::delete('public/storage/images/a.png');
        Storage::disk('r2')->assertMissing('images/a.png');
        $this->assertFileDoesNotExist($this->public . '/storage/images/a.png');

        file_put_contents($this->public . '/index.php', 'x');
        MediaStorage::delete('index.php');
        $this->assertFileExists($this->public . '/index.php');
    }

    public function test_helper_keeps_database_path_format(): void
    {
        $this->assertSame('public/storage/blog/n.png', StorageHelper::uploadToActiveStorage('img', 'n.png', 'blog'));
        Storage::disk('r2')->assertExists('blog/n.png');
    }

    public function test_existing_urls_redirect_to_r2(): void
    {
        foreach (['/storage/blog/a.png', '/public/storage/blog/a.png'] as $url) {
            $this->get($url)->assertRedirect('https://signed.test/blog/a.png');
        }
        $this->assertStringContainsString('no-store', $this->get('/public/storage/reports/a.pdf')->headers->get('Cache-Control'));
        foreach (['/storage/oauth-private.key', '/storage/x.php', '/storage/uploads/documents/pan.png', '/public/storage/images/documents/pan.png'] as $url) {
            $this->get($url)->assertStatus(404);
        }
    }

    public function test_documents_are_private_and_need_a_valid_signature(): void
    {
        MediaStorage::put('storage/uploads/documents/pan.png', 'secret');
        $this->assertFileDoesNotExist($this->public . '/storage/uploads/documents/pan.png');

        $url = StorageHelper::resolveMediaUrl('storage/uploads/documents/pan.png');
        $path = parse_url($url, PHP_URL_PATH) . '?' . parse_url($url, PHP_URL_QUERY);
        $this->assertSame('secret', $this->get($path)->assertOk()->streamedContent());
        $this->assertStringNotContainsString('secret', (string) $this->get('/media/document/uploads/documents/pan.png')->getContent());
        $this->travel(2)->hours();
        $this->assertStringNotContainsString('secret', (string) $this->get($path)->getContent());
    }

    public function test_without_r2_files_stay_local(): void
    {
        config(['filesystems.r2_enabled' => false]);
        MediaStorage::put('storage/uploads/l.png', 'x');
        $this->assertFileExists($this->public . '/storage/uploads/l.png');
        Storage::disk('r2')->assertMissing('uploads/l.png');
        $this->get('/storage/uploads/gone.png')->assertStatus(404);
    }
}
