<?php
/**
 * Standalone coverage for the Projects list and legacy /docs redirects.
 *
 * Standalone rather than WP_UnitTestCase because WP Codebox cannot yet run
 * PHPUnit for theme components (Extra-Chill/homeboy#17163).
 *
 * Run: php tests/projects-smoke.php
 *
 * @package Chubes
 */

// phpcs:disable Universal.Files.SeparateFunctionsFromOO.Mixed, WordPress.WP.AlternativeFunctions.file_system_operations_fwrite, WordPress.PHP.DevelopmentFunctions.error_log_var_export, Generic.CodeAnalysis.UnusedFunctionParameter.Found, WordPress.Security.EscapeOutput.OutputNotEscaped -- Standalone fixture: WP doubles and CLI failure reporting are intentional.

define( 'ABSPATH', __DIR__ . '/' );

$GLOBALS['chubes_test_actions'] = array();

/** @param string $path Path. */
function home_url( $path = '' ) {
	return 'https://chubes.net' . $path;
}

/**
 * @param string   $hook     Hook.
 * @param callable $callback Callback.
 * @param int      $priority Priority.
 */
function add_action( $hook, $callback, $priority = 10 ) {
	$GLOBALS['chubes_test_actions'][] = array( $hook, $callback, $priority );
}

require dirname( __DIR__ ) . '/inc/projects/projects.php';
require dirname( __DIR__ ) . '/inc/projects/legacy-docs-redirects.php';

$failures = 0;

/**
 * @param string $label    Label.
 * @param mixed  $expected Expected.
 * @param mixed  $actual   Actual.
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

$projects = 'https://chubes.net/projects';
$dm_docs  = 'https://github.com/Extra-Chill/data-machine/tree/main/plugins/data-machine/docs';

// Redirect resolution.
check( '/docs goes to projects', $projects, chubes_legacy_docs_redirect_target( '/docs' ) );
check( '/docs/ goes to projects', $projects, chubes_legacy_docs_redirect_target( '/docs/' ) );
check( 'project archive', $dm_docs, chubes_legacy_docs_redirect_target( '/docs/data-machine/' ) );
check( 'nested doc', $dm_docs, chubes_legacy_docs_redirect_target( '/docs/data-machine/core-system/abilities/' ) );
check( 'slug is case-insensitive', $dm_docs, chubes_legacy_docs_redirect_target( '/docs/Data-Machine' ) );
check( 'archived repo points at monorepo', 'https://github.com/Extra-Chill/extrachill/tree/main/plugins/extrachill-users', chubes_legacy_docs_redirect_target( '/docs/extrachill-users/auth/' ) );
check( 'unknown project goes to projects', $projects, chubes_legacy_docs_redirect_target( '/docs/nope/thing/' ) );
check( 'retired docsync project goes to projects', $projects, chubes_legacy_docs_redirect_target( '/docs/chubes-docs/' ) );
check( 'non-docs path untouched', null, chubes_legacy_docs_redirect_target( '/blog' ) );
check( 'docs prefix lookalike untouched', null, chubes_legacy_docs_redirect_target( '/docsync-is-gone' ) );
check( 'root untouched', null, chubes_legacy_docs_redirect_target( '/' ) );

// Every mapped target is an absolute https URL.
$bad = array_filter( chubes_legacy_docs_map(), static fn( $url ) => ! str_starts_with( $url, 'https://' ) );
check( 'map targets are https', array(), $bad );

// Projects list shape.
$shape_errors = array();
foreach ( chubes_projects() as $i => $project ) {
	foreach ( array( 'name', 'description', 'url' ) as $key ) {
		if ( empty( $project[ $key ] ) || ! is_string( $project[ $key ] ) ) {
			$shape_errors[] = "{$i}.{$key}";
		}
	}
	if ( ! empty( $project['url'] ) && ! str_starts_with( $project['url'], 'https://' ) ) {
		$shape_errors[] = "{$i}.url not https";
	}
}
check( 'projects have name, description, https url', array(), $shape_errors );
check( 'enough projects for the homepage column', true, count( chubes_projects() ) >= CHUBES_HOMEPAGE_PROJECTS );
check( 'projects url', $projects, chubes_projects_url() );

// Hooks.
$hooks = array_map( static fn( $a ) => $a[0] . ':' . ( is_string( $a[1] ) ? $a[1] : '?' ) . ':' . $a[2], $GLOBALS['chubes_test_actions'] );
check( 'homepage column hooked before blog', true, in_array( 'chubes_homepage_columns:chubes_homepage_projects_column:5', $hooks, true ) );
check( 'redirect runs on parse_request', true, in_array( 'parse_request:chubes_legacy_docs_redirect:0', $hooks, true ) );

if ( $failures ) {
	fwrite( STDERR, "{$failures} failure(s)\n" );
	exit( 1 );
}
echo "all passed\n";
