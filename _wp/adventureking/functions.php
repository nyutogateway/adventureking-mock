<?php
/**
 * ADVENTURE KING テーマ
 * ・見た目はモック（_mock/css・_mock/shared）と同じ CSS / JS を assets/ から読み込む
 * ・号（表紙・号数・購入リンク）は「号」の投稿タイプで管理（inc/issue.php）
 * ・Pick Up と YouTube ID は投稿の編集画面のボックス（inc/post-meta.php）
 * ・お知らせの帯・SNS・ストアの URL はカスタマイザー（inc/customizer.php）
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'AK_VER', '0.1.0' );
define( 'AK_URI', get_template_directory_uri() );
define( 'AK_DIR', get_template_directory() );

require AK_DIR . '/inc/helpers.php';
require AK_DIR . '/inc/issue.php';
require AK_DIR . '/inc/post-meta.php';
require AK_DIR . '/inc/customizer.php';
require AK_DIR . '/inc/content.php';
require AK_DIR . '/inc/media.php';
require AK_DIR . '/inc/youtube.php';
require AK_DIR . '/inc/admin.php';
require AK_DIR . '/inc/voice.php';
require AK_DIR . '/inc/translate.php';

add_action( 'after_setup_theme', function () {
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'html5', array( 'search-form', 'gallery', 'caption', 'style', 'script' ) );
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'align-wide' );
	register_nav_menus( array(
		'global' => 'ヘッダーのメニュー',
	) );
} );

/**
 * CSS と JS：ページの種類ごとに、モックと同じ組み合わせで読み込む
 */
/** CSS・JS の版（ファイルを更新した日時。テーマを入れ直すと、ブラウザが古いものを使い回さない） */
function ak_ver( $f ) {
	$t = @filemtime( AK_DIR . '/assets/' . $f ); // phpcs:ignore
	return $t ? AK_VER . '.' . $t : AK_VER;
}

add_action( 'wp_enqueue_scripts', function () {
	$css = array( 'reset' => 'shared/reset.css', 'base' => 'base.css', 'header' => 'header.css', 'hero' => 'hero.css',
		'card' => 'card.css', 'section' => 'section.css', 'media' => 'media.css', 'cover' => 'cover.css',
		'footer' => 'footer.css', 'parts' => 'parts.css', 'motion' => 'motion.css', 'print' => 'shared/print.css',
		'modal' => 'shared/modal.css' );
	if ( function_exists( 'ak_current_voice' ) && ak_current_voice() ) {
		$css['list'] = 'list.css';
		$css['voice'] = 'voice.css';
	} elseif ( is_front_page() ) {
		$css['top'] = 'top.css';
	} elseif ( is_singular( 'post' ) ) {
		$css['article'] = 'article.css';
		$css['chat'] = 'chat.css';
	} elseif ( is_page() && ! is_page_template( 'page-video.php' ) && ! is_page( 'video' ) ) {
		$css['list'] = 'list.css'; // 文字だけの扉（list-head）
		$css['page'] = 'page.css';
	} else {
		$css['list'] = 'list.css';
		$css['page'] = 'page.css';
		$css['video'] = 'video.css';
	}
	$css['wp'] = 'wp.css'; // WordPress の本文（ブロック）を、モックの見た目に合わせる
	$prev = array();
	foreach ( $css as $h => $f ) {
		wp_enqueue_style( 'ak-' . $h, AK_URI . '/assets/css/' . $f, $prev, ak_ver( 'css/' . $f ) );
		$prev = array( 'ak-' . $h );
	}

	// 読み込み時に必要なもの（フォント・白黒・日本語と英語の切り替え）は head で、ほかはページの最後で
	foreach ( array( 'fonts', 'theme', 'lang-en', 'lang', 'page-transition' ) as $h ) {
		wp_enqueue_script( 'ak-' . $h, AK_URI . '/assets/js/' . $h . '.js', array(), ak_ver( 'js/' . $h . '.js' ), false );
	}
	foreach ( array( 'nav', 'slider', 'media', 'filter', 'load-more', 'gallery', 'carousel', 'video-modal', 'voice-player',
		'split-scroll', 'latest-slide', 'notice', 'motion' ) as $h ) {
		wp_enqueue_script( 'ak-' . $h, AK_URI . '/assets/js/' . $h . '.js', array(), ak_ver( 'js/' . $h . '.js' ), true );
	}
} );

// 一覧（カテゴリ・タグ・検索）は全記事を出し、MORE STORIES で9本ずつ見せる（load-more.js）
add_action( 'pre_get_posts', function ( $q ) {
	if ( is_admin() || ! $q->is_main_query() ) {
		return;
	}
	if ( $q->is_category() || $q->is_tag() || $q->is_search() || $q->is_date() ) {
		$q->set( 'posts_per_page', 120 );
		if ( $q->is_search() ) {
			$q->set( 'post_type', 'post' );
		}
	}
	if ( $q->is_post_type_archive( 'ak_issue' ) ) {
		$q->set( 'posts_per_page', -1 );
	}
} );

// 抜粋の「[…]」を出さない
add_filter( 'excerpt_more', fn() => '' );

// body のクラス：トップは page-top（モックの CSS がこれを見ている）
add_filter( 'body_class', function ( $c ) {
	if ( ak_current_voice() ) {
		return $c;
	}
	if ( is_front_page() ) {
		$c[] = 'page-top';
	} elseif ( is_singular( 'post' ) ) {
		$c[] = 'page-article';
	}
	return $c;
} );

// テーマを有効にしたとき：「映像」「ADVENTURE KING について」「プライバシーポリシー」「サイトのご利用について」の固定ページがなければ作る
add_action( 'after_switch_theme', function () {
	$pages = array(
		'video' => array( '映像', '' ),
		'about' => array( 'ADVENTURE KING について', "<!-- wp:paragraph -->\n<p>ADVENTURE KING は、冒険を愛する大人のためのマガジンです。</p>\n<!-- /wp:paragraph -->" ),
		'privacy-policy' => array( 'プライバシーポリシー', '' ), // 中身はテンプレート（page-privacy-policy.php）
		'terms' => array( 'サイトのご利用について', '' ),        // 中身はテンプレート（page-terms.php）
	);
	foreach ( $pages as $slug => $p ) {
		$found = get_page_by_path( $slug );
		if ( $found && 'publish' !== $found->post_status ) {
			wp_update_post( array( 'ID' => $found->ID, 'post_status' => 'publish' ) ); // WordPress が最初から作る下書きのプライバシーポリシーも公開する
		}
		if ( ! $found ) {
			wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_name' => $slug,
				'post_title' => $p[0], 'post_content' => $p[1] ) );
		}
	}
	flush_rewrite_rules();
} );
