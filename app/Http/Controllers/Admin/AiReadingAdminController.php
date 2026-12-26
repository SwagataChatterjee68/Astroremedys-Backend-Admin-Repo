<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\UserModel\AiReadingOrder;
use App\Models\AdminModel\AiReadingBanner;
use App\Models\AdminModel\AiReadingContent;
use App\Jobs\ProcessAiReadingJob;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class AiReadingAdminController extends Controller
{
    /**
     * Orders & Reports Management Table
     */
    public function orders(Request $request)
    {
        $query = AiReadingOrder::with('user')->orderBy('id', 'DESC');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $cleanSearch = ltrim(preg_replace('/[^0-9]/', '', $search), '0');
                if ($cleanSearch !== '') {
                    $q->where('id', $cleanSearch);
                }
                $q->orWhereHas('user', function ($uq) use ($search) {
                    $uq->where('name', 'like', "%{$search}%")
                       ->orWhere('contactNo', 'like', "%{$search}%")
                       ->orWhere('email', 'like', "%{$search}%");
                });
            });
        }

        if ($request->filled('reading_type')) {
            $query->where('reading_type', $request->reading_type);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $orders = $query->paginate(15)->withQueryString();

        return view('pages.ai-reading.orders', compact('orders'));
    }

    /**
     * View or download generated PDF
     */
    public function viewPdf($id)
    {
        $order = AiReadingOrder::findOrFail($id);

        if (!$order->pdf_url) {
            return back()->with('error', 'PDF report has not been generated yet.');
        }

        $filename = basename(parse_url($order->pdf_url, PHP_URL_PATH));
        $filePath = public_path('storage/reports/' . $filename);
        \App\Helpers\MediaStorage::ensureLocal($filePath);
        if (!File::exists($filePath)) {
            $filePath = public_path($order->pdf_url);
        }

        if (!File::exists($filePath)) {
            return back()->with('error', 'PDF report file could not be found on server.');
        }

        return response()->file($filePath, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="AI_Report_' . $order->id . '.pdf"'
        ]);
    }

    /**
     * Regenerate AI analysis & PDF for an order
     */
    public function regenerate($id)
    {
        $order = AiReadingOrder::findOrFail($id);
        $order->update([
            'status' => 'processing',
            'ai_response_json' => null, // analyse the photo again
            'failure_reason' => null
        ]);

        ProcessAiReadingJob::dispatch($order->id)->afterResponse();

        return back()->with('success', "Order #AI-{$order->id} queued for regeneration successfully.");
    }

    /**
     * Refund an order to user wallet
     */
    public function refund(Request $request, $id)
    {
        $order = AiReadingOrder::findOrFail($id);

        if ($order->status === 'refunded') {
            return back()->with('error', 'This order has already been refunded.');
        }

        DB::beginTransaction();
        try {
            // Credit user wallet
            DB::table('user_wallets')->where('userId', $order->user_id)->increment('amount', $order->amount);

            // Log wallet transaction
            $walletTxId = DB::table('wallettransaction')->insertGetId([
                'userId' => $order->user_id,
                'amount' => $order->amount,
                'isCredit' => 1,
                'transactionType' => 'Refund',
                'description' => 'Admin manual refund for ' . ucfirst($order->reading_type) . ' Reading (#AI-' . $order->id . ')',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $order->update([
                'status' => 'refunded',
                'wallet_transaction_id' => $walletTxId,
                'failure_reason' => 'Manually refunded by admin'
            ]);

            DB::commit();
            return back()->with('success', "₹{$order->amount} refunded to user's wallet successfully.");
        } catch (\Throwable $e) {
            DB::rollBack();
            return back()->with('error', 'Refund failed: ' . $e->getMessage());
        }
    }

    /**
     * Delete an Order and its associated files
     */
    public function deleteOrder($id)
    {
        $order = AiReadingOrder::findOrFail($id);

        try {
            // Delete PDF file if exists
            if ($order->pdf_url) {
                $pdfName = basename(parse_url($order->pdf_url, PHP_URL_PATH));
                \App\Helpers\MediaStorage::delete(public_path('storage/reports/' . $pdfName));
            }

            // Delete uploaded photos if exists
            if ($order->right_hand_image) {
                \App\Helpers\MediaStorage::delete(public_path($order->right_hand_image));
            }
            if ($order->left_hand_image) {
                \App\Helpers\MediaStorage::delete(public_path($order->left_hand_image));
            }
            if ($order->face_image) {
                \App\Helpers\MediaStorage::delete(public_path($order->face_image));
            }

            $order->delete();

            return back()->with('success', "Order #AI-{$id} deleted successfully.");
        } catch (\Throwable $e) {
            return back()->with('error', 'Failed to delete order: ' . $e->getMessage());
        }
    }

    /**
     * Consolidated Single Settings & Management Page for Readers
     */
    public function settings(Request $request)
    {
        $flags = DB::table('systemflag')->pluck('value', 'name');

        $palmBanners = AiReadingBanner::where('banner_type', 'palm')->orderBy('display_order', 'ASC')->get();
        $faceBanners = AiReadingBanner::where('banner_type', 'face')->orderBy('display_order', 'ASC')->get();

        $palmContents = AiReadingContent::where('type', 'palm')->orderBy('display_order', 'ASC')->get();
        $faceContents = AiReadingContent::where('type', 'face')->orderBy('display_order', 'ASC')->get();

        return view('pages.ai-reading.settings', compact(
            'flags',
            'palmBanners',
            'faceBanners',
            'palmContents',
            'faceContents'
        ));
    }

    /**
     * Update General Settings, Pricing, API Key & Multiple Images in one form
     */
    public function updateSettings(Request $request)
    {
        $request->validate([
            'palmReadingPrice' => 'nullable|numeric|min:0',
            'faceReadingPrice' => 'nullable|numeric|min:0',
            'isPalmReadingActive' => 'nullable|in:0,1',
            'isFaceReadingActive' => 'nullable|in:0,1',
            'aiVisionProvider' => 'nullable|in:gemini,openai',
            'aiVisionApiKey' => 'nullable|string',
            'palm_profile_image' => 'nullable|file|max:20480',
            'face_profile_image' => 'nullable|file|max:20480',
            'palm_images.*' => 'nullable|file|max:10240',
            'face_images.*' => 'nullable|file|max:10240',
        ]);

        $fields = [
            'palmReadingPrice',
            'faceReadingPrice',
            'isPalmReadingActive',
            'isFaceReadingActive',
            'palmReadingSubtitle',
            'faceReadingSubtitle',
            'aiVisionProvider',
            'aiVisionApiKey',
        ];

        foreach ($fields as $field) {
            if ($request->has($field)) {
                DB::table('systemflag')->updateOrInsert(
                    ['name' => $field],
                    ['value' => $request->input($field) ?? '', 'updated_at' => now()]
                );
            }
        }

        $uploadDir = public_path('storage/uploads/ai_reading/banners');
        if (!File::exists($uploadDir)) {
            File::makeDirectory($uploadDir, 0775, true, true);
        }

        $profileDir = public_path('storage/uploads/ai_reading/profiles');
        if (!File::exists($profileDir)) {
            File::makeDirectory($profileDir, 0775, true, true);
        }

        // Handle Palm Profile Avatar Upload
        if ($request->hasFile('palm_profile_image')) {
            $file = $request->file('palm_profile_image');
            if ($file && $file->isValid()) {
                $ext = $file->getClientOriginalExtension() ?: $file->guessExtension() ?: 'png';
                $fileName = 'palm_profile_' . time() . '_' . uniqid() . '.' . $ext;
                \App\Helpers\MediaStorage::move($file, $profileDir, $fileName);
                @chmod($profileDir . '/' . $fileName, 0664);
                $relPath = 'public/storage/uploads/ai_reading/profiles/' . $fileName;

                $oldPath = DB::table('systemflag')->where('name', 'palmReadingProfileImage')->value('value');
                if ($oldPath && \App\Helpers\MediaStorage::has(public_path($oldPath))) {
                    \App\Helpers\MediaStorage::delete(public_path($oldPath));
                }

                DB::table('systemflag')->updateOrInsert(
                    ['name' => 'palmReadingProfileImage'],
                    ['value' => $relPath, 'updated_at' => now()]
                );
            }
        }

        // Handle Face Profile Avatar Upload
        if ($request->hasFile('face_profile_image')) {
            $file = $request->file('face_profile_image');
            if ($file && $file->isValid()) {
                $ext = $file->getClientOriginalExtension() ?: $file->guessExtension() ?: 'png';
                $fileName = 'face_profile_' . time() . '_' . uniqid() . '.' . $ext;
                \App\Helpers\MediaStorage::move($file, $profileDir, $fileName);
                @chmod($profileDir . '/' . $fileName, 0664);
                $relPath = 'public/storage/uploads/ai_reading/profiles/' . $fileName;

                $oldPath = DB::table('systemflag')->where('name', 'faceReadingProfileImage')->value('value');
                if ($oldPath && \App\Helpers\MediaStorage::has(public_path($oldPath))) {
                    \App\Helpers\MediaStorage::delete(public_path($oldPath));
                }

                DB::table('systemflag')->updateOrInsert(
                    ['name' => 'faceReadingProfileImage'],
                    ['value' => $relPath, 'updated_at' => now()]
                );
            }
        }

        $uploadedCount = 0;

        // Handle Multiple Palm Banner Uploads
        if ($request->hasFile('palm_images')) {
            $files = $request->file('palm_images');
            if (!is_array($files)) {
                $files = [$files];
            }
            $currentOrder = AiReadingBanner::where('banner_type', 'palm')->max('display_order') ?? 0;
            foreach ($files as $file) {
                if (!$file || !$file->isValid()) continue;
                $currentOrder++;
                $ext = $file->getClientOriginalExtension() ?: $file->guessExtension() ?: 'jpg';
                $fileName = 'palm_banner_' . time() . '_' . uniqid() . '.' . $ext;
                \App\Helpers\MediaStorage::move($file, $uploadDir, $fileName);
                @chmod($uploadDir . '/' . $fileName, 0664);
                $relPath = 'public/storage/uploads/ai_reading/banners/' . $fileName;

                AiReadingBanner::create([
                    'banner_type' => 'palm',
                    'image' => $relPath,
                    'title' => 'Palm Banner ' . $currentOrder,
                    'display_order' => $currentOrder,
                    'is_active' => true,
                ]);
                $uploadedCount++;
            }
        }

        // Handle Multiple Face Banner Uploads
        if ($request->hasFile('face_images')) {
            $files = $request->file('face_images');
            if (!is_array($files)) {
                $files = [$files];
            }
            $currentOrder = AiReadingBanner::where('banner_type', 'face')->max('display_order') ?? 0;
            foreach ($files as $file) {
                if (!$file || !$file->isValid()) continue;
                $currentOrder++;
                $ext = $file->getClientOriginalExtension() ?: $file->guessExtension() ?: 'jpg';
                $fileName = 'face_banner_' . time() . '_' . uniqid() . '.' . $ext;
                \App\Helpers\MediaStorage::move($file, $uploadDir, $fileName);
                @chmod($uploadDir . '/' . $fileName, 0664);
                $relPath = 'public/storage/uploads/ai_reading/banners/' . $fileName;

                AiReadingBanner::create([
                    'banner_type' => 'face',
                    'image' => $relPath,
                    'title' => 'Face Banner ' . $currentOrder,
                    'display_order' => $currentOrder,
                    'is_active' => true,
                ]);
                $uploadedCount++;
            }
        }

        $msg = $uploadedCount > 0
            ? "{$uploadedCount} banner image(s) uploaded and settings saved successfully."
            : 'Settings updated successfully.';

        $activeTab = $request->input('active_tab');
        if ($activeTab) {
            return redirect()->to(route('admin.aiReadingSettings') . '#' . $activeTab)->with('success', $msg);
        }

        return back()->with('success', $msg);
    }

    /**
     * Delete an uploaded banner image
     */
    public function deleteBanner($id)
    {
        $banner = AiReadingBanner::findOrFail($id);
        if ($banner->image && \App\Helpers\MediaStorage::has(public_path($banner->image))) {
            \App\Helpers\MediaStorage::delete(public_path($banner->image));
        }
        $banner->delete();

        return back()->with('success', 'Banner image removed successfully.');
    }

    /**
     * Delete Palm or Face Profile Avatar image
     */
    public function deleteProfileImage($type)
    {
        $flagName = $type === 'face' ? 'faceReadingProfileImage' : 'palmReadingProfileImage';
        $oldPath = DB::table('systemflag')->where('name', $flagName)->value('value');
        if ($oldPath && \App\Helpers\MediaStorage::has(public_path($oldPath))) {
            \App\Helpers\MediaStorage::delete(public_path($oldPath));
        }
        DB::table('systemflag')->updateOrInsert(['name' => $flagName], ['value' => '', 'updated_at' => now()]);

        return back()->with('success', ucfirst($type) . ' Reading profile avatar reset to default.');
    }

    /**
     * Add a new Reveal Section (Heading + Description)
     */
    public function storeContent(Request $request)
    {
        $request->validate([
            'type' => 'required|in:palm,face',
            'title' => 'required|string|max:191',
            'description' => 'required|string',
            'display_order' => 'nullable|integer',
        ]);

        $maxOrder = AiReadingContent::where('type', $request->type)->max('display_order') ?? 0;

        AiReadingContent::create([
            'type' => $request->type,
            'card_key' => Str::slug($request->title, '_'),
            'title' => $request->title,
            'description' => $request->description,
            'display_order' => $request->display_order ?? ($maxOrder + 1),
            'is_active' => true,
        ]);

        return back()->with('success', 'New reveal description section added successfully.');
    }

    /**
     * Update an existing Reveal Section
     */
    public function updateContent(Request $request, $id)
    {
        $request->validate([
            'title' => 'required|string|max:191',
            'description' => 'required|string',
            'display_order' => 'nullable|integer',
            'is_active' => 'required|in:0,1',
        ]);

        $content = AiReadingContent::findOrFail($id);
        $content->update([
            'title' => $request->title,
            'description' => $request->description,
            'display_order' => $request->display_order ?? $content->display_order,
            'is_active' => (bool)$request->is_active,
        ]);

        return back()->with('success', 'Reveal section updated successfully.');
    }

    /**
     * Delete a Reveal Section
     */
    public function deleteContent($id)
    {
        $content = AiReadingContent::findOrFail($id);
        $content->delete();

        return back()->with('success', 'Reveal section deleted successfully.');
    }
}
