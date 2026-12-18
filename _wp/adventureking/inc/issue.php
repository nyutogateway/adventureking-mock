<?php
/**
 * 号（ak_issue）：雑誌の各号を、表紙（アイキャッチ）・号数・季節・表紙の人・キャッチ・カバーストーリー・購入リンクで管理する
 * ・いちばん新しい「公開」の号が「最新号」。トップの冒頭と、記事の下の購入バナーに出る
 * ・購入リンクがある号は、COVER ページの「On Sale」に並ぶ
 * ・一覧（COVER ページ）は /issue/
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'init', function () {
	register_post_type( 'ak_issue', array(
		'labels'        => array(
			'name'               => 'BACK NUMBER（号）',
			'singular_name'      => '号',
			'menu_name'          => 'BACK NUMBER',
			'add_new'            => '新しい号を追加',
			'add_new_item'       => '新しい号を追加',
			'edit_item'          => '号を編集',
			'all_items'          => '号の一覧',
			'search_items'       => '号を探す',
			'not_found'          => '号はまだありません',
			'featured_image'     => '表紙の写真',
			'set_featured_image' => '表紙の写真を選ぶ',
		),
		'public'        => true,
		'has_archive'   => 'issue',
		'rewrite'       => array( 'slug' => 'issue' ),
		'menu_position' => 6,
		'menu_icon'     => 'dashicons-book-alt',
		'supports'      => array( 'title', 'thumbnail' ),
		'show_in_rest'  => true,
	) );
} );

/** 号の項目（名前 => [ラベル, 説明, 種類]） */
function ak_issue_fields() {
	return array(
		'_ak_issue_no'  => array( '号数', '例：ISSUE 107', 'text' ),
		'_ak_season'    => array( '季節・年', '例：Summer 2026', 'text' ),
		'_ak_name'      => array( 'トップで紹介する人（英字）', '例：Kenji Sakaguchi。トップの冒頭に、カバーストーリーの記事の写真と一緒に大きく出ます', 'text' ),
		'_ak_catch'     => array( 'キャッチ', '例：知行合一な冒険野郎', 'text' ),
		'_ak_story'     => array( 'カバーストーリーの記事', 'トップの写真と「Read the Cover Story」で開く記事（なければ、表紙の画像だけを出します）', 'post' ),
		'_ak_buy'       => array( '購入リンク', 'BASE などの商品ページの URL。入れると「Buy Now」と COVER ページの On Sale に出ます', 'url' ),
	);
}

add_action( 'add_meta_boxes', function () {
	add_meta_box( 'ak_issue_box', '号の内容', 'ak_issue_box', 'ak_issue', 'normal', 'high' );
} );

function ak_issue_box( $post ) {
	wp_nonce_field( 'ak_issue_save', 'ak_issue_nonce' );
	echo '<table class="form-table" role="presentation"><tbody>';
	foreach ( ak_issue_fields() as $key => list( $label, $help, $type ) ) {
		$v = get_post_meta( $post->ID, $key, true );
		echo '<tr><th scope="row"><label for="' . esc_attr( $key ) . '">' . esc_html( $label ) . '</label></th><td>';
		if ( 'post' === $type ) {
			$posts = get_posts( array( 'posts_per_page' => 60, 'category_name' => 'interview' ) );
			echo '<select id="' . esc_attr( $key ) . '" name="' . esc_attr( $key ) . '"><option value="">（選ばない）</option>';
			foreach ( $posts as $p ) {
				echo '<option value="' . (int) $p->ID . '"' . selected( (int) $v, $p->ID, false ) . '>' . esc_html( get_the_title( $p ) ) . '</option>';
			}
			echo '</select>';
		} else {
			echo '<input class="regular-text" type="' . ( 'url' === $type ? 'url' : 'text' ) . '" id="' . esc_attr( $key ) . '" name="' . esc_attr( $key ) . '" value="' . esc_attr( $v ) . '">';
		}
		echo '<p class="description">' . esc_html( $help ) . '</p></td></tr>';
	}
	echo '</tbody></table>';
	echo '<p class="description">表紙の写真は、右の「表紙の写真」から選びます。いちばん新しい号が「最新号」になります。</p>';
}

