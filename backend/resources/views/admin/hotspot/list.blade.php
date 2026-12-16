@extends('admin.layouts.master-page')

@section('title')
    Hotspot
@endsection

@section('content')
    <div class="app-content-header">
        <div class="container-fluid">
            <div class="row">
                <div class="col-sm-6"><h3 class="mb-0">Hotspot</h3></div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-end">
                      <li class="breadcrumb-item"><a href="{{route('admin')}}">Dashboard</a></li>
                      <li class="breadcrumb-item active" aria-current="page">Hotspot</li>
                    </ol>
                  </div>
            </div>
        </div>
    </div>
    <div class="app-content">
        <div class="container-fluid">
            <form method="GET" action="{{route('list_hotspot')}}" id="hotspotFilterForm" class="row g-2 align-items-end mb-3">
                @if (request()->filled('sort'))
                    <input type="hidden" name="sort" value="{{request('sort')}}">
                @endif
                @if (request()->filled('dir'))
                    <input type="hidden" name="dir" value="{{request('dir')}}">
                @endif
                <div class="col-12 col-md-2">
                    <label class="form-label mb-1">Project</label>
                    <select class="form-select" name="project_id" id="filterProject">
                        <option value="">-- All Projects --</option>
                        @foreach ($projects as $project)
                            <option value="{{$project->id}}" @if ((string) $projectId === (string) $project->id) selected @endif>{{$project->name}}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-md-2">
                    <label class="form-label mb-1">Panaroma Category</label>
                    <select class="form-select" name="building_id" id="filterBuilding">
                        <option value="">-- All Panaroma Categories --</option>
                        @foreach ($buildings as $building)
                            <option value="{{$building->id}}" @if ((string) $buildingId === (string) $building->id) selected @endif>{{$building->name}}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-md-2">
                    <label class="form-label mb-1">Panaroma Sub-Category</label>
                    <select class="form-select" name="floor_id" id="filterFloor">
                        <option value="">-- All Panaroma Sub-Categories --</option>
                        @foreach ($floors as $floor)
                            <option value="{{$floor->id}}" @if ((string) $floorId === (string) $floor->id) selected @endif>{{$floor->name}}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-md-2">
                    <label class="form-label mb-1">Panaroma</label>
                    <select class="form-select" name="panaroma_id" id="filterPanaroma">
                        <option value="">-- All Panaromas --</option>
                        @foreach ($panaromas as $panaroma)
                            <option value="{{$panaroma->id}}" @if ((string) $panaromaId === (string) $panaroma->id) selected @endif>{{$panaroma->name}}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-md-4">
                    <button type="submit" class="btn btn-primary" title="Filter"><i class="fa-solid fa-filter"></i> Filter</button>
                    <a class="btn btn-outline-secondary" href="{{route('list_hotspot')}}" title="Reset">Reset</a>
                </div>
            </form>
            <div class="mb-3">
                <a class="btn btn-outline-primary" href="{{route('add_hotspot')}}" title="Create New">Create New</a>
            </div>
            <table class="table">
                <thead class="table-dark">
                    <tr>
                        <th scope="col" width="80px" class="text-center">No</th>
                        <th scope="col">@include('admin.layouts._sort-link', ['key' => 'title', 'label' => 'Title'])</th>
                        <th scope="col" width="300px" class="text-center">@include('admin.layouts._sort-link', ['key' => 'panaroma', 'label' => 'Panaroma'])</th>
                        <th scope="col" width="300px" class="text-center">@include('admin.layouts._sort-link', ['key' => 'target', 'label' => 'Target Panaroma'])</th>
                        <th scope="col" width="150px" class="text-center">@include('admin.layouts._sort-link', ['key' => 'created', 'label' => 'Create Date'])</th>
                        <th scope="col" width="200px" class="text-center">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @if (count($hotspots) == 0)
                        <tr>
                            <td valign="middle" class="text-center" colspan="6">No data available</td>
                        </tr>
                    @endif
                    @foreach ($hotspots as $key => $hotspot)
                        <tr>
                            <td valign="middle" class="text-center">{{$key+1}}</td>
                            <td valign="middle">{{$hotspot->title}}</td>
                            <td valign="middle" class="text-center">{{$hotspot->panaroma->name}}</td>
                            <td valign="middle" class="text-center">{{$hotspot->targetPanaroma->name}}</td>
                            <td valign="middle" class="text-center">{{$hotspot->created_at->format('d/m/Y')}}</td>
                            <td valign="middle" class="text-center">
                                <a href="{{route('edit_hotspot',[$hotspot->id])}}" class="btn btn-outline-info" title="Update"><i class="fa-solid fa-pen-to-square"></i></a>
                                <button class="btn btn-outline-danger" title="Delete" onclick="deleteItem({{$hotspot->id}},'hotspot','{{route('delete_hotspot')}}');"><i class="fa-solid fa-trash"></i></button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            {{$hotspots->links('admin.layouts.pagination')}}
        </div>
    </div>
@endsection

@section('script')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const filterForm = document.getElementById('hotspotFilterForm');
            const filterProject = document.getElementById('filterProject');
            const filterBuilding = document.getElementById('filterBuilding');
            const filterFloor = document.getElementById('filterFloor');
            const filterPanaroma = document.getElementById('filterPanaroma');

            filterProject.addEventListener('change', function () {
                filterBuilding.value = '';
                filterFloor.value = '';
                filterPanaroma.value = '';
                filterForm.submit();
            });

            filterBuilding.addEventListener('change', function () {
                filterFloor.value = '';
                filterPanaroma.value = '';
                filterForm.submit();
            });

            filterFloor.addEventListener('change', function () {
                filterPanaroma.value = '';
                filterForm.submit();
            });

            filterPanaroma.addEventListener('change', function () {
                filterForm.submit();
            });
        });
    </script>
@endsection
