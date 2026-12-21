<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AstrologerType;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class AstrologerTypeController extends Controller
{
    public $limit = 15;

    public function astrologerTypeList(Request $request)
    {
        try {
            if (Auth::guard('web')->check()) {
                $page = $request->page ? $request->page : 1;
                $paginationStart = ($page - 1) * $this->limit;
                $types = AstrologerType::query();
                $typeCount = $types->count();
                $types->orderBy('id', 'DESC');
                $types->skip($paginationStart);
                $types->take($this->limit);
                $types = $types->get();
                $totalPages = ceil($typeCount / $this->limit);
                $totalRecords = $typeCount;
                $start = ($this->limit * ($page - 1)) + 1;
                $end = ($this->limit * ($page - 1)) + $this->limit < $totalRecords
                    ? ($this->limit * ($page - 1)) + $this->limit : $totalRecords;
                return view(
                    'pages.astrologer-type-list',
                    compact('types', 'totalPages', 'totalRecords', 'start', 'end', 'page')
                );
            } else {
                return redirect('/admin/login');
            }
        } catch (Exception $e) {
            return dd($e->getMessage());
        }
    }

    public function addAstrologerTypeApi(Request $req)
    {
        try {
            $validator = Validator::make($req->all(), [
                'name' => 'required|unique:astrologer_types',
                'image' => 'nullable|image|max:2048'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'error' => $validator->errors()
                ]);
            }

            if (!Auth::guard('web')->check()) {
                return response()->json([
                    'status' => false,
                    'redirect' => '/admin/login'
                ]);
            }

            $type = AstrologerType::create([
                'name' => $req->name,
                'image' => '',
                'about' => $req->about,
                'isActive' => true,
                'show_in_consultation' => $req->has('show_in_consultation') ? true : false,
            ]);

            $finalPath = null;
            if ($req->hasFile('image')) {
                $file = $req->file('image');
                $imageContent = file_get_contents($file->getRealPath());
                $extension = $file->getClientOriginalExtension();
                $imageName = 'astrologerType_' . $type->id . '_' . time() . '.' . $extension;
                $finalPath = \App\Helpers\StorageHelper::uploadToActiveStorage(
                    $imageContent,
                    $imageName,
                    'astrologer_types'
                );
            }

            $type->image = $finalPath;
            $type->save();

            return response()->json([
                'status' => true,
                'message' => 'Astrologer Type added successfully',
                'redirect' => route('astrologerTypes')
            ]);
        } catch (Exception $e) {
            return response()->json([
                'status' => false,
                'error' => $e->getMessage()
            ]);
        }
    }

    public function editAstrologerTypeApi(Request $request)
    {
        try {
            if (!Auth::guard('web')->check()) {
                return redirect('/admin/login');
            }

            $type = AstrologerType::find($request->filed_id);
            if (!$type) {
                return back()->with('error', 'Astrologer type not found!');
            }

            $finalPath = $type->image;
            if ($request->hasFile('image')) {
                $file = $request->file('image');
                $imageContent = file_get_contents($file->getRealPath());
                $extension = $file->getClientOriginalExtension();
                $imageName = 'astrologerType_' . $type->id . '_' . time() . '.' . $extension;
                $finalPath = \App\Helpers\StorageHelper::uploadToActiveStorage(
                    $imageContent,
                    $imageName,
                    'astrologer_types'
                );
            }

            $type->update([
                'name' => $request->name,
                'image' => $finalPath,
                'about' => $request->about,
                'show_in_consultation' => $request->has('show_in_consultation') ? true : false,
            ]);

            return redirect()->route('astrologerTypes')->with('message', 'Astrologer Type updated successfully');
        } catch (Exception $e) {
            return back()->with('error', 'Something went wrong: ' . $e->getMessage());
        }
    }

    public function astrologyTypeStatusApi(Request $request)
    {
        try {
            $type = AstrologerType::find($request->status_id);
            if (Auth::guard('web')->check()) {
                $type->isActive = !$type->isActive;
                $type->update();
                return redirect()->route('astrologerTypes');
            } else {
                return redirect('/admin/login');
            }
        } catch (Exception $e) {
            return dd($e->getMessage());
        }
    }


    public function deleteAstrologerType(Request $request)
    {
        try {
            if (Auth::guard('web')->check()) {
                $id = $request->del_id ?? $request->id;
                AstrologerType::where('id', $id)->delete();
                return redirect()->back()->with('success', 'Astrologer type deleted successfully!');
            }
            return redirect('/admin/login');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

}
