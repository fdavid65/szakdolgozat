# Gyártásirányítási rendszer (CodeIgniter 4)

CodeIgniter 4 alapú gyártás- és logisztikairányítási modul egy 3D nyomtatási e-kereskedelmi környezethez. A rendszer a webshopból érkező rendeléseket fogadja, gyártási feladatokká alakítja, nyomtatót választ, és a Node.js IoT gateway felé indít nyomtatást; az admin felületen követhető a folyamat és az eseménynapló.

## Fő funkciók

- **WooCommerce rendelésfogadás** — webhook (`/api/orders/webhook`) és opcionális REST szinkronizáció
- **Gyártási feladatok** — rendelési tételekből `production_jobs` / `production_job_items`, életciklus-kezelés
- **Nyomtatóválasztás** — költség- és kompatibilitásalapú heurisztika (`JobAssignmentEvaluator`), döntési indoklás JSON-ben
- **Gateway integráció** — 3MF feltöltés és nyomtatásindítás a Node.js gateway API-n keresztül
- **Admin felület** — rendelések, feladatok, nyomtatók, termékek/specifikációk, alapanyag/készlet, kamerák
- **Naplózás** — webhook, auth, dispatch és állapotváltozások az `events` táblában

## Követelmények

- PHP 8.2+
- Composer
- MySQL (vagy a `.env`-ben beállított adatbázis)
- Bővítmények: `intl`, `mbstring`, `json`, `mysqlnd`, `curl`

## Telepítés

```bash
composer install
```

## Környezeti változók

Másold a sablont és töltsd ki a saját környezeted szerint:

```bash
copy .env.example .env
```

A szükséges változók listája a `.env.example` fájlban található (adatbázis, SMTP, WooCommerce, webhook secret, middleware és gateway API). A `.env` fájl nem része a verziókezelésnek.

## Adatbázis

```bash
php spark migrate
```

Opcionális kezdő adatok:

```bash
php spark db:seed
```

A seederek kizárólag fejlesztési és demonstrációs célú alapadatokat tartalmaznak; éles környezetben a belépési adatokat és konfigurációs értékeket módosítani kell.

## Futtatás

Fejlesztői szerver:

```bash
php spark serve
```

Webszerverrel a **DocumentRoot** a `public/` mappa legyen. Az `app.baseURL` értékében ne szerepeljen a `/public` útvonal.

## Tesztek

```bash
vendor/bin/phpunit -c phpunit.xml.dist
```

A `build/logs/` mappa írható legyen, különben a PHPUnit naplófájl írása hibázhat.

## Beadási megjegyzés

A beadandó forráscsomag általában **nem** tartalmazza:

- `.env` (titkok és környezetfüggő beállítások)
- `vendor/` (`composer install` a cél gépen)
- `writable/logs/`, `writable/cache/`, `writable/session/`
- `writable/uploads/` (feltöltött gyártási fájlok)
- adatbázis dumpokat éles vagy személyes adattal

A csomag tartalmazza a forráskódot, migrációkat, `.env.example` sablont és a `phpunit.xml.dist` konfigurációt.
