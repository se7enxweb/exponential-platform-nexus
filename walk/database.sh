. walk/lib.sh
case "$DB" in
    mysql) docker run -d --name db -p 3306:3306 -e MARIADB_ROOT_PASSWORD="$DB_PW" -e MARIADB_DATABASE=site mariadb:11.4 --character-set-server=utf8mb4 --collation-server=utf8mb4_unicode_520_ci >/dev/null; V='select version()' ;;
    pgsql) docker run -d --name db -p 5432:5432 -e POSTGRES_USER=site -e POSTGRES_PASSWORD="$DB_PW" -e POSTGRES_DB=site postgres:18 >/dev/null; V='select version()' ;;
    sqlite) result database "SQLite $(sqlite3 --version | cut -d' ' -f1)"; exit 0 ;;
esac
for i in $(seq 90); do sql 'select 1' >/dev/null 2>&1 && break; sleep 2; done
result database "$(sql "$V")"
