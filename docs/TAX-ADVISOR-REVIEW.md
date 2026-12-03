# Podklad pro daňového poradce – ArgoMi BestShop

**Verze:** 1.0  
**Datum přípravy:** 3. 12. 2026  
**Účel:** získat písemné odborné stanovisko k daňovému modelu e-shopu před implementací automatického rozhodování DPH.

> Tento dokument popisuje zamýšlený technický rozsah a otázky k odbornému posouzení. Nepředstavuje daňové stanovisko ani tvrzení, že ArgoMi již daňové scénáře automaticky podporuje.

## 1. Co potřebujeme od poradce

Prosíme o písemné posouzení, které:
- potvrdí, opraví nebo výslovně odmítne jednotlivé scénáře níže;
- uvede konkrétní právní ustanovení a zemi, ve které se uplatní;
- stanoví rozhodné datum, místo plnění, sazbu, režim vykázání a požadované důkazy;
- rozliší pravidla účinná do 31. 12. 2026 a od 1. 1. 2027;
- označí scénáře, které musí e-shop odmítnout nebo předat k ručnímu posouzení;
- uvede povinné doklady, evidenci, retenční dobu a odpovědnosti obchodníka;
- identifikuje pravidla, která se mohou bezpečně konfigurovat, a pravidla vyžadující průběžnou právní aktualizaci.

## 2. Zamýšlený obchodní model – předpoklady k potvrzení

ArgoMi BestShop je připravovaný vícejazyčný e-shop s více prodejními trhy, měnami a samostatnými ceníky.

Zamýšlený první rozsah automatizace:
1. Domácí B2C prodej zboží v České republice.
2. Domácí B2C prodej zboží v Německu.
3. Přeshraniční B2C prodej zboží mezi členskými státy EU, včetně OSS, pokud jsou splněny zákonné podmínky.
4. B2B pouze pro přesně vymezené a doložené scénáře, zejména intrakomunitární dodání při splnění všech podmínek osvobození.

Následující případy nemají být v první verzi automaticky zpracovány, dokud nebudou samostatně posouzeny: dovoz a IOSS, nové dopravní prostředky, instalace nebo montáž, zvláštní režim použitého zboží/marže, spotřební zboží, dodání přes platformu s možným postavením domnělého dodavatele, více relevantních provozoven, služby mimo výslovně podporovaný rozsah a jiné nejednoznačné výjimky.

**Důležité architektonické pravidlo:** měna neurčuje zemi zdanění ani identitu trhu. Český trh může mít ceník v CZK i EUR; oba používají český daňový profil. Německý trh má vlastní německý daňový profil. Ceny se automaticky nepřepočítávají kurzem.

## 3. Údaje o skutečném podnikání, které musí klient doplnit

Bez těchto informací nelze vydat použitelné stanovisko. Poradce by měl potvrdit zejména:

- Právní forma, sídlo a stát skutečného usazení prodávajícího.
- Státy, ve kterých má prodávající sídlo, stálou provozovnu nebo jiné relevantní provozní zázemí.
- Všechna existující DIČ k DPH, stát vydání, datum registrace a případná omezení.
- Zda je prodávající registrován do Union OSS; stát identifikace a datum účinnosti.
- Odkud bude zboží fyzicky odesíláno: země skladů, fulfillment center a případně externích dodavatelů.
- Do kterých zemí bude zboží dodáváno a jaké typy zákazníků budou obsluhovány.
- Zda budou prodávány pouze vlastní produkty, nebo i zboží jiných prodejců.
- Zda budou objednávky přijímány také přes tržiště či jiné platformy.
- Zda budou prodávány služby, digitální obsah, poukazy, doprava, instalace, personalizace nebo jiné doplňkové položky.
- Očekávané obraty podle země, typu plnění a prodejního kanálu za aktuální a předchozí kalendářní rok.
- Zda se prodává osobám nebo organizacím se zvláštním daňovým statusem.
- Jaké doklady a provozní záznamy budou reálně dostupné: objednávka, platba, expedice, doručení, DIČ, potvrzení VIES, dopravní dokumenty, dobropisy a vratky.

