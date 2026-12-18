<?php
/**
 * トップ：最新号 → お知らせ → Topics（カテゴリごとの新着）→ Interview → Travel → Video → Column → Voice → Back Number
 */
get_header();

$issue = ak_latest_issue();

/* ---------- 冒頭：最新号の雑誌そのものを見せる ---------- */
if ( $issue ) :
	// カバーストーリーの記事があれば、その写真にロゴと名前を重ねて見せる。なければ号の表紙の画像だけ
	$feature = $issue['has_story'] && $issue['story_img'];
	$name_br = esc_html( $issue['name'] );
	$parts = explode( ' ', $issue['name'], 2 );
	if ( 2 === count( $parts ) ) {
		$name_br = esc_html( $parts[0] ) . '<br>' . esc_html( $parts[1] );
	}
	// 押したとき：カバーストーリーの記事 → なければ購入ページ → なければ号の一覧
	$cover_href = $issue['has_story'] ? $issue['story'] : ( $issue['buy'] ? $issue['buy'] : $issue['story'] );
	$cover_ext = ! $issue['has_story'] && $issue['buy'];
	?>
  <section class="mag-hero" aria-labelledby="mag-hero-title">
    <h1 class="visually-hidden"><?php bloginfo( 'name' ); ?></h1>
    <div class="mag-hero__inner">
      <div class="mag-hero__stage">
        <a class="mag-hero__cover issue-cover" href="<?php echo esc_url( $cover_href ); ?>"<?php echo $cover_ext ? ' target="_blank" rel="noopener"' : ''; ?>>
          <?php if ( $feature ) : ?>
          <img class="issue-cover__photo" src="<?php echo esc_url( $issue['story_img'] ); ?>" alt="<?php echo esc_attr( $issue['name'] ); ?>" fetchpriority="high">
          <img class="issue-cover__logo" src="<?php echo esc_url( AK_URI . '/assets/img/logo.png' ); ?>" alt="" width="849" height="153">
          <span class="issue-cover__name"><?php echo $name_br; // phpcs:ignore ?></span>
          <?php if ( $issue['catch'] ) : ?><span class="mag-hero__catch"><?php echo esc_html( $issue['catch'] ); ?></span><?php endif; ?>
          <?php else : ?>
          <img class="issue-cover__photo" src="<?php echo esc_url( $issue['cover'] ); ?>" alt="最新号の表紙" fetchpriority="high">
          <?php endif; ?>
        </a>
      </div>
      <div class="mag-hero__text">
        <p class="mag-hero__label"><span class="mag-hero__en">Latest Issue</span><span>最新号 発売中</span></p>
        <p class="mag-hero__story">Cover Story</p>
        <h2 class="mag-hero__title" id="mag-hero-title"><?php echo esc_html( $issue['name'] ); ?></h2>
        <?php if ( $issue['catch'] ) : ?><p class="mag-hero__sub"><?php echo esc_html( $issue['catch'] ); ?></p><?php endif; ?>
        <p class="mag-hero__links"><?php if ( $issue['has_story'] ) : ?><a class="mag-hero__btn mag-hero__btn--line" href="<?php echo esc_url( $issue['story'] ); ?>">Read the Cover Story</a><?php endif; ?><?php if ( $issue['buy'] ) : ?><a class="mag-hero__btn" href="<?php echo esc_url( $issue['buy'] ); ?>" target="_blank" rel="noopener">Buy Now<?php echo ak_arrow(); // phpcs:ignore ?></a><?php endif; ?></p>
        <p class="mag-hero__note">全国の書店にて発売中<a class="mag-hero__back" href="<?php echo esc_url( get_post_type_archive_link( 'ak_issue' ) ); ?>">Back Number</a></p>
      </div>
    </div>
  </section>
<?php endif; ?>

<?php /* ---------- お知らせの帯 ---------- */
if ( ak_opt( 'notice_show' ) && ak_opt( 'notice_text' ) ) :
	$d = ak_opt( 'notice_date' );
	$u = ak_opt( 'notice_url' ) ? ak_opt( 'notice_url' ) : ( $issue ? $issue['story'] : home_url( '/' ) );
	?>
  <aside class="notice" aria-label="お知らせ" data-notice>
    <div class="notice__inner">
      <p class="notice__label"><span class="notice__en">Information</span><span>お知らせ</span></p>
      <time class="notice__date" datetime="<?php echo esc_attr( $d ); ?>"><?php echo esc_html( str_replace( '-', '.', $d ) ); ?></time>
      <a class="notice__text" href="<?php echo esc_url( $u ); ?>"><?php echo esc_html( ak_opt( 'notice_text' ) ); ?><span class="notice__more">Read more<svg width="14" height="14" aria-hidden="true"><use href="#i-arrow"/></svg></span></a>
    </div>
  </aside>
<?php endif; ?>

