# Daňový kontext a rozhodování Tax

**Stav:** návrhová specifikace a částečná implementace F6-30e · rozpracováno  
**Revize:** 5.13 · 5. 12. 2026  
**Vlastník:** modul `Tax`  
**Navazuje na:** `docs/ROADMAP.md`, `docs/ZAMER.md`, `app/Modules/Tax/README.md`

Tento dokument definuje cílový kontrakt daňového rozhodování a eviduje jeho skutečný implementační stav. Databázové základy trhů, profilů/verzí, registrací a objednávkového snapshotu existují. Kryptografická ochrana, environment key provider, transakční zápis, auditované reveal API a řízený HMAC reindex jsou implementovány a lokálně ověřeny. CI run `47498802037` ověřil 95 SQL souborů, obě databázové migrace, 132 PHPT, PHPStan, CS-Fixer a Deptrac; uživatel následně potvrdil aplikační i testovací migrace a `check.bat`: `All active checks passed`. Reindex nebyl spuštěn bez skutečných registračních dat. Publikační validační brána a technický typovaný katalog pravidel F6-30h-04 jsou dokončeny; samotné právní konfigurace a kompletní daňový resolver zůstávají otevřené.

## Auditní stopa profilu F6-30h-06

Migrace `2026-12-04-130000-tax-profile-audit-trail.sql` přidává append-only `tax_profile_audit_event`. Události mají typ, čas, profil, volitelnou verzi a registraci, typ aktéra a volitelného administrátora. JSON payload je omezen na objekt; aplikační kontrakt nesmí do něj ukládat DIČ, plaintext identifikátor, ciphertext, nonce ani blind index. Databázové triggery zakazují UPDATE a DELETE. Publikace zapisuje událost `PUBLISHED` ve stejné transakci jako změnu stavu verze. Příkazy konceptů a přiřazení registrací rovněž zapisují `DRAFT_CREATED`, `DRAFT_UPDATED`, `REGISTRATION_ASSIGNED` a `REGISTRATION_UNASSIGNED` ve stejné transakci. Příkazy konceptů i přiřazení/odebrání registrací nyní přijímají důvěryhodné ID přihlášeného administrátora a audit zaznamenává `actor_type=ADMIN` s FK na konkrétní účet; persistence ověřuje, že účet je aktivní. Publikace rovněž zaznamenává ověřeného administrátora. Před napojením administračního UI musí být předávání aktéra doplněno tak, aby změny správce nebyly chybně připisovány systému. Auditní historie musí být dostupná podle profilu/verze a nesmí umožnit zpětné přepisování.

## 1. Rozsah první podporované verze

Automatické rozhodování se v první verzi omezuje na:

1. Domácí B2C dodání zboží v ČR a Německu.
2. Přeshraniční B2C dodání zboží v EU včetně řádně nakonfigurovaného OSS.
3. B2B dodání zboží v EU pouze při splnění všech podmínek konkrétního podporovaného pravidla, zejména ověřeného DIČ a dostatečných důkazů.

Import/IOSS, zvláštní režimy, služby, elektronicky poskytované služby, řetězové obchody, třístranné obchody, skladování zboží v jiné zemi, více zapojených provozoven a další neověřené výjimky jsou mimo automatický rozsah. Musí skončit jako nepodporovaný scénář nebo požadavek na ruční posouzení. Nikdy se nesmí tiše použít běžná sazba ani nulová daň.

Tento rozsah není právním potvrzením každé konkrétní konfigurace. Před produkčním nasazením musí být scénáře a nastavení porovnány s právními předpisy účinnými pro dané datum, oficiálními správními pokyny a doloženými fakty skutečného obchodního modelu. Nejednoznačné nebo neúplné případy se nesmějí automaticky zpracovat.

## 2. Základní hranice odpovědností

- `MarketContext` identifikuje aktivní prodejní trh a povolenou měnu. Měna neurčuje daňovou jurisdikci.
- `TaxContext` popisuje fakta konkrétního plnění. Není to volba sazby ani volba libovolného daňového profilu.
- `Tax` vyhodnocuje podporovaný právní režim, vybírá platný profil/verzi, registraci a sazbu a vytváří výsledek s důvody a důkazy.
- Orchestrace obchodu dodává právně určené datum zdanitelného plnění a ověřené obchodní skutečnosti. Tax si nesmí dosazovat systémové dnešní datum.
- Katalogová/objednávková logika určuje obchodní vztah mezi hlavním produktem a jeho volbami. Tax nesmí považovat každý cenový řádek za samostatné plnění.
- Orders později uloží neměnný snapshot vstupů a výsledku; nesmí znovu dopočítávat historickou objednávku podle aktuální konfigurace.

Trh, země usazení prodávajícího, provozovna zapojená do dodání, země zahájení přepravy a země ukončení přepravy jsou samostatné údaje. Nesmějí se sloučit do jednoho obecného `countryCode`.

## 3. Vstupní kontrakt TaxContext

Navrhovaný `TaxContext` je neměnný vstupní snapshot. V PHP bude `final readonly class`; jeho kolekce budou rovněž neměnné a typované. Vstup se sestavuje aplikační orchestrací z důvěryhodných zdrojů, nikoliv přímo z HTTP formuláře.

| Část | Navrhovaný typ | Obsah |
|---|---|---|
| Trh | `MarketContext` | Aktivní trh a explicitně povolená měna |
| Prodávající | `SellerTaxPosition` | Země relevantního usazení a identita provozovny, která se účastní dodání |
| Dodání | `SupplyMovement` | Druh dodávky, země zahájení a ukončení přepravy |
| Zákazník | `CustomerTaxPosition` | Země zákazníka/doručení a doložený status B2C/B2B |
| Datum | `TaxPoint` | Rozhodné kalendářní datum a původ jeho určení |
| Plnění | `TaxableSupplyGroup` | Klasifikace samostatného, hlavního, vedlejšího nebo složeného plnění |
| Důkazy | `TaxEvidenceSet` | Odkazy na ověření DIČ, registrace, přepravy, OSS a limitu |

### 3.1 SellerTaxPosition

Musí oddělit:
- stát relevantního usazení prodávajícího;
- identitu hlavní provozovny;
- případnou stálou provozovnu;
- informaci, zda a jak se konkrétní provozovna účastní dodání;
- daňovou metodu prodávajícího pro každou relevantní jurisdikci a časový interval (ACCRUAL, CASH_RECEIPTS, UNKNOWN);
- právní titul a důkaz oprávnění k metodě, pokud je metoda podmíněna povolením správce daně.

Daňová metoda není odvozena z obratu, právní formy ani země trhu. Pro Německo vyžaduje CASH_RECEIPTS mimo jiné doložené povolení podle § 20 UStG a splnění jeho podmínek. Záznam musí být časově účinný a navázaný na konkrétní jurisdikci/registraci. Neznámá metoda nebo chybějící povolení znamená MANUAL_REVIEW.

První verze automatického výpočtu odmítne scénář s více potenciálně relevantními provozovnami, nejasným zapojením provozovny nebo neurčenou daňovou metodou. Pouhá země prodejního trhu není důkazem země usazení prodávajícího.

### 3.2 SupplyMovement

První verze podporuje fyzické dodání zboží. Vstup obsahuje:
- `SupplyKind` – v první verzi pouze `GOODS`;
- `dispatchCountry` – skutečná země zahájení přepravy;
- `arrivalCountry` – skutečná země ukončení přepravy;
- referenci na důkaz přepravy, pokud je pro zvolený režim vyžadován.

Země trhu ani země fakturační adresy nesmí automaticky nahradit zemi odeslání nebo doručení.

### 3.3 CustomerTaxPosition

Obsahuje zemi zákazníka a explicitní klasifikaci:
- `B2C`;
- `B2B`;
- `UNKNOWN`.

B2B status není odvozen pouze z vyplněného DIČ. Vyžaduje ověřený zákaznický status a důkazy odpovídající konkrétnímu režimu. Neznámý status se automaticky nepřeklopí na B2C ani B2B.

### 3.4 TaxPoint

Obsahuje:
- právně určené datum zdanitelného plnění;
- typ zdroje/události, ze které datum vychází;
- jurisdikci a verzi pravidla, podle kterého bylo datum určeno;
- referenci na účinnou SellerTaxAccountingPosition;
- případně referenci na obchodní událost a důkaz přijetí platby.

TaxPoint se nesmí určit bez znalosti daňové metody prodávajícího, pokud ji příslušná jurisdikce pro vznik daňové povinnosti rozlišuje. Tax nepoužívá `new DateTimeImmutable()`, systémové hodiny ani datum vytvoření košíku/objednávky jako náhradní datum. Chybějící, neověřená nebo rozporná daňová metoda či datum znamená neúplný kontext.

### 3.5 TaxableSupplyGroup

Daňová klasifikace se vztahuje na ekonomickou jednotku plnění, ne automaticky na každý cenový řádek.

Navržené vztahy položky:
- `MAIN_SUPPLY` – hlavní plnění;
- `ANCILLARY_TO_MAIN` – vedlejší plnění;
- `COMPOSITE_COMPONENT` – součást jediného složeného plnění;
- `INDEPENDENT_SUPPLY` – samostatné plnění;
- `UNCLASSIFIED` – neurčeno.

Skupina nese stabilní identifikátor a případnou vazbu na hlavní plnění. `UNCLASSIFIED` nesmí vést k automatickému výběru sazby. `product_option_value.tax_class_id` zůstává klasifikačním vstupem, nikoliv automatickým příkazem k samostatnému zdanění.

## 4. Důkazy a ověřovací stavy

### 4.1 Ověření DIČ

Navržený typ `VatNumberVerification` uchovává stav, stát vydání, normalizované DIČ, čas ověření, poskytovatele/službu, referenci požadavku a výsledek. Identifikátor nesmí být vypisován do běžných logů.

Stavy:
- `VALID` – ověření potvrdilo platnost;
- `INVALID` – ověření potvrdilo neplatnost;
- `PENDING` – ověření dosud neproběhlo;
- `UNAVAILABLE` – ověřovací služba nebyla dostupná;
- `MANUAL_REVIEW` – výsledek vyžaduje ruční posouzení.

Nedostupnost VIES není neplatné DIČ. Pro režim vyžadující ověřené DIČ není stav `UNAVAILABLE`, `PENDING` ani `MANUAL_REVIEW` dostatečným podkladem pro automatické B2B rozhodnutí. Historie ověření je append-only.

### 4.2 Registrace a OSS

Registrace je samostatná identita; země jejího vydání nemusí být zemí cílového trhu. OSS identifikace není automaticky lokální registrací pro všechna plnění.

Tax vybírá registraci podle profilu, režimu, účelu použití, země vydání a intervalu platnosti. Samotné přiřazení registrace k profilu nedokazuje její použitelnost pro konkrétní plnění. Nejednoznačná, neplatná nebo nedostatečně ověřená registrace blokuje automatické rozhodnutí.

### 4.3 Přiřazení registrace ke konceptu profilu

F6-30h-03 zavádí transakční správu vazeb `tax_profile_version_registration`. Veřejné API přijímá pouze `MarketContext`, stabilní kód profilu, číslo verze, veřejný ULID registrace a typovaný účel (`SELLER_VAT`, `OSS_IDENTIFICATION`, `INTERMEDIARY`, `FISCAL_REPRESENTATIVE`). Interní ID se řeší pouze v persistence vrstvě. Přiřazení i odebrání je dovoleno pouze pro `DRAFT`; databázové triggery zůstávají nezávislou ochranou publikovaných vazeb. Čtení vrací pouze bezpečná metadata a nikdy ciphertext, nonce, blind index ani plaintext identifikátoru. Stav `PENDING` lze přiřadit, ale sám o sobě nesplňuje budoucí validační bránu pro publikaci/automatické daňové rozhodnutí. Integrační test F6-30h-03 prošel v CI `47297551791` v rámci 125 PHPT testů; lokální kontrola čeká.

## 4.4 Důkaz přepravy

Důkazy o odeslání/doručení a jejich zdroj se uchovají jako reference na auditovatelný záznam. B2B režim, který vyžaduje důkaz přeshraniční přepravy, se nesmí povolit pouze na základě adresy zákazníka.

### 4.4 Limit 10 000 EUR a volba místa zdanění

Limit se nesmí předávat jako volné boolean `thresholdExceeded`. Jeho vyhodnocení musí být výsledkem samostatné služby nad evidovanými relevantními plněními a doloženými podmínkami. Evidence musí rozlišit aktuální a předchozí kalendářní rok, relevantní přeshraniční plnění a zákonnou metodu přepočtu do EUR.

Vyhodnocení musí zohlednit podmínky usazení prodávajícího a případnou platnou volbu zdanění v cílovém státě včetně její závaznosti. Limit není obecnou hranicí pro veškeré přeshraniční obchodování ani pro libovolné služby. Chybějící historická data nebo neověřená volba znamenají ruční posouzení.

## 5. Rozhodovací výsledek

Resolver vrací typovaný výsledek přes společný kontrakt `TaxResolution`. Nejednoznačnost a nepodporovaný scénář jsou běžné doménové výsledky, nikoliv výjimky používané pro řízení obchodního toku.

### 5.1 TaxDecision

Úspěšné rozhodnutí je neměnný objekt a obsahuje minimálně:
- identifikátor a kód rozhodovacího pravidla;
- druh daňového zacházení;
- zemi místa zdanění;
- rozhodné datum;
- identifikaci a verzi publikovaného daňového profilu;
- použitou daňovou třídu a sazbu, pokud je pro režim relevantní;
- použitou registraci a její účel, pokud je relevantní;
- odkazy na důkazy a verze jejich ověření;
- identifikaci skupiny plnění, ke které se rozhodnutí vztahuje.

Nulová sazba, osvobození, reverse charge a běžné zdanění jsou odlišná právní zacházení. Nesmějí být sloučena do jediného příznaku `isTaxFree`.

### 5.2 TaxReviewRequired

Vrací stabilní důvod, například chybějící důkaz, nedostupné ověření, nejednoznačnou registraci, nejasné místo plnění nebo neurčenou klasifikaci plnění. Neobsahuje odhadnutou sazbu, kterou by volající mohl omylem použít.

### 5.3 TaxScenarioUnsupported

Vrací stabilní kód nepodporovaného scénáře, například import/IOSS, službu nebo více relevantních provozoven. Volající nesmí pokračovat běžným výpočtem jako fallback.

Technická chyba infrastruktury (například nedostupná databáze) zůstává technickou chybou a nesmí se zaměnit za žádný z těchto doménových výsledků.

## 6. Navržené typy

Jména jsou návrhová; před implementací se ověří proti existujícím konvencím a třídám v modulu.

| Typ | Účel |
|---|---|
| `TaxContext` | Neměnný vstupní snapshot |
| `SellerTaxPosition` | Usazení a provozovna prodávajícího |
| `SupplyMovement` | Druh dodání a pohyb zboží |
| `CustomerTaxPosition` | Země a doložený B2C/B2B status |
| `TaxPoint` | Rozhodné datum a jeho zdroj |
| `TaxableSupplyGroup` | Hranice samostatného/složeného plnění |
| `TaxEvidenceSet` | Odkazy na ověřitelné důkazy |
| `VatNumberVerification` | Výsledek a historie ověření DIČ |
| `TaxResolution` | Společný výsledek resolveru |
| `TaxDecision` | Jednoznačné daňové rozhodnutí |
| `TaxReviewRequired` | Nutnost ručního posouzení |
| `TaxScenarioUnsupported` | Scénář mimo podporovaný rozsah |
| `TaxDecisionResolver` | Veřejný kontrakt pro vyhodnocení |

Enumy se zavedou až pro uzavřené množiny hodnot (např. `CustomerTaxStatus`, `SupplyKind`, `SupplyRelationship`, `VatVerificationStatus`, `TaxTreatment`, `TaxReviewReason`, `UnsupportedTaxScenario`). Kódy důvodů budou stabilní, lokalizované texty budou v databázových překladech.

## 7. Rozhodovací pořadí

1. Validace úplnosti a vnitřní konzistence vstupu.
2. Určení, zda jde o podporovaný druh dodávky a počet relevantních provozoven.
3. Určení B2C/B2B statusu z doložených skutečností.
4. Určení místa zdanění z pohybu zboží a použitelných pravidel.
5. U přeshraničního B2C vyhodnocení limitu a případné volby místa zdanění.
6. Výběr odpovídajícího režimu a registrace (včetně OSS, pokud je relevantní).
7. Výběr profilu a jeho verze platné pro rozhodné datum.
8. Výběr daňové třídy a sazby pro klasifikované plnění.
9. Vytvoření `TaxDecision` s auditovatelnými důvody a referencemi.

Volající nesmí dodat libovolnou sazbu ani vynutit profil, který neodpovídá ověřeným skutečnostem. Konfigurovatelnost se realizuje typovanými, verzovanými pravidly a daty profilu, nikoliv libovolným JSON nebo stovkami podmínek natvrdo v aplikační vrstvě.

## 8. Validační invarianty

