<?php
/**
 * Standalone coverage for the Journal category (inc/journal/journal.php).
 *
 * Journal entries are ordinary blog posts in the `journal` category. This
 * checks the URL layer that remains (the /journal link, the legacy-URL query
 * var) and pins that nothing hooks into pre_get_posts to keep journal out of
 * the blog index or the main feed.
 *
 * Standalone rather than WP_UnitTestCase because WP Codebox cannot yet run
 * PHPUnit for theme components (Extra-Chill/homeboy#17163). The
 * extension runs tests/*-smoke.php scripts on host PHP.
 *
 * Run: php tests/journal-smoke.php
 *
 * @package Chubes
 */

// phpcs:disable Universal.Files.SeparateFunctionsFromOO.Mixed, Generic.Files.OneObjectStructurePerFile.MultipleFound, WordPress.WP.AlternativeFunctions.file_system_operations_fwrite, WordPress.PHP.DevelopmentFunctions.error_log_var_export, Generic.CodeAnalysis.UnusedFunctionParameter.Found, WordPress.Security.EscapeOutput.OutputNotEscaped -- Standalone fixture: WP doubles and CLI failure reporting are intentional.

define( 'ABSPATH', __DIR__ . '/' );

const JOURNAL_TERM_ID = 7;

$GLOBALS['chubes_test_permalinks'] = '/%postname%';

/** WordPress term double. */
class WP_Term {
	/** @var int */
	public $term_id;
	/** @var string */
	public $slug;

	/**
	 * @param int    $term_id Term ID.
	 * @param string $slug    Slug.
	 */
	public function __construct( $term_id, $slug ) {
		$this->term_id = $term_id;
		$this->slug    = $slug;
	}
}

$GLOBALS['chubes_test_hooks'] = array();

/**
 * Hook registration double: records hook names.
 *
 * @param string $hook Hook name.
 */
function add_action( $hook ) {
	$GLOBALS['chubes_test_hooks'][] = $hook;
}

/**
 * Hook registration double: records hook names.
 *
 * @param string $hook Hook name.
 */
function add_filter( $hook ) {
	$GLOBALS['chubes_test_hooks'][] = $hook;
}

/**
 * @param string $slug Slug.
 * @return WP_Term|false
 */
function get_category_by_slug( $slug ) {
	return 'journal' === $slug ? new WP_Term( JOURNAL_TERM_ID, 'journal' ) : false;
}

/**
 * @param string $path Path.
 * @return string
 */
function home_url( $path = '' ) {
	return 'https://chubes.net' . $path;
}

/**
 * @param string $url URL.
 * @return string
 */
function user_trailingslashit( $url ) {
	return $url;
}

/**
 * @param string $name Option.
 * @return mixed
 */
function get_option( $name ) {
	return 'permalink_structure' === $name ? $GLOBALS['chubes_test_permalinks'] : false;
}

require_once dirname( __DIR__ ) . '/inc/journal/journal.php';

$failures = 0;

/**
 * @param string $label    What is being checked.
 * @param mixed  $expected Expected value.
 * @param mixed  $actual   Actual value.
 */
function check( $label, $expected, $actual ) {
	global $failures;
	if ( $expected === $actual ) {
		echo "ok   {$label}\n";
		return;
	}
	++$failures;
	fwrite( STDERR, "FAIL {$label}\n  expected: " . var_export( $expected, true ) . "\n  actual:   " . var_export( $actual, true ) . "\n" );
}

// Journal is part of the blog: nothing filters it out of the main query.
check( 'no pre_get_posts hook', false, in_array( 'pre_get_posts', $GLOBALS['chubes_test_hooks'], true ) );
check( 'no blog-exclusion helper', false, function_exists( 'chubes_journal_exclude_from_blog' ) );

// Links and query vars.
$journal_term = new WP_Term( JOURNAL_TERM_ID, 'journal' );
check( 'journal url', 'https://chubes.net/journal', chubes_journal_url() );
check( 'category link points at /journal', 'https://chubes.net/journal', chubes_journal_term_link( 'https://chubes.net/category/journal', $journal_term, 'category' ) );
check( 'other categories untouched', '/category/x', chubes_journal_term_link( '/category/x', new WP_Term( 9, 'x' ), 'category' ) );
check( 'same slug in another taxonomy untouched', '/tag/journal', chubes_journal_term_link( '/tag/journal', $journal_term, 'post_tag' ) );
$GLOBALS['chubes_test_permalinks'] = '';
check( 'plain permalinks keep the core link', '/?cat=7', chubes_journal_term_link( '/?cat=7', $journal_term, 'category' ) );
$GLOBALS['chubes_test_permalinks'] = '/%postname%';
check( 'legacy redirect query var registered', array( 's', 'chubes_journal_legacy' ), chubes_journal_query_vars( array( 's' ) ) );

if ( $failures ) {
	fwrite( STDERR, "{$failures} failure(s)\n" );
	exit( 1 );
}
echo "All journal checks passed.\n";
