<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('titre') – KIYèKOU</title>
    <style>
        body { margin: 0; font-family: ui-sans-serif, system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif; color: #171e48; background: #f6f7fb; }
        main { max-width: 34rem; margin: 12vh auto; padding: 0 1.25rem; }
        .marque { font-weight: 800; font-size: 1.4rem; color: #2a3a86; }
        h1 { font-size: 2rem; line-height: 1.15; margin: 1.5rem 0 0.5rem; }
        p { font-size: 1.05rem; line-height: 1.5; color: #5b6180; }
        a.bouton { display: inline-block; margin-top: 1.25rem; padding: 0.8rem 1.2rem; border-radius: 12px; background: #2a3a86; color: #fff; font-weight: 600; text-decoration: none; }
    </style>
</head>
<body>
    <main>
        <p class="marque">KIYèKOU</p>
        <h1>@yield('titre')</h1>
        <p>@yield('message')</p>
        <a class="bouton" href="{{ url('/') }}">{{ __('Retour à l\'accueil') }}</a>
    </main>
</body>
</html>
