@extends('admin.layouts.master-page')

@section('title')
    Panaroma
@endsection

@section('content')
    <div class="app-content-header">
        <div class="container-fluid">
            <div class="row">
                <div class="col-sm-6"><h3 class="mb-0">Panaroma</h3></div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-end">
                      <li class="breadcrumb-item"><a href="{{route('admin')}}">Dashboard</a></li>
                      <li class="breadcrumb-item active" aria-current="page">Panaroma</li>
                    </ol>
                  </div>
            </div>
        </div>
    </div>
    <div class="app-content">
        <div class="container-fluid">
            <form method="GET" action="{{route('list_panaroma')}}" id="panaromaFilterForm" class="row g-2 align-items-end mb-3">
                @if (request()->filled('sort'))
                    <input type="hidden" name="sort" value="{{request('sort')}}">
                @endif
                @if (request()->filled('dir'))
                    <input type="hidden" name="dir" value="{{request('dir')}}">
                @endif
                <div class="col-12 col-md-3">
                    <label class="form-label mb-1">Project</label>
                    <select class="form-select" name="project_id" id="filterProject">
                        <option value="">-- All Projects --</option>
                        @foreach ($projects as $project)
                            <option value="{{$project->id}}" @if ((string) $projectId === (string) $project->id) selected @endif>{{$project->name}}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-md-3">
                    <label class="form-label mb-1">Panaroma Category</label>
                    <select class="form-select" name="building_id" id="filterBuilding">
                        <option value="">-- All Panaroma Categories --</option>
                        @foreach ($buildings as $building)
                            <option value="{{$building->id}}" @if ((string) $buildingId === (string) $building->id) selected @endif>{{$building->name}}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-md-3">
                    <label class="form-label mb-1">Panaroma Sub-Category</label>
                    <select class="form-select" name="floor_id" id="filterFloor">
                        <option value="">-- All Panaroma Sub-Categories --</option>
                        @foreach ($floors as $floor)
                            <option value="{{$floor->id}}" @if ((string) $floorId === (string) $floor->id) selected @endif>{{$floor->name}}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-md-3">
                    <button type="submit" class="btn btn-primary" title="Filter"><i class="fa-solid fa-filter"></i> Filter</button>
                    <a class="btn btn-outline-secondary" href="{{route('list_panaroma')}}" title="Reset">Reset</a>
                </div>
            </form>
            <div class="mb-3">
                <a class="btn btn-outline-primary" href="{{route('add_panaroma')}}" title="Create New">Create New</a>
            </div>
            <table class="table">
                <thead class="table-dark">
                    <tr>
                        <th scope="col" width="80px" class="text-center">No</th>
                        <th scope="col" width="300px"></th>
                        <th scope="col">@include('admin.layouts._sort-link', ['key' => 'title', 'label' => 'Title'])</th>
                        <th scope="col" width="180px" class="text-center">@include('admin.layouts._sort-link', ['key' => 'order', 'label' => 'Numerical Order'])</th>
                        <th scope="col" width="250px" class="text-center">@include('admin.layouts._sort-link', ['key' => 'category', 'label' => 'Panaroma Category'])</th>
                        <th scope="col" width="250px" class="text-center">@include('admin.layouts._sort-link', ['key' => 'subcategory', 'label' => 'Panaroma Sub-Category'])</th>
                        <th scope="col" width="180px" class="text-center">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @if (count($panaromas) == 0)
                        <tr>
                            <td valign="middle" class="text-center" colspan="7">No data available</td>
                        </tr>
                    @endif
                    @foreach ($panaromas as $key => $panaroma)
                        <tr>
                            <td valign="middle" class="text-center">{{$key+1}}</td>
                            <td valign="middle" class="text-center">
                                @if (!empty($panaroma->thumbnail))
                                    <img src="{{ asset($panaroma->thumbnail) }}" alt="{{$panaroma->name}}" class="object-fit-cover" style="max-width: 100%; max-height: 150px;" loading="lazy" decoding="async">
                                @else
                                    <img src="{{asset('library/admin/default-image.png')}}" alt="{{$panaroma->name}}" style="max-width: 100%; max-height: 150px;" loading="lazy" decoding="async">
                                @endif
                            </td>
                            <td valign="middle">{{$panaroma->name}}</td>
                            <td valign="middle" class="text-center">{{$panaroma->order}}</td>
                            <td valign="middle" class="text-center">
                                @if (!empty($panaroma->building_id))
                                    {{ $panaroma->building->name ?? '—' }} <small class="badge bg-info">single</small>
                                @elseif (!empty($panaroma->floor_id) && $panaroma->floor)
                                    {{ $panaroma->floor->building->name ?? '—' }} <small class="badge bg-secondary">group</small>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                            <td valign="middle" class="text-center">
                                @if (!empty($panaroma->floor_id))
                                    {{ $panaroma->floor->name ?? '—' }}
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                            <td valign="middle" class="text-center">
                                <a href="{{route('edit_panaroma',[$panaroma->id])}}" class="btn btn-outline-info" title="Update"><i class="fa-solid fa-pen-to-square"></i></a>
                                <button class="btn btn-outline-danger" title="Delete" onclick="deleteItem({{$panaroma->id}},'panaroma','{{route('delete_panaroma')}}');"><i class="fa-solid fa-trash"></i></button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            {{$panaromas->links('admin.layouts.pagination')}}
        </div>
    </div>
@endsection

@section('script')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const filterForm = document.getElementById('panaromaFilterForm');
            const filterProject = document.getElementById('filterProject');
            const filterBuilding = document.getElementById('filterBuilding');
            const filterFloor = document.getElementById('filterFloor');

            filterProject.addEventListener('change', function () {
                filterBuilding.value = '';
                filterFloor.value = '';
                filterForm.submit();
            });

            filterBuilding.addEventListener('change', function () {
                filterFloor.value = '';
                filterForm.submit();
            });

            filterFloor.addEventListener('change', function () {
                filterForm.submit();
            });
        });
    </script>
@endsection
