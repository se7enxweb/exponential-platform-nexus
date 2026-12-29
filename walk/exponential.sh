. walk/lib.sh
composer config -g github-oauth.github.com "$GH_TOKEN" 2>/dev/null
r git clone -q --depth 1 -b main https://github.com/se7enxweb/exponential.git exponential || exit 1
cd "$X"; result "Exponential commit" "$(git log -1 --format=%H)"
# a branch counts as main, which some extensions require
export COMPOSER_ROOT_VERSION=dev-main
r composer install --no-progress || exit 1
result "theme" "$(composer show se7enxweb/sevenx-themes-media 2>/dev/null | awk '/^versions/{print $NF}')"
export EXP_INSTALL_DB_PASSWORD="$DB_PW"
case "$DB" in
    mysql) A="--db-host=127.0.0.1 --db-port=3306 --db-user=root --db-name=site" ;;
    pgsql) A="--db-host=127.0.0.1 --db-port=5432 --db-user=site --db-name=site" ;;
    sqlite) A="--db-name=site.db" ;;
esac
set -o pipefail
r php bin/php/console exp:install --db="$DB" $A --package=sevenx_multisite --url=http://127.0.0.1:8001 --title=Demo --password="$ADMIN_PW" --no-crontab --apply 2>&1 | sed -u -E 's/(Password: *).+/\1(not shown)/; s/--password=[^ ]+/--password=(not shown)/' || exit 1
set +o pipefail
# The help manuals are built in the background; this test does not need them
pkill -f expcontentjob.php; sleep 2
if [ "$DB" = sqlite ]; then
    SQLITE_FILE=$(find "$X/var/storage/sqlite3" -name 'site.db' | head -1); echo "SQLITE_FILE=$SQLITE_FILE" >> "$GITHUB_ENV"
fi
result "objects" "$(sql 'select count(*) from ezcontentobject')"
mkdir -p var/tmp; cp ../walk/pages.php var/tmp/
for s in site bold bold_ger; do php bin/php/ezexec.php var/tmp/pages.php -s $s; done
cp var/tmp/pages-*.json ../out/; ls ../out
exit $FAILED
