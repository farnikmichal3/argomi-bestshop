# Modul Tax

**Revize:** 5.26 · 9. 12. 2026

Modul `Tax` vlastní daňové třídy, sazby a výpočty daní. Veškerá daňová pravidla
a jejich časová platnost patří výhradně do tohoto modulu; ostatní moduly nesmějí
číst daňové tabulky přímo.

## Aktuální implementační stav (F6-25 · 9. 12. 2026)

Tax již není pouze kalkulátor historických sazeb. Veřejná fasáda `TaxFacade` poskytuje čtení daňových tříd a účinných sazeb, přesné i zaokrouhlené výpočty, správu konceptů profilů a jejich verzí, bezpečný přehled registrací, přiřazení registrací ke konceptu, validační bránu a publikaci profilů. Veřejná identita profilových operací je `MarketContext + profileCode + versionNo`; interní databázová ID nepřekračují hranici modulu.

- **Daňové sazby a výpočet:** `TaxRateReader` čte sazbu podle daňové třídy, země a explicitního kalendářního dne. `TaxCalculator` počítá z netto i brutto; přesný výsledek je zlomek minor units a samostatná metoda provádí komerční zaokrouhlení pouze daně. Výpočty nepoužívají `float`.
- **Profily a verze:** profily jsou vázané na explicitní `MarketContext` a scénář. Administrační stránka `Admin:Tax` nabízí přehled, vytvoření profilu, další koncept verze, editaci pouze konceptu, přiřazení/odebrání registrace, validační přehled a publikaci. Publikované verze a jejich audit jsou databázově neměnné.
- **Registrace:** identifikátor se ukládá chráněně pomocí XChaCha20-Poly1305 a HMAC blind indexu; běžná metadata DTO neobsahují plaintext ani kryptografické hodnoty. Výjimečné odhalení je oddělený API kontrakt s rolí `tax_identifier_revealer`, typovaným účelem a append-only auditem. Odhalení zatím nemá administrační UI.
- **Oprávnění:** `tax_viewer` má čtení, `tax_manager` čtení a správu, `admin` běžnou správu Tax. Oprávnění k odhalení DIČ není automaticky součástí žádné z těchto rolí.
- **Pravidla scénářů:** relační katalog jurisdikcí, režimů, verzovaných pravidel a požadovaných rolí registrací je implementován. Neobsahuje však neověřené právní seed konfigurace. Aktivní profil bez odpovídajícího ověřeného rulesetu zůstává blokován (`SCENARIO_RULES_NOT_CONFIGURED`); systém nesmí právní pravidla odhadovat.
- **Objednávkový snapshot:** existují neměnné DTO a databázová struktura pro hlavičku a komponenty daňového snapshotu. Ukládací orchestrace v Orders a povinné napojení při umístění objednávky patří do F9.

Aktuální sada obsahuje 28 PHPT souborů v `tests/Modules/Tax/`. Ověřují výpočet, zaokrouhlení, profily/verze, registrace, audit, kryptografickou ochranu, katalog pravidel, klasifikaci zákaznických voleb a objednávkový snapshot. Přesné otevřené hranice: právní konfigurace zůstávají podmíněné legislativním ověřením ČR/DE; úplný resolver daňového výsledku a Orders orchestrace nejsou hotové; odhalení DIČ není vystaveno v UI.


## Legislativní verzování českých sazeb

České sazby a produktová klasifikace musí být verzované podle jurisdikce, právní klasifikace a data účinnosti. Návrh pozměňovacího bodu ani parlamentní tisk nikdy nesmí být aktivní sazbou. K 3. 12. 2026 eviduje PSP návrh 2661 na 6% druhou sníženou sazbu pro vybrané zboží; jde pouze o podaný pozměňovací návrh, nikoliv o účinné právo. Před zavedením nové sazby je nutné ověřit finální schválené a vyhlášené znění a přechodná ustanovení. Daňová klasifikace produktu nesmí být odvozena jen z názvu kategorie.

## Typovaný katalog pravidel scénářů (F6-30h-04)

- `tax_jurisdiction_catalog` a `tax_regime_catalog` jsou interní číselníky stabilních kódů; země a unijní jurisdikce mají odlišný typ.
- `tax_scenario_rule_set` je verzovaná, časově účinná a po vytvoření neměnná sada pravidel pro konkrétní scénář. Publikovaná `tax_profile_version` připíná konkrétní `tax_scenario_rule_set_id`, takže pozdější přidání nové verze pravidel nemění historické rozhodnutí.
- Vazební tabulky určují povolené jurisdikce a jejich role, daňové režimy a požadované role registrací. Publikační validátor kontroluje úplnost a kompatibilitu proti připnuté sadě; neznámé nebo nepodporované kombinace odmítá fail-closed.
- Migrace zavádí pouze strukturu, nikoli odhadnutá právní data. Katalog zůstává bez aktivních právních konfigurací, dokud nebudou scénáře, jurisdikce, režimy a požadavky odborně ověřeny. Bez nich nelze aktivní profil publikovat.

## Veřejné API

- `Api/TaxClassOptionReader` je úzký read kontrakt zavedený ve F5-16 pro
  administrační výběry daňové třídy produktu.
- `Api/Dto/TaxClassOption` obsahuje pouze ID, stabilní kód a název.
- `Api/TaxRateReader` poskytuje sazbu platnou pro daňovou třídu, zemi a
  kalendářní den.
- `Api/Dto/TaxRate` je neměnný veřejný snapshot sazby. Procento reprezentuje
  sdílený hodnotový objekt `Percentage` v bazických bodech; interval platnosti
  má inkluzivní hranice a `validTo = null` znamená neomezený konec.
