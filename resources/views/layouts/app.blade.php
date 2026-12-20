<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', config('app.name', 'KerjaVis')) — Dashboard Ketenagakerjaan</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;700&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        :root{
            --musi:#0E4A4F; --ampera:#C8402B; --teal:#2B7F86;
            --bg:#F2F6F6; --card:#fff; --ink:#14262A; --mut:#5C6F72; --muted:#5C6F72; --line:#D9E3E4;
            --pri:#1F6F77; --wn:#C8402B; --wnb:#FCEBE7; --ok:#1E7A4A; --okb:#E6F4EC;
        }
        body{font-family:'Plus Jakarta Sans',system-ui,sans-serif;background:var(--bg);color:var(--ink)}
    </style>
    @stack('styles')
</head>
<body>
    <div class="app-layout">
        @include('layouts.sidebar')

        <main class="app-content">
            @yield('content')
        </main>
    </div>
    @stack('scripts')
</body>
</html>
