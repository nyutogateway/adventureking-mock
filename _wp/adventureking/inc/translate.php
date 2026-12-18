<?php
/**
 * 記事の英語版（DeepL で自動翻訳 → 管理画面で手直しできる）
 * ・記事を保存すると、題名・副題・本文を英訳して記事に保存する（少しあとに裏で。保存は待たせない）
 * ・英語版を手で直した記事は、次から自動翻訳で上書きしない
 * ・「すべての記事 → 英語の自動翻訳」で、DeepL のキーを入れる・まだ英語がない記事をまとめて訳す
 * ・サイトの EN 表示では、英語版がある記事は題名・副題・本文を英語に差し替える（lang.js）
 *
 * 記事に保存するもの：_ak_en_title / _ak_en_sub / _ak_en_body（本文の HTML）/
 *   _ak_en_src（訳したときの日本語の指紋。日本語が変わったら訳し直す）/ _ak_en_manual（手直し済み）/ _ak_en_date
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function ak_deepl_key() {
	return trim( (string) get_option( 'ak_deepl_key', '' ) );
}

/** 無料プランのキーは「:fx」で終わる。それで送り先が変わる */
function ak_deepl_url( $path ) {
	$host = ':fx' === substr( ak_deepl_key(), -3 ) ? 'https://api-free.deepl.com' : 'https://api.deepl.com';
	return $host . $path;
}

/**
 * 文をまとめて英訳する。失敗したら WP_Error（456 は今月の文字数を使い切ったとき）
 *
 * @param string[] $texts 訳す文（HTML でもよい）
 * @return string[]|WP_Error
 */
function ak_deepl( $texts ) {
	if ( ! ak_deepl_key() ) {
		return new WP_Error( 'ak_no_key', 'DeepL のキーが入っていません' );
	}
	$res = wp_remote_post( ak_deepl_url( '/v2/translate' ), array(
		'timeout' => 60,
		'headers' => array( 'Authorization' => 'DeepL-Auth-Key ' . ak_deepl_key(), 'Content-Type' => 'application/json' ),
		'body'    => wp_json_encode( array(
			'text'         => array_values( $texts ),
			'source_lang'  => 'JA',
			'target_lang'  => 'EN-US',
			'tag_handling' => 'html',
		) ),
	) );
	if ( is_wp_error( $res ) ) {
		return $res;
	}
	$code = wp_remote_retrieve_response_code( $res );
	if ( 200 !== $code ) {
		$msg = array( 403 => 'DeepL のキーが正しくありません', 456 => '今月の DeepL の文字数を使い切りました', 429 => 'DeepL が混み合っています。少し待ってからもう一度' );
		return new WP_Error( 'ak_deepl_' . $code, $msg[ $code ] ?? 'DeepL から返事がありませんでした（' . $code . '）' );
	}
	$data = json_decode( wp_remote_retrieve_body( $res ), true );
	return array_map( function ( $t ) {
		return (string) $t['text'];
	}, (array) ( $data['translations'] ?? array() ) );
}

/** 今月使った文字数（[使った, 上限]）。取れなければ null */
function ak_deepl_usage() {
	if ( ! ak_deepl_key() ) {
		return null;
	}
	$res = wp_remote_get( ak_deepl_url( '/v2/usage' ), array( 'timeout' => 15, 'headers' => array( 'Authorization' => 'DeepL-Auth-Key ' . ak_deepl_key() ) ) );
	if ( is_wp_error( $res ) || 200 !== wp_remote_retrieve_response_code( $res ) ) {
		return null;
	}
	$d = json_decode( wp_remote_retrieve_body( $res ), true );
	return array( (int) ( $d['character_count'] ?? 0 ), (int) ( $d['character_limit'] ?? 0 ) );
}

/** 日本語の指紋（題名・抜粋・本文が変わったら変わる） */
function ak_en_src( $post ) {
	return md5( $post->post_title . "\n" . $post->post_excerpt . "\n" . $post->post_content );
}

