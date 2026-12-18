<?php
/**
 * 表示の部品（モックの build.py の部品と同じ HTML を出す）
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** 矢印のアイコン */
function ak_arrow( $size = 16 ) {
	return '<svg width="' . (int) $size . '" height="' . (int) $size . '" aria-hidden="true"><use href="#i-arrow"/></svg>';
}

/** 段の見出し（INTERVIEW など。右に線と View all） */
function ak_ed_head( $title, $more = '', $hid = '', $more_label = 'View all' ) {
	$m = $more ? '<a class="ed-head__more" href="' . esc_url( $more ) . '">' . esc_html( $more_label ) . '</a>' : '';
	$i = $hid ? ' id="' . esc_attr( $hid ) . '"' : '';
	return '<header class="ed-head ed-head--rule"><h2 class="ed-head__title"' . $i . '>' . esc_html( $title ) . '</h2>' . $m . '</header>';
}

/** カテゴリ（スラッグ）へのリンク。なければトップ */
function ak_cat_url( $slug ) {
	$c = get_category_by_slug( $slug );
	return $c ? get_category_link( $c ) : home_url( '/' );
}

/** 記事の大きな区分：interview / travel / column（親カテゴリまでたどる） */
function ak_group( $post = null ) {
	$post = get_post( $post );
	foreach ( get_the_category( $post->ID ) as $c ) {
		$ids = array_merge( array( $c->term_id ), get_ancestors( $c->term_id, 'category' ) );
		foreach ( $ids as $id ) {
			$t = get_term( $id, 'category' );
			if ( $t && in_array( $t->slug, array( 'interview', 'travel', 'column' ), true ) ) {
				return $t->slug;
			}
		}
	}
	return '';
}

/** カードに出すカテゴリ名（ADVENTURE JAPAN → Adventure Japan。日本語はそのまま） */
function ak_label( $post = null ) {
	$cats = get_the_category( get_post( $post )->ID );
	if ( ! $cats ) {
		return 'Article';
	}
	$n = $cats[0]->name;
	return preg_match( '/^[\x20-\x7e]+$/', $n ) ? ucwords( strtolower( $n ) ) : $n;
}

/** 副題（抜粋の1行目） */
function ak_sub( $post = null ) {
	$post = get_post( $post );
	$s = trim( (string) $post->post_excerpt );
	if ( '' === $s ) {
		return '';
	}
	$lines = preg_split( '/\R/', $s );
	return trim( $lines[0] );
}

/** アイキャッチの URL（なければ本文の最初の写真） */
function ak_img( $post = null, $size = 'large' ) {
	$post = get_post( $post );
	$u = get_the_post_thumbnail_url( $post, $size );
	if ( $u ) {
		return $u;
	}
	$u = ak_remote_img( $post );
	if ( $u ) {
		return $u;
	}
	if ( preg_match( '/<img[^>]+src="([^"]+)"/', $post->post_content, $m ) ) {
		return $m[1];
	}
	return AK_URI . '/assets/img/noimage.png';
}

/** 写真の上に文字を重ねたカード（一覧・Related・検索） */
function ak_piece( $post = null, $label = null, $attrs = '' ) {
	$post = get_post( $post );
	$sub = ak_sub( $post );
	return '<a class="piece rhythm__item piece--overlay" href="' . esc_url( get_permalink( $post ) ) . '"' . $attrs . '>' .
		'<figure class="piece__media"><img src="' . esc_url( ak_img( $post ) ) . '" alt="" loading="lazy"></figure>' .
		'<div class="piece__cap"><p class="piece__meta"><span>' . esc_html( $label ?? ak_label( $post ) ) . '</span></p>' .
		'<h3 class="piece__title">' . esc_html( get_the_title( $post ) ) . '</h3>' .
		( $sub ? '<p class="piece__sub">' . esc_html( $sub ) . '</p>' : '' ) . '</div></a>';
}

/** 区分（interview など）の記事を新しい順に */
function ak_posts_in( $group, $n = 8, $exclude = array() ) {
	return get_posts( array(
		'category_name'       => $group,
		'posts_per_page'      => $n,
		'post__not_in'        => $exclude,
		'ignore_sticky_posts' => true,
	) );
}

/** 区分の Pick Up（「トップで大きく見せる」に印を付けた最新の記事。なければ最新） */
function ak_pickup( $group ) {
	$p = get_posts( array(
		'category_name'  => $group,
		'posts_per_page' => 1,
		'meta_key'       => '_ak_pickup',
		'meta_value'     => '1',
	) );
	if ( $p ) {
		return $p[0];
	}
	$p = ak_posts_in( $group, 1 );
	return $p ? $p[0] : null;
}

