<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="@yield('meta_description', 'SchoolCare is an all-in-one school helpdesk and grievance management platform.')">
    <title>@yield('title', 'SchoolCare') — Care. Connect. Resolve.</title>
    @vite(['resources/css/app.css', 'resources/css/frontend.css', 'resources/js/app.js'])
</head>
<body>
    @include('frontend.partials.header')
    <main>@yield('content')</main>
    @include('frontend.partials.footer')
    @stack('scripts')
</body>
</html>
