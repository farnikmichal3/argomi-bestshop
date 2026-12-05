# Registr oficiálních zdrojů pro DPH (Tax)

**Verze:** 1.7 · 5. 12. 2026  
**Vlastník:** modul `Tax`  
**Navazuje na:** `docs/TAX-CONTEXT.md`, `docs/ROADMAP.md`

Tento registr je pracovní evidencí oficiálních právních a správních zdrojů pro daňovou logiku ArgoMi. Nejde o obecný seznam odkazů: u každého zdroje uvádí jeho právní váhu, časový stav a účel použití. Stav je zachycen k **5. 12. 2026**; před implementací nebo produkční aktivací se musí znovu ověřit.

## 1. Hierarchie zdrojů

1. **Závazné právo EU:** EUR-Lex – směrnice, nařízení a jejich časově konsolidovaná znění.
2. **Závazné národní právo:** česká e-Sbírka a německý Bundesgesetzblatt / oficiální konsolidované znění Gesetze-im-Internet.
3. **Oficiální legislativní dokumenty:** Parlament ČR, Bundestag a Bundesrat. Návrh nebo parlamentní tisk není účinným zákonem.
4. **Oficiální správní metodika:** Evropská komise, Finanční správa ČR a BMF/UStAE. Metodika pomáhá s výkladem a postupem, ale nenahrazuje zákon.
5. **Neoficiální komentáře a komerční právní portály:** mohou sloužit pouze jako navigace k otázce; nesmějí být jediným podkladem daňového rozhodnutí.

Rozpor mezi zdroji se nesmí řešit výběrem výhodnějšího textu. Zaznamená se a dotčený scénář se do vyjasnění označí jako `MANUAL_REVIEW`.

## 2. Evropská unie

