# Inventory

**Stav:** veřejné API dostupnosti, skladových rezervací, spotřeby a evidence skladových pohybů  
**Revize:** 1.7 · 8. 12. 2026

## Odpovědnost modulu

Inventory vlastní dostupnost zásob, skladové záznamy, rezervace, skladové pohyby a odpisy fyzického množství. Catalog vlastní produkty a varianty; Inventory na ně odkazuje přes `product_variant_id` a nepřebírá jejich katalogová data.

## Veřejné API

- `Api/InventoryFacade` je jediný vstupní bod pro ostatní moduly.
- `Api/ProductAvailabilityReader` je veřejný read kontrakt.
- `Api/StockReservationWriter` je veřejný write kontrakt pro vytvoření, uvolnění, expiraci a spotřebu rezervace.
- `Api/StockMovementWriter` je veřejný write kontrakt pro příjem, vratku a korekci fyzických zásob.
- `Api/Dto/StockMovementReason` rozlišuje důvody `receipt`, `return` a `adjustment`; prodejní `sale` je vyhrazen spotřebě rezervace.
- `Api/Dto/ProductAvailabilityDto`, `VariantAvailabilityDto` a `StockReservationDto` jsou neměnné výsledky veřejného API.
- `VariantAvailabilityStatus` rozlišuje `in_stock`, `out_of_stock`, `backorder`, `untracked` a `missing_stock_record`.
- `InventoryFacade::getProductAvailability()` vrací dostupnost všech aktivních variant produktu.
- `InventoryFacade` zpřístupňuje vytvoření rezervace, její uvolnění, dávkové vypršení a `consumeReservationForOrderItem()`.
- `InventoryFacade::receiveStock()` a `returnStock()` přijímají pouze kladné množství; `adjustStock()` přijímá kladnou i zápornou nenulovou korekci.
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

## Evidence pohybů a neměnnost historie

`stock_movement` je append-only historie. Migrace `2026-12-07-080000-stock-movement-append-only.sql` přidává databázové BEFORE UPDATE a BEFORE DELETE triggery. Aplikační vrstva zapisuje `receipt`, `return` a `adjustment`; prodejní `sale` zapisuje pouze spotřeba rezervace. Rezervace a její uvolnění mění `quantity_reserved`, nikoli fyzické množství, proto samy nevytvářejí skladový pohyb.

## DI a závislosti

`InventoryExtension` se registruje automaticky přes `ModuleRegistry`. Fasáda a služby se vyhledávají konvencí suffixů `Facade` a `Service`. Interní persistence implementuje vlastní aplikační kontrakt; modul nepoužívá cizí interní třídy.

## Ověření

- `ProductAvailabilityIntegration.phpt` ověřuje demo data, přesné množství, stavy skladem/vyprodáno/backorder a validaci ID.
- `InventoryFacade.phpt` ověřuje delegaci přes veřejné kontrakty a DI.
- `StockReservationIntegration.phpt` ověřuje vytvoření, uvolnění, idempotenci, expiraci, množství a ochranu před fyzickým přečerpáním.
- `StockReservationConsumptionIntegration.phpt` ověřuje spotřebu pro umístěnou živou objednávku, přesné odečtení fyzického a rezervovaného množství, prodejní pohyb a idempotenci.
- `StockMovementIntegration.phpt` ověřuje příjem, vratku, kladnou/zápornou korekci, ochranu rezervovaného množství a atomický zápis pohybu.\n- `StockReservationConcurrencyIntegration.phpt` ověřuje souběh dvou nezávislých databázových spojení při rezervaci posledního kusu, zamykání řádku, odmítnutí druhé rezervace a bezpečný cleanup.

F6-17 až F6-20 jsou dokončeny. F6-19 přidává migraci append-only triggerů; F6-20 přidává souběhový integrační test `StockReservationConcurrencyIntegration.phpt`, který přes dvě nezávislá spojení ověřuje, že pouze jedna transakce získá poslední fyzický kus a druhá po commitu první skončí `InsufficientStockException`. Produkční rezervační logika již používá `SELECT ... FOR UPDATE`, takže nebyla měněna. aktuální inventář činí 109 SQL migračních souborů (46 structures, 6 basic-data, 57 dummy-data) a testovací sada má 152 PHPT testů. CI je čisté a uživatel potvrdil aplikační i testovací migrace a kompletní lokální `check.bat` s výsledkem `All active checks passed`. Integrace objednávkového workflow zůstává odložena do F9.
