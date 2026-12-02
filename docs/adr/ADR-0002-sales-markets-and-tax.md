# ADR-0002: Prodejní trhy, měny a daňová konfigurace

- **Stav:** přijato – architektonické principy; detailní návrh se realizuje v krocích F6-30a až F6-30h
- **Datum:** 2. 12. 2026
- **Rozsah:** SalesMarket, Currency, Tax, Pricing, Admin, Checkout a Orders

## Kontext

Projekt potřebuje podporovat více prodejních trhů bez implementace samostatných natvrdo zakódovaných daňových podmínek pro každou zemi. Správce obchodu má prostřednictvím administrace zadat daňové údaje a sazby odpovídající jeho skutečným povinnostem. Aplikace musí ověřovat úplnost a konzistenci konfigurace a nesmí neznámou nebo nepodporovanou situaci tiše dopočítat.

Měna není totožná se zemí trhu. Český trh může přijímat CZK i EUR a přesto používat český výchozí daňový profil. EUR může být současně používáno na německém trhu s jinou daňovou konfigurací.

## Rozhodnutí

0. **Vlastnictví modulů.** Prodejní trhy vlastní samostatný modul `Market`; `Shared` nadále vlastní obecný hodnotový objekt `Currency` a globální katalog ISO 4217. `Market` spravuje pouze obchodní dostupnost měn a výchozí měnu trhu. `Tax` vlastní daňové profily, jejich verze, registrace, klasifikaci a výpočet. `Pricing` vlastní cenové záznamy klíčované trhem a měnou. `Cart` a `Orders` uchovávají identifikaci trhu; `Orders` navíc neměnný daňový snapshot. `UI/Admin` skládá veřejná API a nesmí obsahovat daňovou logiku ani přistupovat přímo k interním persistence vrstvám modulů.

1. **Oddělit prodejní trh a měnu.** Prodejní trh (SalesMarket) určuje obchodní zemi/trh a výchozí obchodní konfiguraci. Currency zůstává samostatným globálním katalogem ISO 4217. Jeden trh může povolit více měn a jedna měna může být povolena na více trzích.
2. **Výchozí měna patří trhu.** Stávající globální currency.is_default není vhodným zdrojem výchozí měny pro více trhů. Budoucí vazba trhu a měny musí umožnit právě jednu výchozí měnu pro každý aktivní trh. Stávající globální příznak se odstraní nebo přestane být autoritativní až dopřednou migrací po návrhu přechodu.
3. **Ceník je určen kombinací prodejního trhu a měny.** Každá povolená kombinace trhu a měny má vlastní ceny. Český trh tak může mít samostatný ceník v CZK i EUR a německý trh vlastní ceník v EUR. Kurzový přepočet ani sdílení ceny pouze na základě shodného kódu měny se nepředpokládají. Výchozí měna trhu je jedna z jeho povolených měn.
4. **Daňový profil (TaxProfile) se váže k trhu, nikoliv k měně.** Profil bude konfigurovatelný a verzovatelný. Jeho konkrétní pole, vztah k daňovým registracím, režimům a sazbám určí F6-30; nesmí se předčasně předpokládat, že jeden trh vždy odpovídá jediné registraci nebo jedinému režimu.
5. **Konkrétní daň se určuje z explicitního daňového kontextu (TaxContext).** Kontext musí umožnit zachytit skutečné místo plnění, druh plnění/transakce, zákaznický status, relevantní daňovou registraci a režim, ověření DIČ, případné zvláštní režimy a právně rozhodné datum. Výchozí země trhu, měna ani datum objednávky samy o sobě nejsou dostatečným podkladem pro každé daňové rozhodnutí.
6. **Konfigurace bude datová, ale bezpečně omezená.** Administrátor vyplní údaje prostřednictvím průvodce. Aplikace bude validovat povinné hodnoty, formáty, návaznosti, účinnost sazeb, překryvy a úplnost profilu. Nepodporovaný nebo nejednoznačný scénář musí být odmítnut nebo předán k ručnímu posouzení; nesmí být nahrazen odhadnutou sazbou. Nejde o příslib univerzálního libovolného no-code daňového enginu.
7. **Cenová složka neurčuje sama daňovou povahu plnění.** Příplatek či sleva zákaznické volby může být součástí hlavního/vedlejšího plnění nebo samostatným plněním. product_option_value.tax_class_id je klasifikační údaj, nikoliv automatický pokyn k samostatnému zdanění. Pricing vlastní peněžní částky a výpočet cenových složek; Tax vlastní daňovou klasifikaci a výpočet.
8. **Objednávka uchovává úplný neměnný daňový snapshot.** Snapshot musí být dostatečný pro reprodukci a vysvětlení výsledku i po změně konfigurace: identifikace a verze trhu/profilu, měna, relevantní kontext transakce, rozhodné datum, aplikované daňové kategorie/třídy a sazby, základ, daň a brutto v potřebném rozdělení. Jedna daňová sazba na celou položku nebude považována za dostačující pro scénáře s více daňovými zacházeními.
9. **Audit a odpovědnost.** Změny konfigurace se zaznamenají včetně aktéra a času. Administrátor potvrdí, že údaje zadal a ověřil podle skutečné situace obchodu. Toto potvrzení je auditní stopa, nikoliv právní zproštění odpovědnosti za chybu aplikace ani záruka právní správnosti nastavení. Aplikace odpovídá za správné provedení zdokumentovaných a podporovaných pravidel.
10. **Právní ověření je podmínkou produkčního použití.** Konkrétní scénáře ČR, Německa a přeshraničního prodeje v EU musí být před nasazením ověřeny kvalifikovaným daňovým poradcem. Architektura musí umožnit rozšíření, ale nesmí deklarovat právní soulad, který nebyl ověřen.

## Zjištěný stav databáze

Audit aktuálních migrací potvrdil:

- currency je globální katalog s unikátním globálním is_default; katalog ISO 4217 je samostatně normalizován v iso4217_currency.
- variant_price má dnes unikát (product_variant_id, currency), takže stejná varianta nemůže mít dvě odlišné ceny pro stejnou měnu na různých trzích. Budoucí cenový klíč musí zahrnout prodejní trh; stávající unikátní omezení bude bezpečně nahrazeno dopřednou migrací po návrhu přechodu a doplnění identifikace trhu.
- currency.is_default je globální. Po zavedení více trhů bude výchozí měna určena na vazbě trh–měna, nikoliv globálním příznakem.
- tax_rate dnes určuje sazbu přes tax_class_id, country_code a inkluzivní interval valid_from / valid_to.
- shop_order ukládá měnu a prices_include_tax, ale zatím nemá identifikaci prodejního trhu ani úplný daňový kontext.
- shop_order_item ukládá jediný tax_rate_bp, bez úplného snapshotu daňové třídy, jurisdikce, daňového profilu a rozhodného data.
- shop_order_item_option ukládá cenový rozdíl, ale ne samostatný daňový rozpad. shop_order_adjustment má také jen jednu sazbu.
- Existující migrační ochrany již brání změnám a mazání položek, úprav a zákaznických voleb po uzavření objednávky. Tuto ochranu je třeba rozšířit na budoucí daňové snapshoty, nikoliv obejít.
- Po migraci F6-30d-02 obsahuje fyzické schéma 62 tabulek a 93 FK; ADR rozlišuje již implementované tržní tabulky od navazujících návrhových daňových entit.

