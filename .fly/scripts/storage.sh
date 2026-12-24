#!/usr/bin/env bash

# 画像の保存先（fly.toml の [mounts] でボリュームをつないでいる場所）を使えるようにする

# 作りたてのボリュームは root のものになっているため、アプリ（www-data）が書き込めるようにする
mkdir -p /var/www/html/storage/app/public
chown www-data:www-data /var/www/html/storage/app/public

# public/storage から画像を表示できるようにリンクを作る
/usr/bin/php /var/www/html/artisan storage:link --force --no-ansi -q
