# Inventory

**Stav:** veřejné API dostupnosti, skladových rezervací, spotřeby a evidence skladových pohybů  
**Revize:** 2.2 · 9. 12. 2026

## Odpovědnost modulu

Inventory vlastní dostupnost zásob, skladové záznamy, rezervace, skladové pohyby a odpisy fyzického množství. Catalog vlastní produkty a varianty; Inventory na ně odkazuje přes `product_variant_id` a nepřebírá jejich katalogová data.

## Veřejné API

- `Api/InventoryFacade` je jediný vstupní bod pro ostatní moduly.
- `Api/ProductAvailabilityReader` je veřejný read kontrakt.
- `Api/InventoryAdminReader` je veřejný read kontrakt pro skladový přehled a historii pohybů; výsledky jsou typovaná DTO a UI nepracuje s databázovými řádky.
- `InventoryFacade::getStockOverview()` vrací přehled aktivních variant včetně SKU/názvu, sledování skladu, fyzického, rezervovaného a dostupného množství, backorderu a limitu nízkého skladu.
- `InventoryFacade::getMovementHistory()` vrací omezenou historii pohybů včetně důvodu, změny množství, poznámky a autora; starší neidentifikovatelné záznamy jsou zobrazeny jako `legacy`.
- `Api/StockReservationWriter` je veřejný write kontrakt pro vytvoření, uvolnění, expiraci a spotřebu rezervace.
- `Api/StockMovementWriter` je veřejný write kontrakt pro příjem, vratku a korekci fyzických zásob.
- `InventoryFacade::setLowStockThreshold()` nastavuje nezáporný limit nízkého skladu pro konkrétní variantu.
- `Api/Dto/StockMovementReason` rozlišuje důvody `receipt`, `return` a `adjustment`; prodejní `sale` je vyhrazen spotřebě rezervace.
- `Api/Dto/ProductAvailabilityDto`, `VariantAvailabilityDto` a `StockReservationDto` jsou neměnné výsledky veřejného API.
- `VariantAvailabilityStatus` rozlišuje `in_stock`, `out_of_stock`, `backorder`, `untracked` a `missing_stock_record`.
- `InventoryFacade::getProductAvailability()` vrací dostupnost všech aktivních variant produktu.
- `InventoryFacade` zpřístupňuje vytvoření rezervace, její uvolnění, dávkové vypršení a `consumeReservationForOrderItem()`.
- `InventoryFacade::receiveStock()` a `returnStock()` přijímají pouze kladné množství; `adjustStock()` přijímá kladnou i zápornou nenulovou korekci.
- `InventoryFacade::setLowStockThreshold()` nastavuje `low_stock_threshold` v přesné `Quantity`; limit `0.000` upozornění na nízký stav vypíná.
- `InventoryFacade::receiveStock()`, `returnStock()` a `adjustStock()` vyžadují ID aktivního administrátora; manuální pohyb se ukládá s `actor_type = admin` a `admin_user_id`.
- Každý pohyb vyžaduje platné ID sledované varianty a může nést poznámku do 255 znaků.
- Neplatné ID a neplatné doménové vstupy jsou odmítnuty typovanými chybami.

Veřejné API neodhaluje repozitáře ani databázové řádky. Další moduly nesmějí používat `Application` nebo `Infrastructure` přímo. Objednávkový workflow zatím není implementován; F9 později zavolá veřejné Inventory API při umístění objednávky.

## Dostupnost a backorder

`Application/ProductAvailabilityService` skládá přehled dostupnosti přes interní `ProductAvailabilityRepository`. Persistence používá Nette Database Explorer a mapuje výsledek na veřejná DTO.

Pro sledované zásoby se fyzicky dostupné množství počítá přesným `Quantity` jako `max(quantity_on_hand - quantity_reserved, 0)`. Kladné dostupné množství znamená `in_stock`; nulové množství znamená `out_of_stock`, pokud není povolen `allow_backorder`, jinak `backorder`. Backorder je pouze zákaznické povolení nákupu a nikdy nezvyšuje fyzicky dostupné množství ani nevytváří fyzickou rezervaci nad dostupný sklad. Nesledované varianty a varianty bez skladového záznamu zůstávají samostatné stavy.

## Rezervace a spotřeba

Rezervace má vlastní ULID identitu, vazbu na variantu, přesné množství `Quantity`, stav, čas vytvoření, expiraci a čas dokončení. Tabulka `stock_reservation` je autoritativní evidence jednotlivých rezervací; `stock_item.quantity_reserved` zůstává agregovaným množstvím, které se mění transakčně spolu se stavem rezervace.

