=== WooCommerce Zahlungserinnerung & Mahnung (Admin) ===
Contributors: tobiasfendt
Tags: woocommerce, emails, reminders, admin
Requires at least: 6.0
Tested up to: 6.6
Requires PHP: 7.4
Stable tag: 1.2.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

== Description ==
Erweitert die WooCommerce-Bestellansicht (wp-admin) um zwei Buttons unterhalb der Versandadresse:

* Zahlungserinnerung senden (Stufe 1)
* 2. Mahnung senden (Stufe 2)

Die Buttons werden nur bei Bestellstatus "pending" und "on-hold" angezeigt.
Beide Stufen versenden jeweils eine eigene WooCommerce E-Mail (eigener Betreff/Heading/Text und eigenes Template).

== Installation ==
1. ZIP in WordPress unter Plugins > Installieren > Plugin hochladen hochladen.
2. Aktivieren.
3. Bestellung im Admin öffnen (pending/on-hold): Buttons erscheinen unterhalb Versandadresse.
4. WooCommerce > Einstellungen > E-Mails: Stufe 1/2 konfigurieren.

== Entwickler ==
Filter:
* wc_ze_allowed_statuses( array $statuses, WC_Order $order )
* wc_ze_throttle_seconds( int $seconds, WC_Order $order, int $stage )

== Changelog ==
= 1.2.1 =
* Bugfix: Templates aus Plugin-Pfad werden korrekt geladen (wc_get_template_html default_path).
* Bugfix: Versand liefert Fehlermeldung, wenn E-Mail deaktiviert/Versand fehlgeschlagen.

= 1.2.0 =
* Zwei Stufen mit eigenen Emails + Templates.
* Buttons nur bei pending/on-hold.
* Tracking pro Stufe + interne Bestellnotiz.
