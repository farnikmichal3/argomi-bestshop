# Inventory

**Stav:** veřejné API dostupnosti variant a samostatný životní cyklus skladových rezervací  
**Revize:** 1.3 · 7. 12. 2026

## Odpovědnost modulu

Inventory vlastní dostupnost zásob, skladové záznamy, rezervace, skladové pohyby a budoucí odpisy. Catalog vlastní produkty a varianty; Inventory na ně odkazuje přes `product_variant_id` a nepřebírá jejich katalogová data.

## Veřejné API

- `Api/InventoryFacade` je jediný vstupní bod pro ostatní moduly.
- `Api/ProductAvailabilityReader` je veřejný read kontrakt.
- `Api/StockReservationWriter` je veřejný write kontrakt pro vytvoření a dokončení rezervace.
- `Api/Dto/ProductAvailabilityDto`, `VariantAvailabilityDto` a `StockReservationDto` jsou neměnné výsledky veřejného API.
- `VariantAvailabilityStatus` rozlišuje `in_stock`, `out_of_stock`, `backorder`, `untracked` a `missing_stock_record`.
- `InventoryFacade::getProductAvailability()` vrací dostupnost všech aktivních variant produktu.
- `InventoryFacade` zpřístupňuje vytvoření rezervace, její uvolnění a dávkové vypršení.
- Neplatné ID produktu a neplatné doménové vstupy jsou odmítnuty typovanými chybami.

Veřejné API neodhaluje repozitáře ani databázové řádky. Další moduly nesmějí používat `Application` nebo `Infrastructure` přímo.

## Dostupnost a backorder

`Application/ProductAvailabilityService` skládá přehled dostupnosti přes interní `ProductAvailabilityRepository`. Persistence používá Nette Database Explorer a mapuje výsledek na veřejná DTO.

Pro sledované zásoby se fyzicky dostupné množství počítá přesným `Quantity` jako `max(quantity_on_hand - quantity_reserved, 0)`. Kladné dostupné množství znamená `in_stock`; nulové množství znamená `out_of_stock`, pokud není povolen `allow_backorder`, jinak `backorder`. Backorder je pouze zákaznické povolení nákupu a nikdy nezvyšuje fyzicky dostupné množství ani nevytváří fyzickou rezervaci nad dostupný sklad. Nesledované varianty a varianty bez skladového záznamu zůstávají samostatné stavy.

## Rezervace

Rezervace má vlastní ULID identitu, vazbu na variantu, přesné množství `Quantity`, stav, čas vytvoření, expiraci a čas dokončení. Tabulka `stock_reservation` je autoritativní evidence jednotlivých rezervací; `stock_item.quantity_reserved` zůstává agregovaným množstvím, které se mění transakčně spolu se stavem rezervace.

Vytvoření rezervace ověřuje fyzicky dostupné množství a zamyká skladový záznam tak, aby souběžné požadavky nemohly rezervovat stejnou zásobu. Uvolnění a expirace jsou idempotentní: dokončenou rezervaci nelze uvolnit podruhé ani opakovaně odečíst z agregovaného množství. Expirace je explicitní omezená dávková operace; automatické plánování/cron není součástí implementace. Backorder nevede k fyzickému přečerpání skladu.

Migrace `2026-12-07-060000-stock-reservations.sql` přidává tabulku rezervací, její integritní omezení a vazby. Zápis `stock_movement` pro každou změnu je záměrně odložen do F6-19. Odpis fyzických zásob při objednávce navazuje ve F6-18.

## DI a závislosti

`InventoryExtension` se registruje automaticky přes `ModuleRegistry`. Fasáda a služby se vyhledávají konvencí suffixů `Facade` a `Service`. Interní persistence implementuje vlastní aplikační kontrakt; modul nepoužívá cizí interní třídy.

## Ověření

- `ProductAvailabilityIntegration.phpt` ověřuje demo data, přesné množství, stavy skladem/vyprodáno/backorder a validaci ID.
- `InventoryFacade.phpt` ověřuje delegaci přes veřejné kontrakty a DI.
- `StockReservationIntegration.phpt` ověřuje vytvoření, uvolnění, idempotenci, expiraci, množství a ochranu před fyzickým přečerpáním.
- CI ověřilo 149 PHPT testů, PHPStan, coding standards a Deptrac; uživatel potvrdil lokální migrace obou databází a `check.bat`: `All active checks passed`.
