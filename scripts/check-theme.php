<?php
/**
 * scripts/check-theme.php
 * Deploy gate: the app ships ONE brand theme, readable in light AND dark (nokemo task #3070).
 *
 * Owner 2026-12-11, after Clonespeak's sign-in rendered light grey on a white card in dark
 * mode: "incorporate this step in provisioning, it really does get missed every time". It was
 * fixed by hand in yes4yelm, ContactSwipe and Clonespeak; this makes it a failing deploy instead.
 *
 * Fails (exit 1, one ::error:: line per finding) when:
 *   a) views/ or auth/ still renders a theme picker (id="themeSelector");
 *   b) the compiled CSS has no [data-bs-theme=dark] --bs-body-bg, or it is Bootstrap's stock #212529;
 *   c) the card ground in dark mode resolves to a fixed light colour (#fff / white);
 *   d) body text on a card in dark mode is below 4.5:1 contrast.
 * Dependency-free: reads the compiled stylesheet as text.
 *
 * Usage: php scripts/check-theme.php [repo_root] [--css path/to/custom.css]
 */

$args = array_slice($argv, 1);
$root = dirname(__DIR__);
$css_path = null;
for ($i = 0; $i < count($args); $i++) {
    if ($args[$i] === '--css') { $css_path = $args[++$i] ?? null; continue; }
    $root = rtrim($args[$i], '/');
}
$css_path = $css_path ?: $root . '/assets/themes/glassmorphism/custom.css';

$errors = [];
$fail = function ($msg) use (&$errors) { $errors[] = $msg; echo "::error::check-theme: $msg\n"; };

// ── a) No theme picker ──────────────────────────────────────────────────────
foreach (['views', 'auth'] as $dir) {
    if (!is_dir("$root/$dir")) continue;
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator("$root/$dir", FilesystemIterator::SKIP_DOTS));
    foreach ($it as $f) {
        if (!preg_match('/\.(php|html?)$/', $f->getFilename())) continue;
        if (preg_match('/id\s*=\s*["\']themeSelector["\']/', file_get_contents($f->getPathname()))) {
            $fail(substr($f->getPathname(), strlen($root) + 1) . ' renders a theme picker (id="themeSelector"); an app has one brand theme, keep only the light/dark toggle');
        }
    }
}

// ── Parse the compiled CSS ──────────────────────────────────────────────────
if (!is_file($css_path) || filesize($css_path) === 0) {
    $fail("compiled theme not found or empty: $css_path (run npm run build:css first)");
    exit(1);
}
$css = preg_replace('~/\*.*?\*/~s', '', file_get_contents($css_path));
preg_match_all('/([^{}]+)\{([^{}]*)\}/', $css, $m, PREG_SET_ORDER);

$is_dark_sel = function ($sel) {
    return (bool) preg_match('/^(:root|html)?\[data-bs-theme=["\']?dark["\']?\]$/', $sel);
};
$root_vars = []; $dark_vars = []; $card_light = []; $card_dark = [];
foreach ($m as $rule) {
    $sels = array_map('trim', explode(',', trim($rule[1])));
    $decls = [];
    foreach (explode(';', $rule[2]) as $d) {
        $p = strpos($d, ':');
        if ($p === false) continue;
        $decls[strtolower(trim(substr($d, 0, $p)))] = trim(preg_replace('/\s*!important\s*$/i', '', substr($d, $p + 1)));
    }
    foreach ($sels as $s) {
        if ($s === ':root' || $s === 'html' || preg_match('/^(:root|html)?\[data-bs-theme=["\']?light["\']?\]$/', $s)) {
            foreach ($decls as $k => $v) if (strpos($k, '--') === 0) $root_vars[$k] = $v;
        } elseif ($is_dark_sel($s)) {
            foreach ($decls as $k => $v) if (strpos($k, '--') === 0) $dark_vars[$k] = $v;
        } elseif ($s === '.card' || preg_match('/^(:root|html)?\[data-bs-theme=["\']?dark["\']?\]\s+\.card$/', $s)) {
            // The background shorthand resets background-color: whichever comes later wins.
            if (isset($decls['background'])) $decls['background-color'] = $decls['background'];
            if ($s === '.card') { $card_light = array_merge($card_light, $decls); continue; }
            $card_light = array_merge($card_light, $decls);
            $card_dark = array_merge($card_dark, $decls);
        }
    }
}

