<footer class="footer">
    <div class="container-fluid">
        <div class="row">
            <div class="col-md-6 text-center text-md-start">
                @if (filled($siteSetting?->footer_content))
                    {!! str_replace('{year}', now()->year, $siteSetting->footer_content) !!}
                @else
                    © {{ now()->year }} {{ site_title() }}. All rights reserved
                @endif
            </div>
            <div class="col-md-6">
                <div class="d-none d-md-flex justify-content-end gap-3">
                    <a href="{{ route('admin.dashboard') }}" class="link-reset">Dashboard</a>
                    <a href="{{ route('admin.settings.edit') }}" class="link-reset">Site Setting</a>
                </div>
            </div>
        </div>
    </div>
</footer>
