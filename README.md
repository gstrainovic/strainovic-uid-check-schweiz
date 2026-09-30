# Strainovic UID Check Schweiz

WordPress plugin that validates the Swiss company identification number (UID, CHE-123.456.789) in the
WooCommerce checkout (classic and block checkout) and in Contact Form 7: check digit locally, then status
active or deleted in the public UID register of the Swiss Federal Statistical Office.

- Plugin directory: https://wordpress.org/plugins/strainovic-uid-check-schweiz/
- Product page (DE/FR/IT/EN): https://www.strainovic-it.ch/uid-check/
- Donate: https://www.strainovic-it.ch/spenden/

This repository mirrors the released code of the free plugin, with its tests and translations. Issues and pull
requests are welcome.

## Development

- Unit tests (PHPUnit with Brain Monkey, in Docker): `./bin-test.sh`. `tests/fixtures/` holds real answers of
  the UID register.
- End-to-end with WordPress, WooCommerce, Contact Form 7 and real queries to the UID register:
  `cd e2e && docker compose up -d && ./e2e.sh && ./block-checkout.sh`
- Translations (German, Swiss German, French, Italian) in `plugin/strainovic-uid-check-schweiz/languages/`,
  rebuilt with `./bin-uebersetzungen.sh`.

## License

GPL-2.0-or-later, see `LICENSE`. © Goran Strainovic, Strainovic IT, Steinach (Switzerland).