## Rozhodnutí pro první implementační návrh (F6-30a)

- `SalesMarket` reprezentuje obchodní trh s vlastní zemí a obchodní konfigurací. První verze bude modelovat jeden trh pro jednu zemi; datový model nesmí blokovat budoucí více profilů/registrací v jedné zemi.
- `Currency` zůstává globálním katalogem ISO 4217. Povolené měny a právě jedna výchozí měna se definují pro každý trh zvlášť. Stejná měna může být povolena na více trzích.
- Ceník je vždy určen kombinací trhu a měny. Základní ceny variant, cenová historie a příplatky zákaznických voleb nesmějí být sdíleny napříč trhy pouze proto, že používají stejný kód měny. Automatický kurzový přepočet se neprovádí.
- `TaxProfile` je nezávislý na měně a je přiřazen trhu. Model musí připustit více daňových registrací/režimů a verzování; konkrétní kardinality a povinná pole se uzavřou v F6-30a/b po kontrole skutečných obchodních scénářů.
- `TaxContext` je neměnný vstup výpočtu pro konkrétní transakci. Obsahuje nebo odkazuje na ověřené údaje potřebné pro určení místa plnění, typu transakce, zákaznického statusu, režimu/registrace a právně rozhodného data. Datum objednávky se nesmí automaticky vydávat za rozhodné daňové datum.
- Cenová složka a daňové plnění jsou odlišné koncepty. Daňové posouzení rozhoduje, zda volba/příplatek patří k hlavnímu plnění, vedlejšímu plnění nebo samostatnému plnění. Nejednoznačný či nepodporovaný případ se nesmí automaticky dopočítat.
- Košík a objednávka musí zachytit trh. Uzavřená objednávka uchovává neměnný daňový snapshot včetně použité verze profilu, TaxContext, sazeb a rozdělení základ/daň/brutto; existující účetní ochrany zůstávají zachovány.

## Otevřené body pro další kroky F6-30b–F6-30h

1. přesná normalizace trhu, povolených měn, výchozí měny, profilů, registrací a verzí;
2. úplný seznam cenových tabulek a migrace všech cenových klíčů na trh × měna;
3. přesné vstupy, ověřovací stavy a podporované daňové scénáře B2C/B2B, zboží/služby, přeshraniční dodání, OSS a reverse charge;
4. struktura daňových složek pro položky, slevy, dopravu a další úpravy objednávky;
5. migrační strategie existujících košíků, cen, měn a objednávek bez přepočtu historických částek;
6. povinné údaje a právní dokladové výstupy cílových trhů; konkrétní scénáře ČR/DE/EU musí před produkčním nasazením ověřit daňový poradce.

## Důsledky

- Nový modul `Market` bude mít vlastní `MarketApi` a `MarketInternal` hranice v Deptrac. Ostatní moduly budou číst/ověřovat trhy přes veřejné API; žádný modul nesmí číst interní tabulky jiného modulu přímo.

- F6-30 musí dodat konkrétní doménový model, datový návrh, API hranice, validační pravidla, administrativní průvodce a návrh objednávkových snapshotů.
- F6-08 a navazující cenový výpočet zůstávají otevřené, dokud není vyřešena daňová povaha zákaznických voleb a jejich vazba na TaxContext.
- Stávající currency, tax_class, tax_rate, variant_price a option_value_price se nejprve znovu použijí a jejich rozšíření se navrhne bez duplicitních katalogů. Cenové záznamy variant musí být nově jednoznačné pro kombinaci varianty, trhu a měny.
- Historické migrace se nikdy neupravují. Všechny strukturální změny se provedou novými dopřednými migracemi.
- Přesné názvy tabulek a tříd se stanoví až po vyřešení otevřených bodů; tento ADR nepředepisuje neověřenou implementační strukturu.


## F6-30b – pracovní návrh relačního modelu

Tato část je návrhová a nepředstavuje již existující tabulky. Před vytvořením migrací musí projít kontrolou kardinality, FK, unikátních klíčů, indexů a bezpečného přechodu existujících dat.

### Vlastnictví a navržené entity

| Entita / tabulka (pracovní název) | Vlastník | Účel |
|---|---|---|
| `sales_market` | Market | Obchodní trh: stabilní kód, název, země, aktivní stav a výchozí jazyk |
| `sales_market_currency` | Market | Povolená měna trhu a příznak výchozí měny; FK na existující globální `currency` |
| `tax_profile` | Tax | Logická daňová konfigurace přiřazená trhu |
| `tax_profile_version` | Tax | Neměnná verzovaná konfigurace s účinností a auditními údaji |
| `tax_registration` | Tax | Evidence daňových registrací, jejich jurisdikce, typu a ověřovacího stavu |
| `tax_profile_version_registration` | Tax | Vazba verze profilu na jednu či více registrací |
| `tax_rate` | Tax | Zachovat existující sazební tabulku; její rozšíření navrhnout až podle rozhodnutí, zda sazba zůstává obecnou sazbou jurisdikce nebo je specifická pro profil |

### Kardinality a integrita

- Jeden trh má jednu zemi v první verzi. Databáze nesmí vynucovat unikátnost `country_code` napříč trhy, aby budoucí více profilů v jedné zemi nebylo nutné obcházet.
- Jeden trh může povolit více měn; jedna měna může být povolena na více trzích. Primární/unikátní klíč vazby je kombinace `(sales_market_id, currency_code)`.
- Výchozí měna je vlastností vazebního záznamu, takže nemůže odkazovat na nepovolenou měnu. Unikátní generovaný klíč může v MySQL vynutit nejvýše jednu výchozí měnu na trh; požadavek alespoň jedné výchozí měny se vynutí transakční aplikační validací před aktivací trhu.
- Každý aktivní trh musí mít právě jednu výchozí měnu. Změna výchozí měny musí být atomická a nesmí odstranit poslední povolenou měnu.
- Trh může mít více logických daňových profilů pro různé obchodní situace; profil má neměnné verze. Výběr profilu/verze musí být explicitní součástí daňového kontextu, nikoliv odvozen z měny.
- Jedna verze profilu může odkazovat na více registrací. Ověřovací stav registrace a účinnost verze musí být součástí validačního rozhodnutí.
- Historické verze profilů a registrací se nesmí přepisovat tak, aby se změnil již použitý výpočet nebo snapshot objednávky.

### Dopad na existující tabulky

