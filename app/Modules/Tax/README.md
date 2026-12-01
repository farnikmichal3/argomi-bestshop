# Modul Tax

Modul `Tax` vlastní daňové třídy, sazby a výpočty daní. Veškerá daňová pravidla
a jejich časová platnost patří výhradně do tohoto modulu; ostatní moduly nesmějí
číst daňové tabulky přímo.

## Veřejné API

- `Api/TaxClassOptionReader` je úzký read kontrakt zavedený ve F5-16 pro
  administrační výběry daňové třídy produktu.
- `Api/Dto/TaxClassOption` obsahuje pouze ID, stabilní kód a název.
- `Api/TaxRateReader` poskytuje sazbu platnou pro daňovou třídu, zemi a
  kalendářní den.
- `Api/Dto/TaxRate` je neměnný veřejný snapshot sazby. Procento reprezentuje
  sdílený hodnotový objekt `Percentage` v bazických bodech; interval platnosti
  má inkluzivní hranice a `validTo = null` znamená neomezený konec.
- `Api/TaxFacade` je stabilní vstupní fasáda pro sdílené daňové operace.
  Poskytuje `findTaxClassOptions()` a `findEffectiveRate()`.
- Katalogový editor může nadále používat pouze `TaxClassOptionReader`, protože
  potřebuje výhradně nabídku daňových tříd.

## Vrstvy a DI

- `Api/` obsahuje veřejné kontrakty, fasádu a DTO.
- `Infrastructure/Persistence/TaxClassOptionQueryService` čte daňové třídy
  přes Nette Database Explorer a mapuje databázové řádky na veřejná DTO.
- `Infrastructure/Persistence/TaxRateQueryService` vyhledává sazbu podle
  `tax_class_id`, ISO kódu země a dne. Vrací nejvýše jednu sazbu; překrývající
  se platné intervaly považuje za porušení datového invariantu a vyvolá chybu.
  `ActiveRow` neopouští persistence vrstvu.
- `Infrastructure/DI/TaxExtension` je DI composition root modulu a registruje
  se automaticky přes `ModuleRegistry` a konvenci `<Module>Extension`.
- Fasáda a query služby se registrují automatickým vyhledáváním tříd se suffixy
  `Facade` a `Service`; extension je neregistruje podruhé.

## Datový model a pravidla

- Autoritativní tabulky jsou `tax_class` a `tax_rate`; F6-02 využívá jejich
  existující strukturu a nepřidává duplicitní tabulky ani migraci.
- `rate_bp` se mapuje na `Percentage::fromBasisPoints()`; nepoužívá se
  `float` ani lokalizovaný desetinný zápis.
- Sazba platí od `valid_from` včetně do `valid_to` včetně. Hodnota `NULL`
  znamená otevřený konec intervalu.
- Vyhledávání používá kalendářní den předaný volajícím. Modul si sám nečte
  systémové hodiny a neurčuje zemi podle zákazníka; obě rozhodnutí náleží
  volajícímu kontextu.
- Databázový unikátní klíč brání duplicitnímu začátku intervalu pro stejnou
  třídu a zemi. Protože MySQL nemá přímé omezení zákazu překryvu intervalů,
  query služba odmítá více současně platných řádků; zápisové operace musí
  překryvy chránit transakčně.

## Rozsah F6

- F6-01 připravil veřejnou fasádu a modulovou DI hranici.
- F6-02 je dokončeno: typovaný read kontrakt a vyhledání platné sazby podle
  země a kalendářního dne. Využívá existující tabulky bez nové migrace.
- F6-03 implementuje výpočet DPH z částky s DPH i bez DPH; F6-04 řeší
  peněžní zaokrouhlování a F6-05 doplňuje samostatné hraniční testy sazeb.

## Ověření F6-02

- GitHub Actions run: [46508262831](https://github.com/farnikmichal3/argomi-bestshop/actions/runs/46508262831), commit `529a2568c8be68b2b99ae88f27596af5e8272d99` – úspěšný.
- Lokální ověření uživatelem: `check.bat` – `All active checks passed.`
- Nette Database `Selection::fetchAll()` může vrátit řádky v poli klíčovaném primárním klíčem. Query service proto nepředpokládá index `0`, ale vezme první hodnotu pomocí `array_values()`; primární klíč čte z `ActiveRow` přes `getPrimary()`.
- Integrační test ověřuje existující sazby, intervaly platnosti a nenalezenou sazbu; unit test ověřuje veřejné DTO.
