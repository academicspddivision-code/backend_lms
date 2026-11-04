<?php

if (!function_exists('convertToEmbed')) {
    function convertToEmbed($url)
    {
        if (str_contains($url, 'youtube.com')) {
            return preg_replace(
                '/watch\?v=([a-zA-Z0-9_-]+)/',
                'embed/$1',
                $url
            );
        }

        if (str_contains($url, 'drive.google.com')) {
            // Handle File Links
            if (preg_match('/\/file\/d\/([a-zA-Z0-9_-]+)/', $url, $matches)) {
                return 'https://drive.google.com/file/d/' . $matches[1] . '/preview';
            }
            // Handle Folder Links
            if (preg_match('/\/folders\/([a-zA-Z0-9_-]+)/', $url, $matches)) {
                return 'https://drive.google.com/embeddedfolderview?id=' . $matches[1] . '#grid';
            }
        }

        return $url;
    }
}

if (!function_exists('convertToPreview')) {
    function convertToPreview($url)
    {
        return convertToEmbed($url);
    }
}
