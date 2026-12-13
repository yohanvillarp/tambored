#!/usr/bin/env bash
# Backup de la pila ya desplegada. Coordina una pausa de escrituras cuando
# necesites una copia consistente entre la base y los archivos.
set -euo pipefail
umask 077

if [[ $# -ne 2 ]]; then
    printf 'Uso: %s ARCHIVO_PRIVADO DIRECTORIO_RESPALDOS\n' "$0" >&2
    exit 2
fi

private_env=$1
backup_root=$2
deploy_dir=$(cd -- "$(dirname -- "$0")" && pwd)
mkdir -p -- "$backup_root"
backup_path=$(mktemp -d "$backup_root/.cauce-$(date -u +%Y%m%dT%H%M%SZ)-XXXXXXXX")
compose=(docker compose --env-file "$private_env" -f "$deploy_dir/compose.yaml")

"${compose[@]}" exec -T db sh -ec '
    export MYSQL_PWD="$MARIADB_PASSWORD"
    exec mariadb-dump --single-transaction --quick --no-tablespaces --hex-blob --user="$MARIADB_USER" "$MARIADB_DATABASE"
' | gzip -c > "$backup_path/db.sql.gz"
"${compose[@]}" exec -T --user root web tar -C /app/public/fileadmin -czf - . > "$backup_path/fileadmin.tar.gz"
"${compose[@]}" exec -T --user root web tar -C /app/var/caucereports -czf - . > "$backup_path/private-media.tar.gz"

(
    cd -- "$backup_path"
    gzip -t db.sql.gz fileadmin.tar.gz private-media.tar.gz
    sha256sum db.sql.gz fileadmin.tar.gz private-media.tar.gz > SHA256SUMS
)
backup_name=${backup_path##*/}
final_path="$backup_root/${backup_name#.}"
mv -- "$backup_path" "$final_path"
printf '%s\n' "$final_path"
