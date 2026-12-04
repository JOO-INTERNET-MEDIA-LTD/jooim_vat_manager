# Prüfung der Umsatzsteuer-Identifikationsnummer

Überprüfen Sie die Umsatzsteuer-Identifikationsnummern über VIES und berechnen Sie die Umsatzsteuer für berechtigte grenzüberschreitende Geschäftskäufe neu.

JOObox VAT Manager ist ein Modul für PrestaShop 8.x und 9.x. Es überprüft die Umsatzsteuer-Identifikationsnummern in VIES (MIAS) und kann den Gesamtbetrag für zulässige grenzüberschreitende Geschäftsaufträge neu berechnen. Im Multishop verfügt jeder Shop über eigene Verkäuferprofile und Einstellungen. Das Modul erfordert 64-Bit PHP 8.1 oder höher. Verwenden Sie eine PHP-Version, die von Ihrer PrestaShop-Version unterstützt wird.

## Installieren Sie das PrestaShop-Modul

Laden Sie die Installations-ZIP-Datei und die zugehörige SHA-256-Prüfsumme aus den GitHub-Release-Assets herunter. Überprüfen Sie die Prüfsumme und laden Sie die Installations-ZIP-Datei über den Modulmanager hoch. Die automatischen GitHub-Quellarchive sind für Entwickler.

## USt-IdNr. in VIES (MIAS) prüfen und EU-Geschäftsbestellungen einrichten

1. **Einstellungen · Versandlager**. Im Multishop wählen Sie zunächst den Shop aus. Öffnen Sie die Einstellungen, fügen Sie ein Verkäuferprofil hinzu und geben Sie den registrierten Firmennamen ein. Fügen Sie unter „Versandlager“ ein Lager hinzu. Geben Sie das Land oder die Region und die Postleitzahl dieses Lagers ein.
2. **USt-IdNr. speichern und prüfen**. Verwenden Sie die USt-IdNr. des Verkäufers für das Gebiet des Versandlagers. Hat der Verkäufer dort eine separate Registrierung, tragen Sie diese Nummer beim Versandlager ein. Klicken Sie auf USt-IdNr. speichern und prüfen. Ein vollständiges und geprüftes Profil wird in den Bestelleinstellungen auswählbar. Wiederholen Sie die VIES-Prüfung alle 30 Tage.
3. **Bestellungen für Unternehmen in der EU**. Aktivieren Sie die Funktion für den Shop, wählen Sie das Verkäuferprofil und den aktiven Versanddienstleister aus, wählen Sie mindestens eine kompatible Zahlungsmethode und speichern Sie. Bei diesem Bestellvorgang werden gewöhnliche physische Waren, ein Paket und das standardmäßige mehrstufige PrestaShop-Bestellformular verwendet.

## Führen Sie eine Testbestellung durch und überprüfen Sie diese im Backoffice

Geben Sie in einem Testshop in der Rechnungsadresse das Käuferunternehmen und dessen VIES-bestätigte Umsatzsteuer-Identifikationsnummer ein. Wählen Sie die Lieferung in das Umsatzsteuergebiet des Käufers außerhalb des Umsatzsteuergebiets des Lagers und bestätigen Sie den konfigurierten Spediteur. Vergleichen Sie im Zahlungsschritt den neu berechneten Gesamtbetrag mit der Bestellung und der Rechnung.

**Überprüfung der Mehrwertsteuer.** Unter Bestellungen kennzeichnet die Spalte zur Umsatzsteuerprüfung die Bestellungen mit angewandter Steuerbefreiung. Öffnen Sie die Bestellung und prüfen Sie die Firmendaten, die USt-IdNr. des Verkäufers und Käufers sowie die Lieferdaten. Schließen Sie die Umsatzsteuerprüfung nach der Kontrolle ab. Zahlung und Abwicklung haben eigene Status.

## Unterstützte Mehrwertsteuerrouten

Das Modul deckt berechtigte Geschäftssendungen von einem unterstützten EU-Mehrwertsteuergebiet in ein anderes ab. Es deckt auch zulässige Warenbewegungen zwischen der EU und Nordirland unter Verwendung von XI-Umsatzsteuernummern ab. Ein Verkäufer mit Sitz im Vereinigten Königreich, Kanada oder Norwegen kann diesen Workflow verwenden, wenn er aus einem berechtigten Lager mit einer bestätigten Umsatzsteuerregistrierung für dieses Gebiet versendet. Für Inlandsbestellungen und Direktlieferungen aus Großbritannien (England, Schottland und Wales), Kanada oder Norwegen gelten die in PrestaShop konfigurierten Steuern. Einfuhrumsatzsteuer- und Zollverfahren erfordern eine separate Einrichtung.

## Dokumentation und Downloads

- [Englische technische Dokumentation](README.md)
- [Steuerdeckung und -grenzen (Englisch)](TAX_COVERAGE.md)
- [GitHub-Veröffentlichungen](https://github.com/JOO-INTERNET-MEDIA-LTD/jooim_vat_manager/releases)
- [Melden Sie ein Problem](https://github.com/JOO-INTERNET-MEDIA-LTD/jooim_vat_manager/issues/new/choose)
- [Joobox Module License 1.0](LICENSE)

Die Lizenz erfordert einen sichtbaren, anklickbaren joobox.eu-Link in der Storefront-Fußzeile.
