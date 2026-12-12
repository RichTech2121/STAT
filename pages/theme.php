<?php
/** Saves the light/dark theme choice in a cookie, then returns to the previous page. */
require_once __DIR__ . '/../includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verifyCsrf()) {
    setThemeCookie(postParam('theme'));
}
header('Location: ' . safeLocalPath(postParam('back')));
exit;
