#!/usr/bin/env bash
# Echte Bestellung über die Store-API (dieselbe Schnittstelle wie der Checkout-Block), echte Abfragen beim UID-Register.
set -euo pipefail
cd "$(dirname "$0")"
wp() { docker compose exec -T cli wp "$@"; }
BASE=http://localhost:8089
wp option update woocommerce_currency CHF >/dev/null
wp option update woocommerce_default_country CH >/dev/null
wp wc payment_gateway update cod --enabled=true --user=admin >/dev/null
PID=$(wp wc product list --user=admin --search="E2E Produkt" --field=id | head -1)
[ -n "$PID" ] || PID=$(wp wc product create --user=admin --name="E2E Produkt" --regular_price=10 --porcelain)
wp transient delete --all >/dev/null
fail=0
bestellen() {
  local uid="$1" hdr=$(mktemp) body
  curl -s -D "$hdr" -o /dev/null "$BASE/?rest_route=/wc/store/v1/cart"
  local token=$(grep -i '^cart-token:' "$hdr" | tr -d '\r' | cut -d' ' -f2) nonce=$(grep -i '^nonce:' "$hdr" | tr -d '\r' | cut -d' ' -f2)
  curl -s -o /dev/null -H "Cart-Token: $token" -H "Nonce: $nonce" -H 'Content-Type: application/json' \
    -d "{\"id\":$PID,\"quantity\":1}" "$BASE/?rest_route=/wc/store/v1/cart/add-item"
  curl -s -H "Cart-Token: $token" -H "Nonce: $nonce" -H 'Content-Type: application/json' -d "{
    \"billing_address\":{\"first_name\":\"Test\",\"last_name\":\"Kunde\",\"company\":\"Test AG\",\"address_1\":\"Weg 1\",\"city\":\"Zürich\",\"postcode\":\"8000\",\"country\":\"CH\",\"email\":\"kunde@example.com\",\"phone\":\"0710000000\"},
    \"shipping_address\":{\"first_name\":\"Test\",\"last_name\":\"Kunde\",\"address_1\":\"Weg 1\",\"city\":\"Zürich\",\"postcode\":\"8000\",\"country\":\"CH\"},
    \"payment_method\":\"cod\",
    \"additional_fields\":{\"strainovic-uid-check-schweiz/uid\":\"$uid\"}}" "$BASE/?rest_route=/wc/store/v1/checkout"
}
check() { if [ "$2" = "1" ]; then echo "OK   $1"; else echo "FAIL $1"; fail=$((fail+1)); fi; }
r=$(bestellen "CHE-102.600.559")
check "gelöschte Firma: Bestellung abgelehnt ($(echo "$r" | grep -o '"message":"[^"]*"' | head -1))" "$(echo "$r" | grep -q 'gel\\u00f6scht\|gelöscht' && echo 1 || echo 0)"
r=$(bestellen "CHE-353.272.858")
check "falsche Prüfziffer: Bestellung abgelehnt" "$(echo "$r" | grep -q 'ung\\u00fcltig\|ungültig' && echo 1 || echo 0)"
r=$(bestellen "che 353272857 mwst")
OID=$(echo "$r" | grep -o '"order_id":[0-9]*' | head -1 | cut -d: -f2)
check "aktive Firma: Bestellung angelegt (Bestellung $OID)" "$([ -n "$OID" ] && echo 1 || echo 0)"
if [ -n "$OID" ]; then
  gespeichert=$(wp eval "echo wc_get_order($OID)->get_meta('_wc_other/strainovic-uid-check-schweiz/uid');")
  check "UID einheitlich in der Bestellung gespeichert: $gespeichert" "$([ "$gespeichert" = "CHE-353.272.857" ] && echo 1 || echo 0)"
fi
# Meldung der Store-API in der Sprache der Seite (JSON maskiert Umlaute, darum nur ASCII-Teile vergleichen)
for spec in "en_US|is deleted in the UID register" "fr_FR|est radi\\\\u00e9e du registre IDE" "it_IT|\\\\u00e8 cancellata dal registro IDI" "de_CH|ist im UID-Register gel"; do
  IFS='|' read -r sprache teil <<<"$spec"
  wp site switch-language "$sprache" >/dev/null
  r=$(bestellen "CHE-102.600.559")
  check "Checkout-Block $sprache: $(echo "$r" | grep -o "[^\"]*$teil[^\"]*" | head -1)" "$(echo "$r" | grep -q "$teil" && echo 1 || echo 0)"
done
wp site switch-language de_CH >/dev/null 2>&1
exit $fail
