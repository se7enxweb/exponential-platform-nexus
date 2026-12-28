# which versions Composer chooses for new and existing projects
composer config -g github-oauth.github.com "$GH_TOKEN" 2>/dev/null; composer --version; php -v | head -1
P=egulias/email-validator; V=$(php -r 'echo PHP_MAJOR_VERSION.PHP_MINOR_VERSION;'); L="$RUNNER_TEMP/log"
result() { echo "RESULT | $1 | $2"; echo "| $1 | $2 |" >>"$GITHUB_STEP_SUMMARY"; }
said() { grep -vE '^ *$|abandoned|Deprecat' "$L" | grep -iE "$P|swiftmailer|layouts-core|advisor|security|problem|could not|conflict|affected" | cut -c1-420 | head -${1:-14}; }
version() { php -r '$n=[]; $j=json_decode(@file_get_contents("composer.lock"),true)?:[]; foreach (array_merge($j["packages"]??[],$j["packages-dev"]??[]) as $p) { if ($p["name"]===$argv[1]) $n[]=$p["version"]; if (isset($p["require"][$argv[1]])) $n[]="<- ".$p["name"]." ".$p["version"]." (".$p["require"][$argv[1]].")"; } echo $n?implode(" ",$n):"not installed";' "$P"; }
echo '| what | result |' >>"$GITHUB_STEP_SUMMARY"; echo '|---|---|' >>"$GITHUB_STEP_SUMMARY"
mkdir work; cd work
echo "::group::a new project of line 4.6"
composer create-project --no-progress --no-scripts "se7enxweb/exponential-platform-legacy:~4.6.23.3" new46 >"$L" 2>&1; result "new project 4.6" "exit $? | $(cd new46 2>/dev/null && version)"; said; echo "::endgroup::"
echo "::group::an existing project of line 4.6"
if [ -f new46/composer.lock ]; then cp -r new46 old46; else COMPOSER_NO_SECURITY_BLOCKING=1 composer create-project --no-progress --no-scripts "se7enxweb/exponential-platform-legacy:~4.6.23.3" old46 >"$L" 2>&1; result "existing project 4.6, made without the check" "exit $? | $(cd old46 2>/dev/null && version)"; said; fi
if cd old46; then
    for c in "install --no-scripts" "update --dry-run --no-scripts" "update se7enxweb/exponential-platform-dxp-core --dry-run --no-scripts" "require psr/simple-cache --dry-run --no-scripts" "update $P -W --dry-run --no-scripts" "audit --no-dev"; do composer $c --no-interaction >"$L" 2>&1; result "existing project 4.6: composer $c" "exit $?"; said 8; done; cd ..; fi
echo "::endgroup::"
for x in legacy:~2.5.0.15 legacy:~3.3.44.22 legacy:~5.0.3.13 legacy:~6.0.0.1 nexus:1.0.0.18 nexus:v1.1.0.18 nexus:v1.2.0.13 nexus:v2.5.0.14 nexus:1.3.0.17 nexus:v6.0.0.2 dxp:v2.5.32.3 dxp:v3.3.44.4 dxp:v4.6.33.1; do
    d=$(echo "$x" | tr -c 'a-z0-9.\n' _); echo "::group::$x"
    composer create-project --no-install --no-scripts --no-progress "se7enxweb/exponential-platform-${x%%:*}:${x#*:}" "$d" >"$L" 2>&1 || { result "$x" "no project on this PHP"; tail -4 "$L" | cut -c1-300; echo "::endgroup::"; continue; }
    ( cd "$d"; [ -f composer.lock ] && { result "$x, its lock file" "$(version)"; composer audit --locked --no-dev >"$L" 2>&1; result "$x, audit of the lock file" "exit $?"; said 6; }
      composer update --no-install --no-scripts --no-progress --no-plugins >"$L" 2>&1; result "$x, resolved now" "exit $? | $(version)"; said )
    echo "::endgroup::"
done
exit 0
