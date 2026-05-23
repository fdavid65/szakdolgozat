# WC Számlázz Auto – Tesztelési stratégia

## Cél

A plugin üzleti szabályai terminálból, gyorsan és izoláltan futtatható unit tesztekkel ellenőrizhetők WordPress, WooCommerce, külső API és valódi e-mail küldés nélkül.

## Unit teszt és integrációs teszt

- Unit teszt: egy osztály vagy folyamat izolált ellenőrzése mockolt függőségekkel.
- Integrációs teszt: valódi rendszerek együttműködésének ellenőrzése, például WordPress bootstrap, WooCommerce és külső API használatával.
- Ebben a tesztkörnyezetben unit tesztek készültek, integrációs környezet nem szükséges.

## Külső függőségek mockolása

- WordPress függvények (`get_option`, `update_post_meta`, `wp_mail`) mockolása Brain Monkey-val.
- WooCommerce rendelésobjektum mockolása Mockery-vel.
- Számlázz.hu API-hívás izolálása `InvoiceServiceInterface` mögé.
- A tesztek nem indítanak valódi API-hívást, nem küldenek valódi e-mailt, és nem igényelnek adatbázis-kapcsolatot.

## Futtatás terminálból

1. `composer install`
2. `composer dump-autoload`

### Tesztparancsok

- `composer test`
  - normál, gyors futtatás;
  - pontokkal jelzi a tesztek állapotát.
- `composer test:verbose`
  - TestDox kimenet;
  - ember számára olvashatóbb teszteredmény.
- `composer test:debug`
  - részletes debug kimenet;
  - hibakereséshez használható.
- `composer test:coverage`
  - szöveges coverage riport.
- `composer test:log`
  - TestDox kimenet és JUnit XML log;
  - CI/CD vagy dokumentációs célra használható;
  - kimeneti fájl: `build/logs/junit.xml`.

## Lefedett üzleti szabályok

- Havi API limit kezelése (`MonthlyApiLimit`):
  - havi kulcs képzése;
  - számláló olvasása és növelése;
  - limit elérésének ellenőrzése;
  - értesítési állapot jelölése.
- Értesítési logika (`EmailNotifier`):
  - limit- és felfüggesztési értesítések;
  - teszt e-mailek;
  - sikertelen `wp_mail` kezelése.
- Számlagenerálási folyamat (`InvoiceGenerator`):
  - stop feltételek kezelése;
  - manuális felfüggesztési ág;
  - limitelérési ág;
  - hiányzó API-kulcs kezelése;
  - sikeres és sikertelen API-eredmény kezelése;
  - kivételkezelés.
- Beállítások (`Settings`):
  - alapértelmezett értékek;
  - sanitize szabályok.
- Plugin inicializálás (`Plugin`):
  - szükséges hookok regisztrációja.
- Érzékeny adatok maszkolása (`SensitiveDataMasker`):
  - API-kulcs, e-mail cím, XML payload és token jellegű adatok szűrése.

## Későbbi integrációs tesztek

Az alábbiak nem részei a jelenlegi unit tesztkörnyezetnek, de későbbi fejlesztésként megvalósíthatók:

- WordPress hivatalos teszt suite bootstrap használata.
- WooCommerce teszt fixture-ökkel valódi rendelés létrehozása.
- Számlázz.hu sandbox API külön integrációs tesztcsatornán.
- SMTP/Mailhog alapú e-mail integrációs teszt.