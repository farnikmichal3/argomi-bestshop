# Registr oficiálních zdrojů pro DPH (Tax)

**Verze:** 1.1 · 3. 12. 2026  
**Vlastník:** modul `Tax`  
**Navazuje na:** `docs/TAX-CONTEXT.md`, `docs/ROADMAP.md`

Tento registr je pracovní evidencí oficiálních právních a správních zdrojů pro daňovou logiku ArgoMi. Nejde o obecný seznam odkazů: u každého zdroje uvádí jeho právní váhu, časový stav a účel použití. Stav je zachycen k **3. 12. 2026**; před implementací nebo produkční aktivací se musí znovu ověřit.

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
| [PSP – sněmovní tisk 218, novela DPH – EU](https://www.psp.cz/sqw/historie.sqw?o=10&t=218) | Oficiální legislativní stav. K 3. 12. 2026: první čtení 14. 7. 2026, rozpočtový výbor doporučil schválení 17. 9. 2026; návrh zůstává v legislativním procesu. Dne 3. 12. 2026 byly vloženy další pozměňovací návrhy. | Návrh k implementaci ViDA nesmí být považován za platné právo. Před použitím ověřit konečné hlasování, Senát, podpis, vyhlášení a účinnost. |
| [Finanční správa – OSS](https://financnisprava.gov.cz/cs/mezinarodni-spoluprace/mezinarodni-spoluprace-a-dph/one-stop-shop-oss) | Oficiální správní informace. | Praktický postup registrace a vykazování OSS; právní podmínky ověřit v zákoně a směrnici. |

**Otevřený bod:** sněmovní tisk 218 je legislativní návrh, nikoliv vyhlášená novela. Budoucí konsolidované znění v e-Sbírce se nesmí zaměnit za úplnou ViDA transpozici, pokud v něm příslušné ustanovení ještě není obsaženo.

## 4. Německo

| Zdroj | Právní váha a stav | Použití v ArgoMi |
|---|---|---|
| [Gesetze-im-Internet – UStG § 3c](https://www.gesetze-im-internet.de/ustg_1980/__3c.html) | Oficiální zveřejněné znění UStG; k 3. 12. 2026 obsahuje § 3c odst. 4 a limit 10 000 EUR. | Platné pravidlo do změny účinné podle vyhlášeného zákona. |
| [Gesetze-im-Internet – UStG § 13](https://www.gesetze-im-internet.de/ustg_1980/__13.html) | Závazné zveřejněné znění německého zákona o vzniku daňové povinnosti; rozlišuje Sollversteuerung, přijaté zálohy a Istversteuerung. | Určení TaxPoint podle skutečné metody prodávajícího. |
| [Gesetze-im-Internet – UStG § 20](https://www.gesetze-im-internet.de/ustg_1980/__20.html) | Závazné zveřejněné znění; Istversteuerung lze povolit na žádost při splnění zákonných podmínek. | Vyžadovat evidenci skutečného povolení a jeho účinnosti; nepředpokládat cash basis automaticky. |
| [Gesetze-im-Internet – celé UStG](https://www.gesetze-im-internet.de/ustg_1980/BJNR119530979.html) | Zveřejněné znění uvádí poslední změnu zákonem z 29. 6. 2026 (BGBl. 2026 I Nr. 197); současný § 3f je označen jako zrušený. | Výchozí zdroj pro aktuální německé právo; budoucí změny kontrolovat zvlášť. |
| [Bundestag/Bundesrat – Drucksache 693/26, JStG 2026](https://dserver.bundestag.de/brd/2026/0693-26.pdf) | Oficiální zákonodárný dokument z 27. 11. 2026, zákonodárný návrh přijatý Bundestagem 12. 11. 2026 a předložený Bundesratu; k 3. 12. 2026 čeká na další legislativní krok. | Článek 14 navrhuje nový § 3f, vypuštění § 3c odst. 4 a pravidlo, že registrace Union OSS se považuje za volbu. Článek 35 odst. 5 navrhuje účinnost čl. 14 od 1. 1. 2027. Jde zatím o návrh, ne účinný zákon. |
| [Bundestag – schválení JStG 2026 dne 12. 11. 2026](https://www.bundestag.de/dokumente/textarchiv/2026/kw46-de-jahressteuergesetz-1232588) | Oficiální zpráva parlamentu o přijetí návrhu Bundestagem. | Potvrzuje parlamentní fázi; nenahrazuje souhlas Bundesratu ani vyhlášení v Bundesgesetzblatt. |
| [BMF – Umsatzsteuer-Anwendungserlass, aktuální PDF](https://www.bundesfinanzministerium.de/Content/DE/Downloads/BMF_Schreiben/Steuerarten/Umsatzsteuer/Umsatzsteuer-Anwendungserlass/Umsatzsteuer-Anwendungserlass-aktuell.pdf?__blob=publicationFile&v=61) | Oficiální správní výklad. K 3. 12. 2026 je dostupná konsolidovaná verze UStAE z 13. 11. 2026; části 13.1, 13.5 a 13.6 se věnují Sollversteuerung, zálohám a Istversteuerung. Není to zákon. | Důležitý interpretační zdroj pro správní praxi a TaxPoint; vždy odlišovat od UStG a soudního výkladu. |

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
- [x] Aktuální české znění a stav sněmovního tisku 218 ověřeny k 3. 12. 2026.
- [x] Aktuální německé UStG a stav JStG 2026 / Drucksache 693/26 ověřeny k 3. 12. 2026.
- [ ] Po každé změně legislativního procesu znovu ověřit český tisk 218 a německý JStG 2026.
- [ ] Po vyhlášení české a německé transpozice zpracovat rozdílovou analýzu proti návrhu a směrnici.
- [ ] Před aktivací pravidel 2027 ověřit všechna účinná a přechodná ustanovení.
- [ ] Pro každé podporované pravidlo doplnit konkrétní testovací scénáře a citaci paragrafu/článku.

## Historie revizí

- **1.1 · 3. 12. 2026:** doplněny české § 20a/§ 21 a německé § 13/§ 20 UStG a aktuální UStAE k daňovému okamžiku a metodě zdanění. Bez implementace.
- **1.0 · 3. 12. 2026:** první centrální registr oficiálních pramenů EU, ČR a Německa; zaznamenán právní status zdrojů a legislativní stav k 3. 12. 2026.
