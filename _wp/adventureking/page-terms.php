<?php
/**
 * サイトのご利用について（固定ページ「terms」）。中身は _mock/terms.html から build_theme.py が作る（直すときはモックを直して作り直す）
 */
get_header();
?>

  <section class="list-head">
    <div class="container">
      <div class="list-head__opener list-head__opener--plain" style="--len: 12">
        
        <div class="list-head__text">
          <h1 class="list-head__title">TERMS OF USE</h1>
        </div>
      </div>
      <div class="list-head__bar">
        <ol class="breadcrumb"><li><a href="<?php echo esc_url( home_url( '/' ) ); ?>">HOME</a></li><li>TERMS OF USE</li></ol>
      </div>
    </div>
  </section>
  <section class="list-body">
    <div class="container ak-page">
        <p class="ak-page__lead">サイトのご利用について</p>
        <div class="ak-page__intro"><p>ウェブサイト「ADVENTURE KING」（以下「本サイト」）をご覧になる前に、次の内容をお読みください。本サイトをご覧になった時点で、この内容に同意いただいたものとします。</p></div>
        <section class="ak-page__sec"><h2>著作権</h2><div class="ak-page__text"><p>本サイトに載せている文章・写真・映像・イラスト・ロゴなどの著作権は、ADVENTURE KING 編集部、または取材にご協力いただいた方や写真家などの権利者にあります。</p><p>私的な利用の範囲をこえて、無断で転載・複製・改変・配布することはお断りします。</p></div></section>
        <section class="ak-page__sec"><h2>リンクについて</h2><div class="ak-page__text"><p>本サイトへのリンクは、原則として自由です。ただし、本サイトの内容を自分のページの一部のように見せるリンクや、公序良俗に反するサイトからのリンクはお断りします。</p></div></section>
        <section class="ak-page__sec"><h2>掲載している情報</h2><div class="ak-page__text"><p>記事の内容（お店・宿・料金・営業時間など）は、取材した時点のものです。その後に変わっていることがありますので、お出かけの前に最新の情報をお確かめください。</p><p>本サイトの情報は正確であるよう努めていますが、その内容を使ったことで生じたことについて、当編集部は責任を負いかねます。</p></div></section>
        <section class="ak-page__sec"><h2>外部のサイト</h2><div class="ak-page__text"><p>本サイトからリンクしている外部のサイトや、埋め込んでいる外部のサービス（YouTube など）の内容については、当編集部は責任を負いかねます。</p></div></section>
        <section class="ak-page__sec"><h2>してはいけないこと</h2><div class="ak-page__text"><p>本サイトのしくみをこわす行い、他の方の迷惑になる行い、法令に反する行いはおやめください。</p></div></section>
        <section class="ak-page__sec"><h2>内容を変えるとき</h2><div class="ak-page__text"><p>本サイトの内容や、このページの内容は、予告なく変えることがあります。</p></div></section>
        <p class="ak-page__date">2026年12月 制定</p>
    </div>
  </section>
<?php
get_footer();
