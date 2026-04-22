#!/bin/sh

set -eu

: "${APP_SERVICE:?APP_SERVICE is required}"

schedule="${OUTBOX_PUBLISH_CRON:-* * * * *}"
limit="${OUTBOX_PUBLISH_LIMIT:-100}"
cron_file="/etc/cron.d/${APP_SERVICE}-outbox-publish"
lock_file="/tmp/${APP_SERVICE}-outbox-publish.lock"
command_name="app:${APP_SERVICE}:outbox:publish"

cat >"$cron_file" <<EOF
SHELL=/bin/sh
PATH=/usr/local/sbin:/usr/local/bin:/usr/sbin:/usr/bin:/sbin:/bin
APP_ENV=${APP_ENV:-dev}
APP_DEBUG=${APP_DEBUG:-0}
APP_SERVICE=${APP_SERVICE}

${schedule} root flock -n ${lock_file} php /var/www/app/bin/console --no-debug ${command_name} --limit=${limit} >> /proc/1/fd/1 2>> /proc/1/fd/2
EOF

chmod 0644 "$cron_file"
echo "Registered ${command_name} on schedule '${schedule}' with limit ${limit}."

exec cron -f
