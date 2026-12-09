# ADR-0003: Referenční cena při oznámení slevy a konfigurovatelné produkty

- **Stav:** přijato – technický a doménový kontrakt pro F6-27a; právní kvalifikace konkrétního sortimentu vyžaduje ověření pro každý aktivovaný trh
- **Datum:** 9. 12. 2026
- **Rozsah:** Pricing, Catalog, Tax, Market, budoucí promo/kampaňové workflow a zákaznické UI
- **Navazuje na:** ADR-0002, kapitolu 17 dokumentu ZAMER.md a F6-27

## Kontext

Projekt potřebuje při veřejném oznámení snížení ceny doložit předchozí nejnižší cenu. Pravidla EU, ČR a Německa nejsou ve všech detailech totožná. Současná historie `variant_price_history` je audit změn ceníku, nikoliv sama o sobě úplný důkaz, jaká celková cena byla v daném okamžiku skutečně nabízena spotřebiteli. Cenový model navíc podporuje zákaznické volby s příplatky/slevami a v budoucnu má podporovat i konfigurovatelné produkty s proměnnou cenou.

Implementace nesmí odvodit historickou cenu z aktuální konfigurace, současné daňové sazby ani z neúplných změnových záznamů. Nesmí také vydávat technické rozhodnutí o tom, co je podle práva „tentýž výrobek“, za právně ověřený závěr.

## Rozhodnutí

### 1. Rozsah pravidla a typ nabídky

1. Referenční cena se vyhodnocuje pro oznámení snížení ceny zboží spotřebiteli v konkrétním prodejním trhu. Obecná pravidla proti klamavým obchodním praktikám mohou dopadat i na nabídky mimo tento specifický režim.
2. Veřejné akce, výprodeje, Black Friday, veřejně dostupné slevové kódy a jiné komunikace, které spotřebiteli prezentují snížení ceny, se považují za potenciální oznámení slevy. Samotný název kampaně ani technický typ kupónu nerozhoduje.
3. Skutečně individuální cenová nabídka může spadat mimo zvláštní pravidlo předchozí ceny. Výjimku nelze odvodit pouze z toho, že je kód jednorázový, zaslaný e-mailem nebo vyžaduje přihlášení. Rozhoduje skutečný okruh adresátů, způsob nabídky a její právní povaha. Nejednoznačný případ se automaticky neuvolní.
4. Běžné kolísání ceníku bez komunikace slevy není samo o sobě automaticky slevovým oznámením. Nesmí však být použito k obcházení pravidel.
5. Nepřerušené postupné zvyšování slevy musí být vedeno jako jedna doložitelná sekvence. Referenční základ se v případech stanovených právem odvozuje od ceny před první fází, nikoliv od ceny před každým dalším zvýšením slevy.
6. Výjimky pro rychle se kazící zboží/krátkou dobu spotřeby a pravidla pro nové zboží se uplatní pouze podle konkrétního trhu a po explicitním ověření podmínek. Česká úprava kratší doby nabídky se nesmí automaticky přenést do Německa.
7. Služby a digitální obsah nejsou automaticky zahrnuty do zvláštního režimu čl. 6a směrnice 98/6/ES. Jejich komunikace přesto musí respektovat obecná pravidla proti klamavým praktikám.

### 2. Identita referenční ceny

Každý výpočet musí nést úplný kontext, který může změnit nabídnutou cenu:

- prodejní trh;
- měnu povolenou pro daný trh;
- prodejní kanál, pokud se v něm cena nebo veřejná nabídka liší;
- produkt a konkrétní základní variantu/SKU;
- kanonickou zákaznickou konfiguraci, pokud volby mění výslednou cenu;
- verzi cenového modelu/vzorce, pokud cena vzniká výpočtem;
- právně rozhodné období a daňový kontext.

Jedna instalace představuje jeden obchod, proto se v první verzi nepřidává samostatný identifikátor prodávajícího. Pokud se v budoucnu zavede více obchodů v jedné instanci, identita prodávajícího se stane povinnou součástí klíče.

Kanál se nesmí domýšlet. Pokud systém nedokáže doložit, že dva kanály mají shodnou nabídnutou cenu a stejný rozsah zákazníků, nesmí jejich historii sloučit. První verze může automatický výpočet povolit jen pro jeden explicitně definovaný veřejný kanál na daném trhu; další kanály vyžadují vlastní historii.

### 3. Konfigurovatelné produkty

Doménový pojem `PricedConfiguration` označuje konkrétní cenově ocenitelnou a reprodukovatelnou konfiguraci produktu. Není to nová fyzická varianta ani automaticky právní definice výrobku pro účely Omnibus pravidel.

Kanonická identita konfigurace:

- používá stabilní ID produktu, varianty a vybraných hodnot, nikoliv názvy, překlady, pořadí polí nebo texty z UI;
- má deterministické pořadí a normalizovaný tvar;
- rozlišuje konfigurace, které vedou k jiné ceně nebo jiné obchodní dostupnosti;
- zachovává identitu i po přejmenování popisku či změně jazyka;
- je svázána s verzí definice konfigurace a verzí cenového modelu, pokud tyto verze mohou změnit výsledek.

