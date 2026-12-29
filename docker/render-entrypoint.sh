#!/bin/sh
set -eu

port="${PORT:-10000}"

case "$port" in
    ''|*[!0-9]*)
        echo "PORT must be a numeric TCP port." >&2
        exit 1
        ;;
esac

sed -i "s|^Listen 80$|Listen ${port}|" /etc/apache2/ports.conf
sed -i "s|<VirtualHost \\*:80>|<VirtualHost *:${port}>|" \
    /etc/apache2/sites-available/000-default.conf

upload_dir=/var/data/uploads
session_dir=/var/data/sessions

mkdir -p "$upload_dir" "$session_dir"

if [ ! -f /var/data/.stepstyle-seeded ]; then
    cp -an /opt/stepstyle-upload-seed/. "$upload_dir/"
    touch /var/data/.stepstyle-seeded
fi

chown www-data:www-data "$upload_dir" "$session_dir"

exec apache2-foreground