/** 一覧ページのセクション番号（扉の柱に出す） */
function ak_section_no( $slug ) {
	$no = array( 'interview' => '01', 'travel' => '02', 'column' => '03', 'video' => '04', 'cover' => '06' );
	return $no[ $slug ] ?? '';
}

/** 一覧の扉：雑誌の特集の最初の見開き（左に写真、右に紙面と最新4本） */
function ak_mag_opener( $title, $ja, $slug, $img, $latest, $tabs = '', $wide = false ) {
	$rows = '';
	foreach ( array_slice( $latest, 0, 4 ) as $i => $p ) {
		$href = is_array( $p ) ? ( $p['href'] ? $p['href'] : 'https://www.youtube.com/watch?v=' . rawurlencode( $p['id'] ) ) : get_permalink( $p );
		$name = is_array( $p ) ? $p['title'] : get_the_title( $p );
		$rows .= '<li><a class="mag-open__link" href="' . esc_url( $href ) . '"' . ( is_array( $p ) && ! $p['href'] ? ' target="_blank" rel="noopener"' : '' ) . '>' .
			'<span class="mag-open__no">' . sprintf( '%02d', $i + 1 ) . '</span>' .
			'<span class="mag-open__item">' . esc_html( $name ) . '</span>' .
			'<svg class="mag-open__arrow" width="16" height="16" aria-hidden="true"><use href="#i-arrow"/></svg></a></li>';
	}
	$toc = $rows ? '<div class="mag-open__toc"><p class="mag-open__toc-label">Latest</p><ol>' . $rows . '</ol></div>' : '';
	$len = max( 4, mb_strlen( $title ) );
	return '<section class="list-head list-head--mag"><div class="container">' .
		'<div class="mag-open">' .
		'<figure class="mag-open__photo' . ( $wide ? ' mag-open__photo--wide' : '' ) . '"><img src="' . esc_url( $img ) . '" alt=""></figure>' .
		'<div class="mag-open__page" style="--len: ' . (int) $len . '">' .
		'<p class="mag-open__run"><span>ADVENTURE KING</span></p>' .
		'<div class="mag-open__head">' .
		'<h1 class="mag-open__title">' . esc_html( $title ) . '</h1></div>' .
		$toc . '</div></div>' .
		'<div class="list-head__bar"><ol class="breadcrumb"><li><a href="' . esc_url( home_url( '/' ) ) . '">HOME</a></li><li>' . esc_html( $title ) . '</li></ol>' . $tabs . '</div>' .
		'<span id="list-top" class="list-top"></span>' .
		'</div></section>';
}

/** 文字だけの扉（検索・COVER など） */
function ak_plain_opener( $title ) {
	return '<section class="list-head"><div class="container">' .
		'<div class="list-head__opener list-head__opener--plain" style="--len: ' . (int) max( 4, mb_strlen( $title ) ) . '"><div class="list-head__text"><h1 class="list-head__title">' . esc_html( $title ) . '</h1></div></div>' .
		'<div class="list-head__bar"><ol class="breadcrumb"><li><a href="' . esc_url( home_url( '/' ) ) . '">HOME</a></li><li>' . esc_html( $title ) . '</li></ol></div>' .
		'</div></section>';
}

/** 最新号の購入バナー（記事の下） */
function ak_buy_banner() {
	$i = ak_latest_issue();
	if ( ! $i ) {
		return '';
	}
	$href = $i['has_story'] ? $i['story'] : ( $i['buy'] ? $i['buy'] : $i['story'] );
	$ext = ! $i['has_story'] && $i['buy'];
	return '<aside class="buy-banner" aria-labelledby="buy-banner-title"><div class="buy-banner__inner container">' .
		'<a class="buy-banner__cover issue-cover" href="' . esc_url( $href ) . '"' . ( $ext ? ' target="_blank" rel="noopener"' : '' ) . '>' .
		'<img class="issue-cover__photo" src="' . esc_url( $i['cover'] ) . '" alt="最新号の表紙" loading="lazy"></a>' .
		'<div class="buy-banner__text">' .
		'<p class="buy-banner__label"><span class="buy-banner__en">Now on Sale</span><span>最新号 発売中</span></p>' .
		'<h2 class="buy-banner__title" id="buy-banner-title">' . esc_html( $i['name'] ) . '</h2>' .
		( $i['catch'] ? '<p class="buy-banner__sub">' . esc_html( $i['catch'] ) . '</p>' : '' ) .
		'<p class="buy-banner__note">全国の書店にて発売中</p>' .
		'<p class="buy-banner__links">' .
		( $i['buy'] ? '<a class="buy-banner__btn" href="' . esc_url( $i['buy'] ) . '" target="_blank" rel="noopener">Buy Now</a>' : '' ) .
		( $i['has_story'] ? '<a class="buy-banner__btn buy-banner__btn--line" href="' . esc_url( $i['story'] ) . '">Cover Story</a>' : '' ) . '</p>' .
		'</div></div></aside>';
}