- `variant_price`: doplnit identifikaci trhu; cenový klíč bude zahrnovat variantu, trh a měnu.
- `option_value_price`: doplnit identifikaci trhu; cenový klíč bude zahrnovat hodnotu zákaznické volby, trh a měnu.
- Historie cen: F6-30c musí nejprve ověřit skutečné tabulky a klíče v aktuálních migracích; každý záznam historie musí zachovat trh a měnu původní ceny.
- `cart`: doplnit trh; při přechodu košíku na jiný trh musí proběhnout nové ověření měny a cen.
- `shop_order`: doplnit trh a snapshot použité verze daňového profilu a kontextu.
- `shop_order_item`, `shop_order_item_option` a `shop_order_adjustment`: stávající jediná sazba na položku/úpravu není dostatečná pro všechny daňové rozklady. F6-30f navrhne samostatné daňové komponenty a neměnné částky bez změny historických dokladů.

### Otevřené technické kontroly před migrací

1. Prověřit všechny cenové tabulky a jejich skutečné migrační pořadí; nevytvářet odvozené názvy ani předpokládané tabulky.
2. Určit, jak bude při první migraci vytvořen výchozí trh a jaké existující ceny/košíky se k němu přiřadí. Země nesmí být odhadnuta z měny.
3. Rozhodnout, zda se `currency.is_default` odstraní, nebo dočasně ponechá pouze jako migrační/kompatibilní údaj; po přechodu nesmí být autoritativní.
4. Definovat přesné FK, unikátní klíče, generated columns, indexy a ochranu proti smazání trhu použitého v cenách, košících či objednávkách.
5. Navrhnout kompatibilní přechod pro historické objednávky: nesmí se měnit jejich měna, částky ani daňový výsledek; přiřazení legacy trhu musí být explicitní a auditovatelné.


## F6-30b – výsledek auditu a zpřesněný relační návrh (pracovní, bez migrace)

### Potvrzené pravidlo trhu

- V první verzi platí **jeden prodejní trh = jedna země**. sales_market.country_code bude povinné CHAR(2).
- Na country_code nebude globální unikátní omezení. Budoucí více obchodních profilů v jedné zemi tak nebude vyžadovat změnu identity trhu.
- Trh není měna ani daňová registrace. Jeden český trh může povolit CZK i EUR; oba ceníky zůstávají české. Německý trh může používat EUR s odlišným daňovým profilem.

### Konceptuální ERD

```mermaid
erDiagram
    SALES_MARKET ||--o{ SALES_MARKET_CURRENCY : allows
    CURRENCY ||--o{ SALES_MARKET_CURRENCY : available_on
    SALES_MARKET ||--o{ TAX_PROFILE : configures
    TAX_PROFILE ||--o{ TAX_PROFILE_VERSION : versions
    TAX_PROFILE_VERSION ||--o{ TAX_PROFILE_VERSION_REGISTRATION : uses
    TAX_REGISTRATION ||--o{ TAX_PROFILE_VERSION_REGISTRATION : assigned
    SALES_MARKET ||--o{ VARIANT_PRICE : scopes
    SALES_MARKET ||--o{ OPTION_VALUE_PRICE : scopes
    SALES_MARKET ||--o{ VARIANT_PRICE_HISTORY : scopes
    SALES_MARKET ||--o{ SHIPPING_METHOD_PRICE : scopes
    SALES_MARKET ||--o{ CART : owns
    SALES_MARKET ||--o{ SHOP_ORDER : records
```

Diagram zachycuje cílové vazby, nikoliv existující fyzické tabulky. Cenové entity a objednávkové reference budou detailně uzavřeny v F6-30c až F6-30f.

### Navržené tabulky a integrita

| Tabulka | Návrhová odpovědnost a klíče | Pravidla |
|---|---|---|
| sales_market | Market; stabilní id, unikátní code, název, country_code, výchozí jazyk, aktivní stav a auditní časy | country_code povinné; bez unikátnosti napříč trhy. Výchozí jazyk FK na language(code). |
| sales_market_currency | Market; vazba trhu a existující currency(code); kandidátní PK/UNIQUE (sales_market_id, currency_code) | is_default na vazebním řádku. Generated nullable klíč může vynutit nejvýše jednu výchozí měnu na trh. Aktivní trh musí mít právě jednu; alespoň jednu vynutí transakční služba při aktivaci a změně. |
| tax_profile | Tax; FK na trh, stabilní kód profilu a název; unikát (sales_market_id, code) | Jeden trh může mít více profilů pro odlišné obchodní/daňové scénáře. Profil se nevybírá podle měny. |
| tax_profile_version | Tax; FK na profil, pořadové číslo verze, stav a interval účinnosti | Unikát (tax_profile_id, version_no). Publikovaná verze je neměnná; překryvy účinnosti kontroluje transakční aplikační služba. Přesná granularita data a stavy se uzavřou ve F6-30e. |
| tax_registration | Tax; samostatná identita registrace, jurisdikce, druh/identifikátor a ověřovací stav | Nesmí se odvozovat z měny. Přesná unikátnost identifikátoru, vlastník právního subjektu a životní cyklus vyžadují dopracování ve F6-30e. |
| tax_profile_version_registration | Tax; vazba verze profilu na registraci; unikát dvojice FK | N:M; jedna verze může potřebovat více registrací a jedna registrace může být použita ve více verzích, pokud to validační pravidla dovolí. |

Pro všechny vazby na trh, měnu, profil, verzi a registraci se před migrací stanoví explicitní ON DELETE RESTRICT tam, kde by odstranění zničilo obchodní nebo auditní historii. Mazání a archivace trhu použitého cenou, košíkem nebo objednávkou nebude kaskádové. Přesné FK názvy, indexy, datové typy a CHECK omezení zůstávají předmětem finálního SQL auditu.

### Audit existujících cenových tabulek

Kontrola autoritativního počátečního SQL schématu a aktuálního diagramu potvrdila následující cenové entity:

| Tabulka | Vlastník | Dnešní klíč / význam | Dopad více trhů |
|---|---|---|---|
| variant_price | Pricing | (product_variant_id, currency); aktuální cena varianty | Doplnit trh; unikát musí zahrnout variantu, trh a měnu. |
| variant_price_history | Pricing | (product_variant_id, currency, effective_at); historický cenový bod | Každý historický bod musí zachovat trh a měnu; nesmí se zpětně sloučit historie dvou trhů. |
| option_value_price | Pricing | (product_option_value_id, currency); signed cenový rozdíl volby | Doplnit trh; unikát musí zahrnout hodnotu volby, trh a měnu. Záporné rozdíly zůstávají povolené. |
| shipping_method_price | Shipping | (shipping_method_id, currency); cena dopravy a hranice dopravy zdarma | Doplnit trh také zde; zachovat vlastnictví modulu Shipping. |

