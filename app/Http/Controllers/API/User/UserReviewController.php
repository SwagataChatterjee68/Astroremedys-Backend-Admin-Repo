<?php

namespace App\Http\Controllers\API\User;

use App\Http\Controllers\Controller;
use App\Models\AstrologerModel\Astrologer;
use App\Models\AstrologerModel\UserReview;
use App\Models\UserModel\User;
use App\Services\ReviewService;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Auth;

class UserReviewController extends Controller
{
    /** Authenticated user from the JWT (header or "token" field), or null. Never throws. */
    private function authUser(Request $req)
    {
        $fromMiddleware = $req->attributes->get('authenticated_user');
        if ($fromMiddleware) {
            return $fromMiddleware;
        }
        try {
            $auth = resolveUserAndToken($req);
        } catch (\Throwable $e) {
            return null;
        }
        return !empty($auth['status']) ? ($auth['user'] ?? null) : null;
    }

    private function unauthorized()
    {
        return response()->json(['error' => 'Unauthorized', 'status' => 401], 401);
    }

    private function fail(int $http, string $message, array $extra = [])
    {
        return response()->json(array_merge(['status' => $http, 'message' => $message, 'error' => true], $extra), $http);
    }

    //Add review
    public function addUserReview(Request $req, User $user, Astrologer $astrologer)
    {
        try {
            $user = $this->authUser($req);
            if (!$user) {
                return $this->unauthorized();
            }
            $id = (int) $user->id;

            // Product (astromall) review: unchanged behaviour, one review per customer per product.
            if ($req->filled('astromallProductId') && !$req->filled('service_type') && !$req->filled('astrologer_id')) {
                return $this->addProductReview($req, $id);
            }

            // Older app versions send no service_type / service_transaction_id: link the review to the customer's most
            // recent completed, not-yet-reviewed transaction with this astrologer (config reviews.legacy_autolink).
            if (!$req->filled('service_type') && !$req->filled('service_transaction_id') && $req->filled('astrologer_id')
                && is_numeric($req->astrologer_id) && config('reviews.legacy_autolink', true)) {
                $found = ReviewService::latestReviewableTransaction($id, (int) $req->astrologer_id);
                if (!$found) {
                    return $this->fail(422, 'You can review this astrologer after a completed session that you have not reviewed yet.', ['reason' => 'no_reviewable_transaction']);
                }
                $req->merge(['service_type' => $found[0], 'service_transaction_id' => $found[1]]);
            }

            // Astrologer review: always linked to one completed service transaction.
            $validator = Validator::make($req->all(), [
                'astrologer_id' => 'required|integer|min:1',
                'service_type' => 'required|string|in:' . implode(',', ReviewService::TYPES),
                'service_transaction_id' => 'required|integer|min:1',
                'rating' => 'required',
                'review' => 'required|string|max:' . ReviewService::MAX_REVIEW_LENGTH,
            ], [
                'service_type.in' => 'service_type must be one of: ' . implode(', ', ReviewService::TYPES) . '.',
            ]);
            if ($validator->fails()) {
                return response()->json(['error' => $validator->messages(), 'status' => 422, 'message' => $validator->errors()->first()], 422);
            }
            $rating = ReviewService::normalizeRating($req->rating);
            if ($rating === null) {
                return $this->fail(422, 'Rating must be between 1 and 5 (whole or half stars).');
            }
            $type = (string) $req->service_type;
            $txnId = (int) $req->service_transaction_id;
            $astrologerId = (int) $req->astrologer_id;

            if (!DB::table('astrologers')->where('id', $astrologerId)->exists()) {
                return $this->fail(404, 'Astrologer not found.');
            }

            $result = DB::transaction(function () use ($type, $txnId, $astrologerId, $id, $rating, $req) {
                // Row lock on the transaction serialises simultaneous submissions for it.
                $txn = ReviewService::findTransaction($type, $txnId, true);
                if (!$txn) {
                    return $this->fail(404, 'Service transaction not found.');
                }
                [$customerId, $txnAstrologerId] = ReviewService::parties($type, $txn);
                if ($customerId !== $id) {
                    return $this->fail(403, 'This service transaction does not belong to you.');
                }
                if ($txnAstrologerId !== $astrologerId) {
                    return $this->fail(422, 'This service transaction was not with the selected astrologer.');
                }
                [$eligible, $reason] = ReviewService::evaluate($type, $txn);
                if (!$eligible) {
                    return $this->fail(422, ReviewService::reasonMessage($reason), ['reason' => $reason]);
                }
                $existing = DB::table('user_reviews')->where('service_type', $type)->where('service_transaction_id', $txnId)->first(['id', 'isDelete']);
                if ($existing) {
                    // also when that review was deleted or hidden: one review per transaction
                    return $this->fail(409, 'You have already reviewed this service.', ['review_id' => (int) $existing->id]);
                }
                return UserReview::create([
                    'userId' => $id,
                    'astrologerId' => $astrologerId,
                    'service_type' => $type,
                    'service_transaction_id' => $txnId,
                    'rating' => $rating,
                    'review' => trim((string) $req->review),
                    'isPublic' => $req->isPublic, // stored as sent, exactly as before (meaning not confirmed; never read by the backend)
                    'createdBy' => $id,
                    'modifiedBy' => $id,
                ]);
            });

            if ($result instanceof \Illuminate\Http\JsonResponse) {
                return $result;
            }
            return response()->json([
                'message' => 'User review add sucessfully',
                'recordList' => $result,
                'status' => 200,
            ], 200);
        } catch (QueryException $e) {
            if (($e->errorInfo[1] ?? null) == 1062) { // unique index user_reviews_service_txn_unique
                $existing = DB::table('user_reviews')->where('service_type', $req->service_type)->where('service_transaction_id', (int) $req->service_transaction_id)->value('id');
                return $this->fail(409, 'You have already reviewed this service.', ['review_id' => $existing ? (int) $existing : null]);
            }
            \Illuminate\Support\Facades\Log::error('addUserReview failed', ['error' => class_basename($e)]);
            return $this->fail(500, 'Could not save the review. Please try again.');
        } catch (\Exception$e) {
            \Illuminate\Support\Facades\Log::error('addUserReview failed', ['error' => class_basename($e)]);
            return response()->json([
                'error' => false,
                'message' => 'Could not save the review. Please try again.',
                'status' => 500,
            ], 500);
        }
    }