- `Api/TaxCalculator` je veřejný kontrakt pro přesný i zaokrouhlený výpočet DPH z ceny bez DPH i z ceny včetně DPH.
- `Api/TaxProfileRegistrationReader` a `Api/Dto/TaxProfileRegistration` poskytují bezpečná metadata registrací přiřazených k verzi profilu. `Api/TaxRegistrationCatalogReader`, `Api/Dto/TaxRegistrationOverview` a `TaxRegistrationCatalogQueryService` poskytují bezpečný výběr všech registrací pro administrační editor; SQL dotaz explicitně vybírá pouze veřejné metadata sloupce a nikdy nenačítá ciphertext, nonce ani blind index. Identita se zadává přes veřejný `MarketContext`, kód profilu a číslo verze, nikdy přes interní DB ID; stav, účel a interval platnosti jsou typované, identifikátor registrace zůstává skrytý.
- `Api/TaxProfileVersionReader` a `Api/Dto/TaxProfileVersion` vrací jedinou publikovanou a účinnou verzi podle `MarketContext`, scénáře a explicitního kalendářního data. Nejednoznačný profil se odmítá; koncepty se ignorují a vypnutá nejnovější verze neobnovuje starší konfiguraci.
- `Api/TaxProfileOverviewReader` a DTO `TaxProfileOverview` / `TaxProfileVersionOverview` poskytují bezpečný administrační přehled všech profilů a verzí vybraného trhu včetně konceptů; interní databázová ID ani chráněné identifikátory registrací nejsou součástí výstupu.
- `Api/TaxPermission` odděluje oprávnění pro čtení, správu a citlivé zobrazení DIČ. `tax_viewer` smí číst, `tax_manager` číst a spravovat, `admin` má běžnou správu Tax; pouze samostatná role `tax_identifier_revealer` dovoluje odhalit otevřený identifikátor. Ani `admin`, ani `tax_manager` toto oprávnění automaticky nezískávají. `TaxPermissionService` adaptuje ověřené role Nette Security.
- `Api/TaxProfileDraftWriter` a DTO `TaxProfileDraft` umožňují vytvořit profil s prvním konceptem, vytvořit další koncept verze a upravit existující koncept. Veřejná identita je `MarketContext + profileCode + versionNo`; publikované verze nelze měnit. Každý zapisovací příkaz vyžaduje ID administrátora získané důvěryhodnou serverovou autentizací; persistence ověřuje aktivní účet v `admin_user` a audit zaznamená `actor_type=ADMIN`. Interní `Domain/TaxProfileDraftConflict` převádí `TaxFacade` na veřejnou `Api/TaxProfileDraftConflictException`.
- `Api/TaxProfileRegistrationWriter` umožňuje přiřadit/odebrat registraci ke konceptu podle `MarketContext`, kódu profilu, čísla verze a veřejného ULID registrace. Účel je typovaný `TaxRegistrationUsage`; plaintext identifikátor ani interní ID nejsou vstupem API. `TaxProfileRegistrationCommandService` používá transakci a odmítá neexistující/publikované verze i duplicitní vazby. Každé přiřazení/odebrání vyžaduje ID aktivního administrátora ověřené v `admin_user`; audit zapisuje `actor_type=ADMIN` a konkrétní `admin_user_id`. Administrační editor konceptu umožňuje vybrat registraci, zvolit typovaný účel a odebrat existující vazbu. Konflikty writeru se mapují na veřejnou `TaxProfileRegistrationAssignmentConflictException`. CI run `47355800541` na commitu `87dfa0104bf6fafc11f6934b0612d144bbca2e88` prošel (129 PHPT, PHPStan, CS-Fixer, Deptrac); uživatel potvrdil aplikační i testovací migrace, `check.bat` i funkčnost administračního workflow v prohlížeči. Prázdný katalog registrací je očekávaný, protože zatím nejsou založeny skutečné daňové registrace.
- `Api/TaxRegistrationIdentifierReader` poskytuje oddělený, úzce vymezený kontrakt pro výjimečné odhalení identifikátoru; není součástí běžné `TaxFacade`. Volání vyžaduje `TaxIdentifierAccessPurpose` (pevně definovaný účel, nikoliv volný text), odvozuje aktéra z aktuální identity Nette a ověřuje aktivní účet i aktuální DB přiřazení role. `TaxRegistrationIdentifierRevealService` dešifruje pouze po těchto kontrolách a vrátí plaintext až po úspěšném commitu auditní události.
- `Api/TaxProfilePublicationValidator`, DTO `TaxProfilePublicationValidation` a `TaxFacade::validateProfileDraft()` poskytují pouze validační bránu; publikaci neprovádějí. `TaxProfilePublicationValidationService` kontroluje koncept, datum účinnosti, důvod změny, kolizi s publikovaným datem a platnost/ověření všech přiřazených registrací. Každý připojený záznam musí být v den účinnosti platný a ve stavu `VERIFIED`.
Aktivní koncept vrací blokaci `SCENARIO_RULES_NOT_CONFIGURED`, pokud pro něj není dostupná odpovídající právně ověřená sada pravidel. Relační katalog jurisdikcí, režimů a požadovaných registračních rolí již existuje; záměrně však neobsahuje odhadnutá právní data. Systém nesmí odvozovat povinné `SELLER_VAT`/OSS apod. pouze z názvu scénáře. Vypnutou verzi lze technicky připravit či publikovat, protože se nemá použít k daňovému výpočtu. `TaxProfilePublicationValidationServiceIntegration.phpt` ověřuje blokaci aktivního profilu bez pravidel, odmítnutí `PENDING` registrace a bezpečné chování při chybějícím profilu/verzi. Validační brána i samostatná publikační operace jsou implementovány; právní konfigurace zůstává záměrně fail-closed.

`TaxProfilePublicationCommandService` opakuje validační bránu uvnitř transakce, zamyká koncept a přiřazené registrace, ověřuje aktivního administrátora s rolí `admin` a provede pouze přechod `DRAFT` → `PUBLISHED`. Databázový trigger odmítá následnou změnu/smazání publikované verze a unikátní klíč chrání jedinečné datum účinnosti. Aktivní verze bez ověřeného rulesetu zůstává blokována; vypnutou verzi lze publikovat bez její aktivace. CI run `47309117583` prošel (85 migrací na aplikační i migrační DB, PHPT, PHPStan, CS-Fixer a Deptrac); lokální `check.bat` byl následně potvrzen.

- Migrace `2026-12-04-130000-tax-profile-audit-trail.sql` zavádí append-only tabulku `tax_profile_audit_event` pro tvorbu/úpravy konceptů, přiřazení/odebrání registrací a publikaci. Událost je svázána s profilem a verzí, u vazeb také s registrací; administrátorský aktér je evidován přes FK. Databázové triggery zakazují UPDATE/DELETE a JSON payload musí být objekt. Payload je určen pouze pro bezpečná metadata; plaintext DIČ, ciphertext, nonce a blind index do něj nepatří. Aplikační příkazy zapisují události `DRAFT_CREATED`, `DRAFT_UPDATED`, `REGISTRATION_ASSIGNED`, `REGISTRATION_UNASSIGNED` a `PUBLISHED` atomicky s příslušnou změnou. Všechny tyto příkazy nesou důvěryhodnou identitu aktivního administrátora; audit ukládá `actor_type=ADMIN` a `admin_user_id`. Payload neobsahuje volný důvod změny ani plaintext identifikátory.
- F6-30h-06 je dokončeno: integrační testy pokrývají auditní události, bezpečný payload a odmítnutí UPDATE/DELETE. CI i lokální `check.bat` byly potvrzeny uživatelem.

- `Api/Dto/TaxAmount` uchovává přesnou částku jako zkrácený zlomek minor units a měnu; `toMoneyRounded()` provádí explicitní komerční zaokrouhlení od nuly na celé minor units. `TaxCalculation` sdružuje přesný základ, daň a celkovou částku; `RoundedTaxCalculation` obsahuje peněžní hodnoty `Money` po zaokrouhlení.
- `Api/TaxFacade` je stabilní vstupní fasáda pro sdílené daňové operace. Poskytuje `findRegistrations()` pro bezpečný katalog registrací a `findTaxClassOptions()`, `findEffectiveRate()`, `findProfileRegistrations(MarketContext $marketContext, string $profileCode, int $versionNo)`, `assignRegistrationToDraft()` a `unassignRegistrationFromDraft()`, `findEffectiveProfile(MarketContext $marketContext, string $scenarioCode, DateTimeImmutable $effectiveDate)`, `findProfileOverviews(MarketContext $marketContext)`, `createDraftProfile()`, `createDraftProfileVersion()` a `updateDraftProfileVersion()`, `validateProfileDraft()`, `publishProfileDraft()`, `calculateFromNet()`, `calculateFromGross()`, `calculateRoundedFromNet()` a `calculateRoundedFromGross()`.
- Katalogový editor může nadále používat pouze `TaxClassOptionReader`, protože
  potřebuje výhradně nabídku daňových tříd.

## Klasifikace skupiny zákaznických voleb (F6-08g)

- Catalog vlastní obchodní klasifikaci hodnoty zákaznické volby. Jeho veřejný reader vrací konfiguraci včetně daňové třídy a typované role.
- Tax vlastní nezávislý enum `TaxableSupplyRole`, doménový model `TaxableSupplyComponent` / `TaxableSupplyGroup` a fail-closed validátor. Veřejný kontrakt Tax tvoří `TaxableSupplyGroupInput`, `TaxableSupplyComponentInput`, `CustomerOptionSupplyRole` a `TaxableSupplyGroupAssessor`.
- Kompoziční adaptér `App\Bootstrap\Tax\CatalogTaxableSupplyGroupAssessmentFactory` čte pouze veřejné Catalog API, mapuje role na veřejný Tax kontrakt a posuzuje výhradně ID skutečně vybraných hodnot. Nevybraná problematická hodnota nesmí blokovat jinou konfiguraci; neznámá, duplicitní nebo cizímu produktu náležející ID se odmítne.
- F6-08g1–g4 jsou dokončeny. CI run `47632072685` ověřil 138 PHPT testů, migrace obou databází, PHPStan, coding standards a Deptrac; uživatel potvrdil lokální `All active checks passed` i browserové ověření bez nalezených nedostatků.
- `ConfiguredProductPriceAssessmentService` v Bootstrapu nejprve provede Tax klasifikační posouzení a teprve při úplné klasifikaci zavolá veřejný `ConfiguredUnitPriceCalculator`. `UNCLASSIFIED` automatický tok blokuje; `COMPOSITE_COMPONENT` vrací typovanou blokaci pro ruční posouzení. Tax nezná Pricing ani Catalog implementaci a Pricing neobsahuje daňovou logiku.
- `ANCILLARY_TO_MAIN` a `INDEPENDENT_SUPPLY` jsou pouze typované vztahy a samy neurčují daňovou sazbu. Tato brána není finálním výpočtem DPH, právní kvalifikací ani kompletním `TaxContext` resolverem. Právně neověřené scénáře zůstávají blokované F6-30e-05b.

