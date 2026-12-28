. walk/lib.sh
# line 2.5 without a stored GitHub token and with the scripts of the project
export COMPOSER_NO_INTERACTION=1 COMPOSER_MEMORY_LIMIT=-1; F=0; BR=release-2.5.0.16
S=$(openssl rand -hex 16); echo "::add-mask::$S"; export SYMFONY_ENV=prod SYMFONY_DEBUG=0 SYMFONY_SECRET=$S DATABASE_DRIVER=pdo_sqlite DATABASE_CHARSET=utf8 DATABASE_NAME=exponential
command -v yarn >/dev/null || npm install -g yarn@1 >/dev/null 2>&1; node -v; yarn -v
bad() { result "$@"; F=1; }
token() { composer config -g github-oauth.github.com "$GH_TOKEN" 2>/dev/null; }; notoken() { composer config -g --unset github-oauth.github.com; }
offer() { curl -sf https://repo.packagist.org/p2/se7enxweb/ezplatform-user.json | grep -q '"version":"v1.0.15"' && { echo "ezplatform-user v1.0.15 is released"; return; }; php ../walk/nextrelease.php se7enxweb/ezplatform-user v1.0.15 5ce8e362ca6ad491b1eaaaa5d7d2c6910b83c23e; }
version() { composer show "$1" 2>/dev/null | awk '/^versions/{print $4}'; }
new() { find -L "$@" -type f -newer "$RUNNER_TEMP/stamp" 2>/dev/null | wc -l; }
command_() { # name, wanted exit code, composer command with its scripts
    local n=$1 w=$2; shift 2; touch "$RUNNER_TEMP/stamp"; sleep 1; composer "$@" --no-progress >"$RUNNER_TEMP/u" 2>&1; local s=$?
    result "$n" "exit $s | validator $(version se7enxweb/email-validator), user $(version se7enxweb/ezplatform-user), thanks $(version symfony/thanks)"; [ $s = $w ] || { F=1; tail -30 "$RUNNER_TEMP/u" | cut -c1-300; }
    echo "scripts:"; grep -E '^> ' "$RUNNER_TEMP/u" | cut -c1-150
    result "$n, files written" "cache $(new var/cache), autoloads $(new ezpublish_legacy/autoload ezpublish_legacy/var/autoload), web/assets $(new web/assets), web/js and css $(new web/js web/css)"
}
pages() { php -S 127.0.0.1:$2 -t web web/app.php >"$RUNNER_TEMP/server" 2>&1 & sleep 4; local u c; for u in / /admin/login /legacy_admin/user/login; do c=$(curl -s -L -m 280 -o /dev/null -w '%{http_code}' "http://127.0.0.1:$2$u"); [ "$c" = 200 ] && result "$1, page $u" 200 || bad "$1, page $u" "$c"; done; grep -hE 'CRITICAL' var/logs/*.log 2>/dev/null | cut -c1-300 | sort -u | head -3; }
token; composer create-project --no-install --no-scripts "se7enxweb/exponential-platform-legacy:v2.5.0.15" a >/dev/null 2>&1; cd a || exit 1
cp app/config/parameters.yml.dist app/config/parameters.yml; COMPOSER_NO_SECURITY_BLOCKING=1 composer update --no-progress --no-scripts --with se7enxweb/ezplatform-user:1.0.14 --with egulias/email-validator:3.2.6 >"$RUNNER_TEMP/i" 2>&1; result "existing project v2.5.0.15" "exit $? | user $(version se7enxweb/ezplatform-user), original validator $(version egulias/email-validator), thanks $(version symfony/thanks)"
r php bin/console cache:clear; r php bin/console ezplatform:install exponential-oss; offer; cd ..; cp -a a b
notoken; ( cd a; F=0; command_ "existing, unchanged, composer update" 100 update; exit $F ) || F=1
( cd b; F=0; command_ "existing, composer remove symfony/thanks" 0 remove symfony/thanks; command_ "existing, then composer update" 0 update; command_ "existing, composer update once more" 0 update
  composer audit --locked --no-dev --abandoned=ignore >/dev/null 2>&1; s=$?; [ $s = 0 ] && result "existing, audit" "exit 0" || bad "existing, audit" "exit $s"; pages existing 8080; exit $F ) || F=1
token; composer create-project --no-install --no-scripts --stability=dev --repository='{"type":"vcs","url":"https://github.com/se7enxweb/exponential-platform-legacy.git"}' "se7enxweb/exponential-platform-legacy:dev-$BR" n >"$RUNNER_TEMP/c" 2>&1 || tail -8 "$RUNNER_TEMP/c"
cd n || exit 1; offer; cp app/config/parameters.yml.dist app/config/parameters.yml; notoken
command_ "new project of $BR, composer install" 0 install; r php bin/console ezplatform:install exponential-oss
command_ "new project of $BR, composer update" 0 update; pages new 8081
echo "failed: checks $F, commands $FAILED"; [ $F = 0 ] && [ $FAILED = 0 ]