    /** Astromall product review (legacy behaviour, now keyed by product so several products can be reviewed). */
    private function addProductReview(Request $req, int $userId)
    {
        $validator = Validator::make($req->all(), [
            'astromallProductId' => 'required|integer|min:1',
            'rating' => 'required',
            'review' => 'required|string|max:' . ReviewService::MAX_REVIEW_LENGTH,
        ]);
        if ($validator->fails()) {
            return response()->json(['error' => $validator->messages(), 'status' => 422, 'message' => $validator->errors()->first()], 422);
        }
        $rating = ReviewService::normalizeRating($req->rating);
        if ($rating === null) {
            return $this->fail(422, 'Rating must be between 1 and 5 (whole or half stars).');
        }
        $userReview = UserReview::updateOrCreate(
            ['userId' => $userId, 'astromallProductId' => (int) $req->astromallProductId, 'astrologerId' => null],
            ['rating' => $rating, 'review' => trim((string) $req->review), 'createdBy' => $userId, 'modifiedBy' => $userId, 'isPublic' => $req->isPublic]
        );
        return response()->json([
            'message' => 'User review add sucessfully',
            'recordList' => $userReview,
            'status' => 200,
        ], 200);
    }

    // //Get a user review

    public function getUserReview()
    {
        try {
            $userReview = DB::table('user_reviews')
                ->join('users', 'user_reviews.userId', '=', 'users.id')
                ->join('astromall_products', 'user_reviews.astromallProductId', '=', 'astromall_products.id')
                ->select('users.name', 'users.profile')
                ->get();
            return response()->json([
                'recordList' => $userReview,
                'status' => 200,
            ], 200);
        } catch (\Exception$e) {
            return response()->json([
                'error' => false,
                'message' => $e->getMessage(),
                'status' => 500,
            ], 500);
        }
    }

