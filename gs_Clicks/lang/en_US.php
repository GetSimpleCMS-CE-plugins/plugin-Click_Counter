<?php

$i18n = [

// ── Basics ────────────────────────────────────────────────────────────────
	'lang_Menu_Title'            => 'Click Counter',
	'lang_Page_Title'            => 'Click Counter',
	'lang_Description'           => 'Track clicks on any link or button - shortcode, template tag, or a plain data attribute.',

// ── Admin tabs ────────────────────────────────────────────────────────────
	'lang_Tab_Links'             => 'All Links',
	'lang_Tab_Settings'          => 'Settings',
	'lang_Tab_Usage'             => 'Usage',

// ── All Links tab ─────────────────────────────────────────────────────────
	'lang_No_Clicks'             => "No clicks yet. Once a tracked link gets clicked, it'll show up here.",
	'lang_Col_ObjectId'          => 'Link/Button ID',
	'lang_Col_TotalClicks'       => 'Total Clicks',
	'lang_Col_LastClick'         => 'Last Click',
	'lang_Reset'                 => 'Reset',
	'lang_Reset_Confirm'         => 'Reset the click count for this link? This cannot be undone.',
	'lang_Reset_Done'            => 'Click count reset for that link.',
	'lang_Settings_Saved'        => 'Settings saved.',

// ── Settings tab ──────────────────────────────────────────────────────────
	'lang_Dedupe_Label'          => 'Anti-spam window (minutes)',
	'lang_Dedupe_Hint'           => "How long to ignore repeat clicks from the same visitor on the same link before counting another one. 0 counts every click.",
	'lang_Save_Settings'         => 'Save Settings',
	'lang_Salt_Head'             => 'Anti-spam salt',
	'lang_Salt_Hint'             => "Used to anonymize visitor IP addresses before storing them - generated automatically, no setup needed. Regenerating it resets the anti-spam window for any visits already in progress, but doesn't affect click counts.",
	'lang_Salt_Last_Updated'     => 'Last generated: %s',
	'lang_Salt_Regenerate'       => 'Regenerate',
	'lang_Salt_Regenerate_Confirm' => 'Regenerate the anti-spam salt? This briefly resets the anti-spam window for anyone currently browsing, but click counts are unaffected.',
	'lang_Salt_Regenerated'      => 'Anti-spam salt regenerated.',

// ── Usage tab ─────────────────────────────────────────────────────────────
	'lang_Usage_Shortcode_Head'  => 'Shortcode',
	'lang_Usage_Shortcode_Body'  => 'Use inside page or post content:',
	'lang_Usage_Template_Head'   => 'Template tag',
	'lang_Usage_Template_Body'   => 'Use directly in theme files:',
	'lang_Usage_ShowCount_Body'  => 'Add show_count to display the current total next to the link:',
	'lang_Usage_CountFormat_Body'=> 'Customize the count text with count_format (%d is replaced with the number):',
	'lang_Usage_Attrs_Head'      => 'Available attributes',
	'lang_Usage_Attr'            => 'Attribute',
	'lang_Usage_Values'          => 'Values',
	'lang_Usage_Default'         => 'Default',
	'lang_Usage_Required'        => 'required',

	'lang_Usage_Direct_Head'     => 'Tracking an existing link or button directly',
	'lang_Usage_Direct_Intro'    => "You don't need the shortcode or template tag at all - add data-gsc-id to any existing <a> or <button> already in your theme or page HTML, and it's tracked automatically:",
	'lang_Usage_Direct_Note'     => 'This is how you track links you already have full control over the markup for - buttons with custom classes, existing download links, anything.',

	'lang_Usage_Top_Head'        => 'Popular downloads list',
	'lang_Usage_Top_Intro'       => 'Shows a ranked list of the most-clicked links, with working hyperlinks - as long as each one was rendered at least once through the shortcode or template tag (that\'s what lets the plugin remember its URL and label). IDs tracked only via a bare data-gsc-id attribute show up by ID only, since the plugin never saw their URL.',
	'lang_Top_Empty'             => 'No clicks yet.',

	'lang_Usage_Cards_Head'      => 'Per-item counts in a card layout',
	'lang_Usage_Cards_Intro'     => "For a page of item cards (galleries, plugin listings, etc.) built in JS, add a placeholder next to each item's title or button, then fill in the real counts in one batch request once all cards exist:",
	'lang_Usage_Cards_Note'      => 'getCounts() takes any number of IDs in a single request, so this works the same whether the page has 5 cards or 500.',

	'lang_Usage_JS_Head'         => 'Dynamic / JS-rendered content',
	'lang_Usage_JS_Intro'        => "Same data-gsc-id attribute, just added inside JS-built markup. After inserting new elements into the page, call GSClicks.init() to wire up anything not already bound:",
	'lang_Usage_JS_Note'         => "init() is safe to call repeatedly - already-bound elements are skipped. Use GSClicks.getCounts(ids) for live counts, or GSClicks.getTop(limit) for a ranked popular-downloads list, in your own custom markup instead of show_count or the {gs-click-top} shortcode.",

	'lang_Usage_References_Head' => 'Reference',
	'lang_Usage_Click_To_Select' => 'Click to select',

];
