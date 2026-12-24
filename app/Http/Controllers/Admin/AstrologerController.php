<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminModel\DegreeOrDiploma;
use App\Models\AdminModel\FulltimeJob;
use App\Models\AdminModel\HighestQualification;
use App\Models\AstrologerDocument;
use App\Models\AdminModel\Language;
use App\Models\AdminModel\MainSourceOfBusiness;
use App\Models\AdminModel\TravelCountry;
use App\Models\Astrologer;
use App\Models\PujaOrder;
use App\Models\AstrologerModel\AstrologerAvailability;
use App\Models\AstrologerModel\AstrologerCategory;
use App\Models\AstrologerModel\AstrologerGift;
use App\Models\AstrologerModel\AstrologerAssistant;
use App\Models\AstrologerModel\Skill;
use App\Models\User;
use App\Models\UserModel\UserRole;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use PDF;
use Response;
use App\Models\Country;
use App\Models\UserModel\CallRequest;
use App\Models\UserModel\ChatRequest;
use App\Models\UserModel\UserReport;
use App\Models\WalletTransaction;
use App\Models\ProfileBoosted;
use Exception;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use App\Models\EmailTemplate;
use Illuminate\Support\Facades\Mail;
use App\Helpers\StorageHelper;


class AstrologerController extends Controller
{
    //Get Customer
    public $user;
    public $limit = 15;
    public $paginationStart;
    public $path;


    public function getAstrologer(Request $req)
    {
        try {
            if (Auth::guard('web')->check()) {
                $page = $req->page ?? 1;
                $paginationStart = ($page - 1) * $this->limit;
                $searchString = $req->searchString ?? null;

                $astrologers = Astrologer::where('isDelete', false)->where('isVerified', 1);
                // dd($astrologers);
                if ($searchString) {
                    $astrologers->where(function ($query) use ($searchString) {
                        $query->where('name', 'LIKE', '%' . $searchString . '%')
                            ->orWhere('contactNo', 'LIKE', '%' . $searchString . '%');
                    });
                }

                  // Clone query for counting records
                  $countQuery = clone $astrologers;
                  // Date filter
                  $from_date = $req->from_date ?? null;
                  $to_date = $req->to_date ?? null;

                  if ($from_date && $to_date) {
                      $astrologers->whereBetween('created_at', [$from_date . ' 00:00:00', $to_date . ' 23:59:59']);
                      $countQuery->whereBetween('created_at', [$from_date . ' 00:00:00', $to_date . ' 23:59:59']);
                  } elseif ($from_date) {
                      $astrologers->where('created_at', '>=', $from_date . ' 00:00:00');
                      $countQuery->where('created_at', '>=', $from_date . ' 00:00:00');
                  } elseif ($to_date) {
                      $astrologers->where('created_at', '<=', $to_date . ' 23:59:59');
                      $countQuery->where('created_at', '<=', $to_date . ' 23:59:59');
                  }


                $astrologerCount = $astrologers->count();
                $astrologers = $astrologers->orderBy('id', 'DESC')
                    ->skip($paginationStart)
                    ->take($this->limit)
                    ->get();

                if ($astrologers->isNotEmpty()) {
                    foreach ($astrologers as $astrologer) {
                        $avgRating = \App\Services\ReviewService::scopeVisible(DB::table('user_reviews'))
                            ->where('astrologerId', $astrologer->id)
                            ->avg('rating');

                        $astrologer->rating = $avgRating ?: 0;

                        $astrologer->totalCallRequest = DB::table('callrequest')
                            ->where('astrologerId', $astrologer->id)
                            ->count();

                        $astrologer->totalChatRequest = DB::table('chatrequest')
                            ->where('astrologerId', $astrologer->id)
                            ->count();
                    }
                }

                $totalPages = ceil($astrologerCount / $this->limit);
                $totalRecords = $astrologerCount;
                $start = ($this->limit * ($page - 1)) + 1;
                $end = min(($this->limit * $page), $totalRecords);

                return view('pages.astrologer-list', compact('astrologers', 'searchString', 'totalPages', 'totalRecords', 'start', 'end', 'page','from_date', 'to_date'));
            } else {
                return redirect('/admin/login');
            }
        } catch (Exception $e) {
            return back()->with('error',$e->getMessage());
        }
    }

    public function editTotalOrder(Request $request)
    {
        $astroId = $request->input('id');
        $totalOrder = $request->input('totalOrder');

        $astro = Astrologer::find($astroId);
        // dd($totalOrder);
        $astro->totalOrder = $totalOrder;
        $astro->save();

        return redirect()->back()->with('status', 'Status updated successfully!');
    }


    public function getAstrologerPendingRequest(Request $req)
    {
        try {
            if (Auth::guard('web')->check()) {
                $page = $req->page ? $req->page : 1;
                $paginationStart = ($page - 1) * $this->limit;
                $astrologers = Astrologer::query();
                $astrologers = $astrologers->where('isDelete', '=', false)->where('isVerified', 0);
                $searchString = $req->searchString ? $req->searchString : null;
                if ($req->searchString) {
                    $astrologers = $astrologers->where(function ($q) use ($searchString) {
                        $q->where('astrologers.name', 'LIKE', '%' . $searchString . '%')
                            ->orWhere('astrologers.contactNo', 'LIKE', '%' . $searchString . '%');
                    });
                }
                // Clone query for counting records
                $countQuery = clone $astrologers;
                // Date filter
                $from_date = $req->from_date ?? null;
                $to_date = $req->to_date ?? null;

                if ($from_date && $to_date) {
                    $astrologers->whereBetween('created_at', [$from_date . ' 00:00:00', $to_date . ' 23:59:59']);
                    $countQuery->whereBetween('created_at', [$from_date . ' 00:00:00', $to_date . ' 23:59:59']);
                } elseif ($from_date) {
                    $astrologers->where('created_at', '>=', $from_date . ' 00:00:00');
                    $countQuery->where('created_at', '>=', $from_date . ' 00:00:00');
                } elseif ($to_date) {
                    $astrologers->where('created_at', '<=', $to_date . ' 23:59:59');
                    $countQuery->where('created_at', '<=', $to_date . ' 23:59:59');
                }



                $astrologerCount = $astrologers->count();
                $astrologers = $astrologers->orderBy('id', 'DESC');
                $astrologers->skip($paginationStart);
                $astrologers->take($this->limit);

                $astrologers = $astrologers->get();

                if ($astrologers && count($astrologers) > 0) {
                    foreach ($astrologers as $astro) {
                        $review = \App\Services\ReviewService::scopeVisible(DB::table('user_reviews'))
                            ->where('astrologerId', '=', $astro->id)
                            ->get();
                        if ($review && count($review) > 0) {
                            $avgRating = 0;
                            foreach ($review as $re) {
                                $avgRating += $re->rating;
                            }
                            $avgRating = $avgRating / count($review);
                            $astro['rating'] = $avgRating;
                        }
                        $totalCall = DB::table('callrequest')
                            ->where('astrologerId', '=', $astro['id'])
                            ->count();
                        $astro['totalCallRequest'] = $totalCall;
                        $totalChat = DB::table('chatrequest')
                            ->where('astrologerId', '=', $astro['id'])
                            ->count();
                        $astro['totalChatRequest'] = $totalChat;
                    }
                }
                $totalPages = ceil($astrologerCount / $this->limit);
                $totalRecords = $astrologerCount;
                $start = ($this->limit * ($page - 1)) + 1;
                $end = ($this->limit * ($page - 1)) + $this->limit < $totalRecords
                ? ($this->limit * ($page - 1)) + $this->limit : $totalRecords;
                return view('pages.pending-astrologer-list',
                    compact('astrologers', 'searchString', 'totalPages', 'totalRecords', 'start', 'end', 'page'));
            } else {
                return redirect('/admin/login');
            }
        } catch (Exception $e) {
           return back()->with('error',$e->getMessage());
        }
    }

    public function deleteUser($id)
    {try {
        $this->path = env('API_URL');
        $response = Http::post($this->path . '/user/delete/' . $id);
        $response->getStatusCode();
        $response = $response->getBody();
        $responseData = json_decode($response, true);
        return dd($responseData);
    } catch (Exception $e) {
        return back()->with('error',$e->getMessage());
    }
    }

