W=$GITHUB_WORKSPACE; X=$W/exponential; P=$W/platform; mkdir -p "$W/out"; FAILED=0
# run a command as written, show its exit code and time, remember a failure
r() { local t=$SECONDS s; echo "\$ $*"; "$@" </dev/null; s=$?; echo; echo "exit $s, $((SECONDS-t)) s"; [ $s = 0 ] || { FAILED=1; echo "RESULT | command failed | $* | exit $s"; }; return $s; }
sql() { case "$DB" in
    mysql) docker exec -e MYSQL_PWD="$DB_PW" db mariadb -h127.0.0.1 -uroot -N -B site -e "$1" ;;
    pgsql) docker exec db psql -h127.0.0.1 -Usite -tA site -c "$1" ;;
    sqlite) sqlite3 -cmd '.timeout 30000' "$SQLITE_FILE" "$1" ;;
esac; }
result() { echo "RESULT | $1 | $2"; echo "- $1: $2" >> "$GITHUB_STEP_SUMMARY"; }
