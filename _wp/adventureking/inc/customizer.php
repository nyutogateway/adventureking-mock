<?php
/**
 * 外観 → カスタマイズ「ADVENTURE KING」
 * ・お知らせの帯（トップの冒頭の下）：出す／出さない・日付・文言・リンク先
 * ・リンク：Instagram・YouTube・オンラインストア・Amazon
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function ak_opt( $key ) {
	$defaults = array(
		'notice_show' => true,
		'notice_date' => '2026-11-20',
		'notice_text' => '最新号 ISSUE 107、全国の書店にて発売中。',
		'notice_url'  => '',
		'instagram'   => 'https://www.instagram.com/adventureking_jp/',
		'youtube'     => 'https://www.youtube.com/channel/UC0tFvjxtskreGS7ZfneQlaQ',
		'shop'        => 'https://akbooks.base.shop/',
		'amazon'      => 'https://www.amazon.co.jp/stores/ADVENTURE-KING%E7%B7%A8%E9%9B%86%E9%83%A8/author/B0GYBGVYB2/allbooks',
	);
	return get_theme_mod( 'ak_' . $key, $defaults[ $key ] ?? '' );
}

add_action( 'customize_register', function ( $wp ) {
	$wp->add_panel( 'ak', array( 'title' => 'ADVENTURE KING', 'priority' => 30 ) );

	$wp->add_section( 'ak_notice', array( 'title' => 'お知らせの帯', 'panel' => 'ak',
		'description' => 'トップの冒頭のすぐ下に出す、1行のお知らせです。' ) );
	$fields = array(
		'notice_show' => array( 'お知らせを出す', 'checkbox', true ),
		'notice_date' => array( '日付（例：2026-11-20）', 'text', '2026-11-20' ),
		'notice_text' => array( '文言', 'text', '最新号 ISSUE 107、全国の書店にて発売中。' ),
		'notice_url'  => array( 'リンク先（空なら最新号のカバーストーリー）', 'url', '' ),
	);
	foreach ( $fields as $k => list( $label, $type, $def ) ) {
		$wp->add_setting( 'ak_' . $k, array( 'default' => $def,
			'sanitize_callback' => 'checkbox' === $type ? fn( $v ) => (bool) $v : ( 'url' === $type ? 'esc_url_raw' : 'sanitize_text_field' ) ) );
		$wp->add_control( 'ak_' . $k, array( 'label' => $label, 'section' => 'ak_notice', 'type' => $type ) );
	}

	$wp->add_section( 'ak_links', array( 'title' => 'リンク（SNS・ストア）', 'panel' => 'ak' ) );
	$links = array(
		'instagram' => 'Instagram',
		'youtube'   => 'YouTube',
		'shop'      => 'オンラインストア（COVER ページの「Online Store」）',
		'amazon'    => 'Amazon（COVER ページの「Amazon」）',
	);
	foreach ( $links as $k => $label ) {
		$wp->add_setting( 'ak_' . $k, array( 'default' => ak_opt( $k ), 'sanitize_callback' => 'esc_url_raw' ) );
		$wp->add_control( 'ak_' . $k, array( 'label' => $label, 'section' => 'ak_links', 'type' => 'url' ) );
	}
} );
