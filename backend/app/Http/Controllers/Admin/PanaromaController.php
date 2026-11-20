<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Services\AdminService;
use App\Models\Floor;
use App\Models\Building;
use App\Models\Panaroma;
use App\Models\PanaromaImage;
use App\Models\Project;
use Illuminate\Support\Facades\DB;

class PanaromaController extends Controller
{
    public function __construct()
    {
        $this->adminService = new AdminService;
    }

    public function show(){
        // Sort theo header: sort in whitelist, dir chỉ asc/desc
        $allowedSorts = [
            'title'       => 'panaromas.name',
            'order'       => 'panaromas.order',
            'category'    => 'buildings_name',
            'subcategory' => 'floors_name',
        ];
        $dir = strtolower(request()->query('dir')) === 'desc' ? 'desc' : 'asc';
        $sortKey = array_key_exists(request()->query('sort'), $allowedSorts) ? request()->query('sort') : 'title';

        $projectId = request()->query('project_id');
        $buildingId = request()->query('building_id');
        $floorId = request()->query('floor_id');

        $panaromas = Panaroma::query()
            ->leftJoin('buildings as single_buildings', 'panaromas.building_id', '=', 'single_buildings.id')
            ->leftJoin('floors', 'panaromas.floor_id', '=', 'floors.id')
            ->leftJoin('buildings as group_buildings', 'floors.building_id', '=', 'group_buildings.id')
            ->select(
                'panaromas.*',
                DB::raw('COALESCE(single_buildings.name, group_buildings.name) as buildings_name'),
                'floors.name as floors_name'
            )
            ->with(['building', 'floor.building'])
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
            ->orderByRaw($allowedSorts[$sortKey] . ' ' . $dir . ', panaromas.id asc')
            ->paginate(10);
        $panaromas->appends(request()->query());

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

        return view('admin.panaroma.list',[
            'panaromas' => $panaromas,
            'projects' => $projects,
            'buildings' => $buildings,
            'floors' => $floors,
            'projectId' => $projectId,
            'buildingId' => $buildingId,
            'floorId' => $floorId
        ]);
    }

    public function add(){
        $titlePage = "Create New Panaroma";
        $action = "add";
        $buildings = Building::with('floors')->orderBy('name','asc')->get();
        return view('admin.panaroma.main',[
            'titlePage' => $titlePage,
            'buildings' => $buildings,
            'action' => $action
        ]);
    }

    public function edit($id){
        $titlePage = "Update Panaroma";
        $action = "edit";
        $panaroma = Panaroma::with('panaromaImages')->find($id);
        $buildings = Building::with('floors')->orderBy('name','asc')->get();
        return view('admin.panaroma.main',[
            'titlePage' => $titlePage,
            'action' => $action,
            'buildings' => $buildings,
            'panaroma' => $panaroma
        ]);
    }