- Měna je povolena v předaném MarketContext; z měny se neodvozuje země.
- Všechny země jsou validní ISO 3166-1 alpha-2 kódy.
- Země odeslání a doručení jsou explicitní a vzájemně konzistentní s typem pohybu.
- Rozhodné datum je explicitní a nesmí být nahrazeno aktuálním datem.
- B2B režim vyžaduje odpovídající zákaznický status, ověření DIČ a další důkazy konkrétního pravidla.
- OSS registrace musí být použitelná pro daný režim, období a účel.
- Daňový profil musí být publikovaný, povolený a účinný k rozhodnému datu.
- Překrývající se sazby/pravidla vedoucí k více výsledkům jsou chybou konfigurace; resolver nesmí vybrat první nalezený řádek.
- Neurčené složené/vedlejší plnění nesmí být automaticky rozděleno na samostatné daňové položky.
- Každý výsledek musí být zpětně vysvětlitelný z uložených faktů, verzí pravidel a důkazů.

## 9. Návaznost na F6-08

F6-08 zůstává rozpracováno. F6-08a–f jsou dokončeny; F6-08g1–g2 doplnily typovaný Tax model `TaxableSupplyGroup`, fail-closed posouzení a kompoziční adaptér, který načítá klasifikaci výhradně přes veřejné Catalog API. CI run `47512635466`, lokální migrace, `check.bat` a ověření administrace jsou potvrzeny. `UNCLASSIFIED` blokuje automatické pokračování a `COMPOSITE_COMPONENT` vyžaduje ruční posouzení. Výsledek posouzení zatím není součástí cenového ani objednávkového výpočtového toku; kompletní Tax resolver a právně ověřené konfigurace zůstávají otevřené. Legislativní watch F6-30e-05b pokračuje samostatně a blokuje produkční aktivaci neověřených pravidel, nikoliv bezpečnou implementaci.

## 10. Rozhodovací matice F6-30e-02

Rozhodovací matice popisuje hranice první verze. Nejde o univerzální právní engine pro všechny výjimky. Každé automatické rozhodnutí vyžaduje úplný `TaxContext`, účinný profil, sazbu a odpovídající důkazy.

| Scénář | Předpoklady | Místo / výsledek na straně prodávajícího | Chování |
|---|---|---|---|
| Domácí B2C zboží CZ | Odeslání i doručení v ČR, běžné zboží, známý tax point a klasifikace | ČR; příslušná česká sazba | Automaticky podporovat |
| Domácí B2C zboží DE | Odeslání i doručení v Německu, běžné zboží, známý tax point a klasifikace | Německo; příslušná německá sazba | Automaticky podporovat po aktivaci a úplné konfiguraci DE trhu |
| Domácí B2B zboží CZ/DE | Odeslání i doručení ve stejné zemi; doložený B2B status, ověřené DIČ a odpovídající profil | Země dodání; standardní domácí zacházení | Podporovat pouze standardní domácí režim při úplných podkladech; zvláštní domácí reverse charge a výjimky ručně |
| Přeshraniční B2C zboží EU – limit nepřekročen | Prodávající splňuje podmínku usazení pouze v jednom členském státě; relevantní souhrn za aktuální i předchozí rok nepřekračuje 10 000 EUR; žádná účinná volba cílového zdanění | Zpravidla stát zahájení přepravy | Automaticky podporovat pouze po ověření všech podmínek limitu a úplnosti evidence |
| Přeshraniční B2C zboží EU – limit překročen | Relevantní souhrn překročil 10 000 EUR nebo je účinná volba cílového zdanění | Stát ukončení přepravy | Zdanit v cílovém státě; OSS je reportingový režim, nikoliv podmínka vzniku místa zdanění |
| Přeshraniční B2C zboží EU – cílové zdanění bez OSS | Místo zdanění je v cílovém státě, ale OSS registrace není použitelná | Stát ukončení přepravy | Podporovat jen při doložené použitelné lokální registraci a nakonfigurovaném způsobu plnění povinností; jinak ruční posouzení/blokace |
| Přeshraniční B2B zboží EU | Zboží skutečně přepraveno mezi členskými státy; zákazník má ověřené DIČ vydané jiným členským státem; prodávající má použitelnou registraci a splňuje podmínky svého režimu; existují požadované důkazy přepravy a další zákonné podklady | Na straně prodávajícího může jít o osvobozené intrakomunitární dodání; pořízení se posuzuje na straně zákazníka v cílovém státě | Automaticky podporovat až po splnění všech konfigurovaných podmínek a odborném ověření; výsledek nesmí být zaměněn za běžnou nulovou sazbu |
| Přeshraniční B2B bez ověřeného DIČ nebo důkazů | DIČ neověřeno/neplatné/nedostupné, chybí důkaz přepravy nebo další povinný podklad | Nelze bezpečně potvrdit osvobození | Ruční posouzení; žádné automatické osvobození |
| Neznámý zákaznický status | Chybí spolehlivá klasifikace B2C/B2B | Neurčeno | Ruční posouzení |
| Nejasná země odeslání, více relevantních provozoven nebo zboží mimo EU | Skutečnosti neodpovídají podporovanému jednoduchému modelu | Neurčeno | Nepodporovaný scénář nebo ruční posouzení |
| Import/IOSS, služby, zvláštní režimy a ostatní výjimky | Mimo schválený rozsah první verze | Neurčeno | `TaxScenarioUnsupported` |

### 10.1 Význam limitu 10 000 EUR

Limit se vyhodnocuje na úrovni jedné osoby povinné k dani (prodávajícího), nikoliv jednotlivé objednávky, prodejního trhu, kanálu nebo měny košíku. Do souhrnu patří pouze:
- přeshraniční B2C TBE služby;
- intrakomunitární prodej zboží na dálku, který splňuje podmínky článku 59c; od 1. 1. 2027 musí být zboží pro započtení do limitu odesláno ze členského státu, ve kterém je prodávající usazen.

Nezapočítávají se běžné služby mimo TBE, domácí prodeje, prodej zboží ze skladu v jiném členském státě než státě usazení prodávajícího ani prodej dovezeného zboží. Zboží odeslané ze skladu v jiném členském státě se přesto posuzuje podle běžného pravidla místa ukončení přepravy; nejde o „příspěvek do limitu“. Samotné DIČ v jiném státě nedokazuje existenci stálé provozovny, ale skutečná vícečlenská usazení mohou nárok na limit vyloučit.

Podmínka limitu vyžaduje, aby prodávající byl usazen (nebo při absenci usazení měl bydliště/obvyklý pobyt) pouze v jednom členském státě a aby součet relevantních dodání bez DPH nepřekročil hranici v aktuálním ani předchozím kalendářním roce. Přesně 10 000 EUR hranici nepřekračuje; překročení nastává až hodnotou nad limitem. Pokud byl limit překročen již v předchozím kalendářním roce, výjimku nelze použít od začátku aktuálního roku. Pokud je překročen v průběhu aktuálního roku, obecné pravidlo místa zákazníka/doručení se použije od konkrétního dodání, kterým byl limit překročen, a na další relevantní dodání.

Prodejní systém nezná automaticky celý obrat prodávajícího. ArgoMi proto musí agregovat všechny relevantní kanály a přijímat ověřené externí podklady pro TBE služby nebo jiné prodeje, které sám nezpracovává. Externí souhrn musí mít období, kategorii plnění, stát, částku bez DPH, měnu, použitou konverzní metodu, zdroj, osobu odpovědnou za potvrzení a stav úplnosti. Neúplný, neodsouhlasený nebo rozporný souhrn znamená `MANUAL_REVIEW`, nikdy automatický předpoklad, že limit nebyl překročen.

Hranice 10 000 EUR a její ekvivalent v národní měně se nesmí odvozovat aktuálním kurzem měny košíku. Směrnice stanoví pro ekvivalent národní měny referenční kurz ECB k 5. 12. 2017. Konkrétní částku a měnu prahové hodnoty musí dodat právně ověřená konfigurace státu. Převod jednotlivých plnění v jiné měně do referenční částky je samostatná otázka a musí použít zákonem přípustnou metodu a dohledatelný kurzový podklad; systém nesmí použít vlastní dnešní kurz bez právního základu.

### 10.2 OSS není pravidlo místa zdanění

Resolver nejprve určí místo zdanění podle charakteru dodání, pohybu zboží, limitu a případné volby. Teprve poté se určí způsob vykázání a odvodu daně:
- OSS lze použít, pokud konkrétní plnění a registrace spadají do příslušného režimu;
- bez OSS může vzniknout povinnost lokální registrace v cílovém státě;
- chybějící OSS registrace nesmí změnit místo zdanění zpět na stát odeslání;
- OSS registrace sama o sobě nedokazuje, že konkrétní plnění do OSS patří.

### 10.3 B2B intrakomunitární dodání

Ověřené DIČ je nutná, nikoliv sama o sobě postačující podmínka. Resolver musí vyžadovat také skutečný pohyb zboží mezi členskými státy a další zákonné podklady podle nakonfigurovaného pravidla, včetně povinností prodávajícího. Výsledek na straně prodávajícího musí odlišit osvobozené intrakomunitární dodání od nulové sazby a od reverse charge u příjemce. Pokud chybí některá podmínka nebo důkaz, osvobození se automaticky nepřizná.

### 10.4 Zásady výběru profilu a sazby

- Místo zdanění určuje rozhodovací pravidlo; profil a sazba se vybírají až následně.
- Profil musí odpovídat trhu/daňové jurisdikci a scénáři, nikoliv pouze měně.
- Pro jednu kombinaci vstupních faktů, data a klasifikace musí existovat nejvýše jedno použitelné rozhodnutí.
- Chybějící nebo překrývající se profil, registrace, pravidlo či sazba vede k blokaci nebo ručnímu posouzení.
- Daňová třída zákaznické volby se použije až po určení skupiny zdanitelného plnění; sama nevytváří samostatné plnění.

## 11. Daňové profily, registrace a ochrana údajů (F6-30e-03)

Tato část uzavírá návrhové zásady pro životní cyklus konfigurace, identitu registrace, ověřovací historii a ochranu identifikátorů. Nejde o implementované tabulky ani služby.

### 11.1 TaxProfile a TaxProfileVersion

`TaxProfile` je stabilní identita konfigurace pro konkrétní trh a rozlišitelný daňový scénář. Kód profilu je unikátní pouze v rámci trhu. Jeden trh může mít více profilů pro různé režimy; resolver nesmí vybrat profil pouze podle země nebo měny.

`TaxProfileVersion` je verzovaný, typovaný obsah profilu:
- `version_no` se přiděluje monotónně v rámci profilu a nikdy se znovu nepoužije;
- `DRAFT` lze upravovat, publikovanou verzi nikoliv;
- publikace proběhne transakčně po validaci všech pravidel, sazebních vazeb a požadovaných registrací;
- `effective_from` je povinné před publikací;
- publikovaná verze obsahuje `published_at` a `published_by`; důvod změny a identita změnového požadavku se zaznamenají do auditu;
- účinnost končí dnem před začátkem následující publikované verze téhož profilu; koncept ani nepublikovaná verze interval neukončuje;
- deaktivace se provádí novou publikovanou verzí s `is_enabled = false`, nikdy úpravou již publikované verze;
- publikovanou verzi ani její vazby na registrace nelze smazat nebo přepsat.

Publikace musí zamknout identitu profilu, ověřit monotónnost verze, jednoznačnost `effective_from`, úplnost konfigurace a absenci nejednoznačných pravidel. Dvě verze téhož profilu nesmějí být účinné pro stejný den. Více profilů může být souběžně účinných, pokud se liší explicitním scénářem a resolver je umí jednoznačně rozlišit.

Zpětně účinná oprava nesmí přepsat starou publikovanou verzi. Vyžaduje novou auditovanou korekční verzi a samostatné rozhodnutí, zda a jak se opravují dosud neuzavřené obchodní případy. Historické objednávkové snapshoty se automaticky nepřepočítávají.

Pravidla profilu budou typovaná a relačně validovatelná. Libovolný JSON blob, PHP serializace ani spustitelné výrazy z administrace nejsou povoleny. Konkrétní katalog polí a relačních tabulek se uzavře v databázovém návrhu po F6-30e-05.

### 11.2 TaxRegistration – identita a životní cyklus

Registrace je samostatná identita, nikoliv atribut trhu nebo měny. Záznam minimálně rozlišuje:
- `scheme_code` – typ registrace/režimu;
- `issuing_country_code` – stát, který registraci vydal;
- šifrovaný normalizovaný identifikátor;
- interval platnosti `valid_from` / `valid_to` s inkluzivními hranicemi;
- aktuální stav ověření jako rychlou projekci poslední události.

Unikátnost se posuzuje podle schématu, státu vydání a bezpečného vyhledávacího otisku identifikátoru, nikoliv podle samotného zašifrovaného ciphertextu. OSS registrace může mít stát vydání odlišný od cílového trhu. Vazba na verzi profilu je N:M a nese explicitní `usage_code` (např. `seller_vat`, `oss_identification`, `intermediary`, `fiscal_representative`). Samotná vazba neprokazuje, že registrace platí pro konkrétní plnění.

Identita registrace se nemaže. Oprava identifikátoru nebo právně relevantních údajů vytvoří auditovanou náhradu/superseding záznam s vazbou na původní identitu; historické rozhodnutí zachová původní použitou identitu a její tehdejší důkazy. Změny vazeb na profily jsou dovoleny pouze v konceptu; po publikaci jsou neměnné.

Stavy ověření registrace:
- `PENDING` – čeká na ověření;
- `VERIFIED` – poslední důvěryhodné ověření potvrdilo platnost;
- `REJECTED` – poslední důvěryhodné ověření potvrdilo neplatnost;
- `SUSPENDED` – registrace je pozastavena nebo její použitelnost byla zpochybněna.

`NOT_REQUIRED` není stav neexistující registrace. Je to explicitní konfigurační požadavek profilu/pravidla, že pro konkrétní scénář není registrace vyžadována; musí mít typovaný důvod a nesmí vytvořit falešný řádek `tax_registration`.

### 11.3 Append-only historie ověření a změn

Každé ověření vytvoří novou událost, například `TaxRegistrationVerificationEvent`, s údaji:
- registrace a schéma ověření;
- výsledek a stabilní kód důvodu;
- čas požadavku a čas odpovědi;
- poskytovatel/zdroj a externí reference;
- aktér (systém, integrační služba nebo oprávněný administrátor);
- bezpečná metadata potřebná pro audit.

Událost je append-only. Oprava chybného záznamu se řeší novou korekční událostí s odkazem na původní událost, nikoliv editací historie. Aktuální `verification_status`, `verified_at` a `last_checked_at` na registrační identitě jsou pouze transakčně aktualizovanou projekcí poslední relevantní události; autoritativní audit je historie událostí.

Do historie se neukládá celý surový VIES/API response, pokud to není nezbytné a právně odůvodněné. Ukládají se pouze normalizované výsledek, potřebné důkazní atributy, poskytovatel a reference. Nedostupnost služby vytvoří událost `UNAVAILABLE`/technického výsledku, ale nikdy se nepřepíše na `REJECTED`. Pro B2B rozhodnutí je nutné ověření odpovídající konkrétnímu pravidlu a jeho časová platnost.

### 11.4 Ochrana identifikátorů při uložení

Čísla DIČ a dalších registrací jsou citlivé identifikátory. Prostý text se nesmí ukládat do databáze, logů, běžných DTO, exportů ani diagnostiky.

Závazný návrhový model je nyní částečně implementován v `Infrastructure/Security/TaxRegistrationIdentifierProtector` a `ProtectedTaxIdentifier`:
1. Scheme/country normalizátor je samostatná odpovědnost. Protector přijímá pouze předem normalizovaný uppercase ASCII identifikátor bez whitespace o délce 1–128 bajtů; nic automaticky neodstraňuje ani nemění významné nuly.
2. Šifrování používá libsodium XChaCha20-Poly1305-IETF, náhodný 24bajtový nonce a verzovaný 32bajtový klíč.
3. Associated data vážou ciphertext na PublicId (ULID) registrace, scheme_code a issuing_country_code.
4. Samostatný verzovaný HMAC-SHA-256 klíč vytváří 32bajtový blind index nad schématem, zemí vydání a normalizovaným identifikátorem. PublicId z indexu záměrně vynecháváme, aby bylo možné kontrolovat duplicity v rámci stejného schématu a země.
5. ProtectedTaxIdentifier nese ciphertext, nonce, verzi šifrovacího klíče, blind index a verzi HMAC klíče; neobsahuje plaintext. reveal() ověřuje AEAD i blind index a při chybě fail-closed.
6. Key ring umožňuje ponechat starší verze pro čtení a aktivní verzi pro nové zápisy. Řízený HMAC reindex je implementován jako samostatná dávková operace; před vyřazením starého HMAC klíče musí být ověřeno, že jej nepoužívá žádná registrace.
7. Plné číslo je dostupné pouze přes úzký auditovaný reveal kontrakt, chráněný samostatnou rolí `tax_identifier_revealer` a typovaným účelem. Administrační UI zůstává mimo tento podkrok.