| Zdroj | Právní váha a stav | Použití v ArgoMi |
|---|---|---|
| [Směrnice Rady (EU) 2025/516 – EUR-Lex](https://eur-lex.europa.eu/eli/dir/2025/516/oj/eng) | Závazný právní akt EU; změny VAT Directive mají různé termíny účinnosti. | Autoritativní základ pro ViDA; každé pravidlo verzovat podle konkrétního data účinnosti. |
| [VAT Directive 2006/112/ES – EUR-Lex](https://eur-lex.europa.eu/legal-content/EN/TXT/?uri=CELEX:02006L0112-20250414) | Směrnice v konsolidovaném znění; konsolidace nemusí sama zahrnovat budoucí změny. | Kontrola článků 14a, 33, 59c, 63–66, 138 a režimů OSS. Vždy porovnat s pozdější novelou. |
| [Evropská komise – OSS Guides](https://vat-one-stop-shop.ec.europa.eu/guides_en) | Oficiální, ale výslovně nezávazná metodika. Revidované Explanatory Notes a OSS Guidelines vydány 24. 7. 2026 pro změny od 1. 1. 2027. | Praktický výklad OSS, limitu 10 000 EUR, daňového okamžiku a procesních detailů. U každého výkladu zachovat odkaz na závazný článek směrnice. |
| [Evropská komise – Explanatory Notes on VAT e-commerce rules, červenec 2026](https://vat-one-stop-shop.ec.europa.eu/document/download/774b31ca-03c6-4fb1-8209-9e447aeeb1e9_en?filename=Explanatory+Notes_revised_1Jan2027_0.pdf) | Oficiální metodika Komise, výslovně nezávazná; kap. 3.4 a otázka 3.5 na str. 54 vysvětlují změnu čl. 66 pro Union/Non-Union OSS od 1. 1. 2027. | Potvrzení, že národní odchylky čl. 66 se pro tato OSS plnění nepoužijí; číst spolu s právním textem čl. 63 a 65. |
| [Evropská komise – Place of taxation](https://taxation-customs.ec.europa.eu/taxation/vat/vat-directive/place-taxation_en) | Oficiální vysvětlující stránka, nikoliv právní předpis. | Orientace v určení místa zdanění; právní závěr vždy ověřit v VAT Directive a národním právu. |
| [Evropská komise – VAT in the Digital Age (ViDA)](https://taxation-customs.ec.europa.eu/taxation/vat/vat-digital-age-vida_en) | Oficiální harmonogram implementace ViDA. | Oddělit změny účinné 2027, 2028, 2030 a pozdější fáze. |

### 2.1 Závěry pro změny od 1. 1. 2027

- Směrnice (EU) 2025/516 mění článek 59c a další ustanovení VAT Directive s účinností relevantních změn od 1. 1. 2027.
- Revidované pokyny Evropské komise ze dne 24. 7. 2026 výslovně zahrnují změny ViDA účinné od 1. 1. 2027. Pokyny jsou nezávazné a označují se jako pracovní/vysvětlující materiál.
- Změna právního textu a změna praktického vykazování se nesmějí zaměnit; OSS zůstává režimem vykázání/odvodu, nikoliv samostatným univerzálním pravidlem místa plnění.

## 3. Česká republika

| Zdroj | Právní váha a stav | Použití v ArgoMi |
|---|---|---|
| [e-Sbírka – zákon č. 235/2004 Sb.](https://e-sbirka.gov.cz/sb/2004/235) | Oficiální zdroj českého zákona o DPH. Aktuální znění k 3. 12. 2026 je od 1. 1. 2026; historie e-Sbírky uvádí budoucí znění od 1. 1. 2027 novelizované předpisem 180/2026 Sb. | Vždy vybrat znění účinné k datu plnění. Budoucí znění zkontrolovat proti všem dalším novelám a dosud nezpracovaným změnám. Pro rozhodný okamžik kontrolovat zejména § 20a a § 21. |
| [e-Sbírka – historie znění zákona o DPH](https://e-sbirka.gov.cz/sb/2004/235?odkazId=37855457&zalozka=historie) | Oficiální přehled časových verzí. K 3. 12. 2026 uvádí budoucí znění od 1. 1. 2027 s novelou 180/2026 Sb. | Kontrola, které novely e-Sbírka zahrnula do časové verze. Neznamená automaticky, že je dokončena transpozice ViDA. |
| [PSP – sněmovní tisk 218, novela DPH – EU](https://www.psp.cz/sqw/historie.sqw?o=10&t=218) | Oficiální legislativní stav. Oficiální historie PSP dostupná při této kontrole zobrazuje stav k 26. 10. 2026: první čtení 14. 7. 2026, rozpočtový výbor doporučil schválení 17. 9. 2026 a návrh byl ve druhém čtení / zařazen na pořad 34. schůze. Pozdější stav k 3. 12. 2026 se z této stránky nepodařilo ověřit; netvrdíme proto, že návrh byl schválen nebo že byly 3. 12. předloženy další pozměňovací návrhy. | Návrh k implementaci ViDA nesmí být považován za platné právo. Před použitím ověřit konečné hlasování, Senát, podpis, vyhlášení a účinnost. |
| [Finanční správa – OSS](https://financnisprava.gov.cz/cs/mezinarodni-spoluprace/mezinarodni-spoluprace-a-dph/one-stop-shop-oss) | Oficiální správní informace. | Praktický postup registrace a vykazování OSS; právní podmínky ověřit v zákoně a směrnici. |

**Otevřený bod:** sněmovní tisk 218 je legislativní návrh, nikoliv vyhlášená novela. Oficiální stránka PSP, kterou bylo možné ověřit, měla stav k 26. 10. 2026; její pozdější aktualizaci je nutné zkontrolovat znovu. Budoucí konsolidované znění v e-Sbírce se nesmí zaměnit za úplnou ViDA transpozici, pokud v něm příslušné ustanovení ještě není obsaženo.

### 3.1 Český tax point a OSS

| Zdroj | Právní váha a stav | Použití v ArgoMi |
|---|---|---|
| [e-Sbírka – zákon č. 235/2004 Sb., § 20a a § 21](https://e-sbirka.gov.cz/sb/2004/235) | Závazné české právo; ověřené aktuální znění pro rok 2026 stanoví okamžik povinnosti přiznat daň, pravidla přijatých úplat a den uskutečnění dodání zboží. | U českého místa plnění: § 20a odst. 2/3 vyžaduje dostatečně určité budoucí plnění (zboží/služba, sazba a místo); § 21 odst. 1 určuje den dodání. Nepoužívat jako automatické pravidlo pro cizí místo plnění. |
| [Finanční správa – One Stop Shop (OSS)](https://financnisprava.gov.cz/cs/mezinarodni-spoluprace/mezinarodni-spoluprace-a-dph/one-stop-shop-oss/) | Oficiální správní informace. Popisuje režimy Union OSS, IOSS a Non-Union OSS, způsobilá plnění a souhrnné vykazování na řádku 24 českého přiznání. | Oddělit místo plnění, tax point a OSS reporting; IOSS nepovažovat za běžný Union OSS. |
| [PSP – sněmovní tisk 218, historie](https://www.psp.cz/cgi-bin/win/sqw/historie.sqw?T=218&o=10) | Oficiální parlamentní záznam. Při kontrole 3. 12. 2026 byla ověřitelná stránka se stavem k 26. 10. 2026: první čtení 14. 7. 2026, doporučení rozpočtového výboru 17. 9. 2026, druhé čtení / zařazení na 34. schůzi. Pozdější stav nebylo možné z této stránky ověřit. | Návrh není účinné právo. Před aktivací pravidel 2027 ověřit aktuální legislativní stav, konečné hlasování, Senát, podpis, vyhlášení a přechodná ustanovení. |
| [PSP – oficiální návrh pořadu 37. schůze](https://public.psp.cz/sqw/ischuze.sqw?o=10&pozvanka=1&s=37) | Oficiální návrh pořadu. Tisk 218 je bodem 8 bloku druhých čtení; 37. schůze od 24. 11. 2026 byla přerušena do 15. 12. 2026 14:00. | Ověřit skutečné projednání a výsledek po obnovení schůze; návrh pořadu sám o sobě neprokazuje, že bod byl projednán. |
| [PSP – stenozáznam prvního čtení tisku 218](https://www.psp.cz/eknih/2025ps/stenprot/027schuz/bqbs/b04001001.htm) | Oficiální stenozáznam z 14. 7. 2026; popisuje zamýšlený rozsah první fáze ViDA a plánovanou účinnost od 1. 1. 2027. | Orientační výklad legislativního záměru; nepoužívat místo konečného zákona. |

## 4. Německo

| Zdroj | Právní váha a stav | Použití v ArgoMi |
|---|---|---|
| [Gesetze-im-Internet – UStG § 3c](https://www.gesetze-im-internet.de/ustg_1980/__3c.html) | Oficiální zveřejněné znění UStG; k 3. 12. 2026 obsahuje § 3c odst. 4 a limit 10 000 EUR. | Platné pravidlo do změny účinné podle vyhlášeného zákona. |
| [Gesetze-im-Internet – UStG § 13](https://www.gesetze-im-internet.de/ustg_1980/__13.html) | Závazné zveřejněné znění německého zákona o vzniku daňové povinnosti; rozlišuje Sollversteuerung, přijaté zálohy a Istversteuerung. | Určení TaxPoint podle skutečné metody prodávajícího. |
| [Gesetze-im-Internet – UStG § 20](https://www.gesetze-im-internet.de/ustg_1980/__20.html) | Závazné zveřejněné znění; Istversteuerung lze povolit na žádost při splnění zákonných podmínek. | Vyžadovat evidenci skutečného povolení a jeho účinnosti; nepředpokládat cash basis automaticky. |
| [Bundesrat-Drucksache 693/26 – JStG 2026](https://dserver.bundestag.de/brd/2026/0693-26.pdf) | Oficiální zákonodárný dokument, nikoliv účinný zákon. Bundestag schválil 12. 11. 2026; Bundesrat obdržel tisk 27. 11. 2026, lhůta 18. 12. 2026. Čl. 14 bod 8 navrhuje v § 13 odst. 1 bod 1 písm. f/g UStG vyloučit § 20 pro Non-Union/Union OSS; čl. 35 odst. 5 navrhuje účinnost čl. 14 od 1. 1. 2027. | Sledovat konečné znění transpozice čl. 66 odst. 2 VAT Directive; do vyhlášení nepovažovat za účinné národní právo. |
| [Gesetze-im-Internet – celé UStG](https://www.gesetze-im-internet.de/ustg_1980/BJNR119530979.html) | Zveřejněné znění uvádí poslední změnu zákonem z 29. 6. 2026 (BGBl. 2026 I Nr. 197); současný § 3f je označen jako zrušený. | Výchozí zdroj pro aktuální německé právo; budoucí změny kontrolovat zvlášť. |
| [Bundestag/Bundesrat – Drucksache 693/26, JStG 2026](https://dserver.bundestag.de/brd/2026/0693-26.pdf) | Oficiální zákonodárný dokument z 27. 11. 2026, znění přijaté Bundestagem 12. 11. 2026 a předložené Bundesratu; k 5. 12. 2026 čeká na další legislativní krok (lhůta 18. 12. 2026). | Článek 14 navrhuje nový § 3f, vypuštění § 3c odst. 4 a pravidlo, že registrace Union OSS se považuje za volbu. Článek 35 odst. 5 navrhuje účinnost čl. 14 od 1. 1. 2027. Jde zatím o návrh, ne účinný zákon. |
| [Bundestag – schválení JStG 2026 dne 12. 11. 2026](https://www.bundestag.de/dokumente/textarchiv/2026/kw46-de-jahressteuergesetz-1232588) | Oficiální zpráva parlamentu o přijetí návrhu Bundestagem. | Potvrzuje parlamentní fázi; nenahrazuje souhlas Bundesratu ani vyhlášení v Bundesgesetzblatt. |
| [BMF – Umsatzsteuer-Anwendungserlass, aktuální PDF](https://www.bundesfinanzministerium.de/Content/DE/Downloads/BMF_Schreiben/Steuerarten/Umsatzsteuer/Umsatzsteuer-Anwendungserlass/Umsatzsteuer-Anwendungserlass-aktuell.pdf?__blob=publicationFile&v=61) | Oficiální správní výklad. K 3. 12. 2026 je dostupná konsolidovaná verze UStAE z 13. 11. 2026; části 13.1, 13.5 a 13.6 se věnují Sollversteuerung, zálohám a Istversteuerung. Není to zákon. | Důležitý interpretační zdroj pro správní praxi a TaxPoint; vždy odlišovat od UStG a soudního výkladu. |
| [BMF – Istversteuerung, Abschnitt 20.1 UStAE](https://www.bundesfinanzministerium.de/Content/DE/Downloads/BMF_Schreiben/Steuerarten/Umsatzsteuer/Umsatzsteuer-Anwendungserlass/Umsatzsteuer-Anwendungserlass-aktuell.pdf?__blob=publicationFile) | Oficiální správní výklad; § 20 povolení je individuální správní akt a může být odvoláno; relevantní je skutečné rozhodnutí a doba účinnosti. | Evidence SellerTaxAccountingPosition pro domácí německé transakce mimo OSS. |

### 4.1 Závěry k německé transpozici

- Aktuální zveřejněné UStG a návrh JStG 2026 jsou dvě odlišné časové vrstvy.
- Návrh § 3f nesmí být použit pro plnění před jeho účinností ani považován za definitivní před souhlasem Bundesratu a vyhlášením.
- Po vyhlášení se musí porovnat finální znění, účinnost, přechodná ustanovení a konsolidované UStG. Pokud se konečný text liší od Drucksache 693/26, má přednost vyhlášený text.

## 5. Evidence ověření

Každá právní položka převzatá do implementace musí mít:
- stát/jurisdikci a identifikaci právního režimu;
- přesný článek/paragraf a odstavec;
- URL primárního zdroje;
- typ zdroje (zákon, nařízení, směrnice, metodika, legislativní návrh);
- datum publikace a datum kontroly;
- datum účinnosti od/do;
- stav: `DRAFT`, `PUBLISHED_NOT_YET_EFFECTIVE`, `EFFECTIVE`, `SUPERSEDED` nebo `UNDER_REVIEW`;
- vazbu na pravidlo/profil/verzi v ArgoMi;
- poznámku o národní transpozici a přechodných ustanoveních.

Změna legislativního návrhu nesmí automaticky přepsat publikované pravidlo. Nové znění se nejprve porovná a projde samostatným schválením/verzováním.

## 6. Pracovní kontrolní seznam

- [x] Základní unijní prameny a revidované OSS pokyny 2027 nalezeny.
- [x] Aktuální české znění a stav sněmovního tisku 218 ověřeny k 5. 12. 2026; druhé čtení je v návrhu pořadu 37. schůze, která je přerušena do 15. 12.
- [x] Aktuální německé UStG a stav JStG 2026 / Drucksache 693/26 ověřeny k 5. 12. 2026; Bundesrat další krok do 18. 12., vyhlášení zatím neproběhlo.
- [ ] Po každé změně legislativního procesu znovu ověřit český tisk 218 a německý JStG 2026.
- [ ] Po vyhlášení české a německé transpozice zpracovat rozdílovou analýzu proti návrhu a směrnici.
- [ ] Před aktivací pravidel 2027 ověřit všechna účinná a přechodná ustanovení.
- [ ] Pro každé podporované pravidlo doplnit konkrétní testovací scénáře a citaci paragrafu/článku.

## 5. Judikatura SDEU

| Zdroj | Právní váha a stav | Použití v ArgoMi |
|---|---|---|
| [SDEU, C-419/02 BUPA Hospitals, ECLI:EU:C:2006:122](https://eur-lex.europa.eu/legal-content/EN/TXT/?uri=celex:62002CJ0419) | Závazný výklad unijního práva; body 48–51 vyžadují přesnou identifikaci budoucího zboží/služby pro zdanění zálohy. | Podmínky čl. 65 VAT Directive a ochrana proti předčasnému zdanění neurčitých kreditů. |
| [SDEU, C-107/13 FIRIN, ECLI:EU:C:2014:151](https://eur-lex.europa.eu/legal-content/EN/ALL/?uri=CELEX:62013CJ0107) | Závazný výklad unijního práva; body 35–39 zdůrazňují přesnou identifikaci plnění a jistotu, že plnění nastane. | Testy skutečné zálohy podle čl. 65 a fail-closed u nejistého budoucího plnění. |

| [SDEU, C-349/96 Card Protection Plan (CPP), ECLI:EU:C:1999:93](https://curia.europa.eu/juris/showPdf.jsf?docid=101259&doclang=en) | Závazný výklad VAT Directive; body 28–30 rozlišují samostatná plnění a vedlejší plnění. Vedlejší plnění není pro zákazníka cílem samo o sobě, ale prostředkem lepšího využití hlavního plnění; bod 32 ponechává konečné skutkové posouzení vnitrostátnímu soudu. | Právní kritéria pro `ANCILLARY_TO_MAIN`; role se nesmí odvodit jen z ceny nebo názvu volby. |
| [SDEU, C-41/04 Levob Verzekeringen, ECLI:EU:C:2005:649](https://eur-lex.europa.eu/legal-content/EN/TXT/?uri=CELEX%3A62004CJ0041) | Závazný výklad; body 19–23 vyžadují posoudit všechny okolnosti a ekonomické vlastnosti transakce. Jediné objektivně nedělitelné ekonomické plnění se nesmí uměle rozdělit; konečné skutkové posouzení náleží vnitrostátnímu soudu. | Kritéria pro `COMPOSITE_COMPONENT` a zákaz automatického rozdělení ceny na samostatná daňová plnění. |
| [SDEU, C-276/09 Everything Everywhere, ECLI:EU:C:2010:730](https://eur-lex.europa.eu/legal-content/EN/TXT/?uri=CELEX%3A62009CJ0276) | Závazný výklad; body 21–24 potvrzují, že každé plnění je zásadně samostatné, ale několik formálně odlišných částí může tvořit jediné plnění, pokud nejsou nezávislé; vedlejší plnění sdílí daňové zacházení hlavního. | Doplňující kritéria pro samostatné vs. vedlejší plnění a poplatky/příplatky účtované společně s hlavním produktem. |

### 3.2 Česká transpozice ViDA – aktuální parlamentní stav

| Zdroj | Právní váha a stav | Použití v ArgoMi |
|---|---|---|
| [PSP – oficiální historie tisku 218](https://www.psp.cz/sqw/historie.sqw?t=218) | Oficiální parlamentní záznam, při kontrole uvádí stav k 3. 12. 2026. Tisk je stále v legislativním procesu; eviduje pozměňovací návrhy 2647, 2655 a 2661 podané 3. 12. 2026. | Vždy ověřit aktuální stav před aktivací českých pravidel 2027. Návrhy nejsou účinné právo. |
| [PSP – stenozáznam prvního čtení tisku 218](https://www.psp.cz/eknih/2025ps/stenprot/027schuz/bqbs/b04001001.htm) | Oficiální stenozáznam 14. 7. 2026. Předkladatel vymezuje první etapu jako OSS, elektronická rozhraní a call-off stock; další části ViDA budou následovat později. | Rozdělit českou transpozici do časových etap, nikoliv zavést jediný přepínač ViDA. |
| [EUR-Lex – prováděcí nařízení 282/2011, čl. 5b](https://eur-lex.europa.eu/legal-content/EN/TXT/?uri=CELEX:02011R0282-20250414) | Závazné prováděcí nařízení EU; vymezuje „facilitates“ pro elektronická rozhraní a výjimky, kdy platforma dodání neusnadňuje. | Právní základ pro rozhodovací vstupy marketplace / deemed-supplier; odlišit od pouhé platební brány či inzertního katalogu. |
| [Finanční správa – informace pro provozovatele elektronického rozhraní, režim EU](https://financnisprava.gov.cz/cs/mezinarodni-spoluprace/mezinarodni-spoluprace-a-dph/one-stop-shop-oss/rezim-eu/informace-pro-provozovatele-elektronickeho-rozhrani) | Oficiální metodická informace; popisuje usnadnění přes podmínky dodání, platbu, objednávku/doručení a výjimky pro pouhou platbu, inzerci či přesměrování. | Praktická kontrolní pomůcka; nesmí nahradit závazný text směrnice a posouzení konkrétního modelu. |
| [EUR-Lex – směrnice (EU) 2025/516, čl. 14a a 17a](https://eur-lex.europa.eu/eli/dir/2025/516/oj/eng) | Závazná směrnice; od 1. 1. 2027 rozšiřuje deemed-supplier pravidlo pro některá dodání zboží v EU usnadněná platformou a stanoví konec call-off stock. | Rozhodovací větev pro dodavatele neusazeného v EU; přechodný kalendář call-off stock. |
| [PSP – pozměňovací návrh 2647, dokument 31647-47861.docx](https://www.psp.cz/sqw/text/orig2.sqw?idd=283732) | Podáno Lucií Sedmihradskou 3. 12. 2026 v 08:20:43; oficiální metadata neuvádějí věcný popis. Úplný text nebyl v této rešerši dostupný. | Obsah nesmí být odhadován; před implementací získat a přečíst úplný text. |
| [PSP – pozměňovací návrh 2655, dokument 31655-47868.docx](https://www.psp.cz/sqw/text/orig2.sqw?idd=283751) | Podáno Patrikem Pařilem 3. 12. 2026 v 09:13:04; metadata: legislativně-technický návrh / úprava účinnosti. Úplný text nebyl v této rešerši dostupný. | Přesné dotčené body a termíny účinnosti ověřit z dokumentu; nevyvozovat z popisku. |
| [PSP – pozměňovací návrh 2661, dokument 31661-47875.docx](https://www.psp.cz/sqw/text/orig2.sqw?idd=283768) | Podáno Vendulou Svobodovou 3. 12. 2026 v 10:43:01; metadata popisují návrh druhé snížené sazby 6 % pro vybrané základní potraviny a další vyjmenované zboží. Návrh není schváleným právem. | Neaktivovat 6% sazbu bez schválení, vyhlášení a určení účinnosti; sazby musejí být časově verzované. |

## Historie revizí

- **1.7 · 5. 12. 2026:** doplněna judikatura SDEU k rozsahu jediného plnění: CPP C-349/96, Levob C-41/04 a Everything Everywhere C-276/09. Vymezeno, že klasifikace vychází z objektivních okolností a typického zákazníka; cena ani označení volby nejsou samostatným rozhodovacím kritériem.


- **1.6 · 5. 12. 2026:** aktualizován český parlamentní harmonogram (tisk 218 jako bod 8 druhých čtení; schůze přerušena do 15. 12.) a německý JStG 2026 (Bundestag přijal, Bundesrat lhůta 18. 12.). Ověřeno přesné znění čl. 14 bodu 8 k vyloučení § 20 pro OSS podle § 18i/§ 18j; návrh stále není vyhlášeným zákonem.

- **1.5 · 3. 12. 2026:** doplněny závazné zdroje k platformnímu usnadnění (čl. 5b nařízení 282/2011), oficiální metodika Finanční správy, rozšířený čl. 14a a přechodný konec call-off stock. Vymezen vlastní e-shop versus marketplace. Bez implementace.

- **1.3 · 3. 12. 2026:** doplněny primární zdroje a návrhové důsledky českého § 20a/§ 21, hranice použití českého tax point při přeshraničním místě plnění a OSS/IOSS reportingu. Původní stav tisku 218 byl následně opraven revizí 1.4 podle aktualizované stránky PSP se stavem k 3. 12. 2026. Bez implementace.

- **1.2 · 3. 12. 2026:** doplněny změny čl. 66 pro Union/Non-Union OSS, čl. 63/65, německý návrh JStG 2026 (Bundesrat 693/26) vylučující § 20 UStG pro § 18j/§ 18i a judikatura SDEU k přesně identifikovaným zálohám. Bez implementace.

- **1.1 · 3. 12. 2026:** doplněny české § 20a/§ 21 a německé § 13/§ 20 UStG a aktuální UStAE k daňovému okamžiku a metodě zdanění. Bez implementace.
- **1.0 · 3. 12. 2026:** první centrální registr oficiálních pramenů EU, ČR a Německa; zaznamenán právní status zdrojů a legislativní stav k 3. 12. 2026.
