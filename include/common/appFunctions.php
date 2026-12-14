<?php
/**
 * appFunctions.php
 * Child app helper functions.
 */

/**
 * Get the CSS URL for the app's stylesheet: the compiled brand theme, always.
 * There is no theme picker (owner 2026-12-11, nokemo task #3070: one branded theme,
 * light + dark), so an old wn_theme cookie from the scaffold's former picker is
 * ignored rather than leaving someone on a stock Bootswatch look. Admin's Bootswatch
 * system is only the fallback while custom.css has not been built.
 *
 * @param string $admin_prefix  Path prefix to admin's assets (e.g. '../../admin/')
 * @return string
 */
function get_app_theme_css_url($admin_prefix = '../../admin/', $webroot_prefix = '../../') {
    $css = __DIR__ . '/../../assets/themes/glassmorphism/custom.css';
    if (file_exists($css)) {
        // Cache-bust on the compiled file's mtime so a rebuilt theme is picked up
        // immediately and a stale CDN/origin copy is never served.
        $v = @filemtime($css);
        return '../assets/themes/glassmorphism/custom.css' . ($v ? '?v=' . $v : '');
    }
    return get_theme_css_url($admin_prefix, $webroot_prefix);
}

/**
 * Check whether the child app has a compiled custom.css available.
 * Used by themeRegistration.php to register the brand theme with core.
 *
 * @return bool
 */
function has_custom_theme() {
    return file_exists(__DIR__ . '/../../assets/themes/glassmorphism/custom.css');
}
