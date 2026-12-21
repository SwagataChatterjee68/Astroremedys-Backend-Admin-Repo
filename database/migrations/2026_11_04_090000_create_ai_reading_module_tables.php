<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. AI Reading Orders Table
        if (!Schema::hasTable('ai_reading_orders')) {
            Schema::create('ai_reading_orders', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id');
                $table->enum('reading_type', ['palm', 'face'])->default('palm');
                $table->string('right_hand_image')->nullable();
                $table->string('left_hand_image')->nullable();
                $table->string('face_image')->nullable();
                $table->decimal('amount', 10, 2)->default(0.00);
                $table->unsignedBigInteger('wallet_transaction_id')->nullable();
                $table->enum('status', ['pending', 'processing', 'completed', 'failed'])->default('pending');
                $table->longText('ai_response_json')->nullable();
                $table->string('pdf_url', 500)->nullable();
                $table->string('failure_reason', 500)->nullable();
                $table->timestamps();

                $table->index('user_id');
                $table->index('status');
                $table->index('reading_type');
            });
        }

        // 2. AI Reading Banners Table
        if (!Schema::hasTable('ai_reading_banners')) {
            Schema::create('ai_reading_banners', function (Blueprint $table) {
                $table->id();
                $table->enum('banner_type', ['palm', 'face'])->default('palm');
                $table->string('image');
                $table->string('title')->nullable();
                $table->integer('display_order')->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->index('banner_type');
                $table->index('is_active');
            });
        }

        // 3. AI Reading Content Cards Table
        if (!Schema::hasTable('ai_reading_contents')) {
            Schema::create('ai_reading_contents', function (Blueprint $table) {
                $table->id();
                $table->enum('type', ['palm', 'face'])->default('palm');
                $table->string('card_key');
                $table->string('title');
                $table->text('description');
                $table->string('icon')->nullable();
                $table->integer('display_order')->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->index('type');
                $table->index('is_active');
            });

            // Seed default Vedic Palm and Face Reading Content cards
            $now = now();
            $defaultContents = [
                // Palm Reading Cards
                ['type' => 'palm', 'card_key' => 'life_line', 'title' => 'Life Line (Jeevan Rekha)', 'description' => 'Reveals vital energy, physical vitality, life milestones, and major lifestyle shifts.', 'icon' => 'activity', 'display_order' => 1, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
                ['type' => 'palm', 'card_key' => 'heart_line', 'title' => 'Heart Line (Hridaya Rekha)', 'description' => 'Unveils emotional depth, relationship temperament, love marriage indicators, and inner heart state.', 'icon' => 'heart', 'display_order' => 2, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
                ['type' => 'palm', 'card_key' => 'head_line', 'title' => 'Head Line (Mastishk Rekha)', 'description' => 'Depicts intellectual strength, analytical mindset, decision-making style, and career approach.', 'icon' => 'cpu', 'display_order' => 3, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
                ['type' => 'palm', 'card_key' => 'fate_line', 'title' => 'Fate & Sun Line (Bhagya Rekha)', 'description' => 'Explains destiny, career progression, financial success, and social recognition.', 'icon' => 'trending-up', 'display_order' => 4, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
                ['type' => 'palm', 'card_key' => 'mounts', 'title' => 'Planetary Mounts (Graha Parvat)', 'description' => 'Analyzes Mount of Jupiter, Venus, Saturn, and Mercury for prosperity, spirituality, and charisma.', 'icon' => 'sun', 'display_order' => 5, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
                ['type' => 'palm', 'card_key' => 'remedies', 'title' => 'Vedic Remedies (Upay)', 'description' => 'Actionable gemstone recommendations, Rudraksha, sacred mantras, and positive lifestyle alignments.', 'icon' => 'shield', 'display_order' => 6, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],

                // Face Reading Cards
                ['type' => 'face', 'card_key' => 'forehead', 'title' => 'Forehead (Mastak)', 'description' => 'Shows ancestry blessings, intellectual capacity, and mental energy.', 'icon' => 'user', 'display_order' => 1, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
                ['type' => 'face', 'card_key' => 'eyes', 'title' => 'Eyes (Netra)', 'description' => 'Reflects spiritual clarity, internal vitality, perception, and emotional authenticity.', 'icon' => 'eye', 'display_order' => 2, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
                ['type' => 'face', 'card_key' => 'nose', 'title' => 'Nose (Nasika)', 'description' => 'The house of wealth and ambition; indicates financial accumulation and leadership.', 'icon' => 'compass', 'display_order' => 3, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
                ['type' => 'face', 'card_key' => 'chin', 'title' => 'Chin & Jawline (Chibuk)', 'description' => 'Reflects determination, willpower, perseverance in later life, and grounding.', 'icon' => 'anchor', 'display_order' => 4, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ];
            DB::table('ai_reading_contents')->insert($defaultContents);
        }

        // 4. Seed System Flags for Pricing & AI Vision Settings
        $flags = [
            ['name' => 'palmReadingPrice', 'value' => '199', 'valueType' => 'Number', 'description' => 'Price in INR charged for AI Palm Reading order', 'displayName' => 'Palm Reading Price (INR)'],
            ['name' => 'faceReadingPrice', 'value' => '299', 'valueType' => 'Number', 'description' => 'Price in INR charged for AI Face Reading order', 'displayName' => 'Face Reading Price (INR)'],
            ['name' => 'isPalmReadingActive', 'value' => '1', 'valueType' => 'Text', 'description' => 'Toggle Palm Reading feature (1=Active, 0=Inactive)', 'displayName' => 'Is Palm Reading Active'],
            ['name' => 'isFaceReadingActive', 'value' => '1', 'valueType' => 'Text', 'description' => 'Toggle Face Reading feature (1=Active, 0=Inactive)', 'displayName' => 'Is Face Reading Active'],
            ['name' => 'aiVisionProvider', 'value' => 'gemini', 'valueType' => 'Text', 'description' => 'AI Vision provider (gemini or openai)', 'displayName' => 'AI Vision Provider'],
            ['name' => 'aiVisionApiKey', 'value' => '', 'valueType' => 'Text', 'description' => 'API Key for Gemini or OpenAI Vision', 'displayName' => 'AI Vision API Key'],
        ];

        foreach ($flags as $flag) {
            $existing = DB::table('systemflag')->where('name', $flag['name'])->first();
            if (!$existing) {
                DB::table('systemflag')->insert([
                    'name' => $flag['name'],
                    'value' => $flag['value'],
                    'valueType' => $flag['valueType'],
                    'description' => $flag['description'],
                    'displayName' => $flag['displayName'],
                    'isActive' => 1,
                    'isDelete' => 0,
                    'parent_id' => 0,
                    'viewenable' => 1,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        // 5. Add Submenus under AI Counsellor (pageGroup = 83)
        $submenus = [
            [
                'pageName' => 'AI Reading Orders',
                'route' => 'admin.aiReadingOrders',
                'icon' => 'file-text',
                'pageGroup' => 83,
                'displayOrder' => 3,
            ],
            [
                'pageName' => 'AI Reading Settings',
                'route' => 'admin.aiReadingSettings',
                'icon' => 'settings',
                'pageGroup' => 83,
                'displayOrder' => 4,
            ],
        ];

        foreach ($submenus as $menu) {
            $existingPage = DB::table('adminpages')->where('route', $menu['route'])->first();
            if (!$existingPage) {
                $pageId = DB::table('adminpages')->insertGetId([
                    'pageName' => $menu['pageName'],
                    'route' => $menu['route'],
                    'icon' => $menu['icon'],
                    'pageGroup' => $menu['pageGroup'],
                    'displayOrder' => $menu['displayOrder'],
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            } else {
                $pageId = $existingPage->id;
                DB::table('adminpages')->where('id', $pageId)->update([
                    'pageGroup' => $menu['pageGroup'],
                    'displayOrder' => $menu['displayOrder'],
                ]);
            }

            // Assign permission to Admin Role (teamRoleId = 1)
            $existingRolePage = DB::table('rolepages')
                ->where('teamRoleId', 1)
                ->where('adminPageId', $pageId)
                ->first();

            if (!$existingRolePage) {
                DB::table('rolepages')->insert([
                    'teamRoleId' => 1,
                    'adminPageId' => $pageId,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ai_reading_orders');
        Schema::dropIfExists('ai_reading_banners');
        Schema::dropIfExists('ai_reading_contents');

        DB::table('systemflag')->whereIn('name', [
            'palmReadingPrice',
            'faceReadingPrice',
            'isPalmReadingActive',
            'isFaceReadingActive',
            'aiVisionProvider',
            'aiVisionApiKey',
        ])->delete();

        $routes = ['admin.aiReadingOrders', 'admin.aiReadingBanners', 'admin.aiReadingSettings'];
        $pageIds = DB::table('adminpages')->whereIn('route', $routes)->pluck('id');
        DB::table('rolepages')->whereIn('adminPageId', $pageIds)->delete();
        DB::table('adminpages')->whereIn('id', $pageIds)->delete();
    }
};