shipping_method_price nebyla v dřívějším stručném výčtu výslovně uvedena. Je to důležitá oprava rozsahu: cena dopravy je také obchodní cena a nesmí se sdílet mezi trhy jen podle měny. V současném počátečním schématu není samostatná tabulka cen platební metody ani obecná tabulka kupónů/promocí; poplatek či sleva se dnes zachycuje jako shop_order_adjustment v objednávkovém snapshotu. Pokud budoucí cenová/promo entita vznikne, musí být do tržního klíče zahrnuta v rámci svého kroku.

### Další tabulky ovlivněné identitou trhu

- currency: globální katalog měn zůstává zachován; globální is_default již po přechodu nesmí určovat výchozí měnu obchodu. Odstranění/kompatibilní ponechání se rozhodne v F6-30d.
- cart: musí nést sales_market_id; kombinace trhu a měny musí být ověřena proti sales_market_currency.
- shop_order: musí nést trh jako historickou identitu objednávky. Úplný snapshot daňového profilu, kontextu a komponent je předmětem F6-30f.
- tax_rate: dnešní klíč (tax_class_id, country_code, valid_from) je globální podle země a třídy. Zatím není rozhodnuto, zda bude sazba navázána přímo na verzi profilu nebo zůstane sdíleným sazebním údajem s explicitním výběrem přes TaxContext. Toto rozhodnutí patří do F6-30e; nelze předstírat, že samotná země a třída pokrývají všechny režimy.
- shop_order_item a shop_order_adjustment: stávající jediná sazba na řádek není plnohodnotný daňový rozpad; rozšíření patří do F6-30f.

### Migrační a provozní invarianty

1. Žádná historická migrace se neupravuje.
2. Země legacy dat se nikdy neodhadne z měny. Přiřazení existujících cen, košíků a objednávek k prvnímu trhu musí být explicitní, ověřitelné a auditovatelné.
3. Historické částky, měny, cenové body a uzavřené objednávky se nepřepočítávají ani nepřepisují.
4. Aktivní trh má právě jednu výchozí měnu, která je současně povolenou měnou.
5. Měna nikdy neurčuje daňovou jurisdikci ani profil.
6. Profil/verze a registrace se nesmí mazat nebo přepisovat, pokud na ně odkazuje historický výpočet či objednávkový snapshot.
7. F6-30b zůstává rozpracováno do dokončení přesných FK/indexů, kontrol MySQL 8.4 a migračního plánu. Principy verzování a uchování historie jsou potvrzené; SQL migrace se zatím nevytvářejí.


### F6-30b – registrace a verzování daňových profilů (pracovní návrh)

Tato část je návrhová; žádná z níže uvedených tabulek zatím fyzicky neexistuje.

#### Daňový profil a jeho verze

- `tax_profile` zůstává logickou konfigurací navázanou na jeden `sales_market`. Má stabilní `code` unikátní v rámci trhu, název a auditní metadata.
- `tax_profile_version` je neměnná publikovaná revize profilu. Návrhová pole: `id`, `tax_profile_id`, `version_no`, `status` (draft/published), `is_enabled`, `effective_from DATE NULL`, `published_at`, `published_by` a auditní metadata. `effective_from` je povinné před publikací.
- Záměrně nenavrhujeme `effective_to` jako zapisované pole. Publikovaná verze platí od `effective_from` do dne předcházejícího začátku následující publikované verze stejného profilu. Tím se vyhneme zpětnému přepisování staré verze při naplánování nové. Unikát `(tax_profile_id, version_no)` a unikát `(tax_profile_id, effective_from)` brání duplicitám; aplikační služba při publikaci transakčně zamkne profil a ověří pořadí verzí.
- Draft nemá daňovou účinnost a nesmí být použit pro výpočet. Publikovaná verze se již neupravuje; oprava je nová verze s novým číslem a datem účinnosti.
- Dva různé profily stejného trhu mohou mít souběžnou účinnost, protože reprezentují odlišné obchodní scénáře. Konkrétní profil musí být zvolen explicitně v `TaxContext`; systém nesmí náhodně vybrat první odpovídající profil.
- Deaktivaci profilu řeší nová publikovaná verze s `is_enabled = 0`, která zakáže nové výpočty, nikoliv mazání historie. Přesný stavový automat se uzavře ve F6-30e.

#### Daňové registrace

Pracovní struktura `tax_registration`:

| Pole | Význam / pravidlo |
|---|---|
| `id` | Stabilní interní identita registrace |
| `scheme_code` | Kód typu registrace/režimu, nikoliv natvrdo omezený SQL ENUM; podporované hodnoty spravuje Tax |
| `issuing_country_code` | Země, která registraci vydala nebo vede; nemusí být totožná se zemí cílového trhu |
| `registration_number` | Normalizovaný identifikátor registrace; formát a normalizaci validuje Tax podle schématu |
| `valid_from`, `valid_to` | Vlastní inkluzivní interval platnosti registrace, nezávislý na účinnosti profilu |
| `verification_status` | Stav ověření (např. pending, verified, rejected, suspended, not_required) |
| `verified_at`, `last_checked_at` | Čas posledního úspěšného a posledního provedeného ověření |
| `verification_source`, `verification_reference` | Nepovinná auditní stopa zdroje ověření; bez ukládání přístupových tajemství |

Registrace je samostatná entita, protože stejná registrace může být použita více verzemi a více tržními profily. Její identifikátor, vydávající země a schéma jsou stabilní; změna registračního čísla nebo právní identity znamená novou registraci, nikoliv přepsání historického záznamu. Stav ověření se může měnit a musí být auditován. Vypršení platnosti se vyhodnocuje z intervalu, ne pouze z ručně přepnutého statusu.

#### Vazba verze profilu na registrace

`tax_profile_version_registration` bude vazební tabulka N:M:

- `tax_profile_version_id` – FK na verzi profilu;
- `tax_registration_id` – FK na registraci;
- `usage_code` – účel použití registrace v dané verzi (např. seller_vat, oss_identification, intermediary, fiscal_representative); kódy validuje Tax;
- unikát `(tax_profile_version_id, tax_registration_id, usage_code)`.

Jedna verze může potřebovat více registrací, například vlastní domácí registraci a registraci pro zvláštní přeshraniční režim. Jedna registrace může být sdílena více verzemi. Samotná vazba ale nedokazuje, že registrace je právně použitelná pro každou transakci.

#### OSS a přeshraniční scénář

Příklad: profil cílového francouzského trhu může odkazovat na registraci OSS vydanou Německem. `issuing_country_code = DE` proto nesmí mít FK/validaci vyžadující shodu s `sales_market.country_code = FR`. Trh určuje cílovou obchodní konfiguraci; registrace zaznamenává skutečnou registraci prodávajícího. TaxContext následně vyhodnotí, zda daná registrace a režim odpovídají konkrétnímu typu zákazníka, plnění, místu plnění a rozhodnému datu.

Nezavádíme nyní samostatnou tabulku pokrytí zemí registrací. Její potřeba závisí na přesných scénářích F6-30e; samotná registrace nikdy nebude automatickým důkazem oprávnění použít sazbu v libovolné zemi.