/** 英語版が古い・ない（訳すべき）か */
function ak_en_needed( $post ) {
	$post = get_post( $post );
	if ( ! $post || 'post' !== $post->post_type || get_post_meta( $post->ID, '_ak_en_manual', true ) ) {
		return false;
	}
	return get_post_meta( $post->ID, '_ak_en_src', true ) !== ak_en_src( $post );
}

/** 本文の HTML を、DeepL に送れる大きさ（約4万字ずつ）に切る。段落などの区切りでだけ切る */
function ak_en_chunks( $html ) {
	$parts = preg_split( '~(?<=</p>|</figure>|</h2>|</h3>|</ul>|</ol>|</blockquote>|</div>)\s*~u', $html );
	$out = array( '' );
	foreach ( $parts as $p ) {
		if ( strlen( end( $out ) ) + strlen( $p ) > 40000 && '' !== end( $out ) ) {
			$out[] = '';
		}
		$out[ count( $out ) - 1 ] .= $p . "\n";
	}
	return $out;
}

/**
 * 1本を英訳して保存する
 *
 * @return true|WP_Error
 */
function ak_translate_post( $post_id ) {
	$post = get_post( $post_id );
	if ( ! $post || 'post' !== $post->post_type ) {
		return new WP_Error( 'ak_no_post', '記事がありません' );
	}
	// 本文は、サイトに出す形（対談の吹き出しなどを組んだあと）で訳す
	$GLOBALS['post'] = $post; // phpcs:ignore
	setup_postdata( $post );
	$body = apply_filters( 'the_content', $post->post_content ); // phpcs:ignore
	wp_reset_postdata();
	$body = preg_replace( '~<!--.*?-->~s', '', $body );

	$head = ak_deepl( array( esc_html( $post->post_title ), esc_html( ak_sub( $post ) ) ) );
	if ( is_wp_error( $head ) ) {
		return $head;
	}
	$en_body = '';
	foreach ( ak_en_chunks( $body ) as $chunk ) {
		if ( '' === trim( $chunk ) ) {
			continue;
		}
		$t = ak_deepl( array( $chunk ) );
		if ( is_wp_error( $t ) ) {
			return $t;
		}
		$en_body .= $t[0];
	}
	update_post_meta( $post->ID, '_ak_en_title', wp_slash( html_entity_decode( $head[0] ?? '', ENT_QUOTES, 'UTF-8' ) ) );
	update_post_meta( $post->ID, '_ak_en_sub', wp_slash( html_entity_decode( $head[1] ?? '', ENT_QUOTES, 'UTF-8' ) ) );
	update_post_meta( $post->ID, '_ak_en_body', wp_slash( $en_body ) );
	update_post_meta( $post->ID, '_ak_en_src', ak_en_src( $post ) );
	update_post_meta( $post->ID, '_ak_en_date', current_time( 'mysql' ) );
	delete_post_meta( $post->ID, '_ak_en_error' );
	return true;
}

/* ---------- 保存したら、少しあとに裏で訳す ---------- */
add_action( 'save_post_post', function ( $id, $post ) {
	if ( wp_is_post_revision( $id ) || 'publish' !== $post->post_status || ! ak_deepl_key() || ! ak_en_needed( $post ) ) {
		return;
	}
	if ( ! wp_next_scheduled( 'ak_translate_one', array( $id ) ) ) {
		wp_schedule_single_event( time() + 5, 'ak_translate_one', array( $id ) );
	}
}, 20, 2 );

add_action( 'ak_translate_one', function ( $id ) {
	if ( ! ak_en_needed( $id ) ) {
		return;
	}
	$r = ak_translate_post( $id );
	if ( is_wp_error( $r ) ) {
		update_post_meta( $id, '_ak_en_error', $r->get_error_message() );
	}
} );

/* ---------- 記事の編集画面：英語版の欄 ---------- */
add_action( 'add_meta_boxes', function () {
	add_meta_box( 'ak_en_box', 'English（英語版）', 'ak_en_box', 'post', 'normal', 'low' );
} );

