<?php
// Language loader. Sets $lang array according to session or default.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Priority: GET param (explicit), then session, then cookie, then default
if (isset($_GET['lang']) && in_array($_GET['lang'], ['en','bn'])) {
    $_SESSION['lang'] = $_GET['lang'];
    // set cookie for fallback
    setcookie('lang', $_GET['lang'], time() + 60*60*24*30, '/');
}

if (empty($_SESSION['lang'])) {
    // cookie fallback
    if (!empty($_COOKIE['lang']) && in_array($_COOKIE['lang'], ['en','bn'])) {
        $_SESSION['lang'] = $_COOKIE['lang'];
    } else {
        $_SESSION['lang'] = 'bn';
    }
}

$selectedLang = in_array($_SESSION['lang'], ['en','bn']) ? $_SESSION['lang'] : 'bn';
$lang_file = __DIR__ . '/../languages/' . $selectedLang . '.php';
if (file_exists($lang_file)) {
    $lang = require $lang_file;
} else {
    // fallback
    $lang = require __DIR__ . '/../languages/bn.php';
}

// expose selected language code
$GLOBALS['selected_lang'] = $selectedLang;
