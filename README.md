# 保護動物犬猫マッチング 未来のペット

保護動物と里親希望者をつなぐマッチングサービスです。

- **里親希望者**は、保護動物を検索して「興味あり」を送れます。
- **保護団体**が「興味あり」を承認するとマッチが成立し、チャットでやり取りしながら譲渡まで進めます。

**公開URL**：https://animal-app-vivid-echo-3496.fly.dev

> アクセスがないときはサーバーが停止しているため、最初の表示に10秒ほどかかることがあります。

## 利用の流れ

```mermaid
flowchart LR
    A[保護団体が<br>動物を登録] --> B[里親希望者が<br>検索して<br>興味ありを送る]
    B --> C[保護団体が承認<br>マッチ成立]
    C --> D[チャットで<br>やり取り]
    D --> E[譲渡完了]
```

## 使用技術

| 分類 | 技術 |
|---|---|
| バックエンド | PHP 8.5（ローカル）/ 8.4（本番）、Laravel 13 |
| フロントエンド | Blade、Tailwind CSS 3、Alpine.js 3、Cropper.js 1.6、Vite 7 |
| データベース | PostgreSQL（ローカルは 18） |
| 認証 | Laravel Breeze をもとに、ユーザーと保護団体の2種類のログインを実装 |
| テスト | Pest 4 |
| 開発環境 | Docker（Laravel Sail）、WSL2 |
| 本番環境 | Fly.io（画像は Fly Volumes に保存） |
| デプロイ | GitHub Actions（`main` への push で自動デプロイ） |

## 機能一覧

### 共通

- 会員登録、ログイン、ログアウト
- 動物の一覧、詳細表示
- 動物の検索（名前、種類、年齢、性別、性格）
- お知らせ（未読、既読の管理）
- チャット（既読の管理）
- 案内ページ（サービス紹介、利用の流れ、よくある質問）

### 里親希望者

- 「興味あり」の送信、取り消し
- お気に入りの登録、解除
- マッチのキャンセル
- マイページ、プロフィール編集

### 保護団体

- 動物の登録、編集、削除（画像は1匹につき5枚まで、トリミング可）
- 「興味あり」の承認
- マッチの状態の変更（譲渡準備中 → 譲渡完了）
- ダッシュボード（登録数、募集中、マッチ中、譲渡完了の件数）
- 団体情報の編集

## 非機能一覧

- **レスポンシブ対応**：スマートフォンとパソコンの両方の表示に対応
- **認証と権限**：ユーザーと保護団体の認証を分け、他人のチャット、お知らせ、動物を操作できないように制限
- **総当たり対策**：ログインの失敗が続くと、60秒間ログインを制限
- **画像の検査**：中身が JPEG、PNG、WebP の画像であることと、サイズ（1枚10MBまで）を確認してから保存
- **データの整合性**：承認、キャンセル、譲渡完了をトランザクションで処理し、同時に操作されても状態が食い違わないように制御
- **自動テスト**：正常系と異常系を Pest で確認

## 環境構築

### 必要なもの

- Docker（Windows の場合は WSL2 と Docker Desktop）
- Git

### 手順

1. リポジトリを取得します。

   ```bash
   git clone https://github.com/mirairitoru/animal-adoption.git
   cd animal-adoption
   ```

2. 設定ファイルを作ります。

   ```bash
   cp .env.example .env
   ```

3. PHP のライブラリをインストールします。

   ```bash
   docker run --rm -u "$(id -u):$(id -g)" -v "$(pwd):/var/www/html" -w /var/www/html laravelsail/php84-composer:latest composer install --ignore-platform-reqs
   ```

4. コンテナを起動します（初回は数分かかります）。`--wait` を付けると、データベースの準備が終わるまで待ちます。

   ```bash
   ./vendor/bin/sail up -d --wait
   ```

5. アプリの準備をします。

   ```bash
   ./vendor/bin/sail artisan key:generate
   ./vendor/bin/sail artisan migrate --seed
   ./vendor/bin/sail artisan storage:link
   ```

6. 画面で使う CSS と JavaScript を準備します。

   ```bash
   ./vendor/bin/sail npm install
   ./vendor/bin/sail npm run dev
   ```

7. ブラウザで http://localhost を開きます。

終了するときは `./vendor/bin/sail down` を実行します。

### ローカル用のテストアカウント

`migrate --seed` で作られるダミーデータです。**本番環境では使えません。**

| 種類 | メールアドレス | パスワード |
|---|---|---|
| 里親希望者 | `test-user3@example.com` | `password3` |
| 保護団体 | `test-org3@example.com` | `password6` |

この2つのアカウントには、興味あり、マッチ、チャット、お知らせのデータが入っています。

## テスト

