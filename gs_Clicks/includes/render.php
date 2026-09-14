<?php
/**
 * GS Click Counter - Rendering
 *
 * Single source of truth used by both the {gs-click} shortcode and the
 * gs_click_link() template tag. Both just produce a normal <a> tag with
 * a data-gsc-id attribute - the actual tracking is handled entirely by
 * the front-end JS auto-scanning for that attribute, not by anything
 * PHP does at render time. That's also why an existing link/button
 * anywhere (theme files, page content typed as raw HTML, JS-rendered
 * content) can be tracked just by adding the same attribute directly,
 * with no shortcode or template tag involved at all.
 */

if (!defined('IN_GS')) die('Direct access not allowed.');

function GSCC_render_link($object_id, $url, $label = null, $args = array()) {
	if (empty($object_id) || empty($url)) return '';

	$label = ($label !== null && $label !== '') ? $label : $object_id;
	$showCount = !empty($args['show_count']);
	// e.g. 'Downloads: %d' - defaults to the original '(%d)' parenthetical
	$countFormat = isset($args['count_format']) && $args['count_format'] !== '' ? $args['count_format'] : '(%d)';

	GSCC_remember_link($object_id, $url, $label);

	$html = '<a href="' . GSCC_esc($url) . '" class="gsc-link" data-gsc-id="' . GSCC_esc($object_id) . '"';
	if (!empty($args['target'])) {
		$html .= ' target="' . GSCC_esc($args['target']) . '"';
	}
	$html .= '>' . GSCC_esc($label) . '</a>';

	if ($showCount) {
		$count = GSCC_get_count($object_id);
		$countText = sprintf($countFormat, $count);
		$html .= ' <span class="gsc-count" data-gsc-count-for="' . GSCC_esc($object_id) . '">' . GSCC_esc($countText) . '</span>';
	}

	return $html;
}

/**
 * Template function for direct use in theme files:
 *   <?php gs_click_link('ebook-pdf', '/files/ebook.pdf', 'Download PDF'); ?>
 *   <?php gs_click_link('ebook-pdf', '/files/ebook.pdf', 'Download PDF', ['show_count' => true, 'count_format' => 'Downloads: %d']); ?>
 */
function gs_click_link($object_id, $url, $label = null, $args = array()) {
	echo GSCC_render_link($object_id, $url, $label, $args);
}

/**
 * Renders just the number (no link, no wrapping HTML) - the raw
 * equivalent of GSCC_get_count(), formatted the same way show_count
 * formats it on GSCC_render_link(). Backs the {gs-click-count}
 * shortcode; in a theme file, GSCC_get_count() alone already does the
 * job with no render function needed - see the Usage tab.
 */
function GSCC_render_count($object_id, $format = '%d') {
	if (empty($object_id)) return '';
	$format = ($format !== null && $format !== '') ? $format : '%d';
	return GSCC_esc(sprintf($format, GSCC_get_count($object_id)));
}

/**
 * Remembers the URL/label for an ID so a "popular downloads" list can
 * later produce a real clickable link rather than just a bare ID.
 * Called automatically by GSCC_render_link() - both the shortcode and
 * template tag go through that function, so this needs no separate
 * step from the site owner.
 */
