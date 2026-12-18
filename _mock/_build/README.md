# モックの生成スクリプト

`_build/layout.html`（手書き）のヘッダー・フッターを使って、`_mock/` 直下に全ページを生成します（URL に案の名前を出さない）。
デザインは決まったので、案の切り替えバーは外しました。ページは b/ に置く前提の道筋で組み立て、書き出すときに `to_root()` で直します。CSS は `css/`。

- `extract.py`：静的クローンの全記事から、タイトル・カテゴリ・日付・写真を `articles.json` に書き出す
- `build.py`：`_mock/` 直下の index / interview / article / list / about / backnumber.html を生成する。トップのリンクもモック内のページに付け替える
- `articles.json`（記事のデータベース）の全記事から `posts/` に記事ごとのページを作る。カード・ランキング・前後の記事は、その記事のページへ直接移動する

```
cd adventureking.jp
python3 -I _mock/_build/extract.py . > _mock/_build/articles.json   # 記事データを取り直すとき
python3 -I _mock/_build/build.py "$PWD"
```

ヘッダー・フッターを変えるときは `_build/layout.html` を直してから `build.py` を実行する。
生成されたページ（interview.html など）を直接直しても、次に実行すると上書きされる。CSS は上書きされない。
