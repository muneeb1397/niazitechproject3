#!/usr/bin/env bash
# Browser end to end test (Playwright + Chromium) against WordPress Playground.
# Usage: scripts/e2e/run.sh   Needs Node 22+. Installs Playwright into .pw/ (gitignored) on first run.
cd "$(dirname "$0")/../.." || exit 1
ROOT=$PWD; PORT="${PORT:-9411}"; BASE=http://127.0.0.1:$PORT
mkdir -p .pw
if [ ! -d .pw/node_modules/playwright ]; then
  (cd .pw && npm init -y >/dev/null && npm i playwright >/dev/null && npx playwright install chromium) || exit 1
fi
MU='<?php add_filter("olympia_rate_limit",function(){return array(100,600);}); add_filter("pre_wp_mail",function($n,$a){$l=get_option("olympia_test_mail",array());$l[]=array("to"=>$a["to"],"subject"=>$a["subject"]);update_option("olympia_test_mail",$l);return true;},10,2); add_action("rest_api_init",function(){register_rest_route("olympia-test/v1","/mails",array("methods"=>"GET","permission_callback"=>"__return_true","callback"=>function(){return get_option("olympia_test_mail",array());}));});'
jq -n --arg mu "$MU" '{steps:[{step:"mkdir",path:"/wordpress/wp-content/mu-plugins"},{step:"writeFile",path:"/wordpress/wp-content/mu-plugins/t.php",data:$mu},{step:"activatePlugin",pluginPath:"olympia-booking/olympia-booking.php"},{step:"activateTheme",themeFolderName:"olympia-cleaning"},{step:"runPHP",code:"<?php require \"/wordpress/wp-load.php\"; olympia_run_setup(); flush_rewrite_rules(); delete_option(\"olympia_test_mail\");"}]}' > .pw/bp.json
BLUEPRINT=$ROOT/.pw/bp.json setsid nohup scripts/dev.sh "$PORT" > .pw/dev.log 2>&1 &
for _ in $(seq 1 90); do [ "$(curl -m 15 -s -o /dev/null -w '%{http_code}' -L "$BASE/")" = 200 ] && break; sleep 4; done
NODE_PATH="$ROOT/.pw/node_modules" BASE=$BASE node scripts/e2e/booking.js
rc=$?; pkill -f wp-playground; exit $rc
