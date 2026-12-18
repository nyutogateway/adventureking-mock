<?php
/**
 * 記事：大きな写真と題名 → 本文（対談もここ）と右の列 → 前後の記事 → 最新号の購入バナー → あわせて読みたい
 */
get_header();

while ( have_posts() ) :
	the_post();
	$cats = get_the_category();
	$cat = $cats ? strtoupper( $cats[0]->name ) : 'ARTICLE';
	$q = rawurlencode( get_permalink() );
	?>
  <article class="post post--article post--db">
    <header class="post-hero">
      <?php $hero = ak_img( null, 'full' ); $wide = ak_is_wide_img( array( 'thumb' => (int) get_post_thumbnail_id(), 'img' => $hero ) ); ?>
      <figure class="post-hero__media<?php echo $wide ? ' post-hero__media--wide' : ''; ?>"><img src="<?php echo esc_url( $hero ); ?>" alt=""></figure>
      <div class="post-hero__text">
        <p class="post-hero__cat"><?php echo esc_html( $cat ); ?></p>
        <h1 class="post-hero__title"><?php the_title(); ?></h1>
        <p class="post-hero__sub"><?php echo esc_html( ak_sub() ); ?></p>
      </div>
    </header>
    <div class="post-layout container">
      <div class="post-body">
        <div class="post-meta">
          <ul class="share">
            <li class="share__label">SHARE</li>
            <li><a href="https://www.facebook.com/sharer/sharer.php?u=<?php echo $q; // phpcs:ignore ?>" target="_blank" rel="noopener" aria-label="Facebook でシェア"><svg width="18" height="18" aria-hidden="true"><use href="#i-facebook"/></svg></a></li>
            <li><a href="https://twitter.com/intent/tweet?url=<?php echo $q; // phpcs:ignore ?>" target="_blank" rel="noopener" aria-label="X でシェア"><svg width="16" height="16" aria-hidden="true"><use href="#i-x"/></svg></a></li>
          </ul>
        </div>
        <template data-en-start></template>
        <?php the_content(); ?>
        <?php echo ak_en_body_template(); // phpcs:ignore ?>
        <?php if ( $cats ) : ?>
        <ul class="post-tags">
          <?php foreach ( $cats as $c ) : ?>
          <li><a href="<?php echo esc_url( get_category_link( $c ) ); ?>">#<?php echo esc_html( strtoupper( $c->name ) ); ?></a></li>
          <?php endforeach; ?>
        </ul>
        <?php endif; ?>
        <?php echo ak_pager(); // phpcs:ignore ?>
      </div>
      <?php echo ak_side(); // phpcs:ignore ?>
    </div>
  </article>
  <?php
	echo ak_buy_banner(); // phpcs:ignore
	echo ak_related(); // phpcs:ignore
endwhile;

get_footer();
