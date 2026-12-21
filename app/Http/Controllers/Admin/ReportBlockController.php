<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ReportBlockController extends Controller
{

    public $path;
    public $limit = 15;
    public $paginationStart;

    public function getReportBlock(Request $request)
    {
        try {
            if (Auth::guard('web')->check()) {
                $page = $request->page ? $request->page : 1;
                $paginationStart = ($page - 1) * $this->limit;
                $reviews = DB::table('user_reviews')
                    ->leftjoin('users', 'users.id', '=', 'user_reviews.userId')
                    ->join('astrologers', 'astrologers.id', '=', 'user_reviews.astrologerId')
                    ->select('user_reviews.*', 'users.name as userName', 'users.profile', 'users.contactNo', 'astrologers.name as astrologerName', 'astrologers.contactNo as astrologerContactNo')
                    ->whereNotNull('user_reviews.astrologerId')
                    ->where(fn($q) => $q->whereNull('user_reviews.isDelete')->orWhere('user_reviews.isDelete', 0)); // soft-deleted transaction reviews
                $reviewsCount = $reviews->count();
                 $astrologer = DB::table('astrologers')->where('isActive', '=', 1)->where('isDelete', '=', 0)->where('isVerified', '=', 1)->get();
                     $userdatas = DB::table('users as u')
                            ->join('user_roles', 'user_roles.userId', '=', 'u.id')
                            ->where('u.isDelete', '=', false)
                            ->where('user_roles.roleId', '=', 3)
                            ->select('u.name as userName','u.id as userId','u.contactNo as usercontactNo','u.email')
                            ->orderBy('u.id', 'DESC')
                            ->get();

                $reviews->skip($paginationStart);
                $reviews->take($this->limit);
                $reportBlocks = $reviews->get();
                $totalPages = ceil($reviewsCount / $this->limit);
                $totalRecords = $reviewsCount;
                $start = ($this->limit * ($page - 1)) + 1;
                $end = ($this->limit * ($page - 1)) + $this->limit < $totalRecords ? ($this->limit * ($page - 1)) + $this->limit : $totalRecords;
                return view('pages.reportBlock', compact('reportBlocks', 'totalPages', 'totalRecords', 'start', 'end', 'page','astrologer','userdatas'));
            } else {
                return redirect('/admin/login');
            }
        } catch (Exception $e) {
            return dd($e->getMessage());
        }
    }

    public function deleteReview(request $request)
    {
        try {
            if (Auth::guard('web')->check()) {
                $review = DB::table('user_reviews')->where('id', $request->del_id)->first();
                if ($review && !empty($review->service_type)) {
                    // transaction-linked review: soft delete keeps the one-review-per-transaction lock
                    DB::table('user_reviews')->where('id', $review->id)->update(['isDelete' => 1, 'modifiedBy' => Auth::id(), 'updated_at' => Carbon::now()]);
                } elseif ($review) {
                    DB::table('user_reviews')->where('id', $review->id)->delete(); // legacy / admin-added: unchanged
                }
                return redirect()->back();
            } else {
                return redirect('/admin/login');
            }

        } catch (Exception $e) {
            return dd($e->getMessage());
        }
    }

    public function addReviewfromAdmin(Request $req)
    {
            // Same rating policy as customer reviews: 1 to 5 in steps of 0.5
            $rating = \App\Services\ReviewService::normalizeRating($req->rating);
            $validator = \Illuminate\Support\Facades\Validator::make($req->all(), [
                'astrologerId' => 'required|integer|exists:astrologers,id',
                'user_name' => 'required|string|max:100',
                'review' => 'required|string|max:' . \App\Services\ReviewService::MAX_REVIEW_LENGTH,
                'rating' => 'required',
            ]);
            if ($validator->fails() || $rating === null) {
                $message = $validator->fails() ? $validator->errors()->first() : 'Rating must be between 1 and 5 (whole or half stars).';
                return redirect()->back()->withInput()->with('error', $message)->withErrors($validator->fails() ? $validator : ['rating' => $message]);
            }
            DB::table('user_reviews')->insert([
            'astrologerId' => (int) $req->astrologerId,
            'user_name' => trim((string) $req->user_name),
            'review' => trim((string) $req->review),
            'rating' => $rating,
            'created_at' => Carbon::now(),
            'updated_at' => Carbon::now(),
            'createdBy'=>Auth::id(),
            'modifiedBy'=>Auth::id()
    ]);


            return redirect()->back();
    }
}
