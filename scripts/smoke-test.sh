#!/usr/bin/env bash
# Boots the site via scripts/dev.sh with a test blueprint, curls key URLs (expects HTTP 200),
# then exercises the booking REST API (needs jq). Mail is captured by a throwaway mu-plugin.
set -uo pipefail
ROOT="$(cd "$(dirname "$0")/.." && pwd)"
PORT="${PORT:-9400}"; BASE="http://127.0.0.1:$PORT"
TMP="$(mktemp -d)"

# Dates: an open weekday a week out, and a blocked weekday two weeks out.
OKDATE="$(date -d 'next wednesday +7 days' +%F)"
BLOCKED="$(date -d 'next wednesday +14 days' +%F)"
SUNDAY="$(date -d 'next sunday +7 days' +%F)"

MU='<?php add_filter("pre_wp_mail",function($n,$a){$l=get_option("olympia_test_mail",array());$l[]=array("to"=>$a["to"],"subject"=>$a["subject"]);update_option("olympia_test_mail",$l);return true;},10,2); add_action("rest_api_init",function(){register_rest_route("olympia-test/v1","/mails",array("methods"=>"GET","permission_callback"=>"__return_true","callback"=>function(){return get_option("olympia_test_mail",array());}));});'
SETUP="<?php require '/wordpress/wp-load.php'; olympia_run_setup(); update_option('olympia_blocked_dates', array(array('from'=>'$BLOCKED','to'=>'','note'=>'smoke'))); delete_option('olympia_test_mail');"
jq -n --arg mu "$MU" --arg setup "$SETUP" '{steps:[
  {step:"mkdir",path:"/wordpress/wp-content/mu-plugins"},
  {step:"writeFile",path:"/wordpress/wp-content/mu-plugins/olympia-test-mail.php",data:$mu},
  {step:"activatePlugin",pluginPath:"olympia-booking/olympia-booking.php"},
  {step:"activateTheme",themeFolderName:"olympia-cleaning"},
  {step:"runPHP",code:$setup}]}' > "$TMP/blueprint.json"

BLUEPRINT="$TMP/blueprint.json" "$ROOT/scripts/dev.sh" "$PORT" >/tmp/olympia-dev.log 2>&1 &
PID=$!; trap 'kill $PID 2>/dev/null; pkill -P $PID 2>/dev/null; rm -rf "$TMP"' EXIT
for _ in $(seq 1 90); do
  [ "$(curl -s -o /dev/null -w '%{http_code}' -L "$BASE/")" = 200 ] && break; sleep 4
done
fail=0
for p in / /book/ /services/ /about/ /contact/ /privacy-policy/ /terms/ /wp-json/; do
  # Playground's first request per worker can see stale rewrite rules right after setup, so retry once.
  c=$(curl -s -o /dev/null -w '%{http_code}' -L "$BASE$p")
  [ "$c" = 200 ] || { sleep 2; c=$(curl -s -o /dev/null -w '%{http_code}' -L "$BASE$p"); }
  echo "$c $p"
  [ "$c" = 200 ] || fail=1
done

echo "--- page SEO (unique title, meta description, JSON-LD)"
: > "$TMP/titles"; : > "$TMP/descs"
for p in / /book/ /services/ /about/ /contact/ /privacy-policy/ /terms/; do
  html=$(curl -s -L "$BASE$p")
  t=$(echo "$html" | grep -o '<title>[^<]*</title>' | head -1)
  d=$(echo "$html" | grep -o '<meta name="description" content="[^"]*"' | head -1)
  echo "$t" >> "$TMP/titles"; echo "$d" >> "$TMP/descs"
  { [ -n "$t" ] && [ -n "$d" ] && echo "$html" | grep -q 'application/ld+json'; } && echo "PASS seo $p" || { echo "FAIL seo $p"; fail=1; }
done
[ "$(sort -u "$TMP/titles" | wc -l)" = 7 ] && [ "$(sort -u "$TMP/descs" | wc -l)" = 7 ] && echo "PASS titles and descriptions unique" || { echo "FAIL titles/descriptions not unique"; fail=1; }
curl -s -L "$BASE/book/" | grep -q 'olympia-booking-app' && echo "PASS book page has booking form" || { echo "FAIL book form"; fail=1; }
for s in hero services how-it-works why-us reviews service-area faq book-now; do
  curl -s -L "$BASE/" | grep -q "id=\"$s\"" || { echo "FAIL home section $s"; fail=1; }
