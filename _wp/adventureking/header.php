<?php
/**
 * ヘッダー：ロゴ・メニュー・白黒の切り替え・SNS・ハンバーガー、その下にメニューの中身（ドロワー）
 * メニューは「外観 → メニュー」で「ヘッダーのメニュー」を作ると、そちらに替わる
 */
$nav = array(
	array( 'INTERVIEW', ak_cat_url( 'interview' ) ),
	array( 'TRAVEL', ak_cat_url( 'travel' ) ),
	array( 'COLUMN', ak_cat_url( 'column' ) ),
	array( 'VIDEO', home_url( '/video/' ) ),
	array( 'VOICE', home_url( '/#voice' ) ),
	array( 'COVER', get_post_type_archive_link( 'ak_issue' ) ),
	array( 'ABOUT', home_url( '/about/' ) ),
);
$cols = array(
	array( 'INTERVIEW', 'interview' ),
	array( 'TRAVEL', 'travel' ),
	array( 'COLUMN', 'column' ),
);
?><!DOCTYPE html>
<html <?php language_attributes(); ?> data-default-theme="light">
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>

<svg class="visually-hidden" aria-hidden="true">
  <symbol id="i-arrow" viewBox="0 0 24 24"><path d="M4 12h15m-6-6 6 6-6 6" fill="none" stroke="currentColor" stroke-width="1.5"/></symbol>
  <symbol id="i-prev" viewBox="0 0 24 24"><path d="m15 5-7 7 7 7" fill="none" stroke="currentColor" stroke-width="1.5"/></symbol>
  <symbol id="i-next" viewBox="0 0 24 24"><path d="m9 5 7 7-7 7" fill="none" stroke="currentColor" stroke-width="1.5"/></symbol>
  <symbol id="i-play" viewBox="0 0 24 24"><path d="M8 5v14l11-7z" fill="currentColor"/></symbol>
  <symbol id="i-pause" viewBox="0 0 24 24"><path d="M7 5h3.5v14H7zM13.5 5H17v14h-3.5z" fill="currentColor"/></symbol>
  <symbol id="i-search" viewBox="0 0 24 24"><circle cx="10.5" cy="10.5" r="6.5" fill="none" stroke="currentColor" stroke-width="1.5"/><path d="m15.5 15.5 5 5" stroke="currentColor" stroke-width="1.5"/></symbol>
  <symbol id="i-instagram" viewBox="0 0 24 24"><rect x="3" y="3" width="18" height="18" rx="5" fill="none" stroke="currentColor" stroke-width="1.5"/><circle cx="12" cy="12" r="4.2" fill="none" stroke="currentColor" stroke-width="1.5"/><circle cx="17.3" cy="6.7" r="1.1" fill="currentColor"/></symbol>
  <symbol id="i-youtube" viewBox="0 0 24 24"><rect x="2.5" y="5.5" width="19" height="13" rx="3.5" fill="none" stroke="currentColor" stroke-width="1.5"/><path d="m10 9.2 5 2.8-5 2.8z" fill="currentColor"/></symbol>
  <symbol id="i-facebook" viewBox="0 0 24 24"><path d="M13.5 21v-7.5h2.6l.4-3h-3V8.6c0-.9.3-1.5 1.5-1.5h1.6V4.4a21 21 0 0 0-2.3-.1c-2.3 0-3.9 1.4-3.9 4v2.2H7.8v3h2.6V21z" fill="currentColor"/></symbol>
  <symbol id="i-x" viewBox="0 0 24 24"><path d="M4 4h4.6l3.9 5.3L17 4h3l-6.1 7 6.6 9H16l-4.2-5.7L6.8 20h-3l6.6-7.5z" fill="currentColor"/></symbol>
</svg>

