# Modul Pricing

**Revize:** 1.4 · 1. 12. 2026

Modul `Pricing` vlastní cenotvorbu. Odpovídá za peněžní ceny variant,
cenové příplatky zákaznických voleb, sestavení výsledné ceny, cenová pravidla
a historii změn cen. Ostatní moduly nesmějí počítat ani ukládat cenové částky
mimo veřejné kontrakty Pricing.

## Veřejné API

- `Api/PricingFacade` je stabilní vstupní hranice modulu pro ostatní části
  aplikace. Konkrétní operace se doplňují postupně podle kroků F6.
- V F6-06 je fasáda záměrně bez obchodních metod. První cenový kontrakt a
  práce s cenou varianty v hodnotovém objektu `Money` patří do F6-07.
- Ostatní moduly nesmějí záviset na interních třídách `Pricing`.

## Vlastnictví a hranice

- `Pricing` vlastní variantní ceny, příplatky voleb zákazníka, výpočty
  výsledných cen a historii cen.
- `Catalog` vlastní definici produktu, variant a zákaznických voleb;
  nesmí počítat ani ukládat peněžní částky.
- `Tax` vlastní daňové sazby a výpočty DPH. Pricing s ním spolupracuje přes
  veřejné API, nikoliv přímým čtením jeho tabulek.
- `Cart` bude později používat Pricing a Tax pro ocenění položek a součtů.
- Částky reprezentují minor units společně s měnou. Automatický kurzový
  přepočet mezi měnami se neprovádí.

## Vrstvy a DI

- `Api/` obsahuje veřejnou fasádu a pozdější veřejné kontrakty/DTO.
- `Infrastructure/DI/PricingExtension` je DI composition root modulu.
  Bootstrap jej objeví přes `ModuleRegistry` a konvenci
  `<Module>Extension`.
- Fasáda a budoucí služby se registrují automatickým vyhledáváním tříd se
  suffixy `Facade` a `Service`.
- F6-06 nepřidává databázovou migraci ani vlastní persistence implementaci.

## Datový model a navazující práce

Databáze již obsahuje tabulky `variant_price`, `variant_price_history`
a `option_value_price`. Jejich aplikační využití, mapování na `Money`,
výpočty příplatků a pravidla historie se implementují v navazujících krocích
F6. Historické migrace se kvůli zahájení modulu nemění.

## Stav F6

- **F6-06 – HOTOVO:** veřejná fasáda, DI extension a testy skutečné registrace
  modulu přes Bootstrap. CI run `46598615578` i lokální `check.bat` jsou potvrzeny
  jako úspěšné.
- **F6-07 – ROZDĚLÁNO:** veřejný `VariantPriceReader`, DTO `VariantPrice`,
  `VariantPriceQueryService` a `PricingFacade::findVariantPrice()`. Cena se mapuje
  z `amount_minor` na `Money` s předanou `Currency`; zachovává se `tax_included`.
  Chybějící cena vrací `null`, automatický kurzový přepočet neexistuje. Integrační
  test ověřuje přesné uložení i načtení, daňový příznak a chybějící cenu. CI a
  lokální `check.bat` čekají.

## Historie revizí

- **1.4 · 1. 12. 2026:** doplněn veřejný read kontrakt a přesné mapování ceny varianty na `Money`.
- **1.3 · 1. 12. 2026:** odstraněna duplicitní položka F6-07 ve stavu etapy.
- **1.2 · 1. 12. 2026:** F6-06 uzavřeno po CI i lokálním ověření; zahájeno F6-07.
- **1.1 · 1. 12. 2026:** doplněn úspěšný CI run `46598615578` pro F6-06.
- **1.0 · 1. 12. 2026:** založen modul Pricing, veřejná fasáda, DI hranice
  a základní dokumentace v rámci F6-06.
