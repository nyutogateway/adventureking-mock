<?php
/**
 * 管理画面をわかりやすく
 * ・左メニュー：INTERVIEW／TRAVEL／COLUMN／VIDEO／号 を別々に（中身はどれも記事。カテゴリーで分けて見せる）
 * ・使わないコメントはメニューから外す
 * ・ダッシュボードに「よく使う操作」のボタン
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// 「投稿」を「記事」と呼ぶ
add_filter( 'post_type_labels_post', function ( $l ) {
	$map = array(
		'name'                  => '記事',
		'singular_name'         => '記事',
		'menu_name'             => '記事',
		'name_admin_bar'        => '記事',
		'all_items'             => '記事一覧',
		'add_new'               => '記事を書く',
		'add_new_item'          => '記事を書く',
		'edit_item'             => '記事を編集',
		'new_item'              => '新しい記事',
		'view_item'             => '記事を見る',
		'search_items'          => '記事を検索',
		'not_found'             => '記事はありません',
		'not_found_in_trash'    => 'ゴミ箱に記事はありません',
		'featured_image'        => 'アイキャッチ（一覧・トップに出る写真）',
		'set_featured_image'    => '写真を選ぶ',
		'remove_featured_image' => '写真を外す',
		'use_featured_image'    => 'この写真を使う',
	);
	foreach ( $map as $k => $v ) {
		$l->$k = $v;
	}
	return $l;
} );

/** 管理画面の区分（カテゴリーのスラッグ → メニューの名前・アイコン） */
function ak_sections() {
	return array(
		'interview' => array( 'INTERVIEW', 'インタビュー', 'dashicons-microphone' ),
		'travel'    => array( 'TRAVEL', '旅', 'dashicons-airplane' ),
		'column'    => array( 'COLUMN', 'コラム', 'dashicons-edit-page' ),
		'video'     => array( 'VIDEO', '映像', 'dashicons-video-alt3' ),
	);
}

/** いま開いている画面の区分（一覧・新規・編集） */
function ak_current_section() {
	$secs = ak_sections();
	foreach ( array( 'category_name', 'ak_section' ) as $k ) {
		if ( isset( $_GET[ $k ] ) && isset( $secs[ $_GET[ $k ] ] ) ) { // phpcs:ignore
			return sanitize_key( $_GET[ $k ] ); // phpcs:ignore
		}
	}
	$id = isset( $_GET['post'] ) ? (int) $_GET['post'] : 0; // phpcs:ignore
	if ( $id && 'post' === get_post_type( $id ) ) {
		$g = ak_group( $id );
		if ( isset( $secs[ $g ] ) ) {
			return $g;
		}
		foreach ( get_the_category( $id ) as $c ) {
			if ( isset( $secs[ $c->slug ] ) ) {
				return $c->slug;
			}
		}
	}
	return '';
}

add_action( 'admin_menu', function () {
	// 区分ごとのメニュー（中身は「記事」。一覧はその区分だけ、新しく書くとその区分が付いた状態で始まる）
	$pos = 4.1;
	foreach ( ak_sections() as $slug => $s ) {
		$list = 'edit.php?category_name=' . $slug;
		add_menu_page( $s[0], $s[0] . '<span class="ak-ja">' . $s[1] . '</span>', 'edit_posts', $list, '', $s[2], (string) $pos );
		add_submenu_page( $list, $s[0], $s[1] . 'の一覧', 'edit_posts', $list );
		add_submenu_page( $list, $s[0], '新しく書く', 'edit_posts', 'post-new.php?ak_section=' . $slug );
		$pos += 0.1;
	}
	// VIDEO の中に YouTube の取り込み
	// （画面そのものは親なしで登録し、VIDEO メニューにはリンクだけ置く。
	//   VIDEO の親は「記事一覧の URL」なので、そこに直接ぶら下げると WordPress 7.2 以降で「ページが存在しません」になる）
	add_submenu_page( '', 'YouTube の取り込み', 'YouTube の取り込み', 'publish_posts', 'ak-youtube', 'ak_youtube_page' );
	global $submenu;
	if ( current_user_can( 'publish_posts' ) ) {
		$submenu['edit.php?category_name=video'][] = array( 'YouTube の取り込み', 'publish_posts', 'admin.php?page=ak-youtube', 'YouTube の取り込み' ); // phpcs:ignore
	}

	// 「記事」（全部まとめた一覧）は下へ。名前も「すべての記事」に
	global $menu;
	foreach ( $menu as $k => $m ) {
		if ( 'edit.php' === $m[2] ) {
			$menu[ $k ][0] = 'すべての記事'; // phpcs:ignore
		}
		if ( 'edit.php?post_type=ak_issue' === $m[2] ) {
			$menu[ $k ][0] = 'BACK NUMBER<span class="ak-ja">号・表紙・購入</span>'; // phpcs:ignore
		}
	}

	// お知らせの帯・SNS とストアのリンク（カスタマイズの ADVENTURE KING を直接開く）
	add_menu_page( 'お知らせ・リンク', 'お知らせ・リンク', 'edit_theme_options', 'customize.php?autofocus[panel]=ak', '', 'dashicons-megaphone', 8 );

	// 元のサイトの写真の取り込み（メディアの中）
	add_submenu_page( 'upload.php', '元サイトの写真を取り込む', '元サイトの写真を取り込む', 'upload_files', 'ak-thumbs', 'ak_thumbs_page' );

	// コメントは使わない
	remove_menu_page( 'edit-comments.php' );
}, 9 );

