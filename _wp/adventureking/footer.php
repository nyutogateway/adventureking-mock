</main>

<footer class="site-footer">
  <div class="container site-footer__grid">
    <div>
      <a class="site-footer__logo" href="<?php echo esc_url( home_url( '/' ) ); ?>"><img src="<?php echo esc_url( AK_URI . '/assets/img/logo.png' ); ?>" alt="<?php bloginfo( 'name' ); ?>" width="849" height="153" loading="lazy"></a>
      <p class="site-footer__tagline">MAGAZINE FOR ADVENTURE LOVERS</p>
    </div>
    <?php foreach ( array( array( 'INTERVIEW', 'interview' ), array( 'TRAVEL', 'travel' ), array( 'COLUMN', 'column' ) ) as list( $label, $slug ) ) :
        $parent = get_category_by_slug( $slug );
        $children = $parent ? get_categories( array( 'parent' => $parent->term_id, 'hide_empty' => true ) ) : array();
        ?>
    <dl>
      <dt><?php echo esc_html( $label ); ?></dt>
      <?php if ( $children ) : foreach ( $children as $c ) : ?>
      <dd><a href="<?php echo esc_url( get_category_link( $c ) ); ?>"><?php echo esc_html( $c->name ); ?></a></dd>
      <?php endforeach; else : ?>
      <dd><a href="<?php echo esc_url( ak_cat_url( $slug ) ); ?>">All <?php echo esc_html( ucfirst( strtolower( $label ) ) ); ?>s</a></dd>
      <?php endif; ?>
    </dl>
    <?php endforeach; ?>
    <dl>
      <dt>ABOUT</dt>
      <dd><a href="<?php echo esc_url( home_url( '/about/' ) ); ?>">About ADVENTURE KING</a></dd>
      <dd><a href="<?php echo esc_url( get_post_type_archive_link( 'ak_issue' ) ); ?>">Back Numbers</a></dd>
      <dd><a href="<?php echo esc_url( home_url( '/privacy-policy/' ) ); ?>">Privacy Policy</a></dd>
      <dd><a href="<?php echo esc_url( home_url( '/terms/' ) ); ?>">Terms of Use</a></dd>
    </dl>
  </div>
  <p class="site-footer__copy container">&copy; ADVENTUREKING. ALL RIGHTS RESERVED.</p>
</footer>

<?php wp_footer(); ?>
</body>
</html>
