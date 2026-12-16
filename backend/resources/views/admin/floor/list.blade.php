@extends('admin.layouts.master-page')

@section('title')
    Paronama Category
@endsection

@section('content')
    <div class="app-content-header">
        <div class="container-fluid">
            <div class="row">
                <div class="col-sm-6"><h3 class="mb-0">Paronama Sub-Category</h3></div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-end">
                      <li class="breadcrumb-item"><a href="{{route('admin')}}">Dashboard</a></li>
                      <li class="breadcrumb-item active" aria-current="page">Paronama Sub-Category</li>
                    </ol>
                  </div>
            </div>
        </div>
    </div>
    <div class="app-content">
        <div class="container-fluid">
            <form method="GET" action="{{route('list_floor')}}" id="floorFilterForm" class="row g-2 align-items-end mb-3">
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
                    <label class="form-label mb-1">Panaroma Category</label>
                    <select class="form-select" name="building_id" id="filterBuilding">
                        <option value="">-- All Panaroma Categories --</option>
                        @foreach ($buildings as $building)
                            <option value="{{$building->id}}" @if ((string) $buildingId === (string) $building->id) selected @endif>{{$building->name}}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-md-4">
                    <button type="submit" class="btn btn-primary" title="Filter"><i class="fa-solid fa-filter"></i> Filter</button>
                    <a class="btn btn-outline-secondary" href="{{route('list_floor')}}" title="Reset">Reset</a>
                </div>
            </form>
            <div class="mb-3">
                <a class="btn btn-outline-primary" href="{{route('add_floor')}}" title="Create New">Create New</a>
            </div>
            <table class="table">
                <thead class="table-dark">
                    <tr>
                        <th scope="col" width="80px" class="text-center">No</th>
                        <th scope="col" width="200px"></th>
                        <th scope="col">@include('admin.layouts._sort-link', ['key' => 'title', 'label' => 'Title'])</th>
                        <th scope="col" width="150px" class="text-center">@include('admin.layouts._sort-link', ['key' => 'order', 'label' => 'Numerical Order'])</th>
                        <th scope="col" width="100px" class="text-center">@include('admin.layouts._sort-link', ['key' => 'status', 'label' => 'Status'])</th>
                        <th scope="col" width="200px" class="text-center">@include('admin.layouts._sort-link', ['key' => 'category', 'label' => 'Panaroma Category'])</th>
                        <th scope="col" width="150px" class="text-center">@include('admin.layouts._sort-link', ['key' => 'project', 'label' => 'Project'])</th>
                        <th scope="col" width="150px" class="text-center">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @if (count($floors) == 0)
                        <tr>
                            <td valign="middle" class="text-center" colspan="8">No data available</td>
                        </tr>
                    @endif
                    @foreach ($floors as $key => $floor)
                        <tr>
                            <td valign="middle" class="text-center">{{$key+1}}</td>
                            <td valign="middle" class="text-center">
                                @if (!empty($floor->plan_image))
                                    <img src="{{ asset($floor->plan_image) }}" alt="{{$floor->name}}" class="object-fit-cover" style="max-width: 100%; max-height: 150px;" loading="lazy" decoding="async">
                                @else
                                    <img src="{{asset('library/admin/default-image.png')}}" alt="{{$floor->name}}" style="max-width: 100%; max-height: 150px;" loading="lazy" decoding="async">
                                @endif
                            </td>
                            <td valign="middle">{{$floor->name}}</td>
                            <td valign="middle" class="text-center">{{$floor->order}}</td>
                            <td valign="middle" class="text-center">
                                <span class="badge {{ $floor->status == 1 ? 'bg-success' : 'bg-secondary' }}">
                                    {{ $floor->status == 1 ? 'Show' : 'Hide' }}
                                </span>
                            </td>
                            <td valign="middle" class="text-center">{{$floor->building->name ?? ''}}</td>
                            <td valign="middle" class="text-center">{{$floor->building->project->name ?? ''}}</td>
                            <td valign="middle" class="text-center">
                                <a href="{{route('edit_floor',[$floor->id])}}" class="btn btn-outline-info" title="Update"><i class="fa-solid fa-pen-to-square"></i></a>
                                <button class="btn btn-outline-danger" title="Delete" onclick="deleteItem({{$floor->id}},'floor','{{route('delete_floor')}}');"><i class="fa-solid fa-trash"></i></button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            {{$floors->links('admin.layouts.pagination')}}
        </div>
    </div>
@endsection

@section('script')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const filterForm = document.getElementById('floorFilterForm');
            const filterProject = document.getElementById('filterProject');
            const filterBuilding = document.getElementById('filterBuilding');

            filterProject.addEventListener('change', function () {
                filterBuilding.value = '';
                filterForm.submit();
            });

            filterBuilding.addEventListener('change', function () {
                filterForm.submit();
            });
        });
    </script>
@endsection
