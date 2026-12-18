<?php
/**
 * YouTube にアップした動画を、自動で「投稿」にする
 * ・1時間ごとにチャンネルの新着を見て、まだ投稿になっていない動画を投稿にする（カテゴリー VIDEO）
 *   タイトル・本文（動画＋YouTube の説明文）・アイキャッチ（YouTube のサムネイル）・「YouTube の ID」が入る
 * ・できた投稿は普通の投稿と同じように、タイトル・アイキャッチ・本文・カテゴリーを変えられる
 * ・一度取り込んだ動画は、投稿を消しても二度と作らない
 * ・左メニュー「YouTube」で、今すぐ取り込む／公開か下書きかを選ぶ
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// 1時間ごとの予約
add_action( 'init', function () {
	if ( ! wp_next_scheduled( 'ak_youtube_sync' ) ) {
		wp_schedule_event( time() + 60, 'hourly', 'ak_youtube_sync' );
	}
} );
add_action( 'switch_theme', function () {
	wp_clear_scheduled_hook( 'ak_youtube_sync' );
} );
add_action( 'ak_youtube_sync', 'ak_youtube_sync' );

/** 新着を投稿にする。作った投稿の ID を返す */
function ak_youtube_sync( $fresh = false ) {
	if ( $fresh ) {
		if ( preg_match( '~(UC[\w-]{22})~', ak_opt( 'youtube' ), $m ) ) {
			delete_transient( 'ak_yt_' . $m[1] );
		}
	}
	$seen = (array) get_option( 'ak_yt_seen', array() );
	$made = array();
	foreach ( array_reverse( ak_youtube_feed() ) as $v ) { // 古い順に作る
		if ( in_array( $v['id'], $seen, true ) ) {
			continue;
		}
		$seen[] = $v['id'];
		// すでに同じ動画の投稿がある（手で作った・インポートした）ときは作らない
		$exists = get_posts( array( 'post_type' => 'post', 'post_status' => 'any', 'posts_per_page' => 1, 'fields' => 'ids', 'meta_key' => '_ak_youtube', 'meta_value' => $v['id'] ) );
		if ( $exists ) {
			continue;
		}
		$id = ak_youtube_make_post( $v );
		if ( $id ) {
			$made[] = $id;
		}
	}
	update_option( 'ak_yt_seen', array_slice( $seen, -500 ), false );
	return $made;
}

function ak_youtube_make_post( $v ) {
	$cat = get_category_by_slug( 'video' );
	$cat_id = $cat ? $cat->term_id : wp_insert_category( array( 'cat_name' => 'VIDEO', 'category_nicename' => 'video' ) );
	$watch = 'https://www.youtube.com/watch?v=' . rawurlencode( $v['id'] );

	$body = '<!-- wp:embed {"url":"' . $watch . '","type":"video","providerNameSlug":"youtube","responsive":true} -->' . "\n" .
		'<figure class="wp-block-embed is-type-video is-provider-youtube wp-block-embed-youtube"><div class="wp-block-embed__wrapper">' . "\n" . $watch . "\n" .
		'</div></figure>' . "\n" . '<!-- /wp:embed -->';
	foreach ( preg_split( '/\R{2,}/', trim( $v['desc'] ) ) as $para ) {
		$para = trim( $para );
		if ( '' === $para || preg_match( '/ALL RIGHTS RESERVED|^-+$/i', $para ) ) {
			continue;
		}
		$body .= "\n\n<!-- wp:paragraph -->\n<p>" . nl2br( esc_html( $para ), false ) . "</p>\n<!-- /wp:paragraph -->";
	}

	$post_id = wp_insert_post( array(
		'post_title'    => $v['title'],
		'post_content'  => $body,
		'post_status'   => get_option( 'ak_yt_status', 'publish' ),
		'post_category' => array( $cat_id ),
		'post_date_gmt' => gmdate( 'Y-m-d H:i:s', $v['date'] ),
		'post_date'     => get_date_from_gmt( gmdate( 'Y-m-d H:i:s', $v['date'] ) ),
		'meta_input'    => array( '_ak_youtube' => $v['id'], '_ak_from_youtube' => 1 ),
	), true );
	if ( is_wp_error( $post_id ) ) {
		return 0;
	}

	// サムネイル：大きいもの（maxresdefault）がなければ hqdefault
	require_once ABSPATH . 'wp-admin/includes/media.php';
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';
	foreach ( array( 'maxresdefault', 'hqdefault' ) as $size ) {
		$att = media_sideload_image( 'https://i.ytimg.com/vi/' . rawurlencode( $v['id'] ) . '/' . $size . '.jpg', $post_id, $v['title'], 'id' );
		if ( ! is_wp_error( $att ) ) {
			set_post_thumbnail( $post_id, $att );
			break;
		}
	}
	return $post_id;
}

