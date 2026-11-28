<?php
/**
 * Journal
 *
 * Journal entries are ordinary blog posts in the `journal` category. They
 * appear in the blog index and the main feed like any other post. This module
 * only keeps the category's established URLs:
 *
 * - Archive at /journal/ (plus /journal/page/N/ and /journal/feed/) instead
 *   of /category/journal/, with /category/journal/ 301ing there.
 * - 301s from legacy /journal/{slug}/ URLs (from when Journal was a custom
 *   post type) to the post's current permalink.
 * - `wp chubes journal migrate` converts leftover `journal` CPT entries.
 */

if (!defined('ABSPATH')) {
	exit;
}

const CHUBES_JOURNAL_SLUG = 'journal';

/**
 * Bump when the rewrite rules below change so they are flushed once.
 */
const CHUBES_JOURNAL_REWRITE_VERSION = '1';

/**
 * Get the Journal category term, if it exists.
 *
 * @return WP_Term|null
 */
function chubes_journal_term() {
	$term = get_category_by_slug(CHUBES_JOURNAL_SLUG);
	return $term instanceof WP_Term ? $term : null;
}

/**
 * Journal archive URL, in the site's trailing-slash style.
 *
 * @return string
 */
function chubes_journal_url() {
	return user_trailingslashit(home_url('/' . CHUBES_JOURNAL_SLUG), 'category');
}

/**
 * Whether the current request is the Journal archive.
 *
 * @return bool
 */
function chubes_is_journal_archive() {
	return is_category(CHUBES_JOURNAL_SLUG);
}

/**
 * Register /journal/ rewrites.
 */
function chubes_journal_rewrites() {
	$slug = CHUBES_JOURNAL_SLUG;

	add_rewrite_rule("^{$slug}/?$", 'index.php?category_name=' . $slug, 'top');
	add_rewrite_rule("^{$slug}/page/?([0-9]{1,})/?$", 'index.php?category_name=' . $slug . '&paged=$matches[1]', 'top');
	add_rewrite_rule("^{$slug}/(?:feed/)?(feed|rdf|rss|rss2|atom)/?$", 'index.php?category_name=' . $slug . '&feed=$matches[1]', 'top');

	// Legacy single entry URLs from the old journal post type.
	add_rewrite_rule("^{$slug}/([^/]+)/?$", 'index.php?name=$matches[1]&chubes_journal_legacy=1', 'top');

	if (get_option('chubes_journal_rewrite_version') !== CHUBES_JOURNAL_REWRITE_VERSION) {
		flush_rewrite_rules(false);
		update_option('chubes_journal_rewrite_version', CHUBES_JOURNAL_REWRITE_VERSION);
	}
}
add_action('init', 'chubes_journal_rewrites');

/**
 * Register the legacy-URL query var.
 *
 * @param string[] $vars Public query vars.
 * @return string[]
 */
function chubes_journal_query_vars($vars) {
	$vars[] = 'chubes_journal_legacy';
	return $vars;
}
add_filter('query_vars', 'chubes_journal_query_vars');

/**
 * 301 legacy and duplicate Journal URLs to their canonical form.
 *
 * - /journal/{slug}/ (old post type permalinks) -> the post's permalink.
 * - /category/journal/... -> /journal/...
 */
function chubes_journal_legacy_redirect() {
	if (get_query_var('chubes_journal_legacy') && is_singular()) {
		wp_safe_redirect(get_permalink(get_queried_object_id()), 301);
		exit;
	}

	if (chubes_is_journal_archive() && !is_feed()) {
		$path = (string) wp_parse_url(add_query_arg(array()), PHP_URL_PATH);
		if (0 === strpos($path, '/category/' . CHUBES_JOURNAL_SLUG)) {
			$paged = (int) get_query_var('paged');
			$url   = get_term_link(chubes_journal_term());
			if ($paged > 1) {
				$url = user_trailingslashit(trailingslashit($url) . 'page/' . $paged, 'paged');
			}
			wp_safe_redirect($url, 301);
			exit;
		}
	}
}
add_action('template_redirect', 'chubes_journal_legacy_redirect', 1);

/**
 * Point the Journal category link at /journal/.
 *
 * @param string  $url      Term link.
 * @param WP_Term $term     Term.
 * @param string  $taxonomy Taxonomy.
 * @return string
 */
function chubes_journal_term_link($url, $term, $taxonomy) {
	if ('category' === $taxonomy && CHUBES_JOURNAL_SLUG === $term->slug && get_option('permalink_structure')) {
		return chubes_journal_url();
	}
	return $url;
}
add_filter('term_link', 'chubes_journal_term_link', 10, 3);

/**
 * Archive title: plain "Journal" instead of "Category Journal".
 *
 * @param string $title Archive title.
 * @return string
 */
function chubes_journal_archive_title($title) {
	return chubes_is_journal_archive() ? single_cat_title('', false) : $title;
}
add_filter('get_the_archive_title', 'chubes_journal_archive_title', 20);

if (defined('WP_CLI') && WP_CLI) {
	require_once __DIR__ . '/class-journal-cli.php';
	WP_CLI::add_command('chubes journal', 'Chubes_Journal_CLI');
}
