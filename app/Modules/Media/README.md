# Modul Media

Modul `Media` vlastní obecné mediální soubory nezávisle na jejich obchodním použití.

## Hranice modulu

- Veřejné kontrakty pro ostatní moduly patří do `Api/`.
- Aplikační případy užití, validace uploadu a interní DTO patří do `Application/`.
- Databázové adaptéry, obrazové zpracování a fyzické úložiště patří do `Infrastructure/`.
- `ActiveRow` ani fyzické cesty souborů neopouštějí infrastrukturní vrstvu.
- Ostatní moduly používají výhradně veřejné Media API; nesmějí přistupovat k interním repozitářům ani souborovému úložišti.

## Odpovědnost

Media spravuje identitu souboru, neměnný originál, ověřená metadata, znovu vytvořitelné deriváty, bezpečné fyzické uložení a knihovnu médií. Nezná produkty, varianty, objednávky ani editor obsahu.

Catalog spravuje produktové a variantní vazby na mediální položky včetně pořadí, hlavního obrázku a lokalizovaných ALT textů. Odstranění vazby nesmí automaticky odstranit soubor; Media odmítne smazání položky, dokud existuje aktivní reference. ALT texty jsou obsahová data vlastněná Catalog, nikoliv metadata obecného souboru v Media; administrační formulář přiřazení média pouze zprostředkuje jejich editaci v dynamických jazykových záložkách.

## Aktuální implementační základ

- Upload je vystaven přes `MediaAssetWriter`; čtení knihovny přes `MediaAssetReader`; obsah bezpečných náhledů přes `MediaAssetContentReader`.
- Originály se zachovávají beze změny. Deriváty `thumbnail`, `listing` a `detail` vznikají z originálu ve WebP.
- Soubory jsou uloženy pod neprůhlednými relativními klíči mimo `www/`.
- Zpracování kontroluje skutečný obrazový obsah, limit 20 MB a limit 40 megapixelů.
- Mazání databázového záznamu je chráněno cizími klíči před odstraněním používaného média.

## Publikování médií

- Každá položka je po nahrání soukromá; existující/backfillované položky zůstávají soukromé.
- Veřejná dostupnost vzniká pouze explicitním publikováním administrátorem s oprávněním Media MANAGE.
- Publikovaná položka má neprůhledný 256bitový hex identifikátor; ten sám o sobě není oprávněním. Veřejný reader vždy kontroluje také neprázdné published_at.
- Veřejný endpoint poskytuje pouze povolené deriváty thumbnail/listing/detail, nikdy originál. Odpověď nastavuje bezpečnostní hlavičky a nepoužívá veřejný filesystem path.
- Zrušení publikování vymaže published_at; soubor ani identifikátor se nemusí mazat.
- HugeRTE picker čte pouze explicitně publikované položky a vrací jejich veřejnou detail URL a ALT text.
- Veřejný Media reader neposkytuje jazykovou správu ALT textů; jazykové hodnoty patří produktové vazbě v Catalog.

## Bezpečnostní pravidla

- Upload je dostupný pouze přes autentizovanou administraci s kontrolou oprávnění na prezentační i aplikační vrstvě.
- Typ souboru se určuje dekódováním obsahu, nikoliv podle přípony nebo klientského MIME typu.
- Animované a nedekódovatelné soubory se odmítají.
- Všechny cesty úložiště jsou interní neprůhledné klíče; uživatelský vstup nikdy neurčuje cestu souboru.


## Plánované hromadné akce v administraci (F12-21)

Administrační knihovna doplní označení více mediálních položek, označení všech položek na aktuální stránce a hromadné odstranění po potvrzení. Tato funkce patří do administrační vrstvy; Media nadále vlastní autoritativní kontrolu referencí a bezpečné mazání.

Hromadná akce nesmí obcházet existující FK ani mazací blokace. Položku používanou produktem nebo jinou entitou nelze odstranit. Odebrání produktové vazby v Catalog, odstranění záznamu `media_asset` a fyzické odstranění originálu/derivátů jsou odlišné kroky a musí zůstat oddělené. Výběr všech položek se omezuje na aktuální stránku seznamu, nikoliv na skryté další stránky.
