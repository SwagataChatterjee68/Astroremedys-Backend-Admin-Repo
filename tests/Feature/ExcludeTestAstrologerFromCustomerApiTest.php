<?php

namespace Tests\Feature;

use App\Models\AstrologerModel\Astrologer;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ExcludeTestAstrologerFromCustomerApiTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('astrologers');
        Schema::create('astrologers', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('userId')->nullable();
            $table->string('name');
            $table->string('contactNo')->nullable();
            $table->boolean('isVerified')->default(true);
            $table->boolean('isActive')->default(true);
            $table->boolean('isDelete')->default(false);
            $table->timestamps();
        });
    }

    public function test_exclude_test_profiles_hides_configured_test_astrologer_phone_only(): void
    {
        config(['otp.test_accounts.astrologer' => '9999999902']);

        DB::table('astrologers')->insert([
            [
                'id' => 132,
                'userId' => 483,
                'name' => 'Test Astrologer',
                'contactNo' => '9999999902',
                'isVerified' => 1,
                'isActive' => 1,
                'isDelete' => 0,
            ],
            [
                'id' => 133,
                'userId' => 484,
                'name' => 'Real Astrologer',
                'contactNo' => '9876543210',
                'isVerified' => 1,
                'isActive' => 1,
                'isDelete' => 0,
            ],
            [
                'id' => 134,
                'userId' => 485,
                'name' => 'Null Contact Astrologer',
                'contactNo' => null,
                'isVerified' => 1,
                'isActive' => 1,
                'isDelete' => 0,
            ],
        ]);

        $eloquentIds = Astrologer::query()
            ->where('isVerified', true)
            ->where('isDelete', false)
            ->excludeTestProfiles()
            ->pluck('id')
            ->all();

        $this->assertSame([133, 134], $eloquentIds);

        $queryBuilderQuery = DB::table('astrologers')
            ->where('isVerified', 1)
            ->where('isDelete', 0);
        Astrologer::applyExcludeTestProfiles($queryBuilderQuery);
        $queryBuilderIds = $queryBuilderQuery->pluck('id')->all();

        $this->assertSame([133, 134], $queryBuilderIds);
    }
}