Vytvoření rezervace ověřuje fyzicky dostupné množství a zamyká skladový záznam tak, aby souběžné požadavky nemohly rezervovat stejnou zásobu. Uvolnění a expirace jsou idempotentní. Expirace je explicitní omezená dávková operace; automatické plánování/cron není součástí implementace. Backorder nevede k fyzickému přečerpání skladu.

F6-18 přidává stav `consumed` a vazbu rezervace na konkrétní `shop_order_item`. `InventoryFacade::consumeReservationForOrderItem()` ověřuje, že jde o položku umístěné živé objednávky, že varianta a přesné množství odpovídají rezervaci a že rezervace dosud nebyla spotřebována. V jediné transakci sníží `quantity_on_hand` i `quantity_reserved`, uzavře rezervaci a vloží prodejní pohyb `stock_movement.reason = sale` s referencí na položku objednávky. Opakované zpracování stejné položky vrací `false`; demo a neuzavřené objednávky jsou odmítnuty. Prošlá rezervace se při pokusu o spotřebu uvolní jako `expired`, bez odpisu fyzického množství.

Migrace `2026-12-07-060000-stock-reservations.sql` přidává autoritativní tabulku rezervací. Migrace `2026-12-07-070000-stock-order-consumption.sql` doplňuje stav spotřeby, vazbu na objednávkovou položku a ochranu před skladovým pohybem demo objednávky. F6-19 doplňuje transakční evidenci příjmů, vratek a korekcí. Změna `stock_item.quantity_on_hand` a vložení `stock_movement` probíhají atomicky přes interní repository s uzamčením skladového řádku. Příjem a vratka zvyšují fyzický stav; korekce může stav zvýšit i snížit, ale nikdy pod nulu ani pod `quantity_reserved`. Všechny hodnoty používají přesný `Quantity`, bez `float`. Obecné API nemůže zapisovat `sale`; prodejní odpis zůstává výhradně ve F6-18.

## Upozornění na nízký a nulový sklad

Každý sledovaný skladový záznam může mít vlastní `stock_item.low_stock_threshold`. Jde o limit dostupného množství konkrétní varianty, nikoliv globální nastavení produktu. Nulový limit (`0.000`) událost `StockLow` vypíná; záporné limity nejsou povoleny. Dostupnost se počítá po odečtení rezervací.

Doménové události `StockLow` a `OutOfStock` se vyhodnocují při skladových pohybech, vytvoření rezervace a změně limitu. Emitují se při odpovídajícím přechodu stavu, ne při každém opakovaném čtení. `OutOfStock` se neemitují pro variantu s povoleným backorderem, protože zákaznická dostupnost zůstává `backorder`. Události jsou synchronní doménové události dispatchované přes `EventDispatcher`; dokud neexistují konzumenti ani externí notifikace, nepřemosťují se do Transactional Outboxu.

Migrace `2026-12-08-090000-stock-low-threshold.sql` přidává sloupec a validaci limitu bez nové tabulky nebo FK. `StockLevelEventsIntegration.phpt` pokrývá přechody `StockLow`/`OutOfStock`, změnu limitu, rezervaci i backorder.

## Evidence pohybů a neměnnost historie

`stock_movement` je append-only historie. Migrace `2026-12-07-080000-stock-movement-append-only.sql` přidává databázové BEFORE UPDATE a BEFORE DELETE triggery. Migrace `2026-12-08-100000-stock-movement-actor-audit.sql` přidává `actor_type` a `admin_user_id` s FK na `admin_user`. Manuální `receipt`, `return` a `adjustment` vyžadují aktivního administrátora a jeho identita se ukládá k pohybu. Starší pohyby mají `actor_type = legacy`, protože autora nelze zpětně doložit. `sale` zůstává výhradně výsledkem spotřeby rezervace a databáze ověřuje vazbu na skutečnou položku umístěné objednávky. Rezervace a její uvolnění mění `quantity_reserved`, nikoli fyzické množství, proto samy nevytvářejí skladový pohyb.

## Překlady administračního rozhraní

Samostatná stránka `/admin/inventory` je součástí administračního rozhraní, proto její systémové texty vlastní `TranslationDomain::Admin` a ukládají se do `admin_message_translation`. Platí to pro navigaci i všechny klíče `inventory.*`, včetně popisků formulářů a historie pohybů. Texty se zobrazují podle administračního locale z `AdminAccessTrait`; jazyk obsahu ani zákaznický locale se tím nemění. Historický seed F6-22 původně vložil `inventory.*` do katalogové tabulky; dopředná migrace `2026-12-09-080000-move-inventory-admin-translations.sql` přesouvá všechny hodnoty i metadata do správné vlastnické tabulky a odstraňuje původní katalogové řádky.

