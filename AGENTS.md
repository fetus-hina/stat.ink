# AGENTS.md - stat.ink

## AI エージェントへの指示

- 思考は英語で行い、ユーザーへの応答は日本語で記載すること
- 変更前にしっかりとコードを読み、既存の実装を十分に理解してから作業に取りかかること
- ヘルパー関数などのテスト可能な純粋関数を作成するときは、TDD に従いテストを先に作成してから実装に取りかかること。テストは網羅性を追わず、本質的な項目 (関数の責務・想定される代表的な入出力・境界条件・エラー条件) に絞って実施すること
- リファクタリングでは、変更範囲にあるロジックの責務に注目し、DB アクセスや描画に埋もれた判定・変換などを論理的に正しい責務の範囲で関数に切り出せるなら切り出して、テストを追加すること。同じロジックが他にもあれば切り出した関数にまとめる。テストは修正した行ではなく、切り出した関数やクラスの責務を単位にすること
- PHPStan は最大レベル (`level: max`) で設定しており、エラーは 0 件である。PHP のコードを変更したら `make phpstan` を実行し、エラーを 0 件に保つこと。`mixed` の値は `TypeHelper` や `instanceof` などで型を確かめてから使うこと。`phpstan.neon` の `ignoreErrors` は PHPStan の型で表せない正当な理由があるときだけ、理由をコメントに書いて最小の範囲で使い、baseline は使わないこと

## プロジェクト概要

stat.ink は Splatoon シリーズ (1/2/3) のバトル統計を記録・分析する Web アプリケーション。外部ツール (s3s, IkaLog, SquidTracks 等) から API 経由でバトル結果を受け取り、統計情報を表示する。

## 技術スタック

- **フレームワーク**: Yii 2 (PHP)
- **言語**: PHP 8.5+ (8.5 の構文機能を使用)
- **データベース**: PostgreSQL 15+
- **フロントエンド**: jQuery 3, Bootstrap 3, React 18, Redux, Chart.js, SCSS
- **ビルド**: GNU Make, Webpack (React), Babel, PostCSS, SASS
- **テスト**: Codeception 5
- **ライセンス**: MIT

## 主要コマンド

```bash
make init              # 初期セットアップ (依存関係 + マイグレーション + アセット)
make init-no-resource  # フロントエンドビルドなしのセットアップ
make resource          # フロントエンドアセットの全ビルド
make react             # React コンポーネントのビルド (webpack)
make test              # Codeception テスト実行 (unit + api、テスト専用 DB を使う)
make test-unit         # unit スイートのみ
make test-api          # api スイート (HTTP API のテスト) のみ
make migrate-test-db   # テスト専用 DB のマイグレーション (config/test-db.php は ./yii secret/test-db <host> <password> [<dbname>] で作成)
make migrate-db        # データベースマイグレーション実行
make check-style       # 全リンター実行 (PHP + JS + CSS)
make check-style-php   # PHP CodeSniffer のみ
make check-style-js    # ESLint (neostandard) のみ
make check-style-css   # StyleLint のみ
make fix-style         # コードスタイルの自動修正
make phpstan           # PHPStan 静的解析
make clean             # 生成ファイルの削除
./yii i18n/check-keys  # Yii::t() のキーが翻訳カタログ (ja) に存在するか、訳文の ICU プレースホルダが正しいか検査
```

## ディレクトリ構成

```
actions/       # Yii スタンドアロンアクションクラス (機能別に整理)
assets/        # Yii アセットバンドル定義
attributes/    # PHP のアトリビュート (名前空間 app\attributes)
commands/      # コンソールコマンド (./yii <command>)
components/    # 再利用可能なコンポーネント (ヘルパー, バリデータ, ウィジェット, ジョブ)
config/        # アプリケーション設定 (web.php, console.php, db.php 等)
controllers/   # MVC コントローラ
data/          # 静的データファイル, パッチ
enums/         # enum (名前空間 app\enums)。値が DB・API・URL に出るものは backed enum で、値は元の定数と同じにする
messages/      # i18n 翻訳ファイル
migrations/    # データベースマイグレーション (Yii 形式: m{timestamp}_{name}.php)
models/        # ActiveRecord モデル, フォームモデル (traits/ に gii が生成するモデルへ組み込む trait)
resources/     # フロントエンドソース (JS, SCSS, React, 画像)
tests/         # Codeception テストスイート
views/         # PHP ビューテンプレート (2スペースインデント, phpcs-views.xml で検査)
web/           # Web ドキュメントルート
```