<header class="site-header" data-header>
  <div class="site-header__inner container">
    <a class="site-logo" href="<?php echo esc_url( home_url( '/' ) ); ?>">
      <img src="<?php echo esc_url( AK_URI . '/assets/img/logo.png' ); ?>" alt="<?php bloginfo( 'name' ); ?>" width="849" height="153">
    </a>
    <nav class="global-nav" aria-label="メイン">
      <?php
      if ( has_nav_menu( 'global' ) ) {
          wp_nav_menu( array( 'theme_location' => 'global', 'container' => false, 'depth' => 1 ) );
      } else {
          echo '<ul>';
          foreach ( $nav as $n ) {
              echo '<li><a href="' . esc_url( $n[1] ) . '">' . esc_html( $n[0] ) . '</a></li>';
          }
          echo '</ul>';
      }
      ?>
    </nav>
    <div class="header-tools">
      <button class="lang-toggle" type="button" data-lang-toggle data-lang="ja" aria-label="Switch to English"><span class="lang-toggle__opt" data-opt="ja">JP</span><span class="lang-toggle__sep" aria-hidden="true">/</span><span class="lang-toggle__opt" data-opt="en">EN</span></button>
      <button class="theme-toggle" type="button" data-theme-toggle><span class="theme-toggle__icon" aria-hidden="true"></span><span class="theme-toggle__label" data-theme-label>White</span></button>
      <a class="header-sns" href="<?php echo esc_url( ak_opt( 'instagram' ) ); ?>" target="_blank" rel="noopener" aria-label="Instagram"><svg width="20" height="20" aria-hidden="true"><use href="#i-instagram"/></svg></a>
      <a class="header-sns" href="<?php echo esc_url( ak_opt( 'youtube' ) ); ?>" target="_blank" rel="noopener" aria-label="YouTube"><svg width="22" height="22" aria-hidden="true"><use href="#i-youtube"/></svg></a>
      <button class="menu-button" type="button" data-menu-toggle aria-controls="drawer" aria-expanded="false">
        <span class="menu-button__lines" aria-hidden="true"></span>
        <span class="visually-hidden">MENU</span>
      </button>
    </div>
  </div>
</header>

<div class="drawer" id="drawer">
  <div class="drawer__inner container">
    <form class="drawer__search" action="<?php echo esc_url( home_url( '/' ) ); ?>" method="get" role="search">
      <label class="visually-hidden" for="drawer-search-input">SEARCH</label>
      <input id="drawer-search-input" type="search" name="s" placeholder="SEARCH" value="<?php echo esc_attr( get_search_query() ); ?>">
      <button type="submit" aria-label="検索"><svg width="20" height="20" aria-hidden="true"><use href="#i-search"/></svg></button>
    </form>
    <div class="drawer__cols">
      <?php foreach ( $cols as list( $label, $slug ) ) :
          $parent = get_category_by_slug( $slug );
          $children = $parent ? get_categories( array( 'parent' => $parent->term_id, 'hide_empty' => true ) ) : array();
          ?>
      <dl>
        <dt><a href="<?php echo esc_url( ak_cat_url( $slug ) ); ?>"><?php echo esc_html( $label ); ?></a></dt>
        <?php if ( $children ) : foreach ( $children as $c ) : ?>
        <dd><a href="<?php echo esc_url( get_category_link( $c ) ); ?>"><?php echo esc_html( $c->name ); ?></a></dd>
        <?php endforeach; else : ?>
        <dd><a href="<?php echo esc_url( ak_cat_url( $slug ) ); ?>">すべて見る</a></dd>
        <?php endif; ?>
      </dl>
      <?php endforeach; ?>
      <dl>
        <dt><a href="<?php echo esc_url( home_url( '/video/' ) ); ?>">MEDIA</a></dt>
        <dd><a href="<?php echo esc_url( home_url( '/video/' ) ); ?>">VIDEO</a></dd>
        <dd><a href="<?php echo esc_url( home_url( '/#voice' ) ); ?>">VOICE</a></dd>
        <dd><a href="<?php echo esc_url( get_post_type_archive_link( 'ak_issue' ) ); ?>">COVER</a></dd>
        <dd><a href="<?php echo esc_url( home_url( '/about/' ) ); ?>">ABOUT</a></dd>
      </dl>
    </div>
  </div>
</div>

<main>