add_action( 'save_post_ak_issue', function ( $post_id ) {
	if ( ! isset( $_POST['ak_issue_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['ak_issue_nonce'] ), 'ak_issue_save' ) ) {
		return;
	}
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	foreach ( ak_issue_fields() as $key => list( , , $type ) ) {
		$raw = isset( $_POST[ $key ] ) ? wp_unslash( $_POST[ $key ] ) : '';
		$v = 'url' === $type ? esc_url_raw( $raw ) : ( 'post' === $type ? absint( $raw ) : sanitize_text_field( $raw ) );
		update_post_meta( $post_id, $key, $v );
	}
} );

// 号の一覧（管理画面）に、表紙・号数・購入リンクの列を出す
add_filter( 'manage_ak_issue_posts_columns', function ( $cols ) {
	return array( 'cb' => $cols['cb'], 'ak_cover' => '表紙', 'title' => $cols['title'], 'ak_no' => '号数', 'ak_buy' => '購入リンク', 'date' => $cols['date'] );
} );
add_action( 'manage_ak_issue_posts_custom_column', function ( $col, $id ) {
	if ( 'ak_cover' === $col ) {
		$u = get_the_post_thumbnail_url( $id, 'thumbnail' ) ?: ak_remote_img( $id );
		echo $u ? '<img src="' . esc_url( $u ) . '" width="48" height="68" style="object-fit:cover" alt="">' : '';
	} elseif ( 'ak_no' === $col ) {
		echo esc_html( trim( get_post_meta( $id, '_ak_issue_no', true ) . ' ' . get_post_meta( $id, '_ak_season', true ) ) );
	} elseif ( 'ak_buy' === $col ) {
		echo get_post_meta( $id, '_ak_buy', true ) ? '✓' : '—';
	}
}, 10, 2 );

/** 号の中身をまとめて返す */
function ak_issue_data( $p ) {
	$p = get_post( $p );
	$story = (int) get_post_meta( $p->ID, '_ak_story', true );
	if ( ! $story && ( $slug = get_post_meta( $p->ID, '_ak_story_slug', true ) ) ) {
		// インポートでは記事の番号が変わるので、スラッグで探して番号を覚え直す
		$found = get_page_by_path( $slug, OBJECT, 'post' );
		if ( $found ) {
			$story = $found->ID;
			update_post_meta( $p->ID, '_ak_story', $story );
		}
	}
	$name =get_post_meta( $p->ID, '_ak_name', true );
	return array(
		'id'     => $p->ID,
		'title'  => get_the_title( $p ),
		'no'     => get_post_meta( $p->ID, '_ak_issue_no', true ),
		'season' => get_post_meta( $p->ID, '_ak_season', true ),
		'name'   => $name ? $name : get_the_title( $p ),
		'catch'  => get_post_meta( $p->ID, '_ak_catch', true ),
		'story'  => $story ? get_permalink( $story ) : get_post_type_archive_link( 'ak_issue' ),
		'has_story' => (bool) $story,
		'story_img' => $story ? ak_img( $story, 'full' ) : '',
		'buy'    => get_post_meta( $p->ID, '_ak_buy', true ),
		'cover'  => get_the_post_thumbnail_url( $p, 'large' ) ?: ak_remote_img( $p ),
	);
}

/** 最新号（いちばん新しい公開の号） */
function ak_latest_issue() {
	$p = get_posts( array( 'post_type' => 'ak_issue', 'posts_per_page' => 1 ) );
	return $p ? ak_issue_data( $p[0] ) : null;
}

/**
 * 1回だけの直し：ISSUE 107
 * ・号の表紙の画像は本物（Yuko Sumida Jackson）に。前は Kenji Sakaguchi の記事の写真を表紙にしていた
 * ・トップの冒頭で紹介するのは Kenji Sakaguchi（カバーストーリーの記事）のまま
 * 人が直したあとの値は触らない
 */
add_action( 'init', function () {
	// 名前などはサイトを開いたときにすぐ直す。表紙の画像の取り込み（時間がかかる）は管理画面を開いたときだけ
	if ( get_option( 'ak_fix_issue107_v2' ) || ( get_option( 'ak_fix_issue107_v2_meta' ) && ! is_admin() ) ) {
		return;
	}
	$p = get_page_by_path( 'issue-152731247', OBJECT, 'ak_issue' );
	if ( ! $p ) {
		update_option( 'ak_fix_issue107_v2', 1, false );
		return;
	}
	if ( in_array( get_post_meta( $p->ID, '_ak_name', true ), array( '', 'Yuko Sumida Jackson' ), true ) ) {
		update_post_meta( $p->ID, '_ak_name', 'Kenji Sakaguchi' );
		update_post_meta( $p->ID, '_ak_catch', '知行合一な冒険野郎' );
		update_post_meta( $p->ID, '_ak_story_slug', 'kenji-sakaguchi' );
	}
	update_option( 'ak_fix_issue107_v2_meta', 1, false );
	if ( ! is_admin() ) {
		return;
	}
	update_option( 'ak_fix_issue107_v2', 1, false );
	$thumb = get_post_thumbnail_id( $p );
	if ( $thumb && false === strpos( (string) get_attached_file( $thumb ), 'web1' ) ) {
		return; // 別の写真に差し替え済み
	}
	delete_post_thumbnail( $p ); // 取り込めなくても、元の表紙（ストアの画像）が出るように
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';
	$id = media_sideload_image( 'https://baseec-img-mng.akamaized.net/images/item/origin/bb62c2e4e4fc02b0f8be01c36e1e6c70.png', $p->ID, 'ISSUE 107 表紙', 'id' );
	if ( ! is_wp_error( $id ) ) {
		set_post_thumbnail( $p, $id );
	}
} );
