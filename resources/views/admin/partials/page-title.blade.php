<div class="page-title-head d-flex align-items-center">
    <div class="flex-grow-1">
        <h4 class="page-main-title m-0">{{ $title }}</h4>
    </div>
    <div class="text-end">
        <ol class="breadcrumb m-0 py-0">
            @if ($currentOnly ?? false)
                <li class="breadcrumb-item active">{{ $title }}</li>
            @else
                <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>
                @if (! empty($parent) && ! empty($parentUrl))
                    <li class="breadcrumb-item"><a href="{{ $parentUrl }}">{{ $parent }}</a></li>
                @endif
                <li class="breadcrumb-item active">{{ $title }}</li>
            @endif
        </ol>
    </div>
</div>
