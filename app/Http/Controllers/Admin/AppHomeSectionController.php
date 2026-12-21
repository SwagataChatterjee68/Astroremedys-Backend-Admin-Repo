<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminModel\AppHomeSection;
use Illuminate\Http\Request;
use App\Helpers\StorageHelper;
use Exception;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AppHomeSectionController extends Controller
{
    // List all sections
    public function index()
    {
        $sections = AppHomeSection::orderBy('section_group', 'ASC')->orderBy('id', 'ASC')->get();
        return view('pages.app-home-sections-list', compact('sections'));
    }

    // Add form view
    public function create()
    {
        return view('pages.add-app-home-section');
    }

    // Save new section
    public function store(Request $request)
    {
        $request->validate([
            'section_group' => 'required',
            'title' => 'required',
            'image_path' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg,webp|max:2048',
        ]);

        try {
            DB::beginTransaction();

            $path = null;
            if ($request->hasFile('image_path')) {
                $file = $request->file('image_path');
                $time = Carbon::now()->timestamp;
                $imageName = 'app_section_' . $time . '.' . $file->getClientOriginalExtension();
                $fileContent = file_get_contents($file);
                $path = StorageHelper::uploadToActiveStorage($fileContent, $imageName, 'app_sections');
            }

            AppHomeSection::create([
                'section_group' => $request->section_group,
                'title' => $request->title,
                'image_path' => $path,
                'app_route' => $request->app_route ?? '',
                'is_active' => 1
            ]);

            DB::commit();
            return redirect()->route('app-home-sections')->with('success', 'App Home Section added successfully');
        } catch (Exception $e) {
            DB::rollBack();
            return back()->with('error', $e->getMessage());
        }
    }

    // Edit form view
    public function edit($id)
    {
        $section = AppHomeSection::find($id);
        if (!$section) {
            return redirect()->route('app-home-sections')->with('error', 'Section not found');
        }
        return view('pages.add-app-home-section', compact('section'));
    }

    // Update section
    public function update(Request $request, $id)
    {
        $request->validate([
            'section_group' => 'required',
            'title' => 'required',
            'image_path' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg,webp|max:2048',
        ]);

        try {
            $section = AppHomeSection::find($id);
            if (!$section) {
                return redirect()->route('app-home-sections')->with('error', 'Section not found');
            }

            DB::beginTransaction();

            $path = $section->image_path;
            if ($request->hasFile('image_path')) {
                $file = $request->file('image_path');
                $time = Carbon::now()->timestamp;
                $imageName = 'app_section_' . $time . '.' . $file->getClientOriginalExtension();
                $fileContent = file_get_contents($file);
                $path = StorageHelper::uploadToActiveStorage($fileContent, $imageName, 'app_sections');
            }

            $section->update([
                'section_group' => $request->section_group,
                'title' => $request->title,
                'image_path' => $path,
                'app_route' => $request->app_route ?? $section->app_route,
            ]);

            DB::commit();
            return redirect()->route('app-home-sections')->with('success', 'App Home Section updated successfully');
        } catch (Exception $e) {
            DB::rollBack();
            return back()->with('error', $e->getMessage());
        }
    }

    // Delete section
    public function destroy(Request $request)
    {
        try {
            $section = AppHomeSection::find($request->del_id);
            if ($section) {
                $section->delete();
                return response()->json([
                    'error' => false,
                    'message' => 'App Home Section deleted successfully'
                ], 200);
            }
            return response()->json([
                'error' => true,
                'message' => 'App Home Section not found'
            ], 404);
        } catch (Exception $e) {
            return response()->json([
                'error' => true,
                'message' => $e->getMessage()
            ], 500);
        }
    }

    // Change status
    public function status(Request $request)
    {
        try {
            $section = AppHomeSection::find($request->id);
            if ($section) {
                $section->update([
                    'is_active' => $request->is_active
                ]);
                return response()->json([
                    'error' => false,
                    'message' => 'App Home Section status changed successfully'
                ], 200);
            }
            return response()->json([
                'error' => true,
                'message' => 'App Home Section not found'
            ], 404);
        } catch (Exception $e) {
            return response()->json([
                'error' => true,
                'message' => $e->getMessage()
            ], 500);
        }
    }
}
