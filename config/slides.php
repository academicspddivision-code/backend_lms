<?php

/*
| PPT/PPTX -> slide viewer of the student page (App\Services\SlideDeckService).
| Without an engine the slide text is still shown, together with the original file.
*/
return [
    // auto = LibreOffice when found, else PowerPoint (Windows + APP_ENV=local only)
    // libreoffice | powerpoint | none
    'engine' => env('SLIDES_ENGINE', 'auto'),

    // background = detached "php artisan slides:convert" (needs no queue worker)
    // queue = through the Laravel queue (needs "php artisan queue:work")
    'run' => env('SLIDES_RUN', 'background'),

    'soffice' => env('SOFFICE_PATH'),       // empty = look in PATH and the usual folders
    'pdftoppm' => env('PDFTOPPM_PATH'),     // poppler; without it LibreOffice gives a PDF, no images
    'timeout' => (int) env('SLIDES_TIMEOUT', 240),
];
