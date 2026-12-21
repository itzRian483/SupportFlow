<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="description" content="SupportFlow — a modern customer support dashboard.">

        <title>SupportFlow</title>

        @vite(['resources/js/app.ts'])
    </head>
    <body>
        <div id="app"></div>
    </body>
</html>