- **5.26 · 9. 12. 2026:** F6-25 – audit README proti aktuálnímu API, persistence a administračnímu workflow. Srovnán stav Tax profilů/verzí, registrací, auditovaného reveal API, HMAC reindexu a katalogu pravidel; výslovně oddělena technická implementace od dosud neověřených právních konfigurací a odložené Orders orchestrace.

## Historie revizí

- **5.25 · 6. 12. 2026:** F6-08g3/g4 dokončeno a ověřeno. Kompoziční služba vynucuje Tax klasifikační bránu před Pricing kalkulací; vybraná ID se ověřují na vlastnictví, duplicity a platnost. CI run `47632072685` (138 PHPT) a lokální `check.bat` potvrzeny.

## Auditní stopa F6-30h-06

Auditní události profilu jsou append-only. Tabulka uchovává typ události, čas provedení, aktéra a bezpečný kontext vazby na profil/verzi/registraci. Audit není úložištěm daňových identifikátorů ani kopií chráněných registračních údajů. Všechny příkazy workflow zapisují událost atomicky s doménovou změnou. Publikace, vytvoření/úprava konceptu i přiřazení/odebrání registrace zaznamenávají konkrétního ověřeného administrátora. Veřejné writer kontrakty pro registrace vyžadují `adminUserId`; persistence ověřuje aktivní účet. F6-30h-06 i F6-30h-07-03 jsou HOTOVO. Uživatel potvrdil migrace, `check.bat` i browserové ověření; prázdný výběr registrací odpovídá absenci skutečných registračních záznamů.

## Auditovaný přístup k otevřenému DIČ

Migrace `2026-12-04-180000-tax-registration-identifier-access-audit.sql` vytváří samostatnou tabulku `tax_registration_identifier_access_event`. Záznam obsahuje pouze interní vazbu na registraci, ověřeného administrátora, jeden z povolených účelů a čas. Neobsahuje plaintext, ciphertext, nonce, blind index, kryptografické klíče ani volný text. Databázové triggery zakazují UPDATE a DELETE.

Role `tax_identifier_revealer` se seeduje jako systémová role, ale žádnému existujícímu účtu se automaticky nepřiřazuje. Před každým odhalením se ověřuje:
- aktuální přihlášení a zvláštní oprávnění v aplikační vrstvě;
- identita účtu odvozená ze session, nikoliv z parametru volajícího;
- aktivní stav administrátorského účtu a aktuální přiřazení role v databázi;
- platný ULID, AEAD autentizace a shoda HMAC blind indexu;
- úspěšný auditní INSERT ve stejné transakci.

Při chybě oprávnění nebo neexistující registraci se vrací stejná obecná chyba, aby nebylo možné snadno zjišťovat existenci identifikátorů. Pokud selže auditní zápis, transakce se vrátí zpět a plaintext není vrácen. Účely jsou omezené na `COMPLIANCE_REVIEW`, `REGISTRATION_VERIFICATION`, `AUTHORITY_REQUEST` a `DATA_CORRECTION`.

**Stav ověření:** auditované API odhalení identifikátoru a řízený HMAC reindex jsou implementovány; lokální `check.bat` byl potvrzen. Odhalení zůstává záměrně mimo administrační UI. Samotný reindex se spouští pouze při řízené rotaci HMAC klíče a existenci záznamů se starší verzí.

## Vrstvy a DI

- `Api/` obsahuje veřejné kontrakty, fasádu a DTO.
- `Infrastructure/Persistence/TaxClassOptionQueryService` čte daňové třídy
  přes Nette Database Explorer a mapuje databázové řádky na veřejná DTO.
- `Infrastructure/Persistence/TaxProfileRegistrationCommandService` transakčně spravuje vazby registrací pouze na konceptech; databázové triggery zůstávají druhou ochrannou vrstvou. `Infrastructure/Persistence/TaxProfileRegistrationQueryService` načítá přiřazení přes Nette Database Explorer a vrací pouze bezpečná metadata; chráněné identifikátory, ciphertext a blind index zůstávají uvnitř persistence/security vrstev.
- `Infrastructure/Persistence/TaxProfileVersionQueryService` vybírá profil jednoznačně podle trhu a scénáře a z jeho publikovaných verzí určí účinný interval. Interní ID ani `ActiveRow` neopouštějí persistence vrstvu.
- `Infrastructure/Persistence/TaxProfileDraftCommandService` zapisuje koncepty transakčně přes Nette Database Explorer.
- `Infrastructure/Persistence/TaxProfilePublicationCommandService` publikuje pouze validovaný koncept. Transakční operace zamyká profilovou verzi, přiřazené registrace a administrátorský účet, kontroluje roli `admin` a provede podmíněný přechod. Souběžné publikace chrání unikátní klíč a databázové triggery. Validuje veřejné kódy, název, datum účinnosti a důvod změny; databázová unikátnost chrání jeden profil na trh/scénář a publikované verze jsou mimo editovatelnou cestu.
- `Infrastructure/Persistence/TaxRateQueryService` vyhledává sazbu podle
  `tax_class_id`, ISO kódu země a dne. Vrací nejvýše jednu sazbu; překrývající
  se platné intervaly považuje za porušení datového invariantu a vyvolá chybu.
  `ActiveRow` neopouští persistence vrstvu.
- `Infrastructure/DI/TaxExtension` je DI composition root modulu a registruje
  se automaticky přes `ModuleRegistry` a konvenci `<Module>Extension`.
- Fasáda a služby se registrují automatickým vyhledáváním tříd se suffixy
  `Facade` a `Service`; `TaxCalculatorService` je jedinou implementací veřejného
  kontraktu `TaxCalculator` a autowiruje se bez duplicitního aliasu.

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
- F6-03 je dokončeno: `TaxCalculatorService` počítá základ, DPH a celkovou
  cenu oběma směry. Výsledky jsou přesné zlomky minor units, používají pouze
  integerovou aritmetiku a při přetečení vyvolají `OverflowException`.
  Žádné zaokrouhlování ani převod na `Money` se v tomto kroku neprovádí.
- F6-04 je dokončeno a lokálně ověřeno: `TaxAmount::toMoneyRounded()` používá komerční zaokrouhlení od nuly; zaokrouhluje se pouze DPH a vstupní netto/brutto zůstává zachováno podle směru výpočtu. `RoundedTaxCalculation` vynucuje `net + tax = gross`. Testy pokrývají přesné poloviny, záporné hodnoty a přesnosti měn 0–4.
- F6-05 je dokončeno: MySQL integrační testy ověřují sazby 21 % a 12 %, den před začátkem platnosti, den začátku, následující den a otevřený konec intervalu (`valid_to = NULL`). CI run `46596358183` prošel a uživatel potvrdil lokální `check.bat`: `All active checks passed`.

## Ověření F6-02

