<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>

    @include('partials.head')
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.3.0/css/all.min.css" integrity="sha512-ApSLB1Pd3/bZN8fWB/RG9YhN/7bd9Hkf3AGaE2mPfebjrxagjuBtx2GcgdqIlJkUzwylBo61r9Xa9NmgBI0swA==" crossorigin="anonymous" referrerpolicy="no-referrer" />

    {{-- Facebook SDK --}}
        <script async defer crossorigin="anonymous"
            src="https://connect.facebook.net/en_US/sdk.js#xfbml=1&version=v22.0">
        </script>

        {{-- YouTube Subscribe --}}
        <script async defer src="https://apis.google.com/js/platform.js"></script>
</head>

<body class="bg-neutral-50 text-neutral-900 antialiased">

    @include('partials.header')

    <main class="mx-auto max-w-7xl px-4 py-6 min-h-screen">

        @yield('content')

    </main>

    @include('partials.footer')

    @stack('scripts')
    @stack('styles')

    @include('frontend.partials.go-top')
    @include('frontend.components.video.video-player-modal')
</body>

</html>