    public function verifiedAstrologerApi(Request $request)
{
    try {
        $eid = $request->filed_id;

        $astrologer = Astrologer::find($eid);
        if (!$astrologer) {
            return response()->json([
                'success' => false,
                'message' => 'Astrologer not found'
            ], 200);
        }

        $astrologer->isVerified = !$astrologer->isVerified;
        $astrologer->update();

        $verifyStatus = $astrologer->isVerified ? 'Verified' : 'Unverified';
        $astrologerName = $astrologer->name;

        $logo = DB::table('systemflag')->where('name', 'AdminLogo')->select('value')->first();

        $verify = EmailTemplate::where('name', 'verify')->first();
        $unverify = EmailTemplate::where('name', 'unverify')->first();

        if ($verifyStatus === 'Verified' && $verify) {
            $body = str_replace(
                ['{{$username}}','{{$logo}}'],
                [$astrologerName, asset($logo->value)],
                $verify->description
            );

            Mail::send([], [], function ($message) use ($astrologer, $verify, $body) {
                $message->to($astrologer->email)
                        ->subject($verify->subject)
                        ->html(html_entity_decode($body));
            });
        }

        if ($verifyStatus === 'Unverified' && $unverify) {
            $body = str_replace(
                ['{{$username}}','{{$logo}}'],
                [$astrologerName, asset($logo->value)],
                $unverify->description
            );

            Mail::send([], [], function ($message) use ($astrologer, $unverify, $body) {
                $message->to($astrologer->email)
                        ->subject($unverify->subject)
                        ->html(html_entity_decode($body));
            });
        }

        return response()->json([
            'success' => true,
            'status' => $verifyStatus
        ], 200);

    } catch (\Exception $e) {
        return response()->json([
            'success' => false,
            'message' => $e->getMessage()
        ], 200);
    }
}



    public function astrologerDetail()
    {
        return view('pages.astrologer-detail');
    }

    public function astrologerDetailApi(Request $req, $id)
    {

        try {
            if (Auth::guard('web')->check()) {
                $astrologer = DB::table('astrologers')
                    ->where('id', '=', $req->id)
                    ->get();
                if ($astrologer) {
                    $astrologer[0]->allSkill = array_map('intval', explode(',', $astrologer[0]->allSkill));
                    $astrologer[0]->primarySkill = array_map('intval', explode(',', $astrologer[0]->primarySkill));
                    $astrologer[0]->languageKnown = array_map('intval', explode(',', $astrologer[0]->languageKnown));
                    $astrologer[0]->astrologerCategoryId = array_map('intval', explode(',', $astrologer[0]->astrologerCategoryId));
                    $allSkill = DB::table('skills')
                        ->whereIn('id', $astrologer[0]->allSkill)
                        ->select('name', 'id')
                        ->get();
                    $primarySkill = DB::table('skills')
                        ->whereIn('id', $astrologer[0]->primarySkill)
                        ->select('name', 'id')
                        ->get();
                    $languageKnown = DB::table('languages')
                        ->whereIn('id', $astrologer[0]->languageKnown)
                        ->select('languageName', 'id')
                        ->get();
                    $category = DB::table('astrologer_categories')
                        ->whereIn('id', $astrologer[0]->astrologerCategoryId)
                        ->select('name', 'id')
                        ->get();
                    $astrologer[0]->allSkill = $allSkill;
                    $astrologer[0]->primarySkill = $primarySkill;
                    $astrologer[0]->languageKnown = $languageKnown;
                    $astrologer[0]->astrologerCategoryId = $category;
                    $astrologerAvailability = DB::table('astrologer_availabilities')
                        ->where('astrologerId', '=', $req->id)
                        ->get();
                    if ($astrologerAvailability && count($astrologerAvailability) > 0) {
                        $day = [];
                        $working = [];
                        $day = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
                        foreach ($day as $days) {
                            $day = array(
                                'day' => $days,
                            );
                            $currentday = $days;
                            $result = array_filter(json_decode($astrologerAvailability), function ($event) use ($currentday) {
                                return $event->day === $currentday;
                            });
                            $ti = [];

                            foreach ($result as $available) {
                                $time = array(
                                    'fromTime' => $available->fromTime,
                                    'toTime' => $available->toTime,
                                );
                                array_push($ti, $time);

                            }
                            $weekDay = array(
                                'day' => $days,
                                'time' => $ti,
                            );
                            array_push($working, $weekDay);
                        }
                        $astrologer[0]->astrologerAvailability = $working;
                    } else {
                        $astrologer[0]->astrologerAvailability = [];
                    }

                    $chatHistory = ChatRequest::join('users', 'users.id', '=', 'chatrequest.userId')
                        ->join('astrologers', 'astrologers.id', '=', 'chatrequest.astrologerId')
                        ->select('chatrequest.*', 'users.name', 'users.contactNo', 'users.profile', 'astrologers.name as astrologerName', 'astrologers.charge')
                        ->where('chatrequest.astrologerId', '=', $req->id)
                        ->orderBy('chatrequest.id', 'DESC')
                        ->get();
                    $callHistory = CallRequest::join('users', 'users.id', '=', 'callrequest.userId')
                        ->join('astrologers', 'astrologers.id', '=', 'callrequest.astrologerId')
                        ->select('callrequest.*', 'users.name', 'users.contactNo', 'users.profile', 'astrologers.name as astrologerName', 'astrologers.charge')
                        ->where('callrequest.astrologerId', '=', $req->id)
                        ->orderBy('callrequest.id', 'DESC')
                        ->get();

                     $wallet = WalletTransaction::leftjoin('order_request', 'order_request.id', '=', 'wallettransaction.orderId')
                        ->leftjoin('users', 'users.id', '=', 'order_request.userId')
                        ->leftJoin('users as user_wallet', 'user_wallet.id', '=', 'wallettransaction.createdBy')
                        ->select('wallettransaction.*', 'users.name', 'order_request.totalMin','user_wallet.name as productRefName')
                        ->where('wallettransaction.userId', '=', $astrologer[0]->userId)
                        ->orderBy('wallettransaction.id', 'DESC')
                        ->get();


                    $review = \App\Services\ReviewService::scopeVisible(DB::table('user_reviews'))
                        ->join('users as u', 'u.id', '=', 'user_reviews.userId')
                        ->where('astrologerId', '=', $req->id)
                        ->select('user_reviews.*', 'u.name as userName', 'u.profile')
                        ->orderBy('user_reviews.id', 'DESC')
                        ->get();

                    $reports = UserReport::join('users as u', 'u.id', '=', 'user_reports.userId')
                        ->join('report_types', 'report_types.id', '=', 'user_reports.reportType')
                        ->where('astrologerId', '=', $req->id)
                        ->select('user_reports.*', 'u.name as userName', 'u.profile', 'u.contactNo', 'report_types.reportImage', 'report_types.title as reportType')
                        ->orderBy('user_reports.id', 'DESC')
                        ->get();

                        $pujaorder = PujaOrder::where('astrologer_id', '=', $req->id);
                        $pujaorder->select('puja_orders.*'
                        );
                        $pujaorder->orderBy('puja_orders.id', 'DESC');
                        if ($req->startIndex >= 0 && $req->fetchRecord) {
                            $pujaorder->skip($req->startIndex);
                            $pujaorder->take($req->fetchRecord);
                        }
                        $pujaorder = $pujaorder->get();

                    $callMin = DB::table('callrequest')
                        ->where('astrologerId', '=', $req->id)
                        ->sum('totalMin');

                    $chatMin = DB::table('chatrequest')
                        ->where('astrologerId', '=', $req->id)
                        ->sum('totalMin');
                    $follower = DB::table('astrologer_followers')
                        ->join('users', 'users.id', '=', 'astrologer_followers.userId')
                        ->where('astrologerId', '=', $req->id)
                        ->select('astrologer_followers.*', 'users.name as userName', 'users.contactNo', 'users.profile', 'users.id as userId')
                        ->get();

                    $notification = DB::table('user_notifications')
                        ->join('astrologers', 'astrologers.userId', 'user_notifications.userId')
                        ->where('astrologers.id', '=', $req->id)
                        ->select('user_notifications.*')
                        ->orderBy('user_notifications.id', 'DESC')
                        ->get();

                    $gift = AstrologerGift::join('users', 'users.id', '=', 'astrologer_gifts.userId')
                        ->join('gifts', 'gifts.id', '=', 'astrologer_gifts.giftId')
                        ->where('astrologer_gifts.astrologerId', '=', $req->id)
                        ->select('astrologer_gifts.*', 'users.name as userName',
                            'users.profile', 'users.contactNo', 'gifts.name as giftName', 'gifts.image as giftImage', 'gifts.amount as giftAmount'
                        )
                        ->get();
                    $fiveStarRating = 0;
                    $fourStarRating = 0;
                    $threeStarRating = 0;
                    $twoStarRating = 0;
                    $oneStarRating = 0;
                    if ($review && count($review) > 0) {
                        for ($i = 0; $i < count($review); $i++) {

                            if ($review[$i]->rating == 1) {
                                $oneStarRating += 1;
                            }
                            if ($review[$i]->rating == 2) {
                                $twoStarRating += 1;
                            }
                            if ($review[$i]->rating == 3) {
                                $threeStarRating += 1;
                            }
                            if ($review[$i]->rating == 4) {
                                $fourStarRating += 1;
                            }
                            if ($review[$i]->rating == 5) {
                                $fiveStarRating += 1;
                            }
                        }
                    }
                    $starRating = $oneStarRating + $twoStarRating
                         + $threeStarRating + $fourStarRating + $fiveStarRating;
                    error_log(empty($review));
                    $avgRating = $review && count($review) > 0 ? $starRating / count($review) : 0;
                    $rating = array(
                        'oneStarRating' => $oneStarRating > 0 ? $oneStarRating * 100 / count($review) : 0,
                        'twoStarRating' => $twoStarRating > 0 ? $twoStarRating * 100 / count($review) : 0,
                        'threeStarRating' => $threeStarRating > 0 ? $threeStarRating * 100 / count($review) : 0,
                        'fourStarRating' => $fourStarRating > 0 ? $fourStarRating * 100 / count($review) : 0,
                        'fiveStarRating' => $fiveStarRating > 0 ? $fiveStarRating * 100 / count($review) : 0,
                    );
                    $totalFollower = DB::Table('astrologer_followers')
                        ->where('astrologerId', '=', $req->id)
                        ->count();

                    $astrologer[0]->chatHistory = $chatHistory;
                    $astrologer[0]->callHistory = $callHistory;
                    $astrologer[0]->wallet = $wallet;
                    $astrologer[0]->review = $review;
                    $astrologer[0]->report = $reports;
                    $astrologer[0]->chatMin = $chatMin;
                    $astrologer[0]->callMin = $callMin;
                    $astrologer[0]->totalFollower = $totalFollower;
                    $astrologer[0]->astrologerRating = $rating;
                    $astrologer[0]->rating = $avgRating;
                    $astrologer[0]->follower = $follower;
                    $astrologer[0]->notification = $notification;
                    $astrologer[0]->gifts = $gift;
                    $astrologer[0]->pujaorders = $pujaorder;
                    $result = json_decode($astrologer);
                    return view('pages.astrologer-detail')->with(['result' => $result]);
                }
            } else {
                return redirect('/admin/login');
            }
        } catch (Exception $e) {
            return back()->with('error',$e->getMessage());
        }
    }

