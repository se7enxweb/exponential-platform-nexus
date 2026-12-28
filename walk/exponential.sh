. walk/lib.sh
composer config -g github-oauth.github.com "$GH_TOKEN" 2>/dev/null
r git clone -q --depth 1 -b "$BRANCH" https://github.com/se7enxweb/exponential.git exponential || exit 1
cd "$X"; result "Exponential commit" "$(git log -1 --format=%H)"
# a branch counts as main, which some extensions require
export COMPOSER_ROOT_VERSION=dev-main
r composer install --no-progress || exit 1
theme=$(composer show se7enxweb/sevenx-themes-media 2>/dev/null | awk '/^versions/{print $NF}'); result "theme (expected $THEME_VERSION)" "$theme"
export EXP_INSTALL_DB_PASSWORD="$DB_PW"
[ "$DB" = mysql ] && A="--db-port=3306 --db-user=root" || A="--db-port=5432 --db-user=site"
r php bin/php/console exp:install --db="$DB" --db-host=127.0.0.1 $A --db-name=site --package="$PACKAGE" --url=http://127.0.0.1:8001 --title=Demo --password="$ADMIN_PW" --no-crontab --apply
# The help manuals are built in the background; this test does not need them
pkill -f expcontentjob.php; sleep 2
[ "$DB" = mysql ] && op=regexp || op='~'
result "objects" "$(sql 'select count(*) from ezcontentobject')"
result "texts that still hold a remote ID (expected 0)" "$(sql "select count(*) from ezcontentobject_attribute a join ezcontentobject o on o.id=a.contentobject_id and o.current_version=a.version where a.data_type_string='ezxmltext' and a.data_text $op '(object|node)_remote_id'")"
result "embed and link relations" "$(sql "select count(*) from ezcontentobject_link l join ezcontentobject f on f.id=l.from_contentobject_id and f.current_version=l.from_contentobject_version join ezcontentobject t on t.id=l.to_contentobject_id where (l.relation_type & 6) <> 0 and l.contentclassattribute_id=0")"
result "relations to a missing object (expected 0)" "$(sql "select count(*) from ezcontentobject_link l join ezcontentobject f on f.id=l.from_contentobject_id and f.current_version=l.from_contentobject_version left join ezcontentobject t on t.id=l.to_contentobject_id where t.id is null")"
cp ../walk/accounts.php ../walk/pages.php var/tmp/ 2>/dev/null || { mkdir -p var/tmp; cp ../walk/accounts.php ../walk/pages.php var/tmp/; }
r php bin/php/ezexec.php var/tmp/accounts.php -s adminui
for s in site bold bold_ger; do for who in anonymous member; do WHO=$who php bin/php/ezexec.php var/tmp/pages.php -s $s; done; done
cp var/tmp/pages-*.json ../out/
exit $FAILED