// 区分の画面を開いているとき、左メニューのその区分を光らせる
add_filter( 'parent_file', function ( $parent ) {
	global $submenu_file, $pagenow;
	$sec = ak_current_section();
	if ( 'admin.php' === $pagenow && isset( $_GET['page'] ) && 'ak-youtube' === $_GET['page'] ) { // phpcs:ignore
		$submenu_file = 'admin.php?page=ak-youtube'; // phpcs:ignore
		return 'edit.php?category_name=video';
	}
	if ( ! $sec || ! in_array( $pagenow, array( 'edit.php', 'post.php', 'post-new.php' ), true ) ) {
		return $parent;
	}
	$submenu_file = 'post-new.php' === $pagenow ? 'post-new.php?ak_section=' . $sec : 'edit.php?category_name=' . $sec; // phpcs:ignore
	return 'edit.php?category_name=' . $sec;
} );

// 区分の画面では、見出しやボタンも区分の名前に（「記事を書く」→「INTERVIEW を書く」）
foreach ( array( 'load-edit.php', 'load-post.php', 'load-post-new.php' ) as $hook ) {
	add_action( $hook, function () {
		$sec = ak_current_section();
		if ( ! $sec ) {
			return;
		}
		$s = ak_sections()[ $sec ];
		$l = get_post_type_object( 'post' )->labels;
		$l->name = $s[0] . '（' . $s[1] . '）';
		$l->add_new = '新しく書く';
		$l->add_new_item = $s[0] . ' を書く';
		$l->edit_item = $s[0] . ' を編集';
		// 一覧の「新しく書く」ボタンも、その区分が付いた状態で始まるように
		add_filter( 'admin_url', function ( $url, $path ) use ( $sec ) {
			return 'post-new.php' === $path ? add_query_arg( 'ak_section', $sec, $url ) : $url;
		}, 10, 2 );
	} );
}

// 区分のメニューから新しく書くと、最初からそのカテゴリーが付いている
add_action( 'wp_insert_post', function ( $id, $post ) {
	if ( 'auto-draft' !== $post->post_status || 'post' !== $post->post_type || empty( $_GET['ak_section'] ) ) { // phpcs:ignore
		return;
	}
	$cat = get_category_by_slug( sanitize_key( $_GET['ak_section'] ) ); // phpcs:ignore
	if ( $cat ) {
		wp_set_post_categories( $id, array( $cat->term_id ) );
	}
}, 10, 2 );

// メニューの日本語の小さな添え字
add_action( 'admin_head', function () {
	echo '<style>#adminmenu .ak-ja{display:block;font-size:11px;opacity:.65;line-height:1.3}</style>';
} );

// 並び：ダッシュボード／INTERVIEW・TRAVEL・COLUMN・VIDEO・号／お知らせ・メディア・固定ページ・すべての記事／外観…
add_filter( 'custom_menu_order', '__return_true' );
add_filter( 'menu_order', function () {
	$order = array( 'index.php', 'separator1' );
	foreach ( array_keys( ak_sections() ) as $slug ) {
		$order[] = 'edit.php?category_name=' . $slug;
	}
	return array_merge( $order, array(
		'edit.php?post_type=ak_issue',
		'separator2',
		'customize.php?autofocus[panel]=ak',
		'upload.php',
		'edit.php?post_type=page',
		'edit.php',
		'separator-last',
		'themes.php',
		'plugins.php',
		'users.php',
		'tools.php',
		'options-general.php',
	) );
} );

