. walk/lib.sh
# a project of line 2.5 is updated the way a customer without a GitHub token does it
export COMPOSER_NO_INTERACTION=1 COMPOSER_MEMORY_LIMIT=-1; F=0; PR='se7enxweb/ezplatform-user v1.0.15 5ce8e362ca6ad491b1eaaaa5d7d2c6910b83c23e'
token() { composer config -g github-oauth.github.com "$GH_TOKEN" 2>/dev/null; }; notoken() { composer config -g --unset github-oauth.github.com; }
check() { composer "${@:2}" --no-progress --no-scripts >"$RUNNER_TEMP/u" 2>&1; local s=$?; [ $s = 0 ] || tail -14 "$RUNNER_TEMP/u"; result "$1" "exit $s | validator $(composer show se7enxweb/email-validator 2>/dev/null | awk '/^versions/{print $4}'), thanks $(composer show symfony/thanks 2>/dev/null | awk '/^versions/{print $4}')"; return $s; }
token; composer create-project --no-install --no-scripts "se7enxweb/exponential-platform-legacy:v2.5.0.15" a >/dev/null 2>&1
cd a; COMPOSER_NO_SECURITY_BLOCKING=1 composer install --no-progress --no-scripts >"$RUNNER_TEMP/i" 2>&1; result "project v2.5.0.15 installed" "exit $?"; cd ..; cp -a a b; cp -a a c
( cd a; php ../walk/nextrelease.php $PR; notoken; check "unchanged, update" update ); token
( cd b; php ../walk/nextrelease.php $PR; composer config allow-plugins.symfony/thanks false; notoken; check "plugin switched off, update" update ) || F=1; token
( cd c; php ../walk/nextrelease.php $PR; notoken; check "plugin removed" remove symfony/thanks && check "plugin removed, then update" update ) || F=1; token
composer create-project --no-install --no-scripts --stability=dev --repository='{"type":"vcs","url":"https://github.com/se7enxweb/exponential-platform-legacy.git"}' "se7enxweb/exponential-platform-legacy:dev-without-thanks-2.5" n >"$RUNNER_TEMP/c" 2>&1 || tail -8 "$RUNNER_TEMP/c"
( cd n; php ../walk/nextrelease.php $PR; check "new project of the branch, install" update; notoken; check "new project of the branch, update" update ) || F=1
exit $F
