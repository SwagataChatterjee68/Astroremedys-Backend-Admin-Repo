<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ReikiService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Carbon\Carbon;
use App\Helpers\StorageHelper;

define('LOGINPATH', '/admin/login');

class ReikiServiceController extends Controller
{
    public $limit = 15;

    public function getReikiServices(Request $request)
    {
        try {
            if (Auth::guard('web')->check()) {
                $page = $request->page ? $request->page : 1;
                $paginationStart = ($page - 1) * $this->limit;

                $services = ReikiService::query()->orderBy('id', 'DESC')
                    ->skip($paginationStart)
                    ->take($this->limit)
                    ->get();
                
                $serviceCount = ReikiService::count();
                $totalPages = ceil($serviceCount / $this->limit);
                $totalRecords = $serviceCount;
                $start = $paginationStart + 1;
                $end = min($paginationStart + $this->limit, $totalRecords);

                return view('pages.reiki-services', compact('services', 'totalPages', 'totalRecords', 'start', 'end', 'page'));
            } else {
                return redirect(LOGINPATH);
            }
        } catch (\Exception $e) {
            return dd($e->getMessage());
        }
    }

    public function addReikiService(Request $req)
    {
        try {
            if (Auth::guard('web')->check()) {
                $req->validate([
                    'title' => 'required|string',
                    'image' => 'nullable|file|mimes:jpg,jpeg,png,webp|max:5120',
                    'subtitle' => 'nullable|string',
                    'about_description' => 'nullable|string',
                ]);

                $service = ReikiService::create([
                    'title' => $req->title,
                    'subtitle' => $req->subtitle,
                    'about_description' => $req->about_description,
                    'isActive' => 1,
                ]);

                $path = null;
                if ($req->hasFile('image')) {
                    $file = $req->file('image');
                    $fileContent = file_get_contents($file->getRealPath());
                    $time = Carbon::now()->timestamp;
                    $fileName = 'reiki_' . $service->id . '_' . $time . '.' . $file->getClientOriginalExtension();
                    $path = StorageHelper::uploadToActiveStorage($fileContent, $fileName, 'reiki_services');
                }

                $service->image = $path;
                $service->save();

                return redirect()->route('reikiServices')->with('success', 'Reiki Service added successfully!');
            } else {
                return redirect(LOGINPATH);
            }
        } catch (\Exception $e) {
            return dd('Error: ' . $e->getMessage());
        }
    }

    public function editReikiService(Request $req)
    {
        try {
            if (Auth::guard('web')->check()) {
                $service = ReikiService::find($req->filed_id);
                if (!$service) {
                    return redirect()->route('reikiServices')->with('error', 'Service not found!');
                }

                $path = $service->image;

                if ($req->hasFile('image')) {
                    $file = $req->file('image');
                    $fileContent = file_get_contents($file->getRealPath());
                    $time = Carbon::now()->timestamp;
                    $fileName = 'reiki_' . $service->id . '_' . $time . '.' . $file->getClientOriginalExtension();

                    if ($service->image && Str::contains($service->image, 'storage')) {
                        $oldPath = public_path(str_replace('public/', '', $service->image));
                        if (\App\Helpers\MediaStorage::has($oldPath)) {
                            \App\Helpers\MediaStorage::delete($oldPath);
                        }
                    }
                    $path = StorageHelper::uploadToActiveStorage($fileContent, $fileName, 'reiki_services');
                }

                $service->image = $path;
                $service->title = $req->title;
                $service->subtitle = $req->subtitle;
                $service->about_description = $req->about_description;
                $service->update();

                return redirect()->route('reikiServices')->with('success', 'Reiki Service updated successfully!');
            } else {
                return redirect(LOGINPATH);
            }
        } catch (\Exception $e) {
            return dd('Error: ' . $e->getMessage());
        }
    }

    public function reikiServiceStatus(Request $request)
    {
        try {
            if (Auth::guard('web')->check()) {
                $service = ReikiService::find($request->status_id);
                if ($service) {
                    $service->isActive = !$service->isActive;
                    $service->update();
                }
                return redirect()->route('reikiServices');
            } else {
                return redirect(LOGINPATH);
            }
        } catch (\Exception $e) {
            return dd($e->getMessage());
        }
    }
    
    public function deleteReikiService(Request $request)
    {
        try {
            if (Auth::guard('web')->check()) {
                $service = ReikiService::find($request->del_id);
                if ($service) {
                    $service->delete();
                }
                return redirect()->route('reikiServices');
            } else {
                return redirect(LOGINPATH);
            }
        } catch (\Exception $e) {
            return dd($e->getMessage());
        }
    }
}
