#!/usr/bin/env bash
# What happens to a site when somebody follows the message, and when the setting is taken back.
set -u
if [ "$DATABASE" = mysql ]; then
  q() { docker exec db mysql -h127.0.0.1 -uroot -proot -N -e "$1" site 2>&1 | grep -v 'Using a password'; }
  export_db() { docker exec db mysqldump -h127.0.0.1 -uroot -proot --skip-dump-date --skip-extended-insert site 2>/dev/null; }
  restore() {
    docker exec db mysql -h127.0.0.1 -uroot -proot -e 'DROP DATABASE site; CREATE DATABASE site CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci' 2>/dev/null
    docker exec -i db mysql -h127.0.0.1 -uroot -proot site < "../$1.sql" 2>/dev/null
  }
else
  q() { docker exec db psql -h127.0.0.1 -Usite -At -c "$1" site 2>&1; }
  export_db() { docker exec db pg_dump -h127.0.0.1 -Usite --inserts site | grep -vE '^.(un)?restrict '; }
  restore() {
    docker exec db psql -h127.0.0.1 -Usite -q -c 'DROP SCHEMA public CASCADE' -c 'CREATE SCHEMA public' site
    docker exec -i db psql -h127.0.0.1 -Usite -q site < "../$1.sql" > /dev/null
  }
fi
dump() { export_db > "../$1.sql"; echo "DUMP $1: $(wc -l < "../$1.sql") lines"; }
changes() { echo "CHANGES $1 -> $2: $(diff "../$1.sql" "../$2.sql" | grep -c '^[<>]') lines"; diff "../$1.sql" "../$2.sql" | grep '^[<>]' | cut -c1-160 | head -25; }
rows() { echo "ROWS ibexa_content $(q 'SELECT COUNT(*) FROM ibexa_content'), ezcontentobject $(q 'SELECT COUNT(*) FROM ezcontentobject'), ibexa_user $(q 'SELECT COUNT(*) FROM ibexa_user'), ezuser $(q 'SELECT COUNT(*) FROM ezuser')"; }
run() { echo "--- php bin/console $*"; php bin/console "$@" --no-interaction 2>&1 | grep -v '^ *$' | cut -c1-220 | tail -n 25; echo "STATUS ${PIPESTATUS[0]}"; }
pages() { for path in / /admin/login /legacy_site/ /legacy_admin/user/login; do code=$(curl -s -L -o page.html -w '%{http_code}' "http://127.0.0.1:8081$path"); echo "PAGE [$1] $path: $code, $(wc -c < page.html) bytes, $(grep -o '<title>[^<]*' page.html | head -1)"; done; }
names_on() { printf 'ibexa:\n    shared_database:\n        names: exponential\n' > config/packages/zz_names.yaml; run cache:clear; }
names_off() { mv config/packages/zz_names.yaml "../names.$(date +%s%N)"; run cache:clear; }

(php -S 127.0.0.1:8081 -t public public/index.php > ../server.log 2>&1 &)
sleep 5
echo "===== 1 The site as it is"
rows; pages before; dump before
run exponential:database:check
run exponential:database:adopt
run exponential:database:switch --help >/dev/null
echo "===== 2 The advice followed"
names_on
pages "with the setting"; rows
run exponential:database:check
run exponential:database:adopt
run exponential:database:adopt --apply --backup-exists
pages "after adopt"; rows; dump adopted; changes before adopted
echo "===== 3 The line removed"
names_off
pages "line removed"; rows; dump removed; changes before removed
run exponential:database:check
echo "===== 4 exponential:install with the setting, as adopt says"
names_on
run exponential:install exponential-oss
rows; dump installed; changes before installed
names_off
pages "line removed after install"; rows
echo "===== 5 The corrected core"
restore before; rows
cp -R ../check/core/src vendor/se7enxweb/exponential-platform-dxp-core/
run cache:clear
run exponential:database:check; run exponential:database:adopt
names_on
run exponential:database:check; run exponential:database:adopt
echo "----- content in the tables of Exponential, both tables there"
q "INSERT INTO ezcontentobject (id, contentclass_id, name) VALUES (1, 1, 'x')"; rows
run exponential:database:check; run exponential:database:adopt
restore before
names_off
pages "corrected core"
fail=0
php bin/console exponential:database:check --no-interaction >/dev/null 2>&1 || { echo "FAILED: the corrected check"; fail=1; }
exit $fail
