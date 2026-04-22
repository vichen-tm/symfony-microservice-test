#!/bin/sh

set -eu

if [ "$#" -eq 0 ]; then
    echo "Usage: start-worker.sh <transport> [transport...]" >&2
    exit 1
fi

exec php /var/www/app/bin/console \
    --no-debug \
    messenger:consume \
    --time-limit="${MESSENGER_TIME_LIMIT:-3600}" \
    --memory-limit="${MESSENGER_MEMORY_LIMIT:-128M}" \
    -vv \
    "$@"