## DI a závislosti

`InventoryExtension` se registruje automaticky přes `ModuleRegistry`. Fasáda a služby se vyhledávají konvencí suffixů `Facade` a `Service`. Interní persistence implementuje vlastní aplikační kontrakt; modul nepoužívá cizí interní třídy.

## Ověření

- `ProductAvailabilityIntegration.phpt` ověřuje demo data, přesné množství, stavy skladem/vyprodáno/backorder a validaci ID.
- `InventoryFacade.phpt` ověřuje delegaci přes veřejné kontrakty a DI.
- `StockReservationIntegration.phpt` ověřuje vytvoření, uvolnění, idempotenci, expiraci, ochranu před fyzickým přečerpáním, validaci ID varianty/množství/expirace/ULID/limitu dávky a přesnost množství na tři desetinná místa.
- `StockReservationConsumptionIntegration.phpt` ověřuje spotřebu pro umístěnou živou objednávku, přesné odečtení fyzického a rezervovaného množství, prodejní pohyb a idempotenci. Demo a neumístěná objednávka jsou odmítnuty bez změny fyzického či rezervovaného skladu; rezervace zůstává aktivní.
- `StockMovementIntegration.phpt` ověřuje příjem, vratku, kladnou/zápornou korekci, ochranu rezervovaného množství a atomický zápis pohybu.
- `StockReservationConcurrencyIntegration.phpt` ověřuje souběh dvou nezávislých databázových spojení při rezervaci posledního kusu, zamykání řádku, odmítnutí druhé rezervace a bezpečný cleanup.

F6-17 až F6-24 jsou dokončeny. F6-24 ověřil české a anglické texty administračních modulů Tax, Pricing a Inventory a opravil vlastnictví překladů samostatné stránky Inventory: všechny klíče `inventory.*` jsou načítány z `TranslationDomain::Admin` a ukládány v `admin_message_translation`. Dopředná migrace `2026-12-09-080000-move-inventory-admin-translations.sql` přesunula existující hodnoty i metadata z chybně použité katalogové tabulky; původní seed zůstal neměnný. Lokálně byly úspěšně provedeny aplikační i testovací migrace, `translations:check` a `check.bat` (`All active checks passed`); uživatel potvrdil funkční stránku v administraci. F6-22 přidává `InventoryAdminReader`/`DatabaseInventoryAdminRepository`, veřejné metody fasády pro skladový přehled a historii a administrační stránku `/admin/inventory`. `inventory_viewer` má pouze čtecí oprávnění; `inventory_manager` může přijímat zboží, evidovat vratky a provádět korekce; `admin` má plný přístup. Všechny zápisy procházejí `InventoryFacade` a ověřují oprávnění i ID přihlášeného administrátora. Admin UI používá databázové CS/EN překlady. Test `InventoryAdminReaderIntegration.phpt` ověřuje read API; CI run `48245860769` prošel s 158 PHPT testy (1 záměrný skip) a uživatel potvrdil lokální `check.bat` i funkční zobrazení a překlady. F6-23 doplnil regresní kontroly vstupní validace a ochrany spotřeby rezervace; CI run `48252106790` i lokální `check.bat` (`All active checks passed`) prošly. Počet PHPT souborů zůstává 158, protože byly rozšířeny existující testy. F6-19 přidává migraci append-only triggerů; F6-20 přidává souběhový integrační test `StockReservationConcurrencyIntegration.phpt`, který přes dvě nezávislá spojení ověřuje, že pouze jedna transakce získá poslední fyzický kus a druhá po commitu první skončí `InsufficientStockException`. Produkční rezervační logika již používá `SELECT ... FOR UPDATE`, takže nebyla měněna. F6-21 přidává per-variant `low_stock_threshold` a přechodové doménové události `StockLow`/`OutOfStock`; backorder nevytváří falešné `OutOfStock`. Aktuální inventář činí 114 SQL migračních souborů (48 structures, 7 basic-data, 59 dummy-data), 80 aplikačních tabulek a 130 fyzických FK; testovací sada má 158 PHPT testů. CI run `48002786401` pro F6-21 a CI run `48245860769` pro F6-22 prošly. Uživatel potvrdil aplikační i testovací migrace a kompletní lokální `check.bat` s výsledkem `All active checks passed`. Integrace objednávkového workflow zůstává odložena do F9.
