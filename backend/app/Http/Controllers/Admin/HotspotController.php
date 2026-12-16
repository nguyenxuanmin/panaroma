<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Panaroma;
use App\Models\Hotspot;
use App\Models\Building;
use App\Models\Floor;
use App\Models\Project;

class HotspotController extends Controller
{
    public function show(){
        $allowedSorts = [
            'title'    => 'hotspots.title',
            'panaroma' => 'p1_name',
            'target'   => 'p2_name',
            'created'  => 'hotspots.created_at',
        ];
        $dir = strtolower(request()->query('dir')) === 'desc' ? 'desc' : 'asc';
        $sortKey = array_key_exists(request()->query('sort'), $allowedSorts) ? request()->query('sort') : 'title';

        $projectId = request()->query('project_id');
        $buildingId = request()->query('building_id');
        $floorId = request()->query('floor_id');
        $panaromaId = request()->query('panaroma_id');

        $hotspots = Hotspot::query()
            ->leftJoin('panaromas as p1', 'hotspots.panaroma_id', '=', 'p1.id')
            ->leftJoin('panaromas as p2', 'hotspots.target_panaroma_id', '=', 'p2.id')
            ->leftJoin('buildings as single_buildings', 'p1.building_id', '=', 'single_buildings.id')
            ->leftJoin('floors', 'p1.floor_id', '=', 'floors.id')
            ->leftJoin('buildings as group_buildings', 'floors.building_id', '=', 'group_buildings.id')
            ->select('hotspots.*', 'p1.name as p1_name', 'p2.name as p2_name')
            ->with(['panaroma', 'targetPanaroma'])
            ->when(!empty($projectId), function ($query) use ($projectId) {
                $query->where(function ($subQuery) use ($projectId) {
                    $subQuery->where('single_buildings.project_id', $projectId)
                        ->orWhere('group_buildings.project_id', $projectId);
                });
            })
            ->when(!empty($buildingId), function ($query) use ($buildingId) {
                $query->where(function ($subQuery) use ($buildingId) {
                    $subQuery->where('p1.building_id', $buildingId)
                        ->orWhere('floors.building_id', $buildingId);
                });
            })
            ->when(!empty($floorId), function ($query) use ($floorId) {
                $query->where('p1.floor_id', $floorId);
            })
            ->when(!empty($panaromaId), function ($query) use ($panaromaId) {
                $query->where('hotspots.panaroma_id', $panaromaId);
            })
            ->orderByRaw($allowedSorts[$sortKey] . ' ' . $dir . ', hotspots.id asc')
            ->paginate(20);
        $hotspots->appends(request()->query());

        $projects = Project::orderBy('name','asc')->get();

        $buildings = Building::query()
            ->when(!empty($projectId), function ($query) use ($projectId) {
                $query->where('project_id', $projectId);
            })
            ->orderBy('name','asc')
            ->get();

        $floors = Floor::query()
            ->leftJoin('buildings', 'floors.building_id', '=', 'buildings.id')
            ->select('floors.*')
            ->when(!empty($buildingId), function ($query) use ($buildingId) {
                $query->where('floors.building_id', $buildingId);
            })
            ->when(!empty($projectId) && empty($buildingId), function ($query) use ($projectId) {
                $query->where('buildings.project_id', $projectId);
            })
            ->orderBy('floors.name','asc')
            ->get();

        $panaromas = Panaroma::query()
            ->leftJoin('buildings as single_buildings', 'panaromas.building_id', '=', 'single_buildings.id')
            ->leftJoin('floors', 'panaromas.floor_id', '=', 'floors.id')
            ->leftJoin('buildings as group_buildings', 'floors.building_id', '=', 'group_buildings.id')
            ->select('panaromas.*')
            ->when(!empty($projectId), function ($query) use ($projectId) {
                $query->where(function ($subQuery) use ($projectId) {
                    $subQuery->where('single_buildings.project_id', $projectId)
                        ->orWhere('group_buildings.project_id', $projectId);
                });
            })
            ->when(!empty($buildingId), function ($query) use ($buildingId) {
                $query->where(function ($subQuery) use ($buildingId) {
                    $subQuery->where('panaromas.building_id', $buildingId)
                        ->orWhere('floors.building_id', $buildingId);
                });
            })
            ->when(!empty($floorId), function ($query) use ($floorId) {
                $query->where('panaromas.floor_id', $floorId);
            })
            ->orderBy('panaromas.name','asc')
            ->get();

        return view('admin.hotspot.list',[
            'hotspots' => $hotspots,
            'projects' => $projects,
            'buildings' => $buildings,
            'floors' => $floors,
            'panaromas' => $panaromas,
            'projectId' => $projectId,
            'buildingId' => $buildingId,
            'floorId' => $floorId,
            'panaromaId' => $panaromaId
        ]);
    }

    public function add(){
        $titlePage = "Create New Hotspot";
        $action = "add";
        $panaromas = Panaroma::orderBy('name','asc')->get();
        $targetPanaromas = Panaroma::orderBy('name','asc')->get();
        return view('admin.hotspot.main',[
            'titlePage' => $titlePage,
            'panaromas' => $panaromas,
            'action' => $action,
            'targetPanaromas' => $targetPanaromas
        ]);
    }

    public function edit($id){
        $titlePage = "Update Hotspot";
        $action = "edit";
        $hotspot = Hotspot::find($id);
        $panaromas = Panaroma::orderBy('name','asc')->get();
        $targetPanaromas = Panaroma::orderBy('name','asc')->get();
        return view('admin.hotspot.main',[
            'titlePage' => $titlePage,
            'action' => $action,
            'panaromas' => $panaromas,
            'targetPanaromas' => $targetPanaromas,
            'hotspot' => $hotspot
        ]);
    }

    public function save(Request $request){
        $title = $request->title;
        $panaromaId = $request->panaroma;
        $targetPanaromaId = $request->targetPanaroma;
        $yaw = $request->yaw;
        $pitch = $request->pitch;
        $action = $request->action;

        if (empty($title)) {
            return response()->json([
                'success' => false,
                'message' => 'The title cannot be left blank.'
            ]);
        }

        if (empty($panaromaId)) {
            return response()->json([
                'success' => false,
                'message' => 'Please select a panaroma.'
            ]);
        }

        if (empty($targetPanaromaId)) {
            return response()->json([
                'success' => false,
                'message' => 'Please select a target panaroma.'
            ]);
        }

        if ($yaw === null || $yaw === '') {
            return response()->json([
                'success' => false,
                'message' => 'Please select a hotspot location.'
            ]);
        }

        if ($action === 'add') {
            $hotspot = new Hotspot();
        } else {
            $hotspot = Hotspot::find($request->id);
            if (!$hotspot) {
                return response()->json(['success'=>false,'message'=>'Hotspot not found.'],404);
            }
        }
        
        $hotspot->panaroma_id = $panaromaId;
        $hotspot->target_panaroma_id = $targetPanaromaId;
        $hotspot->title = $title;
        $hotspot->yaw = $yaw;
        $hotspot->pitch = $pitch;
        $hotspot->save();

        return response()->json([
            'success' => true,
            'message' => ""
        ]);
    }

    public function delete(Request $request){
        $hotspot = Hotspot::find($request->id);
        if (!$hotspot) {
            return response()->json(['success'=>false,'message'=>'Hotspot not found.'],404);
        }
        $hotspot->delete();
        return response()->json([
            'success' => true
        ]);
    }
}