## コーディング規約

### PHP
- **規約**: JP3CKI (PSR-12 ベースのカスタム規約)
- **ツール**: `vendor/bin/phpcs` (`phpcs.xml` で設定、ビューは `phpcs-views.xml`)
- **静的解析**: PHPStan の最大レベル `level: max` (`phpstan.neon` で設定)
- 4スペースインデント
- 比較は厳密な比較 (`===`, `!==`) を使う。緩い比較 (`==`, `!=`) は phpcs で禁止している。null・`''`・`false` などをまとめて扱うときは `TypeHelper::isBlank()` や `($x ?? '') === ''` のように明示する
- マイグレーションと `components/ability/` では非キャメルケースのクラス名を許可
- ビューは `phpcs-views.xml` で検査する (2スペースインデント)。テンプレートでは phpcbf の修正 (特にインデントや改行が変わるもの) が不自然になることがあるため、適用したら差分を確認すること
- オートロード名前空間: `app\` がプロジェクトルートに対応

### モデル (gii)
- テーブルのモデルは gii で生成する。`models.sh` が全テーブルのモデルを生成し直す (テーブルを足しても `models.sh` の変更は要らない)。テンプレートは `views/gii/model/`、ジェネレータは `components/gii/model/Generator.php`。生成し直すとモデルは上書きされるので、モデルに足すものはモデルに直接書かず次の trait に書く
- モデルにメソッドや定数を足すときは `models/traits/` (`app\models\traits`) に trait を作り、`#[InjectTo([Foo::class])]` で組み込み先のモデルを指定する。trait でインターフェースを実装するときは `#[Implement([BarInterface::class])]` も付ける。gii はモデルの生成時にこれらを読み、trait の `use` と `implements` を出力する
- trait を追加・変更したら、組み込み先のモデルを gii で生成し直す

### JavaScript
- **規約**: neostandard (Standard Style 後継 + セミコロン)
- グローバル変数: `$`, `jQuery`

### CSS/SCSS
- **規約**: sass-guidelines (StyleLint, `.stylelintrc.json` で設定)

## Git ワークフロー

- **本番ブランチ**: `master`
- **開発ブランチ**: `dev` (PR はここに向ける)
- GitHub Actions で push / PR 時に CI 実行
- CI スキップ: コミットメッセージに `[ci skip]`、PHP チェックのみスキップは `[no php]`

## CI パイプライン

PHP 8.5, 8.6 (8.7 は実験的) と PostgreSQL 15, 18, latest でテスト。チェック項目:
1. PHP 構文チェック
2. PHP コーディングスタイル (phpcs、ビューは phpcs-views.xml)
3. PHPStan 静的解析 (level max)
4. Author チェック
5. composer.json の正規化
6. JS コーディングスタイル (ESLint + neostandard)
7. CSS コーディングスタイル (stylelint)
8. ライセンス準拠チェック
9. パッケージセキュリティ監査
10. フルビルド + マイグレーション + Codeception の unit テスト
11. Codeception の api テスト (本番と同じ PHP 8.5 と PostgreSQL 18 のみ)

## 開発メモ

- エントリポイント: `web/index.php` (Web), `./yii` (コンソール)
- キューシステムによる非同期ジョブ処理 (バトル統計計算等)
- 多言語対応 (i18n)
- 推奨開発環境: [Vagrant devenv](https://github.com/statink/devenv-vagrant)
- Docker 環境は存在するが非推奨
