<?php
require_once __DIR__ . '/../includes/config.php';

$lang = isset($_REQUEST['lang']) ? $_REQUEST['lang'] : null;
$redirect = isset($_REQUEST['redirect']) ? $_REQUEST['redirect'] : null;

// prefer HTTP_REFERER when redirect not provided
if (empty($redirect) && !empty($_SERVER['HTTP_REFERER'])) {
    $redirect = $_SERVER['HTTP_REFERER'];
}

// decode redirect if it was urlencoded
if (!empty($redirect)) {
    $redirect = urldecode($redirect);
}

if ($lang && in_array($lang, ['en','bn'])) {
    $_SESSION['lang'] = $lang;
    // set cookie fallback for persistence across sessions
    setcookie('lang', $lang, time() + 60*60*24*30, '/');
}

// Resolve redirect safely
if (!empty($redirect)) {
    $parsed = parse_url($redirect);
    // If redirect is relative path (no host)
    if (empty($parsed['host'])) {
        // If redirect is absolute path on this host (starts with '/'), send it directly
        if (strpos($redirect, '/') === 0) {
            header('Location: ' . $redirect);
            exit;
        } else {
            header('Location: ' . BASE_URL . $redirect);
            exit;
        }
    } else {
        // If host matches current host, allow full URL redirect
        if (isset($_SERVER['HTTP_HOST']) && stripos($parsed['host'], $_SERVER['HTTP_HOST']) !== false) {
            header('Location: ' . $redirect);
            exit;
        }
    }
}

// fallback
header('Location: ' . BASE_URL);
exit;