    public function printAstrologer(Request $req)
    {
        try {
            $astrologers = Astrologer::query();
            $astrologers = $astrologers->where('isDelete', '=', false);
            $searchString = $req->searchString ? $req->searchString : null;
            if ($req->searchString) {
                $astrologers = $astrologers->where(function ($q) use ($searchString) {
                    $q->where('astrologers.name', 'LIKE', '%' . $searchString . '%')
                        ->orWhere('astrologers.contactNo', 'LIKE', '%' . $searchString . '%');
                });
            }
            $astrologers = $astrologers->orderBy('id', 'DESC');
            $astrologers = $astrologers->get();
            if ($astrologers && count($astrologers) > 0) {
                foreach ($astrologers as $astro) {
                    $review = \App\Services\ReviewService::scopeVisible(DB::table('user_reviews'))
                        ->where('astrologerId', '=', $astro->id)
                        ->get();
                    if ($review && count($review) > 0) {
                        $avgRating = 0;
                        foreach ($review as $re) {
                            $avgRating += $re->rating;
                        }
                        $avgRating = $avgRating / count($review);
                        $astro['rating'] = $avgRating;
                    }
                    $totalCall = DB::table('callrequest')
                        ->where('astrologerId', '=', $astro['id'])
                        ->count();
                    $astro['totalCallRequest'] = $totalCall;
                    $totalChat = DB::table('chatrequest')
                        ->where('astrologerId', '=', $astro['id'])
                        ->count();
                    $astro['totalChatRequest'] = $totalChat;
                }
            }
            DB::table('systemflag')
                ->where('name', 'AdminLogo')
                ->select('value')
                ->first();
            $data = [
                'title' => 'Astrologers',
                'date' => Carbon::now()->format('d-m-Y h:i'),
                'astrologers' => $astrologers,
            ];
            $pdf = PDF::loadView('pages.astrologerList', $data);
            return $pdf->download('astrologers.pdf');

        } catch (\Exception$e) {
            return back()->with('error',$e->getMessage());
        }
    }

    public function exportAstrologer(Request $request)
    {
        $this->path = env('API_URL');
        $astrologers = Astrologer::query();
        $astrologers = $astrologers->where('isDelete', '=', false);
        $searchString = $request->searchString ? $request->searchString : null;
        if ($request->searchString) {
            $astrologers = $astrologers->where(function ($q) use ($searchString) {
                $q->where('astrologers.name', 'LIKE', '%' . $searchString . '%')
                    ->orWhere('astrologers.contactNo', 'LIKE', '%' . $searchString . '%');
            });
        }
        $astrologers = $astrologers->orderBy('id', 'DESC');
        $astrologers = $astrologers->get();
        if ($astrologers && count($astrologers) > 0) {
            foreach ($astrologers as $astro) {
                $review = \App\Services\ReviewService::scopeVisible(DB::table('user_reviews'))
                    ->where('astrologerId', '=', $astro->id)
                    ->get();
                if ($review && count($review) > 0) {
                    $avgRating = 0;
                    foreach ($review as $re) {
                        $avgRating += $re->rating;
                    }
                    $avgRating = $avgRating / count($review);
                    $astro['rating'] = $avgRating;
                }
                $totalCall = DB::table('callrequest')
                    ->where('astrologerId', '=', $astro['id'])
                    ->count();
                $astro['totalCallRequest'] = $totalCall;
                $totalChat = DB::table('chatrequest')
                    ->where('astrologerId', '=', $astro['id'])
                    ->count();
                $astro['totalChatRequest'] = $totalChat;
            }
        }
        $headers = array(
            "Content-type" => "text/csv",
        );
        $filename = storage_path("app/export_" . uniqid() . "_astrologers.csv");
        $handle = fopen($filename, 'w');
        fputcsv($handle, [
            "ID",
            "Name",
            "ContactNo",
            "Email",
            "Gender",
            "TotalCallRequest",
            "TotalChatRequest",
            "status",
        ]);
        for ($i = 0; $i < count($astrologers); $i++) {
            fputcsv($handle, [
                $i + 1,
                $astrologers[$i]->name,
                $astrologers[$i]->contactNo,
                $astrologers[$i]->email,
                $astrologers[$i]->gender,
                $astrologers[$i]->totalCallRequest,
                $astrologers[$i]->totalChatRequest,
                $astrologers[$i]->isVerified ? 'Verified' : 'UnVerified',
            ]);
        }
        fclose($handle);
        return Response::download($filename, "astrologers.csv", $headers)->deleteFileAfterSend(true);
    }

