<?php
/**
 * GS Click Counter - Helper functions
 * Prefix: GSCC_
 */

if (!defined('IN_GS')) die('Direct access not allowed.');

function GSCC_get_settings() {
	static $cache = null;
	if ($cache !== null) return $cache;

	$defaults = array(
		'dedupe_minutes' => 30, // minutes before a repeat click from the same visitor counts again. 0 = count every click.
	);

	$db = GSCC_get_db();
	$stmt = $db->query("SELECT key, value FROM settings");
	$saved = array();
	if ($stmt) {
		foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
			$saved[$row['key']] = $row['value'];
		}
	}

	$cache = array_merge($defaults, $saved);
	$cache['dedupe_minutes'] = (int)$cache['dedupe_minutes'];

	return $cache;
}

function GSCC_save_setting($key, $value) {
	$db = GSCC_get_db();
	$stmt = $db->prepare("INSERT INTO settings (key, value) VALUES (?, ?)
		ON CONFLICT(key) DO UPDATE SET value = excluded.value");
	$stmt->execute(array($key, $value));
}

/**
 * Same anonymous-identity approach as GS Ratings: a salted IP hash,
 * used alongside a client-side token to recognize repeat visitors
 * without requiring login.
 *
 * The salt itself is generated automatically on first use (using GS's
 * own generate_salt(), confirmed in template_functions.php) and stored
 * in the settings table, rather than requiring a developer to hand-edit
 * a constant in the plugin file - a normal admin user would never find
 * that. Queried directly rather than through GSCC_get_settings()'s
 * cache, so a freshly-generated or regenerated value is always current
 * within the same request.
 */
function GSCC_get_salt() {
	$db = GSCC_get_db();
	$stmt = $db->prepare("SELECT value FROM settings WHERE key = 'ip_salt'");
	$stmt->execute();
	$salt = $stmt->fetchColumn();
	if ($salt) return $salt;

	$salt = GSCC_generate_salt();
	GSCC_save_setting('ip_salt', $salt);
	GSCC_save_setting('ip_salt_updated_at', time());
	return $salt;
}

function GSCC_generate_salt() {
	return function_exists('generate_salt') ? generate_salt() : bin2hex(random_bytes(16));
}

function GSCC_get_ip_hash() {
	$ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
	return hash('sha256', $ip . GSCC_get_salt());
}

function GSCC_esc($str) {
	return htmlspecialchars((string)$str, ENT_QUOTES, 'UTF-8');
}

/**
 * Total click count for a single object ID.
 */
function GSCC_get_count($object_id) {
	$db = GSCC_get_db();
	$stmt = $db->prepare("SELECT COUNT(*) FROM clicks WHERE object_id = ?");
	$stmt->execute(array($object_id));
	return (int)$stmt->fetchColumn();
}

/**
 * Parses key="value" attributes out of a shortcode tag string.
 */
function GSCC_parse_attrs($raw) {
	$attrs = array();
	if (preg_match_all('/(\w+)\s*=\s*"([^"]*)"/', $raw, $matches, PREG_SET_ORDER)) {
		foreach ($matches as $m) {
			$attrs[$m[1]] = $m[2];
		}
	}
	return $attrs;
}
