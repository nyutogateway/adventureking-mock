<?php
/**
 * 映像（固定ページ「video」）：モックの video.html と同じ形
 * ・上に大きなプレーヤー（いちばん新しい動画）と説明
 * ・下に3列の一覧（真ん中の列は一段下げる）。押すと上で再生。区分で絞り込み、MORE STORIES で9本ずつ
 * ・中身は YouTube チャンネルの新着と、YouTube の ID が入っている記事（ak_videos）
 */
get_header();
$vids = ak_videos( 60 );
// 1本ごとの区分・見出しの上の小さな文字・副題
// コラムの動画は出さない（コラムに貼ってあるのは他の人の音楽の YouTube で、自前の映像ではないため）
$labels = array( 'interview' => 'Interview', 'travel' => 'Travel', 'youtube' => 'YouTube' );
foreach ( $vids as $k => $v ) {
	$post = empty( $v['post'] ) ? null : get_post( $v['post'] );
	$cat = $post ? ak_group( $post ) : '';
	if ( 'column' === $cat ) {
		unset( $vids[ $k ] );
		continue;
	}
	$vids[ $k ]['cat'] = $cat && isset( $labels[ $cat ] ) ? $cat : 'youtube';
	$vids[ $k ]['meta'] = $labels[ $vids[ $k ]['cat'] ];
	$vids[ $k ]['sub'] = $post ? ak_sub( $post ) : ''; // 副題がなければ空のまま（投稿日は出さない）
}
$vids = array_values( $vids );
$cats = array_values( array_unique( array_column( $vids, 'cat' ) ) );
$yt = ak_opt( 'youtube' );
if ( $vids ) {
	echo ak_mag_opener( 'VIDEO', '映像', 'video', str_replace( 'hqdefault', 'maxresdefault', $vids[0]['img'] ), $vids, '', ak_is_wide_img( $vids[0] ) ); // phpcs:ignore
} else {
	echo ak_plain_opener( 'VIDEO' ); // phpcs:ignore
}
?>
<?php if ( $vids ) : $f = $vids[0]; ?>
  <section class="video-page" data-video aria-label="映像">
    <div class="container">
      <div class="video-feature">
        <div class="video-stage" data-video-stage>
          <button class="video-poster" type="button" data-video-play data-yt="<?php echo esc_attr( $f['id'] ); ?>" data-title="<?php echo esc_attr( $f['title'] ); ?>">
            <img src="<?php echo esc_url( str_replace( 'hqdefault', 'maxresdefault', $f['img'] ) ); ?>" alt="">
            <span class="video-poster__icon"><svg width="26" height="26" aria-hidden="true"><use href="#i-play"/></svg></span>
            <span class="visually-hidden">再生する</span>
          </button>
        </div>
        <div class="video-feature__text">
          <p class="video-feature__meta" data-video-meta><?php echo esc_html( $f['meta'] ); ?></p>
          <h2 class="video-feature__title" data-video-title><?php echo esc_html( $f['title'] ); ?></h2>
          <p class="video-feature__sub" data-video-sub><?php echo esc_html( $f['sub'] ); ?></p>
          <p class="video-feature__links"><a class="text-link" href="<?php echo esc_url( $f['href'] ? $f['href'] : '#' ); ?>" data-video-link<?php echo $f['href'] ? '' : ' hidden'; ?>>記事を読む</a><?php if ( $yt ) : ?><a class="text-link" href="<?php echo esc_url( $yt ); ?>" target="_blank" rel="noopener">YouTube</a><?php endif; ?></p>
        </div>
      </div>
      <?php if ( count( $cats ) > 1 ) : ?>
      <div class="video-filter" role="group" aria-label="区分で絞り込む" data-filter-group>
        <button type="button" data-filter="all" aria-pressed="true">All</button>
        <?php foreach ( array_keys( $labels ) as $c ) : if ( in_array( $c, $cats, true ) ) : ?>
        <button type="button" data-filter="<?php echo esc_attr( $c ); ?>" aria-pressed="false"><?php echo esc_html( $labels[ $c ] ); ?></button>
        <?php endif; endforeach; ?>
      </div>
      <?php else : ?>
      <div class="video-filter" aria-hidden="true"></div>
      <?php endif; ?>
      <ul class="video-grid" data-filter-list data-more-list>
        <?php foreach ( $vids as $i => $v ) : ?>
        <li class="video-grid__item<?php echo 1 === $i % 3 ? ' is-mid' : ''; ?>" data-cat="<?php echo esc_attr( $v['cat'] ); ?>">
          <button type="button" class="video-card" data-modal-video data-yt="<?php echo esc_attr( $v['id'] ); ?>" data-title="<?php echo esc_attr( $v['title'] ); ?>" data-href="<?php echo esc_url( $v['href'] ); ?>"><?php // 押すと画面の中央に大きくポップアップで再生（上のプレーヤーへ戻さない） ?>
            <span class="video-card__media"><img src="<?php echo esc_url( $v['img'] ); ?>" alt="" loading="lazy"><span class="video-card__play"><svg width="18" height="18" aria-hidden="true"><use href="#i-play"/></svg></span>
            <span class="video-card__text"><span class="video-card__meta"><?php echo esc_html( $v['meta'] ); ?></span><span class="video-card__title"><?php echo esc_html( $v['title'] ); ?></span><span class="video-card__sub"><?php echo esc_html( $v['sub'] ); ?></span></span></span>
          </button>
        </li>
        <?php endforeach; ?>
      </ul>
      <button class="load-more" type="button" data-more>MORE STORIES<svg width="18" height="18" aria-hidden="true"><use href="#i-arrow"/></svg></button>
    </div>
  </section>
<?php else : ?>
  <section class="list-body"><div class="container"><p class="search-page__status">YouTube にアップした動画と、記事の「YouTube の ID」に入れた記事が、ここに並びます。</p></div></section>
<?php endif; ?>
<?php
get_footer();
