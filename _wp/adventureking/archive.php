<?php
/**
 * 一覧（カテゴリ・タグ・日付）：雑誌の見開きの扉 → 子カテゴリのタブ → カード（MORE STORIES で9本ずつ）
 */
get_header();

$term = get_queried_object();
$title = 'ARCHIVE';
$ja = '';
$slug = '';
$tabs = '';
if ( $term instanceof WP_Term ) {
	$title = strtoupper( $term->name );
	$slug = $term->slug;
	$ja = array( 'interview' => 'インタビュー', 'travel' => '旅', 'column' => 'コラム・連載', 'video' => '映像' )[ $slug ] ?? '';
	// 子カテゴリ（TRAVEL なら ADVENTURE JAPAN・OVERSEAS など）をタブに。子カテゴリのページでは、親と兄弟を並べる
	$root = $term->parent ? get_term( $term->parent, 'category' ) : $term;
	$kids = 'category' === $term->taxonomy ? get_categories( array( 'parent' => $root->term_id, 'hide_empty' => true ) ) : array();
	if ( $kids ) {
		$tabs .= '<ul class="list-head__tabs"><li><a href="' . esc_url( get_category_link( $root ) ) . '"' . ( $root->term_id === $term->term_id ? ' aria-current="page"' : '' ) . '>ALL</a></li>';
		foreach ( $kids as $k ) {
			$tabs .= '<li><a href="' . esc_url( get_category_link( $k ) ) . '"' . ( $k->term_id === $term->term_id ? ' aria-current="page"' : '' ) . '>' . esc_html( $k->name ) . '</a></li>';
		}
		$tabs .= '</ul>';
	}
} elseif ( is_date() ) {
	$title = get_the_archive_title();
}

$posts = $GLOBALS['wp_query']->posts;
if ( $posts ) {
	echo ak_mag_opener( $title, $ja, $slug, ak_img( $posts[0], 'full' ), $posts, $tabs, ak_is_wide_img( array( 'thumb' => (int) get_post_thumbnail_id( $posts[0] ), 'img' => ak_img( $posts[0] ) ) ) ); // phpcs:ignore
} else {
	echo ak_plain_opener( $title ); // phpcs:ignore
}
?>
  <section class="list-body">
    <div class="container">
      <?php if ( have_posts() ) : ?>
      <div class="rhythm" data-more-list>
        <?php while ( have_posts() ) : the_post(); echo ak_piece(); endwhile; // phpcs:ignore ?>
      </div>
      <button class="load-more" type="button" data-more>MORE STORIES<?php echo ak_arrow( 18 ); // phpcs:ignore ?></button>
      <?php else : ?>
      <p class="search-page__status">記事はまだありません。</p>
      <?php endif; ?>
    </div>
  </section>
<?php
get_footer();
