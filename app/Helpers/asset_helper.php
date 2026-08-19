<?php

/**
 * Public asset URL rooted at the front controller directory (…/public/).
 * Works under XAMPP subfolders even when app.baseURL is misconfigured.
 * Appends a filemtime query so browsers cache until the file actually changes.
 */
if (! function_exists('public_asset')) {
    function public_asset(string $path = ''): string
    {
        $path = ltrim($path, '/');

        $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
        $basePath = rtrim(str_replace(basename($script), '', $script), '/');

        if ($basePath === '' || $basePath === '/') {
            $url = '/' . $path;
        } else {
            $url = $basePath . '/' . $path;
        }

        $full = FCPATH . str_replace('/', DIRECTORY_SEPARATOR, $path);
        if (is_file($full)) {
            $url .= (str_contains($url, '?') ? '&' : '?') . 'v=' . filemtime($full);
        }

        return $url;
    }
}
