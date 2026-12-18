<?php
/**
 * COVER（/issue/）：オンラインストアで買える号（購入リンクがある号）→ それ以前の号を年ごとに
 */
get_header();
echo ak_plain_opener( 'COVER' ); // phpcs:ignore

$on_sale = array();
$years = array();
while ( have_posts() ) {
	the_post();
	$d = ak_issue_data( get_post() );
	if ( $d['buy'] ) {
		$on_sale[] = $d;
	} else {
		$years[ get_the_date( 'Y' ) ][] = $d;
	}
}
?>
  <section class="list-body">
    <div class="container">
      <?php if ( $on_sale ) : ?>
      <section class="bn-store" aria-labelledby="bn-store-title">
        <div class="bn-buy">
          <h2 class="bn-buy__title" id="bn-store-title"><span class="bn-buy__en">On Sale</span></h2>
          <p class="bn-buy__links">
            <a class="bn-buy__link bn-buy__link--line" href="<?php echo esc_url( ak_opt( 'amazon' ) ); ?>" target="_blank" rel="noopener">Amazon</a>
            <a class="bn-buy__link" href="<?php echo esc_url( ak_opt( 'shop' ) ); ?>" target="_blank" rel="noopener">Online Store<?php echo ak_arrow(); // phpcs:ignore ?></a>
          </p>
        </div>
        <ul class="bn-grid bn-grid--store">
          <?php foreach ( $on_sale as $d ) : ?>
          <li><a class="store-item" href="<?php echo esc_url( $d['buy'] ); ?>" target="_blank" rel="noopener">
            <span class="store-item__cover"><img src="<?php echo esc_url( $d['cover'] ); ?>" alt="<?php echo esc_attr( $d['title'] ); ?> の表紙" loading="lazy"></span>
            <span class="store-item__no"><?php echo esc_html( $d['no'] ? $d['no'] : $d['title'] ); ?></span>
            <?php if ( $d['season'] ) : ?><span class="store-item__season"><?php echo esc_html( $d['season'] ); ?></span><?php endif; ?>
            <span class="store-item__buy">Buy Now</span>
          </a></li>
          <?php endforeach; ?>
        </ul>
      </section>
      <?php endif; ?>
      <?php foreach ( $years as $y => $list ) : ?>
      <section class="bn-year"><h2 class="bn-year__title"><?php echo esc_html( $y ); ?></h2>
        <ul class="bn-grid">
          <?php foreach ( $list as $d ) : if ( ! $d['cover'] ) { continue; } ?>
          <li><span class="cover-item"><img src="<?php echo esc_url( $d['cover'] ); ?>" alt="<?php echo esc_attr( $d['title'] ); ?> の表紙" loading="lazy" width="212" height="300"></span></li>
          <?php endforeach; ?>
        </ul>
      </section>
      <?php endforeach; ?>
    </div>
  </section>
<?php
get_footer();