Protector při konstrukci ověřuje dostupnost PHP rozšíření `ext-sodium` a při jeho absenci selže; Composer runtime requirement je již povinný. `EnvironmentTaxRegistrationKeyProvider` a `TaxRegistrationIdentifierProtectorFactory` jsou registrovány v DI; provider čte pouze proměnné prostředí procesu, není to přímý adaptér konkrétního secret manageru. Databázové tabulky registrací jsou vytvořeny migrací `2026-12-04-080000-tax-profile-registration-foundation.sql`; transakční zápis, auditované reveal a HMAC reindex jsou implementovány. Přímý adaptér konkrétního secret manageru zůstává odložen do volby cílového provozního prostředí. Šifrovací a HMAC klíče musí být oddělené, náhodné, mimo repozitář a databázi, dodané přes provozní správu tajemství. Chybějící nebo neplatný klíč znamená fail-closed; nikdy se nesmí přejít na plaintext.

Ciphertext nese verzi šifrovacího klíče a protector podporuje čtení starších verzí, pokud jsou jejich klíče v key ringu. F6-30e-03f mění pouze HMAC blind index; opětovné zašifrování ciphertextu je samostatná budoucí operace. Zálohy databáze a klíčů musí být chráněny a obnovitelné společně; samotná databázová záloha bez klíčů není použitelná.

### 11.5 Logování, oprávnění a auditní přístup

`SensitiveDataProcessor` nyní rediguje také klíče `vat_number`, `vat_id`, `tax_id`, `tax_identifier`, `tin`, `registration_number` a `eori`, včetně camelCase/prefix variant a vnořených polí v context/extra. Rediguje také explicitní zápisy klíč=hodnota v log message. Test `tests/Core/Logging/SensitiveDataProcessor.phpt` ověřuje DIČ/VAT, TIN, registrační čísla a EORI. CI run `47102127709` prošel (116 PHPT, PHPStan, CS-Fixer, Deptrac). Redakce je druhá ochranná vrstva; identifikátory se nesmějí vkládat do volného textu, výjimek ani jiných polí, jejichž název nelze rozpoznat.

Oprávnění se rozdělí minimálně na správu registrací, ověření/změnu stavu a zobrazení plného identifikátoru. Plné zobrazení bude výjimečné, auditované a nebude součástí běžného seznamu. Přístup k šifrovacím klíčům nemá administrační uživatel ani databázová role.

Doba uchování registračních údajů a důkazů se nastaví podle konkrétních zákonných účetních/daňových povinností a skutečného obchodního modelu; nesmí se svévolně odhadnout v kódu. Do skončení povinné doby uchování se nesmí odstranit důkazy potřebné pro obhajobu daňového zacházení.

### 11.6 Invarianty publikace a použití

- Publikovaná verze profilu a její vazby na registrace jsou neměnné.
- Registrace je použitelná pouze v intervalu platnosti a pro povolený `usage_code`.
- Stav `VERIFIED` musí pocházet z doložené události; administrátor nesmí ručně přepsat historii ověření.
- `PENDING`, `REJECTED`, `SUSPENDED` nebo nedostupná ověřovací služba nikdy nesplní požadavek na ověřenou registraci.
- `NOT_REQUIRED` patří do typované konfigurace pravidla, nikoliv do identity registrace.
- Jedna registrace může být použita ve více profilech jen přes explicitní N:M vazbu s účelem použití.
- Změna profilu, registrace, ověření nebo klíče nesmí zpětně změnit daňový snapshot již uzavřeného obchodního případu.
- Neúplná konfigurace, chybějící klíč, nejednoznačná registrace nebo neplatný interval znamenají blokaci/ruční posouzení; žádný plaintext ani výchozí sazba jako fallback.

#### Implementační stav F6-30h-04 – validační brána konceptu

`TaxFacade::validateProfileDraft()` vrací bezpečný výsledek s veřejným kódem profilu, číslem verze a seznamem stabilních blokujících kódů. Kontrola ověřuje, že profil/verze existují v explicitním `MarketContext`, verze je stále `DRAFT`, má datum účinnosti a důvod změny, její datum nekoliduje s již publikovanou verzí a každá přiřazená registrace je v den účinnosti platná a `VERIFIED`. Výstup neobsahuje interní DB ID ani registrační identifikátory.

**Implementační stav po F6-30h-04:** relační katalog nyní obsahuje `tax_jurisdiction_catalog`, `tax_regime_catalog`, `tax_scenario_rule_set` a vazební tabulky pro jurisdikce, režimy a požadované role registrací. Sada pravidel je verzovaná a po použití připnutá na konkrétní `tax_profile_version`; pravidla se neupravují zpětně. Publikační validátor načítá pouze tuto připnutou sadu a ověřuje podporovaný scénář, jurisdikce, režimy, povinné role a registrace. Chybějící pravidla, nepodporovaná kombinace nebo neúplná registrace znamenají fail-closed blokaci aktivního profilu. `OTHER` není automaticky publikovatelný režim. Migrace nezavádí žádná předstíraná právní data ani demo DIČ: tabulky zůstávají bez právně schválených konfigurací, takže aktivní publikace zůstává správně blokována, dokud nebudou dodána ověřená pravidla. CI run `47498802037` ověřil 95 SQL souborů, 132 PHPT, PHPStan, CS-Fixer a Deptrac; uživatel potvrdil lokální migrace a `check.bat`: `All active checks passed`.
#### Implementační stav F6-30h-05 – append-only publikace

`TaxFacade::publishProfileDraft()` provádí explicitní publikační příkaz. Transakční služba uzamkne koncept a jeho přiřazené registrace, uzamkne stav administrátorského účtu, ověří aktivní účet s rolí `admin`, znovu spustí validační bránu a provede podmíněný přechod `DRAFT` → `PUBLISHED`. Databázové triggery odmítají změnu/smazání publikované verze a změnu vazeb registrací; unikátní klíč chrání datum účinnosti. Publikace aktivního profilu bez typovaných pravidel zůstává blokována; lze publikovat pouze vypnutý profil, který resolver nepoužije k výpočtu. Publikační doklad neobsahuje interní DB identifikátory. CI run `47309117583` prošel; lokální kontrola čeká.


### 11.7 Implementační stav kryptografického základu (F6-30e-03b)

- `ProtectedTaxIdentifier` validuje ciphertext 17–144 bajtů, nonce 24 bajtů, HMAC 32 bajtů a verze klíčů.
- `TaxRegistrationIdentifierProtector` používá XChaCha20-Poly1305-IETF s AAD (registration PublicId + scheme + issuing country), náhodným nonce a odděleným HMAC-SHA-256 blind indexem.
- Test `TaxRegistrationIdentifierProtector.phpt` ověřuje náhodnost nonce, stabilitu indexu, oddělení schématu/země, poškozený ciphertext/index, změnu AAD, starší verze klíčů, rotaci aktivních klíčů a délkové hranice.
- CI run `47103293295` ověřil kryptografická primitiva: 117 PHPT, PHPStan, CS-Fixer a Deptrac. Databázové tabulky, DI key provider/factory, runtime požadavek `ext-sodium`, auditované reveal API a řízený HMAC reindex jsou implementovány v navazujících podkrocích.

### 11.8 Key ring a načítání tajemství (F6-30e-03c)

- `TaxRegistrationKeyRing` je immutable value object pro mapy verzí šifrovacích a HMAC klíčů. Ověřuje 32bajtové XChaCha klíče, nejméně 32bajtové HMAC klíče, neprázdné mapy a přítomnost aktivních verzí.
- `EnvironmentTaxRegistrationKeyProvider` načítá čtyři proměnné procesu: `ARGOMI_TAX_ENCRYPTION_KEYS`, `ARGOMI_TAX_ACTIVE_ENCRYPTION_KEY_VERSION`, `ARGOMI_TAX_BLIND_INDEX_KEYS` a `ARGOMI_TAX_ACTIVE_BLIND_INDEX_KEY_VERSION`. Mapy jsou JSON objekty verze → Base64 klíč; Base64 musí být kanonické. Jakákoliv chybějící nebo chybná hodnota znamená fail-closed.
- `TaxRegistrationIdentifierProtectorFactory` načte provider a vytvoří protector. Provider je registrován explicitně v DI; factory se vyhledá konvencí `*Factory`. Načítání je lazy – běžné sestavení kontejneru nevyžaduje daňové klíče, ale samotné použití ochrany bez všech čtyř proměnných selže.
- Procesní proměnné jsou transportní rozhraní, nikoliv vlastní secret manager. Produkční deployment musí hodnoty bezpečně injektovat z externí správy tajemství/chráněné konfigurace procesu. Klíče nikdy nepatří do repozitáře, Neon souborů, databáze nebo logů; šifrovací a HMAC klíč jsou nezávislé.
- Test `EnvironmentTaxRegistrationKeyProvider.phpt` ověřuje dvě verze každého klíče, aktivní verze, factory, chybějící proměnnou, chybný JSON/Base64, chybnou délku a chybějící aktivní verzi.
- Zbývá pouze případný přímý adaptér konkrétního secret manageru podle cílového provozního prostředí; žádný klíč nesmí být uložen v repozitáři, Neon konfiguraci ani databázi.

### 11.9 Transakční persistence registrací (F6-30e-03d)

- Veřejný kontrakt `TaxRegistrationWriter` přijímá normalizovaný identifikátor pouze pro zápis a vrací metadata DTO `TaxRegistration`; DTO neobsahuje plaintext, ciphertext ani blind index.
- `TaxRegistrationCommandService` používá Nette Database Explorer, sdílený aplikační kontrakt `Transaction`, generátor ULID a `TaxRegistrationIdentifierProtectorFactory`. Zápis je transakční a ukládá ciphertext, nonce, verze šifrovacího/HMAC klíče a blind index.
- Před vložením se kontrolují indexy vypočtené všemi dostupnými HMAC verzemi v key ringu. To zachytí identitu uloženou pod předchozí verzí, pokud je její klíč stále dostupný. Unikátní index databáze chrání souběžné vložení při stejné aktivní HMAC verzi.
- Pro bezpečný přechod klíčů musí všechny zapisující instance během nasazení používat stejnou aktivní HMAC verzi a současně držet předchozí klíče. Starý HMAC klíč se nesmí z key ringu odstranit, dokud reindex neprojde všemi registracemi a počet řádků mimo aktivní verzi nebude nulový.
- Test `TaxRegistrationCommandServiceIntegration.phpt` ověřuje uložení ciphertextu, absenci identifikátoru v návratovém DTO a odmítnutí duplicity po změně aktivní HMAC verze. CI run `47282396746` úspěšně ověřil migrace, 120 PHPT, PHPStan, CS-Fixer a Deptrac; uživatel potvrdil lokální `check.bat`: `All active checks passed`.

### 11.9.1 Řízený HMAC blind-index reindex (F6-30e-03f)

- Příkaz `tax:registration:reindex-blind-index --limit=100` zpracuje jednu dávku (limit 1–500); opakované spuštění pokračuje automaticky podle řádků, které ještě nepoužívají aktivní HMAC verzi. Není potřeba ukládat kurzor a přerušenou dávku lze bezpečně spustit znovu.
- Každá registrace se zpracovává samostatnou transakcí. Před změnou se ověří AEAD ciphertext i původní HMAC index; nová hodnota se vypočítá aktivním HMAC klíčem. Ciphertext, nonce a verze šifrovacího klíče se nemění a krátce držený plaintext se po výpočtu v kryptografické vrstvě vynuluje.
- Databázový trigger dovolí změnit pouze HMAC index a jeho verzi, a to pouze společně s novou append-only událostí `tax_registration_blind_index_reindex_event` navázanou na stejnou registraci a přesný přechod verzí. Událost ukládá jen ID registrace, předchozí/novou verzi a čas; neukládá plaintext, ciphertext, nonce ani hodnotu blind indexu. Auditní tabulka má triggery zakazující UPDATE/DELETE.
- Řádkový zámek před vložením auditu a podmíněná aktualizace chrání před souběžným workerem. Kolize unikátního indexu po přepočtu dávku bezpečně zastaví; konfliktní registrace se automaticky nepřepisuje a vyžaduje samostatné vyřešení duplicit.
- Bezpečné pořadí rotace: nejprve nasadit nový aktivní HMAC klíč na všechny zapisující instance a současně ponechat starý klíč; poté opakovat dávkový příkaz, dokud zbývající počet registrací mimo aktivní verzi nebude 0; až následně lze starý HMAC klíč odstranit z key ringu. Staré šifrovací klíče se řídí odděleně podle ciphertextů, které stále používají jejich verzi.
- CI run `47375040991` ověřil migrace, 131 PHPT, PHPStan, CS-Fixer a Deptrac; uživatel následně potvrdil lokální migrace i `check.bat`: `All active checks passed`.

### 11.10 Veřejné čtení přiřazených registrací (F6-30g-01)

- `TaxProfileRegistrationReader` je veřejný read kontrakt pro registrace přiřazené ke konkrétní verzi daňového profilu. `TaxFacade::findProfileRegistrations()` jej zpřístupňuje ostatním modulům. Volající předává ověřený `MarketContext`, veřejný kód profilu a číslo verze; interní číselná ID tabulek nepřekračují hranici Tax.
- `TaxProfileRegistration` vrací pouze veřejné ULID, schéma, vydávající zemi, účel použití, interval platnosti a stav/čas ověření. Používá enumy `TaxRegistrationUsage` a `TaxRegistrationVerificationStatus`.
- `TaxProfileRegistrationQueryService` nejprve vyhledá profil podle `MarketContext.marketId + profileCode` a jeho verzi podle `versionNo`, poté čte vazbu `tax_profile_version_registration` přes Nette Database Explorer. Interní DB ID zůstávají uvnitř Tax; volající moduly nemají přímý přístup k tabulkám. DTO nikdy neobsahuje DIČ, normalizovaný identifikátor, ciphertext, nonce ani blind index.
- Výsledek obsahuje i neověřené a pozastavené přiřazené registrace, aby volající mohl bezpečně rozlišit PENDING/REJECTED/SUSPENDED od VERIFIED. Samotné přiřazení ani stav VERIFIED ještě neznamená automatickou použitelnost: resolver musí dále zkontrolovat účel, zemi a interval pro konkrétní scénář.
- Integrační test `TaxProfileRegistrationQueryServiceIntegration.phpt` ověřuje více účelů, stavy, platnost, metadata, absenci citlivých polí a shodný výsledek pro CZK/EUR na stejném trhu. Finální varianta API s veřejnou identitou `MarketContext + profileCode + versionNo` má úspěšné CI `47287288532` (121 PHPT, migrace, PHPStan, CS-Fixer a Deptrac); uživatel následně potvrdil lokální migrace i `check.bat`: `All active checks passed`.

### 11.11 Veřejné čtení účinné verze profilu (F6-30g-02)

`TaxProfileVersionReader` poskytuje bezpečný read kontrakt pro výběr daňového profilu podle explicitního `MarketContext`, `scenarioCode` a kalendářního `effectiveDate`. `TaxFacade::findEffectiveProfile()` je veřejný vstup pro ostatní moduly.

- Identita profilu se hledá v rámci konkrétního trhu a scénáře. Pokud existuje více profilů se stejnou kombinací, čtení skončí chybou nejednoznačné konfigurace; nesmí se použít pořadí databázových řádků ani odhad podle měny.
- Kandidáty verzí jsou pouze řádky `PUBLISHED`. Koncepty (`DRAFT`) nemění účinnost a nikdy neuzavírají interval publikované verze.
- Účinná verze je poslední publikovaná verze s `effective_from <= effectiveDate`. Její konec je den před následující publikovanou verzí stejného profilu; bez další publikované verze je konec otevřený.
- Publikovaná verze s `is_enabled = false` ukončuje použití profilu od svého data účinnosti. Reader vrátí `null` a nesmí se vracet ke starší povolené verzi.
- `TaxProfileVersion` vrací pouze veřejný kód profilu/scénáře, číslo verze a interval účinnosti. Interní databázová ID a `ActiveRow` zůstávají uvnitř Tax.
- Integrační test pokrývá začátek a konec intervalu, ignorování draftu, vypnutí bez fallbacku a nejednoznačnost. CI run `47289846303` na commitu `236c1ca` prošel; ověřil 84 migrací na aplikační i migrační DB, PHPT, PHPStan, CS-Fixer a Deptrac. Uživatel potvrdil lokální `check.bat`: `All active checks passed`.

## 13. Rozhodné datum, limit 10 000 EUR a volba místa zdanění (F6-30e-04)

Tato kapitola definuje evidenci a vyhodnocení limitu a volby místa zdanění. Právní pravidla jsou časově verzovaná. Následující rozlišení zohledňuje právní režim do 31. 12. 2026 a změny článku 59c VAT Directive účinné od 1. 1. 2027. Národní transpozice a konkrétní konfigurace ČR/DE musí být před produkčním použitím ověřeny.

### 13.1 Oddělená data a časové osy