    public function getAstrologerUserReview(Request $req)
    {
        try {
            $user = $this->authUser($req);
            if (!$user) {
                return $this->unauthorized();
            }
            $id = $user->id;

            // Customer reviews only (inner join on users, as in production: admin-added reviews, which have no userId,
            // stay excluded from this list for the initial rollout). Visible ones only; newest first.
            // Request parameter: astrologer_id only (no astrologerId fallback).
            $query = ReviewService::scopeVisible(DB::table('user_reviews as urv'), 'urv')
                ->join('users as u', 'u.id', '=', 'urv.userId')
                ->where('urv.astrologerId', '=', $req->astrologer_id)
                ->select('urv.*', 'u.name as userName', 'u.profile')
                ->orderBy('urv.id', 'DESC');
            $totalRecords = (clone $query)->count();
            if (is_numeric($req->startIndex) && (int) $req->startIndex >= 0 && (int) $req->fetchRecord > 0) {
                $query->skip((int) $req->startIndex)->take(min(100, (int) $req->fetchRecord));
            }
            $reviews = ReviewService::forPublicList($query->get());

            $blockReview = DB::table('blockuserreview')
                ->where('userId', '=', $id)
                ->where('isBlocked', '=', true)
                ->get();
            $review = [];
            if ($blockReview && count($blockReview) > 0) {
                for ($i = 0; $i < count($reviews); $i++) {
                    $reviewId = $reviews[$i]->id;
                    $block = array_filter(json_decode(json_encode($blockReview)), function ($event) use ($reviewId) {
                        return $event->reviewId == $reviewId;
                    });
                    if (!$block) {
                        array_push($review, $reviews[$i]);
                    }
                }
            } else {
                $review = $reviews;
            }

            return response()->json([
                'recordList' => $review,
                'totalRecords' => $totalRecords,
                'status' => 200,
            ], 200);
        } catch (\Exception$e) {
            \Illuminate\Support\Facades\Log::error('getAstrologerUserReview failed', ['error' => class_basename($e)]);
            return response()->json([
                'error' => false,
                'message' => 'Could not load reviews.',
                'status' => 500,
            ], 500);
        }
    }

    public function getUserHistoryReview(Request $req)
    {
        {
            try {
                $astrologerUserReview = ReviewService::scopeVisible(DB::table('user_reviews as ur'), 'ur')
                    ->join('users', 'ur.userId', '=', 'users.id')
                    ->join('astrologers', 'ur.astrologerId', '=', 'astrologers.id')
                    ->where('ur.astrologerId', '=', $req->astrologerId);
                if ($req->userId) {
                    $astrologerUserReview = $astrologerUserReview->where('ur.userId', '=', $req->userId);
                }
                $astrologerUserReview = $astrologerUserReview->select('users.name', 'users.profile', 'ur.*')->orderBy('ur.id', 'DESC');
                $astrologerUserReview = ReviewService::forPublicList($astrologerUserReview->get());
                return response()->json([
                    'recordList' => $astrologerUserReview,
                    'status' => 200,
                ], 200);
            } catch (\Exception$e) {
                return response()->json([
                    'error' => false,
                    'message' => $e->getMessage(),
                    'status' => 500,
                ], 500);
            }
        }

    }

    //Update user review (owner only; rating / review / isPublic only — the astrologer and transaction never change)
    public function updateUserReview(Request $req, $id)
    {
        try {
            $user = $this->authUser($req);
            if (!$user) {
                return $this->unauthorized();
            }
            $userId = (int) $user->id;
            $validator = Validator::make($req->all(), [
                'review' => 'sometimes|required|string|max:' . ReviewService::MAX_REVIEW_LENGTH,
                'rating' => 'sometimes|required',
            ]);
            if ($validator->fails()) {
                return response()->json(['error' => $validator->messages(), 'status' => 422, 'message' => $validator->errors()->first()], 422);
            }
            $userReview = UserReview::find($id);
            if (!$userReview || (int) $userReview->isDelete === 1) {
                return response()->json([
                    'message' => 'User review is not found',
                    'status' => 404,
                ], 404);
            }
            if ((int) $userReview->userId !== $userId) {
                return $this->fail(403, 'You can only edit your own review.');
            }
            if ($req->has('rating')) {
                $rating = ReviewService::normalizeRating($req->rating);
                if ($rating === null) {
                    return $this->fail(422, 'Rating must be between 1 and 5 (whole or half stars).');
                }
                $userReview->rating = $rating;
            }
            if ($req->has('review')) {
                $userReview->review = trim((string) $req->review);
            }
            if ($req->has('isPublic')) {
                $userReview->isPublic = $req->isPublic; // stored as sent, exactly as before
            }
            $userReview->modifiedBy = $userId;
            $userReview->update();
            return response()->json([
                'message' => 'User review update sucessfully',
                'recordList' => $userReview,
                'status' => 200,
            ], 200);
        } catch (\Exception$e) {
            \Illuminate\Support\Facades\Log::error('updateUserReview failed', ['error' => class_basename($e)]);
            return response()->json([
                'error' => false,
                'message' => 'Could not update the review.',
                'status' => 500,
            ], 500);
        }
    }

