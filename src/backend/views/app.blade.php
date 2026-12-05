<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="In-home pet sitting, wellness checks and pet-proofing in Talibon, Bohol.">
    <title>Paws &amp; Stay</title>
    <link rel="icon" type="image/webp" href="/Logo.webp">
    @php($assets = json_decode(file_get_contents(public_path('assets/manifest.json')), true, 512, JSON_THROW_ON_ERROR))
    <link rel="stylesheet" href="{{ $assets['css'] }}">
    <script type="module" src="{{ $assets['js'] }}"></script>
    @inertiaHead
</head>
<body>
    <noscript>Enable JavaScript to book in-home pet care in Talibon, Bohol.</noscript>
    @inertia
    @env('local')
        @if(file_exists(public_path('hot')))
            <script type="module" src="{{ trim(file_get_contents(public_path('hot'))) }}/livereload.js"></script>
        @endif
    @endenv
</body>
</html>
