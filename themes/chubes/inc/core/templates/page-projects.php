<?php
/**
 * Projects Page Template
 *
 * Used automatically for the page with slug `projects`. Shows the page's own
 * content as an intro, then the curated list from chubes_projects().
 *
 * @package Chubes
 */

get_header(); ?>

<main class="site-main single-post">
	<section class="post-content">
		<div class="container">
			<h1><?php the_title(); ?></h1>

			<div class="post-body">
				<?php
				while ( have_posts() ) :
					the_post();
					the_content();
				endwhile;
				?>
				<?php chubes_render_project_list( chubes_projects() ); ?>
			</div>
		</div>
	</section>
</main>

<?php get_footer(); ?>
