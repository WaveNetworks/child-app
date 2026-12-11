<?php
// OAuth sign-in/link (Google, Sign in with Apple, GitHub, Facebook). The whole flow lives in core
// oauthFunctions.php (oauth_handle_callback_page): verified-email linking, 2FA, account creation,
// and the phone app's device handoff back to childapp://open/auth (m/js/env.js APP_SCHEME, and the
// <slug>-cordova shell's URL scheme). Provisioning renames 'childapp' to this app's slug.
// Default for every app (owner 2026-12-11: Apple + Google sign-in "should be default for any
// provisioned app that says native phone app from the start").
include(__DIR__ . '/../include/common_auth.php');
oauth_handle_callback_page(['device_scheme' => 'childapp']);