    public function save(Request $request){
        $title = $request->title;
        $buildingId = $request->building_id;
        $floorId = $request->floor_id;
        $map_x = $request->map_x;
        $map_y = $request->map_y;
        $map_angle = $request->map_angle;
        $yaw = $request->yaw;
        $pitch = $request->pitch;
        $image = $request->file('image');
        $imageName = $image ? $image->getClientOriginalName() : '';
        $panaromaImages = $request->file('panaromaImages');
        $action = $request->action;
        $order = $request->order;
        $link = $request->link;
        $idPanaromaImages = $request->input('idPanaromaImage');
        $titlePanaromaImages = $request->input('titlePanaromaImage');

        if (empty($title)) {
            return response()->json([
                'success' => false,
                'message' => 'The title cannot be left blank.'
            ]);
        }

        // Validate building -> single: need building_id, group: need floor_id
        $targetBuilding = null;
        $targetFloor = null;
        $isSingle = false;

        if (empty($buildingId)) {
            return response()->json([
                'success' => false,
                'message' => 'Please select a Panaroma Category.'
            ]);
        }
        $targetBuilding = Building::with('floors')->find($buildingId);
        if (!$targetBuilding) {
            return response()->json(['success'=>false,'message'=>'Panaroma Category not found.']);
        }
        $isSingle = $targetBuilding->type === 'single';
        if ($isSingle) {
            // single => floor_id must be null
            $floorId = null;
        } else {
            // group => phải chọn floor thuộc building đó
            if (empty($floorId)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Group Panaroma Category requires a Panaroma Sub-Category. Please select a Panaroma Sub-Category.'
                ]);
            }
            $targetFloor = Floor::where('id',$floorId)->where('building_id',$targetBuilding->id)->first();
            if (!$targetFloor) {
                return response()->json(['success'=>false,'message'=>'Panaroma Sub-Category does not belong to selected Panaroma Category.']);
            }
        }

        if (empty($order)) {
            return response()->json([
                'success' => false,
                'message' => 'The numerical order cannot be left blank.'
            ]);
        }

        if ($action == 'add' && empty($imageName)) {
            return response()->json([
                'success' => false,
                'message' => 'The image field cannot be left blank.'
            ]);
        }

        if ($map_x === null || $map_x === '') {
            return response()->json([
                'success' => false,
                'message' => 'Please select a panaroma location.'
            ]);
        }

        if ($action === 'add') {
            $panaroma = new Panaroma();
            $imageUrl = 'storage/panaromas/' . time() . '_' . $imageName;
            if ($isSingle) {
                $number = Panaroma::where('building_id',$targetBuilding->id)->count() + 1;
            } else {
                $number = Panaroma::where('floor_id',$targetFloor->id)->count() + 1;
            }
        } else {
            $panaroma = Panaroma::find($request->id);
            if (!empty($imageName)) {
                $imagePath = public_path($panaroma->thumbnail);
                if (file_exists($imagePath) && is_file($imagePath)) {
                    unlink($imagePath);
                }
                $imageUrl = 'storage/panaromas/' . time() . '_' . $imageName;
            } else {
                $imageUrl = $panaroma->thumbnail;
            }
            $number = $panaroma->number;
        }

        if (isset($image)) {
            $messageError = $this->adminService->generateImage($image,'panaromas');
            if($messageError != ""){
                return response()->json([
                    'success' => false,
                    'message' => $messageError
                ]);
            }
        }

        if ($isSingle) {
            $panaroma->building_id = $targetBuilding->id;
            $panaroma->floor_id = null;
        } else {
            $panaroma->building_id = null;
            $panaroma->floor_id = $targetFloor->id;
        }
        $panaroma->name = $title;
        $panaroma->code = $title;
        $panaroma->thumbnail = $imageUrl;
        $panaroma->url = $imageUrl;
        $panaroma->number = $number;
        $panaroma->map_x = $map_x;
        $panaroma->map_y = $map_y;
        $panaroma->map_angle = $map_angle;
        $panaroma->default_yaw = $yaw;
        $panaroma->default_pitch = $pitch;
        $panaroma->order = $order;
        $panaroma->link = $link;
        $panaroma->save();

        if (isset($idPanaromaImages)) {
            foreach ($idPanaromaImages as $key => $item) {
                if (isset($item)) {
                    $filePanaromaImage = PanaromaImage::find($item);
                }else{
                    $filePanaromaImage = new PanaromaImage();
                    if (isset($panaromaImages[$key])) {
                        $panaromaImage = $panaromaImages[$key];
                        $panaromaImageName = time() . '_' . basename($panaromaImage->getClientOriginalName());
                        $uploadDir = public_path('storage/panaroma-images/');
                        if (!is_dir($uploadDir)) {
                            mkdir($uploadDir, 0755, true);
                        }
                        $panaromaImage->move($uploadDir, $panaromaImageName);
                        $panaromaImageUrl = 'storage/panaroma-images/' . $panaromaImageName;
                        $filePanaromaImage->thumbnail = $panaromaImageUrl;
                    }
                }
                $filePanaromaImage->title = trim($titlePanaromaImages[$key]);
                $filePanaromaImage->panaroma_id = $panaroma->id;
                $filePanaromaImage->save();
            }
        }

        return response()->json([
            'success' => true,
            'message' => ""
        ]);
    }

    public function delete(Request $request){
        $panaroma = Panaroma::with('panaromaImages')->find($request->id);
        $imagePath = public_path($panaroma->thumbnail);
        if (file_exists($imagePath) && is_file($imagePath)) {
            unlink($imagePath);
        }
        foreach ($panaroma->panaromaImages as $panaromaImage) {
            $imagePathpanaroma = public_path($panaromaImage->thumbnail);
            if (file_exists($imagePathpanaroma) && is_file($imagePathpanaroma)) {
                unlink($imagePathpanaroma);
            }
        }
        $panaroma->delete();
        return response()->json([
            'success' => true
        ]);
    }

    public function deletePanaromaImage(Request $request){
        $panaromaImage = PanaromaImage::find($request->id);
        $imagePath = public_path($panaromaImage->thumbnail);
        if (file_exists($imagePath) && is_file($imagePath)) {
            unlink($imagePath);
        }
        $panaromaImage->delete();
        return response()->json([
            'success' => true
        ]);
    }
}
