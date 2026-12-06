# Modul Shipping

**Revize:** 1.9 · 6. 12. 2026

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
- `ShippingFacade::evaluateFreeShippingThreshold()` vyhodnocuje hranici
  nad explicitně předaným způsobilým součtem `Money`; součet objednávky
  samo Shipping nesestavuje.
- `ShippingMethodReader`, `ShippingMethodPriceReader` a
  `ShippingMethodPriceWriter` jsou veřejné úzké kontrakty pro seznam aktivních
  metod a čtení/zápis jejich cen. `ShippingFacade::findActiveMethods($locale)` vrací
  pouze aktivní způsoby dopravy s názvem v požadovaném locale, bez
  zpřístupnění persistence. Chybějící překlad bezpečně zobrazí kód metody.
- DTO `ShippingMethodPrice` obsahuje ID a kód způsobu dopravy, ID trhu,
  částku `Money`, příznak `taxIncluded` a volitelnou hranici dopravy zdarma
  jako `Money` ve stejné měně.
- `FreeShippingThresholdAssessment` vrací způsobilý součet, volitelnou
  hranici, ID metody/trhu a stav `FreeShippingThresholdStatus`: `NOT_CONFIGURED`,
  `NOT_REACHED` nebo `REACHED`.
- `ShippingMethodUnavailableException` odmítá neexistující nebo neaktivní
  způsob dopravy. `ShippingPriceUnavailableException` jednoznačně označuje
  chybějící cenu pro konkrétní metodu, trh a měnu.

Chybějící přesná cena není nula ani úspěšný výsledek `null`. Neexistuje
fallback na jiný trh/měnu ani automatický FX přepočet. Vyhodnocení hranice
považuje přesnou rovnost za dosažení limitu; záporný součet a nesoulad měny
odmítá. Nesoulad měny se kontroluje i tehdy, když hranice není nastavena.
Chybějící přesná cena se nepovažuje za nulovou cenu ani za dopravu zdarma. Prezentační vrstva má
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

Vyhodnocení hranice zajišťuje `ShippingFreeShippingThresholdService` nad
explicitním `MarketContext` a `Money $eligibleSubtotal`. Služba načte přesnou
cenu přes veřejný reader, ověří měnu i v případě nenastavené hranice a vrátí
jeden ze tří stavů. Neodvozuje způsobilý součet z položek, daní, dopravy ani
objednávky a neprovádí měnový přepočet. Chybějící cena a neaktivní metoda
propagují své typované výjimky.

## Stav F6-11

- **F6-11a – HOTOVO:** veřejné read API, DTO, typované výjimky, Nette Explorer
  query service, DI extension a integrační testy. CI run
  `47640231245` (140 PHPT testů, obě DB migrace, PHPStan, coding standards
  a Deptrac) a uživatelské lokální `check.bat` potvrzeny.
- **F6-11b – HOTOVO:** veřejný write kontrakt, transakční command service,
  role `shipping_manager`, append-only historie a integrační testy. CI run
  `47645707615` (141 PHPT, obě DB migrace, PHPStan, coding standards a
  Deptrac) i lokální `check.bat` potvrzeny.
- **F6-11c – HOTOVO:** typované vyhodnocení hranice
  dopravy zdarma. CI run `47647497123` na commitu
  `aacb5b9c4b76b79b2583cf66770f8327bded2bbb` prošel (142 PHPT, obě DB
  migrace, PHPStan, coding standards a Deptrac). Bez nové migrace.
- **F6-11d – HOTOVO:** integrační hardening ověřuje stejnou metodu
  v CZ/EUR a DE/EUR s rozdílnými hranicemi. Test prokazuje, že identická
  měna nesloučí konfiguraci různých trhů. CI run `47648168462` i lokální
  `check.bat` byly potvrzeny uživatelem.

Administrační obrazovka cen dopravy se realizuje ve F6-12b. Presenter používá
veřejné `ShippingFacade` a `MarketFacade`; nesmí přistupovat přímo k tabulkám
Shipping. Pro UI existuje samostatné oprávnění `ShippingPermission` nad rolemi
`admin` a `shipping_manager`; `pricing_manager` přístup nezískává.


## Návaznost F6-12b

Administrační správa cen dopravy patří do F6-12b. UI musí používat pouze veřejnou `ShippingFacade` a `MarketFacade`, zobrazovat přesnou kombinaci aktivní metody × trhu × povolené měny a umožnit editaci ceny, příznaku zahrnutí daně a volitelné hranice dopravy zdarma. Zápis předává ID přihlášeného administrátora do `saveMethodPrice()`; doménová vrstva znovu ověřuje aktivní účet, roli `admin`/`shipping_manager`, aktuální `MarketContext` a zapisuje změnu s append-only auditní historií atomicky. Oprávnění `pricing_manager` se automaticky nepovažuje za oprávnění Shipping a naopak. Žádný fallback ani FX. F6-12b nesmí duplikovat auditní historii ani přistupovat přímo k tabulkám Shipping.


## F6-12b – administrační ceník (HOTOVO)

- Veřejný `ShippingMethodReader` a `ShippingFacade::findActiveMethods($locale)` poskytují pouze aktivní metody; persistence zůstává v `ShippingMethodQueryService`. DTO `ShippingMethod` nese ID, technický kód a lokalizovaný název. Query service načítá překlad pro požadované locale přes Nette Database Explorer a při chybějícím překladu bezpečně použije technický kód.
- Admin presenter předává jazyk administrace jako locale code; názvy metod se proto zobrazují česky/anglicky podle aktuálního admin locale.
- `ShippingPermission` odděluje zobrazení a správu Shipping od oprávnění Pricing. Přístup mají `admin` a `shipping_manager`; `pricing_manager` nemá automatický přístup.
- Admin stránka `Admin:Shipping:Prices` na `/admin/shipping/prices` umožňuje vybrat aktivní metodu a přesnou aktivní kombinaci trhu/měny, zobrazit chybějící cenu a uložit cenu, `taxIncluded`, volitelnou hranici dopravy zdarma a auditní poznámku.
- Zápis jde přes `ShippingFacade::saveMethodPrice()`; doménová služba znovu ověřuje uživatele, roli a aktuální tržní kontext a zapisuje aktuální hodnotu s append-only historií atomicky.
- Bilingvní texty UI dodává migrace `2026-12-06-160000-seed-shipping-admin-translations.sql`; demo metody a ceny doplňuje `2026-12-06-170000-seed-demo-shipping-methods.sql`.
- Demo data obsahují šest aktivních metod: původní tři a `express_courier`, `postal_delivery`, `freight_delivery`. Každá má CS/EN název a ceny CZK/EUR na aktivním trhu CZ, celkem dvanáct cenových záznamů. Neaktivní DE trh nedostává žádné kopie cen.
- Demo seed je idempotentní, doplňuje pouze chybějící překlady/ceny a nepřepisuje ruční úpravy. Žádný FX přepočet se neprovádí.
- CI run `47657481315` na commitu `49020a58ad2b373bf5dd746f1872a840305d3714` úspěšně ověřil migrace aplikační i migrační DB (106 migračních souborů), 144 PHPT testů, PHPStan, coding standards a Deptrac. Uživatel potvrdil lokální `check.bat` (`All active checks passed`) i browserové ověření šesti metod, CS/EN názvů, CZK/EUR cen a ukládání ceny/hranice dopravy zdarma.
