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
- Současný inventář zůstává 60 tabulek a 84 fyzických FK. Tento ADR nevytváří ani nepředstírá žádnou novou tabulku.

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
