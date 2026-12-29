<?php

namespace Tests\Feature;

use App\Models\AdminModel\User as AdminUser;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/** Saving the General Settings page. The saved video or picture can be missing on the server. */
class AdminSettingsSaveTest extends TestCase
{
    private const VIDEO = 'storage/uploadsBehindScenes1.mp4';

    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:', 'cache.default' => 'array', 'filesystems.r2_enabled' => false]);
        DB::purge('sqlite');
        foreach (['systemflag' => 'name,value', 'flaggroup' => 'flagGroupName', 'users' => 'name,email,isDelete,deleted_at', 'user_roles' => 'userId,roleId',
            'permissions' => 'name', 'role_has_permissions' => 'role_id,permission_id'] as $table => $columns) {
            Schema::create($table, function (Blueprint $t) use ($columns) {
                $t->id();
                foreach (explode(',', $columns) as $c) {
                    $t->text($c)->nullable();
                }
                $t->integer('isActive')->default(1);
                $t->timestamps();
            });
        }
        foreach (['Language' => '1', 'BehindScenes' => self::VIDEO, 'WebLanguage' => '["en"]', 'Whatsapp' => 'https://web.whatsapp.com/', 'sitenumber' => '1', 'AdminLogo' => 'old.png'] as $name => $value) {
            DB::table('systemflag')->insert(compact('name', 'value'));
        }
        DB::table('users')->insert(['id' => 1, 'name' => 'Admin']);
        DB::table('user_roles')->insert(['userId' => 1, 'roleId' => 1]);
        DB::table('permissions')->insert(['id' => 1, 'name' => 'system-flag']);
        DB::table('role_has_permissions')->insert(['role_id' => 1, 'permission_id' => 1]);
        $this->withoutMiddleware(\App\Http\Middleware\VerifyCsrfToken::class)->actingAs(AdminUser::find(1), 'web');
    }

    private function save($video)
    {
        return $this->post(route('editSystemFlag'), ['group' => [
            0 => ['systemFlag' => [
                ['name' => 'Language', 'valueType' => 'MultiSelect', 'value' => ['1', '2']],
                ['name' => 'BehindScenes', 'valueType' => 'Video', 'value' => $video],
                ['name' => 'WebLanguage', 'valueType' => 'MultiSelectWebLang', 'value' => ['en', 'bn']],
            ]],
            2 => ['systemFlag' => [['name' => 'Whatsapp', 'value' => 'https://wa.me/911234567890']]],
            3 => ['systemFlag' => [['name' => 'AdminLogo', 'valueType' => 'File']]],
            4 => ['subGroup' => [['systemFlag' => [['name' => 'sitenumber', 'value' => '9000000000']]]]],
        ]]);
    }

    private function flag(string $name)
    {
        return DB::table('systemflag')->where('name', $name)->value('value');
    }

    public function test_settings_are_saved_when_the_saved_video_is_missing_on_the_server(): void
    {
        $this->save(self::VIDEO)->assertOk()->assertJson(['success' => 'SystemFlag Update']);

        $this->assertSame('https://wa.me/911234567890', $this->flag('Whatsapp'));
        $this->assertSame('9000000000', $this->flag('sitenumber'));
        $this->assertSame('1,2', $this->flag('Language'));
        $this->assertSame('["en","bn"]', $this->flag('WebLanguage'));
        $this->assertSame(self::VIDEO, $this->flag('BehindScenes'));
        $this->assertSame('old.png', $this->flag('AdminLogo'));
    }

    public function test_the_video_can_be_replaced_or_switched_off(): void
    {
        $this->save(UploadedFile::fake()->createWithContent('new.mp4', 'video'))->assertOk();
        $path = $this->flag('BehindScenes');
        $local = \App\Helpers\MediaStorage::localPath($path);
        $this->assertNotSame(self::VIDEO, $path);
        $this->assertSame('video', file_get_contents($local));
        unlink($local);

        $this->save('')->assertOk();
        $this->assertSame('', (string) $this->flag('BehindScenes'));
    }
}