function ak_en_box( $post ) {
	wp_nonce_field( 'ak_en_box', 'ak_en_nonce' );
	$title = get_post_meta( $post->ID, '_ak_en_title', true );
	$sub = get_post_meta( $post->ID, '_ak_en_sub', true );
	$body = get_post_meta( $post->ID, '_ak_en_body', true );
	$manual = get_post_meta( $post->ID, '_ak_en_manual', true );
	$date = get_post_meta( $post->ID, '_ak_en_date', true );
	$err = get_post_meta( $post->ID, '_ak_en_error', true );
	if ( ! ak_deepl_key() ) {
		$state = 'DeepL のキーがまだ入っていません（<a href="' . esc_url( admin_url( 'edit.php?page=ak-translate' ) ) . '">英語の自動翻訳</a> で入れられます）';
	} elseif ( $manual ) {
		$state = '手直し済み：自動翻訳では上書きしません';
	} elseif ( $title && ! ak_en_needed( $post ) ) {
		$state = '自動翻訳済み（' . esc_html( $date ) . '）。日本語を直して保存すると、自動で訳し直します';
	} elseif ( $title ) {
		$state = '日本語が変わったので、保存すると訳し直します';
	} else {
		$state = '公開して保存すると、自動で英語にします';
	}
	?>
	<p style="margin-top:0"><?php echo wp_kses_post( $state ); ?></p>
	<?php if ( $err ) : ?><p style="color:#b32d2e">前回の自動翻訳でうまくいきませんでした：<?php echo esc_html( $err ); ?></p><?php endif; ?>
	<p><label for="ak_en_title"><strong>題名</strong></label><br><input type="text" id="ak_en_title" name="ak_en_title" value="<?php echo esc_attr( $title ); ?>" style="width:100%"></p>
	<p><label for="ak_en_sub"><strong>副題</strong></label><br><input type="text" id="ak_en_sub" name="ak_en_sub" value="<?php echo esc_attr( $sub ); ?>" style="width:100%"></p>
	<p><label for="ak_en_body"><strong>本文</strong>（HTML のまま。文章の部分だけ直してください）</label><br><textarea id="ak_en_body" name="ak_en_body" rows="12" style="width:100%;font-family:monospace;font-size:12px"><?php echo esc_textarea( $body ); ?></textarea></p>
	<p>
		<label><input type="checkbox" name="ak_en_manual" value="1" <?php checked( (bool) $manual ); ?>> 手直し済み（自動翻訳で上書きしない）</label><br>
		<label><input type="checkbox" name="ak_en_redo" value="1"> 保存したとき、もう一度自動で訳し直す（手直しは消えます）</label>
	</p>
	<?php
}

