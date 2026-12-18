<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <link rel="icon" href="/favicon.ico" sizes="any">
        <link rel="icon" type="image/png" sizes="32x32" href="/favicon-32.png">
        <link rel="apple-touch-icon" href="/apple-touch-icon.png">

        @php($meta ??= \App\Support\ShareMeta::default())
        <meta name="description" content="{{ $meta->description }}">
        <meta property="og:type" content="website">
        <meta property="og:site_name" content="{{ config('app.name') }}">
        <meta property="og:locale" content="pt_BR">
        <meta property="og:title" content="{{ $meta->title }}">
        <meta property="og:description" content="{{ $meta->description }}">
        @if ($meta->url !== null)
        <meta property="og:url" content="{{ $meta->url }}">
        @endif
        <meta property="og:image" content="{{ $meta->image }}">
        <meta property="og:image:type" content="{{ \App\Support\ShareMeta::IMAGE_TYPE }}">
        <meta property="og:image:width" content="{{ \App\Support\ShareMeta::IMAGE_WIDTH }}">
        <meta property="og:image:height" content="{{ \App\Support\ShareMeta::IMAGE_HEIGHT }}">
        <meta property="og:image:alt" content="{{ $meta->imageAlt }}">
        <meta name="twitter:card" content="summary_large_image">
        <meta name="twitter:title" content="{{ $meta->title }}">
        <meta name="twitter:description" content="{{ $meta->description }}">
        <meta name="twitter:image" content="{{ $meta->image }}">

        @vite(['resources/css/app.css', 'resources/js/app.ts', "resources/js/pages/{$page['component']}.vue"])
        <x-inertia::head>
            <title>{{ $meta->title }}</title>
        </x-inertia::head>
    </head>
    <body class="font-sans antialiased">
        <x-inertia::app />
    </body>
</html>
