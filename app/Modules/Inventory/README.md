# Inventory

**Stav:** veřejné read API a klasifikace dostupnosti variant; rezervace a skladové operace jsou navazující práce  
**Revize:** 1.2 · 7. 12. 2026

## Odpovědnost modulu

Inventory vlastní dostupnost zásob, skladové záznamy, rezervace, skladové pohyby a budoucí odpisy. Catalog vlastní produkty a varianty; Inventory na ně odkazuje přes `product_variant_id` a nepřebírá jejich katalogová data.

## Veřejné API

- `Api/InventoryFacade` je jediný vstupní bod pro ostatní moduly.
- `Api/ProductAvailabilityReader` je veřejný read kontrakt.
- `Api/Dto/ProductAvailabilityDto` a `VariantAvailabilityDto` jsou neměnné výsledky dostupnosti.
- `VariantAvailabilityStatus` rozlišuje `in_stock`, `out_of_stock`, `backorder`, `untracked` a `missing_stock_record`.
- `InventoryFacade::getProductAvailability()` vrací dostupnost všech aktivních variant produktu.
- Neplatné ID produktu vyvolá `InvalidArgumentException`.

Veřejné API neodhaluje repozitáře ani databázové řádky. Další moduly nesmějí používat `Application` nebo `Infrastructure` přímo.

## Aktuální implementace

`Application/ProductAvailabilityService` skládá přehled dostupnosti přes interní `ProductAvailabilityRepository`. `Infrastructure/Persistence/DatabaseProductAvailabilityRepository` používá Nette Database Explorer a mapuje výsledek na veřejná DTO.

Pro sledované zásoby se fyzicky dostupné množství počítá přesným `Quantity` jako `max(quantity_on_hand - quantity_reserved, 0)`. Kladné dostupné množství znamená `in_stock`; nulové množství znamená `out_of_stock`, pokud není povolen `allow_backorder`, jinak `backorder`. Backorder je pouze zákaznické povolení nákupu a nikdy nezvyšuje fyzicky dostupné množství. Nesledované varianty a varianty bez skladového záznamu zůstávají samostatné stavy a nesmějí být vydávány za nulu skladem.

## Databázové vlastnictví

Základní tabulky `stock_item` a `stock_movement` existují od počáteční migrace `2026-11-04-200000-init.sql`. `stock_item` má unikátní skladový záznam na variantu, přesné `DECIMAL(12,3)` množství a databázové kontroly rezervovaného množství a skladové integrity.

Zatím neexistuje tabulka rezervací ani samostatný lifecycle rezervace. F6-16 klasifikuje dostupnost variant, ale rezervace samotné začínají až ve F6-17 a pokračují kroky F6-18 až F6-23. Existující `quantity_reserved` je pouze agregované množství na `stock_item`; samo o sobě neumožňuje dohledat konkrétní rezervaci, její stav ani expiraci. `stock_movement` již zná důvody `reservation` a `release`, ale není náhradou za autoritativní záznam životního cyklu rezervace. F6-17 proto nejprve navrhne samostatnou rezervaci a transakční invarianty. Tento základ nepřidává migraci ani nemění schéma.

## DI a závislosti

`InventoryExtension` se registruje automaticky přes `ModuleRegistry`. Fasáda a služby se vyhledávají konvencí suffixů `Facade` a `Service`. Interní persistence implementuje vlastní aplikační kontrakt; modul nepoužívá cizí interní třídy.

## Ověření

- `ProductAvailabilityIntegration.phpt` ověřuje reálná demo data, přesné množství, stavy skladem/vyprodáno/backorder a validaci ID.
- `InventoryFacade.phpt` ověřuje delegaci přes veřejný kontrakt.
- `InventoryExtension.phpt` ověřuje skutečnou registraci fasády a kontraktu v Nette DI.
