@extends('admin.layouts.app')

@section('title', 'Dashboard')

@section('page-title')
    @include('admin.partials.page-title', ['title' => 'Dashboard', 'currentOnly' => true])
@endsection

@section('content')
    <div class="row g-3">
        <div class="col-sm-6 col-md-3 col-12">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <p class="text-muted mb-1">Total Users</p>
                            <h3 class="mb-0">{{ $userCount }}</h3>
                        </div>
                        <div class="avatar-md bg-primary-subtle rounded">
                            <i class="ti ti-users fs-24 text-primary d-flex justify-content-center align-items-center h-100"></i>
                        </div>
                    </div>
                    <a href="{{ route('admin.users.index') }}" class="btn btn-sm btn-soft-primary mt-3">View Users</a>
                </div>
            </div>
        </div>
    </div>
@endsection