- GitHub Actions run: [46508262831](https://github.com/farnikmichal3/argomi-bestshop/actions/runs/46508262831), commit `529a2568c8be68b2b99ae88f27596af5e8272d99` – úspěšný.
- Lokální ověření uživatelem: `check.bat` – `All active checks passed.`
- Nette Database `Selection::fetchAll()` může vrátit řádky v poli klíčovaném primárním klíčem. Query service proto nepředpokládá index `0`, ale vezme první hodnotu pomocí `array_values()`; primární klíč čte z `ActiveRow` přes `getPrimary()`.
- Integrační test ověřuje existující sazby, intervaly platnosti a nenalezenou sazbu; unit test ověřuje veřejné DTO.

## Implementace F6-30g-02 – čtení účinné verze profilu

- `TaxProfileVersionReader` a `TaxProfileVersion` poskytují veřejné čtení profilu podle `MarketContext`, `scenarioCode` a explicitního kalendářního data.
- `TaxProfileVersionQueryService` používá Nette Database Explorer. Interní ID profilu/verze a `ActiveRow` zůstávají uvnitř Tax.
- Pro trh a scénář musí existovat právě jeden profil; více kandidátů je chyba konfigurace. Výběr verze zohledňuje jen publikované řádky. Koncepty neovlivní interval.
- Konec účinnosti se odvozuje jako den před následující publikovanou verzí. Vypnutá nejnovější verze vrací `null` a nikdy neobnoví starší verzi.
- `TaxProfileVersionQueryServiceIntegration.phpt` pokrývá interval, draft, vypnutí bez fallbacku, chybějící profil a nejednoznačnost. Krok je dokončen a ověřen v CI i lokálně.

## Implementace F6-30h-01 – administrační přehled profilů

`TaxProfileOverviewQueryService` čte profily pouze pro explicitní `MarketContext`, řadí je deterministicky podle kódu a vrací verze od nejnovější. Zahrnuje koncepty i publikované verze. Výstup obsahuje jen stabilní veřejné kódy a metadata; žádná interní ID, ciphertext, nonce ani blind index. Integrační test ověřuje publikovanou i konceptovou verzi a bezpečný DTO výstup. CI run `47291845883` i lokální `check.bat` uživatele prošly.

## Implementace F6-30h-02 – vytváření a editace konceptů

`TaxProfileDraftCommandService` vytváří nový profil a jeho první koncept, další číslované koncepty existujícího profilu a upravuje pouze verze ve stavu `DRAFT`. Vstup vyžaduje stabilní formát kódu profilu a scénáře, neprázdný název do 120 znaků, explicitní datum účinnosti a důvod změny do 500 znaků. Veřejná API přijímají `MarketContext + profileCode + versionNo`; interní ID a `ActiveRow` zůstávají uvnitř persistence.

Migrace `2026-12-04-110000-unique-tax-profile-market-scenario.sql` přidává databázovou unikátnost `(sales_market_id, scenario_code)`, protože účinný resolver vyžaduje právě jeden profil pro scénář na trhu. Migrace nejprve odmítne existující duplicitní konfiguraci. Integrační test pokrývá vytvoření profilu, další verzi, úpravu konceptu, trvalé uložení, konflikt kódu/scénáře a odmítnutí úpravy publikované i neexistující verze. CI run `47295335126` prošel včetně 85 migrací, 124 PHPT, PHPStan, CS-Fixer a Deptrac; lokální `check.bat` byl následně potvrzen. Publikace je dokončena jako samostatný krok F6-30h-05.

## Implementace F6-30h-07-01 – první administrační přehled

Presenter `Admin:Tax` zobrazuje bezpečný přehled profilů a verzí přes `TaxFacade::findProfileOverviews()`; UI nečte tabulky Tax přímo a nepracuje s interními databázovými ID. Obchodní kontext je explicitní: formulář zadává kód trhu a vybírá aktivní měnu z `CurrencyProvider`; `MarketFacade` následně ověří aktivitu trhu i povolení měny pro konkrétní trh. Výchozí kontext současné konfigurace je CZ/CZK. Neaktivní DE se odmítne.

Administrační workflow již zahrnuje přehled, tvorbu a editaci konceptů, správu přiřazení registrací, validační přehled a publikaci. Odhalení citlivého identifikátoru zůstává mimo UI.

Následné lokální `check.bat` a kontrola v prohlížeči byly uživatelem potvrzeny.

## Implementace F6-30h-07-02 – vytváření a editace konceptů

Presenter `Admin:Tax` nyní nabízí:
- vytvoření profilu včetně prvního konceptu;
- vytvoření dalšího konceptu verze existujícího profilu;
- samostatnou editaci pouze verze ve stavu `DRAFT`; publikované verze nelze přes UI upravit;
- serverovou kontrolu `TaxPermission::canManage()` a výchozí CSRF ochranu formulářů Nette;
- výhradně serverové určení aktéra z autentizované identity Nette. Žádné ID administrátora se nepřijímá z formuláře ani query stringu. `TaxProfileDraftCommandService` ověřuje aktivní účet a ukládá auditní události konceptů jako `ADMIN`.

`TaxFacade` mapuje interní konflikt domény na veřejnou API výjimku `TaxProfileDraftConflictException`, takže UI nezná interní třídy domény Tax. Tržní kontext se při každém zápisu znovu ověřuje přes `MarketFacade`.

Tato část původně zavedla pouze tvorbu a editaci konceptů. Navazující správa přiřazení registrací, validační přehled a publikace jsou již implementovány. Relační katalog pravidel existuje, ale bez právně ověřených aktivních konfigurací; koncepty proto samy o sobě neaktivují daňová pravidla.

Lokální migrace, `check.bat` a webové ověření byly následně potvrzeny.

## Stav F6-30g a navazující administrace

- F6-30g-01 a F6-30g-02 jsou dokončené a ověřené v CI i lokálně.
- F6-30h-01 až F6-30h-06 jsou implementovány a ověřeny; auditní mechanismus zaznamenává všechny aktuální typy událostí.
- F6-30h-07-01 až F6-30h-07-03 jsou dokončeny: administrační přehled, koncepty a jejich editace, přiřazení registrací, validační přehled i potvrzení publikace. Každý zápis má ověřenou identitu administrátora a append-only audit. Publikace zůstává fail-closed.

## Implementace F6-03 – dokončeno

- Veřejné API: `TaxCalculator`, `TaxAmount`, `TaxCalculation` a metody
  `TaxFacade::calculateFromNet()` / `calculateFromGross()`.
- Implementace: `Infrastructure/Calculation/TaxCalculatorService`; výpočty
  používají sazbu v bazických bodech a přesný zlomek minor units. Měna se
  zachovává v každé výsledné částce.
- Test `tests/Modules/Tax/TaxCalculator.phpt` ověřuje obě cesty, zlomkové
  minor units, nulovou sazbu a zápornou částku (např. vratku). DI test ověřuje
  autowiring veřejného kontraktu.
- GitHub Actions run `46587066543` pro commit
  `9ef0bd20ac56cb552d931cb2456b8f4f6426c9af` prošel; uživatel potvrdil
  lokální `check.bat`: `All active checks passed`.


## Implementace F6-04 – dokončeno

- Závazné pravidlo je zaznamenáno v `docs/ZAMER.md`, kapitola 38.
- `TaxAmount::toMoneyRounded()` převádí přesný zlomek na `Money` komerčním zaokrouhlením od nuly; přesná polovina se zaokrouhlí od nuly i pro záporné hodnoty. Výpočet používá pouze integerovou aritmetiku.
- `TaxCalculatorService` a `TaxFacade` poskytují `calculateRoundedFromNet()` a `calculateRoundedFromGross()`. V prvním směru se zachovává netto, ve druhém brutto; zaokrouhluje se pouze daň.
- `RoundedTaxCalculation` ověřuje shodu měn a invariant `net + tax = gross`.
- `tests/Modules/Tax/TaxRounding.phpt` pokrývá přesné poloviny, obě znaménka, měnové přesnosti 0–4 a zachování zadaného základu nebo celkové částky. GitHub Actions run `46592582122` prošel; uživatel potvrdil lokální `check.bat`: `All active checks passed`.

## Implementace F6-05 – dokončeno

- `tests/Modules/Tax/TaxRateQueryServiceIntegration.phpt` výslovně ověřuje standardní sazbu 21 % a sníženou sazbu 12 %.
- Pro obě sazby testuje datum před `valid_from`, přesný den `valid_from` a následující den. Zároveň ověřuje, že `valid_to = NULL` představuje otevřený konec platnosti.
- Změna se týká pouze integračního testu; databázové schéma ani historické migrace se nemění.
- GitHub Actions run `46596358183` prošel; uživatel potvrdil lokální `check.bat`: `All active checks passed`.

## Prodejní trhy a daňový kontext

Tax vlastní daňové profily, verzování, registrace, klasifikaci a výpočet. Profil se váže na explicitní prodejní trh a scénář, nikoliv na měnu; jeden trh může povolit více měn. Veřejné čtení účinné verze již přijímá `MarketContext` a explicitní kalendářní datum. Kompletní `TaxContext` resolver pro místo plnění, typ transakce, zákaznický status/registraci a právně rozhodné datum zůstává navazující prací. Tax nesmí tyto údaje odhadovat ze systémových hodin nebo měny.

Konfigurace má validační brány a audit změn; neúplný profil nebude možné aktivovat. Potvrzení administrátora je auditní stopa, nikoliv právní zproštění odpovědnosti za chybu aplikace. V F6-30 jsou již implementovány prodejní trhy, měnové vazby, tax profily/verze, registrace, ochrana identifikátorů a typovaný kontrakt objednávkového snapshotu. Typovaný relační katalog jurisdikcí, režimů, verzovaných pravidel scénářů a požadavků na registrace je implementován migrací `2026-12-04-210000-tax-scenario-rule-catalog.sql`; katalog zůstává bez neověřených právních seedů. Tax resolver a jeho propojení s klasifikací zákaznických voleb se dokončí v navazujících krocích.

Daňová třída zákaznické volby není automatickým pokynem k samostatnému zdanění. Tax musí respektovat výsledek klasifikace samostatného versus vedlejšího/složeného plnění.

## F6-30e – návrh daňového kontextu

Centrální seznam oficiálních právních a správních pramenů a jejich aktuální legislativní stav je veden v [`docs/TAX-SOURCE-REGISTER.md`](../../../docs/TAX-SOURCE-REGISTER.md).

Návrhová specifikace je vedena v [`docs/TAX-CONTEXT.md`](../../../docs/TAX-CONTEXT.md). Definuje hranice mezi `MarketContext`, fakty o prodávajícím, pohybem zboží, zákaznickým statusem, rozhodným datem, klasifikací plnění a důkazy. Navrhuje neměnný `TaxContext` a typované výsledky `TaxDecision`, `TaxReviewRequired` a `TaxScenarioUnsupported`.

První automaticky podporovaný rozsah je domácí B2C zboží v ČR/DE, přeshraniční B2C zboží v EU včetně řádně nakonfigurovaného OSS a podmíněné B2B dodání zboží v EU. Import/IOSS, služby a další neověřené výjimky se nesmějí automaticky dopočítat. Nedostupnost VIES není neplatné DIČ. Rozhodovací matice rozlišuje místo zdanění od OSS reportingu. Limit 10 000 EUR se vyhodnocuje na úrovni daňové identity prodávajícího z přeshraničních B2C TBE služeb a relevantních intrakomunitárních prodejů zboží odeslaných ze státu jeho usazení; nezapočítává se zboží odeslané ze skladu v jiném členském státě. Chybějící údaje z jiných prodejních kanálů znamenají ruční posouzení. Od 1. 1. 2027 se registrace do Union OSS považuje za uplatnění volby cílového zdanění podle změněného článku 59c.

**Stav:** návrh F6-30e je převeden do databázových základů, bezpečnostních primitiv a typovaných kontraktů. Profilové/verzovací a registrační tabulky jsou vytvořeny; XChaCha20-Poly1305, HMAC blind index, environment key provider, transakční persistence, auditované reveal API a řízený HMAC reindex jsou implementovány. Publikační validační brána a technický katalog pravidel F6-30h-04 jsou dokončeny; právní konfigurace a kompletní Tax resolver zůstávají otevřené. Interní rešeršní část F6-30e-05a je dokončena; legislativní watch F6-30e-05b ověřuje finální českou a německou transpozici po vyhlášení. Dotčené scénáře se do té doby neaktivují. TaxPoint musí zohlednit daňovou metodu prodávajícího; německá Istversteuerung vyžaduje doložené povolení podle § 20 UStG. F6-08a–f jsou dokončeny; F6-08g1–g2 doplnily typovaný `TaxableSupplyGroup`, fail-closed posouzení a adaptér nad veřejným Catalog API. CI run `47512635466`, lokální migrace, `check.bat` i ověření administrace jsou potvrzeny. `UNCLASSIFIED` blokuje automatické pokračování a `COMPOSITE_COMPONENT` vyžaduje ruční posouzení. Výsledek posouzení zatím není zapojen do cenového/objednávkového toku; kompletní sazební resolver zůstává další prací. Legislativní watch F6-30e-05b nadále podmiňuje produkční aktivaci pravidel 2027.

## F6-30e-03 – profily, registrace a ochrana identifikátorů

Návrhové zásady jsou rozepsány v `docs/TAX-CONTEXT.md`, kapitola 11. Profil má stabilní identitu a append-only publikované verze; koncept je upravitelný, publikovaná verze a její vazby na registrace nikoliv. Deaktivace se provádí novou verzí. Registrace jsou samostatné identity a vazba na profil nese účel použití (`usage_code`).

Historie ověřování je append-only; aktuální stav na registraci je pouze projekce poslední relevantní události. `NOT_REQUIRED` patří do typované konfigurace pravidla, nikoliv do záznamu neexistující registrace.

DIČ a registrační identifikátory se nesmějí ukládat ani logovat v plaintextu. Návrh počítá s libsodium XChaCha20-Poly1305, náhodným nonce, verzovaným šifrovacím klíčem a odděleným HMAC-SHA-256 blind indexem. Klíče jsou mimo repozitář a databázi; chybějící klíč znamená fail-closed. `SensitiveDataProcessor` již rediguje VAT/DIČ, tax ID, TIN, registrační čísla a EORI včetně vnořených/camelCase klíčů a explicitních zápisů key=value; chování je pokryto testy.

**Stav:** návrhová specifikace F6-30e-03 je dokončena. Tabulky profilů, verzí, registrací, vazeb registrací a append-only ověřovací historie jsou implementovány migrací `2026-12-04-080000-tax-profile-registration-foundation.sql`. Log redakce, AEAD/HMAC primitiva, environment key provider/factory, Composer požadavek `ext-sodium` a transakční persistence registrací jsou implementovány a ověřeny. F6-30e-03e je dokončeno: zvláštní role `tax_identifier_revealer`, typovaný účel, opětovná kontrola aktivního účtu/oprávnění a transakční append-only audit jsou ověřeny CI runem `47364884572` i uživatelovým lokálním `check.bat` (`All active checks passed`). F6-30e-03f přidává řízený HMAC reindex přes `tax:registration:reindex-blind-index --limit=100`; CI run `47375040991` prošel (131 PHPT, migrace, PHPStan, CS-Fixer a Deptrac), lokální migrace a `check.bat` čekají. Reindex mění pouze HMAC blind index a jeho verzi; ciphertext, nonce a verze šifrovacího klíče zůstávají zachovány. Staré HMAC klíče se ponechávají, dokud nezbývá žádná registrace se starou verzí. Administrační UI pro odhalení DIČ zatím není součástí.

## F6-30e-04 – limit 10 000 EUR a volba místa zdanění

Návrhová pravidla a datový kontrakt jsou v `docs/TAX-CONTEXT.md`, kapitola 13. Limit se agreguje napříč všemi kanály jednoho prodávajícího a kalendářními roky; nejde o limit jednotlivé objednávky, trhu ani měny. Zahrnuje přeshraniční B2C TBE služby a relevantní intrakomunitární prodeje zboží odeslané ze státu usazení. Zboží ze skladu v jiném členském státě do limitu nevstupuje a podléhá běžnému cílovému pravidlu. ArgoMi musí přijmout ověřený externí souhrn TBE a dalších nezpracovávaných kanálů; neúplnost znamená ruční posouzení.

Specifikace odděluje datum uskutečnění dodání pro limit, daňový okamžik, datum objednávky a datum záznamu. Uchovává předchozí i aktuální rok, částky bez DPH, měnu, konverzní podklad, zdroj a korekční historii. Přesně 10 000 EUR limit nepřekračuje; při překročení během roku přechází na cílové zdanění dodání, kterým byl limit překročen, a následující relevantní dodání.

Od 1. 1. 2027 změna článku 59c směrnice (EU) 2025/516 stanoví, že registrace do Union OSS se považuje za uplatnění volby obecných pravidel místa plnění. Pravidlo je účinně verzováno a nesmí se použít zpětně na starší období.

**Stav:** F6-30e-04 je dokončeno jako návrhová specifikace. Bez DB migrací a aplikační implementace; právní konfigurace ČR/DE a přesná konverzní pravidla musí projít odborným ověřením ve F6-30e-05.

## F6-30e-05 – právní kontrola a omezení první verze

Průběžná právní kontrola je zaznamenána v `docs/TAX-CONTEXT.md`, kapitolách 13.9–13.12. Byly doplněny:
- omezení limitu na způsobilé dodavatele a výslovné ruční posouzení dodavatelů mimo EU, deemed suppliers a nejednoznačných případů;
- jednotný rozsah volby cílového zdanění pro TBE služby i způsobilé intrakomunitární prodeje zboží;
- daňový okamžik pro Union/Non-Union OSS od 1. 1. 2027 podle článků 63/65 a vyloučení národní odchylky podle čl. 66; německý návrh JStG 2026 výslovně vylučuje § 20 Istversteuerung pro § 18j/§ 18i;
- české pravidlo minimální závaznosti volby do konce druhého následujícího kalendářního roku a rozdíl proti německému znění;
- právní výjimky a scénáře, které první verze automaticky odmítá.

**Důležitá klasifikace příjemců:** limit není definován pouze běžným B2C/B2B rozlišením. Pravidla zahrnují také zákonem vymezenou skupinu 4 a příjemce podle článku 151 VAT Directive. První verze tyto zvláštní statusy automaticky nevyhodnocuje; pokud mohou ovlivnit souhrn, výsledek je ruční posouzení.

**B2B osvobození:** podporovaný scénář musí prokázat všechny podmínky článku 138 VAT Directive a národní úpravy: skutečný přesun zboží, oprávněného příjemce, platné DIČ sdělené dodavateli, správnou souhrnnou deklaraci a průkaznou evidenci. VIES je pouze vyhledávací rozhraní; jeho technická nedostupnost není neplatným DIČ. Samotné ověření DIČ není důkazem osvobození.

**Stav:** právní analýza je dokončený interní podklad založený na oficiálních pramenech, nikoliv závazný výklad správce daně. F6-30e-05a je HOTOVO; F6-30e-05b zůstává otevřeno pouze pro legislativní watch a kontrolu finálních českých a německých znění před implementací/produkční aktivací. K 3. 12. 2026 německý JStG 2026 (Bundesrat-Drucksache 693/26) čeká na Bundesrat a vyhlášení; jeho čl. 14 bod 8 navrhuje vyloučit § 20 Istversteuerung pro § 18j/§ 18i od 1. 1. 2027. Český sněmovní tisk 218 je stále v legislativním procesu. Union OSS od 1. 1. 2027 se řídí čl. 63/65; skutečná záloha na přesně identifikované plnění může zdanění vyvolat již při přijetí. Bez migrací a aplikačního kódu.

## Interní právní audit F6-30e-05

### Uzavření interní rešerše – platformní usnadnění

Interní rešeršní část F6-30e-05 byla dokončena pro první podporovaný obchodní model ArgoMi. Rozlišujeme vlastní prodej e-shopu od marketplace, který usnadňuje dodání třetího dodavatele. Právní test „facilitates“ vychází z čl. 5b prováděcího nařízení 282/2011; národní metodika Finanční správy uvádí indicie v podobě stanovení podmínek, účasti na platbě, objednávce nebo doručení a výjimky pro pouhé zpracování platby, inzerci a přesměrování. Rozšířený čl. 14a od 1. 1. 2027 vyžaduje zvláštní větev pro dodavatele neusazeného v EU a odpovídající typ zákazníka.

První verze ArgoMi nepodporuje marketplace třetích stran, dovoz/IOSS ani platformní deemed-supplier scénáře. Pokud se takový případ objeví, nesmí se zpracovat jako běžný vlastní prodej; musí skončit `MANUAL_REVIEW` nebo `TaxScenarioUnsupported`. Call-off stock je přechodná legislativní oblast: žádné nové zahájení po 30. 6. 2028 a konec přechodných případů 30. 6. 2029 podle směrnice; přesné české přechodné znění se ověří po vyhlášení tisku 218.

**Interní rešeršní výstup F6-30e-05:** HOTOVO. **Legislativní watch:** pokračuje do finálního vyhlášení české transpozice a německého JStG 2026; jde o externí časovou závislost, nikoli o nedokončenou rešerši. Žádné PHP, DB migrace ani runtime konfigurace TaxContext nevznikly.



Interní právní kontrola a její zdroje jsou souhrnně zaznamenány v `docs/TAX-CONTEXT.md`, kapitola 13.12. Potvrzuje oddělení místa zdanění, registrace a OSS reportingu; rozsah limitu 10 000 EUR; požadavky na B2B intrakomunitární osvobození; a časově verzovaná pravidla článků 59c a 66 od 1. 1. 2027.

K 3. 12. 2026 není německé JStG 2026 dokončeno (Bundesrat má jednat 18. 12. 2026) a česká transpozice 2027 musí být ověřena ve finálním znění. Interní rešerše není stanoviskem daňového poradce.

**Stav:** interní právní rešerše F6-30e-05a je dokončena. Otevřený zůstává pouze legislativní watch F6-30e-05b a závěrečné porovnání účinných národních znění ČR/DE pro rok 2027; nejde o nedokončenou interní rešerši. Písemné stanovisko daňového poradce není podmínkou pokračování. TaxPoint navíc vyžaduje doloženou daňovou metodu prodávajícího a případné povolení Istversteuerung. Žádné právně neověřené konfigurace se neaktivují.

## F6-30f-04 – typovaný objednávkový snapshot

- Api/Dto/TaxOrderSnapshotComponent je neměnná reprezentace jedné daňové komponenty s obecným sourceType ITEM/ADJUSTMENT a sourceId; Tax tak nezná databázové entity ani namespace Orders. Vynucuje právě jeden zdroj, kladné identifikátory, stabilní kódy, podporovanou roli plnění, nezápornou sazbu a přesnou rovnost netto + daň = brutto v integer minor units včetně kontroly přetečení.
- Api/Dto/TaxOrderSnapshot agreguje verzi kontraktu, trh, měnu, vstupní TaxContext snapshot, výsledek TaxResolution, komponenty a celkovou daň. Ověřuje součet daní komponent, jedinečnost čísla komponenty v rámci zdroje a JSON bezpečnost payloadu.
- toCanonicalJson() rekurzivně řadí asociativní klíče, zachovává pořadí seznamů a odmítá floaty, objekty a plaintext klíče VAT/TIN/DIČ/registrace/EORI v běžných snake_case i camelCase variantách. hash() vrací binární SHA-256 pro BINARY(32) nad kanonickým snapshotem včetně času vytvoření normalizovaného do UTC; hash je auditní otisk, nikoliv podpis ani náhrada přístupových práv.
- DTO zůstávají v Tax API a neodkazují na třídy modulu Orders. Transakční persistence a orchestrace se doplní v F9, až bude existovat skutečný Orders modul.
- Testy TaxOrderSnapshotComponent.phpt a TaxOrderSnapshot.phpt pokrývají vazbu zdroje, kódy, signed částky, přetečení, součty, kanonický hash a odmítnutí citlivých polí. CI run `47279623961` prošel včetně migrací, 119 PHPT, PHPStan, CS-Fixer a Deptrac; uživatel následně potvrdil lokální migrace a `check.bat`: `All active checks passed`. Kontrakt je HOTOVO; ukládací orchestrace zůstává až pro F9.

## F6-30e-03b – kryptografický základ registrací

- Infrastructure/Security/TaxRegistrationIdentifierProtector používá XChaCha20-Poly1305-IETF přes ext-sodium. Každé šifrování dostane náhodný 24bajtový nonce; associated data vážou ciphertext na PublicId registrace, scheme_code a issuing_country_code.
- ProtectedTaxIdentifier nese pouze ciphertext (17–144 bajtů), nonce, verzi šifrovacího klíče, 32bajtový HMAC-SHA-256 blind index a jeho verzi. Plaintext není součástí DTO.
- Šifrovací klíč má přesně 32 bajtů; samostatný HMAC klíč má nejméně 32 bajtů. Key ring podporuje více verzí a aktivní verzi pro nové zápisy. Chybějící klíč, chyba AEAD nebo neshoda blind indexu končí chybou bez fallbacku.
- Blind index je doménově oddělený HMAC nad schématem, zemí vydání a normalizovaným identifikátorem; nezahrnuje PublicId, aby bylo možné porovnávat duplicitní registrace v rámci stejného schématu a země. reveal() ověřuje AEAD i HMAC; starší verze klíčů lze číst, pokud zůstávají v key ringu.
- Vstup musí být předem normalizovaný scheme/country normalizátorem: uppercase ASCII, bez whitespace, 1–128 bajtů. Třída sama neodstraňuje znaky ani nemění významné nuly.
Kryptografický základ je doplněn o `TaxRegistrationKeyRing`, `EnvironmentTaxRegistrationKeyProvider` a `TaxRegistrationIdentifierProtectorFactory`; provider je explicitně registrován v DI a factory se načítá lazy. Runtime vyžaduje `ext-sodium`; auditované oprávněné reveal API i dávkový HMAC reindex jsou implementovány a pokryty testy.
- CI run `47103293295` prošel: 117 PHPT, PHPStan, CS-Fixer a Deptrac. Lokální `check.bat` uživatel potvrdil.

## F6-30e-03c – načítání klíčů z prostředí

- `TaxRegistrationKeyRing` je neměnný kontejner verzovaných šifrovacích a HMAC klíčů. Ověřuje neprázdné key ringy, formát verzí, přesnou délku AEAD klíče 32 bajtů, minimální délku HMAC klíče 32 bajtů a existenci aktivních verzí.
- `EnvironmentTaxRegistrationKeyProvider` načítá JSON mapy verzí z proměnných procesu a dekóduje pouze kanonické Base64. Proměnné: `ARGOMI_TAX_ENCRYPTION_KEYS`, `ARGOMI_TAX_ACTIVE_ENCRYPTION_KEY_VERSION`, `ARGOMI_TAX_BLIND_INDEX_KEYS`, `ARGOMI_TAX_ACTIVE_BLIND_INDEX_KEY_VERSION`.
- `TaxRegistrationIdentifierProtectorFactory` sestaví protector z key ringu. Provider je explicitně registrován v `config/services.neon`; factory se automaticky registruje podle suffixu `Factory`. Klíče se načítají až při vytvoření protector instance, takže běžný start aplikace nevyžaduje aktivní daňové registrace.
- Produkční tajemství musí být dodávána správcem tajemství/chráněnou konfigurací procesu. Nesmí být v Git repozitáři, Neon konfiguraci, databázi ani logu. Šifrovací a HMAC klíč musí být různé. Lokální testy používají pouze dočasné testovací klíče a obnovují původní prostředí.
- Příklad formátu (zástupné hodnoty, nikoli skutečné klíče): `ARGOMI_TAX_ENCRYPTION_KEYS={"enc-v1":"<base64-32-byte-key>"}`, `ARGOMI_TAX_ACTIVE_ENCRYPTION_KEY_VERSION=enc-v1`, `ARGOMI_TAX_BLIND_INDEX_KEYS={"index-v1":"<base64-key-at-least-32-bytes>"}`, `ARGOMI_TAX_ACTIVE_BLIND_INDEX_KEY_VERSION=index-v1`.
Otevřenou provozní volbou zůstává konkrétní adaptér secret manageru podle cílového hostingu. Současný environment provider je implementovaná hranice pro chráněnou konfiguraci procesu; klíče nesmějí být v repozitáři, Neon konfiguraci, databázi ani logu.

## F6-30e-03d – transakční persistence registrací

- Veřejné API tvoří `TaxRegistrationWriter` a metadata DTO `TaxRegistration`. DTO neobsahuje DIČ ani normalizovaný identifikátor; plaintext vstup přijímá pouze zapisovací operace a předá jej přímo kryptografické ochraně.
- `TaxRegistrationCommandService` zapisuje přes Nette Database Explorer a sdílený `Transaction`. Ukládá pouze ciphertext, nonce a verze klíčů spolu s HMAC blind indexem; počáteční stav je `PENDING`.
Kontrola duplicit počítá blind index pro každou dostupnou verzi HMAC klíče, takže zachytí starší záznamy, pokud je jejich klíč stále v key ringu. Unikátní databázový index zůstává poslední ochranou proti souběžnému zápisu se stejnou aktivní verzí. Řízený dávkový reindex je implementován samostatnou konzolovou operací a musí se spouštět pouze s koordinovaným provozním postupem.
- Při rotaci musí všechny zapisující instance používat stejnou aktivní HMAC verzi a zachovat předchozí klíče po dobu přechodu. Samotný řízený reindex starých záznamů je samostatný otevřený krok; smí se provést až s koordinovaným provozním postupem.
- Integrační test `TaxRegistrationCommandServiceIntegration.phpt` ověřuje šifrované uložení, metadata bez plaintextu a odmítnutí duplicity při přechodu z HMAC `index-v1` na `index-v2`. CI run `47282396746` prošel (120 PHPT, migrace, PHPStan, CS-Fixer a Deptrac); uživatel potvrdil lokální `All active checks passed`.

## Historie revizí

- **5.16 · 4. 12. 2026:** F6-30e-03e dokončeno po CI a lokálním ověření; F6-30e-03f implementuje obnovitelný dávkový HMAC reindex, append-only audit a databázovou bránu pro změnu indexu. CI run `47375040991` prošel (131 PHPT, migrace, PHPStan, CS-Fixer, Deptrac); lokální ověření čeká.

- **5.12 · 4. 12. 2026:** F6-30h-07-02 přidává vytváření/editaci konceptů přes `Admin:Tax`, CS/EN překlady, serverová oprávnění, Nette CSRF ochranu a auditní identitu ADMIN; interní konflikt domény je mapován na veřejnou API výjimku. CI run `47324761027` prošel (89 migrací, 128 PHPT, PHPStan, CS-Fixer, Deptrac); lokální ověření čeká.
- **5.11 · 4. 12. 2026:** F6-30h-06 uzavřeno po ověření append-only auditních událostí; doplněn první read-only administrační přehled `Admin:Tax`, oddělená oprávnění a databázové překlady CS/EN (F6-30h-07-01). CI run `47319267785` prošel včetně 128 PHPT a všech statických kontrol; lokální ověření čeká.

- **4.7 · 4. 12. 2026:** zahájeno F6-30g-02 – veřejné čtení účinné publikované verze profilu podle trhu, scénáře a data; doplněna query služba, DTO, fasáda a integrační test. CI čeká.

- **4.6 · 4. 12. 2026:** F6-30g-01 má úspěšné CI `47287288532` (121 PHPT, migrace, PHPStan, CS-Fixer, Deptrac); integrační test potvrzuje nezávislost profilu na měně trhu. Lokální `check.bat` čeká na pull.
- **4.5 · 4. 12. 2026:** API používá stabilní identitu `MarketContext + profileCode + versionNo`, nikoliv interní DB ID; předchozí CI `47286858231` ověřilo základní variantu.
- **4.4 · 4. 12. 2026:** veřejné čtení registrací přepracováno na stabilní identitu `MarketContext + profileCode + versionNo`; interní databázová ID nepřekračují hranici Tax. Nový CI běh čeká.
- **4.3 · 4. 12. 2026:** první verze F6-30g-01 měla úspěšné CI `47285786793` (121 PHPT, migrace, PHPStan, CS-Fixer, Deptrac); následně bylo API zpřesněno tak, aby nevyžadovalo interní DB ID.
- **4.2 · 4. 12. 2026:** lokální `check.bat` uživatelem potvrzen pro F6-30e-03d; krok uzavřen. Přidán bezpečný read kontrakt přiřazení registrací k verzi daňového profilu a jeho integrační test (F6-30g-01).
- **4.1 · 4. 12. 2026:** CI run `47282396746` ověřil transakční persistenci registrací (120 PHPT, migrace, PHPStan, CS-Fixer, Deptrac); lokální kontrola čeká na pull.
- **4.0 · 4. 12. 2026:** doplněna persistence registrací, bezpečné metadata DTO a kontrola duplicit napříč dostupnými HMAC verzemi; opraveny rozpory ve stavu F6-30e a duplicitní odkaz na registr právních zdrojů.
- **3.9 · 4. 12. 2026:** potvrzeno F6-30e-03c a F6-30f-04: CI run `47279623961` prošel včetně migrací a 119 PHPT; uživatel potvrdil lokální migrace a `check.bat`. Zpřesněn stav otevřených částí registrací a uzavřen snapshot kontrakt.
- **3.8 · 4. 12. 2026:** přidán versioned key ring, environment provider, protector factory a DI registrace; testy ověřují načítání, Base64, chybějící a neplatné klíče. CI run `47279623961` i lokální `check.bat` potvrzeny.

- **3.7 · 3. 12. 2026:** přidán kryptografický základ F6-30e-03b: XChaCha20-Poly1305, AAD, verzované key ringy, HMAC blind index a testy rotace/tampering; CI 47103293295 prošel (117 PHPT). DB/DI/SecretProvider zatím nejsou implementovány.

- **3.6 · 3. 12. 2026:** CI run 47101418446 úspěšně ověřil 116 PHPT, PHPStan, coding standard a Deptrac pro snapshot DTO. Lokální check.bat čeká na pull a potvrzení.

- **3.5 · 3. 12. 2026:** snapshot nyní zahrnuje povinný čas vytvoření normalizovaný do UTC a verzi omezenou rozsahem SMALLINT UNSIGNED; testy ověřují normalizaci času a jeho vliv na hash.

- **3.4 · 3. 12. 2026:** zpřesněna hranice Tax/Orders: snapshot komponenta používá obecný typ zdroje ITEM/ADJUSTMENT a sourceId; databázové sloupce objednávky mapuje až budoucí adapter Orders. Doplněna validace ULID skupiny a SQL délkových limitů.

- **3.3 · 3. 12. 2026:** přidán typovaný TaxOrderSnapshotComponent a agregát TaxOrderSnapshot s validací komponent, přesnou integerovou účetní kontrolou, kanonickým JSON a SHA-256; testy pokrývají invarianty a ochranu citlivých polí. CI čeká na dokončení.

- **3.2 · 3. 12. 2026:** doplněna implementace databázového daňového snapshotu objednávky a komponentního rozpadu F6-30f-02; CI run `47090704564` prošel včetně 114 PHPT, PHPStan, CS a Deptracu. Orders API zatím nevzniklo.
- **3.0 · 3. 12. 2026:** interní rešerše F6-30e-05 uzavřena pro vlastní e-shop; doplněno právní vymezení platformního usnadnění, výjimek a rozšířeného deemed-supplier pravidla od 1. 1. 2027. Legislativní watch ČR/DE pokračuje do vyhlášení konečných znění. Bez PHP/DB.

- **2.8 · 3. 12. 2026:** doplněna česká větev § 20a/§ 21, požadavek dostatečně určitého budoucího plnění pro zálohu, oddělení českého tax point od přeshraničního místa plnění a OSS/IOSS reportingu. Zpřesněn ověřitelný stav tisku 218; bez PHP/DB.

- **2.7 · 3. 12. 2026:** doplněn výklad čl. 66 odst. 2 pro Union/Non-Union OSS a německý návrh JStG 2026 vylučující § 20 Istversteuerung pro § 18j/§ 18i. Rozlišeny čl. 63/65 a přesně identifikované zálohy podle judikatury SDEU BUPA/FIRIN. Bez implementace.

- **2.6 · 3. 12. 2026:** doplněna daňová metoda prodávajícího do TaxPoint, rozdíly českých záloh a německé Soll-/Istversteuerung a požadavek na důkaz povolení podle § 20 UStG. Bez implementace.

- **2.4 · 3. 12. 2026:** přidán odkaz na podklad pro externí daňové stanovisko. Bez změny implementace.

- **2.3 · 3. 12. 2026:** doplněn souhrn interní právní kontroly F6-30e-05 a přesně vymezené externí podmínky pro uzavření. Bez změny implementace.

- **2.2 · 3. 12. 2026:** doplněn přímý odkaz na aktuální české znění § 64 o osvobození intrakomunitárního dodání.

- **2.1 · 3. 12. 2026:** doplněny podmínky a důkazní požadavky B2B intrakomunitárního osvobození, včetně správného souhrnného hlášení a zacházení s nedostupností VIES.

- **2.0 · 3. 12. 2026:** doplněna právní klasifikace příjemců podle skupiny 4 a článku 151 VAT Directive; neznámý status blokuje automatické vyhodnocení limitu.

- **1.9 · 3. 12. 2026:** doplněna právní kontrola F6-30e-05, omezení první verze, změna daňového okamžiku OSS a čekající národní transpozice ČR/DE.

- **1.8 · 3. 12. 2026:** doplněna specifikace agregace limitu 10 000 EUR, úplnosti externích zdrojů a účinné změny článku 59c od 1. 1. 2027.

- **1.7 · 3. 12. 2026:** doplněna návrhová specifikace profilových verzí, registrací, append-only ověřovací historie a ochrany citlivých daňových identifikátorů.

- **1.6 · 3. 12. 2026:** doplněna rozhodovací matice F6-30e-02 a zpřesněno oddělení místa zdanění od OSS reportingu.

- **1.5 · 3. 12. 2026:** doplněn odkaz a aktuální stav návrhové specifikace F6-30e; výslovně odlišena plánovaná architektura od implementovaného Tax API.

- **1.2 · 2. 12. 2026:** doplněn schválený návrhový směr pro daňové profily trhů, nezávislost měn a explicitní daňový kontext; bez tvrzení o implementaci.

- **1.1 · 1. 12. 2026:** doplněn konkrétní úspěšný CI run pro F6-04.
- **1.0 · 1. 12. 2026:** zavedeno verzování README a sjednocen popis dokončení F6-01 až F6-05 včetně dohledatelných výsledků CI a lokálního ověření.


## Podklad pro případné externí posouzení

`docs/TAX-ADVISOR-REVIEW.md` je volitelný podklad pro případné budoucí odborné posouzení; není podmínkou další práce. Aktuální právní rešerše a evidence zdrojů jsou vedeny v `docs/TAX-SOURCE-REGISTER.md`.

## Model více trhů a daňového kontextu – hranice a otevřené části

Tax je jediným vlastníkem daňových profilů, jejich verzí, registrací, klasifikace a výpočtu. Daňový výsledek se nebude odvozovat pouze z měny ani z data objednávky. Profilový read model již používá explicitní `MarketContext` a rozhodné kalendářní datum; typovaný katalog pravidel scénářů/jurisdikcí/režimů je uložen relačně a připínán k publikované verzi. Kompletní `TaxContext` resolver a právně ověřené aktivní konfigurace zůstávají otevřené. Nepodporovaný nebo nejednoznačný případ se musí odmítnout, nikoliv odhadnout.


### Vlastnictví v modelu více trhů

`Tax` vlastní daňové profily, jejich verze, registrace, daňový kontext, klasifikaci a výpočet. Identifikace trhu je vstupem z veřejného API modulu `Market`; `Tax` nesmí přebírat správu měn ani obchodní konfigurace trhu. Daňový profil není odvozován z kódu měny.


## F6-30f – objednávkový daňový snapshot

Daňový snapshot objednávky je vlastnictvím Orders; Tax dodává typovaný výsledek resolveru a jeho důkazní metadata přes veřejné API. Orders uloží neměnnou kopii kontextu a výsledku, nikoliv pouze FK na živou verzi profilu. Citlivá DIČ/registrace se do objednávky nekopírují v plaintextu.

Rozpad daně se ukládá po komponentách navázaných na konkrétní položku nebo úpravu objednávky. Každá komponenta zachová jurisdikci, režim, zacházení, klasifikaci, profil/verzi, pravidlo, TaxPoint, sazbu, základ, daň a brutto. Součet komponent musí odpovídat finančnímu snapshotu položky/úpravy a objednávky. Nulová sazba není dostatečná informace o typu daňového zacházení.

Historické objednávky bez původních právních vstupů se označí LEGACY_UNAVAILABLE; nevyrábíme zpětně fiktivní TaxContext. Nová objednávka se nesmí umístit bez COMPLETE snapshotu. Po uzavření jsou hlavička i komponenty neměnné; opravy se řeší samostatným dokladem/událostí.

**Stav:** F6-30f-01 až F6-30f-04 – návrhový kontrakt, databázový snapshot, integrační testy a veřejné neměnné DTO jsou dokončeny; CI i lokální migrace a `check.bat` byly potvrzeny. Databáze uchovává hlavičku i komponenty snapshotu a ochranné triggery. Orders aplikační API a transakční ukládací orchestrace patří do F9.
