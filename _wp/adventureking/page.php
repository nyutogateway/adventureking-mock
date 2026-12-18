<?php
/**
 * 固定ページ（ADVENTURE KING について など）
 */
get_header();
while ( have_posts() ) :
	the_post();
	echo ak_plain_opener( get_the_title() ); // phpcs:ignore
	?>
  <section class="list-body">
    <div class="container ak-page">
      <?php the_content(); ?>
    </div>
  </section>
	<?php
endwhile;
get_footer();