<?php /* ---------- Topics：カテゴリごとの新着（latest-slide.js） ---------- */
$slides = array( array( 'interview', 'Interview', 'インタビュー' ), array( 'travel', 'Travel', '旅' ), array( 'column', 'Column', 'コラム・連載' ) );
$bgs = $titles = $sets = '';
$count = 0;
foreach ( $slides as $i => list( $slug, $en, $ja ) ) {
	$items = ak_posts_in( $slug, 3 );
	if ( ! $items ) {
		continue;
	}
	$on = 0 === $count ? ' is-on' : '';
	$act = 0 === $count ? ' is-active' : '';
	$hid = 0 === $count ? 'false' : 'true';
	$tab = 0 === $count ? '' : ' tabindex="-1"';
	$bg = ak_img( $items[0], 'full' );
	$bgs .= '<li class="lslide__bg-item' . $on . '" style="background-image: url(\'' . esc_url( $bg ) . '\'); --ratio: 1.7534"><img src="' . esc_url( $bg ) . '" alt="" loading="lazy"></li>';
	$titles .= '<li class="lslide__title' . $act . '" aria-hidden="' . $hid . '"><span class="lslide__en">' . esc_html( $en ) . '</span><span class="lslide__ja">' . esc_html( $ja ) . '</span></li>';
	$rows = '';
	foreach ( $items as $p ) {
		$rows .= '<li><a class="lslide-article" href="' . esc_url( get_permalink( $p ) ) . '"' . $tab . '>' .
			'<span class="lslide-article__thumb"><img src="' . esc_url( ak_img( $p, 'medium' ) ) . '" alt="" loading="lazy"></span>' .
			'<span class="lslide-article__text"><span class="lslide-article__title">' . esc_html( get_the_title( $p ) ) . '</span>' .
			'<span class="lslide-article__meta">' . esc_html( ak_label( $p ) ) . '</span></span></a></li>';
	}
	$sets .= '<div class="lslide__set' . $act . '" aria-hidden="' . $hid . '"><ul>' . $rows . '</ul>' .
		'<a class="lslide__more" href="' . esc_url( ak_cat_url( $slug ) ) . '"' . $tab . '>' . esc_html( $en ) . ' をすべて見る' . ak_arrow() . '</a></div>';
	$count++;
}
if ( $count ) : ?>
  <section class="ed-section ed-section--latest" id="latest" aria-labelledby="latest-title">
    <div class="container">
      <div class="lslide" aria-roledescription="carousel" aria-label="カテゴリごとの新着" data-lslide>
        <ul class="lslide__bg" aria-hidden="true"><?php echo $bgs; // phpcs:ignore ?></ul>
        <h2 class="lslide__name" id="latest-title">Topics</h2>
        <div class="lslide__panel">
          <div class="lslide__head">
            <button class="lslide__arrow lslide__arrow--prev" type="button" data-lslide-prev aria-label="前のカテゴリ"><svg width="20" height="20" aria-hidden="true"><use href="#i-prev"/></svg></button>
            <ul class="lslide__titles" aria-live="polite"><?php echo $titles; // phpcs:ignore ?></ul>
            <button class="lslide__arrow lslide__arrow--next" type="button" data-lslide-next aria-label="次のカテゴリ"><svg width="20" height="20" aria-hidden="true"><use href="#i-next"/></svg></button>
          </div>
          <div class="lslide__sets"><?php echo $sets; // phpcs:ignore ?></div>
          <p class="lslide__count"><span data-lslide-current>01</span> / <?php echo esc_html( sprintf( '%02d', $count ) ); ?><span class="lslide__bar" aria-hidden="true"><span></span></span></p>
        </div>
      </div>
    </div>
  </section>
<?php endif;

/* ---------- Interview・Travel・Column：左に一覧、右（左）に Pick Up の大きな記事 ---------- */
function ak_isplit( $slug, $title, $flip = false ) {
	$main = ak_pickup( $slug );
	if ( ! $main ) {
		return;
	}
	$pool = ak_posts_in( $slug, 8, array( $main->ID ) );
	$cards = '';
	foreach ( $pool as $i => $p ) {
		$sub = ak_sub( $p );
		$cards .= '<li><a class="isplit-card" href="' . esc_url( get_permalink( $p ) ) . '">' .
			'<figure class="isplit-card__media"><img src="' . esc_url( ak_img( $p ) ) . '" alt="" loading="lazy"></figure>' .
			'<span class="isplit-card__meta">' . esc_html( ak_label( $p ) ) . '</span>' .
			'<span class="isplit-card__title">' . esc_html( get_the_title( $p ) ) . '</span>' .
			( $sub ? '<span class="isplit-card__sub">' . esc_html( $sub ) . '</span>' : '' ) . '</a></li>';
	}
	$label = get_post_meta( $main->ID, '_ak_pickup_label', true );
	$label = $label ? $label : 'Pick Up ' . $title;
	$sub = ak_sub( $main );
	echo '<section class="ed-section isplit' . ( $flip ? ' isplit--flip' : '' ) . '" id="' . esc_attr( $slug ) . '" aria-labelledby="' . esc_attr( $slug ) . '-title" data-isplit>' .
		'<div class="isplit__feed">' . ak_ed_head( $title, ak_cat_url( $slug ), $slug . '-title' ) . '<ol class="isplit__list">' . $cards . '</ol></div>' .
		'<div class="isplit__side"><a class="isplit__main" href="' . esc_url( get_permalink( $main ) ) . '">' .
		'<figure class="isplit__media"><img src="' . esc_url( ak_img( $main, 'full' ) ) . '" alt="" loading="lazy"></figure>' .
		'<span class="isplit__text"><span class="isplit__label">' . esc_html( $label ) . '</span>' .
		'<span class="isplit__title">' . esc_html( get_the_title( $main ) ) . '</span>' .
		( $sub ? '<span class="isplit__sub">' . esc_html( $sub ) . '</span>' : '' ) .
		'<span class="isplit__more">Read the story' . ak_arrow() . '</span></span></a></div></section>'; // phpcs:ignore
}