done

echo "--- booking REST"
API="$BASE/?rest_route=/olympia/v1"
NONCE=$(curl -s "$API/nonce" | jq -r .nonce)
[ -n "$NONCE" ] && [ "$NONCE" != null ] || { echo "FAIL no nonce"; fail=1; }

# post <label> <expected http status> <jq filter that must be true> <json overrides>
post() {
  local label="$1" want="$2" check="$3" over="${4:-{\}}"
  local body; body=$(jq -n --arg n "$NONCE" --arg d "$OKDATE" --argjson o "$over" '{nonce:$n,service:"standard",hours:3,price:171,frequency:"weekly",postcode:"3000",suburb:"",date:$d,slot:"08:00",extras:[],name:"Test Customer",phone:"0400111222",email:"test@example.com",address:"1 Test St",website:""} + $o')
  local out code
  out=$(curl -s -w '\n%{http_code}' -H 'Content-Type: application/json' -d "$body" "$API/create-booking")
  code=$(echo "$out" | tail -1); out=$(echo "$out" | sed '$d')
  if [ "$code" = "$want" ] && echo "$out" | jq -e "$check" >/dev/null 2>&1; then echo "PASS $label ($code)"; else echo "FAIL $label (got $code: $out)"; fail=1; fi
}

post "valid booking, postcode 3000" 201 '.success == true and .total == 171'
post "second booking same slot is full (capacity 1)" 409 '.code == "olympia_slot_full"'
post "postcode 2000 rejected" 400 '.code == "olympia_area" and (.message | test("do not currently service"))' '{"postcode":"2000","slot":"10:00"}'
post "postcode 4000 rejected" 400 '.code == "olympia_area"' '{"postcode":"4000","slot":"10:00"}'
post "tampered price rejected" 400 '.code == "olympia_price"' '{"price":10,"slot":"10:00"}'
post "hours below minimum rejected" 400 '.code == "olympia_hours_min"' '{"hours":1,"price":57,"slot":"10:00"}'
post "blocked date rejected" 400 '.code == "olympia_date"' "{\"date\":\"$BLOCKED\",\"slot\":\"10:00\"}"
post "closed day (Sunday) rejected" 400 '.code == "olympia_date"' "{\"date\":\"$SUNDAY\",\"slot\":\"10:00\"}"
post "bad nonce rejected" 403 '.code == "olympia_nonce"' '{"nonce":"bad"}'
post "valid 2.5h booking at another slot" 201 '.total == 142.5' '{"hours":2.5,"price":142.5,"slot":"12:00","suburb":"Richmond","postcode":""}'

curl -s "$API/check-area&q=3121" | jq -e '.ok == true' >/dev/null && echo "PASS check-area 3121" || { echo "FAIL check-area 3121"; fail=1; }
curl -s "$API/check-area&q=2000" | jq -e '.ok == false' >/dev/null && echo "PASS check-area 2000" || { echo "FAIL check-area 2000"; fail=1; }
curl -s "$API/availability&date=$OKDATE" | jq -e '(.slots | map(select(.time=="08:00"))[0].available) == false and (.slots | map(select(.time=="14:00"))[0].available) == true' >/dev/null && echo "PASS availability marks booked slot" || { echo "FAIL availability"; fail=1; }
curl -s "$API/availability" | jq -e --arg b "$BLOCKED" '.unavailable | index($b) != null' >/dev/null && echo "PASS availability lists blocked date" || { echo "FAIL blocked in availability"; fail=1; }
# Two successful bookings x (customer + owner) = 4 emails captured.
curl -s "$BASE/?rest_route=/olympia-test/v1/mails" | jq -e 'length == 4 and (map(.to) | index("test@example.com") != null)' >/dev/null && echo "PASS emails captured (customer + owner)" || { echo "FAIL emails"; fail=1; }

[ $fail = 0 ] && echo "ALL OK" || echo "FAILURES"
exit $fail
