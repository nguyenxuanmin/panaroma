@extends('admin.layouts.master-page')

@section('title')
    Paronama Category
@endsection

@section('content')
    <div class="app-content-header">
        <div class="container-fluid">
            <div class="row">
                <div class="col-sm-6"><h3 class="mb-0">Paronama Category</h3></div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-end">
                      <li class="breadcrumb-item"><a href="{{route('admin')}}">Dashboard</a></li>
                      <li class="breadcrumb-item active" aria-current="page">Paronama Category</li>
                    </ol>
                  </div>
            </div>
        </div>
    </div>
    <div class="app-content">
        <div class="container-fluid">
            <form method="GET" action="{{route('list_building')}}" id="buildingFilterForm" class="row g-2 align-items-end mb-3">
                @if (request()->filled('sort'))
                    <input type="hidden" name="sort" value="{{request('sort')}}">
                @endif
                @if (request()->filled('dir'))
                    <input type="hidden" name="dir" value="{{request('dir')}}">
                @endif
                <div class="col-12 col-md-4">
                    <label class="form-label mb-1">Project</label>
                    <select class="form-select" name="project_id" id="filterProject">
                        <option value="">-- All Projects --</option>
                        @foreach ($projects as $project)
                            <option value="{{$project->id}}" @if ((string) $projectId === (string) $project->id) selected @endif>{{$project->name}}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-md-4">
                    <button type="submit" class="btn btn-primary" title="Filter"><i class="fa-solid fa-filter"></i> Filter</button>
                    <a class="btn btn-outline-secondary" href="{{route('list_building')}}" title="Reset">Reset</a>
                </div>
            </form>
            <div class="mb-3">
                <a class="btn btn-outline-primary" href="{{route('add_building')}}" title="Create New">Create New</a>
            </div>
            <table class="table">
                <thead class="table-dark">
                    <tr>
                        <th scope="col" width="80px" class="text-center">No</th>
                        <th scope="col" width="200px"></th>
                        <th scope="col">@include('admin.layouts._sort-link', ['key' => 'title', 'label' => 'Title'])</th>
                        <th scope="col" width="150px" class="text-center">@include('admin.layouts._sort-link', ['key' => 'order', 'label' => 'Numerical Order'])</th>
                        <th scope="col" width="100px" class="text-center">@include('admin.layouts._sort-link', ['key' => 'status', 'label' => 'Status'])</th>
                        <th scope="col" width="150px" class="text-center">@include('admin.layouts._sort-link', ['key' => 'type', 'label' => 'Type'])</th>
                        <th scope="col" width="200px" class="text-center">@include('admin.layouts._sort-link', ['key' => 'project', 'label' => 'Project'])</th>
                        <th scope="col" width="150px" class="text-center">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @if (count($buildings) == 0)
                        <tr>
                            <td valign="middle" class="text-center" colspan="8">No data available</td>
                        </tr>
                    @endif
                    @foreach ($buildings as $key => $building)
                        <tr>
                            <td valign="middle" class="text-center">{{$key+1}}</td>
                            <td valign="middle" class="text-center">
                                @if (!empty($building->plan_image))
                                    <img src="{{ asset($building->plan_image) }}" alt="{{$building->name}}" class="object-fit-cover" style="max-width: 100%; max-height: 150px;" loading="lazy" decoding="async">
                                @else
                                    <img src="{{asset('library/admin/default-image.png')}}" alt="{{$building->name}}" style="max-width: 100%; max-height: 150px;" loading="lazy" decoding="async">
                                @endif
                            </td>
                            <td valign="middle">{{$building->name}}</td>
                            <td valign="middle" class="text-center">{{$building->order}}</td>
                            <td valign="middle" class="text-center">
                                <span class="badge {{ $building->status == 1 ? 'bg-success' : 'bg-secondary' }}">
                                    {{ $building->status == 1 ? 'Show' : 'Hide' }}
                                </span>
                            </td>
                            <td valign="middle" class="text-center">{{$building->type}}</td>
                            <td valign="middle" class="text-center">{{$building->project->name}}</td>
                            <td valign="middle" class="text-center">
                                <a href="{{route('edit_building',[$building->id])}}" class="btn btn-outline-info" title="Update"><i class="fa-solid fa-pen-to-square"></i></a>
                                <button class="btn btn-outline-danger" title="Delete" onclick="deleteItem({{$building->id}},'building','{{route('delete_building')}}');"><i class="fa-solid fa-trash"></i></button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            {{$buildings->links('admin.layouts.pagination')}}
        </div>
    </div>
@endsection

@section('script')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const filterForm = document.getElementById('buildingFilterForm');
            const filterProject = document.getElementById('filterProject');

            filterProject.addEventListener('change', function () {
                filterForm.submit();
            });
        });
    </script>
@endsection