    public function editAstrologer(Request $req)
    {
        // return back()->with('error','This Option is disabled for Demo!');
        $country = Country::all();
        $astrologer = Astrologer::find($req->id);
        if ($astrologer) {
            $daily = trim((string)($astrologer->dailyContribution ?? ''));
            if (in_array($daily, ['4-6 Hours', '4-6', '4', '5', '4 - 6 Hours', '4 Hours', '5 Hours'])) {
                $astrologer->dailyContribution = '4-6 Hours';
            } elseif (in_array($daily, ['6-8 Hours', '6-8', '6', '7', '6 - 8 Hours', '6 Hours', '7 Hours'])) {
                $astrologer->dailyContribution = '6-8 Hours';
            } elseif (in_array($daily, ['8-10 Hours', '8-10', '8 10 Hours', '8', '9', '8 - 10 Hours', '8 Hours', '9 Hours'])) {
                $astrologer->dailyContribution = '8-10 Hours';
            } elseif (in_array($daily, ['10-12 Hours', '10-12', '10', '11', '10 - 12 Hours', '10 Hours', '11 Hours'])) {
                $astrologer->dailyContribution = '10-12 Hours';
            } elseif (in_array($daily, ['12+ Hours', '12+', '12+Hours', '12', '12 Hours']) || (is_numeric($daily) && (int)$daily >= 12)) {
                $astrologer->dailyContribution = '12+ Hours';
            } elseif (is_numeric($daily)) {
                $num = (int)$daily;
                if ($num >= 4 && $num < 6) $astrologer->dailyContribution = '4-6 Hours';
                elseif ($num >= 6 && $num < 8) $astrologer->dailyContribution = '6-8 Hours';
                elseif ($num >= 8 && $num < 10) $astrologer->dailyContribution = '8-10 Hours';
                elseif ($num >= 10 && $num < 12) $astrologer->dailyContribution = '10-12 Hours';
                elseif ($num >= 12) $astrologer->dailyContribution = '12+ Hours';
            }

            $accType = trim((string)($astrologer->accountType ?? ''));
            if (in_array(strtolower($accType), ['saving', 'savings'])) {
                $astrologer->accountType = 'Savings';
            } elseif (strtolower($accType) === 'current') {
                $astrologer->accountType = 'Current';
            }
        }
        $astrologerCategory = AstrologerCategory::query()->where('isActive', true)->where('isDelete', false)->get();
        $skills = Skill::query()->where('isActive', true)->where('isDelete', false)->get();
        $allowedLanguages = ['Hindi', 'English', 'Bengali', 'Tamil', 'Telugu', 'Kannada', 'Malayalam', 'Marathi', 'Gujarati', 'Punjabi', 'Odia', 'Assamese', 'Other'];
        $language = Language::whereIn('languageName', $allowedLanguages)->get();
        $mainSourceBusiness = MainSourceOfBusiness::query()->get();
        $highestQualification = HighestQualification::query()->get();
        $qualifications = DegreeOrDiploma::query()->get();
        $jobs = FulltimeJob::query()->get();
        $countryTravel = TravelCountry::query()->get();
        $astrologerAvailability = DB::table('astrologer_availabilities')->where('astrologerId', $req->id)->get();
        $day = [];
        $working = [];
        $day = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
        $documents = AstrologerDocument::query()->get();
        $astrologerType = \App\Models\AstrologerType::where('isActive', true)->get();
        if ($astrologerAvailability && count($astrologerAvailability) > 0) {

            foreach ($day as $days) {
                $day = array(
                    'day' => $days,
                );
                $currentday = $days;
                $result =
                    array_filter(
                    json_decode($astrologerAvailability),
                    function ($event) use ($currentday) {
                        return $event->day === $currentday;
                    }
                );
                $ti = [];
                foreach ($result as $available) {
                    // Process fromTime
                    if ($available->fromTime) {
                        $available->fromTime = $this->parseTime($available->fromTime);
                    }

                    // Process toTime
                    if ($available->toTime) {
                        $available->toTime = $this->parseTime($available->toTime);
                    }

                    $time = array(
                        'fromTime' => $available->fromTime,
                        'toTime' => $available->toTime,
                    );
                    array_push($ti, $time);
                }

                if (count($ti) == 0) {
                    $time = array(
                        'fromTime' => null,
                        'toTime' => null,
                    );
                    array_push($ti, $time);
                }
                $weekDay = array(
                    'day' => $days,
                    'time' => $ti,
                );
                array_push($working, $weekDay);
            }
            $astrologer->astrologerAvailability = $working;
        } else {

            foreach ($day as $days) {
                $ti = [];
                $time = array(
                    'fromTime' => null,
                    'toTime' => null,
                );
                array_push($ti, $time);
                $weekDay = array(
                    'day' => $days,
                    'time' => $ti,
                );
                array_push($working, $weekDay);
            }

            $astrologer->astrologerAvailability = $working;
        }

        $allPujas = \App\Models\Puja::where('created_by', 'admin')
            ->where('isAdminApproved', 'Approved')
            ->get(['id', 'puja_title']);

        $allReikiServices = \App\Models\ReikiService::where('isActive', 1)
            ->get(['id', 'title']);

        $allConsultationTypes = \App\Models\AstrologerType::where('show_in_consultation', 1)
            ->where('isActive', 1)
            ->get(['id', 'name']);

        $savedPujas = \App\Models\AstrologerPuja::with('puja')
            ->where('astrologer_id', $req->id)->where('is_active', true)->get();

        $savedReikiServices = \App\Models\AstrologerReikiService::with('reikiService')
            ->where('astrologer_id', $req->id)->where('is_active', true)->get();

        $savedConsultations = \App\Models\AstrologerConsultationService::with('consultationType')
            ->where('astrologer_id', $req->id)->where('is_active', true)->get();

        return view('pages.edit-astrologer')->with([
            'astrologer' => $astrologer, 
            'astrologerCategory' => $astrologerCategory, 
            'skills' => $skills, 
            'language' => $language, 
            'mainSourceBusiness' => $mainSourceBusiness, 
            'highestQualification' => $highestQualification, 
            'qualifications' => $qualifications, 
            'jobs' => $jobs, 
            'countryTravel' => $countryTravel,
            'documents' => $documents,
            'country' => $country, 
            'astrologerType' => $astrologerType,
            'allPujas' => $allPujas,
            'allReikiServices' => $allReikiServices,
            'allConsultationTypes' => $allConsultationTypes,
            'savedPujas' => $savedPujas,
            'savedReikiServices' => $savedReikiServices,
            'savedConsultations' => $savedConsultations
        ]);
    }

    private function parseTime($timeString) {
        try {
            // Try parsing as 12-hour format
            $time = Carbon::createFromFormat('h:i A', $timeString);
            return $time->format('H:i');
        } catch (\Exception $e) {
            try {
                // If it fails, try parsing as 24-hour format
                $time = Carbon::createFromFormat('H:i', $timeString);
                return $time->format('H:i');
            } catch (\Exception $e) {
                // If both fail, return the original time string or null
                return null;
            }
        }
    }

    private function saveAstrologerAvailability($astrologerId, $availabilityList, $actorId)
    {
        if (!is_array($availabilityList)) {
            return;
        }
        DB::table('astrologer_availabilities')->where('astrologerId', '=', $astrologerId)->delete();
        foreach ($availabilityList as $dayEntry) {
            $dayName = $dayEntry['day'] ?? null;
            if (!$dayName || empty($dayEntry['time']) || !is_array($dayEntry['time'])) {
                continue;
            }
            foreach ($dayEntry['time'] as $slot) {
                $rawFrom = trim((string)($slot['fromTime'] ?? ''));
                $rawTo = trim((string)($slot['toTime'] ?? ''));
                if ($rawFrom === '' || $rawTo === '') {
                    continue;
                }
                try {
                    $formattedFrom = Carbon::parse($rawFrom)->format('h:i A');
                    $formattedTo = Carbon::parse($rawTo)->format('h:i A');
                } catch (\Exception $e) {
                    continue;
                }
                AstrologerAvailability::create([
                    'astrologerId' => $astrologerId,
                    'day' => $dayName,
                    'fromTime' => $formattedFrom,
                    'toTime' => $formattedTo,
                    'isActive' => 1,
                    'isDelete' => 0,
                    'createdBy' => $actorId,
                    'modifiedBy' => $actorId,
                ]);
            }
        }
    }

