# Theme unit testing

Ez a dokumentum az `exkluziv3d-theme` unit tesztelési infrastruktúrájának aktuális állapotát írja le.

## Tesztelési stratégia

A tesztelés iteratív megközelítéssel épül:

- kis, alacsony kockázatú lépésekben bővítjük a lefedettséget;
- minden iterációban csak egy szűk modulhalmazt érintünk;
- a cél a gyors visszajelzés, teljes WordPress/WooCommerce runtime nélkül.

Az eddigi iterációk során **nem történt theme runtime módosítás**; kizárólag teszt infrastruktúra és tesztfájlok kerültek hozzáadásra/frissítésre.

## Használt eszközök

- PHPUnit
- Brain Monkey
- Mockery

## Futtatási parancsok

Futtasd a theme gyökerében:

```bash
composer dump-autoload
composer test
composer test:verbose
composer test:debug
composer test:coverage
```

## Aktuális eredmény

- 109 tests
- 198 assertions
- 0 failed
- 0 error
- 2 skipped (GD nélküli környezetben, custom-uploader felbontás tesztek)
- 0 deprecation

## Lefedett modulok

- `inc/seo-meta.php`
- `inc/template-tags.php`
- `inc/theme-setup.php`
- `inc/enqueue.php`
- `inc/quote-requests-cpt.php`
- `inc/ajax-search.php`
- `inc/ajax-contact.php`
- `inc/acf-fields.php`
- `inc/otp-auth.php`
- `inc/valentine-survey.php`
- `inc/custom-uploader.php` (helper/validáció fókuszú, izolált unit tesztek)
- `inc/feature-custom-product-fields.php`
- `inc/shipping-checkout.php`
- `inc/shipping-manager.php`
- `inc/checkout-steps.php`
- `inc/woocommerce.php`
- `inc/kvikk-settings.php`
- `inc/kvikk-tracking.php`
- `inc/kvikk-labels.php`
- `inc/kvikk-checkout.php` (jelenleg üres fájl, biztonságos betöltés és mellékhatásmentesség ellenőrizve)

## Megjegyzések az AJAX tesztekről

Az AJAX unit tesztek izoláltak: nem indítanak valódi HTTP/AJAX kérést, és nem küldenek valódi e-mailt. A WordPress függőségek Brain Monkey mockokkal vannak kiváltva, így nincs adatbázis-hozzáférés sem.

## Későbbi iterációk

Az aktuális iteráció már érinti a WooCommerce helper és szállítási (nem fizetési) logikát.

A `barion-gateway.php` már nem aktív theme modul: a Barion integráció kikerült a theme-ből. A fizetési szolgáltató kezelése jelenleg külső Mollie WordPress/WooCommerce pluginon keresztül történik, ezért a fizetési gateway tesztelése nem része a theme unit tesztcsomagnak.

A Mollie plugin külső komponens, nem a saját theme kódbázis része, ezért a theme unit tesztek nem tesztelik a Mollie plugin működését.

A theme oldali tesztelés továbbra is a saját theme logikára, helper modulokra, AJAX-ra, ACF-re, OTP-re, survey-re, uploaderre és WooCommerce helper/szállítási logikára fókuszál. A `checkout-steps.php` és `woocommerce.php` tesztjei is csak theme-integrációs/helper szintű viselkedést ellenőriznek; nem indítanak valódi checkoutot vagy fizetési folyamatot.

Az aktuális Kvikk kör már érinti a beállítások, tracking, labels és checkout modulok jelenlegi (izolálható) állapotát (`kvikk-settings.php`, `kvikk-tracking.php`, `kvikk-labels.php`, `kvikk-checkout.php`). A tesztek nem indítanak valódi checkoutot, nem hoznak létre valódi rendelést, nem módosítanak rendelésstátuszt, nem generálnak valódi címkét és nem hívnak valódi Kvikk API-t.

