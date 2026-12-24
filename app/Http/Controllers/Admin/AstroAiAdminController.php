<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AiAstrologerModel\AiAstrologer;
use App\Models\AiAstrologerModel\AiChatHistory;
use App\Models\AdminModel\AstroAiBanner;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class AstroAiAdminController extends Controller
{
    /**
     * Get or create the primary Astro AI record (ID: 41 or first)
     */
    protected function getAstroAiRecord()
    {
        $astro = AiAstrologer::find(41);
        if (!$astro) {
            $astro = AiAstrologer::where('name', 'like', '%Astro AI%')
                ->orWhere('slug', 'like', '%astro%')
                ->first();
        }
        if (!$astro) {
            $astro = AiAstrologer::create([
                'name' => 'Astro AI',
                'chat_charge' => '10',
                'chat_charge_usd' => '1',
                'experience' => '10',
                'slug' => 'astro.ai',
                'system_intruction' => 'You are a professional Vedic Astrology AI providing accurate, empathetic, and insightful astrological guidance.',
                'about' => 'AI Astrologer is an intelligent astrology guidance and self-reflection companion powered by modern AI and traditional Vedic astrology.',
                'is_active' => true,
            ]);
        }
        return $astro;
    }

    /**
     * 1. Astro AI Settings Page (Similar to Palm Reading Settings)
     */
    public function settings(Request $request)
    {
        $astroAi = $this->getAstroAiRecord();
        $banners = AstroAiBanner::orderBy('display_order', 'ASC')->get();
        $flags = DB::table('systemflag')->pluck('value', 'name');

        $currentSkillsText = $flags['astroAiSkills'] ?? $flags['astroAiSubtitle'] ?? null;
        if (empty($currentSkillsText) && $astroAi) {
            $skillNames = $astroAi->primarySkills()->pluck('name')->toArray();
            $currentSkillsText = !empty($skillNames) ? implode(', ', $skillNames) : 'Vedic Astrology, Palmistry, Tarot';
        }
        $availableSkills = DB::table('skills')->orderBy('name', 'ASC')->get(['id', 'name']);

        return view('pages.ai-astrologer.astro-ai-settings', compact(
            'astroAi',
            'banners',
            'flags',
            'currentSkillsText',
            'availableSkills'
        ));
    }

    /**
     * 2. Update Astro AI Settings (Name, Rate, Status, Avatar, Banners, Prompt)
     */
    public function updateSettings(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:191',
            'chat_charge' => 'required|numeric|min:0',
            'is_active' => 'nullable|in:0,1',
            'skills' => 'nullable|string|max:500',
            'system_intruction' => 'nullable|string',
            'about' => 'nullable|string',
            'image' => 'nullable|file|max:20480',
            'banners.*' => 'nullable|file|max:10240',
            'astroAiScreenTitle' => 'nullable|string|max:255',
            'astroAiScreenSubtitle' => 'nullable|string|max:255',
            'astroAiBannerTitle' => 'nullable|string|max:255',
            'astroAiBannerSubtitle' => 'nullable|string|max:255',
            'astroAiCardTitle' => 'nullable|string|max:255',
            'astroAiCardSubtitle' => 'nullable|string|max:500',
            'astroAiButtonText' => 'nullable|string|max:255',
        ]);

        $astroAi = $this->getAstroAiRecord();

        $isActive = $request->input('is_active', 1) == 1;

        $astroAi->name = $request->name;
        $astroAi->chat_charge = (string) $request->chat_charge;
        if ($request->has('system_intruction')) {
            $astroAi->system_intruction = $request->system_intruction;
        }
        if ($request->has('about')) {
            $astroAi->about = $request->about;
        }
        $astroAi->is_active = $isActive;

        // Keep systemflag in sync
        DB::table('systemflag')->updateOrInsert(
            ['name' => 'astroAiPrice'],
            ['value' => (string) $request->chat_charge, 'updated_at' => now()]
        );
        DB::table('systemflag')->updateOrInsert(
            ['name' => 'isAstroAiActive'],
            ['value' => $isActive ? '1' : '0', 'updated_at' => now()]
        );
        DB::table('systemflag')->updateOrInsert(
            ['name' => 'astroAiName'],
            ['value' => $request->name, 'updated_at' => now()]
        );

        // Keep Astro AI Skills / Subtitle in sync
        if ($request->has('skills')) {
            $skillsText = trim($request->input('skills', ''));
            DB::table('systemflag')->updateOrInsert(
                ['name' => 'astroAiSkills'],
                ['value' => $skillsText, 'updated_at' => now()]
            );
            DB::table('systemflag')->updateOrInsert(
                ['name' => 'astroAiSubtitle'],
                ['value' => $skillsText, 'updated_at' => now()]
            );

            // Sync skills to aiastrologers table primary_skill and all_skills
            if (!empty($skillsText)) {
                $skillNames = array_filter(array_map('trim', explode(',', $skillsText)));
                $skillIds = [];
                foreach ($skillNames as $sName) {
                    $existing = DB::table('skills')->whereRaw('LOWER(name) = ?', [strtolower($sName)])->first();
                    if ($existing) {
                        $skillIds[] = $existing->id;
                    } else {
                        $newId = DB::table('skills')->insertGetId([
                            'name' => $sName,
                            'created_at' => now(),
                            'updated_at' => now()
                        ]);
                        $skillIds[] = $newId;
                    }
                }
                if (!empty($skillIds)) {
                    $astroAi->primary_skill = implode(',', array_unique($skillIds));
                    $astroAi->all_skills = implode(',', array_unique($skillIds));
                }
            }
        }

        // Keep Customer App Screen Texts in sync
        $screenTextFields = [
            'astroAiScreenTitle',
            'astroAiScreenSubtitle',
            'astroAiBannerTitle',
            'astroAiBannerSubtitle',
            'astroAiCardTitle',
            'astroAiCardSubtitle',
            'astroAiButtonText',
        ];
        foreach ($screenTextFields as $textField) {
            if ($request->has($textField)) {
                DB::table('systemflag')->updateOrInsert(
                    ['name' => $textField],
                    ['value' => (string) ($request->input($textField) ?? ''), 'updated_at' => now()]
                );
            }
        }

        // Upload Profile Avatar
        if ($request->hasFile('image')) {
            $file = $request->file('image');
            if ($file && $file->isValid()) {
                $profileDir = public_path('storage/uploads/astro_ai/profiles');
                if (!File::exists($profileDir)) {
                    File::makeDirectory($profileDir, 0775, true, true);
                }

                $ext = $file->getClientOriginalExtension() ?: $file->guessExtension() ?: 'png';
                $fileName = 'astro_ai_avatar_' . time() . '_' . uniqid() . '.' . $ext;
                \App\Helpers\MediaStorage::move($file, $profileDir, $fileName);
                @chmod($profileDir . '/' . $fileName, 0664);

                $relPath = 'public/storage/uploads/astro_ai/profiles/' . $fileName;

                // Delete old uploaded image if it was in storage
                if ($astroAi->image && Str::contains($astroAi->image, 'uploads/astro_ai/profiles') && \App\Helpers\MediaStorage::has(public_path($astroAi->image))) {
                    \App\Helpers\MediaStorage::delete(public_path($astroAi->image));
                }

                $astroAi->image = $relPath;
                DB::table('systemflag')->updateOrInsert(
                    ['name' => 'astroAiImage'],
                    ['value' => $relPath, 'updated_at' => now()]
                );
            }
        }

        $astroAi->save();

        // Upload Multiple Banners
        $uploadedCount = 0;
        if ($request->hasFile('banners')) {
            $bannerFiles = $request->file('banners');
            if (!is_array($bannerFiles)) {
                $bannerFiles = [$bannerFiles];
            }

            $uploadDir = public_path('storage/uploads/astro_ai/banners');
            if (!File::exists($uploadDir)) {
                File::makeDirectory($uploadDir, 0775, true, true);
            }

            $currentOrder = AstroAiBanner::max('display_order') ?? 0;
            foreach ($bannerFiles as $file) {
                if (!$file || !$file->isValid()) continue;
                $currentOrder++;
                $ext = $file->getClientOriginalExtension() ?: $file->guessExtension() ?: 'jpg';
                $fileName = 'astro_ai_banner_' . time() . '_' . uniqid() . '.' . $ext;
                \App\Helpers\MediaStorage::move($file, $uploadDir, $fileName);
                @chmod($uploadDir . '/' . $fileName, 0664);

                $relPath = 'public/storage/uploads/astro_ai/banners/' . $fileName;

                AstroAiBanner::create([
                    'image' => $relPath,
                    'title' => 'Astro AI Banner ' . $currentOrder,
                    'display_order' => $currentOrder,
                    'is_active' => true,
                ]);
                $uploadedCount++;
            }
        }

        $msg = $uploadedCount > 0
            ? "{$uploadedCount} banner image(s) uploaded and settings saved successfully."
            : 'Astro AI Settings saved successfully.';

        return back()->with('success', $msg);
    }

    /**
     * 3. Delete an Astro AI Banner
     */
    public function deleteBanner($id)
    {
        $banner = AstroAiBanner::findOrFail($id);
        if ($banner->image && \App\Helpers\MediaStorage::has(public_path($banner->image))) {
            \App\Helpers\MediaStorage::delete(public_path($banner->image));
        }
        $banner->delete();

        return back()->with('success', 'Banner image removed successfully.');
    }

    /**
     * 4. Reset Astro AI Profile Avatar to Default
     */
    public function deleteProfileImage()
    {
        $astroAi = $this->getAstroAiRecord();
        if ($astroAi->image && Str::contains($astroAi->image, 'uploads/astro_ai/profiles') && \App\Helpers\MediaStorage::has(public_path($astroAi->image))) {
            \App\Helpers\MediaStorage::delete(public_path($astroAi->image));
        }

        // Reset to default image or empty
        $defaultImg = 'public/assets/images/aiastrologer-profile/1787665743.jpeg';
        $astroAi->image = File::exists(public_path($defaultImg)) ? $defaultImg : null;
        $astroAi->save();

        DB::table('systemflag')->updateOrInsert(
            ['name' => 'astroAiImage'],
            ['value' => '', 'updated_at' => now()]
        );

        return back()->with('success', 'Astro AI avatar reset to default.');
    }

    /**
     * 5. Astro AI Chat History Page (Similar to Palm Reading Orders)
     */
    public function chatHistory(Request $request)
    {
        $query = AiChatHistory::with(['user', 'astrologer'])->orderBy('id', 'DESC');

        if ($request->filled('search')) {
            $search = $request->search;
            $cleanId = ltrim(preg_replace('/[^0-9]/', '', $search), '0');
            $query->where(function ($q) use ($search, $cleanId) {
                if ($cleanId !== '') {
                    $q->where('id', $cleanId);
                }
                $q->orWhereHas('user', function ($uq) use ($search) {
                    $uq->where('name', 'like', "%{$search}%")
                       ->orWhere('contactNo', 'like', "%{$search}%")
                       ->orWhere('email', 'like', "%{$search}%");
                })->orWhereHas('astrologer', function ($aq) use ($search) {
                    $aq->where('name', 'like', "%{$search}%");
                });
            });
        }

        // Date range filter
        if ($request->filled('from_date') && $request->filled('to_date')) {
            $query->where(function ($q) use ($request) {
                $q->whereBetween('created_at', [$request->from_date . ' 00:00:00', $request->to_date . ' 23:59:59'])
                  ->orWhereBetween('updated_at', [$request->from_date . ' 00:00:00', $request->to_date . ' 23:59:59']);
            });
        } elseif ($request->filled('from_date')) {
            $query->where(function ($q) use ($request) {
                $q->where('created_at', '>=', $request->from_date . ' 00:00:00')
                  ->orWhere('updated_at', '>=', $request->from_date . ' 00:00:00');
            });
        } elseif ($request->filled('to_date')) {
            $query->where(function ($q) use ($request) {
                $q->where('created_at', '<=', $request->to_date . ' 23:59:59')
                  ->orWhere('updated_at', '<=', $request->to_date . ' 23:59:59');
            });
        }

        $chats = $query->paginate(15)->withQueryString();

        $currency = DB::table('systemflag')
            ->where('name', 'currencySymbol')
            ->value('value') ?? '₹';

        return view('pages.ai-astrologer.astro-ai-chat-history', compact('chats', 'currency'));
    }

    /**
     * 6. Delete a Chat History Record
     */
    public function deleteChatHistory($id)
    {
        $chat = AiChatHistory::findOrFail($id);
        $chat->delete();

        return back()->with('success', "Chat session #CHAT-{$id} deleted successfully.");
    }
}

