#!/bin/bash
set -eo pipefail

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

# Paquets installes, un par ligne: "nom version" (rien si vendor n'existe pas encore)
list_packages() {
    [[ -f vendor/composer/installed.json ]] || return 0
    composer show --no-ansi --no-interaction --no-plugins 2>/dev/null | awk '{print $1, $2}' || true
}

# Versions installees, avec l'ancienne version si elle a change
show_packages() {
    printf '\nVersions installees:\n'
    awk 'NR == FNR { old[$1] = $2; next }
        {
            note = ""
            if (!($1 in old)) note = " (nouveau)"
            else if (old[$1] != $2) note = " (avant: " old[$1] ")"
            printf "  - %s %s%s\n", $1, $2, note
        }' <(printf '%s\n' "$PACKAGES_BEFORE") <(list_packages)
}

export COMPOSER_ALLOW_SUPERUSER=1
export COMPOSER_HOME="/tmp/composer"
export COMPOSER_ROOT_VERSION="1.0.0" # evite l'avertissement "could not detect the root package version"

PACKAGES_BEFORE=$(list_packages)

# Lignes masquees: detail par paquet (repris dans le resume) et annonce de "composer fund" (lance plus bas)
composer install --no-ansi --no-dev --no-interaction --no-plugins --no-progress --no-scripts --optimize-autoloader 2>&1 \
    | sed -uE '/^ *- (Downloading|Installing|Upgrading|Downgrading) /d; /looking for funding\.$/d; /composer fund/d'

show_packages

printf '\n'
composer fund --no-ansi --no-interaction --no-plugins 2>&1 || true

chown -R www-data:www-data "$PLUGIN_DIR"