    public function editAstrologerApi(Request $req)
    {
        try {

            if ($req->has('display_name')) $req->merge(['displayName' => $req->input('display_name')]);

            $data = $req->only(
                'id',
                'name',
                'displayName',
                'email',
                'contactNo',
                'gender',
                'birthDate',
                'primarySkill',
                'allSkill',
                'languageKnown',
                'astro_video',
                'charge',
                'experienceInYears',
                'dailyContribution',
                'isWorkingOnAnotherPlatform',
                'whyOnBoard',
                'interviewSuitableTime',
                'mainSourceOfBusiness',
                'highestQualification',
                'degree',
                'college',
                'learnAstrology',
                'astrologerCategoryId',
                'instaProfileLink',
                'facebookProfileLink',
                'linkedInProfileLink',
                'youtubeChannelLink',
                'websiteProfileLink',
                'isAnyBodyRefer',
                'minimumEarning',
                'maximumEarning',
                'loginBio',
                'NoofforeignCountriesTravel',
                'currentlyworkingfulltimejob',
                'goodQuality',
                'biggestChallenge',
                'whatwillDo',
                'isVerified',
                'country',
                'countryCode',
                'whatsappNo',
                'pancardNo',
                'aadharNo',
                'ifscCode',
                'bankBranch',
                'bankName',
                'accountType',
                'accountNumber',
                'upi',
                'address',
                'astrologer_type'
            );
            $astrologer = Astrologer::find($req->id);
            $user = $astrologer ? User::find($astrologer->userId) : null;

            $existingContact = $user->contactNo ?? ($astrologer->contactNo ?? null);
            $existingEmail = $user->email ?? ($astrologer->email ?? null);
            $contactRule = ['required'];
            if ((string) $req->contactNo !== (string) $existingContact) {
                $contactRule[] = function ($attribute, $value, $fail) use ($user) {
                    if (\App\Support\PhoneAccountLookup::astrologerContactExists((string) $value, $user ? (int) $user->id : null)) {
                        $fail('The contact no has already been taken.');
                    }
                };
            }
            $emailRule = 'required|email';
            if (strtolower((string) $req->email) !== strtolower((string) $existingEmail)) {
                $emailRule .= '|unique:users,email,' . ($user ? $user->id : 'NULL');
            }

            $validator = Validator::make($data, [
                'id' => 'required',
                'astrologerCategoryId' => 'required',
                'name' => 'required|string',
                'displayName' => 'nullable|string',
                'contactNo' => $contactRule,
                'email' => $emailRule,
                'gender' => 'required',
                'birthDate' => 'required',
                'dailyContribution' => 'required',
                'languageKnown' => 'required',
                'primarySkill' => 'nullable',
                'allSkill' => 'nullable',
                'interviewSuitableTime' => 'nullable',
                'mainSourceOfBusiness' => 'nullable',
                'minimumEarning' => 'nullable',
                'maximumEarning' => 'nullable',
                'NoofforeignCountriesTravel' => 'nullable',
                'currentlyworkingfulltimejob' => 'nullable',
                'goodQuality' => 'nullable',
                'biggestChallenge' => 'nullable',
                'whatwillDo' => 'nullable',
                'charge' => 'nullable',
                'whyOnBoard' => 'nullable',
                'highestQualification' => 'nullable',
                'countryCode' => 'required',
                'whatsappNo' => 'required',
                'aadharNo' => 'required',
                'pancardNo' => 'required',
                'ifscCode' => 'required',
                'bankBranch'  => 'required',
                 'bankName' => 'required',
                'accountNumber' => 'required',
                'astrologer_type' => 'required|array',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'error' => $validator->getMessageBag()->toArray(),
                ]);
            }



            // Prepare image content
            $imageContent = null;
            if ($req->hasFile('profileImage')) {
                $imageContent = file_get_contents($req->file('profileImage')->getRealPath());
            }

            $time = Carbon::now()->timestamp;
            $path = $astrologer->profileImage; // default to old path

            // Upload profileImage image if new file is provided
            if ($imageContent) {
                try {
                    $userId = $astrologer->userId ?? $astrologer->id;
                    $imageName = 'astro_' . $userId . '_' . $time . '.png';
                    // Dynamic folder "profileImage" is used
                    $path = StorageHelper::uploadToActiveStorage($imageContent, $imageName, 'profileImage');
                } catch (Exception $ex) {
                    return response()->json(['error' => $ex->getMessage()]);
                }
            }



            // Prepare video content
            $videoContent = null;
            if ($req->hasFile('astro_video')) {
                $videoContent = file_get_contents($req->file('astro_video')->getRealPath());
            }

            $time = Carbon::now()->timestamp;
            $videopath = $astrologer->astro_video; // default to old path

            // Upload astro_video  if new file is provided
            if ($videoContent) {
                try {
                    $userId = $astrologer->userId ?? $astrologer->id;
                    $videoName = 'astro_' . $userId . '_' . $time . '.mp4';
                    // Dynamic folder "astro_video" is used
                    $videopath = StorageHelper::uploadToActiveStorage($videoContent, $videoName, 'astrovideo');
                } catch (Exception $ex) {
                    return response()->json(['error' => $ex->getMessage()]);
                }
            }


            if ($user) {
                $user->name = $req->name;
                $user->contactNo = $req->contactNo;
                $user->email = $req->email;
                $user->birthDate = $req->birthDate;
                $user->profile = $path;
                $user->gender = $req->gender;
                $user->location = $req->currentCity;
                $user->countryCode = $req->countryCode;
                $user->country = $req->country ? $req->country : $user->country;
                $user->update();
            }

            $slug = Str::slug($req->name, '-');
            $originalSlug = $slug;
            $counter = 1;
            while (DB::table('astrologers')->where('slug', $slug)->where('id', '!=', $req->id)->exists()) {
                $slug = $originalSlug . '-' . $counter;
                $counter++;
            }

            if ($astrologer) {
                $astrologer->name = $req->name;
                if ($req->has('displayName')) {
                    $astrologer->displayName = !empty($req->displayName) ? $req->displayName : $req->name;
                }
                $astrologer->slug = $slug;
                $astrologer->email = $req->email;
                $astrologer->countryCode = $req->countryCode;
                $astrologer->contactNo = $req->contactNo;
                $astrologer->gender = $req->gender;
                $astrologer->birthDate = $req->birthDate;
                $astrologer->primarySkill = $req->primarySkill ? implode(',', $req->primarySkill) : null;
                $astrologer->allSkill = $req->allSkill ? implode(',', $req->allSkill) : null;
                $astrologer->languageKnown = $req->languageKnown ? implode(',', $req->languageKnown) : null;
                $astrologer->profileImage = $path;
                $astrologer->astro_video = $videopath;
                $astrologer->charge = $req->charge;
                $astrologer->experienceInYears = $req->experienceInYears;
                $astrologer->dailyContribution = $req->dailyContribution;
                $astrologer->hearAboutAstroguru = $req->hearAboutAstroguru;
                $astrologer->isWorkingOnAnotherPlatform = $req->isWorkingOnAnotherPlatform;
                $astrologer->whyOnBoard = $req->whyOnBoard;
                $astrologer->interviewSuitableTime = $req->interviewSuitableTime;
                $astrologer->currentCity = $req->currentCity;
                $astrologer->address = $req->address;
                $astrologer->mainSourceOfBusiness = $req->mainSourceOfBusiness;
                $astrologer->highestQualification = $req->highestQualification;
                $astrologer->degree = $req->degree;
                $astrologer->college = $req->college;
                $astrologer->learnAstrology = $req->learnAstrology;
                $astrologer->astrologerCategoryId = $req->astrologerCategoryId ? implode(',', $req->astrologerCategoryId) : null;
                $astrologer->instaProfileLink = $req->instaProfileLink;
                $astrologer->linkedInProfileLink = $req->linkedInProfileLink;
                $astrologer->facebookProfileLink = $req->facebookProfileLink;
                $astrologer->websiteProfileLink = $req->websiteProfileLink;
                $astrologer->youtubeChannelLink = $req->youtubeChannelLink;
                $astrologer->isAnyBodyRefer = $req->isAnyBodyRefer;
                $astrologer->minimumEarning = $req->minimumEarning;
                $astrologer->maximumEarning = $req->maximumEarning;
                $astrologer->loginBio = $req->loginBio;
                $astrologer->NoofforeignCountriesTravel = $req->NoofforeignCountriesTravel;
                $astrologer->currentlyworkingfulltimejob = $req->currentlyworkingfulltimejob;
                $astrologer->goodQuality = $req->goodQuality;
                $astrologer->biggestChallenge = $req->biggestChallenge;
                $astrologer->whatwillDo = $req->whatwillDo;
                $astrologer->videoCallRate = $req->videoCallRate;
                $astrologer->reportRate = $req->reportRate;
                $astrologer->nameofplateform = $req->nameofplateform;
                $astrologer->monthlyEarning = $req->monthlyEarning;
                $astrologer->referedPerson = $req->referedPerson;
                $astrologer->country = $req->country ? $req->country : $astrologer->country;
                 $astrologer->charge_usd = $req->charge_usd;
                $astrologer->videoCallRate_usd = $req->videoCallRate_usd;
                $astrologer->reportRate_usd = $req->reportRate_usd;
                $astrologer->astrologer_type = $req->astrologer_type ? implode(',', $req->astrologer_type) : null;

                $astrologer->whatsappNo= $req->whatsappNo;
                $astrologer->aadharNo= $req->aadharNo;
                $astrologer->pancardNo= $req->pancardNo;
                $astrologer->ifscCode= $req->ifscCode;
                $astrologer->bankBranch= $req->bankBranch;
                $astrologer->accountType= $req->accountType;
                $astrologer->bankName= $req->bankName;
                $astrologer->accountNumber= $req->accountNumber;
                $astrologer->upi= $req->upi;
                $astrologer->accountHolderName= $req->accountHolderName;


              // Handle dynamic documents
                $documents = AstrologerDocument::all();
                foreach ($documents as $document) {
                    $inputName = Str::snake(preg_replace('/[^a-zA-Z0-9]+/', ' ', $document->name));

                    // Check if column exists, create if not
                    if (!Schema::hasColumn('astrologers', $inputName)) {
                        Schema::table('astrologers', function (Blueprint $table) use ($inputName) {
                            $table->string($inputName)->nullable();
                        });
                    }

                    $existingDoc = $astrologer->$inputName ?? ($inputName === 'aadhar_card_front_page' ? $astrologer->aadhar_card : null);

                    if ($req->hasFile($inputName)) {
                        $docImage = base64_encode(file_get_contents($req->file($inputName)));
                        $time = Carbon::now()->timestamp;
                        $destinationpath = 'public/storage/images/documents/';
                        $imageName = $inputName . '_' . $astrologer->id . $time;
                        $docPath = $destinationpath . $imageName . '.png';
                        \App\Helpers\MediaStorage::put($docPath, base64_decode($docImage));
                        $astrologer->$inputName = $docPath;
                        if ($inputName === 'aadhar_card_front_page') {
                            $astrologer->aadhar_card = $docPath;
                            $astrologer->aadhar_card_front = $docPath;
                        } elseif ($inputName === 'aadhar_card_back_page') {
                            $astrologer->aadhar_card_back = $docPath;
                        }
                    } elseif (!$req->hasFile($inputName) && $existingDoc) {
                        // Keep existing document if no new file uploaded
                        $astrologer->$inputName = $existingDoc;
                        if ($inputName === 'aadhar_card_front_page') {
                            $astrologer->aadhar_card = $existingDoc;
                            $astrologer->aadhar_card_front = $existingDoc;
                        } elseif ($inputName === 'aadhar_card_back_page') {
                            $astrologer->aadhar_card_back = $existingDoc;
                        }
                    } else {
                        $astrologer->$inputName = null;
                    }
                }

                // Handle existing other_images and deletions
                $existingOther = $astrologer->getRawOriginal('other_images') ?? $astrologer->other_images;
                if (is_string($existingOther)) {
                    $existingOther = json_decode($existingOther, true) ?? [];
                } elseif (!is_array($existingOther)) {
                    $existingOther = [];
                }

                $deleteOtherList = $req->input('delete_other_images', []);
                if (!is_array($deleteOtherList)) {
                    $deleteOtherList = [$deleteOtherList];
                }

                if (!empty($deleteOtherList)) {
                    $existingOther = array_values(array_filter($existingOther, function ($item) use ($deleteOtherList) {
                        $path = is_array($item) ? ($item['path'] ?? ($item['url'] ?? '')) : $item;
                        return !in_array($path, $deleteOtherList);
                    }));
                }

                // Handle newly uploaded other_images & videos
                if ($req->hasFile('other_images')) {
                    $files = $req->file('other_images');
                    if (!is_array($files)) {
                        $files = [$files];
                    }
                    foreach ($files as $index => $mediaFile) {
                        if ($mediaFile && $mediaFile->isValid()) {
                            $extension = strtolower($mediaFile->getClientOriginalExtension() ?? 'png');
                            $isVideo = in_array($extension, ['mp4', 'mov', 'avi', 'webm', 'mkv', '3gp', 'ogg']);
                            $mediaType = $isVideo ? 'video' : 'image';
                            $folder = $isVideo ? 'astrovideos' : 'documents';
                            $mediaName = 'other_' . $astrologer->id . '_' . time() . '_' . $index . '.' . $extension;
                            $content = file_get_contents($mediaFile->getRealPath());

                            try {
                                $savedPath = StorageHelper::uploadToActiveStorage($content, $mediaName, $folder);
                                $existingOther[] = [
                                    'url' => $savedPath,
                                    'path' => $savedPath,
                                    'type' => $mediaType
                                ];
                            } catch (Exception $e) {
                                \Illuminate\Support\Facades\Log::error('Error uploading other media in edit: ' . $e->getMessage());
                            }
                        }
                    }
                }

                $astrologer->other_images = !empty($existingOther) ? json_encode(array_values($existingOther)) : null;

                $astrologer->update();
                if ($req->astrologerAvailability) {
                    $this->saveAstrologerAvailability($req->id, $req->astrologerAvailability, $req->id);
                }
                $astrologer->astrologerAvailability = $req->astrologerAvailability;
                return response()->json([
                    'message' => 'Astrologer update sucessfully',
                ]);
            }
        } catch (\Exception$e) {
            return response()->json([
                'error' => false,
                'message' => $e->getMessage(),
                'status' => 500,
            ], 500);
        }
    }




    public function addAstrologer()
    {
        $astrologerCategory = AstrologerCategory::query()->where('isActive', true)->where('isDelete', false)->get();
        $skills = Skill::query()->where('isActive', true)->where('isDelete', false)->get();
        $allowedLanguages = ['Hindi', 'English', 'Bengali', 'Tamil', 'Telugu', 'Kannada', 'Malayalam', 'Marathi', 'Gujarati', 'Punjabi', 'Odia', 'Assamese', 'Other'];
        $language = Language::whereIn('languageName', $allowedLanguages)->get();
        $mainSourceBusiness = MainSourceOfBusiness::query()->get();
        $highestQualification = HighestQualification::query()->get();
        $qualifications = DegreeOrDiploma::query()->get();
        $jobs = FulltimeJob::query()->get();
        $countryTravel = TravelCountry::query()->get();
        $documents = AstrologerDocument::query()->get();

        $country = Country::all();
        $astrologerType = \App\Models\AstrologerType::where('isActive', true)->get();

        // Define the days of the week
        $days = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];

        $working = [];

        foreach ($days as $day) {
            $ti = [];
            $time = [
                'fromTime' => null,
                'toTime' => null,
            ];
            array_push($ti, $time);
            $weekDay = [
                'day' => $day,
                'time' => $ti,
            ];
            array_push($working, $weekDay);
        }

        $astrologer = new Astrologer();
        $astrologer->astrologerAvailability = $working;

        $allPujas = \App\Models\Puja::where('created_by', 'admin')
            ->where('isAdminApproved', 'Approved')
            ->get(['id', 'puja_title']);

        $allReikiServices = \App\Models\ReikiService::where('isActive', 1)
            ->get(['id', 'title']);

        $allConsultationTypes = \App\Models\AstrologerType::where('show_in_consultation', 1)
            ->where('isActive', 1)
            ->get(['id', 'name']);

        return view('pages.astrologer-add')->with([
            'astrologer' => $astrologer,
            'astrologerCategory' => $astrologerCategory,
            'skills' => $skills,
            'language' => $language,
            'mainSourceBusiness' => $mainSourceBusiness,
            'highestQualification' => $highestQualification,
            'qualifications' => $qualifications,
            'jobs' => $jobs,
            'countryTravel' => $countryTravel,
             'country' => $country,
             'documents' => $documents,
            'days' => $days, // Pass the days variable to the view
            'astrologerType' => $astrologerType,
            'allPujas' => $allPujas,
            'allConsultationTypes' => $allConsultationTypes,
            'allReikiServices' => $allReikiServices,
        ]);
    }

    public function addAstrologerApi(Request $req)
    {
        // dd($req->all());
        DB::beginTransaction();
        try {
            if ($req->has('display_name')) $req->merge(['displayName' => $req->input('display_name')]);

            $data = $req->only(
                'name',
                'displayName',
                'email',
                'contactNo',
                'countryCode',
                'gender',
                'birthDate',
                'primarySkill',
                'allSkill',
                'languageKnown',
                'profileImage',
                'charge',
                'experienceInYears',
                'dailyContribution',
                'isWorkingOnAnotherPlatform',
                'whyOnBoard',
                'interviewSuitableTime',
                'mainSourceOfBusiness',
                'highestQualification',
                'degree',
                'college',
                'learnAstrology',
                'astrologerCategoryId',
                'instaProfileLink',
                'facebookProfileLink',
                'linkedInProfileLink',
                'youtubeChannelLink',
                'websiteProfileLink',
                'isAnyBodyRefer',
                'minimumEarning',
                'maximumEarning',
                'loginBio',
                'NoofforeignCountriesTravel',
                'currentlyworkingfulltimejob',
                'goodQuality',
                'biggestChallenge',
                'whatwillDo',
                'isVerified',
                'country',
                'whatsappNo',
                'pancardNo',
                'aadharNo',
                'ifscCode',
                'bankBranch',
                'bankName',
                'accountType',
                'accountNumber',
                'upi',
                'address',
                'videoCallRate',
                'reportRate',
                'astrologerCategoryId',
                'videoCallRate',
                'reportRate',
                'astrologer_type',
            );

            $validator = Validator::make($data, [
                'name' => 'required|string',
                'displayName' => 'nullable|string',
                'contactNo' => [
                    'required',
                    function ($attribute, $value, $fail) {
                        if (\App\Support\PhoneAccountLookup::astrologerContactExists((string) $value)) {
                            $fail('The contact no has already been taken.');
                        }
                    },
                ],
                'email' => 'required|unique:users,email',
                'gender' => 'required',
                'birthDate' => 'required',
                'dailyContribution' => 'required',
                'astrologerCategoryId' => 'required',
                'languageKnown' => 'required',
                'primarySkill' => 'nullable',
                'allSkill' => 'nullable',
                'interviewSuitableTime' => 'nullable',
                'mainSourceOfBusiness' => 'nullable',
                'minimumEarning' => 'nullable',
                'maximumEarning' => 'nullable',
                'NoofforeignCountriesTravel' => 'nullable',
                'currentlyworkingfulltimejob' => 'nullable',
                'goodQuality' => 'nullable',
                'biggestChallenge' => 'nullable',
                'whatwillDo' => 'nullable',
                'charge' => 'nullable',
                'whyOnBoard' => 'nullable',
                'highestQualification' => 'nullable',
                'country' => 'required',
                'countryCode' => 'required',
                'whatsappNo' => 'required',
                'aadharNo' => 'required',
                'pancardNo' => 'required',
                'ifscCode' => 'required',
                'bankBranch'  => 'required',
                 'bankName' => 'required',
                'accountNumber' => 'required',
                'videoCallRate' => 'nullable',
                'loginBio' => 'nullable',
                'reportRate' => 'nullable',
                'astrologer_type' => 'required|array',
                // 'confirmaccountNumber' => 'required|same:accountNumber',

            ]);

            if ($validator->fails()) {
                return response()->json([
                    'error' => $validator->getMessageBag()->toArray(),
                ]);
            }

            // Handle profileImage upload
            $path = null;
            $time = Carbon::now()->timestamp;

            if ($req->hasFile('profileImage')) {
                $imageContent = file_get_contents($req->file('profileImage')->getRealPath());
                $extension = $req->file('profileImage')->getClientOriginalExtension() ?? 'png';
                $imageName = 'astro_' . $time . '.' . $extension;

                try {
                    // Upload to active storage (local / external)
                    $path = StorageHelper::uploadToActiveStorage($imageContent, $imageName, 'profileImage');
                } catch (Exception $ex) {
                    return response()->json(['error' => $ex->getMessage()]);
                }
            }

       // Create User
            $user = new User();
            $user->name = $req->name;
            $user->contactNo = $req->contactNo;
            $user->email = $req->email;
            $user->birthDate = $req->birthDate;
            $user->profile = $path;
            $user->gender = $req->gender;
            $user->location = $req->currentCity;
            $user->countryCode = $req->countryCode;
            $user->country = $req->country;
            $user->save();

            $referral_token="REF" . numberToCharacterString($user->id);
            $user->update([
                'referral_token' => $referral_token,
            ]);

            // Get the last inserted ID of the user
            $userId = $user->id;

             UserRole::create([
                 'userId' => $userId,
                 'roleId' => 2,
             ]);

             $slug = Str::slug($req->name, '-');
             $originalSlug = $slug;
             $counter = 1;
             while (DB::table('astrologers')->where('slug', $slug)->exists()) {
                 $slug = $originalSlug . '-' . $counter;
                 $counter++;
             }

            // Create Astrologer
            $astrologer = new Astrologer();
            $astrologer->name = $req->name;
            $astrologer->displayName = !empty($req->displayName) ? $req->displayName : $req->name;
            $astrologer->userId = $userId;
            $astrologer->slug = $slug;
            $astrologer->email = $req->email;
            $astrologer->countryCode = $req->countryCode;
            $astrologer->contactNo = $req->contactNo;
            $astrologer->gender = $req->gender;
            $astrologer->birthDate = $req->birthDate;
            $astrologer->primarySkill = implode(',', $req->primarySkill);
            $astrologer->allSkill = implode(',', $req->allSkill);
            $astrologer->languageKnown = implode(',', $req->languageKnown);
            $astrologer->profileImage = $path;
            $astrologer->charge = $req->charge;
            $astrologer->experienceInYears = $req->experienceInYears;
            $astrologer->dailyContribution = $req->dailyContribution;
            $astrologer->hearAboutAstroguru = $req->hearAboutAstroguru;
            $astrologer->isWorkingOnAnotherPlatform = $req->isWorkingOnAnotherPlatform;
            $astrologer->whyOnBoard = $req->whyOnBoard;
            $astrologer->interviewSuitableTime = $req->interviewSuitableTime;
            $astrologer->currentCity = $req->currentCity;
            $astrologer->address = $req->address;
            $astrologer->mainSourceOfBusiness = $req->mainSourceOfBusiness;
            $astrologer->highestQualification = $req->highestQualification;
            $astrologer->degree = $req->degree;
            $astrologer->college = $req->college;
            $astrologer->learnAstrology = $req->learnAstrology;
            $astrologer->astrologerCategoryId = implode(',', $req->astrologerCategoryId);
            $astrologer->instaProfileLink = $req->instaProfileLink;
            $astrologer->linkedInProfileLink = $req->linkedInProfileLink;
            $astrologer->facebookProfileLink = $req->facebookProfileLink;
            $astrologer->websiteProfileLink = $req->websiteProfileLink;
            $astrologer->youtubeChannelLink = $req->youtubeChannelLink;
            $astrologer->isAnyBodyRefer = $req->isAnyBodyRefer;
            $astrologer->minimumEarning = $req->minimumEarning;
            $astrologer->maximumEarning = $req->maximumEarning;
            $astrologer->loginBio = $req->loginBio;
            $astrologer->NoofforeignCountriesTravel = $req->NoofforeignCountriesTravel;
            $astrologer->currentlyworkingfulltimejob = $req->currentlyworkingfulltimejob;
            $astrologer->goodQuality = $req->goodQuality;
            $astrologer->biggestChallenge = $req->biggestChallenge;
            $astrologer->whatwillDo = $req->whatwillDo;
            $astrologer->videoCallRate = $req->videoCallRate;
            $astrologer->reportRate = $req->reportRate;
            $astrologer->nameofplateform = $req->nameofplateform;
            $astrologer->monthlyEarning = $req->monthlyEarning;
            $astrologer->referedPerson = $req->referedPerson;
            $astrologer->country = $req->country;
            $astrologer->charge_usd = $req->charge_usd;
            $astrologer->videoCallRate_usd = $req->videoCallRate_usd;
            $astrologer->reportRate_usd = $req->reportRate_usd;
            $astrologer->astrologer_type = implode(',', $req->astrologer_type);


            $astrologer->whatsappNo= $req->whatsappNo;
            $astrologer->aadharNo= $req->aadharNo;
            $astrologer->pancardNo= $req->pancardNo;
            $astrologer->ifscCode= $req->ifscCode;
            $astrologer->bankBranch= $req->bankBranch;
            $astrologer->accountType= $req->accountType;
            $astrologer->bankName= $req->bankName;
            $astrologer->accountNumber= $req->accountNumber;
            $astrologer->upi= $req->upi;
            $astrologer->accountHolderName= $req->accountHolderName;

            $documents = AstrologerDocument::query()->get();
            foreach ($documents as $document) {
                $columnName = Str::snake(preg_replace('/[^a-zA-Z0-9]+/', ' ', $document->name));

                if (!Schema::hasColumn('astrologers', $columnName)) {
                    Schema::table('astrologers', function (Blueprint $table) use ($columnName) {
                        $table->string($columnName)->nullable();
                    });
                }

                if ($req->hasFile($columnName)) {
                    $docImage = base64_encode(file_get_contents($req->file($columnName)));
                    if ($docImage) {
                        $time = Carbon::now()->timestamp;
                        $destinationpath = 'public/storage/images/documents/';
                        $imageName = $columnName . '_' . $req->id . '_' . $time;
                        $docPath = $destinationpath . $imageName . '.png';
                        if (!file_exists($docPath)) {
                            \App\Helpers\MediaStorage::put($docPath, base64_decode($docImage));
                        }
                        $astrologer->$columnName = $docPath;
                        if ($columnName === 'aadhar_card_front_page') {
                            $astrologer->aadhar_card = $docPath;
                            $astrologer->aadhar_card_front = $docPath;
                        } elseif ($columnName === 'aadhar_card_back_page') {
                            $astrologer->aadhar_card_back = $docPath;
                        }
                    }
                }
            }

            $astrologer->save();

            $astroId = $astrologer->id;

            // Handle multiple other images & videos
            if ($req->hasFile('other_images')) {
                $otherMediaList = [];
                $files = $req->file('other_images');
                if (!is_array($files)) {
                    $files = [$files];
                }
                foreach ($files as $index => $mediaFile) {
                    if ($mediaFile && $mediaFile->isValid()) {
                        $extension = strtolower($mediaFile->getClientOriginalExtension() ?? 'png');
                        $isVideo = in_array($extension, ['mp4', 'mov', 'avi', 'webm', 'mkv', '3gp', 'ogg']);
                        $mediaType = $isVideo ? 'video' : 'image';
                        $folder = $isVideo ? 'astrovideos' : 'documents';
                        $mediaName = 'other_' . $astroId . '_' . time() . '_' . $index . '.' . $extension;
                        $content = file_get_contents($mediaFile->getRealPath());

                        try {
                            $savedPath = StorageHelper::uploadToActiveStorage($content, $mediaName, $folder);
                            $otherMediaList[] = [
                                'url' => $savedPath,
                                'path' => $savedPath,
                                'type' => $mediaType
                            ];
                        } catch (Exception $e) {
                            \Illuminate\Support\Facades\Log::error('Error uploading other media in add: ' . $e->getMessage());
                        }
                    }
                }
                if (!empty($otherMediaList)) {
                    $astrologer->other_images = json_encode($otherMediaList);
                    $astrologer->save();
                }
            }

            // Additional processing for availability if required

            if ($req->astrologerAvailability) {
                $this->saveAstrologerAvailability($astroId, $req->astrologerAvailability, Auth::user()->id ?? 1);
            }

            // Save Services (Puja, Consultation, Reiki) if provided
            if ($req->has('services_json')) {
                $servicesPayload = json_decode($req->services_json, true);
                if (is_array($servicesPayload)) {
                    // Save Pujas
                    if (!empty($servicesPayload['pujas'])) {
                        foreach ($servicesPayload['pujas'] as $p) {
                            \App\Models\AstrologerPuja::create([
                                'astrologer_id' => $astroId,
                                'puja_id' => $p['puja_id'],
                                'price' => $p['price'],
                                'duration' => $p['duration'] ?? null,
                                'duration_unit' => $p['duration_unit'] ?? 'minutes',
                                'is_active' => true,
                            ]);
                        }
                    }

                    // Save Consultations
                    if (!empty($servicesPayload['consultations'])) {
                        foreach ($servicesPayload['consultations'] as $c) {
                            \App\Models\AstrologerConsultationService::create([
                                'astrologer_id' => $astroId,
                                'consultation_service_id' => $c['consultation_service_id'],
                                'price' => $c['price'],
                                'duration' => $c['duration'] ?? null,
                                'duration_unit' => $c['duration_unit'] ?? 'minutes',
                                'is_active' => true,
                            ]);
                        }
                    }

                    // Save Reiki
                    if (!empty($servicesPayload['reiki'])) {
                        foreach ($servicesPayload['reiki'] as $r) {
                            \App\Models\AstrologerReikiService::create([
                                'astrologer_id' => $astroId,
                                'reiki_service_id' => $r['reiki_service_id'],
                                'price' => $r['price'],
                                'duration' => $r['duration'] ?? null,
                                'duration_unit' => $r['duration_unit'] ?? 'minutes',
                                'is_active' => true,
                            ]);
                        }
                    }
                }
            }

            DB::commit();
            return response()->json([
                'message' => 'Astrologer added successfully',
            ]);

        } catch (\Exception $e) {
            DB::rollback(); // Rollback the transaction if an error occurs

            return response()->json([
                'error' => true,
                'message' => $e->getMessage(),
                'status' => 500,
            ], 500);
        }
    }

    #----------------------------------------------------------------------------------------------------------------------------------

    public function updateSectionStatus(Request $request)
    {
        $astrologer = Astrologer::find($request->astro_id);

        if ($request->section === 'call_sections') {
            $astrologer->call_sections = $request->status;
            $sectionName = 'Call';
        } elseif ($request->section === 'chat_sections') {
            $astrologer->chat_sections = $request->status;
            $sectionName = 'Chat';
        } elseif ($request->section === 'live_sections') {
            $astrologer->live_sections = $request->status;
            $sectionName = 'Live';
        } else {
            return response()->json(['message' => 'Invalid section'], 400);
        }

        $astrologer->save();

        $statusMessage = $request->status === '1' ? " $sectionName  section is ON SuccessFully !" : "$sectionName section is OFF SuccessFully !";
        return response()->json(['message' => $statusMessage]);
    }




