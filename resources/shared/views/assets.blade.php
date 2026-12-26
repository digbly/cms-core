@php
    // Built by packages/core and published with `vendor:publish --tag=core-assets`.
    $coreAsset = static function (string $file): string {
        $path = public_path('vendor/core/'.$file);

        return asset('vendor/core/'.$file).(is_file($path) ? '?v='.filemtime($path) : '');
    };
@endphp
<link rel="stylesheet" href="{{ $coreAsset('admin.css') }}">
<script type="module" src="{{ $coreAsset('admin.js') }}"></script>
