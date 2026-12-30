@php
    $mailSetting = site_setting();
    $mailTitle = $mailSetting?->website_title ?: (string) config('app.name');
    $mailLogo = public_upload_url($mailSetting?->dark_logo ?: $mailSetting?->logo);
    $mailFooter = filled($mailSetting?->footer_content)
        ? html_entity_decode(strip_tags(str_replace('{year}', now()->year, $mailSetting->footer_content)))
        : $mailTitle;
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $subject }}</title>
</head>
<body style="margin: 0; padding: 24px; background-color: #f4f4f7; font-family: Arial, sans-serif; color: #333333;">
    <div style="max-width: 600px; margin: 0 auto; padding: 24px; background-color: #ffffff; border-radius: 6px;">
        @if ($mailLogo)
            <img src="{{ $mailLogo }}" alt="{{ $mailTitle }}" height="40" style="display: block; height: 40px; width: auto; margin-bottom: 20px;">
        @endif
        <h2 style="margin-top: 0;">{{ $subject }}</h2>
        <div style="font-size: 15px; line-height: 1.6;">{!! nl2br(e($body ?? '')) !!}</div>
        <p style="margin-bottom: 0; padding-top: 16px; font-size: 13px; color: #888888;">{{ $mailFooter }}</p>
    </div>
</body>
</html>
