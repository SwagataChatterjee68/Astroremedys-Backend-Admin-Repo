<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminModel\Language;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use App\Models\MstControl;

class SystemFlagController extends Controller
{
    public function getSystemFlag(Request $req)
    {
    // dd('hello systemflag')
    try {
        if (Auth::guard('web')->check()) {
            $flagGroup = DB::table('flaggroup')->whereNull('parentFlagGroupId')->get();

            for ($i = 0; $i < count($flagGroup); $i++) {
                $subGroup = DB::table('flaggroup')
                    ->where('viewenable', 1)
                    ->where('parentFlagGroupId', $flagGroup[$i]->id)
                    ->get();

                if ($subGroup && count($subGroup) > 0) {
                    for ($j = 0; $j < count($subGroup); $j++) {
                        $systemFlag = DB::table('systemflag')
                            ->where('isActive', 1)
                            ->where('flagGroupId', $subGroup[$j]->id)
                            ->get();
                        $subGroup[$j]->systemFlag = $systemFlag;
                    }

                    $flagGroup[$i]->subGroup = $subGroup;

                    $systemFlag = DB::table('systemflag')
                        ->where('flagGroupId', $flagGroup[$i]->id)
                        ->get();
                    $flagGroup[$i]->systemFlag = $systemFlag;
                } else {
                    $systemFlag = DB::table('systemflag')
                        ->where('flagGroupId', $flagGroup[$i]->id)
                        ->get();
                    $flagGroup[$i]->systemFlag = $systemFlag;
                    $flagGroup[$i]->subGroup = [];
                }
            }
            $language = Language::query()->get();
            $mstData = MstControl::query()->get();
            $astroApiCallType = isset($mstData[0]) ? $mstData[0]->astro_api_call_type : null;

            return view('pages.system-flag', compact('flagGroup', 'language', 'astroApiCallType'));
        } else {
            return redirect('/admin/login');
        }
    } catch (\Exception $e) {
        return $e->getMessage();
    }
    }

    public function editSystemFlag(Request $req)
    {
        // dd($req);
        try {
            if (Auth::guard('web')->check()) {
                $flaggroups = $req->input('flaggroups', []);
                foreach ($flaggroups as $subGroupId => $data) {
                    $isActive = $data['isActive'] ?? 0; // Default to 0 if not present

                    DB::table('flaggroup')
                        ->where('id', '=', $data['id'])
                        ->update(['isActive' => $isActive]);
                }
                foreach ($req->group as $flag) {
                    if (array_key_exists('systemFlag', $flag) && count($flag['systemFlag']) > 0) {
                        foreach ($flag['systemFlag'] as $flagvalue) {
                            if (array_key_exists('value', $flagvalue)) {

                                // --- STORAGE PROVIDER LOGIC START ---
                            if ($flagvalue['name'] === 'storege_provider') {
                                // Reset all providers to isActive = 0
                                DB::table('flaggroup')
                                    ->whereIn('flagGroupName', ['google_bucket', 'aws_bucket', 'digital_ocean'])
                                    ->update(['isActive' => 0]);

                                // Set selected provider to isActive = 1
                                DB::table('flaggroup')
                                    ->where('flagGroupName', $flagvalue['value'])
                                    ->update(['isActive' => 1]);
                            }
                            // --- STORAGE PROVIDER LOGIC END ---
                            
                                $this->saveFlag($flagvalue);
                            }
                        }
                    }
                    if (array_key_exists('subGroup', $flag) && count($flag['subGroup']) > 0) {
                        foreach ($flag['subGroup'] as $flagvalue) {
                            foreach ($flagvalue['systemFlag'] as $sys) {
                                if (array_key_exists('value', $sys)) {
                                    $this->saveFlag($sys);
                                }
                            }
                        }
                    }
                }

                return response()->json([
                    'success' => "SystemFlag Update",
                ]);
            } else {
                return redirect('/admin/login');
            }
        } catch (\Throwable $e) {
            report($e);
            return response()->json(['success' => false, 'message' => 'The settings could not be saved. Please try again.'], 500);
        }
    }

    /** Saves one setting of the form. */
    private function saveFlag(array $flag): void
    {
        $value = $flag['value'];
        $type = $flag['valueType'] ?? null;

        if ($type === 'File' || $type === 'Video') {
            if ($value instanceof UploadedFile) {
                $old = DB::table('systemflag')->where('name', $flag['name'])->value('value');
                $path = 'storage/uploads' . $flag['name'] . Carbon::now()->timestamp . ($type === 'Video' ? '.mp4' : '.png');
                \App\Helpers\MediaStorage::put($path, file_get_contents($value->getRealPath()));
                \App\Helpers\MediaStorage::delete($old);
                $value = $path;
            } elseif ($type === 'Video' && empty($value)) {
                $value = ''; // the admin chose "Disable"
            } else {
                return; // no new file was chosen: the form only sends back the saved path
            }
        } elseif ($type === 'MultiSelect') {
            $value = implode(',', (array) $value);
        }

        DB::table('systemflag')->where('name', $flag['name'])->update(['value' => $value]);
    }
}