function GSCC_remember_link($object_id, $url, $label) {
	$db = GSCC_get_db();
	$stmt = $db->prepare("INSERT INTO links_meta (object_id, url, label, updated_at) VALUES (?, ?, ?, ?)
		ON CONFLICT(object_id) DO UPDATE SET url = excluded.url, label = excluded.label, updated_at = excluded.updated_at");
	$stmt->execute(array($object_id, $url, $label, time()));
}

/**
 * Top N most-clicked links, joined with whatever URL/label metadata is
 * on record. IDs tracked only via a bare data-gsc-id attribute (never
 * rendered through the shortcode/template tag) won't have metadata, so
 * they're included with a null url/label - the rendering function below
 * falls back to showing plain text for those rather than a dead link.
 */
function GSCC_get_top($limit = 5) {
	$db = GSCC_get_db();
	$stmt = $db->prepare("
		SELECT c.object_id, COUNT(*) as total, m.url, m.label
		FROM clicks c
		LEFT JOIN links_meta m ON m.object_id = c.object_id
		GROUP BY c.object_id
		ORDER BY total DESC
		LIMIT ?
	");
	$stmt->bindValue(1, (int)$limit, PDO::PARAM_INT);
	$stmt->execute();
	return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Renders a ranked "popular downloads" list.
 */
function GSCC_render_top_list($limit = 5, $args = array()) {
	$rows = GSCC_get_top($limit);
	if (empty($rows)) {
		return '<p class="gsc-top-empty">' . GSCC_esc(i18n_r(GSCC_SLUG . '/lang_Top_Empty')) . '</p>';
	}

	$showCount = !isset($args['show_count']) || $args['show_count']; // default on for this widget

	$html = '<ol class="gsc-top-list">';
	foreach ($rows as $row) {
		$count = (int)$row['total'];
		$html .= '<li class="gsc-top-item">';
		if (!empty($row['url'])) {
			$html .= '<a href="' . GSCC_esc($row['url']) . '" class="gsc-link" data-gsc-id="' . GSCC_esc($row['object_id']) . '">'
				. GSCC_esc($row['label']) . '</a>';
		} else {
			$html .= '<span class="gsc-top-label">' . GSCC_esc($row['object_id']) . '</span>';
		}
		if ($showCount) {
			$html .= ' <span class="gsc-count">(' . $count . ')</span>';
		}
		$html .= '</li>';
	}
	$html .= '</ol>';

	return $html;
}

/**
 * Template function for direct use in theme files:
 *   <?php gs_click_top_list(5); ?>
 *   <?php gs_click_top_list(10, ['show_count' => false]); ?>
 */
function gs_click_top_list($limit = 5, $args = array()) {
	echo GSCC_render_top_list($limit, $args);
}

/**
 * Shortcode handler for use in page/post content:
 *   {gs-click id="ebook-pdf" url="/files/ebook.pdf" label="Download PDF"}
 *   {gs-click id="ebook-pdf" url="/files/ebook.pdf" label="Download PDF" show_count="1"}
 *   {gs-click-count id="ebook-pdf"}
 *   {gs-click-top limit="5"}
 *
 * Hooked into GS's content output filter in gs_Clicks.php.
 */
function GSCC_shortcode_filter($content) {
	if (strpos($content, 'gs-click-top') !== false) {
		$content = preg_replace_callback(
			'/\{gs-click-top(\s+[^}]*)?\}/i',
			function ($matches) {
				$attrs = isset($matches[1]) ? GSCC_parse_attrs($matches[1]) : array();
				$limit = isset($attrs['limit']) ? (int)$attrs['limit'] : 5;
				$args = array('show_count' => !isset($attrs['show_count']) || $attrs['show_count'] !== '0');
				return GSCC_render_top_list($limit > 0 ? $limit : 5, $args);
			},
			$content
		);
	}

	if (strpos($content, 'gs-click-count') !== false) {
		$content = preg_replace_callback(
			'/\{gs-click-count\s+([^}]*)\}/i',
			function ($matches) {
				$attrs = GSCC_parse_attrs($matches[1]);
				if (empty($attrs['id'])) return '';
				$format = isset($attrs['format']) ? $attrs['format'] : '%d';
				return GSCC_render_count($attrs['id'], $format);
			},
			$content
		);
	}

	if (strpos($content, 'gs-click') !== false) {
		$content = preg_replace_callback(
			'/\{gs-click\s+([^}]*)\}/i',
			function ($matches) {
				$attrs = GSCC_parse_attrs($matches[1]);
				if (empty($attrs['id']) || empty($attrs['url'])) return '';

				$label = isset($attrs['label']) ? $attrs['label'] : null;
				$args = array(
					'show_count'   => !empty($attrs['show_count']),
					'target'       => isset($attrs['target']) ? $attrs['target'] : '',
					'count_format' => isset($attrs['count_format']) ? $attrs['count_format'] : '',
				);
				return GSCC_render_link($attrs['id'], $attrs['url'], $label, $args);
			},
			$content
		);
	}

	return $content;
}
