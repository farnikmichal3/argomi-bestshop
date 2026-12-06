# Dokumentace ArgoMi-BestShop

Toto je vstupní bod pro aktuální dokumentaci projektu. Dokumentace popisuje **schválený záměr, skutečnou strukturu repozitáře, aktuální databázový základ a plán další práce**.

## Kanonické dokumenty

| Dokument | Účel |
|---|---|
| [Audit F5 · 30. 11. 2026](AUDIT-2026-11-30.md) | Historický snímek dokončení F5-41 a kontrolního mezikroku F5 → F6; aktuální stav pokračuje v ROADMAP v3.285. |
| [Historický audit 29. 11. 2026](AUDIT-2026-11-29.md) | Průběžný historický snímek před dokončením F5-41
| [Historický audit 27. 11. 2026](AUDIT-2026-11-27.md) | Historický snímek auditu; nepoužívat jako aktuální stav |
| [ZÁMĚR](ZAMER.md) | Produktová vize, zásady, technologie a schválená rozhodnutí |
| [STRUKTURA](STRUKTURA.md) | Skutečné členění aplikace, odpovědnosti modulů a pravidla závislostí |
| [DATABASE](DATABASE.md) | Aktuální databázové schéma, migrace, konvence a seed data |
| [TRANSLATIONS](TRANSLATIONS.md) | Cílový překladový model, ochrana systémových textů a přechod ze současného schématu |
| [Translation module README](../app/Modules/Translation/README.md) | Praktické použití veřejného API, prezentery, formátování, správa jazyků a diagnostika |
| [Catalog module README](../app/Modules/Catalog/README.md) | Katalogové API, produktové obrázky a administrační funkce |
| [Media module README](../app/Modules/Media/README.md) | Bezpečné úložiště, deriváty, knihovna a publikování médií |
| [Identity module README](../app/Modules/Identity/README.md) | Stav administrátorské Identity foundation, seedované role, bezpečnostní hranice a dosud neimplementované části |
| [Tax module README](../app/Modules/Tax/README.md) | Aktuální minimální čtecí kontrakt daňových tříd |
| [Pricing module README](../app/Modules/Pricing/README.md) | Cenové read/write API, přesný MarketContext, historie cen, oprávnění a administrační ceník |
| [Shipping module README](../app/Modules/Shipping/README.md) | Veřejné čtení a transakční zápis cen dopravy podle trhu a měny, append-only historie a typované vyhodnocení dopravy zdarma; zbývá F6-11d a F6-12b |
| [Admin UI README](../app/UI/Admin/README.md) | Layout AdminLTE, navigace, DataGrid, produktový editor a Media UI |
| [ROADMAP](ROADMAP.md) | Jediný aktuální seznam úkolů, stavů a milníků |
| [ADR](adr/) | Záznamy důležitých architektonických rozhodnutí |
| [ADR-0002: Prodejní trhy, měny a daňová konfigurace](adr/ADR-0002-sales-markets-and-tax.md) | Oddělení trhů, měn, daňových profilů, daňového kontextu a neměnných objednávkových snapshotů |

## Zásada pravdivého stavu

Dokumenty rozlišují:
- **Existuje** – je to přítomné v repozitáři nebo ověřené v databázi.
- **Schváleno** – autor rozhodl, že se tím projekt bude řídit.
- **Plán** – ještě není implementováno.
- **Otevřeno** – čeká na rozhodnutí nebo odborné ověření.

Existence adresáře nebo SQL tabulky sama o sobě neznamená, že je hotová funkční implementace.

## Zdroj pravdy

- Aktuální strom aplikace: skutečné soubory v `app/`.
- Databázové schéma a seed data: SQL soubory v `migrations/`.
- Konfigurace migrací: `config/common.neon`.
- Stav vývoje: [ROADMAP](ROADMAP.md).
- Přesný migrační inventář a počty SQL souborů: [DATABASE](DATABASE.md).
- CI run `47645707615` (141 PHPT) a lokální `check.bat` pro F6-11b jsou potvrzeny. CI run `47647497123` ověřil F6-11c: 142 PHPT testů, obě DB migrace, PHPStan, coding standards a Deptrac; uživatel potvrdil lokální `check.bat` jako `All active checks passed`.
- Rozhodnutí: [ZÁMĚR](ZAMER.md) a záznamy v [ADR](adr/).

Při rozporu mezi starou verzí dokumentu a tímto souborem platí aktuální kanonické dokumenty a novější výslovné rozhodnutí autora. Historické verze jsou v [archive](archive/).

## Práce s dokumentací

Po každé pracovní session:
1. aktualizovat dotčený stav v ROADMAP,
2. zapsat nové trvalé rozhodnutí do ZÁMĚRU nebo ADR,
3. aktualizovat STRUKTURU či DATABASE, pokud se změnila architektura nebo schéma,
4. ověřit, že README a AGENTS.md neobsahují zastaralé instrukce.

Po každé dokončené etapě F navíc povinně uzavřít samostatný kontrolní mezikrok před další etapou. Připomínky autora se nejprve porovnají s plánem a zařadí jako již plánované / opomenuté / nové / oprava. Další etapa se nesmí zahájit před výslovným uzavřením mezikroku.
