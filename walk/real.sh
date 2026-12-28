. walk/lib.sh
# an existing and a new project with one commit of the user package as its next release
export COMPOSER_NO_INTERACTION=1 COMPOSER_MEMORY_LIMIT=-1; composer config -g github-oauth.github.com "$GH_TOKEN" 2>/dev/null; composer --version
ENTRIES=; S=$(openssl rand -hex 16); echo "::add-mask::$S"; F=0
bad() { result "$@"; F=1; }
have() { composer show 2>/dev/null | grep -E '^(egulias/email-validator|se7enxweb/(email-validator|ezplatform-user|exponential-platform-dxp|exponential|synergy)|swiftmailer/swiftmailer) ' | awk '{print $1, $2}' | sed 's,.*/,,' | paste -sd, ; }
offer() { [ -n "$BRANCH" ] || php ../walk/nextrelease.php se7enxweb/ezplatform-user "$VERSION" "$COMMIT"; }
create() { composer create-project --no-install --no-scripts --no-progress "se7enxweb/exponential-platform-legacy:$RELEASE" "$1" >/dev/null 2>&1; result "$1 project of $RELEASE" "exit $?"; }
common() { # what every project has to pass
    composer show 2>/dev/null | grep -q '^egulias/email-validator ' && bad "$1, original package" "still installed"
    composer show se7enxweb/email-validator 2>/dev/null | grep -q '^versions.* 3\.2\.7' || bad "$1, validator" "3.2.7 is not installed"
    [ "$(php -r '$j=json_decode(file_get_contents("composer.lock"),true); foreach($j["packages"] as $p) if($p["name"]==="se7enxweb/ezplatform-user") echo $p["source"]["reference"];')" = "$COMMIT" ] || bad "$1, user package" "not the commit"
    composer audit --locked --no-dev --abandoned=ignore >"$RUNNER_TEMP/audit" 2>&1; s=$?; result "$1, composer audit" "exit $s"; [ $s = 0 ] || { grep -E 'Package |Advisory ID|Severity' "$RUNNER_TEMP/audit"; F=1; }
    php ../walk/addresses.php || F=1
}
environment() {
    if [ "$LINE" = 2.5 ]; then
        export SYMFONY_ENV=prod SYMFONY_DEBUG=0 SYMFONY_SECRET=$S DATABASE_DRIVER=pdo_sqlite DATABASE_CHARSET=utf8 DATABASE_NAME=exponential
        cp app/config/parameters.yml.dist app/config/parameters.yml
    else export APP_ENV=dev SERVER_ENVIRONMENT=dev; { echo "APP_SECRET=$S"; echo 'DATABASE_URL="sqlite:///%kernel.project_dir%/var/data_dev.db"'; } >> .env.local; fi
}
site() { # assets, server, pages
local ADMIN
if [ "$LINE" = 2.5 ]; then
    r php bin/console assets:install --symlink --relative web; r php bin/console ezpublish:legacy:assets_install --symlink --relative web; r php bin/console ezpublish:legacybundles:install_extensions
    php bin/console ezpublish:legacy:script bin/php/ezpgenerateautoloads.php >/dev/null 2>&1; echo "autoloads: exit $?"
    r php bin/console bazinga:js-translation:dump web/assets --merge-domains; command -v yarn >/dev/null || npm install -g yarn@1 >/dev/null 2>&1; r yarn install --non-interactive --silent; r yarn encore production; r node_modules/.bin/encore production --config-name app; r php bin/console assetic:dump
    r php bin/console cache:clear; php -S 127.0.0.1:$2 -t web web/app.php >"$RUNNER_TEMP/server" 2>&1 & ADMIN=/admin/login
else
    command -v yarn >/dev/null || npm install -g yarn@1 >/dev/null 2>&1; r yarn install --frozen-lockfile --non-interactive --silent; r yarn build:dev; r yarn ez
    php -S 127.0.0.1:$2 -t public public/index.php >"$RUNNER_TEMP/server" 2>&1 & ADMIN=/adminui/login
fi
sleep 4
for u in / $ADMIN /user/forgot-password /legacy_admin/user/login; do c=$(curl -s -L -m 280 -o "$RUNNER_TEMP/page" -w '%{http_code}' "http://127.0.0.1:$2$u"); [ "$c" = 200 ] && result "$1, page $u" 200 || { result "$1, page $u" "$c"; [ $u = /user/forgot-password ] || F=1; }; done
grep -hE 'CRITICAL|Uncaught' var/log/*.log var/logs/*.log 2>/dev/null | cut -c1-400 | sort -u | head -4
}
N=; [ "$LINE" = 2.5 ] && N=--no-scripts
create existing; cd existing || exit 1; environment
COMPOSER_NO_SECURITY_BLOCKING=1 composer install --no-progress $N >"$RUNNER_TEMP/old" 2>&1; s=$?; result "existing project, as installed before" "exit $s | $(have)"; [ $s = 0 ] || { tail -30 "$RUNNER_TEMP/old"; exit 1; }
if [ "$LINE" = 2.5 ]; then r php bin/console cache:clear; r php bin/console ezplatform:install exponential-oss; else r php bin/console exponential:install exponential-oss --no-interaction; r php bin/console lexik:jwt:generate-keypair --skip-if-exists; r php bin/console ezplatform:graphql:generate-schema; fi
offer || exit 1
if [ "$LINE" = 3.3 ] && php -r 'exit(PHP_VERSION_ID < 80100 ? 0 : 1);'; then
    composer update --no-progress $N >"$RUNNER_TEMP/new" 2>&1; result "existing project, composer update without entries for client-common" "exit $? | $(have)"; grep -E 'client-common' "$RUNNER_TEMP/new" | sort -u | cut -c1-200 | head -3
    composer update --no-progress $N se7enxweb/ezplatform-user egulias/email-validator >"$RUNNER_TEMP/new" 2>&1; s=$?; [ $s = 0 ] && result "existing project, update of the two packages by name" "exit 0 | $(have)" || { bad "existing project, update of the two packages by name" "exit $s"; tail -20 "$RUNNER_TEMP/new"; }
    php ../walk/entries.php; ENTRIES=1
fi
if [ -n "$BRANCH" ] && [ -z "$ENTRIES" ]; then php ../walk/entries.php; fi
composer update --no-progress $N >"$RUNNER_TEMP/new" 2>&1; s=$?; result "existing project, composer update" "exit $s | $(have)"; grep -E 'email-validator|ezplatform-user' "$RUNNER_TEMP/new" | sort -u | head; [ $s = 0 ] || { tail -40 "$RUNNER_TEMP/new"; exit 1; }
common "existing project"
r php bin/console cache:clear; r php bin/console cache:warmup; php bin/console about >/dev/null 2>&1; s=$?; [ $s = 0 ] && result "existing project, console" "exit 0" || bad "existing project, console" "exit $s"
site "existing project" 8080
cd ..; if [ -n "$BRANCH" ]; then # the release branch, with the packages as they are published
    composer create-project --no-install --no-scripts --no-progress --stability=dev --repository='{"type":"vcs","url":"https://github.com/se7enxweb/exponential-platform-legacy.git"}' "se7enxweb/exponential-platform-legacy:dev-$BRANCH" new >"$RUNNER_TEMP/create" 2>&1; s=$?; [ $s = 0 ] && result "new project of $BRANCH" "exit 0" || { bad "new project of $BRANCH" "exit $s"; tail -8 "$RUNNER_TEMP/create"; }
else create new; fi
cd new || exit 1; environment
offer || exit 1
[ -z "$ENTRIES$BRANCH" ] || [ -n "$BRANCH" ] || php ../walk/entries.php
composer update --no-progress $N >"$RUNNER_TEMP/new" 2>&1; s=$?; [ $s = 0 ] && result "new project, installed" "exit 0 | $(have)" || { bad "new project, installed" "exit $s"; tail -40 "$RUNNER_TEMP/new"; exit 1; }
common "new project"; r php bin/console cache:clear; php bin/console about >/dev/null 2>&1; s=$?; [ $s = 0 ] && result "new project, console" "exit 0" || bad "new project, console" "exit $s"
if [ -n "$BRANCH" ]; then r php bin/console exponential:install exponential-oss --no-interaction; r php bin/console lexik:jwt:generate-keypair --skip-if-exists; r php bin/console ezplatform:graphql:generate-schema; r php bin/console cache:clear; site "new project" 8081; fi
php -r '$n=function($f){foreach(json_decode(file_get_contents($f),true)["packages"] as $p)$r[$p["name"]]=$p["version"];return $r;}; $a=$n("../existing/composer.lock");$b=$n("composer.lock"); echo "packages that differ between the two: ",json_encode(array_diff_assoc($a,$b)+array_diff_assoc($b,$a)),"\n";'
echo "failed: checks $F, commands $FAILED"; [ $F = 0 ] && [ $FAILED = 0 ]
