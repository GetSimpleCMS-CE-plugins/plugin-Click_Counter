<?php if (!defined('IN_GS')) die('Direct access not allowed.');

/*
Plugin Name: GS Click Counter
Description: Track clicks on any link or button - shortcode, template tag, or a plain data attribute, no login required.
Version: 1.4
Author: risingisland
Author URI: https://ko-fi.com/ericmontgomery
*/

define('GSCC_SLUG', basename(__FILE__, '.php'));
define('GSCC_PLUGIN_DIR', dirname(__FILE__));
define('GSCC_SUPPORT_DIR', GSCC_PLUGIN_DIR . '/' . GSCC_SLUG);
define('GSCC_DB_PATH', GSDATAOTHERPATH . GSCC_SLUG . '.db');
define('GSCC_ASSETS_URL', $SITEURL . 'plugins/' . GSCC_SLUG . '/assets');

require_once GSCC_SUPPORT_DIR . '/includes/helpers.php';
require_once GSCC_SUPPORT_DIR . '/includes/render.php';
require_once GSCC_SUPPORT_DIR . '/includes/ajax.php';

// ─────────────────────────────────────────────────────────────────────────
// DATABASE
// ─────────────────────────────────────────────────────────────────────────

function GSCC_get_db() {
	static $db = null;
	if ($db !== null) return $db;

	$db = new PDO('sqlite:' . GSCC_DB_PATH);
	$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
	$db->exec('PRAGMA journal_mode = WAL;');

	GSCC_ensure_schema($db);

	return $db;
}