#### Výběr verze a validace

1. Vstupem výpočtu je explicitní `tax_profile_id` a právně rozhodné datum určené orchestrace plnění; datum objednávky se za něj automaticky nepovažuje.
2. Tax vybere poslední publikovanou verzi téhož profilu s `effective_from <= taxable_date`. Není-li taková verze, výpočet se odmítne.
3. TaxContext určí konkrétní registraci z vazeb dané verze podle scénáře. Není-li žádná jednoznačná, platná a požadovaným způsobem ověřená registrace, výpočet se odmítne nebo předá k ručnímu posouzení.
4. Výběr registrace nesmí být odvozen z měny. Země vydání registrace se může lišit od země trhu.
5. Objednávkový snapshot později uloží použitou verzi, registraci, stav ověření v okamžiku výpočtu a relevantní identifikátory; změna konfigurace nesmí změnit historii.

#### Otevřené bezpečnostní a daňové body

- Přesná množina `scheme_code` a `usage_code`, pravidla pro B2B/B2C, domácí DPH, OSS Union/Non-Union, IOSS a případné zastoupení se stanoví ve F6-30e na základě podporovaných scénářů a odborného ověření.
- Normalizace a unikátnost registračního čísla se musí řídit typem registrace a vydávající zemí; globální unikát samotného čísla by byl chybný. Je nutné rozhodnout i o ochraně citlivých údajů, přístupu a logování.
- Publikace verze a změny vazeb na registrace musí probíhat transakčně. FK na historicky použité profily/verze/registrace budou `ON DELETE RESTRICT`.
- Daňová pravidla nebudou uložena jako nevalidovaný libovolný JSON. F6-30e určí explicitní normalizované entity a podporované kódy; nepodporovaný scénář se odmítne.

#### Vztah k existujícímu tax_rate

Současná tabulka `tax_rate` zůstává v tomto kroku beze změny. Její klíč `(tax_class_id, country_code, valid_from)` popisuje sazbu podle třídy a země, ale sám nerozlišuje režim, registraci ani verzi profilu. F6-30e rozhodne, zda bude sazba sdíleným sazebním údajem s explicitní vazbou/rozsahem, nebo zda bude navázána na verzi profilu. Do té doby se nesmí předpokládat, že stávající `findEffectiveRate()` pokrývá všechny budoucí tržní a přeshraniční scénáře.

F6-30b zůstává rozpracováno do uzavření přesných FK/indexů a migračního plánu. Princip neměnné historie a verzování byl uživatelem potvrzen; žádná migrace se nevytváří.
### F6-30b – schválené principy historie a zpřesněný relační návrh

Uživatel potvrdil, že historie daňové konfigurace musí být zachována dlouhodobě a úplně. Tento požadavek je závazný pro databázový model, aplikační služby i objednávkové snapshoty. Entity jsou stále návrhem bez fyzických migrací; princip uchování historie a neměnnosti publikovaných verzí je schválený.

#### Kardinality

| Vztah | Kardinalita | Pravidlo |
|---|---:|---|
| sales_market → sales_market_currency | 1:N | Každá vazba patří právě jednomu trhu a jedné globální měně. |
| currency → sales_market_currency | 1:N | Stejná měna může být povolena na více trzích. |
| sales_market → tax_profile | 1:N | Profil patří právě jednomu trhu; země trhu není globálně unikátní. |
| tax_profile → tax_profile_version | 1:N | Profil může mít drafty i více publikovaných verzí. |
| tax_profile_version ↔ tax_registration | N:M | Přes tax_profile_version_registration. |
| tax_registration → tax_registration_verification | 1:N | Každé ověření je samostatná neměnná událost. |
| tax_profile_version → objednávkový daňový snapshot | 1:N | Snapshot odkazuje na verzi a uchovává kopii rozhodných vstupů i výsledku. |

#### Klíče, FK a indexy – návrh pro MySQL 8.4

- sales_market: PK id; UNIQUE code; povinné country_code CHAR(2) bez globálního UNIQUE; FK výchozího jazyka na language(code) s ON DELETE RESTRICT.
- sales_market_currency: složený PK/UNIQUE (sales_market_id, currency_code); FK na sales_market(id) a currency(code), oba ON DELETE RESTRICT. is_default je 0/1. Generated column vrátí sales_market_id pouze pro výchozí řádek a UNIQUE index vynutí nejvýše jednu výchozí měnu na trh. Právě jednu výchozí měnu aktivního trhu ověří transakční aplikační služba. Ceny, košík i objednávka budou ověřovat povolenou kombinaci přes složený FK (sales_market_id, currency_code).
- tax_profile: PK id; FK sales_market_id s ON DELETE RESTRICT; UNIQUE (sales_market_id, code).
- tax_profile_version: PK id; FK tax_profile_id s ON DELETE RESTRICT; UNIQUE (tax_profile_id, version_no) a UNIQUE (tax_profile_id, effective_from) (drafty mohou mít NULL); index (tax_profile_id, status, effective_from). Publikovaná verze musí mít effective_from, published_at a auditního aktéra.
- tax_profile_version_registration: složený PK/UNIQUE (tax_profile_version_id, tax_registration_id, usage_code); FK na verzi a registraci, oba ON DELETE RESTRICT. Stejnou registraci lze ve verzi přiřadit více účelům, ale stejná trojice nesmí být duplicitní.
- tax_registration: PK id; UNIQUE (scheme_code, issuing_country_code, normalized_registration_number); CHECK valid_to IS NULL OR valid_to >= valid_from. Země vydání není odvozena od trhu. Oprava chybně zadané identity znamená nový záznam, nikoli přepsání historicky použitého čísla.
- tax_registration_verification: PK id; FK tax_registration_id s ON DELETE RESTRICT; append-only událost se stavem, okamžikem účinnosti, okamžikem záznamu, zdrojem a omezenou referencí na důkaz/ověření; index (tax_registration_id, effective_at, recorded_at).
- FK na auditní účty budou používat ON DELETE RESTRICT, aby smazání administrátora nezničilo původce publikace či ověření.

#### Časová účinnost a neměnnost

1. Draft verze není nikdy použitelná pro výpočet. Před publikací musí projít validací úplnosti a vazeb.
2. Publikovaná verze je append-only a neměnná včetně navázaných řádků tax_profile_version_registration. Nelze ji aktualizovat ani smazat; deaktivace profilu vznikne novou publikovanou verzí s is_enabled = 0.
3. effective_from je povinné při publikaci. Konec účinnosti verze je den před začátkem následující publikované verze téhož profilu; effective_to se neukládá. TaxContext explicitně vybere profil a jeho nejvyšší effective_from nepřevyšující rozhodné datum.
4. Publikace a přidání další verze probíhá transakčně se zámkem řádku tax_profile. Datum účinnosti nové verze nesmí zpětně přepsat již publikovanou časovou osu.
5. Historické publikované verze, registrace, ověřovací události a jejich vazby se nemažou kaskádou.

