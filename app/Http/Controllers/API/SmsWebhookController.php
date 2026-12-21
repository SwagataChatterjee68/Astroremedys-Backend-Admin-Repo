<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class SmsWebhookController extends Controller
{
    public function handleWebhook(Request $request)
    {
        // 1. Authentication Check
        $expectedKey = env('FAST2SMS_WEBHOOK_SECRET');
        
        // Servers like Nginx often strip headers with underscores by default. 
        // To fix the 401 error in the Fast2SMS test panel without changing server config, 
        // we can check the URL for a secret parameter.
        $receivedKey = $request->header('webhook_secret_key') 
                    ?: $request->header('webhook-secret-key') 
                    ?: $request->header('authorization')
                    ?: $request->query('secret'); // <-- Added this fallback!

        if (!$expectedKey || $receivedKey !== $expectedKey) {
            Log::warning('Unauthorized Fast2SMS webhook attempt.', [
                'ip' => $request->ip(),
                'received_key' => $receivedKey
            ]);
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        // This will capture the exact JSON response you provided
        $data = $request->all();

        // Logging the response to storage/logs/laravel.log so you can check it
        Log::info('Fast2SMS Webhook Received:', $data);

        // You can check the status like this:
        if (isset($data['status'])) {
            if ($data['status'] == 'DELIVERED') {
                // Logic for delivered SMS
            } elseif ($data['status'] == 'FAILED') {
                // Logic for failed SMS
            }
        }

        // Fast2SMS expects a 200 OK response from your webhook
        return response()->json(['status' => 'success', 'message' => 'Webhook received'], 200);
    }
}
