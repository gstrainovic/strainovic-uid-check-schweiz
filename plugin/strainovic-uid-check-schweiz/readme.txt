=== Strainovic UID Check Schweiz ===
Contributors: gstrainovic
Donate link: https://www.strainovic-it.ch/spenden/
Tags: uid, switzerland, woocommerce, checkout, contact form 7
Requires at least: 6.4
Tested up to: 7.1
Requires PHP: 8.1
Stable tag: 0.3.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Validates the Swiss business identification number (UID, CHE-123.456.789) in WooCommerce checkout and Contact Form 7 against the federal UID register.

== Description ==

Business customers enter their Swiss business identification number (UID, in German "Unternehmens-Identifikationsnummer") in the checkout or in a quote form. Strainovic UID Check Schweiz validates it before the order or request goes through:

* Format and check digit instantly, without a network request (CHE-123.456.789, also without separators or with the suffix MWST/TVA/IVA)
* Existence in the UID register of the Swiss Federal Statistical Office
* Status: deleted or unknown companies are rejected with a clear message in the form
* Consistent format in the order (CHE-123.456.789)
* If the UID register is unreachable, the order is not blocked as long as the check digit is correct
* Results are cached for one day in the checkout, so each UID is requested at most once per day there

**WooCommerce:** the plugin adds an optional "UID" field to the checkout, both to the Checkout block (default since WooCommerce 8.3, contact section, saved to the customer account) and to the classic shortcode checkout (after the company name). If filled in, it is validated.

**Contact Form 7:** every text field named `uid` is validated, for example `[text uid placeholder "CHE-123.456.789"]`, or `[text* uid]` for a required field.

**For developers:** during a Contact Form 7 submission, other plugins (for example a connector that sends the inquiry to a CRM) get the check result with `apply_filters( 'strainovic_uid_check_schweiz_cf7_report', null )`. It returns null (no or empty UID field) or an array with the keys `uid` (CHE-123.456.789), `status` (active, deleted, not_listed or unverified when the register was unreachable), `register_reached`, `checked_at` (ISO 8601, UTC) and `company` (null or name, legal_form as eCH-0097 code, street, postcode, city, canton, vat_registered), taken from the register at the time of the submission.

**Languages:** English, German (Germany and Switzerland), French and Italian are included. The field label and the error messages follow the language of the site, with the Swiss terms UID, IDE (French) and IDI (Italian). German variants such as de_CH_informal or de_AT, and French or Italian variants such as fr_CA or it_CH, use the matching bundled translation.

**Pro version (in preparation):** fill in company name, legal form and address automatically from the register, show the VAT status, allow invoice payment only for valid companies, alert when a customer company is deleted. More at https://www.strainovic-it.ch/uid-check/

== External services ==

This plugin connects to the public UID web service of the Swiss Federal Statistical Office (FSO, in German "Bundesamt für Statistik", BFS). The service gives access to the official Swiss UID register (https://www.uid.admin.ch/).

**What it is used for:** to check whether a Swiss business identification number (UID) entered by a customer exists in the UID register and whether the company is still active. Unknown and deleted UIDs are rejected with an error message.

**When data is sent:** only when a filled-in UID field is validated: when a checkout or a Contact Form 7 form is submitted, when the WooCommerce Checkout block saves the entered UID while the customer fills in the checkout, or when a customer saves the UID in the account details. In every case only after the UID has passed the local format and check digit validation. Invalid input never leaves the website. In the checkout the answer is cached for one day, so the same UID is sent at most once per day; a Contact Form 7 submission always asks the register, so that the check result passed on with the submission is current. Nothing is sent when the UID field is empty, and nothing is sent in the background.

**What data is sent:** only the nine digits of the entered UID (for example 353272857 for CHE-353.272.857), in a SOAP request to the "GetByUID" operation. No name, address, email or other customer data is sent. The request is made by the website's server, not by the visitor's browser, so the visitor's IP address is not transmitted; like every WordPress HTTP request, it carries the server's IP address and WordPress's default user agent (WordPress version and site address).

* Service provider: Swiss Federal Statistical Office (FSO), Espace de l'Europe 10, 2010 Neuchâtel, Switzerland
* Endpoint: https://www.uid-wse.admin.ch/V5.0/PublicServices.svc
* Service description: https://www.bfs.admin.ch/bfs/en/home/registers/enterprise-register/enterprise-identification/uid-register/uid-interfaces.html
* Terms of use: https://www.admin.ch/en/terms-and-conditions
* Privacy policy: https://www.admin.ch/en/terms-and-conditions#Privacy-Notice
* UID register legal basis and data protection: https://www.bfs.admin.ch/bfs/en/home/registers/enterprise-register/enterprise-identification/uid-general/legal-basis-data-protection.html

== Installation ==

1. Search for "Strainovic UID Check Schweiz" under Plugins → Add New, or upload the folder `strainovic-uid-check-schweiz` to `/wp-content/plugins/`.
2. Activate the plugin.
3. WooCommerce: the field appears in the checkout automatically. Contact Form 7: add a text field named `uid` to your form.

== Frequently Asked Questions ==

= Is the field required? =

In the WooCommerce checkout it is optional and only validated when filled in. In Contact Form 7 you decide with `[text uid]` or `[text* uid]`.

= What happens if the UID register is down? =

A UID with a correct check digit is accepted. An outage of the federal service should never block an order.

= Do I need an account or API key? =

No. Public queries of the UID register are free and need no login.

= Does it work with Germanized for WooCommerce? =

Yes, tested with Germanized for WooCommerce 4.1.4 (free version) and WooCommerce 11.1.2 in the Checkout block: the UID field appears, deleted companies are rejected and valid UIDs are saved with the order. Germanized Pro, which adds its own VAT ID field checked against the EU VIES service, has not been tested yet.

== Screenshots ==

1. WooCommerce checkout (block): a UID that is not listed in the UID register is rejected before the order is placed.

== Changelog ==

= 0.3.0 =
* Contact Form 7: the check result of a submission is available to other plugins through the filter strainovic_uid_check_schweiz_cf7_report (UID, status, check time and company data from the register).
* Contact Form 7 submissions always ask the UID register instead of the one-day cache, so the result passed on is current.

= 0.2.2 =
* Donation link on the plugins page.

= 0.2.1 =
* Renamed to "Strainovic UID Check Schweiz" with the slug and text domain strainovic-uid-check-schweiz; the Checkout block field is now strainovic-uid-check-schweiz/uid.
* The "External services" section describes in detail which data is sent to the UID register and when.

= 0.2.0 =
* Translations: English source texts, bundled German (de_DE, de_CH), French and Italian translations for the checkout field and all error messages.

= 0.1.1 =
* Checkout block support via the additional checkout fields API; the UID is validated on the Store API and saved to the order in a consistent format.

= 0.1.0 =
* First release: UID validation in WooCommerce checkout and Contact Form 7.
