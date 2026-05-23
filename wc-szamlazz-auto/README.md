# WooCommerce Számlázz.hu Auto

## Cél

A plugin a WooCommerce webshopban *completed* (teljesített) státuszú rendeléseihez kapcsolódó számlakiállítást automatizálja a Számlázz.hu Számla Agent API-n keresztül. A számlázási folyamat a rendelés teljesítése után indul; a plugin kezeli a duplikált számlázás elkerülését, a havi API-hívás limitet és az adminisztrátori felfüggesztést.

## Fő funkciók

- Számla generálása WooCommerce *completed* státuszú rendelésekhez
- Számlázz.hu / Számla Agent integráció (PHP SDK)
- Duplikált számlagenerálás elleni védelem (`_szamlazz_invoice_generated` meta)
- Havi API-hívás limit és manuális számlázási felfüggesztés
- Rendelési megjegyzések sikeres, sikertelen, limit és felfüggesztési esetekben
- Admin értesítések (limit elérése, felfüggesztés alatti új rendelés, teszt e-mailek)
- Érzékeny adatok maszkolása hibaüzenetekben (API kulcs, e-mail, XML, token)
- Számla Agent fájlalapú log, XML és PDF mentés kikapcsolása a plugin inicializálásakor

## Követelmények

- WordPress 6.0 vagy újabb
- WooCommerce (aktív bővítmény)
- PHP 7.4 vagy újabb (ajánlott: 8.x)
- Számlázz.hu fiók és érvényes Számla Agent API kulcs
- Composer `vendor/` mappa a pluginban (Számla Agent SDK és autoload)

## Telepítés

1. Másold a `wc-szamlazz-auto` mappát a `wp-content/plugins/` könyvtárba, vagy telepítsd ZIP csomagként a WordPress admin felületen.
2. WordPress admin → **Bővítmények** → aktiváld a *WooCommerce Számlázz.hu Automata Számlázás* plugint.
3. Telepítsd a függőségeket a plugin mappájában:

```bash
composer install --no-dev
```

A `vendor/autoload.php` fájl nélkül a plugin nem indul el.

## Beállítás

**Hely:** WordPress admin → **Számlázz.hu** (bal oldali menü)

| Beállítás | Leírás |
|-----------|--------|
| Számla Agent kulcs | API kulcs — **csak** WordPress admin felületen, nem a forráskódban |
| Havi API hívás limit | 50 / 3000 / 10000 / 100000 |
| Adózási mód | AAM vagy VAT27 |
| Teszt üzemmód | Számla Agent teszt mód (plugin beállítás) |
| Felfüggesztés | Automata számlázás ideiglenes kikapcsolása |
| Limit értesítések | E-mail értesítés, ha a havi limit elérve |

## Működés

### Számlagenerálás indítása

A `woocommerce_order_status_completed` hook (prioritás 20) indítja a folyamatot, amikor a rendelés *completed* státuszba kerül.

### Ellenőrzések a generálás előtt

- Már létezik számla meta (`_szamlazz_invoice_generated`) → kilépés
- Manuális felfüggesztés aktív → megjegyzés, felfüggesztett meta, opcionális admin e-mail
- Havi API limit elérve → megjegyzés, limit meta, opcionális egyszeri admin e-mail
- Hiányzó API kulcs → hiba megjegyzés, kilépés

### Sikeres számlázás

- Számlaszám mentése (`_szamlazz_invoice_number`)
- `_szamlazz_invoice_generated` meta beállítása — **ez védi a rendszert a duplikált számlagenerálástól**
- Rendelési megjegyzés a számlaszámmal
- Havi számláló növelése

### Sikertelen számlázás

- Rövid, maszkolt hibaüzenet a rendelési megjegyzésben
- Automatikus újrapróbálás **nincs** — a státusz a megjegyzésből és meta flagekből követhető
- Limit vagy felfüggesztés esetén admin e-mail értesítés (beállítástól függően)

## Naplózás és adatvédelem

- A plugin **nem tárol** éles API-kulcsot a forráskódban; a kulcs WordPress opcióban (`wcsz_settings`) kerül mentésre.
- A Számla Agent példányon a fájlalapú naplózás kikapcsolt (`LOG_LEVEL_OFF`).
- Az Agent XML- és PDF-fájlmentése kikapcsolva (`setXmlFileSave(false)`, `setPdfFileSave(false)`).
- Hibaüzenetek maszkolása: API-kulcs, e-mail cím, hosszú token, teljes XML payload.
- A plugin **nem ír** saját fájlalapú naplót; ügyféladatok nem kerülnek logfájlba normál működés mellett.

A fejlesztés során keletkezhetett `vendor/szamlazzhu/szamlaagent/logs/`, `xmls/` vagy `pdf/` tartalom **nem része** a beadási csomagnak.

## Tesztelés

```bash
composer install
composer test
composer test:verbose
```