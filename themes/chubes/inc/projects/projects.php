<?php
/**
 * Projects
 *
 * The curated list of projects shown on the /projects page and in the
 * homepage Projects column. Edit chubes_projects() to add, remove or reorder
 * projects; the first CHUBES_HOMEPAGE_PROJECTS entries appear on the homepage.
 *
 * Project documentation lives with the code on GitHub. The old /docs mirror
 * (DocSync) is retired, and its URLs redirect via
 * inc/projects/legacy-docs-redirects.php.
 *
 * @package Chubes
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const CHUBES_HOMEPAGE_PROJECTS = 4;

/**
 * Curated projects, in display order.
 *
 * Each entry: name, description, url (primary link), and optional repo
 * (GitHub URL, shown as a separate "Code" link when it differs from url).
 *
 * @return array<int,array{name:string,description:string,url:string,repo?:string}>
 */
function chubes_projects() {
	return array(
		array(
			'name'        => 'Data Machine',
			'description' => 'Agentic operating system for WordPress: memory, automation and abilities for AI agents.',
			'url'         => 'https://github.com/Extra-Chill/data-machine',
		),
		array(
			'name'        => 'Homeboy',
			'description' => 'Deterministic orchestration for agentic software engineering.',
			'url'         => 'https://github.com/Extra-Chill/homeboy',
		),
		array(
			'name'        => 'WP Coding Agents',
			'description' => 'Run a personalized AI agent from the WordPress site root.',
			'url'         => 'https://github.com/Extra-Chill/wp-coding-agents',
		),
		array(
			'name'        => 'Extra Chill',
			'description' => 'The independent music platform I founded, built as a WordPress multisite network.',
			'url'         => 'https://extrachill.com',
			'repo'        => 'https://github.com/Extra-Chill/extrachill',
		),
		array(
			'name'        => 'Roadie',
			'description' => 'Chat-to-agent bridge: run coding agents from Discord or Slack.',
			'url'         => 'https://github.com/Extra-Chill/roadie',
		),
		array(
			'name'        => 'Sweatpants',
			'description' => 'Lazy man\'s automation engine for structured, composable workflows.',
			'url'         => 'https://github.com/Extra-Chill/sweatpants',
		),
		array(
			'name'        => 'Block Format Bridge',
			'description' => 'Bidirectional content conversion between HTML, blocks and Markdown for WordPress.',
			'url'         => 'https://github.com/chubes4/block-format-bridge',
		),
		array(
			'name'        => 'HTML to Blocks Converter',
			'description' => 'Server-side conversion of raw HTML into Gutenberg blocks.',
			'url'         => 'https://github.com/chubes4/html-to-blocks-converter',
		),
		array(
			'name'        => 'WP Site Generator',
			'description' => 'A deterministic, self-improving agentic loop for generating WordPress sites.',
			'url'         => 'https://github.com/chubes4/wp-site-generator',
		),
		array(
			'name'        => 'Uptime Wars',
			'description' => 'Tech-themed castle defense in the browser: build compute, spawn processes, defend your core.',
			'url'         => 'https://github.com/mcali-dreamin/uptime-wars',
		),
	);
}

/**
 * URL of the Projects page.
 *
 * @return string
 */
function chubes_projects_url() {
	return home_url( '/projects' );
}

/**
 * Render a list of projects as the theme's standard item list.
 *
 * @param array $projects Entries from chubes_projects().
 */
function chubes_render_project_list( array $projects ) {
	?>
	<ul class="item-list project-list">
		<?php foreach ( $projects as $project ) : ?>
			<li>
				<a href="<?php echo esc_url( $project['url'] ); ?>"><?php echo esc_html( $project['name'] ); ?></a>
				<div class="meta">
					<small><?php echo esc_html( $project['description'] ); ?></small>
					<?php if ( ! empty( $project['repo'] ) && $project['repo'] !== $project['url'] ) : ?>
						<small> &middot; <a href="<?php echo esc_url( $project['repo'] ); ?>">Code</a></small>
					<?php endif; ?>
				</div>
			</li>
		<?php endforeach; ?>
	</ul>
	<?php
}

/**
 * Render the Projects column on the homepage.
 */
function chubes_homepage_projects_column() {
	?>
	<div class="homepage-column">
		<h3>Projects</h3>
		<?php chubes_render_project_list( array_slice( chubes_projects(), 0, CHUBES_HOMEPAGE_PROJECTS ) ); ?>
		<div class="list-cta">
			<a class="btn secondary" href="<?php echo esc_url( chubes_projects_url() ); ?>">View all Projects</a>
		</div>
	</div>
	<?php
}
add_action( 'chubes_homepage_columns', 'chubes_homepage_projects_column', 5 );
