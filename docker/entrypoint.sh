#!/usr/bin/env bash
set -euo pipefail

DATA_DIR="${DATA_DIR:-/var/data}"
export DATA_DIR
WEB=/var/www/html

mkdir -p "$DATA_DIR/db" "$DATA_DIR/uploads"

# Always refresh so image updates to the no-scripts rule apply.
# Taken from /usr/local/share since uploads/work is replaced by a symlink below.
cp -f /usr/local/share/tss/uploads.htaccess "$DATA_DIR/uploads/.htaccess"

# Point writable paths at the persistent data dir (idempotent).
link_dir() {
    local path="$1" target="$2"
    if [ -L "$path" ] && [ "$(readlink "$path")" = "$target" ]; then
        return
    fi
    rm -rf "$path"
    ln -s "$target" "$path"
}
link_dir "$WEB/uploads/work" "$DATA_DIR/uploads"
link_dir "$WEB/app/data" "$DATA_DIR/db"

chown -R www-data:www-data "$DATA_DIR"

php /usr/local/bin/make-config.php
chown root:www-data "$WEB/app/config.php"
chmod 640 "$WEB/app/config.php"

exec apache2-foreground
