# which versions Composer chooses for new and existing projects
composer config -g github-oauth.github.com "$GH_TOKEN" 2>/dev/null; composer --version; php -v | head -1
P=egulias/email-validator; V=$(php -r 'echo PHP_MAJOR_VERSION.PHP_MINOR_VERSION;'); L="$RUNNER_TEMP/log"
result() { echo "RESULT | $1 | $2"; echo "| $1 | $2 |" >>"$GITHUB_STEP_SUMMARY"; }
said() { grep -vE '^ *$|abandoned|Deprecat' "$L" | grep -iE "$P|swiftmailer|layouts-core|advisor|security|problem|could not|conflict|affected" | cut -c1-420 | head -${1:-14}; }
version() { php -r '$n=[]; $j=json_decode(@file_get_contents("composer.lock"),true)?:[]; foreach (array_merge($j["packages"]??[],$j["packages-dev"]??[]) as $p) { if ($p["name"]===$argv[1]) $n[]=$p["version"]; if (isset($p["require"][$argv[1]])) $n[]="<- ".$p["name"]." ".$p["version"]." (".$p["require"][$argv[1]].")"; } echo $n?implode(" ",$n):"not installed";' "$P"; }
echo '| what | result |' >>"$GITHUB_STEP_SUMMARY"; echo '|---|---|' >>"$GITHUB_STEP_SUMMARY"
mkdir work; cd work; T=$PWD/..
N="se7enxweb/exponential-platform-legacy:~4.6.23.3"
composer create-project --no-install --no-scripts --no-progress "$N" new >"$L" 2>&1; result "new project" "exit $?"
COMPOSER_NO_SECURITY_BLOCKING=1 composer create-project --no-progress --no-scripts "$N" old >"$L" 2>&1; result "existing project" "exit $? | $(cd old && version)"
for k in provide replace; do
    echo "::group::$k"
    for d in new old; do
        cp -r $d $d-$k; ( cd $d-$k; composer config repositories.walk path "$T/walk/validator-$k"
        composer require --no-progress --no-scripts -W "walk/validator-$k:3.2.7" >"$L" 2>&1; e=$?
        result "$k, $d project, the package added" "exit $e | $(version) | $(composer show 2>/dev/null | grep -E '^(egulias|walk)/' | awk '{printf "%s %s ", $1, $2}')"; [ $e = 0 ] || said 6
        [ $e = 0 ] && { composer update --dry-run --no-scripts >"$L" 2>&1; result "$k, $d project, composer update afterwards" "exit $?"; said 4
        composer audit --no-dev >"$L" 2>&1; result "$k, $d project, composer audit" "exit $? | $(grep -oE 'PKSA-[a-z0-9-]+' "$L" | sort -u | tr '\n' ' ')"; } )
    done; echo "::endgroup::"
done
exit 0