#### Registrace a historické ověření

tax_registration představuje identitu a její deklarovanou dobu platnosti. Aktuální ověřovací stav se nebude ukládat jako přepisovaný autoritativní sloupec. Každá změna ověření vytvoří nový řádek tax_registration_verification. TaxContext vybere konkrétní registraci i konkrétní ověřovací událost a ověří jejich platnost a požadovaný stav. Samotná vazba registrace na profil není důkazem právní použitelnosti.

#### Objednávková historie

Objednávkový snapshot ve F6-30f bude obsahovat identitu trhu, měnu, profil a konkrétní publikovanou verzi; TaxContext včetně místa plnění, typu transakce, zákaznického statusu a rozhodného daňového data; použité registrace a rozhodný stav ověření; daňové třídy/kategorie, režimy a sazby; každou daňovou složku a částky základu, daně a brutto v měně objednávky včetně pravidel zaokrouhlení.

Snapshot musí zůstat vysvětlitelný i při změně nebo deaktivaci profilu, registrace či ověřovacího stavu. Odkazy budou chráněny ON DELETE RESTRICT a kopie rozhodných hodnot zajistí nezávislost historického dokladu na aktuální konfiguraci. Přesná normalizace snapshotových tabulek je předmětem F6-30f.

#### Co zůstává otevřeno

- Vazba tax_rate na profil/verzi, jurisdikci, registraci a režim se rozhodne ve F6-30e; stávající tabulka se nyní nemění.
- Seznam podporovaných usage_code a validační pravidla registrací se uzavřou ve F6-30e.
- Přesné mechanismy databázové ochrany neměnnosti (triggery vs. jiná ověřitelná ochrana) se ověří proti konvencím projektu a MySQL 8.4 před migrací.
- F6-30f stanoví fyzické tabulky snapshotů a jejich účetní neměnnost.

Žádná z těchto entit zatím není fyzicky vytvořena. Historické migrace zůstávají nedotčené a před dokončením F6-30d nevznikne migrační SQL.


## F6-30b – technické uzavření relačních invariantů (návrh)

Tato část zpřesňuje cílové klíče a integritní pravidla. Stále jde o návrh; fyzické tabulky vzniknou až v dopředných migracích po uzavření F6-30d až F6-30f.

### Trh a povolené měny

- `sales_market`: `id BIGINT UNSIGNED` PK, stabilní `code` s UNIQUE, `name`, povinné `country_code CHAR(2)`, `default_locale VARCHAR(10) NULL` FK na `language(code)`, `is_active TINYINT(1)`; aktivní trh musí mít výchozí locale, neaktivní rozpracovaný trh může mít NULL, auditní časy. Na `country_code` není globální UNIQUE.
- `sales_market_currency`: složený PK `(sales_market_id, currency_code)`; `currency_code CHAR(3)` musí mít stejný typ, charset a collation jako `currency.code`. FK na trh i globální měnu mají `ON DELETE RESTRICT`.
- `is_default` je NOT NULL a CHECK omezený na 0/1. Uložený generated sloupec `default_market_id` vrací `sales_market_id` při `is_default = 1`, jinak NULL. UNIQUE index nad tímto sloupcem vynutí nejvýše jednu výchozí měnu na trh; více NULL hodnot je povoleno. Generated sloupec není cílem FK.
- Právě jednu výchozí měnu aktivního trhu nelze tímto unikátním klíčem vynutit: aktivace a změna měny proběhne v transakci, která zamkne řádek trhu, ověří alespoň jeden povolený záznam a právě jeden výchozí záznam a až poté aktivuje trh. Odebrání poslední povolené měny nebo výchozí měny aktivního trhu je zakázáno.

### Daňový profil a publikovaná verze

- `tax_profile`: PK `id`, FK `sales_market_id` na `sales_market(id)` s RESTRICT, stabilní `code`, `name`; UNIQUE `(sales_market_id, code)`.
- `tax_profile_version`: PK `id`, FK `tax_profile_id` s RESTRICT, `version_no`, `status` (draft/published), `is_enabled`, `effective_from DATE NULL`, `published_at DATETIME(6) NULL`, `published_by_admin_user_id BIGINT UNSIGNED NULL`, `created_at`. UNIQUE `(tax_profile_id, version_no)` a UNIQUE `(tax_profile_id, effective_from)`. Více draftů s NULL účinností je dovoleno; publikace vyžaduje účinnost a auditní údaje. CHECK omezení ověřují povolené hodnoty stavových příznaků a konzistenci draft/published sloupců.
- FK `published_by_admin_user_id` odkazuje na `admin_user(id)` s RESTRICT. Administrátorský účet se pro zachování auditní identity deaktivuje/anonymizuje, nikoli fyzicky smaže.
- Publikace zamkne rodičovský `tax_profile` řádek (`SELECT ... FOR UPDATE`), přidělí další `version_no`, ověří, že `effective_from` je pozdější než poslední publikovaná verze stejného profilu, a publikuje verzi v jedné transakci. UNIQUE klíče chrání souběžné zápisy. Časový konec předchozí verze se odvodí jako den před `effective_from` nové verze; žádný starý řádek se kvůli tomu neaktualizuje.
- Zpětná oprava již publikované konfigurace nepřepisuje minulost. Vznikne nová verze s novým pořadovým číslem a budoucím/aktuálně přípustným datem účinnosti. Oprava již vystaveného dokladu je samostatný opravný proces a nový doklad/snapshot, nikoli přepočet historické objednávky.

### Registrace a historie ověření

- `tax_registration` je samostatná identita registrace s `scheme_code`, `issuing_country_code`, normalizovaným identifikátorem, deklarovanou platností a auditními údaji. Země vydání nemusí být zemí trhu. Registrace se nemaže, pokud je použita verzí profilu nebo snapshotem.
- Identifikátor registrace nebude ukládán v otevřeném textu ani zapisován do běžných logů. Přesná šifrovací forma, klíčování, bezpečný vyhledávací otisk a unikátnost identifikátoru se uzavřou ve F6-30e; nelze zavést prostý UNIQUE nad citlivým textem bez návrhu ochrany a rotace klíčů.
- `tax_registration_verification`: append-only události s FK `tax_registration_id` RESTRICT, stavem ověření, `effective_at DATETIME(6)`, `recorded_at DATETIME(6)`, zdrojem a referencí ověření; index pro časovou posloupnost `(tax_registration_id, effective_at, recorded_at, id)`. Stav není přepisovaným sloupcem registrace. Rozhodná událost je explicitně vybrána v TaxContext a zkopírována do objednávkového snapshotu.
- `tax_profile_version_registration`: složený PK/UNIQUE `(tax_profile_version_id, tax_registration_id, usage_code)`; oba FK mají RESTRICT. `usage_code` je stabilní kód z uzavřeného seznamu ve F6-30e, nikoli libovolný text.
- Jedna verze profilu může používat více registrací a jedna registrace může být připojena k více verzím. Opakování stejné registrace pro stejný účel ve stejné verzi je zakázáno.

