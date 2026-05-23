# Exkluzív3D — WordPress téma

Szakdolgozati implementáció: egyedi WooCommerce frontend 3D nyomtatott termékek értékesítéséhez.

## Cél

A téma a webshop vásárlói felületét biztosítja: termék- és kosárnézet, checkout, személyre szabható termékmezők, vásárlói képfeltöltés privát tárolással, valamint a kapcsolódó WooCommerce sablonfelülírások. A fizetési és háttérintegrációk (pl. Mollie, Kvikk) plugineken vagy külön modulokon keresztül működnek.

## Fő funkciók

- **Egyedi WooCommerce frontend** — terméklista, termékoldal, kosár, checkout, fiók sablonok
- **Bootstrap 5** — reszponzív felület, helyi CSS/JS assetek (Bootstrap, Icons, AOS, GLightbox)
- **Személyre szabható termékmezők** — adminban konfigurálható mezők, kosár- és rendelési meta (`inc/feature-custom-product-fields.php`)
- **AJAX képfeltöltés** — termékoldalon (`inc/custom-uploader.php`, `assets/js/custom-uploader.js`)
- **Privát feltöltési mappa** — `wp-content/private_uploads` (nem a publikus médiatár)
- **Szerveroldali ellenőrzések** — fájltípus (MIME), méret, darabszám, felbontás (`_custom_upload_resolution`)
- **Proxyzott fájlmegjelenítés** — `?ex3d_show_img=` nonce + jogosultság (session, kosár, saját rendelés, shop admin)
- **Kosár / rendelés meta** — feltöltött fájlnevek és egyedi mezők mentése rendelési tételhez
- **WooCommerce template override-ok** — `woocommerce/` mappa (cart, checkout, single product, my account, e-mail sablonok)

## Követelmények

| Komponens | Minimum |
|-----------|---------|
| WordPress | 6.0+ (ajánlott: aktuális LTS) |
| WooCommerce | 7.0+ (ajánlott: 8.x / 9.x) |
| PHP | 8.0+ (ajánlott: 8.1+) |

**Ajánlott pluginek**

- **WooCommerce** — kötelező
- **Advanced Custom Fields (ACF)** — ajánlott; a `inc/acf-fields.php` kampánymezői ACF Pro / ACF ingyenes `acf_add_local_field_group` függvényt használnak. ACF nélkül a többi shop funkció működik, a kampány mezők regisztrációja kimarad.

**Opcionális (éles környezetben)**

- Fizetési plugin (pl. Mollie Payments for WooCommerce)
- Kvikk / csomagpont integráció (a témában Kvikk-hez kapcsolódó modulok vannak)

## Telepítés

1. Másold a `exkluziv3d-theme` mappát a `wp-content/themes/` könyvtárba.
2. WordPress admin → **Megjelenés → Témák** → **Exkluzív3D** aktiválása.
3. Ellenőrizd, hogy a **WooCommerce** plugin aktív és be van állítva.
4. (Ajánlott) Telepítsd az **ACF** plugint, ha a kampányoldal mezőit is használod.
5. Az első feltöltés vagy termékoldal megnyitása után a téma létrehozza a `wp-content/private_uploads` mappát és Apache alatt egy `Deny from all` `.htaccess` fájlt.

## Privát feltöltések (`private_uploads`)

- **Útvonal:** `wp-content/private_uploads/`
- **Tartalom:** vásárlói termékhez feltöltött képek (fájlnevek a kosár/rendelés metaadatában)
- **Apache:** a téma `.htaccess`-szel tiltja a közvetlen HTTP elérést
- **nginx:** külön szerverkonfiguráció szükséges, például:

```nginx
location ^~ /wp-content/private_uploads/ {
    deny all;
    return 404;
}
```

A képek a frontenden aláírt proxy URL-en keresztül jelennek meg (`ex3d_show_img`), jogosultság-ellenőrzéssel.

## Tesztelés

Fejlesztői függőségek (csak tesztfuttatáshoz):

```bash
composer install
composer test
```

Részletes leírás: [docs/TESTING.md](docs/TESTING.md)

A unit tesztek PHPUnit + Brain Monkey környezetben futnak; nem indítanak teljes WordPress/WooCommerce runtime-ot.

## Beadási csomag megjegyzések

A szakdolgozati ZIP **ne tartalmazza**:

- `.git/` mappát és git előzményeket
- `wp-content/private_uploads/` vagy bármilyen **vásárlói feltöltést**
- WordPress / WooCommerce **adatbázis-exportot** vagy option dumpot
- cache, log, `vendor/` (ha a bírálónak nem kell tesztet futtatnia)
- belső fejlesztési jegyzeteket (pl. `woo-kosar-3-lepcsos-penztar-atvitel.md`)
- személyes adatot, éles API-kulcsot vagy jelszót

**Tartalmazza:** a téma forráskódját (`style.css`, `functions.php`, `inc/`, `woocommerce/`, `assets/`, sablon PHP fájlok), valamint opcionálisan `README.md`, `docs/TESTING.md`, `composer.json`, `phpunit.xml.dist`, `tests/`.

## Szerző

Farkas Dávid — Exkluzív3D téma, verzió a `style.css` Theme Version mezőjében.
