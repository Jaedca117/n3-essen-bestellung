#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/.."

# Eigene MariaDB ohne veröffentlichte Ports, Projekt-Volumes oder Zugriff auf die laufende Anwendung.
web=$(docker compose images -q web)
if [[ -z "$web" ]]; then web=$(docker build -q ./docker); fi
db=$(docker run --rm -d --network none --tmpfs /var/lib/mysql \
    -e MARIADB_DATABASE=upgrade -e MARIADB_USER=upgrade -e MARIADB_PASSWORD=upgrade \
    -e MARIADB_RANDOM_ROOT_PASSWORD=1 mariadb:11.4.14)
trap 'docker stop "$db" >/dev/null' EXIT
for i in {1..60}; do
    if docker exec "$db" healthcheck.sh --connect --innodb_initialized >/dev/null 2>&1; then break; fi
    sleep 1
done
docker exec "$db" healthcheck.sh --connect --innodb_initialized

for revision in a13d2e6 4dfe387; do
    git archive "$revision" src sql | docker run --rm -i --network "container:$db" \
        -v "$PWD/src:/app/src:ro" -v "$PWD/sql:/app/sql:ro" -v "$PWD/tests:/app/tests:ro" \
        -w /app "$web" sh -ec '
            mkdir /old
            tar -xf - -C /old
            php tests/upgrade.php seed "$1"
            php tests/upgrade.php check "$1"
        ' sh "$revision"
done