add_action( 'save_post_post', function ( $id ) {
	if ( ! isset( $_POST['ak_en_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['ak_en_nonce'] ), 'ak_en_box' ) || ! current_user_can( 'edit_post', $id ) ) {
		return;
	}
	if ( ! empty( $_POST['ak_en_redo'] ) ) {
		delete_post_meta( $id, '_ak_en_manual' );
		delete_post_meta( $id, '_ak_en_src' );
		if ( ak_deepl_key() && ! wp_next_scheduled( 'ak_translate_one', array( $id ) ) ) {
			wp_schedule_single_event( time() + 5, 'ak_translate_one', array( $id ) );
		}
		return;
	}
	$new = array(
		'_ak_en_title' => sanitize_text_field( wp_unslash( $_POST['ak_en_title'] ?? '' ) ),
		'_ak_en_sub'   => sanitize_text_field( wp_unslash( $_POST['ak_en_sub'] ?? '' ) ),
		'_ak_en_body'  => wp_kses_post( wp_unslash( $_POST['ak_en_body'] ?? '' ) ),
	);
	$changed = false;
	foreach ( $new as $k => $v ) {
		$old = (string) get_post_meta( $id, $k, true );
		if ( $k === '_ak_en_body' ? wp_kses_post( $old ) !== $v : $old !== $v ) {
			$changed = true;
			update_post_meta( $id, $k, wp_slash( $v ) );
		}
	}
	// 英語を手で変えたら、自動では上書きしない
	if ( $changed || ! empty( $_POST['ak_en_manual'] ) ) {
		update_post_meta( $id, '_ak_en_manual', 1 );
	} else {
		delete_post_meta( $id, '_ak_en_manual' );
	}
}, 10 );

/* ---------- すべての記事 → 英語の自動翻訳（キーを入れる・まとめて訳す） ---------- */
add_action( 'admin_menu', function () {
	add_submenu_page( 'edit.php', '英語の自動翻訳', '英語の自動翻訳', 'edit_others_posts', 'ak-translate', 'ak_translate_page' );
}, 20 );

/** まだ英語がない（古い）公開記事の ID */
function ak_en_todo( $limit = -1 ) {
	$ids = get_posts( array( 'post_type' => 'post', 'post_status' => 'publish', 'posts_per_page' => -1, 'fields' => 'ids', 'orderby' => 'date', 'order' => 'DESC' ) );
	$out = array();
	foreach ( $ids as $id ) {
		if ( ak_en_needed( $id ) ) {
			$out[] = $id;
			if ( $limit > 0 && count( $out ) >= $limit ) {
				break;
			}
		}
	}
	return $out;
}

function ak_translate_page() {
	if ( ! current_user_can( 'edit_others_posts' ) ) {
		return;
	}
	$msg = '';
	if ( isset( $_POST['ak_deepl_key'] ) && check_admin_referer( 'ak_translate_key' ) && current_user_can( 'manage_options' ) ) {
		update_option( 'ak_deepl_key', sanitize_text_field( wp_unslash( $_POST['ak_deepl_key'] ) ), false );
		$msg = 'キーを保存しました。';
	}
	$done_now = array();
	$errors = array();
	$running = isset( $_GET['run'] ) && check_admin_referer( 'ak_translate_run' );
	if ( $running && ak_deepl_key() ) {
		foreach ( ak_en_todo( 3 ) as $id ) {
			$r = ak_translate_post( $id );
			if ( is_wp_error( $r ) ) {
				update_post_meta( $id, '_ak_en_error', $r->get_error_message() );
				$errors[] = get_the_title( $id ) . '：' . $r->get_error_message();
				break; // キーの間違い・文字数切れなどは、続けても同じなので止める
			}
			$done_now[] = get_the_title( $id );
		}
	}
	$todo = count( ak_en_todo() );
	$total = (int) wp_count_posts( 'post' )->publish;
	$usage = ak_deepl_usage();
	$next = $running && ! $errors && $todo > 0 ? wp_nonce_url( admin_url( 'edit.php?page=ak-translate&run=1' ), 'ak_translate_run' ) : '';
	?>
	<div class="wrap">
		<h1>英語の自動翻訳</h1>
		<p>サイトを EN に切り替えたとき、記事の題名・副題・本文を英語で出します。英語は DeepL で自動翻訳し、記事の編集画面の「English（英語版）」で手直しできます。<br>記事を公開・保存すると、その記事は少しあとに自動で訳されます。</p>
		<?php if ( $msg ) : ?><div class="notice notice-success"><p><?php echo esc_html( $msg ); ?></p></div><?php endif; ?>

		<h2>1. DeepL のキー</h2>
		<?php if ( current_user_can( 'manage_options' ) ) : ?>
		<form method="post">
			<?php wp_nonce_field( 'ak_translate_key' ); ?>
			<p><input type="password" name="ak_deepl_key" value="<?php echo esc_attr( ak_deepl_key() ); ?>" style="width:420px" autocomplete="off" placeholder="DeepL API の認証キー"> <button class="button">保存</button></p>
			<p class="description">DeepL API（無料プランは月50万文字まで）に登録して出てくる「認証キー」を入れてください。キーはこのサイトの中だけに保存されます。</p>
		</form>
		<?php endif; ?>
		<?php if ( $usage ) : ?>
		<p>今月使った文字数：<strong><?php echo esc_html( number_format( $usage[0] ) ); ?></strong> / <?php echo esc_html( number_format( $usage[1] ) ); ?> 文字</p>
		<?php elseif ( ak_deepl_key() ) : ?>
		<p style="color:#b32d2e">DeepL につながりませんでした。キーが正しいか確かめてください。</p>
		<?php endif; ?>

		<h2>2. まだ英語がない記事を訳す</h2>
		<p>公開中の記事 <?php echo esc_html( $total ); ?> 本のうち、まだ英語がない（日本語を直したあと訳し直していない）記事：<strong><?php echo esc_html( $todo ); ?> 本</strong></p>
		<?php if ( $done_now ) : ?><p>いま訳した記事：<?php echo esc_html( implode( '、', $done_now ) ); ?></p><?php endif; ?>
		<?php foreach ( $errors as $e ) : ?><p style="color:#b32d2e"><?php echo esc_html( $e ); ?></p><?php endforeach; ?>
		<?php if ( $next ) : ?>
			<p>続けて訳しています…（このページを開いたままにしてください）</p>
			<script>setTimeout(function () { location.href = <?php echo wp_json_encode( $next ); ?>; }, 800);</script>
			<p><a class="button" href="<?php echo esc_url( admin_url( 'edit.php?page=ak-translate' ) ); ?>">止める</a></p>
		<?php elseif ( $todo && ak_deepl_key() ) : ?>
			<p><a class="button button-primary" href="<?php echo esc_url( wp_nonce_url( admin_url( 'edit.php?page=ak-translate&run=1' ), 'ak_translate_run' ) ); ?>">訳しはじめる（3本ずつ、終わるまで自動で続けます）</a></p>
			<p class="description">記事1本でおよそ数千文字を使います。無料プランの上限に達したら、そこで止まります（翌月にまた続けられます）。</p>
		<?php elseif ( ! $todo ) : ?>
			<p>すべての記事に英語があります。</p>
		<?php endif; ?>
	</div>
	<?php
}

/* ---------- サイト：EN のときに差し替える英語を、ページに入れておく ---------- */
// 題名・副題は「日本語 → 英語」の対訳として lang.js の辞書に足す（一覧やカードの題名も英語になる）
$GLOBALS['ak_en_dict'] = array();

function ak_en_note( $ja, $en ) {
	$ja = trim( wp_strip_all_tags( html_entity_decode( (string) $ja, ENT_QUOTES, 'UTF-8' ) ) );
	$en = trim( (string) $en );
	if ( '' !== $ja && '' !== $en && $ja !== $en ) {
		$GLOBALS['ak_en_dict'][ $ja ] = $en;
	}
}

add_filter( 'the_title', function ( $title, $id = 0 ) {
	if ( ! is_admin() && $id && 'post' === get_post_type( $id ) ) {
		ak_en_note( $title, get_post_meta( $id, '_ak_en_title', true ) );
		$p = get_post( $id );
		if ( $p ) {
			ak_en_note( ak_sub( $p ), get_post_meta( $id, '_ak_en_sub', true ) );
		}
	}
	return $title;
}, 20, 2 );

add_action( 'wp_footer', function () {
	if ( $GLOBALS['ak_en_dict'] ) {
		echo '<script>window.AK_EN=window.AK_EN||{};Object.assign(window.AK_EN,' . wp_json_encode( $GLOBALS['ak_en_dict'], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP ) . ');</script>' . "\n"; // phpcs:ignore
	}
}, 5 );

/** 記事のページ：本文の英語版（lang.js が、EN のときに日本語の本文と入れ替える） */
function ak_en_body_template( $post = null ) {
	$post = get_post( $post );
	$body = $post ? get_post_meta( $post->ID, '_ak_en_body', true ) : '';
	return $body ? '<template data-en-body>' . wp_kses_post( $body ) . '</template>' : '';
}
