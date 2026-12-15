<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme-style="default" data-accent="blue" data-reduce-motion="false" data-underline-links="false" data-wide-spacing="false">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title inertia>{{ config('app.name', 'Laravel') }}</title>

        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Atkinson+Hyperlegible:wght@400;700&family=Inter:wght@400;500;600;700&family=Nunito:wght@400;500;600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700&family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">

        <script>
            (() => {
                const preferences = JSON.parse(localStorage.getItem('replika_theme_prefs') || '{}');
                const root = document.documentElement;
                const fontFamilies = {
                    Poppins: '"Poppins", sans-serif',
                    Nunito: '"Nunito", sans-serif',
                    Inter: '"Inter", sans-serif',
                    'Plus Jakarta Sans': '"Plus Jakarta Sans", sans-serif',
                    'Atkinson Hyperlegible': '"Atkinson Hyperlegible", sans-serif',
                };
                const fontSizes = { small: '14px', normal: '16px', large: '17.5px', extraLarge: '19px' };

                root.dataset.themeStyle = ['default', 'glass', 'dark', 'contrast'].includes(preferences.style) ? preferences.style : 'default';
                root.dataset.accent = ['blue', 'emerald', 'indigo', 'amber', 'rose'].includes(preferences.accent) ? preferences.accent : 'blue';
                root.dataset.reduceMotion = String(preferences.reduceMotion === true);
                root.dataset.underlineLinks = String(preferences.underlineLinks === true);
                root.dataset.wideSpacing = String(preferences.wideSpacing === true);
                root.style.fontSize = fontSizes[preferences.fontSize] || '16px';
                root.style.setProperty('--font-family', fontFamilies[preferences.fontFamily] || fontFamilies.Poppins);
            })();
        </script>

        <!-- Scripts -->
        @routes
        @viteReactRefresh
        @vite(['resources/js/app.jsx', "resources/js/Pages/{$page['component']}.jsx"])
        @inertiaHead
    </head>
    <body class="antialiased">
        @inertia
    </body>
</html>
