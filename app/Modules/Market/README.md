# Modul Market

**Revize:** 1.0 · 2. 12. 2026

Modul `Market` vlastní identitu prodejních trhů a jejich povolené měny. Trh je obchodní kontext; není odvozen z měny ani z jazyka zákazníka. Jeden trh má v první verzi jednu zemi, ale databáze nezavádí globální unikátnost `country_code`.

## Vlastnictví dat

- `sales_market`: stabilní kód trhu, země, stav aktivace a volitelné výchozí locale.
- `sales_market_currency`: povolené měny trhu a jeho výchozí měna.
- Globální katalog ISO 4217 a hodnotový objekt `Currency` zůstávají ve Shared/Price infrastrukture podle existujícího rozdělení; Market nevytváří kopie měn.
- Cenové tabulky zůstávají vlastnictvím Pricing a Shipping; pouze nesou FK na povolenou kombinaci trhu a měny.
- Cart a Orders uchovávají identitu trhu. Tax vlastní daňové profily a výpočty.

## Databázové invarianty

- PK `sales_market_currency` je složený `(sales_market_id, currency_code)`.
- Složený FK zajišťuje, že trh může používat pouze měnu evidovanou v globálním katalogu.
- STORED generated `default_market_id` a UNIQUE index vynucují nejvýše jednu výchozí měnu na trh.
- Aktivní trh musí mít výchozí locale; aktivaci a existenci právě jedné výchozí měny ověřuje transakční aplikační služba.
- Historicky použité trhy a měnové vazby se nemažou kaskádou.
- Měna nikdy neurčuje daňovou jurisdikci ani identitu trhu.

## Počáteční konfigurace

| Trh | Země | Povolené měny | Výchozí | Stav |
|---|---|---|---|---|
| CZ | CZ | CZK, EUR | CZK | Aktivní |
| DE | DE | EUR | EUR | Neaktivní |

Německý trh je založen jako identita, ale není připraven k prodeji. `default_locale` je zatím NULL, protože jazyk `de` není v katalogu aktivních jazyků. Před aktivací je nutné doplnit německé locale, daňový profil, registrace, ceníky a provozní konfiguraci.

## Implementační stav

- F6-30a: doménové vlastnictví a hranice modulů – hotovo.
- F6-30d-01: databázový základ trhů a povolených měn – migrace vytvořena; čeká na CI a lokální aplikaci.
- F6-30d: backfill legacy cen, košíků a objednávek – rozpracováno.
- Veřejné API, fasáda, aplikační služby, persistence a administrace se doplní v dalších krocích F6-30g/h.

Historické migrace se neupravují. Všechny další změny vznikají dopřednými migracemi.