Systém nesmí zaměnit následující okamžiky:
- `orderCreatedAt` – vytvoření košíku/objednávky; není daňovým ani limitním datem;
- `paymentReceivedAt` – přijetí platby; může být relevantní pouze pokud konkrétní právní pravidlo určuje zdanitelné plnění nebo jeho okamžik podle zálohy;
- `supplyOccurredOn` – datum, kdy se dodání/služba považuje za uskutečněnou pro účely příslušného pravidla limitu;
- `taxPoint` – datum rozhodné pro vznik daňové povinnosti a výběr sazby podle konkrétního právního režimu;
- `recordedAt` – okamžik, kdy systém událost zapsal; slouží pro audit a opravy opožděných dat, ne pro změnu právního data.

Vstupní datum dodá orchestrace na základě typu plnění a účinného právního pravidla. Resolver ani agregátor nepoužívají systémové hodiny, datum objednávky nebo datum importu jako náhradní údaj. Pokud pravidlo pro limit a tax point používá odlišné časové okamžiky, uchovají se oba a jejich právní zdroj.

### 13.2 Událost započitatelná do limitu

Navržený neměnný `ThresholdSupplyEvent` obsahuje:
- identitu prodávající právnické/fyzické osoby pro účely DPH;
- stabilní ID původního plnění a případné opravované události;
- kategorii `INTRA_COMMUNITY_DISTANCE_GOODS` nebo `CROSS_BORDER_TBE_SERVICE`;
- stát usazení prodávajícího a stát odeslání zboží / stát zákazníka služby;
- právně relevantní datum uskutečnění;
- částku bez DPH, původní měnu a přesnou částku v referenční měně limitu;
- použitou konverzní metodu, zdroj kurzu a datum kurzu, pokud je konverze nutná;
- původ dat (ArgoMi, externí účetnictví, jiný prodejní kanál), důkaz a stav ověření;
- identitu odpovědné osoby nebo integračního zdroje.

Do limitu se započítá pouze událost splňující právní kategorii, status příjemce a podmínky země odeslání/usazení. Datový kontrakt proto uchovává také právní kategorii příjemce: běžná nepovinná osoba, zákazník ze zákonné skupiny 4, příjemce podle článku 151 VAT Directive nebo jiný typ. Skupina 4 zahrnuje za zákonných podmínek nepovinné právnické osoby, zemědělce v paušálním režimu, subjekty v režimu osvobození malých podniků a další osvobozené osoby. Prodej těmto skupinám nelze automaticky klasifikovat pouze podle příznaku B2C/B2B. První verze tyto zvláštní statusy automaticky nevyhodnocuje; pokud mohou ovlivnit souhrn, výsledek je `MANUAL_REVIEW`, dokud není k dispozici úplný právně klasifikovaný podklad. Události se agregují přes všechny trhy, měny, kanály a systémy stejného prodávajícího. Více právních subjektů se nesmí bez právního důvodu sloučit; naopak různé obchody téhož subjektu se nesmějí započítávat odděleně.

### 13.3 Výsledek agregace a překročení

Agregační služba nevrací boolean. Navržený typovaný výsledek `ThresholdAssessment` obsahuje:
- právní verzi pravidla a identitu prodávajícího;
- kalendářní rok uskutečnění a referenční měnu/limit;
- součet relevantních událostí za předchozí kalendářní rok;
- součet relevantních událostí za aktuální kalendářní rok před posuzovaným plněním;
- částku právě posuzovaného plnění;
- součet po jeho započtení;
- stav úplnosti a odsouhlasení vstupních dat;
- stav `NOT_EXCEEDED`, `CROSSED_BY_CURRENT_SUPPLY`, `ALREADY_EXCEEDED_PREVIOUS_YEAR`, `NOT_ELIGIBLE` nebo `MANUAL_REVIEW`;
- odkazy na zahrnuté/opravené události a důkazy.

Rozhodovací pravidla:
1. Pokud podmínka usazení pouze v jednom členském státě není splněna, limit se nepoužije.
2. Pokud předchozí kalendářní rok překročil limit, cílové zdanění se použije od prvního relevantního dodání aktuálního roku.
3. Pokud předchozí rok limit nepřekročil, ale součet aktuálního roku před plněním a právě posuzovaného plnění překročí limit, právě posuzované plnění je první v režimu cílového zdanění.
4. Pokud součet zůstane přesně na limitu nebo pod ním a neplatí volba cílového zdanění, zůstává pro relevantní dodání použitelná výjimka státu usazení.
5. Chybějící historická data, neuzavřené účetní období, neznámý stav dalších prodejních kanálů nebo nespolehlivá konverze vrací `MANUAL_REVIEW`.
6. Oprava či storno původního plnění vytvoří navázanou korekční událost; původní auditní událost se nemaže. Přepočet agregace musí být reprodukovatelný k okamžiku rozhodnutí a zároveň umožnit audit následné opravy.

Události se zpracovávají v právně relevantním pořadí podle data uskutečnění a stabilního pořadí zdroje. Pokud pořadí více plnění ve stejný den může změnit určení konkrétního plnění překračujícího limit a nelze je doložit, systém nesmí svévolně vybrat pořadí; vyžádá ruční posouzení. Rozhodnutí uložené k objednávce uchová přesný stav agregace, z něhož vycházelo.

### 13.4 Pravidla pro zahrnutí a vyloučení

| Událost | Zahrnout do limitu | Poznámka |
|---|---:|---|
| Přeshraniční B2C TBE služba | Ano | I když ji ArgoMi samo neprodává, musí být externě doložena |
| Intrakomunitární B2C prodej zboží odeslaného ze státu usazení prodávajícího | Ano | Pouze při splnění podmínek článku 59c |
| Intrakomunitární prodej zboží ze skladu v jiném členském státě | Ne | Místo zdanění je stát ukončení přepravy; limit se na tuto zásilku nepoužije |
| Prodej zboží v rámci jednoho státu | Ne | Domácí dodání |
| B2C služba, která není TBE | Ne | Mimo tento limit; může mít jiné místo plnění |
| Prodej dovezeného zboží / IOSS | Ne | Samostatný režim, mimo limit |
| B2B dodání zboží | Ne | Není intrakomunitární B2C distance sale |
| Vrácení, dobropis, storno | Korekce původní události | Zachovat auditní vazbu a právně správné období |

### 13.5 Volba cílového zdanění a závaznost

Volba cílového zdanění je samostatná právní skutečnost, nikoliv odvozený příznak limitu. Navržený `DestinationTaxOption` uchovává:
- identitu prodávajícího a právní základ volby;
- rozsah volby (relevantní dodání, nikoliv náhodně vybrané objednávky);
- způsob uplatnění: explicitní volba podle článku 59c nebo registrace v Union OSS, pokud ji účinná právní úprava považuje za uplatnění volby;
- datum oznámení/registrace, datum účinnosti a důkaz potvrzení;
- nejdřívější datum, kdy lze volbu ukončit, podle účinného práva;
- stav `PENDING`, `ACTIVE`, `EXPIRED`, `REVOKED` nebo `MANUAL_REVIEW`.

Systém nesmí mechanicky přičítat 24 měsíců. Pravidlo stanoví závaznost nejméně na dva kalendářní roky; přesné počítání období a účinný den se odvodí z konkrétního právního režimu a potvrzeného oznámení. Zpětné ukončení nebo zkrácení závazné volby není povoleno bez právně doložené výjimky.

**Změna od 1. 1. 2027:** podle článku 2 směrnice (EU) 2025/516 se za uplatnění volby podle článku 59c považuje registrace prodávajícího do zvláštního režimu Union OSS (hlava XII, kapitola 6, oddíl 3). Pro účinné období od tohoto data proto aktivní registrace Union OSS znamená použití obecných pravidel místa plnění a vzdání se použití limitní výjimky pro relevantní plnění. Tuto změnu je nutné v systému modelovat jako účinnou od data, nikoliv aplikovat zpětně na starší období. Samotné OSS není volbou pro IOSS ani Non-Union OSS; tyto režimy jsou mimo zde podporovaný scénář.

### 13.6 Právní verze a konfigurace

Pravidla limitu a volby musí být verzována podle data účinnosti a jurisdikce. Minimálně se rozliší:
- právní režim do 31. 12. 2026;
- režim od 1. 1. 2027 podle transpozice článku 2 směrnice (EU) 2025/516;
- případné budoucí změny od 1. 7. 2028, které jsou mimo první verzi a vyžadují samostatnou analýzu.

Konfigurace státu dodá právně ověřený limit, referenční měnu a případný ekvivalent v národní měně. Částka limitu se nesmí odvozovat z aktuální měny trhu. Konverze hodnot jednotlivých plnění, zaokrouhlení a okamžik kurzu musí být samostatně doloženy podle národních pravidel. Není-li konverze spolehlivá, výsledek je `MANUAL_REVIEW`.

### 13.7 Bezpečnostní a auditní invarianty

- Agregace patří k daňové identitě prodávajícího, ne k Market ID ani k zákaznickému účtu.
- Všechny relevantní kanály musí být pokryty; chybějící zdroj dat nikdy neznamená nulový obrat.
- Každá událost a externí souhrn mají zdroj, období, měnu, částku bez DPH, stav ověření a auditní identitu.
- Historické součty a rozhodnutí se nemažou; korekce se zapisují novými událostmi.
- Výpočet limitu je deterministický a reprodukovatelný k okamžiku konkrétního rozhodnutí.
- Aktivní Union OSS od 1. 1. 2027 se vyhodnotí jako uplatněná volba cílového zdanění podle příslušné právní verze.
- Žádný chybějící údaj, externí TBE souhrn, konverze nebo datum nesmí být nahrazen nulou, dnešním kurzem ani datem objednávky.

### 13.8 Právní podklady a časová účinnost

