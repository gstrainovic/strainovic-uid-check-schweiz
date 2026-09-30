#!/usr/bin/env bash
# Übersetzungen neu bauen, für Basisversion und Pro-Plugin: .pot aus dem Quelltext (wp i18n make-pot im Container),
# .po abgleichen (fehlende per msginit anlegen), .mo mit msgfmt -c.
# Neue Texte danach in jeder .po übersetzen und das Skript noch einmal laufen lassen; ./bin-test.sh prüft die Vollständigkeit.
set -euo pipefail
cd "$(dirname "$0")"
for SLUG in $(ls plugin); do
  (
    cd "plugin/$SLUG"
    docker run --rm -u "$(id -u):$(id -g)" -e HOME=/tmp -v "$PWD":/plugin -w /plugin wordpress:cli-php8.3 \
      wp i18n make-pot . "languages/$SLUG.pot" --slug="$SLUG" --domain="$SLUG" --exclude=languages,kern
    for sprache in de_DE de_CH fr_FR it_IT; do
      po="languages/$SLUG-$sprache.po"
      [ -f "$po" ] || msginit --no-translator --no-wrap -l "$sprache.UTF-8" -i "languages/$SLUG.pot" -o "$po" 2>/dev/null
      msgmerge -q --update --backup=none --no-fuzzy-matching --no-location "$po" "languages/$SLUG.pot"
      msgattrib --no-obsolete -o "$po" "$po"
      msgfmt -c -o "${po%.po}.mo" "$po"
      echo "$po: $(msgfmt -c --statistics -o /dev/null "$po" 2>&1)"
    done
  )
done
