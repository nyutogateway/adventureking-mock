<?php
/**
 * VOICE の出演者ごとのページ（/voice/名前/）
 * ・中身は voices.adventureking.jp のデータ（data/voice_guests.json。build_theme.py がモックと同じまとめ方で作る）
 * ・写真とプロフィール、声のエピソード（押すとその場で聴ける）、本誌に出た記事、ほかの出演者
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** 出演者の一覧（新しい順） */
function ak_voice_guests() {
	static $guests = null;
	if ( null !== $guests ) {
		return $guests;
	}
	$f = AK_DIR . '/data/voice_guests.json';
	$guests = file_exists( $f ) ? (array) json_decode( file_get_contents( $f ), true ) : array(); // phpcs:ignore
	return $guests;
}

/** 出演者ひとり（なければ null） */
function ak_voice_guest( $key ) {
	foreach ( ak_voice_guests() as $g ) {
		if ( $g['key'] === $key ) {
			return $g;
		}
	}
	return null;
}

function ak_voice_url( $g ) {
	return home_url( '/voice/' . rawurlencode( $g['key'] ) . '/' );
}

/** 丸い写真と名前（トップの流れる列・ほかの出演者） */
function ak_voice_chip( $g, $dup = false ) {
	return '<li' . ( $dup ? ' aria-hidden="true"' : '' ) . '><a class="voice-guest" href="' . esc_url( ak_voice_url( $g ) ) . '"' . ( $dup ? ' tabindex="-1"' : '' ) . '>' .
		'<span class="voice-guest__photo"><img src="' . esc_url( $g['img'] ) . '" alt="" loading="lazy"></span>' .
		'<span class="voice-guest__name">' . esc_html( $g['ja'] ) . '</span></a></li>';
}

// /voice/名前/ を受ける
add_action( 'init', function () {
	add_rewrite_rule( '^voice/([^/]+)/?$', 'index.php?ak_voice=$matches[1]', 'top' );
	// テーマを入れ直しただけでも、新しい URL の決まりを WordPress に覚えさせる（1回だけ）
	if ( get_option( 'ak_rewrite_ver' ) !== 'voice-1' ) {
		flush_rewrite_rules( false );
		update_option( 'ak_rewrite_ver', 'voice-1' );
	}
} );

add_filter( 'query_vars', function ( $v ) {
	$v[] = 'ak_voice';
	return $v;
} );

/** いま出演者のページを見ているか（その人のデータ） */
function ak_current_voice() {
	$key = get_query_var( 'ak_voice' );
	return $key ? ak_voice_guest( $key ) : null;
}

// 出演者のページは、トップや記事一覧としてではなく専用のテンプレートで。いない名前は 404
add_action( 'template_redirect', function () {
	if ( ! get_query_var( 'ak_voice' ) ) {
		return;
	}
	global $wp_query;
	if ( ! ak_current_voice() ) {
		$wp_query->set_404();
		status_header( 404 );
		return;
	}
	$wp_query->is_home = false;
	$wp_query->is_archive = false;
	$wp_query->is_404 = false;
	status_header( 200 );
} );

add_filter( 'template_include', function ( $t ) {
	return ak_current_voice() ? AK_DIR . '/voice-guest.php' : $t;
} );

add_filter( 'document_title_parts', function ( $p ) {
	$g = ak_current_voice();
	if ( $g ) {
		$p['title'] = $g['ja'] . '（VOICE）';
	}
	return $p;
} );

add_filter( 'body_class', function ( $c ) {
	$g = ak_current_voice();
	if ( $g ) {
		$c = array_diff( $c, array( 'home', 'blog', 'page-top' ) );
		$c[] = 'page-voice-' . sanitize_html_class( $g['key'] );
	}
	return $c;
} );