```bash
./vendor/bin/sail artisan test
```

テスト専用のデータベースを使うため、開発中のデータは消えません。詳しくは [テストの始め方ガイド](./docs/testing-guide.md) を見てください。

## ER図

アプリで使う主なテーブルです（Laravel が内部で使うテーブルは省略しています）。

```mermaid
erDiagram
    organizations ||--o{ animals : "登録する"
    users ||--o{ favorites : "興味ありを送る"
    animals ||--o{ favorites : "興味ありを受ける"
    users ||--o{ bookmarks : "お気に入りにする"
    animals ||--o{ bookmarks : "お気に入りされる"
    users ||--o{ matches : "マッチする"
    animals ||--o{ matches : "マッチする"
    matches ||--o| chats : "チャットを持つ"
    chats ||--o{ messages : "メッセージを持つ"
    messages ||--o{ message_reads : "既読を持つ"

    users {
        bigint id PK
        string user_name
        string nickname
        string email UK
        string password
        int user_age
        string residence_area
        text animal_care_experience
        text animal_care_details
        text self_introduction
    }
    organizations {
        bigint id PK
        string org_name
        string contact_name
        string email UK
        string password
        string location
        text activity_description
        text adoption_summary
    }
    animals {
        bigint id PK
        bigint organization_id FK
        string animal_name
        string species
        string age
        string sex
        text personality
        text health_status
        text comment
        string adoption_status "募集中・マッチ中・譲渡完了"
    }
    favorites {
        bigint id PK
        bigint user_id FK
        bigint animal_id FK
        string status "pending・matched・closed・cancelled"
    }
    bookmarks {
        bigint id PK
        bigint user_id FK
        bigint animal_id FK
    }
    matches {
        bigint id PK
        bigint user_id FK
        bigint animal_id FK
        string status "譲渡準備中・譲渡完了"
    }
    chats {
        bigint id PK
        bigint match_id FK
        string status
    }
    messages {
        bigint id PK
        bigint chat_id FK
        string sender_type "ユーザー・保護団体"
        bigint sender_id
        text message
    }
    message_reads {
        bigint id PK
        bigint message_id FK
        string reader_type "ユーザー・保護団体"
        bigint reader_id
        timestamp read_at
    }
    images {
        bigint id PK
        string imageable_type "ユーザー・保護団体・動物"
        bigint imageable_id
        string path
        boolean is_main
        int sort_order
    }
    notifications {
        uuid id PK
        string type
        string notifiable_type "ユーザー・保護団体"
        bigint notifiable_id
        text data
        timestamp read_at
    }
```

`images`、`notifications`、`messages` の送信者、`message_reads` の読んだ人は、種類（`_type`）と ID の組で相手を表すため、線でつないでいません。

## 画面一覧

表示されている名前や団体名は、すべてダミーデータです。画像をクリックすると拡大できます。

### 共通

<table>
  <tr>
    <td width="50%" valign="top">
      <b>ログイン</b><br>
      タブで「一般ユーザー」と「保護団体」を切り替えてログインします。<br><br>
      <img src="./assets/ログイン画面.png" alt="ログイン" width="100%">
    </td>
    <td width="50%" valign="top">
      <b>トップ・動物検索</b><br>
      名前、種類、年齢、性別、性格を組み合わせて動物を探せます。<br><br>
      <img src="./assets/home.png" alt="トップ・動物検索" width="100%">
    </td>
  </tr>
  <tr>
    <td width="50%" valign="top">
      <b>動物一覧</b><br>
      募集中の動物を、写真つきのカードで表示します。<br><br>
      <img src="./assets/animals-list.png" alt="動物一覧" width="100%">
    </td>
    <td width="50%" valign="top">
      <b>動物一覧（ページ下部）</b><br>
      フッターから、サービスの紹介や利用の流れなどの案内ページへ移動できます。<br><br>
      <img src="./assets/animals-list1.png" alt="動物一覧（ページ下部）" width="100%">
    </td>
  </tr>
  <tr>
    <td width="50%" valign="top">
      <b>動物の詳細</b><br>
      「詳細を見る」を押すと、一覧の上に詳細が開きます。<br><br>
      <img src="./assets/animals-show1.png" alt="動物の詳細" width="100%">
    </td>
    <td width="50%" valign="top">
      <b>動物の詳細（拡大）</b><br>
      性格、健康状態、所属する保護団体を確認できます。里親希望者は、ここから「興味あり」を送れます（画像は保護団体で見た画面のため、ボタンは利用不可になっています）。<br><br>
      <img src="./assets/animal-shows.png" alt="動物の詳細（拡大）" width="100%">
    </td>
  </tr>
  <tr>
    <td width="50%" valign="top">
      <b>このサービスについて</b><br>
      里親希望者と保護団体、それぞれにできることを紹介します。<br><br>
      <img src="./assets/about.png" alt="このサービスについて" width="100%">
    </td>
    <td width="50%" valign="top">
      <b>利用の流れ</b><br>
      会員登録から譲渡完了までを、6つのステップで説明します。<br><br>
      <img src="./assets/flow.png" alt="利用の流れ" width="100%">
    </td>
  </tr>
  <tr>
    <td width="50%" valign="top">
      <b>よくある質問</b><br>
      質問を押すと回答が開きます。<br><br>
      <img src="./assets/faq.png" alt="よくある質問" width="100%">
    </td>
    <td width="50%" valign="top">
      <b>最近の通知</b><br>
      ヘッダーの「お知らせ」から、新しい通知と未読の件数をすぐに確認できます（画像は保護団体の画面）。<br><br>
      <img src="./assets/org-notifications.png" alt="最近の通知" width="100%">
    </td>
  </tr>
