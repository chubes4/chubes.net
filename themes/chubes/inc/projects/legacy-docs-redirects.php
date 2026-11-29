<?php
/**
 * Legacy /docs redirects
 *
 * chubes.net used to mirror project documentation from GitHub under /docs
 * (the DocSync plugin). That mirror is retired: documentation lives with the
 * code. Every /docs URL now 301s to where the project lives today, or to the
 * Projects page when there is no better home.
 *
 * @package Chubes
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Old /docs/<project>/ slugs mapped to the project's current home.
 *
 * Several source repos were archived when their code moved into a monorepo;
 * those point at the new location.
 *
 * @return array<string,string>
 */
function chubes_legacy_docs_map() {
	$dm = 'https://github.com/Extra-Chill/data-machine/tree/main/plugins/';
	$ec = 'https://github.com/Extra-Chill/extrachill/tree/main/plugins/';

	return array(
		'data-machine'               => $dm . 'data-machine/docs',
		'datamachine-events'         => $dm . 'data-machine-events',
		'homeboy'                    => 'https://github.com/Extra-Chill/homeboy/tree/main/docs',
		'homeboy-modules'            => 'https://github.com/Extra-Chill/homeboy/tree/main/extensions',
		'homeboy-desktop'            => 'https://github.com/Extra-Chill/homeboy-desktop',
		'extrachill'                 => 'https://github.com/Extra-Chill/extrachill',
		'extrachill-artist-platform' => $ec . 'extrachill-artist-platform',
		'extrachill-community'       => $ec . 'extrachill-community',
		'extrachill-api'             => $ec . 'extrachill-api',
		'extrachill-users'           => $ec . 'extrachill-users',
		'chubes'                     => 'https://github.com/chubes4/chubes.net',
		'sweatpants'                 => 'https://github.com/Extra-Chill/sweatpants/tree/main/docs',
		'plasma-shield'              => 'https://github.com/Extra-Chill/plasma-shield',
		'wp-agent'                   => 'https://github.com/Extra-Chill/data-machine-agent',
		'wordpress-core'             => 'https://github.com/chubes4/wp-docs',
		'wp-cli'                     => 'https://github.com/Sarai-Chinwag/wp-cli-docs',
		'action-scheduler'           => 'https://github.com/Sarai-Chinwag/action-scheduler-docs',
		'mjpin'                      => 'https://github.com/Sarai-Chinwag/mjpin',
		'sell-my-images'             => 'https://github.com/Sarai-Chinwag/sell-my-images',
		'spawn'                      => 'https://github.com/Sarai-Chinwag/spawn',
		'datamachine-recipes'        => 'https://github.com/Sarai-Chinwag/datamachine-recipes',
		'lean-seo'                   => 'https://github.com/Sarai-Chinwag/lean-seo',
		'sarai-analytics'            => 'https://github.com/Sarai-Chinwag/sarai-analytics',
		'stripe-integration'         => 'https://github.com/Sarai-Chinwag/stripe-integration',
		'saraichinwag'               => 'https://github.com/Sarai-Chinwag/saraichinwag',
		'wp-openclaw'                => 'https://github.com/Sarai-Chinwag/wp-openclaw',
	);
}

/**
 * Redirect target for a request path, or null when it is not a /docs URL.
 *
 * /docs and anything under an unknown project go to the Projects page.
 *
 * @param string $path Request path (no query string).
 * @return string|null
 */
function chubes_legacy_docs_redirect_target( $path ) {
	$path = '/' . ltrim( (string) $path, '/' );

	if ( ! preg_match( '#^/docs(?:/([^/]+))?(?:/.*)?$#', $path, $matches ) ) {
		return null;
	}

	$map  = chubes_legacy_docs_map();
	$slug = isset( $matches[1] ) ? strtolower( $matches[1] ) : '';

	if ( '' !== $slug && isset( $map[ $slug ] ) ) {
		return $map[ $slug ];
	}

	return chubes_projects_url();
}

/**
 * 301 any /docs request to its new home.
 *
 * Runs on parse_request so it wins whether or not anything still registers
 * routes under /docs.
 */
function chubes_legacy_docs_redirect() {
	$uri  = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
	$path = (string) wp_parse_url( $uri, PHP_URL_PATH );
	$home = (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH );

	if ( '' !== $home && '/' !== $home && str_starts_with( $path, rtrim( $home, '/' ) ) ) {
		$path = substr( $path, strlen( rtrim( $home, '/' ) ) );
	}

	$target = chubes_legacy_docs_redirect_target( $path );
	if ( null === $target ) {
		return;
	}

	wp_redirect( $target, 301, 'chubes.net' ); // phpcs:ignore WordPress.Security.SafeRedirect.wp_redirect_wp_redirect -- Targets are a fixed allowlist of GitHub and site URLs.
	exit;
}
add_action( 'parse_request', 'chubes_legacy_docs_redirect', 0 );
