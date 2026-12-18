<?php
/**
 * VOICE の出演者のページ（/voice/名前/。inc/voice.php が呼ぶ）。見た目はモックの voice-〇〇.html と同じ
 */
$g = ak_current_voice();
get_header();

$all = ak_voice_guests();
$idx = array_search( $g['key'], array_column( $all, 'key' ), true );
$others = array();
for ( $k = 1; $k <= min( 6, count( $all ) - 1 ); $k++ ) {
	$others[] = $all[ ( $idx + $k ) % count( $all ) ];
}
$arts = array();
foreach ( $g['arts'] as $slug ) {
	$p = get_posts( array( 'name' => $slug, 'post_type' => 'post', 'posts_per_page' => 1 ) );
	if ( $p ) {
		$arts[] = $p[0];
	}
}
$voice_top = home_url( '/#voice' );
?>
  <section class="vg-hero">
    <div class="container">
      <ol class="breadcrumb"><li><a href="<?php echo esc_url( home_url( '/' ) ); ?>">HOME</a></li><li><a href="<?php echo esc_url( $voice_top ); ?>">VOICE</a></li><li aria-current="page"><?php echo esc_html( $g['ja'] ); ?></li></ol>
      <div class="vg-hero__inner">
        <figure class="vg-hero__photo"><img src="<?php echo esc_url( $g['img'] ); ?>" alt="<?php echo esc_attr( $g['ja'] ); ?>"></figure>
        <div class="vg-hero__text">
          <p class="vg-hero__label"><span class="vg-hero__en-label">Voice</span></p>
          <h1 class="vg-hero__name"><?php echo esc_html( $g['ja'] ); ?></h1>
          <?php if ( $g['en'] ) : ?><p class="vg-hero__en"><?php echo esc_html( $g['en'] ); ?></p><?php endif; ?>
          <p class="vg-hero__role"><?php echo esc_html( $g['role'] ); ?></p>
          <div class="vg-voices">
            <h2 class="vg-voices__head">Episodes</h2>
            <ol class="vg-eps">
            <?php foreach ( $g['eps'] as $e ) : ?>
              <li class="vg-ep" data-ep><button class="vg-ep__play" type="button" data-audio="<?php echo esc_url( $e['audio'] ); ?>" aria-pressed="false" aria-label="<?php echo esc_attr( $e['title'] ); ?> を再生"><span class="vg-ep__icon" aria-hidden="true"><svg class="vg-ep__i-play" width="16" height="16" viewBox="0 0 12 12"><path d="M2 1l9 5-9 5z" fill="currentColor"/></svg><svg class="vg-ep__i-pause" width="16" height="16" viewBox="0 0 12 12"><path d="M2 1h3v10H2zM7 1h3v10H7z" fill="currentColor"/></svg></span></button><div class="vg-ep__body"><p class="vg-ep__meta"><span class="vg-ep__no"><?php echo esc_html( $e['no'] ? '#' . $e['no'] : 'Episode' ); ?></span><span class="vg-ep__now" aria-hidden="true"><i></i><i></i><i></i>Now Playing</span></p><p class="vg-ep__title"><?php echo esc_html( $e['title'] ); ?></p><div class="vg-ep__wave" data-audio-wave role="slider" tabindex="0" aria-label="再生位置" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0"></div><p class="vg-ep__foot"><span data-audio-time>0:00</span><span data-audio-dur>Listen</span></p></div></li>
            <?php endforeach; ?>
            </ol>
          </div>
        </div>
      </div>
    </div>
  </section>

  <section class="vg-section vg-profile">
    <div class="container">
      <header class="vg-section__head"><h2 class="vg-section__title">Profile</h2><p class="vg-section__ja">プロフィール</p></header>
      <div class="vg-profile__body">
        <p class="vg-profile__text"><?php echo esc_html( $g['profile'] ); ?></p>
        <?php if ( $g['url'] ) : ?>
        <p class="vg-profile__url"><a class="text-link" href="<?php echo esc_url( $g['url'] ); ?>" target="_blank" rel="noopener"><?php echo esc_html( rtrim( preg_replace( '~^https?://(www\.)?~', '', $g['url'] ), '/' ) ); ?></a></p>
        <?php endif; ?>
      </div>
      <?php if ( count( $g['photos'] ) > 1 ) : ?>
      <ul class="vg-photos">
        <?php foreach ( array_slice( $g['photos'], 1 ) as $u ) : ?>
        <li><img src="<?php echo esc_url( $u ); ?>" alt="" loading="lazy"></li>
        <?php endforeach; ?>
      </ul>
      <?php endif; ?>
    </div>
  </section>

<?php if ( $arts ) : ?>
  <section class="vg-section">
    <div class="container">
      <header class="vg-section__head"><h2 class="vg-section__title">Stories</h2><p class="vg-section__ja">ADVENTURE KING 本誌の記事</p></header>
      <div class="rhythm">
        <?php foreach ( $arts as $p ) { echo ak_piece( $p ); } // phpcs:ignore ?>
      </div>
    </div>
  </section>
<?php endif; ?>

  <section class="vg-section vg-others">
    <div class="container">
      <header class="vg-section__head"><h2 class="vg-section__title">Other Voices</h2><p class="vg-section__ja">ほかの出演者</p></header>
      <ul class="voice-guests voice-guests--others">
        <?php foreach ( $others as $o ) { echo ak_voice_chip( $o ); } // phpcs:ignore ?>
      </ul>
      <p class="vg-others__more"><a class="text-link" href="<?php echo esc_url( $voice_top ); ?>">All Voices</a></p>
    </div>
  </section>
<?php
get_footer();
