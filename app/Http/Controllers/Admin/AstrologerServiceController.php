<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\AstrologerPuja;
use App\Models\AstrologerConsultationService;
use App\Models\AstrologerReikiService;
use Illuminate\Support\Facades\DB;
use Exception;

class AstrologerServiceController extends Controller
{
    public function getServices($id)
    {
        try {
            $pujas = AstrologerPuja::with('puja')
                ->where('astrologer_id', $id)
                ->where('is_active', true)
                ->get();
                
            $consultations = AstrologerConsultationService::with('consultationType')
                ->where('astrologer_id', $id)
                ->where('is_active', true)
                ->get();
                
            $reiki = AstrologerReikiService::with('reikiService')
                ->where('astrologer_id', $id)
                ->where('is_active', true)
                ->get();
                
            return response()->json([
                'success' => true,
                'data' => [
                    'pujas' => $pujas,
                    'consultations' => $consultations,
                    'reiki' => $reiki
                ]
            ]);
        } catch (Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()]);
        }
    }

    public function saveServices(Request $request, $id)
    {
        try {
            DB::beginTransaction();

            // --- PUJAS ---
            $incomingPujas = $request->pujas ?? [];
            $incomingPujaIds = [];
            foreach ($incomingPujas as $item) {
                if (!isset($item['puja_id'])) continue;
                $incomingPujaIds[] = $item['puja_id'];
                
                AstrologerPuja::updateOrCreate(
                    [
                        'astrologer_id' => $id, 
                        'puja_id' => $item['puja_id']
                    ],
                    [
                        'price' => $item['price'] ?? null, 
                        'duration' => $item['duration'] ?? null,
                        'duration_unit' => $item['duration_unit'] ?? 'minutes', 
                        'is_active' => true
                    ]
                );
            }
            // Deactivate removed pujas
            if(count($incomingPujaIds) > 0) {
                AstrologerPuja::where('astrologer_id', $id)
                    ->whereNotIn('puja_id', $incomingPujaIds)
                    ->update(['is_active' => false]);
            } else {
                AstrologerPuja::where('astrologer_id', $id)
                    ->update(['is_active' => false]);
            }

            // --- CONSULTATIONS ---
            $incomingConsultations = $request->consultations ?? [];
            $incomingConsultationIds = [];
            foreach ($incomingConsultations as $item) {
                if (!isset($item['consultation_service_id'])) continue;
                $incomingConsultationIds[] = $item['consultation_service_id'];
                
                AstrologerConsultationService::updateOrCreate(
                    [
                        'astrologer_id' => $id, 
                        'consultation_service_id' => $item['consultation_service_id']
                    ],
                    [
                        'price' => $item['price'] ?? null, 
                        'duration' => $item['duration'] ?? null,
                        'duration_unit' => $item['duration_unit'] ?? 'minutes', 
                        'is_active' => true
                    ]
                );
            }
            // Deactivate removed consultations
            if(count($incomingConsultationIds) > 0) {
                AstrologerConsultationService::where('astrologer_id', $id)
                    ->whereNotIn('consultation_service_id', $incomingConsultationIds)
                    ->update(['is_active' => false]);
            } else {
                AstrologerConsultationService::where('astrologer_id', $id)
                    ->update(['is_active' => false]);
            }

            // --- REIKI ---
            $incomingReiki = $request->reiki ?? [];
            $incomingReikiIds = [];
            foreach ($incomingReiki as $item) {
                if (!isset($item['reiki_service_id'])) continue;
                $incomingReikiIds[] = $item['reiki_service_id'];
                
                AstrologerReikiService::updateOrCreate(
                    [
                        'astrologer_id' => $id, 
                        'reiki_service_id' => $item['reiki_service_id']
                    ],
                    [
                        'price' => $item['price'] ?? null, 
                        'duration' => $item['duration'] ?? null,
                        'duration_unit' => $item['duration_unit'] ?? 'minutes', 
                        'is_active' => true
                    ]
                );
            }
            // Deactivate removed reiki
            if(count($incomingReikiIds) > 0) {
                AstrologerReikiService::where('astrologer_id', $id)
                    ->whereNotIn('reiki_service_id', $incomingReikiIds)
                    ->update(['is_active' => false]);
            } else {
                AstrologerReikiService::where('astrologer_id', $id)
                    ->update(['is_active' => false]);
            }

            DB::commit();
            return response()->json(['success' => true, 'message' => 'Services updated successfully']);

        } catch (Exception $e) {
            DB::rollBack();
            return response()->json(['success' => false, 'message' => $e->getMessage()]);
        }
    }

    public function deleteService(Request $request)
    {
        try {
            $type = $request->type;
            $id = $request->id;
            
            if ($type == 'puja') {
                AstrologerPuja::where('id', $id)->delete();
            } else if ($type == 'consultation') {
                AstrologerConsultationService::where('id', $id)->delete();
            } else if ($type == 'reiki') {
                AstrologerReikiService::where('id', $id)->delete();
            }
            
            return response()->json(['success' => true, 'message' => 'Service removed successfully']);
        } catch (Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()]);
        }
    }
}
