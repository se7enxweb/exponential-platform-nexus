. walk/lib.sh
# Platform Legacy 4.6.23.17 with released packages only: a plain composer update
export COMPOSER_NO_INTERACTION=1 COMPOSER_MEMORY_LIMIT=-1; composer config -g github-oauth.github.com "$GH_TOKEN" 2>/dev/null; F=0
bad() { result "$@"; F=1; }
have() { php -r '$n=[]; foreach (json_decode(file_get_contents("composer.lock"),true)["packages"] as $p) if (preg_match("~email-validator$|layouts-core$|^se7enxweb/user$|client-common$|dxp-core$~",$p["name"])) $n[]=$p["name"]." ".$p["version"]; echo implode(", ",$n);'; }
composer create-project --no-install --no-scripts --no-progress "se7enxweb/exponential-platform-legacy:v4.6.23.17" p >/dev/null 2>&1; cd p || exit 1
if [ "$LAYOUTS" = without ]; then php -r '$c=json_decode(file_get_contents("composer.json")); foreach (["netgen/layouts-ibexa","netgen/layouts-standard","se7enxweb/layouts-core","se7enxweb/content-browser"] as $n) unset($c->require->$n); file_put_contents("composer.json",json_encode($c,448)."\n");'; fi
if [ "$KIND_" = existing ]; then
    COMPOSER_NO_SECURITY_BLOCKING=1 composer update --no-install --no-scripts --no-progress --with se7enxweb/user:4.6.33.1 --with egulias/email-validator:3.2.6 >"$RUNNER_TEMP/o" 2>&1; s=$?; [ $s = 0 ] && result "project as before" "$(have)" || { bad "project as before" "exit $s"; tail -20 "$RUNNER_TEMP/o"; exit 1; }
fi
composer update --no-install --no-scripts --no-progress >"$RUNNER_TEMP/n" 2>&1; s=$?
if [ $s = 0 ]; then result "$KIND_ project $LAYOUTS layouts, composer update" "exit 0 | $(have)"; else bad "$KIND_ project $LAYOUTS layouts, composer update" "exit $s"; grep -A14 'Problem 1' "$RUNNER_TEMP/n" | cut -c1-500 | head -20; exit 1; fi
composer show --locked se7enxweb/user | grep -q '^versions.*4\.6\.33\.2' || bad "user package" "not 4.6.33.2"
have | grep -q egulias && bad "original package" "still there"; [ "$LAYOUTS" = with ] || { have | grep -q layouts-core && bad "layouts-core" "still there"; }
composer audit --locked --no-dev --abandoned=ignore >"$RUNNER_TEMP/a" 2>&1; s=$?; [ $s = 0 ] && result "audit" "exit 0" || { bad "audit" "exit $s"; grep -E 'Package |Advisory ID' "$RUNNER_TEMP/a"; }
composer install --no-scripts --no-progress >"$RUNNER_TEMP/i" 2>&1; s=$?; [ $s = 0 ] && result "install" "exit 0" || { bad "install" "exit $s"; tail -12 "$RUNNER_TEMP/i"; }
php ../walk/addresses.php || F=1
exit $F
