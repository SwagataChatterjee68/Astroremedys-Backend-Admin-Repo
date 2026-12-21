<?php

namespace App\Services;

use App\Models\AstrologerModel\Blog;
use App\Models\BlogView;
use Illuminate\Support\Facades\DB;

class BlogViewService
{
    public function recordView($blogId, $userId, $sessionId, $ipAddress)
    {
        if (!$userId && !$sessionId) {
            // Cannot reliably identify unique user without blocking innocent users sharing an IP
            return false;
        }

        return DB::transaction(function () use ($blogId, $userId, $sessionId, $ipAddress) {
            // 1. Lock the blog record. This serializes all concurrent requests for this specific blog.
            $blog = Blog::where('id', $blogId)->lockForUpdate()->first();
            
            if (!$blog) {
                return false;
            }

            // 2. Check existence after acquiring the lock
            $query = BlogView::where('blog_id', $blogId);
            if ($userId) {
                $query->where('user_id', $userId);
            } else {
                $query->where('session_id', $sessionId);
            }

            if (!$query->exists()) {
                // 3. Create record and increment safely
                BlogView::create([
                    'blog_id' => $blogId,
                    'user_id' => $userId,
                    'session_id' => $sessionId,
                    'ip_address' => $ipAddress,
                ]);

                $blog->viewer = $blog->viewer + 1;
                $blog->save();
                
                return true;
            }

            return false;
        });
    }
}
