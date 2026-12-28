{{--
    Tailwind CSS (+ Alpine when $alpine is true). Built assets via Vite; CDN only as a fallback
    when public/build is missing. See App\Support\FrontendAssets.
--}}
@php $__alpine = $alpine ?? false; @endphp
@if(\App\Support\FrontendAssets::built())
    @vite($__alpine ? ['resources/css/app.css', 'resources/js/app.js'] : ['resources/css/app.css'])
@else
    <script src="https://cdn.tailwindcss.com"></script>
    <script>tailwind.config = { theme: { extend: @json(\App\Support\FrontendAssets::theme()) } };</script>
    @if($__alpine)
        <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.9/dist/cdn.min.js" crossorigin="anonymous"></script>
    @endif
@endif