</table>

### 里親希望者

<table>
  <tr>
    <td width="50%" valign="top">
      <b>マイページ</b><br>
      登録したプロフィールを確認できます。保護団体は、この内容を見てマッチを承認します。<br><br>
      <img src="./assets/user-profile.png" alt="マイページ" width="100%">
    </td>
    <td width="50%" valign="top">
      <b>興味ありリスト一覧</b><br>
      「興味あり」を送った動物の承認状況を確認し、取り消すこともできます。<br><br>
      <img src="./assets/user-favorite.png" alt="興味ありリスト一覧" width="100%">
    </td>
  </tr>
  <tr>
    <td width="50%" valign="top">
      <b>マッチした動物一覧</b><br>
      譲渡の状況を確認し、チャットへの移動やマッチのキャンセルができます。<br><br>
      <img src="./assets/user-match.png" alt="マッチした動物一覧" width="100%">
    </td>
    <td width="50%" valign="top">
      <b>お気に入り</b><br>
      気になる動物を保存しておき、募集の状況もまとめて確認できます。<br><br>
      <img src="./assets/animals-bookmark.png" alt="お気に入り" width="100%">
    </td>
  </tr>
  <tr>
    <td width="50%" valign="top">
      <b>チャット</b><br>
      マッチした保護団体とやり取りできます。既読も表示します。<br><br>
      <img src="./assets/user-chat.png" alt="チャット" width="100%">
    </td>
    <td width="50%" valign="top">
      <b>お知らせ一覧</b><br>
      マッチ成立、チャットの新着、譲渡完了などの通知をまとめて確認できます。<br><br>
      <img src="./assets/message-list.png" alt="お知らせ一覧" width="100%">
    </td>
  </tr>
</table>

### 保護団体

<table>
  <tr>
    <td width="50%" valign="top">
      <b>ダッシュボード・保護動物一覧</b><br>
      登録数や募集中などの件数を確認し、動物の登録、編集、削除ができます。<br><br>
      <img src="./assets/org-dash.png" alt="ダッシュボード・保護動物一覧" width="100%">
    </td>
    <td width="50%" valign="top">
      <b>画像のトリミング</b><br>
      動物の画像を登録するときに、使う範囲を選んで切り抜けます。<br><br>
      <img src="./assets/image-split.png" alt="画像のトリミング" width="100%">
    </td>
  </tr>
  <tr>
    <td width="50%" valign="top">
      <b>マッチ管理（興味あり一覧）</b><br>
      動物ごとに「興味あり」を送った里親希望者を確認し、1人を選んでマッチを承認します。<br><br>
      <img src="./assets/animals-macth.png" alt="マッチ管理（興味あり一覧）" width="100%">
    </td>
    <td width="50%" valign="top">
      <b>マッチ管理（マッチ中一覧）</b><br>
      マッチした相手と進行状況を確認し、「譲渡準備中」から「譲渡完了」に変更します。<br><br>
      <img src="./assets/org-match.png" alt="マッチ管理（マッチ中一覧）" width="100%">
    </td>
  </tr>
  <tr>
    <td width="50%" valign="top">
      <b>保護団体詳細情報</b><br>
      登録した団体の活動内容や譲渡実績を確認できます。<br><br>
      <img src="./assets/org-show.png" alt="保護団体詳細情報" width="100%">
    </td>
    <td width="50%" valign="top">
      <b>団体情報編集</b><br>
      団体の画像や活動内容を変更できます。<br><br>
      <img src="./assets/org-edit.png" alt="団体情報編集" width="100%">
    </td>
  </tr>
</table>

## 今後の課題

- パスワードを忘れたときの再設定（メール送信を含む）
- 新着メッセージのリアルタイム表示（現在は画面の再読み込みが必要）