Neznámé údaje se nesmějí domýšlet. Poradce má určit, které z nich jsou podmínkou konkrétního scénáře.

## 4. Konkrétní otázky k odbornému posouzení

### A. Domácí prodej zboží v ČR a Německu

1. Jaký je správný okamžik uskutečnění zdanitelného plnění a vzniku daňové povinnosti pro jednotlivé podporované situace: expedice, předání dopravci, doručení, převzetí zákazníkem, platba předem, částečná záloha, doplatek, dobropis a vrácení zboží?
2. Které datum musí systém použít jako tax point a jak se liší od data objednávky, platby, expedice a účetního záznamu?
3. Jak se uplatní pravidla pro přijaté zálohy a následné vyúčtování v ČR a Německu?
4. Jaké sazby a produktové klasifikace se vztahují na plánovaný sortiment? Jaké podklady musí obchodník uchovávat pro odůvodnění sazby?
5. Jak se posuzují doprava, balení, potisk, personalizace a jiné doplňkové položky: jako součást hlavního plnění, vedlejší plnění, nebo samostatné plnění?
6. Jaké náležitosti musí mít faktura, opravný daňový doklad a doklad pro zákazníka v obou zemích?

### B. Přeshraniční B2C prodej zboží v EU a limit 10 000 EUR

1. Potvrďte přesný osobní a věcný rozsah limitu podle článku 59c směrnice o DPH, včetně podmínek usazení dodavatele a místa, odkud je zboží odesíláno.
2. Která plnění vstupují do společného limitu spolu s intrakomunitárním prodejem zboží? Jak zacházet s TBE službami, pokud je e-shop sám neposkytuje, ale prodávající je poskytuje jiným kanálem?
3. Které prodeje se do limitu nezahrnují, zejména zásilky ze skladu v jiném členském státě, dodání s instalací/montáží a prodeje přes platformu?
4. Jak se správně agregují částky za prodávajícího napříč trhy, měnami, prodejními kanály a platformami? Jak řešit dobropisy, vratky a storna?
5. Jaký kurz, zdroj kurzu, rozhodný den, metoda zaokrouhlení a národní ekvivalent se musí použít pro limit i pro jednotlivá plnění? Potvrďte, zda se pro tyto dva účely používají odlišné metody.
6. Jak se přesně určí dodání, kterým byl limit překročen, a od kterého dodání musí být použito cílové zdanění?
7. Jaké důkazy musí obchodník uchovávat pro prokázání úplnosti agregace a způsobilosti k výjimce?
8. Jak se posuzuje dobrovolná volba cílového zdanění pod limitem, její oznámení, počátek účinnosti, minimální doba závaznosti a ukončení v ČR a Německu?

### C. OSS a změny od 1. 1. 2027

1. Potvrďte správný režim OSS pro jednotlivé plánované scénáře a stát identifikace.
2. Jaké jsou podmínky registrace, účinnosti registrace a změny/ukončení režimu?
3. Jak se od 1. 1. 2027 mění zacházení s volbou cílového zdanění při registraci do Union OSS?
4. Potvrďte daňový okamžik pro plnění vykazovaná v Union OSS a dopad změny článku 66 směrnice na národní odchylky.
5. Jaké údaje musí být součástí OSS evidence, přiznání a oprav? Jaké jsou lhůty, četnost a povinná desetiletá evidence?
6. Jak se správně řeší oprava již podaného OSS přiznání, dobropis, vrácení zboží a změna zákaznických údajů?

### D. B2B intrakomunitární dodání

1. Jaké přesné podmínky musí být splněny pro osvobození podle článku 138 směrnice, českého zákona a § 6a UStG?
2. Jaký význam má platné DIČ sdělené zákazníkem, ověření VIES, datum a uchování výsledku ověření?
3. Jak se postupuje při dočasné nedostupnosti VIES, nejednoznačném výsledku nebo pozdějším zneplatnění DIČ?
4. Jaké přepravní důkazy jsou požadovány a kdy je vhodné mít dva nezávislé důkazy?
5. Jaké jsou požadavky na souhrnné hlášení a jaké důsledky má jeho chybné nebo opožděné podání?
6. Které zvláštní typy příjemců nebo dodání nelze v první verzi bezpečně automatizovat?

