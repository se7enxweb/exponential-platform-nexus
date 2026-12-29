. walk/lib.sh
. walk/tables.sh
export APP_ENV=prod SERVER_ENVIRONMENT=local
r git clone -q --depth 1 -b 6.x https://github.com/se7enxweb/exponential-platform-nexus.git platform || exit 1; cd "$P"
r git apply ../walk/patches/nexus.diff || exit 1
case "$DB" in
    mysql) v=mariadb-$(sql 'select version()' | cut -d- -f1); url="mysql://root:$DB_PW@127.0.0.1:3306/site?serverVersion=${v#mariadb-}-MariaDB&charset=utf8mb4" ;;
    pgsql) v=18; url="postgresql://site:$DB_PW@127.0.0.1:5432/site?serverVersion=18&charset=utf8" ;;
    sqlite) v=3; url="sqlite:///$SQLITE_FILE" ;;
esac
secret=$(openssl rand -hex 16); echo "::add-mask::$secret"
{ echo SERVER_ENVIRONMENT=local; echo APP_ENV=prod; echo "APP_SECRET=$secret"; echo "DATABASE_URL=\"$url\""; echo "DATABASE_VERSION=$v"; echo "MESSENGER_TRANSPORT_DSN=sync://"; } > .env.local
printf 'imports:\n    - { resource: prod.yaml }\n\nibexa:\n    shared_database:\n        exponential_root: %s\n' "$X" > config/app/server/local.yaml

# The packages under test: the branches of line 6, and changes that have no pull request yet as patches
# Read with git, not through the API of GitHub: its limit per hour is shared by all jobs of the repository
branch() { composer config "repositories.$1" "{\"type\":\"vcs\",\"url\":\"https://github.com/se7enxweb/$2\",\"no-api\":true}"; }
branch core core; branch layouts-core layouts-core; branch layouts-ibexa layouts-ibexa; branch link ibexa-fieldtype-enhanced-link; branch schema doctrine-schema; branch xmltext ezplatform-xmltext-fieldtype; branch sitebundle site-bundle; branch bridge LegacyBridge
r composer require --no-scripts --no-progress -W \
    "se7enxweb/exponential-platform-dxp-core:$CORE_BRANCH as 6.0.0.99" \
    "se7enxweb/doctrine-schema:6.x-dev as 6.0.0.99" \
    "se7enxweb/layouts-core:$LAYOUTS_CORE_BRANCH as 2.0.99" \
    "se7enxweb/layouts-ibexa:$LAYOUTS_IBEXA_BRANCH as 3.0.99" \
    "se7enxweb/ibexa-fieldtype-enhanced-link:dev-ibexa6 as 3.0.99" \
    "se7enxweb/ezplatform-xmltext-fieldtype:6.x-dev as 6.0.99" \
    "se7enxweb/site-bundle:6.x-dev as 6.0.99" \
    "se7enxweb/legacy-bridge:6.x-dev as 6.0.99" || exit 1
r composer dump-autoload
composer show 2>/dev/null | grep -E "^se7enxweb/(exponential-platform-dxp|doctrine-schema|layouts|.*xmltext|.*enhanced-link|legacy-bridge|site-bundle)" | awk '{print "package", $1, $2, $3}'

C="php bin/console"
r php bin/install-legacy-links; r $C cache:clear || exit 1
tables > "$W/out/tables-before.txt"; columns > "$W/out/columns-before.txt"; result "tables of Exponential" "$(wc -l < "$W/out/tables-before.txt")"
echo "=== the renaming migrations are refused, or have nothing to do"
$C ibexa:doctrine:migrations:migrate --no-interaction 2>&1 | tail -15
tables > "$W/out/tables-migrated.txt"
columns > "$W/out/columns-migrated.txt"
echo "--- new tables of the platform"; diff "$W/out/tables-before.txt" "$W/out/tables-migrated.txt" | grep '^>'
# No table, row or column of Exponential may be missing or different; new tables are allowed
kept() { comm -23 <(sort "$W/out/$1-before.txt") <(sort "$W/out/$1-$2.txt") | tee /dev/stderr | grep -q . && { result "$1 of Exponential after $3" "CHANGED"; FAILED=1; } || result "$1 of Exponential after $3" "not changed"; }
kept tables migrated "ibexa:doctrine:migrations:migrate"; kept columns migrated "ibexa:doctrine:migrations:migrate"
echo "=== adopt"
r $C exponential:settings:show; r $C exponential:database:adopt; r $C exponential:database:adopt --apply --backup-exists --no-interaction; r $C exponential:database:adopt
r $C cache:clear
tables > "$W/out/tables-adopted.txt"; columns > "$W/out/columns-adopted.txt"; kept tables adopted adopt; kept columns adopted adopt; echo "--- columns the platform added or changed in tables of Exponential"; diff "$W/out/columns-before.txt" "$W/out/columns-adopted.txt" | grep -E "^[<>] (ez|exp|sql)" | head -40; echo "--- tables the platform added or changed"; diff "$W/out/tables-before.txt" "$W/out/tables-adopted.txt"

r $C assets:install --symlink --relative public; r $C ezpublish:legacy:assets_install --symlink --relative --force public
r $C ezpublish:legacybundles:install_extensions --relative; r $C ngsite:symlink:project; r $C ezpublish:legacy:script bin/php/ezpgenerateautoloads.php
r yarn install --silent >"$RUNNER_TEMP/yarn.log" 2>&1; tail -n 4 "$RUNNER_TEMP/yarn.log"
r composer run-script ibexa-assets >"$RUNNER_TEMP/assets.log" 2>&1; tail -n 6 "$RUNNER_TEMP/assets.log"
r yarn build:prod >"$RUNNER_TEMP/build.log" 2>&1; tail -n 12 "$RUNNER_TEMP/build.log"
r $C cache:clear
exit $FAILED