    //Delete user review (owner only; admins delete through the admin panel)
    public function deleteUserReview(Request $req, $id)
    {
        try {
            $user = $this->authUser($req);
            if (!$user) {
                return $this->unauthorized();
            }
            $userReview = UserReview::find($id);
            if (!$userReview) {
                return response()->json([
                    'message' => 'User review is not found',
                    'status' => 404,
                ], 404);
            }
            if ((int) $userReview->userId !== (int) $user->id) {
                return $this->fail(403, 'You can only delete your own review.');
            }
            if (!empty($userReview->service_type)) {
                // Transaction-linked review: soft delete. The row keeps its (service_type, service_transaction_id),
                // so the unique index still blocks a second review of the same transaction (one review per transaction).
                if ((int) $userReview->isDelete !== 1) {
                    DB::table('user_reviews')->where('id', $userReview->id)->update(['isDelete' => 1, 'modifiedBy' => $user->id, 'updated_at' => now()]);
                }
            } else {
                $userReview->delete(); // legacy / product reviews: unchanged behaviour
            }
            return response()->json([
                'message' => 'User review delete Sucessfully',
                'status' => 200,
            ], 200);
        } catch (\Exception$e) {
            return response()->json([
                'error' => false,
                'message' => 'Could not delete the review.',
                'status' => 500,
            ], 500);
        }
    }

    // Astrologer reply: only the astrologer the review is about
    public function replyAstrologerReview(Request $req)
    {
        try {
            $user = $this->authUser($req);
            if (!$user) {
                return $this->unauthorized();
            }
            $validator = Validator::make($req->only('reviewId', 'reply'), [
                'reviewId' => 'required|integer|min:1',
                'reply' => 'required|string|max:' . ReviewService::MAX_REPLY_LENGTH,
            ]);
            if ($validator->fails()) {
                return response()->json(['error' => $validator->messages(), 'status' => 400, 'message' => $validator->errors()->first()], 400);
            }
            $callerAstrologerId = DB::table('astrologers')->where('userId', $user->id)->where('isDelete', 0)->value('id');
            if (!$callerAstrologerId) {
                return $this->fail(403, 'Only astrologers can reply to reviews.');
            }
            $review = UserReview::find($req->reviewId);
            if (!$review || (int) $review->isDelete === 1) {
                return $this->fail(404, 'Review not found.');
            }
            if ((int) $review->astrologerId !== (int) $callerAstrologerId) {
                return $this->fail(403, 'You can only reply to reviews of your own profile.');
            }
            $review->reply = trim((string) $req->reply);
            $review->update();
            return response()->json([
                'message' => 'reply Successfully',
                'status' => 200,
            ], 200);
        } catch (\Exception$e) {
            return response()->json([
                'message' => 'Could not save the reply.',
                'status' => 500,
                'error' => false,
            ], 500);
        }
    }

    // Customer hides / reports a review for themself
    public function blockUserReview(Request $req)
    {
        try {
            $user = $this->authUser($req);
            if (!$user) {
                return $this->unauthorized();
            }
            $id = $user->id;
            $validator = Validator::make($req->only('id'), ['id' => 'required|integer|min:1']);
            if ($validator->fails()) {
                return response()->json(['error' => $validator->messages(), 'status' => 400, 'message' => $validator->errors()->first()], 400);
            }
            $userReview = DB::table('user_reviews')->where('id', '=', $req->id)->first();
            if (!$userReview || (int) $userReview->isDelete === 1) {
                return $this->fail(404, 'Review not found.');
            }
            $data = array(
                'userId' => $id,
                'isBlocked' => $req->isBlocked,
                'isReported' => $req->isReported,
                'reviewId' => $req->id,
            );
            $existing = DB::table('blockuserreview')->where('userId', $id)->where('reviewId', $req->id)->value('id');
            if ($existing) {
                DB::table('blockuserreview')->where('id', $existing)->update($data);
            } else {
                DB::table('blockuserreview')->insert($data);
            }
            return response()->json([
                'message' => 'User review Block Successfully',
                'status' => 200,
                'recordList' => $userReview->astrologerId ? $userReview->astrologerId : $userReview->astromallProductId,
            ], 200);
        } catch (\Exception$e) {
            return response()->json([
                'error' => false,
                'message' => 'Could not update the review.',
                'status' => 500,
            ], 500);
        }
    }

