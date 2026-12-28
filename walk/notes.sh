. walk/lib.sh
# the update commands of the release notes, in a project of the release before
export COMPOSER_NO_INTERACTION=1 COMPOSER_MEMORY_LIMIT=-1; composer config -g github-oauth.github.com "$GH_TOKEN" 2>/dev/null; F=0
have() { php -r '$n=[]; foreach (json_decode(file_get_contents("composer.lock"),true)["packages"] as $p) if (preg_match("~/(email-validator|layouts-core|user|ezplatform-user|client-common|message|exponential-platform-dxp-core|sevenx-themes-media)$~",$p["name"]) && $p["name"]!=="psr/http-message") $n[]=preg_replace("~.*/~","",$p["name"])." ".$p["version"]; echo implode(", ",$n);'; }
go() { local n=$1; shift; composer update "$@" --no-install --no-scripts --no-progress >"$RUNNER_TEMP/u" 2>&1; local s=$?; result "$n" "exit $s | $(have)"; [ $s = 0 ] || { F=1; grep -A12 'Problem 1' "$RUNNER_TEMP/u" | cut -c1-400 | head -14; }; }
composer create-project --no-install --no-scripts --no-progress "se7enxweb/exponential-platform-nexus:$RELEASE" p >/dev/null 2>&1; cd p || exit 1; result "project $RELEASE" "$(have)"
if [ "$RELEASE" = v1.2.0.13 ]; then
    go "command of the notes" se7enxweb/exponential-platform-dxp-core se7enxweb/sevenx-themes-media se7enxweb/user se7enxweb/layouts-core egulias/email-validator
else
    go "first command of the notes" se7enxweb/ezplatform-user se7enxweb/layouts-core egulias/email-validator
    php ../walk/entries.php; go "second command, with the entries" php-http/client-common php-http/message
fi
composer audit --locked --no-dev --abandoned=ignore >"$RUNNER_TEMP/a" 2>&1; s=$?; result "audit" "exit $s"; [ $s = 0 ] || { F=1; grep -E 'Package |Advisory ID' "$RUNNER_TEMP/a"; }
composer install --no-scripts --no-progress >"$RUNNER_TEMP/i" 2>&1; s=$?; result "install" "exit $s"; [ $s = 0 ] || F=1; php ../walk/addresses.php || F=1
go "complete update afterwards"
exit $F
