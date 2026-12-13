<!DOCTYPE html>
<html lang="en">
<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>@yield('title')</title>

    @vite(['resources/css/app.css'])

</head>

<body class="bg-gray-50">

<div class="min-h-screen flex items-center justify-center px-6">

    <div class="max-w-xl text-center">

        @yield('content')

    </div>

</div>

</body>
</html>