### Neměnnost a referenční integrita

- Publikovaná `tax_profile_version` se nesmí UPDATE ani DELETE. Draft lze upravovat; publikace je jednosměrný přechod.
- Vazební řádky `tax_profile_version_registration` i budoucí konfigurační podřízené řádky se po publikaci rodičovské verze nesmí INSERT/UPDATE/DELETE.
- Ochranu vynutí databázové BEFORE triggery se `SIGNAL SQLSTATE '45000'` pro pokus o změnu publikované verze, jejích vazeb nebo append-only ověřovací události; aplikační služby navíc vynucují stejné invarianty a poskytují srozumitelné chyby. Triggery nebudou nahrazovat transakční kontrolu účinnosti.
- Daňová historie, registrace, ověřovací události a objednávkové snapshoty nepoužívají kaskádové mazání. FK jsou RESTRICT; žádné periodické čištění nesmí tyto záznamy odstraňovat.
- Všechny složené FK na `sales_market_currency` používají přesné pořadí a typy sloupců `(sales_market_id, currency_code)`. Každá podřízená tabulka dostane vlastní index s těmito sloupci jako levým prefixem; unikátní klíč začínající například `product_variant_id` tento požadavek sám nesplňuje.
- MySQL neřeší odloženou kontrolu FK ani obecné překryvy časových intervalů mezi řádky. Publikace verzí a aktivace trhu proto musí zamykat rodičovský řádek a kontrolovat celý invariant v transakci.

### Přesah do cen a objednávek

- `variant_price`, `variant_price_history`, `option_value_price` a `shipping_method_price` budou odkazovat složeným FK na povolenou kombinaci trhu a měny. Jejich unikátní klíče budou zahrnovat příslušnou obchodní entitu, `sales_market_id` a měnu.
- `cart` a `shop_order` budou nést `sales_market_id` a měnu; složený FK zajistí, že měna je na daném trhu povolená.
- Objednávkový snapshot ve F6-30f uchová FK na použité historické záznamy i kopie rozhodných hodnot, aby zůstal vysvětlitelný po změně konfigurace. Samotné FK nestačí.
- `tax_rate` zůstává beze změny do F6-30e. Přesné daňové scénáře a výběr sazby nesmí být odvozeny pouze z trhu nebo měny.

### Ověřené limity MySQL 8.4 a zbývající hranice

MySQL 8.4 podporuje indexování STORED generated columns; UNIQUE index dovoluje více NULL hodnot. To umožňuje vynutit nejvýše jednu výchozí měnu na trh. Generated sloupec nebude použit jako FK. FK vyžadují odpovídající index na podřízené tabulce a přesnou shodu typů/kolací; odkazy na neunikátní klíče nejsou pro nový návrh přípustné. Překryvy intervalů a invariant právě jedné výchozí měny zůstávají transakčními kontrolami.

Otevřené pro navazující kroky: ochrana a unikátnost identifikátorů registrací (F6-30e), detailní TaxContext a tax_rate (F6-30e), migrační mapování legacy záznamů (F6-30d) a fyzické objednávkové snapshoty (F6-30f). Žádná z těchto návrhových tabulek zatím neexistuje.


## F6-30c – cenové klíče podle trhu a měny (návrh)

Tato část uzavírá identitu cenových záznamů. Nejde o implementované schéma; dopředné migrace a backfill patří do F6-30d.

### Cenové tabulky a klíče

| Tabulka | Nový sloupec | Cílový UNIQUE / PK | Povinná integrita |
|---|---|---|---|
| `variant_price` | `sales_market_id BIGINT UNSIGNED NOT NULL` | `(product_variant_id, sales_market_id, currency)` | FK `(sales_market_id, currency)` na `sales_market_currency` |
| `variant_price_history` | `sales_market_id BIGINT UNSIGNED NOT NULL` | `(product_variant_id, sales_market_id, currency, effective_at)` | Stejný složený FK; historie zůstává append-only |
| `option_value_price` | `sales_market_id BIGINT UNSIGNED NOT NULL` | `(product_option_value_id, sales_market_id, currency)` | Stejný složený FK |
| `shipping_method_price` | `sales_market_id BIGINT UNSIGNED NOT NULL` | `(shipping_method_id, sales_market_id, currency)` | Stejný složený FK; vlastnictví zůstává Shipping |

- Existující sloupec `currency` se v těchto tabulkách ponechá; není důvod jej přejmenovávat. FK může mapovat `(sales_market_id, currency)` na `sales_market_currency(sales_market_id, currency_code)`; typ, délka, charset a collation musí odpovídat.
- Původní unikátní klíče bez trhu se nahradí výše uvedenými klíči. Primární ID řádků zůstanou zachována.
- Každá cenová tabulka dostane samostatný index začínající `(sales_market_id, currency)`, protože unikátní klíč začínající ID varianty/hodnoty/dopravy tento levý prefix neposkytuje.
- FK na globální `currency` je po zavedení složeného FK logicky redundantní; v migraci se nejprve vytvoří a ověří nový FK a teprve poté se odstraní starý samostatný FK.
- `variant_price_history` zachová `effective_at`, `change_source`, `note`, původní částku i `tax_included`. Tržní identita se stane součástí každého historického bodu; žádné body se neslučují. UPDATE/DELETE historických bodů bude databázově odmítnut.
- `option_value_price.delta_minor` zůstává signed, takže záporná sleva je platná. `tax_included` zůstává vlastností konkrétní kombinace volby × trh × měna. Daňová třída hodnoty zákaznické volby je nezávislá na trhu a měně.
- `shipping_method_price` zachová `amount_minor`, `tax_included` a `free_from_minor`; žádná z těchto hodnot se nesdílí mezi trhy jen proto, že používají stejnou měnu.

### Košík a objednávka

- `cart` a `shop_order` dostanou `sales_market_id BIGINT UNSIGNED NOT NULL`; existující `currency` zůstane.
- Obě tabulky dostanou FK `(sales_market_id, currency)` na `sales_market_currency` s RESTRICT a index začínající stejnou dvojicí.
- Trh ani měna košíku se nesmí změnit pouhým přepsáním identifikátoru. Změna trhu/měny vyžaduje nové ověření povolené kombinace a úplné přecenění; žádný kurzový přepočet.
- Po umístění objednávky jsou trh a měna neměnnou součástí obchodní identity objednávky. Jejich změna není běžná editace; případná oprava probíhá samostatným účetním procesem.

### Cenové entity mimo Pricing

`shipping_method_price` vlastní Shipping, ale používá stejnou tržní/měnovou identitu. Aktuální schéma neobsahuje samostatnou tabulku cen platebních metod ani katalog kupónů/promocí. `shop_order_adjustment` je již objednávkový snapshot částky, nikoliv zdrojový ceník. Pokud budoucí samostatná cenová entita vznikne, musí být od počátku scoped trhem a měnou.

