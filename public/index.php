<?php

declare(strict_types=1);

/**
 * Eski /public giriş noktası → proje köküne yönlendir.
 * Örn: /timetolearn/public/ → /timetolearn/
 */

$query = $_SERVER['QUERY_STRING'] ?? '';
$scriptName = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? '/public/index.php'));
$appBase = dirname(dirname($scriptName));

if ($appBase === '/' || $appBase === '.' || $appBase === '\\') {
    $appBase = '';
}

$target = ($appBase === '' ? '' : $appBase) . '/';
if ($query !== '') {
    // Rewrite kapalıysa index.php?route=... tercih edilir
    if (str_contains($query, 'route=')) {
        $target = ($appBase === '' ? '' : $appBase) . '/index.php?' . $query;
    } else {
        $target .= '?' . $query;
    }
}

header('Location: ' . $target, true, 301);
exit;
