<?php
/**
 * 記事の本文（ブロックエディタで書いたもの）を、モックと同じ見た目のクラスに直して出す
 * ・段落の「lead」「credit」クラス → リード文・クレジット
 * ・見出し → post-heading、画像 → post-photo（見出しのあと1枚目は大きく、2枚目からは少し小さく）
 * ・グループ「chat-turn is-host / is-guest」（話し手の名前＋発言）→ 対談の形（左に丸と名前、右に発言）
 * ・段落の中の改行は <br>
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_filter( 'the_content', function ( $html ) {
	if ( is_admin() || ! is_singular( 'post' ) || ! in_the_loop() ) {
		return $html;
	}

	// 段落の中の改行
	$html = preg_replace_callback( '~<p([^>]*)>(.*?)</p>~su', function ( $m ) {
		$t = trim( $m[2] );
		$t = preg_replace( '~\R\s*\R~u', '</p><p' . $m[1] . '>', $t );
		$t = preg_replace( '~\R~u', '<br>', $t );
		return '<p' . $m[1] . '>' . $t . '</p>';
	}, $html );

	$html = preg_replace( '~<p class="(lead|credit)(?= |")~', '<p class="post-$1', $html );
	$html = preg_replace( '~<h2 class="wp-block-heading"~', '<h2 class="wp-block-heading post-heading"', $html );

	// 画像：見出しごとに 1枚目 full、2枚目 wide、3枚目から column
	$n = 0;
	$html = preg_replace_callback( '~<h2[^>]*post-heading[^>]*>|<figure class="wp-block-image([^"]*)"~', function ( $m ) use ( &$n ) {
		if ( 0 === strpos( $m[0], '<h2' ) ) {
			$n = 0;
			return $m[0];
		}
		$size = array( 'full', 'wide', 'column' )[ min( $n, 2 ) ];
		$n++;
		return '<figure class="wp-block-image' . $m[1] . ' post-photo post-photo--' . $size . '"';
	}, $html );

	// 対談：続くグループをひとつの .chat にまとめる
	// 話し手の写真：名前の段落に写真を入れていればそれ → 元のサイトの記事の写真（data/chat_icons.json）→ 聞き手（AK）は編集部の写真 → なければ頭文字
	$icons = ak_chat_icons( get_post() );
	$turn = '~<div class="wp-block-group chat-turn is-(host|guest)[^"]*">\s*(?:<div class="wp-block-group__inner-container[^"]*">)?\s*<p class="chat-name[^"]*">\s*(?:<img[^>]*?src="([^"]+)"[^>]*>\s*)?<strong>(.*?)</strong>\s*</p>(.*?)</div>(?:\s*</div>)?~su';
	$html = preg_replace_callback( '~(?:' . substr( $turn, 1, -3 ) . '\s*)+~su', function ( $block ) use ( $turn, $icons ) {
		$out = preg_replace_callback( $turn, function ( $m ) use ( $icons ) {
			$name = trim( html_entity_decode( wp_strip_all_tags( $m[3] ), ENT_QUOTES, 'UTF-8' ) );
			$icon = $m[2] ? $m[2] : ( $icons[ $name ] ?? ( 'host' === $m[1] ? AK_HOST_ICON : '' ) );
			$fig = $icon
				? '<figure class="chat__icon"><img src="' . esc_url( $icon ) . '" alt="" loading="lazy"></figure>'
				: '<figure class="chat__icon chat__icon--initial" aria-hidden="true"><span>' . esc_html( $name ? mb_substr( $name, 0, 1 ) : '?' ) . '</span></figure>';
			return '<div class="chat__turn chat__turn--' . $m[1] . '"><div class="chat__who">' . $fig .
				'<p class="chat__name">' . esc_html( $name ) . '</p></div>' .
				'<div class="chat__bubble">' . trim( $m[4] ) . '</div></div>';
		}, $block[0] );
		return '<div class="chat">' . $out . '</div>';
	}, $html );

	return $html;
}, 20 );

/** 聞き手（AK）の写真（元のサイトで使っていたもの） */
define( 'AK_HOST_ICON', 'https://adventureking.jp/wp-content/uploads/2022/11/970266_646707235351218_1860651977_n.jpg' );

/** 元のサイトの記事の、話し手ごとの写真（名前 → 写真の URL） */
function ak_chat_icons( $post ) {
	static $all = null;
	if ( null === $all ) {
		$f = AK_DIR . '/data/chat_icons.json';
		$all = file_exists( $f ) ? (array) json_decode( file_get_contents( $f ), true ) : array(); // phpcs:ignore
	}
	return $post ? ( $all[ urldecode( $post->post_name ) ] ?? array() ) : array();
}
