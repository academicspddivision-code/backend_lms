<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Laravel') }}</title>

        <!-- Structured Data JSON-LD -->
        <script type="application/ld+json">
        {
          "@context": "https://schema.org",
          "@type": "EducationalOrganization",
          "name": "Ruang Anagata",
          "url": "https://www.ruanganagata.id",
          "logo": "https://www.ruanganagata.id/images/logo.png",
          "mainEntityOfPage": {
            "@type": "WebPage",
            "@id": "https://www.ruanganagata.id"
          },
          "department": {
            "@type": "WebPage",
            "name": "FAQ",
            "url": "https://www.ruanganagata.id/faq"
          },
          "hasOfferCatalog": {
            "@type": "OfferCatalog",
            "name": "Layanan Anagata",
            "itemListElement": [
              {
                "@type": "Offer",
                "itemOffered": {
                  "@type": "Service",
                  "name": "Dashboard Pembelajaran",
                  "url": "https://www.ruanganagata.id/dashboard"
                }
              }
            ]
          }
        }
        </script>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

        <!-- Scripts -->
@if(app()->environment('testing'))
    {{-- skip vite during testing --}}
@else
    @vite(['resources/css/app.css', 'resources/js/app.js'])
@endif
    </head>
    <body class="font-sans antialiased">
        <div class="min-h-screen bg-gray-100 dark:bg-gray-900">
            @include('layouts.navigation')

            <!-- Page Heading -->
            @isset($header)
                <header class="bg-white dark:bg-gray-800 shadow">
                    <div class="max-w-7xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
                        {{ $header }}
                    </div>
                </header>
            @endisset

            <!-- Page Content -->
            <main>
                {{ $slot }}
            </main>
        </div>
    </body>
</html>