### Migrační hranice

F6-30d nejprve vytvoří trhy a povolené měny, poté přidá nullable tržní sloupce, přiřadí existující řádky pouze podle explicitně schváleného mapování, ověří úplnost a teprve následně převede sloupce na NOT NULL, nahradí unikátní klíče a doplní složené FK. Historické cenové částky, měny, časové body a ID záznamů se nemění. Pokud pro existující řádek není jednoznačně určeno cílové tržiště, migrace musí skončit chybou; země se nesmí odhadovat z měny.


### F6-30d – audit existujících demo dat pro výchozí trh

Kontrola seedů zjistila, že první dvě demo objednávky mají v JSON adresním snapshotu pouze jméno bez `country_code`; další dvě obsahují `country_code = 'CZ'`. Všechny čtyři pevně identifikované demo objednávky se mapují na CZ podle identity fixture, nikoli podle měny nebo neúplného snapshotu. Dosavadní ceny a jejich historie v CZK i EUR patří českému trhu. Další objednávky vyžadují explicitní mapování.


### F6-30d – schválené počáteční trhy a legacy mapování

Uživatel výslovně schválil založení obou trhů už v první market migraci:

- `CZ` / Česká republika: `CZK` výchozí měna, `EUR` další povolená měna.
- `DE` / Německo: `EUR` výchozí a zatím jediná povolená měna.
- Globální ISO katalog `currency` již obsahuje CZK i EUR; obě měny se znovu nezakládají.
- Všechny dosavadní katalogové ceny v `variant_price`, `variant_price_history`, `option_value_price` a `shipping_method_price`, včetně EUR částek, se při migraci přiřadí trhu CZ. Jde o dvě měnové nabídky českého trhu, nikoliv o ceny německého trhu. Pro DE se žádné ceny automaticky nekopírují.
- Současné čtyři pevně identifikované demo objednávky `2026-000001` až `2026-000004` se přiřadí trhu CZ. Dvě starší objednávky mají v JSON adresách pouze jméno bez `country_code`; proto se jejich trh nesmí odvozovat z neúplného snapshotu. Jejich mapování vychází z pevné identity demo fixture a současných českých demo adres, nikoli z měny objednávky. Další dvě objednávky obsahují `country_code = 'CZ'`.
- Legacy košíky vznikly před zavedením výběru trhu v jediné existující české storefront konfiguraci; přiřadí se CZ bez ohledu na CZK/EUR. Pokud před spuštěním migrace existuje další než očekávaný legacy dataset, musí být explicitně zmapován; migrace se nesmí pokusit odhadnout trh podle měny.
- Migrace ověří přítomnost přesně očekávaných čtyř demo objednávek s `is_demo = 1`. Jakákoli další objednávka musí mít samostatný explicitní záznam v migrační mapě nebo migrace skončí chybou. Objednávkový snapshot, částky a původní měna zůstávají beze změny.

### Pořadí F6-30d migrací

1. Založit `sales_market` a `sales_market_currency`, vložit CZ a DE a povolené měny; ověřit CZK/EUR v ISO katalogu.
2. Přidat nullable `sales_market_id` do čtyř cenových tabulek, `cart` a `shop_order`.
3. Přiřadit všechny existující cenové řádky k CZ; přiřadit legacy košíky k CZ; čtyři známé demo objednávky explicitně k CZ a případné další objednávky jen z mapovací tabulky.
4. Před NOT NULL zkontrolovat nulové, neznámé a nejednoznačné mapování; při jediném problému vydat `SIGNAL SQLSTATE '45000'`.
5. Přidat složené indexy a FK na `sales_market_currency`; teprve poté odstranit původní samostatné FK na `currency` a nahradit staré UNIQUE klíče tržními klíči z F6-30c.
6. Zachovat všechna primární ID, částky, měny, časy historie cen a objednávkové snapshoty. Historické migrace a již aplikovaná data se nepřepisují.

Přidání DE do tabulek trhů neznamená automatickou aktivaci německého prodeje. Aktivace trhu bude možná až po konfiguraci daňového profilu, registrace, cen a potřebných provozních údajů.


## F6-30d-01 – první fyzická migrace trhů

Migrace `2026-12-02-080000-sales-market-foundation.sql` vytváří `sales_market` a `sales_market_currency` a seeduje CZ (aktivní, CZK default, EUR povoleno) a DE (neaktivní, EUR default). CZ používá dostupný jazyk `cs`; DE má `default_locale = NULL`, protože jazyk `de` zatím není v katalogu aktivních jazyků. Databázový CHECK nedovolí aktivovat trh bez výchozího locale. Německý trh proto existuje jako připravená identita, nikoliv jako aktivní prodejní kanál.

Migrace obsahuje kontrolní proceduru, která ověří přesný počet počátečních trhů a měnových vazeb. Generated STORED sloupec s UNIQUE indexem vynucuje nejvýše jednu výchozí měnu na trh. Integrace ověřuje také FK a zákaz smazání trhu, který má měnové vazby. Backfill cen, košíků a objednávek je následující část F6-30d; tato migrace jejich tabulky zatím nemění.


## F6-30d-02 – tržní identita cen, košíků a objednávek

Dopředná strukturální migrace `2026-12-02-090000-add-sales-market-to-commerce-data.sql` přidává nullable `sales_market_id` do `variant_price`, `variant_price_history`, `option_value_price`, `shipping_method_price`, `cart` a `shop_order`. Každá z těchto tabulek má složený FK `(sales_market_id, currency)` na `sales_market_currency(sales_market_id, currency_code)`. Původní unikátní klíče a samostatné FK měny zůstávají zachovány po dobu přechodu aplikačních zápisů.

Navazující seedovací migrace `2026-12-02-090000-backfill-sales-market-commerce-data.sql` mapuje všechny dosavadní cenové záznamy, cenovou historii, ceny zákaznických voleb, dopravu a legacy košíky na CZ. Čtyři demo objednávky se mapují výhradně podle schválených čísel `2026-000001` až `2026-000004` a `is_demo = 1`. Jakákoli další objednávka bez explicitního trhu způsobí `SIGNAL SQLSTATE '45000'`; trh se neodhaduje z měny ani adresního snapshotu.

Nullable stav je přechodný, nikoli cílový invariant. Starší seedovací soubory i dosavadní aplikační zápisy zatím neodesílají `sales_market_id`, proto by okamžité `NOT NULL` rozbilo instalaci nebo existující editaci katalogu. Po implementaci Market contextu ve veřejných API a všech zápisových cestách bude následovat dopředná migrace, která ověří úplnost, vynutí `NOT NULL` a nahradí legacy unikátní klíče tržními klíči F6-30c. Do DE se žádné ceny nekopírují. Historické částky, měny, identifikátory, časové body a účetní snapshoty objednávek zůstávají beze změny.

