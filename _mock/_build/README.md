# モックの生成スクリプト

`a/index.html`・`b/index.html`（手書き）のヘッダー・フッターを使って、残りのページを生成します。

- `extract.py`：静的クローンの全記事から、タイトル・カテゴリ・日付・写真を `articles.json` に書き出す
- `build.py`：`a/`・`b/` の interview / article / list / about / backnumber.html を生成する。トップのリンクもモック内のページに付け替える
- B案だけ、`articles.json`（記事のデータベース）の全記事から `b/posts/` に記事ごとのページを作る。B案のカード・ランキング・前後の記事は、その記事のページへ直接移動する

```
cd adventureking.jp
python3 -I _mock/_build/extract.py . > _mock/_build/articles.json   # 記事データを取り直すとき
python3 -I _mock/_build/build.py "$PWD"
```

ヘッダー・フッターを変えるときは `a/index.html`・`b/index.html` を直してから `build.py` を実行する。
生成されたページ（interview.html など）を直接直しても、次に実行すると上書きされる。CSS は上書きされない。
