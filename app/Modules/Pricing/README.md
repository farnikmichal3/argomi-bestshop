# Modul Pricing

**Revize:** 3.19 · 9. 12. 2026

Modul `Pricing` vlastní cenotvorbu. Odpovídá za peněžní ceny variant,
cenové příplatky zákaznických voleb, sestavení výsledné ceny, cenová pravidla
a historii změn cen. Ostatní moduly nesmějí počítat ani ukládat cenové částky

## Aktuální implementační stav (F6-25 · 9. 12. 2026)

`PricingFacade` poskytuje čtení ceny varianty, cenového rozdílu zákaznické volby a výpočet nominální jednotkové ceny nakonfigurovaného produktu. Každé čtení vyžaduje explicitní `MarketContext`; měna se nikdy neodvozuje z jazyka ani země a chybějící cena neznamená nulu. Chybějící kombinace položky × trh × měna vyvolá `PriceUnavailableException`; kurzový přepočet ani fallback na jiný trh neexistuje.

- **Zápis a audit:** `PriceWriter` a `PriceCommandService` transakčně aktualizují aktuální cenu a vloží odpovídající historický bod. Zápis ověřuje aktuální Market kontext, aktivní účet a oprávnění administrátora. Administrační cesta ukládá zdroj `manual`, autora, volitelnou poznámku, `tax_included` a čas účinnosti. Pokud se částka i `tax_included` nezmění, nový historický bod nevznikne.
- **Historie:** `variant_price_history` i `option_value_price_history` jsou append-only; databázové triggery blokují UPDATE/DELETE. Enum `PriceChangeSource` definuje kódy `initial`, `manual`, `promotion`, `import` a `system`; současný administrační writer používá `manual`, automatické zdroje budou napojeny až s příslušnými workflow.
- **Tržní identita:** ceny variant a zákaznických voleb jsou jednoznačné pro položku, `sales_market_id` a měnu. Povolené kombinace hlídá složený FK na `sales_market_currency`; ceny se mezi trhy nesdílejí ani nepřepočítávají kurzem. DE zůstává neaktivní a bez zděděného ceníku.
- **Administrace:** ceník je součástí editoru produktu v `UI/Admin/Products/Prices`. `pricing_viewer` smí číst, `pricing_manager` spravovat a `admin` má obě oprávnění. UI nabízí pouze aktivní trhy a jejich povolené aktivní měny, zobrazuje chybějící ceny explicitně a ukládá odeslané řádky atomicky. Doprava zůstává ve vlastnictví Shipping.
- **Přesnost:** částky se ukládají v celočíselných minor units a parsují přesným desetinným řetězcem podle přesnosti měny; nepoužívá se `float`. Výsledná cena konfigurace je nominální součet a sama o sobě není konečným daňovým výsledkem, zejména pokud mají složky rozdílné `taxIncluded`.

## F6-27 – referenční cena při oznámení slevy (ROZDĚLÁNO)

Prvotní právní audit pro český a německý trh ověřil tyto rozdíly:

- **EU:** čl. 6a směrnice 98/6/ES požaduje při oznámení snížení ceny zboží uvést předchozí cenu – nejnižší cenu uplatněnou prodávajícím během období nejméně 30 dnů před snížením. Pokyny Komise 2021/C 526/02 vykládají rozsah oznámení slev, veřejné kampaně, individuální nabídky, nové výrobky a postupné slevy.
- **ČR:** § 12a zákona č. 634/1992 Sb. stanoví 30denní minimum; je-li výrobek nabízen a prodáván kratší dobu, bere se období od zahájení nabídky/prodeje. Pro nepřerušené postupné zvyšování slevy se používá cena z 30 dnů před první slevou. Výjimka platí pro rychle se kazící výrobky a výrobky s krátkou dobou spotřeby.
- **DE:** § 11 PAngV vyžaduje nejnižší celkovou cenu uplatněnou vůči spotřebitelům během posledních 30 dnů. Pro nepřerušené postupné slevy lze zachovat cenu před první fází. Výjimky zahrnují individuální slevy a vymezené rychle se kazící zboží; § 11 neobsahuje českou výslovnou výjimku pro nově uvedené zboží.
- Pravidlo se vztahuje na veřejná oznámení slev zboží (např. „akce“, „výprodej“, Black Friday nebo veřejně dostupné kódy), nikoliv automaticky na běžné kolísání cen, skutečně individuální slevy, dlouhodobé věrnostní výhody nebo vázané nabídky. Služby a digitální obsah nejsou v rozsahu čl. 6a; nadále se na ně mohou vztahovat obecná pravidla proti klamavým obchodním praktikám.

