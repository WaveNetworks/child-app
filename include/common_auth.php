<?php
/**
 * common_auth.php — Child app auth page bootstrap.
 * Same as common.php but WITHOUT session guard.
 * Used by child-app/auth/ pages (login, register, forgot, etc.).
 */

// 0. "Email me a sign-in code" (core loginCodeFunctions.php). Also what lets Google / Apple sign-in
//    connect to an existing password account: core emails a code to prove the inbox, then links.
//    Without it core refuses ("An account already uses …").
define('WN_LOGIN_CODE', true);

// 1. Include admin's auth bootstrap — provides: autoload, admin config, $db,
//    helpers, admin migrations, session (no guard), definition, loginActions + apiActions.
include(__DIR__ . '/../../admin/include/common_auth.php');

// 2. Load child app's own config (only child DB credentials)
$childConfigFile = __DIR__ . '/../config/config.php';
if (file_exists($childConfigFile)) {
    include($childConfigFile);
} else {
    $child_db_host = getenv('CHILD_DB_HOST') ?: 'db_child';
    $child_db_name = getenv('CHILD_DB_NAME') ?: 'childapp_main';
    $child_db_user = getenv('CHILD_DB_USER') ?: getenv('DB_USER') ?: 'root';
    $child_db_pass = getenv('CHILD_DB_PASS') ?: getenv('DB_PASSWORD') ?: '';

    $childShardConfigs = [];
    if (getenv('CHILD_DB_HOST_SHARD')) {
        $childShardConfigs['shard1'] = [
            'host' => getenv('CHILD_DB_HOST_SHARD'),
            'name' => getenv('CHILD_DB_NAME_SHARD') ?: 'childapp_shard_1',
            'user' => getenv('CHILD_DB_USER') ?: getenv('DB_USER') ?: 'root',
            'pass' => getenv('CHILD_DB_PASS') ?: getenv('DB_PASSWORD') ?: '',
        ];
    }
    if (getenv('CHILD_DB_HOST_SHARD2')) {
        $childShardConfigs['shard2'] = [
            'host' => getenv('CHILD_DB_HOST_SHARD2'),
            'name' => getenv('CHILD_DB_NAME_SHARD2') ?: 'childapp_shard_2',
            'user' => getenv('CHILD_DB_USER') ?: getenv('DB_USER') ?: 'root',
            'pass' => getenv('CHILD_DB_PASS') ?: getenv('DB_PASSWORD') ?: '',
        ];
    }
}

// 3. Open child app's own main database
$child_db = new PDO(
    "mysql:host=$child_db_host;dbname=$child_db_name;charset=utf8mb4",
    $child_db_user, $child_db_pass
);
// sanitize() is addslashes: only safe while NO_BACKSLASH_ESCAPES is off, so strip it (2026-12-11 audit).
$child_db->exec("SET sql_mode = TRIM(BOTH ',' FROM REPLACE(CONCAT(',', @@SESSION.sql_mode, ','), ',NO_BACKSLASH_ESCAPES,', ','))");
$child_db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// 4. Include child DB helpers and migration functions
include_once(__DIR__ . '/common/childDBFunctions.php');
include_once(__DIR__ . '/common/appMigrationFunctions.php');

// 5. Run child app migrations
include(__DIR__ . '/migration_versions.php');   // $child_db_version / $child_shard_version — declared ONLY there
child_check_and_migrate($child_db, 'main', $child_db_version, __DIR__ . '/../db_migrations/');
child_check_and_migrate_shards($child_shard_version, __DIR__ . '/../db_migrations/');

// 6. Glob-include child app helpers + apiActions (NOT memberActions for auth pages)
foreach (glob(__DIR__ . '/common/*.php') as $f) { include_once($f); }
foreach (glob(__DIR__ . '/actions/apiActions/*.php') as $f) { include_once($f); }
