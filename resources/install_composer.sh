#!/bin/bash
set -e

PLUGIN_DIR="$(cd -- "$(dirname -- "${BASH_SOURCE[0]}")/.." && pwd)"
PLUGIN_ID="$(basename "$PLUGIN_DIR")"
cd "$PLUGIN_DIR"

HR=$(printf '=%.0s' {1..70})
START_TIME=$(date +%s)
START_DATE=$(date '+%d/%m/%Y %H:%M:%S')
printf '%s\n== %s == Installation des dependances de %s\n%s\n\n' "$HR" "$START_DATE" "$PLUGIN_ID" "$HR"

show_duration() {
    local seconds=$1
    if (( seconds > 59 )); then
        printf '[%d:%02d]' "$((seconds / 60))" "$((seconds % 60))"
    else
        printf '[%dsec]' "$seconds"
    fi
}

log_finish() {
	local exit_code=$?
	local end_time
	local end_date
	local duration
	end_time=$(date +%s)
	end_date=$(date '+%d/%m/%Y %H:%M:%S')
	duration=$(show_duration "$((end_time - START_TIME))")
	printf '\n%s\n' "$HR"
	if (( exit_code == 0 )); then
		printf '== OK == Installation reussie (fin: %s) %s\n' "$end_date" "$duration"
	else
		printf '== KO == Erreur d installation (code: %s, fin: %s) %s\n' "$exit_code" "$end_date" "$duration"
	fi
	printf '%s\n' "$HR"
}
trap log_finish EXIT

export COMPOSER_ALLOW_SUPERUSER=1
export COMPOSER_HOME="/tmp/composer"

composer install --no-ansi --no-dev --no-interaction --no-plugins --no-progress --no-scripts --optimize-autoloader
chown -R www-data:www-data "$PLUGIN_DIR"