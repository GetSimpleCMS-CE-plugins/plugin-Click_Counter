<?php
/**
 * GS Click Counter - Click tracking handler
 *
 * Hooked via 'index-pretemplate' (see gs_Clicks.php).
 */

if (!defined('IN_GS')) die('Direct access not allowed.');

function GSCC_is_valid_id($id) {
	return (bool)preg_match('/^[a-zA-Z0-9_\-\.]{1,128}$/', $id);
}

function GSCC_is_valid_token($token) {
	return (bool)preg_match('/^[a-zA-Z0-9_\-]{1,64}$/', $token);
}

function GSCC_handle_ajax() {
	$data = $_POST;
	$action = isset($_REQUEST['gscc_action']) ? (string)$_REQUEST['gscc_action'] : null;

	if (!$action) {
		$body = file_get_contents('php://input');
		if ($body) {
			parse_str($body, $parsed);
			if (!empty($parsed['gscc_action'])) {
				$action = (string)$parsed['gscc_action'];
				$data = $parsed;
			}
		}
	}

	if (!$action) return;

	header('Content-Type: application/json; charset=utf-8');

	if ($action === 'click') {
		if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
			http_response_code(405);
			echo json_encode(array('error' => 'method_not_allowed'));
			exit;
		}
		GSCC_ajax_click($data);
	} elseif ($action === 'counts') {
		GSCC_ajax_counts();
	} elseif ($action === 'top') {
		GSCC_ajax_top();
	} else {
		http_response_code(400);
		echo json_encode(array('error' => 'unknown_action'));
	}
	exit;
}

function GSCC_ajax_click($data) {
	$objectId = isset($data['object_id']) ? trim($data['object_id']) : '';
	$clientToken = isset($data['client_token']) ? trim($data['client_token']) : '';

	if (!GSCC_is_valid_id($objectId) || !GSCC_is_valid_token($clientToken)) {
		http_response_code(400);
		echo json_encode(array('error' => 'invalid_input'));
		return;
	}

	$settings = GSCC_get_settings();
	$dedupeSeconds = max(0, (int)$settings['dedupe_minutes']) * 60;
	$now = time();
	$db = GSCC_get_db();
	$ipHash = GSCC_get_ip_hash();

	if ($dedupeSeconds > 0) {
		// Same visitor (token) clicked this within the window - don't recount.
		$stmt = $db->prepare("SELECT created_at FROM clicks WHERE object_id = ? AND client_token = ? ORDER BY created_at DESC LIMIT 1");
		$stmt->execute(array($objectId, $clientToken));
		$row = $stmt->fetch(PDO::FETCH_ASSOC);
		if ($row && ($now - (int)$row['created_at']) < $dedupeSeconds) {
			echo json_encode(array('ok' => true, 'counted' => false, 'count' => GSCC_get_count($objectId)));
			return;
		}

		// Same network (IP), different/cleared token, within the window - also skip.
		$stmt = $db->prepare("SELECT created_at FROM clicks WHERE object_id = ? AND ip_hash = ? ORDER BY created_at DESC LIMIT 1");
		$stmt->execute(array($objectId, $ipHash));
		$row = $stmt->fetch(PDO::FETCH_ASSOC);
		if ($row && ($now - (int)$row['created_at']) < $dedupeSeconds) {
			echo json_encode(array('ok' => true, 'counted' => false, 'count' => GSCC_get_count($objectId)));
			return;
		}
	}

	$stmt = $db->prepare("INSERT INTO clicks (object_id, ip_hash, client_token, created_at) VALUES (?, ?, ?, ?)");
	$stmt->execute(array($objectId, $ipHash, $clientToken, $now));

	echo json_encode(array('ok' => true, 'counted' => true, 'count' => GSCC_get_count($objectId)));
}

/**
 * Read-only batch count lookup for custom front-end displays.
 */
function GSCC_ajax_counts() {
	$idsRaw = isset($_REQUEST['ids']) ? (string)$_REQUEST['ids'] : '';
	$ids = array_filter(array_map('trim', explode(',', $idsRaw)));

	// Limit batch lookup to 50 items per request
	$ids = array_slice($ids, 0, 50);

	$counts = array();
	foreach ($ids as $id) {
		if (GSCC_is_valid_id($id)) {
			$counts[$id] = GSCC_get_count($id);
		}
	}

	echo json_encode(array('ok' => true, 'counts' => $counts));
}

/**
 * Ranked "popular downloads" data for JS-rendered pages.
 */
function GSCC_ajax_top() {
	$limit = isset($_REQUEST['limit']) ? (int)$_REQUEST['limit'] : 5;
	$limit = max(1, min(50, $limit));
	$rows = GSCC_get_top($limit);

	echo json_encode(array('ok' => true, 'top' => array_map(function ($row) {
		return array(
			'id'    => $row['object_id'],
			'count' => (int)$row['total'],
			'url'   => $row['url'],
			'label' => $row['label'],
		);
	}, $rows)));
}
