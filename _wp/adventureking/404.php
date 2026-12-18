<?php
get_header();
echo ak_plain_opener( 'NOT FOUND' ); // phpcs:ignore
?>
  <section class="list-body">
    <div class="container ak-page">
      <p>お探しのページは見つかりませんでした。</p>
      <p><a class="text-link" href="<?php echo esc_url( home_url( '/' ) ); ?>">トップへ戻る</a></p>
    </div>
  </section>
<?php
get_footer();
