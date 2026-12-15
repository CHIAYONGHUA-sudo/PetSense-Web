<?php
// "where did the user come from?" for Back/Cancel buttons and the redirect after saving
//
// form page:   $backLink = backUrl('../admin/manage-users.php');   then <input type="hidden" name="back" value="...">
// save page:   header("Location: " . backUrl('manage-users.php'));
//
// order: ?back= / posted back field, then the page that linked here (Referer), then $fallback
// manage-users.php keeps its open tab in the URL (?view=users), so going back shows the same table
require_once __DIR__ . '/../config.php';

function backUrl(string $fallback): string {
    foreach ([$_POST['back'] ?? '', $_GET['back'] ?? '', $_SERVER['HTTP_REFERER'] ?? ''] as $candidate) {
        $url = safeBackUrl($candidate);
        if ($url !== null) {
            return $url;
        }
    }
    return $fallback;
}

// only pages of this site; never the current page or a save/delete handler (would loop or resubmit)
function safeBackUrl(string $url): ?string {
    global $siteUrl;
    if ($url === '' || str_contains($url, '\\')) {
        return null;
    }
    $parts = parse_url($url);
    if ($parts === false) {
        return null;
    }
    // full URLs must point at this server
    if (isset($parts['host'])) {
        $host = $parts['host'] . (isset($parts['port']) ? ':' . $parts['port'] : '');
        if (strcasecmp($host, $_SERVER['HTTP_HOST'] ?? '') != 0) {
            return null;
        }
    }
    if (isset($parts['scheme']) && !in_array(strtolower($parts['scheme']), ['http', 'https'], true)) {
        return null;
    }

    $path = $parts['path'] ?? '';
    $base = rtrim(parse_url($siteUrl, PHP_URL_PATH) ?? '', '/') . '/'; // e.g. /PetSense-Web/
    // stripos: Windows/XAMPP paths aren't case-sensitive
    if (stripos($path, $base) !== 0 || str_starts_with($path, '//')) {
        return null;
    }
    if (strcasecmp($path, parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?? '') == 0) {
        return null; // this page itself, e.g. after a refresh
    }
    if (preg_match('#/(save-[^/]*|delete|approve-user|login_process|signup_process|logout)\.php$#', $path)) {
        return null;
    }
    return $path . (isset($parts['query']) ? '?' . $parts['query'] : '');
}
