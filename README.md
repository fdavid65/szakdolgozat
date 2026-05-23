# Szakdolgozat forráskód melléklet

Név: Farkas Dávid Zsolt  

Neptun-kód: E82UH7

Dolgozat címe: Intelligens döntéstámogató rendszerrel bővített, automatizált 3D nyomtatási gyártási folyamattal integrált e-kereskedelmi platform tervezése és megvalósítása

## Forráskód elérhetősége

A szakdolgozathoz tartozó forráskód mérete meghaladja a CooSpace feltöltési korlátját, ezért a teljes forráskód külön Git repositoryban érhető el:

Repository URL: https://github.com/fdavid65/szakdolgozat

## A repository tartalma

A repository az alábbi komponenseket tartalmazza:

- `bambu-middleware/`  
  Node.js alapú IoT gateway a CodeIgniter 4 gyártásirányítási rendszer és a Bambu Lab 3D nyomtatók közötti kommunikációhoz.

- `factory_ci4/`  
  CodeIgniter 4 alapú gyártás- és logisztikairányítási rendszer, amely a webshopból érkező rendeléseket gyártási feladatokká alakítja.

- `exkluziv3d-theme/`  
  Egyedi WordPress/WooCommerce téma Bootstrap 5 alapú frontenddel, személyre szabható termékmezőkkel és privát fájlfeltöltési folyamattal.

- `exkluziv3d-ci-integration/`  
  Saját WooCommerce bővítmény, amely a webshop rendelési adatait továbbítja a CodeIgniter 4 gyártásirányítási rendszer felé.

- `wc-szamlazz-auto/`  
  Saját WooCommerce bővítmény, amely a teljesített rendelésekhez Számlázz.hu Számla Agent API-n keresztül számlát generál.

## Beadási megjegyzés

A forráskód-melléklet nem tartalmaz éles konfigurációs fájlokat, API-kulcsokat, jelszavakat, `.env` fájlokat, logfájlokat, cache-t, adatbázis-exportot, ügyféladatokat vagy vásárlói feltöltéseket.

A függőségek nagy része nem része a forráscsomagnak. A szükséges telepítési és futtatási információk az egyes komponensek saját `README.md` fájljaiban találhatók.

## Tesztelés

A komponensekhez tartozó automatizált tesztek a megfelelő almappákban futtathatók. A WordPress/WooCommerce komponensek PHPUnit, Brain Monkey és Mockery alapú unit teszteket tartalmaznak, a Node.js gateway Jest és Supertest alapú tesztekkel rendelkezik.

## Megjegyzés a repository használatához

A repository szakdolgozati forráskód-mellékletként készült. A rendszer éles üzemeltetéséhez külön környezeti változók, szolgáltatói API-hozzáférések és szerverkörnyezeti beállítások szükségesek.