//  Assistant
         // Profile Boost History

     #-------------------------------------------------------------------------------------------------------------------------------------------------------
     public function astrologerAssistant(Request $request)
     {
         try {
             if (Auth::guard('web')->check()) {
                 $page = $request->page ? $request->page : 1;
                 $paginationStart = ($page - 1) * $this->limit;

                 $assistants = AstrologerAssistant::orderBy('id', 'DESC')
                     ->join('astrologers', 'astrologers.id', '=', 'astrologer_assistants.astrologerId')
                     ->select('astrologer_assistants.*','astrologers.name as astrologerName','astrologers.profileImage');
                 // Pagination
                 $assistants = $assistants->skip($paginationStart)->take($this->limit)->get();

                 $totalRecords = $assistants->count();

                 $totalPages = ceil($totalRecords / $this->limit);
                 $page = min($page, $totalPages);

                 $start = ($this->limit * ($page - 1)) + 1;
                 $end = min($this->limit * $page, $totalRecords);

                 return view('pages.astrologer-assistant', compact('assistants', 'totalPages', 'totalRecords', 'start', 'end', 'page'));
             } else {
                 return redirect('/admin/login');
             }
         } catch (Exception $e) {
             return dd($e->getMessage());
         }
     }


     public function deleteassistant(Request $request)
     {
         try {
             // return back()->with('error','This Option is disabled for Demo!');
             if (Auth::guard('web')->check()) {
                 $assistant = AstrologerAssistant::find($request->del_id);
                 if ($assistant) {
                     if ($assistant->profile) {
                         $path = $assistant->profile;

                         if (\App\Helpers\MediaStorage::has($path)) {
                             \App\Helpers\MediaStorage::delete($path);
                         }
                     }
                     $assistant->delete();

                 }
                 return redirect()->back();
             } else {
                 return redirect('/admin/login');
             }
         } catch (Exception $e) {
             return dd($e->getMessage());
         }
     }






    public function deleteAstrologer(Request $request)
    {
        try {
            if (Auth::guard('web')->check()) {
                $id = $request->del_id ?? $request->id;
                $astrologer = DB::table('astrologers')->where('id', $id)->first();
                if ($astrologer) {
                    DB::table('astrologers')->where('id', $id)->delete();
                    if (!empty($astrologer->userId)) {
                        DB::table('users')->where('id', $astrologer->userId)->delete();
                        DB::table('user_roles')->where('userId', $astrologer->userId)->delete();
                        DB::table('user_device_details')->where('userId', $astrologer->userId)->delete();
                    }
                    DB::table('astrologer_availabilities')->where('astrologerId', $id)->delete();
                    DB::table('astrologer_pujas')->where('astrologer_id', $id)->delete();
                    DB::table('astrologer_consultation_services')->where('astrologer_id', $id)->delete();
                    DB::table('astrologer_reiki_services')->where('astrologer_id', $id)->delete();
                }
                return redirect()->back()->with('success', 'Astrologer deleted successfully!');
            }
            return redirect('/admin/login');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

}