- [Směrnice Rady (EU) 2025/516 – české znění, článek 2 a změna článku 59c](https://eur-lex.europa.eu/eli/dir/2025/516/oj/ces): změny článku 59c se podle článku 6 použijí od 1. 1. 2027; členské státy mají transpoziční lhůtu do 31. 12. 2026.
- [Evropská komise – Explanatory Notes on VAT e-commerce rules, revize červenec 2026](https://vat-one-stop-shop.ec.europa.eu/document/download/774b31ca-03c6-4fb1-8209-9e447aeeb1e9_en?filename=Explanatory+Notes_revised_1Jan2027_0.pdf): oddíl 3.2.7 a 3.2.7a vysvětluje skladbu limitu, vyloučení zásob z jiného členského státu a dopad registrace Union OSS od 1. 1. 2027.
- [Evropská komise – Guide to the VAT One Stop Shop, revize červenec 2026](https://vat-one-stop-shop.ec.europa.eu/document/download/55f4ec9d-83e6-4942-9e8d-11d44c243087_en?filename=OSS+Guidelines_revised_1Jan2027_0.pdf): oddíl 9 o limitu a účinnosti volby; průvodce je nezávazné praktické vysvětlení, nikoliv právní předpis.
- [Směrnice 2006/112/ES – konsolidované znění k 14. 4. 2025](https://eur-lex.europa.eu/legal-content/EN/TXT/HTML/?uri=CELEX%3A02006L0112-20250414): článek 59c pro režim před změnami použitelnými od 1. 1. 2027.

- [Český zákon č. 235/2004 Sb., e-Sbírka – § 8, § 10i a § 64, znění k 1. 1. 2026](https://e-sbirka.gov.cz/sb/2004/235): současné české znění limitu a volby; § 8 odst. 4 stanoví závaznost nejméně do konce druhého kalendářního roku následujícího po roce rozhodnutí. § 8 odst. 2 uvádí národní ekvivalent 326 000 Kč.
- [Německý UStG – § 3c](https://www.gesetze-im-internet.de/ustg_1980/__3c.html) a [§ 18j](https://www.gesetze-im-internet.de/ustg_1980/__18j.html): současné znění pro prodej na dálku a Union OSS; § 3c odst. 4 stanoví závaznost volby nejméně na dva kalendářní roky.
- [Bundestag – JStG 2026, schválení 12. 11. 2026](https://www.bundestag.de/dokumente/textarchiv/2026/kw46-de-jahressteuergesetz-1232588): návrh obsahuje převod související úpravy do nového § 3f UStG. K 3. 12. 2026 nebyl dokončen legislativní proces; Bundesrat měl jednat 18. 12. 2026.
- [Bundesrat, Drucksache 693/26](https://dserver.bundestag.de/brd/2026/0693-26.pdf): znění zákona schválené Bundestagem a postoupené Bundesratu.
- [VAT Directive – článek 138](https://eur-lex.europa.eu/legal-content/EN/TXT/HTML/?uri=CELEX%3A02006L0112-20250414): osvobození intrakomunitárního dodání vyžaduje mimo jiné skutečný přesun zboží, oprávněného příjemce, platné DIČ sdělené dodavateli a splnění souvisejících výkazních povinností.
- [Německý UStG – § 6a](https://www.gesetze-im-internet.de/ustg_1980/__6a.html): německé podmínky intrakomunitárního dodání a povinnost prokázat jejich splnění.
- [Německý UStAE – důkazní povinnost § 6a](https://www.bundesfinanzministerium.de/Content/DE/Downloads/BMF_Schreiben/Steuerarten/Umsatzsteuer/Umsatzsteuer-Anwendungserlass/Umsatzsteuer-Anwendungserlass-31-12-2025.pdf?__blob=publicationFile&v=2#page=410): účetní a dokladový důkaz musí být společně jednoznačný a snadno ověřitelný.
- [Evropská komise – VIES](https://europa.eu/youreurope/business/finance-and-tax/vat/check-vat-number-vies/index_en.htm): VIES je vyhledávací rozhraní nad národními databázemi; dočasná nedostupnost ani neúplná synchronizace nejsou samy o sobě důkazem neplatnosti DIČ.

Nezávazné pokyny Komise se používají jako interpretační pomůcka. Před nasazením musí být ověřeno finální národní znění transpozice v ČR a Německu, zejména kurzová pravidla, vykazování volby, datum její účinnosti a návazné povinnosti.

### 13.9 Upřesnění rozsahu způsobilosti a volby

Limitní výjimka není obecný režim pro každého prodávajícího. Automatické vyhodnocení první verze je omezeno na prodávajícího usazeného pouze v jednom členském státě EU, bez dalšího relevantního usazení v jiném členském státě. Dodavatelé usazení mimo EU, dodavatelé s více relevantními usazeními, deemed suppliers a situace, kdy není jasné, kdo je pro konkrétní plnění dodavatelem, se odmítnou nebo předají k ručnímu posouzení. Samotné zahraniční DIČ není důkazem provozovny; skutečné usazení a fixed establishment jsou samostatná skutková a právní otázka.

Způsobilost konkrétního prodeje zboží musí ověřit i jeho právní typ. První verze automaticky nepoužije pravidla pro nové dopravní prostředky, zboží s instalací nebo montáží dodavatelem, režim použitého zboží/marže ani spotřební zboží. Tyto případy vyžadují samostatnou klasifikaci podle aktuálního práva a v první verzi skončí `MANUAL_REVIEW`. Obdobně se automaticky nezahrnou dodávky přes elektronické rozhraní, pokud může být za dodavatele považována platforma.

Volba cílového zdanění pod limitem se uplatňuje na obě kategorie, které tvoří limit – přeshraniční TBE služby i způsobilé intrakomunitární prodeje zboží. Nesmí být nastavena jen pro vybrané objednávky, trhy, měny nebo jen jednu z těchto kategorií. Pojem příjemce není omezen jen na běžného spotřebitele: směrnice zahrnuje i některé zákonem vymezené osoby ze skupiny 4 a příjemce podle článku 151. Jejich klasifikace musí být doložena; pokud ji systém neumí bezpečně určit, nesmí uzavřít limitní výpočet jako úplný. Evidence volby musí proto nést rozsah právní osoby a datum účinnosti, nikoliv seznam náhodně vybraných objednávek. Přesné trvání a ukončení volby je parametr účinného národního pravidla:
- Český § 8 odst. 4 stanoví trvání nejméně do konce druhého kalendářního roku následujícího po kalendářním roce, v němž bylo rozhodnutí učiněno; rozhodnutí se vztahuje také na § 10i.
- Německý aktuálně zveřejněný § 3c odst. 4 UStG používá formulaci nejméně dva kalendářní roky. Návrh JStG 2026 předpokládá od 1. 1. 2027 konsolidaci pravidla do nového § 3f UStG; k datu této revize ještě není dokončen legislativní proces (Bundesrat má jednat 18. 12. 2026). Produkční konfigurace Německa proto musí počkat na konečné znění ve Bundesgesetzblatt.

### 13.10 Daňový okamžik a zvláštní pravidlo OSS od 1. 1. 2027

`taxPoint` není odvozen z `supplyOccurredOn` bez ohledu na režim. Resolver musí nejprve určit, zda se pro plnění použije běžný režim, Union OSS, nebo jiný režim; poté vybere právní pravidlo okamžiku vzniku daňové povinnosti podle právní verze a typu plnění.

Od 1. 1. 2027 se pro dodání vykazovaná v Union OSS a Non-Union OSS neuplatní národní odchylky podle článku 66 odst. 1 VAT Directive. Použijí se obecná pravidla článků 63–65:
- běžné dodání zboží: daňový okamžik při uskutečnění dodání;
- úplná nebo částečná záloha: daňový okamžik při přijetí platby v rozsahu přijaté částky;
- souvislá/plnění po obdobích: zvláštní pravidla článku 64, pokud jsou pro konkrétní typ dodání použitelná.

Pro první verzi e-shopu je automatická podpora omezena na běžné jednorázové dodání zboží a zálohu, pokud je právně prokázána a správně spárována s konkrétním plněním. Souvislá plnění, zvláštní platby, poukazy, deemed-supplier transakce a nejednoznačné částečné úhrady se předají k ručnímu posouzení. Objednávka, expedice, doručení, fakturace a přijetí platby jsou oddělené události; jejich význam určuje konkrétní právní pravidlo, nikoliv technický stav objednávky.

### 13.11 Otevřené body právního ověření F6-30e-05

1. Po dokončení legislativního procesu ověřit konečné české znění transpozice směrnice (EU) 2025/516, zejména návaznost § 8 / § 10i, přechodná ustanovení a účinnost od 1. 1. 2027.
2. Po dokončení legislativního procesu ověřit konečné německé znění JStG 2026, zejména § 3f UStG, vypuštění § 3c odst. 4, účinnost a přechodná ustanovení.
3. Z primárních předpisů a oficiálních pokynů ověřit přesný okamžik uskutečnění domácího prodeje zboží a přijetí záloh v ČR/DE a při Union OSS, včetně účinnosti změny článku 66 od 1. 1. 2027. V Německu navíc zjistit, zda prodávající používá Sollversteuerung, nebo má povolenou Istversteuerung podle § 20 UStG; bez doložené metody nelze automaticky stanovit TaxPoint.
4. Z národních zákonů a oficiálních kurzových pravidel ověřit metodu převodu částek pro limit a národní ekvivalenty; pro ČR aktuální § 8 uvádí ekvivalent 326 000 Kč na základě kurzu ECB k 5. 12. 2017. Tato pevná prahová hodnota se nesmí zaměnit s přepočtem jednotlivých plnění pro účetnictví nebo daňový základ.
5. Zákonné zacházení s platformami/deemed suppliers, novými dopravními prostředky, instalovaným zbožím, maržovým režimem a spotřebním zbožím ověřit pro každou jurisdikci a datum. Do jednoznačného doložení je resolver odmítá automaticky zpracovat.
6. Ověřit evidenční požadavky a uchovávání dokladů podle závazných předpisů a oficiálních správních pokynů. Komise uvádí u OSS uchování záznamů po dobu 10 let; rozsah dat, počátek běhu a způsob dostupnosti musí být promítnuty do samostatného retenčního návrhu.
7. F6-30e-05 se uzavře po dokončení vlastní rešerše primárních zdrojů, ověření finálních národních znění a zpracování všech otevřených právních otázek. Písemné stanovisko daňového poradce není podmínkou pokračování; nejednoznačnost se řeší omezením automatické podpory, nikoliv odhadem.
8. U podporovaného B2B intrakomunitárního dodání ověřit všechny podmínky článku 138 včetně správného souhrnného hlášení, důkazu přepravy a ověřené identity skutečného příjemce. Samotné VIES ověření DIČ není úplným důkazem osvobození; technická nedostupnost VIES nesmí být zaměněna za neplatné DIČ.
9. Uzavřít přesný rozsah daňové metody prodávajícího pro domácí transakce a OSS. Pro Německo ověřit § 13 a § 20 UStG včetně povolení Istversteuerung a dopadu na zálohy; pro ČR § 20a a § 21 zákona o DPH včetně podmínky dostatečně určitého budoucího plnění. TaxPoint musí nést zdroj, jurisdikci a verzi pravidla.

### 13.12 Výsledek interní právní kontroly k 3. 12. 2026

Tato kontrola porovnala návrhové scénáře s unijními předpisy, aktuálním českým a německým právem, oficiálními metodikami a veřejně dostupnými legislativními dokumenty. Rešerše se opírá přednostně o EUR-Lex, e-Sbírku, Parlament ČR, Gesetze-im-Internet, Bundestag/Bundesrat a BMF. Jde o interní dokumentační a technickou analýzu, nikoliv o závazný výklad správce daně. Externí daňový poradce není podmínkou pokračování práce; neuzavřené právní otázky a chybějící obchodní fakta však zůstávají důvodem pro `MANUAL_REVIEW` a blokaci automatického zpracování dotčeného scénáře.

| Oblast | Ověřený závěr pro návrh | Závazné omezení ArgoMi |
|---|---|---|
| Domácí B2C zboží ČR | Obecná sazba je 21 % a snížená 12 %, s výjimkami podle zákona a příloh. | Sazby se nesmějí napevno zakódovat; publikovaná data musí být účinná pro datum plnění a konkrétní zboží. |
| Domácí B2C zboží Německo | Obecná sazba je 19 %, snížená 7 % pro zákonem vymezená plnění. | Klasifikace a sazby musí být verzované; samotná kategorie produktu nestačí bez právně schváleného mapování. |
| Přeshraniční B2C zboží EU | Obecně rozhoduje stát ukončení přepravy. Výjimka 10 000 EUR se uplatní jen při splnění všech podmínek článku 59c; limit je společný s relevantními TBE službami a sleduje aktuální i předchozí kalendářní rok. | Bez úplné evidence všech kanálů, správného statusu příjemce a ověřené způsobilosti prodávajícího žádné automatické použití výjimky. |
| Limit od 1. 1. 2027 | Směrnice (EU) 2025/516 upřesňuje, že započitatelný prodej zboží musí být odeslán ze státu usazení prodávajícího. Registrace do Union OSS se považuje za uplatnění volby cílového zdanění. | Pravidlo musí mít samostatnou právní verzi s účinností od 1. 1. 2027; žádná zpětná aplikace. |
| Německá transpozice 2027 | Aktuální UStG stále obsahuje § 3c odst. 4 a v obsahu označuje § 3f jako zrušený. Bundestag však 12. 11. 2026 schválil JStG 2026; oficiální tisk Bundesratu 693/26 z 27. 11. 2026 obsahuje v čl. 14 nové znění § 3f, vypuštění § 3c odst. 4 a výslovné pravidlo, že registrace do Union OSS se považuje za uplatnění volby. Čl. 35 odst. 5 návrhu stanoví účinnost čl. 14 od 1. 1. 2027. K 3. 12. 2026 ale ještě neproběhlo konečné schválení Bundesratem ani vyhlášení. | Pro období do 31. 12. 2026 používat aktuální vyhlášené UStG. Pravidla § 3f od 1. 1. 2027 evidovat pouze jako očekávanou legislativu, nikoliv jako účinné právo; aktivovat je až po kontrole konečného znění Bundesgesetzblatt. |
| Česká transpozice 2027 | Oficiální e-Sbírka k 3. 12. 2026 uvádí aktuální znění zákona č. 235/2004 Sb. od 1. 1. 2026 a budoucí znění od 1. 1. 2027 způsobené novelou č. 180/2026 Sb.; tato budoucí verze sama o sobě nedokládá kompletní transpozici ViDA. Vládní návrh k implementaci směrnice (EU) 2025/516 je veden jako sněmovní tisk 218. Oficiální historie PSP k 3. 12. 2026 uvádí první čtení 14. 7. 2026, projednání rozpočtovým výborem a doporučení schválit z 17. 9. 2026; návrh je stále v legislativním procesu a 3. 12. byly předloženy další pozměňovací návrhy. | Česká pravidla ViDA pro rok 2027 nesmí být označena za finálně transponovaná. Před jejich aktivací ověřit schválené znění, vyhlášení v e-Sbírce, přechodná ustanovení a účinnost. |
| B2B intrakomunitární dodání | Osvobození vyžaduje skutečný přesun zboží, oprávněného příjemce, jeho sdělené platné DIČ vydané jiným členským státem, souhrnné hlášení a důkazní dokumentaci podle příslušného práva. | VIES je pouze ověřovací zdroj DIČ, nikoliv důkaz celé transakce. Bez úplných podmínek se osvobození automaticky nepřizná. |
| OSS a daňový okamžik od 1. 1. 2027 | Nový článek 66 odst. 2 vyjímá plnění v Union OSS a Non-Union OSS z národních odchylek podle odstavce 1; rozhodují obecná pravidla článků 63–65. | Režim a jeho právní verze se musí určit před výpočtem tax point. Import/IOSS zůstává mimo automatický rozsah. |
| Volba cílového zdanění | Minimální doba je formulována jako dva kalendářní roky; český § 8 odst. 4 používá konkrétní konec druhého následujícího kalendářního roku. Německé aktuální znění § 3c odst. 4 a návrh § 3f pracují s formulací nejméně dva kalendářní roky. | Žádné univerzální přičítání 24 měsíců. Výpočet účinnosti a ukončení musí být konfigurován podle národního předpisu a potvrzeného oznámení. |

#### Uzavřená technická pravidla

1. **Místo zdanění, registrace a vykázání jsou tři oddělené otázky.** OSS zjednodušuje vykázání vybraných plnění; jeho absence nevrací místo zdanění do státu odeslání.
2. **Limit 10 000 EUR není limit pro všechny přeshraniční prodeje.** Jeho rozsah je přesně vymezen kategorií plnění, identitou prodávajícího, jeho usazením, příjemcem a skutečným směrem přepravy.
3. **Zahraniční DIČ samo neprokazuje stálou provozovnu.** Naopak skutečná další provozovna může změnit způsobilost k limitní výjimce.
4. **Částky limitu a částky plnění se nesmějí převádět stejným neověřeným kurzem.** Český zákon uvádí národní ekvivalent 326 000 Kč; způsob převodu jednotlivých plnění, zaokrouhlení a okamžik kurzu musí být samostatně potvrzeny.
5. **Sazby 21/12 % v ČR a 19/7 % v Německu jsou pouze obecné výchozí sazby.** Zákonné výjimky, osvobození, zvláštní sazby a produktová klasifikace nejsou odvoditelné jen z názvu nebo kategorie produktu.
6. **První verze odmítá** nové dopravní prostředky, instalaci/montáž, maržový režim, spotřební zboží, dovoz/IOSS, platformy s možným deemed-supplier režimem, více relevantních provozoven, nejasný status příjemce a další neklasifikované výjimky.
7. **Retence a audit** musí respektovat zvláštní desetiletou OSS evidenci, pokud je relevantní; přesný rozsah, počátek běhu a dostupnost záznamů se uzavřou samostatným retenčním návrhem.
8. **Obchodní fakta musí být doložena a pravidla ověřena z primárních zdrojů.** Zejména skutečné sídlo/usazení a provozovny prodávajícího, sklady a trasy zboží, sortiment a jeho zákonné klasifikace, zákaznické skupiny, registrace, všechny prodejní kanály, tax point a kurzová pravidla. Pokud oficiální prameny nebo dostupná fakta nedávají jednoznačný výsledek, automatické rozhodnutí se nepovolí. Externí poradce může být dodatečnou kontrolou, není však podmínkou pokračování vývoje.

#### Primární právní zdroje zkontrolované při auditu

- [VAT Directive – článek 59c a změny směrnice (EU) 2025/516](https://eur-lex.europa.eu/eli/dir/2025/516/oj/eng)
- [VAT Directive – články 63–66 a okamžik vzniku daňové povinnosti](https://eur-lex.europa.eu/legal-content/EN/TXT/HTML/?uri=CELEX%3A02006L0112-20250414)
- [Evropská komise – místo zdanění](https://taxation-customs.ec.europa.eu/taxation/vat/vat-directive/place-taxation_en)
- [Evropská komise – OSS a registrace](https://vat-one-stop-shop.ec.europa.eu/one-stop-shop/register-oss_en)
- [Česká e-Sbírka – zákon č. 235/2004 Sb., znění účinné od 1. 1. 2026](https://e-sbirka.gov.cz/sb/2004/235)
- [Česká Finanční správa – OSS](https://financnisprava.gov.cz/cs/mezinarodni-spoluprace/mezinarodni-spoluprace-a-dph/one-stop-shop-oss)
- [Německý UStG – § 3c](https://www.gesetze-im-internet.de/ustg_1980/__3c.html), [§ 6a](https://www.gesetze-im-internet.de/ustg_1980/__6a.html), [§ 12](https://www.gesetze-im-internet.de/ustg_1980/__12.html), [§ 18j](https://www.gesetze-im-internet.de/ustg_1980/__18j.html)
- [Bundesrat Drucksache 693/26 – návrh JStG 2026, zejména čl. 14 a § 3f UStG](https://dserver.bundestag.de/brd/2026/0693-26.pdf)
- [Nařízení (EU) č. 282/2011 – status zákazníka a důkazy](https://eur-lex.europa.eu/eli/reg/2011/282/oj)

**Výsledek F6-30e-05a k 3. 12. 2026:** interní rešeršní výstup pro první podporovaný obchodní model je dokončen a zdokumentován v kapitolách 13.9–13.16 a v registru zdrojů. Zahrnuje českou a německou větev, OSS/daňový okamžik, limit 10 000 EUR, B2B důkazy, platformní usnadnění a přechod call-off stock. Samostatný krok F6-30e-05b zůstává otevřen pouze jako legislativní watch: německý JStG 2026 čeká na Bundesrat a vyhlášení a český tisk 218 zůstává v legislativním procesu. Do ověření finálních národních znění se dotčená pravidla 2027 nesmějí produkčně aktivovat. Nejasné nebo fakticky nepodložené případy musí skončit jako `MANUAL_REVIEW`/`TaxScenarioUnsupported`. Externí stanovisko poradce není podmínkou.

### 13.13 Daňová metoda prodávajícího a rozhodný okamžik

Rešerše oficiálních národních zdrojů ukázala, že TaxPoint nelze vždy určit pouze podle okamžiku fyzického dodání a přijetí zálohy. Vstupem musí být také daňová metoda prodávajícího v relevantní jurisdikci.

#### Česká republika

- Podle § 20a zákona č. 235/2004 Sb. vzniká povinnost přiznat daň při dodání zboží ke dni uskutečnění zdanitelného plnění.
- Je-li před uskutečněním plnění přijata úplata, vzniká povinnost přiznat daň z přijaté úplaty ke dni jejího přijetí pouze tehdy, je-li budoucí plnění k tomuto dni známo dostatečně určitě.
- Dostatečná určitost vyžaduje alespoň znalost zboží/služby, sazby daně a místa plnění.
- Podle § 21 odst. 1 se dodání zboží považuje za uskutečněné dnem dodání nebo dnem přenechání zboží k užívání v zákonem stanoveném případě.
- Pro zálohu proto nestačí pouze fakt, že zákazník zaplatil. Systém musí doložit přiřazení platby ke konkrétnímu budoucímu plnění a splnění podmínek § 20a.

#### Německo

- § 13 odst. 1 UStG rozlišuje vznik daně při zdanění podle sjednaných částek (Sollversteuerung) a podle přijatých částek (Istversteuerung).
- U běžné Sollversteuerung vzniká daň zásadně v období, ve kterém bylo plnění uskutečněno; u zálohy/části ceny přijaté před uskutečněním plnění vzniká daň v rozsahu přijaté částky v období jejího přijetí.
- § 20 UStG umožňuje finančnímu úřadu na žádost povolit zdanění podle přijatých částek při splnění zákonných podmínek. Samotný obrat nebo právní forma povolení nedokládají.
- Zákonným výchozím režimem je Sollversteuerung; Istversteuerung je výjimka vyžadující povolení finančního úřadu. Administrační nastavení musí výslovně evidovat, zda účinné povolení existuje. Pro CASH_RECEIPTS je vždy vyžadováno doložené povolení a jeho interval účinnosti; neznámý stav povolení znamená MANUAL_REVIEW.
- Oficiální UStAE rozlišuje výklad Sollversteuerung, Istversteuerung záloh a vznik daně při zdanění podle přijatých částek (části 13.1, 13.5 a 13.6; verze k 13. 11. 2026).

#### Návrhový dopad pro TaxContext

Doplnit typovaný vstup SellerTaxAccountingPosition s těmito údaji:
- jurisdictionCountry;
- method: ACCRUAL, CASH_RECEIPTS nebo UNKNOWN;
- validFrom a validTo;
- authorizationRequired a stav doložení oprávnění;
- bezpečnou referenci na rozhodnutí/povolení správce daně, pokud je vyžadováno;
- identifikaci zdroje a právní verze.

Pozice se eviduje po jurisdikci a časovém intervalu, nikoliv globálně podle měny nebo prodejního trhu. Pro konkrétní transakci se použije pouze účinná a doložená pozice. TaxPoint nese odkaz na použitou verzi. Neznámá metoda, chybějící povolení nebo nevyřešený vztah k OSS znamená MANUAL_REVIEW; systém nesmí sám odhadnout, zda se použije okamžik dodání, nebo přijetí platby.

#### Povinné testovací scénáře před implementací

1. ČR: záloha přijatá před dodáním, budoucí zboží/sazba/místo jsou dostatečně určité.
2. ČR: záloha přijatá před dodáním, budoucí plnění není dostatečně určité – bez automatického předčasného zdanění.
3. DE: Sollversteuerung, dodání bez předchozí platby.
4. DE: Sollversteuerung, částečná záloha před dodáním.
5. DE: Istversteuerung s doloženým povolením podle § 20 UStG.
6. DE: tvrzená Istversteuerung bez doloženého povolení – MANUAL_REVIEW.
7. Union OSS od 1. 1. 2027: u dodávek v režimu postupovat podle článků 63 a 65; národní cash-accounting odchylku podle článku 66 nelze použít. Německý návrh JStG 2026 to výslovně promítá do § 13 odst. 1 bodu 1 písm. g) UStG. Skutečné zálohy podle článku 65 zůstávají samostatně posuzovány.
8. Změna metody v čase: rozhoduje metoda účinná pro relevantní plnění, ne aktuální nastavení při pozdější editaci.
### 13.14 Union OSS od 1. 1. 2027: vztah k německé Istversteuerung a zálohám

#### Závazné unijní pravidlo

- Směrnice Rady (EU) 2025/516 nahrazuje článek 66 VAT Directive. Nový čl. 66 odst. 2 písm. b) výslovně stanoví, že národní odchylka podle čl. 66 odst. 1 se nepoužije na dodávky v Union OSS podle hlavy XII kapitoly 6 oddílu 3, pokud dodavatel smí režim používat podle čl. 369b.
- Pro Union OSS od 1. 1. 2027 proto platí obecné okamžiky podle čl. 63 a 65 bez národní cash-accounting odchylky podle čl. 66. Evropská komise to výslovně potvrzuje v Explanatory Notes (červenec 2026), otázka v kap. 3.5, str. 54. Tyto poznámky jsou oficiální, ale nezávaznou metodikou; závěr stojí primárně na směrnici.
- Čl. 63: daň je zásadně splatná při uskutečnění dodání. Čl. 65 zůstává zachován: pokud je před dodáním přijata skutečná platba na účet, daň se stává splatnou přijetím platby a z přijaté částky.
- Záloha podle čl. 65 se vykládá úzce. Podle SDEU, C-419/02 BUPA Hospitals (zejména body 48–51), musí být při přijetí platby známy všechny relevantní údaje o budoucím plnění a zboží/služby musí být přesně identifikovány. Obecný kredit nebo vratná záloha na neurčitý budoucí výběr nestačí. Rozsudek C-107/13 FIRIN potvrzuje, že musí být také dostatečně jisté, že zdanitelné plnění nastane.

#### Německá národní transpozice – JStG 2026

- Aktuální zveřejněný § 13 odst. 1 bod 1 písm. g) UStG zatím uvádí, že u § 18j (Union OSS) zůstává písmeno b) nedotčeno; písmeno b) odkazuje na zdanění podle přijatých částek podle § 20 UStG.
- Bundestag dne 12. 11. 2026 schválil JStG 2026; Bundesrat-Drucksache 693/26 z 27. 11. 2026 v čl. 14 bodu 8 navrhuje změnit u § 13 odst. 1 bodu 1 písm. f) a g) formulaci „Buchstabe b bleibt unberührt“ na „Buchstabe b findet keine Anwendung“. Tím se výslovně vyloučí § 20 Istversteuerung pro Union OSS (§ 18j) i Non-Union OSS (§ 18i).
- Článek 35 odst. 5 návrhu stanoví účinnost článku 14 od 1. 1. 2027. K 3. 12. 2026 však návrh ještě čeká na Bundesrat (lhůta 18. 12. 2026) a vyhlášení. Jde o konkrétní návrh transpozice, nikoliv k tomuto datu o účinné německé znění.
- Pokud bude návrh přijat a vyhlášen v této podobě, domácí německý prodej mimo OSS může nadále používat řádně povolenou Istversteuerung podle § 20 UStG, ale dodávky vykazované přes Union OSS budou mít pro okamžik vzniku daně vlastní režim podle čl. 63/65. Povolení § 20 se nesmí přenášet na OSS transakce.

#### Návrhová pravidla ArgoMi

1. Resolver nejprve určí právní režim konkrétního plnění (domácí režim, Union OSS, Non-Union OSS, IOSS nebo deemed-supplier platforma); teprve poté vybere pravidlo TaxPoint.
2. Pro německé domácí zdanitelné dodání mimo OSS zůstává relevantní účinná a doložená SellerTaxAccountingPosition; CASH_RECEIPTS vyžaduje povolení podle § 20 UStG.
3. Pro Union OSS od 1. 1. 2027 se metoda § 20 Istversteuerung nepoužije. Běžné dodání se posoudí podle čl. 63; platba přijatá před dodáním podle čl. 65, pokud jsou budoucí dodávka a zboží přesně identifikovány a plnění je dostatečně jisté.
4. Nezaměňovat skutečnou zálohu podle čl. 65 s běžnou úhradou pohledávky po dodání. U druhé situace nemá datum přijetí platby odsunout okamžik zdanění v Union OSS.
5. Platformní deemed-supplier dodání a IOSS jsou zvláštní režimy s vlastními pravidly (čl. 66a a 369n); nejsou součástí tohoto pravidla pro běžný Union OSS prodej vlastním e-shopem.
6. Pro rok 2026 a starší období je nutné použít tehdy účinné právo a přechodná pravidla. Pravidlo od 1. 1. 2027 se nesmí zpětně aplikovat.
7. Pokud není jasné, zda platba představuje zálohu na přesně určené zboží, zda se prodej skutečně kvalifikuje do Union OSS, nebo zda jde o platformní/IOSS transakci, výsledek je MANUAL_REVIEW.

#### Povinné testovací scénáře

- DE domácí B2C mimo OSS, povolená Istversteuerung: běžná úhrada po dodání – daň podle přijaté platby v rozsahu povolení.
- DE Union OSS od 1. 1. 2027, prodej bez zálohy: daň podle uskutečnění dodání, nikoliv podle pozdější úhrady faktury.
- DE Union OSS od 1. 1. 2027, identifikovaná záloha před dodáním: daň při přijetí zálohy v rozsahu přijaté částky, pokud jsou splněny podmínky čl. 65.
- DE Union OSS od 1. 1. 2027, obecný zákaznický kredit bez určeného zboží: bez automatického zdanění podle čl. 65; vyžadovat klasifikaci platby.
- DE Union OSS 2026: nepoužít automaticky pravidla účinná od 1. 1. 2027; ověřit dosavadní národní odchylku a skutečný režim.
- IOSS a deemed supplier platforma: oddělené testy podle vlastních pravidel chargeability; nesdílet bez rozlišení Union OSS resolver.
### 13.15 Česká republika: § 20a/§ 21, OSS a stav transpozice ViDA

#### Aktuální účinné právo – domácí české plnění

- Oficiální e-Sbírka a aktuální znění zákona č. 235/2004 Sb. potvrzují pro období 1. 1. až 31. 12. 2026 znění § 20a a § 21 popsané níže. Znění je nutné znovu vybrat podle skutečného data plnění; tento odstavec není univerzálním pravidlem pro všechny státy, ve kterých může být místo plnění.
- Podle § 20a odst. 1 vzniká povinnost přiznat daň ke dni uskutečnění zdanitelného plnění. Podle § 21 odst. 1 je u dodání zboží rozhodným dnem den dodání, případně zákonem vymezený den přenechání zboží k užívání.
- Přijme-li dodavatel před uskutečněním plnění úplatu, vzniká podle § 20a odst. 2 povinnost přiznat daň z přijaté úplaty ke dni jejího přijetí, ale pouze tehdy, je-li budoucí zdanitelné plnění v tento den známo dostatečně určitě.
- § 20a odst. 3 stanoví minimální obsah dostatečné určitosti: musí být známo dodávané zboží nebo služba, sazba daně a místo plnění. Jde o kumulativní podmínky; samotná existence platby, objednávky nebo zákaznického kreditu nestačí.
- U variabilních objednávek s neurčeným zbožím, neuzavřenou klasifikací sazby nebo nevyřešeným místem plnění nesmí systém automaticky označit přijatou částku za zdanitelnou zálohu. Výsledek je MANUAL_REVIEW, dokud nejsou podmínky doloženy.
- Český § 20a/§ 21 se použije pouze tehdy, pokud je místo plnění v tuzemsku a dané plnění spadá pod český zákon. U přeshraničního prodeje s místem plnění v jiném členském státě musí TaxPoint vycházet z příslušného práva cílového státu a relevantního unijního pravidla; české sídlo prodávajícího samo o sobě nepřenáší český § 20a do cizí jurisdikce.

#### OSS – praktické vymezení

- Finanční správa potvrzuje, že Union OSS je dobrovolný způsob přiznání a odvodu vybraných přeshraničních B2C plnění v členském státě identifikace. OSS samo o sobě neurčuje, zda a kde vzniká místo zdanění; je nutné nejprve určit právní režim a stát spotřeby.
- Finanční správa rozlišuje režim Unie, dovozní režim IOSS a režim mimo Unii. Pro první automatickou verzi ArgoMi zůstává IOSS mimo podporovaný rozsah; nesmí být zaměněn s běžným Union OSS.
- Vybraná plnění přiznávaná v OSS/IOSS se podle aktuální informace Finanční správy vykazují také jako souhrnný údaj v tuzemském přiznání k DPH na řádku 24. Jde o vykazovací povinnost, nikoliv o změnu místa plnění nebo tax point.

#### Česká transpozice ViDA – legislativní stav

- Vládní návrh sněmovního tisku 218 provádí první část směrnice (EU) 2025/516 s plánovanou účinností od 1. 1. 2027; oficiální stenozáznam prvního čtení uvádí zejména úpravy OSS, rozšíření pravidel pro elektronická rozhraní a omezení režimu skladu.
- Při této rešerši se podařilo ověřit oficiální historii tisku PSP, jejíž zobrazený stav je k 26. 10. 2026: první čtení proběhlo 14. 7. 2026, rozpočtový výbor vydal doporučující usnesení 17. 9. 2026 a návrh byl veden ve druhém čtení / zařazen na pořad 34. schůze. Stránka neposkytla ověřitelný pozdější stav k 3. 12. 2026. Proto zde netvrdíme, že návrh byl k 3. 12. schválen, ani že byly k tomuto datu předloženy konkrétní pozměňovací návrhy; legislativní stav je nutné znovu ověřit přímo v PSP.
- Návrh zákona není účinné právo. Před zapnutím českých pravidel ViDA od 1. 1. 2027 je nutné porovnat finální schválené a vyhlášené znění v e-Sbírce, včetně pozměňovacích návrhů, přechodných ustanovení a přesných dat účinnosti. Do té doby zůstává česká transpozice otevřeným bodem F6-30e-05.

#### Návrhový dopad pro ArgoMi

1. TaxPoint musí nejprve znát zemi místa plnění a právní režim; teprve poté načte národní pravidlo pro datum dodání a zálohu.
2. Pro domácí české plnění v období, kdy je účinné uvedené znění, musí být záloha zdaněna při přijetí pouze při splnění všech podmínek § 20a odst. 2 a 3.
3. Přijatá platba bez konkrétního zboží, sazby nebo místa plnění není automaticky zdanitelnou zálohou.
4. U přeshraničního B2C prodeje nelze automaticky použít české § 20a/§ 21 jen proto, že prodávající sídlí v ČR nebo vede účetnictví v ČR.
5. OSS/IOSS reporting se modeluje odděleně od místa plnění, právního tax point a národní deklarace.
6. Verze pravidel pro 2027 se nesmí aktivovat podle parlamentního návrhu; aktivace vyžaduje kontrolu vyhlášeného zákona.

#### Povinné testovací scénáře

- CZ domácí B2C: úplata přijata před dodáním, zboží, sazba a místo plnění jsou známy – tax point z přijaté částky ke dni přijetí.
- CZ domácí B2C: obecný kredit bez určeného zboží – žádné automatické zdanění zálohy.
- CZ domácí B2C: zboží je určeno, ale sazba nebo místo plnění nejsou spolehlivě určeny – MANUAL_REVIEW.
- CZ prodávající, B2C dodání s místem plnění v DE přes Union OSS – český § 20a se nesmí použít jako národní pravidlo tax point.
- OSS/IOSS vykazování: samostatné rozlišení režimu a souhrnného řádku 24 českého přiznání.
- Transpozice ViDA 2027: testy se spustí proti finálnímu vyhlášenému znění a správné časové verzi, nikoliv proti sněmovnímu tisku 218/0.

### 13.16 Česká transpozice ViDA – aktualizace legislativního stavu k 3. 12. 2026

#### Oficiální stav sněmovního tisku 218

- Oficiální historie Poslanecké sněmovny byla při kontrole dne 3. 12. 2026 aktualizována a výslovně uvádí „Stav projednávání ke dni: 3. prosince 2026“. Tisk 218 je zařazen na pořad 37. schůze od 24. 11. 2026; současně je navrženo projednávání na 38. schůzi od 3. 12. 2026. Tisk tedy zůstává v legislativním procesu, není schváleným ani vyhlášeným zákonem.
- Historie nyní eviduje tři písemné pozměňovací návrhy podané 3. 12. 2026:
  - č. 2647, Lucie Sedmihradská, dokument 31647-47861.docx, 08:20:43. Stránka PSP neuvádí popis; věcný obsah se z dostupného metadata nedá bezpečně určit.
  - č. 2655, Patrik Pařil, dokument 31655-47868.docx, 09:13:04. Metadata jej popisují jako legislativně-technický návrh / úpravu účinnosti. Konkrétní rozsah změny musí být ověřen z úplného textu dokumentu; samotný popis nestačí k určení dotčených ustanovení.
  - č. 2661, Vendula Svobodová, dokument 31661-47875.docx, 10:43:01. Metadata výslovně popisují návrh druhé snížené sazby DPH 6 % pro vybrané základní potraviny, kojeneckou a dětskou výživu, pitnou vodu, dětské pleny a menstruační vložky a tampony.
- Dokumenty pozměňovacích návrhů se v této rešerši nepodařilo načíst v úplném znění. Proto nezaznamenáváme neověřený obsah návrhu 2647 ani přesné paragrafové znění návrhů 2655 a 2661. Metadata PSP jsou důkazem jejich podání, nikoliv přijetí.
- Návrh č. 2661 je samostatný návrh změny sazeb a není sám o sobě transpozicí ViDA. Pokud by byl přijat, ovlivnil by český katalog sazeb a produktovou klasifikaci; dokud není schválen a vyhlášen, 6 % se nesmí aktivovat jako účinná sazba.

#### Ověřený obsah a časová struktura první etapy

- Stenozáznam prvního čtení dne 14. 7. 2026 uvádí, že první etapa české transpozice se soustředí na upřesnění OSS, rozšíření pravidel pro elektronická rozhraní a omezení a následné ukončení režimu skladu (call-off stock). Předkladatel uvedl plánovanou účinnost většiny návrhu od 1. 1. 2027 a zvláštní pozdější termín pro ukončení režimu skladu.
- Směrnice (EU) 2025/516 má více časových fází. Evropská komise shrnuje OSS/IOSS změny od 1. 1. 2027, vybrané změny pro platformy a jednotnou registraci od 1. 7. 2028 a přeshraniční digitální vykazování B2B od 1. 7. 2030. Český tisk 218 proto nepředstavuje úplnou implementaci celé ViDA.
- Podle čl. 17a VAT Directive ve znění směrnice 2025/516 má režim call-off stock skončit 30. 6. 2029; pohyby zahájené nejpozději 30. 6. 2028 podléhají přechodnému režimu. Přesná česká přechodná ustanovení je nutné potvrdit v konečném vyhlášeném zákoně, nikoliv odvozovat pouze z evropského harmonogramu.

#### Platformní deemed-supplier – hranice a rozhodovací vstupy

- Prováděcí nařízení (EU) č. 282/2011, čl. 5b, vymezuje usnadnění dodání jako použití elektronického rozhraní, které umožní zákazníkovi a dodavateli nabízejícímu zboží navázat kontakt vedoucí k dodání přes toto rozhraní. Samotné technické hostování webu nestačí; rozhoduje skutečný obchodní tok a role rozhraní.
- Oficiální metodika Finanční správy popisuje praktické indicie usnadnění: platforma stanoví podmínky dodání, podílí se na platebním procesu / schválení účtování nebo zajišťuje objednávku či doručení. Pouhé zpracování platby, pouhá inzerce/seznam nabídek nebo pouhé přesměrování bez dalšího zásahu se za usnadnění nepovažují.
- Od 1. 1. 2027 rozšířený čl. 14a odst. 2 směrnice 2006/112/ES cílí na dodání zboží v EU, které platforma usnadňuje a jehož skutečný dodavatel není usazen v EU; rozsah zahrnuje i zákonem vymezené zákazníky, jejichž pořízení není předmětem DPH podle čl. 3 odst. 1, a další osoby nepovinné k dani. Resolver proto musí znát skutečného dodavatele, jeho usazení, typ zákazníka, pohyb zboží a roli platformy.
- ArgoMi v první verzi prodává vlastní zásoby/vlastní zboží. Tento běžný vlastní prodej nesmí být chybně převeden na dvě fiktivní dodání platformy. Pokud se později otevře marketplace pro třetí prodejce, vyžaduje samostatný seller-of-record / deemed-supplier model, evidenci usazení dodavatele a důkazů platformní role.
- Praktické indicie z národní metodiky nejsou náhradou právní kvalifikace konkrétního modelu. Pokud nelze roli platformy nebo usazení dodavatele bezpečně určit, výsledek je `MANUAL_REVIEW`.

#### Dopad pro ArgoMi – rozhodnutí a blokace

1. Legislativní stav musí být uložen jako zdrojová informace s datem kontroly a stavem návrh / schváleno / vyhlášeno / účinné. Pozměňovací návrh nikdy nesmí vytvořit aktivní daňové pravidlo.
2. Sazby musí být verzované podle jurisdikce, klasifikace zboží a intervalu účinnosti. Admin nesmí mít pevný předpoklad, že český trh má pouze dvě sazby; zároveň se nesmí bez účinného právního základu zobrazit ani použít navržených 6 %.
3. Katalog sazeb a produktová klasifikace zůstávají oddělené: sazba se neurčuje pouze podle názvu kategorie nebo textového štítku. Každá klasifikace musí odkazovat na účinné pravidlo a důkazní podklad.
4. Platformní deemed-supplier rozhodnutí musí být samostatná větev resolveru. Musí zjistit, zda platforma skutečně usnadňuje dodání, zda je dodavatel usazen mimo EU, jaké zboží a odkud se přepravuje a zda je zákazník osobou nepovinnou k dani / zákonem vymezeným neplátcem. Běžný vlastní prodej e-shopu nesmí být automaticky klasifikován jako platformní dodání.
5. Call-off stock nelze odstranit bez přechodného modelu: existující zásoby, pohyby před rozhodným datem, 12měsíční období a poslední možné dodání musí být zachyceny podle finálního českého přechodného ustanovení.
6. OSS způsobilost a rozsah režimu musí být rozhodnuty na úrovni jednotlivého právního typu plnění; přihlášení do OSS nesmí vést k tomu, že se všechna plnění automaticky přesunou do OSS.
7. Vzhledem k neověřenému úplnému textu návrhů 2647 a 2655 a k nepřijatému návrhu 2661 zůstává F6-30e-05 otevřen. Před implementací českých změn 2027 je nutné získat úplné znění všech schválených pozměňovacích návrhů, konečné hlasování, Senát, podpis, publikaci v e-Sbírce a přechodná ustanovení.

#### Povinné scénáře navíc

- Český trh před účinností a po účinnosti případné nové sazby: stará objednávka / dodání po změně sazby – rozhoduje zákonné přechodné pravidlo a datum daňové povinnosti, ne datum editace produktu.
- Navržená 6% sazba před schválením: nesmí být dostupná jako aktivní sazba ani v cenovém výpočtu.
- Platforma usnadňuje dodání zboží od dodavatele mimo EU: samostatné posouzení deemed supplier a odpovědnosti platformy; bez potřebných dat MANUAL_REVIEW.
- E-shop prodává vlastní zboží: nesmí být zaměněn za deemed-supplier dodání platformou.
- Call-off stock: nové přemístění po mezním datu, existující zásoba a dodání během přechodného období – výsledek podle finálního národního přechodného práva.
- Tisk 218 po pozměňovacích návrzích: testovací očekávání se odvozují až od přijatého a vyhlášeného znění, nikoliv od původního tisku 218/0.

### 13.17 Legislativní kontrola ČR/DE – stav k 5. 12. 2026

- **ČR – tisk 218:** oficiální návrh pořadu 37. schůze Poslanecké sněmovny řadí tisk 218 jako bod 8 bloku druhých čtení. Schůze začala 24. 11. 2026 a byla přerušena do 15. 12. 2026 ve 14:00. K 5. 12. 2026 proto nelze tisk považovat za schválený ani vyhlášený zákon. Evidované pozměňovací návrhy 2647, 2655 a 2661 zůstávají návrhy; jejich podání není přijetím. Před další právní aktualizací je nutné ověřit, zda se 15. 12. druhé čtení skutečně uskutečnilo a jaké znění postoupilo do třetího čtení.
- **DE – JStG 2026:** Bundestag přijal znění 12. 11. 2026; Bundesrat-Drucksache 693/26 byla vydána 27. 11. 2026 a uvádí lhůtu 18. 12. 2026. K 5. 12. 2026 stále čeká na další krok Bundesratu a následné vyhlášení v Bundesgesetzblatt. Článek 14 bod 8 schváleného Bundestagem mění v § 13 odst. 1 bodu 1 písm. f) a g) UStG odkaz „Buchstabe b bleibt unberührt“ na „Buchstabe b findet keine Anwendung“; protože písmeno b) odkazuje na § 20 UStG, návrh výslovně vylučuje Istversteuerung pro § 18i (Non-Union OSS) a § 18j (Union OSS). Článek 35 odst. 5 stanoví navrženou účinnost článku 14 od 1. 1. 2027. Do vyhlášení jde stále o návrhové znění.
- **Bezpečnostní rozhodnutí ArgoMi:** žádná právní konfigurace z těchto návrhů se zatím nesmí stát aktivním pravidlem. Pro Union OSS od 1. 1. 2027 zůstává návrhové pravidlo podle čl. 63/65 VAT Directive; německé vyloučení § 20 se zapne pouze po ověření finálního vyhlášeného znění a data účinnosti. Nejasný nebo neprokázaný režim prodávajícího zůstává `MANUAL_REVIEW`.
- Zdroje ověřené 5. 12. 2026: oficiální [program 37. schůze PSP](https://public.psp.cz/sqw/ischuze.sqw?o=10&pozvanka=1&s=37), [historie tisku 218](https://public.psp.cz/sqw/historie.sqw?o=10&snzp=1&t=218), [Bundesrat-Drucksache 693/26](https://dserver.bundestag.de/brd/2026/0693-26.pdf), [§ 13 UStG](https://www.gesetze-im-internet.de/ustg_1980/__13.html) a přehled legislativního harmonogramu [IHK München](https://www.ihk-muenchen.de/ratgeber/steuern/gesetzgebung/Aktuelle-Gesetzgebungsverfahren/).

## 14. Další návrhové kroky

- F6-30e-01: kontrakt TaxContext, výsledek resolveru, typované hodnoty a validační invarianty – HOTOVO jako návrhová specifikace.
- F6-30e-02: rozhodovací matice pro domácí B2C, přeshraniční B2C/OSS a podporované B2B – HOTOVO jako první návrh; právní verifikace a národní transpozice pokračují v F6-30e-05.
- F6-30e-03: profilová pravidla, registrace, ochrana identifikátorů a append-only důkazní historie – HOTOVO jako návrhová specifikace.
- F6-30e-04: rozhodné datum, limit 10 000 EUR, agregace relevantních plnění a evidence volby místa zdanění – HOTOVO jako první návrhová specifikace; doplněno rozšíření o daňovou metodu prodávajícího v kap. 13.13, které se musí uzavřít před implementací TaxPoint.
- F6-30e-05a: interní právní kontrola rozsahu ČR/DE/EU a vlastní rešerše oficiálních zdrojů – HOTOVO. F6-30e-05b: legislativní watch a porovnání konečných vyhlášených znění před implementací/produkční aktivací – ROZDĚLÁNO. Externí stanovisko poradce není podmínkou.

## 15. Neměnný daňový snapshot objednávky (F6-30f)

### 15.1 Účel a životní cyklus

Objednávka musí po přechodu do umístěného/uzavřeného stavu uchovat přesnou daňovou pozici transakce. Historický výsledek se nikdy znovu nepočítá z aktuální sazby, profilu, registrace, produktové klasifikace ani zákaznické konfigurace.

Stávající shop_order.placed_at je databázový okamžik uzavření účetního snapshotu. F6-30f na něj naváže úplnost a neměnnost daňového snapshotu. Rozpracovaná objednávka může mít snapshot ve stavu PENDING; nová objednávka nesmí být umístěna bez COMPLETE snapshotu. Historické již umístěné objednávky, pro které před F6-30f neexistují potřebné právní vstupy, se označí LEGACY_UNAVAILABLE. Jejich hodnoty, měna, datum ani daňové částky se nesmějí domýšlet nebo přepisovat.

### 15.2 Hlavičkový snapshot rozhodnutí

Migrace F6-30f-02 přidala do shop_order:
- tax_snapshot_status: PENDING, COMPLETE nebo LEGACY_UNAVAILABLE;
- tax_snapshot_version: verze serializačního kontraktu;
- tax_context_snapshot: neměnná kopie typovaných vstupů TaxContext;
- tax_resolution_snapshot: neměnná kopie rozhodnutí, použitého právního režimu, profilu/verze, registrace a důvodů rozhodnutí;
- tax_snapshot_hash: SHA-256 nad kanonickou reprezentací hlavičky a všech komponent v deterministickém pořadí;
- tax_snapshot_created_at: čas vytvoření záznamu snapshotu, oddělený od právního TaxPoint.

JSON sloupce jsou snapshotem faktů a rozhodnutí, nikoliv úložištěm daňových pravidel nebo libovolné konfigurace. Struktura je verzovaná a validovaná typovaným PHP DTO. Kanonická serializace musí definovat pořadí klíčů, číselné formáty, kódování a pořadí komponent. Hash je kontrola konzistence/auditní otisk, nikoliv elektronický podpis ani náhrada řízení přístupu.

Snapshot musí zachovat minimálně trh a zemi, měnu, zemi prodávajícího a relevantní provozovnu, zemi odeslání a doručení, zákaznický status, druh a klasifikaci plnění, TaxPoint a jeho zdroj, právní režim, identifikaci profilu a verze, vybranou registraci a její účel/stav ověření, verzi pravidla, důkazy a výsledek rozhodnutí. Identifikátory DIČ a registrační čísla se do objednávky nekopírují v plaintextu; snapshot nese bezpečný interní odkaz/otisk a potřebná metadata ověření.

### 15.3 Daňové komponenty

Tabulka shop_order_tax_component uchovává rozpad na úrovni jednotlivého zdroje objednávky a daňové komponenty. Jeden řádek reprezentuje jednu daňovou složku pro položku objednávky nebo úpravu (doprava, poplatek, sleva apod.). Jedna položka může mít více komponent, například pokud bude po právním posouzení obsahovat více samostatných nebo složených daňových složek.

Každá komponenta uchová:
- objednávku a právě jeden zdroj: shop_order_item_id nebo shop_order_adjustment_id;
- stabilní klíč skupiny plnění a roli MAIN_SUPPLY, ANCILLARY_TO_MAIN, COMPOSITE_COMPONENT nebo INDEPENDENT_SUPPLY;
- snapshot jurisdikce, daňového režimu, daňového zacházení a daňové třídy;
- snapshot kódu profilu, čísla publikované verze a identifikátoru použitého pravidla (bez závislosti na budoucím FK do profilových tabulek);
- TaxPoint, sazbu v basis points a informaci, zda vstupní cena obsahovala daň;
- zdanitelný základ, daň a hrubou částku v minor units.

Pro každou komponentu platí gross_minor = taxable_net_minor + tax_minor. Částky jsou podepsané, aby byly možné vratky a záporné slevy. Sazba je nezáporná; nulová sazba sama o sobě nerozlišuje osvobození, nulové zdanění, reverse charge a plnění mimo předmět daně – to nese samostatný tax_treatment_code.

Komponenta používá měnu objednávky; její kód je součástí kanonického hlavičkového snapshotu a hash. Neprovádí se kurzový přepočet.

### 15.4 Databázové invarianty při uzavření

Při přechodu nové objednávky placed_at: NULL → hodnota musí databáze ověřit:
1. stav snapshotu je COMPLETE a jsou přítomny verze, kontext, výsledek, hash a čas vytvoření;
2. každá položka objednávky má alespoň jednu daňovou komponentu a součet komponent odpovídá line_net_minor, line_tax_minor a line_gross_minor;
3. každá úprava objednávky má alespoň jednu komponentu a součet odpovídá jejím netto/daň/brutto částkám;
4. součet daně všech komponent odpovídá shop_order.tax_total_minor;
5. zdroj komponenty patří do stejné objednávky a je určen právě jeden zdroj;
6. měna a trh odpovídají neměnné identitě objednávky.

Po uzavření jsou hlavičkový snapshot i komponenty append-only / neměnné: databáze odmítne vložení, změnu, přesun i odstranění. Oprava již uzavřeného dokladu se provádí samostatnou opravnou obchodní/účetní událostí a novým dokladem, nikdy přepsáním původního snapshotu.

### 15.5 Kompatibilita a přechod

- Stávající tax_rate_bp na shop_order_item a shop_order_adjustment zůstane pro kompatibilitu historických dat; po zavedení komponent není dostatečným zdrojem právního daňového zacházení.
- Existující umístěné objednávky se označí LEGACY_UNAVAILABLE. Nesmí se zpětně dopočítávat ani předstírat úplný TaxContext.
- Demo objednávky zůstanou historickými demo záznamy; jejich is_demo klasifikace ani částky se nemění.
- Profilové a registrační tabulky z F6-30e mohou být zavedeny později. Snapshot musí být soběstačný i při archivaci nebo odstranění zdrojové konfigurace; proto se používají kopie kódů/verzí a bezpečné důkazní reference, nikoliv pouze FK na živý profil.
- Nové objednávky se nesmějí umístit přes starou cestu, která by obcházela výpočet a uložení kompletního daňového snapshotu.

### 15.6 Povinné testy

- historické umístěné objednávky zůstanou LEGACY_UNAVAILABLE a částky se nezmění;
- nová objednávka bez kompletního snapshotu se nedá umístit;
- chybějící komponenta položky nebo úpravy zablokuje uzavření;
- nesoulad součtů komponent s položkou/úpravou nebo hlavičkou zablokuje uzavření;
- komponenta nemůže odkazovat na zdroj z jiné objednávky ani mít oba/žádný zdroj;
- po umístění nelze měnit, vložit, přesunout ani odstranit komponentu a snapshot;
- změna sazby, profilu, registrace nebo klasifikace po uzavření nemění snapshot;
- vícesložkové plnění, záporná sleva, vratka, nulová sazba, osvobození, reverse charge a přesnost měn 0–4;
- kanonický hash je stabilní pro stejný obsah a mění se při změně libovolného daňově relevantního vstupu.


### 15.7 Aktuální implementační stav

Dopředná migrace `2026-12-03-100000-order-tax-snapshot.sql` je součástí repozitáře. Přidala do `shop_order` stav snapshotu, verzi kontraktu, JSON kopii TaxContext a TaxResolution, binární SHA-256 hash a čas vytvoření. Všechny již umístěné historické objednávky byly označeny `LEGACY_UNAVAILABLE`; jejich částky ani další historická data se nezměnila.

Fyzická tabulka `shop_order_tax_component` obsahuje daňové komponenty položek a úprav. Dva složené FK zajišťují, že odkazovaný zdroj patří do stejné objednávky. Databázové triggery vyžadují při novém uzavření kompletní hlavičkový snapshot a shodu komponentních součtů s každou položkou, úpravou a celkovou daní; po uzavření chrání hlavičku i komponenty před změnou.

Testy `tests/Modules/Tax/OrderTaxSnapshotIntegration.phpt` a aktualizovaný `tests/Core/Database/OrderAccountingIntegration.phpt` ověřují legacy stav, úplnost, součty, složené FK a neměnnost. CI run `47090704564` prošel pro databázovou část. Následný CI run `47101418446` ověřil nový PHP kontrakt: 116 PHPT, PHPStan, coding standard i Deptrac. Lokální migrace a `check.bat` ještě čekají na potvrzení uživatele.

Orders aplikační modul ani ukládací API zatím nevznikly. Tato migrace zajišťuje databázový kontrakt; napojení objednávkové orchestrace na veřejné Tax API je samostatný krok F6-30f-04.

### 15.8 Veřejný PHP kontrakt F6-30f-04

TaxOrderSnapshotComponent je readonly DTO pro jednu komponentu a zachovává obecný sourceType ITEM/ADJUSTMENT a sourceId (bez vazby na databázové entity nebo namespace Orders), skupinu/roli plnění, jurisdikci, režim, zacházení, daňovou třídu, profil/verzi, pravidlo, TaxPoint, sazbu a podepsané netto/daň/brutto. Konstruktor vynucuje ULID skupiny plnění, rozsah component_no podle SMALLINT UNSIGNED, SQL délky stabilních kódů, kladnou verzi profilu, pokud je profil uveden, nezápornou sazbu, právě jeden zdroj a přesnou integerovou rovnici gross = net + tax včetně ochrany proti přetečení. Kód a verze profilu jsou podle DB kontraktu buď oba vyplněné, nebo oba NULL.

TaxOrderSnapshot je readonly agregát hlavičky a komponent. Uchovává verzi snapshotu v rozsahu SMALLINT UNSIGNED, trh, měnu, vstupní kontext, výsledek rozhodnutí a povinný čas vytvoření; čas normalizuje do UTC a zahrnuje jej do hashe. Kontroluje součet daní komponent vůči dani objednávky, jedinečnost pořadí komponent pro každý zdroj a bezpečný typ JSON hodnot. Floaty, objekty a citlivé plaintext klíče identifikátorů (VAT/TIN/registration/EORI) odmítá i vnořeně, včetně snake_case a camelCase variant.

Kanonická serializace rekurzivně řadí asociativní klíče a zachovává pořadí seznamů; hash() vrací binární SHA-256 nad celým snapshotem včetně komponent, trhu, měny, kontextu, výsledku, celkové daně a UTC času vytvoření. Hash je kontrolní auditní otisk, nikoliv digitální podpis. DTO neznají modul Orders; jeho aplikační orchestrace a transakční zápis se záměrně odkládají do F9.

## Podklad pro případné externí odborné posouzení

[`docs/TAX-ADVISOR-REVIEW.md`](TAX-ADVISOR-REVIEW.md) zůstává připraveným podkladem pro případ, že bude později dostupný daňový poradce nebo jiné odborné posouzení. Není to aktivní závislost ani podmínka pokračování vývoje. Aktuální pracovní metodou je vlastní průběžná rešerše oficiálních zdrojů, evidence legislativního stavu a bezpečné odmítání nejednoznačných případů.

### 11.12 Administrační přehled profilů (F6-30h-01)

`TaxProfileOverviewReader` a `TaxFacade::findProfileOverviews()` poskytují read model pro administrační přehled v explicitním `MarketContext`. Vrací všechny profily daného trhu v deterministickém pořadí a u každého verze od nejnovější; zahrnuty jsou koncepty i publikované verze. Veřejné DTO obsahují pouze kód profilu, kód scénáře, název a bezpečná metadata verzí (číslo, stav, povolení, účinnost, důvod změny a čas publikace). Interní databázová ID, `ActiveRow` a chráněné identifikátory registrací zůstávají uvnitř Tax. Integrační test ověřuje izolaci trhu a bezpečný výstup. CI run `47291845883` i lokální `check.bat` uživatele prošly.

## 11.13 Vytváření a editace konceptů (F6-30h-02)

Zápis konceptů probíhá přes veřejný `TaxProfileDraftWriter` a `TaxFacade`; administrační UI nesmí zapisovat do tabulek Tax přímo. Veřejná identita je explicitní `MarketContext + profileCode + versionNo`, interní databázová ID zůstávají v persistence vrstvě.

- Vytvoření profilu současně založí jeho první verzi ve stavu `DRAFT`.
- Další verze dostane další pořadové číslo v rámci profilu a začíná jako `DRAFT`.
- Upravit lze pouze verzi `DRAFT`; pokus o úpravu publikované nebo neexistující verze skončí doménovým konfliktem.
- Kód profilu používá stabilní omezený formát, kód scénáře je velkými písmeny a podtržítky, název má 1–120 znaků a důvod změny 1–500 znaků.
- Datum účinnosti je explicitní vstup. Služba nepoužívá systémové datum a neodvozuje jej z měny ani trhu.
- `is_enabled` lze nastavit i u konceptu; jeho hodnota sama o sobě nic nepublikuje ani neaktivuje.
- Migrace `2026-12-04-110000-unique-tax-profile-market-scenario.sql` vynucuje právě jeden profil pro kombinaci trhu a scénáře. Před vytvořením indexu kontroluje existující duplicity a bezpečně zastaví migraci, pokud by identita nebyla jednoznačná.

Koncepty nejsou součástí veřejného výběru účinného profilu. Publikace, validační brány a append-only ochrana zůstávají samostatnými kroky F6-30h-04/05. Základ validační brány má CI i lokální ověření; publikační příkaz má CI run `47309117583` úspěšný a lokální ověření čeká.

## Historie revizí
- **5.12 · 5. 12. 2026:** F6-08 znovu zahájeno po dokončení technického základu F6-30. Doplněna implementační posloupnost pro explicitní klasifikaci zákaznických voleb, Catalog/Pricing/Tax hranice a fail-closed chování; legislativní watch 05b zůstává samostatně otevřen. Bez PHP/DB.


- **5.11 · 5. 12. 2026:** legislativní watch aktualizován podle oficiálního programu 37. schůze PSP (tisk 218, druhé čtení bod 8; schůze přerušena do 15. 12.) a Bundestagem schváleného JStG 2026 / Bundesrat-Drucksache 693/26 (další krok do 18. 12.). Znovu ověřeno, že čl. 14 bod 8 navrhuje vyloučit § 20 UStG pro § 18i/§ 18j OSS; stále čeká na Bundesrat a vyhlášení. Bez PHP/DB.

- **5.7 · 4. 12. 2026:** F6-30h-06 rozšířen o atomické auditní události tvorby/editace konceptů a přiřazení/odebrání registrací; publikace zaznamenává admin aktéra, ostatní příkazy zatím SYSTEM. CI první běh odhalil chyby v testech/inventáři, opravy čekají na opakované CI a lokální ověření.


- **5.2 · 4. 12. 2026:** F6-30h-03 ověřeno v CI `47297551791`: transakční přiřazení/odebrání pouze na konceptech, bezpečná metadata, 125 PHPT a statické kontroly prošly. Lokální `check.bat` čeká.

- **5.1 · 4. 12. 2026:** F6-30h-03: transakční přiřazení a odebrání registrací pouze na konceptech, veřejná identita ULID + účel, integrační test bezpečných metadat; CI čeká.

- **5.0 · 4. 12. 2026:** F6-30h-02 ověřeno v CI `47295335126`; transakční zápis konceptů, jedinečnost profilu na trh/scénář a integrační testy prošly. Lokální `check.bat` čeká na pull.

- **4.9 · 4. 12. 2026:** F6-30h-01 potvrzeno v CI i lokálně; zahájeno F6-30h-02 – transakční tvorba a editace konceptů, jedinečnost profilu pro trh/scénář a integrační test.

- **4.8 · 4. 12. 2026:** zahájeno F6-30h-01 – bezpečný read model administračního přehledu daňových profilů a verzí; doplněna fasáda, DTO, persistence a MySQL integrační test.

- **4.7 · 4. 12. 2026:** F6-30g-02 dokončeno v CI i lokálně. Zahájeno F6-30h-01 – bezpečný read model pro administrační přehled trhů a daňových profilů.

- **4.6 · 4. 12. 2026:** F6-30g-01 potvrzen také lokálně po úspěšném CI `47287288532`; zahájeno F6-30g-02 – čtení účinné publikované verze profilu podle trhu, scénáře a data. Implementace a integrační test čekají na CI.

- **4.5 · 4. 12. 2026:** integrační test navíc potvrzuje, že stejný profil trhu vrací stejné registrace pro CZK i EUR; CI `47287288532` prošlo (121 PHPT, migrace, PHPStan, CS-Fixer, Deptrac), lokální `check.bat` čeká na pull.

- **4.4 · 4. 12. 2026:** finální F6-30g-01 ověřeno CI `47286858231` (121 PHPT, migrace, PHPStan, CS-Fixer, Deptrac); lokální `check.bat` čeká na pull. F6-30e-03d je potvrzeno také lokálně.

- **4.3 · 4. 12. 2026:** veřejný reader F6-30g-01 přepracován tak, aby přijímal `MarketContext + profileCode + versionNo` a nepropouštěl interní DB ID. Nové CI čeká. F6-30e-03d je potvrzeno také lokálně.

- **4.2 · 4. 12. 2026:** první varianta F6-30g-01 měla úspěšné CI `47285786793` (121 PHPT, migrace, PHPStan, CS-Fixer, Deptrac); lokální `check.bat` čekalo na pull.

- **4.1 · 4. 12. 2026:** uživatel potvrdil lokální `check.bat` pro transakční persistenci registrací; F6-30e-03d uzavřeno. Zahájen F6-30g-01: bezpečné read API přiřazených registrací, CI/lokální ověření čeká.

- **4.0 · 4. 12. 2026:** CI run `47282396746` ověřil transakční persistenci registrací, kontrolu duplicit napříč HMAC verzemi, migrace, 120 PHPT, PHPStan, CS-Fixer a Deptrac; lokální `check.bat` čeká na pull.

- **3.9 · 4. 12. 2026:** aktualizován implementační stav profilů/registrací a doplněna transakční persistence F6-30e-03d včetně kontroly duplicit napříč dostupnými HMAC verzemi; CI/lokální ověření zápisové služby čeká.

- **3.8 · 4. 12. 2026:** opraveno tvrzení o registraci SecretProvideru (environment provider je registrován v DI, ale nejde o přímý cloud secret-manager adaptér) a srovnáno pořadí kapitol 11.7/11.8.

- **3.7 · 4. 12. 2026:** zdokumentován environment key provider a factory, validace key ringu, lazy DI registrace a bezpečnostní pravidla pro dodání tajemství; DB/DI reveal a Composer ext-sodium requirement zůstávají otevřené.

- **3.6 · 3. 12. 2026:** opraveno pořadí kapitol 11.6/11.7; kryptografický základ F6-30e-03b je popsán po obecných bezpečnostních invariantách.

- **3.5 · 3. 12. 2026:** částečně implementován F6-30e-03b: XChaCha20-Poly1305, AAD, verzované šifrovací/HMAC klíče, blind index a testy rotace; CI 47103293295 prošel (117 PHPT). DB/DI/SecretProvider a produkční reveal zůstávají otevřené.

- **3.4 · 3. 12. 2026:** implementována první část F6-30e-03 – redakce daňových identifikátorů v SensitiveDataProcessor, včetně vnořených/camelCase klíčů a key=value textu. CI run 47102127709 prošel; šifrování registrací a správa klíčů zůstávají neimplementované.

- **3.3 · 3. 12. 2026:** CI run 47101418446 úspěšně ověřil PHP snapshot kontrakt (116 PHPT, PHPStan, CS a Deptrac); doplněno ověření UTC času vytvoření a hashe. Lokální kontrola čeká na uživatele.

- **3.2 · 3. 12. 2026:** snapshot agregát zahrnuje povinný čas vytvoření normalizovaný do UTC a verzi omezenou na SMALLINT UNSIGNED; kapitola 15.8 přesunuta za implementační stav 15.7.

- **3.1 · 3. 12. 2026:** snapshot komponenta byla oddělena od konkrétních entit Orders; používá obecný typ zdroje a ID, ULID skupiny plnění, SQL délkové limity kódů a párovou nullovatelnost profilu/verze. Bez změny DB.

- **3.0 · 3. 12. 2026:** implementován veřejný PHP kontrakt F6-30f-04: TaxOrderSnapshotComponent, TaxOrderSnapshot, integerové invarianty, bezpečný payload, deterministická serializace a SHA-256. Testy přidány; CI čeká na dokončení.

- **2.9 · 3. 12. 2026:** implementována dopředná DB migrace F6-30f-02 pro hlavičkový TaxContext/TaxResolution snapshot a komponentní rozpad; historické objednávky označeny LEGACY_UNAVAILABLE. CI run `47090704564` ověřil migrace, 114 PHPT, PHPStan, CS a Deptrac. Lokální kontrola čeká.
- **2.8 · 3. 12. 2026:** zahájen F6-30f; definován hlavičkový neměnný TaxContext/TaxResolution snapshot, komponentní daňový rozpad, legacy stav bez domýšlení a databázové invarianty uzavření. Pouze návrhová specifikace, bez migrace a PHP.
- **2.7 · 3. 12. 2026:** dokončena interní rešerše hranice platformního usnadnění podle čl. 5b nařízení 282/2011, národní metodiky Finanční správy a rozšířeného čl. 14a od 1. 1. 2027; doplněny rozhodovací vstupy, výjimky pro pouhé platby/inzerci/přesměrování a oddělení vlastního e-shopu od marketplace. F6-30e-05 interně uzavřen jako rešeršní výstup; legislativní ověření ČR/DE zůstává samostatnou blokací před produkční aktivací. Bez PHP/DB.

- **2.5 · 3. 12. 2026:** doplněna česká právní větev § 20a/§ 21, přesná podmínka dostatečně určitého plnění, hranice použití českého tax point u přeshraničního prodeje, OSS/IOSS reporting a opatrně zaznamenaný stav sněmovního tisku 218 podle poslední ověřitelné oficiální stránky PSP k 26. 10. 2026. Bez PHP/DB.

- **2.4 · 3. 12. 2026:** doplněn výklad Union/Non-Union OSS od 1. 1. 2027: čl. 66 odst. 2 vylučuje národní cash-accounting odchylky; čl. 63/65 zůstávají, včetně přesně identifikovaných záloh. Zaznamenán německý návrh JStG 2026, čl. 14 bod 8 a účinnost 1. 1. 2027, stále čekající na Bundesrat a vyhlášení. Přidány testovací scénáře. Bez PHP/DB.

- **2.3 · 3. 12. 2026:** upřesněno, že německá Sollversteuerung je zákonným výchozím režimem a Istversteuerung vyžaduje doložené povolení podle § 20 UStG; neznámý stav povolení vede k MANUAL_REVIEW. Opraven odkaz na probíhající právní verifikaci F6-30e-02. Bez implementace.

- **2.2 · 3. 12. 2026:** doplněna daňová metoda prodávajícího a její důkazní požadavky do SellerTaxPosition/TaxPoint; rozlišeny české zálohy podle § 20a/§ 21 a německá Soll-/Istversteuerung podle § 13/§ 20 UStG. Přidány oficiální zdroje a testovací scénáře. Bez změny DB a aplikačního kódu.

- **2.1 · 3. 12. 2026:** změněn pracovní postup podle rozhodnutí uživatele: daňový poradce není podmínkou pokračování; právní rešerše se opírá o oficiální zdroje. Upřesněn aktuální legislativní stav ČR (sněmovní tisk 218) a Německa (JStG 2026, Bundesrat 693/26, návrh § 3f od 1. 1. 2027). Přidán samostatný registr zdrojů. Bez změny DB a aplikačního kódu.

- **2.0 · 3. 12. 2026:** přidán samostatný podklad pro daňového poradce a odkaz na něj; bez změny DB a aplikačního kódu.

- **1.9 · 3. 12. 2026:** doplněna souhrnná interní právní kontrola ČR/DE/EU, rozhodovací matice závěrů, primární zdroje a explicitní externí podmínky uzavření F6-30e-05. Bez změny DB a aplikačního kódu.

- **1.8 · 3. 12. 2026:** rozšířen odkaz na českou e-Sbírku tak, aby pokrýval také § 64 o osvobození intrakomunitárního dodání; potvrzeny primární zdroje pro české, německé a unijní podmínky. Bez změny databáze a aplikačního kódu.
- **1.7 · 3. 12. 2026:** doplněny primární zdroje a kontrolní body pro osvobození B2B intrakomunitárního dodání podle článku 138, § 6a UStG a českého § 64; výslovně vyžadován dokladový a účetní důkaz a správné souhrnné hlášení. Zpřesněno chování VIES při technické nedostupnosti a sjednáno číslování kapitol 13.7–13.11. Bez změny databáze a aplikačního kódu.
- **1.6 · 3. 12. 2026:** upřesněna klasifikace příjemců limitu o zákonnou skupinu 4 a příjemce podle článku 151 VAT Directive; běžné rozlišení B2C/B2B samo nestačí. Neznámý status příjemce blokuje uzavření agregace. Bez změny databáze a aplikačního kódu.
- **1.5 · 3. 12. 2026:** doplněna právní kontrola způsobilosti limitu, jednotného rozsahu volby, daňového okamžiku OSS od 1. 1. 2027, české a německé národní odlišnosti, oficiální národní zdroje a seznam bodů čekajících na odborné potvrzení. Bez změny databáze a aplikačního kódu.
- **1.4 · 3. 12. 2026:** doplněny oficiální právní zdroje a časová účinnost změny článku 59c; opraven formát historie revizí. Bez změny databáze a aplikačního kódu.
- **1.3 · 3. 12. 2026:** doplněna evidence událostí limitu 10 000 EUR, souhrn předchozího a aktuálního roku, pravidla překročení, volba cílového zdanění a účinná změna článku 59c od 1. 1. 2027. Zpřesněno zahrnutí pouze TBE a zboží odeslaného ze státu usazení prodávajícího. Bez změny databáze a aplikačního kódu.
- **1.2 · 3. 12. 2026:** doplněn životní cyklus verzí profilů, registrací, append-only historie ověření, šifrování identifikátorů, blind index, rotace klíčů a bezpečnostní zásady logování. Bez změny databáze a aplikačního kódu.
- **1.1 · 3. 12. 2026:** doplněna rozhodovací matice první verze, rozlišení místa zdanění a OSS reportingu, požadavky na limit 10 000 EUR a podmínky podporovaného B2B. Bez změny databáze a aplikačního kódu.
- **1.0 · 3. 12. 2026:** první návrh TaxContext, důkazů, výsledků resolveru a validačních invariantů. Bez změny databáze a aplikačního kódu.
