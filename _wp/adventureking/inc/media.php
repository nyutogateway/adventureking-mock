<?php
/**
 * 写真の予備と取り込み
 * ・インポートでアイキャッチが入らなかった記事・号は、元のサイトの写真（data/thumbs.json）をそのまま表示する
 * ・メディア →「元サイトの写真を取り込む」で、その写真をメディアに取り込んでアイキャッチに設定する（数枚ずつ自動で進む）
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** 元のサイトの写真の URL（記事・号のスラッグから） */
function ak_remote_img( $post ) {
	static $map = null;
	if ( null === $map ) {
		$f = AK_DIR . '/data/thumbs.json';
		$map = file_exists( $f ) ? (array) json_decode( (string) file_get_contents( $f ), true ) : array();
	}
	$post = get_post( $post );
	if ( ! $post ) {
		return '';
	}
	$key = $post->post_type . ':' . urldecode( $post->post_name );
	return isset( $map[ $key ] ) ? $map[ $key ] : '';
}

/** アイキャッチがまだない記事・号（取り込みの対象） */
function ak_missing_thumbs( $n = -1 ) {
	$ids = get_posts( array(
		'post_type'      => array( 'post', 'ak_issue' ),
		'post_status'    => 'publish',
		'posts_per_page' => -1,
		'fields'         => 'ids',
		'meta_query'     => array( array( 'key' => '_thumbnail_id', 'compare' => 'NOT EXISTS' ) ),
	) );
	$out = array();
	foreach ( $ids as $id ) {
		if ( ak_remote_img( $id ) && ! get_post_meta( $id, '_ak_thumb_failed', true ) ) {
			$out[] = $id;
			if ( $n > 0 && count( $out ) >= $n ) {
				break;
			}
		}
	}
	return $out;
}

// メニューは inc/admin.php（メディア →「元サイトの写真を取り込む」）

function ak_thumbs_page() {
	$run = isset( $_GET['run'] ) && check_admin_referer( 'ak_thumbs' );
	if ( isset( $_GET['retry'] ) && check_admin_referer( 'ak_thumbs' ) ) {
		delete_post_meta_by_key( '_ak_thumb_failed' );
	}
	echo '<div class="wrap"><h1>写真の取り込み</h1>';
	echo '<p>元のサイト（adventureking.jp など）の写真をメディアに取り込み、記事と号のアイキャッチに設定します。取り込む前でも、サイトの表示には元の写真がそのまま使われます。</p>';

	$done = array();
	$errors = array();
	if ( $run ) {
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';
		@set_time_limit( 120 ); // phpcs:ignore
		foreach ( ak_missing_thumbs( 6 ) as $id ) {
			$url = ak_remote_img( $id );
			$att = media_sideload_image( $url, $id, get_the_title( $id ), 'id' );
			if ( is_wp_error( $att ) ) {
				update_post_meta( $id, '_ak_thumb_failed', 1 );
				$errors[] = get_the_title( $id ) . '：' . $att->get_error_message() . '（' . $url . '）';
			} else {
				set_post_thumbnail( $id, $att );
				$done[] = get_the_title( $id );
			}
		}
	}

	$left = count( ak_missing_thumbs() );
	$failed = count( get_posts( array( 'post_type' => array( 'post', 'ak_issue' ), 'posts_per_page' => -1, 'fields' => 'ids', 'meta_key' => '_ak_thumb_failed' ) ) );
	$next = wp_nonce_url( admin_url( 'upload.php?page=ak-thumbs&run=1' ), 'ak_thumbs' );

	if ( $done ) {
		echo '<p>取り込みました：' . esc_html( implode( '、', $done ) ) . '</p>';
	}
	foreach ( $errors as $e ) {
		echo '<div class="notice notice-error"><p>' . esc_html( $e ) . '</p></div>';
	}
	echo '<p><strong>残り ' . (int) $left . ' 件</strong>' . ( $failed ? '　（取り込めなかったもの ' . (int) $failed . ' 件）' : '' ) . '</p>';

	if ( $run && $left && $done ) {
		// うまく進んでいる間は、自動で次へ
		echo '<p>続けて取り込んでいます…（このページを開いたままにしてください）</p>';
		echo '<meta http-equiv="refresh" content="1;url=' . esc_url( $next ) . '">';
	} elseif ( $left ) {
		echo '<p><a class="button button-primary" href="' . esc_url( $next ) . '">取り込みを始める</a></p>';
	} else {
		echo '<p>すべて取り込み済みです。</p>';
	}
	if ( $failed ) {
		echo '<p><a class="button" href="' . esc_url( wp_nonce_url( admin_url( 'upload.php?page=ak-thumbs&retry=1' ), 'ak_thumbs' ) ) . '">取り込めなかったものをもう一度試す</a></p>';
	}
	echo '</div>';
}
