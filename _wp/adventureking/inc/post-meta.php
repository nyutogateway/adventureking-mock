<?php
/**
 * 投稿の編集画面に「ADVENTURE KING の表示」ボックスを足す
 * ・トップで大きく見せる（Pick Up）：INTERVIEW・TRAVEL・COLUMN の段の右の大きな記事と、記事の右の列の PICK UP に出る
 * ・Pick Up のラベル：大きな記事の上に出る小さな文字（例：Pick Up Interview）
 * ・YouTube の ID：入れるとトップの VIDEO と「映像」ページに並び、押すとその場で再生
 * 副題は「抜粋」に入れます（カードの題名の下に出ます）
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'init', function () {
	foreach ( array( '_ak_pickup' => 'string', '_ak_pickup_label' => 'string', '_ak_youtube' => 'string' ) as $k => $t ) {
		register_post_meta( 'post', $k, array(
			'type'          => $t,
			'single'        => true,
			'show_in_rest'  => false,
			'auth_callback' => fn() => current_user_can( 'edit_posts' ),
		) );
	}
	// 副題は抜粋に入れるので、抜粋の欄を出しておく
	add_post_type_support( 'post', 'excerpt' );
} );

add_action( 'add_meta_boxes', function () {
	add_meta_box( 'ak_post_box', 'ADVENTURE KING の表示', 'ak_post_box', 'post', 'side', 'high' );
} );

function ak_post_box( $post ) {
	wp_nonce_field( 'ak_post_save', 'ak_post_nonce' );
	$pick = get_post_meta( $post->ID, '_ak_pickup', true );
	$label = get_post_meta( $post->ID, '_ak_pickup_label', true );
	$yt = get_post_meta( $post->ID, '_ak_youtube', true );
	echo '<p><label><input type="checkbox" name="_ak_pickup" value="1"' . checked( $pick, '1', false ) . '> トップで大きく見せる（Pick Up）</label></p>';
	echo '<p><label for="_ak_pickup_label">Pick Up のラベル</label><br><input class="widefat" type="text" id="_ak_pickup_label" name="_ak_pickup_label" value="' . esc_attr( $label ) . '" placeholder="例：Pick Up Interview"></p>';
	echo '<p><label for="_ak_youtube">YouTube の ID</label><br><input class="widefat" type="text" id="_ak_youtube" name="_ak_youtube" value="' . esc_attr( $yt ) . '" placeholder="例：Zg4sXfF3gcg"></p>';
	echo '<p class="description">YouTube の URL の「v=」のあとの11文字です。入れると、トップの VIDEO と「映像」ページに並びます。副題は「抜粋」に入れます。</p>';
}

add_action( 'save_post_post', function ( $post_id ) {
	if ( ! isset( $_POST['ak_post_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['ak_post_nonce'] ), 'ak_post_save' ) ) {
		return;
	}
	if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	update_post_meta( $post_id, '_ak_pickup', empty( $_POST['_ak_pickup'] ) ? '' : '1' );
	update_post_meta( $post_id, '_ak_pickup_label', sanitize_text_field( wp_unslash( $_POST['_ak_pickup_label'] ?? '' ) ) );
	$yt = sanitize_text_field( wp_unslash( $_POST['_ak_youtube'] ?? '' ) );
	// URL を貼られたときも、ID だけ取り出す
	if ( preg_match( '~(?:v=|youtu\.be/|embed/)([\w-]{11})~', $yt, $m ) ) {
		$yt = $m[1];
	}
	update_post_meta( $post_id, '_ak_youtube', $yt );
} );

// 投稿一覧（管理画面）に Pick Up と映像の印を出す
add_filter( 'manage_post_posts_columns', function ( $cols ) {
	$cols['ak_flags'] = '表示';
	return $cols;
} );
add_action( 'manage_post_posts_custom_column', function ( $col, $id ) {
	if ( 'ak_flags' !== $col ) {
		return;
	}
	$f = array();
	if ( get_post_meta( $id, '_ak_pickup', true ) ) {
		$f[] = 'Pick Up';
	}
	if ( get_post_meta( $id, '_ak_youtube', true ) ) {
		$f[] = '映像';
	}
	echo esc_html( $f ? implode( ' / ', $f ) : '—' );
}, 10, 2 );