    public function getBlockReview(Request $req)
    {
        try {
            $user = $this->authUser($req);
            if (!$user) {
                return $this->unauthorized();
            }
            $id = $user->id;
            $reviews = ReviewService::scopeVisible(DB::table('user_reviews as ur'), 'ur')
                ->join('users as u', 'u.id', '=', 'ur.userId')
                ->where('astromallProductId', '=', $req->astromallProductId)
                ->select('ur.*', 'u.name as userName', 'u.profile')
                ->orderBy('ur.id', 'DESC')
                ->get();
            $blockReview = DB::table('blockuserreview')
                ->where('userId', '=', $id)
                ->get();
            $review = [];
            if ($blockReview && count($blockReview) > 0) {
                for ($i = 0; $i < count($reviews); $i++) {
                    $reviewId = $reviews[$i]->id;
                    $block = array_filter(json_decode(json_encode($blockReview)), function ($event) use ($reviewId) {
                        return $event->reviewId == $reviewId;
                    });
                    if (!$block) {
                        array_push($review, $reviews[$i]);
                    }
                }
            } else {
                $review = $reviews;
            }
            return response()->json([
                'message' => 'Get User review Successfully',
                'status' => 200,
                'recordList' => $review,
            ], 200);
        } catch (\Exception$e) {
            return response()->json([
                'error' => false,
                'message' => $e->getMessage(),
                'status' => 500,
            ], 500);
        }
    }

    public function getAstrologerBlockReview(Request $req)
    {
        try {
            if (!Auth::guard('api')->user()) {
                return response()->json(['error' => 'Unauthorized', 'status' => 401], 401);
            } else {
                $id = Auth::guard('api')->user()->id;
            }
            $reviews = DB::table('user_reviews')
                ->join('users', 'users.id', '=', 'user_reviews.userId')
                ->where('astrologerId', '=', $req->astrologerId)
                ->select('user_reviews.*', 'users.name as userName', 'users.profile')
                ->get();
            $blockReview = DB::table('blockuserreview')
                ->where('userId', '=', $id)
                ->get();
            $review = [];
            if ($blockReview && count($blockReview) > 0) {
                for ($i = 0; $i < count($reviews); $i++) {
                    $reviewId = $reviews[$i]->id;
                    $block = array_filter(json_decode(json_encode($blockReview)), function ($event) use ($reviewId) {
                        return $event->reviewId == $reviewId;
                    });
                    if (!$block) {
                        array_push($review, $reviews[$i]);
                    }
                }
            } else {
                $review = $reviews;
            }
            return response()->json([
                'message' => 'Get User review Successfully',
                'status' => 200,
                'recordList' => $review,
            ], 200);
        } catch (\Exception$e) {
            return response()->json([
                'error' => false,
                'message' => $e->getMessage(),
                'status' => 500,
            ], 500);
        }
    }

    // Admin only (route: api.auth + api.admin)
    public function getAstrologerUserReviewForAdmin(Request $req)
    {
        try {
            $reviews = DB::table('user_reviews')
                ->leftJoin('users', 'users.id', '=', 'user_reviews.userId')
                ->join('astrologers', 'astrologers.id', '=', 'user_reviews.astrologerId')
                ->select('user_reviews.*', DB::raw('IFNULL(users.name, user_reviews.user_name) as userName'), 'users.profile', 'users.contactNo', 'astrologers.name as astrologerName', 'astrologers.contactNo as astrologerContactNo')
                ->whereNotNull('user_reviews.astrologerId')
                ->orderBy('user_reviews.id', 'DESC');
            $reviewsCount = $reviews->count();
            if (is_numeric($req->startIndex) && (int) $req->startIndex >= 0 && (int) $req->fetchRecord > 0) {
                $reviews->skip((int) $req->startIndex);
                $reviews->take((int) $req->fetchRecord);
            }
            return response()->json([
                'recordList' => $reviews->get(),
                'status' => 200,
                'totalRecords' => $reviewsCount,
            ], 200);
        } catch (\Exception$e) {
            return response()->json([
                'error' => false,
                'message' => $e->getMessage(),
                'status' => 500,
            ], 500);
        }
    }
}
