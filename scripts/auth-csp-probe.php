<?php
/**
 * scripts/auth-csp-probe.php
 * Static check: the sign-in pages run under core's per-page script CSP (nokemo task #2980 item 7).
 *
 * auth/template.php emits core wn_csp_auth_meta() first in <head>, so only scripts carrying this
 * request's nonce run there. An inline <script> without the nonce, or an on*="" handler, in a page
 * rendered by the template (or a snippet it includes) would be blocked in the browser: fail here instead.
 *
 * The app pages (views/template.php) run under the same policy for the app's own views: the same
 * checks over views/*.php and snippets/*.php (the template, the feedback tab and modal snippets).
 *
 * Usage: php scripts/auth-csp-probe.php [path to admin core, default ../admin]
 */

$root = dirname(__DIR__);
$core = rtrim($argv[1] ?? ($root . '/../admin'), '/');
$fail = 0;
$ok = function ($cond, $msg) use (&$fail) { if (!$cond) { $fail++; echo "FAIL: $msg\n"; } };
$unnonced = '/<script(?![^>]*\bsrc=)(?![^>]*wn_csp_nonce_attr\(\))[^>]*>/i';
$handler  = '/<[a-z][^>]*\son[a-z]+\s*=/i';

$tpl = (string) @file_get_contents($root . '/auth/template.php');
$ok(preg_match('/<meta charset="UTF-8">\s*(<\?php[^\n]*\?>\s*)?<\?= [^\n]*wn_csp_auth_meta\(\)/', $tpl)
    && strpos($tpl, '<script') > strpos($tpl, 'wn_csp_auth_meta()'),
    'auth/template.php does not emit the script CSP first in <head>');

foreach (glob($root . '/auth/*.php') as $f) {
    $code = (string) file_get_contents($f);
    if (basename($f) !== 'template.php' && strpos($code, "template.php'") === false) { continue; }  // own HTML, not under the policy
    $ok(!preg_match($unnonced, $code), 'auth/' . basename($f) . ' has an inline <script> without the CSP nonce');
    $ok(!preg_match($handler, $code), 'auth/' . basename($f) . ' has an inline on*= handler (blocked by script-src-attr)');
    // snippets the page includes (own, or core's via ../../admin/snippets/) render under the same policy
    preg_match_all("#(\.\./\.\./admin/)?snippets/([a-z0-9_]+\.php)#i", $code, $inc, PREG_SET_ORDER);
    foreach ($inc as $m) {
        $path = ($m[1] !== '' ? $core : $root) . '/snippets/' . $m[2];
        if (!is_file($path)) { $ok($m[1] === '', "snippets/{$m[2]} (core) not found at $path"); continue; }
        $sc = (string) file_get_contents($path);
        $ok(!preg_match($unnonced, $sc) && !preg_match($handler, $sc),
            ($m[1] !== '' ? 'core ' : '') . "snippets/{$m[2]} (included by auth/" . basename($f) . ') has an un-nonced inline script or on*= handler');
    }
}

$vt = (string) @file_get_contents($root . '/views/template.php');
$ok(preg_match('/<meta charset="UTF-8">\s*<\?php.{0,400}?wn_csp_auth_meta\(\)/s', $vt) && strpos($vt, '<script') > strpos($vt, 'wn_csp_auth_meta()'),
    'views/template.php does not emit the script CSP first in <head>');
foreach (array_merge(glob($root . '/views/*.php'), glob($root . '/snippets/*.php')) as $f) {
    $rel = basename(dirname($f)) . '/' . basename($f);
    $code = preg_replace('/<pre\b.*?<\/pre>/is', '', (string) file_get_contents($f));  // escaped code samples are text
    $ok(!preg_match($unnonced, $code), "$rel has an inline <script> without the CSP nonce");
    $ok(!preg_match($handler, $code), "$rel has an inline on*= handler (blocked by script-src-attr)");
}

if (is_file($core . '/include/common/cspFunctions.php')) {
    $ok(strpos((string) file_get_contents($core . '/include/common/cspFunctions.php'), 'function wn_csp_auth_meta(') !== false,
        'core cspFunctions.php has no wn_csp_auth_meta()');
} else {
    echo "note: core cspFunctions.php not found under $core (template falls back to no script CSP)\n";
}

echo $fail ? "auth-csp-probe: $fail failure(s)\n" : "auth-csp-probe: OK\n";
exit($fail ? 1 : 0);