/** 記事の右の列：最新4本と Pick Up */
function ak_side() {
	$latest = get_posts( array( 'posts_per_page' => 4, 'ignore_sticky_posts' => true ) );
	$picks = get_posts( array( 'posts_per_page' => 5, 'meta_key' => '_ak_pickup', 'meta_value' => '1' ) );
	if ( ! $picks ) {
		$picks = get_posts( array( 'posts_per_page' => 5, 'orderby' => 'rand' ) );
	}
	$row = function ( $p, $tag ) {
		return '<li><a class="row row--small" href="' . esc_url( get_permalink( $p ) ) . '">' .
			'<figure class="row__media"><img src="' . esc_url( ak_img( $p, 'medium' ) ) . '" alt="" loading="lazy"></figure>' .
			'<div class="row__body">' . ( $tag ? '<p class="row__meta"><span class="tag">' . esc_html( strtoupper( ak_label( $p ) ) ) . '</span></p>' : '' ) .
			'<h3 class="row__title">' . esc_html( get_the_title( $p ) ) . '</h3></div></a></li>';
	};
	$a = implode( '', array_map( fn( $p ) => $row( $p, true ), $latest ) );
	$b = implode( '', array_map( fn( $p ) => $row( $p, false ), $picks ) );
	return '<aside class="post-side">' .
		'<div class="post-side__block"><h2 class="post-side__title">LATEST</h2><ol class="latest-list">' . $a . '</ol></div>' .
		'<div class="post-side__block"><h2 class="post-side__title">PICK UP</h2><ul class="latest-list">' . $b . '</ul></div>' .
		'</aside>';
}

/** 前後の記事（同じ区分の中で。写真つき） */
function ak_pager( $post = null ) {
	$post = get_post( $post );
	$g = ak_group( $post );
	$in_same = (bool) $g;
	$prev = get_adjacent_post( $in_same, '', true );
	$next = get_adjacent_post( $in_same, '', false );
	$one = function ( $p, $dir, $cls ) {
		if ( ! $p ) {
			return '<span class="pager__item ' . $cls . ' is-empty"></span>';
		}
		return '<a class="pager__item ' . $cls . '" href="' . esc_url( get_permalink( $p ) ) . '">' .
			'<figure class="pager__media"><img src="' . esc_url( ak_img( $p, 'medium' ) ) . '" alt="" loading="lazy"></figure>' .
			'<span class="pager__text"><span class="pager__dir">' . $dir . '</span><span class="pager__title">' . esc_html( get_the_title( $p ) ) . '</span></span></a>';
	};
	$back = $g ? ak_cat_url( $g ) : home_url( '/' );
	$back_label = $g ? strtoupper( $g ) . ' 一覧へ' : 'TOP へ';
	return '<nav class="pager" aria-label="前後の記事">' . $one( $prev, 'PREV', 'pager__item--prev' ) .
		'<a class="pager__back" href="' . esc_url( $back ) . '">' . esc_html( $back_label ) . '</a>' .
		$one( $next, 'NEXT', 'pager__item--next' ) . '</nav>';
}

/** あわせて読みたい（同じ区分の新しい3本） */
function ak_related( $post = null ) {
	$post = get_post( $post );
	$g = ak_group( $post );
	$items = $g ? ak_posts_in( $g, 3, array( $post->ID ) ) : get_posts( array( 'posts_per_page' => 3, 'post__not_in' => array( $post->ID ) ) );
	if ( ! $items ) {
		return '';
	}
	return '<section class="ed-section related" aria-labelledby="related-title"><div class="container">' .
		ak_ed_head( 'Related', '', 'related-title' ) .
		'<div class="rhythm">' . implode( '', array_map( 'ak_piece', $items ) ) . '</div></div></section>';
}

/**
 * 映像の一覧（新しい順）
 * ・YouTube チャンネルの新着（フィードを1時間ごとに読む。アップすれば自動で出る。記事がなければ YouTube のタイトルと写真）
 * ・投稿の「YouTube の ID」に入れた記事（記事のタイトル・写真・リンクで出る）
 * 同じ動画は記事のほうを優先する。各項目は id・title・href・img・date の配列
 */
