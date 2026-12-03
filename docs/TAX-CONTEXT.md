# Daňový kontext a rozhodování Tax

**Stav:** návrhová specifikace F6-30e · rozpracováno  
**Revize:** 1.0 · 3. 12. 2026  
**Vlastník:** modul `Tax`  
**Navazuje na:** `docs/ROADMAP.md`, `docs/ZAMER.md`, `app/Modules/Tax/README.md`

Tento dokument definuje cílový kontrakt daňového rozhodování. Neznamená, že jsou popsané typy, profily, registrace nebo rozhodovací služby již implementované. Databáze se v této návrhové části nemění.

## 1. Rozsah první podporované verze

Automatické rozhodování se v první verzi omezuje na:

1. Domácí B2C dodání zboží v ČR a Německu.
2. Přeshraniční B2C dodání zboží v EU včetně řádně nakonfigurovaného OSS.
3. B2B dodání zboží v EU pouze při splnění všech podmínek konkrétního podporovaného pravidla, zejména ověřeného DIČ a dostatečných důkazů.

Import/IOSS, zvláštní režimy, služby, elektronicky poskytované služby, řetězové obchody, třístranné obchody, skladování zboží v jiné zemi, více zapojených provozoven a další neověřené výjimky jsou mimo automatický rozsah. Musí skončit jako nepodporovaný scénář nebo požadavek na ruční posouzení. Nikdy se nesmí tiše použít běžná sazba ani nulová daň.

Tento rozsah není právním potvrzením každé konkrétní konfigurace. Před produkčním nasazením musí být scénáře a nastavení ověřeny daňovým poradcem pro skutečný obchodní model.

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
- informaci, zda a jak se konkrétní provozovna účastní dodání.

První verze automatického výpočtu odmítne scénář s více potenciálně relevantními provozovnami nebo nejasným zapojením provozovny. Pouhá země prodejního trhu není důkazem země usazení prodávajícího.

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
- případně referenci na obchodní událost.

Tax nepoužívá `new DateTimeImmutable()`, systémové hodiny ani datum vytvoření košíku/objednávky jako náhradní datum. Chybějící nebo rozporné datum znamená neúplný kontext.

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

### 4.3 Důkaz přepravy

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

F6-08 zůstává rozpracováno. Již hotové F6-08a až F6-08c se neruší ani nepřepisují. Dokončení cenového a daňového chování příplatků čeká na klasifikaci plnění a resolver F6-30e. Po dokončení F6-30 se vrátíme k F6-08, napojíme zákaznické volby na klasifikaci skupiny plnění a ověříme cenový výpočet včetně zahrnutí/vyloučení DPH. Teprve poté F6-08 uzavřeme a pokračujeme F6-09.

## 10. Další návrhové kroky

- F6-30e-01: kontrakt TaxContext, výsledek resolveru, typované hodnoty a validační invarianty.
- F6-30e-02: rozhodovací matice pro domácí B2C, přeshraniční B2C/OSS a podporované B2B.
- F6-30e-03: profilová pravidla, registrace, ochrana identifikátorů a append-only důkazní historie.
- F6-30e-04: rozhodné datum, limit 10 000 EUR a evidence volby místa zdanění.
- F6-30e-05: odborná kontrola právního rozsahu a uzavření specifikace před databázovým návrhem.

## Historie revizí

- **1.0 · 3. 12. 2026:** první návrh TaxContext, důkazů, výsledků resolveru a validačních invariantů. Bez změny databáze a aplikačního kódu.
