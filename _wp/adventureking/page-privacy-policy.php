<?php
/**
 * プライバシーポリシー（固定ページ「privacy-policy」）。中身は _mock/privacy.html から build_theme.py が作る（直すときはモックを直して作り直す）
 */
get_header();
?>

  <section class="list-head">
    <div class="container">
      <div class="list-head__opener list-head__opener--plain" style="--len: 14">
        
        <div class="list-head__text">
          <h1 class="list-head__title">PRIVACY POLICY</h1>
        </div>
      </div>
      <div class="list-head__bar">
        <ol class="breadcrumb"><li><a href="<?php echo esc_url( home_url( '/' ) ); ?>">HOME</a></li><li>PRIVACY POLICY</li></ol>
      </div>
    </div>
  </section>
  <section class="list-body">
    <div class="container ak-page">
        <p class="ak-page__lead">プライバシーポリシー</p>
        <div class="ak-page__intro"><p>ADVENTURE KING 編集部（以下「当編集部」）は、ウェブサイト「ADVENTURE KING」（以下「本サイト」）をご覧になる皆さまの個人情報を、次の方針にもとづいて大切に扱います。</p></div>
        <section class="ak-page__sec"><h2>集める情報</h2><div class="ak-page__text"><p>本サイトでは、お問い合わせの際にお名前・メールアドレスなどをお預かりすることがあります。</p><p>また、本サイトをより良くするため、Cookie などを使って閲覧の状況（見たページ、使っているブラウザや端末の種類など）を記録することがあります。これらの情報だけで、個人を特定することはありません。</p></div></section>
        <section class="ak-page__sec"><h2>使う目的</h2><div class="ak-page__text"><p>お預かりした情報は、次の目的のためだけに使います。</p><p>・お問い合わせへのお返事やご連絡のため<br>・本サイトの記事や使いやすさを良くするため<br>・雑誌 ADVENTURE KING や関連する催しのご案内のため（ご希望の方のみ）</p></div></section>
        <section class="ak-page__sec"><h2>第三者に渡すこと</h2><div class="ak-page__text"><p>法令にもとづく場合を除き、ご本人の同意なく第三者にお渡しすることはありません。</p></div></section>
        <section class="ak-page__sec"><h2>外部のサービス</h2><div class="ak-page__text"><p>本サイトには YouTube の動画や Instagram など、外部のサービスを埋め込んでいるページがあります。これらのサービスは、それぞれの方針にもとづいて Cookie などの情報を集めることがあります。詳しくは各サービスのプライバシーポリシーをご覧ください。</p><p>Cookie は、お使いのブラウザの設定で受け取らないようにすることもできます。</p></div></section>
        <section class="ak-page__sec"><h2>情報の管理</h2><div class="ak-page__text"><p>お預かりした情報は、なくしたり漏れたりしないよう、適切に管理します。</p></div></section>
        <section class="ak-page__sec"><h2>開示・訂正・削除</h2><div class="ak-page__text"><p>ご本人から、ご自身の情報の開示・訂正・削除などのお申し出があった場合は、ご本人であることを確かめたうえで、すみやかに対応します。</p></div></section>
        <section class="ak-page__sec"><h2>この方針を変えるとき</h2><div class="ak-page__text"><p>この方針は、必要に応じて見直すことがあります。変えたときは、本サイトでお知らせします。</p></div></section>
        <section class="ak-page__sec"><h2>お問い合わせ</h2><div class="ak-page__text"><p>個人情報の扱いについてのお問い合わせは、ADVENTURE KING 編集部までご連絡ください。</p></div></section>
        <p class="ak-page__date">2026年12月 制定</p>
    </div>
  </section>
<?php
get_footer();
