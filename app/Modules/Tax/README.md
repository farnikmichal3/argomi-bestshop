# Modul Tax

Modul `Tax` vlastní daňové třídy, sazby a výpočty daní. Veškerá daňová pravidla
a jejich časová platnost patří výhradně do tohoto modulu; ostatní moduly nesmějí
číst daňové tabulky přímo.

## Veřejné API

- `Api/TaxClassOptionReader` je úzký read kontrakt zavedený ve F5-16 pro
  administrační výběry daňové třídy produktu.
- `Api/Dto/TaxClassOption` obsahuje pouze ID, stabilní kód a název.
- `Api/TaxFacade` je stabilní vstupní fasáda pro sdílené daňové operace.
  Aktuálně poskytuje `findTaxClassOptions()`, delegované do úzkého readeru.
  V navazujících krocích F6 se rozšíří o operace daňových pravidel a výpočtů;
  nebudou se kvůli tomu obcházet hranice modulu.
- Katalogový editor může nadále používat pouze `TaxClassOptionReader`, protože
  potřebuje výhradně nabídku daňových tříd.

## Vrstvy a DI

- `Api/` obsahuje veřejné kontrakty, fasádu a DTO.
- `Infrastructure/Persistence/TaxClassOptionQueryService` čte přes Nette
  Database Explorer a mapuje databázové řádky na veřejná DTO. `ActiveRow`
  neopouští persistence vrstvu.
- `Infrastructure/DI/TaxExtension` je DI composition root modulu a registruje
  se automaticky přes `ModuleRegistry` a konvenci `<Module>Extension`.
- `TaxFacade` a `TaxClassOptionQueryService` se registrují automatickým
  vyhledáváním tříd se suffixy `Facade` a `Service`; extension je
  neregistruje podruhé.

## Rozsah F6

F6-01 připravuje veřejnou fasádu a modulovou DI hranici. Daňové třídy a sazby
podle země a data platnosti patří do F6-02; samotný výpočet DPH, zaokrouhlování
a hraniční testy do F6-03 až F6-05. F6-01 nepřidává migraci ani nemění databázové
schéma.
