<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('app.name', 'Ruang Anagata') }} - Learning Management System</title>
    <meta name="description" content="Ruang Anagata - Learning Management System untuk kelas koding interaktif, pelacakan peserta, dan penilaian.">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&family=Outfit:wght@400;500;600;700&display=swap" rel="stylesheet">

    {{-- Boot data for the React app: current session user + links to Blade areas --}}
    <script>
        window.__LMS__ = @json($boot);
    </script>

    {{-- React build from frontend/ (separate from the Blade/Tailwind v3 build) --}}
    @php
        // clone: don't change the shared Vite instance used by the Blade layouts
        $spaVite = (clone \Illuminate\Support\Facades\Vite::getFacadeRoot())
            ->useHotFile(public_path('spa.hot'))
            ->useBuildDirectory('spa');

        // spa.hot can outlive the dev server (Vite killed without cleanup). Then the page
        // would load its JS from a dead localhost:5173 and stay blank: use the build instead.
        // The Vite dev server (localhost:5173) only exists on this PC: a visitor coming
        // through a tunnel or a real domain must always get the build in public/spa.
        if ($spaVite->isRunningHot() && ! in_array(request()->getHost(), ['localhost', '127.0.0.1', '::1', '[::1]'], true)) {
            $spaVite->useHotFile(storage_path('framework/spa.hot.unused'));
        }

        if ($spaVite->isRunningHot()) {
            $hotUrl = parse_url(trim((string) @file_get_contents(public_path('spa.hot'))));
            $host = $hotUrl['host'] ?? 'localhost';
            // "localhost" may be IPv4 or IPv6 only (Vite on Windows often binds ::1)
            $hosts = $host === 'localhost' ? ['127.0.0.1', '[::1]'] : [$host];
            $alive = false;
            foreach ($hosts as $h) {
                if ($sock = @fsockopen($h, $hotUrl['port'] ?? 5173, $errno, $errstr, 0.3)) {
                    fclose($sock);
                    $alive = true;
                    break;
                }
            }
            if (! $alive) {
                $spaVite->useHotFile(storage_path('framework/spa.hot.unused'));
            }
        }
    @endphp
    @if ($spaVite->isRunningHot())
        {{ $spaVite->reactRefresh() }}
    @endif
    {{ $spaVite->withEntryPoints(['src/main.jsx']) }}
</head>
<body class="antialiased min-h-screen">
    <div id="root"></div>
    <noscript>Aktifkan JavaScript untuk menggunakan Ruang Anagata.</noscript>
</body>
</html>