Pro první verzi se rozlišují tři typy:

**A. Předdefinované volby s pevnými cenovými rozdíly**

Jde o známé varianty a zákaznické volby, jejichž cenové složky lze přesně načíst z historických cenových záznamů. Automatický výpočet je povolen jen tehdy, pokud lze rekonstruovat dostupnost konfigurace, všechny cenové složky a historický daňový výsledek.

**B. Parametrická konfigurace s deterministickým vzorcem**

Automatický výpočet je povolen pouze tehdy, pokud je vzorec verzovaný, deterministický, používá přesnou aritmetiku bez `float` a lze doložit jeho účinnost i vstupy v celém referenčním období. Změna vzorce vytváří novou verzi; aktuální vzorec se nikdy zpětně nepoužije na historické období.

**C. Individuální nabídka nebo ruční cenová kalkulace**

Pokud konečná cena vzniká ruční nabídkou, individuálním posouzením nebo nezdokumentovaným zásahem, výsledek je `MANUAL_REVIEW`. Automatická referenční cena se nesmí odhadnout. Pozdější automatizace je možná jen po zavedení reprodukovatelného a verzovaného cenového pravidla.

V databázi se nebude vytvářet samostatný řádek historie pro každou myslitelnou kombinaci. Takový model by vedl ke kombinatorickému růstu. Historická reprodukce využije historii základní variantní ceny, historii cenových rozdílů, historii dostupnosti/definice konfigurace a verzované cenové vzorce. Pokud některá potřebná složka chybí, automatický výpočet se zastaví.

### 4. Právní jednotka výrobku versus technická konfigurace

Právo EU hovoří o výrobku/zboží; neexistuje zde univerzální technický algoritmus, který by pro všechny druhy konfigurátorů určil, zda je právní referenční jednotkou katalogový produkt, varianta nebo přesná konfigurace.

Proto:

- systém technicky eviduje referenční cenu na úrovni přesné konfigurace, která cenu skutečně určuje;
- tato technická granularita sama o sobě netvrdí, že právně musí být každá konfigurace samostatným výrobkem;
- pro každý trh a relevantní kategorii sortimentu musí být před automatickou produkční aktivací potvrzeno, zda je právně správnou referenční jednotkou varianta, konfigurace nebo širší produkt;
- dokud tato politika není ověřena a nastavena, výsledek je `MANUAL_REVIEW`, nikoliv automatické sloučení nebo automatické oddělení historie.

Předdefinované volby zákazníka samy o sobě neznamenají, že jde o zboží vyrobené podle specifikace spotřebitele pro účely výjimky z práva na odstoupení. Posouzení práva na odstoupení je samostatná otázka a nesmí se odvozovat z tohoto ADR.

### 5. Celková spotřebitelská cena a historické daně

Referenční částka musí odpovídat celkové ceně relevantní pro spotřebitele v daném trhu a okamžiku, včetně správného daňového zacházení.

- Pricing dodává historické cenové složky a jejich kontext; nesmí sám rozhodovat o daňové jurisdikci ani klasifikaci plnění.
- Tax musí vyhodnotit historický daňový kontext a sazby účinné v daném okamžiku. Současná sazba se nesmí zpětně použít na starší cenu.
- Pokud nelze historickou daň bezpečně rekonstruovat, je výsledek `MANUAL_REVIEW`.
- Smíšené `tax_included` cenové složky se nesmějí prostě sečíst a vydávat za konečnou cenu. Musí projít daňovým vyhodnocením.
- Částky se počítají přesně v minor units; žádné `float` ani kurzový fallback.

### 6. Výsledek výpočtu a fail-closed chování

Budoucí veřejný read kontrakt musí vracet typovaný výsledek, nikoliv pouze částku. Minimálně ponese:

- stav `AUTOMATIC`, `MANUAL_REVIEW` nebo `REJECTED`;
- identitu trhu, měny, kanálu a cenového subjektu;
- přesnou identitu konfigurace a verze cenového modelu, pokud se používají;
- referenční období a právní pravidlo použité pro jeho délku;
- nejnižší doloženou celkovou spotřebitelskou cenu;
- zdrojové historické body, daňové vstupy a auditní důkazy;
- případný důvod, proč nelze výsledek bezpečně automatizovat.

Pravidla:

- úplná, konzistentní a reprodukovatelná historie + ověřená tržní politika => `AUTOMATIC`;
- chybějící cena, neplatná konfigurace nebo doložená nedostupnost konfigurace v rozhodném období => `REJECTED` pro daný požadavek;
- chybějící historická daň, neznámá verze vzorce, nejasný kanál, individuální ruční cena nebo neověřená právní jednotka výrobku => `MANUAL_REVIEW`;
- systém nikdy nenahradí chybějící historický údaj nulou, aktuální hodnotou ani odhadem.