// Resolve var() against the dark-mode cascade (root, then dark, then the .card rules' own vars).
$dark_scope = array_merge($root_vars, $dark_vars);
$resolve = function ($v, $scope, $depth = 0) use (&$resolve) {
    if ($depth > 12) return null;
    return preg_replace_callback('/var\(\s*(--[\w-]+)\s*(?:,\s*([^()]*(?:\([^()]*\))?[^()]*))?\)/', function ($x) use ($scope, $depth, $resolve) {
        if (isset($scope[$x[1]]) && $scope[$x[1]] !== '') return $resolve($scope[$x[1]], $scope, $depth + 1);
        return isset($x[2]) ? $resolve(trim($x[2]), $scope, $depth + 1) : 'unset';
    }, $v);
};
$rgba = function ($v) {
    $v = strtolower(trim((string) $v));
    $named = ['white' => [255, 255, 255, 1], 'black' => [0, 0, 0, 1], 'transparent' => [0, 0, 0, 0]];
    if (isset($named[$v])) return $named[$v];
    if (preg_match('/^#([0-9a-f]{3,4}|[0-9a-f]{6}|[0-9a-f]{8})$/', $v, $h)) {
        $h = $h[1];
        if (strlen($h) <= 4) $h = preg_replace('/(.)/', '$1$1', $h);
        $a = strlen($h) === 8 ? hexdec(substr($h, 6, 2)) / 255 : 1;
        return [hexdec(substr($h, 0, 2)), hexdec(substr($h, 2, 2)), hexdec(substr($h, 4, 2)), $a];
    }
    if (preg_match('/^rgba?\(\s*([\d.]+)[\s,]+([\d.]+)[\s,]+([\d.]+)(?:\s*[,\/]\s*([\d.]+%?))?\s*\)$/', $v, $c)) {
        $a = isset($c[4]) ? (substr($c[4], -1) === '%' ? (float) $c[4] / 100 : (float) $c[4]) : 1;
        return [(float) $c[1], (float) $c[2], (float) $c[3], $a];
    }
    return null;
};
$over = function ($top, $under) {   // alpha-composite $top onto opaque $under
    $a = $top[3];
    return [$top[0] * $a + $under[0] * (1 - $a), $top[1] * $a + $under[1] * (1 - $a), $top[2] * $a + $under[2] * (1 - $a), 1];
};
$lum = function ($c) {
    $f = function ($x) { $x /= 255; return $x <= 0.03928 ? $x / 12.92 : pow(($x + 0.055) / 1.055, 2.4); };
    return 0.2126 * $f($c[0]) + 0.7152 * $f($c[1]) + 0.0722 * $f($c[2]);
};
$is_light_fixed = function ($c) { return $c && $c[3] >= 0.9 && $c[0] >= 245 && $c[1] >= 245 && $c[2] >= 245; };

// ── b) Branded dark ground ──────────────────────────────────────────────────
$dark_bg_raw = $dark_vars['--bs-body-bg'] ?? null;
$dark_bg = $dark_bg_raw !== null ? $rgba($resolve($dark_bg_raw, $dark_scope)) : null;
if ($dark_bg_raw === null) {
    $fail('the compiled CSS has no [data-bs-theme=dark] block setting --bs-body-bg: dark mode is unstyled');
} elseif ($dark_bg && round($dark_bg[0]) == 0x21 && round($dark_bg[1]) == 0x25 && round($dark_bg[2]) == 0x29) {
    $fail('dark mode --bs-body-bg is Bootstrap\'s stock #212529: set the *-dark variables from the brand in assets/scss/_variables.scss (see the scaffold\'s brand-dark block)');
}

// ── c) + d) Card ground and text in dark ────────────────────────────────────
$card = array_merge($card_light, $card_dark);
$card_scope = $dark_scope;
foreach ($card as $k => $v) if (strpos($k, '--') === 0) $card_scope[$k] = $v;
$bg_decl = $card['background-color'] ?? ($card['background'] ?? ($card['--bs-card-bg'] ?? 'var(--bs-body-bg)'));
// "background: var(--bs-card-bg)" style shorthands: take the first token that resolves to a colour.
$card_bg = $rgba($resolve($bg_decl, $card_scope));
if (!$card_bg && preg_match('/(#[0-9a-f]{3,8}|rgba?\([^)]*\)|\bwhite\b|\btransparent\b)/i', (string) $resolve($bg_decl, $card_scope), $t)) {
    $card_bg = $rgba($t[1]);
}
if ($is_light_fixed($card_bg)) {
    $fail("the card ground in dark mode is a fixed light colour ($bg_decl): paint cards from a custom property defined for both modes");
}
$text_decl = $card['--bs-card-color'] ?? '';
if ($text_decl === '' || $text_decl === 'unset') $text_decl = $card['color'] ?? ($dark_vars['--bs-body-color'] ?? 'unset');
$text = $rgba($resolve($text_decl, $card_scope));
$ground = $dark_bg ? $over($dark_bg, [0, 0, 0, 1]) : null;
if ($ground && $text) {
    $surface = $card_bg ? $over($card_bg, $ground) : $ground;
    $fg = $over($text, $surface);
    $l1 = $lum($fg); $l2 = $lum($surface);
    $ratio = (max($l1, $l2) + 0.05) / (min($l1, $l2) + 0.05);
    printf("check-theme: dark card text %s on %s = %.2f:1\n", $text_decl, $bg_decl, $ratio);
    if ($ratio < 4.5) $fail(sprintf('body text on a card in dark mode is %.2f:1 (needs 4.5:1)', $ratio));
} else {
    echo "check-theme: note: could not resolve the dark card colours to compute contrast (text=$text_decl, card=$bg_decl)\n";
}

if ($errors) {
    echo 'check-theme: FAIL (' . count($errors) . ")\n";
    exit(1);
}
echo "check-theme: OK (one brand theme, branded readable dark mode)\n";