ak_isplit( 'interview', 'Interview' );
ak_isplit( 'travel', 'Travel', true );

/* ---------- Video：押すとポップアップで再生 ---------- */
$vids = ak_videos( 10 );
if ( $vids ) : ?>
  <section class="ed-section ed-section--video" id="video" aria-labelledby="video-title">
    <div class="container"><?php echo ak_ed_head( 'Video', home_url( '/video/' ), 'video-title' ); // phpcs:ignore ?></div>
    <div class="carousel carousel--flow" data-carousel>
      <ul class="carousel__track">
        <?php foreach ( $vids as $p ) { echo ak_video_thumb( $p ); } // phpcs:ignore ?>
        <?php foreach ( $vids as $p ) { echo ak_video_thumb( $p, true ); } // phpcs:ignore ?>
      </ul>
      <span class="carousel__cursor" aria-hidden="true">Play</span>
    </div>
  </section>
<?php endif;

ak_isplit( 'column', 'Column' );

/* ---------- Voice：voices.adventureking.jp の出演者 ---------- */
$guests = ak_voice_guests();
if ( $guests ) :
	$li = 'ak_voice_chip';
	?>
  <section class="ed-section ed-section--voice" id="voice" aria-labelledby="voice-title">
    <div class="container">
      <header class="voice-head">
        <h2 class="voice-head__title" id="voice-title">Voice</h2>
        <p class="voice-head__copy"><span>声が物語る、</span><span>あなたの知らない世界。</span></p>
      </header>
    </div>
    <div class="voice-flow">
      <ul class="voice-flow__track">
        <?php foreach ( $guests as $g ) { echo $li( $g, false ); } // phpcs:ignore ?>
        <?php foreach ( $guests as $g ) { echo $li( $g, true ); } // phpcs:ignore ?>
      </ul>
    </div>
    <div class="container"><p class="voice__more"><a class="text-link" href="https://voices.adventureking.jp/" target="_blank" rel="noopener">voices.adventureking.jp</a></p></div>
  </section>
<?php endif;

/* ---------- Back Number：号の表紙を横1列に（左右の矢印か、手で横に送る） ---------- */
$issues = get_posts( array( 'post_type' => 'ak_issue', 'posts_per_page' => 40 ) );
if ( $issues ) : ?>
  <section class="ed-section ed-section--cover" id="cover" aria-labelledby="cover-title">
    <div class="container"><?php echo ak_ed_head( 'Back Number', get_post_type_archive_link( 'ak_issue' ), 'cover-title' ); // phpcs:ignore ?></div>
    <div class="cover-rail" data-carousel data-carousel-step="page">
      <div class="marquee" data-carousel-track>
        <ul class="marquee__track">
        <?php foreach ( $issues as $p ) :
            $d = ak_issue_data( $p );
            if ( ! $d['cover'] ) {
                continue;
            }
            $href = $d['buy'] ? $d['buy'] : get_post_type_archive_link( 'ak_issue' );
            $ext = $d['buy'] ? ' target="_blank" rel="noopener"' : '';
            ?>
          <li><a class="cover-item" href="<?php echo esc_url( $href ); ?>"<?php echo $ext; // phpcs:ignore ?>><img src="<?php echo esc_url( ( get_the_post_thumbnail_url( $p, 'medium' ) ?: ak_remote_img( $p ) ) ); ?>" alt="<?php echo esc_attr( $d['title'] ); ?> の表紙" loading="lazy" width="212" height="300"></a></li>
        <?php endforeach; ?>
        </ul>
      </div>
      <button class="cover-rail__arrow cover-rail__arrow--prev" type="button" data-carousel-prev aria-label="前の表紙へ"><svg width="20" height="20" aria-hidden="true"><use href="#i-prev"/></svg></button>
      <button class="cover-rail__arrow cover-rail__arrow--next" type="button" data-carousel-next aria-label="次の表紙へ"><svg width="20" height="20" aria-hidden="true"><use href="#i-next"/></svg></button>
    </div>
  </section>
<?php endif;

get_footer();