function ak_videos( $n = 12 ) {
	$list = array();
	foreach ( get_posts( array( 'posts_per_page' => 100, 'meta_key' => '_ak_youtube', 'meta_compare' => '!=', 'meta_value' => '' ) ) as $p ) {
		if ( 'column' === ak_group( $p ) ) {
			continue; // コラムに貼ってあるのは他の人の音楽の YouTube なので、映像には出さない
		}
		$id = get_post_meta( $p->ID, '_ak_youtube', true );
		$list[ $id ] = array( 'id' => $id, 'title' => get_the_title( $p ), 'href' => get_permalink( $p ), 'img' => ak_img( $p ), 'date' => get_post_time( 'U', true, $p ), 'thumb' => (int) get_post_thumbnail_id( $p ), 'post' => $p->ID );
	}
	foreach ( ak_youtube_feed() as $v ) {
		if ( isset( $list[ $v['id'] ] ) ) {
			$list[ $v['id'] ]['date'] = max( $list[ $v['id'] ]['date'], $v['date'] );
		} else {
			$list[ $v['id'] ] = $v;
		}
	}
	usort( $list, function ( $a, $b ) {
		return $b['date'] <=> $a['date'];
	} );
	return array_slice( $list, 0, $n );
}

/** YouTube チャンネルの新着（最大15本。カスタマイズの YouTube の URL からチャンネルを読む。1時間とっておく） */
function ak_youtube_feed() {
	if ( ! preg_match( '~(UC[\w-]{22})~', ak_opt( 'youtube' ), $m ) ) {
		return array();
	}
	$key = 'ak_yt_' . $m[1];
	$cached = get_transient( $key );
	if ( false !== $cached ) {
		return $cached;
	}
	$out = array();
	$res = wp_remote_get( 'https://www.youtube.com/feeds/videos.xml?channel_id=' . $m[1], array( 'timeout' => 8 ) );
	$body = is_wp_error( $res ) ? '' : wp_remote_retrieve_body( $res );
	if ( $body && preg_match_all( '~<entry>(.*?)</entry>~s', $body, $entries ) ) {
		foreach ( $entries[1] as $e ) {
			if ( ! preg_match( '~<yt:videoId>([^<]+)</yt:videoId>~', $e, $id ) || false !== strpos( $e, '/shorts/' ) ) {
				continue;
			}
			preg_match( '~<title>([^<]*)</title>~', $e, $t );
			preg_match( '~<published>([^<]+)</published>~', $e, $d );
			preg_match( '~<media:description>(.*?)</media:description>~s', $e, $ds );
			$out[] = array(
				'id'    => $id[1],
				'title' => html_entity_decode( $t[1] ?? '', ENT_QUOTES | ENT_XML1, 'UTF-8' ),
				'href'  => '',
				'img'   => 'https://i.ytimg.com/vi/' . rawurlencode( $id[1] ) . '/hqdefault.jpg',
				'date'  => strtotime( $d[1] ?? 'now' ),
				'desc'  => html_entity_decode( $ds[1] ?? '', ENT_QUOTES | ENT_XML1, 'UTF-8' ),
			);
		}
	}
	// 読めなかったときは10分後にもう一度
	set_transient( $key, $out, $out ? HOUR_IN_SECONDS : 10 * MINUTE_IN_SECONDS );
	return $out;
}

/** 映像のサムネイル（押すとポップアップで再生。video-modal.js） */
/** 動画の写真が横長か（縦長の枠に入れると左右が切れるもの） */
function ak_is_wide_img( $v ) {
	if ( ! empty( $v['thumb'] ) ) {
		$m = wp_get_attachment_metadata( $v['thumb'] );
		if ( ! empty( $m['width'] ) && ! empty( $m['height'] ) ) {
			return $m['width'] > $m['height'];
		}
	}
	return false !== strpos( (string) $v['img'], 'ytimg.com/' );
}

function ak_video_thumb( $v, $dup = false ) {
	$hide = $dup ? ' aria-hidden="true"' : '';
	$tab = $dup ? ' tabindex="-1"' : '';
	return '<li' . $hide . '><button type="button" class="video-thumb" data-modal-video data-yt="' . esc_attr( $v['id'] ) . '"' . $tab .
		' data-title="' . esc_attr( $v['title'] ) . '"' . ( $v['href'] ? ' data-href="' . esc_url( $v['href'] ) . '"' : '' ) . '>' .
		'<span class="video-thumb__media' . ( ak_is_wide_img( $v ) ? ' video-thumb__media--wide' : '' ) . '"><img src="' . esc_url( $v['img'] ) . '" alt="" loading="lazy" onload="if(this.naturalWidth>this.naturalHeight)this.parentNode.classList.add(\'video-thumb__media--wide\')">' .
		'<span class="video-thumb__tag" aria-hidden="true">Play</span></span>' .
		'<span class="video-thumb__title">' . esc_html( $v['title'] ) . '</span></button></li>';
}
