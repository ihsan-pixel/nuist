{{-- Layar publik (welcome screen): tanpa sidebar, navbar, maupun footer. --}}
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', config('smart-event.brand_name'))</title>
    @vite(['resources/scss/bootstrap.scss','resources/scss/icons.scss','resources/scss/app.scss'])
</head>
<body style="margin:0">
    @yield('smart-event-content')
</body>
</html>