### E. Registrace, profily a citlivé údaje

1. Jaké registrace prodávajícího mohou být potřebné pro domácí režim, Union OSS, případně jiné režimy?
2. Může být OSS registrace vydána jiným státem než cílovým trhem a jak se určí správná identifikace pro vykazování?
3. Jaké ověřovací stavy registrace jsou právně a provozně přijatelné? Jaké důkazy musí existovat pro stav VERIFIED?
4. Jaké údaje a změny musí být auditovány a jak dlouho uchovávány?
5. Jaká pravidla ochrany DIČ a dalších daňových identifikátorů platí pro přístup, export, šifrování a logování?

### F. Výjimky a bezpečné odmítnutí

U každé výjimky prosíme určit, zda ji lze v první verzi bezpečně podporovat, nebo zda musí systém transakci zastavit a předat k ručnímu posouzení:
- dovoz zboží a IOSS;
- nové dopravní prostředky;
- instalace a montáž;
- použité zboží a maržové režimy;
- spotřební zboží;
- prodej přes platformu a režim domnělého dodavatele;
- více skladů, provozoven a států odeslání;
- zvláštní status zákazníka;
- služby a digitální plnění;
- složená plnění, příplatky zákaznických voleb, doprava a personalizace.

## 5. Požadovaný výstup poradce

Prosíme dodat:

1. Písemné stanovisko pro ČR, Německo a přeshraniční B2C v EU.
2. Rozhodovací tabulku: scénář → místo plnění → daňový okamžik → sazba/režim → registrace → vykázání → povinné důkazy.
3. Samostatnou tabulku pravidel platných do 31. 12. 2026 a od 1. 1. 2027.
4. Seznam scénářů povolených pro automatické zpracování a scénářů vyžadujících ruční posouzení.
5. Potvrzenou metodiku limitu 10 000 EUR včetně kurzů, agregace, překročení a evidence.
6. Vzorové příklady s konkrétními daty: domácí prodej, záloha, přeshraniční prodej pod limitem, překročení limitu, OSS, B2B dodání, vratka a dobropis.
7. Seznam povinných dokladů, auditních záznamů, retenčních lhůt a kontrol.
8. Seznam nevyřešených otázek a předpokladů, které musí obchodník doplnit.
9. Výslovné potvrzení, zda je navržený rozsah první verze přijatelný, nebo jak jej zúžit.

## 6. Zásady implementace v ArgoMi

Na základě stanoviska bude systém navržen takto:

- Daňová pravidla budou verzována podle právní účinnosti; historické objednávky se zpětně nepřepočítají.
- Trh, měna, místo plnění, registrace, režim OSS a tax point budou samostatné vstupy, nikoli odvozeniny jediné hodnoty.
- Daňový profil bude mít publikované neměnné verze.
- Daňový kontext bude explicitní a neměnný pro konkrétní výpočet.
- Chybějící důkaz, nejednoznačnost, nepodporovaný scénář nebo neúplná agregace povedou k odmítnutí automatického výsledku.
- Objednávka ponese neměnný daňový snapshot a rozpad podle daňových složek.
- Daňové identifikátory budou chráněny a jejich přístup auditován.
- Právní změny se zavedou novou účinnou verzí pravidel, nikoli přepisem historie.

## 7. Podklady pro poradce

- `docs/TAX-CONTEXT.md` – technická a právní specifikace TaxContext, rozhodovací matice, zdroje a otevřené body.
- `app/Modules/Tax/README.md` – odpovědnosti modulu Tax a současný stav.
- `docs/ROADMAP.md` – stav F6-30 a podmínky uzavření F6-30e-05.
- Aktuální popis sortimentu, dodavatelského řetězce, skladů, trhů a plánovaných prodejních kanálů – doplní obchodník.

**Prosíme, aby poradce nevyvozoval právní závěry pouze z technického návrhu.** Pokud některý obchodní údaj chybí, má být výslovně označen jako předpoklad a uveden jeho dopad na výsledek.

