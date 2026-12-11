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

php /usr/local/bin/make-config.php
chown root:www-data "$WEB/app/config.php"
chmod 640 "$WEB/app/config.php"

# Create schema, seed content and the first admin (ADMIN_USER/ADMIN_PASSWORD) if missing.
# Failure is logged but must not stop the container.
php /usr/local/bin/auto-install.php || echo "auto-install failed; continuing (see stderr above)" >&2

# After auto-install so the SQLite file and seeded uploads belong to www-data.
chown -R www-data:www-data "$DATA_DIR"

exec apache2-foreground