function GSCC_ensure_schema($db) {
	$db->exec("
		CREATE TABLE IF NOT EXISTS clicks (
			id INTEGER PRIMARY KEY AUTOINCREMENT,
			object_id TEXT NOT NULL,
			ip_hash TEXT NOT NULL,
			client_token TEXT NOT NULL,
			created_at INTEGER NOT NULL
		);
	");
	$db->exec("CREATE INDEX IF NOT EXISTS idx_clicks_object ON clicks(object_id);");
	$db->exec("CREATE INDEX IF NOT EXISTS idx_clicks_token_dedup ON clicks(object_id, client_token, created_at);");
	$db->exec("CREATE INDEX IF NOT EXISTS idx_clicks_ip_dedup ON clicks(object_id, ip_hash, created_at);");

	$db->exec("
		CREATE TABLE IF NOT EXISTS links_meta (
			object_id TEXT PRIMARY KEY,
			url TEXT NOT NULL,
			label TEXT NOT NULL,
			updated_at INTEGER NOT NULL
		);
	");

	$db->exec("
		CREATE TABLE IF NOT EXISTS settings (
			key TEXT PRIMARY KEY,
			value TEXT NOT NULL
		);
	");
}

// --- Language ------------------------------------------------------------
i18n_merge(GSCC_SLUG) || i18n_merge(GSCC_SLUG, 'en_US');

register_plugin(
	GSCC_SLUG,
	i18n_r(GSCC_SLUG . '/lang_Menu_Title'),
	'1.4',
	'risingisland',
	'https://ko-fi.com/ericmontgomery',
	i18n_r(GSCC_SLUG . '/lang_Description'),
	'pages',
	'GSCC_admin_page'
);

// --- Click tracking intercept ---------------------------------------------
add_action('index-pretemplate', 'GSCC_handle_ajax');

// --- Shortcode support ------------------------------------------------
add_filter('content', 'GSCC_shortcode_filter');

// --- Front-end assets ---------------------------------------------------
register_style('gscc-css', GSCC_ASSETS_URL . '/css/gs_Clicks.css', '1.0', 'screen');
queue_style('gscc-css', GSFRONT);

register_script('gscc-js', GSCC_ASSETS_URL . '/js/gs_Clicks.js', '1.0', TRUE);
queue_script('gscc-js', GSFRONT);

// --- Admin menu + admin-only styles --------------------------------------
add_action('pages-sidebar', 'createSideMenu', array(
	GSCC_SLUG,
	i18n_r(GSCC_SLUG . '/lang_Menu_Title') . ' <svg xmlns="http://www.w3.org/2000/svg" style="vertical-align: middle;" width="18" height="18" viewBox="0 0 24 24"><path d="M0 0h24v24H0z" fill="none"/><g fill="none"><path d="m12.593 23.258l-.011.002l-.071.035l-.02.004l-.014-.004l-.071-.035q-.016-.005-.024.005l-.004.01l-.017.428l.005.02l.01.013l.104.074l.015.004l.012-.004l.104-.074l.012-.016l.004-.017l-.017-.427q-.004-.016-.017-.018m.265-.113l-.013.002l-.185.093l-.01.01l-.003.011l.018.43l.005.012l.008.007l.201.093q.019.005.029-.008l.004-.014l-.034-.614q-.005-.018-.02-.022m-.715.002a.02.02 0 0 0-.027.006l-.006.014l-.034.614q.001.018.017.024l.015-.002l.201-.093l.01-.008l.004-.011l.017-.43l-.003-.012l-.01-.01z"/><path fill="#066" d="M9.5 2a2.5 2.5 0 0 1 2.495 2.336L12 4.5v4.605l5.442.605a4 4 0 0 1 3.553 3.772l.005.203V14a8 8 0 0 1-7.75 7.996L13 22h-.674a8 8 0 0 1-7.024-4.171l-.131-.251l-2.842-5.684c-.36-.72-.093-1.683.747-2.028c1.043-.427 2.034-.507 3.055.012q.333.17.654.414l.215.17V4.5A2.5 2.5 0 0 1 9.5 2M4 6a1 1 0 0 1 0 2H3a1 1 0 0 1 0-2zm12-1a1 1 0 0 1 .117 1.993L16 7h-1a1 1 0 0 1-.117-1.993L15 5zM4.707 1.293l1 1a1 1 0 0 1-1.414 1.414l-1-1a1 1 0 0 1 1.414-1.414m11 0a1 1 0 0 1 0 1.414l-1 1a1 1 0 1 1-1.414-1.414l1-1a1 1 0 0 1 1.414 0"/></g></svg>'
));

if (isset($_GET['id']) && $_GET['id'] === GSCC_SLUG) {
	register_style('gscc-admin-css', GSCC_ASSETS_URL . '/css/gs_Clicks-admin.css', '1.0', 'screen');
	queue_style('gscc-admin-css', GSBACK);
}

// ─────────────────────────────────────────────────────────────────────────
// CSRF HELPERS
// ─────────────────────────────────────────────────────────────────────────

define('GSCC_NONCE_ACTION', 'gscc_admin_action');

function GSCC_get_csrf_token() {
	return get_nonce(GSCC_NONCE_ACTION, 'load.php');
}

function GSCC_verify_csrf_token($token) {
	if (empty($token) || !is_string($token)) return false;
	return check_nonce($token, GSCC_NONCE_ACTION, 'load.php');
}

// ─────────────────────────────────────────────────────────────────────────
// ADMIN PAGE
// ─────────────────────────────────────────────────────────────────────────

if (!function_exists('checked')) {
	function checked($a, $b) { if ((string)$a === (string)$b) echo ' checked'; }
}
if (!function_exists('esc_js_string')) {
	function esc_js_string($str) { return addslashes((string)$str); }
}

function GSCC_admin_page() {
	$db = GSCC_get_db();
	$tab = isset($_GET['tab']) ? $_GET['tab'] : 'links';
	$msg = '';

	// POST actions handled inline with CSRF check
	if ($_SERVER['REQUEST_METHOD'] === 'POST') {
		$nonce = isset($_POST['gscc_nonce']) ? $_POST['gscc_nonce'] : '';
		if (!GSCC_verify_csrf_token($nonce)) {
			die('Security check failed: invalid CSRF token.');
		}

		if (isset($_POST['gscc_save_settings'])) {
			GSCC_save_setting('dedupe_minutes', max(0, min(525600, (int)$_POST['dedupe_minutes'])));
			$msg = 'saved';
		}

		if (isset($_POST['gscc_reset_object']) && isset($_POST['object_id'])) {
			$stmt = $db->prepare("DELETE FROM clicks WHERE object_id = ?");
			$stmt->execute(array($_POST['object_id']));
			$msg = 'reset';
		}

		if (isset($_POST['gscc_regenerate_salt'])) {
			GSCC_save_setting('ip_salt', GSCC_generate_salt());
			GSCC_save_setting('ip_salt_updated_at', time());
			$msg = 'salt_regenerated';
		}
	}

	$csrfToken = GSCC_get_csrf_token();
	$settings = GSCC_get_settings();
	GSCC_get_salt();
	?>

	<div class="gscc-admin-wrap">
		<header style="padding:10px 0 14px;">
			<h3><svg xmlns="http://www.w3.org/2000/svg" style="vertical-align: middle;" width="22" height="22" viewBox="0 0 24 24"><path d="M0 0h24v24H0z" fill="none"/><g fill="none"><path d="m12.593 23.258l-.011.002l-.071.035l-.02.004l-.014-.004l-.071-.035q-.016-.005-.024.005l-.004.01l-.017.428l.005.02l.01.013l.104.074l.015.004l.012-.004l.104-.074l.012-.016l.004-.017l-.017-.427q-.004-.016-.017-.018m.265-.113l-.013.002l-.185.093l-.01.01l-.003.011l.018.43l.005.012l.008.007l.201.093q.019.005.029-.008l.004-.014l-.034-.614q-.005-.018-.02-.022m-.715.002a.02.02 0 0 0-.027.006l-.006.014l-.034.614q.001.018.017.024l.015-.002l.201-.093l.01-.008l.004-.011l.017-.43l-.003-.012l-.01-.01z"/><path fill="#066" d="M9.5 2a2.5 2.5 0 0 1 2.495 2.336L12 4.5v4.605l5.442.605a4 4 0 0 1 3.553 3.772l.005.203V14a8 8 0 0 1-7.75 7.996L13 22h-.674a8 8 0 0 1-7.024-4.171l-.131-.251l-2.842-5.684c-.36-.72-.093-1.683.747-2.028c1.043-.427 2.034-.507 3.055.012q.333.17.654.414l.215.17V4.5A2.5 2.5 0 0 1 9.5 2M4 6a1 1 0 0 1 0 2H3a1 1 0 0 1 0-2zm12-1a1 1 0 0 1 .117 1.993L16 7h-1a1 1 0 0 1-.117-1.993L15 5zM4.707 1.293l1 1a1 1 0 0 1-1.414 1.414l-1-1a1 1 0 0 1 1.414-1.414m11 0a1 1 0 0 1 0 1.414l-1 1a1 1 0 1 1-1.414-1.414l1-1a1 1 0 0 1 1.414 0"/></g></svg> <?php echo GSCC_esc(i18n_r(GSCC_SLUG . '/lang_Page_Title')); ?></h3>
			<hr class="style-one">
		</header>

		<?php if ($msg === 'saved'): ?>
			<p class="gscc-flash gscc-flash-success"><?php echo GSCC_esc(i18n_r(GSCC_SLUG . '/lang_Settings_Saved')); ?></p>
		<?php elseif ($msg === 'reset'): ?>
			<p class="gscc-flash gscc-flash-success"><?php echo GSCC_esc(i18n_r(GSCC_SLUG . '/lang_Reset_Done')); ?></p>
		<?php elseif ($msg === 'salt_regenerated'): ?>
			<p class="gscc-flash gscc-flash-success"><?php echo GSCC_esc(i18n_r(GSCC_SLUG . '/lang_Salt_Regenerated')); ?></p>
		<?php endif; ?>

		<div class="gscc-tabs">
			<a href="load.php?id=<?php echo GSCC_SLUG; ?>&tab=links" class="<?php echo $tab === 'links' ? 'active' : ''; ?>"><svg xmlns="http://www.w3.org/2000/svg" style="vertical-align: middle;" width="1.2em" height="1.2em" viewBox="0 0 16 16"><path d="M0 0h16v16H0z" fill="none"/><g fill="currentColor"><path d="M6.939 5.01c.57.044 1.122.216 1.619.503c.496.286.924.678 1.257 1.148l-1.63 1.157a2 2 0 0 0-.625-.573a1.8 1.8 0 0 0-1.564-.12c-.255.101-.49.26-.69.469l-1.75 1.848c-.355.391-.56.924-.555 1.486c.005.564.22 1.094.584 1.478c.362.383.841.59 1.33.594a1.85 1.85 0 0 0 1.333-.562l.308-.325a1 1 0 0 1 1.452 1.375l-.315.332l-.012.013A3.85 3.85 0 0 1 4.896 15a3.86 3.86 0 0 1-2.763-1.218A4.18 4.18 0 0 1 1 10.943a4.18 4.18 0 0 1 1.085-2.857l.012-.013l1.758-1.855a3.9 3.9 0 0 1 1.408-.953a3.8 3.8 0 0 1 1.676-.254"/><path d="M11.105 1a3.86 3.86 0 0 1 2.762 1.218A4.18 4.18 0 0 1 15 5.057a4.18 4.18 0 0 1-1.085 2.858l-.012.013l-1.758 1.854a3.9 3.9 0 0 1-1.408.953a3.8 3.8 0 0 1-3.295-.247a4 4 0 0 1-1.257-1.15l1.63-1.156c.17.24.386.434.626.573a1.79 1.79 0 0 0 1.563.12c.255-.1.49-.26.69-.469l1.751-1.847c.355-.391.56-.924.555-1.486a2.18 2.18 0 0 0-.584-1.48A1.86 1.86 0 0 0 11.086 3a1.85 1.85 0 0 0-1.334.564l-.313.328a1 1 0 0 1-1.447-1.38l.319-.334l.01-.01A3.85 3.85 0 0 1 11.104 1"/></g></svg> <?php echo GSCC_esc(i18n_r(GSCC_SLUG . '/lang_Tab_Links')); ?></a>
			<a href="load.php?id=<?php echo GSCC_SLUG; ?>&tab=settings" class="<?php echo $tab === 'settings' ? 'active' : ''; ?>"><svg xmlns="http://www.w3.org/2000/svg" style="vertical-align: middle;" width="1.2em" height="1.2em" viewBox="0 0 24 24"><path d="M0 0h24v24H0z" fill="none"/><path fill="currentColor" d="m21.16 7.86-1-1.73a1.997 1.997 0 0 0-2.73-.73l-.53.31c-.58-.46-1.22-.83-1.9-1.11V4c0-1.1-.9-2-2-2h-2c-1.1 0-2 .9-2 2v.6c-.67.28-1.31.66-1.9 1.11l-.53-.31c-.96-.55-2.18-.22-2.73.73l-1 1.73c-.55.96-.22 2.18.73 2.73l.5.29c-.05.37-.08.74-.08 1.11s.03.74.08 1.11l-.5.29c-.96.55-1.28 1.78-.73 2.73l1 1.73c.55.95 1.78 1.28 2.73.73l.53-.31c.58.46 1.22.83 1.9 1.11v.6c0 1.1.9 2 2 2h2c1.1 0 2-.9 2-2v-.6a8.7 8.7 0 0 0 1.9-1.11l.53.31c.96.55 2.18.22 2.73-.73l1-1.73c.55-.96.22-2.18-.73-2.73l-.5-.29c.05-.37.08-.74.08-1.11s-.03-.74-.08-1.11l.5-.29c.96-.55 1.28-1.78.73-2.73M12 16c-2.21 0-4-1.79-4-4s1.79-4 4-4 4 1.79 4 4-1.79 4-4 4"/></svg> <?php echo GSCC_esc(i18n_r(GSCC_SLUG . '/lang_Tab_Settings')); ?></a>
			<a href="load.php?id=<?php echo GSCC_SLUG; ?>&tab=usage" class="<?php echo $tab === 'usage' ? 'active' : ''; ?>"><svg xmlns="http://www.w3.org/2000/svg" style="vertical-align: middle;" width="1.2em" height="1.2em" viewBox="0 0 24 24"><path d="M0 0h24v24H0z" fill="none"/><path fill="currentColor" d="M12.838 17.638q.362-.363.362-.888t-.362-.888-.888-.362-.887.363-.363.887.363.888.887.362.888-.363M12 22q-2.075 0-3.9-.788t-3.175-2.137T2.788 15.9 2 12t.788-3.9 2.137-3.175T8.1 2.788 12 2t3.9.788 3.175 2.137T21.213 8.1 22 12t-.788 3.9-2.137 3.175-3.175 2.138T12 22m.1-14.3q.625 0 1.088.4t.462 1q0 .55-.337.975t-.763.8q-.575.5-1.012 1.1t-.438 1.35q0 .35.263.588t.612.237q.375 0 .638-.25t.337-.625q.1-.525.45-.937t.75-.788q.575-.55.988-1.2t.412-1.45q0-1.275-1.037-2.087T12.1 6q-.95 0-1.812.4T8.975 7.625q-.175.3-.112.638t.337.512q.35.2.725.125t.625-.425q.275-.375.688-.575t.862-.2"/></svg> <?php echo GSCC_esc(i18n_r(GSCC_SLUG . '/lang_Tab_Usage')); ?></a>
		</div>

		<div class="gscc-tab-content">
		<?php if ($tab === 'links'): ?>

			<?php
			$stmt = $db->query("
				SELECT object_id, COUNT(*) as total, MAX(created_at) as last_click
				FROM clicks
				GROUP BY object_id
				ORDER BY last_click DESC
			");
			$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
			?>

			<?php if (empty($rows)): ?>
				<p><svg xmlns="http://www.w3.org/2000/svg" width="1.3em" height="1.3em" viewBox="0 0 24 24"><path d="M0 0h24v24H0z" fill="none"/><g fill="none" stroke="currentColor" stroke-linecap="round"><circle cx="12" cy="12" r="10" stroke-width="2"/><path stroke-width="2" d="M7.881 16.244c.493-.427 1.142-.735 1.842-.937A8.3 8.3 0 0 1 12 15c.786 0 1.57.103 2.277.307c.7.202 1.35.51 1.842.937"/><circle cx="9" cy="10" r="1.25" fill="currentColor" stroke-width=".5"/><circle cx="15" cy="10" r="1.25" fill="currentColor" stroke-width=".5"/></g></svg> <?php echo GSCC_esc(i18n_r(GSCC_SLUG . '/lang_No_Clicks')); ?></p>
			<?php else: ?>
			<table class="gscc-table">
				<thead>
					<tr>
						<th class="gscc-sortable" data-sort-index="0" data-sort-type="text">
							<?php echo GSCC_esc(i18n_r(GSCC_SLUG . '/lang_Col_ObjectId')); ?>
							<span class="gscc-sort-indicator"></span>
						</th>
						<th class="gscc-sortable" data-sort-index="1" data-sort-type="number">
							<?php echo GSCC_esc(i18n_r(GSCC_SLUG . '/lang_Col_TotalClicks')); ?>
							<span class="gscc-sort-indicator"></span>
						</th>
						<th class="gscc-sortable" data-sort-index="2" data-sort-type="number">
							<?php echo GSCC_esc(i18n_r(GSCC_SLUG . '/lang_Col_LastClick')); ?>
							<span class="gscc-sort-indicator"></span>
						</th>
						<th></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ($rows as $row): ?>
					<tr>
						<td data-sort-value="<?php echo GSCC_esc($row['object_id']); ?>">
							<?php echo GSCC_esc($row['object_id']); ?>
						</td>

						<td data-sort-value="<?php echo (int)$row['total']; ?>">
							<?php echo (int)$row['total']; ?>
						</td>

						<td data-sort-value="<?php echo (int)$row['last_click']; ?>">
							<?php echo GSCC_esc(date('Y-m-d H:i', (int)$row['last_click'])); ?>
						</td>

						<td>
							<form method="post" action="load.php?id=<?php echo GSCC_SLUG; ?>&tab=links" onsubmit="return confirm('<?php echo esc_js_string(i18n_r(GSCC_SLUG . '/lang_Reset_Confirm')); ?>');">
								<input type="hidden" name="gscc_nonce" value="<?php echo GSCC_esc($csrfToken); ?>">
								<input type="hidden" name="object_id" value="<?php echo GSCC_esc($row['object_id']); ?>">
								<button type="submit" name="gscc_reset_object" class="gscc-btn-reset"><?php echo GSCC_esc(i18n_r(GSCC_SLUG . '/lang_Reset')); ?></button>
							</form>
						</td>
					</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
			<?php endif; ?>
			
			<script>
			(function () {
				'use strict';

				var table = document.querySelector('.gscc-table');
				if (!table) return;

				var headers = table.querySelectorAll('th.gscc-sortable');

				headers.forEach(function (header) {
					header.style.cursor = 'pointer';

					header.addEventListener('click', function () {
						var index = parseInt(header.getAttribute('data-sort-index'), 10);
						var type = header.getAttribute('data-sort-type');
						var tbody = table.querySelector('tbody');
						var rows = Array.prototype.slice.call(tbody.querySelectorAll('tr'));

						// Toggle direction. First click = ascending.
						var currentDirection = header.getAttribute('data-sort-direction');
						var direction = currentDirection === 'asc' ? 'desc' : 'asc';

						// Reset sorting state on the other headers.
						headers.forEach(function (other) {
							other.removeAttribute('data-sort-direction');

							var indicator = other.querySelector('.gscc-sort-indicator');
							if (indicator) indicator.textContent = '';
						});

						header.setAttribute('data-sort-direction', direction);

						var indicator = header.querySelector('.gscc-sort-indicator');
						if (indicator) {
							indicator.textContent = direction === 'asc' ? ' ▲' : ' ▼';
						}

						rows.sort(function (a, b) {
							var cellA = a.children[index];
							var cellB = b.children[index];

							var valueA = cellA.getAttribute('data-sort-value') || '';
							var valueB = cellB.getAttribute('data-sort-value') || '';

							var comparison;

							if (type === 'number') {
								comparison = Number(valueA) - Number(valueB);
							} else {
								comparison = valueA.localeCompare(valueB, undefined, {
									numeric: true,
									sensitivity: 'base'
								});
							}

							return direction === 'asc' ? comparison : -comparison;
						});

						rows.forEach(function (row) {
							tbody.appendChild(row);
						});
					});
				});
			})();
			</script>

		<?php elseif ($tab === 'settings'): ?>

			<form method="post" action="load.php?id=<?php echo GSCC_SLUG; ?>&tab=settings" class="gscc-settings-form">
				<input type="hidden" name="gscc_nonce" value="<?php echo GSCC_esc($csrfToken); ?>">

				<label>
					<svg xmlns="http://www.w3.org/2000/svg" style="vertical-align: middle;" width="1.2em" height="1.2em" viewBox="0 0 24 24"><path d="M0 0h24v24H0z" fill="none"></path><path fill="#006666" d="M12 20a8 8 0 0 0 8-8 8 8 0 0 0-8-8 8 8 0 0 0-8 8 8 8 0 0 0 8 8m0-18a10 10 0 0 1 10 10 10 10 0 0 1-10 10C6.47 22 2 17.5 2 12A10 10 0 0 1 12 2m.5 5v5.25l4.5 2.67-.75 1.23L11 13V7z"></path></svg> <?php echo GSCC_esc(i18n_r(GSCC_SLUG . '/lang_Dedupe_Label')); ?>
					<input type="number" name="dedupe_minutes" min="0" value="<?php echo GSCC_esc($settings['dedupe_minutes']); ?>">
				</label>
				<p class="gscc-hint"><?php echo GSCC_esc(i18n_r(GSCC_SLUG . '/lang_Dedupe_Hint')); ?></p>

				<button type="submit" name="gscc_save_settings" class="gscc-btn-primary"><?php echo GSCC_esc(i18n_r(GSCC_SLUG . '/lang_Save_Settings')); ?></button>
			</form>

			<br><hr class="style-one"><br>

			<h2><?php echo GSCC_esc(i18n_r(GSCC_SLUG . '/lang_Salt_Head')); ?></h2>
			<p class="gscc-hint"><?php echo GSCC_esc(i18n_r(GSCC_SLUG . '/lang_Salt_Hint')); ?></p>
			<?php if (!empty($settings['ip_salt_updated_at'])): ?>
				<p class="gscc-hint"><?php echo GSCC_esc(sprintf(i18n_r(GSCC_SLUG . '/lang_Salt_Last_Updated'), date('Y-m-d H:i', (int)$settings['ip_salt_updated_at']))); ?></p>
			<?php endif; ?>
			<form method="post" action="load.php?id=<?php echo GSCC_SLUG; ?>&tab=settings" onsubmit="return confirm('<?php echo esc_js_string(i18n_r(GSCC_SLUG . '/lang_Salt_Regenerate_Confirm')); ?>');">
				<input type="hidden" name="gscc_nonce" value="<?php echo GSCC_esc($csrfToken); ?>">
				<button type="submit" name="gscc_regenerate_salt" class="gscc-btn-reset"><?php echo GSCC_esc(i18n_r(GSCC_SLUG . '/lang_Salt_Regenerate')); ?></button>
			</form>

		<?php elseif ($tab === 'usage'): ?>

			<h2><?php echo GSCC_esc(i18n_r(GSCC_SLUG . '/lang_Usage_Shortcode_Head')); ?></h2>
			<p><?php echo GSCC_esc(i18n_r(GSCC_SLUG . '/lang_Usage_Shortcode_Body')); ?></p>
			<pre>{gs-click id="ebook-pdf" url="/files/ebook.pdf" label="Download PDF"}</pre>
			<p><?php echo GSCC_esc(i18n_r(GSCC_SLUG . '/lang_Usage_ShowCount_Body')); ?></p>
			<pre>{gs-click id="ebook-pdf" url="/files/ebook.pdf" label="Download PDF" show_count="1"}</pre>
			<p><?php echo GSCC_esc(i18n_r(GSCC_SLUG . '/lang_Usage_CountFormat_Body')); ?></p>
			<pre>{gs-click id="ebook-pdf" url="/files/ebook.pdf" label="Download PDF" show_count="1" count_format="Downloads: %d"}</pre>
			
			<br><hr class="style-one"><br>

			<h2><?php echo GSCC_esc(i18n_r(GSCC_SLUG . '/lang_Usage_Template_Head')); ?></h2>
			<p><?php echo GSCC_esc(i18n_r(GSCC_SLUG . '/lang_Usage_Template_Body')); ?></p>
			<pre>&lt;?php gs_click_link('ebook-pdf', '/files/ebook.pdf', 'Download PDF'); ?&gt;</pre>
			<pre>&lt;?php gs_click_link('ebook-pdf', '/files/ebook.pdf', 'Download PDF', ['show_count' => true, 'count_format' => 'Downloads: %d']); ?&gt;</pre>
			
			<br><hr class="style-one"><br>

			<h2><?php echo GSCC_esc(i18n_r(GSCC_SLUG . '/lang_Usage_Attrs_Head')); ?></h2>
			<table class="gscc-table">
				<thead><tr>
					<th><?php echo GSCC_esc(i18n_r(GSCC_SLUG . '/lang_Usage_Attr')); ?></th>
					<th><?php echo GSCC_esc(i18n_r(GSCC_SLUG . '/lang_Usage_Values')); ?></th>
					<th><?php echo GSCC_esc(i18n_r(GSCC_SLUG . '/lang_Usage_Default')); ?></th>
				</tr></thead>
				<tbody>
					<tr><td>id</td><td>any unique string (<?php echo GSCC_esc(i18n_r(GSCC_SLUG . '/lang_Usage_Required')); ?>)</td><td>-</td></tr>
					<tr><td>url</td><td>any URL (<?php echo GSCC_esc(i18n_r(GSCC_SLUG . '/lang_Usage_Required')); ?>)</td><td>-</td></tr>
					<tr><td>label</td><td>any text</td><td>same as id</td></tr>
					<tr><td>show_count</td><td>0, 1</td><td>0</td></tr>
					<tr><td>count_format</td><td>any text with %d, e.g. "Downloads: %d"</td><td>(%d)</td></tr>
					<tr><td>target</td><td>e.g. _blank</td><td>-</td></tr>
				</tbody>
			</table>
			
			<br><hr class="style-one"><br>

			<h2><?php echo GSCC_esc(i18n_r(GSCC_SLUG . '/lang_Usage_Direct_Head')); ?></h2>
			<p><?php echo GSCC_esc(i18n_r(GSCC_SLUG . '/lang_Usage_Direct_Intro')); ?></p>
			<pre>&lt;a href="/files/ebook.pdf" data-gsc-id="ebook-pdf"&gt;Download PDF&lt;/a&gt;</pre>
			<p><?php echo GSCC_esc(i18n_r(GSCC_SLUG . '/lang_Usage_Direct_Note')); ?></p>
			<p><?php echo GSCC_esc(i18n_r(GSCC_SLUG . '/lang_Usage_Count_Template_Body')); ?></p>
			<pre>Downloads: &lt;?php echo GSCC_get_count('ebook-pdf'); ?&gt;</pre>
			
			<br><hr class="style-one"><br>

			<h2><?php echo GSCC_esc(i18n_r(GSCC_SLUG . '/lang_Usage_Count_Head')); ?></h2>
			<p><?php echo GSCC_esc(i18n_r(GSCC_SLUG . '/lang_Usage_Count_Intro')); ?></p>
			<p><?php echo GSCC_esc(i18n_r(GSCC_SLUG . '/lang_Usage_Count_Shortcode_Body')); ?></p>
			<pre>{gs-click-count id="ebook-pdf"}</pre>
			<p><?php echo GSCC_esc(i18n_r(GSCC_SLUG . '/lang_Usage_Count_Format_Body')); ?></p>
			<pre>{gs-click-count id="ebook-pdf" format="Downloads: %d"}</pre>
			
			<br><hr class="style-one"><br>

			<h2><?php echo GSCC_esc(i18n_r(GSCC_SLUG . '/lang_Usage_Top_Head')); ?></h2>
			<p><?php echo GSCC_esc(i18n_r(GSCC_SLUG . '/lang_Usage_Top_Intro')); ?></p>
			<pre>{gs-click-top limit="5"}</pre>
			<pre>&lt;?php gs_click_top_list(5); ?&gt;</pre>
			
			<br><hr class="style-one"><br>

			<h2><?php echo GSCC_esc(i18n_r(GSCC_SLUG . '/lang_Usage_Raw_Head')); ?></h2>
			<p><?php echo GSCC_esc(i18n_r(GSCC_SLUG . '/lang_Usage_Raw_Intro')); ?></p>
			<p><?php echo GSCC_esc(i18n_r(GSCC_SLUG . '/lang_Usage_Raw_Count_Body')); ?></p>
			<pre>&lt;?php foreach ($downloads as $d): ?&gt;
	&lt;div class="card"&gt;
		&lt;h5&gt;&lt;?php echo GSCC_esc($d['title']); ?&gt;&lt;/h5&gt;
		&lt;a href="&lt;?php echo GSCC_esc($d['url']); ?&gt;" data-gsc-id="&lt;?php echo GSCC_esc($d['id']); ?&gt;"&gt;Download&lt;/a&gt;
		&lt;small&gt;Downloads: &lt;?php echo GSCC_get_count($d['id']); ?&gt;&lt;/small&gt;
	&lt;/div&gt;
&lt;?php endforeach; ?&gt;</pre>
			<p><?php echo GSCC_esc(i18n_r(GSCC_SLUG . '/lang_Usage_Raw_Top_Body')); ?></p>
			<pre>&lt;?php foreach (GSCC_get_top(5) as $row): ?&gt;
	&lt;li&gt;
		&lt;?php if ($row['url']): ?&gt;
			&lt;a href="&lt;?php echo GSCC_esc($row['url']); ?&gt;"&gt;&lt;?php echo GSCC_esc($row['label']); ?&gt;&lt;/a&gt;
		&lt;?php else: ?&gt;
			&lt;?php echo GSCC_esc($row['object_id']); ?&gt;
		&lt;?php endif; ?&gt;
		- &lt;?php echo (int)$row['total']; ?&gt; downloads
	&lt;/li&gt;
&lt;?php endforeach; ?&gt;</pre>
			<p><?php echo GSCC_esc(i18n_r(GSCC_SLUG . '/lang_Usage_Raw_Return_Note')); ?></p>
			<p><?php echo GSCC_esc(i18n_r(GSCC_SLUG . '/lang_Usage_Raw_Metadata_Note')); ?></p>
			
			<br><hr class="style-one"><br>

			<h2><?php echo GSCC_esc(i18n_r(GSCC_SLUG . '/lang_Usage_JS_Head')); ?></h2>
			<p><?php echo GSCC_esc(i18n_r(GSCC_SLUG . '/lang_Usage_JS_Intro')); ?></p>
			<pre>const cardHTML = `&lt;a href="${url}" class="btn btn-primary" data-gsc-id="${id.toLowerCase()}"&gt;Download&lt;/a&gt;`;
// ...insert cardHTML into the page...
GSClicks.init();</pre>
			<p><?php echo GSCC_esc(i18n_r(GSCC_SLUG . '/lang_Usage_JS_Note')); ?></p>
			
			<br><hr class="style-one"><br>

			<h2><?php echo GSCC_esc(i18n_r(GSCC_SLUG . '/lang_Usage_Attach_Head')); ?></h2>
			<p><?php echo GSCC_esc(i18n_r(GSCC_SLUG . '/lang_Usage_Attach_Intro')); ?></p>
			<pre>document.addEventListener('DOMContentLoaded', function () {
	var ids = {
		'7': 'plugin-image-editor',
		'8': 'plugin-page-gallery',
		'9': 'module-custom-links'
	};

	document.querySelectorAll('.item').forEach(function (item) {
		var link = item.querySelector('.item-link');
		var id = ids[item.dataset.item];
		if (link &amp;&amp; id) {
			link.setAttribute('data-gsc-id', id);
		}
	});

	// gs_Clicks.js already ran its own init() before the attributes existed,
	// so scan again to bind the links that just received one.
	GSClicks.init();
});</pre>
			<p><?php echo GSCC_esc(i18n_r(GSCC_SLUG . '/lang_Usage_Attach_Note')); ?></p>
			
			<br><hr class="style-one"><br>

			<h2><?php echo GSCC_esc(i18n_r(GSCC_SLUG . '/lang_Usage_Cards_Head')); ?></h2>
			<p><?php echo GSCC_esc(i18n_r(GSCC_SLUG . '/lang_Usage_Cards_Intro')); ?></p>
			<pre>const cardHTML = `
	&lt;div class="card"&gt;
		&lt;h5&gt;${name}&lt;/h5&gt;
		&lt;a href="${url}" class="btn btn-primary" data-gsc-id="${id}"&gt;Download&lt;/a&gt;
		&lt;span class="download-count" data-gsc-count-for="${id}"&gt;Downloads: …&lt;/span&gt;
	&lt;/div&gt;`;
// ...insert all cards into the page, then:

GSClicks.init();
GSClicks.getCounts(items.map(i =&gt; i.id)).then(function (counts) {
	document.querySelectorAll('[data-gsc-count-for]').forEach(function (el) {
		var id = el.dataset.gscCountFor;
		el.textContent = 'Downloads: ' + (counts[id] || 0);
	});
});</pre>
			<p><?php echo GSCC_esc(i18n_r(GSCC_SLUG . '/lang_Usage_Cards_Note')); ?></p>

			<script>
			(function () {
				document.querySelectorAll('.gscc-tab-content pre').forEach(function (el) {
					el.title = <?php echo json_encode(i18n_r(GSCC_SLUG . '/lang_Usage_Click_To_Select')); ?>;
					el.addEventListener('click', function () {
						var range = document.createRange();
						range.selectNodeContents(el);
						var sel = window.getSelection();
						sel.removeAllRanges();
						sel.addRange(range);
					});
				});
			})();
			</script>

		<?php endif; ?>
		</div>
	</div>
	<footer class="donate">
		<p>Support my plugin development: <a href="https://ko-fi.com/ericmontgomery" target="_blank" style="text-decoration:none;"><svg xmlns="http://www.w3.org/2000/svg" width="1.5em" height="1.5em" viewBox="0 0 36 36"><path d="M0 0h36v36H0z" fill="none"/><ellipse cx="18" cy="30.54" fill="#3b88c3" rx="18" ry="5.36"/><path fill="#88c9f9" d="M33.812 28.538c0 1.616-2.5 2.587-14.482 2.587c-10.925 0-13.612-.971-13.612-2.587s5.683-2.926 13.612-2.926s14.482 1.31 14.482 2.926"/><path fill="#f4900c" d="M7 28.25c0-1 1-5 11-5c12 0 15 4 15 5s0 2-14 2c-12 0-12-1-12-2"/><circle cx="7" cy="6.25" r="5" fill="#ffcc4d"/><circle cx="7" cy="6.25" r="4" fill="#ffac33"/><path fill="#c1694f" d="M26.949 14.467a21 21 0 0 0-.524-3.459a22 22 0 0 0-1.001-3.158c-.377-.929-.674-1.46-.674-1.46l-2.583.333s.298.622.621 1.841c.131.495.265 1.09.386 1.784a26 26 0 0 1 .343 2.948q.036.555.053 1.158c.004.146.011.287.013.437c.007.469-.026.946-.084 1.422q-.081.644-.223 1.279a19 19 0 0 1-.479 1.77c-.149.46-.308.901-.468 1.316a35 35 0 0 1-.707 1.687c-.358.798-.622 1.33-.622 1.441c0 .351.25 1.007 2 1.444c2.736.684 3-.444 3-.444s.174-.528.376-1.567c.1-.513.206-1.147.303-1.915q.088-.689.158-1.513a44 44 0 0 0 .157-3.478c.002-.176.006-.346.006-.527c0-.459-.021-.903-.051-1.339"/><path fill="#d99e82" d="M24.324 21.362c-1.003-.175-1.643-.467-1.994-.686a35 35 0 0 1-.707 1.687c.655.356 1.487.64 2.389.796a9 9 0 0 0 1.523.136c.296 0 .574-.023.841-.057c.1-.513.206-1.147.303-1.915c-.318.113-1.107.257-2.355.039m.758-3.342c-.782-.077-1.383-.249-1.805-.43a19 19 0 0 1-.479 1.77a8.4 8.4 0 0 0 2.106.476q.462.045.908.045c.359 0 .7-.028 1.026-.071q.074-.857.118-1.863c-.45.098-1.08.152-1.874.073m.221-1.524c.588 0 1.165-.059 1.692-.163c.001-.176.005-.346.005-.527c0-.458-.021-.902-.051-1.339c-.378.099-.919.194-1.682.205c-.775-.003-1.32-.111-1.698-.219c.004.146.011.287.013.437c.007.469-.026.946-.084 1.422a9 9 0 0 0 1.76.184zm-.178-3.273a8.7 8.7 0 0 0 1.648-.418a22 22 0 0 0-.347-1.797a6.4 6.4 0 0 1-1.56.409a6.5 6.5 0 0 1-1.522.055q.109.838.173 1.823c.109.004.207.021.319.021c.42 0 .857-.031 1.289-.093m.909-3.658a22 22 0 0 0-.61-1.715a6.7 6.7 0 0 1-1.242.471a6.6 6.6 0 0 1-1.395.243c.131.495.265 1.09.386 1.784a9 9 0 0 0 1.497-.269a9 9 0 0 0 1.364-.514"/><path fill="#3e721d" d="M34.549 2.943c-.032-.042-3.202-4.283-7.313-2.423c-1.847.835-3.038 2.2-3.469 3.963c-.804-1.125-2.026-1.839-3.644-2.127c-4.421-.788-7.092 4.123-7.118 4.172a.174.174 0 0 0 .256.224c.02-.015 2.037-1.427 5.396-.828a97 97 0 0 1 5.864 1.217a.18.18 0 0 0 .172-.051c.022-.024 2.303-2.475 4.4-3.423c3.104-1.404 5.221-.472 5.24-.462a.176.176 0 0 0 .216-.262"/><path fill="#5c913b" d="M31.129 5.401c-3.134-1.655-5.57-.831-7.083.174c-1.813-.351-5.201-.357-8.072 3.324c-3.525 4.518-.433 10.152-.402 10.209c.031.056.09.089.153.089l.021-.001a.18.18 0 0 0 .147-.128c.011-.039 1.097-3.967 3.843-7.27c1.501-1.805 3.293-3.474 4.554-4.573c1.27.211 3.136.678 4.969 1.702c3.573 1.998 5.212 5.379 5.228 5.413c.032.066.101.112.177.099a.17.17 0 0 0 .151-.134c.014-.063 1.392-6.222-3.686-8.904"/></svg> RisingIsland</a></p>
	</footer>
	<?php
}
