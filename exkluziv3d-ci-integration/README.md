# Exkluziv3D CI Integration

## Cél

A plugin a WooCommerce webshop és a CodeIgniter 4 alapú gyártásirányítási rendszer közötti rendelési adatszinkronizációt végzi. A webshopban leadott, fizetett vagy feldolgozás alatti rendelések adatai REST API-n keresztül továbbítódnak a gyártási backend felé, ahol gyártási feladatok hozhatók létre. A CI4 rendszer visszajelzései webhookon keresztül frissíthetik a WooCommerce rendelés státuszát.

## Fő funkciók

- WooCommerce rendelések továbbítása a CI4 gyártásirányítás felé
- REST API alapú kommunikáció (`POST` a konfigurált alap URL `/orders` végpontjára)
- Bearer token és HMAC-SHA256 aláírás (`X-Signature` fejléc) használata
- Rendelési tételek és tételszintű metaadatok továbbítása a payloadban
- Testreszabható termékekhez kapcsolódó feltöltési metaadatok továbbítása (fájlnevek, metaértékek; nem bináris fájl)
- Sikertelen szinkronizációk sorba állítása (`exkluziv_ci_retry_queue` opció)
- WP-Cron alapú automatikus újrapróbálás (`exkluziv_ci_retry_cron`, 15 percenként)
- CI4-ből érkező státusz-webhookok kezelése (`/wp-json/exkluziv/v1/order-status`)
- WooCommerce rendelési megjegyzések és opcionális WooCommerce naplózás (debug mód)

## Követelmények

- WordPress 6.0 vagy újabb
- WooCommerce (aktív bővítmény)
- PHP 7.4 vagy újabb (ajánlott: 8.x)
- CodeIgniter 4 gyártásirányítási backend, REST API végponttal
- Hálózati elérés a CI4 rendszer és a WordPress között
- Composer `vendor/` mappa fejlesztői és teszt környezethez; éles telepítéshez production build (`composer install --no-dev`)

## Telepítés

1. Másold a `exkluziv3d-ci-integration` mappát a `wp-content/plugins/` könyvtárba, vagy telepítsd a plugint ZIP csomagként a WordPress admin felületen.
2. WordPress admin → **Bővítmények** → aktiváld az *Exkluziv3D Integration* plugint.
3. Győződj meg róla, hogy a WooCommerce aktív.
4. Ha szükséges, futtasd a függőségek telepítését a plugin mappájában:

```bash
composer install --no-dev
```

A plugin aktiválásakor ütemeződik a WP-Cron alapú újrapróbálási feladat. Deaktiváláskor a cron esemény törlődik.

## Beállítás

**Hely:** WooCommerce → **Beállítások** → **Integráció** → **Manufacturing System**

| Beállítás | Leírás |
|-----------|--------|
| Enable Manufacturing Sync | Szinkronizáció be- és kikapcsolása |
| CI4 Base URL | A gyártásirányítási backend REST API alapcíme (útvonal nélkül, pl. `https://pelda-backend.example`) |
| Bearer Token | API hitelesítő token (csak admin felületen, nem a forráskódban) |
| Webhook Secret | HMAC közös titok a kimenő kérések aláírásához és a bejövő webhook ellenőrzéséhez |
| Debug Log | WooCommerce naplóba írás engedélyezése (WooCommerce → Állapot → Naplók) |

A rendszer alapértelmezett értékeket használ a HTTP timeout (15 másodperc) és a maximális újrapróbálások száma (5) esetén; ezek a plugin belső beállításain keresztül kezelhetők.

A CI4 oldalon a webhook cél URL: `{webshop-url}/wp-json/exkluziv/v1/order-status`, `X-Signature` fejléccel.

## Működés

### Mikor küldi tovább a rendelést

- `woocommerce_payment_complete` — sikeres fizetés után
- `woocommerce_order_status_processing` — rendelés *processing* státuszba kerülésekor

Ha a rendelés már szinkronizált (`_exkluziv_synced` meta), ismételt API-hívás nem történik.

### Milyen adatokat küld

A payload tartalmazza többek között:

- rendelésazonosító, rendelésszám, státusz, pénznem, összegek
- számlázási és szállítási alapadatok
- `items[]`: termékazonosító, variáció, név, mennyiség, tételösszeg, `meta_data[]` (kulcs–érték párok)
- rendelésszintű metaadatok (szűrt, nem érzékeny kulcsokkal)

A **tényleges feltöltött fájlokat nem küldi át** — csak a rendeléshez kapcsolódó metaadatokat, fájlneveket vagy hivatkozási adatokat (pl. tételszintű „Feltöltött képek” meta).

### Sikertelen küldés és újrapróbálás

- API hiba vagy kivétel esetén a payload a sorba kerül.
- A rendeléshez megjegyzés készül a sikertelen szinkronizációról.
- A `exkluziv_ci_retry_cron` WP-Cron esemény 15 percenként feldolgozza a sort.
- Sikeres újrapróbálás után a rendelés `_exkluziv_synced` meta jelzi a szinkronizációt.

### Bejövő webhook (CI4 → WooCommerce)

A CI4 státuszváltozásai (pl. manufacturing, shipped, hold) a WooCommerce rendelés státuszát frissítik. Azonos `event_id` esetén az esemény idempotensen, egyszer kerül feldolgozásra.

## Tesztelés

Unit tesztek Brain Monkey és PHPUnit környezetben, külső API és WordPress adatbázis nélkül:

```bash
composer install
composer test
composer test:verbose
```