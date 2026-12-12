<?php
// https return of a phone sign-in (App Links / Universal Links, core docs/phone-signin-app-links.md).
// Same scheme as oauth_callback.php (provisioning renames 'childapp' to this app's slug). Only used
// once oauth_callback.php passes 'device_return' => 'https', which waits for a shell that handles it.
include(__DIR__ . '/../include/common_auth.php');
oauth_app_return_page(['device_scheme' => 'childapp']);
