#!/bin/sh
set -eu

key_file=/var/lib/jp/app.env
if [ ! -s "$key_file" ]; then
    umask 027
    key=$(php artisan key:generate --show)
    printf 'APP_KEY=%s\n' "$key" > "$key_file.tmp"
    chgrp www-data "$key_file.tmp"
    mv "$key_file.tmp" "$key_file"
    umask 022
fi

exec docker-php-entrypoint "$@"
