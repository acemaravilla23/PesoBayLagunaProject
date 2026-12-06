<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <link rel="icon" href="/peso_logo.png" sizes="any">
        <link rel="icon" href="/peso_logo.png" type="image/x-icon">
        <link rel="apple-touch-icon" href="/peso_logo.png">

        <!-- Link to Stylesheets -->
        @vite(['resources/css/app.css'])
        @vite(['public/css/general.css'])
        @vite(['public/css/button.css'])

        @vite('resources/css/app.css')
        @vite('resources/js/app.js')
        @inertiaHead
        @routes
    </head>
    <body class="bg-gray-100 ">
        @inertia
        <script src="https://cdn.jsdelivr.net/npm/flowbite@3.1.2/dist/flowbite.min.js"></script>

    </body>
</html>
