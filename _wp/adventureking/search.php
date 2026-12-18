<?php
/**
 * 検索結果：WordPress の検索（タイトル・本文・抜粋から探す）
 */
get_header();
$q = get_search_query();
echo ak_plain_opener( 'SEARCH' ); // phpcs:ignore
?>
  <section class="list-body search-page">
    <div class="container">
      <form class="search-page__form" action="<?php echo esc_url( home_url( '/' ) ); ?>" method="get" role="search">
        <label class="visually-hidden" for="search-page-input">サイト内を検索</label>
        <input id="search-page-input" type="search" name="s" value="<?php echo esc_attr( $q ); ?>" placeholder="キーワードを入れる（例：坂口、Madrid）">
        <button type="submit" aria-label="検索"><svg width="22" height="22" aria-hidden="true"><use href="#i-search"/></svg></button>
      </form>
      <p class="search-page__status" aria-live="polite">
        <?php if ( '' === trim( $q ) ) : ?>
          キーワードを入れて検索してください。
        <?php elseif ( have_posts() ) : ?>
          「<strong><?php echo esc_html( $q ); ?></strong>」の記事　<span><?php echo (int) $GLOBALS['wp_query']->found_posts; ?>件</span>
        <?php else : ?>
          「<strong><?php echo esc_html( $q ); ?></strong>」に合う記事は見つかりませんでした。別の言葉で探してみてください。
        <?php endif; ?>
      </p>
      <?php if ( have_posts() && '' !== trim( $q ) ) : ?>
      <div class="rhythm" data-more-list>
        <?php while ( have_posts() ) : the_post(); echo ak_piece(); endwhile; // phpcs:ignore ?>
      </div>
      <button class="load-more" type="button" data-more>MORE STORIES<?php echo ak_arrow( 18 ); // phpcs:ignore ?></button>
      <?php endif; ?>
    </div>
  </section>
<?php
get_footer();
