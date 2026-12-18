#!/usr/bin/env bash
# Deploy do Caixa Secreta em homologacao. Fica instalado NO SERVIDOR em
# /home/gorillas/bin/caixasecreta-deploy e e o unico comando que a chave SSH do
# GitHub Actions executa (authorized_keys com `restrict,command=`). Esta copia
# no repo e a referencia: mudou aqui, reinstale no servidor a mao; o Actions nao
# consegue alterar o proprio script de proposito.
#
# Uso (pelo Actions):  tar -czf - -C public build | ssh ... <sha-de-40-hex>
# stdin = assets ja compilados (public/build).
set -euo pipefail

readonly APP_DIR=/app/www/caixasecreta
readonly DB_FILE=/app/www/caixasecreta-data/database.sqlite
readonly BACKUP_DIR=/app/backups/caixasecreta
readonly LARADOCK_DIR=/app/laradock
readonly BACKUP_RETENTION_DAYS=7
readonly LOCK_FILE=/tmp/caixasecreta-deploy.lock

log() { echo "[deploy] $*"; }
die() { log "ERRO: $*" >&2; exit 1; }

target_sha() {
  local sha=${SSH_ORIGINAL_COMMAND:-${1:-}}
  [[ $sha =~ ^[0-9a-f]{40}$ ]] || die "informe o SHA completo (40 hex)"
  echo "$sha"
}

receive_assets() {
  local archive=$1
  cat > "$archive"
  # grep -q fecharia o pipe cedo e o pipefail acusaria falha no tar: lista antes.
  local listing; listing=$(tar -tzf "$archive")
  grep -qx 'build/manifest.json' <<< "$listing" || die "assets sem build/manifest.json"
}

# Copia consistente (nao cp: o SQLite esta em WAL). O host nao tem sqlite3: o
# .backup roda no workspace (como laradock, dono do banco) numa copia temporaria
# ao lado do banco, e daqui ela vai para o diretorio de backup. Primeiro deploy:
# banco vazio, nada a copiar.
backup_database() {
  if [[ ! -s $DB_FILE ]]; then log "banco ainda vazio: sem backup"; return; fi
  local tmp_name=backup-tmp.sqlite tmp_dir dest
  tmp_dir=$(dirname "$DB_FILE")
  dest="$BACKUP_DIR/caixasecreta_$(date +%F_%H%M%S).sqlite"
  cd "$LARADOCK_DIR"
  if ! docker compose exec -T -u laradock -w /var/www/caixasecreta-data workspace bash -c \
      "rm -f $tmp_name && sqlite3 database.sqlite \".backup '$tmp_name'\" && [ \"\$(sqlite3 $tmp_name 'PRAGMA integrity_check;')\" = ok ]" < /dev/null \
    || ! cp "$tmp_dir/$tmp_name" "$dest"; then
    rm -f "$dest" "$tmp_dir/$tmp_name"; die "backup falhou: deploy abortado"
  fi
  rm -f "$tmp_dir/$tmp_name"
  chmod 600 "$dest"
  find "$BACKUP_DIR" -name 'caixasecreta_*.sqlite' -mtime +"$BACKUP_RETENTION_DAYS" -delete
  log "backup: $dest"
}

# reset --hard (nao pull) e sem `git clean`: clean apagaria .env e storage.
update_code() {
  local sha=$1
  cd "$APP_DIR"
  git fetch --quiet origin main
  git merge-base --is-ancestor "$sha" origin/main || die "$sha nao esta na main"
  git reset --quiet --hard "$sha"
}

install_assets() {
  local archive=$1
  rm -rf "$APP_DIR/public/build"
  tar -xzf "$archive" -C "$APP_DIR/public" --no-same-owner
}

# Composer como root (o clone e do gorillas); depois tudo volta para o uid 1000
# (www-data do php-fpm) e artisan roda como laradock, para o SQLite/WAL nascer
# com o dono certo.
build_and_migrate() {
  cd "$LARADOCK_DIR"
  docker compose exec -T workspace bash -s <<'DENTRO'
set -e
cd /var/www/caixasecreta
composer install --no-dev --optimize-autoloader --no-interaction
chown -R 1000:1000 vendor storage bootstrap/cache
chmod -R ug+rwX storage bootstrap/cache
DENTRO
  docker compose exec -T -u laradock -w /var/www/caixasecreta workspace \
    bash -c 'php artisan migrate --force && php artisan optimize && php artisan deploy:check' < /dev/null
}

# schedule:work e processo longo: codigo novo so entra com restart. So o nosso programa.
restart_scheduler() {
  cd "$LARADOCK_DIR"
  docker compose exec -T php-worker supervisorctl restart caixasecreta-scheduler < /dev/null
}

main() {
  local sha archive
  sha=$(target_sha "$@")
  exec 9> "$LOCK_FILE"; flock -n 9 || die "outro deploy em andamento"
  archive=$(mktemp); trap "rm -f '$archive'" EXIT

  receive_assets "$archive"
  backup_database
  update_code "$sha"
  install_assets "$archive"
  build_and_migrate
  restart_scheduler
  log "DEPLOY_CAIXASECRETA_OK $sha"
}

main "$@"