Výsledek musí být auditovatelný a musí být možné vysvětlit, z jakých cenových a daňových záznamů vznikl.

## Implementační stav F6-27b

### Důkaz dostupnosti produktu

Catalog vlastní append-only tabulku \`product_variant_availability_history\`. Migrace \`2026-12-09-090000-product-variant-availability-history.sql\` zapíše baseline existujících variant pouze v okamžiku migrace. Migrace \`2026-12-09-100000-product-variant-availability-events.sql\` doplní databázové triggery pro vložení varianty a změnu stavu produktu. Historie tak pokrývá také seed/import cestu a není závislá pouze na konkrétním administračním presenteru.

Historie je neměnná; UPDATE/DELETE odmítají databázové triggery. Období začínající před migrační baseline nemá doloženou dostupnost a vrací \`MANUAL_REVIEW\`, nikoliv zpětně odhadnutý stav.

### Výpočet cenové časové osy

Pricing používá \`PriceHistoryReader\` pro základní variantu i každou zvolenou pevnou hodnotu zákaznické volby. Reader vrací poslední cenu účinnou nejpozději na začátku okna a všechny následující změny. \`ReferencePriceCalculationService\` sloučí časovou osu cen a dostupnosti a vyhodnotí součet v každém okamžiku, kdy byla varianta doloženě veřejně dostupná.

Výsledek \`ReferencePriceResult\` obsahuje stav, variantu, kanonicky seřazená ID zvolených hodnot, trh, měnu, kanál \`storefront\`, období, verzi modelu \`fixed-option-deltas-v1\`, důvod a ID zdrojových cenových i dostupnostních záznamů.

### Omezení první verze

- Automatický výsledek je povolen jen při úplné historii všech cenových složek uložených včetně daně.
- Netto složka bez úplného historického daňového výsledku znamená \`MANUAL_REVIEW\`; současná sazba se nikdy nepoužije zpětně.
- Chybějící historická cena nebo dostupnost znamená \`MANUAL_REVIEW\`; doložená nedostupnost po celé období znamená \`REJECTED\`.
- Podporovány jsou pevné předdefinované cenové volby. Parametrické vzorce a individuální ruční ceny bez verzovaného reprodukovatelného pravidla zůstávají na ručním posouzení.
- První verze podporuje pouze kanál \`storefront\`. Další kanály vyžadují vlastní historickou cenovou identitu.
- Právní identita referenční jednotky (produkt/varianta/konfigurace) zůstává samostatnou otázkou pro odborné ověření konkrétního sortimentu a trhu.
- Promo/kampaňový workflow není implementován. Veřejný kontrakt pro výpočet je připraven, ale automatické veřejné oznámení slevy není podporováno.

CI run \`48289834080\` prošel: 161 PHPT testů, 1 záměrný skip, migrace obou DB, PHPStan, coding standards a Deptrac. Lokální migrace a \`check.bat\` čekají na potvrzení.

## Právní rámec a omezení

Toto ADR je technický a doménový kontrakt, nikoliv právní stanovisko. Vychází zejména z:

- [Směrnice 98/6/ES, čl. 6a – konsolidované znění](https://eur-lex.europa.eu/legal-content/EN/TXT/HTML/?uri=CELEX:01998L0006-20220528).
- [Pokyny Komise 2021/C 526/02](https://eur-lex.europa.eu/legal-content/EN/TXT/?uri=oj:JOC_2021_526_R).
- [Český zákon č. 634/1992 Sb., § 12a a výklad MPO](https://mpo.gov.cz/cz/ochrana-spotrebitele/prehledne-o-ochrane-spotrebitele/oznacovani-vyrobku-slevami--273320).
- [Německá PAngV, § 11](https://www.gesetze-im-internet.de/pangv_2022/__11.html).

Před produkční aktivací konkrétního právního pravidla a kategorií sortimentu musí být ověřeno aktuální znění předpisů a jejich výklad pro daný trh kvalifikovaným právním odborníkem. Právní konfigurace musí být verzovaná a účinná od konkrétního data.

## Dopady

- F6-27a uzavírá technický/doménový kontrakt a umožňuje zahájit návrh historického výpočtu F6-27b.
- F6-27b je implementováno: Catalog eviduje historickou veřejnou dostupnost variant, Pricing rekonstruuje časovou osu cenových složek včetně ceny na začátku okna a vrací auditní důkazy. Přesný rozsah automatizace je popsán níže.
- F6-27c připravilo veřejný kontrakt `PricingFacade::calculateLowestReferencePrice()`. Promo/kampaňový workflow zatím neexistuje, proto není tvrzeno, že by byla dokončena integrace veřejného oznámení slevy.
- První verze podporuje pevné předdefinované volby a pouze ty parametrické konfigurace, jejichž cenu lze historicky reprodukovat. Individuální nabídky a neověřené právní scénáře zůstávají na ručním posouzení.
