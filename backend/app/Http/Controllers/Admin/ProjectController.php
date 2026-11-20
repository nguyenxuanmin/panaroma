<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use App\Services\AdminService;
use Illuminate\Support\Facades\Hash;
use App\Models\Project;

class ProjectController extends Controller
{
    public function show(){
        $allowedSorts = [
            'project'  => 'projects.name',
            'username' => 'projects.user_name',
        ];
        $dir = strtolower(request()->query('dir')) === 'desc' ? 'desc' : 'asc';
        $sortKey = array_key_exists(request()->query('sort'), $allowedSorts) ? request()->query('sort') : 'project';

        $projects = Project::query()
            ->select('projects.*')
            ->orderByRaw($allowedSorts[$sortKey] . ' ' . $dir . ', projects.id asc')
            ->paginate(20);
        $projects->appends(request()->query());
        return view('admin.project.list',[
            'projects' => $projects
        ]);
    }

    public function add(){
        $titlePage = "Add Project";
        $action = "add";
        return view('admin.project.main',[
            'titlePage' => $titlePage,
            'action' => $action
        ]);
    }

    public function edit($id){
        $titlePage = "Update Project";
        $action = "edit";
        $project = Project::find($id);
        return view('admin.project.main',[
            'titlePage' => $titlePage,
            'action' => $action,
            'project' => $project
        ]);
    }

    public function changePassword($id){
        $titlePage = "Change Password";
        $action = "change_password";
        $project = Project::find($id);
        if (!$project) {
            abort(404);
        }
        return view('admin.project.change-password',[
            'titlePage' => $titlePage,
            'action' => $action,
            'project' => $project
        ]);
    }

    public function save(Request $request){
        $action = $request->action;
        if($action == "change_password"){
            $passwordNew = $request->input('new');
            $passwordConfirm = $request->input('confirm');

            if (empty($passwordNew) || empty($passwordConfirm)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Please fill in all password information.'
                ]);
            }

            if (strlen($passwordNew) < 8) {
                return response()->json([
                    'success' => false,
                    'message' => 'The new password must be at least 8 characters long.'
                ]);
            }

            if ($passwordNew != $passwordConfirm) {
                return response()->json([
                    'success' => false,
                    'message' => 'The new password and confirmation password do not match.'
                ]);
            }

            $project = Project::find($request->id);
            $project->password = Hash::make($passwordNew);
            
        }else{
            $name = trim($request->name);
            $slug = Str::slug($name);
            $username = trim($request->user_name);
            $password = $request->password;
            $confirm = $request->confirm;
            $map = $request->map;
            $link1 = $request->link1;
            $link2 = $request->link2;

            if (empty($name)) {
                return response()->json([
                    'success' => false,
                    'message' => 'The project name cannot be left blank.'
                ]);
            }else{
                if($action == "edit"){
                    $existProjectName = Project::where('name',$name)->where('id', '!=', $request->id)->first();
                }else{
                    $existProjectName = Project::where('name',$name)->first();
                }

                if(isset($existProjectName)){
                    return response()->json([
                        'success' => false,
                        'message' => 'The project name already exists.'
                    ]);
                }
            }

            if (empty($username)) {
                return response()->json([
                    'success' => false,
                    'message' => 'The username cannot be left blank.'
                ]);
            }else{
                if($action == "edit"){
                    $existUsername = Project::where('user_name',$username)->where('id', '!=', $request->id)->first();
                }else{
                    $existUsername = Project::where('user_name',$username)->first();
                }

                if(isset($existUsername)){
                    return response()->json([
                        'success' => false,
                        'message' => 'The username already exists.'
                    ]);
                }
            }

            if($action == "add"){
                if (empty($password)) {
                    return response()->json([
                        'success' => false,
                        'message' => 'The password cannot be left blank.'
                    ]);
                }

                if (strlen($password) < 8) {
                    return response()->json([
                        'success' => false,
                        'message' => 'The password must be at least 8 characters long.'
                    ]);
                }

                if ($password !== $confirm) {
                    return response()->json([
                        'success' => false,
                        'message' => 'The confirmation of the password does not match.'
                    ]);
                }

                $project = new Project();
                $project->password = Hash::make($password);
                // tự seed mật khẩu phụ mặc định (owner-only), ẩn khỏi form admin
                $project->secondary_password = Hash::make(Project::SECONDARY_DEFAULT);
            }else{
                $project = Project::find($request->id);
            }
            
            $project->name = $name;
            $project->slug = $slug;
            $project->user_name = $username;
            $project->map = $map;
            $project->link1 = $link1;
            $project->link2 = $link2;
        }

        $project->save();
        return response()->json([
            'success' => true,
            'message' => ""
        ]);
    }

    public function delete(Request $request){
        $project = project::find($request->id);
        $project->delete();
        return response()->json([
            'success' => true
        ]);
    }
}
