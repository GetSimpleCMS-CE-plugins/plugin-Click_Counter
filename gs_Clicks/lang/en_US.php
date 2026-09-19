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

	'lang_Usage_Count_Head'      => 'Just the count, no link',
	'lang_Usage_Count_Intro'     => "Already have a link (like the one above) and just want to show its count somewhere else on the page - a caption, a badge, a sentence - without another link next to it?",
	'lang_Usage_Count_Shortcode_Body' => 'In page or post content:',
	'lang_Usage_Count_Format_Body'    => 'Customize the number with format (%d is replaced with the number):',
	'lang_Usage_Count_Template_Body'  => "In theme files, GSCC_get_count(\$object_id) alone returns the plain number - just echo it inline wherever it's needed:",

	'lang_Usage_Top_Head'        => 'Popular downloads list',
	'lang_Usage_Top_Intro'       => 'Shows a ranked list of the most-clicked links, with working hyperlinks - as long as each one was rendered at least once through the shortcode or template tag (that\'s what lets the plugin remember its URL and label). IDs tracked only via a bare data-gsc-id attribute show up by ID only, since the plugin never saw their URL.',
	'lang_Top_Empty'             => 'No clicks yet.',

	'lang_Usage_Raw_Head'        => 'Multiple downloads in custom markup (PHP)',
	'lang_Usage_Raw_Intro'       => "For a whole page of items at once - a card grid, a custom-styled popular list - loop over the same data functions instead of calling them one at a time:",
	'lang_Usage_Raw_Count_Body'  => 'GSCC_get_count($object_id) in a loop over your own cards:',
	'lang_Usage_Raw_Top_Body'    => 'GSCC_get_top($limit) returns the same ranked data as the popular-downloads list, as a plain array, so you can lay it out however you like:',
	'lang_Usage_Raw_Return_Note' => "GSCC_render_link() and GSCC_render_top_list() return a string rather than printing it - that's why gs_click_link() and gs_click_top_list() exist, to save you wrapping every call in echo yourself.",
	'lang_Usage_Raw_Metadata_Note' => "Only IDs rendered at least once through the shortcode or template tag have a saved URL/label, so GSCC_get_top() returns null url/label for anything tracked solely via a bare data-gsc-id attribute or looked up only with GSCC_get_count() - handle that case the same way the popular-downloads list does above.",

	'lang_Usage_Cards_Head'      => 'Per-item counts in a card layout',
	'lang_Usage_Cards_Intro'     => "For a page of item cards (galleries, plugin listings, etc.) built in JS, add a placeholder next to each item's title or button, then fill in the real counts in one batch request once all cards exist:",
	'lang_Usage_Cards_Note'      => 'getCounts() takes any number of IDs in a single request, so this works the same whether the page has 5 cards or 500.',

	'lang_Usage_JS_Head'         => 'Dynamic / JS-rendered content',
	'lang_Usage_JS_Intro'        => "Same data-gsc-id attribute, just added inside JS-built markup. After inserting new elements into the page, call GSClicks.init() to wire up anything not already bound:",
	'lang_Usage_JS_Note'         => "init() is safe to call repeatedly - already-bound elements are skipped. Use GSClicks.getCounts(ids) for live counts, or GSClicks.getTop(limit) for a ranked popular-downloads list, in your own custom markup instead of show_count or the {gs-click-top} shortcode.",

	'lang_Usage_Attach_Head'     => 'Adding data-gsc-id to links you cannot edit',
	'lang_Usage_Attach_Intro'    => "If a link is generated by another plugin or theme and you can't add data-gsc-id to its markup, set the attribute from your own script once the page has loaded. The example below finds each item on the page, looks up its ID, and sets data-gsc-id on that item's link:",
	'lang_Usage_Attach_Note'     => "The call to GSClicks.init() is required. The plugin binds its click listeners when the page finishes loading, before your script has added the attributes, so it will not see them until you ask it to scan again. Your script must run after gs_Clicks.js has loaded (for example in the theme footer) so that GSClicks exists.",

	'lang_Usage_References_Head' => 'Reference',
	'lang_Usage_Click_To_Select' => 'Click to select',

];
