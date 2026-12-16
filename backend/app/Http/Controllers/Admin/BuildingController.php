<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Services\AdminService;
use App\Models\Project;
use App\Models\Building;
 
class BuildingController extends Controller
{
    public function __construct()
    {
        $this->adminService = new AdminService;
    }

    public function show(){
        $allowedSorts = [
            'title'   => 'buildings.name',
            'type'    => 'buildings.type',
            'status'  => 'buildings.status',
            'order' => 'buildings.order',
            'project' => 'projects_name',
        ];
        $dir = strtolower(request()->query('dir')) === 'desc' ? 'desc' : 'asc';
        $sortKey = array_key_exists(request()->query('sort'), $allowedSorts) ? request()->query('sort') : 'title';

        $projectId = request()->query('project_id');

        $buildings = Building::query()
            ->leftJoin('projects', 'buildings.project_id', '=', 'projects.id')
            ->select('buildings.*', 'projects.name as projects_name')
            ->with('project')
            ->when(!empty($projectId), function ($query) use ($projectId) {
                $query->where('buildings.project_id', $projectId);
            })
            ->orderByRaw($allowedSorts[$sortKey] . ' ' . $dir . ', buildings.id asc')
            ->paginate(20);
        $buildings->appends(request()->query());

        $projects = Project::orderBy('name','asc')->get();

        return view('admin.building.list',[
            'buildings' => $buildings,
            'projects' => $projects,
            'projectId' => $projectId
        ]);
    }

    public function add(){
        $titlePage = "Create New Panaroma Category";
        $action = "add";
        $projects = Project::orderBy('name','asc')->get();
        return view('admin.building.main',[
            'titlePage' => $titlePage,
            'action' => $action,
            'projects' => $projects
        ]);
    }

    public function edit($id){
        $titlePage = "Update Panaroma Category";
        $action = "edit";
        $building = Building::find($id);
        $projects = Project::orderBy('name','asc')->get();
        return view('admin.building.main',[
            'titlePage' => $titlePage,
            'action' => $action,
            'building' => $building,
            'projects' => $projects
        ]);
    }

    public function save(Request $request){
        $title = $request->title;
        $type = $request->type ?? 'single';
        if (!in_array($type, ['single', 'group'])) $type = 'single';
        $image = $request->file('image');
        $imageName = $image ? $image->getClientOriginalName() : '';
        $project = $request->project;
        $order = $request->order;
        $action = $request->action;
        if (isset($request->status)) {
            $status = 1;
        } else {
            $status = 0;
        }

        if (empty($title)) {
            return response()->json([
                'success' => false,
                'message' => 'The title cannot be left blank.'
            ]);
        }

        if (!isset($project)) {
            return response()->json([
                'success' => false,
                'message' => 'Please select a project.'
            ]);
        }

        if ($type === 'single' && $action == 'add' && empty($imageName)) {
            return response()->json([
                'success' => false,
                'message' => 'The image field cannot be left blank for single building.'
            ]);
        }

        if (empty($order)) {
            return response()->json([
                'success' => false,
                'message' => 'The numerical order cannot be left blank.'
            ]);
        }

        $imageUrl = null;
        if ($action === 'add') {
            $building = new Building();
            if ($type === 'single') {
                $imageUrl = 'storage/buildings/' . time() . '_' . $imageName;
            }
        } else {
            $building = Building::find($request->id);
            if (!$building) {
                return response()->json(['success'=>false,'message'=>'Building not found.'],404);
            }

            $checkType = Building::with('panaromas')->where('id',$request->id)->where('type',"!=",$type)->first();
            
            if(isset($checkType->panaromas)){
                return response()->json([
                    'success' => false,
                    'message' => 'Panaromas already exist within the Panaroma Category, the type cannot be changed.'
                ]);
            }
            
            if ($type === 'group') {
                if (!empty($building->plan_image)) {
                    $old = public_path($building->plan_image);
                    if (file_exists($old) && is_file($old)) @unlink($old);
                }
                $imageUrl = null;
            } else {
                if (!empty($imageName)) {
                    if (!empty($building->plan_image)) {
                        $old = public_path($building->plan_image);
                        if (file_exists($old) && is_file($old)) @unlink($old);
                    }
                    $imageUrl = 'storage/buildings/' . time() . '_' . $imageName;
                } else {
                    $imageUrl = $building->plan_image;
                }
            }
        }

        if ($type === 'single' && isset($image)) {
            $messageError = $this->adminService->generateImage($image,'buildings');
            if($messageError != ""){
                return response()->json([
                    'success' => false,
                    'message' => $messageError
                ]);
            }
        }
        
        $building->project_id = $project;
        $building->name = $title;
        $building->type = $type;
        $building->plan_image = $imageUrl;
        $building->order = $order;
        $building->status = $status;
        $building->save();

        return response()->json([
            'success' => true,
            'message' => ""
        ]);
    }

    public function delete(Request $request){
        $building = Building::with(['floors.panaromas.panaromaImages', 'panaromas.panaromaImages'])->find($request->id);
        if (!$building) {
            return response()->json(['success'=>false,'message'=>'Building not found.'],404);
        }

        $deleteFile = function (?string $path) {
            if (empty($path)) return;
            $full = public_path($path);
            if (file_exists($full) && is_file($full)) {
                @unlink($full);
            }
        };

        $deleteFile($building->plan_image);

        foreach ($building->panaromas as $panaroma) {
            $deleteFile($panaroma->thumbnail);
            $deleteFile($panaroma->url !== $panaroma->thumbnail ? $panaroma->url : null);
            foreach ($panaroma->panaromaImages as $img) {
                $deleteFile($img->thumbnail);
            }
        }

        foreach ($building->floors as $floor) {
            $deleteFile($floor->plan_image);
            foreach ($floor->panaromas as $panaroma) {
                $deleteFile($panaroma->thumbnail);
                $deleteFile($panaroma->url !== $panaroma->thumbnail ? $panaroma->url : null);
                foreach ($panaroma->panaromaImages as $img) {
                    $deleteFile($img->thumbnail);
                }
            }
        }

        $building->delete();
        return response()->json([
            'success' => true
        ]);
    }
}
