# Modul Shipping

**Revize:** 1.1 · 6. 12. 2026

Modul `Shipping` vlastní způsoby dopravy a jejich obchodní parametry. Cenové
záznamy jsou vždy svázány s konkrétním prodejním trhem a jeho povolenou měnou.
Shipping neodvozuje trh z měny, locale ani země doručení a neprovádí kurzové
přepočty.

## Veřejné API

- `Api/ShippingFacade` je vstupní hranice pro ostatní moduly.
- `ShippingFacade::findMethodPrice()` vrací cenu aktivního způsobu dopravy
  pro explicitní `MarketContext`.
- `ShippingFacade::saveMethodPrice()` zapisuje cenu a případnou hranici
  dopravy zdarma pro explicitní `MarketContext`.
- `ShippingMethodPriceReader` a `ShippingMethodPriceWriter` jsou veřejné
  úzké kontrakty pro čtení a zápis.
- DTO `ShippingMethodPrice` obsahuje ID a kód způsobu dopravy, ID trhu,
  částku `Money`, příznak `taxIncluded` a volitelnou hranici dopravy zdarma
  jako `Money` ve stejné měně.
- `ShippingMethodUnavailableException` odmítá neexistující nebo neaktivní
  způsob dopravy. `ShippingPriceUnavailableException` jednoznačně označuje
  chybějící cenu pro konkrétní metodu, trh a měnu.

Chybějící přesná cena není nula ani úspěšný výsledek `null`. Neexistuje
fallback na jiný trh/měnu ani automatický FX přepočet. Prezentační vrstva má
pro zákaznické sdělení použít stabilní klíč
`shipping.price_unavailable`, nikoliv zobrazovat interní ID.

## Zápis a audit

- `ShippingMethodPriceCommandService` ukládá aktuální cenu a její historii
  v jedné transakci.
- Zápis vyžaduje aktivní administrátorský účet a roli `admin` nebo
  `shipping_manager`; role `shipping_manager` je samostatně seedována.
- Identický opakovaný zápis nevytváří duplicitní historický záznam.
- Skutečná změna ceny, příznaku zdanění nebo hranice dopravy zdarma vytvoří
  nový auditní bod s autorem, zdrojem `manual`, UTC časem a volitelnou
  poznámkou (max. 500 znaků).
- Tabulka `shipping_method_price_history` je databázově append-only:
  UPDATE a DELETE odmítají ochranné triggery.
- Historie má složenou FK na povolenou kombinaci
  `sales_market_currency`; nemůže tak evidovat nepovolenou měnu trhu.

Částky se předávají v minor units jako celá čísla. Peněžní hodnoty nepoužívají
`float`. Před zápisem se znovu ověří aktuálnost předaného `MarketContext`,
aktivita způsobu dopravy a oprávnění aktéra.

## Persistence a hranice

- Persistence používá Nette Database Explorer; ActiveRow zůstává uvnitř
  infrastruktury.
- Čtení i zápis pracují s přesnou kombinací
  `shipping_method_id + sales_market_id + currency`.
- DI extension `ShippingExtension` se načítá konvencí Bootstrapu; resolver
  oprávnění je explicitně registrován v `config/services.neon`.
- Shipping smí používat veřejné API Market; interní implementace nesmí
  obcházet vlastní veřejné kontrakty. Závislosti vynucuje Deptrac.
- Databázový základ `shipping_method_price` již obsahuje povinnou tržní
  identitu, složený FK na povolenou měnu trhu a unikátní klíč metody × trh ×
  měna. F6-11a proto nepřidalo migraci.
- F6-11b přidává dopřednou migraci
  `2026-12-06-140000-shipping-price-write-audit.sql` pro historii a její
  triggery a seed `2026-12-06-150000-shipping-admin-role.sql` pro roli
  `shipping_manager`.

Načtení `freeFromAmount` pouze zpřístupňuje uloženou hranici. Samotné
vyhodnocení dopravy zdarma musí proběhnout v samostatné typované aplikační
operaci F6-11c nad explicitně předaným způsobilým součtem ve stejné měně.

## Stav F6-11

- **F6-11a – HOTOVO:** veřejné read API, DTO, typované výjimky, Nette Explorer
  query service, DI extension a integrační testy. CI run
  `47640231245` (140 PHPT testů, obě DB migrace, PHPStan, coding standards
  a Deptrac) a uživatelské lokální `check.bat` potvrzeny.
- **F6-11b – ROZDĚLÁNO, CI HOTOVO:** veřejný write kontrakt, transakční
  command service, role `shipping_manager`, append-only historie a
  integrační testy. CI run `47645707615` na commitu
  `b69f3c0b03317c44487a5ed8b71a71be3850b015` prošel: 141 PHPT testů,
  migrace aplikační i migrační DB, PHPStan, coding standards a Deptrac.
  Lokální `check.bat` čeká na ověření.
- **F6-11c – PLÁN:** typované vyhodnocení hranice dopravy zdarma; bez
  odvozování způsobilého součtu, trhu nebo měny.
- **F6-11d – PLÁN:** integrační pokrytí chybějící ceny, izolace trhu/měny
  a hranic pod, přesně na a nad limitem.

Administrační obrazovka cen dopravy není součástí F6-11b; naváže v F6-12b
po dokončení Shipping.
