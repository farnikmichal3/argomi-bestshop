# Modul Shipping

**Revize:** 1.0 · 6. 12. 2026

Modul `Shipping` vlastní způsoby dopravy a jejich obchodní parametry. Cenové
záznamy jsou vždy svázány s konkrétním prodejním trhem a jeho povolenou měnou.
Shipping neodvozuje trh z měny, locale ani země doručení a neprovádí kurzové
přepočty.

## Veřejné API

- `Api/ShippingFacade` je vstupní hranice pro ostatní moduly.
- `ShippingFacade::findMethodPrice()` vrací cenu aktivního způsobu dopravy
  pro explicitní `MarketContext`.
- `ShippingMethodPriceReader` je úzký read kontrakt.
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

## Persistence a hranice

- Persistence používá Nette Database Explorer; ActiveRow zůstává uvnitř
  infrastruktury.
- Čtení ověřuje aktivní měnu a její přesnost proti globálnímu katalogu,
  aktivní stav způsobu dopravy a přesnou kombinaci
  `shipping_method_id + sales_market_id + currency`.
- Částky se mapují na `Money` v minor units; peněžní hodnoty nepoužívají
  `float`.
- DI extension `ShippingExtension` se načítá konvencí Bootstrapu.
- Shipping smí používat veřejné API Market; interní implementace nesmí
  obcházet vlastní veřejné kontrakty. Závislosti vynucuje Deptrac.
- Databázový základ `shipping_method_price` již obsahuje povinnou tržní
  identitu, složený FK na povolenou měnu trhu a unikátní klíč metody × trh ×
  měna. F6-11a proto nepřidává migraci.

Načtení `freeFromAmount` pouze zpřístupňuje uloženou hranici. Samotné
vyhodnocení dopravy zdarma musí proběhnout v samostatné typované aplikační
operaci F6-11c nad explicitně předaným způsobilým součtem ve stejné měně.

## Stav F6-11

- **F6-11a – ROZDĚLÁNO, CI HOTOVO:** veřejné API, DTO, typované výjimky,
  Nette Explorer query service, DI extension a integrační testy. CI run
  `47640231245` na commitu `9d5802804d207b904b202c0699a31f9f7d2472f4`
  prošel: 140 PHPT testů, migrace aplikační i migrační DB, PHPStan,
  coding standards a Deptrac. Lokální `check.bat` čeká na ověření.
- **F6-11b – PLÁN:** transakční zápis cen a hranic dopravy zdarma, oprávnění
  aktéra a append-only historie změn.
- **F6-11c – PLÁN:** typované vyhodnocení hranice dopravy zdarma; bez
  odvozování způsobilého součtu, trhu nebo měny.
- **F6-11d – PLÁN:** integrační pokrytí chybějící ceny, izolace trhu/měny
  a hranic pod, přesně na a nad limitem.