// 上のバーのコメントも外す
add_action( 'admin_bar_menu', function ( $bar ) {
	$bar->remove_node( 'comments' );
}, 999 );

// ダッシュボード：よく使う操作
add_action( 'wp_dashboard_setup', function () {
	wp_add_dashboard_widget( 'ak_shortcuts', 'ADVENTURE KING — よく使う操作', function () {
		$issue = get_posts( array( 'post_type' => 'ak_issue', 'posts_per_page' => 1 ) );
		$links = array(
			array( admin_url( 'post-new.php?ak_section=interview' ), 'INTERVIEW を書く', '写真・対談・見出しを入れて記事を作る' ),
			array( admin_url( 'post-new.php?ak_section=travel' ), 'TRAVEL を書く', '' ),
			array( admin_url( 'post-new.php?ak_section=column' ), 'COLUMN を書く', '' ),
			array( admin_url( 'post-new.php?post_type=ak_issue' ), '新しい号を追加', 'BACK NUMBER に表紙・号数・購入リンクを入れる。いちばん新しい号がトップに出る' ),
			array( $issue ? get_edit_post_link( $issue[0] ) : admin_url( 'edit.php?post_type=ak_issue' ), '最新号を直す', $issue ? get_the_title( $issue[0] ) : '' ),
			array( admin_url( 'admin.php?page=ak-youtube' ), 'YouTube を取り込む', 'アップした動画は1時間ごとに自動で VIDEO の記事になる' ),
			array( admin_url( 'customize.php?autofocus[section]=ak_notice' ), 'お知らせの帯を変える', 'トップの上に出る一行のお知らせ' ),
			array( home_url( '/' ), 'サイトを見る', '' ),
		);
		echo '<ul class="ak-shortcuts">';
		foreach ( $links as $l ) {
			echo '<li><a class="button' . ( 'サイトを見る' === $l[1] ? '' : ' button-primary' ) . '" href="' . esc_url( $l[0] ) . '">' . esc_html( $l[1] ) . '</a>' .
				( $l[2] ? '<span>' . esc_html( $l[2] ) . '</span>' : '' ) . '</li>';
		}
		echo '</ul><style>.ak-shortcuts li{display:flex;align-items:center;gap:12px;margin:0 0 10px}.ak-shortcuts .button{flex:0 0 170px;text-align:center}.ak-shortcuts span{color:#50575e}</style>';
	} );
	// 使わない枠を外す（クイックドラフト・WordPress のニュース・ようこそ）
	remove_meta_box( 'dashboard_quick_press', 'dashboard', 'side' );
	remove_meta_box( 'dashboard_primary', 'dashboard', 'side' );
	remove_action( 'welcome_panel', 'wp_welcome_panel' );
	// いちばん上に出す
	global $wp_meta_boxes;
	$w = $wp_meta_boxes['dashboard']['normal']['core'];
	$mine = array( 'ak_shortcuts' => $w['ak_shortcuts'] );
	unset( $w['ak_shortcuts'] );
	$wp_meta_boxes['dashboard']['normal']['core'] = array_merge( $mine, $w );
} );

// 記事の一覧：写真の列を足し、使わない列（作成者・タグ・コメント）を外す
add_filter( 'manage_post_posts_columns', function ( $cols ) {
	unset( $cols['author'], $cols['tags'], $cols['comments'] );
	return array_slice( $cols, 0, 1, true ) + array( 'ak_thumb' => '写真' ) + array_slice( $cols, 1, null, true );
} );
add_action( 'manage_post_posts_custom_column', function ( $col, $id ) {
	if ( 'ak_thumb' === $col ) {
		echo '<img src="' . esc_url( ak_img( $id, 'thumbnail' ) ) . '" alt="" style="width:80px;height:54px;object-fit:cover;display:block">';
	}
}, 10, 2 );
add_action( 'admin_head-edit.php', function () {
	echo '<style>.column-ak_thumb{width:90px}</style>';
} );

// 区分の一覧では「すべて・公開済み」などの件数（全記事の数）を出さない
add_filter( 'views_edit-post', function ( $views ) {
	return ak_current_section() ? array() : $views;
} );
