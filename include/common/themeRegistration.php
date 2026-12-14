<?php
/**
 * themeRegistration.php
 * Registers this app's ONE brand theme with admin core, under the app's own slug and
 * name (idempotent via register_theme's ON DUPLICATE KEY UPDATE). Mirrors ContactSwipe
 * and Clonespeak (nokemo task #3070): one stylesheet carries light and dark.
 *
 * css_path and created_by_app are the app's WEBROOT DIRECTORY (core resolves css_path
 * against the web root and only trusts a created_by_app that names a real sibling
 * directory). 'glassmorphism' is the scaffold's old registration of this same
 * stylesheet; its row would show a stray "Glassmorphism" in admin's picker, so it is
 * retired with is_active 0.
 */
if (function_exists('register_theme') && has_custom_theme()) {
    $app_webroot_dir = basename(dirname(__DIR__, 2));
    $app_theme_css   = $app_webroot_dir . '/assets/themes/glassmorphism/custom.css';
    register_theme('child-app', ucwords(str_replace('-', ' ', 'child-app')), $app_theme_css, [
        'sidebar_mode'   => 'glass',
        'created_by_app' => $app_webroot_dir,
    ]);
    register_theme('glassmorphism', 'Glassmorphism', $app_theme_css, [
        'sidebar_mode'   => 'glass',
        'created_by_app' => $app_webroot_dir,
        'is_active'      => 0,
    ]);
}
