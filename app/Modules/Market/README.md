# Modul Market

**Revize:** 1.5 · 3. 12. 2026

Modul `Market` vlastní identitu prodejních trhů a jejich povolené měny. Trh je obchodní kontext; není odvozen z měny ani z jazyka zákazníka. Jeden trh má v první verzi jednu zemi, ale databáze nezavádí globální unikátnost `country_code`.

## Vlastnictví dat

- `sales_market`: stabilní kód trhu, země, stav aktivace a volitelné výchozí locale.
- `sales_market_currency`: povolené měny trhu a jeho výchozí měna.
- Globální katalog ISO 4217 a hodnotový objekt `Currency` zůstávají ve Shared infrastruktury podle existujícího rozdělení; Market nevytváří kopie měn.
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

## Tržní identita obchodních záznamů

F6-30d-02 doplnilo `sales_market_id` do čtyř cenových tabulek, `cart` a `shop_order`; legacy řádky byly explicitně přiřazeny k CZ. Následná migrace `2026-12-03-080000-enforce-sales-market-commerce-identity.sql` vynucuje `NOT NULL` ve všech šesti tabulkách. Složený FK `(sales_market_id, currency)` na `sales_market_currency(sales_market_id, currency_code)` zůstává zachován. Unikátní klíče cenových tabulek rozlišují položku × trh × měnu; u `variant_price_history` navíc `effective_at`. Při budoucích zápisech je povinné předat explicitní Market context. Neznámá objednávka bez explicitního mapování zastaví legacy backfill.

## Veřejné API a Market context

- `Api/MarketFacade` je veřejná vstupní fasáda modulu; `resolveContext(marketCode, currency)` vyžaduje explicitní kód trhu i `Currency`.
- `Api/MarketContextReader` je veřejný read kontrakt a `MarketContext` neměnně nese ID/kód trhu, zemi, výchozí locale a ověřenou měnu.
- `Infrastructure/Persistence/MarketContextQueryService` používá Nette Database Explorer. Ověřuje aktivní trh, aktivní stav měny a její přesnost v globálním katalogu a povolení měny ve vazební tabulce `sales_market_currency`.
- Neznámý trh, neaktivní trh a nepovolená měna mají odlišné výjimky. Měna, locale ani země zákazníka nikdy nevyberou trh automaticky.
- `MarketExtension` je registrována přes `ModuleRegistry`; `MarketApi`/`MarketInternal` hranice jsou definovány v `deptrac.yaml`; veřejná fasáda a query service se registrují standardním vyhledáváním `*Facade`/`*Service`.
- Integrační test ověřuje CZ/CZK, CZ/EUR, odlišnou identitu CZ/EUR a DE/EUR, blokování neaktivního DE, neznámý trh a chybnou/nepovolenou měnu. Testovací aktivace DE je pouze transakční a po testu se vrací zpět.

## Implementační stav

- F6-30a: doménové vlastnictví a hranice modulů – hotovo.
- F6-30d-01: databázový základ trhů a povolených měn – CI i lokální kontroly potvrzeny.
- F6-30d-02a/b: doplnění tržní identity šesti obchodních tabulek a explicitní backfill legacy dat na CZ – CI i lokální migrace a `check.bat` uživatelem potvrzeny.
- F6-30d: legacy backfill, Market context, audit zápisů, NOT NULL a tržní unikátní klíče – hotovo; CI, lokální migrace a `check.bat` potvrzeny.
- F6-30d-03a: základní Market context read API, fasáda, persistence, DI registrace a integrační testy – hotovo; CI run `47055755294` a následné lokální kontroly potvrzeny.
- F6-30d-03b: Pricing read API přijímá `MarketContext`; query services filtrují `sales_market_id + currency`, DTO vracejí ID trhu a integrační testy ověřují izolaci CZ/EUR a DE/EUR. CI run `47056965041` i lokální kontroly potvrzeny.
- Audit skutečných aplikačních zápisů nalezl kopírovací cesty v Catalog; kopie variantních cen i příplatků zachovává `sales_market_id`. Samostatné Pricing/Shipping/Cart/Orders write use-cases zatím neexistují. Testovací fixture pro košíky a objednávky předávají explicitní CZ Market ID; EUR objednávka používá CZ/EUR. F6-30d-04 vynutil povinný tržní kontext ve schématu a unikátní klíče cen. Budoucí write use-cases musí přijímat explicitní Market context.

Historické migrace se neupravují. Všechny další změny vznikají dopřednými migracemi.


## Historie revizí

- **1.5 · 3. 12. 2026:** F6-30d dokončeno. Všech šest obchodních tabulek má `sales_market_id NOT NULL`; čtyři cenové tabulky mají tržně/měnově specifické unikátní klíče. CI, lokální migrace a `check.bat` potvrzeny.

- **1.4 · 3. 12. 2026:** Pricing read API zapojeno do Market contextu; CZ/EUR a DE/EUR jsou izolovány v obou cenových dotazech. CI run `47056965041` prošel.
- **1.3 · 3. 12. 2026:** doplněna kontrola globálně aktivní měny a Deptrac vrstvy `MarketApi`/`MarketInternal`; CI run `47055755294` prošel.
- **1.2 · 3. 12. 2026:** přidán explicitní Market context read API a registrace modulu Market v Bootstrapu; CI run `47054952743` prošel.