Oficiální podklady: [směrnice 98/6/ES, čl. 6a](https://eur-lex.europa.eu/legal-content/EN/TXT/HTML/?uri=CELEX:01998L0006-20220528), [pokyny Komise 2021/C 526/02](https://eur-lex.europa.eu/legal-content/EN/TXT/?uri=oj:JOC_2021_526_R), [český § 12a a výklad MPO](https://mpo.gov.cz/cz/ochrana-spotrebitele/prehledne-o-ochrane-spotrebitele/oznacovani-vyrobku-slevami--273320), [německý § 11 PAngV](https://www.gesetze-im-internet.de/pangv_2022/__11.html).

**Návrhové otázky před implementací:**
- Historický výpočet musí zahrnout cenu, která byla účinná na začátku 30denního okna, i když její auditní řádek vznikl dříve; nestačí `MIN()` pouze nad změnami z okna.
- Referenční cenou je spotřebitelská celková cena. Je nutné určit, jak bezpečně rekonstruovat historickou cenu včetně daně, pokud je uložený cenový záznam `tax_included = false` a daňový profil/sazba se v čase změnily.
- Pravidla se mohou lišit podle prodejního kanálu, pokud obchodník používá rozdílné ceny; současná cenová identita je trh × měna a nemá samostatnou identitu kanálu.
- Je nutné rozhodnout, zda se referenční cena v první verzi vyhodnocuje pro každou variantu samostatně, pro základní produkt, nebo také pro nakonfigurované kombinace zákaznických voleb.
- Aktuální `PriceWriter` zapisuje ruční změny se zdrojem `manual`; samostatný promo/discount workflow ani tabulka kampaní zatím neexistují. Samotné zobrazení referenční ceny proto musí být navázáno na jasně definovaný mechanismus oznámení slevy.

F6-27 je rozděleno do tří navazujících částí:

1. **F6-27a – právní a doménový kontrakt:** ověřit aktuální pravidla EU/ČR/DE, výjimky a přesnou identitu referenční ceny; bez právně neověřených předpokladů.
2. **F6-27b – historický výpočet:** určit a implementovat nejnižší celkovou spotřebitelskou cenu v referenčním období včetně ceny účinné na jeho začátku a správného historického daňového zacházení.
3. **F6-27c – oznámení slevy:** napojit výsledek na skutečný mechanismus veřejných slev/kampaní a jeho zobrazení, aniž by se individuální nabídky zaměňovaly za veřejné slevy.

Uživatel odsouhlasil toto rozdělení. F6-27a je nutnou podmínkou před změnou `ZAMER.md`, databázového schématu nebo aplikačního kódu. Zatím se nemění kód ani schéma. Tento dokument není právním stanoviskem.
Testovací sada obsahuje 10 PHPT souborů v `tests/Modules/Pricing/`, včetně tržní izolace CZK/EUR, chybějících cen, výpočtu konfigurace, oprávnění a transakčního zápisu historie.

**F6-26 je HOTOVO:** změna ceny zapisuje `variant_price_history` včetně zdroje `manual`, autora a poznámky; identický zápis historii neduplikuje. **F6-27 zůstává PLÁN:** nejnižší cena za předchozích 30 dní při zobrazení slevy. Před implementací je nutné uzavřít právní výklad a určit přesný rozsah výpočtu i zobrazení; tato funkce zatím není implementována.

mimo veřejné kontrakty Pricing.

## Veřejné API

- `Api/PricingFacade` je stabilní vstupní hranice modulu pro ostatní části
  aplikace. Cenové read operace přijímají výhradně `MarketContext` z veřejného API Market.
- F6-06 založilo veřejnou fasádu bez obchodních metod; F6-07 doplnilo první
  cenový read kontrakt a typované mapování variantní ceny na `Money`.
- F6-09 doplňuje `ConfiguredUnitPriceCalculator` a `PricingFacade::calculateConfiguredUnitPrice()` pro sestavení nominální jednotkové částky ze základní ceny a zvolených příplatků/slev.
- F6-12a zavádí veřejný zapisovací kontrakt `PriceWriter` a transakční `PriceCommandService`. Zápis obou typů cen ověřuje přes veřejný `MarketContextReader` aktivní trh a povolenou měnu, ověřuje aktivního administrátora uvnitř transakce a atomicky zapisuje aktuální cenu i auditní historii. Identický zápis bez změny hodnoty historii neduplikuje. F6-12b dokončilo samostatnou administrační správu cen dopravy ve vlastnictví modulu Shipping; Pricing nevlastní ani přímo nezapisuje `shipping_method_price`.
- Migrace `2026-12-05-110000-pricing-write-audit.sql` doplňuje autora variantní historie, zakládá `option_value_price_history` a vynucuje append-only historii obou typů cen. Starší variantní záznamy zůstávají zachovány s neznámým autorem (`NULL`); žádný autor se zpětně nevymýšlí.
- F6-10a zavádí `PriceUnavailableException` a `PriceSubjectType`. Veřejná fasáda i kalkulátor při chybějící ceně vyvolají typovanou chybu s identitou cenové položky a přesným `MarketContext`; prezentační vrstvy dostanou stabilní překladový klíč `pricing.price_unavailable`.
- Ostatní moduly nesmějí záviset na interních třídách `Pricing`.
- `PricingApi` a `PricingInternal` smějí záviset na `MarketApi`, nikoliv na interní implementaci Market; hranici vynucuje Deptrac.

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
- F6-06 nepřidalo databázovou migraci; F6-07 využívá existující tabulku
  `variant_price` bez změny schématu. Persistence používá Nette Explorer.

## Datový model a navazující práce

Databáze obsahuje tabulky `variant_price`, `variant_price_history`,
`option_value_price` a `option_value_price_history`. Variantní ceny i zákaznické příplatky již mají veřejné read API, typované DTO a Nette Explorer persistence. Zákaznický příplatek je samostatný cenový rozdíl v přesné kombinaci trhu a měny; daňová třída a `tax_included` jsou vstupy pro pozdější daňové vyhodnocení, nikoliv hotový daňový výsledek.

## Stav F6

- **F6-06 – HOTOVO:** veřejná fasáda, DI extension a testy skutečné registrace
  modulu přes Bootstrap. CI run `46598615578` i lokální `check.bat` jsou potvrzeny
  jako úspěšné.
- **F6-07 – HOTOVO:** veřejný `VariantPriceReader`, DTO `VariantPrice`,
  `VariantPriceQueryService` a `PricingFacade::findVariantPrice()`. Původní F6-07 implementace typovala částku jako `Money`, ověřovala přesnost měny a zachovávala `tax_included`; CI run `46604543327` i lokální `check.bat` byly potvrzeny. V rámci F6-30d-03b byl read kontrakt rozšířen o `MarketContext`; aktuální tržní filtrování se ověřuje samostatně níže.
- **F6-08 – HOTOVO:** g1–g4 propojují veřejné Catalog klasifikační údaje s typovaným Tax posouzením v Bootstrapu. Pouze skutečně vybrané hodnoty se kontrolují; neplatná, duplicitní nebo cizímu produktu náležející ID se odmítnou. Tax brána proběhne před Pricing kalkulací; `UNCLASSIFIED` a `COMPOSITE_COMPONENT` bezpečně zastaví automatický tok. CI run `47632072685` (138 PHPT), lokální `check.bat` a browserové ověření jsou potvrzeny. Nejde o finální výpočet DPH ani právní kvalifikaci; legislativní watch F6-30e-05b pokračuje samostatně.
- **F6-12a – HOTOVO:** administrační ceník variant a zákaznických cenových rozdílů, role `pricing_viewer` / `pricing_manager`, přesný výběr aktivního trhu a měny, transakční zápis a append-only audit. Lokální migrace, `check.bat` i prohlížeč potvrzeny; CI `47626481121` ověřilo 137 PHPT testů. **F6-12b – HOTOVO:** správa cen metod dopravy a hranice dopravy zdarma je dokončena v modulu Shipping přes jeho veřejné API, s odděleným oprávněním `shipping_manager`, transakčním zápisem a append-only auditem. CI `47657481315`, lokální `check.bat` i prohlížečové ověření jsou potvrzeny.
- **F6-10 – HOTOVO:** typovaná výjimka, administrační upozornění a idempotentní CS/EN systémový překlad `pricing.price_unavailable` jsou dokončeny. Migrace `2026-12-06-130000-seed-pricing-missing-price-translations.sql` prošla CI i lokálně. Zákaznické vykreslení zprávy zůstává součástí budoucí Front UI.


- **F6-13 – HOTOVO:** integrační test `DemoMarketCurrencyPricingIntegration.phpt` ověřuje demo ceny všech 15 variant a dvou zákaznických voleb na českém trhu v CZK i EUR. Kontroluje přesné minor units, nominální součty 51 900 CZK a 2 180 EUR a typované odmítnutí chybějících cen na DE/EUR pro všechny položky. Test nepoužívá `float`; žádná cena se nepřepočítává kurzem a stejný kód měny na jiném trhu nezpřístupňuje český ceník. CI run `47659744599` ověřil 145 PHPT testů, 106 migračních souborů na aplikační i migrační DB, PHPStan, coding standards a Deptrac. Uživatel potvrdil lokální `check.bat`: `All active checks passed`. Bez nové migrace a změny schématu.

## Chybějící cena v požadovaném trhu a měně (F6-10)

Veřejná hranice `PricingFacade` nikdy nevrací chybějící cenu jako nulu ani jako úspěšný výsledek `null`. Pokud přesná kombinace cenové položky, `sales_market_id` a měny nemá cenový záznam, vyvolá `PriceUnavailableException`. Výjimka nese `PriceSubjectType` (`VARIANT` nebo `CUSTOMER_OPTION_VALUE`), ID položky a původní `MarketContext`; obsahuje stabilní překladový klíč `pricing.price_unavailable`. Veřejný text pro zákazníka nesmí zobrazovat interní ID. Administrace může z typovaných údajů sestavit konkrétní upozornění pro opravu ceníku.

Read kontrakty i persistence vrstva jsou ne-nullable: chybějící přesný cenový řádek vyvolá stejnou typovanou chybu už na hranici readeru. Pricing tím nemusí ověřovat existenci produktu/varianty přes interní tabulky Catalogu; volající musí předat identifikátor ověřený přes veřejné API vlastníka entity. Neexistuje žádný fallback na jiný trh ani kurzový přepočet.

F6-10a je implementováno, CI prošlo a uživatel potvrdil lokální `check.bat`: `All active checks passed`. F6-10b je dokončeno společně s F6-12: administrační ceník zobrazuje chybějící cenu u konkrétní varianty nebo hodnoty zákaznické volby v přesném trhu a měně. F6-10c je dokončeno jako databázový systémový překlad; pouze jeho vykreslení zákazníkovi zůstává odloženo do budoucí Front UI.

## Administrační oprávnění a ceník (F6-12)

Veřejný kontrakt `PricingPermission` rozlišuje čtení a správu. Resolver povoluje čtení rolím `admin`, `pricing_viewer` a `pricing_manager`; zápis pouze rolím `admin` a `pricing_manager`. Systémové role dodává idempotentní základní migrace `2026-12-06-100000-pricing-admin-roles.sql`. Presenter používá oprávnění přihlášené session identity a writer znovu ověřuje aktivní účet i aktuální databázové členství aktéra v manažerské roli, takže samotné skrytí ovládacích prvků není bezpečnostní hranicí.

Stránka Ceny je dostupná z produktového editoru. Výběr trhu/měny je sestaven pouze z aktivních trhů, aktivních měn a explicitních vazeb `sales_market_currency`; žádná měna se neodvozuje z locale. Ceník zobrazuje variantní ceny i zákaznické cenové rozdíly a výslovně označuje chybějící záznamy. Formulář dovoluje kladné, nulové i záporné rozdíly zákaznických voleb; samotná cena varianty nesmí být záporná. Volitelná poznámka se uloží do historie.

Částky se validují a převádějí na minor units přesným desetinným parserem podle `Currency::minorUnits`; výpočty a zápisy nepoužívají `float`. Odeslané řádky se ukládají v jedné transakci. Historie `variant_price_history` a `option_value_price_history` je append-only a databázové triggery odmítají UPDATE/DELETE. Změna ukládá autora, zdroj `manual` a poznámku; beze změny částky i `taxIncluded` se auditní bod neduplikuje.

## Kalkulace ceny konfigurace (F6-09)

`ConfiguredUnitPriceCalculationService` načte základní cenu varianty a cenové rozdíly všech zvolených hodnot přes veřejné read kontrakty Pricing. Sečítá je výhradně přes `Money::add()`; respektuje explicitní `MarketContext`, odmítá duplicitní/neplatná ID a nekonzistentní návratové DTO. Chybějící základní cena nebo příplatek vyvolá `PriceUnavailableException` s typem položky a přesným tržním kontextem – nikdy se nepovažuje za nulovou částku. Sleva, která by snížila nominální součet pod nulu, se odmítne.

Výsledek `ConfiguredUnitPrice` zachovává základní cenu i jednotlivé `CustomerOptionPrice` včetně jejich vlastního `taxIncluded`. `nominalTotal` je pouze nominální součet uložených částek před daňovým vyhodnocením; pokud se příznaky `taxIncluded` mezi složkami liší, nejde o konečnou částku k zaplacení. Daňové rozdělení a výpočet zůstávají ve vlastnictví Tax. F6-09 je dokončeno; CI run `47515324301` prošel včetně 135 PHPT testů, migrací, PHPStan, coding standard a Deptrac. Uživatel potvrdil lokální `check.bat`: `All active checks passed`.

## Daňová role zákaznické volby (F6-08)

F6-08f odděluje vlastnictví: `CustomerOptionPrice` obsahuje pouze ID hodnoty, trh, cenový rozdíl a `taxIncluded`. Pricing persistence čte pouze `option_value_price`; katalogové atributy nečte z `product_option_value`. Daňovou třídu a `taxSupplyRole` poskytuje Catalog přes veřejný reader a DTO. Kompoziční adaptér v `App\Bootstrap\Tax` mapuje pouze vybrané hodnoty do typovaného Tax kontraktu. `ConfiguredProductPriceAssessmentService` nejprve provede Tax posouzení a teprve při bezpečném výsledku zavolá Pricing kalkulátor. Cenové DTO zůstává bez daňového rozhodování.



- Základní produkt představuje hlavní plnění. Hodnota zákaznické volby může být `ANCILLARY_TO_MAIN`, `COMPOSITE_COMPONENT`, `INDEPENDENT_SUPPLY` nebo `UNCLASSIFIED`.
- Role je obchodně-právní vztah konkrétní hodnoty volby k hlavnímu produktu; není odvozena z příplatku, jeho výše, názvu, povinnosti volby ani z `tax_class_id`.
- `ANCILLARY_TO_MAIN` znamená, že volba není pro zákazníka samostatným cílem a slouží lepšímu užití hlavního plnění; její daňové zacházení sleduje hlavní plnění, pokud to potvrdí konkrétní účinné pravidlo.
- `COMPOSITE_COMPONENT` je komponenta jediného ekonomicky nedělitelného plnění; Tax vyhodnotí skupinu jako celek a nesmí automaticky aplikovat samostatnou sazbu na každou komponentu.
- `INDEPENDENT_SUPPLY` je samostatné plnění a vyžaduje vlastní daňovou klasifikaci a vyhodnocení.
- `UNCLASSIFIED` je bezpečný výchozí stav legacy i nových hodnot, dokud administrátor nedoloží správnou klasifikaci. Kompoziční brána jej blokuje před voláním Pricing kalkulátoru. `COMPOSITE_COMPONENT` rovněž zastaví automatický tok a vyžaduje ruční posouzení.
- Catalog vlastní roli i daňovou třídu produktu/volby; Pricing vlastní pouze cenový rozdíl a informaci `tax_included`; Tax vlastní právní výsledek. Veřejné kontrakty respektují tyto hranice.

## Prodejní trhy a daňové hranice (F6-30)

Pricing vlastní peněžní částky, variantní ceny a příplatky/slevy zákaznických voleb podle kombinace prodejního trhu a měny. Tržní identita je fyzicky vynucena; automatický kurzový přepočet ani sdílení cen mezi trhy se nepředpokládá. Pricing nepřiřazuje daňový režim podle měny a nerozhoduje, zda příplatek představuje samostatné zdanitelné plnění. Daňovou třídu a vztah zákaznické volby k hlavnímu plnění vlastní Catalog a předává je přes veřejné API; Tax vyhodnocuje právní zacházení podle explicitního TaxContext. Cenová částka sama neurčuje právní klasifikaci.

## Market context v Pricing (F6-30d-03b)

Veřejné read API `PricingFacade::findVariantPrice()` a `findCustomerOptionPrice()` nyní vyžaduje `MarketContext`. Oba persistence dotazy filtrují současně podle `sales_market_id` a měny z kontextu; měna se ověřuje proti aktivnímu globálnímu katalogu. DTO `VariantPrice` a `CustomerOptionPrice` nesou také `salesMarketId`. Integrační testy ověřují, že cena/příplatek CZ/EUR nejsou dostupné v DE/EUR. Tržně/měnové unikátní klíče jsou nyní fyzicky vynuceny migrací F6-30d-04; stejný produkt může mít samostatnou cenu v CZ/EUR a DE/EUR, ale pouze jednu cenu pro konkrétní trh a měnu. Budoucí cenové write use-cases musí vyžadovat explicitní `MarketContext`.

## Tržní identita cen (F6-30d-02)

Cenové tabulky `variant_price`, `variant_price_history` a `option_value_price` nyní nesou `sales_market_id` a složený FK na povolenou kombinaci trhu a měny. Stejná integrita platí pro `shipping_method_price` ve vlastnictví Shipping. Všechny čtyři cenové tabulky mají `sales_market_id NOT NULL` a složený FK na povolenou kombinaci trhu a měny. Unikátní klíče rozlišují položku × trh × měnu (u historie také `effective_at`). Všechny existující cenové řádky a historické body byly explicitně mapovány na CZ; do DE se ceny nekopírovaly.

## Historie revizí

- **3.19 · 9. 12. 2026:** F6-27 rozděleno na právní/doménový kontrakt, historický výpočet celkové spotřebitelské ceny a napojení na oznámení slevy. Rozdělení odsouhlasil uživatel; bez změny kódu či schématu.
- **3.17 · 9. 12. 2026:** F6-25 – audit dokumentace podle aktuálního API, persistence a administračního workflow. Doplněn přesný stav zápisu a append-only historie cen, tržní izolace, oprávnění, přesnost a výslovné oddělení hotového F6-26 od plánovaného právního pravidla F6-27.
- **3.16 · 7. 12. 2026:** F6-12b ve Shipping i F6-13 v Pricing jsou uzavřeny. Doplněno ověření CZK/EUR demo cen pro 15 variant a dvě zákaznické volby, přesných součtů a izolace DE/EUR; CI run `47659744599` a lokální `check.bat` potvrzeny. Srovnán zastaralý stav F6-12b v této dokumentaci.

- **3.14 · 6. 12. 2026:** F6-08g3/g4 a F6-10c dokončeny po CI runu `47632072685` (138 PHPT, obě DB migrace, PHPStan, coding standards, Deptrac), lokálním `check.bat` a browserovém ověření. Zákaznické vykreslení zprávy zůstává ve Front UI; F6-12b čeká na Shipping.

- **3.10 · 5. 12. 2026:** zahájena společná realizace F6-12 + F6-10b. Administrační správa ceníků po měnách vznikne současně s konkrétním upozorněním na chybějící cenu pro variantu/hodnotu volby, trh a měnu; bez fallbacku a kurzového přepočtu.

- **3.8 · 5. 12. 2026:** F6-09 uzavřeno po potvrzení lokálního `check.bat`: `All active checks passed`; CI run `47515324301` prošel (135 PHPT testů, migrace, PHPStan, coding standard, Deptrac).
- **3.6 · 5. 12. 2026:** zahájeno F6-09: typovaná kalkulace nominální jednotkové ceny konfigurace, zachování daňových příznaků jednotlivých složek a bezpečné odmítnutí chybějících cen.

- **3.4 · 5. 12. 2026:** F6-08d/e potvrzeny lokálně. Zahájeno F6-08f: Pricing `CustomerOptionPrice` již nenese `taxClassId`; query service čte pouze cenovou tabulku a klasifikaci nechává Catalogu. CI a lokální ověření této změny čekají.
- **3.3 · 5. 12. 2026:** F6-08d/e: Catalog ukládá typovanou roli zákaznické volby a zpřístupňuje ji přes veřejné DTO; Pricing zatím zachovává přechodné `taxClassId` ve svém DTO. CI `47501048631` prošlo, lokální ověření čeká. Vynucení `UNCLASSIFIED` v Tax resolveru navazuje ve F6-08f/g.
- **3.1 · 5. 12. 2026:** F6-30 technický základ dokončen; F6-08 pokračuje explicitní klasifikací role zákaznické volby. Doplněna hranice Catalog/Pricing/Tax a bezpečný stav `UNCLASSIFIED`; právní aktivace zůstává podmíněna legislativním watch F6-30e-05b.


- **3.0 · 3. 12. 2026:** F6-30d uzavřeno. Tržní unikátní klíče a `sales_market_id NOT NULL` jsou fyzicky vynuceny; Market context read API a kopírovací zápisy jsou ověřeny. CI, lokální migrace a `check.bat` potvrzeny.

- **3.0 · 3. 12. 2026:** F6-30d dokončeno: read API používá `MarketContext`, audit kopírování zachovává tržní identitu a migrace vynucuje NOT NULL i tržní unikátní klíče. CI, lokální migrace a `check.bat` potvrzeny.
- **2.8 · 3. 12. 2026:** základní změna Pricing read API na explicitní `MarketContext` a návrat identity trhu v DTO.

- **2.7 · 2. 12. 2026:** doplněna přechodná tržní identita cen a pravidla bezpečného legacy backfillu F6-30d-02.

- **1.7 · 2. 12. 2026:** potvrzeny samostatné ceníky pro kombinaci prodejního trhu a měny; zaznamenán dopad na současný unikátní klíč `variant_price`.

- **1.6 · 2. 12. 2026:** upřesněn stav implementovaných částí F6-08a–F6-08c a hranice Pricing/Tax v návaznosti na schválený univerzální model prodejních trhů.

- **1.5 · 1. 12. 2026:** F6-07 uzavřeno po CI runu `46604543327` a lokálním `check.bat`; zahájen F6-08.
- **1.4 · 1. 12. 2026:** doplněn veřejný read kontrakt a přesné mapování ceny varianty na `Money`.
- **1.3 · 1. 12. 2026:** odstraněna duplicitní položka F6-07 ve stavu etapy.
- **1.2 · 1. 12. 2026:** F6-06 uzavřeno po CI i lokálním ověření; zahájeno F6-07.
- **1.1 · 1. 12. 2026:** doplněn úspěšný CI run `46598615578` pro F6-06.
- **1.0 · 1. 12. 2026:** založen modul Pricing, veřejná fasáda, DI hranice
  a základní dokumentace v rámci F6-06.


## Plán F6-30 – cenotvorba podle trhu a měny

Cena varianty, její historie a příplatek/sleva zákaznické volby jsou rozlišeny kombinací prodejního trhu a měny. Stejný kód měny na dvou trzích nezakládá sdílení ceny; automatický kurzový přepočet se nepoužívá. F6-30d dokončilo backfill, Market context read API, audit existujících zápisových cest a databázové vynucení NOT NULL i tržních unikátních klíčů. Budoucí cenové zápisy musí používat explicitní `MarketContext`.


### Vlastnictví v modelu více trhů

`Pricing` vlastní ceníky a peněžní částky podle kombinace prodejního trhu a měny. Dostává `MarketContext` přes své veřejné kontrakty; interní persistence smí záviset pouze na `MarketApi`, nikoliv na interním kódu modulu `Market`. Ověření, zda je měna na trhu povolena, zajišťuje orchestrace přes veřejné API `Market` a databázová integrita cenových záznamů. Kurzový přepočet se neprovádí.


## Cenové klíče v modelu více trhů (F6-30b)

Ceny variant, historie cen a příplatky zákaznických voleb budou rozlišeny kombinací prodejního trhu a měny. Audit navíc potvrdil samostatnou tabulku shipping_method_price, která zůstává ve vlastnictví modulu Shipping, ale musí také respektovat trh × měnu. Pricing proto nesmí předpokládat, že všechny obchodní ceny fyzicky vlastní jeho modul.

Aktuální schéma neobsahuje samostatnou tabulku cen platebních metod ani kupónů/promocí. Poplatky a slevy se dnes ukládají do objednávkových úprav. Případné budoucí cenové entity musí být do tržního kontextu zahrnuty ve svém návrhovém kroku. Kurzový přepočet ani sdílení ceny mezi trhy se stejnou měnou se neprovádí.
## Historické daňové kontexty a cenové záznamy

Pricing vlastní peněžní cenové složky a historii cen; daňové profily, registrace, ověřování a výpočet vlastní Tax. Cenové záznamy budou vždy určeny trhem a měnou, zatímco daňová jurisdikce se nikdy neodvozuje z měny.

Při sestavení objednávky Pricing předá cenové složky do daňového vyhodnocení; nesmí sám rozhodovat, zda je zákaznická volba samostatným nebo vedlejším plněním. Objednávkový daňový snapshot musí zachovat konkrétní daňový výsledek a použité vstupy. Historické ceny ani daňové výsledky se při změně trhu, profilu nebo registrace nepřepočítávají.


## F6-30b – integrita cenových klíčů (implementováno)

F6-30d-02/04 zavedly povinnou tržní identitu a databázové omezení povolené kombinace trhu a měny. Tabulky `variant_price`, `variant_price_history`, `option_value_price` a `shipping_method_price` mají `sales_market_id NOT NULL`, složený FK na `sales_market_currency` a unikátní klíče rozlišující cenovou položku × trh × měnu; historie variant navíc rozlišuje `effective_at`. `cart` a `shop_order` mají stejnou povinnou tržní identitu. Legacy ceny a objednávky byly explicitně přiřazeny k CZ; DE nedostal kopie cen. Pricing používá výhradně explicitní `MarketContext` a nikdy neprovádí FX fallback.

## F6-30c – cenové klíče a historie (implementováno)

Aktuální unikátní klíče:

- `variant_price`: `(product_variant_id, sales_market_id, currency)`.
- `variant_price_history`: `(product_variant_id, sales_market_id, currency, effective_at)`.
- `option_value_price`: `(product_option_value_id, sales_market_id, currency)`.
- `option_value_price_history`: `(product_option_value_id, sales_market_id, currency, effective_at)`.

`shipping_method_price` používá odpovídající klíč podle dopravy, trhu a měny; tabulku vlastní Shipping. Historie zákaznických cenových rozdílů má samostatné RESTRICT vazby na hodnotu volby, trh, měnu a autora. Obě historie jsou append-only a databázové triggery zakazují UPDATE/DELETE. Automatický kurzový přepočet ani sdílení ceny mezi trhy se stejnou měnou neexistuje.

## Legacy data a F6-30d

Demo data obsahují objednávky v CZK i EUR, ale všechny čtyři demo objednávky mají českou adresu. EUR proto není identifikátor německého trhu. F6-30d již explicitně přiřadilo dosavadní ceny, historii, příplatky, dopravu, košíky i čtyři známé demo objednávky trhu CZ; historické částky, ID a časové body zůstaly zachovány. Žádné ceny se nekopírují do neaktivního DE.


## Počáteční trhy F6-30d

CZ povoluje CZK (default) a EUR; DE povoluje EUR (default). Všechny dosavadní ceny i cenová historie v CZK a EUR patří českému trhu. DE nebude automaticky přebírat ceník. První čtyři demo objednávky jsou explicitně mapovány na CZ; neúplné adresní snapshoty prvních dvou se nebudou interpretovat podle měny. Německý trh čeká s aktivací na vlastní daňovou a obchodní konfiguraci.


## F6-30d-01 – tržní základ

Databázové jádro Market již obsahuje `sales_market` a `sales_market_currency`. Počáteční konfigurace je CZ s CZK jako výchozí a EUR jako další povolenou měnou; DE s EUR jako výchozí měnou. DE zůstává neaktivní, dokud nebude připraveno německé locale, daňový profil, registrace a vlastní ceník. Pricing čte ceny výhradně v explicitním `MarketContext`; tržní rozšíření a legacy backfill jsou dokončeny ve F6-30d.


## Zápis cen a audit (F6-12 – první blok)

`PriceWriter` je veřejný command kontrakt pro variantní cenu i cenový rozdíl zákaznické volby. `PriceCommandService` ukládá změnu aktuální ceny a odpovídající historický záznam v jedné transakci. Před zápisem znovu ověří `MarketContext` přes `MarketContextReader` a aktivní identitu administrátora. Ceny variant nesmějí být záporné; příplatky mohou být kladné, nulové i záporné. `taxIncluded` se ukládá pro každý konkrétní záznam. Změna se eviduje jako `manual`, včetně volitelné poznámky a autora. Pokud se částka i `taxIncluded` nezmění, nový historický bod nevznikne.

Administrační správa je implementována v `UI/Admin/Products/Prices/PricesPresenter` a `prices.latte` a je dostupná z produktového editoru. Výběr nabízí pouze aktivní trhy a jejich explicitně povolené aktivní měny; výchozí měna se čte z konfigurace Market, nikoliv z jazyka nebo natvrdo zapsaného kódu. Role `pricing_viewer` smí ceník číst, `pricing_manager` jej smí spravovat a `admin` má obě oprávnění. Presenter kontroluje session oprávnění; zapisovací služba nezávisle ověřuje aktivní účet a aktuální DB členství v manažerské roli. Nette Forms používají výchozí CSRF ochranu. Částky se parsují přesným desetinným řetězcem a minor units podle přesnosti měny, bez `float`. Všechny odeslané ceny jednoho formuláře se ukládají atomicky. Skutečná změna vytvoří append-only historický bod s autorem a poznámkou; identický zápis nový bod nevytvoří. Demo seed ověřuje 30 variantních cen a 4 cenové rozdíly v CZK/EUR na aktivním trhu CZ a doplňuje čtyři počáteční auditní body zákaznických voleb. DE zůstává neaktivní a bez demo cen. Uživatel potvrdil lokální migrace, kompletní `check.bat` i funkčnost v prohlížeči; CI run `47626481121` prošel včetně 137 PHPT testů, migrací, PHPStan, coding standard a Deptrac.


## Integrační ověření cen CZK/EUR (F6-13)

Test `tests/Modules/Pricing/DemoMarketCurrencyPricingIntegration.phpt` ověřuje
demo ceník všech 15 variant a obou zákaznických voleb v přesných kombinacích
českého trhu CZ s měnami CZK a EUR. Kontroluje identitu varianty/hodnoty volby,
identitu trhu, částku v minor units a kód měny.

Test dále ověřuje sestavenou nominální jednotkovou cenu varianty 1 s volbou 2:
51 900 minor units CZK a 2 180 minor units EUR. Pro každou variantu i
zákaznickou volbu potvrzuje, že pro DE/EUR neexistuje automaticky zděděná cena
a read API vrací `PriceUnavailableException`. Test aktivuje DE pouze uvnitř
transakce a změny vrací rollbackem.

Toto ověření záměrně neprovádí kurzové přepočty a používá výhradně celočíselné
minor units; částka v EUR je samostatně nakonfigurovaná cena, nikoliv přepočet
částky v CZK. CI run `47659744599` prošel (145 PHPT testů, migrace aplikační
i migrační DB, PHPStan, coding standards a Deptrac) a uživatel potvrdil lokální
`check.bat` jako `All active checks passed`. F6-13 nepřidává migraci ani
nemění databázové schéma.