// 管理画面：左メニュー「YouTube」
// メニューは inc/admin.php（左メニューの「YouTube」）

function ak_youtube_page() {
	$msg = '';
	if ( isset( $_POST['ak_yt_status'] ) && check_admin_referer( 'ak_youtube' ) ) {
		update_option( 'ak_yt_status', 'draft' === $_POST['ak_yt_status'] ? 'draft' : 'publish', false );
		$msg = '保存しました。';
	}
	if ( isset( $_POST['ak_yt_run'] ) && check_admin_referer( 'ak_youtube' ) ) {
		$made = ak_youtube_sync( true );
		$msg = $made ? count( $made ) . ' 本の動画を記事にしました。' : '新しい動画はありませんでした。';
	}
	$status = get_option( 'ak_yt_status', 'publish' );
	$next = wp_next_scheduled( 'ak_youtube_sync' );
	$made = get_posts( array( 'post_status' => 'any', 'posts_per_page' => 12, 'meta_key' => '_ak_from_youtube', 'meta_value' => '1' ) );
	?>
	<div class="wrap">
		<h1>YouTube の取り込み</h1>
		<?php if ( $msg ) : ?><div class="notice notice-success"><p><?php echo esc_html( $msg ); ?></p></div><?php endif; ?>
		<p>YouTube チャンネル（外観 → カスタマイズ → ADVENTURE KING → リンク の YouTube）にアップした動画を、1時間ごとに見て記事にします。<br>
		できた記事は、アイキャッチ（サムネイル）・タイトル・本文を自由に変えられます。記事を消しても、同じ動画をもう一度取り込むことはありません。</p>
		<?php if ( $next ) : ?><p>次に見に行く時刻：<?php echo esc_html( wp_date( 'Y/m/d H:i', $next ) ); ?></p><?php endif; ?>
		<form method="post" class="ak-yt-form">
			<?php wp_nonce_field( 'ak_youtube' ); ?>
			<p><label><input type="radio" name="ak_yt_status" value="publish" <?php checked( $status, 'publish' ); ?>> すぐ公開する</label>
			<label><input type="radio" name="ak_yt_status" value="draft" <?php checked( $status, 'draft' ); ?>> 下書きにする（サムネイルなどを直してから公開）</label>
			<button class="button">保存</button></p>
			<p><button class="button button-primary" name="ak_yt_run" value="1">今すぐ取り込む</button></p>
		</form>
		<?php if ( $made ) : ?>
		<h2>YouTube から作った記事</h2>
		<p>写真を押すと記事の編集画面が開きます。右側の「アイキャッチ」で、サイトに出す写真を差し替えられます。</p>
		<ul class="ak-yt-list">
			<?php foreach ( $made as $p ) : ?>
			<li><a href="<?php echo esc_url( get_edit_post_link( $p ) ); ?>">
				<span class="ak-yt-list__img"><?php echo get_the_post_thumbnail( $p, 'medium' ); // phpcs:ignore ?></span>
				<span class="ak-yt-list__title"><?php echo esc_html( get_the_title( $p ) ); ?></span>
				<span class="ak-yt-list__meta"><?php echo esc_html( get_the_date( 'Y/m/d', $p ) . '　' . ( 'publish' === get_post_status( $p ) ? '公開中' : '下書き' ) ); ?></span>
			</a></li>
			<?php endforeach; ?>
		</ul>
		<p><a href="<?php echo esc_url( admin_url( 'edit.php?category_name=video' ) ); ?>">動画の記事をすべて見る →</a></p>
		<style>
			.ak-yt-list{display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:20px;margin:16px 0 24px;max-width:1200px}
			.ak-yt-list a{display:block;text-decoration:none;color:#1d2327;background:#fff;border:1px solid #dcdcde}
			.ak-yt-list a:hover{border-color:#2271b1}
			.ak-yt-list__img{display:block;aspect-ratio:16/9;background:#f0f0f1;overflow:hidden}
			.ak-yt-list__img img{width:100%;height:100%;object-fit:cover;display:block}
			.ak-yt-list__title{display:block;padding:10px 12px 4px;font-weight:600;line-height:1.4}
			.ak-yt-list__meta{display:block;padding:0 12px 10px;color:#646970;font-size:12px}
			.ak-yt-form{background:#fff;border:1px solid #dcdcde;padding:4px 16px;max-width:1168px}
		</style>
		<?php endif; ?>
	</div>
	<?php
}
