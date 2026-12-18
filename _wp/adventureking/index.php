<?php
/**
 * どのテンプレートにも当たらないときの一覧
 */
get_header();
echo ak_plain_opener( is_home() ? 'STORIES' : wp_strip_all_tags( get_the_archive_title() ) ); // phpcs:ignore
?>
  <section class="list-body">
    <div class="container">
      <?php if ( have_posts() ) : ?>
      <div class="rhythm" data-more-list>
        <?php while ( have_posts() ) : the_post(); echo ak_piece(); endwhile; // phpcs:ignore ?>
      </div>
      <button class="load-more" type="button" data-more>MORE STORIES<?php echo ak_arrow( 18 ); // phpcs:ignore ?></button>
      <?php the_posts_pagination(); ?>
      <?php endif; ?>
    </div>
  </section>
<?php
get_footer();
