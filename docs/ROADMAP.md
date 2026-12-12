# ArgoMi-BestShop – plán vývoje (ROADMAP)

Verze dokumentu 3.317 · 12. 12. 2026 · navazuje na `ZAMER.md`, `STRUKTURA.md`, `DATABASE.md` a `TRANSLATIONS.md`

Tento dokument je **živý seznam kroků**, ke kterému se vracíme a na který navazujeme. Po každé pracovní session aktualizujeme stavy. Po dokončení každé etapy F následuje samostatný kontrolní mezikrok mezi etapami (např. F5 → F6); další etapa nezačne, dokud není mezikrok uzavřen.

## 1. Jak s plánem pracovat

### Stavy kroků

| Stav | Význam |
|---|---|
| `[HOTOVO]` | Krok splňuje definici hotovo (viz níže). |
| `[ROZDĚLÁNO]` | Na kroku se právě pracuje, nebo je hotový koncept čekající na kontrolu. Nejvýše 3 najednou. |
| `[K ÚPRAVĚ]` | Dříve hotový krok se musí upravit (změna rozhodnutí, chyba, přejmenování). |
| `[PLÁN]` | Naplánováno, zatím se nezačalo. |
| `[ROZHODNOUT]` | Čeká na rozhodnutí autora. Navazující kroky nelze začít. |
| `[BLOKOVÁNO]` | Nelze pokračovat kvůli externí překážce (uvede se důvod). |
| `[ZRUŠENO]` | Krok se nebude dělat (uvede se důvod, krok se nemaže). |

### Pravidla vedení

1. **ID kroku** (např. `F5-10`) se nikdy nemění ani nepřečísluje. Nový krok dostane další číslo ve fázi, zrušený krok zůstane s označením `[ZRUŠENO]`.
2. **Jeden krok = jeden ověřitelný výsledek.** Když se při práci ukáže, že je krok velký, rozdělíme ho na nové kroky (např. `F5-10a`, `F5-10b`) a původní označíme jako rozdělený.
3. **Commit a pull request** obsahují ID kroku v názvu (např. `F5-10: Repozitář produktů`).
4. **Rozhodnutí** nejdřív do ZAMER (nebo ADR), potom se mění stav kroku.
5. Při změně stavu se mění i souhrn v kapitole 2 (pokud je plán generovaný skriptem, přegeneruje se).
6. Po každé etapě F se provede samostatný kontrolní mezikrok mezi dokončenou a následující etapou. V něm se připomínky autora klasifikují jako již plánované, opomenuté, nové funkcionality nebo opravy; podle výsledku se ověří a aktualizuje roadmapa a dokumentace. Mezikrok je řízená brána, nikoliv implementační krok a nezapočítává se do počtu očíslovaných úkolů.
7. Každá obsahová změna dokumentace zvýší její vlastní verzi/revizi a aktualizuje datum i historii změn. Záznam musí popisovat skutečný stav implementace a uvádět CI i lokální ověření pouze tehdy, když jsou skutečně potvrzené. Před zahájením další etapy se opraví zastaralé nebo rozporné údaje v dotčených dokumentech.

### Definice hotovo pro kódové kroky

1. Kód odpovídá ADR a zásadám projektu (`declare(strict_types=1)`, striktní DI, žádné statické přístupy, dotazy pouze v repozitářích).
2. PHPStan level max bez výjimek a bez baseline.
3. Texty a formáty jsou v databázi v obou jazycích (žádné napevno zapsané řetězce, měny a čísla).
4. Provedena bezpečnostní kontrola: vstup, výstup (striktní escapování HTML), oprávnění.
5. Dokumentace: README modulu, případně ADR.
6. Pro demo produkty jsou k dispozici demo data a ověření.

### Milníky

| Milník | Obsah |
|---|---|
| **M1: první nasazení** | F0 až F12, F14, F15, F17; z F13 jen základ nad MySQL FULLTEXT; demo produkty 1 až 3 |
| **M2** | F18 (vlna 2: sada, množstevní slevy, předobjednávka, neceločíselné množství) |
| **M3** | F19 (speciální scénáře: dlažba, licence, věkové omezení, vratné zálohy a poukaz; produkty 10–13) |
| **M4** | F20 (vlna 4: fotokniha, nahrání souboru a předplatné; produkty 14–15) |
| **M5** | F21 (funkce, na kterých obchodník stojí; průběžně) |
| **Průběžně** | F16 (výuka) navazuje na hotové fáze |
| **Každá etapa F** | Po dokončení funkční etapy následuje samostatný milník „Úklid a zkrášlení“: Latte, CSS/SCSS, JavaScript, konzistence UI/UX, responzivita, odstranění mrtvého kódu a opětovné spuštění všech kontrol. Milník je součástí plánované kapacity etapy, nikoliv náhradou za funkční testy. |

## 2. Přehled stavu

Celkem **563 očíslovaných kroků**: hotovo 241, rozděláno 2, k úpravě 1, rozhodnout 0, blokováno 0, plán 312, zrušeno 7. Kontrolní mezikroky mezi etapami se do tohoto součtu nezapočítávají.

| Fáze | Název | Kroků | HOTOVO | ROZDĚLÁNO | K ÚPRAVĚ | ROZHODNOUT | BLOKOVÁNO | PLÁN | ZRUŠENO |
|---|---|---:|---:|---:|---:|---:|---:|---:|---:|
| F0 | Rozhodnutí a dokumentace | 54 | 54 | 0 | 0 | 0 | 0 | 0 | 0 |
| F1 | Prostředí a repozitář | 39 | 38 | 0 | 0 | 0 | 0 | 0 | 1 |
| F2 | Sdílené jádro (Shared) | 20 | 20 | 0 | 0 | 0 | 0 | 0 | 0 |
| F3 | Databáze a migrace | 35 | 33 | 0 | 0 | 0 | 0 | 1 | 1 |
| F4 | Překlady v databázi | 29 | 24 | 0 | 0 | 0 | 0 | 0 | 5 |
| F5 | Catalog (vlna 1) | 41 | 41 | 0 | 0 | 0 | 0 | 0 | 0 |
| F6 | Tax, Pricing, Inventory | 30 | 28 | 2 | 0 | 0 | 0 | 0 | 0 |
| F7 | Cart | 16 | 0 | 0 | 0 | 0 | 0 | 16 | 0 |
| F8 | Zákazníci a administrátoři | 21 | 2 | 0 | 0 | 0 | 0 | 19 | 0 |
| F9 | Orders a Checkout | 27 | 0 | 0 | 0 | 0 | 0 | 27 | 0 |
| F10 | Shipping, Payments, Mailing | 24 | 0 | 0 | 0 | 0 | 0 | 24 | 0 |
| F11 | Front UI | 23 | 0 | 1 | 0 | 0 | 0 | 22 | 0 |
| F12 | Admin UI | 27 | 0 | 0 | 0 | 0 | 0 | 27 | 0 |
| F13 | Vyhledávání | 10 | 0 | 0 | 0 | 0 | 0 | 10 | 0 |
| F14 | Bezpečnost a kvalita | 26 | 0 | 0 | 0 | 0 | 0 | 26 | 0 |
| F15 | Provoz a hostování | 18 | 0 | 0 | 0 | 0 | 0 | 18 | 0 |
| F16 | Výuka | 36 | 0 | 0 | 1 | 0 | 0 | 35 | 0 |
| F17 | Milník 1: první nasazení | 11 | 0 | 0 | 0 | 0 | 0 | 11 | 0 |
| F18 | Vlna 2: ceny a sklad | 18 | 0 | 0 | 0 | 0 | 0 | 18 | 0 |
| F19 | Speciální scénáře | 22 | 0 | 0 | 0 | 0 | 0 | 22 | 0 |
| F20 | Vlna 4: pokročilé konfigurace | 14 | 0 | 0 | 0 | 0 | 0 | 14 | 0 |
| F21 | Funkce, na kterých obchodník stojí | 22 | 0 | 0 | 0 | 0 | 0 | 22 | 0 |

### v3.316 (12. 12. 2026)

- F6-28 – sjednocení testovacího databázového účtu: lokální i CI konfigurace používají pro Nette Database Explorer a Nextras DBAL stejný účet `argomi_app`. Lokální účet má nad `argomi_bestshop` nadále pouze CRUD a plná oprávnění pouze nad `argomi_bestshop_test`; CI vytváří jediný účet s oprávněními omezenými na testovací databázi.
- Zpřísněna fail-closed kontrola `bin/console-testing`: nyní vyžaduje přesný účet `argomi_app` u obou připojení, nikoliv pouze neprázdné jméno migračního účtu. Integrační bootstrap i `DbTestResetCommand` povolují odpovídající lokální a CI identity.
- Aktualizovány `config/local.testing.neon.example`, CI workflow a databázová dokumentace. Vývojový migrační účet `argomi_migrator` zůstává zachován pro oddělené migrace `argomi_bestshop`; nebyl automaticky odstraněn. Bez změny schématu a bez nové migrace.
- CI run [48952704258](https://github.com/farnikmichal3/argomi-bestshop/actions/runs/48952704258) na commitu `d2a6271` prošel: 117 migrací od nuly, 162 PHPT testů (1 záměrný skip), PHPStan bez chyb, CS-Fixer 0/506 a Deptrac. Lokální konfigurace a opakovatelnost resetu čekají na uživatelské ověření. F6-28 zůstává ROZDĚLÁNO; po lokálním ověření bezpečného resetu následuje audit Latte, CSS/SCSS, JavaScriptu, administračních workflow, UX a responzivity. F6-27b zůstává ROZDĚLÁNO do potvrzení lokálních kontrol.

### v3.314 (9. 12. 2026)

- F6-27b: implementována historie veřejné dostupnosti variant a historický výpočet referenční ceny včetně poslední ceny před začátkem okna, časové osy dostupnosti, pevných zákaznických voleb, verze výpočetního modelu a auditních ID důkazů. Automatický výsledek je fail-closed a omezený na kompletní ceny včetně daně; netto složky a neúplné historické podklady jdou k ručnímu posouzení.
- F6-27c uzavřeno bezpečným veřejným kontraktem. Promo/kampaňový workflow neexistuje, proto není deklarována integrace veřejného oznámení slevy.
- CI run `48289834080` prošel: 116 SQL migrací, 161 PHPT testů (1 záměrný skip), PHPStan, coding standards a Deptrac. Lokální aplikační/testovací migrace a `check.bat` čekají na potvrzení.
- Inventář ze dne 9. 12. 2026: 116 SQL migrací (50 structures, 7 basic-data, 59 dummy-data), 81 aplikačních tabulek, 131 fyzických FK a 161 PHPT souborů.

### v3.313 (9. 12. 2026)
- **F6-27a HOTOVO – doménový kontrakt referenční ceny:** uživatel schválil kontrakt pro CZ/DE včetně cenově proměnných konfigurací. Přijat ADR-0003 a synchronizovány kapitola 17 `docs/ZAMER.md` (rev. 1.68) a `app/Modules/Pricing/README.md` (rev. 3.20). Rozhodnutí rozlišuje veřejné a skutečně individuální nabídky, tržní/měnovou/kanálovou identitu, stabilní identitu konfigurace, verzované parametrické vzorce, historickou daň a ruční posouzení neúplných či právně neověřených případů. Bez změny kódu, schématu, migrací nebo testů.
- **F6-27b ROZDĚLÁNO:** následuje návrh a realizace historického výpočtu; F6-27c a F6-28/F6-29 zůstávají před dokončením F6.
- F6 zůstává 28 HOTOVO, 1 ROZDĚLÁNO, 1 PLÁN; celkový souhrn se nemění: 241 HOTOVO, 1 ROZDĚLÁNO, 1 K ÚPRAVĚ, 313 PLÁN, 7 ZRUŠENO.
### v3.312 (9. 12. 2026)
- F6-27 bylo po odsouhlasení uživatelem rozděleno na tři navazující části: (a) právní/doménový kontrakt, (b) historický výpočet celkové spotřebitelské ceny a (c) napojení na skutečné oznámení slevy. Zůstává jeden roadmapový krok, takže součty milníků se nemění. F6-27a musí být uzavřeno před návrhem schématu a implementací; F6-28 „Úklid a zkrášlení“ následuje až po F6-27.
- CI pro dokumentační aktualizaci Pricing README (F6-27) úspěšně dokončilo run [48263510714](https://github.com/farnikmichal3/argomi-bestshop/actions/runs/48263510714).
### v3.311 (9. 12. 2026)
- Pricing README aktualizováno na revizi 3.18: doplněn prvotní právní audit F6-27 pro CZ/DE s odkazy na oficiální předpisy a pokyny a se seznamem dosud otevřených technických otázek. F6-27 zůstává ROZDĚLÁNO; bez změny schématu a kódu.
- F6-25 dokumentační kontrola CI runem [48263030934](https://github.com/farnikmichal3/argomi-bestshop/actions/runs/48263030934) úspěšně prošla. Nová aktualizace Pricing README je rovněž pouze dokumentační a nevyžaduje migrace ani lokální testy.
### v3.310 (9. 12. 2026)
- F6-25 dokumentační commit prošel CI runem [48263030934](https://github.com/farnikmichal3/argomi-bestshop/actions/runs/48263030934). Šlo pouze o dokumentaci; CI ověřilo běžný workflow projektu, nebyly změněny aplikace, migrace ani testy.
- Zahájen F6-27 – právní audit referenční ceny při oznámení slev pro CZ/DE. Předběžně ověřeny EU čl. 6a a pokyny Komise, český § 12a a německý § 11 PAngV. Otevřené návrhové body: cena účinná na začátku 30denního okna, daňově úplná spotřebitelská cena, odlišnosti nového zboží a postupných slev v CZ/DE, individuální versus veřejné slevové kódy, prodejní kanál a konfigurace produktu. Zatím bez změny ZAMĚRU, kódu nebo schématu; čeká na uzavření právního a technického rozsahu.
- F6: 28 hotovo, 1 rozpracováno, 1 plánováno. Celkový souhrn: 241 hotovo, 1 rozpracováno, 1 k úpravě, 313 plánováno, 7 zrušeno.
### v3.309 (9. 12. 2026)
- **F6-25 HOTOVO – kompletní dokumentace Tax, Pricing a Inventory:** všechny tři README byly porovnány s aktuálními veřejnými kontrakty, aplikačními službami, databázovou persistencí, administračními presentery, migracemi a PHPT testy. Tax dokumentace byla srovnána s aktuálním stavem profilů/verzí, administračního workflow, chráněných registrací, auditovaného reveal API, HMAC reindexu a relačního katalogu scénářů; výslovně rozlišuje implementovaný technický základ od dosud neověřených právních konfigurací a odložené Orders orchestrace. Pricing dokumentace popisuje explicitní `MarketContext`, transakční zápis a append-only historii, přesnost minor units a odděluje hotový F6-26 od plánovaného právního pravidla F6-27. Inventory dokumentace doplňuje role, audit autora, pravidla ručních pohybů a zákaz ručního `sale`.
- Aktualizovány revize `app/Modules/Tax/README.md` 5.26, `app/Modules/Pricing/README.md` 3.17 a `app/Modules/Inventory/README.md` 2.3. Ověřený testovací rozsah modulů: Tax 28, Pricing 10 a Inventory 13 PHPT souborů; celá sada zůstává 158 PHPT. Bez změny aplikačního kódu, databázového schématu, migrací nebo testů; jde o dokumentační krok, proto není uváděno nové CI/lokální ověření.
Celkový souhrn: 241 hotovo, 1 rozpracováno, 1 k úpravě, 313 plánováno, 7 zrušeno.
### v3.308 (9. 12. 2026)
- **F6-24 HOTOVO – audit textů modulů (cs, en):** ověřena dostupnost českých a anglických textů Tax, Pricing a Inventory. Zjištěna a opravena chyba vlastnictví: samostatná administrační stránka Inventory nesprávně načítala texty z domény Catalog. Presenter i formuláře nyní používají `TranslationDomain::Admin`; dopředná migrace `2026-12-09-080000-move-inventory-admin-translations.sql` přesunula všechny klíče `inventory.*` do `admin_message_translation` a zachovala hodnoty i metadata. Původní historický seed zůstal neměnný. Tax používá Admin, Pricing zůstává v Catalog, protože jeho UI je součástí editoru produktu.
- CI run [48256849930](https://github.com/farnikmichal3/argomi-bestshop/actions/runs/48256849930) prošel včetně migrací aplikační i migrační databáze, PHPT testů, PHPStan, coding standards a Deptrac. Uživatel potvrdil lokální `migrations:continue` pro obě databáze, `translations:check`, `check.bat` (`All active checks passed`) i funkční zobrazení v administraci.
Celkový souhrn: 241 hotovo, 0 rozpracováno, 1 k úpravě, 314 plánováno, 7 zrušeno.

### v3.307 (9. 12. 2026)
- **F6-23 HOTOVO – regresní testy rezervace a odpisu:** rozšířeny stávající MySQL integrační testy bez změny produkční logiky a bez nové migrace. `StockReservationIntegration.phpt` nově ověřuje odmítnutí neplatného ID varianty, nulového množství, nebudoucí expirace, neplatného limitu dávky, neplatného ULID a neexistující rezervace; zároveň ověřuje přesnost množství `2.125` a `3.125`. `StockReservationConsumptionIntegration.phpt` ověřuje, že demo ani neumístěná objednávka nesmí spotřebovat rezervaci ani změnit fyzický či rezervovaný sklad; rezervace zůstává aktivní a teprve umístěná živá objednávka může provést odpis.
- CI run [48252106790](https://github.com/farnikmichal3/argomi-bestshop/actions/runs/48252106790) prošel včetně MySQL migrací, integračních testů, PHPStan, coding standards a Deptrac. Uživatel potvrdil lokální `check.bat`: `All active checks passed`. Změny testů jsou v commitech `1657e181d46e4320c7e21cc9e8ab6260f24df340` a `9ab1deecc90f75418a540992cd5824163207fe3c`. Počet PHPT souborů se nezměnil, protože byly rozšířeny dva existující testy.
- Inventář před F6-24: 113 SQL migrací (48 structures, 7 basic-data, 58 dummy-data), 80 aplikačních tabulek, 130 fyzických FK a 158 PHPT souborů. F6: 26 hotovo, 0 rozpracováno, 4 plánováno. Celkový souhrn: 239 hotovo, 0 rozpracováno, 1 k úpravě, 316 plánováno, 7 zrušeno.

### v3.306 (9. 12. 2026)
- **F6-22 HOTOVO – administrační sklad:** dokončeno veřejné čtecí API přehledu zásob a historie pohybů, stránka `/admin/inventory` a formuláře příjmu, vratky a korekce přes `InventoryFacade`. Role `inventory_viewer` má pouze čtení, `inventory_manager` může provádět ruční skladové pohyby a `admin` má plný přístup. Serverová autorizace je povinná; ruční `sale` není dostupné.
- `stock_movement` nově eviduje typ autora a vazbu na administrátorský účet. Historické pohyby zůstávají označené `legacy`, pokud jejich skutečného autora nelze doložit; žádná zpětně vymyšlená atribuce. `receipt`, `return` a `adjustment` vyžadují aktivního administrátora; `sale` je vázáno na spotřebu rezervace a objednávkovou položku.
- Admin UI používá překlady z databáze CS/EN. Po nahlášení chybějících popisků formulářů byly doplněny explicitní Latte labely pro variantu, množství a poznámku; uživatel potvrdil, že zobrazení i překlady nyní fungují.
- CI run [48245860769](https://github.com/farnikmichal3/argomi-bestshop/actions/runs/48245860769) prošel: 113 migračních souborů ověřených na aplikační i migrační DB, 158 PHPT testů (1 záměrně přeskočen kvůli absenci aktivního admin účtu v CI), PHPStan, coding standards a Deptrac. Uživatel potvrdil lokální `check.bat` (`All active checks passed`) i funkční zobrazení admin skladu a překladů.
- Aktuální inventář: 113 SQL migrací (48 structures, 7 basic-data, 58 dummy-data), 80 aplikačních tabulek, 130 fyzických FK a 158 PHPT testů. F6: 25 hotovo, 0 rozpracováno, 5 plánováno. Celkový souhrn: 238 hotovo, 0 rozpracováno, 1 k úpravě, 317 plánováno, 7 zrušeno.

### v3.305 (8. 12. 2026)
- **F6-21 uzavřen jako HOTOVO:** uživatel potvrdil lokální `check.bat`: `All active checks passed`. Implementace, aplikační/testovací migrace i CI run `48002786401` jsou doloženy ve v3.304; počty a inventář se nemění.
- Zahájen **F6-22 – administrační příjem zboží a korekce skladu**. Schváleny oddělené role `inventory_viewer` (pouze čtení) a `inventory_manager` (příjem, vratka, korekce); `admin` má plný přístup. UI bude používat veřejné Inventory API, serverové oprávnění a nesmí umožnit ruční zápis `sale`.

### v3.304 (8. 12. 2026)
- **F6-21 HOTOVO – události nízkého a nulového skladu:** přidán per-variant `stock_item.low_stock_threshold`; hodnota `0.000` upozornění `StockLow` vypíná. Veřejná fasáda `InventoryFacade::setLowStockThreshold()` umožňuje nastavení limitu pro konkrétní variantu. Události `StockLow` a `OutOfStock` se vyhodnocují při změně fyzických zásob, rezervaci i změně limitu a emitují se pouze při odpovídajícím přechodu dostupnosti. `OutOfStock` se nevyvolá pro variantu s povoleným backorderem. Události zůstávají synchronními doménovými událostmi; bez konzumentů se nepřemosťují do Transactional Outboxu.
- Migrace `2026-12-08-090000-stock-low-threshold.sql` přidává nezáporný decimal limit bez nové tabulky a FK. Test `StockLevelEventsIntegration.phpt` ověřuje přechody StockLow/OutOfStock, změnu limitu, rezervaci a backorder. CI run [48002786401](https://github.com/farnikmichal3/argomi-bestshop/actions/runs/48002786401) prošel: 110 SQL migrací, 153 PHPT testů, PHPStan, coding standards a Deptrac. Uživatel následně potvrdil lokální aplikační i testovací migrace a `check.bat`: `All active checks passed`.
- Aktuální inventář ověřen ze stromu `main`: 110 SQL migrací (47 structures, 6 basic-data, 57 dummy-data), 80 aplikačních tabulek, 129 fyzických FK a 153 PHPT testů. F6-21 nemění počet tabulek ani FK.
- Souhrn: 237 hotovo, 1 rozpracováno, 1 k úpravě, 317 plánováno a 7 zrušeno. F6: 24 hotovo, 0 rozpracováno, 6 plánováno. Následuje F6-22 – administrační příjem zboží a korekce skladu.

### v3.303 (8. 12. 2026)
- **F6-20 HOTOVO – souběžná rezervace posledního kusu:** audit potvrdil, že produkční rezervační cesta již zamyká skladový řádek přes `SELECT ... FOR UPDATE` a dostupnost ověřuje až po získání zámku; produkční logika proto nebyla zbytečně měněna. Přidán `StockReservationConcurrencyIntegration.phpt`, který používá dvě nezávislá aplikační spojení, ověřuje čekání na zámek, odmítnutí druhé rezervace po potvrzení první a zachování právě jedné aktivní rezervace i `quantity_reserved = 1.000`. Cleanup testu bezpečně obnovuje původní skladové hodnoty a odstraňuje testovací rezervace.
- CI run [47998892655](https://github.com/farnikmichal3/argomi-bestshop/actions/runs/47998892655) prošel: 109 SQL migrací ověřeno, 152 PHPT testů, PHPStan, coding standards a Deptrac. Uživatel následně potvrdil lokální `check.bat`: `All active checks passed`. F6-20 nepřidává migraci, tabulku ani změnu schématu; testuje souběh rezervací, nikoliv dosud neexistující Orders workflow. Napojení skutečného objednávkového procesu zůstává ve F9.
- Souhrn: 236 hotovo, 1 rozpracováno, 1 k úpravě, 318 plánováno a 7 zrušeno. F6: 23 hotovo, 0 rozpracováno, 7 plánováno. Následuje F6-21 – události `StockLow` a `OutOfStock`.

### v3.302 (7. 12. 2026)
- **F6-19 HOTOVO – úplná evidence ostatních pohybů skladu:** veřejné Inventory API přes `InventoryFacade::receiveStock()`, `returnStock()` a `adjustStock()` zapisuje příjem, vratku a korekci. Příjem/vratka vyžadují kladné množství; korekce přijímá kladnou i zápornou změnu, nikdy však nesmí snížit fyzický stav pod nulu ani pod rezervované množství. Každá změna `stock_item.quantity_on_hand` a odpovídající `stock_movement` probíhá atomicky v jedné transakci, s přesným `Quantity`. Prodejní odpis `sale` zůstává vyhrazený spotřebě rezervace ve F6-18 a nelze jej obejít obecným API. Historie pohybů je databázově append-only (UPDATE/DELETE blokují triggery).
- Přidány veřejné kontrakty `StockMovementWriter`, typované důvody `StockMovementReason`, aplikační služba/repozitář a Nette Database Explorer persistence s uzamčením skladového řádku. Migrace `2026-12-07-080000-stock-movement-append-only.sql` přidává ochranu historie; integrační test `StockMovementIntegration.phpt` ověřuje operace, přesná množství a integritu. CI je čisté a uživatel potvrdil lokální migrace aplikační i testovací DB a `check.bat`: `All active checks passed`. Inventář: 109 SQL migrací (46 structures, 6 basic-data, 57 dummy-data), 151 PHPT testů; aplikační schéma zůstává na 80 tabulkách a 129 FK.
- Souhrn: 235 hotovo, 1 rozpracováno, 1 k úpravě, 319 plánováno a 7 zrušeno. F6: 22 hotovo, 0 rozpracováno, 8 plánováno. Následuje F6-20 – souběžné objednávky na poslední kus.

### v3.301 (7. 12. 2026)
- **F6-18 HOTOVO – spotřeba rezervace při objednávce:** veřejná metoda `InventoryFacade::consumeReservationForOrderItem()` atomicky propojuje rezervaci s položkou umístěné živé objednávky. Ověřuje identitu varianty a přesné množství, odmítá demo/neumístěné objednávky, zamyká relevantní řádky, snižuje `quantity_on_hand` i `quantity_reserved`, nastaví rezervaci na `consumed` a vloží `stock_movement` s `reason = sale` a referencí na `shop_order_item`. Opakované zpracování je idempotentní; prošlá rezervace se uvolní jako `expired` bez fyzického odpisu. Objednávkový workflow zatím neexistuje a napojení přes veřejné API patří do F9.
- Migrace `2026-12-07-070000-stock-order-consumption.sql` rozšiřuje stav rezervace, přidává unikátní vazbu na `shop_order_item` a databázovou ochranu proti pohybům demo objednávek. Přidán `StockReservationConsumptionIntegration.phpt`; opraven testovací fixture pro vytvoření nové objednávky s kompletním daňovým snapshotem. CI run `47827774789` prošel: 108 SQL migrací, 150 PHPT testů, PHPStan, coding standards a Deptrac. Uživatel potvrdil aplikační i testovací migrace a lokální `check.bat`: `All active checks passed`.
- Souhrn: 234 hotovo, 1 rozpracováno, 1 k úpravě, 320 plánováno a 7 zrušeno. F6: 21 hotovo, 0 rozpracováno, 9 plánováno.

### v3.298 (7. 12. 2026)
- **F6-16 HOTOVO:** CI run `47806266184` prošel po opravě zastaralé enum case v testu `InventoryFacade.phpt`; uživatel následně potvrdil lokální `check.bat`: `All active checks passed`. Dostupnost rozlišuje `in_stock`, `out_of_stock`, `backorder`, `untracked` a `missing_stock_record`. Backorder nepřidává fyzické množství. Bez změny schématu a bez migrace.
- **F6-17 HOTOVO – rezervace skladu:** implementován samostatný životní cyklus rezervace (ULID, varianta, přesné množství, stav, expirace a čas dokončení), transakční vytvoření/uvolnění/expirace, idempotentní dokončení a bezpečné dávkové vypršení. Fyzická rezervace nepřekročí dostupné zásoby; backorder nevytváří rezervaci nad sklad. Přidána strukturální migrace `2026-12-07-060000-stock-reservations.sql`. CI prošlo a uživatel potvrdil lokální migrace aplikační i testovací DB a `check.bat`: `All active checks passed`. Testovací sada má 149 PHPT testů. Úplná evidence příjmů, korekcí a dalších skladových změn zůstává ve F6-19; prodejní pohyb při spotřebě rezervace je realizován ve F6-18.
- **F6-18 – průběžná implementace odpisu skladu při objednávce:** veřejné Inventory API nyní umí atomicky převést aktivní rezervaci na spotřebu konkrétní položky umístěné živé objednávky. Ověřuje shodu varianty a přesného množství, odmítá demo/neumístěné objednávky, v jedné transakci sníží `quantity_on_hand` i `quantity_reserved`, uzavře rezervaci jako `consumed` a zapíše `sale` pohyb navázaný na `shop_order_item`. Opakované zpracování stejné položky je idempotentní. Migrace `2026-12-07-070000-stock-order-consumption.sql`; přidán integrační test. Objednávkový workflow zatím neexistuje a napojí jej až F9 přes veřejné API. CI a lokální ověření této části čekají.
- Souhrn: 233 hotovo, 2 rozpracováno, 1 k úpravě, 320 plánováno a 7 zrušeno. F6: 20 hotovo, 1 rozpracováno, 9 plánováno.

### v3.297 (7. 12. 2026)
- **F6-15 HOTOVO:** po CI runu `47802629785` uživatel potvrdil lokální `check.bat` jako `All active checks passed`. Veřejná fasáda Inventory, DTO, DI registrace, integrační testy a dokumentace jsou uzavřené; bez nové migrace.
- Zahájen **F6-16 – dostupnost varianty**. Read model nyní rozlišuje `in_stock`, `out_of_stock` a `backorder`; nesledované varianty a chybějící skladový záznam zůstávají samostatné. `allow_backorder` nikdy nezvyšuje fyzické dostupné množství. Přidán regresní test pro všechny tři zákaznické stavy; bez změny schématu a migrace.
- Souhrn: 231 hotovo, 2 rozpracováno, 1 k úpravě, 322 plánováno a 7 zrušeno. F6: 18 hotovo, 1 rozpracováno, 11 plánováno.

### v3.296 (7. 12. 2026)
- Opraven zastaralý text u F6-11d: CI run `47648168462` i lokální `check.bat` byly již potvrzeny. Stav podkroku zůstává HOTOVO.
- Zpřesněna evidence revize roadmapy po uzavření F6-14 a zahájení F6-15.

### v3.295 (7. 12. 2026)
- **F6-14 HOTOVO:** uživatel potvrdil lokální `check.bat` jako `All active checks passed`. CI run `47795687329` ověřil 146 PHPT testů, PHPStan včetně vlastní rule, coding standards a Deptrac. Zákaz nativního `float` u peněžně pojmenovaných parametrů/vlastností/návratových hodnot je aktivní; nepeněžní typy zůstávají povolené.
- **F6-11d HOTOVO:** opraven rozpor v seznamu podkroků; CI i lokální ověření byly již potvrzeny ve v3.287 a v3.290.
- Zahájeno **F6-15 – Inventory struktura a veřejná fasáda**. Přidány `InventoryFacade`, `ProductAvailabilityReader`, veřejná DTO, `InventoryExtension`, README a testy fasády/DI; existující integrační test nyní čte přes veřejnou fasádu. Deptrac výslovně povoluje interní implementaci Inventory implementovat vlastní API. CI run `47802629785` prošel: 106 migračních souborů ověřeno na obou DB, 148 PHPT testů, PHPStan, coding standards (461 souborů) a Deptrac. Bez nové migrace. Lokální ověření F6-15 čeká.
- Souhrn: 230 hotovo, 2 rozpracováno, 1 k úpravě, 323 plánováno a 7 zrušeno. F6: 17 hotovo, 1 rozpracováno, 12 plánováno.

### v3.294 (7. 12. 2026)
- CI run `47795687329` na commitu `0ad25e0c3a2f74f4fd8ed9c5e5fc211d1940504b` prošel: 106 migračních souborů ověřených na aplikační i migrační DB, 146 PHPT testů, PHPStan nad aplikací i vlastní PHPStan rule, coding standards (458 souborů) a Deptrac. Bez nové migrace. Lokální ověření F6-14 uživatelem čeká.
- F6-14 zůstává **ROZDĚLÁNO** do lokálního ověření.

### v3.293 (7. 12. 2026)
- F6-13 je potvrzeno také lokálně: uživatel spustil kompletní `check.bat` a potvrdil `All active checks passed`. Pricing README bylo srovnáno se skutečným stavem F6-12b a doplněno o test CZK/EUR (revize 3.16); dokumentační CI run `47794313817` prošel.
- Zahájeno **F6-14 – PHPStan pravidlo proti `float` u peněz**. Vlastní pravidlo v `tools/phpstan/Rules/MoneyFloatRule.php` zakazuje nativní `float` typy u peněžně pojmenovaných parametrů, vlastností a návratových hodnot; nullable a union typy se vyhodnocují rekurzivně. Výjimky pro nepeněžní významy jako `taxRate`, `priceFactor` a `weight` jsou pokryty regresním testem. PHPStan nyní analyzuje i samotné pravidlo. Bez nové migrace; lokální ověření uživatelem čeká.
- První CI běh `47794822044` ověřil 146 PHPT testů, migrace, PHPStan nad aplikací, coding standards a Deptrac. Rozšíření PHPStan analýzy také na vlastní pravidlo odhalilo typové chyby; běhy `47795141891` a `47795409173` je postupně zachytily. Opravy jsou v commitech `f9bcd7b2cb6ec13b873076ea43e25ba16b562e37` a `0ad25e0c3a2f74f4fd8ed9c5e5fc211d1940504b`. Finální CI run `47795687329` prošel; podrobnosti jsou uvedeny ve v3.294.
- F6 má 16 hotových, 1 rozpracovaný a 13 plánovaných kroků. Celkový souhrn: 229 hotovo, 2 rozpracováno, 1 k úpravě, 324 plánováno a 7 zrušeno.

### v3.291 (7. 12. 2026)
- **F6-13 HOTOVO:** přidán integrační test `DemoMarketCurrencyPricingIntegration.phpt`. Ověřuje přesné demo ceny všech 15 variant a dvou zákaznických voleb v CZK/EUR, sestavené jednotkové částky 51 900 minor units CZK a 2 180 minor units EUR a odmítnutí chybějících cen pro DE/EUR. Bez kurzových přepočtů a bez `float`.
- CI run [47659744599](https://github.com/farnikmichal3/argomi-bestshop/actions/runs/47659744599) na commitu `5132278f123e2ae10b46154401465b6d222d04fc` prošel: 106 migračních souborů ověřených na aplikační i migrační DB, 145 PHPT testů, PHPStan, coding standards a Deptrac. Uživatel potvrdil lokální `check.bat` jako `All active checks passed`. Krok nepřidává migraci ani změnu schématu.
- F6 má nyní 16 hotových a 14 plánovaných kroků; celkový souhrn je 229 hotovo a 325 plánovaných. Následuje F6-14 – PHPStan pravidlo proti `float` u peněz; závěrečný „Úklid a zkrášlení F6“ zůstává ve F6-28.

### v3.290 (6. 12. 2026)
- **F6-11 HOTOVO:** všechny části F6-11a až F6-11d jsou dokončené. CI run `47648168462` i uživatelské lokální `check.bat` byly potvrzeny; tržní izolace CZ/EUR a DE/EUR je pokryta integračním testem.
- **F6-12 HOTOVO:** F6-12a i F6-12b jsou dokončené. Administrační ceník dopravy na `/admin/shipping/prices` používá veřejné Shipping/Market API, samostatné oprávnění `shipping_manager`/`admin`, transakční zápis a append-only audit. Seznam šesti aktivních metod zobrazuje CS/EN názvy podle administračního locale; chybějící překlad bezpečně padá na kód metody. Demo data obsahují šest metod a dvanáct cen CZK/EUR pro aktivní trh CZ, bez kopírování cen do neaktivního DE trhu.
- F6-12b ověřeno CI runem `47657481315` na commitu `49020a58ad2b373bf5dd746f1872a840305d3714`: 106 migračních souborů na aplikační i migrační DB, 144 PHPT testů, PHPStan, coding standards a Deptrac. Uživatel potvrdil lokální `check.bat` (`All active checks passed`) i funkčnost všech šesti metod, překladů, cen a ukládání v prohlížeči.
- Aktuální migrační inventář ověřen přímo ze stromu `main`: 106 SQL souborů (43 structures, 6 basic-data, 57 dummy-data). Následuje F6-13; závěrečný úklid celé etapy F6 zůstává plánován ve F6-28 po dokončení zbývajících funkčních kroků.

### v3.289 (6. 12. 2026)
- CI pro rozšířená demo data Shipping úspěšně prošlo: run `47656303838`, 106 migrací na aplikační i migrační DB, 144 PHPT testů, PHPStan bez chyb, coding standards a Deptrac. Změna zatím čeká na lokální aplikaci migrací a `check.bat`; F6-12b zůstává rozpracováno.
- Inventář `docs/DATABASE.md` byl srovnán podle CI: 106 SQL migračních souborů, z toho 43 structures, 6 basic-data a 57 dummy-data.

### v3.288 (6. 12. 2026)
- F6-12b: uživatel potvrdil úspěšné lokální testy i funkčnost administračního ceníku dopravy v prohlížeči.
- Na základě požadavku na bohatší demo obsah přidána migrace `2026-12-06-170000-seed-demo-shipping-methods.sql`: tři další aktivní metody (expresní kurýr, balíková služba a paletová přeprava), jejich CS/EN názvy a šest cen pro CZK/EUR na aktivním trhu CZ. Spolu s původními metodami bude v administraci šest aktivních způsobů dopravy.
- Seed doplňuje pouze chybějící data, nepřepisuje ruční ceny ani překlady a nevytváří ceny pro neaktivní DE trh. Nová migrace čeká na lokální aplikaci a ověření; F6-12b proto zůstává rozpracováno.

### v3.287 (6. 12. 2026)
- **F6-11d HOTOVO**: CI run `47648168462` prošel a uživatel potvrdil lokální `check.bat` jako `All active checks passed`. Integrační test ověřuje stejnou metodu v CZ/EUR a DE/EUR s rozdílnými hranicemi; stejné označení měny tedy nesloučí konfiguraci různých trhů. F6-11a až F6-11d jsou nyní kompletně uzavřené.
- Zahájeno **F6-12b – administrační správa cen dopravy**: rozšíří existující správu ceníků o ceny aktivních metod dopravy a hranice dopravy zdarma. Použije veřejnou `ShippingFacade`, přesný aktivní `MarketContext`, roli `shipping_manager`/`admin`, atomický zápis a append-only auditní historii. Nezavádět fallback ani FX; zachovat oddělení oprávnění Shipping od Pricing. Nejprve ověřit vhodné umístění a navigaci v Admin UI a existující překladový doménový model.

### v3.285 (6. 12. 2026)
- F6-11c **HOTOVO**: uživatel potvrdil lokální `check.bat` jako `All active checks passed`; CI run `47647497123` ověřil 142 PHPT testů, migrace obou DB, PHPStan, coding standards a Deptrac. Implementace i dokumentace jsou uzavřeny. Bez nové migrace.

### v3.284 (6. 12. 2026)
- F6-11b **HOTOVO**: uživatel potvrdil lokální `check.bat` jako `All active checks passed`. CI run `47645707615` ověřil 141 PHPT testů, aplikační i migrační DB, PHPStan, coding standards a Deptrac. Zápis cen dopravy, samostatná role `shipping_manager` a databázově append-only auditní historie jsou dokončeny.
- F6-11c **ROZDĚLÁNO, CI HOTOVO**: `ShippingFacade::evaluateFreeShippingThreshold()` a `ShippingFreeShippingThresholdService` vyhodnocují explicitně předaný způsobilý součet `Money`. Typovaný výsledek rozlišuje `NOT_CONFIGURED`, `NOT_REACHED` a `REACHED`; hranice je dosažena i při přesné rovnosti. Záporný součet a nesoulad měny se odmítají; chybějící cena zůstává typovanou chybou. Služba sama neodvozuje součet objednávky. CI run `47647497123` na commitu `aacb5b9c4b76b79b2583cf66770f8327bded2bbb` prošel: 142 PHPT testů, obě DB migrace, PHPStan, coding standards a Deptrac. Lokální `check.bat` pro F6-11c čeká na uživatele.
- F6-11a zůstává **HOTOVO**; uživatel potvrdil lokální `check.bat` a CI run `47640231245` (140 PHPT).
- F6-11c nepřidává migraci ani změnu schématu. F6-11d bylo následně dokončeno; potvrzení je uvedeno ve v3.287. F6-12b navazuje po dokončení celého Shipping bloku.

### v3.283 (6. 12. 2026)
- F6-11a **HOTOVO**: uživatel potvrdil lokální `check.bat` jako `All active checks passed`. Shipping read API proto nyní splňuje CI i lokální podmínky dokončení.
- Zahájeno F6-11b: doplněn veřejný `ShippingMethodPriceWriter` a `ShippingFacade::saveMethodPrice()`; implementace `ShippingMethodPriceCommandService` zapisuje cenu a auditní historii atomicky přes `Transaction`. Zápis ověřuje aktuální `MarketContext`, aktivní způsob dopravy a aktivní administrátorský účet s rolí `admin` nebo `shipping_manager`.
- Přidána dopředná migrace `2026-12-06-140000-shipping-price-write-audit.sql`: tabulka `shipping_method_price_history`, složený FK na povolenou kombinaci trhu a měny a databázové triggery zakazující UPDATE/DELETE. Seed `2026-12-06-150000-shipping-admin-role.sql` přidává samostatnou roli `shipping_manager`.
- Integrační test ověřuje zápis, změnu ceny, změnu daňového příznaku, hranici dopravy zdarma, idempotentní opakovaný zápis, auditního autora, odmítnutí neoprávněného uživatele a neaktivní dopravy i append-only ochranu historie.
- CI run `47645707615` na commitu `b69f3c0b03317c44487a5ed8b71a71be3850b015` prošel: 141 PHPT testů, migrace aplikační i migrační DB, PHPStan, coding standards a Deptrac. Lokální ověření F6-11b čeká na uživatele.
- Aktualizovány pevné databázové inventáře testů: 79 aplikačních tabulek a 127 fyzických FK. F6-11b zůstává rozpracováno; F6-11c/d a následné F6-12b zůstávají plánované.

### v3.282 (6. 12. 2026)
- Zahájen F6-11a: Shipping dostal veřejnou fasádu, read kontrakt, DTO, typované chyby a Nette Explorer persistence pro přesnou cenu metody podle `MarketContext`. Čtení ověřuje aktivní metodu, aktivní měnu a přesnou kombinaci metody × trh × měna; bez fallbacku a FX. Hranice dopravy zdarma se pouze načte, její vyhodnocení patří F6-11c. CI run `47640231245` na commitu `9d5802804d207b904b202c0699a31f9f7d2472f4` prošel (140 PHPT, obě DB migrace, PHPStan, coding standards a Deptrac). Lokální `check.bat` čeká na uživatele.
- Deptrac dostal explicitní pravidla pro závislost Shipping API na veřejném Market API a pro implementaci vlastních Shipping kontraktů v interní vrstvě. Bez změny databázového schématu a bez nové migrace.
- F6-11 je rozpracováno; F6-11a čeká pouze na lokální ověření. F6-11b–11d zůstávají plánované. F6-12b nadále navazuje až po dokončení Shipping.

### v3.281 (6. 12. 2026)
- F6-08 **HOTOVO**: g3/g4 propojují výběr konkrétních hodnot Catalog s Tax fail-closed posouzením před Pricing kalkulací. Ověřují se vlastnictví vybraných ID, duplicity a neplatné ID; nevybrané problematické hodnoty neblokují jinou konfiguraci. `UNCLASSIFIED` a `COMPOSITE_COMPONENT` zastaví tok typovanou výjimkou. CI run `47632072685` prošel (138 PHPT, migrace aplikační i migrační DB, PHPStan, coding standards a Deptrac); uživatel potvrdil lokální `All active checks passed` i browserové ověření bez nalezených nedostatků.
- F6-10 **HOTOVO**: idempotentní CS/EN seed `2026-12-06-130000-seed-pricing-missing-price-translations.sql` je aplikován a ověřen v CI i lokálně. Zákaznické vykreslení překladu zůstává správně odloženo do Front UI.
- Opraveny stavy F6-08 a F6-10, návazné podkroky a souhrn F6. F6-11 Shipping zůstává před F6-12b; F6-12a je hotové, správa cen dopravy naváže až po implementaci Shipping. F6-26 je pokryto existující append-only historií z F6-12a.

### v3.280 (6. 12. 2026)
- F6-08: kompoziční adaptér nyní posuzuje pouze skutečně vybrané hodnoty zákaznických voleb, ověřuje jejich příslušnost k produktu a odmítá duplicitní/neplatná ID. Nová `ConfiguredProductPriceAssessmentService` v Bootstrapu nejprve provede Tax klasifikační bránu a až při úplné klasifikaci zavolá Pricing kalkulátor; `UNCLASSIFIED` a `COMPOSITE_COMPONENT` pokračování zastaví typovanou výjimkou. Jde o kontrolu vztahu plnění, nikoliv o finální výpočet DPH nebo právní závěr. CI a lokální ověření čekají.
- F6-10c: doplněna dopředná idempotentní migrace `2026-12-06-130000-seed-pricing-missing-price-translations.sql` pro bezpečné CS/EN sdělení `pricing.price_unavailable` bez interních ID. Zobrazení ve Front UI zůstává součástí budoucí etapy Front UI. CI a lokální migrace čekají.
- Opraveno logické pořadí dalších kroků: F6-11 (Shipping ceny a hranice dopravy zdarma) předchází F6-12 (administrační správa ceníků). Dosavadní produktový ceník z F6-12 je zachován jako dokončená část; administrační správa cen dopravy se doplní až po Shipping API.
- F6-26 je již pokryto F6-12a: variantní cenová historie je append-only a změny evidují zdroj, autora a poznámku. Nebude se implementovat duplicitně.

### v3.279 (6. 12. 2026)
- **F6-12 HOTOVO** po potvrzení uživatelem: lokální migrace a kompletní `check.bat` prošly; administrační stránka Ceny byla ověřena v prohlížeči včetně výběru aktivního trhu/měny, editace variantních cen a zákaznických příplatků/slev, uložení a opětovného načtení.
- Administrační správa používá veřejný `PriceWriter` a transakční `PriceCommandService`; kontroluje oprávnění `pricing_viewer` / `pricing_manager` (role `admin` má plný přístup), aktivní účet a povolenou kombinaci trhu a měny. Všechny položky se ukládají atomicky, bez použití `float`; zápis skutečné změny vytváří append-only auditní záznam s autorem a poznámkou. Identický zápis historii neduplikuje.
- **F6-10b HOTOVO** – chybějící přesná cena se zobrazuje v administračním ceníku pro konkrétní variantu/hodnotu volby, trh a měnu. **F6-10c zůstává PLÁN**: bezpečné zákaznické zobrazení překladové zprávy naváže na Front UI.
- Demo cenotvorba je úplná pro první tři demo produkty: 15 aktivních variant × CZK/EUR = 30 cenových záznamů; dvě zákaznické volby × CZK/EUR = 4 cenové rozdíly a jejich počáteční auditní body. Ceny patří aktivnímu trhu CZ; neaktivní DE zůstává bez demo cen. Seedy nepřepisují existující aktuální ceny ani historii.
- Nové migrace: `2026-12-05-110000-pricing-write-audit.sql`, `2026-12-06-100000-pricing-admin-roles.sql`, `2026-12-06-110000-seed-demo-pricing-history.sql`, `2026-12-06-120000-seed-pricing-admin-translations.sql`. Inventář: **101 SQL souborů** (42 structures, 5 basic-data, 54 dummy-data).
- CI run [47626481121](https://github.com/farnikmichal3/argomi-bestshop/actions/runs/47626481121) na commitu `5ebed946db53dd92a79f53773f2388c1f046849e` prošel: migrace aplikační i migrační DB, 137 PHPT testů, PHPStan, coding standards a Deptrac. Uživatel následně potvrdil lokální migrace, `check.bat` i funkčnost v prohlížeči.

### v3.278 (5. 12. 2026)
- F6-12 – první aplikační blok: přidán veřejný `PriceWriter` a transakční `PriceCommandService` pro variantní ceny i zákaznické příplatky. Zápis ověřuje aktuální aktivní trh a povolenou měnu přes veřejný `MarketContextReader`, ověřuje aktivního administrátora uvnitř transakce a ukládá změnu ceny i historii atomicky. Beze změny se historie zbytečně neduplikuje.
- Nová migrace `2026-12-05-110000-pricing-write-audit.sql` doplňuje autora do variantní historie, zakládá historii příplatků a chrání obě historie před UPDATE/DELETE. Dosavadní historické řádky zůstávají zachovány; autora jim zpětně nedoplňujeme.
- Přidán integrační test pro přesný trh/měnu, změny i slevové příplatky, auditní záznamy, no-op zápis, neaktivního/neexistujícího administrátora a podvržený MarketContext. CI běží; lokální ověření čeká.

### v3.277 (5. 12. 2026)
- Zahájena společná realizace F6-12 + F6-10b: pořadí upraveno tak, aby administrační upozornění vzniklo současně s reálnou správou ceníků. F6-12 nyní předchází F6-11; ID úkolů zůstávají zachována. Návrh musí zachovat oprávnění, přesný MarketContext a zákaz fallbacku/FX.
- F6-10a **HOTOVO**: read kontrakty, persistence, veřejná fasáda Pricing i kalkulátor nyní používají `PriceUnavailableException` pro chybějící přesnou cenu. Typovaná chyba nese druh cenové položky, její ID a nezměněný `MarketContext`; stabilní překladový klíč je `pricing.price_unavailable`. Veřejné read kontrakty i persistence jsou ne-nullable a vyvolávají typovanou chybu přímo při nenalezení přesného cenového řádku; volající musí předat ID entity ověřené přes veřejné API jejího vlastníka. Žádný fallback na jiný trh/měnu ani FX přepočet neexistuje. Přidány testy metadat výjimky pro variantu i zákaznickou volbu. CI prošlo a uživatel potvrdil lokální `check.bat`: `All active checks passed`.
- F6-10b **ROZDĚLÁNO – SPOJENO S F6-12**: administrační upozornění se realizuje přímo v administrační správě ceníků. Při chybějící ceně musí být zřejmé, zda jde o variantu nebo hodnotu zákaznické volby, a pro který trh a měnu cena chybí; žádný fallback ani přepočet.
- F6-10c **PLÁN**: zákaznická bezpečná zpráva přes překladový klíč bez interních ID; kontrakt připraven nyní, vykreslení naváže na budoucí Front UI.
- F6-09 **HOTOVO**: uživatel potvrdil lokální `check.bat`: `All active checks passed`; CI run `47515324301` prošel (135 PHPT, migrace, PHPStan, coding standard a Deptrac). Kalkulace vrací nominální součet před daňovým vyhodnocením a zachovává `taxIncluded` jednotlivých složek. Bez změny schématu.

### v3.272 (5. 12. 2026)
- F6-08f **HOTOVO**: uživatel potvrdil lokální `All active checks passed`; Pricing již nečte katalogové daňové údaje a DTO nese pouze cenový rozdíl a `taxIncluded`.
- F6-08g1 **HOTOVO – CI**: samostatný typovaný Tax model, fail-closed validace `UNCLASSIFIED`, ruční posouzení `COMPOSITE_COMPONENT`, kontrola duplicit; CI run `47504046757` prošel. Lokální ověření g1 bude provedeno společně s celým g2.
- F6-08g2 **ROZDĚLÁNO**: veřejný Tax vstupní kontrakt a kompoziční adaptér v `App\\Bootstrap\\Tax` převádějí veřejné Catalog DTO na Tax model bez závislosti mezi interními vrstvami. Přidán PHPT test mapování všech čtyř rolí. CI a lokální ověření čekají.
- Fail-closed validace je dostupná přes kompoziční adaptér, ale zatím není připojena k cenovému ani objednávkovému výpočtovému toku; žádné sazby ani právní závěry se neodvozují.

### v3.270 (5. 12. 2026)
- F6-08d/e **HOTOVO**: uživatel potvrdil lokální migrace, `check.bat` a funkčnost administračního rozhraní. Typovaná role vztahu zákaznické volby k hlavnímu plnění (`UNCLASSIFIED`, `ANCILLARY_TO_MAIN`, `COMPOSITE_COMPONENT`, `INDEPENDENT_SUPPLY`) je uložena v Catalogu, dostupná přes veřejné DTO, editovatelná v administraci a zachovává se při kopii produktu.
- F6-08f: Pricing DTO `CustomerOptionPrice` již obsahuje pouze identifikátor hodnoty, trh, cenový rozdíl a `taxIncluded`. Pricing persistence čte pouze `option_value_price`; přímé čtení `product_option_value` i přenos `taxClassId` do Pricing byly odstraněny. Daňovou třídu a supply roli vlastní Catalog; Tax je bude spotřebovávat přes veřejný Catalog kontrakt v navazujícím kroku. CI run `47502553346` na commitu `6225220456492d3f4c2093b78ada215dd67d1fd7` prošel. Lokální migrace a `check.bat` pro F6-08f čekají na uživatele; krok proto zůstává `[ROZDĚLÁNO]`.
- Automatické daňové rozhodnutí zatím nevyhodnocuje `UNCLASSIFIED`; fail-closed integrace a testy navazují ve F6-08g. F6-08f nepřidává migraci ani nemění databázové schéma.

### v3.268 (5. 12. 2026)
- F6-08 znovu otevřeno v návaznosti na dokončený technický základ F6-30: doplněny podkroky 08d–08g pro explicitní roli zákaznické volby, veřejné Catalog API/admin konfiguraci, oddělení vlastnictví Catalog/Pricing/Tax a fail-closed testy. Legální klasifikace se nesmí odvozovat z ceny nebo daňové třídy; legislativní watch 05b pokračuje samostatně.
- Opraven zastaralý stav F6-30e-03f: uživatel již potvrdil lokální `All active checks passed`; krok je HOTOVO.

### v3.267 (5. 12. 2026)
- F6-30e-05b zůstává `[ROZDĚLÁNO]`: aktualizován legislativní watch podle oficiálního programu 37. schůze PSP a Bundestagem schváleného JStG 2026. Český tisk 218 čeká na druhé čtení po obnovení schůze 15. 12.; německý JStG čeká na Bundesrat do 18. 12. a vyhlášení. Ověřeno přesné znění německého čl. 14 bodu 8 – navrhuje vyloučit § 20 UStG pro Union/Non-Union OSS. Detailní zdroje a dopady v `docs/TAX-CONTEXT.md` a `docs/TAX-SOURCE-REGISTER.md`.

### v3.266 (5. 12. 2026)
- F6-30h-04 **HOTOVO**: doplněn relační, typovaný a verzovaný katalog jurisdikcí, režimů a pravidel scénářů včetně povinných rolí registrací. Publikační validátor nyní vyhodnocuje připnutou verzi pravidel, požadované jurisdikce/režimy/registrace a fail-closed odmítá nepodporované kombinace. Katalog neobsahuje žádné odhadnuté právní konfigurace ani falešné registrace; bez schválených dat nelze aktivní profil publikovat. CI run `47498802037` prošel (95 SQL souborů: 40 structures, 4 basic-data, 51 dummy-data; obě DB migrace, 132 PHPT, PHPStan, CS-Fixer a Deptrac); uživatel potvrdil lokální `All active checks passed`.
- F6-30e-03f **HOTOVO**: uživatel potvrdil lokální migrace a `check.bat`; CI `47375040991` prošel. Dávkový reindex zůstává připraven pouze pro skutečnou rotaci klíče a nebyl spuštěn bez skutečných registračních dat.
- Aktuální inventář: 95 SQL souborů (40 structures, 4 basic-data, 51 dummy-data), 77 aplikačních tabulek, 119 fyzických FK a 132 PHPT. CI run `47498802037` na commitu `067f5ff03267b379650ae0f81abd1b9614f951a2` prošel; lokální migrace a `check.bat` uživatelem potvrzeny.

### v3.265 (4. 12. 2026)
- F6-30e-03f **HOTOVO** po potvrzení uživatelem: aplikační i testovací migrace a `check.bat` skončily `All active checks passed`; CI run `47375040991` ověřil 94 SQL souborů, obě databázové migrace, 131 PHPT, PHPStan, CS-Fixer a Deptrac. Reindex nebyl spuštěn bez skutečných registračních dat.

### v3.264 (4. 12. 2026)
- F6-30e-03e **HOTOVO**: uživatel potvrdil lokální `All active checks passed`; CI run `47364884572` ověřil obě databázové migrace, 130 PHPT, PHPStan, CS-Fixer a Deptrac. Auditované odhalení DIČ používá samostatnou roli `tax_identifier_revealer`, opětovně ověřuje aktivní účet a oprávnění a vrací plaintext až po úspěšném commitu append-only auditu. Audit neobsahuje žádnou podobu identifikátoru.
- F6-30e-03f **HOTOVO**: uživatel potvrdil úspěšné lokální migrace aplikační i testovací databáze a `check.bat` s výsledkem `All active checks passed`. CI run `47375040991` na commitu `776cb8d879de4ab54e20c74ce7b67c7ee4ef678a` prošel: 94 SQL souborů (39 structures, 4 basic-data, 51 dummy-data), obě databázové migrace, 131 PHPT, PHPStan, CS-Fixer a Deptrac. Řízený dávkový HMAC reindex je připraven pro skutečnou rotaci klíče; příkaz se nespouštěl a nebyla vytvářena žádná falešná daňová registrace.
- Inventář potvrzený CI: 71 aplikačních tabulek, 113 fyzických FK a 131 PHPT. Nová reindex auditní tabulka eviduje pouze registraci, předchozí a novou HMAC verzi a čas; žádný plaintext, ciphertext, nonce ani blind index.
 
### v3.262 (4. 12. 2026)
- Zahájeno F6-30e-03e – auditované odhalení DIČ. Přidán samostatný systémový přístup `tax_identifier_revealer` (bez automatického přidělení i roli `admin`), typovaný účel přístupu, veřejný úzký reader kontrakt, transakční reveal služba a append-only auditní tabulka s DB triggery zakazujícími UPDATE/DELETE. Aktér se odvozuje z Nette identity; aktivní účet a aktuální přiřazení role se znovu ověřují v DB. Identifikátor se vrací až po úspěšném commitu auditu; při neoprávněném přístupu a neexistujícím záznamu je stejná obecná chyba. Integrační test pokrývá úspěšný přístup, odebrání role po přihlášení a neměnnost auditu. CI run `47364884572` prošel: 92 SQL souborů, obě databázové migrace, 130 PHPT, PHPStan, CS-Fixer a Deptrac. Lokální migrace/`check.bat` zatím čekají; krok zůstává ROZDĚLÁNO.
- Přidány dvě SQL migrace (struktura auditu a systémová role) a jeden PHPT integrační test. Pracovní inventář zdrojů po změně: 92 SQL souborů (37 structures, 4 basic-data, 51 dummy-data), 70 aplikačních tabulek, 111 fyzických FK a 130 PHPT; tyto počty čekají na potvrzení CI.
- Composer požadavek `ext-sodium` je již součástí runtime požadavků. Řízený HMAC reindex zůstává otevřený.
 
### v3.261 (4. 12. 2026)
- F6-30h-07-03 **HOTOVO**: uživatel potvrdil úspěšné aplikační i testovací migrace, `check.bat`, všech 129 PHPT testů a funkčnost administračního workflow v prohlížeči. Prázdný výběr registrací je očekávaný, protože dosud nejsou založeny skutečné daňové registrace; falešná DIČ se nevytvářejí. CI run `47355800541` na commitu `87dfa0104bf6fafc11f6934b0612d144bbca2e88` prošel včetně PHPStan, CS-Fixer a Deptrac.
- F6-30h-07-01 až 07-02 zůstávají HOTOVO podle předchozího ověření; 07-03 nyní uzavřeno i lokálně a v prohlížeči.
- F6-30h-04 zůstává otevřeno: aktivní profil je fail-closed, dokud nebude implementován typovaný katalog pravidel scénářů, jurisdikcí, režimů a povinných registračních rolí. F6-30e-05b zůstává průběžným legislativním watch, nikoliv důvodem k předstírání právního dokončení.
- Inventář poslední doložené CI: 90 SQL souborů (36 structures, 3 basic-data, 51 dummy-data), 69 aplikačních tabulek, 109 fyzických FK a 129 PHPT.

### v3.259 (4. 12. 2026)
- F6-30h-06 **HOTOVO**: append-only auditní stopa zaznamenává vytvoření profilu/konceptu, vytvoření další verze, úpravu konceptu, přiřazení/odebrání registrace i publikaci. Všechny události vznikají atomicky s doménovou změnou; payload obsahuje pouze bezpečná metadata a nikdy plaintext ani šifrovaný daňový identifikátor. Publikace i vytváření/úpravy konceptů nyní zaznamenávají ověřeného administrátora. Přiřazení/odebrání registrací zatím stále používá aktéra SYSTEM; jeho bezpečné předání navazuje v dalším podkroku H07.
- F6-30h-07-01 **HOTOVO**: administrační stránka `Admin:Tax` zobrazuje bezpečný přehled profilů a verzí přes `TaxFacade`, explicitní `MarketContext` a veřejná DTO. Přidána oprávnění `tax_viewer` / `tax_manager`, navigace a CS/EN systémové překlady. CI run `47321131340` prošel; uživatel následně potvrdil lokální `check.bat` i načtení `/admin/tax` bez Tracy chyby.
- F6-30h-07-02 **ROZDĚLÁNO**: administrační formuláře vytvářejí profil s prvním konceptem, další koncept verze a umožňují upravit pouze koncept. Formuláře používají oprávnění `TaxPermission`, výchozí CSRF ochranu Nette a explicitní tržní kontext. ID aktéra se bere výhradně z autentizované identity Nette, zapisovací služba ověřuje aktivní účet a auditní události konceptů zapisují `actor_type=ADMIN`. Veřejná fasáda převádí interní doménový konflikt na API výjimku; UI nezávisí na interní vrstvě Tax. Zatím bez správy registrací, publikační validační obrazovky a publikace. CI run `47324761027` na commitu `c5503682e361e9c05cd075dc059e474a25f2c962` prošel: 89 SQL migrací na aplikační i migrační DB, 128 PHPT, PHPStan, CS-Fixer a Deptrac. Lokální pull, migrace, `check.bat` a webové ověření čekají na uživatele.
- Aktuální inventář: 89 SQL souborů (36 structures, 3 basic-data, 50 dummy-data), 69 aplikačních tabulek a 109 fyzických FK; 128 PHPT testů. Interní tabulka Nextras `migrations` není započítána do aplikačních tabulek/FK.

### v3.258 (4. 12. 2026)
- F6-30h-06 **ROZDĚLÁNO**: auditní události jsou nyní zapisovány při vytvoření konceptu, vytvoření další verze, úpravě konceptu, přiřazení/odebrání registrace a publikaci. Všechny zápisy probíhají ve stejné transakci jako doménová změna. Publikaci identifikuje ověřený administrátor; ostatní příkazy zatím zaznamenávají aktéra `SYSTEM`, protože jejich veřejné command kontrakty dosud nepřijímají autentizovanou identitu. Payload neobsahuje volný důvod změny ani daňový identifikátor; registrační vazby používají jen veřejné ULID a účel. CI první běh odhalil zastaralé pevné počty tabulek a chybnou absolutní referenci na DateTimeImmutable; opravy jsou v posledním commitu a CI běží znovu. Lokální ověření čeká.
- Inventář po nové auditní migraci: 86 SQL souborů (36 structures, 2 basic-data, 48 dummy-data), 69 aplikačních tabulek a 109 fyzických FK; počet PHPT zůstává 127.
- F6-30h-05 **HOTOVO**: uživatel potvrdil lokální `check.bat`: `All active checks passed`; předchozí CI run `47309117583` prošel (85 migrací na aplikační i migrační DB, PHPT, PHPStan, CS-Fixer a Deptrac).

### v3.257 (4. 12. 2026)
- F6-30h-05 **HOTOVO**: uživatel potvrdil lokální `check.bat`: `All active checks passed`; předchozí CI run `47309117583` prošel (85 migrací na aplikační i migrační DB, PHPT, PHPStan, CS-Fixer a Deptrac).
- F6-30h-06 **ROZDĚLÁNO**: přidána migrace `2026-12-04-130000-tax-profile-audit-trail.sql` s append-only tabulkou `tax_profile_audit_event`, typovanými událostmi workflow, vazbou na profil/verzi/registraci a administrátora, JSON payloadem omezeným na objekt a triggery zakazující UPDATE/DELETE. Publikace nyní zapisuje `PUBLISHED` událost ve stejné transakci; payload obsahuje pouze stabilní kód profilu, číslo verze, datum účinnosti a příznak aktivace. Integrační test ověřuje administrátora, metadata bez citlivých identifikátorů a zákaz úprav/smazání. CI run čeká; lokální migrace a `check.bat` čekají.
- F6-30h-05 zůstává dokončeno; F6-30h-04 nadále rozpracováno kvůli chybějícímu typovanému katalogu pravidel scénáře/jurisdikce/režimu a povinných registračních rolí.

### v3.256 (4. 12. 2026)
- F6-30h-04 zůstává **ROZDĚLÁNO**: uživatel potvrdil lokální `check.bat`: `All active checks passed` pro dosavadní implementaci (CI `47301138513`). Úplnost pravidel scénáře/jurisdikce/režimu a povinných registračních rolí stále chybí; aktivní profily proto zůstávají blokované.
- F6-30h-05 **HOTOVO**: přidána publikační fasáda a transakční command service. Publikace znovu validuje koncept uvnitř transakce, uzamyká verzi a přiřazené registrace, vyžaduje aktivní účet s rolí `admin`, ukládá `published_at` a `admin_user_id`; databázový trigger a unikátní klíč chrání neměnnost a kolizi účinnosti. Test pokrývá odmítnutí neoprávněného účtu, blokaci aktivního scénáře bez pravidel, publikaci vypnuté verze a opakovanou publikaci. CI run `47309117583` prošel (85 migrací na aplikační i migrační DB, PHPT, PHPStan, CS-Fixer a Deptrac); uživatel potvrdil lokální `check.bat`: `All active checks passed`.
- F6-30h-04 **ROZDĚLÁNO**: validační brána přes `TaxFacade::validateProfileDraft()` ověřuje existenci profilu/verze, stav `DRAFT`, datum účinnosti, důvod změny, kolizi s publikovaným datem a platnost/ověření přiřazených registrací. Aktivní profil zůstává fail-closed do zavedení typovaného katalogu pravidel scénáře/jurisdikce/režimu. CI run `47301138513` prošel: 85 migrací na aplikační i migrační DB, 126 PHPT, PHPStan, CS-Fixer a Deptrac. Lokální `check.bat` čeká na uživatele.
- F6-30h-03 **HOTOVO**: CI run `47297551791` na commitu `c3e1e3a` prošel (85 migrací na aplikační i migrační DB, 125 PHPT, PHPStan, CS-Fixer, Deptrac); uživatel následně potvrdil lokální `check.bat`: `All active checks passed`.

### v3.251 (4. 12. 2026)
- F6-30h-02 uzavřeno: uživatel potvrdil lokální `check.bat`: `All active checks passed`.
- Zahájen F6-30h-03: veřejný kontrakt a fasáda pro přiřazení/odebrání registrace ke konceptu, transakční persistence a integrační test bezpečných metadat. CI čeká.

### v3.250 (4. 12. 2026)
- F6-30h-02: CI run `47295335126` na commitu `d95eabe` prošel; ověřil 85 SQL migrací na aplikační i migrační DB, 124 PHPT, PHPStan, CS-Fixer a Deptrac. Lokální `check.bat` čeká na pull a potvrzení uživatele.
- Databázová dokumentace synchronizována: 85 SQL souborů (35 structures, 2 basic-data, 48 dummy-data), 68 aplikačních tabulek a 105 fyzických FK; daňové profilové tabulky už nejsou označovány jako návrh.

### v3.249 (4. 12. 2026)
- F6-30h-01 HOTOVO: CI run `47291845883` prošel po opravě PHPStan; uživatel následně potvrdil lokální `check.bat`: `All active checks passed`.
- Zahájen F6-30h-02: přidán bezpečný DTO/Writer kontrakt, `TaxFacade` příkazy pro vytvoření profilu, vytvoření další verze a úpravu pouze konceptu, transakční persistence služba a MySQL integrační test. Nová migrace `2026-12-04-110000-unique-tax-profile-market-scenario.sql` vynucuje jedinečný scénář v rámci trhu. CI a lokální kontrola čekají.

### v3.247 (4. 12. 2026)
- F6-30g-02 uzavřeno: CI run `47289846303` prošel na commitu `236c1ca`; ověřil 84 migrací na aplikační i migrační DB, plnou sadu PHPT, PHPStan, CS-Fixer a Deptrac. Uživatel následně potvrdil lokální `check.bat`: `All active checks passed`.
- F6-30g jako celek HOTOVO. F6-30h rozděleno na konkrétní kroky: bezpečný read model pro administrační přehled trhů/profilů, koncepty, přiřazení registrací, validační brány a publikace verzí, auditní stopa a admin UI/překlady.

### v3.246 (4. 12. 2026)
- F6-30g-01 uzavřeno po potvrzení uživatelem: CI run `47287288532` na commitu `68ea299` prošel a lokální `check.bat` včetně migrací skončilo `All active checks passed`.
- Zahájeno F6-30g-02: veřejné čtení účinné publikované verze profilu podle `MarketContext + scenarioCode + effectiveDate`. Implementace odmítá více profilů pro stejný trh/scénář, ignoruje koncepty, odvozuje konec účinnosti od následující publikované verze a respektuje vypnutí profilu bez návratu ke starší verzi. CI čeká.

### v3.245 (4. 12. 2026)
- F6-30g-01 rozšířeno o test nezávislosti daňového profilu na měně: stejný `MarketContext` trhu CZ s CZK i EUR vrací totožná přiřazení registrací. CI run `47287288532` na commitu `68ea299` prošel; ověřil migrace aplikační i migrační DB, 121 PHPT, PHPStan, CS-Fixer a Deptrac. Lokální `check.bat` čeká na pull.

### v3.244 (4. 12. 2026)
- F6-30g-01: finální API s veřejnou identitou `MarketContext + profileCode + versionNo` úspěšně ověřilo CI run `47286858231` na commitu `41d18d1`; migrace aplikační i migrační DB, 121 PHPT, PHPStan, CS-Fixer a Deptrac prošly. Lokální `check.bat` čeká na pull.

### v3.243 (4. 12. 2026)
- F6-30g-01 bylo architektonicky zpřesněno: čtení registrací nyní přijímá `MarketContext + profileCode + versionNo`, interní DB ID nepřekračují hranici Tax. Nový CI běh pro tuto finální variantu čeká; F6-30g-01 zůstává ROZDĚLÁNO.

### v3.242 (4. 12. 2026)
- Předchozí varianta F6-30g-01 měla úspěšné CI run `47285786793` na commitu `badf407` (121 PHPT, migrace, PHPStan, CS-Fixer a Deptrac); po CI kontrole byla upravena veřejná identita tak, aby nepoužívala interní DB ID.

### v3.241 (4. 12. 2026)
- Uživatel potvrdil lokální `check.bat`: `All active checks passed`; F6-30e-03d je HOTOVO.
- Zahájen F6-30g-01: přidán bezpečný `TaxProfileRegistrationReader`, metadata DTO s typovaným účelem a stavem a metoda `TaxFacade::findProfileRegistrations()`. Integrační test ověřuje více účelů, stavů, platnost a absenci citlivých údajů. CI/lokální ověření čeká.

### v3.240 (4. 12. 2026)
- F6-30e-03d: CI run `47282396746` pro commit `bbde4fe` úspěšně dokončil migrace aplikační i migrační DB, 120 PHPT, PHPStan, CS-Fixer a Deptrac. Lokální `check.bat` uživatele čeká na pull; do té doby zůstává krok ROZDĚLÁNO.

### v3.239 (4. 12. 2026)
- F6-30e-03d **ROZDĚLÁNO**: přidán `TaxRegistrationWriter`, metadata DTO bez plaintextu a transakční `TaxRegistrationCommandService`. Zápis ukládá ciphertext/nonce/verze klíčů/HMAC index přes Nette Database Explorer; duplicity hledá přes všechny dostupné HMAC verze a unikátní index kryje souběh se stejnou aktivní verzí. Integrační test ověřuje uložení a detekci duplicity při rotaci. Otevřené zůstávají Composer `ext-sodium`, auditované reveal a řízený HMAC reindex; při rotaci musí zapisující instance sdílet stejnou aktivní HMAC verzi.

### v3.238 (4. 12. 2026)
- F6-30e-03c **HOTOVO**: `TaxRegistrationKeyRing`, `EnvironmentTaxRegistrationKeyProvider` a `TaxRegistrationIdentifierProtectorFactory` jsou implementovány a registrovány v DI. CI run `47279623961` pro commit `dc030643` prošel včetně migrací, 119 PHPT, PHPStan, CS-Fixer a Deptrac; uživatel následně potvrdil lokální migrace i `check.bat`: `All active checks passed`.
- F6-30f-04 **HOTOVO**: stabilní veřejný kontrakt snapshotu (readonly DTO, validace zdrojů a integerových součtů, bezpečný payload, UTC čas, kanonický JSON a SHA-256) je ověřen. Stejný CI run `47279623961` prošel a uživatel potvrdil lokální `check.bat`. Ukládání snapshotu a orchestrace zůstávají až ve F9, protože Orders zatím nemá implementované use-cases.
- Aktualizován stav po opravě FK konvencí: korekční self-reference ověřovací události je složená vazba `(correction_of_event_id, tax_registration_id) → (id, tax_registration_id)`; allowlist i `docs/schema.md` nyní popisují přesný kontrakt.

### v3.237 (4. 12. 2026)

- Upřesněn stav F6-30e-03 po implementaci kryptografických primitiv: XChaCha20-Poly1305 a HMAC blind index jsou implementovány ve F6-30e-03b; otevřené zůstávají DB/DI/SecretProvider, Composer ext-sodium requirement, HMAC reindex a permissioned reveal.
- F6-30e-03b: implementován kryptografický základ registrací – XChaCha20-Poly1305-IETF s AAD na ULID/schéma/zemi, verzované šifrovací klíče, samostatný HMAC-SHA-256 blind index a ověřování při reveal. CI run `47103293295` prošel (117 PHPT, PHPStan, CS-Fixer, Deptrac). Bez DB/DI/SecretProvider a Composer ext-sodium platform requirement; lokální check čeká na pull.
- F6-30e-03a správně odděleno od návrhového F6-30e-03; log redakce je první implementační část, nikoliv dokončení šifrování registrací.
- Oprava rozpisu F6-30e-03: implementační podkrok F6-30e-03a je nyní uveden přímo v seznamu kroků, nikoli pouze v historii. Upřesněno, že šifrování registrací a blind indexy zůstávají otevřené.
- F6-30e-03a: `SensitiveDataProcessor` rozšířen o redakci VAT/DIČ, tax ID, TIN, registračních čísel a EORI v nested context/extra, camelCase/prefix variantách i explicitních key=value log zprávách. Testy rozšířeny; CI run `47102127709` prošel (116 PHPT, PHPStan, CS-Fixer, Deptrac). Šifrování registrací, blind indexy a správa klíčů zůstávají samostatnou neimplementovanou částí F6-30e-03.
- F6-30f-04: CI run `47101418446` úspěšný – 116 PHPT, PHPStan, CS-Fixer a Deptrac; migrace ověřena na aplikační i migrační databázi. Zbývá uživatelské lokální `git pull`, migrace a `check.bat`; do té doby zůstává krok ROZDĚLÁNO.
- F6-30f-04 rozšířeno o povinný čas vytvoření snapshotu normalizovaný do UTC a zahrnutý do kanonického SHA-256; snapshotVersion odpovídá SMALLINT UNSIGNED. Testy ověřují ekvivalentní časová pásma i změnu hashe při změně času. CI čeká na poslední commit.
- F6-30f-04 dále zpřesněno podle skutečného SQL kontraktu: component_no odpovídá SMALLINT UNSIGNED, supply_group_key je kanonický ULID, profil a verze jsou společně volitelné podle nullable DB sloupců a kódy dodržují délky sloupců. Tax DTO nyní používá obecný sourceType ITEM/ADJUSTMENT + sourceId, takže veřejná hranice Tax nezná databázové entity Orders. Citlivé identifikátory se odmítají i při camelCase/prefix variantách. CI čeká na poslední commit.
- F6-30f-04 ROZDĚLÁNO: implementovány readonly DTO `TaxOrderSnapshotComponent` a `TaxOrderSnapshot`. Komponenta validuje právě jeden zdroj, stabilní kódy a přesnou integerovou rovnici netto + daň = brutto s ochranou přetečení. Agregát ověřuje součet daně komponent, jedinečnost komponent v rámci zdroje, odmítá floaty/objekty a citlivé plaintext identifikátory a vytváří deterministický JSON + binární SHA-256. Přidány testy `TaxOrderSnapshotComponent.phpt` a `TaxOrderSnapshot.phpt`; CI běží, lokální check čeká na pull uživatele. Tax README 3.3, TAX-CONTEXT 3.0.

### v3.227 (3. 12. 2026)
- F6-30f-04 dále zpřesněno podle skutečného SQL kontraktu: component_no odpovídá SMALLINT UNSIGNED, supply_group_key je kanonický ULID, profil a verze jsou společně volitelné podle nullable DB sloupců a kódy dodržují délky sloupců. Tax DTO nyní používá obecný sourceType ITEM/ADJUSTMENT + sourceId, takže veřejná hranice Tax nezná databázové entity Orders. Citlivé identifikátory se odmítají i při camelCase/prefix variantách. CI čeká na poslední commit.

### v3.226 (3. 12. 2026)
- F6-30f-04 ROZDĚLÁNO: implementovány readonly DTO `TaxOrderSnapshotComponent` a `TaxOrderSnapshot`. Komponenta validuje právě jeden zdroj, stabilní kódy a přesnou integerovou rovnici netto + daň = brutto s ochranou přetečení. Agregát ověřuje součet daně komponent, jedinečnost komponent v rámci zdroje, odmítá floaty/objekty a citlivé plaintext identifikátory a vytváří deterministický JSON + binární SHA-256. Přidány testy `TaxOrderSnapshotComponent.phpt` a `TaxOrderSnapshot.phpt`; CI běží, lokální check čeká na pull uživatele. Tax README 3.3, TAX-CONTEXT 3.0.

### v3.224 (3. 12. 2026)
- F6-30f-02 HOTOVO: migrace `2026-12-03-100000-order-tax-snapshot.sql` přidala neměnný snapshot hlavičky objednávky a komponentní daňový rozpad, složené FK a databázové ochrany uzavření. Historické uzavřené objednávky jsou LEGACY_UNAVAILABLE bez domýšlení daňových vstupů. CI i lokální migrace (aplikační i testovací DB) a `check.bat` potvrzeny uživatelem.
- F6-30f-03 HOTOVO: CI run `47090704564` ověřil 114 PHPT, PHPStan, CS-Fixer a Deptrac; uživatel následně potvrdil `All active checks passed`. Inventář: 63 aplikačních tabulek / 96 fyzických FK.
- F6-30f-04 ROZDĚLÁNO: vznikly veřejné readonly DTO `TaxOrderSnapshotComponent` a `TaxOrderSnapshot`, kontrola právě jednoho zdroje, právních kódů, integerových součtů, citlivých polí, kanonického JSON a SHA-256. Přidány unit/integrační PHPT testy; CI čeká na dokončení. Orders zůstává prázdná kostra, transakční orchestrace patří do F9. Tax README 3.3, TAX-CONTEXT 3.0, ROADMAP 3.226.

### v3.223 (3. 12. 2026)
- Zahájen F6-30f: dokončen návrhový kontrakt neměnného objednávkového TaxContext/TaxResolution snapshotu, komponentního daňového rozpadu, bezpečné legacy klasifikace a databázových invariantů při uzavření. Tax Context 2.8, Tax README 3.1. Bez PHP/DB migrace.

### v3.222 (3. 12. 2026)
- Dokončena interní rešeršní část F6-30e-05 pro první podporovaný obchodní model: vlastní prodej e-shopu versus marketplace, test platformního usnadnění podle čl. 5b nařízení 282/2011, výjimky pro pouhé platby/inzerci/přesměrování a rozšířený čl. 14a od 1. 1. 2027. Doplněny oficiální zdroje Finanční správy a EUR-Lex. Tax Context 2.7, zdroje 1.5, Tax README 3.0.
- F6-30e-05 je uzavřen jako interní rešeršní výstup pro vlastní e-shop. Samostatný legislativní watch zůstává povinný do vyhlášení konečných českých a německých znění; produkční aktivace dotčených pravidel zůstává blokována do kontroly účinného práva. Bez PHP, DB a testů.

### v3.221 (3. 12. 2026)
- Opravena předchozí informace o českém tisku 218: oficiální historie PSP nyní výslovně uvádí stav k 3. 12. 2026. Tisk je stále v legislativním procesu a eviduje tři pozměňovací návrhy podané dnes (2647, 2655, 2661); návrh 2661 podle metadata navrhuje 6% druhou sníženou sazbu pro vybrané zboží. Úplné texty návrhů se nepodařilo načíst, proto jejich neověřený obsah není domýšlen.
- Doplněny dopady na Tax: sazby a produktová klasifikace musí být časově verzované, návrhová sazba nesmí být aktivována před schválením/vyhlášením; platformní deemed-supplier a call-off-stock přechod vyžadují samostatné větve. Tax Context 2.6, zdroje 1.4, Tax README 2.9. Pouze dokumentace; bez PHP, DB a testů.

### v3.220 (3. 12. 2026)
- Pokračováno v české právní větvi F6-30e-05: ověřen § 20a a § 21 zákona č. 235/2004 Sb., včetně podmínky dostatečně určitého budoucího plnění pro zdanění přijaté úplaty. Upřesněno, že český tax point nelze automaticky přenášet na přeshraniční dodání s místem plnění v jiném státě; OSS/IOSS reporting je samostatná vrstva.
- Ověřena oficiální informace Finanční správy k režimům Union OSS, IOSS a Non-Union OSS a souhrnnému vykazování na řádku 24 českého přiznání.
- Původní rešerše chybně vycházela ze staršího snapshotu historie PSP. Tento závěr je opraven v revizi v3.221 podle oficiální stránky se stavem k 3. 12. 2026.

### v3.219 (3. 12. 2026)
- Oficiální podklady EU a německý JStG 2026 potvrzují pro Union/Non-Union OSS od 1. 1. 2027 vyloučení národní odchylky podle čl. 66. Doplněno rozlišení čl. 63 (dodání) a čl. 65 (skutečná záloha na přesně identifikované plnění); německý návrh čl. 14 bod 8 výslovně vylučuje § 20 Istversteuerung pro § 18j/§ 18i, účinnost čl. 14 navržena od 1. 1. 2027, ale zákon čeká na Bundesrat a vyhlášení. Přidána judikatura SDEU BUPA/FIRIN. Tax Context 2.4, zdroje 1.2, Tax README 2.7. Bez PHP/DB/testů.

### v3.218 (3. 12. 2026)
- Zpřesněn právní default německé daňové metody: Sollversteuerung je výchozí režim; Istversteuerung podle § 20 UStG vyžaduje povolení. Neznámý stav povolení vede k MANUAL_REVIEW. Opraven popis F6-30e-02, který čeká na průběžnou právní verifikaci, nikoliv na poradce.

### v3.217 (3. 12. 2026)
- Rešerše oficiálního českého § 20a/§ 21 a německého § 13/§ 20 UStG odhalila, že TaxPoint závisí také na daňové metodě prodávajícího. Do návrhu TaxContext doplněna SellerTaxAccountingPosition, časová účinnost, důkaz povolení a MANUAL_REVIEW při neznámé metodě. Přidány zdroje aktuálního UStAE a testovací scénáře; bez PHP/DB.
- `docs/TAX-CONTEXT.md` aktualizován na revizi 2.2, `docs/TAX-SOURCE-REGISTER.md` na 1.1 a Tax README na 2.6.

### v3.216 (3. 12. 2026)
- Změněn schválený pracovní postup F6-30e: uživatel nemá daňového poradce, proto písemné stanovisko poradce není podmínkou pokračování ani umělou externí blokací. Pracujeme s oficiálními právními a správními zdroji, evidujeme stav a účinnost a nejednoznačné scénáře bezpečně odmítáme.
- Ověřen aktuální legislativní stav: německý JStG 2026 je v Bundestag/Bundesrat fázi (Drucksache 693/26, návrh § 3f s účinností 1. 1. 2027, stále čeká na Bundesrat a vyhlášení); český sněmovní tisk 218 k implementaci ViDA je k 3. 12. 2026 stále v legislativním procesu.
- Přidán `docs/TAX-SOURCE-REGISTER.md` jako centrální evidence primárních zdrojů a jejich právní váhy. `docs/TAX-CONTEXT.md` aktualizován na revizi 2.1 a Tax README na revizi 2.5. Pouze dokumentace; bez PHP, DB a testů.

### v3.215 (3. 12. 2026)
- Připraven samostatný `docs/TAX-ADVISOR-REVIEW.md` pro odborné daňové posouzení. Obsahuje obchodní předpoklady k potvrzení, seznam chybějících vstupů, otázky pro ČR/DE/EU, OSS, limit 10 000 EUR, B2B, registrace, výjimky a požadované písemné výstupy.
- Na podklad odkazuje `docs/TAX-CONTEXT.md` a README modulu Tax. F6-30e-05 zůstává `[ROZDĚLÁNO]` do ověření finální transpozice 2027 a uzavření otevřených otázek oficiálních zdrojů. Externí písemné stanovisko není podmínkou pokračování. Bez PHP, DB a testů.

### v3.214 (3. 12. 2026)
- F6-30e-05: dokončena interní právní kontrola rozsahu ČR/DE/EU a zapsána souhrnná matice v `docs/TAX-CONTEXT.md`, kap. 13.12. Zvlášť ověřeno aktuální znění českého zákona, německé UStG a návrh § 3f UStG v Bundestag Drucksache 693/26, unijní změny článků 59c a 66 od 1. 1. 2027 a podmínky B2B osvobození.
- F6-30e-05 zůstává `[ROZDĚLÁNO]`: JStG 2026 dosud čeká na Bundesrat a vyhlášení; česká transpozice 2027 musí být ověřena ve finálním znění; nutné je také písemné potvrzení daňového poradce. Bez DB, PHP a testů.
- Tax Context aktualizován na revizi 1.9 a Tax README na 2.3. Jde o dokumentační změnu; žádná právní ani produkční aktivace konfigurace se netvrdí.

### v3.213 (3. 12. 2026)
- Doplněn přímý odkaz na českou e-Sbírku pro § 64 zákona o DPH, který upravuje osvobození intrakomunitárního dodání; Tax Context revize 1.8 a Tax README revize 2.2.
- F6-30e-05 zůstává otevřený do písemného odborného ověření. Bez změny DB, PHP a testů.

### v3.212 (3. 12. 2026)
- Právní audit F6-30e-05 rozšířen o podmínky B2B intrakomunitárního osvobození podle článku 138 VAT Directive, německého § 6a UStG a českého § 64. Doplněny povinné důkazy přepravy, identity příjemce, platného DIČ a správného souhrnného hlášení; VIES nedostupnost není automaticky neplatné DIČ.
- Sjednáno pořadí kapitol 13.7–13.11 v `docs/TAX-CONTEXT.md`; revize 1.7. Tax README aktualizován na revizi 2.1. Bez změny DB, PHP a testů.

### v3.211 (3. 12. 2026)
- Právní kontrola F6-30e-05 doplnila klasifikaci příjemců limitu o zákonnou skupinu 4 a příjemce podle článku 151 VAT Directive. Pouhý příznak B2C/B2B není dostatečný; neznámý status příjemce znamená `MANUAL_REVIEW`.
- `docs/TAX-CONTEXT.md` aktualizován na revizi 1.6 a Tax README na revizi 2.0. Bez změny DB, PHP a testů.

### v3.210 (3. 12. 2026)
- Do `docs/TAX-CONTEXT.md` doplněny přímé odkazy na aktuální české znění zákona o DPH (§ 8/§ 10i), německý UStG (§ 3c/§ 18j), zákonodárný postup JStG 2026 a tisk Bundesratu 693/26. Výslovně odlišeno platné německé znění od dosud nedokončené transpozice pro rok 2027.
- Tax Context je nyní revize 1.5; F6-30e-05 zůstává otevřený do finální transpozice a písemného daňového ověření. Bez změny implementace.

### v3.209 (3. 12. 2026)
- Průběžná právní kontrola F6-30e-05 doplnila do `docs/TAX-CONTEXT.md` způsobilost limitu a vyloučené případy, povinný společný rozsah volby cílového zdanění pro obě kategorie, pravidla daňového okamžiku pro OSS od 1. 1. 2027 a konkrétní české/německé rozdíly.
- Zaznamenáno, že česká volba podle § 8 odst. 4 trvá nejméně do konce druhého kalendářního roku následujícího po roce rozhodnutí; německá národní transpozice se nesmí považovat za hotovou, dokud nebude dokončen JStG 2026 (k 3. 12. 2026 ještě čeká na Bundesrat).
- F6-30e-05 zůstává otevřený do ověření konečného znění ČR/DE a písemného odborného daňového potvrzení. Bez DB migrací, aplikačního kódu a běhu testů.

### v3.208 (3. 12. 2026)
- Doplněny přímé odkazy na směrnici (EU) 2025/516, konsolidovanou VAT Directive a metodické pokyny Evropské komise k limitu 10 000 EUR a Union OSS. Opraven formát historie revizí `docs/TAX-CONTEXT.md`; aktuální revize dokumentu je 1.4.
- Upřesněno, že metodické pokyny Komise jsou nezávazné a před produkčním použitím je nutné ověřit finální národní transpozici ČR/DE a kurzová pravidla. Bez změny implementace.

### v3.207 (3. 12. 2026)
- F6-30e-04 dokončeno jako návrhová specifikace v `docs/TAX-CONTEXT.md`: rozlišena právní data uskutečnění a tax point, navržen neměnný záznam `ThresholdSupplyEvent` a agregace předchozího/aktuálního kalendářního roku na úrovni daňové identity prodávajícího. Definováno přesné chování při překročení limitu a stav ručního posouzení při neúplných externích datech.
- Zpřesněn rozsah limitu: započítávají se přeshraniční B2C TBE služby a relevantní intrakomunitární prodeje zboží odeslané ze státu usazení; nezapočítávají se běžné služby, domácí prodeje, import ani zásoby z jiného členského státu. Zaznamenána změna článku 59c podle směrnice (EU) 2025/516 účinná od 1. 1. 2027, včetně toho, že registrace Union OSS znamená uplatnění volby cílového zdanění.
- Opraven rozpor v hlavičce `docs/TAX-CONTEXT.md` (revize 1.3) a sjednocen Tax README. Změny jsou dokumentační; bez migrací, PHP implementace a běhu CI/lokálních testů.

### v3.206 (3. 12. 2026)
- Drobné sjednocení souhrnu etapy F6: textový stav „Hotovo 7 z 30“ byl v rozporu s aktuální tabulkou stavu F6 (8 hotovo, 2 rozpracováno, 20 plán); opraven na 8 z 30. Bez změny kroků nebo implementace.

### v3.205 (3. 12. 2026)
- F6-30e-03 dokončeno jako návrhová specifikace v `docs/TAX-CONTEXT.md`: neměnné publikované verze profilů, samostatné registrace, explicitní účel použití, append-only historie ověřování a korekcí, šifrování identifikátorů pomocí libsodium AEAD, samostatný HMAC blind index, správa/rotace klíčů, fail-closed chování, omezení přístupu a rozšíření log redakce před implementací.
- Zpřesněno, že `NOT_REQUIRED` je stav požadavku pravidla, nikoliv falešná registrace; OSS registrace zůstává samostatná od lokální registrace. Stávající `SensitiveDataProcessor` dosud explicitně nerediguje VAT/tax registration klíče; jeho rozšíření a testy jsou požadavkem před implementací.
- Aktualizován souhrn roadmapy: 563 kroků, 221 hotovo, 3 rozpracováno, 331 plán, 1 k úpravě a 7 zrušeno. Změny jsou dokumentační; databáze a aplikační kód se nemění, CI ani lokální testy nebyly spuštěny.

### v3.204 (3. 12. 2026)
- F6-30e-02 dokončeno jako první návrhová rozhodovací matice v `docs/TAX-CONTEXT.md`: rozlišeno domácí B2C/B2B, přeshraniční B2C podle limitu a volby místa zdanění, OSS reporting a podmínky B2B osvobození. Chybějící důkazy, neúplná evidence limitu a nepodporované scénáře vedou k ručnímu posouzení/blokaci.
- Výslovně zaznamenáno, že OSS neurčuje místo zdanění a jeho absence nesmí automaticky vrátit zdanění do státu odeslání; bez OSS musí být doložena odpovídající lokální registrace a způsob plnění povinností. Právní scénáře čekají na odborné ověření ve F6-30e-05.
- Změny jsou pouze dokumentační; žádná migrace, PHP implementace ani změna výpočtu DPH nevznikla.

### v3.203 (3. 12. 2026)
- Zahájeno F6-30e a rozděleno na ověřitelné návrhové kroky F6-30e-01 až F6-30e-05. Vznikla `docs/TAX-CONTEXT.md` s prvním návrhem neměnného `TaxContext`, důkazů, výsledků resolveru a validačních invariantů. Jde pouze o specifikaci: žádná migrace ani aplikační změna nevznikla.
- F6-08 zůstává `[ROZDĚLÁNO]`; hotové části F6-08a–F6-08c zůstávají zachovány. Dokončení je nadále podmíněno F6-30 a následně se k F6-08 vrátíme před F6-09.
- Aktualizován stav F6 a souhrn roadmapy: 563 kroků, 220 hotovo, 3 rozpracováno, 332 plán, 1 k úpravě a 7 zrušeno.

### v3.202 (3. 12. 2026)
- F6-30d je **HOTOVO**. Po dokončení Market context read API, zapojení Pricing čtení a auditu skutečných zápisových cest byla dokončena dopředná migrace `2026-12-03-080000-enforce-sales-market-commerce-identity.sql`. Všech šest tabulek (`variant_price`, `variant_price_history`, `option_value_price`, `shipping_method_price`, `cart`, `shop_order`) nyní vyžaduje `sales_market_id NOT NULL`; čtyři cenové tabulky mají unikátní klíče rozšířené o trh a měnu. Složené FK na povolenou kombinaci trhu a měny zůstávají zachovány.
- Audit zápisů pokryl aplikační kopírování cen v Catalog a všechny nalezené přímé testovací inserty. Fixture košíku a objednávek nyní explicitně načítají CZ trh; EUR objednávky v účetních testech používají CZ/EUR, nikoliv odvození DE podle měny. Regresní test kontroluje NOT NULL a přesné složení unikátních indexů.
- Uživatel potvrdil úspěšné CI, lokální migrace a `check.bat`: `All active checks passed.` Historické částky, měny, ID, časy, cenové body a objednávkové snapshoty nebyly přepočítány ani změněny.
- Aktuální inventář podle stromu `main`: 80 SQL migrací (30 structures, 2 basic-data, 48 dummy-data), 113 PHPT testů, 62 tabulek a 93 fyzických FK. F6 má 8 hotových kroků, 1 rozpracovaný a 21 plánovaných.

### v3.201 (3. 12. 2026)
- F6-30d-03c: audit skutečných aplikačních zápisů nalezl kopírování obchodních cen v `DatabaseProductLifecycleRepository`. Kopie archivovaného produktu nyní zachovává `sales_market_id` u variantních cen i příplatků zákaznických voleb; integrační test ověřuje obě cesty. Demo testy 4/5 a čtení kopie filtrují explicitně CZ trh. Nebyly nalezeny samostatné Pricing/Shipping/Cart/Orders zápisové use-cases; tyto moduly zatím nemají odpovídající aplikační PHP workflow. CI run `47057679691` prošel; lokální `check.bat` čeká.
### v3.200 (3. 12. 2026)
- F6-30d-03b: Pricing `VariantPriceReader` a `CustomerOptionPriceReader` nyní přijímají `MarketContext`; oba dotazy filtrují `sales_market_id + currency` a DTO vracejí `salesMarketId`. Integrační testy potvrzují, že CZ/EUR cena ani příplatek neuniknou do DE/EUR. CI run `47056965041` prošel včetně testů, PHPStan, coding standard a Deptrac; lokální `check.bat` čeká na uživatele.
### v3.199 (3. 12. 2026)
- Zpřesněna validace Market contextu: kromě existence a přesnosti měny se nyní vyžaduje i její globální aktivace; test pokrývá odmítnutí deaktivované měny. Doplněny vrstvy `MarketApi`/`MarketInternal` do Deptracu. CI run `47055755294` prošel včetně testů, PHPStan, coding standard a Deptrac; lokální ověření stále čeká.
### v3.198 (3. 12. 2026)
- F6-30d-03a: přidán základní veřejný Market context read API (`MarketFacade`, `MarketContextReader`, `MarketContext`) a persistence přes Nette Database Explorer. Trh se vybírá explicitně; ověřuje se aktivace, globální existence/přesnost měny a povolení měny pro daný trh. Market je doplněn do `ModuleRegistry` a Bootstrapu. Integrační testy pokrývají CZ/CZK, CZ/EUR, rozdílnou identitu CZ/EUR a DE/EUR, neaktivní DE a chybné vstupy. CI run `47055755294` prošel včetně Deptracu; lokální `check.bat` pro tento commit čeká na uživatele.
- Uživatel potvrdil lokální `check.bat` pro F6-30d-02: `All active checks passed`. Dřívější čekání na lokální ověření migrací/backfillu je tím uzavřeno; sloupce však zůstávají nullable do dokončení aplikačních zápisů.
- Další pořadí F6-30d: integrovat `MarketContext` do Pricing čtecích kontraktů, následně projít a upravit všechny cenové zápisy a navazující Shipping/Cart/Orders; `NOT NULL` a nové tržní unikátní klíče až po úplném auditu zápisových cest.

### v3.197 (2. 12. 2026)
- Dokončena poslední kontrola DATABASE: návrhové kapitoly F6-30b/c/d nyní správně rozlišují fyzicky existující Market a obchodní FK, provedený legacy backfill a dosud neimplementované daňové entity, aplikační Market context, NOT NULL a tržní unikátní klíče.

### v3.196 (2. 12. 2026)
- Doplněny také STRUKTURA a ZAMER: rozlišují již fyzicky implementované Market tabulky a šest obchodních FK od dosud neimplementovaného Market API, Tax profilů a daňového snapshotu.
- DATABASE sjednocena napříč návrhovými kapitolami: `sales_market` a `sales_market_currency` již existují; šest obchodních tabulek má přechodné `sales_market_id` a složené FK; legacy backfill je dokončen. Cílové unikátní klíče a NOT NULL zůstávají navazujícím krokem po aplikačním Market contextu.

### v3.195 (2. 12. 2026)
- Dokončena dokumentační kontrola po F6-30d-02: ERD nyní zakresluje Market a všech šest složených vazeb na povolenou měnu. DATABASE a schema.md sjednoceny na 29 strukturálních migrací, 62 tabulek a 93 FK; budoucí F3-35 by po přidání čtyř auditních FK zvýšil počet na 97.
- Opraveny zastaralé formulace, které ještě popisovaly tržní sloupce a složené FK jako budoucí. Cílové tržní unikátní klíče a NOT NULL zůstávají správně označeny jako navazující krok po aplikačním Market contextu.

### v3.194 (2. 12. 2026)
- F6-30d-02a/b: doplněn `sales_market_id` do čtyř cenových tabulek, `cart` a `shop_order`; všech šest tabulek kontroluje povolenou kombinaci přes složený FK na `sales_market_currency`. Sloupce zůstávají dočasně nullable kvůli kompatibilitě dosavadních aplikačních zápisů a starších demo seedů.
- Nový backfill přiřazuje všechny dosavadní ceny, historii, příplatky, dopravu a legacy košíky k CZ. Čtyři známé demo objednávky se mapují výhradně podle čísel objednávek a `is_demo`; každá další nezmapovaná objednávka zastaví migraci. Historické částky, měny, ID, časy a objednávkové snapshoty se nemění. Do DE se žádné ceny nekopírují.
- Přidány integrační kontroly tržního backfillu a všech šesti složených FK. Ověřený inventář repozitáře: 79 SQL migračních souborů (29 structures, 2 basic-data, 48 dummy-data), 111 PHPT, 62 tabulek a 93 FK. CI migrace a integračních testů je úspěšné; lokální aplikace a `check.bat` čekají na potvrzení.
- NOT NULL a tržní unikátní klíče zůstávají navazujícím krokem po zavedení Market contextu do všech aplikačních zápisů; nejde o hotový finální cenový model.

### v3.193 (2. 12. 2026)
- F6-30d-01: srovnány detailní seznamy migračních souborů v DATABASE (včetně dvou daňových migrací z 1. 12. a nové market migrace z 2. 12.) a skutečný strom Market v STRUKTURA. Ověřený inventář zůstává 77 SQL / 111 PHPT / 62 tabulek / 87 FK.
- V ERD doplněna skutečná vlastnická skupina Market a fyzické tabulky jsou odděleny od dosud návrhových daňových profilů.

### v3.192 (2. 12. 2026)
- F6-30d-01: aktualizován migrační inventář podle skutečného stromu: 77 SQL souborů (28 structures, 2 basic-data, 47 dummy-data), 111 PHPT testů, 62 tabulek a 87 FK. Do DATABASE doplněny všechny tři chybějící strukturální migrace a poslední seed; STRUKTURA doplněna o skutečný adresář Market.
- Opraveny dřívější nepřesné poznámky k adresám demo objednávek: první dvě mají neúplný JSON bez country_code; mapování je výslovně založeno na identitě demo fixture, nikoli na odhadu z adresy nebo měny.

### v3.191 (2. 12. 2026)
- F6-30d-01: vytvořena dopředná migrace `2026-12-02-080000-sales-market-foundation.sql` se základními tabulkami `sales_market` a `sales_market_currency`. Seed CZ (aktivní, CZK default + EUR) a DE (neaktivní, EUR default). DE zůstává bez default_locale, protože jazyk de zatím není zaveden; CHECK nedovolí aktivaci trhu bez locale.
- Přidán integrační test `SalesMarketSchemaIntegration.phpt` a aktualizován allowlist přirozených/složených FK v `SchemaConventionsIntegration.phpt`. Očekávané schéma po migraci: 62 tabulek / 87 FK. CI i lokální aplikace migrace a testů zatím čekají; nebyly spuštěny lokální testy.
- Dokumentace DATABASE, schema, ADR-0002, STRUKTURA, ZAMER a Pricing README aktualizována. Backfill cen, košíků a objednávek zůstává otevřený ve F6-30d; žádné historické částky ani objednávkové snapshoty se v první migraci nemění.

### v3.190 (2. 12. 2026)
- F6-30d: uživatel schválil založení obou trhů v první market migraci: CZ s výchozí CZK a povolenou EUR; DE s výchozí EUR. ISO katalog již obsahuje CZK i EUR.
- Všechny existující katalogové ceny včetně EUR a jejich cenová historie (varianty, zákaznické volby, doprava) budou přiřazeny CZ; německé ceny se nekopírují ani nepřepočítávají. Čtyři pevně identifikované demo objednávky se mapují na CZ; první dvě mají neúplný JSON adresní snapshot bez country_code, proto se mapují identitou demo fixture. Další objednávky musí mít explicitní mapu. Legacy košíky se mapují na dosavadní jediný český storefront.
- DE bude založen, ale neaktivován pro prodej, dokud nebude připraven daňový profil, registrace, ceník a provozní konfigurace. Aktualizovány ADR-0002, ZAMER, DATABASE, schema a Pricing README. Stále bez SQL migrací a aplikačních změn.

### v3.189 (2. 12. 2026)
- F6-30c **HOTOVO**: uzavřeny cenové klíče trhu × měna pro variant_price, variant_price_history, option_value_price a shipping_method_price; definovány složené FK, indexy, append-only historie cen a návaznost cart/shop_order. Zachovává se existující sloupec currency a bez kurzových přepočtů.
- F6-30d zahájeno: audit demo seedů pro legacy mapování zjistil čtyři demo objednávky s českou adresou, z toho jednu v EUR. Měna EUR proto není důkazem německého trhu. Před migrací je nutné potvrdit první trh a explicitní mapování; nejednoznačné záznamy migraci zastaví.
- Aktualizovány ADR-0002, ZAMER, DATABASE, schema a Pricing README. Stále bez SQL migrací a aplikačních změn; aktuální fyzické schéma zůstává 60 tabulek / 84 FK.

### v3.188 (2. 12. 2026)
- F6-30b **HOTOVO**: uzavřen relační návrh trhů, povolených měn, daňových profilů/verzí, registrací a append-only ověřovací historie včetně FK, unikátních klíčů, indexů a pravidel neměnnosti. Otevřené detaily ochrany identifikátorů patří do F6-30e, legacy mapování do F6-30d a snapshot do F6-30f.
- F6-30c zahájeno: definovány tržní/měnové klíče pro variant_price, variant_price_history, option_value_price a shipping_method_price; doplněna cílová integrita cart a shop_order. Ponechává se existující sloupec currency, ceny se nesdílí mezi trhy a neprovádí se kurzový přepočet.
- Aktualizovány ADR-0002, ZAMER, DATABASE, schema a Pricing README. Stále bez SQL migrací a aplikačních změn; aktuální fyzické schéma zůstává 60 tabulek / 84 FK. CI ani lokální testy nebyly spuštěny, protože změny jsou dokumentační.

### v3.187 (2. 12. 2026)
- F6-30b: dopracovány přesné cílové klíče a integritní invarianty. Pro povolené měny trhu je určen složený PK a složené FK; generated STORED sloupec s UNIQUE indexem vynutí nejvýše jednu výchozí měnu, aktivaci s právě jednou výchozí měnou ověřuje transakční služba. Profilové verze mají přesné unikátní klíče, publikační transakci a zákaz zpětné editace; registrační ověření je append-only historie.
- Doplněna ochrana publikovaných verzí a jejich vazeb databázovými triggery, RESTRICT pravidla pro historické FK a indexové požadavky složených FK. Ověřeno proti MySQL 8.4: STORED generated columns lze indexovat a UNIQUE index připouští více NULL hodnot.
- Znovu ověřeno počáteční SQL schéma: cenové entity zahrnují variant_price, variant_price_history, option_value_price a shipping_method_price; tržní FK musí mít vlastní levý indexový prefix ve všech podřízených tabulkách.
- Aktualizovány ADR-0002, ZAMER, DATABASE, schema a Pricing README. Stále jde pouze o návrh; aktuální schéma zůstává 60 tabulek / 84 FK, žádná migrace ani aplikační změna nevznikla. Ochrana identifikátorů registrací a TaxContext zůstávají pro F6-30e, legacy mapování pro F6-30d a snapshot pro F6-30f.

### v3.186 (2. 12. 2026)
- F6-30b: uživatel potvrdil dlouhodobé a úplné uchování daňové historie. Zpřesněny kardinality a návrhové klíče trhu/měn, daňových profilů/verzí a registrací. Doplněna samostatná append-only historie ověřování registrací; publikované verze i jejich registrační vazby jsou neměnné. Objednávkový snapshot musí uchovat kopii rozhodných vstupů, registrací/ověření, sazeb a daňového rozpadu, nikoliv pouze odkaz na profilovou verzi.
- Doplněna pravidla FK ON DELETE RESTRICT, složené klíče trhu × měna, právě jedné výchozí měny aktivního trhu a transakčního publikování verzí. tax_rate zůstává otevřeno pro F6-30e; snapshotové tabulky pro F6-30f.
- Aktualizovány ADR-0002, DATABASE, schema, ZAMER a Pricing README. Návrhové tabulky stále nejsou implementovány; žádné SQL migrace ani aplikační změny nevznikly. CI a lokální testy nebyly spuštěny, protože jde o dokumentační návrh.

### v3.185 (2. 12. 2026)
- F6-30b: doplněn pracovní návrh append-only verzování daňových profilů, časové účinnosti bez zpětné editace starých verzí, samostatných registrací a N:M vazby s účelem použití. OSS scénář výslovně umožňuje zemi vydání registrace odlišnou od cílového trhu. Výběr profilu a registrace zůstává explicitní v TaxContext.
- Potvrzeno, že tax_rate se v F6-30b nemění; vazba na profil/verzi a daňový režim se rozhodne až ve F6-30e. Registrační identifikátory vyžadují normalizaci, omezený přístup a bezpečné logování.
- F6-30b zůstává rozpracováno do dokončení kontroly přesných FK/indexů, MySQL integritních omezení a migračního plánu; žádné migrace nevznikly.

### v3.184 (2. 12. 2026)
- F6-30b: uživatel potvrdil pravidlo **jeden prodejní trh = jedna země** pro první verzi. Datový model nebude mít globální UNIQUE na country_code, aby budoucí více profilů v jedné zemi nevyžadovalo změnu identity trhu.
- Proveden audit cenových tabulek: vedle variant_price, variant_price_history a option_value_price byla výslovně doplněna také shipping_method_price (vlastník Shipping). Všechny obchodní ceny budou rozlišeny trhem × měnou. Aktuální schéma nemá samostatnou tabulku cen platebních metod ani kupónů/promocí.
- Zpřesněn konceptuální ERD a pravidla pro sales_market_currency, tax_profile, tax_profile_version, tax_registration a jejich vazební tabulku. tax_rate / TaxContext zůstává otevřeno pro F6-30e. Historické migrace beze změny; žádná nová migrace nevznikla.
- F6-30b pokračuje kontrolou kardinalit, FK/indexů, účinnosti a migračních hranic; princip uchování historie je potvrzen.
- Celkem **570 očíslovaných kroků**: 220 hotovo, 3 rozpracováno (F6-08, F6-30b a F11-01), 1 k úpravě, 339 plán, 7 zrušeno.

### v3.183 (2. 12. 2026)
- F6-30a **HOTOVO**: uzavřeno vlastnictví domén. Nový modul `Market` vlastní prodejní trhy a povolené/výchozí měny; `Shared` zachovává globální ISO katalog a `Currency`; `Tax` vlastní daňové profily a kontext; `Pricing` vlastní ceny trhu × měna; `Cart`/`Orders` uchovávají trh a `Orders` daňový snapshot. `UI/Admin` pouze orchestruje veřejná API. F6-30b zahájeno: cílové relační schéma a integritní pravidla.
- Celkem **570 očíslovaných kroků**: 220 hotovo, 3 rozpracováno (F6-08, F6-30b a F11-01), 1 k úpravě, 339 plán, 7 zrušeno.

### v3.182 (2. 12. 2026)
- F6-30a: po auditu `deptrac.yaml` a veřejných fasád modulů navržen samostatný modul `Market`. Ten vlastní prodejní trhy a vazby na povolené/výchozí měny; globální ISO katalog a hodnotový objekt `Currency` zůstávají ve `Shared`. `Tax` vlastní daňové profily a kontext, `Pricing` ceny podle trhu a měny. Moduly komunikují pouze přes veřejná API; UI/Admin zůstává kompoziční vrstvou bez vlastní daňové logiky. F6-30a zůstává rozpracováno do uzavření datových hranic a kontraktů.

### v3.181 (2. 12. 2026)
- F6-30 bylo rozděleno na osm ověřitelných kroků F6-30a až F6-30h. F6-30a zahájeno jako aktuální práce; další kroky pokrývají DB model, cenové klíče, bezpečnou migraci, daňový kontext, objednávkové snapshoty, API a administrační průvodce. Potvrzeny samostatné ceníky pro každou kombinaci trhu a měny; CZK/EUR na českém trhu a EUR na německém trhu mohou mít rozdílné ceny. Historické migrace zůstávají neměnné.
- F6-08 zůstává otevřeno do dokončení daňové klasifikace složených a vedlejších plnění a návaznosti na nový TaxContext.
- Celkem **570 očíslovaných kroků**: 219 hotovo, 3 rozpracováno (F6-08, F6-30a a F11-01), 1 k úpravě, 340 plán, 7 zrušeno.

### v3.179 (2. 12. 2026)
- F6-07 je **HOTOVO**; opraven zastaralý stav v detailním seznamu. F6-08 zůstává rozpracováno. Byla schválena univerzální architektura prodejních trhů: země trhu a daňový profil jsou oddělené od měny; jeden trh může používat více měn a stejná měna může být použita na více trzích. Daňový kontext transakce musí navíc zohlednit skutečné místo plnění, typ transakce, zákaznický status a právně rozhodné datum.
- Přidán F6-30 **Univerzální model prodejních trhů a daňové konfigurace – doménový návrh a ADR**. Návrh musí určit hranice SalesMarket, Currency, TaxProfile a TaxContext, odpovědnost administrátora za konfiguraci, technické validační brány, audit změn a neměnný daňový snapshot. Ceny musí být vedeny podle kombinace trhu a měny; stejná měna na různých trzích nesmí vynucovat stejnou cenu. Nahradit globální výchozí měnu měnou trhu a upravit unikátnost variant_price. F6-30 je rozpracováno; implementace databáze a administračního průvodce se naplánuje až po schválení doménového návrhu.
- F6-08a–F6-08c (daňová klasifikace hodnot zákaznických voleb, tax_included, Pricing API/persistence a administrační editace) jsou již implementovány a uživatelem lokálně ověřeny; rodičovský F6-08 zůstává otevřen, protože dosud není uzavřena právně správná klasifikace složených a vedlejších plnění ani návaznost na univerzální daňový kontext. Žádný dosavadní sloupec se nesmí interpretovat jako automatický pokyn k samostatnému zdanění.
- F6-08 a navazující cenový výpočet nesmějí být uzavřeny před dokončením F6-30 a vyjasněním daňového zacházení se složenými/vedlejšími plněními. Historické migrace zůstávají neměnné; případné opravy schématu budou pouze dopřednými migracemi.
- Celkem **563 očíslovaných kroků**: 219 hotovo, 3 rozpracováno (F6-08, F6-30 a F11-01), 1 k úpravě, 333 plán, 7 zrušeno.

### v3.178 (1. 12. 2026)
- F6-07 je HOTOVO. Uživatel potvrdil lokální `check.bat` (`All active checks passed.`); CI run `46604543327` pro commit `056bb84cda484306cb28bdaeb3a1d394e02a778b` prošel včetně Deptracu. Opraveno pravidlo `PricingInternal`, které nyní dovoluje závislost na vlastním `PricingApi`, obdobně jako u modulu Tax. Implementace ceny varianty jako `Money`, přesná validace měny, testy DTO/fasády a MySQL persistence jsou ověřeny; bez DB migrace.
- Zahájen F6-08 „Příplatky za volby zákazníka“. Navazuje na existující `option_value_price` a katalog zákaznických voleb; nejprve bude ověřen datový model a doménové hranice Pricing/Catalog, poté navržen přesný výpočet v `Money` bez `float`.
- Celkem **562 očíslovaných kroků**: 219 hotovo, 2 rozpracováno (F6-08 a F11-01), 1 k úpravě, 333 plán, 7 zrušeno.

### v3.177 (1. 12. 2026)
- F6-07: doplněn `VariantPriceReader`, DTO `VariantPrice`, `VariantPriceQueryService` a `PricingFacade::findVariantPrice()`. Částka z `variant_price.amount_minor` se převádí výhradně na `Money` s explicitní `Currency`; zachovává se `tax_included`. Chybějící cena vrací `null`, kurzový přepočet se neprovádí. Přidány DTO, facade a MySQL integrační testy. Bez databázové migrace; v tomto bodě CI a lokální `check.bat` čekaly.

### v3.176 (1. 12. 2026)
- F6-06 dokončeno: uživatel potvrdil lokální `check.bat` jako úspěšný. Spolu s CI runem `46598615578` je ověřena veřejná fasáda Pricing, DI registrace a testy; F6-06 se uzavírá.
- Zahájen F6-07 „Cena varianty v měně jako `Money`“. Stávající `Money` a `Currency` hodnotové objekty i tabulka `variant_price` již existují; implementace se zaměří na bezpečné typované mapování přes Nette Database Explorer, bez raw SQL v aplikaci a bez změny schématu, pokud audit potvrdí dostatečnost tabulky.
- Celkem **562 očíslovaných kroků**: 218 hotovo, 2 rozpracováno (F6-07 a F11-01), 1 k úpravě, 334 plán, 7 zrušeno.

### v3.175 (1. 12. 2026)
- CI run `46598615578` pro F6-06 prošel kompletně: migrace, Nette Tester, PHPStan, coding standard a Deptrac. F6-06 je uzavřeno: CI i lokální `check.bat` jsou potvrzeny jako úspěšné.

### v3.174 (1. 12. 2026)
- Zahájen F6-06. Modul Pricing nyní obsahuje veřejnou `PricingFacade`, automaticky objevovanou `PricingExtension`, test fasády a integrační test skutečné registrace přes Bootstrap. Přidána dokumentace modulu; databázové schéma se nemění. CI a lokální `check.bat` čekají.
- F6-06 bylo dokončeno po úspěšném CI i lokálním ověření. Souhrn je nyní 562 kroků: 218 hotovo, 2 rozpracováno (F6-07 a F11-01), 1 k úpravě, 334 plán, 7 zrušeno.

### v3.173 (1. 12. 2026)
- Při závěrečné kontrole detailních částí roadmapy opraven také historický kontrolní mezikrok F5 → F6: jeho stav je nyní HOTOVO a je výslovně uvedeno, že F6-01 bylo zahájeno až po jeho uzavření. Souhrn etap a počty očíslovaných kroků se tím nemění.

### v3.172 (1. 12. 2026)
- Proveden dokumentační audit po F6-05. Opraveny rozpory v `STRUKTURA.md` a `app/Modules/Tax/README.md`: F6-03, F6-04 a F6-05 jsou dokončené; CI i lokální `check.bat` jsou potvrzené. Doplněny dohledatelné CI runy a historie revizí.
- Do pravidel vedení dokumentace přidána povinnost při každé obsahové změně zvýšit verzi/revizi, aktualizovat datum a historii a uvádět pouze skutečně potvrzená ověření.
- Kontrolní mezikrok F5 → F6 zůstává uzavřen. F6-01 až F6-05 jsou HOTOVO; zahájen F6-06 „Modul Pricing: struktura a PricingFacade“. Další pořadí zůstává beze změny.
- Celkem **562 očíslovaných kroků**: 217 hotovo, 2 rozděláno (F6-06 a F11-01), 1 k úpravě, 335 plán, 7 zrušeno.

### v3.171 (1. 12. 2026)
- **F6-05 – hraniční testy daňových sazeb – HOTOVO.** Integrační test ověřuje standardní sazbu 21 % a sníženou sazbu 12 %, datum před začátkem platnosti, den začátku a následující den; kontroluje také otevřený konec platnosti (`valid_to = NULL`). CI i lokální `check.bat` uživatelem potvrzeny jako úspěšné (`All active checks passed`).
- **F6-04 a F6-05 jsou uzavřeny.** V Tax modulu jsou hotové přesné výpočty DPH, peněžní zaokrouhlení i základní testy sazeb a jejich platnosti. Bez změny databázového schématu a bez historických migrací.
- Celkem **562 očíslovaných kroků**: 217 hotovo, 1 rozpracováno (F11-01), 1 k úpravě, 336 plán, 7 zrušeno.

### v3.170 (1. 12. 2026)
- **F6-04 – zaokrouhlování a převod na Money – HOTOVO.** Uživatel potvrdil lokální `check.bat`: **All active checks passed**. Zachováno přesné zaokrouhlování od nuly, zaokrouhluje se pouze DPH a vstupní netto/brutto zůstává zachováno podle směru výpočtu; `RoundedTaxCalculation` vynucuje `net + tax = gross`.
- Zahájen **F6-05 – hraniční testy daňových sazeb**. Rozšířen MySQL integrační test o explicitní ověření sazeb 21 % a 12 % a dnů před začátkem, v den začátku a po začátku platnosti. Test dále kontroluje otevřený konec intervalu (`valid_to = NULL`).
- F6-04 i F6-05 jsou uzavřeny; CI i lokální kontroly obou kroků jsou úspěšné.
- Celkem **562 očíslovaných kroků**: 217 hotovo, 1 rozděláno (F11-01), 1 k úpravě, 336 plán, 7 zrušeno.

### v3.169 (1. 12. 2026)
- Zahájen **F6-04 – zaokrouhlování a převod na Money** podle nově potvrzeného závazného pravidla. Přesná částka `TaxAmount` se převádí na minor units komerčním zaokrouhlením od nuly; přesná polovina se zaokrouhlí směrem od nuly symetricky pro kladné i záporné hodnoty.
- Zaokrouhluje se pouze DPH. Při výpočtu z netto zůstává základ beze změny a brutto se dopočítá součtem; při výpočtu z brutto zůstává celková částka beze změny a netto se dopočítá rozdílem. Vždy platí `net + tax = gross`.
- Přidány `RoundedTaxCalculation`, zaokrouhlené metody `TaxCalculator` / `TaxFacade` a test `TaxRounding.phpt` pro poloviny, záporné hodnoty, přesnosti měn 0–4 a zachování součtu. CI a lokální kontrola ještě čekají; F6-04 zůstává rozpracováno.
- Celkem **562 očíslovaných kroků**: 215 hotovo, 2 rozděláno (F6-04 a F11-01), 1 k úpravě, 337 plán, 7 zrušeno.

### v3.168 (1. 12. 2026)
- **F6-03 – přesný výpočet DPH – HOTOVO.** Veřejný kontrakt `TaxCalculator`, přesná DTO `TaxAmount` a `TaxCalculation`, implementace `TaxCalculatorService` a delegace přes `TaxFacade` počítají z ceny bez DPH i z ceny včetně DPH. Výsledky zůstávají zkrácenými zlomky minor units; nepoužívá se `float`, zaokrouhlování ani předčasný převod na `Money`. Přetečení celočíselné aritmetiky se odmítá výjimkou. Testy pokrývají oba směry, zlomkové minor units, nulovou sazbu a zápornou částku.
- GitHub Actions run `46587066543` pro commit `9ef0bd20ac56cb552d931cb2456b8f4f6426c9af` prošel; uživatel potvrdil lokální `check.bat`: **All active checks passed**. F6-03 je uzavřen.
- Celkem **562 očíslovaných kroků**: 215 hotovo, 1 rozděláno (F11-01), 1 k úpravě, 338 plán, 7 zrušeno.

### v3.166 (1. 12. 2026)
- F6-02 – daňové sazby podle země a data platnosti – je **HOTOVO**. Zachovány existující tabulky `tax_class` a `tax_rate` bez nové migrace. Veřejný `TaxRate` snapshot, `TaxRateReader`, `TaxRateQueryService` a `TaxFacade::findEffectiveRate()` jsou pokryty jednotkovým a MySQL integračním testem. Opraveno načítání výsledků `fetchAll()`: Nette může vracet pole klíčované primárním klíčem, proto se neindexuje natvrdo přes `[0]`; mapování primárního klíče probíhá přes `ActiveRow`.
- GitHub Actions run `46508262831` pro commit `529a2568c8be68b2b99ae88f27596af5e8272d99` prošel. Uživatel potvrdil lokální `check.bat`: **All active checks passed**. F6-02 je uzavřen.
- F6-03 je další krok: `TaxCalculator` pro výpočet DPH z ceny s DPH i bez DPH. Zaokrouhlování a úplné hraniční testy zůstávají v navazujících F6-04 a F6-05.
- Celkem **562 očíslovaných kroků**: 214 hotovo, 2 rozděláno (F6-03 a F11-01), 1 k úpravě, 338 plán, 7 zrušeno.

### v3.165 (30. 11. 2026)
- F6-01 uzavřen jako **HOTOVO** po potvrzení uživatelem `All active checks passed.`; CI run `46417105315` pro commit `48f9610` zůstal úspěšný.
- Zahájen **F6-02 – daňové třídy a sazby podle země a data platnosti**. Přidán typovaný `TaxRate` snapshot, veřejný `TaxRateReader`, databázový `TaxRateQueryService` a delegace přes `TaxFacade::findEffectiveRate()`. Existující `tax_class` a `tax_rate` se znovu používají bez migrace. Platnost je vyhodnocována po kalendářních dnech s inkluzivními hranicemi; překrývající se platné řádky se odmítají. Přidány unit a MySQL integrační testy; čeká se na CI a lokální ověření.
- Celkem **562 očíslovaných kroků**: 213 hotovo, 2 rozděláno (F6-02 a F11-01), 1 k úpravě, 339 plán, 7 zrušeno.

### v3.164 (30. 11. 2026)
- Zahájen **F6-01 – Tax**. Přidána veřejná fasáda `TaxFacade`, která používá existující úzký kontrakt `TaxClassOptionReader` z F5-16; ten zůstává kompatibilní pro přímé použití katalogovým editorem.
- Přidána modulová DI extension `TaxExtension`, kterou automaticky objeví `Bootstrap` podle `ModuleRegistry`. Fasáda a query service se registrují stávající konvencí `*Facade` / `*Service`, bez duplicitních explicitních registrací.
- Přidány testy delegace fasády a skutečné kompilace DI kontejneru v `tests/Modules/Tax/TaxFacade.phpt` a `TaxExtension.phpt`.
- F6-01 je **ROZPRACOVÁNO**; CI run `46417105315` je úspěšný, lokální ověření uživatelem ještě čeká. Databázové schéma se nemění; daňové třídy, sazby a výpočty zůstávají v dalších krocích F6-02 až F6-05.
- Celkem **562 očíslovaných kroků**: 212 hotovo, 2 rozděláno (F6-01 a F11-01), 1 k úpravě, 340 plán, 7 zrušeno.

### v3.163 (30. 11. 2026)
- Uzavřen kontrolní mezikrok **F5 → F6** po projednání všech čtyř uživatelských připomínek. F6-01 lze zahájit; samotná implementace F6 v rámci tohoto auditu zahájena nebyla.
- **Databáze – opomenutí:** přidán plánovaný F3-35 pro čtyři FK z `updated_by` na `admin_user(id)` s `ON DELETE SET NULL`. Historické migrace zůstávají neměnné; migrace a testy se provedou v rámci F3-35.
- **Admin login – rozšíření F12-01:** existující jednoduchá přihlašovací stránka se má vizuálně dokončit v souladu s AdminLTE 4; zachovat oddělený login layout, autentizaci, CSRF a validační chování.
- **Hromadná správa médií – rozšíření F12-21:** doplněno hromadné označení položek v knihovně a bezpečné hromadné mazání s potvrzením. Mazání musí respektovat existující reference; odebrání produktové vazby, smazání záznamu Media a fyzické odstranění souboru jsou odlišné operace.
- **Editace překladů – rozšíření F12-16:** doplnit přímou akci pro úpravu jednotlivé fráze z jejího řádku v administrační správě překladů. Platí již dohodnuté řešení pro Admin; nevytváří se překladová správa ve Frontu ani nové rozhodování o vlastnictví domén. Před implementací se srovná nesoulad dokumentace s dříve přijatým rozhodnutím a zachová se jeho přesný rozsah.
- F5 zůstává **41/41 HOTOVO**. F3 má 33 hotových kroků, 1 plánovaný (F3-35) a 1 zrušený. Celkem **562 očíslovaných kroků**: 212 hotovo, 1 rozděláno (F11-01), 1 k úpravě, 341 plán, 7 zrušeno.
- Kontrolní mezikrok se nezapočítává do statistik. Další etapa může pokračovat podle pořadí od **F6-01**.

### v3.162 (30. 11. 2026)
- F5-41 „Úklid a zkrášlení“ je po uživatelském ověření **HOTOVO**. Dokončeny a ověřeny jazykové záložky kategorií (název/popisek), atributů (název), enum hodnot (popisek), zákaznických voleb a jejich hodnot, ALT textů při přiřazení médií i ALT textů obrázků v editoru produktu. Všechny formuláře používají aktivní jazyky z databáze; validační chyba otevře odpovídající panel.
- Administrační jazyk v session je oddělený od jazyka právě editovaného obsahu i od obchodního výchozího jazyka. Překladače popisků formulářů a seznamů používají admin locale; fallback ALT textu nadále používá výchozí obchodní locale. Tato hranice byla pokryta integračními testy.
- Zákaznické volby mají jazykové záložky pro existující/nové volby a hodnoty. ALT formuláře Media i produktových obrázků mají vlastní záložky; výběr obrázku načítá hodnoty všech locale a neaktivní překlady se zachovávají.
- Závěrečné CI run `46381908748` pro commit `5af546105aebc150313fac1d4a905e66b18b28b5` prošel: migrace, integrační testy, PHPStan, coding standard a architektonické kontroly. Uživatel potvrdil úspěšné lokální testy, migraci i ruční ověření rozhraní.
- Inventář ověřený ze skutečného stromu: 73 SQL migrací (25 structures, 2 basic-data, 46 dummy-data), 98 PHPT souborů (52 Catalog), 60 tabulek a 84 fyzických FK.
- F5: **41/41 hotovo**. Celkem **561 očíslovaných kroků**: 212 hotovo, 1 rozděláno (F11-01), 1 k úpravě, 340 plán, 7 zrušeno.
- Kontrolní mezikrok **F5 → F6** byl otevřen ve v3.162 a uzavřen ve v3.163 po zapracování všech čtyř připomínek do roadmapy a navazující dokumentace. F6-01 je nyní dalším krokem. Mezikrok se nezapočítává do očíslovaných úkolů.

### v3.159 (29. 11. 2026)
- F5-41 bylo po uživatelské kontrole znovu otevřeno: jazykové záložky byly implementovány pouze v editoru produktů, nikoliv ve všech vícejazyčných administračních formulářích. Konkrétní nedostatek potvrzený uživatelem: vytváření a editace kategorií stále vykreslovaly název a popis všech aktivních jazyků pod sebou.
- Pro kategorie je nyní připravena společná Latte šablona formuláře s dynamickými jazykovými záložkami, obecné JS přepínání a klientská validace skrytých panelů; přidána idempotentní seed migrace pro popisky. Ještě čeká CI, lokální testy a kontrola v prohlížeči.
- Audit F5-41 rozšiřujeme na všechny vícejazyčné formuláře administrace: kategorie, atributy a hodnoty atributů, zákaznické volby produktu a lokalizované ALT texty médií. Jazyk obsahu zůstává nezávislý na jazyku administračního UI.
- F5: **40 hotovo**, **1 rozděláno**. Celkem: **211 hotovo**, **2 rozděláno** (F5-41 a F11-01), **1 k úpravě**, **340 plán**, **7 zrušeno**.

### v3.158 (29. 11. 2026)
- F5-41 původně uzavřeno, ale po následné uživatelské kontrole znovu otevřeno ve v3.159 kvůli chybějícím jazykovým záložkám v kategoriích a dalším vícejazyčným administračním formulářům. Původní rozsah (jazyk administrace, produktové záložky, editor, Admin UI, Front a responzivita) zůstává hotový, závěrečný audit všech lokalizovaných formulářů však nebyl úplný.
- Odstraněny prokazatelně osiřelé CSS selektory po odstranění starého bloku variant. Front zůstává prezentačním základem; vyhledávání je záměrně neaktivní a katalog, účet, košík i checkout nejsou dokončené.
- Uživatel potvrdil, že všechny lokální kontroly jsou v pořádku. Závěrečná dokumentační revize srovnává roadmapu, záměr, strukturu, databázi, schéma, překlady, README a pokyny pro agenty.
- F5: **41 hotovo**, **0 rozděláno**, **0 plán**. Celkem: **212 hotovo**, **1 rozděláno** (F11-01), **1 k úpravě**, **340 plán**, **7 zrušeno**.

### v3.156 (29. 11. 2026)
- F5-40 – produktové šablony – je HOTOVO. Šablona je samostatné označení konceptu produktu v tabulce `product_template`, nikoliv nový stav produktu. Administrace umožňuje označení/odebrání šablony, přehled šablon a vytvoření nového konceptu podle šablony. Kopírování používá společný mechanismus životního cyklu produktu; předvyplní strukturu, překlady, kategorie, atributy, varianty a zákaznické volby, ale nepřenáší ceny, příplatky, obrázky, EAN ani sklad. Nový produkt i varianty dostávají nové identity a SKU.
- Ochrana invariantů: šablona musí zůstat konceptem; `ProductWriteService` odmítá její aktivaci, dokud není odebráno označení. Archivace a běžné kopírování archivovaného produktu z F5-25 zůstávají samostatně zachovány.
- Integrační pokrytí zahrnuje `ProductTemplateLifecycleIntegration.phpt`, `ProductTemplateReaderIntegration.phpt`, rozšířený `ProductWriteServiceIntegration.phpt` a opravený test autorizace presenteru. Katalog má aktuálně 50 PHPT souborů. CI run `46260614059` prošel; uživatel potvrdil úspěšné lokální migrace a `All active checks passed.`.
- Aktualizována dokumentace modulu Catalog. Další krok podle pořadí je F5-41 „Úklid a zkrášlení“; F6-29 (přehled cen a skladu jednoduchých produktů) zůstává samostatně naplánovaný ve F6.
- F5: **40 hotovo**, **0 rozděláno**, **1 plán**. Celkem: **211 hotovo**, **1 rozděláno**, **1 k úpravě**, **341 plán**, **7 zrušeno**.

### v3.155 (29. 11. 2026)
- F5-36 je HOTOVO. Demo produkt č. 5 – hrnek s vlastním potiskem – má lokalizovaný jednoduchý produkt s výchozí variantou, zákaznickými volbami (umístění potisku, vlastní text, dárkové balení), základními cenami a příplatky CZK/EUR a počáteční zásobou. Integrační test ověřuje český/anglický detail, konfiguraci, validaci/normalizaci voleb a uložené příplatky. CI run `46255027092` i uživatelovy lokální testy a migrace prošly. Dynamický výpočet výsledné ceny zůstává pro Pricing F6-08.
- Zahájen F5-40 – produktové šablony. Audit potvrdil, že F5-25 již bezpečně kopíruje archivovaný produkt do nového konceptu včetně překladů, kategorií, atributů, os, variant, cen, médií a zákaznických voleb; nové identity SKU/EAN a nulový sklad jsou záměrné. F5-40 musí nad tímto mechanismem doplnit samostatné označení a správu opakovaně použitelných předloh, aniž by oslabil archivaci nebo duplikoval kopírovací logiku. Před implementací se vyjasní životní cyklus předlohy a oddělení údajů, které se mají předvyplnit, od údajů určených k doplnění (výrobce, EAN, cena, obrázek).

### v3.154 (29. 11. 2026)
- F5-36 je HOTOVO. Demo produkt č. 5 – hrnek s vlastním potiskem – má lokalizovaný jednoduchý produkt s výchozí variantou, zákaznickými volbami (umístění potisku, vlastní text, dárkové balení), základními cenami a příplatky CZK/EUR a počáteční zásobou. Integrační test ověřuje český/anglický detail, konfiguraci, validaci/normalizaci voleb a uložené příplatky. CI run `46255027092` i uživatelovy lokální testy a migrace prošly. Dynamický výpočet výsledné ceny zůstává pro Pricing F6-08.
- Další podle pořadí je F5-40 – produktové šablony. F5-37 až F5-39 jsou již hotové; F5-41 „Úklid a zkrášlení“ zůstává závěrečným checkpointem po dokončení funkční etapy F5.

### v3.153 (29. 11. 2026)
- Zahájen F5-36 – demo produkt č. 5 „Hrnek s vlastním potiskem“. Idempotentní seed `2026-11-29-140000-demo-catalog-product-five.sql` připravuje český/anglický jednoduchý produkt s výchozí variantou, základní cenou 249,00 CZK / 9,90 EUR, skladem 30 kusů a třemi zákaznickými volbami (umístění potisku, vlastní text, dárkové balení). Příplatky jsou uloženy pro CZK/EUR; výpočet výsledné ceny zůstává v Pricing F6-08. Integrační test `DemoProductFiveIntegration.phpt` ověřuje detail, konfiguraci, resolver a příplatky. Dokumentace modulu Catalog byla doplněna; CI a lokální ověření zatím čekají.

### v3.152 (29. 11. 2026)
- F5-35 je HOTOVO. Demo produkt č. 4 – kniha „Základy online obchodu“ – je jednoduchý produkt bez variantních os a atributových hodnot, s jedinou aktivní výchozí variantou `BOOK-ECOM-PB`, cenou 299,00 CZK / 11,99 EUR a počáteční zásobou 25 kusů. Uživatel potvrdil úspěšné lokální migrace i `check.bat`; CI rovněž prošlo. Matice variant správně hlásí, že produkt nemá přiřazené osy. Administrace zatím neposkytuje přehled cen a skladu pro jednoduchý produkt; samostatný krok F6-29 to doplní.
- Další podle schváleného pořadí demo produktů je F5-36: hrnek s vlastním potiskem (produkt č. 5), zákaznické volby a příplatky. F5-41 „Úklid a zkrášlení“ zůstává až po dokončení funkční etapy F5.

### v3.151 (29. 11. 2026)
- Audit schváleného scénáře demo produktu č. 4 v `docs/ZAMER.md` odhalil, že původní implementace knihy chybně přidala variantní osu `binding` a nedoplnila pevnou cenu ani sklad. F5-35 proto zůstává ROZDĚLÁNO; původní zelené CI samo o sobě nepotvrzuje soulad s obchodním scénářem.
- Připravena dopředná idempotentní opravná migrace `2026-11-29-130000-correct-demo-product-four.sql`: kniha je jednoduchý produkt bez os a atributových hodnot, s jednou aktivní výchozí variantou `BOOK-ECOM-PB`, cenou 299,00 CZK / 11,99 EUR a počáteční zásobou 25 kusů. Existující ceny a skladové záznamy se nepřepisují. Test `DemoProductFourIntegration.phpt` nyní ověřuje lokalizace, jednoduchou variantu, obě ceny a dostupnost přes Inventory.
- Aktualizována dokumentace modulu Catalog. Nové změny: migrace `f7de013`, integrační test `6bcde43`. Tyto poslední změny zatím čekají na CI a následné lokální ověření; uživatel zatím nemá provádět `git pull`.

### v3.149 (29. 11. 2026)
- Zahájen F5-35 – demo produkt 4 je doplněn idempotentní demo migrací `2026-11-29-120000-demo-catalog-product-four.sql`: lokalizovaná kniha, kategorie Knihy/Books, jedna osa vazby s jedinou hodnotou a jedna aktivní výchozí varianta. Nový integrační test `DemoProductFourIntegration.phpt` ověřuje český i anglický detail, lokalizaci osy/hodnoty, výchozí variantu a její výběr přes `VariantSelector`. Změny: `e825fea`, `4f302fc`, `8e362e0`. F5-35 zůstává ROZDĚLÁNO do lokálního ověření migrace a testů.

### v3.148 (29. 11. 2026)
- F5-34 je HOTOVO. Dokumentace `app/Modules/Catalog/README.md` byla porovnána s aktuálními veřejnými kontrakty, aplikačními službami, databázovými adaptéry, migracemi a 46 katalogovými PHPT testy. Doplněna správa hierarchie kategorií, EAN a variant, registrace médií, význam prázdného ALT textu a aktuální pokrytí testy; duplicitní popis souvisejících produktů byl sloučen. Změny dokumentace: `4eb8404`, `878b993`; roadmapa průběžného auditu: `576fba1`. Změna je dokumentační, aplikační logika a databázové schéma se neměnily.
- Další podle pořadí je F5-35: ověření demo produktu 4 – kniha / výběrová káva. F5-41 „Úklid a zkrášlení“ zůstává až po funkční etapě F5.

### v3.147 (29. 11. 2026)
- F5-34 – audit `app/Modules/Catalog/README.md` proti aktuálním kontraktům, aplikačním službám, persistence a testům. Doplněna pravidla správy hierarchie kategorií, úplného pořadí sourozenců, mazacích blokací, SKU/EAN/gramové hmotnosti, registrace obrázků přes Media a rozdíl mezi chybějícím a explicitně prázdným ALT textem. Popsány obě migrace ALT překladů z 29. 11. 2026 a aktuální testovací pokrytí (46 PHPT souborů). Duplicitní dokumentace správy souvisejících produktů byla sloučena do jedné sekce. Změny README: `4eb8404`, `878b993`. F5-34 zůstává ROZDĚLÁNO do závěrečné kontroly úplnosti a konzistence.

### v3.146 (29. 11. 2026)
- Zahájen F5-34 – dokumentace modulu Catalog. Existující `app/Modules/Catalog/README.md` již obsahuje hranice modulu, API/Application/Domain/Infrastructure, pravidla persistence, DI, databáze, překladů a dokumentaci hlavních use-cases F5. Nyní proběhne systematický audit proti aktuálnímu kódu a dokončeným krokům F5; doplníme chybějící či zastaralé informace, zejména produktový editor, varianty, zákaznické volby, média/ALT překlady, životní cyklus a testovací pokrytí. Zatím bez změny aplikační logiky a databázového schématu. F5-34 je ROZDĚLÁNO.
- F5-33 zůstává HOTOVO po potvrzeném lokálním `check.bat` a kontrole v prohlížeči.

### v3.145 (29. 11. 2026)
- F5-33 je HOTOVO. Uživatel potvrdil úspěšné lokální testy (`check.bat`) i kontrolu v prohlížeči po závěrečném sjednocení katalogových šablon. Ověřena je varianta matice, editace atributu i prázdný seznam hodnot; předchozí ověření pokrývají Front Home, kategorie, atributy, editor produktu a Media. Uzavřeny jsou také opravy počítadel obrázků/vztahů a jejich zobrazení bez Tracy warningu. Sdílené prezentační komponenty `catalogEyebrow`, `catalogStatusBadge`, `catalogMetaBadge`, `catalogEmptyRow` a `catalogEmptyState` zůstávají bez databázové a obchodní logiky. Závěrečné commity `e63984f`, `d82620b` a dokumentační aktualizace `8729905` jsou ověřeny.
- F5-34 je další krok: dokumentace modulu Catalog. F5-41 „Úklid a zkrášlení“ zůstává plánovaným checkpointem po dokončení funkční etapy F5; nyní se na něj nepřeskakuje.

### v3.144 (29. 11. 2026)
- Uživatel potvrdil `check.bat` i prohlížeč po opravě počítadel obrázků a vztahů v editoru produktu; chyba `Array to string conversion` je uzavřena.
- Závěrečný audit katalogových Latte šablon doplnil opětovné použití `catalogMetaBadge` ve variantní matici (existující / výchozí / chybějící kombinace) a `catalogEmptyRow` v editaci atributu při prázdném seznamu hodnot. Hodnotové čipy, stavové alerty a překladové texty zůstávají zachovány tam, kde mají odlišný význam. Commity `e63984f` a `d82620b` čekají na lokální `check.bat` a ověření variantní matice i editace atributu. F5-33 zůstává ROZDĚLÁNO.

### v3.143 (29. 11. 2026)
- Opravena chyba `Array to string conversion` v editoru produktu. Latte kvůli nejednoznačné vazbě filtru `|length` na `{include}` předávalo do `catalogMetaBadge` celé pole obrázků / produktových vztahů a následně se jej pokoušelo escapovat jako text. Výrazy počtu jsou nyní uzavřeny do závorek, takže komponenta dostane číselnou délku pole. Sdílená komponenta ani aplikační data se nemění. Změna čeká na lokální `check.bat` a ověření editoru produktu v prohlížeči; F5-33 zůstává ROZDĚLÁNO.

### v3.142 (29. 11. 2026)
- Pokračování F5-33: do sdílených Latte komponent přidán `catalogMetaBadge` pro neutrální i zvýrazněné informační štítky. Editor produktu jej používá pro počty obrázků/souvisejících produktů, označení hlavního obrázku, úrovně přiřazení a typu vztahu. Prázdný stav souvisejících produktů byl převeden z lokálního alertu na `catalogEmptyState`. Jde pouze o prezentační sjednocení; hodnoty, překladové klíče a aplikační logika zůstávají beze změny. Commity `05b4f4f` a `7324301`. Změny čekají na lokální `check.bat` a ověření editoru produktu v prohlížeči; F5-33 zůstává ROZDĚLÁNO.

### v3.140 (29. 11. 2026)
- Uživatel potvrdil úspěšné lokální testy i ověření v prohlížeči pro předchozí sjednocení prázdných stavů v matici variant. Tím je změna z commitu `722db75` ověřena.
- Uživatel potvrdil `All active checks passed` i správné zobrazení knihovny Media v prohlížeči. Změna z commitu `3f1ca82` je ověřena: stav publikace / soukromí používá sdílenou komponentu `catalogStatusBadge`, podmínka `publishedAt` i překladové klíče zůstaly beze změny. F5-33 pokračuje jako ROZDĚLÁNO.

### v3.139 (29. 11. 2026)
- Uživatel potvrdil, že lokální testy i ověření v prohlížeči po změnách z v3.138 a v3.139 prošly. Správně se zobrazují prázdné stavy v editoru produktu, knihovně Media i matici variant. Tím jsou ověřeny commity `9a5923b`, `de207ac`, `e665c4e` a `722db75`.
- Pokračování F5-33: knihovna Media nově používá sdílenou komponentu `catalogStatusBadge` pro stavy publikováno / soukromé místo duplicitního HTML. Podmínka publikace i databázové překladové klíče zůstávají beze změny; jde pouze o prezentační sjednocení. Commit `3f1ca82`. Tato změna čeká na lokální `check.bat` a ověření v prohlížeči; F5-33 zůstává ROZDĚLÁNO.

### v3.138 (29. 11. 2026)
- Uživatel potvrdil úspěšné lokální `check.bat` (`All active checks passed`) i správné zobrazení prázdných stavů v editoru produktu a knihovně Media. Tím jsou ověřeny také předchozí změny sdílených komponent z kroků `c724b7b`, `9a5923b`, `de207ac` a `e665c4e`.
- Do `catalog-components.latte` byla přidána prezentační komponenta `catalogEmptyState` pro prázdné stavy mimo tabulky. Používá se v editoru produktu při absenci obrázků a v knihovně Media při prázdném seznamu. Obě stránky sdílejí sémantické `role="status"` a styl `.ui-catalog-empty-state`; překladové klíče zůstávají v databázovém překladovém systému. Změny jsou čistě prezentační, bez zásahu do aplikační logiky.

### v3.137 (29. 11. 2026)
- Uživatel potvrdil, že po opravách sdílených Latte komponent (`a52d59d`) se Front, kategorie i atributy správně vykreslují a lokální `check.bat` hlásí `All active checks passed`. Oprava překladových parametrů i konfliktu `class`/`n:class` je tímto ověřena.
- Pokračování F5-33: administrační matice variant nyní používá sdílenou prezentační komponentu `catalogStatusBadge` místo vlastního duplicitního HTML pro aktivní/neaktivní stav. Používají se již existující překladové klíče cs/en. Commit `c724b7b`. Tato nová změna čeká na lokální kontrolu a ověření matice variant; F5-33 zůstává ROZDĚLÁNO.

### v3.136 (29. 11. 2026)
- Opravena další Latte chyba v `catalog-components.latte`: `catalogStatusBadge` již nekombinuje pevný `class` atribut s `n:class`, což Latte zakazuje. Základní třída `badge` a podmíněná stavová třída se nyní skládají v jediném `class` atributu. Jde o opravu syntaxe sdílené prezentační komponenty; F5-33 zůstává ROZDĚLÁNO do potvrzení lokálních kontrol a zobrazení všech dotčených stránek uživatelem. Commit `a52d59d`.

### v3.133 (29. 11. 2026)
- Opravena generace odkazů na úvodní stránku ve společném Front layoutu. Jazykový segment je povinnou součástí veřejné routy a při generování interních odkazů se nyní explicitně předává aktuální parametr `lang`; oprava pokrývá logo, hlavní navigaci, mobilní navigaci i odkaz v patičce. Samotné dynamické routování z aktivních jazyků databáze zůstává beze změny. F11-01 zůstává ROZDĚLÁNO do ověření uživatelem v prohlížeči a po lokálních kontrolách.

### v3.132 (29. 11. 2026)
- Zahájen F11-01. Do `UI/Front` přibyl společný responzivní layout inspirovaný Emporium, úvodní Latte stránka, vlastní SCSS vrstva nad existujícím Bootstrapem 5.3.8, přístupné mobilní menu a idempotentní cs/en seed systémových textů v `catalog_message_translation`. Vyhledávání je zatím pouze vizuálně připravené a deaktivované; nejsou přidány demo produkty, falešný košík, wishlist ani nefunkční odkazy. Jazyková routa zůstává beze změny. Commit `a002a382` (následná drobná oprava přístupných popisků `e57d8a13`). CI pro první commit prošlo; následný běh po opravě ještě čeká. Lokální migrace, `check.bat` a ruční kontrola vzhledu zatím nebyly uživatelem potvrzeny. F11-01 proto zůstává ROZDĚLÁNO.
### v3.131 (29. 11. 2026)
- Audit opakovaného pádu ALT integračního testu odhalil skutečnou příčinu: test životního cyklu produktu vytvářel obrázky s ALT textem bez odpovídajícího lokalizovaného řádku; navíc kopírování produktu dosud nepřenášelo tabulku `product_image_alt_translation`. Opraveno kopírování překladů na nová ID obrázků a integrační test nyní ověřuje zachování ALT překladu při vytvoření kopie.
- ALT integrační kontrola ignoruje pouze historické fixture produkty s prefixem `f5-25-source-`, které vznikly v předchozích bězích staré verze testu a zůstaly v lokální DB kvůli záměrně trvalému testu archivace. Nové běhy už vytvářejí konzistentní lokalizovaná data.
- Opraveny také počty migračních souborů v `DATABASE.md`: 23 structures, 2 basic-data a 37 dummy-data (celkem 62). Vzor lokální testovací konfigurace používá stejný aplikační účet `argomi_app` jako web.
- CI po těchto změnách se znovu ověřuje; F5-25 ani F5-32 se tímto záznamem automaticky neoznačují jako nově ověřené.

### v3.130 (29. 11. 2026)
- Sjednoceno rozhodnutí o lokálních databázích: web a všechny Nette Tester integrační testy používají `argomi_bestshop`; `argomi_bestshop_test` je vyhrazena pouze pro samostatné ověřování dopředných migrací přes `bin/console-testing`. Integrační bootstrap ověřuje skutečný cíl připojení a odmítne jinou databázi.
- CI nyní zakládá dvě izolované databáze v dočasném MySQL 8.4 service containeru. Do aplikační databáze aplikuje schéma pro integrační testy; migrační sadu navíc ověřuje samostatným průchodem nad `argomi_bestshop_test`. Lokální/produkční připojení se CI nedotkne.
- Opraven vzor `config/local.testing.neon.example` a vstupní bod `bin/console-testing`: aplikační připojení míří na `argomi_bestshop`, Nextras DBAL pouze na `argomi_bestshop_test`. ALT překlady ani jejich migrace se neměnily; uživatel potvrdil správnou funkčnost ALT překladů na webu. Zbývá ověřit CI a lokální `check.bat` po stažení změn.

### v3.129 (29. 11. 2026)
- Zahájen F5-33. Uživatel schválil Emporium od uiCookies jako závazný vizuální základ zákaznického Frontu (Bootstrap 5.3.8, vanilla JavaScript, bez jQuery); administrační rozhraní zůstává na AdminLTE 4. Nahraný ZIP byl rozbalen a zkontrolován: obsahuje `index.html`, `product.html`, `css/style.css`, vlastní Bootstrap 5.3.8 bundle, `js/main.js`, Bootstrap bundle a 32 ukázkových obrázků. Stávající projekt již používá Bootstrap 5.3.8 přes npm, proto nesmíme zavést druhou kopii frameworku; Emporium design CSS se začlení do stávajícího front asset pipeline. Demo košík v `main.js` je pouze klientský, používá demo ceny/produkty a po reloadu se resetuje; jeho Cart část se nepřevezme jako aplikační logika. Převezmeme jen vhodné prezentační interakce (mobilní navigace, reveal, filtrování, galerie, variantní UI, záložky a lightbox) po bezpečnostní revizi. ZIP README uvádí komerční použití; aktuální licenční stránka uiCookies potvrzuje bezplatné komerční použití a dobrovolnou atribuci. Třetí strany si ponechávají vlastní licence; ukázkové fotografie je nutné před produkčním spuštěním nahradit vlastními/licencovanými obrázky. Sdílené UI komponenty zůstanou prezentační, bez databázových dotazů a doménových pravidel.

### v3.128 (29. 11. 2026)
- F5-32 je HOTOVO. Produktové obrázky nyní podporují samostatný ALT text pro každý aktivní jazyk (aktuálně cs/en) v editoru produktu i při přiřazení z knihovny Media. Hodnoty se ukládají do `product_image_alt_translation`, při výběru obrázku se načtou do odpovídajících polí a při opětovném otevření zůstávají zachovány. Uživatel potvrdil úspěšné lokální testy a ukládání českého i anglického ALT textu.
- Idempotentní seed `2026-11-28-160000-seed-catalog-product-image-management.sql` doplňuje 20 systémových textů pro správu obrázků v cs/en. Dopředná migrace `2026-11-29-090000-product-image-alt-translations.sql` přidává tabulku se složeným PK `(product_image_id, locale)`, FK na `product_image` s CASCADE a `language(code)` s RESTRICT; původní `product_image.alt_text` zůstává jako kompatibilní výchozí hodnota a migrační backfill ji převádí do výchozího aktivního jazyka. Aktualizovány DATABASE, schema diagram, STRUKTURA, TRANSLATIONS, Catalog README a audit.
- CI run `46222433558` prošel: **92 testovacích souborů**, PHPStan, coding standard a Deptrac. Souhrn F5: **35 hotovo**, **0 rozpracováno**, **6 plán**. Celkem: **206 hotovo**, **0 rozpracováno**, **1 k úpravě**, **345 plán**, **7 zrušeno**.

### v3.127 (28. 11. 2026)
- Uživatel potvrdil úspěšné GitHub Actions CI i lokální `check.bat` pro F5-31. Přidány samostatné databázově nezávislé jednotkové testy `VariantSelector.phpt` a `OptionResolver.phpt`, které používají in-memory fake repository. Pokryt je deterministický výběr a validace úplných os variant, chybějící/neaktivní produkty a varianty, normalizace a řazení zákaznických voleb, povinné/volitelné hodnoty i neplatné vstupy včetně limitu 500 UTF-8 znaků.
- Testovací sada nyní obsahuje **91 testovacích souborů**. Nebyla změněna aplikační logika ani databázové schéma; integrační testy nad MySQL zůstávají samostatným ověřením persistence a skutečných demo dat. CI run `46160036541` prošel a uživatel potvrdil `All active checks passed.`. F5-31 je HOTOVO.
- Souhrn F5: **34 hotovo**, **0 rozpracováno**, **7 plán**. Celkem: **205 hotovo**, **0 rozpracováno**, **1 k úpravě**, **346 plán**, **7 zrušeno**.

### v3.126 (28. 11. 2026)
- Uživatel potvrdil úspěšné GitHub Actions CI i lokální `check.bat` (`All active checks passed.`) pro F5-30. Test deterministického hashe kombinace variant nyní ověřuje všech 15 skutečných demo variant: 6 triček, 4 GaN nabíječky a 5 USB-C kabelů.
- Pro každé SKU se porovnává kanonizovaný vstup a SHA-256 vytvořený v PHP s výsledkem MySQL `SHA2(?, 256)` a s hashem uloženým v `product_variant.combination_hash`. Samostatný unit test dále pokrývá nezávislost na pořadí atributů, normalizaci desetinných čísel a záporné nuly, bool hodnoty, UTF-8 a escapování oddělovačů i odmítnutí neplatných vstupů. Rozšířen byl existující integrační test; počet testovacích souborů zůstává 89 a databázové schéma se nemění.
- F5-30 je HOTOVO. Souhrn F5: **33 hotovo**, **0 rozpracováno**, **8 plán**. Celkem: **204 hotovo**, **0 rozpracováno**, **1 k úpravě**, **347 plán**, **7 zrušeno**. CI run `46083987812` prošel.

### v3.125 (28. 11. 2026)
- Uživatel potvrdil úspěšné GitHub Actions CI i lokální `check.bat` (`All active checks passed.`) pro F5-29. Krok je HOTOVO.
- Ověření demo USB-C kabelu (`product.id = 2`) pokrývá lokalizovaný detail cs/en, všech pět existujících SKU, tři záměrně chybějící kombinace a úplnou matici 2 × 2 × 2 (délka 1/2 m × počet konektorů 1/2 × barva černá/bílá). Výběr každé existující varianty kontroluje přesnou identitu; chybějící kombinace vracejí null. Detail ověřuje také lokalizované názvy a hodnoty atributů. Bez změny databázového schématu; rozšířeny tři existující integrační testy, počet testovacích souborů zůstává 89.
- F5-28 i F5-29 jsou HOTOVO. Souhrn F5: **32 hotovo**, **0 rozpracováno**, **9 plán**. Celkem: **203 hotovo**, **0 rozpracováno**, **1 k úpravě**, **348 plán**, **7 zrušeno**.

### v3.123 (28. 11. 2026)
- Zahájen F5-28. Audit demo dat potvrdil, že druhý logický demo produkt (GaN nabíječka) má `product.id = 3`; třetí logický demo produkt (USB-C kabel) má `product.id = 2`. Pořadová čísla v roadmapě jsou nezávislá na databázových ID. Testy rozšiřujeme na všechny čtyři aktivní SKU, úplný kartézský prostor 12 kombinací tří os (4 existující, 8 chybějících) a lokalizovaný detail cs/en. Roadmapa byla opravena tak, aby používala skutečné ID produktu.

### v3.122 (28. 11. 2026)
- Uživatel potvrdil úspěšné GitHub Actions CI i kompletní lokální `check.bat` (`All active checks passed.`) pro F5-27. Test `VariantSelectorIntegration.phpt` nyní ověřuje výběr všech šesti variant demo bavlněného trička: černá/bílá × S/M/L; každá kombinace kontroluje odpovídající enum hodnoty i přesné ID nalezené varianty. Existující testy detailu a matice již pokrývaly lokalizované načtení produktu a šest kombinací, proto šlo o cílené rozšíření testu, nikoliv duplicitní implementaci. CI run `46081321571` prošel; celkový počet testů zůstává 89. F5-27 je HOTOVO.
- Souhrn F5: **30 hotovo**, **0 rozpracováno**, **11 plán**. Celkem: **201 hotovo**, **0 rozpracováno**, **1 k úpravě**, **351 plán**, **7 zrušeno**.

### v3.121 (28. 11. 2026)
- Uživatel potvrdil úspěšné lokální dopředné migrace pro produkční i testovací databázi, `check.bat` (`All active checks passed.`) a úplné ruční ověření F5-25 v administraci. Archivace je nevratná, deaktivuje aktivní varianty a archivovaný produkt zůstává dohledatelný. Vytvoření kopie zakládá nový koncept s novými ID/SKU, bez EAN a skladových stavů; opakovaně použitelné údaje, aktuální ceny a vazby na sdílená média se přenesou. F5-25 je HOTOVO.
- CI run `46077797137` prošel po opravě explicitní registrace `ProductLifecycleService` a databázového repozitáře; 89 testů, PHPStan, coding standard a Deptrac jsou úspěšné. Oprava zachovává původní již aplikovaný seed `2026-11-27-101000-seed-catalog-product-lifecycle.sql` beze změny; šest textů pro kopírování produktu má samostatný idempotentní seed `2026-11-27-103000-seed-catalog-product-copy.sql`. Obě databáze mají dopředné migrace dokončené.
- Souhrn F5: **29 hotovo**, **0 rozpracováno**, **12 plán**. Celkem: **200 hotovo**, **0 rozpracováno**, **1 k úpravě**, **352 plán**, **7 zrušeno**.

### v3.119 (27. 11. 2026)



### v3.118 (27. 11. 2026)
- Uživatel potvrdil úspěšnou lokální migraci, všechny lokální testy a ruční ověření F5-23 v administraci. Přidávání, odebírání i řazení souvisejících produktů funguje a změny zůstávají uložené po opětovném otevření editoru. F5-23 je HOTOVO. Ověření přepínání jazyka administrace se na tento krok nevztahuje; přepínač jazyka rozhraní zůstává výslovně součástí F12-22.
- Souhrn F5: **27 hotovo**, **0 rozpracováno**, **12 plán**. Celkem: **198 hotovo**, **0 rozpracováno**, **1 k úpravě**, **351 plán**, **7 zrušeno**.

### v3.116 (27. 11. 2026)
- Uživatel potvrdil kompletní ověření F5-22 včetně opraveného prázdného stavu HugeRTE pickeru. F5-22 je HOTOVO; zobrazení vloženého obrázku na veřejném produktovém detailu zůstává návazností na budoucí Front UI.
- F5-23: přidány veřejné Catalog kontrakty `ProductRelationReader`/`ProductRelationWriter`, typované DTO a adaptéry nad existující transakční službou F5-09. Editor produktu má šestou záložku pro přidávání, odebírání a řazení doplňků, alternativ a kompatibilních produktů; kandidáti jsou pouze jiné aktivní produkty. Doplněny cs/en seedy a integrační pokrytí API i načítání kandidátů. GitHub Actions run `45964330897` prošel: 88 testů, PHPStan, coding standard a Deptrac. Čeká se na lokální migraci, `check.bat` a ruční ověření v prohlížeči.
- Souhrn F5: **26 hotovo**, **1 rozpracováno**, **12 plán**. Celkem: **197 hotovo**, **1 rozpracováno**, **1 k úpravě**, **351 plán**, **7 zrušeno**.

### v3.115 (27. 11. 2026)
- Následný audit JavaScriptu odhalil chybu v prázdném/stavovém větvení HugeRTE pickeru: část kódu odkazovala na neexistující proměnnou `editor` a jedna hláška obcházela databázové překlady. Opraveno v commitu `fdb44cb8`; picker nyní používá instanci `editorInstance` a překladový klíč. F5-22 je dočasně znovu ROZDĚLÁNO do ručního ověření prázdné knihovny v prohlížeči.
- Souhrn F5: **25 hotovo**, **1 rozpracováno**, **13 plán**. Celkem: **196 hotovo**, **1 rozpracováno**, **1 k úpravě**, **352 plán**, **7 zrušeno**.

### v3.114 (27. 11. 2026)
- F5-22 a F5-39 byly uživatelem ověřeny v lokálním prostředí i v prohlížeči. F5-22 je dokončeno pro administrační knihovnu a publikování médií; zobrazení vloženého obrázku na veřejné produktové stránce zůstává návazností na dosud neimplementovaný frontend (nejde o chybu F5-22).
- Mediální položky jsou neveřejné ve výchozím stavu. Veřejný endpoint zpřístupňuje pouze explicitně publikované odvozené varianty; HugeRTE picker nabízí pouze publikované položky. Překlady pickeru jsou v `catalog_message_translation` a byly ověřeny po vyčištění Nette cache.
- F5-39: dokončena a ověřena záložková editace produktu v pěti částech. CI, dopředné migrace a celý lokální `check.bat` uživatel potvrdil jako úspěšné.
- Souhrn F5: **26 hotovo**, **0 rozděláno**, **13 plán**. Celkem: **197 hotovo**, **0 rozděláno**, **1 k úpravě**, **352 plán**, **7 zrušeno**.

### v3.113 (25. 11. 2026)
- Uživatel potvrdil lokální ověření dynamického načítání ALT textu a pořadí při změně vybraného obrázku; příčinou chybějící reakce byl neaktuální zkompilovaný JavaScript. F5-22 pokračuje podle původního rozsahu.
- Zahájen F5-39 – záložková editace produktu. Stávající samostatné formuláře zůstávají zachovány a jsou rozděleny do pěti přepínacích částí: základní údaje, konfigurace, varianty, obrázky a zákaznické volby. Obsah zůstává v DOM, aby přepnutí záložky nezahazovalo rozepsané hodnoty. Doplněny responzivní styly a systémové překlady cs/en.
- F5: **23 hotovo**, **2 rozděláno**, **14 plán**. Celkem: **194 hotovo**, **2 rozděláno**, **1 k úpravě**, **353 plán**, **7 zrušeno**.

### v3.112 (25. 11. 2026)
- Zahájen F5-22 – vlastní Media workflow. Sjednocena hranice modulů: Media vlastní knihovnu, originály, odvozené varianty, metadata a bezpečné úložiště; Catalog vlastní pouze vazby médií na produkty a varianty, jejich pořadí, ALT text a hlavní obrázek. Implementace bude postupovat přes databázový/API základ, administrační knihovnu s přiřazováním a následný výběr médií v HugeRTE.
- Audit potvrdil existující Intervention Image 4.4, bezpečné úložiště mimo `www/`, zpracování originálu a WebP derivátů i stávající katalogovou vazbu `product_image`. Počáteční migrace `001` zůstává neměnná; změny schématu budou výhradně dopředné a zachovají existující data.
- Souhrn F5: **23 hotovo**, **1 rozpracováno**, **14 plán**. Celkem: **194 hotovo**, **1 rozpracováno**, **1 k úpravě**, **353 plán**, **7 zrušeno**.

### v3.111 (25. 11. 2026)
- Uživatel potvrdil lokální kontrolní sadu i funkční ověření administrační konfigurace zákaznických voleb produktu (F5-21). Volby typu `choice` a `text`, lokalizované názvy/hodnoty, povinnost, pořadí a ukládání konfigurace fungují. Kontrola mazání proti skutečným položkám košíku se odkládá do F7, protože modul Cart zatím není implementován; existující aplikační a databázové ochrany zůstávají zachovány.
- F5-21 nevyžaduje změnu databázového schématu. Doplněna dokumentace Catalog a Admin UI; cenové příplatky zůstávají v Pricing/F6-08.
- F5-22 je následující krok: administrační nahrávání obrázků a jejich přiřazování k variantám.
- Souhrn F5: **23 hotovo**, **0 rozpracováno**, **15 plán**. Celkem: **194 hotovo**, **0 rozpracováno**, **1 k úpravě**, **354 plán**, **7 zrušeno**.

### v3.110 (25. 11. 2026)
- Zahájen F5-21 – administrační konfigurace zákaznických voleb produktu. Audit potvrdil, že počáteční schéma již obsahuje definice voleb, lokalizované názvy a hodnoty, cenové rozdíly i vazby košíku a objednávkový snapshot; Catalog již obsahuje doménové typy, `OptionResolver` a validaci zákaznického výběru.
- Před implementací byla rozhodnutí doplněna do `docs/ZAMER.md`: volby `choice` a `text` jsou oddělené od produktových atributů a os variant; text je omezen na 500 znaků; lokalizace je dynamická podle aktivních jazyků; Catalog pouze validuje a spravuje konfiguraci, cenové výpočty zůstávají Pricing/F6-08.
- F5-21 je rozpracováno. Zatím nebyla změněna databázová struktura ani implementován administrační zápis.

### v3.109 (24. 11. 2026)
- Uživatel potvrdil úspěšné lokální testy i funkčnost oprávnění katalogu v administračním rozhraní. F5-26 je dokončeno: read-only přístup role `catalog_viewer`, správa pro `catalog_manager`/`admin`, ochrana presenterů, formulářů, POST akcí i aplikačních zápisových služeb.
- GitHub Actions CI pro implementaci i následnou dokumentační aktualizaci prošlo. Po lokálním ověření je F5-26 označeno jako HOTOVO; F5 nemá žádný rozpracovaný krok.
- Souhrn F5: **22 hotovo**, **1 rozpracováno**, **15 plán**. Celkem: **193 hotovo**, **1 rozpracováno**, **1 k úpravě**, **354 plán**, **7 zrušeno**.

### v3.108 (24. 11. 2026)
- F5-26: rozšířeno a sjednoceno základní oprávnění katalogu. Role `catalog_viewer` má read-only přístup k produktům, kategoriím, atributům a matici variant; `catalog_manager` a `admin` mohou katalog spravovat. Matice variant je dostupná i z výpisu produktů, ale čtecí role nevidí editaci variant ani generování kombinací.
- Serverové kontroly zůstávají v presenterech, formulářových handlerech a POST akcích. Oprávnění `canManage()` nově vynucují také aplikační služby produktových vztahů a registrace obrázků; stávající zápisy produktů, kategorií, atributů, konfigurace a variant již kontrolu obsahují.
- Přidány integrační testy pro read-only/manager přístup k matici variant, zákaz přímé editace variant, ochranu produktových vztahů a registrace obrázků. Doplněna dokumentace Catalogu a Admin UI i idempotentní cs/en seed akce Varianty.
- GitHub Actions CI run `45405915577` prošel: dopředné migrace MySQL 8.4, automatické testy, PHPStan, coding standard a architektonická kontrola. Následně uživatel potvrdil úspěšné lokální testy i funkčnost administrace; F5-26 je uzavřeno. F5-20 je HOTOVO.
- Souhrn F5: **22 hotovo**, **0 rozpracováno**, **16 plán**. Celkem: **193 hotovo**, **0 rozpracováno**, **1 k úpravě**, **355 plán**, **7 zrušeno**.

### v3.107 (24. 11. 2026)
- Dokončen F5-20: produktový editor nyní vedle základních a lokalizovaných údajů podporuje typované hodnoty katalogových atributů (enum/text/number/bool) a samostatnou konfiguraci os variant včetně explicitního pořadí. Čtení i zápis probíhají přes veřejné Catalog kontrakty; aplikační vrstva zachovává typové validace a ochranu konfigurace u produktů s existujícími variantami.
- Zachována povinná serverová sanitizace HTML popisů přes HtmlPurifier; hodnoty atributů jsou typovaná data a při vykreslení escapovaný prostý text. Přidány cs/en překlady, idempotentní seed, integrační testy a aktualizace dokumentace Catalogu.
- Ověření dokončeno: GitHub Actions CI prošlo, uživatel potvrdil `All active checks passed.`, dopředná migrace proběhla úspěšně a uživatel potvrdil funkčnost ukládání i opětovného načtení konfigurace v administračním editoru.
- F5-26 (oprávnění katalogu) zůstává jediným rozpracovaným krokem F5. Souhrn F5: **21 hotovo**, **1 rozpracováno**, **16 plán**. Celkem: **192 hotovo**, **1 rozpracováno**, **1 k úpravě**, **355 plán**, **7 zrušeno**.

### v3.106 (24. 11. 2026)

### v3.105 (24. 11. 2026)
- F5-20: přidán veřejný čtecí kontrakt `ProductEditorConfigurationReader` a typované DTO pro dostupné atributy, lokalizované názvy/jednotky/enum hodnoty, již uložené produktové hodnoty a pořadí os variant.
- Databázové čtení je odděleno do `DatabaseProductEditorConfigurationRepository`; aplikační query service mapuje výsledky do veřejného API. Textové hodnoty zůstávají prostým textem a v šablonách se musí escapovat; HTML popis produktu nadále sanitizuje HtmlPurifier přes existující `ProductDescriptionSanitizer`.
- Přidán MySQL integrační test pro enum/text/number/bool, lokalizaci enum hodnot a jednotek, uložené osy variant i neexistující produkt. Testovací fixture se po ověření vrací zpět transakcí.
- Čtecí část zatím není připojena k formuláři produktu. F5-20 zůstává ROZDĚLÁNO do ověření lokálních testů, PHPStan, coding standardu, Deptrac a následné integrace formuláře/zápisu.

### v3.104 (24. 11. 2026)
- F5-20: HugeRTE 1.0.15 (MIT) je přidán jako lokální npm závislost a sestavuje se přes stávající esbuild; dlouhé popisy aktivních jazyků používají editor bez CDN. Serverový ProductDescriptionSanitizer používá HTMLPurifier s explicitním allowlistem strukturálních prvků, formátování, odkazů a tabulek; odmítá skripty, nebezpečná URL schémata, event handlery a vložené CSS. Integrační test ověřuje škodlivé HTML při create/update i opětovném načtení.
- Produktový create/edit dostal první profesionální kartu, oddělenou hlavičku a responzivní základní styly. Jde o první vizuální iteraci; rozdělení polí do pracovních sekcí/tabs, produktové atributy a samostatné osy variant zůstávají součástí F5-20.
- CI: run `45375909468` prošel dopřednými migracemi MySQL 8.4, integračními testy, PHPStan, coding standardem a Deptrac; frontend build `45375892779` i JavaScript checks `45375892385` prošly. HugeRTE je hostován lokálně a není načítán z CDN.
- Uživatel potvrdil lokální testy před touto iterací; novou kartu a bezpečné ukládání popisů je třeba ještě ověřit v prohlížeči. F5-20 zůstává ROZDĚLÁNO.

### v3.103 (24. 11. 2026)
- Uživatel potvrdil úplnou funkčnost F5-19 – administrační správy katalogových atributů a enum hodnot – včetně zobrazení a ukládání. Krok je označen jako HOTOVO; databázové schéma nebylo nutné měnit.
- Zahájen F5-20: rozšíření editoru produktu do profesionální administrační pracovní plochy. Schválen lokálně hostovaný WYSIWYG editor HugeRTE pod licencí MIT; popisy zůstávají lokalizované a jejich HTML bude vždy sanitizováno na serveru přes HtmlPurifier.
- F5-20 zahrnuje přiřazení běžných produktových atributů a hodnot, oddělené nastavení os variant, moderní kartu/tabs editoru produktu a integraci HugeRTE. V této fázi se připraví pouze stabilní integrační bod pro budoucí knihovnu médií; vlastní nahrávání a správu obrázků neimplementujeme.
- F5-22 je vymezen jako samostatný Media workflow: vlastní knihovna médií, bezpečné nahrávání, originály a odvozené WebP/volitelně AVIF varianty, náhledy, řazení, hlavní obrázek, ALT text, vazby na produkt/variantu a výběr médií přímo z HugeRTE. Projekt již obsahuje intervention/image 4.4, ext-gd a ezyang/htmlpurifier; nové PHP knihovny pro základní zpracování obrázků nyní nejsou potřeba.
- Souhrn F5 zůstává **20 hotovo**, **2 rozpracováno**, **16 plán**. Celkem: **191 hotovo**, **2 rozpracováno**, **1 k úpravě**, **355 plán**, **7 zrušeno**.

### v3.101 (24. 11. 2026)
- Dokončen F5-18: uživatel potvrdil úspěšné lokální testy i funkčnost editoru konkrétní varianty v prohlížeči. SKU, EAN, hmotnost a výchozí varianta jsou editovatelné přes veřejné Catalog API a transakční aplikační službu; EAN-8/EAN-13 se validuje včetně kontrolní číslice a globální unikátnosti, výchozí varianta se mění atomicky.
- CI run `45344682171` prošel: **81 testů**, PHPStan bez chyb, coding standard, Deptrac a dopředné migrace MySQL 8.4. Následuje F5-19 – administrační správa atributů a jejich hodnot.
- Souhrn F5: **20 hotovo**, **1 rozpracováno**, **17 plán**. Celkem: **191 hotovo**, **1 rozpracováno**, **1 k úpravě**, **356 plán**, **7 zrušeno**.

### v3.100 (24. 11. 2026)
- Závěrečný CI běh po doplnění přímého testu databázového unikátního indexu EAN (`45344682171`, commit `936b59f`) prošel: **81 testů**, PHPStan bez chyb, coding standard, Deptrac a dopředné migrace MySQL 8.4. Ověřena aplikační kontrola duplicity EAN i samostatná ochrana unikátním DB indexem.

### v3.99 (24. 11. 2026)
- F5-18: GitHub Actions run `45344360718` úspěšně ověřil dopředné migrace MySQL 8.4, **81 testů**, PHPStan bez chyb, coding standard a Deptrac. Zahrnuje i test globální unikátnosti EAN-8/EAN-13. Implementace čeká na lokální `check.bat` a ruční ověření editoru v prohlížeči.

### v3.98 (24. 11. 2026)
- Zahájen F5-18: administrační editace konkrétní varianty – SKU, EAN, hmotnost a výchozí varianta. První kontrola schématu potvrdila existenci `sku`, `weight_g`, `is_default` a unikátního omezení jediné výchozí varianty; EAN zatím chybí a bude přidán dopřednou migrací. Rozsah implementace zahrnuje veřejné Catalog API, transakční aplikační službu, databázový adaptér, lokalizovaný editor, validaci kontrolní číslice EAN a integrační testy. F5-17 je uzavřeno po potvrzení lokálních testů a browser funkčnosti.
- Souhrn F5: **19 hotovo**, **2 rozpracováno**, **17 plán**. Celkem: **190 hotovo**, **2 rozpracováno**, **1 k úpravě**, **356 plán**, **7 zrušeno**.

### v3.97 (24. 11. 2026)
- Dokončen F5-17: administrační matice variant a generování chybějících kombinací. Uživatel potvrdil úspěšné lokální testy i funkčnost matice v prohlížeči. Opravena také cesta presenteru podle Nette mappingu (`App\\UI\\Admin\\Products\\Variants\\VariantsPresenter`) a relativní cesta k šabloně. Navazuje F5-18 – editace konkrétní varianty (SKU, EAN, hmotnost a výchozí varianta).
- Souhrn F5: **19 hotovo**, **1 rozpracováno**, **18 plán**. Celkem: **190 hotovo**, **1 rozpracováno**, **1 k úpravě**, **357 plán**, **7 zrušeno**.

### v3.96 (24. 11. 2026)
- Opravena Nette presenter mapping cesta administrační matice variant: třída `Admin:Products:Variants` nyní leží v namespace `App\\UI\\Admin\\Products\\Variants` a odpovídající podsložce `UI/Admin/Products/Variants/VariantsPresenter.php`. Odkaz z editoru produktu tak odpovídá konfiguraci `Admin: [App\\UI\\Admin, *, **Presenter]`; šablona matice zůstává explicitně načítána z `UI/Admin/Products/variants.latte`. F5-17 zůstává rozpracováno do lokálního ověření v prohlížeči.

### v3.93 (24. 11. 2026)
- Dokončen F5-16: administrační editor základních údajů produktu. Identifikační údaje, lokalizované názvy a popisy, SEO metadata i přiřazení ke kategoriím se ukládají transakčně přes veřejné API Catalog; uživatel ověřil v prohlížeči opětovné načtení uložených změn a funkční flash zprávy. Oprava formuláře navíc pokrývá číselné ID selectů vracené Nette Forms jako `int` i `string`; CI a lokální aktivní kontroly prošly.
- Zahájen F5-17: administrační matice variant a generování kombinací z os. Přidán veřejný read kontrakt matice a transakční generátor přes `ProductVariantGenerator`; Admin stránka zobrazuje existující i chybějící kombinace a dovoluje vybrat jen chybějící. Generátor znovu ověřuje úplnost os, typy a enum hodnoty, používá výhradně `VariantCombinationHash`, je idempotentní a zachovává existující varianty i jejich obchodní vazby. Dostupné kombinace jsou omezeny na 256; DECIMAL hodnoty se čtou jako text bez `float`. Přidány cs/en seed texty a integrační testy matice i generování. CI na commitu `da6c411` prošlo: **79 testů**, PHPStan, coding standard i architektura; zbývá lokální kontrola a ověření stránky v prohlížeči.
- F5-26 (oprávnění katalogu) zůstává rozpracováno. Souhrn F5: **18 hotovo**, **2 rozpracováno**, **18 plán**. Celkem: **189 hotovo**, **2 rozpracováno**, **1 k úpravě**, **357 plán**, **7 zrušeno**.

### v3.92 (24. 11. 2026)
- Dokončen F5-38: společný administrační layout na AdminLTE 4, responzivní postranní navigace, jednotné načítání JS/CSS a překlady navigace nezávislé na doméně stránky. Uživatel potvrdil funkčnost celého layoutu v prohlížeči bez problémů; po vyřešení zastaralé cache se načítají správné AdminLTE styly. Upozornění prohlížeče k nepodporovaným direktivám `Permissions-Policy` nemají vliv na aplikaci a nejsou blokující.
- F5-16 je nyní dalším krokem; F5-26 (oprávnění katalogu) zůstává rozpracováno. Souhrn F5: **17 hotovo**, **1 rozpracováno**, **20 plán**. Celkem: **188 hotovo**, **1 rozpracováno**, **1 k úpravě**, **359 plán**, **7 zrušeno**.

### v3.91 (22. 11. 2026)
- Dokončen F5-15: administrační seznam produktů na `/admin/products` včetně filtrů kategorie/stav/typ a stránkování byl ověřen uživatelem přímo v prohlížeči; zobrazení i filtrování fungují správně.
- F5-38 zůstává rozpracováno a před F5-16 nyní zahrnuje skutečné nasazení odsouhlasené šablony **AdminLTE 4**, nikoliv pouze dočasný horní Bootstrap navbar. Cílový shell používá `app-wrapper`, horní lištu, responzivní levý sidebar, hlavní obsah a patičku.
- Navigace používá samostatný překladač domény `Admin`, takže popisky Produkty a Kategorie nejsou závislé na doméně aktuálně otevřeného presenteru. Odkazy se zobrazují podle permission kontraktů; serverové kontroly zůstávají povinné.
- AdminLTE 4.10.2 a Bootstrap Icons 1.13.2 jsou připraveny jako lokální npm závislosti přes stávající esbuild. Bootstrap, Naja a Nette Forms zůstávají inicializovány pouze v existujícím společném vstupním bodu; vlastní Sass/DataGrid styly se sestavují odděleně.
- Přidán idempotentní seed cs/en popisků sekcí postranní navigace. GitHub Actions na sloučené větvi main úspěšně ověřily Composer/MySQL migrace, integrační testy, PHPStan, coding standard, architekturu, npm ci, produkční build assetů a npm audit (runs `45015053106`, `45015053052`, `45015052975`). Zbývá lokální instalace/build, aplikace migrace a HTTP ověření v prohlížeči (desktop i mobil).
- F5-16 nezačne, dokud nebude AdminLTE layout a navigace plně ověřena a F5-38 uzavřeno. Souhrn zůstává F5 **16 hotovo**, **2 rozpracováno**, **20 plán**; celkem **187 hotovo**, **2 rozpracováno**, **1 k úpravě**, **359 plán**, **7 zrušeno**.

### v3.88 (22. 11. 2026)
- Zahájena závěrečná kontrola F5-15. V repozitáři již existuje admin seznam produktů na `/admin/products`, Ublaboo DataGrid adaptér, filtry kategorie/stav/typ, stránkovaný veřejný read model Catalog, dávkové načítání lokalizovaných názvů a testy filtru, persistence, DataGrid adaptéru i překladů cs/en. GitHub Actions run `44989934317` pro testy této implementace prošel; následný aktuální běh `45012311688` rovněž prošel a uživatel potvrdil úspěšný lokální `check.bat`.
- Doplněna dokumentace modulu Catalog o veřejný kontrakt `ProductAdminListReader`, DTO, filtry, stránkování, rozsah výsledků, autorizační hranici a konkrétní testy. `STRUKTURA.md` nyní zachycuje skutečné soubory `UI/Admin/Products` a společnou infrastrukturu `UI/Admin/DataGrid`.
- F5-15 zůstává rozpracováno do závěrečného ověření skutečného zobrazení stránky a filtrů v prohlížeči. F5-26 (oprávnění katalogu) zůstává rozpracováno.
- Souhrn: F5 **15 hotovo**, **2 rozpracováno**, **20 plán**. Celkem **186 hotovo**, **2 rozpracováno**, **1 k úpravě**, **359 plán**, **7 zrušeno**.

### v3.87 (22. 11. 2026)
- Dokončen F8-12: provozní minimum administrátorské autentizace je implementováno a ověřeno. Přihlášení na `/admin/login`, serverová ochrana aktuálních chráněných admin presenterů, POST logout s CSRF, oddělené PHP sessions/cookies a úložiště, regenerace session ID, 30minutová posuvná expirace a CLI vytvoření prvního administrátora.
- Opravena Nette presenter mapping cesta loginu: `Admin:Identity:Login` nyní odpovídá třídě `App\UI\Admin\Identity\Login\LoginPresenter` v adresáři `UI/Admin/Identity/Login`; šablona zůstává v odpovídající podsložce. GitHub Actions run `45011639290` prošel a uživatel potvrdil funkční HTTP login i logout.
- Ověřeno oddělení session: admin cookie `ARGOMI_ADMIN_SESSID`, path `/admin`, HttpOnly, SameSite Strict a Secure při HTTPS; veřejná cookie `ARGOMI_SESSID`, SameSite Lax. Serverová data jsou fyzicky oddělena v `var/sessions/admin` a `var/sessions/public`. Výběr probíhá před Nette DI a smart autostartem; request-specific `session.savePath` se předává do konfigurace kontejneru.
- První administrátor se vytváří pouze příkazem `php bin/console identity:admin:create`; heslo se zadává skrytě, minimální délka je 14 znaků a žádný účet ani heslo se neseeduje. Role `admin` používá existující permission resolvery Catalog a Translation.
- GitHub Actions run `45012311688` pro následnou opravu výchozí hodnoty nullable `parentId` v editačním formuláři kategorií prošel; uživatel potvrdil lokální testy a funkční úpravu kategorií. Nebyla potřeba databázová migrace.
- Rozsah F8-12 je záměrně provozní minimum. Kompletní ACL/RBAC, 2FA, throttling/lockout, audit, správa účtů/rolí v UI, obnova hesla a pokročilá session politika zůstávají samostatnou budoucí prací. Navazujeme zpět na F5; dalším krokem je F5-15 – administrační seznam produktů s filtry. F5-26 (oprávnění katalogu) zůstává rozpracováno.
- Souhrn: F5 **15 hotovo**, **1 rozpracováno**, **21 plán**. F8 **2 hotovo**, **0 rozpracováno**, **19 plán**. Celkem **186 hotovo**, **1 rozpracováno**, **1 k úpravě**, **360 plán**, **7 zrušeno**.

### v3.86 (22. 11. 2026)
- Zahájení F8-12: schváleno provozní minimum administrátorské autentizace potřebné pro bezpečný návrat k F5. Kompletní ACL/RBAC, 2FA, audit, správu účtů/rolí v UI a pokročilou session politiku odkládáme.
- Přidán výběr veřejné a administrátorské PHP session ještě před Nette DI a smart autostartem. Admin používá `ARGOMI_ADMIN_SESSID`, path `/admin`, HttpOnly, SameSite Strict a Secure při HTTPS; veřejná část používá `ARGOMI_SESSID` a SameSite Lax. Serverová data se ukládají do fyzicky oddělených `var/sessions/admin` a `var/sessions/public`. Request-specific hodnoty včetně `session.savePath` se předávají do Nette konfigurace před vytvořením kontejneru.
- Přidána login route `/admin/login`, login presenter/form, serverová ochrana všech aktuálních admin presenterů, POST logout s CSRF, Nette session fixation ochranou a 30minutovou posuvnou expirací.
- Přidán CLI provisioning `php bin/console identity:admin:create`; heslo se zadává skrytě, účet dostane roli `admin`, žádný účet/heslo nevzniká seedem. Role `admin` má v aktuálním základním rozsahu správu Catalog a Translation přes existující resolvery.
- Přidána DB seed migrace textů login/logout, integrační test provisioning a test mapování session policy na oddělené save paths.

### v3.85 (22. 11. 2026)
- Zahájen F8-11: administrátorská Identity foundation je již částečně implementována, nikoli dokončena. Existují DB tabulky účtů/rolí/vazeb, idempotentní seed základních rolí, repository pro načtení účtu a rolí, credentials DTO, `AdminAuthenticator` (ověření hashovaného hesla, aktivního stavu účtu, generická chyba, dummy hash při neznámém/neaktivním účtu), záznam posledního přihlášení, DI registrace a integrační test autentizátoru.
- Dokončen F8-11: Identity foundation včetně schématu, rolí, repository, DTO, authenticatoru, DI, integračních testů a modulové README. CI a lokální kontroly potvrzeny uživatelem.
- Zahájen F8-12. Přihlášení UI, logout, session/cookie izolace, ochrana admin vstupu a bezpečnostní testy jsou rozpracované a zůstávají explicitním checklistem; žádná administrace se nepovažuje za zabezpečenou před jejich dokončením. Bez seedovaného admin účtu/hesla.
- F8: **1 hotovo**, **1 rozpracováno**, **19 plán**. Celkem: **185 hotovo**, **2 rozpracováno**, **1 k úpravě**, **360 plán**, **7 zrušeno**.

### v3.84 (22. 11. 2026)
- Dokončeny F5-13 a F5-14: administrační formulář kategorií, strom kategorií a bezpečné řazení sourozenců metodou drag & drop; ověřena oprávnění, integrační testy, GitHub Actions CI i lokální `check.bat`.
- Doplněn nový krok F5-37: bezpečné mazání kategorií je dokončeno; mazání blokují podkategorie a přiřazené produkty, databáze chrání vazbu produkt–kategorie pomocí `ON DELETE RESTRICT` a překlady se mažou přes FK `ON DELETE CASCADE`. CI i lokální `check.bat` prošly.
- F5-15 zůstává dalším krokem: admin seznam produktů s filtry (kategorie, stav, typ). F5-26 zůstává rozpracováno.
- F5: **15 hotovo**, **1 rozpracováno**, **21 plán**. Celkem: **184 hotovo**, **2 rozpracováno**, **1 k úpravě**, **361 plán**, **7 zrušeno**.

### v3.83 (21. 11. 2026)
- Zahájen F5-13 (admin kategorií) a F5-26 (oprávnění katalogu): před administračními formuláři vzniká samostatná, testovatelná autorizační vrstva Catalog. První adaptér používá role Nette User; pozdější Identity/RBAC může vyměnit zdroj rolí bez změny aplikačních kontrol.
- F5: **12 hotovo**, **2 rozpracováno**, **22 plán**. Celkem: **181 hotovo**, **2 rozpracováno**, **1 k úpravě**, **362 plán**, **7 zrušeno**.

### v3.82 (21. 11. 2026)
- Dokončeny F5-11 a F5-12: read-only souhrnná skladová dostupnost produktu a veřejné immutable doménové události `ProductCreated`, `ProductUpdated`, `ProductDeleted`. Události nesou pouze validované ID produktu a implementují Shared `DomainEvent`; dispatch bude zapojen při zavedení zapisovacích use-case.
- Přidán test katalogových událostí, dokumentace modulu Catalog aktualizována.
- GitHub Actions CI prošlo a uživatel potvrdil lokální `check.bat`: `All active checks passed.`
- F5: **12 hotovo**, **0 rozpracováno**, **24 plán**. Celkem: **181 hotovo**, **0 rozpracováno**, **1 k úpravě**, **364 plán**, **7 zrušeno**.

### v3.81 (21. 11. 2026)
- Dokončen F5-10: společná služba pro generování a validaci slugů produktů a kategorií; transliterace do ASCII, unikátnost v rámci jazyka a typu entity, kolizní suffixy, podpora vyloučení aktuální entity při editaci a databázové unikátní indexy jako konečná ochrana. Integrační testy ověřily kolize, lokalizaci, oddělené jmenné prostory, dlouhé i neplatné vstupy.
- GitHub Actions CI prošlo včetně integračních testů, PHPStan, Coding Standard a Architecture. Uživatel potvrdil lokální `check.bat`: `All active checks passed.`
- F5: **10 hotovo**, **0 rozpracováno**, **26 plán**. Celkem: **179 hotovo**, **0 rozpracováno**, **1 k úpravě**, **366 plán**, **7 zrušeno**.

### v3.80 (21. 11. 2026)
- Opraven stav F5-08: ukládání originálních produktových obrázků, metadata, bezpečné WebP deriváty a vazba na produkt/variantu byly již implementovány a ověřeny; předchozí stav rozpracování byl pouze neaktualizovaný zápis roadmapy.
- Zahájen F5-10: společné generování a kontrola slugů pro překlady produktů a kategorií; kolize se řeší číselným suffixem a databázové indexy zůstávají konečnou garancí unikátnosti.
- F5: **9 hotovo**, **1 rozpracováno**, **26 plán**. Celkem: **178 hotovo**, **1 rozpracováno**, **1 k úpravě**, **366 plán**, **7 zrušeno**.

### v3.79 (21. 11. 2026)
- Dokončen F5-09: správa souvisejících produktů (`product_relation`) podporuje transakční přidání a odebrání vztahů i úplné přeřazení existujícího seznamu. Ověřena validace aktivních produktů, zákaz self-relace a duplicit, úplnost pořadí a zachování směrovosti vztahů bez automatického vytváření opačné vazby. Lokalizovaný dávkový read model zůstává bez N+1 dotazů.
- GitHub Actions CI prošlo včetně integračních testů, PHPStan, Coding Standard a Architecture. Uživatel potvrdil lokální `check.bat`: `All active checks passed.`
- F5: **8 hotovo**, **0 rozděláno**, **28 plán**. Celkem: **177 hotovo**, **0 rozděláno**, **1 k úpravě**, **368 plán**, **7 zrušeno**.

### v3.78 (18. 11. 2026)
- Dokončeno F5-07 `OptionResolver`: validace a normalizace zákaznických voleb aktivního produktu, povinnosti voleb, vlastnictví a typové správnosti hodnot, odmítnutí duplicitních a neznámých voleb. Cenové rozdíly zůstávají ve vlastnictví budoucího modulu Pricing (F6); Catalog pouze vrací ověřený výběr. Integrační test ověřen přes Nette DI kontejner. GitHub Actions i lokální `check.bat` prošly.
- F5: **7 hotovo**, **0 rozděláno**, **29 plán**. Celkem: **176 hotovo**, **0 rozděláno**, **1 k úpravě**, **369 plán**, **7 zrušeno**.

### v3.55 (17. 11. 2026)
- Zahájen F4-17: schválena a založena samostatná vlastnická doména `Admin` pro texty administrace. Přidána tabulka `admin_message_translation`, veřejné a interní enumy domény, mapování databázového úložiště a integrační test izolace od Catalog/Cart/Checkout. Texty administrace budou seedovány odděleně; žádné obchodní překladové tabulky se nemění.
- F4: **13 hotovo**, **1 rozděláno**, **10 plán**, **4 zrušeno**. Celkem: **158 hotovo**, **1 rozděláno**, **1 k úpravě**, **388 plán**, **6 zrušeno**.

### v3.54 (17. 11. 2026)
- Dokončen F4-16: read-only CLI `translations:check` porovnává statické klíče z Latte/PHP v `app/UI` s překlady ve všech aktivních jazycích a hlásí chybějící hodnoty i nepoužívané databázové klíče. Doménu určuje z nejbližšího `TranslatedPresenter`; dynamické reference zůstávají mimo statickou kontrolu.
- Ověřeno GitHub Actions run #433 a lokální `check.bat` (`All active checks passed.`). Příkaz byl spuštěn přes testovací konzoli nad `argomi_bestshop_test`: nalezeno 0 chybějících jazykových hodnot a 9 nepoužívaných klíčů. Jde o očekávaný diagnostický nález, nikoli chybu překladu; databáze nebyla změněna. Testovací konzole nově povoluje tento read-only příkaz.
- F4: **13 hotovo**, **0 rozděláno**, **11 plán**, **4 zrušeno**. Celkem: **158 hotovo**, **0 rozděláno**, **1 k úpravě**, **389 plán**, **6 zrušeno**.

### v3.53 (17. 11. 2026)
- Zahájena implementace F4-16: read-only CLI `translations:check` porovnává statické klíče z Latte/PHP v `app/UI` s překlady ve všech aktivních jazycích a hlásí chybějící hodnoty i nepoužívané databázové klíče. Doménu určuje z nejbližšího `TranslatedPresenter`; dynamické reference zůstávají mimo statickou kontrolu.
- Připraven scanner, CLI příkaz, DI registrace, test skeneru a rozšíření testu kompilace DI. Čeká se na CI a lokální `check.bat`.
- F4: **12 hotovo**, **1 rozděláno**, **12 plán**, **4 zrušeno**. Celkem: **157 hotovo**, **1 rozděláno**, **1 k úpravě**, **389 plán**, **6 zrušeno**.

### v3.52 (17. 11. 2026)
- F4-15 zrušen jako duplicitní: import výchozích systémových překladů z verzovaných SQL seedů zůstává výhradně odpovědností Nextras Migrations. Nevznikne paralelní CLI mechanismus pro spouštění nebo správu migrací; DB-only pravidlo zůstává zachováno.
- F4: **12 hotovo**, **0 rozděláno**, **13 plán**, **4 zrušeno**. Celkem: **157 hotovo**, **0 rozděláno**, **1 k úpravě**, **390 plán**, **6 zrušeno**.

### v3.51 (17. 11. 2026)
- Dokončen F4-14: `SystemMessageStateResolver` bezpečně řeší aktualizaci výchozích systémových překladů, zachování administrátorských úprav, označení zastaralých vlastních textů, ochranu klíčů `source=custom` a beze změny ponechává historické řádky s `default_hash=NULL`. Hash výchozího textu používá SHA-1 nad přesným UTF-8 zněním.
- Jednotkové testy pokrývají všechny stavové větve; GitHub Actions i lokální `check.bat` uživatelem potvrzeny jako úspěšné (`All active checks passed.`).
- F4: **12 hotovo**, **0 rozděláno**, **14 plán**, **3 zrušeno**. Celkem: **157 hotovo**, **0 rozděláno**, **1 k úpravě**, **391 plán**, **5 zrušeno**.

### v3.50 (17. 11. 2026)
- Dokončen F4-13: přidán skutečný Catalog systémový klíč `button.add_to_cart` v češtině a angličtině do idempotentního transakčního SQL seedu `2026-11-17-140000-seed-catalog-add-to-cart.sql`. Seed doplňuje pouze chybějící řádky a existující systémové ani vlastní překlady nepřepisuje.
- Integrační test ověřuje skutečné seedované hodnoty i obecnou idempotenci a ochranu vlastních překladů ve všech třech vlastnických tabulkách. `TRANSLATIONS.md` aktualizováno na revizi 1.20.
- GitHub Actions run #418 na commitu `b6765b8` prošel; uživatel provedl pull a potvrdil `All active checks passed.`
- F4: **11 hotovo**, **0 rozděláno**, **15 plán**, **3 zrušeno**. Celkem: **156 hotovo**, **0 rozděláno**, **1 k úpravě**, **392 plán**, **5 zrušeno**.

### v3.49 (17. 11. 2026)
- F4-13: dokončena specifikace bezpečného idempotentního SQL seedu v `TRANSLATIONS.md` revize 1.19 a přidán MySQL integrační test pro `catalog_message_translation`, `cart_message_translation` a `checkout_message_translation`. Test prokazuje, že opakované vložení nepřepíše původní systémový text ani existující vlastní překlad.
- GitHub Actions run #44077431222 prošel; uživatel potvrdil úspěšné lokální `check.bat` (`All active checks passed.`).
- F4-13 zůstává rozpracovaný do okamžiku, kdy budou v jednotlivých modulech definovány skutečné stabilní klíče a zdrojová znění. Produkční seed s vymyšlenými hodnotami se nevytváří; F4-14 zůstává oddělen.

### v3.48 (17. 11. 2026)
- Dokončen F4-11: `UnitFormatter` poskytuje lokalizovaný symbol a ICU pluralizaci názvu jednotky podle explicitního `Locale` a přesného `Quantity`. Hodnoty mimo bezpečný rozsah ICU (`|Quantity| < 2^41`) jsou odmítnuty typovanou výjimkou; doménové množství zůstává beze změny a bez float.
- GitHub Actions run #44074597462 prošel včetně MySQL migrací/integrace, 36 testů, PHPStan, coding standard a Deptrac. Uživatel potvrdil `All active checks passed.` po lokálním `check.bat`.
- F4-13: definován a integračně ověřen bezpečný SQL seed kontrakt pro tři vlastnické tabulky. Seed vkládá pouze chybějící `(locale, message_key)` a při duplicitě ponechá celý existující řádek beze změny; test ověřuje opakované spuštění i ochranu vlastních překladů a běží v transakci s rollbackem. GitHub Actions run #44077431222 prošel a uživatel potvrdil úspěšné lokální `check.bat` (`All active checks passed.`). F4-13 zůstává rozpracovaný, protože zatím nejsou definovány skutečné stabilní produkční klíče a jejich zdrojová znění; nevkládáme zástupné texty.
- F4: **10 hotovo**, **1 rozděláno**, **15 plán**, **3 zrušeno**. Celkem: **155 hotovo**, **1 rozděláno**, **1 k úpravě**, **392 plán**, **5 zrušeno**.

### v3.47 (17. 11. 2026)
- Po prvním CI běhu F4-11 odhalila zkouška `PHP_INT_MIN`/`PHP_INT_MAX`, že ICU neumí spolehlivě vybírat pluralizační kategorii pro celý rozsah PHP integeru.
- Po schválení uživatelem je proto doplněna fail-safe hranice: `IcuUnitFormatter` řetězcově povolí pouze absolutní hodnoty menší než `2^41`; nad hranicí vyvolá `UnitFormattingException` místo vrácení potenciálně chybného názvu. Doménová `Quantity` zůstává beze změny a bez float.
- Testy nyní ověřují podporované kladné i záporné hraniční hodnoty, odmítnutí hodnot nad hranicí a běžné cs/en plurály. Aktualizována dokumentace Translation.
- F4-11 zůstává rozpracovaný do úspěšného CI a lokálního ověření přes `check.bat`.
- F4: **9 hotovo**, **1 rozděláno**, **16 plán**, **3 zrušeno**. Celkem: **154 hotovo**, **1 rozděláno**, **1 k úpravě**, **393 plán**, **5 zrušeno**.

### v3.46 (17. 11. 2026)
- Zahájen F4-11: přidán veřejný `UnitFormatter`, ICU implementace `IcuUnitFormatter`, typovaná `UnitFormattingException`, registrace v Translation DI a testy pro cs/en, symboly, celočíselná i desetinná množství a meze `PHP_INT_MIN`/`PHP_INT_MAX`.
- `Quantity` se předává ICU jako přesný desetinný řetězec; koncové nevýznamné nuly se odstraní, aby interní pevná přesnost tří míst sama neměnila pluralizační kategorii. Bez aplikačního převodu na float.
- Aktualizovány `TRANSLATIONS.md` a `STRUKTURA.md`. F4-11 čeká na CI a lokální ověření přes `check.bat`.
- F4: **9 hotovo**, **1 rozděláno**, **16 plán**, **3 zrušeno**. Celkem: **154 hotovo**, **1 rozděláno**, **1 k úpravě**, **393 plán**, **5 zrušeno**.

### v3.45 (17. 11. 2026)
- Dokončen F4-10: GitHub Actions run #44071145527 úspěšně dokončil MySQL migrace a integrační testy, všech 35 automatických testů, PHPStan, coding standard i Deptrac; uživatel potvrdil `All active checks passed.` po lokálním `check.bat`.
- Veřejné API `LocaleNumberFormatter` a implementace `IcuLocaleNumberFormatter` formátují běžná čísla i peněžní částky podle explicitního locale. Peněžní částky zůstávají přesné v minor units; převod celé částky na float se neprovádí.
- F4: **9 hotovo**, **0 rozděláno**, **17 plán**, **3 zrušeno**. Celkem: **154 hotovo**, **0 rozděláno**, **1 k úpravě**, **394 plán**, **5 zrušeno**.

### v3.44 (17. 11. 2026)
- F4-10: GitHub Actions run #44071145527 úspěšně dokončil MySQL migrace a integrační testy, všech 35 automatických testů, PHPStan, coding standard i Deptrac.
- Veřejný kontrakt `LocaleNumberFormatter` a ICU implementace formátují čísla podle explicitního locale; `Money` zůstává přesné v minor units bez převodu částky na float. Doplněny testy cs/en/de, měn s 0/2/4 desetinnými místy, záporných částek a celočíselných mezí.
- F4-10 čeká pouze na lokální ověření uživatelem přes `check.bat`; krok zůstává rozpracovaný.
- F4: **8 hotovo**, **1 rozděláno**, **17 plán**, **3 zrušeno**. Celkem: **153 hotovo**, **1 rozděláno**, **1 k úpravě**, **394 plán**, **5 zrušeno**.

### v3.42 (17. 11. 2026)
- Dokončen F4-09: GitHub Actions run #44066963629 úspěšně dokončil migrace, MySQL integrační testy, automatické testy, PHPStan, coding standard i Deptrac. Uživatel potvrdil `All active checks passed.` po lokálním `check.bat`.
- `EntityTranslationResolver` je ověřen pro prioritu požadovaného locale, fallback na výchozí locale, chybějící překlady a shodné locale; načítání překladových řádků zůstává odpovědností repozitáře.
- F4: **8 hotovo**, **0 rozděláno**, **17 plán**, **3 zrušeno**. Celkem: **153 hotovo**, **0 rozděláno**, **1 k úpravě**, **395 plán**, **5 zrušeno**.

### v3.41 (17. 11. 2026)
- Dokončen F4-08: GitHub Actions run #44065470430 skončil úspěšně a uživatel potvrdil `All active checks passed.` po lokálním `check.bat`.
- Zahájen F4-09: přidán typovaný obecný `EntityTranslationResolver`; upřednostňuje požadované locale, používá výchozí locale jako fallback a při shodném locale respektuje jediný lookup. Testy pokrývají prioritu, fallback, chybějící překlady i shodné locale.
- F4: **7 hotovo**, **1 rozděláno**, **18 plán**, **3 zrušeno**. Celkem: **152 hotovo**, **1 rozděláno**, **1 k úpravě**, **395 plán**, **5 zrušeno**.

### v3.40 (17. 11. 2026)
- Oprava F4-08: přidáno veřejné `TranslationApi` (`TranslationDomain`, `TranslatorFactory`). `TranslatedPresenter` a Front/Home používají pouze veřejný kontrakt; `DatabaseTranslatorFactory` mapuje veřejnou doménu na interní `MessageDomain`.
- Deptrac nyní povoluje prezentačním vrstvám pouze `TranslationApi`; interní implementace smí implementovat vlastní API, ale veřejné API není závislé na interních třídách. Doplněny integrační testy DI a Latte.
- F4-08 zůstává rozpracovaný do úspěšného GitHub Actions a potvrzení lokálního `check.bat`.

### v3.39 (17. 11. 2026)
- Zahájen F4-08: nativní překladová podpora Latte přes `Template::setTranslator()`, společný `TranslatedPresenter`, explicitní vlastnická doména a ověření aktivního locale z routy. Runtime překlady zůstávají v databázi; compile-time locale se nepoužívá.
- F4-08 čeká na úspěšné GitHub Actions a potvrzení lokálního `check.bat`.
- F4: **6 hotovo**, **1 rozděláno**, **19 plán**, **3 zrušeno**. Celkem: **151 hotovo**, **1 rozděláno**, **1 k úpravě**, **396 plán**, **5 zrušeno**.

### v3.38 (17. 11. 2026)
- Dokončen F4-06: `DatabaseTranslatorFactory` získává výchozí aktivní locale z `LocaleProvider` a předává překladači katalog stejné domény jako fallback. Překladač hledá v požadovaném locale, poté ve výchozím locale a nakonec vrací stabilní klíč; ICU formátování používá locale katalogu, ze kterého byl text nalezen. Integrační testy ověřují fallback, doménovou izolaci a české plurály při požadovaném anglickém locale.
- Uživatel potvrdil `All active checks passed.`; GitHub Actions run #354 úspěšně dokončil migrace, integrační testy, PHPStan, PHP-CS-Fixer i Deptrac.
- F4: **6 hotovo**, **0 rozděláno**, **20 plán**, **3 zrušeno**. Celkem: **151 hotovo**, **0 rozděláno**, **1 k úpravě**, **397 plán**, **5 zrušeno**.

## 3. Nejbližší kroky

- `[HOTOVO]` **F2-01** Ověřeno vytvoření `app/Shared/Domain` a `app/Shared/Infrastructure`; obě složky jsou součástí verzované struktury repozitáře.
- `[HOTOVO]` **F2-02** Implementovány neměnné hodnotové objekty `Money` a `Currency` a výjimka `CurrencyMismatchException`. Částky používají celočíselné minor units; aritmetika hlídá přetečení, operace vyžadující shodnou měnu odmítají měnový nesoulad. Lokálně ověřeno přes `check.bat`: PHPStan, PHP-CS-Fixer a Deptrac bez chyb. Jednotkové testy byly doplněny a ověřeny ve F2-14.

- `[HOTOVO]` **F1-36** Odstraněny nepoužívané závislosti `vite` a `@nette/vite-plugin`; zachovány Sass a esbuild. `npm run build` úspěšně sestavil CSS i JS, `npm ls vite @nette/vite-plugin` potvrdil prázdný výsledek a `npm audit` nahlásil 0 zranitelností. Sass vypisuje deprecation warnings z Bootstrapu; nejde o chybu buildu.

### Aktivní a opravné úkoly
- `[K ÚPRAVĚ]` **F16-01** Lekce 1: Příprava prostředí a instalace – přejmenovat a ověřit.

### Nejbližší technické kroky
- `[HOTOVO]` **F1-30** Ověřit čisté naklonování a instalaci podle kontrolního seznamu z Lekce 1. Čistý klon vytvořen v samostatné složce; `composer install`, `npm ci`, Composer validace/audit, PHPStan level max, PHP-CS-Fixer, Deptrac, npm build a npm audit prošly. Po přidání `.gitattributes` byly konce řádků sjednoceny a `git status --short` zůstal prázdný.
- `[HOTOVO]` **F1-32** Minimální funkční kostra Front a Admin: mapování presenterů, `HomePresenter` + Latte šablona, `DashboardPresenter` + Latte šablona a routování `/cs`, `/en` a `/admin`; `/` přesměruje na `/cs`. Ověřeno v prohlížeči; `composer phpstan`, `composer cs` a `composer arch` proběhly bez chyb.
- `[HOTOVO]` **F1-33** Automatická registrace DI extension modulů přes explicitní `ModuleRegistry`; konvence `App\Modules\<Module>\Infrastructure\DI\<Module>Extension`, registrace přes `Configurator::onCompile` a `Compiler::addExtension`, bez skenování adresářů. Ověřeno PHPStan, coding standard, Deptrac a sestavení DI kontejneru; aplikace `/cs` a `/admin` funguje.
- `[HOTOVO]` **F1-34** Prosadit závazný DB-only standard překladů: za běhu aplikace jsou všechny systémové i obsahové překladové hodnoty výhradně v databázi; SQL migrace a seed skripty smějí obsahovat výchozí systémové hodnoty pro naplnění/aktualizaci DB. Žádné runtime souborové katalogy ani fallback ze souborů. Odstraněn file-loader spike a jeho artefakty; aktualizovány ZAMER, TRANSLATIONS a STRUKTURA. `composer phpstan`, `composer cs` a `composer arch` ověřeny lokálně bez chyb.
- `[ZRUŠENO]` **F1-35** Docker nebo DDEV konfigurace. Konečné rozhodnutí: vývojové prostředí zůstává Laragon na Windows; kontejnerizaci nezavádíme. Přenositelnost zajišťují zdokumentované verze nástrojů a reprodukovatelný postup instalace Laragonu a kopírování projektu na jiný počítač.
- `[HOTOVO]` **F1-36** Odstranit Vite a jeho plugin z npm závislostí; build Sass + esbuild ověřen.
- `[HOTOVO]` **F1-37** Odstranit přímou závislost `nextras/orm` a nepoužívaný `OrmModel.php`; zachovat Nextras DBAL/Migrations. Ověřeny reference, Composer metadata a lock; `composer validate`, `composer check-platform-reqs` a PHPStan level max bez chyb.
- `[HOTOVO]` **F1-38** Přidat Monolog, nakonfigurovat strukturované logování a bezpečné maskování citlivých údajů podle F0-46. Ověřeno sestavení služby přes Nette DI jako `Psr\Log\LoggerInterface`, zápis strukturovaného JSON logu a maskování citlivého kontextu; PHPStan level max a Deptrac bez nálezů. HTTP provoz bude ověřen až po implementaci aplikace.
- `[HOTOVO]` **F1-39** Přidat a zavést `CHANGELOG.md` podle schválené politiky verzování F0-28. Zaveden formát založený na Keep a Changelog, pravidla pro obchodnicky relevantní změny, SemVer verze a Git tagy; první produkční vydání zatím neexistuje.
- `[HOTOVO]` **F1-18** Nainstalovat a nakonfigurovat Deptrac 4.7.2 pro kontrolu hranic modulů; ověřit pravidla pozitivním i negativním testem. Výsledná kontrola: 0 violations, 0 uncovered, 0 errors.
- `[HOTOVO]` **F1-20** Doplnit Composer skripty pro testy, coding standard a architekturu. Zachovány `phpstan` a `tester`, přidány `test`, `cs` a `arch`; vlastní skript `audit` byl odstraněn kvůli kolizi s vestavěným příkazem Composeru. Ověřeny `composer validate --no-check-publish`, `composer arch`, `composer cs` (0 souborů k opravě po formátování) a `composer audit` (0 bezpečnostních upozornění).
- `[HOTOVO]` **F1-22** Rozdělit zdroje front-endu na samostatné vstupy Front/Admin. Přidány `assets/scss/front.scss`, `admin.scss`, sdílený `_shared.scss` a `assets/js/front.js`, `admin.js`, sdílený `shared.js`; dokumentováno v `STRUKTURA.md`. Lokální build úspěšně ověřil všechny čtyři výstupy.
- `[HOTOVO]` **F1-24** Přidat `.nvmrc` s Node.js `26.13.0` a `engines` v `package.json` (`node: >=26.13.0 <27`, `npm: >=12.2.2 <13`); obě verze odpovídají lokálně ověřenému prostředí.
- `[HOTOVO]` **F1-25** Ověřit sestavení assetů a jejich reference v layoutech. `npm run build` úspěšně sestavil CSS i JS; kontrola obou Latte layoutů potvrdila odkazy na `front.css`/`front.js` a `admin.css`/`admin.js`.
- `[HOTOVO]` **F1-26** GitHub Actions workflow pro Composer úspěšně ověřen; všechny kontroly prošly. Po zavedení testovací sady F2-14 workflow spouští také `composer test`; lokální `check.bat` zahrnuje stejný testovací krok.
- `[HOTOVO]` **F1-27** GitHub Actions workflow pro npm úspěšně ověřen; instalace, build i audit prošly.
- `[HOTOVO]` **F1-28** Dependabot přijat GitHubem; všech 5 prvních aktualizačních PR pro Composer, npm a GitHub Actions bylo po úspěšném CI sloučeno přes Squash and merge.

### v2.53 (10. 11. 2026)
- Dokončen F1-32: minimální funkční kostra Front a Admin, mapování presenterů, Latte šablony a routování `/`, `/cs`, `/en` a `/admin` ověřeny v prohlížeči.
- `composer phpstan`, `composer cs` a `composer arch` proběhly bez chyb; dva formátovací nálezy PHP-CS-Fixer byly opraveny.
- Aktualizován souhrnný stav: **100 hotovo**, **0 rozděláno**, **1 k úpravě**, **445 plán**, **1 zrušeno**.

### v2.55 (10. 11. 2026)
- Dokončen F1-33: explicitní `ModuleRegistry` eviduje všech 14 modulů a Bootstrap podle něj registruje dostupné DI extension přes Nette `onCompile`.
- Ověřeny `composer phpstan`, `composer cs`, `composer arch` a sestavení DI kontejneru při načtení `/cs` a `/admin`; všechny kontroly jsou čisté. PHPStan nález redundantní kontroly typu byl odstraněn.
- Souhrn: **101 hotovo**, **0 rozděláno**, **1 k úpravě**, **444 plán**, **1 zrušeno**.

### v2.56 (10. 11. 2026)
- Zahájen F1-34 chybným návrhem souborových JSON katalogů; následně byl po upřesnění závazného požadavku tento směr zrušen a všechny souborové artefakty odstraněny.
- Souhrn: **101 hotovo**, **1 rozděláno**, **1 k úpravě**, **443 plán**, **1 zrušeno**.

### v2.57 (10. 11. 2026)
- F1-34 přeformulován na prosazení DB-only standardu: všechny překladové hodnoty včetně systémových jsou výhradně v databázi. Aktualizovány ZAMER, TRANSLATIONS a STRUKTURA; odstraněny JSON katalogy, `TranslationFileLoader` a jeho DI registrace.
- Další implementace překladového úložiště, import/seed, ochrana systémových hodnot a runtime čtení patří do fáze F4 a proběhnou výhradně nad databází.
- Souhrn: **101 hotovo**, **1 rozděláno**, **1 k úpravě**, **443 plán**, **1 zrušeno**.

### v2.58 (10. 11. 2026)
- Upřesněno DB-only pravidlo: SQL migrace a seed skripty smějí obsahovat výchozí systémové překladové hodnoty pro vložení/aktualizaci databáze. Zákaz se týká runtime souborových katalogů a načítání překladů ze souborů; běžící aplikace čte překlady pouze z DB.
- Souhrn: **101 hotovo**, **1 rozděláno**, **1 k úpravě**, **443 plán**, **1 zrušeno**.

### v2.75 (13. 11. 2026)
- Dokončen F2-08: implementován neměnný doménový `PublicId`, rozhraní `PublicIdGenerator` a infrastrukturní generátor ULID přes `symfony/uid ^7.4`. Zachována kompatibilita s PHP 8.3 a funkčnost na vývojovém PHP 8.5.
- Aktualizován a commitnut `composer.lock`. Funkčně ověřeno generování a validace ULID, rekonstrukce a porovnání identifikátorů, odmítání neplatných zápisů a registrace generátoru v Nette DI.
- Uživatel potvrdil čisté lokální kontroly přes `check.bat`: PHPStan, PHP-CS-Fixer a Deptrac bez chyb.
- F2: **8 hotovo**, **0 rozděláno**, **8 plán**. Celkový souhrn: **110 hotovo**, **0 rozděláno**, **1 k úpravě**, **434 plán**, **2 zrušeno**.

### v2.74 (13. 11. 2026)
- Zahájen F2-08: přidána doménová abstrakce `PublicId`/`PublicIdGenerator` a infrastrukturní generátor ULID přes `symfony/uid` ve větvi `^7.4`.
- `symfony/uid` 7.4 je zvolen kvůli kompatibilitě s minimálním PHP 8.3 a aktuálním vývojovým PHP 8.5; knihovna zůstává oddělena od domény. Čeká se na aktualizaci `composer.lock` a lokální kontroly.
- F2: **7 hotovo**, **1 rozděláno**, **8 plán**. Celkový souhrn: **109 hotovo**, **1 rozděláno**, **434 plán**, **2 zrušeno**.

### v2.73 (13. 11. 2026)
- Dokončen F2-07: rozhraní `Clock`, produkční `SystemClock` a testovací `FrozenClock` s nastavením a posunem času.
- Uživatel potvrdil čisté lokální kontroly PHPStan, PHP-CS-Fixer a Deptrac. Funkčně ověřeno vracení UTC, převod vstupního času do UTC, `setNow()`, `advance()` a skutečná registrace `Clock` v Nette DI jako `SystemClock`.
- F2: **7 hotovo**, **0 rozděláno**, **9 plán**. Celkový souhrn: **109 hotovo**, **0 rozděláno**, **435 plán**, **2 zrušeno**.

### v2.72 (13. 11. 2026)
- Zahájen F2-07: přidáno rozhraní `Clock::now(): DateTimeImmutable` s garancí UTC, produkční `SystemClock` a testovací `FrozenClock` umožňující nastavení a posun času.
- Do Nette DI je registrován pouze `SystemClock`; testovací hodiny se registrují výhradně explicitně v testech. Doplněny rozhodnutí v `ZAMER.md` a skutečný strom v `STRUKTURA.md`.
- Implementace čeká na lokální ověření přes `check.bat`.
- F2: **6 hotovo**, **1 rozděláno**, **9 plán**. Celkový souhrn: **108 hotovo**, **1 rozděláno**, **435 plán**, **2 zrušeno**.

### v2.71 (13. 11. 2026)
- Dokončen F2-06: `Locale`, databázový `LocaleProvider` a dynamické jazykové routování podle aktivních jazyků v databázi. Uživatel potvrdil čisté lokální kontroly PHPStan, PHP-CS-Fixer a Deptrac; v prohlížeči ověřil kořenové přesměrování a dynamické přidání jazyka `/de` bez úpravy PHP kódu.
- F2: **6 hotovo**, **0 rozděláno**, **10 plán**. Celkový souhrn: **108 hotovo**, **0 rozděláno**, **436 plán**, **2 zrušeno**.

### v2.70 (13. 11. 2026)
- Zahájen F2-06: schválen model `Locale` jako neměnný identifikátor v omezené podmnožině BCP 47; aktivita jazyka je oddělena od jeho identity a překladový fallback patří modulu Translation.
- Implementován `Locale`, `LocaleProvider` a databázový `DatabaseLocaleProvider`. Router nyní sestavuje aktivní jazykové prefixy i kořenové přesměrování z databáze; žádný kód včetně `cs` a `en` není v `RouterFactory` pevně zapsán.
- Základní jazyky `cs` a `en` zůstávají v databázi; výchozí jazyk je určen databázovým příznakem a při instalaci je `cs`. Implementace čeká na lokální ověření přes `check.bat`.
- F2: **5 hotovo**, **1 rozděláno**, **10 plán**. Celkový souhrn: **107 hotovo**, **1 rozděláno**, **436 plán**, **2 zrušeno**.

### v2.69 (13. 11. 2026)
- Dokončen F2-05: implementován neměnný hodnotový objekt `Percentage` s celočíselnou reprezentací v bazických bodech, striktním vstupem bez zaokrouhlování a bezpečným formátováním včetně `PHP_INT_MIN`.
- Uživatel potvrdil úspěšné lokální spuštění všech aktivních kontrol přes `check.bat`: PHPStan, PHP-CS-Fixer a Deptrac bez chyb. F2-05 uzavřen jako HOTOVO.
- F2: **5 hotovo**, **0 rozděláno**, **11 plán**. Celkový souhrn: **107 hotovo**, **0 rozděláno**, **437 plán**.

### v2.68 (13. 11. 2026)
- Zahájen F2-05: schválen a zdokumentován hodnotový objekt `Percentage` s podepsanou celočíselnou reprezentací v bazických bodech, přesností 0,01 %, striktním vstupem bez zaokrouhlování a bez obchodního omezení rozsahu 0–100 %.
- Doplněna struktura `Shared/Domain/Percentage`. Implementace a lokální ověření přes `check.bat` čekají na dokončení.
- F2: **4 hotovo**, **1 rozděláno**, **11 plán**. Celkový souhrn: **106 hotovo**, **1 rozděláno**, **437 plán**.

### v2.67 (13. 11. 2026)
- Dokončen F2-04: implementován neměnný hodnotový objekt `Quantity` s pevnou přesností tří desetinných míst, celočíselnými tisícinami, striktním desetinným vstupem bez zaokrouhlování a aritmetikou s kontrolou přetečení; bez použití `float`.
- Lokální `check.bat` ověřil PHPStan, PHP-CS-Fixer a Deptrac bez chyb. F2-04 je uzavřen jako HOTOVO; jednotkové testy zůstávají plánovány ve F2-14.
- F2: **4 hotovo**, **0 rozděláno**, **12 plán**. Celkový souhrn: **106 hotovo**, **0 rozděláno**, **438 plán**.

### v2.65 (13. 11. 2026)
- Dokončen F2-03: rozhraní `CurrencyProvider`, výjimka pro chybějící výchozí měnu a databázový adaptér přes Nette Database Explorer. Aktivní měny se řadí podle `sort_order` a kódu; `ActiveRow` zůstává uvnitř infrastrukturní vrstvy.
- Lokální `check.bat` ověřil PHPStan, PHP-CS-Fixer a Deptrac bez chyb. F2-03 je uzavřen jako HOTOVO.
- F2: **3 hotovo**, **0 rozděláno**, **13 plán**. Celkový souhrn: **105 hotovo**, **0 rozděláno**, **439 plán**.

### v2.64 (13. 11. 2026)
- Zahájen F2-03: přidáno rozhraní `CurrencyProvider`, výjimka pro chybějící výchozí měnu a databázová implementace přes Nette Database Explorer. Aktivní měny se řadí podle `sort_order` a kódu; `ActiveRow` zůstává uvnitř infrastrukturní vrstvy.
- Databázový poskytovatel je explicitně registrován v Nette DI. Doplněny české PHPDoc a vysvětlující komentáře u peněžních hodnotových objektů a nových komponent.
- F2: **2 hotovo**, **1 rozděláno**, **13 plán**. Celkový souhrn: **104 hotovo**, **1 rozděláno**, **439 plán**. Lokální kontroly F2-03 čekají na ověření.

### v2.62 (13. 11. 2026)
- Zahájen F2-02: vytvořeny neměnné hodnotové objekty `Money` a `Currency` a výjimka `CurrencyMismatchException`.
- Zapsáno rozhodnutí: částky se počítají výhradně v celočíselných minor units; sčítání, odčítání a porovnávání vyžadují stejnou měnu; násobení je zatím celočíselné a přetečení vyvolá výjimku.
- `CurrencyProvider` a načítání výchozích/aktivních měn zůstávají ve F2-03. Lokální PHPStan a coding-standard kontrola F2-02 čeká na ověření.
- F2: **1 hotovo**, **1 rozděláno**, **14 plán**. Celkový souhrn: **103 hotovo**, **1 rozděláno**, **440 plán**.

### v2.61 (10. 11. 2026)
- Ověřeno, že `app/Shared/Domain` a `app/Shared/Infrastructure` jsou již vytvořené a verzované v repozitáři; F2-01 uzavřen jako HOTOVO bez vytváření duplicitní struktury.
- Aktualizován stav F2: **1 hotovo**, **15 plán**. Celkový souhrn: **103 hotovo**, **441 plán**, ostatní stavy beze změny.

### v2.60 (10. 11. 2026)
- Konečné rozhodnutí: Laragon zůstává jediným vývojovým prostředím; Docker ani DDEV zavádět nebudeme.
- F1-35 byl označen jako ZRUŠENO. Přenositelnost zajistí přesně zdokumentované verze nástrojů a reprodukovatelný postup přípravy Laragonu na dalším počítači.
- F1 je uzavřena: 38 kroků HOTOVO, 1 krok ZRUŠENO.
- Souhrn: **102 hotovo**, **0 rozděláno**, **1 k úpravě**, **442 plán**, **2 zrušeno**.

### v2.59 (10. 11. 2026)
- F1-34 dokončen po lokálním ověření `composer phpstan`, `composer cs` a `composer arch` bez chyb.
- F1 má **38 hotových kroků a 1 zrušený krok z 39**; F1-35 (Docker/DDEV) byl zrušen na základě konečného rozhodnutí zachovat Laragon.
- Souhrn: **102 hotovo**, **0 rozděláno**, **1 k úpravě**, **443 plán**, **1 zrušeno**.

### v2.54 (10. 11. 2026)
- Zahájen F1-33: explicitní `ModuleRegistry` eviduje všech 14 modulů a Bootstrap podle něj registruje dostupné DI extension přes Nette `onCompile`.
- Chybějící extension se přeskočí; nalezená třída musí být instancovatelným potomkem `CompilerExtension`. Bez prohledávání adresářů.
- Ověření PHPStan, coding standardu, Deptrac a sestavení DI kontejneru čeká na lokální kontrolu.
- Souhrn: **100 hotovo**, **1 rozděláno**, **1 k úpravě**, **444 plán**, **1 zrušeno**.

## 4. Plán po fázích

### F0: Rozhodnutí a dokumentace

_F0 je uzavřena: všech 54 rozhodovacích a dokumentačních položek je HOTOVO. Navazující implementační úkoly jsou rozdělené do příslušných technických fází._

- `[HOTOVO]` **F0-01** Zapsat vizi, hodnoty a pořadí priorit (ZAMER kap. 1)
- `[HOTOVO]` **F0-02** Potvrdit veřejný repozitář bez licence k užití; všechna práva vyhrazena; právní podmínky zůstávají otevřené (kap. 2)
- `[HOTOVO]` **F0-03** Rozhodnout architekturu: modulární monolit, jedna instance a jedna databáze na obchod (kap. 3)
- `[HOTOVO]` **F0-04** Zvolit technologie a pravidla pro přijímání závislostí (kap. 4)
- `[HOTOVO]` **F0-05** Zapsat bezpečnostní zásady (ZAMER, kap. 8)
- `[HOTOVO]` **F0-06** Rozhodnout zásady databáze: Explorer, MySQL, migrace, atributy, ID, překlady a měny (ZAMER, kap. 5)
- `[HOTOVO]` **F0-07** Sestavit 15 demo produktů a rozdělit je do čtyř vln (ZAMER, kap. 10)
- `[HOTOVO]` **F0-08** Rozhodnout demo data ve dvou jazycích (cs, en) a dvou měnách (CZK, EUR) (ZAMER, kap. 6)
- `[HOTOVO]` **F0-09** Schválit doménově rozdělené překlady; systémové výchozí texty jsou chráněné a administrátor spravuje vlastní překlady
- `[HOTOVO]` **F0-10** Ověřit přístup AI k veřejnému repozitáři na GitHubu
- `[HOTOVO]` **F0-11** Původní sjednocení názvu projektu v rané dokumentaci; finální oficiální název následně sjednocen rozhodnutím F0-43
- `[HOTOVO]` **F0-12** Sjednotit kanonickou dokumentaci a průběžné pravidlo její aktualizace
- `[HOTOVO]` **F0-13** Roadmap: verze 0.3 aktualizována po dokončení F3 migrací a uzavření DB rozhodnutí
- `[HOTOVO]` **F0-14** Kanonický dokument STRUKTURA odpovídá skutečnému stromu
- `[HOTOVO]` **F0-15** Schválit skutečnou strukturu `app/` podle stromu projektu
- `[HOTOVO]` **F0-16** Rozhodnout zachování režimu „všechna práva vyhrazena“ a požadavek na přípravu studentské licence/podmínek služby s právní kontrolou před distribucí či komerčním spuštěním; samotné právní dokumenty zůstávají předprodukčním úkolem
- `[HOTOVO]` **F0-17** Rozhodnout požadavek na DPA a GDPR dokumentaci pro hostované obchody; finální dokumenty a retenční pravidla před spuštěním ověří právník a specialista na ochranu osobních údajů- `[HOTOVO]` **F0-18** Vyhledávání: MySQL FULLTEXT jako výchozí, Elasticsearch/OpenSearch volitelně- `[HOTOVO]` **F0-19** Vývojové prostředí: Laragon na Windows jako hlavní prostředí; zachovat možnost budoucího spuštění v Dockeru nebo DDEV- `[HOTOVO]` **F0-20** Ceny se ukládají bez DPH; daň se vypočítává podle daňových pravidel a nastavení `tax_included` řídí způsob zobrazování cen- `[HOTOVO]` **F0-21** Jazyk v URL: všechny jazykové varianty mají explicitní prefix, včetně výchozího jazyka (`/cs`, `/en`)
- `[HOTOVO]` **F0-22** Režim B2B: první verze je B2C; datový a doménový model počítá s firemními zákazníky a IČO/DIČ, ověřování ARES/VIES a pokročilé B2B funkce přijdou později
- `[HOTOVO]` **F0-23** Platební integrace: vlastní rozhraní `PaymentProvider`; konkrétního poskytovatele vybrat až před produkčním nasazením
- `[HOTOVO]` **F0-24** Doručovací integrace: vlastní rozhraní `ShippingProvider`, samostatné adaptéry a možnost používat více dopravců současně
- `[HOTOVO]` **F0-25** Zvolit Sass + esbuild bez Vite
- `[HOTOVO]` **F0-26** Datagrid pro administraci: zvolit Ublaboo Datagrid; zatím bez implementace a konfigurace, s vlastní aplikační vrstvou pro možnost budoucí náhrady
- `[HOTOVO]` **F0-27** Formát ukládání textů: ukládat čistý Markdown; při vykreslení převést na HTML a výsledné HTML vyčistit přes HTMLPurifier nebo schválený ekvivalent
- `[HOTOVO]` **F0-28** Politika verzování a changelog pro hostované obchody: SemVer, Git tagy produkčních vydání, `CHANGELOG.md`, přehled změn pro obchodníky, společné verzování platformy a dopředné databázové migrace
- `[HOTOVO]` **F0-29** Způsob generování faktur a PDF: zvoleno mPDF; PDF se generují ze spravovaných šablon, vycházejí z neměnného snímku objednávky a vystavené doklady se uchovávají beze změn
- `[HOTOVO]` **F0-30** Miniatury: WebP jako výchozí formát, AVIF jako doplňková optimalizace; zachovat originály, centrálně konfigurovat velikosti a kvalitu, podporovat ořez, poměr stran a responzivní varianty
- `[HOTOVO]` **F0-31** Fronty a plánované úlohy: databázová fronta zpracovávaná workerem, jehož spouštění zajišťuje cron; možnost pozdějšího nasazení samostatných či více workerů
- `[HOTOVO]` **F0-32** Šablony e-mailů: Latte šablony uložené v souborech repozitáře, verzované společně s aplikací; bez přímých úprav zdrojových šablon v administraci
- `[HOTOVO]` **F0-33** Zvolit kódování a kolaci DB: `utf8mb4` a `utf8mb4_0900_ai_ci`
- `[HOTOVO]` **F0-34** Rozhodnout způsob reprezentace peněz: celočíselné minor units (haléře/centy)
- `[HOTOVO]` **F0-35** Rozhodnout způsob reprezentace množství: pevná desetinná místa v DB, žádný `float`
- `[HOTOVO]` **F0-36** Rozhodnout formát identifikátorů: interní auto-increment ID a veřejné ULID
- `[HOTOVO]` **F0-37** Revidovat a schválit závazný seznam 15 demo produktů ve čtyřech vlnách (ZAMER, kap. 10).
- `[HOTOVO]` **F0-38** Rozhodnout architekturu exportních feedů: společné interní rozhraní a samostatné adaptéry pro Heureku, Zboží.cz a Google Shopping (ZAMER, kap. 12).
- `[HOTOVO]` **F0-39** Rozhodnout architekturu importu produktů: společné interní rozhraní, adaptéry CSV/XML, validace, náhled před potvrzením a protokol výsledků včetně chyb (ZAMER, kap. 13).
- `[HOTOVO]` **F0-40** Stanovit výchozí SLA hostované služby: dostupnost 99,5 % měsíčně, monitoring, oznámená údržba a reakční doby; bez finančních kompenzací v této fázi (ZAMER, kap. 14).
- `[HOTOVO]` **F0-41** Stanovit zásady zálohování a obnovy: denní plné zálohy, průběžné binlogy, oddělené šifrované uložení a pravidelné testy obnovy; RPO/RTO určit pro konkrétní prostředí (ZAMER, kap. 15).
- `[HOTOVO]` **F0-42** Stanovit pravidla Omnibus pro historii cen: automatické určení nejnižší ceny za předchozích 30 dnů, uchování doložitelné historie a zohlednění zákonných výjimek (ZAMER, kap. 17).
- `[HOTOVO]` **F0-43** Oficiální název projektu: **ArgoMi-BestShop**; databáze zůstává `argomi_bestshop`, technický repozitář a projektová cesta `argomi-bestshop` se nemění.
- `[HOTOVO]` **F0-44** Promítnout schválenou strukturu `app/` a rozhodnutí o překladech do ZAMĚRU
- `[HOTOVO]` **F0-45** Nebudou podporovány instalovatelné pluginy třetích stran; funkce patří do vlastního jádra a interních modulů, externí služby se napojují přes interní adaptéry. Podrobnosti v ZAMER.md.
- `[HOTOVO]` **F0-46** Standard logování: Tracy pro vývojovou diagnostiku, Monolog pro aplikační logy, strukturované úrovně DEBUG/INFO/WARNING/ERROR/CRITICAL, bez citlivých údajů; Sentry případně později. Podrobnosti v ZAMER.md.
- `[HOTOVO]` **F0-47** Strategie větví: během současného vývoje se pracuje přímo ve větvi `main` s průběžnou lokální zálohou. Po dokončení a prvním vydání se přejde na stabilní `main`, samostatné vývojové větve, slučování přes Pull Request a verzovací Git tagy podle SemVer. Podrobnosti v ZAMER.md.
- `[HOTOVO]` **F0-48** Závazný cíl přístupnosti zákaznického rozhraní i administrace: WCAG 2.1 AA. Podrobnosti v ZAMER.md.
- `[HOTOVO]` **F0-49** Pravidla mazání a retence: zachování zákonně uchovávaných objednávek a dokladů, GDPR anonymizace/odstranění zákaznických údajů, časově omezené logy s automatickým mazáním a ochrana auditních záznamů. Konkrétní lhůty dle práva a provozu. Podrobnosti v ZAMER.md.
- `[HOTOVO]` **F0-50** Kontrola licencí přímých i nepřímých PHP/JavaScript závislostí, přednostně MIT/BSD/Apache 2.0 a dalších licencí slučitelných s komerčním použitím; evidence povinností a kontrola před každým vydáním. Podrobnosti v ZAMER.md.
- `[HOTOVO]` **F0-51** Sjednotit právní metadata Composer/npm s režimem všechna práva vyhrazena
- `[HOTOVO]` **F0-52** Aktualizovat README a AGENTS.md podle skutečného projektu, bez instrukcí skeletonu
- `[HOTOVO]` **F0-53** Demo data budou označená a oddělená; demo objednávky nespustí reálné platby, expedici ani externí operace. Testovací integrace poběží jen v testovacím režimu a produkce bude chráněna proti demo konfiguraci. Podrobnosti v ZAMER.md.
- `[HOTOVO]` **F0-54** Rozhodnuto: Nette Database Explorer bude jedinou databázovou vrstvou běžného aplikačního kódu. Nextras ORM ani `OrmModel.php` do cílové architektury nepatří a po ověření závislostí budou odstraněny. Nextras Migrations/DBAL mohou zůstat jako samostatné nástroje pro migrace a testování. Podrobnosti v ZAMER.md.


### F1: Prostředí a repozitář

_Technické zázemí, nástroje kvality kódu a základní kostra projektu._ Hotovo 38 z 39 kroků; jeden krok zůstává naplánován.

- `[HOTOVO]` **F1-01** Dokončit úklid výchozí Nette kostry a sjednotit metadata projektu
- `[HOTOVO]` **F1-02** Ověřit verze PHP, Composeru, Node.js, MySQL a Gitu (kontrola z Lekce 1)
- `[HOTOVO]` **F1-03** Povolit a ověřit potřebná PHP rozšíření (`pdo_mysql`, `mbstring`, `intl`, `openssl`, `curl`, `fileinfo`, `zip`, `gd`)
- `[HOTOVO]` **F1-04** Nastavit document root na `www/` ve virtuálním hostu
- `[HOTOVO]` **F1-05** Založit veřejný GitHub repozitář bez licence k užití; všechna práva vyhrazena
- `[HOTOVO]` **F1-06** Doplnit a ověřit `.gitignore` (vendor, node_modules, temp, log, local.neon, www/assets)
- `[HOTOVO]` **F1-07** Přidat `.editorconfig`
- `[HOTOVO]` **F1-08** Ověřit vývojovou konfiguraci PHP v CLI i Apache (PHP 8.5.12, `memory_limit=512M`, `E_ALL`, zobrazování a logování chyb; konfigurace `php.ini` vyhovuje, bez změn)
- `[HOTOVO]` **F1-09** `composer.json`: nastavit minimální PHP 8.3, `config.platform.php=8.3.0`, `sort-packages`; zachovat existující skripty `phpstan` a `tester`; ověřit Composer validaci a platform requirements bez změny verzí závislostí
- `[HOTOVO]` **F1-10** Ověřit databázi `argomi_bestshop` (`utf8mb4`, `utf8mb4_0900_ai_ci`) a vytvořit oddělené účty aplikace a migrací s minimálními oprávněními; přihlášení obou účtů ověřeno
- `[HOTOVO]` **F1-11** Vytvořit `config/local.neon` a ověřit jeho načítání v `Bootstrap.php`
- `[HOTOVO]` **F1-12** Ověřit přímou závislost `nette/database` v `composer.json` a `composer.lock` (verze 3.2.10); instalace i uzamčená verze jsou shodné.
- `[HOTOVO]` **F1-13** Nainstalovat PHPStan 2.3.5, `extension-installer` 1.4.3, `phpstan-nette` 2.0.15, `phpstan-strict-rules` 2.1.1 a `phpstan-deprecation-rules` 2.0.5; automatická registrace rozšíření ověřena Composerem
- `[HOTOVO]` **F1-14** Vytvořit `phpstan.neon` s `level: max`
- `[HOTOVO]` **F1-15** Opravit chyby kostry na úrovni max (bez baseline)
- `[HOTOVO]` **F1-16** Nastavit coding standard PER-CS 3.0: PHP-CS-Fixer 3.95.29 jako vývojová závislost, konfigurace `.php-cs-fixer.dist.php` používá pevnou sadu `@PER-CS3.0`; všech 6 existujících PHP souborů naformátováno a následná kontrola bez nálezů. PHPStan level max zůstává čistý.
- `[HOTOVO]` **F1-17** Nainstalovat testovací nástroj (po rozhodnutí F0)
- `[HOTOVO]` **F1-18** Nainstalovat a nakonfigurovat Deptrac 4.7.2; pozitivní i negativní test potvrdil správné hlídání hranic modulů, finální analýza bez violations, uncovered a errors.
- `[HOTOVO]` **F1-19** Nainstalovat konzolový nástroj (po rozhodnutí F0)
- `[HOTOVO]` **F1-20** Skripty v `composer.json`: `phpstan`, `tester`, `test`, `cs`, `arch`. Bez vlastního `audit` skriptu kvůli kolizi s vestavěným příkazem `composer audit`; všechny relevantní příkazy ověřeny lokálně.
- `[HOTOVO]` **F1-21** `npm init`, instalace `sass`, `esbuild`, `bootstrap`, `@popperjs/core`, `naja`
- `[HOTOVO]` **F1-22** Rozdělit zdroje front-endu na samostatné vstupy `Front` a `Admin` v `assets/scss` a `assets/js`; společný základ Sassu a inicializace JS jsou oddělené do sdílených souborů. Lokální build úspěšně ověřil všechny čtyři výstupy.
- `[HOTOVO]` **F1-23** Skripty `build:css`, `build:js`, `build`, `watch:css` a `watch:js` v `package.json` sestavují samostatné výstupy `front.css`, `admin.css`, `front.js` a `admin.js`; `npm run build` proběhl úspěšně a všechny čtyři výstupy mají nenulovou velikost.
- `[HOTOVO]` **F1-24** `.nvmrc` obsahuje Node.js `26.13.0`; `package.json` deklaruje `engines.node` `>=26.13.0 <27` a `engines.npm` `>=12.2.2 <13`.
- `[HOTOVO]` **F1-25** Ověřit sestavení a reference assetů v layoutech. `npm run build` proběhl úspěšně; `app/UI/Front/@layout.latte` odkazuje na `front.css` a `front.js`, `app/UI/Admin/@layout.latte` na `admin.css` a `admin.js`.- `[HOTOVO]` **F1-26** GitHub Actions: `composer validate`, `composer audit`, PHPStan, coding standard a Deptrac. Workflow `.github/workflows/composer.yml` úspěšně proběhl na GitHubu (push, běh č. 1); všechny kroky včetně instalace závislostí skončily úspěšně. Automatické testy jsou nyní spouštěny samostatným krokem GitHub Actions po dokončení F2-14.
- `[HOTOVO]` **F1-27** GitHub Actions: `npm ci`, build CSS/JavaScript a `npm audit`. Workflow `.github/workflows/npm.yml` úspěšně proběhl na GitHubu (push, běh č. 1); všechny kroky včetně ověření Node.js/npm verzí skončily úspěšně.
- `[HOTOVO]` **F1-28** Pravidelná kontrola aktualizací závislostí. Soubor `.github/dependabot.yml` nastavuje týdenní kontroly Composer, npm a GitHub Actions každé pondělí v 06:00 (Europe/Berlin); minor/patch aktualizace seskupuje podle ekosystému, major aktualizace ponechává samostatně. Všech 5 prvních PR bylo po úspěšných CI kontrolách sloučeno přes Squash and merge; změny byly staženy a lokálně ověřeny.
- `[HOTOVO]` **F1-29** README projektu: jak rozjet projekt na pár příkazů
- `[HOTOVO]` **F1-30** Ověřit čisté naklonování a rozjetí podle kontrolního seznamu z Lekce 1. V samostatné kontrolní složce proběhly `composer install`, `npm ci`, `composer validate --no-check-publish`, `composer audit`, `composer phpstan`, `composer cs`, `composer arch`, `npm run build` a `npm audit`. Po doplnění `.gitattributes` byla pracovní kopie čistá (`git status --short` bez výstupu).
- `[HOTOVO]` **F1-31** Vytvořit adresářovou strukturu podle STRUKTURA
- `[HOTOVO]` **F1-32** Vytvořit minimální funkční kostru Front a Admin: ověřit mapování presenterů v Nette, vytvořit `HomePresenter` a jeho `default.latte` s textem „Ahoj, tady Front“, vytvořit `DashboardPresenter` a jeho `default.latte` s textem „Ahoj, tady administrace“, nastavit routování `/cs` a `/en` pro Front, `/admin` pro Admin a přesměrování `/` na `/cs`; všechny vstupní adresy ověřeny přes HTTP. Statické kontroly `composer phpstan`, `composer cs` a `composer arch` jsou čisté; bez aplikační logiky.
- `[HOTOVO]` **F1-33** Automatická registrace DI extension modulů přes explicitní `ModuleRegistry`; konvence `App\Modules\<Module>\Infrastructure\DI\<Module>Extension`, registrace přes `Configurator::onCompile` a `Compiler::addExtension`, bez skenování adresářů. Ověřeno PHPStan, coding standard, Deptrac a sestavení DI kontejneru; aplikace `/cs` a `/admin` funguje.
- `[HOTOVO]` **F1-34** Prosadit DB-only standard překladů; SQL migrace/seed smějí obsahovat výchozí hodnoty, runtime načítá výhradně z databáze. Dokumentace sjednocena a lokální statické kontroly čisté.
- `[ZRUŠENO]` **F1-35** Docker nebo DDEV konfigurace. Konečné rozhodnutí: vývojové prostředí zůstává Laragon na Windows; kontejnerizaci nezavádíme. Přenositelnost zajišťují zdokumentované verze nástrojů a reprodukovatelný postup instalace Laragonu a kopírování projektu na jiný počítač.
- `[HOTOVO]` **F1-36** Odstranit nepoužívané balíčky Vite a Vite pluginu z `package.json`/`package-lock.json`; Sass + esbuild build ověřen jako úspěšný. Vite balíčky nejsou v závislostech.
- `[HOTOVO]` **F1-37** Odstranit nepoužívaný `app/Shared/Infrastructure/Persistence/OrmModel.php` a přímou závislost `nextras/orm`; ověřit reference, aktualizovat Composer lock a zachovat Nextras DBAL/Migrations. `composer validate`, `composer check-platform-reqs` a PHPStan level max bez chyb; automatické testy zatím nejsou v projektu.
- `[HOTOVO]` **F1-38** Přidat Monolog, nakonfigurovat strukturované logování a bezpečné maskování citlivých údajů podle F0-46. Ověřeno sestavení služby přes Nette DI jako `Psr\Log\LoggerInterface`, zápis strukturovaného JSON logu a maskování citlivého kontextu; PHPStan level max a Deptrac bez nálezů. HTTP provoz bude ověřen až po implementaci aplikace.
- `[HOTOVO]` **F1-39** Přidat a zavést `CHANGELOG.md` podle schválené politiky verzování F0-28

### F2: Sdílené jádro (Shared)

_Malá sada hodnotových objektů a aplikačních kontraktů, na kterých stojí všechny moduly. Bez znalosti jednotlivých modulů._ Hotovo 16 z 20 kroků; čtyři kroky jsou naplánovány.

- `[HOTOVO]` **F2-01** Ověřeno vytvoření `app/Shared/Domain` a `app/Shared/Infrastructure`; existující struktura je verzovaná v repozitáři.
- `[HOTOVO]` **F2-02** `Money`: částka v nejmenších jednotkách plus měna, sčítání, odčítání, celočíselné násobení, porovnání a výjimka při různých měnách. Ověřeno lokálně přes `check.bat`: PHPStan, PHP-CS-Fixer a Deptrac bez chyb; jednotkové testy jsou plánovány ve F2-14.
- `[HOTOVO]` **F2-03** `Currency` a `CurrencyProvider`: `minorUnits` je omezeno na rozsah 0–4; syntaktická validace zůstává v hodnotovém objektu, existenci kódu a správnou přesnost vynucuje katalog ISO 4217 přes databázový složený cizí klíč. `CurrencyProvider` poskytuje výchozí a aktivní obchodní měny. Jednotkové i MySQL integrační testy a všechny aktivní kontroly `check.bat` prošly.
- `[HOTOVO]` **F2-04** `Quantity`: neměnný hodnotový objekt s pevnou přesností tří desetinných míst, interně celočíselné tisíciny, vstup přes desetinný řetězec bez zaokrouhlování, aritmetika s kontrolou přetečení a bez `float`. Lokálně ověřeno přes `check.bat`: PHPStan, PHP-CS-Fixer a Deptrac bez chyb; jednotkové testy jsou plánovány ve F2-14.
- `[HOTOVO]` **F2-05** `Percentage`: neměnný hodnotový objekt s podepsaným integerem v bazických bodech (1 bp = 0,01 %), striktním desetinným vstupem s nejvýše dvěma místy, formátováním, porovnáním a kontrolou rovnosti. Povoleny záporné i nad 100% sazby; bez `float`, automatického zaokrouhlování a výpočtů nad `Money`. Lokálně ověřeno přes `check.bat`: PHPStan, PHP-CS-Fixer a Deptrac bez chyb.
- `[HOTOVO]` **F2-06** `Locale`: neměnný jazykový identifikátor, `LocaleProvider` (výchozí a aktivní jazyky), databázový poskytovatel a dynamické jazykové routování. Lokálně ověřeno přes `check.bat`: PHPStan, PHP-CS-Fixer a Deptrac bez chyb; v prohlížeči ověřeno přesměrování `/`, aktivní jazykové prefixy a dynamické přidání `/de` bez změny PHP kódu.
- `[HOTOVO]` **F2-07** `Clock`: rozhraní pro aktuální čas v UTC, produkční `SystemClock` a testovací `FrozenClock` s metodami `setNow()` a `advance()`. Lokálně ověřeno přes `check.bat` (PHPStan, PHP-CS-Fixer a Deptrac bez chyb), funkčně ověřen převod do UTC, nastavení/posun testovacího času a registrace `Clock` v Nette DI, která vrací `SystemClock`.
- `[HOTOVO]` **F2-08** `PublicId`: neměnný hodnotový objekt validující kanonický 26znakový ULID, rozhraní `PublicIdGenerator` a produkční generátor přes `symfony/uid` 7.4. Závislost je oddělena v infrastruktuře; Composer lock je aktualizován a verzován. Funkčně ověřeno generování, validace, rovnost, odmítání neplatných zápisů a registrace přes Nette DI. PHPStan, PHP-CS-Fixer a Deptrac prošly bez chyb.
- `[HOTOVO]` **F2-09** Základ výjimek: implementovány společné typy `DomainException`, `NotFoundException` a `InvalidInputException`; specializované výjimky byly převedeny pouze při zachování jejich významu. `check.bat` potvrdil úspěšné PHPStan, PHP-CS-Fixer a Deptrac kontroly. Funkční test potvrdil dědičnost přes vlastní i nativní PHP výjimky a zachování samostatné větve `DefaultCurrencyNotFoundException` jako `RuntimeException`.
- `[HOTOVO]` **F2-10** Rozhraní `DomainEvent`, kontrakt `DomainEventListener` a synchronní `EventDispatcher` jsou implementovány. Ověřeno filtrování posluchačů, zachování pořadí, opakované použití generátoru, propagace výjimek, prázdný dispatcher a registrace v Nette DI. Registrace posluchačů přes DI tagy navazuje ve F2-11.
- `[HOTOVO]` **F2-11** Registrace posluchačů událostí přes DI tagy. Dispatcher přijímá služby označené `domainEventListener` pomocí `tagged()` při kompilaci Nette DI. Funkčně ověřeno doručení události skutečně tagovanému posluchači, vyloučení netagovaných služeb a sdílení jediné instance přes `EventDispatcher` i `SynchronousEventDispatcher`; uživatel potvrdil čisté `check.bat` a odstranění dočasné testovací registrace.
- `[HOTOVO]` **F2-12** Rozhraní `Transaction` (spuštění v transakci). Aplikační kontrakt `run()` a infrastrukturní adaptér `NetteTransaction` jsou implementovány a registrovány v DI. Funkční test na SQLite `:memory:` úspěšně ověřil návratovou hodnotu callbacku, commit, rollback, propagaci původních instancí `Exception` a `Error` a chování vnořených volání bez savepointů (včetně rollbacku při selhání vnější transakce). Samostatný DI test potvrdil registraci rozhraní i adaptéru a sdílení jediné instance. Uživatel potvrdil čistý výsledek `check.bat` včetně PHPStan, PHP-CS-Fixer a Deptrac.
- `[HOTOVO]` **F2-13** Typovaná neměnná kolekce DTO `Shared\Application\Collection\DtoCollection<T>`. Generická PHPStan šablona zachovává typ položek; konstruktor ověřuje existenci očekávané třídy/rozhraní a runtime typ každé položky, přijímá `iterable` a materializuje jej do vlastního seznamu. Implementuje `IteratorAggregate` a `Countable`; poskytuje `count()`, `isEmpty()`, `first()`, `get()`, `toArray()` a `getIterator()`. Strukturální neměnnost, hranice použití a pravidla rozšiřování jsou popsány v `ZAMER.md` a `STRUKTURA.md`. Všech 21 funkčních kontrol prošlo a uživatel potvrdil čistý `check.bat` (PHPStan, PHP-CS-Fixer, Deptrac).
- `[HOTOVO]` **F2-14** Jednotkové testy: Money/Currency, Quantity, Locale, Clock a PublicId/ULID. Přidáno pět samostatných testů Nette Tester v `tests/Core/Shared/` a opraveny také dva starší testy logování, které odhalilo zapojení Testeru do kontrolního skriptu. Testy pokrývají běžné operace, neplatné vstupy, měnový nesoulad, přesnost tří desetinných míst, UTC, práci s časem, validaci ULID a ochranu proti celočíselnému přetečení. Uživatel potvrdil úspěšné dokončení všech aktivních kontrol přes `check.bat`, včetně Nette Testeru, PHPStan, PHP-CS-Fixer a Deptrac.
- `[HOTOVO]` **F2-15** Architektonická izolace `Shared`: Deptrac klasifikuje `App\\Shared\\` jako samostatnou vrstvu a povoluje jí pouze závislosti na externích knihovnách. Závislosti na `Core`, `Presentation`, `UI` i všech aplikačních modulech jsou zakázány. Kontrola je součástí `composer arch` a GitHub Actions; lokální `check.bat` potvrdil průchod všech aktivních kontrol.
- `[HOTOVO]` **F2-16** Dokumentace pravidel `Shared`: vymezena kritéria průřezovosti, příklady povoleného a zakázaného obsahu, pravidlo výchozího vlastnictví modulu a zákaz závislostí na interních vrstvách aplikace. Podrobnosti jsou v `STRUKTURA.md` a shrnutí v `ZAMER.md`.
- `[HOTOVO]` **F2-17** Katalog ISO 4217: verzovaná databázová evidence vydání SIX 2026-09-17 obsahuje 155 běžných měn s přesností 0–4; fondové, kovové a speciální kódy jsou vynechány. Složený cizí klíč vynucuje shodu kódu a přesnosti. Migrace, integrační test a všechny aktivní kontroly `check.bat` prošly.
- `[HOTOVO]` **F2-18** Pravidla doménových událostí: vymezeny kritické synchronní interní reakce, transakční odpovědnost aplikačního use-case, propagace výjimek a zákaz externích vedlejších účinků. Integrační zprávy vznikají explicitně v Transactional Outbox ve stejné transakci; worker je zpracuje až po commitu. Interní `DomainEvent` se automaticky neserializuje.
- `[HOTOVO]` **F2-19** Aplikační kontrakt Transactional Outbox: `OutboxWriter` vymezuje aplikační zápis integrační zprávy; `DatabaseOutboxWriter` vyžaduje aktivní PDO transakci, používá sdílený Explorer a vlastní transakci nezahajuje. Integrační test ověřuje zápis mimo transakci, úspěšný commit i rollback Outbox záznamu při chybě zdrojové operace. Splněno implementací F3-34, bez duplicitní implementace.
- `[HOTOVO]` **F2-20** Kontrakt zpracování Outboxu: worker zajišťuje at-least-once doručení; handlery musí být idempotentní podle stabilního `messageId`. Ověřeny retry s exponenciálním backoffem, limit pokusů a přechod do `dead`, evidence chyb, chybějící i duplicitní handlery, obnova expirovaného lease a ochrana proti opožděnému workeru. Dokumentovány limity lease, idempotency key pro externí API a pravidla bezpečného opakování; všechny aktivní kontroly prošly.

### F3: Databáze a migrace

_Schéma vlny 1 spuštěné, ověřené a napojené na Nette Database Explorer._ Hotovo 33 z 35 očíslovaných kroků; 1 krok je plánovaný a 1 byl zrušen.

- `[HOTOVO]` **F3-01** Počáteční schéma, základní data a demo data v časově značených Nextras migracích načtené v MySQL bez chyb
- `[HOTOVO]` **F3-02** Nainstalovat Nextras Migrations a nastavit adresáře `structures`, `basic-data`, `dummy-data` (integrováno v Nette DI)
- `[HOTOVO]` **F3-03** Spustit `2026-11-04-200000-init.sql` v MySQL 8: proběhlo bez chyb (ověřil autor)
- `[ZRUŠENO]` **F3-04** Opravit chyby `001` (žádné nebyly)
- `[HOTOVO]` **F3-05** Rozhodnout, zda `001` rozdělit na migrace po modulech (rozhodnuto ponechat monolit pro vlnu 1, dále inkrementálně)
- `[HOTOVO]` **F3-06** Spustit základní a demo seed migrace: proběhlo bez chyb (ověřil autor)
- `[HOTOVO]` **F3-07** Ověřeny konvence Nette Database Exploreru `ref()` a `related()` na izolované MySQL testovací databázi. Integrační test pokrývá 1:N a N:1 překlady produktu, samovazbu kategorií, nejednoznačné a explicitně určené dvě FK `product_relation` a M:N vazbu přes `product_category`. Test je read-only a používá pouze `argomi_bestshop_test` s účtem `argomi_test_app`; `check.bat` prošel: 12 testů OK, PHPStan bez chyb, PHP-CS-Fixer 0 souborů k opravě a Deptrac 0 porušení.
- `[HOTOVO]` **F3-08** Integrační test `SchemaConventionsIntegration.phpt` ověřuje na izolované MySQL testovací databázi primární klíče všech tabulek, jedinou schválenou výjimku přirozeného primárního klíče `iso4217_currency.code` a konvence všech cizích klíčů včetně přesného allowlistu přirozených a složených klíčů. Test je read-only a fail-closed pro databázi i účet.
- `[HOTOVO]` **F3-09** Ověřeny výjimky a explicitní relace Nette Database Exploreru (`category.parent_id`, `product_relation.related_product_id` a další vícečetné/složené vazby) existujícím integračním testem `ExplorerRelationsIntegration.phpt`; nebyl vytvářen duplicitní test. Oba integrační testy i kompletní `check.bat` uživatel potvrdil jako úspěšné.
- `[HOTOVO]` **F3-10** První čtecí repozitář Catalog nad Nette Database Explorerem: `ProductRepository` a `DatabaseProductRepository`; dotazy zůstávají v repozitáři a `ActiveRow` neopouští persistence vrstvu. Fail-closed MySQL integrační test ověřuje vyhledání produktu podle ID/kódu, chybějící záznamy, časové údaje v UTC a překlady. Implementace je automaticky registrována přes konvenci `*Repository` a test ji úspěšně získává z Nette DI. Uživatel potvrdil úspěšné kompletní `check.bat`.
- `[HOTOVO]` **F3-11** Typované `readonly` DTO `ProductDto` a `ProductTranslationDto` pro první katalogovou entitu a její překlady. Interní read-model DTO jsou správně umístěna v `Catalog/Application/Dto`, nikoli ve veřejném API; mapování kontroluje databázové typy a nepouští `ActiveRow` mimo persistence vrstvu. PHPStan, coding standard, Deptrac i integrační testy prošly v rámci uživatelem potvrzeného kompletního `check.bat`.
- `[HOTOVO]` **F3-12** Doplněn fail-closed MySQL integrační test `TransactionIntegration.phpt` nad skutečnou testovací databází. Ověřuje registraci `Transaction` jako `NetteTransaction` v DI, návrat callbacku a commit, rollback i propagaci původních instancí `Exception` a `Error`, vnořené transakce se zachycenou i nezachycenou výjimkou a jejich skutečnou atomicitu bez savepointů. Test i kompletní `check.bat` byly uživatelem lokálně potvrzeny jako úspěšné; produkční adaptér zůstal beze změny.
- `[HOTOVO]` **F3-13** Tracy panel pro SQL dotazy ve vývoji: využit vestavěný `Nette\Bridges\DatabaseTracy\ConnectionPanel`, bez vlastního loggeru či další knihovny. Debug režim povoluje výhradně explicitní `app.environment: development`; diagnostický presenter kontroluje aktivní Tracy debug režim. Ověřena skutečná SQL diagnostická stránka (2 aktivní jazyky, 3 dotazy, 5,5 ms) a samostatné spuštění s `local.testing.neon`, kde Tracy panel nebyl aktivní a diagnostická URL vracela 404. Dočasný vstupní bod byl odstraněn.
- `[HOTOVO]` **F3-14** Audit skládání SQL dokončen nad 57 PHP soubory aplikačního kódu a relevantními databázovými integračními testy. Nebylo nalezeno SQL injection přes konkatenaci uživatelského vstupu. Běžné dotazy používají Nette Database Explorer; přímé SQL v Outbox workeru je odůvodněno atomickým claimováním (`FOR UPDATE SKIP LOCKED`) a časovými/lease operacemi, přičemž hodnoty jsou parametrizované. `DbResetCommand` dynamicky skládá pouze DDL pro identifikátory escapované přes DBAL; nově před mazáním fail-closed validuje celý seznam objektů a povoluje pouze `BASE TABLE` a `VIEW`. Do `docs/DATABASE.md` doplněna závazná pravidla bezpečného skládání SQL. Regresní test `DbResetCommandSafety.phpt` ověřuje odmítnutí neočekávaného typu `PROCEDURE` ještě před jakýmkoli destruktivním příkazem. Uživatel potvrdil samostatný regresní test, kompletní `composer test` (17 testů OK) a čistý PHPStan.
- `[HOTOVO]` **F3-15** Testovací databáze a bootstrap integračních testů. Dokončeny všechny části: **F3-15a** sjednocený testovací bootstrap a bezpečnostní kontrola DB; **F3-15b** vzorová konfigurace, oddělené testovací účty, dokumentace a izolovaný `bin/console-testing`; **F3-15c** GitHub Actions s MySQL 8.4, povinnými integračními testy a kontrolami Composer audit, PHPStan, coding standard a Deptrac. CI úspěšně prošlo a uživatel následně potvrdil `All active checks passed.` také po lokálním `git pull`.
- `[HOTOVO]` **F3-16** Bezpečný vývojový `db:reset`: požadovaná explicitní fail-closed kontrola `app.environment` byla implementována a ověřena v rámci F3-33. Povoleno je pouze přesné prostředí `development`; kontrola proběhne před prvním databázovým dotazem. Výchozí `null`, produkční i neznámé prostředí jsou odmítnuty bez vedlejších účinků. Zachovány jsou kontroly databáze `argomi_bestshop`, migračního účtu a dvojí potvrzení. Nebyla přidávána duplicitní implementace ani test.
- `[HOTOVO]` **F3-17** Příkaz `db:migrate` pro nasazení (rozhodnuto automaticky v CI/CD pipeline přes `migrations:continue`)
- `[HOTOVO]` **F3-18** Příkaz pro spuštění migrací z konzole (`php bin/console migrations:continue` přes Contributte Console)
- `[HOTOVO]` **F3-19** Implementována deterministická kanonizace kombinace varianty a SHA-256 v Catalog (`VariantCombinationHash`). Jednotkové testy ověřují stabilní pořadí, typy hodnot, normalizaci čísel, UTF-8, escapování a odmítání neplatných vstupů; MySQL integrační test potvrzuje shodu PHP `hash()` se SQL `SHA2(..., 256)` na demo seed datech. Uživatel potvrdil oba samostatné testy i kompletní `check.bat`: 19 testů OK, PHPStan bez chyb, PHP-CS-Fixer 0 souborů k opravě a Deptrac 0 porušení.
- `[HOTOVO]` **F3-20** Vytvořen `docs/schema.md` s Mermaid diagramem všech 49 tabulek rozdělených podle vlastníka modulu a všech 61 fyzických cizích klíčů. Diagram zachycuje také složené FK, samovazbu kategorií, obě vazby produktových vztahů, měnový FK na ISO 4217 i samostatný Outbox bez obchodních FK. Zdrojem jsou aktuální strukturální migrace; `docs/DATABASE.md` na diagram odkazuje.
- `[HOTOVO]` **F3-21** Oddělit databázové účty aplikace (`argomi_app`, pouze CRUD) a migrací (`argomi_migrator`, CRUD + DDL); oba účty mají přístup pouze k `argomi_bestshop` a přihlášení bylo ověřeno
- `[HOTOVO]` **F3-22** Zásady zálohování a obnovy databáze (před migrací povinný dump/snapshot, rollback obnovením ze zálohy)
- `[HOTOVO]` **F3-23** CI ověřuje kompletní dopředné migrace na MySQL 8.4 v izolované testovací databázi. Ověřeno i souběžné použití `CHECK` a složeného FK nad `iso4217_currency(code, minor_units)`; omezení `ck_currency_minor_units` se vytvoří bez chyby. GitHub Actions běh #233 na commitu `79f0d771` skončil úspěšně.
- `[HOTOVO]` **F3-24** Dopředná migrace a MySQL integrační test potvrzují, že smazání osy varianty ani použité enum hodnoty neodstraní přiřazení varianty; obě vazby používají `ON DELETE RESTRICT`.
- `[HOTOVO]` **F3-25** Dokumentace schématu `docs/schema.md` revize 1.1 doplněna o význam tabulek a datové invarianty, přesnou kanonizaci SHA-256 hashe varianty a pravidla cizích klíčů/mazacích akcí. Ověřena shoda namespace a pravidel s implementací; uživatel potvrdil úspěšné `check.bat` i správný obsah po stažení do lokálního prostředí.
- `[HOTOVO]` **F3-26** Všech 13 sloupců `locale` má FK na `language(code)`. Deset povinných překladových tabulek a `cart`/`shop_order` používají `ON DELETE RESTRICT`; volitelné `customer.locale` používá `ON DELETE SET NULL`. Dopředná migrace i integrační test ověřují referenční integritu a obě mazací strategie; uživatel potvrdil úspěšné `check.bat`.
- `[HOTOVO]` **F3-27** Účetní invarianty objednávek v MySQL: `adjustments_net_minor` uchovává čistý součet úprav; `grand_total_minor = subtotal_net_minor + adjustments_net_minor + tax_total_minor`; `line_gross_minor = line_net_minor + line_tax_minor`. CHECK omezení chrání i draft objednávky, trigger ověřuje agregované součty při uzavření (`placed_at IS NOT NULL`) a další triggery zamykají objednávku a chrání její finanční snapshot, položky, úpravy i volby před změnami a smazáním. Integrační test `OrderAccountingIntegration.phpt` i kompletní `check.bat` uživatel potvrdil jako úspěšné.
- `[HOTOVO]` **F3-28** Archivace místo fyzického mazání produktů a variant. Produkt se archivuje přes `product.status = 'archived'`; všechny jeho aktivní varianty se automaticky deaktivují (`is_active = 0`). FK `product_variant.product_id` používá `ON DELETE RESTRICT`; databázové triggery zakazují přímé mazání produktů i variant, vložení aktivní varianty k archivovanému produktu a opětovnou aktivaci jeho variant. Integrační test `ProductArchivalIntegration.phpt` ověřil celý životní cyklus, odmítnutí mazání a zachování záznamů; uživatel potvrdil úspěšný test i kompletní `check.bat`.
- `[HOTOVO]` **F3-29** Integrační test `DefaultVariantSwitchIntegration.phpt` ověřuje unikátní generovaný klíč `(product_id, default_flag)`, odmítnutí druhé výchozí varianty, zachování původního stavu po chybě, rollback savepointu i bezpečné přepnutí v transakci. Uživatel potvrdil úspěšný samostatný test i kompletní `check.bat`.
- `[HOTOVO]` **F3-30** Demo data jsou úplná ve dvou jazycích: všech šest překladů tří produktů má krátký i dlouhý popis a SEO metadata; dvě nové uzavřené objednávky obsahují adresní a položkové snapshoty, volbu produktu, dopravu a historii stavů; pro každou variantu s kladnou počáteční zásobou existuje právě jeden odpovídající příjem `demo_opening_balance`; doplněno osm systémových textů v češtině i angličtině. `DemoDataIntegrity.phpt` a navazující `DatabaseProductRepositoryIntegration.phpt` prošly; uživatel potvrdil `All active checks passed.`
- `[HOTOVO]` **F3-31** Systémové překlady jsou rozděleny podle vlastníka do `catalog_message_translation`, `cart_message_translation` a `checkout_message_translation`. Dopředná migrace zachovala všech 18 záznamů, jejich ID, texty, metadata i NULL hashe; kontrola shody všech přenášených sloupců proběhla před odstraněním `translation_message`. Integrační test ověřuje počty 8/4/6, klíče, jazyky, ochranné příznaky, unikátní indexy a FK na `language`. Uživatel potvrdil úspěšnou migraci, samostatný integrační test i `All active checks passed.`
- `[HOTOVO]` **F3-32** Všechny čtyři demo objednávky (`2026-000001` až `2026-000004`) mají explicitní `shop_order.is_demo`; klasifikaci nelze změnit. Databáze vyžaduje `shop_order_id` u událostí `order.*`, kontroluje shodu `payload.orderId` s FK a odmítá demo objednávky v Outboxu. Triggery blokují také skladové pohyby s `reference_type = 'shop_order'` pro demo objednávky, zatímco `demo_opening_balance` zůstává povolen. Doplněn kontrakt `OutboxWriter` a integrační test `DemoOrderIsolationIntegration.phpt`; uživatel potvrdil úspěšné lokální aplikování obou migrací, žádné čekající migrace a `All active checks passed.`
- `[HOTOVO]` **F3-33** Ochrana `DbResetCommand`: zavedena samostatná `DbResetEnvironmentPolicy`; `common.neon` má fail-closed výchozí hodnotu `app.environment: null`; příkaz odmítá vše kromě přesné hodnoty `development` ještě před prvním DB dotazem. Negativní test politiky pokrývá chybějící, neznámé, testing, staging a production. Uživatel potvrdil čisté aktivní kontroly přes `check.bat` a bezpečné odmítnutí příkazu při `environment: null`.
- `[HOTOVO]` **F3-34** Databázová persistence Transactional Outbox: dopředná migrace samostatné tabulky `outbox_message` byla úspěšně aplikována v lokálním prostředí. Aplikační `OutboxWriter` a `DatabaseOutboxWriter` vyžadují aktivní PDO transakci, používají sdílený Explorer, `Clock` a `PublicIdGenerator` a vlastní transakci nezahajují. Doplněny `OutboxMessage`, kontrakt `OutboxMessageHandler` a `DatabaseOutboxWorker`: bezpečný claim přes `FOR UPDATE SKIP LOCKED`, vždy po jedné zprávě bez předčasného spuštění lease dalších položek dávky, náhodný 128bitový lease token, zpracování mimo claim transakci, guarded dokončení/retry, exponenciální backoff, přechod do `dead` a evidence pouze typu výjimky. CLI příkaz `outbox:work` spouští jednu omezenou dávku pro periodické volání cronem. MySQL integrační test pokrývá doručení, retry/dead, obnovu expirovaného lease a ochranu proti opožděnému workeru. Uživatel následně potvrdil úspěšné opakované spuštění `check.bat` po změně strategie claimování. Nové řešení claimuje vždy jednu zprávu a ihned ji zpracuje, čímž zabraňuje vypršení lease u položek čekajících v lokální dávce.
- `[PLÁN]` **F3-35** Doplnit čtyři chybějící cizí klíče `updated_by` z tabulek `admin_message_translation`, `catalog_message_translation`, `cart_message_translation` a `checkout_message_translation` na `admin_user(id)` s `ON DELETE SET NULL`. Připravit dopřednou migraci, před migrací ověřit, že všechny existující nenulové hodnoty odkazují na existujícího administrátora, a integračně otestovat odmítnutí neexistujícího ID i zachování překladu po smazání administrátora. Historické migrace se neupravují; po aplikaci vzroste počet fyzických FK z 84 na 88, počet tabulek zůstane 60.

### F4: Překlady v databázi

_Modul Translation: systémové texty, jednotky, obsah entit, přepsání administrátorem._ Hotovo 21 z 29 kroků; 0 rozpracováno; 3 plánováno; 4 zrušeno.

- `[HOTOVO]` **F4-01** Modul `Translation`: struktura a DI extension. Připraveny adresáře Api, Application, Domain a Infrastructure, konvenčně registrovaná `TranslationExtension` a integrační test skutečné kompilace DI kontejneru přes Bootstrap. Lokální `check.bat` i GitHub Actions (MySQL 8.4, migrace, integrační testy, PHPStan, coding standard a Deptrac) úspěšně prošly.
- `[HOTOVO]` **F4-02** `MessageStore`: typovaný čtecí kontrakt, neměnný katalog zpráv a databázový adaptér pro tři vlastnické domény. Jeden parametrizovaný dotaz načítá zvolenou doménu a jazyk; `ActiveRow` zůstává uvnitř persistence vrstvy. Integrační test ověřuje DI, všechny tabulky, jazyky, chybějící klíče, neměnnost katalogu a počet dotazů. GitHub Actions i lokální `check.bat` úspěšně prošly.
- `[HOTOVO]` **F4-03** Cache katalogů (Nette Cache): trvalé úložiště sdílené mezi requesty, dekorátor `CachedMessageStore`, oddělení podle domény a locale a aplikační kontrakt invalidace. Tagy pokrývají invalidaci všech katalogů, jedné domény, jednoho locale i přesného průniku domény a locale. Integrační test ověřuje cache hit/miss a všechny varianty invalidace. Lokální `check.bat` i GitHub Actions úspěšně prošly.
- `[HOTOVO]` **F4-04** Implementace `Nette\Localization\Translator` nad úložištěm: překladač a továrna s explicitní doménou a locale, DI registrace a integrační testy.
- `[HOTOVO]` **F4-05** Formátování ICU MessageFormat přes `intl`: `DatabaseTranslator` používá locale konkrétního katalogu, podporuje pojmenované i poziční parametry, pluralizaci cs/en a typované hodnoty včetně `Stringable`. Neplatný ICU vzor vyvolá `MessageFormattingException`; `ext-intl` je povinná Composer závislost. Ověřeno integračními testy, GitHub Actions i lokálním `check.bat`.
- `[HOTOVO]` **F4-06** Řetězec záloh: požadovaný jazyk, výchozí jazyk, klíč. Ověřen fallback v rámci stejné domény, stabilní klíč při chybějícím překladu a ICU formátování podle skutečného locale nalezeného katalogu; lokální `check.bat` i GitHub Actions run #354 prošly.
- `[HOTOVO]` **F4-07** Logování chybějících překladů a Tracy panel. `DatabaseTranslator` hlásí chybějící klíče, diagnostika deduplikuje záznamy v rámci požadavku a vývojový Tracy panel je bezpečně zobrazuje. Integrační test přes skutečný DI kontejner ověřuje registraci reporteru a panelu i průchod chybějícího klíče od `TranslatorFactory` do diagnostiky. GitHub Actions run #44277097758 i lokální `check.bat` uživatelem potvrzeny jako úspěšné.
- `[HOTOVO]` **F4-08** Latte rozšíření: překlad klíče v šabloně. Nativní Latte překladová syntaxe je napojena přes `Template::setTranslator()`; společný `TranslatedPresenter` vyžaduje explicitní doménu a ověřuje aktivní locale. GitHub Actions run #44065470430 i lokální `check.bat` uživatelem potvrzeny jako úspěšné.
- `[HOTOVO]` **F4-09** Pomocník pro překlad entit (překladová řádka se zálohou na výchozí jazyk). Aplikační `EntityTranslationResolver` je typově obecný, upřednostňuje požadované locale, při jeho absenci použije výchozí locale a při shodě jazyků pracuje s jediným výsledkem. Testy pokrývají prioritu, fallback, chybějící překlady i shodné locale. GitHub Actions run #44066963629 i lokální `check.bat` uživatelem potvrzeny jako úspěšné; načítání řádků zůstává odpovědností repozitáře.
- `[HOTOVO]` **F4-10** Formátování peněz a čísel (`LocaleNumberFormatter`) podle jazyka. Veřejný kontrakt přijímá explicitní `Locale`; ICU implementace formátuje běžná čísla a `Money` zachovává přesnost minor units bez převodu částky na float. Testy pokrývají cs/en/de, měny s 0/2/4 desetinnými místy, záporné částky, `PHP_INT_MIN` a `PHP_INT_MAX`. GitHub Actions run #44071145527 i lokální `check.bat` uživatelem potvrzeny jako úspěšné.
- `[HOTOVO]` **F4-11** `UnitFormatter`: symbol a název s množným číslem. Veřejný kontrakt, ICU implementace, DI registrace a testy pro cs/en, celočíselná i desetinná množství a bezpečnou hranici ICU (`|Quantity| < 2^41`); GitHub Actions run #44074597462 i lokální `check.bat` uživatelem potvrzeny jako úspěšné.
- `[ZRUŠENO]` **F4-12** Struktura souborů s výchozími texty modulu (`Resources/translations`). Zrušeno kvůli závaznému DB-only pravidlu: runtime ani verzované souborové katalogy se nezavádějí; výchozí texty budou dodávány databázovými migracemi/seedy.
- `[HOTOVO]` **F4-13** Databázový import výchozích systémových textů do tabulek vlastnických domén. První skutečný klíč Catalog `button.add_to_cart` je dodáván v češtině a angličtině transakčním idempotentním SQL seedem; existující záznamy se nepřepisují. MySQL integrační test ověřuje reálné hodnoty, opakované vložení a ochranu vlastních překladů ve všech třech doménových tabulkách. CI #418 i lokální `check.bat` prošly.
- `[HOTOVO]` **F4-14** Logika `is_customized`, `default_hash`, `is_outdated` a testy všech stavů. `SystemMessageStateResolver` bezpečně aktualizuje systémové texty, chrání vlastní texty, vyhodnocuje zastaralost podle SHA-1 hashe a ponechává legacy řádky s `default_hash=NULL` beze změny. CI i lokální `check.bat` prošly.
- `[ZRUŠENO]` **F4-15** Příkaz `translations:import`. Výchozí systémové překlady se dodávají verzovanými SQL seedy a jejich aplikace je výhradně odpovědností Nextras Migrations. Samostatný příkaz by vytvářel duplicitní mechanismus pro spouštění migrací a obcházel jednotné řízení databázových změn.
- `[HOTOVO]` **F4-16** Příkaz `translations:check` (chybějící a nepoužité klíče). Read-only CLI skenuje statické reference v Latte a PHP pod `app/UI`, doménu určuje podle nejbližšího `TranslatedPresenter` a porovnává klíče s DB ve všech aktivních jazycích. Dynamicky sestavené klíče nejsou staticky detekovatelné; CI a lokální kontrola čekají na dokončení.
- `[HOTOVO]` **F4-17** Admin: seznam textů s filtrem domény, jazyka a stavu. Read-only administrativní seznam používá validované filtry domény, jazyka a stavu, omezuje výsledek na 200 řádků a bezpečně escapuje výstup. GitHub Actions i lokální `check.bat` uživatelem potvrzeny jako úspěšné.
- `[HOTOVO]` **F4-18** Admin: správa vlastních překladů a zneplatnění cache; systémové zdroje zůstávají chráněné. `MessageTranslationWriter` dovoluje vytvářet, upravovat a mazat pouze `source=custom`, validuje klíč i prostý text a po změně invaliduje přesnou kombinaci domény a jazyka. Integrační test ověřuje čtení přes cache, invalidaci, ochranu systémových řádků a odmítnutí HTML; lokální `check.bat` uživatelem potvrzen.
- `[HOTOVO]` **F4-19** Admin: přehled změněných systémových zdrojů a vlastních překladů; bez přímé editace systémového zdroje
- `[HOTOVO]` **F4-20** Admin: vytvoření vlastního textu v povolené doméně. Integrační test ověřuje vytvoření vlastního překladu ve všech čtyřech povolených doménách (Catalog, Cart, Checkout, Admin) a kontroluje správnou vlastnickou tabulku i `source=custom`; GitHub Actions run #44270604492 a lokální `check.bat` uživatelem potvrzeny jako úspěšné (`All active checks passed.`).
- `[HOTOVO]` **F4-21** Admin: přidání a aktivace nového jazyka. Již existující `LocaleManager` a administrační formulář umožňují přidat jazyk jako neaktivní, následně jej aktivovat/deaktivovat; výchozí jazyk nelze deaktivovat. Integrační test `LocaleManagerIntegration.phpt` ověřuje přidání, stav v `LocaleProvider`, aktivaci, deaktivaci i ochranu výchozího jazyka. Dynamické načítání aktivních jazyků z DB zajišťuje `DatabaseLocaleProvider`; CI run #44270604492 a lokální `check.bat` prošly.
- `[HOTOVO]` **F4-22** Oprávnění k úpravě překladů. Role `translation_viewer`/`translation_manager` jsou ověřeny resolverem; skutečný Nette DI kontejner automaticky váže veřejné `TranslationPermission` na `NetteTranslationPermissionService`. Integrační test potvrzuje, že nepřihlášený uživatel nemá oprávnění ke čtení ani správě. Presenter vynucuje autorizaci při zobrazení i při zpracování formulářů. GitHub Actions CI i lokální `check.bat` uživatelem potvrzeny jako úspěšné.
- `[HOTOVO]` **F4-23** Bezpečnost překladů: zapisovací vrstva odmítá HTML a vyžaduje neprázdný prostý text; Latte automaticky escapuje i nedůvěryhodný text načtený přímo z databáze. `MessageTranslationWriterIntegration.phpt` ověřuje odmítnutí HTML při zápisu a `LatteTranslationIntegration.phpt` ověřuje escapování `<script>` při vykreslení včetně absence surového skriptu. Audit `TranslationsPresenter` a `default.latte` nepotvrdil použití `noescape`.
- `[HOTOVO]` **F4-24** Texty modulu (cs, en). Idempotentní Admin SQL seed obsahuje české a anglické systémové texty. Integrační test skenuje všechny statické překladové klíče v Admin UI a pro každý vyžaduje záznam `source=core` v obou jazycích; současně ověřuje idempotenci a ochranu vlastních překladů. GitHub Actions run #44273356294 na commitu `74f1eeb` i lokální `check.bat` uživatelem potvrzeny jako úspěšné (`All active checks passed.`).
- `[HOTOVO]` **F4-25** Dokumentace modulu Translation. Vznikl `app/Modules/Translation/README.md` s praktickým popisem veřejného API, použití v prezenterech/Latte, formátování, správy jazyků, oprávnění, cache, diagnostiky, databázového vlastnictví a DI registrace. Dokument odkazuje na kanonický `docs/TRANSLATIONS.md` a je dostupný také z indexu `docs/README.md`. GitHub Actions run #44274201945 i lokální `check.bat` uživatelem potvrzeny jako úspěšné.
- `[ZRUŠENO]` **F4-26** Oddělit systémové překlady jednotlivých domén do cílového úložiště. Již dokončeno v F3-31 migrací `2026-11-15-210000-split-system-message-translations.sql`; krok se neopakuje.
- `[ZRUŠENO]` **F4-27** Implementovat chráněné systémové zdroje a oddělené vlastní překlady. Již pokryto F4-18 (writer spravuje pouze `source=custom`, chrání `source=core`, testuje zákaz změn systémových řádků) a F4-20 (vlastní překlady ve všech čtyřech doménách); opakovaná implementace by duplikovala hotové řešení.
- `[ZRUŠENO]` **F4-28** Migrovat současná data z `translation_message` bez ztráty. Již dokončeno a ověřeno v F3-31 včetně NULL-safe porovnání všech přenášených sloupců; krok se neopakuje.
- `[HOTOVO]` **F4-29** Testy oprávnění: administrátor nesmí měnit systémové zdroje. `TranslationsPresenterAuthorizationIntegration.phpt` ověřuje zákaz správy pro uživatele bez role manager, zákaz změny/smazání `source=core` i pro správce a zákaz čtení bez oprávnění. GitHub Actions run #44275837360 i lokální `check.bat` prošly.

### v3.56 (18. 11. 2026)
- Dokončen F4-17: read-only Admin seznam překladů s validovanými filtry domény, jazyka a stavu, limitem 200 řádků a bezpečným escapováním. Po opravě integračního testu systémových seedů uživatel potvrdil `All active checks passed.`
- F4: **14 hotovo**, **0 rozděláno**, **10 plán**, **4 zrušeno**. Celkem: **159 hotovo**, **0 rozděláno**, **1 k úpravě**, **388 plán**, **6 zrušeno**.

### v3.77 (18. 11. 2026)
- Dokončen F5-06: aplikační služba `VariantSelector` ověřuje úplnou a přesnou sadu os produktu, kontroluje typy hodnot, vytváří kanonický SHA-256 hash přes `VariantCombinationHash` a hledá odpovídající aktivní variantu pouze aktivního produktu. Chybějící/neaktivní produkt nebo neexistující kombinace vrací `null`; neúplný či chybný výběr je odmítnut typovanou validací. Databázový adaptér dávkově načítá definice os bez N+1 dotazů; migrace nebyla potřeba.
- Integrační test ověřuje demo varianty trička, kabelu a GaN nabíječky, neplatné/ neúplné výběry a nenalezené kombinace. GitHub Actions i lokální `check.bat` uživatelem potvrzeny jako úspěšné (`All active checks passed.`).
- F5: **6 hotovo**, **0 rozděláno**, **30 plán**. Celkem: **175 hotovo**, **0 rozděláno**, **1 k úpravě**, **370 plán**, **7 zrušeno**.

### v3.75 (18. 11. 2026)
- Dokončen F5-04: `ProductRepository` poskytuje stránkovaný výpis aktivních produktů přímo přiřazených do aktivní kategorie. Implementace používá Nette Database Explorer, typované volby řazení, stabilní tie-break pořadí a dávkové načítání lokalizovaných překladů bez N+1 dotazů. Integrační test pokrývá cs/en, přímá přiřazení, řazení, prázdné stránky a neplatné argumenty.
- GitHub Actions run #44292724283 i lokální `check.bat` uživatel potvrdil jako úspěšné (`All active checks passed.`).
- F5: **4 hotovo**, **0 rozděláno**, **32 plán**. Celkem: **173 hotovo**, **0 rozděláno**, **1 k úpravě**, **372 plán**, **7 zrušeno**.

### v3.74 (18. 11. 2026)
- Zahájen F5-04: rozšiřujeme existující ProductRepository o stránkovaný výpis aktivních produktů přímo přiřazených do aktivní kategorie. Přidány typované volby řazení, lokalizované položky výpisu a integrační testy; čeká se na CI a lokální ověření.
- F5: **3 hotovo**, **1 rozděláno**, **32 plán**. Celkem: **172 hotovo**, **1 rozděláno**, **1 k úpravě**, **373 plán**, **7 zrušeno**.

### v3.73 (18. 11. 2026)
- F5-03 dokončen: `CategoryRepository` načítá lokalizovaný strom kategorií v deterministickém pořadí, podporuje aktivní strom a bezpečně detekuje osiřelé/cyklické vazby. Integrační test ověřuje překlady i filtrování; GitHub Actions i lokální `check.bat` uživatel potvrdil jako úspěšné.
- F5: **3 hotovo**, **0 rozděláno**, **33 plán**. Celkem: **172 hotovo**, **0 rozděláno**, **1 k úpravě**, **374 plán**, **7 zrušeno**.

### v3.72 (18. 11. 2026)
- F5-02 dokončen: přidány neměnné doménové objekty `Category`, `Product`, `ProductVariant`, `Attribute`, `CustomerOption` a typované enumy. Testy pokrývají platné i neplatné hodnoty; GitHub Actions i lokální `check.bat` uživatel potvrdil jako úspěšné.
- F5: **2 hotovo**, **0 rozděláno**, **34 plán**. Celkem: **171 hotovo**, **0 rozděláno**, **1 k úpravě**, **376 plán**, **7 zrušeno**.

### v3.71 (18. 11. 2026)
- F5-01 dokončen: přidána modulová `CatalogExtension`, dokumentace hranic a struktury katalogu a integrační test skutečné registrace přes Bootstrap. Zachována automatická registrace existujícího `ProductRepository` bez duplicitních definic. GitHub Actions i lokální `check.bat` uživatel potvrdil jako úspěšné.
- F5: **1 hotovo**, **0 rozděláno**, **35 plán**. Celkem: **170 hotovo**, **0 rozděláno**, **1 k úpravě**, **377 plán**, **7 zrušeno**.

### v3.70 (18. 11. 2026)
- F4-07 dokončen: integrační test ověřuje zapojení chybějících překladů přes skutečný DI kontejner až do Tracy panelu. GitHub Actions run #44277097758 i lokální `check.bat` úspěšně prošly.
- F4: **24 hotovo**, **0 rozděláno**, **0 plán**, **5 zrušeno**. Celkem: **170 hotovo**, **0 rozděláno**, **1 k úpravě**, **377 plán**, **7 zrušeno**.

### v3.69 (18. 11. 2026)
- F4-29 dokončen: integrační test celé administrační hranice oprávnění prošel v GitHub Actions i lokálně přes `check.bat`. Ověřeno odmítnutí create/update/delete bez role správce, ochrana `source=core` i před správcem a zákaz čtení bez oprávnění.
- F4 uzavřeno: **23 hotovo**, **0 rozděláno**, **0 plán**, **5 zrušeno**. Celkem: **168 hotovo**, **0 rozděláno**, **1 k úpravě**, **378 plán**, **7 zrušeno**.

### v3.68 (18. 11. 2026)
- Zahájen F4-29: přidán integrační test celé administrační hranice oprávnění. Uživatel bez role `translation_manager` nesmí odeslat create/update/delete; ani oprávněný správce nesmí upravit či odstranit `source=core`; přístup bez oprávnění ke čtení je odmítnut. GitHub Actions run #44275837360 úspěšně prošel včetně MySQL integračních testů, PHPStan, coding standard a Deptrac; čeká se na lokální `check.bat`.
- F4: **22 hotovo**, **1 rozděláno**, **0 plán**, **5 zrušeno**. Celkem: **167 hotovo**, **1 rozděláno**, **1 k úpravě**, **378 plán**, **7 zrušeno**.

### v3.67 (18. 11. 2026)
- F4-27 zrušen jako duplicitní: audit potvrdil, že ochrana `source=core`, správa výhradně `source=custom`, invalidace cache a oddělení vlastních překladů ve všech čtyřech doménách již byly implementovány a ověřeny v F4-18 a F4-20. Nebyla přidána duplicitní implementace ani migrace.
- F4: **22 hotovo**, **0 rozděláno**, **1 plán**, **5 zrušeno**. Celkem: **167 hotovo**, **0 rozděláno**, **1 k úpravě**, **379 plán**, **7 zrušeno**.

### v3.66 (18. 11. 2026)
- Dokončen F4-25: přidán `app/Modules/Translation/README.md` jako praktická dokumentace veřejného API, použití překladače v prezenterech a Latte, formátování čísel/peněz/jednotek, správy jazyků a vlastních textů, oprávnění, cache, diagnostiky, databázového vlastnictví a DI registrace. `docs/README.md` nyní odkazuje na modulový průvodce; kanonický `docs/TRANSLATIONS.md` zůstává zdrojem detailního překladového standardu.
- GitHub Actions run #44274201945 na commitu `2c2080f` i lokální `check.bat` uživatelem potvrzeny jako úspěšné (`All active checks passed.`).
- F4: **22 hotovo**, **0 rozděláno**, **2 plán**, **4 zrušeno**. Celkem: **167 hotovo**, **0 rozděláno**, **1 k úpravě**, **380 plán**, **6 zrušeno**.

### v3.65 (18. 11. 2026)
- Dokončen F4-24: idempotentní Admin SQL seed poskytuje systémové texty v češtině a angličtině. Integrační test skenuje všechny statické překladové klíče Admin UI a vyžaduje záznam `source=core` v obou jazycích; zachovává také ověření idempotence a ochrany vlastních překladů. GitHub Actions run #44273356294 na commitu `74f1eeb` i lokální `check.bat` uživatelem potvrzeny jako úspěšné.
- F4-25 je následující krok: dokumentace modulu Translation.
- F4: **21 hotovo**, **0 rozděláno**, **3 plán**, **4 zrušeno**. Celkem: **166 hotovo**, **0 rozděláno**, **1 k úpravě**, **381 plán**, **6 zrušeno**.

### v3.64 (18. 11. 2026)
- Zahájen F4-24: integrační test systémových seedů nově skenuje statické překladové klíče celé Admin UI a pro každý vyžaduje existující záznam `source=core` v češtině i angličtině. Ověření běží nad skutečnou testovací MySQL databází a současně zachovává testy idempotence a ochrany vlastních překladů.
- Změna čeká na CI a lokální `check.bat`.
- F4: **20 hotovo**, **1 rozděláno**, **3 plán**, **4 zrušeno**. Celkem: **165 hotovo**, **1 rozděláno**, **1 k úpravě**, **381 plán**, **6 zrušeno**.
### v3.63 (18. 11. 2026)
- Dokončen F4-23 po bezpečnostním auditu existující implementace: `DatabaseMessageTranslationWriter` odmítá HTML a prázdné texty; `LatteTranslationIntegration.phpt` prokazuje automatické escapování nedůvěryhodného databázového textu obsahujícího `<script>`, `MessageTranslationWriterIntegration.phpt` ověřuje zákaz HTML při zápisu. Admin výpis používá standardní Latte escapování a nikde nepoužívá `noescape`. Nebyla přidána duplicitní implementace ani test.
- F4: **20 hotovo**, **0 rozděláno**, **4 plán**, **4 zrušeno**. Celkem: **165 hotovo**, **0 rozděláno**, **1 k úpravě**, **382 plán**, **6 zrušeno**.

### v3.60 (18. 11. 2026)
- Dokončen F4-21 po auditu existující implementace: Admin umožňuje přidat jazyk nejprve jako neaktivní a samostatně jej aktivovat/deaktivovat. `LocaleManagerIntegration.phpt` ověřuje uložení, promítnutí aktivace do `LocaleProvider`, deaktivaci i zákaz deaktivace výchozího jazyka; aktivní jazyky se načítají dynamicky z DB bez pevného seznamu. GitHub Actions run #44270604492 i lokální `check.bat` uživatelem potvrzeny jako úspěšné.
- F4: **18 hotovo**, **0 rozděláno**, **6 plán**, **4 zrušeno**. Celkem: **163 hotovo**, **0 rozděláno**, **1 k úpravě**, **384 plán**, **6 zrušeno**.

### v3.59 (18. 11. 2026)
- Dokončen F4-20: vytváření vlastních textů je integračně ověřeno ve všech čtyřech povolených doménách Catalog, Cart, Checkout a Admin; test potvrzuje uložení do správné vlastnické tabulky se `source=custom`. GitHub Actions run #44270604492 i lokální `check.bat` uživatelem potvrzeny jako úspěšné (`All active checks passed.`).
- F4: **17 hotovo**, **0 rozděláno**, **7 plán**, **4 zrušeno**. Celkem: **162 hotovo**, **0 rozděláno**, **1 k úpravě**, **385 plán**, **6 zrušeno**.

### v3.58 (18. 11. 2026)
- Dokončen F4-19: přehled překladů rozlišuje upravené/zastaralé systémové řádky (`source = core`) od vlastních překladů (`source = custom`). Doplněn regresní integrační test a dokumentace. GitHub Actions CI i lokální `check.bat` uživatelem potvrzeny jako úspěšné (`All active checks passed.`).
- F4: **16 hotovo**, **0 rozděláno**, **8 plán**, **4 zrušeno**. Celkem: **161 hotovo**, **0 rozděláno**, **1 k úpravě**, **386 plán**, **6 zrušeno**.

### v3.58 (18. 11. 2026)
- Dokončen F5-05: `ProductDetailService` načítá lokalizovaný detail aktivního produktu včetně variant, hodnot os, obrázků, atributů a zákaznických voleb dávkovanými dotazy; ceny a sklad zůstávají ve vlastních doménách. GitHub Actions i lokální `check.bat` prošly (`All active checks passed.`).
- F5: **5 hotovo**, **0 rozděláno**, **31 plán**. Celkem: **174 hotovo**, **0 rozděláno**, **1 k úpravě**, **371 plán**, **7 zrušeno**.

### v3.57 (18. 11. 2026)
- Dokončen F4-18: správa vlastních překladů s ochranou systémových zdrojů a cílenou invalidací cache; integrační testy a lokální `check.bat` prošly.
- F4: **15 hotovo**, **0 rozděláno**, **9 plán**, **4 zrušeno**. Celkem: **160 hotovo**, **0 rozděláno**, **1 k úpravě**, **387 plán**, **6 zrušeno**.

### F5: Catalog (vlna 1)

_Kategorie, produkty, varianty, atributy, volby zákazníka a média pro demo produkty 1 až 5._ Hotovo 28 z 41 kroků; 1 rozpracováno; 12 plánováno.

- `[HOTOVO]` **F5-01** Modul `Catalog`: struktura a DI extension — zavedena `CatalogExtension`, dokumentace hranic modulu a integrační test skutečné registrace přes Bootstrap; zachováno automatické vyhledávání existujících služeb.
- `[HOTOVO]` **F5-02** Doménové objekty: `Category`, `Product`, `ProductVariant`, `Attribute`, `CustomerOption` — typované neměnné modely a enumy stavů/typů; validace identifikátorů, kódů, SHA-256 hashe a fyzických rozměrů; doménový test bez infrastrukturních závislostí.
- `[HOTOVO]` **F5-03** `CategoryRepository`: lokalizovaný strom kategorií, aktivní strom, deterministické řazení a kontrola integrity hierarchie; integrační test překladů a filtrování.
- `[HOTOVO]` **F5-04** `ProductRepository`: stránkovaný výpis aktivních produktů přímo přiřazených do aktivní kategorie, lokalizované DTO, typované řazení (pozice, kód vzestupně/sestupně, nejnovější/nejstarší), stabilní pořadí a dávkové načítání překladů. Integrační test ověřuje cs/en, přímé přiřazení, řazení, prázdné stránky a neplatné argumenty.
- `[HOTOVO]` **F5-05** `ProductDetailService`: načtení lokalizovaného detailu aktivního produktu (překlady, varianty, obrázky, atributy, volby) dávkovanými dotazy; ceny a sklad zůstávají ve vlastních doménách. GitHub Actions i lokální `check.bat` prošly.
- `[HOTOVO]` **F5-06** `VariantSelector`: validace úplné sady os a typů hodnot, kanonický SHA-256 hash, vyhledání odpovídající aktivní varianty aktivního produktu; databázové načítání os bez N+1 dotazů. Integrační test demo trička, kabelu a GaN nabíječky; CI i lokální `check.bat` prošly.
- `[HOTOVO]` **F5-07** `OptionResolver`: validace a normalizace povinných i volitelných voleb aktivního produktu, kontrola vlastnictví a typů (`choice`/`text`), odmítnutí neznámých, duplicitních a neplatných hodnot; integrační testy nad demo tričkem. Pricing a cenové rozdíly zůstávají mimo Catalog. CI i lokální `check.bat` prošly.
- `[HOTOVO]` **F5-08** Repozitář obrázků a vazba na varianty; bezpečné uložení originálů mimo webroot, metadata, normalizace orientace a odstranění metadat, WebP deriváty thumbnail/listing/detail, transakční registrace a dávkové načítání bez N+1. CI i lokální check.bat prošly.
- `[HOTOVO]` **F5-09** Správa souvisejících produktů (`product_relation`) – lokalizovaný dávkový read model v detailu produktu bez N+1; transakční aplikační služba pro přidání/odebrání vztahu a úplné přeřazení; validace aktivních produktů, zákaz self-relace a duplicit, úplnost pořadí a zachování směrovosti bez automatické opačné vazby. GitHub Actions i lokální `check.bat` prošly.
- `[HOTOVO]` **F5-10** Generování a kontrola slugů (unikátnost v rámci jazyka) – společné řešení pro překlady produktů a kategorií; existující unikátní indexy (locale, slug) zůstávají databázovou garancí.
- `[HOTOVO]` **F5-11** Výpočet skladové dostupnosti souhrnně za produkt – read-only služba rozlišuje sledované, nesledované a chybějící skladové záznamy; odečítá rezervace, agreguje pouze sledované aktivní varianty a označuje dobjednání.
- `[HOTOVO]` **F5-12** Události katalogu (`ProductCreated`, `ProductUpdated`, `ProductDeleted`) – veřejné neměnné `DomainEvent` kontrakty v `Catalog/Api/Event`, pouze validované `productId`; dispatch bude připojen k budoucím zápisovým use-case.
- `[HOTOVO]` **F5-13** Admin: formulář vytvoření a úpravy kategorie — formulář vytvoření a úpravy kategorie včetně lokalizovaných překladů, oprávnění a integračních testů; CI i lokální `check.bat` prošly.
- `[HOTOVO]` **F5-14** Admin: strom kategorií s drag & drop řazením — strom kategorií s bezpečným drag & drop řazením sourozenců, transakčním pořadím, oprávněními a integračními testy; CI i lokální `check.bat` prošly.
- `[HOTOVO]` **F5-15** Admin: seznam produktů s filtry (kategorie, stav, typ) — stránkovaný read model, Ublaboo DataGrid, lokalizované názvy a kombinovatelné filtry; CI a lokální kontroly prošly, uživatel potvrdil funkční stránku i filtrování v prohlížeči.
- `[HOTOVO]` **F5-16** Admin: základní záložka produktu (názvy, popisy, zařazení) — transakční editor identifikačních údajů, překladů, SEO metadat a kategorií; uživatel ověřil ukládání, opětovné načtení i flash zprávy v prohlížeči.
- `[HOTOVO]` **F5-17** Admin: matice variant (generování kombinací z os) — read model, výběr a transakční generování chybějících kombinací přes `ProductVariantGenerator`; limit 256 kombinací, SHA-256 přes `VariantCombinationHash`, existující varianty zůstávají nedotčené; CI prošlo (79 testů, PHPStan, coding standard, architektura) a uživatel potvrdil lokální testy i funkčnost matice v prohlížeči.
- `[HOTOVO]` **F5-18** Admin: úprava konkrétní varianty (SKU, EAN, váha, výchozí) — veřejné API a transakční editor; dopředná migrace EAN, kontrolní číslice a unikátnost; výchozí varianta měněna atomicky v rámci produktu. CI, lokální aktivní kontroly i ruční ověření v prohlížeči uživatelem potvrzeny.
- `[HOTOVO]` **F5-19** Admin: správa atributů a jejich hodnot — CRUD atributů, překlady pro aktivní jazyky, typy text/number/enum/bool, měrná jednotka pouze pro number a transakční správu lokalizovaných enum hodnot; ochrana používaných os a hodnot variant.
- `[HOTOVO]` **F5-20** Admin: přiřazení atributů k produktu, výběr a řazení os variant, profesionální karta editoru produktu, HugeRTE pro lokalizované dlouhé popisy a serverová sanitizace HTML; příprava napojení na Media modul bez uploadu v této fázi.
- `[HOTOVO]` **F5-21** Admin: konfigurace voleb zákazníka pro produkt
- `[HOTOVO]` **F5-22** Admin: knihovna médií, bezpečné nahrávání, přiřazení k produktům/variantám a výběr médií v HugeRTE; soukromé výchozí nastavení, explicitní publikování, veřejné čtení pouze publikovaných derivátů a výběr pouze publikovaných položek. Uživatel potvrdil kompletní ověření hlavního workflow i opraveného prázdného stavu pickeru; zobrazení obrázku v zákaznickém detailu produktu čeká na frontend.
- `[HOTOVO]` **F5-23** Admin: správa souvisejících a doporučených produktů – veřejné čtecí/zapisovací API, typovaná DTO, transakční přidání/odebrání/řazení a šestá záložka editoru. Kandidáty jsou jiné aktivní produkty; vztahy zůstávají směrové. Uživatel potvrdil migraci, všechny lokální testy i ruční ověření v prohlížeči.
- `[HOTOVO]` **F5-24** Validace aktivace: nový produkt se nejprve ukládá jako koncept; aktivace vyžaduje alespoň jednu aktivní a právě jednu výchozí aktivní variantu. Ověřeno v CI, lokálně i v administraci.
- `[HOTOVO]` **F5-25** Nevratná archivace a bezpečné kopírování produktu: archivovaný produkt zůstává dohledatelný a historicky zachovaný; nelze jej znovu aktivovat ani upravovat. Archivace deaktivuje všechny aktivní varianty. Z archivovaného produktu lze vytvořit nový koncept s novým ID produktu i variant, novým SKU a bez EAN. Kopírují se překlady, SEO, kategorie, typ, daňová třída, produktové/variantní atributy, osy a kombinace variant, zákaznické volby včetně aktuálních příplatků, aktuální ceny a vazby na sdílená média. Zachová se nastavení sledování skladu a doobjednávek, ale sklad i rezervace začínají na nule. Katalogové vazby na obrazové deriváty sdílejí původní soubor; fyzické soubory se neduplikují. Nekopírují se cenová historie, skladové pohyby, objednávky, košíky ani historické vztahy. CI run `46077797137` prošel: 89 testů, PHPStan, coding standard a Deptrac; uživatel potvrdil úspěšné lokální migrace, `check.bat` a ruční ověření administrace.
- `[HOTOVO]` **F5-26** Oprávnění pro správu katalogu
- `[HOTOVO]` **F5-27** Test: načtení demo produktu 1 – bavlněné tričko (varianty velikost × barva); `VariantSelectorIntegration.phpt` ověřuje všech šest kombinací černá/bílá × S/M/L včetně přesné identity nalezené varianty. CI run `46081321571` a lokální `check.bat` prošly.
- `[HOTOVO]` **F5-28** Test: načtení demo produktu 2 (DB ID 3) – GaN nabíječka (varianty výkon × počet portů × barva). Lokalizovaný detail cs/en, úplná matice 3 os (65/100 W × 1/2/3 porty × černá/bílá), výběr všech 4 existujících a odmítnutí 8 neexistujících kombinací; CI i lokální `check.bat` uživatel potvrdil jako úspěšné.
- `[HOTOVO]` **F5-29** Test: načtení demo produktu 3 (DB ID 2) – USB-C kabel (varianty délky × počet konektorů × barva). Lokalizovaný detail cs/en, úplná matice 2 × 2 × 2 (5 existujících, 3 chybějící kombinace), výběr všech pěti SKU a odmítnutí chybějících kombinací; CI i lokální `check.bat` uživatel potvrdil jako úspěšné.
- `[HOTOVO]` **F5-30** Test generování správného hashe kombinace varianty; všech 15 demo SKU, shoda PHP SHA-256 / MySQL SHA2 / uloženého DB hashe, CI run `46083987812` a lokální `check.bat` prošly.
- `[HOTOVO]` **F5-31** Jednotkové testy pro `VariantSelector` a `OptionResolver`: samostatné databázově nezávislé testy s in-memory fake repository; validace kompletních os, deterministický hash, neaktivní/chybějící varianty, typy a hraniční scénáře zákaznických voleb. CI run `46160036541` a lokální `check.bat` prošly.
- `[HOTOVO]` **F5-32** Lokalizované ALT texty produktových obrázků: samostatná hodnota pro každý aktivní jazyk (cs/en), dynamická pole v editoru produktu i při přiřazení z Media, zachování neaktivních překladů a fallback na kompatibilní `product_image.alt_text`; CI run `46222433558` a lokální testy i uložení cs/en potvrzeny uživatelem.
- `[HOTOVO]` **F5-33** Sdílené Latte komponenty katalogu pro Front i Admin – vznikl `app/UI/Shared/Latte/catalog-components.latte` s komponentami `catalogEyebrow`, `catalogStatusBadge`, `catalogMetaBadge`, `catalogEmptyRow` a `catalogEmptyState`. Používají se ve Front Home a v administračních kategoriích, atributech, variantní matici, editoru produktu a Media. Komponenty přijímají pouze prezentační hodnoty a neobsahují databázovou ani obchodní logiku; Front nepřebírá cizí demo košík ani šablonový framework.
  - Výsledek: vznikl sdílený prezentační soubor `app/UI/Shared/Latte/catalog-components.latte` s komponentami `catalogEyebrow`, `catalogStatusBadge`, `catalogMetaBadge`, `catalogEmptyRow` a `catalogEmptyState`. Používají se ve Front Home a v administraci kategorií, atributů, matice variant, editoru produktu a knihovně Media. Styly jsou ve společném SCSS; komponenty přijímají pouze prezentační hodnoty, nečtou databázi ani neobsahují obchodní pravidla. Uživatel potvrdil lokální `check.bat` i správné zobrazení v prohlížeči včetně posledních změn ve variantní matici a editaci atributu. Ověřeny jsou také počítadla obrázků a vztahů v editoru produktu bez Tracy warningu. Latte překladové klíče se předávají jako řetězce a překládají uvnitř komponent pomocí `{_$variable}`.
- `[HOTOVO]` **F5-34** Dokumentace modulu Catalog – `app/Modules/Catalog/README.md` je ověřena proti aktuálním kontraktům, aplikačním službám, persistence, migracím a testům. Dokumentace neobsahuje duplicitní sekci správy souvisejících produktů ani tvrzení o neimplementovaných funkcích.
- `[HOTOVO]` **F5-35** Test: demo produkt 4 – kniha s českým/anglickým detailem, bez variantních os a atributových hodnot, s jedinou aktivní výchozí variantou `BOOK-ECOM-PB`, pevnými cenami 299,00 CZK / 11,99 EUR a počáteční zásobou 25 kusů. CI, lokální migrace a `check.bat` prošly; uživatel potvrdil správnou matici bez os.
- `[HOTOVO]` **F5-36** Demo produkt 5 – hrnek s vlastním potiskem: lokalizovaný jednoduchý produkt s jednou výchozí variantou, povinným výběrem umístění potisku, povinným vlastním textem a nepovinným dárkovým balením. Seed ukládá základní ceny a příplatky CZK/EUR; integrační test ověřuje český/anglický detail, konfiguraci, validaci/normalizaci přes `OptionResolver` a částky v `option_value_price`. CI run `46255027092`, lokální migrace i `check.bat` prošly. Výpočet dynamické ceny se dokončí v Pricing F6-08.
- `[HOTOVO]` **F5-37** Admin: bezpečné mazání kategorií — smazat lze pouze kategorii bez podkategorií a přiřazených produktů; databáze vynucuje `ON DELETE RESTRICT`, překlady se odstraní přes FK `ON DELETE CASCADE`; integrační testy, CI i lokální `check.bat` prošly.
- `[HOTOVO]` **F5-38** Admin: společný `@layout.latte` na AdminLTE 4, responzivní postranní navigace, jednotný vstup JS/CSS a překlady nezávislé na doméně stránky; uživatel potvrdil bezproblémové fungování kompletní administrace v prohlížeči. Tento mezikrok předchází F5-16.
- `[HOTOVO]` **F5-39** Admin: záložková editace produktu – pět responzivních částí (základní údaje, konfigurace, varianty, obrázky a zákaznické volby); zachovány stávající formuláře, oprávnění, validace i rozepsané hodnoty. Uživatel potvrdil funkčnost v prohlížeči.
- `[HOTOVO]` **F5-40** Produktové šablony: samostatná entita `product_template` nad konceptem produktu, přehled a správa šablon v administraci a založení nového konceptu přes sdílený kopírovací mechanismus. Kopírují se překlady, kategorie, atributy, osy/varianty a zákaznické volby; nepřenášejí se ceny, příplatky, obrázky, EAN ani sklad. Nový produkt a varianty mají nové ID a SKU. Šablonu nelze aktivovat, dokud není odebráno její označení. CI run `46260614059`, lokální migrace a `check.bat` uživatelem potvrzeny.
- `[HOTOVO]` **F5-41** Milník „Úklid a zkrášlení“: sjednocení Latte, CSS/SCSS, JavaScriptu, UI/UX a responzivity; audit všech lokalizovaných administračních formulářů. Ověřené dynamické jazykové záložky: produkt, kategorie, atributy, enum hodnoty, zákaznické volby/hodnoty, ALT texty přiřazení Media i produktových obrázků. Admin locale, obsahové locale a obchodní default locale zůstávají nezávislé; validační chyby otevřou správnou záložku. CI run `46381908748`, lokální migrace, `check.bat` i ruční ověření uživatelem potvrzeny.

### Kontrolní mezikrok F5 → F6 – připomínky a audit
- **Stav: [HOTOVO] – kontrolní brána F5 → F6 byla výslovně uzavřena 30. 11. 2026 před zahájením F6-01.**
- Uživatel předá připomínky z používání a kontroly projektu; každá se samostatně prověří proti aktuálnímu kódu, schválenému záměru a roadmapě.
- Každá položka se zařadí do jedné kategorie: (1) již naplánováno – doplní se odkaz na konkrétní krok a ověří se jeho rozsah; (2) opomenutý požadavek – doplní se do správné etapy; (3) nová funkcionalita – vyhodnotí se a naplánuje; (4) oprava/nedostatek – zaznamená se reprodukce, příčina a plán opravy.
- Po projednání se aktualizuje ROADMAP, ZÁMĚR/ADR podle povahy rozhodnutí, dotčená technická README a audit. Změny se implementují v pořadí stanoveném roadmapou; tento mezikrok není záminkou k přeskočení schválených kroků.
- F6-01 bylo zahájeno až po výslovném uzavření tohoto mezikroku uživatelem; F6-01 až F6-05 jsou nyní dokončeny a pokračuje F6-06.
- Mezikrok je procesní brána mimo očíslované implementační kroky a nezapočítává se do statistik etap.

### F6: Tax, Pricing, Inventory

_Ceny, daně a skladové hospodářství pro vlnu 1._ Hotovo 28 z 30 kroků; 1 krok je rozpracovaný a 1 čeká na realizaci.

- `[HOTOVO]` **F6-01** Modul `Tax`: struktura, `TaxFacade`. Zachován úzký veřejný kontrakt `TaxClassOptionReader` z F5-16; doplněna stabilní fasáda a DI composition root `TaxExtension`. Testy ověřují delegaci i skutečnou registraci modulu přes `Bootstrap`. GitHub Actions run `46417105315` pro commit `48f9610` prošel včetně migrací, integračních testů, PHPStan, coding standard a Deptrac; uživatel následně potvrdil `All active checks passed.` Bez změny databázového schématu.
- `[HOTOVO]` **F6-02** Daňové třídy a sazby podle země a data platnosti. Využívá existující tabulky `tax_class` a `tax_rate`; přidává `TaxRate` DTO, `TaxRateReader`, `TaxRateQueryService` a `TaxFacade::findEffectiveRate()`. Vyhledání používá třídu, dvoupísmenný kód země a kalendářní den; hranice intervalu jsou inkluzivní, `valid_to = NULL` je otevřený konec. Překryv více platných sazeb se odmítá jako porušení datového invariantu. Ověřeno unit a MySQL integračním testem. GitHub Actions run `46508262831` pro commit `529a2568c8be68b2b99ae88f27596af5e8272d99` prošel; uživatel potvrdil lokální `All active checks passed.` Bez nové migrace.
- `[HOTOVO]` **F6-03** `TaxCalculator`: přesný výpočet DPH z ceny bez DPH i z ceny včetně DPH. Výsledky jsou přesné zlomky minor units; bez `float`, zaokrouhlování a předčasného převodu na `Money`. CI run `46587066543` a lokální `check.bat` prošly.
- `[HOTOVO]` **F6-04** Zaokrouhlování podle schváleného pravidla a převod přesného výsledku na `Money`; testy poloviny, záporných částek, měnových přesností a zachování součtu. Lokální `check.bat`: `All active checks passed`.
- `[HOTOVO]` **F6-05** Testy sazeb 21 % a 12 % a hraničních dat platnosti; CI i lokální `check.bat` úspěšné.
- `[HOTOVO]` **F6-06** Modul `Pricing`: struktura, `PricingFacade`. Přidány `Api/PricingFacade`, `Infrastructure/DI/PricingExtension`, testy veřejné hranice a automatické DI registrace přes Bootstrap a `app/Modules/Pricing/README.md`; bez změny schématu. CI run `46598615578` i lokální `check.bat` uživatelem potvrzeny jako úspěšné.
- `[HOTOVO]` **F6-07** Cena varianty v měně jako `Money`. Implementováno typované čtení přes `VariantPriceReader` a `PricingFacade`, mapování `amount_minor` na `Money` bez floatu, zachování `tax_included`; testy pokrývají DTO a MySQL persistence. CI run `46604543327` i lokální `check.bat` (`All active checks passed.`) jsou potvrzeny.
- `[HOTOVO]` **F6-08** Příplatky za volby zákazníka a fail-closed klasifikační brána. F6-08a–F6-08f a g1–g4 jsou dokončeny. Adaptér posuzuje pouze skutečně vybrané hodnoty, ověřuje jejich příslušnost k produktu a odmítá duplicitní/neplatná ID. Kompoziční služba provede Tax klasifikační bránu před zavoláním Pricing kalkulátoru; `UNCLASSIFIED` blokuje automatické pokračování a `COMPOSITE_COMPONENT` vyžaduje ruční posouzení. CI run `47632072685`, lokální `check.bat` i ověření v administraci jsou potvrzeny. Nejde o finální sazební resolver ani právní kvalifikaci; právní aktivace zůstává podmíněna F6-30e-05b.
- `[HOTOVO]` **F6-08d** Typovaná klasifikace vztahu hodnoty zákaznické volby k hlavnímu produktu: `ANCILLARY_TO_MAIN`, `COMPOSITE_COMPONENT`, `INDEPENDENT_SUPPLY`, `UNCLASSIFIED`. Základní produkt je hlavní plnění; role se ukládá u hodnoty volby. Žádné automatické odvozování role z ceny, názvu, povinnosti ani daňové třídy. Výchozí/legacy hodnota je `UNCLASSIFIED`.
- `[HOTOVO]` **F6-08e** Veřejné Catalog DTO/kontrakt a administrační konfigurace role: typované DTO, validace/persistování role, výběr v editoru a zachování při kopii produktu. Uživatel potvrdil lokální migrace, `check.bat` i funkčnost administračního rozhraní.
- `[HOTOVO]` **F6-08f** Oddělení Pricing od vlastnictví daňové klasifikace: Pricing DTO obsahuje pouze cenová data a persistence čte pouze `option_value_price`; přímé čtení `product_option_value` bylo odstraněno. CI `47502553346` i lokální `All active checks passed` jsou potvrzeny. Krok nepřidává migraci ani změnu schématu.
- `[HOTOVO]` **F6-08g1–g2** Typovaný Tax kontrakt a adaptér nad veřejným Catalog API. Tax nezná Catalog implementaci ani jeho tabulky; klasifikace se neodvozuje z ceny, názvu ani povinnosti volby. CI run `47512635466`, lokální migrace, `check.bat` i ověření administrace jsou potvrzeny.
- `[HOTOVO]` **F6-08g3** Adaptér posuzuje jen vybraná ID, odmítá duplicity, neplatná ID a hodnoty cizího produktu. Nevybraná `UNCLASSIFIED` nebo `COMPOSITE_COMPONENT` hodnota neblokuje jinou konfiguraci.
- `[HOTOVO]` **F6-08g4** Kompoziční služba před voláním Pricing vynutí výsledek Tax klasifikace a při `UNCLASSIFIED`/`COMPOSITE_COMPONENT` zastaví tok typovanou výjimkou. Bez sazebního rozhodování.
- `[HOTOVO]` **F6-09** Jednotková cena konfigurace (základ plus příplatky). `ConfiguredUnitPriceCalculator`, `PricingFacade::calculateConfiguredUnitPrice()` a `ConfiguredUnitPriceCalculationService` skládají ceny přes `Money::add()`, vyžadují stejný `MarketContext`, odmítají duplicitní/neplatná ID a záporný nominální součet. Chybějící přesná cena vyvolá `PriceUnavailableException` s typem položky a `MarketContext`; nikdy se nepovažuje za nulu ani `null`. DTO zachovává `taxIncluded` jednotlivých složek; `nominalTotal` není konečná částka k zaplacení. CI run `47515324301` a lokální `check.bat` jsou potvrzeny.
- `[HOTOVO]` **F6-10** Chování při chybějící přesné ceně (chyba, nikdy fallback ani FX): 10a typovaná výjimka, 10b administrační upozornění a 10c bezpečný CS/EN systémový překlad `pricing.price_unavailable` bez interních ID jsou dokončeny. Idempotentní seed `2026-12-06-130000-seed-pricing-missing-price-translations.sql` prošel CI i lokálními migracemi a `check.bat`. Samotné vykreslení zákaznické zprávy patří do budoucí etapy Front UI, nikoliv do F6.
- `[HOTOVO]` **F6-11** Shipping: ceny metod dopravy podle trhu a měny, přesný MarketContext, chybějící cena bez fallbacku/FX, hranice dopravy zdarma a audit změn. F6-11a až F6-11d jsou ověřeny CI i lokálně; integrační test potvrzuje oddělení CZ/EUR a DE/EUR.
  - `[HOTOVO]` **F6-11a** Veřejné `ShippingFacade`, `ShippingMethodPriceReader`, DTO `ShippingMethodPrice` a Nette Explorer query service. `findMethodPrice()` vyžaduje explicitní `MarketContext`, odmítá neaktivní metodu a při chybějící přesné ceně vyvolá `ShippingPriceUnavailableException`. Načítá také `freeFromAmount`. CI run `47640231245` (140 PHPT, migrace obou DB, PHPStan, coding standards a Deptrac) i lokální `check.bat` jsou potvrzeny.
  - `[HOTOVO]` **F6-11b** Veřejný write kontrakt a `ShippingFacade::saveMethodPrice()`, transakční zápis ceny i historie, ověření aktuálního `MarketContext`, aktivního administrátora a role `admin`/`shipping_manager`. Migrace `2026-12-06-140000-shipping-price-write-audit.sql` zakládá append-only historii s tržně-měnovým FK a ochrannými triggery; seed `2026-12-06-150000-shipping-admin-role.sql` přidává roli. CI run `47645707615` (141 PHPT, obě DB migrace, PHPStan, coding standards, Deptrac) a lokální `check.bat` potvrzeny.
  - `[HOTOVO]` **F6-11c** Typované vyhodnocení hranice dopravy zdarma přes `ShippingFacade::evaluateFreeShippingThreshold()`. Explicitní způsobilý součet `Money` se porovnává s hranicí v přesné měně; výsledek rozlišuje `NOT_CONFIGURED`, `NOT_REACHED` a `REACHED`. Testy pokrývají hodnoty pod/na/nad limitem, nenastavenou hranici, záporný součet, nesoulad měny a chybějící cenu. CI run `47647497123` (142 PHPT, obě DB migrace, PHPStan, coding standards a Deptrac) i lokální `check.bat` jsou potvrzeny.
  - `[HOTOVO]` **F6-11d** Integrační hardening izolace trhu/měny: test ověřuje jednu metodu s rozdílnými hranicemi v CZ/EUR a DE/EUR; stejné EUR nesloučí tržní konfiguraci. CI run `47648168462` i lokální `check.bat` uživatelem potvrzeny.
- `[HOTOVO]` **F6-12** Admin: zadání a správa ceníků po měnách. **F6-12a HOTOVO:** administrační stránka variantních cen a zákaznických cenových rozdílů, role, přesný MarketContext, upozornění na chybějící ceny a append-only audit jsou ověřeny CI, lokálně i v prohlížeči. **F6-12b HOTOVO:** `/admin/shipping/prices` spravuje ceny aktivních metod dopravy a hranice dopravy zdarma přes veřejné Shipping/Market API, s odděleným oprávněním, transakčním zápisem a append-only auditem. Šest metod má CS/EN názvy podle admin locale; demo seed dodává ceny CZK/EUR pro CZ trh. CI run `47657481315`, lokální `check.bat` a prohlížečové ověření jsou potvrzeny.

- `[HOTOVO]` **F6-13** Integrační test cen v CZK a EUR: 15 variant a dvě zákaznické volby se ověřují v CZK/EUR na českém trhu; test potvrzuje přesné sestavené částky a odmítnutí cen na DE/EUR bez automatického FX.
- `[HOTOVO]` **F6-14** Pravidlo PHPStan proti `float` u peněz: vlastní pravidlo kontroluje peněžně pojmenované parametry, vlastnosti a návratové typy; pokrývá nullable/union/intersection typy a ponechává nepeněžní názvy (např. `weight`, `taxRate`, `priceFactor`) mimo zákaz. Regresní test `MoneyFloatRule.phpt`; PHPStan kontroluje také samotnou implementaci pravidla.
- `[HOTOVO]` **F6-15** Modul `Inventory`: struktura, `InventoryFacade`
- `[HOTOVO]` **F6-16** Dostupnost varianty: fyzicky skladem, vyprodáno, backorder; nesledované zásoby a chybějící skladový záznam zůstávají odlišné stavy. CI run `47806266184` a lokální `check.bat` potvrzeny.
- `[HOTOVO]` **F6-17** Rezervace skladu: samostatná evidence a životní cyklus, transakční změna `quantity_reserved`, idempotentní uvolnění/expirace, bounded expiry batch a ochrana fyzických zásob při backorder. Migrace `2026-12-07-060000-stock-reservations.sql`; CI i lokální migrace a `check.bat` potvrzeny.
- `[HOTOVO]` **F6-18** Odpis skladu při objednávce: veřejné Inventory API atomicky spotřebuje rezervaci pro konkrétní položku umístěné živé objednávky, ověří variantu a přesné množství, sníží fyzický i rezervovaný stav, uzavře rezervaci jako `consumed` a zapíše `sale` pohyb. Opakování je idempotentní; demo/neumístěné objednávky jsou odmítnuty a prošlá rezervace se pouze uvolní. CI run `47827774789` i lokální migrace aplikační/testovací DB a `check.bat` potvrzeny. Objednávkový workflow a jeho napojení zůstávají ve F9.
- `[HOTOVO]` **F6-19** Úplná evidence ostatních pohybů skladu: veřejné `receiveStock()`, `returnStock()`, `adjustStock()`; atomická změna fyzického množství a append-only `stock_movement`; korekce nesmí zasáhnout rezervované množství. Prodejní `sale` zůstává výhradně ve spotřebě rezervace F6-18. Migrace `2026-12-07-080000-stock-movement-append-only.sql`; CI i lokální migrace a `check.bat` potvrzeny.
- `[HOTOVO]` **F6-20** Souběh rezervací posledního kusu: existující `SELECT ... FOR UPDATE` ochrana ověřena dvěma nezávislými DB spojeními; druhá rezervace je po commitu první odmítnuta. Test `StockReservationConcurrencyIntegration.phpt`; CI run `47998892655` (152 PHPT, PHPStan, coding standards, Deptrac) i lokální `check.bat` potvrzeny. Bez změny produkční logiky a schématu.
- `[HOTOVO]` **F6-21** Události `StockLow` a `OutOfStock`: per-variant limit `low_stock_threshold`, přechodové doménové události při pohybu/rezervaci/změně limitu; backorder nevytváří falešnou událost `OutOfStock`. Migrace `2026-12-08-090000-stock-low-threshold.sql`; CI run `48002786401` (153 PHPT) a lokální migrace i `check.bat` potvrzeny.
- `[HOTOVO]` **F6-22** Admin sklad: přehled zásob a historie pohybů přes veřejné Inventory read API; příjem, vratka a korekce přes `InventoryFacade`; role `inventory_viewer`/`inventory_manager`/`admin`; audit autora manuálních pohybů; CS/EN překlady; bez ručního `sale`. Ověřeno CI runem `48245860769` (158 PHPT, 1 záměrný skip) i lokálním `check.bat` a kontrolou v prohlížeči.
- `[HOTOVO]` **F6-23** Testy rezervace a odpisu: validace vstupů a přesnost množství, odmítnutí spotřeby pro demo/neumístěnou objednávku bez změny skladu; CI run `48252106790` a lokální `check.bat` potvrzeny
- `[HOTOVO]` **F6-24** Audit textů modulů (cs, en): ověřeno pokrytí Tax/Pricing/Inventory a opraveno vlastnictví samostatné administrační stránky Inventory. Presenter i formuláře používají `TranslationDomain::Admin`; dopředná migrace přesunula `inventory.*` z `catalog_message_translation` do `admin_message_translation` včetně všech překladových metadat. Tax zůstává v Admin, Pricing v Catalog (součást editoru produktu).
- `[HOTOVO]` **F6-25** Dokumentace modulů Tax, Pricing, Inventory:
- `[HOTOVO]` **F6-26** Pricing: zápis `variant_price_history` při každé změně ceny (včetně zdroje změny). Pokryto F6-12a: append-only historie eviduje autora, zdroj `manual` a poznámku; identický zápis historii neduplikuje.
- `[ROZDĚLÁNO]` **F6-27** Pricing: referenční cena při oznámení slevy pro CZ/DE – rozděleno do tří navazujících částí:
  1. **F6-27a – právní a doménový kontrakt:** ověřit aktuální EU/ČR/DE znění a výjimky; určit, co je oznámení slevy, individuální versus veřejná nabídka, nové zboží a nepřerušené postupné slevy; uzavřít identitu ceny (trh, měna, kanál, varianta/konfigurace) a požadavky na doložitelnost. Bez právně neověřených předpokladů.
  2. **F6-27b – výpočet a historická cena:** navrhnout a implementovat přesný read model nejnižší celkové spotřebitelské ceny v referenčním období. Zahrnout cenu účinnou již na začátku okna, historickou daňovou složku a pravidla pro nové zboží/postupné slevy. Rozhodnout, zda je nutné doplnit historii nebo snapshoty; nesmí se použít pouhé `MIN()` nad změnami uvnitř okna.
  3. **F6-27c – napojení na oznámení slevy:** napojit referenční cenu na skutečný mechanismus veřejné slevy/kampaně a její zobrazení; zachovat auditovatelnost a správné rozlišení individuálních nabídek. Pokud promo workflow nebude v tomto milníku existovat, připravit a zdokumentovat bezpečný kontrakt bez předstírání hotové integrace.
  - **F6-27a HOTOVO:** uživatel schválil doménový kontrakt a byl přijat `docs/adr/ADR-0003-reference-price-and-configurations.md`. Rozhodnutí pokrývá veřejné versus skutečně individuální nabídky, trh/měnu/kanál, pevné volby, parametrické konfigurace s verzovaným vzorcem, historickou daň a fail-closed stavy. Technická identita konfigurace se nevydává za právní definici výrobku; neověřené tržní/sortimentní případy vyžadují ruční posouzení. Rozhodnutí je propsáno do kapitoly 17 `docs/ZAMER.md` a Pricing README rev. 3.20. Bez změny kódu a schématu.
  - **F6-27b ROZDĚLÁNO – implementace a CI HOTOVO, čeká lokální ověření:** Catalog přidává append-only \`product_variant_availability_history\` s baseline pouze od okamžiku migrace a databázovými triggery pro vložení varianty/změnu stavu produktu. Pricing čte poslední cenu před začátkem okna i všechny změny v období a sloučí časovou osu cen a dostupnosti. \`ReferencePriceResult\` vrací \`AUTOMATIC\` / \`MANUAL_REVIEW\` / \`REJECTED\`, trh, měnu, kanál \`storefront\`, kanonická ID pevných voleb, verzi \`fixed-option-deltas-v1\` a ID důkazních historických záznamů. Automatika je povolena jen pro úplné gross složky; netto, neúplná historie a parametry/individuální ceny bez verzovaného modelu vyžadují ruční posouzení. CI run \`48289834080\` prošel (161 PHPT, 1 záměrný skip, migrace obou DB, PHPStan, coding standards, Deptrac); lokální migrace a \`check.bat\` čekají.
  - **F6-27c HOTOVO – bezpečný kontrakt, bez předstírané integrace:** samostatný promo/kampaňový workflow v projektu neexistuje. Veřejný kontrakt \`PricingFacade::calculateLowestReferencePrice()\` je připraven pro budoucí kampaně; veřejné oznámení slevy a zákaznické zobrazení zatím nejsou podporovány.
  - Prvotní právní audit vycházel z EU čl. 6a směrnice 98/6/ES a pokynů Komise 2021/C 526/02, českého § 12a zákona č. 634/1992 Sb. a německého § 11 PAngV. Konkrétní právní aktivace stále vyžaduje odborné ověření. Po dokončení F6-27 následují F6-28 „Úklid a zkrášlení“ a F6-29 – společný přehled cen a skladu jednoduchých produktů.
- `[ROZDĚLÁNO]` **F6-28** Milník „Úklid a zkrášlení“ po F6: audit a sjednocení Latte, CSS/SCSS, JavaScriptu, cenových a skladových administračních workflow, UX a responzivity; úplné opakování automatických kontrol. Testy a jejich migrace používají výhradně `argomi_bestshop_test`; Nette i Nextras DBAL sdílejí účet `argomi_app`, který má na vývojové DB pouze CRUD a na testovací DB plná oprávnění. Reset před každým během maže pouze objekty testovací DB, obnovuje AUTO_INCREMENT a aplikuje migrace od začátku. Nové lokální a CI nastavení čeká na ověření. Poté následuje vizuální a kódový úklid.
- `[PLÁN]` **F6-29** Admin: společný přehled cen a skladové dostupnosti variant jednoduchých produktů bez variantních os; zobrazení a správa cen v aktivních měnách a množství skladem bez nutnosti otevírat variantní matici.
- `[HOTOVO]` **F6-30a** Doménový model `SalesMarket`, `Currency`, `TaxProfile` a `TaxContext`: hranice agregátů, odpovědnosti modulů, životní cyklus trhu a bezpečné chování při neúplné/nejednoznačné daňové konfiguraci. Zahrnout schválené pravidlo, že měna neurčuje daňovou jurisdikci a český trh může používat CZK i EUR s českým daňovým profilem.
- `[HOTOVO]` **F6-30b** Databázový návrh trhů, povolených měn a daňových profilů: uzavřeny kardinality, složené FK/PK, unikátní klíče, indexové prefixy, generated UNIQUE klíč výchozí měny, transakční aktivace/publikace a append-only historie registrací. Citlivé identifikátory a TaxContext navazují ve F6-30e; explicitní legacy mapování ve F6-30d. Bez migrací.
- `[HOTOVO]` **F6-30c** Databázový návrh ceníků podle trhu a měny: uzavřeny cílové unikátní klíče pro variant_price, variant_price_history, option_value_price a shipping_method_price, složené FK na povolenou měnu trhu, potřebné indexy a vazby cart/shop_order. Historie cen zůstává append-only; žádné kurzové přepočty ani sdílení cen mezi trhy.
- `[HOTOVO]` **F6-30d** Migrační plán a dopředné migrace: trhy CZ/DE, explicitní legacy backfill, Market context read API, Pricing read API, audit a úprava všech nalezených aplikačních zápisů i testovacích fixture. Migrace `2026-12-03-080000-enforce-sales-market-commerce-identity.sql` vynucuje NOT NULL ve všech šesti obchodních tabulkách a tržní unikátní klíče ve čtyřech cenových tabulkách. CI, lokální migrace i `check.bat` uživatelem potvrzeny. Další budoucí zápisové use-cases musí vyžadovat explicitní Market context.
- `[HOTOVO]` **F6-30d-03a** Základní Market context API: `MarketFacade::resolveContext()`, `MarketContextReader`, neměnný `MarketContext`, kontrola aktivního trhu a povolené měny, Market DI extension/Bootstrap registrace a MySQL integrační testy. CI run `47055755294` prošel včetně Deptracu; lokální ověření bylo následně potvrzeno v rámci kompletního F6-30d.
- `[HOTOVO]` **F6-30d-03b** Zapojení `MarketContext` do Pricing read API: `VariantPriceReader` a `CustomerOptionPriceReader` nyní přijímají explicitní kontext, oba dotazy filtrují `sales_market_id + currency` a DTO nesou `salesMarketId`. Testy ověřují izolaci CZ/EUR a DE/EUR. CI run `47056965041` prošel; lokální kontroly byly následně potvrzeny v rámci kompletního F6-30d.
- `[HOTOVO]` **F6-30d-03c** Audit a migrace cenových zápisů: aktuální audit našel kopírování cen v `DatabaseProductLifecycleRepository`; kopie variantních cen i příplatků nyní zachovávají `sales_market_id`. Testy ověřují kopii CZ/EUR a filtrování demo cen podle trhu. Samostatné Pricing/Shipping/Cart/Orders write use-cases zatím neexistují; při jejich zavedení budou povinně přijímat Market context. CI run `47057679691` prošel; lokální `check.bat` bylo potvrzeno. Následné F6-30d-04 dokončilo audit a vynucení databázových invariantů.
- `[HOTOVO]` **F6-30d-04** Vynucení databázových invariantů: nová dopředná migrace mění `sales_market_id` na NOT NULL ve všech šesti obchodních tabulkách a zavádí tržně/měnově specifické unikátní klíče pro variantní ceny, historii, zákaznické příplatky a dopravu. Integrační test ověřuje povinnost trhu a přesné sloupce indexů. CI, lokální migrace a `check.bat` jsou potvrzeny.
- `[ROZDĚLÁNO]` **F6-30e** Daňový profil a `TaxContext`: registrace, režimy, ověřovací stavy, rozhodné datum, místo plnění, typ plnění a zákaznický status; explicitně vymezit podporované a odmítané scénáře. Zahrnout složená/vedlejší plnění, aniž by se každá cenová složka automaticky považovala za samostatné plnění. Návrhová specifikace je vedena v `docs/TAX-CONTEXT.md`; profilové/registration/admin základy jsou implementovány, plný TaxContext resolver a právně schválené konfigurace zůstávají otevřené.
  - `[HOTOVO]` **F6-30e-01** Návrh neměnného `TaxContext`, typovaných vstupních hodnot, výsledků `TaxResolution` a validačních invariantů; kontrakt, důkazní vstupy, bezpečné výsledky a validační invarianty jsou popsány v `docs/TAX-CONTEXT.md`. Rozhodovací matice je samostatný navazující krok F6-30e-02.
  - `[HOTOVO]` **F6-30e-02** První rozhodovací matice domácího B2C, přeshraničního B2C/OSS a podporovaného B2B včetně bezpečných odmítnutí. Výslovně odděluje určení místa zdanění od OSS reportingu, požaduje úplné podklady pro limit 10 000 EUR a ověřené DIČ i další důkazy pro B2B osvobození. Právní správnost scénářů ještě vyžaduje odborné ověření ve F6-30e-05.
   - `[HOTOVO]` **F6-30e-03** Návrhová specifikace životního cyklu `TaxProfileVersion`, registrací a append-only historie ověření; definována ochrana DIČ/registrací pomocí libsodium AEAD, odděleného HMAC blind indexu, verzování a rotace klíčů, redakce logů a omezených oprávnění. Implementační podkroky F6-30e-03a (log redakce), 03b (AEAD/HMAC primitiva) a 03c (environment key provider/factory) jsou ověřené. F6-30e-03d (transakční persistence a detekce duplicit napříč dostupnými HMAC verzemi) je HOTOVO; CI run `47282396746` prošel a uživatel potvrdil lokální `All active checks passed`. Composer `ext-sodium` je nyní vyžadováno v runtime. F6-30e-03e (auditované oprávněné reveal API) je HOTOVO po CI i lokálním ověření; F6-30e-03f (řízený HMAC reindex) je HOTOVO po CI i lokálním ověření. Podrobnosti v `docs/TAX-CONTEXT.md`.
  - `[HOTOVO]` **F6-30e-03a** Implementace redakce citlivých daňových identifikátorů v SensitiveDataProcessor: VAT/DIČ, tax ID, TIN, registrační čísla a EORI vnořeně, v camelCase/prefix variantách i v explicitních key=value log zprávách. Testy rozšířeny; CI run `47102127709` prošel (116 PHPT, PHPStan, CS-Fixer, Deptrac); následně potvrzeno uživatelem `All active checks passed`. DB/DI a produkční oprávněné reveal zůstávají otevřené.
  - `[HOTOVO]` **F6-30e-03b** Kryptografický základ: XChaCha20-Poly1305-IETF s náhodným nonce a AAD na PublicId/schéma/zemi, samostatný verzovaný HMAC-SHA-256 blind index, fail-closed ověření AEAD/HMAC a podpora starších klíčových verzí. Testy pokrývají rotaci, tampering, AAD a délkové hranice. CI run `47103293295` prošel (117 PHPT, PHPStan, CS-Fixer, Deptrac). Bez DB persistence a permissioned reveal API; Composer požadavek `ext-sodium` byl následně doplněn.
  - `[HOTOVO]` **F6-30e-03c** Versioned `TaxRegistrationKeyRing`, `EnvironmentTaxRegistrationKeyProvider` (JSON/Base64 mapy, fail-closed validace) a `TaxRegistrationIdentifierProtectorFactory`; provider explicitně registrován v DI, factory lazy. Testy pokrývají klíče/verze, chybějící proměnné, neplatný JSON/Base64, délku i aktivní verzi. CI run `47279623961` i lokální migrace a `check.bat` uživatelem potvrzeny. Otevřené navazující části: DB persistence registrací, auditované reveal a HMAC reindex. Composer požadavek `ext-sodium` byl následně doplněn.
   - `[HOTOVO]` **F6-30e-03d** Transakční persistence registrací přes Nette Database Explorer; veřejný writer vrací pouze metadata DTO bez plaintextu. Zápis ukládá AEAD ciphertext, nonce, verze klíčů a HMAC blind index. Duplicity se kontrolují přes všechny verze HMAC klíče v key ringu; unikátní DB index chrání souběžné zápisy se stejnou aktivní verzí. Integrační test ověřuje uložení a detekci duplicity po rotaci. Rotace vyžaduje koordinovanou aktivní HMAC verzi napříč instancemi; plný reindex zůstává samostatný krok. CI run `47282396746` prošel (120 PHPT, migrace, PHPStan, CS-Fixer a Deptrac); uživatel potvrdil lokální `All active checks passed`.
  - `[HOTOVO]` **F6-30e-03e** Auditované odhalení identifikátoru: samostatná role `tax_identifier_revealer`, typovaný účel přístupu, aktér odvozený z autentizované identity, opětovná kontrola aktivního účtu a aktuálního přiřazení role, ověření AEAD/HMAC a append-only auditní záznam atomicky potvrzený před vrácením plaintextu. Audit neobsahuje žádnou podobu identifikátoru ani volný text. Integrační test pokrývá oprávněný přístup, odebrání role po přihlášení a zákaz UPDATE/DELETE. CI run `47364884572` i lokální `check.bat` uživatelem potvrzeny. UI zůstává mimo tento podkrok.
  - `[HOTOVO]` **F6-30e-03f** Řízený HMAC blind-index reindex při rotaci: dávkové, opakovatelné a obnovitelné zpracování přes `tax:registration:reindex-blind-index`; každá registrace se převádí samostatnou transakcí po ověření AEAD/HMAC. Databáze povolí změnu indexu a jeho verze pouze s novou append-only auditní událostí a vazbou na konkrétní registraci. Optimistická podmínka a řádkový zámek chrání souběžné workery; kolize nové unikátní verze zastaví dávku fail-closed. Ciphertext, nonce a verze šifrovacího klíče zůstávají beze změny. CI run `47375040991` prošel (94 SQL, 131 PHPT, migrace, PHPStan, CS-Fixer, Deptrac); uživatel následně potvrdil lokální migrace i `check.bat`: `All active checks passed`. Starý HMAC klíč se nesmí vyřadit, dokud příkaz neukáže nulový počet zbývajících registrací mimo aktivní verzi.
  - `[HOTOVO]` **F6-30e-04** Návrhová specifikace rozhodného data, agregace limitu 10 000 EUR na úrovni prodávajícího a evidence volby cílového zdanění. Rozlišuje započitatelné TBE služby a intrakomunitární prodej zboží odeslaného ze státu usazení, vylučuje zásoby z jiných členských států a vyžaduje úplné externí podklady. Zohledňuje změnu článku 59c VAT Directive od 1. 1. 2027: registrace Union OSS se považuje za uplatnění volby cílového zdanění. Pravidla jsou účinně verzována; podrobnosti v `docs/TAX-CONTEXT.md`.
  - `[HOTOVO]` **F6-30e-05a** Interní právní rešerše ČR/DE/EU pro první podporovaný model ArgoMi: uzavřena decision matrix domácího B2C, přeshraničního B2C/OSS a podporovaného B2B; ověřeny tax point/OSS timing, limit 10 000 EUR, B2B důkazy, platformní usnadnění a přechod call-off stock. Oficiální prameny a omezení jsou v `docs/TAX-CONTEXT.md` a `docs/TAX-SOURCE-REGISTER.md`. Bez PHP/DB.
  - `[ROZDĚLÁNO]` **F6-30e-05b** Legislativní watch a závěrečné porovnání účinných národních předpisů ČR/DE před implementací/produkční aktivací pravidel 2027. Český tisk 218 není k 5. 12. 2026 schválen: v oficiálním návrhu pořadu 37. schůze je bodem 8 druhých čtení; schůze byla přerušena do 15. 12. 2026. Německý JStG 2026 přijal Bundestag 12. 11., ale Bundesrat-Drucksache 693/26 čeká na další krok do 18. 12. 2026 a následné vyhlášení. Čl. 14 bod 8 navrhuje od 1. 1. 2027 vyloučit § 20 UStG pro § 18i/§ 18j OSS. Závěrečné porovnání účinných národních předpisů proto zůstává otevřené; externí stanovisko poradce není podmínkou.
  - Pravidla Union/Non-Union OSS od 1. 1. 2027: podle čl. 66 odst. 2 se nepoužije národní cash-accounting odchylka; rozhodují čl. 63/65. Německý návrh čl. 14 bod 8 výslovně vylučuje § 20 Istversteuerung pro § 18j/§ 18i, ale čeká na vyhlášení. Nejednoznačné scénáře zůstávají blokované/ručně posuzované. Bez DB a PHP.
- `[ROZDĚLÁNO]` **F6-30f** Neměnný daňový snapshot objednávky a rozpad daně. Vlastníkem uloženého snapshotu je Orders, Tax dodává výsledek přes veřejné API. Historické objednávky bez vstupních důkazů se označí LEGACY_UNAVAILABLE a nikdy se zpětně nepřepočítají.
  - `[HOTOVO]` **F6-30f-01** Návrhový kontrakt hlavičkového TaxContext/TaxResolution snapshotu, kanonického hashe, komponentního daňového rozpadu, přechodu legacy objednávek a invariantů při uzavření. Podrobnosti docs/TAX-CONTEXT.md kap. 15.
  - `[HOTOVO]` **F6-30f-02** Dopředná DB migrace `2026-12-03-100000-order-tax-snapshot.sql` přidává stav a payload snapshotu na `shop_order`, tabulku `shop_order_tax_component`, složené FK zdrojů a ochranné triggery. CI i lokální aplikační/testovací migrace a `check.bat` prošly.
  - `[HOTOVO]` **F6-30f-03** MySQL integrační testy pro úplnost při uzavření, součty komponent, vazby na položky/úpravy, legacy stav a neměnnost po uzavření. CI run `47090704564` ověřil 114 PHPT, PHPStan, CS-Fixer a Deptrac.
  - `[HOTOVO]` **F6-30f-04** Stabilní kontrakt Tax snapshotu pro budoucí Orders orchestrace. DTO komponenty a agregátu, obecný typ zdroje, ULID skupiny plnění, SQL délkové limity, integerové invarianty, bezpečný payload, povinný UTC čas vytvoření, kanonický JSON a SHA-256 jsou implementovány; CI run `47279623961` i lokální `check.bat` uživatelem potvrzeny. Orders je zatím prázdná modulová kostra; transakční ukládání snapshotu a Orders README se doplní v etapě F9, až vznikne skutečná objednávková orchestrace.
- `[ROZDĚLÁNO]` **F6-30g** Veřejná API, fasády, persistence a validační pravidla mezi `Tax`, `Pricing`, `Catalog`, `Cart` a `Orders`; respektovat Deptrac a vlastnictví modulů. `Cart` a `Orders` jsou zatím prázdné kostry, proto se jejich orchestrace odloží do F7/F9; nyní se připravují bezpečné Tax kontrakty pro dostupné moduly.
  - `[HOTOVO]` **F6-30g-01** Bezpečné read API přiřazených registrací: `TaxProfileRegistrationReader`, `TaxProfileRegistration` DTO, enumy účelu a stavu, napojení do `TaxFacade::findProfileRegistrations(MarketContext, profileCode, versionNo)`. Interní databázová ID zůstávají uvnitř Tax. Integrační test ověřuje metadata a zákaz úniku plaintextu; CI run `47287288532` prošel (121 PHPT, migrace, PHPStan, CS-Fixer, Deptrac) a uživatel následně potvrdil lokální migrace i `check.bat`: `All active checks passed`.
  - `[HOTOVO]` **F6-30g-02** Bezpečné čtení jediné účinné publikované verze profilu podle `MarketContext + scenarioCode + effectiveDate`. Čte pouze publikované verze, konec intervalu odvozuje od následující publikované verze; vypnutá novější verze nesmí způsobit návrat ke starší aktivní verzi. Více profilů pro stejný trh/scénář je chyba konfigurace. Integrační testy pokrývají hranici intervalu, draft, vypnutí a nejednoznačnost; CI `47289846303` i lokální `check.bat` prošly.
- `[HOTOVO]` **F6-30g** Veřejná API, fasády, persistence a validační pravidla mezi Tax/Pricing/Catalog/Cart/Orders. Cart a Orders orchestrace zůstává odložena do F7/F9.
- `[ROZDĚLÁNO]` **F6-30h** Administrační konfigurace trhu a daňových profilů. Rozsah rozdělen:
  - `[HOTOVO]` **F6-30h-01** Bezpečný read model profilů a verzí pro zvolený `MarketContext`; `TaxFacade::findProfileOverviews()` vrací pouze veřejné kódy, název, stav, účinnost, důvod a čas publikace. CI run `47291845883` prošel a uživatel potvrdil lokální `check.bat`: `All active checks passed`.
  - `[HOTOVO]` **F6-30h-02** Transakční vytváření prvního konceptu profilu, dalších verzí a editace pouze konceptů přes `TaxFacade`; validace stabilních kódů/scénářů, názvu, data účinnosti a důvodu změny. DB unikátní klíč vynucuje jeden profil na trh/scénář. CI run `47295335126` prošel (85 migrací na obou DB, 124 PHPT, PHPStan, CS-Fixer, Deptrac) a uživatel potvrdil lokální `check.bat`: `All active checks passed`.
  - `[HOTOVO]` **F6-30h-03** Přiřazení/odebrání registrací ke konceptu přes veřejný ULID a typovaný `TaxRegistrationUsage`; transakční persistence, bezpečná metadata a test duplicit/chybějících vazeb. CI run `47297551791` i lokální `check.bat` uživatelem potvrzeny.
  - `[HOTOVO]` **F6-30h-04** Publikační validační brána a typovaný katalog pravidel: šest relačních tabulek pro katalog jurisdikcí, režimů, neměnné verzované sady pravidel scénářů a jejich vazby na jurisdikce, režimy a povinné registrační role. Publikovaná verze profilu připíná přesnou sadu pravidel; validátor kontroluje úplnost, kompatibilitu a ověření/platnost registrací a fail-closed odmítá chybějící či nepodporované konfigurace. Žádné právní hodnoty nejsou seedovány odhadem; katalog čeká na odborně ověřená data. CI `47498802037` i lokální `check.bat` uživatelem potvrzeny.
  - `[HOTOVO]` **F6-30h-05** Append-only publikace verzí; potvrzení oprávněného správce a ochrana proti souběžné změně.
  - `[HOTOVO]` **F6-30h-06** Append-only auditní stopa změn konceptů, přiřazení/odebrání registrací a publikací; bezpečný payload bez plaintextu, ciphertextu, nonce a blind indexu. Události jsou atomické s doménovou změnou, databázové triggery zakazují UPDATE/DELETE. CI i lokální `check.bat` uživatelem potvrzeny.
  - **F6-30h-07** Administrační workflow, oprávnění, překlady a ověření:
    - `[HOTOVO]` **07-01** Základ administračního přehledu profilů/verzí, výběr trhu a měny, rozlišení čtení/správy přes `tax_viewer`/`tax_manager`/`admin`; CI a lokální kontroly potvrzeny.
    - `[HOTOVO]` **07-02** Vytvoření profilu, vytvoření další verze a editace pouze konceptu; oprava inicializace MarketContext při POST formulářích. Uživatel ověřil v prohlížeči vytvoření profilu, zachování v1 při vytvoření v2 a uložení úprav v2 po obnovení stránky. Publikovanou verzi zatím záměrně netestujeme aktivací profilu, protože chybí typovaný katalog pravidel; databázová neměnnost publikovaných verzí je již kryta testy.
    - `[HOTOVO]` **07-03** Správa přiřazení registrací z administračního rozhraní a důvěryhodná identita auditního aktéra. Bezpečný katalog registrací vrací pouze veřejná metadata; UI podporuje výběr registrace/účelu a odebrání vazby, konflikty převádí na veřejné hlášky a audit zapisuje `actor_type=ADMIN` s FK na konkrétní aktivní účet. CS/EN seed `2026-12-04-170000-seed-tax-registration-assignment-ui.sql`. CI run `47355800541` prošel (129 PHPT, PHPStan, CS-Fixer, Deptrac); uživatel potvrdil migrace, `check.bat` i funkčnost v prohlížeči. Prázdný výběr registrací je očekávaný, protože zatím nejsou založeny žádné skutečné registrace; falešná DIČ se nevytvářejí.
  - Daňové scénáře ČR/DE/EU zůstávají podmíněny finálním porovnáním účinných právních předpisů pro cílová data; návrhy zákonů nejsou aktivní konfigurací.
### F7: Cart
_Košík jako doménový objekt, ceny přes Pricing a Tax._ Hotovo 0 z 16 kroků.

- `[PLÁN]` **F7-01** Modul `Cart`: struktura, `CartFacade`
- `[PLÁN]` **F7-02** Doména: `Cart`, `CartItem`, volby položky
- `[PLÁN]` **F7-03** Košík hosta (veřejné ID v bezpečné cookie)
- `[PLÁN]` **F7-04** Přidání, změna množství, odebrání položky
- `[PLÁN]` **F7-05** Validace: varianta existuje, je aktivní a skladem, povinné volby vyplněny
- `[PLÁN]` **F7-06** Slučování stejných položek (varianta a volby)
- `[PLÁN]` **F7-07** Přepočet cen a součtů přes Pricing a Tax
- `[PLÁN]` **F7-08** Měna a jazyk košíku (změna měny znamená nový výpočet)
- `[PLÁN]` **F7-09** Sloučení košíku hosta po přihlášení
- `[PLÁN]` **F7-10** Vypršení košíků a úklid (příkaz)
- `[PLÁN]` **F7-11** Ukazatel „do dopravy zdarma zbývá“ (první pobídka v jádru)
- `[PLÁN]` **F7-12** Události košíku
- `[PLÁN]` **F7-13** Texty (cs, en)
- `[PLÁN]` **F7-14** Jednotkové a integrační testy
- `[PLÁN]` **F7-15** Bezpečnost: CSRF u změn, omezení množství
- `[PLÁN]` **F7-16** Dokumentace modulu

### F8: Zákazníci a administrátoři

_Dvě oddělené identity: zákazník na frontu a administrátor v administraci._ Hotovo 1 z 21 kroků; 1 rozpracováno; 19 plánováno.

- `[PLÁN]` **F8-01** Modul `Customer`: struktura, `CustomerFacade`
- `[PLÁN]` **F8-02** Registrace zákazníka s ověřením e-mailu
- `[PLÁN]` **F8-03** Hashování hesel (`Nette\Security\Passwords`) a přehashování
- `[PLÁN]` **F8-04** Přihlášení, odhlášení, zapamatování
- `[PLÁN]` **F8-05** Omezení počtu pokusů o přihlášení
- `[PLÁN]` **F8-06** Obnova hesla (jednorázový token s expirací)
- `[PLÁN]` **F8-07** Správa adres zákazníka
- `[PLÁN]` **F8-08** Preferovaný jazyk zákazníka
- `[PLÁN]` **F8-09** Přehled objednávek v účtu (čte Orders přes API)
- `[PLÁN]` **F8-10** GDPR: export dat a anonymizace účtu
- `[HOTOVO]` **F8-11** Modul `Identity` – základ administrátorských identit oddělený od zákaznických účtů. Checklist splněn:
  - `[HOTOVO]` DB struktura `admin_user`, `admin_role`, `admin_user_role` a FK/indexy.
  - `[HOTOVO]` Idempotentní seed základních rolí (`admin`, `catalog_viewer`, `catalog_manager`, `translation_manager`); žádný výchozí administrátorský účet ani heslo.
  - `[HOTOVO]` `AdminAccountCredentials` DTO, `AdminAuthenticationRepository` (načítání účtu a rolí, záznam posledního přihlášení) a `AdminAuthenticator` (hash verification, kontrola active/disabled, generická chyba, dummy hash pro neznámý/neaktivní účet).
  - `[HOTOVO]` Explicitní DI registrace autentizátoru a integrační test schématu i autentizace; CI a lokální kontrola potvrzeny.
  - `[HOTOVO]` Modul README popisuje skutečný stav, role, bezpečnostní hranice a nedokončené části.
- `[HOTOVO]` **F8-12** Základní přihlášení administrátora a oddělená session/cookie. Checklist splněn: login `/admin/login` s presenterem `App\UI\Admin\Identity\Login\LoginPresenter`; serverová ochrana všech aktuálních chráněných admin presenterů přes `AdminAccessTrait`; POST logout s CSRF; oddělené PHP session names, cookies a fyzická úložiště; regenerace session ID; 30minutová posuvná expirace; CLI provisioning prvního administrátora bez seedovaného účtu/hesla. GitHub Actions runy `45011639290` a `45012311688` prošly, uživatel potvrdil funkční HTTP login/logout, funkční editaci kategorií a úspěšné lokální testy. Kompletní ACL/RBAC, 2FA, throttling/lockout, audit, správa účtů/rolí v UI, obnova hesla a pokročilá session politika zůstávají mimo tento krok.
- `[PLÁN]` **F8-13** Role a oprávnění (ACL), seznam oprávnění po modulech
- `[PLÁN]` **F8-14** Dvoufaktorové ověření pro všechny administrátorské účty
- `[PLÁN]` **F8-15** Audit přihlášení a změn v administraci
- `[PLÁN]` **F8-16** Politika session (regenerace ID, časové limity, SameSite, Secure, HttpOnly)
- `[PLÁN]` **F8-17** Admin: správa uživatelů a rolí
- `[PLÁN]` **F8-18** Texty (cs, en)
- `[PLÁN]` **F8-19** Testy autentizace a oprávnění
- `[PLÁN]` **F8-20** Ruční bezpečnostní kontrola přihlášení
- `[PLÁN]` **F8-21** Dokumentace

### F9: Orders a Checkout

_Objednávka jako snímek, stavový automat, průchod pokladnou._ Hotovo 0 z 27 kroků.

- `[PLÁN]` **F9-01** Modul `Orders`: struktura, `OrdersFacade`
- `[PLÁN]` **F9-02** Doména: `Order`, `OrderItem` jako snímek
- `[PLÁN]` **F9-03** Stavový automat objednávky (stavy, přechody, zakázané přechody)
- `[PLÁN]` **F9-04** Záznam každé změny stavu do historie
- `[PLÁN]` **F9-05** Vytvoření objednávky z košíku (snímek názvů, cen, sazeb, voleb, adres)
- `[PLÁN]` **F9-06** Rozpočet základní ceny a příplatků (`base_unit_price_minor`, `options_unit_total_minor`)
- `[PLÁN]` **F9-07** Generování čísla objednávky (unikátní, odolné proti souběhu)
- `[PLÁN]` **F9-08** Události `OrderPlaced`, `OrderPaid`, `OrderCancelled`
- `[PLÁN]` **F9-09** Zrušení objednávky a uvolnění rezervace skladu
- `[PLÁN]` **F9-10** Poznámky zákazníka a interní komentáře
- `[PLÁN]` **F9-11** Admin: seznam a detail objednávky, změna stavu
- `[PLÁN]` **F9-12** Testy stavového automatu a snímku (změna katalogu nemění starou objednávku)
- `[PLÁN]` **F9-13** Překlad názvů stavů v databázi
- `[PLÁN]` **F9-14** Texty (cs, en)
- `[PLÁN]` **F9-15** Modul `Checkout`: struktura, `CheckoutFacade`
- `[PLÁN]` **F9-16** Průchod pokladnou: kontakt, adresy, doprava, platba, shrnutí
- `[PLÁN]` **F9-17** Host a přihlášený zákazník
- `[PLÁN]` **F9-18** Výběr dopravy a platby podle měny, zakázané kombinace
- `[PLÁN]` **F9-19** Souhlasy (obchodní podmínky, zpracování údajů) se záznamem času a verze
- `[PLÁN]` **F9-20** Přepočet před odesláním a kontrola dostupnosti
- `[PLÁN]` **F9-21** Ochrana proti dvojímu odeslání (idempotence)
- `[PLÁN]` **F9-22** Dokončení: objednávka a rezervace skladu v jedné transakci
- `[PLÁN]` **F9-23** Děkovací stránka a veřejný odkaz na objednávku (ULID)
- `[PLÁN]` **F9-24** Bezpečnost: CSRF, validace, omezení rychlosti
- `[PLÁN]` **F9-25** Testy pokladny pro CZK i EUR a cs i en
- `[PLÁN]` **F9-26** Dokumentace modulů
- `[PLÁN]` **F9-27** Orders: `shop_order_adjustment` pro dopravu, poplatky a slevy a pravidlo znamének

### F10: Shipping, Payments, Mailing

_Rozhraní pro dopravu a platby, e-maily s Latte šablonami v repozitáři._ Hotovo 0 z 24 kroků.

- `[PLÁN]` **F10-01** Modul `Shipping`: struktura, `ShippingFacade`
- `[PLÁN]` **F10-02** Rozhraní `ShippingProvider` (cena, dostupnost, omezení)
- `[PLÁN]` **F10-03** Implementace: osobní odběr, výdejní místo, kurýr
- `[PLÁN]` **F10-04** Ceny po měnách a doprava zdarma od částky
- `[PLÁN]` **F10-05** Váha a rozměry z variant (příprava na vlnu 3)
- `[PLÁN]` **F10-06** Admin: správa způsobů dopravy a cen
- `[PLÁN]` **F10-07** Testy dopravy
- `[PLÁN]` **F10-08** Modul `Payments`: struktura, `PaymentsFacade`
- `[PLÁN]` **F10-09** Rozhraní `PaymentGateway` (zahájení, potvrzení, vrácení)
- `[PLÁN]` **F10-10** Implementace: bankovní převod
- `[PLÁN]` **F10-11** Implementace: dobírka
- `[PLÁN]` **F10-12** Implementace: karetní brána (výběr poskytovatele, např. GoPay nebo Comgate)
- `[PLÁN]` **F10-13** Webhooky: ověření podpisu, idempotence, logování
- `[PLÁN]` **F10-14** Kontrola, že se data karty nikdy neukládají
- `[PLÁN]` **F10-15** Stav platby a vazba na stav objednávky
- `[PLÁN]` **F10-16** Admin: správa platebních metod
- `[PLÁN]` **F10-17** Testy plateb (simulovaná brána)
- `[PLÁN]` **F10-18** Modul `Mailing`: odesílání, fronta, opakování
- `[PLÁN]` **F10-19** Latte šablony e-mailů v repozitáři; překládaný obsah oddělit od šablonovací logiky
- `[PLÁN]` **F10-20** E-maily: potvrzení objednávky, platba přijata, odesláno
- `[PLÁN]` **F10-21** Bezpečnost: escapování proměnných v šablonách
- `[PLÁN]` **F10-22** Testovací režim (zachytávání e-mailů ve vývoji)
- `[PLÁN]` **F10-23** Texty a testy
- `[PLÁN]` **F10-24** Dokumentace modulů

### F11: Front UI

_Veřejná část obchodu: `UI/Front`._ Hotovo 0 z 22 kroků.
- `[ROZDĚLÁNO]` **F11-01** Základní `@layout.latte`, Bootstrap, responzivita – první implementace společného Emporium-inspired shellu: responzivní hlavička, přístupná mobilní navigace, patička, úvodní stránka, SCSS vrstva a cs/en databázové texty. Zatím bez katalogu, košíku a účtu; čeká na CI, lokální kontroly, migraci a ruční ověření.
- `[PLÁN]` **F11-02** CSP s nonce a bezpečnostní hlavičky pro front
- `[PLÁN]` **F11-03** Přepínač jazyka a měny se zachováním stavu
- `[PLÁN]` **F11-04** Domovská stránka- `[PLÁN]` **F11-05** Výpis kategorie s filtry (Naja)
- `[PLÁN]` **F11-06** Detail produktu: výběr variant, volby, cena, dostupnost
- `[PLÁN]` **F11-07** Košík a miniaturní košík
- `[PLÁN]` **F11-08** Pokladna po krocích- `[PLÁN]` **F11-09** Zákaznický účet: přihlášení, registrace, objednávky, adresy
- `[PLÁN]` **F11-10** Chybové stránky (404, 500)
- `[PLÁN]` **F11-11** Základní audit přístupnosti
- `[PLÁN]` **F11-12** SEO základ: title, meta, canonical, hreflang pro cs a en- `[PLÁN]` **F11-13** Sitemap a robots
- `[PLÁN]` **F11-14** Formuláře: jednotný vzhled a chybové hlášky přes překlady
- `[PLÁN]` **F11-15** Komponenty: karta produktu, cena, stav skladu, vzorník barev
- `[PLÁN]` **F11-16** Formátování cen a jednotek přes `intl`
- `[PLÁN]` **F11-17** Obrázky: responzivní a líné načítání
- `[PLÁN]` **F11-18** Výkon: cache šablon, komprese, hlavičky cache pro `assets`
- `[PLÁN]` **F11-19** Cache busting souborů z buildu
- `[PLÁN]` **F11-20** HTTP testy základních scénářů- `[PLÁN]` **F11-21** End-to-end test základního nákupu (rozhodnout nástroj)
- `[PLÁN]` **F11-22** Dokumentace
- `[PLÁN]` **F11-23** Ověřit soulad zákaznického rozhraní s WCAG 2.1 AA

### F12: Admin UI

_Správa obchodu: `UI/Admin`._ Hotovo 0 z 27 kroků.

- `[PLÁN]` **F12-01** Layout, navigace a přihlášení administrace
- `[PLÁN]` **F12-02** Přísnější CSP pro administraci a oddělená cookie
- `[PLÁN]` **F12-03** Dashboard (základní čísla)
- `[PLÁN]` **F12-04** Datagrid: tenký adaptér a jednotný vzhled
- `[PLÁN]` **F12-05** Správa produktů: seznam, filtr, vytvoření, úprava
- `[PLÁN]` **F12-06** Správa variant a cen po měnách
- `[PLÁN]` **F12-07** Správa atributů a jednotek
- `[PLÁN]` **F12-08** Správa kategorií (strom)
- `[PLÁN]` **F12-09** Správa voleb zákazníka
- `[PLÁN]` **F12-10** Nahrávání obrázků
- `[PLÁN]` **F12-11** Správa skladu
- `[PLÁN]` **F12-12** Správa objednávek
- `[PLÁN]` **F12-13** Správa zákazníků
- `[PLÁN]` **F12-14** Správa dopravy a plateb
- `[PLÁN]` **F12-15** Správa jazyků a měn
- `[PLÁN]` **F12-16** Správa překladů (z F4)
- `[PLÁN]` **F12-17** Správa uživatelů a rolí
- `[PLÁN]` **F12-18** Nastavení obchodu (název, kontakt, výchozí jazyk a měna)
- `[PLÁN]` **F12-19** Šablony e-mailů
- `[PLÁN]` **F12-20** Auditní log: kdo co změnil
- `[PLÁN]` **F12-21** Hromadné akce a export seznamů
- `[PLÁN]` **F12-22** Administrace v češtině a angličtině včetně viditelného přepínače jazyka rozhraní (aktuálně přepínání jazyků v administraci ještě není implementováno)
- `[PLÁN]` **F12-23** Potvrzení nebezpečných akcí (mazání)
- `[PLÁN]` **F12-24** CSRF u všech akcí
- `[PLÁN]` **F12-25** Test oprávnění: každý presenter má definovaná oprávnění
- `[PLÁN]` **F12-26** Dokumentace
- `[PLÁN]` **F12-27** Ověřit přístupnost administrace podle WCAG 2.1 AA (klávesnice, kontrast, popisky, chybové stavy, čtečky obrazovek)

### F13: Vyhledávání

_Rozhraní `ProductSearch` a jeho implementace._ Hotovo 0 z 10 kroků.

- `[PLÁN]` **F13-01** Rozhraní `ProductSearch`
- `[PLÁN]` **F13-02** Implementace nad MySQL FULLTEXT
- `[PLÁN]` **F13-03** Indexace názvů a popisů po jazycích
- `[PLÁN]` **F13-04** Filtry podle atributů ve vyhledávání
- `[PLÁN]` **F13-05** Řazení a stránkování
- `[PLÁN]` **F13-06** Našeptávač (Naja)
- `[PLÁN]` **F13-07** Test relevance na demo datech
- `[PLÁN]` **F13-08** Volitelná implementace Elasticsearch nebo OpenSearch (po rozhodnutí)
- `[PLÁN]` **F13-09** Synchronizace indexu přes události
- `[PLÁN]` **F13-10** Dokumentace

### F14: Bezpečnost a kvalita

_Průřezové kontroly před prvním nasazením._ Hotovo 0 z 26 kroků.

- `[PLÁN]` **F14-01** Bezpečnostní hlavičky: CSP s nonce, HSTS, X-Content-Type-Options, Referrer-Policy, Permissions-Policy
- `[PLÁN]` **F14-02** Test CSP: žádné `unsafe-inline`
- `[PLÁN]` **F14-03** Pravidlo v CI proti `noescape` v šablonách
- `[PLÁN]` **F14-04** Audit všech SQL dotazů (striktně přes repozitáře a parametry, prevence SQL injection)
- `[PLÁN]` **F14-05** Audit výstupů a administrátorských textů (prevence XSS, HTMLPurifier)
- `[PLÁN]` **F14-06** Kontrola CSRF napříč formuláři a signály
- `[PLÁN]` **F14-07** Omezení rychlosti: přihlášení, registrace, obnova hesla, pokladna
- `[PLÁN]` **F14-08** Audit nahrávání souborů
- `[PLÁN]` **F14-09** Zabezpečení session a cookies
- `[PLÁN]` **F14-10** Správa tajemství mimo Git a jejich rotace
- `[PLÁN]` **F14-11** Logování bez osobních údajů
- `[PLÁN]` **F14-12** Retence a mazání osobních údajů a logů; automatizace mazání podle retenčních pravidel F0-49
- `[PLÁN]` **F14-13** Záznamy o zpracování a zásady ochrany osobních údajů
- `[PLÁN]` **F14-14** Cookie lišta a kategorie cookies
- `[PLÁN]` **F14-15** `composer audit` a `npm audit` v CI
- `[PLÁN]` **F14-16** Kontrola licencí všech přímých i nepřímých závislostí a evidence povinností před každým vydáním
- `[PLÁN]` **F14-17** Nástroj pro analýzu kódu z hlediska bezpečnosti (rozhodnout)
- `[PLÁN]` **F14-18** Měření pokrytí testy a cíl
- `[PLÁN]` **F14-19** Architektonické testy v CI
- `[PLÁN]` **F14-20** Mutační testy klíčové domény (volitelně)
- `[PLÁN]` **F14-21** Zátěžový test základních stránek
- `[PLÁN]` **F14-22** Externí bezpečnostní audit před spuštěním
- `[PLÁN]` **F14-23** Plán reakce na incidenty včetně závažnosti, odpovědností a reakčních dob
- `[PLÁN]` **F14-24** Postup nahlášení zranitelnosti
- `[PLÁN]` **F14-25** Dokumentace bezpečnosti
- `[PLÁN]` **F14-26** Politika bezpečného logování: allowlist kontextu, bezpečné zprávy výjimek, zákaz PII/surových payloadů a testy vnořených struktur, tokenů a citlivých hodnot

### F15: Provoz a hostování

_Příprava pro produkční nasazení._ Hotovo 0 z 18 kroků.

- `[PLÁN]` **F15-01** Návrh infrastruktury pro produkci
- `[PLÁN]` **F15-02** Automatizovaný provisioning serveru
- `[PLÁN]` **F15-03** Konfigurace webového serveru (Nginx / Apache) a PHP-FPM
- `[PLÁN]` **F15-04** Nastavení SSL certifikátů (Let's Encrypt, auto-renewal)
- `[PLÁN]` **F15-05** Automatický deploy skript v CI/CD
- `[PLÁN]` **F15-06** Automatické spouštění migrací při deployi s pre-migration zálohou DB
- `[PLÁN]` **F15-07** Skript pro rychlý rollback a obnovu databáze ze snapshotu
- `[PLÁN]` **F15-08** Konfigurace cronu, plánovače a spouštění databázové fronty přes workery
- `[PLÁN]` **F15-09** Nastavení monitoringu dostupnosti s cílem 99,5 % měsíčně (uptime monitor)
- `[PLÁN]` **F15-10** Sledování výkonu aplikace (APM)
- `[PLÁN]` **F15-11** Nastavení centralizovaného logování
- `[PLÁN]` **F15-12** Denní plné zálohy DB, průběžné binlogy, rotace, šifrování a off-site uložení
- `[PLÁN]` **F15-13** Zálohování nahraných souborů; šifrované off-site uložení
- `[PLÁN]` **F15-14** Pravidelně testovat obnovu databáze i nahraných souborů ze záloh (disaster recovery)
- `[PLÁN]` **F15-15** Stavový endpoint aplikace (`/healthcheck`)- `[PLÁN]` **F15-16** Správa proměnných prostředí na produkci
- `[PLÁN]` **F15-17** Nastavení CDN pro statické assety (volitelně)
- `[PLÁN]` **F15-18** Provozní příručka (runbook pro správce)

### F16: Výuka
_Výukové materiály a lekce navazující na kód e-shopu._ Hotovo 0 z 36 kroků.

- `[K ÚPRAVĚ]` **F16-01** Lekce 1: Příprava prostředí a instalace (napsána, čeká na přejmenování a ověření)
- `[PLÁN]` **F16-02** Lekce 2: Struktura modulárního monolitu v Nette- `[PLÁN]` **F16-03** Lekce 3: Databázové schéma a Nextras migrace
- `[PLÁN]` **F16-04** Lekce 4: Nette Database Explorer bezpečně a přes repozitáře
- `[PLÁN]` **F16-05** Lekce 5: Vícejazyčnost a překladový subsystém v DB
- `[PLÁN]` **F16-06** Lekce 6: Katalog a řešení složitých variant (hashe)
- `[PLÁN]` **F16-07** Lekce 7: Výpočty cen, práce s měnami a daňové sazby- `[PLÁN]` **F16-08** Lekce 8: Správa skladu a rezervace s ošetřením souběhu
- `[PLÁN]` **F16-09** Lekce 9: Implementace košíku pro hosta i přihlášeného
- `[PLÁN]` **F16-10** Lekce 10: Autentizace, autorizace a správa rolí v Nette
- `[PLÁN]` **F16-11** Lekce 11: Objednávkový proces a stavový automat objednávky
- `[PLÁN]` **F16-12** Lekce 12: Integrace platebních bran a zpracování webhooků
- `[PLÁN]` **F16-13** Lekce 13: Napojení dopravců a generování štítků
- `[PLÁN]` **F16-14** Lekce 14: E-mailové notifikace se šablonami Latte v repozitáři
- `[PLÁN]` **F16-15** Lekce 15: Tvorba front-endu s Latte 3 a Naja
- `[PLÁN]` **F16-16** Lekce 16: Administrační rozhraní a tvorba datagridů
- `[PLÁN]` **F16-17** Lekce 17: Vyhledávání s MySQL FULLTEXT
- `[PLÁN]` **F16-18** Lekce 18: Bezpečnost Nette aplikace (CSP, escapování, rate limiting)
- `[PLÁN]` **F16-19** Lekce 19: Statická analýza PHPStan level max v praxi
- `[PLÁN]` **F16-20** Lekce 20: CI/CD a automatizované nasazování
- `[PLÁN]` **F16-21** Lekce 21: Architektura doménových událostí v monolitu
- `[PLÁN]` **F16-22** Lekce 22: Optimalizace výkonu a databázové indexy
- `[PLÁN]` **F16-23** Lekce 23: GDPR a ochrana osobních údajů v e-shopu
- `[PLÁN]` **F16-24** Lekce 24: Zákaznické volby a konfigurátory
- `[PLÁN]` **F16-25** Lekce 25: Řešení balíčků a množstevních slev
- `[PLÁN]` **F16-26** Lekce 26: Desetinná množství a metrové zboží
- `[PLÁN]` **F16-27** Lekce 27: Zálohy, licence a věková omezení
- `[PLÁN]` **F16-28** Lekce 28: Práce s PDF doklady a fakturací
- `[PLÁN]` **F16-29** Lekce 29: Exportní feedy a integrace se srovnávači
- `[PLÁN]` **F16-30** Lekce 30: Pokročilý refaktoring a údržba projektu
- `[PLÁN]` **F16-31** Cvičení: Rozšíření katalogu o nový atribut
- `[PLÁN]` **F16-32** Cvičení: Tvorba vlastní platební metody
- `[PLÁN]` **F16-33** Cvičení: Implementace slevového kupónu
- `[PLÁN]` **F16-34** Průvodce: Časté chyby začátečníků v Nette 3.2
- `[PLÁN]` **F16-35** Zkušební kvízy k jednotlivým modulům
- `[PLÁN]` **F16-36** Závěrečný certifikační projekt

### F17: Milník 1: první nasazení

_Finalizace prvního uceleného milníku se 3 demo produkty._ Hotovo 0 z 11 kroků.

- `[PLÁN]` **F17-01** Kompletní smoke test nákupního procesu pro demo produkt 1
- `[PLÁN]` **F17-02** Kompletní smoke test nákupního procesu pro demo produkt 2
- `[PLÁN]` **F17-03** Kompletní smoke test nákupního procesu pro demo produkt 3
- `[PLÁN]` **F17-04** Kontrola správnosti výpočtů DPH a zaokrouhlení na objednávce
- `[PLÁN]` **F17-05** Ověření kompletního toku v měnách CZK i EUR
- `[PLÁN]` **F17-06** Ověření vícejazyčnosti (přepnutí cs/en na všech stránkách M1)
- `[PLÁN]` **F17-07** Ověření administrace: správa produktů 1–3 a vyřízení objednávek
- `[PLÁN]` **F17-08** Spuštění bezpečnostního kontrolního seznamu F14
- `[PLÁN]` **F17-09** Nasazení na testovací/staging server podle F15
- `[PLÁN]` **F17-10** Zkouška ostrého nasazení na produkční infrastrukturu
- `[PLÁN]` **F17-11** Tag verze `v1.0.0-M1` v repozitáři

### F18: Vlna 2: ceny a sklad

_Rozšíření pro produkty 6 až 9 (dárková sada, množstevní ceny, předobjednávka a desetinná množství)._ Hotovo 0 z 18 kroků.

- `[PLÁN]` **F18-01** Rozšíření DB schématu pro produktové balíčky (sady)
- `[PLÁN]` **F18-02** Výpočet skladové dostupnosti a ceny sady z komponent
- `[PLÁN]` **F18-03** Odpis komponent sady při objednávce
- `[PLÁN]` **F18-04** Rozšíření DB pro množstevní slevy (stupňovité ceníky)
- `[PLÁN]` **F18-05** Integrace stupňovitých slev do `PricingFacade` a košíku
- `[PLÁN]` **F18-06** Rozšíření pro předobjednávky: příznak a datum naskladnění
- `[PLÁN]` **F18-07** Chování košíku a pokladny při objednání předobjednávkového zboží
- `[PLÁN]` **F18-08** Rozšíření pro neceločíselné jednotky (metry, kilogramy)
- `[PLÁN]` **F18-09** Úprava `Quantity` a validátorů na kroky množství
- `[PLÁN]` **F18-10** Front UI: výběr a zadávání neceločíselného množství
- `[PLÁN]` **F18-11** Admin: správa sad a jejich vazeb
- `[PLÁN]` **F18-12** Admin: správa množstevních slev
- `[PLÁN]` **F18-13** Admin: správa předobjednávek
- `[PLÁN]` **F18-14** Migrace a demo data pro produkty vlny 2 (produkty 6–9)
- `[PLÁN]` **F18-15** Testy výpočtů sad a kontroly skladů
- `[PLÁN]` **F18-16** Testy množstevních slev v CZK i EUR
- `[PLÁN]` **F18-17** Testy předobjednávkového toku
- `[PLÁN]` **F18-18** Dokumentace rozšíření vlny 2

### F19: Speciální scénáře (produkty 10 až 13)

_Speciální chování: dlažba, digitální licence, věkové omezení, vratné zálohy a dárkové poukazy. Tato fáze propojuje scénář z konce vlny 2 s produkty vln 3 a 4._ Hotovo 0 z 22 kroků.

- `[PLÁN]` **F19-01** Rozšíření pro kalkulaci plochy/balení (např. obklady, dlažba)
- `[PLÁN]` **F19-02** Přepočet požadované plochy na celá balení v košíku
- `[PLÁN]` **F19-03** Podpora elektronických licencí a generování klíčů
- `[PLÁN]` **F19-04** Bezpečné doručení licenčního klíče po zaplacení
- `[PLÁN]` **F19-05** Příznak věkového omezení (18+) na úrovni produktu
- `[PLÁN]` **F19-06** Ověření věku v pokladně a integrace s ověřovací službou
- `[PLÁN]` **F19-07** Rozšíření schématu pro vratné obaly a zálohy (lahve, přepravky)
- `[PLÁN]` **F19-08** Oddělená položka zálohy v košíku a na dokladu (bez DPH / dle legislativy)
- `[PLÁN]` **F19-09** Systém dárkových poukazů (kódy, zůstatky, expirace)
- `[PLÁN]` **F19-10** Uplatnění poukazu v pokladně a částečné čerpání
- `[PLÁN]` **F19-11** Generování PDF dárkového poukazu
- `[PLÁN]` **F19-12** Admin: správa licencí a fondů klíčů
- `[PLÁN]` **F19-13** Admin: správa sazeb záloh
- `[PLÁN]` **F19-14** Admin: správa a generování poukazů
- `[PLÁN]` **F19-15** Front UI: kalkulačka plochy na detailu dlažby
- `[PLÁN]` **F19-16** Front UI: zadání a validace dárkového poukazu v košíku
- `[PLÁN]` **F19-17** Migrace a demo data pro speciální scénáře (produkty 10–13)
- `[PLÁN]` **F19-18** Testy přepočtu plochy a balení
- `[PLÁN]` **F19-19** Testy generování a expirovaných poukazů
- `[PLÁN]` **F19-20** Testy účtování vratných záloh
- `[PLÁN]` **F19-21** Právní revize toku ověření věku
- `[PLÁN]` **F19-22** Dokumentace speciálních scénářů

### F20: Vlna 4: pokročilé konfigurace (produkty 14 a 15)

_Rozšíření pro konfigurovatelnou fotoknihu, bezpečné nahrávání tiskových podkladů a kávové předplatné. Dárkový poukaz (produkt 13) je řešen ve F19._ Hotovo 0 z 14 kroků.

- `[PLÁN]` **F20-01** Doménový model vícekrokového konfigurátoru
- `[PLÁN]` **F20-02** Pravidla závislostí a nekompatibility mezi komponentami
- `[PLÁN]` **F20-03** Dynamický přepočet ceny a dostupnosti v konfigurátoru
- `[PLÁN]` **F20-04** Rozšíření pro uživatelské nahrávání souborů u položky košíku
- `[PLÁN]` **F20-05** Validace formátů (PDF/TIFF), rozměrů a DPI nahrávaných dat- `[PLÁN]` **F20-06** Bezpečné ukládání zákaznických podkladů mimo webroot
- `[PLÁN]` **F20-07** Podpora předplatného a opakovaných plateb
- `[PLÁN]` **F20-08** Plánovač periodického strhávání plateb přes platební bránu
- `[PLÁN]` **F20-09** Front UI: interaktivní konfigurátor produktů
- `[PLÁN]` **F20-10** Front UI: drag & drop uploader souborů s náhledem
- `[PLÁN]` **F20-11** Admin: kontrola a stažení tiskových dat u objednávky- `[PLÁN]` **F20-12** Admin: správa konfigurátorů a stromů pravidel
- `[PLÁN]` **F20-13** Migrace a demo data pro produkty 14–15
- `[PLÁN]` **F20-14** Dokumentace rozšíření vlny 4

### F21: Funkce, na kterých obchodník stojí
_Doplňkové nástroje nezbytné pro reálný provoz obchodu._ Hotovo 0 z 21 kroků.

- `[PLÁN]` **F21-01** Export XML feedu pro Google Nákupy
- `[PLÁN]` **F21-02** Export XML feedu pro Heureku
- `[PLÁN]` **F21-03** Export XML feedu pro Zboží.cz
- `[PLÁN]` **F21-04** Měření konverzí a remarketingové kódy (Google, Seznam, Meta)- `[PLÁN]` **F21-05** Generování daňových dokladů (faktur) v PDF
- `[PLÁN]` **F21-06** Číselné řady faktur a zálohových faktur
- `[PLÁN]` **F21-07** Zasílání faktury v příloze e-mailu po zaplacení
- `[PLÁN]` **F21-08** Hromadný tisk štítků pro přepravce
- `[PLÁN]` **F21-09** Export objednávek do účetních systémů (Pohoda XML)
- `[PLÁN]` **F21-10** Modul slevových kupónů s pravidly uplatnění
- `[PLÁN]` **F21-11** Opuštěné košíky: e-mailové připomenutí po vypršení
- `[PLÁN]` **F21-12** Věrnostní systém: sbírání a uplatnění bodů
- `[PLÁN]` **F21-13** Hodnocení a recenze produktů zákazníky
- `[PLÁN]` **F21-14** Schvalování a moderace recenzí v administraci
- `[PLÁN]` **F21-15** Hlídací pes (notifikace při naskladnění vyprodané varianty)
- `[PLÁN]` **F21-16** Pokročilá analytika prodejů a tržeb na dashboardu
- `[PLÁN]` **F21-17** Export prodejních reportů do XLSX/CSV
- `[PLÁN]` **F21-18** Evidence vráceného zboží a dobropisy
- `[PLÁN]` **F21-19** Správa reklamací (RMA modul)
- `[PLÁN]` **F21-20** Základní CMS modul: tvorba statických stránek (kontakt, obchodní podmínky)
- `[PLÁN]` **F21-21** Dokumentace komerčních a provozních funkcí
- `[PLÁN]` **F21-22** Import produktů z CSV/XML: mapování polí, validace, náhled před potvrzením a chybový protokol podle F0-39

---

## 5. Historie revizí

### v2.52 (10. 11. 2026)
- Upřesněno routování v rozpracovaném F1-32 podle rozhodnutí F0-21: Front je dostupný pod jazykovými prefixy `/cs` a `/en`, kořen `/` přesměruje na `/cs` a administrace používá `/admin`.

### v2.51 (10. 11. 2026)
- Zpřesněn rozsah F1-32: místo samotného SPIKE mapování se připraví minimální funkční kostra Front a Admin včetně presenterů, Latte šablon a rout `/` a `/admin`. Ověření proběhne přes HTTP; obsah stránek zůstane pouze jednoduchý uvítací text bez aplikační logiky.
- F1-32 je rozpracován; souhrn je **99 hotovo**, **1 rozděláno**, **1 k úpravě**, **445 plán**, **1 zrušeno**.

### v2.50 (10. 11. 2026)
- Oprava předchozí revize: F2-01 nebyl dokončen; jeho stav zůstává PLÁN. F1-32 až F1-35 jsou stále otevřené a F1 proto není uzavřená. Celkový stav vrácen na **99 hotovo**, **0 rozděláno**, **1 k úpravě**, **446 plán**, **1 zrušeno**.

### v2.49 (10. 11. 2026)
- Poznámka k předchozí revizi: F2-01 byl chybně označen jako HOTOVO; opraveno ve v2.50.
- Souhrnný stav před opravou: **100 hotovo**, **0 rozděláno**, **1 k úpravě**, **445 plán**, **1 zrušeno**.

### v2.48 (10. 11. 2026)
- Dokončen F1-30: čistý klon v samostatné složce úspěšně prošel instalací Composer/npm, validací a audity, PHPStan level max, PHP-CS-Fixer, Deptrac a sestavením assetů. Po doplnění `.gitattributes` a ověření pravidel LF/CRLF zůstal `git status --short` prázdný.
- Přidán `.gitattributes` s jednotnými pravidly konců řádků: textové soubory LF, Windows `.bat`/`.cmd` CRLF. Změna byla ověřena v čistém kontrolním klonu.
- Souhrnný stav: **99 hotovo**, **0 rozděláno**, **1 k úpravě**, **446 plán**, **1 zrušeno**.

### v2.47 (9. 11. 2026)
- Dokončena první kontrolní vlna Dependabotu: PR #5 (Composer minor/patch) a #6 (Sass) i major aktualizace GitHub Actions v PR #2, #3 a #4 byly po úspěšném CI sloučeny přes Squash and merge.
- Aktualizace byly staženy do lokálního prostředí; `composer install`, `npm ci`, Composer validate/audit, PHPStan, PHP-CS-Fixer, Deptrac, `npm run build` a `npm audit` prošly bez chyb. Automatické testy zůstávají vynechány do připravení testovací sady.
- Souhrnný stav zůstává: **98 hotovo**, **0 rozděláno**, **1 k úpravě**, **447 plán**, **1 zrušeno**.

### v2.46 (9. 11. 2026)
- Dokončen F1-28: GitHub přijal `.github/dependabot.yml`; Dependabot vytvořil první aktualizační pull requesty pro Composer, npm a GitHub Actions. Ověřeno 5 otevřených PR.
- Aktualizován souhrnný stav: **98 hotovo**, **0 rozděláno**, **1 k úpravě**, **447 plán**, **1 zrušeno**.

### v2.45 (9. 11. 2026)
- Zahájen F1-28: vytvořen `.github/dependabot.yml` s týdenními kontrolami Composer, npm a GitHub Actions každé pondělí v 06:00 (Europe/Berlin). Minor/patch aktualizace se seskupují podle ekosystému; major aktualizace zůstávají oddělené. Čeká se na ověření konfigurace a první aktualizační pull requesty.
- Souhrnný stav: **97 hotovo**, **1 rozděláno**, **1 k úpravě**, **447 plán**, **1 zrušeno**.

### v2.44 (9. 11. 2026)
- Dokončen F1-27: GitHub Actions workflow `.github/workflows/npm.yml` úspěšně proběhl (push, běh č. 1). Ověření Node.js/npm, `npm ci`, build CSS/JavaScript i `npm audit` skončily úspěšně.
- Souhrnný stav: **97 hotovo**, **0 rozděláno**, **1 k úpravě**, **448 plán**, **1 zrušeno**.

### v2.43 (9. 11. 2026)
- Zahájen F1-27: vytvořen `.github/workflows/npm.yml` pro Node.js podle `.nvmrc`, instalaci přes `npm ci`, sestavení CSS/JavaScriptu a kontrolu `npm audit`. Workflow čeká na ověření běhu v GitHub Actions.
- Souhrnný stav: **96 hotovo**, **1 rozděláno**, **1 k úpravě**, **448 plán**, **1 zrušeno**.

### v2.42 (9. 11. 2026)
- Dokončen F1-26: GitHub Actions workflow Composer úspěšně proběhl (push, běh č. 1). Úspěšně prošly Composer validace, instalace závislostí, audit závislostí, PHPStan, PHP-CS-Fixer i Deptrac. Automatické testy nejsou zařazeny do CI, dokud nebude připravena testovací sada.
- Souhrnný stav: **96 hotovo**, **0 rozděláno**, **1 k úpravě**, **449 plán**, **1 zrušeno**.

### v2.41 (9. 11. 2026)
- Zahájen F1-26: vytvořen `.github/workflows/composer.yml` pro Composer validaci, audit závislostí, PHPStan level max, PHP-CS-Fixer a Deptrac. Workflow čeká na ověření běhu v GitHub Actions; automatické testy zatím nejsou zařazeny, protože testovací sada není připravena.
- Souhrnný stav: **95 hotovo**, **1 rozděláno**, **1 k úpravě**, **449 plán**, **1 zrušeno**.
### v2.40 (9. 11. 2026)
- Dokončen F1-25: `npm run build` úspěšně sestavil samostatné CSS a JS soubory; kontrola obou Latte layoutů potvrdila správné reference na `front.css`/`front.js` a `admin.css`/`admin.js`.
- Aktualizován souhrnný stav: **95 hotovo**, **0 rozděláno**, **1 k úpravě**, **450 plán**, **1 zrušeno**.

### v2.39 (9. 11. 2026)
- Dokončen F1-24: přidán `.nvmrc` s Node.js `26.13.0`; `package.json` deklaruje podporované rozsahy Node.js `>=26.13.0 <27` a npm `>=12.2.2 <13`. Obě verze byly ověřeny v lokálním prostředí.
- Aktualizován souhrnný stav: **94 hotovo**, **0 rozděláno**, **1 k úpravě**, **451 plán**, **1 zrušeno**.

### v2.38 (9. 11. 2026)
- Dokončeny F1-22 a F1-23: samostatné vstupy Front/Admin a build/watch skripty byly lokálně ověřeny příkazem `npm run build`; všechny čtyři výstupy (`front.css`, `admin.css`, `front.js`, `admin.js`) existují a mají nenulovou velikost. Sass vypisuje pouze deprecation warnings pocházející zejména z Bootstrapu, build však končí úspěšně.
- Aktualizován souhrnný stav: **93 hotovo**, **0 rozděláno**, **1 k úpravě**, **452 plán**, **1 zrušeno**.

### v2.37 (9. 11. 2026)
- Zahájen F1-23: `package.json` nově sestavuje samostatné CSS/JS výstupy pro Front a Admin a obsahuje odpovídající watch skripty. Odstraněny původní společné vstupy `app.scss` a `app.js`; čeká se na lokální build.
- `STRUKTURA.md` aktualizována o rozdělení vstupů, sdílené části a názvy výstupních souborů.

### v2.36 (9. 11. 2026)
- Zahájen F1-22: vytvořeny samostatné Sass a JavaScript vstupy pro Front/Admin se sdílenými základy; struktura popsána v `STRUKTURA.md`. Lokální ověření ještě čeká.

### v2.35 (9. 11. 2026)
- Dokončen F1-20: Composer skripty `test`, `cs` a `arch` byly ověřeny; `composer validate` je validní, architektonická analýza bez nálezů, PHP-CS-Fixer po formátování našel 0 souborů k opravě a `composer audit` nenašel bezpečnostní zranitelnosti. Vlastní skript `audit` byl odstraněn kvůli kolizi s vestavěným příkazem Composeru.
- Aktualizován souhrnný stav: **91 hotovo**, **0 rozděláno**, **1 k úpravě**, **454 plán**, **1 zrušeno**.

### v2.34 (9. 11. 2026)
- Zahájen F1-20: do `composer.json` přidány sjednocené skripty `test`, `cs`, `arch` a `audit`; zachovány stávající skripty. Čeká se na lokální ověření.
- Souhrnný stav: **90 hotovo**, **1 rozděláno**, **1 k úpravě**, **454 plán**, **1 zrušeno**.

### v2.33 (9. 11. 2026)
- Dokončen F1-39: přidán `CHANGELOG.md` s formátem založeným na Keep a Changelog, pravidly pro obchodnicky relevantní záznamy a návazností na SemVer a Git tagy. První produkční vydání zatím nebylo publikováno.
- Souhrnný stav: **90 hotovo**, **0 rozděláno**, **1 k úpravě**, **455 plán**, **1 zrušeno**.

### v2.32 (9. 11. 2026)
- Dokončen F1-38: Monolog 3 nakonfigurován jako centrální PSR-3 logger přes Nette DI; ověřeno sestavení `Monolog\Logger`, zápis JSON záznamu a maskování citlivého kontextu na `[REDACTED]`.
- Logy se ukládají mimo veřejný adresář, s oprávněními `0600` a prozatímní rotací; běžný HTTP provoz bude ověřen až po implementaci aplikace. PHPStan level max a Deptrac zůstaly čisté.
- Souhrnný stav: **89 hotovo**, **0 rozděláno**, **1 k úpravě**, **456 plán**, **1 zrušeno**.

### v2.31 (9. 11. 2026)
- Dokončen F1-18: nainstalován a nakonfigurován Deptrac 4.7.2 pro kontrolu architektonických hranic modulů. Pozitivní i negativní test ověřil pravidla; závěrečná analýza skončila s 0 violations, 0 uncovered a 0 errors.
- Aktualizován souhrnný stav: **88 hotovo**, **0 rozděláno**, **1 k úpravě**, **457 plán**, **1 zrušeno**.

### v2.30 (9. 11. 2026)
- Dokončen F1-36: odstraněny nepoužívané závislosti Vite a `@nette/vite-plugin`; Sass + esbuild build úspěšný, kontrola závislostí prázdná a npm audit bez zranitelností.
- Zaznamenána upozornění Sass deprecation pocházející z Bootstrapu; neblokují build a budou řešena samostatně.
- Souhrn: **87 hotovo**, **0 rozděláno**, **1 k úpravě**, **458 plán**, **1 zrušeno**.

### v2.28 (9. 11. 2026)
- Dokončen a lokálně ověřen F3-16: `composer db:reset` bezpečně odstranil 47 objektů a úspěšně provedl všechny 3 migrace (`structures`, `basic-data`, `dummy-data`), bez odstranění samotné databáze či jejích oprávnění.
- Nette Database Explorer potvrdil 3 demo produkty, 2 jazyky a 2 měny; `composer phpstan` proběhl čistě. Automatické testy zatím v projektu nejsou, proto `composer tester` nebyl spuštěn.
- Souhrn: **85 hotovo**, **0 rozděláno**, **1 k úpravě**, **460 plán**, **1 zrušeno**.

### v2.29 (9. 11. 2026)
- Dokončen F1-37: odstraněna přímá závislost `nextras/orm` a `OrmModel.php`; zachovány Nextras DBAL/Migrations. Ověřeny Composer validace, platform requirements a PHPStan level max.
- Souhrn: **86 hotovo**, **0 rozděláno**, **1 k úpravě**, **459 plán**, **1 zrušeno**.

### v2.27 (9. 11. 2026)
- Připraven bezpečný příkaz `composer db:reset` s kontrolou názvu databáze a lokálního migračního účtu; reset zachovává databázi i její oprávnění. F3-16 zůstává ROZDĚLÁNO do ověření v lokálním prostředí.

### v2.26 (9. 11. 2026)
- Zpřesněny provozní kroky pro SLA 99,5 %, off-site šifrované zálohy DB i souborů, obnovu, workery, reakční doby incidentů a kontrolu licencí.
- Počet kroků a souhrnné stavy zůstávají beze změny: **84 hotovo**, **1 rozděláno**, **1 k úpravě**, **460 plán**, **1 zrušeno**.

### v2.25 (9. 11. 2026)
- Doplněny chybějící implementační kroky pro `CHANGELOG.md` (F0-28), import produktů CSV/XML (F0-39) a plnou přístupnost Front podle WCAG 2.1 AA (F0-48).
- Sjednocen plán e-mailových šablon s rozhodnutím ukládat Latte soubory do repozitáře; upřesněna implementace WebP/AVIF, 2FA a retence logů.
- Rozšířen souhrn o tři navazující úkoly: **84 hotovo**, **1 rozděláno**, **1 k úpravě**, **460 plán**, **1 zrušeno**.

### v2.24 (9. 11. 2026)
- Závěrečný audit sjednotil testovací scénáře katalogu s kanonickými 15 demo produkty; doplněny testy produktů 4 a 5.
- Opraveny rozsahy produktů ve fázích F18–F20 a zastaralé popisy e-mailových šablon a front-endového JavaScriptu.
- Doplněn implementační krok F1-38 pro Monolog podle schváleného F0-46.
- Souhrn po doplnění dvou testovacích kroků: **84 hotovo**, **1 rozděláno**, **1 k úpravě**, **457 plán**, **1 zrušeno**.

### v2.23 (9. 11. 2026)
- Dokončena závěrečná kontrola návazností: 46 tabulek v počáteční SQL migraci odpovídá dokumentaci DATABASE; sjednocen popis PHP 8.3+, oficiální název, databázové vrstvy a zbývající úklid ORM.
- Zpřesněn F0-54: audit PHP/NEON souborů nalezl jedinou zbývající referenci na Nextras ORM v `OrmModel.php`; odstranění závislosti a souboru je samostatný úkol F1-37.- Souhrn ROADMAP zůstává: **84 hotovo**, **1 rozděláno**, **1 k úpravě**, **454 plán**, **1 zrušeno**.

### v2.22 (9. 11. 2026)- Proveden audit kanonické dokumentace proti skutečnému stromu a konfiguraci repozitáře. Opraveny verze, odkazy, struktura kapitol a zastaralé souhrny.
- F0 je uzavřena: **54/54 HOTOVO**.
- Zpřesněny ověřené kroky F1-17, F1-19, F1-21, F1-29 a F1-31; přidány F1-37 (úklid ORM) a F12-27 (přístupnost administrace).- Aktuální souhrn: **84 hotovo**, **1 rozděláno**, **1 k úpravě**, **0 rozhodnout**, **0 blokováno**, **454 plán**, **1 zrušeno**.

### v2.21 (9. 11. 2026)- Dokončeno F0-54: Nette Database Explorer bude jedinou databázovou vrstvou aplikačního kódu; Nextras ORM a jeho `OrmModel.php` budou po ověření závislostí odstraněny, Nextras Migrations/DBAL mohou zůstat pro migrace a testy.
- Aktualizován souhrnný stav: **79 hotovo**, **1 rozděláno**, **1 k úpravě**, **0 čeká na rozhodnutí**.

### v2.20 (9. 11. 2026)
- Dokončeno F0-53: stanoveno bezpečné oddělení demo dat a testovacích operací od skutečného provozu včetně ochrany produkčního prostředí.
- Aktualizován souhrnný stav: **72 hotovo**, **1 rozděláno**, **1 k úpravě**, **0 čeká na rozhodnutí**.

### v2.19 (9. 11. 2026)
- Dokončeno F0-50: zavedena kontrola licencí přímých i nepřímých závislostí, evidence licenčních povinností a kontrola před každým vydáním.
- Aktualizován souhrnný stav: **71 hotovo**, **1 rozděláno**, **1 k úpravě**, **0 čeká na rozhodnutí**.

### v2.18 (9. 11. 2026)
- Dokončeno F0-49: stanovena pravidla pro zákonné uchovávání objednávek a dokladů, GDPR odstranění/anonymizaci údajů, retenci logů a ochranu auditních záznamů.
- Aktualizován souhrnný stav: **70 hotovo**, **1 rozděláno**, **1 k úpravě**, **0 čeká na rozhodnutí**.

### v2.17 (9. 11. 2026)
- Dokončeno F0-48: zákaznické rozhraní i administrace budou cílit na WCAG 2.1 AA; požadavky se budou ověřovat průběžně a před vydáním.
- Aktualizován souhrnný stav: **69 hotovo**, **1 rozděláno**, **1 k úpravě**, **0 čeká na rozhodnutí**.

### v2.16 (9. 11. 2026)
- Dokončeno F0-47: během současného vývoje zůstáváme přímo ve větvi `main` s lokální zálohou; po prvním vydání přejdeme na stabilní `main`, vývojové větve, Pull Requesty a Git tagy podle SemVer.
- Aktualizován souhrnný stav: **68 hotovo**, **1 rozděláno**, **1 k úpravě**, **0 čeká na rozhodnutí**.

### v2.15 (9. 11. 2026)
- Dokončeno F0-46: Tracy pro vývojovou diagnostiku, Monolog pro aplikační logování, strukturované logy a ochrana citlivých údajů; Sentry případně později.
- Aktualizován souhrnný stav: **67 hotovo**, **1 rozděláno**, **1 k úpravě**, **0 čeká na rozhodnutí**.

### v2.14 (9. 11. 2026)
- Dokončeno F0-45: projekt nebude podporovat instalovatelné pluginy třetích stran; vlastní funkce zůstávají v jádře a interních modulech, externí služby se napojují přes interní adaptéry.
- Aktualizován souhrnný stav: **66 hotovo**, **1 rozděláno**, **1 k úpravě**, **0 čeká na rozhodnutí**.

### v2.13 (9. 11. 2026)
- Dokončeno F0-43: oficiální název projektu je **ArgoMi-BestShop**; databáze zůstává `argomi_bestshop` a technický název repozitáře/projektové cesty `argomi-bestshop` se nemění.
- Aktualizován souhrnný stav: **65 hotovo**, **1 rozděláno**, **1 k úpravě**, **0 čeká na rozhodnutí**.

### v2.12 (8. 11. 2026)
- Dokončeno F0-17: připraví se návrh smlouvy o zpracování osobních údajů (DPA) a GDPR dokumentace pro hostované obchody; finální znění a retenční pravidla před spuštěním zkontroluje právník a specialista na ochranu osobních údajů.
- Aktualizován souhrnný stav: **64 hotovo**, **1 rozděláno**, **2 k úpravě**, **0 čeká na rozhodnutí**.


### v2.11 (8. 11. 2026)
- Dokončeno F0-16: zachován režim „všechna práva vyhrazena“; připraví se návrh studentské licence a podmínek služby a finální znění před distribucí nebo komerčním spuštěním zkontroluje právník.
- Aktualizován souhrnný stav: **63 hotovo**, **1 rozděláno**, **2 k úpravě**, **1 čeká na rozhodnutí**.


### v2.10 (8. 11. 2026)
- Dokončeno F0-32: e-mailové šablony budou uloženy jako Latte soubory v repozitáři a verzovány společně s aplikací; zdrojové šablony se nebudou upravovat v administraci.
- Aktualizován souhrnný stav: **62 hotovo**, **1 rozděláno**, **2 k úpravě**, **2 čeká na rozhodnutí**.


### v2.9 (8. 11. 2026)
- Dokončeno F0-31: úlohy se ukládají do databázové fronty a zpracovává je worker spouštěný cronem. Architektura umožní pozdější provoz samostatných či více souběžných workerů.
- Aktualizován souhrnný stav: **61 hotovo**, **1 rozděláno**, **2 k úpravě**, **3 čeká na rozhodnutí**.

### v2.8 (8. 11. 2026)
- Dokončeno F0-30: originály obrázků se zachovávají; miniatury se generují primárně ve WebP, AVIF je doplňková optimalizovaná varianta. Velikosti a kvalita jsou centrálně konfigurovatelné; řešení podporuje ořez, poměr stran a responzivní zobrazování.
- Aktualizován souhrnný stav: **60 hotovo**, **1 rozděláno**, **2 k úpravě**, **4 čeká na rozhodnutí**.

### v2.7 (8. 11. 2026)
- Dokončeno F0-29: pro generování PDF byla zvolena knihovna mPDF. Vystavené doklady vycházejí z neměnného snímku objednávky a uchovávají se beze změn.
- Aktualizován souhrnný stav: **59 hotovo**, **1 rozděláno**, **2 k úpravě**, **5 čeká na rozhodnutí**.

### v2.6 (8. 11. 2026)
- Dokončeno F0-28: zvoleno verzování platformy podle SemVer, Git tagy produkčních vydání, `CHANGELOG.md` a srozumitelný přehled změn pro provozovatele obchodů. Verze označuje platformu, nikoliv jednotlivé obchody; databázové změny probíhají dopřednými migracemi.
- Aktualizován souhrnný stav: **58 hotovo**, **1 rozděláno**, **2 k úpravě**, **6 čeká na rozhodnutí**.

### v2.5 (8. 11. 2026)
- Dokončeno F0-27: obsahové texty se ukládají jako čistý Markdown; při vykreslení se převedou na HTML a výsledné HTML se vyčistí přes HTMLPurifier nebo schválený ekvivalent.
- Aktualizován souhrnný stav: **57 hotovo**, **1 rozděláno**, **2 k úpravě**, **7 čeká na rozhodnutí**.

### v2.4 (8. 11. 2026)
- Dokončeno F0-26: pro administrační tabulky byl zvolen Ublaboo Datagrid. Implementace ani konfigurace zatím neproběhla; knihovna bude zapouzdřena vlastní aplikační vrstvou.
- Aktualizován souhrnný stav: **56 hotovo**, **1 rozděláno**, **2 k úpravě**, **8 čeká na rozhodnutí**.

### v2.3 (8. 11. 2026)
- Dokončeno F0-24: doručovací integrace bude používat `ShippingProvider` a samostatné adaptéry; architektura umožní současné použití více dopravců.
- Aktualizován souhrnný stav: **55 hotovo**, **1 rozděláno**, **2 k úpravě**, **9 čeká na rozhodnutí**.

### v2.2 (8. 11. 2026)
- Dokončeno F0-23: platební integrace bude používat vlastní rozhraní `PaymentProvider`; konkrétního poskytovatele vybereme až před produkčním nasazením.
- Aktualizován souhrnný stav: **54 hotovo**, **1 rozděláno**, **2 k úpravě**, **10 čeká na rozhodnutí**.

### v2.1 (8. 11. 2026)
- Dokončeno F0-22: první verze je B2C, ale datový a doménový model počítá s firemními zákazníky a IČO/DIČ; ověřování ARES/VIES a pokročilé B2B funkce se odkládají.
- Aktualizován souhrnný stav: **53 hotovo**, **1 rozděláno**, **2 k úpravě**, **11 čeká na rozhodnutí**.

### v2.0 (8. 11. 2026)
- Dokončeno F0-21: všechny jazykové varianty URL mají explicitní prefix, včetně výchozího jazyka (`/cs`, `/en`).
- Aktualizován souhrnný stav: **52 hotovo**, **1 rozděláno**, **2 k úpravě**, **12 čeká na rozhodnutí**.

### v1.9 (8. 11. 2026)
- Dokončen F1-16: nainstalován PHP-CS-Fixer 3.95.29, nakonfigurován pevný standard `@PER-CS3.0` v `.php-cs-fixer.dist.php` a automaticky naformátováno všech 6 existujících PHP souborů.
- Opakovaná kontrola PHP-CS-Fixer potvrdila **0 souborů k opravě**; PHPStan `level: max` zůstal bez chyb. Automatické testy zatím nejsou součástí projektu a nebyly spouštěny.
- Commit `d8ff580` obsahuje konfiguraci nástroje, Composer závislost a formátovací změny.
- Aktualizován souhrnný stav: **48 hotovo**, **1 rozděláno**, **2 k úpravě**, **16 čeká na rozhodnutí**.

### v1.8 (8. 11. 2026)
- Schválen a do ZAMER zapsán standard PHP kódu **PER Coding Style 3.0 (PER-CS 3.0)**.
- Zahájen F1-16: zbývá nastavit a ověřit nástroj pro kontrolu/formátování kódu.
- Aktualizován souhrnný stav: **47 hotovo**, **2 rozděláno**, **2 k úpravě**, **16 čeká na rozhodnutí**.

### v1.7 (8. 11. 2026)
- Dokončeny F1-14 a F1-15: konfigurace PHPStan na `level: max` a oprava všech nálezů v kostře bez baseline.
- Ověřeno čisté dokončení `composer phpstan`.
- Aktualizován souhrnný stav: **47 hotovo**, **1 rozděláno**, **2 k úpravě**, **16 čeká na rozhodnutí**.

### v1.6 (8. 11. 2026)
- Dokončen F1-13: ověřeny přímé vývojové závislosti PHPStan a všechna rozšíření; doplněny a nainstalovány `phpstan/phpstan-deprecation-rules` 2.0.5.
- Composer potvrdil automatickou registraci Nette, strict a deprecation pravidel přes `extension-installer`; instalace proběhla bez bezpečnostních upozornění.
- Aktualizován souhrnný stav: **45 hotovo**, **1 rozděláno**, **2 k úpravě**, **16 čeká na rozhodnutí**.
### v1.5 (8. 11. 2026)
- Dokončen F1-12: ověřena přímá závislost `nette/database` ve verzi 3.2.10; shodná verze je nainstalována i uzamčena v `composer.lock`.
- Aktualizován souhrnný stav: **44 hotovo**, **1 rozděláno**, **2 k úpravě**, **16 čeká na rozhodnutí**.
### v1.4 (8. 11. 2026)
- Dokončen F1-11: vytvořen lokální `config/local.neon` s ovladačem `pdo_mysql` a účtem `argomi_app`; ověřeno sestavení Nette DI kontejneru přes `Bootstrap.php`.
- Samotné sestavení kontejneru nepotvrzuje navázání databázového spojení; jeho ověření zůstává na pozdější krok.
- Aktualizován souhrnný stav: **43 hotovo**, **1 rozděláno**, **2 k úpravě**, **16 čeká na rozhodnutí**.
### v1.3 (8. 11. 2026)
- Dokončen F1-10: ověřena existující databáze `argomi_bestshop` s `utf8mb4` / `utf8mb4_0900_ai_ci`; zachováno všech 47 existujících tabulek.
- Vytvořeny účty `argomi_app` a `argomi_migrator` s hesly generovanými MySQL. Aplikační účet má pouze SELECT/INSERT/UPDATE/DELETE; migrační účet má navíc CREATE/ALTER/DROP/INDEX/REFERENCES. Oba účty jsou omezené na `argomi_bestshop.*` a jejich přihlášení bylo ověřeno.- Dokončen také F3-21: oddělení databázových účtů aplikace a migrací.
- Aktualizován souhrnný stav: **42 hotovo**, **1 rozděláno**, **2 k úpravě**, **16 čeká na rozhodnutí**.

### v1.2 (8. 11. 2026)
- Dokončen F1-09: minimální verze PHP projektu zvýšena na 8.3; nastaven `config.platform.php=8.3.0` a `sort-packages=true`; zachovány existující Composer skripty `phpstan` a `tester`.
- `composer update --lock` synchronizoval metadata `composer.lock` bez změny verzí závislostí. Ověřeno `composer validate --no-check-publish` a `composer check-platform-reqs` na PHP 8.5.12.
- Commit `09c7469` nahrán na GitHub; aktualizován souhrnný stav: **40 hotovo**, **1 rozděláno**, **2 k úpravě**, **16 čeká na rozhodnutí**.

### v1.1 (8. 11. 2026)
- Dokončen F1-08: ověřena konfigurace PHP 8.5.12 v CLI i Apache (`apache2handler`); oba používají stejný `php.ini`. Potvrzeny `memory_limit=512M`, `error_reporting=E_ALL`, `display_errors=On`, `display_startup_errors=On` a `log_errors=On`; konfigurace nevyžaduje změny.
- Aktualizován souhrnný stav: **39 hotovo**, **1 rozděláno**, **2 k úpravě**, **16 čeká na rozhodnutí**.

### v0.9 (8. 11. 2026)
- Dokončen F1-07: vytvořen a ověřen kořenový `.editorconfig` (UTF-8, LF, koncový nový řádek, mezery; 4 mezery pro výchozí soubory, 2 pro konfigurace a frontend, CRLF pro `.bat`/`.cmd`).
- Aktualizován souhrnný stav: **38 hotovo**, **1 rozděláno**, **2 k úpravě**, **16 čeká na rozhodnutí**.

### v0.8 (8. 11. 2026)
- Dokončen F1-06: ověřena pravidla `.gitignore` pro `vendor/`, `node_modules/`, `temp/`, `log/`, `config/local.neon` a `www/assets/`; Git tyto cesty nesleduje a všechna pravidla se správně uplatňují.
- Aktualizován souhrnný stav: **37 hotovo**, **1 rozděláno**, **2 k úpravě**, **16 čeká na rozhodnutí**.

### v0.7 (8. 11. 2026)
- Dokončen F1-04: ověřena konfigurace Apache virtuálního hostu; HTTP i HTTPS používají `C:/laragon/www/argomi-bestshop/www` jako `DocumentRoot`.
- Aktualizován souhrnný stav: **36 hotovo**, **1 rozděláno**, **2 k úpravě**, **16 čeká na rozhodnutí**.

### v0.6 (8. 11. 2026)
- Dokončen F1-03: v Laragonu povoleno a ověřeno všech 8 požadovaných PHP rozšíření v aktivním PHP CLI.
- Aktualizován souhrnný stav: **35 hotovo**, **1 rozděláno**, **2 k úpravě**, **16 čeká na rozhodnutí**.

### v0.5 (8. 11. 2026)
- Dokončen F1-02: ověřeny a aktualizovány nástroje vývojového prostředí.
- Ověřené verze: PHP 8.5.12, Composer 2.11.1, Node.js 26.13.0, npm 12.2.2, MySQL 8.4.13 a Git for Windows 2.56.0.windows.4.
- Ověřen Composer platform check; `npm ci` a `npm run build` proběhly úspěšně bez zranitelností v npm auditu.
- MySQL 8.4.13 úspěšně spustil obnovený datový adresář; databáze `argomi_bestshop` obsahuje 47 tabulek.
- GitHub připojení ověřeno příkazem `git ls-remote origin HEAD`; pracovní větev `main` je synchronizovaná s `origin/main`.
- Aktualizován souhrnný stav: **34 hotovo**, **1 rozděláno**, **2 k úpravě**, **16 čeká na rozhodnutí**.

### v0.4 (8. 11. 2026)
- Dokončen F1-01: úklid výchozí Nette kostry a sjednocení metadat projektu.
- Ověřeno `composer validate --no-check-publish`, `npm ci` a `npm run build`; metadata Composer lock synchronizována bez změny verzí závislostí.
- Aktualizován souhrnný stav: **33 hotovo**, **1 rozděláno**, **2 k úpravě**, **16 čeká na rozhodnutí**.

### v0.3 (8. 11. 2026)
- Dokončena a integrována Nextras Migrations v Nette DI (`common.neon`) (F3-02).
- Zprovozněny a ověřeny migrační skupiny: `structures`, `basic-data`, `dummy-data`.
- Zprovozněn konzolový příkaz přes Contributte Console `php bin/console migrations:continue` (F3-18).
- Schváleno rozhodnutí ponechat monolitický DDL soubor `2026-11-04-200000-init.sql` pro Vlnu 1 s inkrementálními přírůstky do budoucna (F3-05).
- Uzavřena 3 klíčová architektonická rozhodnutí:
  - **F3-26:** Databázový přístup určen přes čistý **Nette Database Explorer** s dotazy striktně v repozitářích přes DI a návratem typovaných readonly DTO (žádné dotazy v presenterech, ActiveRow nepřekračuje repozitář).
  - **F3-27:** Spouštění migrací na produkci určeno **automaticky v CI/CD pipeline / deploy skriptu přes CLI**.
  - **F3-28:** Rollback strategie určena **výhradně přes pre-migration dump/snapshot DB** a obnovením ze zálohy v případě chyby.
- Zahájena příprava zjednodušeného Composer příkazu pro vývojový reset databáze `composer db:reset` (F3-16).
- Aktualizována souhrnná statistika: **25 hotovo**, **2 rozděláno**, **18 čeká na rozhodnutí**.

### v0.2 (4. 11. 2026)
- Převzetí a ověření schématu v1 (`2026-11-04-200000-init.sql`), základních dat (`2026-11-04-201000-basic-data.sql`) a demo dat (`2026-11-04-202000-demo-products.sql`).
- Upřesnění dekompozice na Vlny 1 až 4.

### v0.1 (říjen 2026)
- Výchozí návrh a rozpad na 528 kroků a 22 fází.

### v2.66 (13. 11. 2026)
- Zahájen F2-04: schválena pevná přesnost `Quantity` na tři desetinná místa, odpovídající množstevním sloupcům `DECIMAL(12,3)`. Implementován základní hodnotový objekt a výjimka pro neplatný desetinný vstup; probíhá lokální ověření.
- Souhrn: **105 hotovo**, **1 rozděláno**, **1 k úpravě**, **438 plán**, **2 zrušeno**.


### v2.81 (14. 11. 2026)
- Dokončen F2-11: registrace posluchačů přes DI tag `domainEventListener` je funkčně ověřena. Test potvrdil doručení události tagovanému posluchači a sdílení jediné instance dispatcheru přes aplikační rozhraní i konkrétní implementaci.
- Uživatel potvrdil čisté lokální kontroly přes `check.bat` (PHPStan, PHP-CS-Fixer, Deptrac) a odstranění dočasné testovací registrace z `config/local.neon`.
- F2: **11 hotovo**, **0 rozděláno**, **5 plán**. Celkový souhrn: **113 hotovo**, **0 rozděláno**, **1 k úpravě**, **430 plán**, **2 zrušeno**.

### v2.80 (14. 11. 2026)
- F2-11: zahájena registrace posluchačů přes DI tag `domainEventListener`; dispatcher přijímá tagované služby při kompilaci kontejneru.

### v2.79 (14. 11. 2026)
- Dokončen F2-10: implementována doménová událost, aplikační kontrakty posluchače a dispatcheru a synchronní infrastrukturní dispatcher. Lokálně potvrzeny všechny aktivní kontroly přes `check.bat` (PHPStan, PHP-CS-Fixer, Deptrac) i funkční testy filtrování, pořadí, opakovaného dispatchování z generátoru, propagace výjimek, prázdného dispatcheru a registrace služby v Nette DI. Zastaralá cache DI kontejneru byla po vymazání obnovena a registrace následně úspěšně ověřena.
- F2-11 zůstává navazujícím krokem pro automatickou registraci posluchačů přes DI tagy.
- F2: **10 hotovo**, **0 rozděláno**, **6 plán**. Celkový souhrn: **112 hotovo**, **0 rozděláno**, **1 k úpravě**, **431 plán**, **2 zrušeno**.

### v2.77 (14. 11. 2026)
- Dokončen F2-09: společná hierarchie doménových výjimek a specializované výjimky jsou implementovány a zdokumentovány. Zachována kompatibilita s nativními PHP `\DomainException` a `\InvalidArgumentException`; `DefaultCurrencyNotFoundException` zůstává samostatnou `RuntimeException`.
- Uživatel potvrdil úspěšné lokální kontroly přes `check.bat`: PHPStan, PHP-CS-Fixer a Deptrac bez chyb. Funkční test dědičnosti a zachytávání všech relevantních výjimek prošel.
- F2: **9 hotovo**, **0 rozděláno**, **7 plán**. Celkový souhrn: **111 hotovo**, **0 rozděláno**, **1 k úpravě**, **433 plán**, **2 zrušeno**.

### v2.76 (14. 11. 2026)
- Zahájen F2-09: přidány společné typy `DomainException`, `NotFoundException` a `InvalidInputException`. Doménová větev zůstává kompatibilní s PHP `\DomainException` a neplatné vstupy s PHP `\InvalidArgumentException`.
- Schválena zásada nepřevádět stávající výjimky mechanicky: chybějící konfigurace zůstává odlišena od nenalezeného doménového objektu. Rozhodnutí je zapsáno v `ZAMER.md`; lokální ověření F2-09 čeká na dokončení.
- F2: **8 hotovo**, **1 rozděláno**, **7 plán**. Celkový souhrn: **110 hotovo**, **1 rozděláno**, **1 k úpravě**, **433 plán**, **2 zrušeno**.

### v2.82 (14. 11. 2026)
- Zahájen F2-12: přidán aplikační kontrakt `Shared\Application\Transaction\Transaction::run()` a infrastrukturní adaptér `NetteTransaction` nad Nette Database Explorerem. Adaptér je explicitně registrován v DI; rozhraní se má autowirovat přes jedinou produkční implementaci.
- Dokumentovány commit/rollback pravidla, vnořování transakcí a hranice databázové atomicity vůči externím vedlejším účinkům synchronních posluchačů událostí.
- Implementace čeká na stažení do Laragonu, funkční ověření rollbacku/commitů/vnoření a čisté aktivní kontroly přes `check.bat`.
- F2: **11 hotovo**, **1 rozděláno**, **4 plán**. Celkový souhrn: **113 hotovo**, **1 rozděláno**, **1 k úpravě**, **429 plán**, **2 zrušeno**.


### v2.98 (15. 11. 2026)
- Dokončen F2-15: potvrzena a zdokumentována architektonická izolace `Shared` pomocí existujícího pravidla Deptrac. `composer arch` je součástí lokálních kontrol i GitHub Actions; nebyla přidána duplicitní kontrolní vrstva.
- F2: **16 hotovo**, **0 rozděláno**, **4 plán**. Celkový souhrn: **119 hotovo**, **0 rozděláno**, **2 k úpravě**, **429 plán**, **2 zrušeno**.

### v3.15 (15. 11. 2026)
- Dokončen F3-23 bez duplicitní implementace: existující GitHub Actions workflow již vytváří izolovanou databázi na `mysql:8.4`, aplikuje všechny dopředné migrace a vyžaduje MySQL integrační testy.
- Ověřen poslední běh workflow #233 na commitu `79f0d771`: migrace i všechny následné kroky CI prošly. Schéma obsahuje `CHECK` nad `minor_units` a složený FK `iso4217_currency(code, minor_units)`; MySQL 8.4 obě omezení přijalo.
- Nebyla měněna historická migrace ani přidáván zbytečný test/workflow. F3: **24 hotovo**, **0 rozděláno**, **9 plán**, **1 zrušeno**. Celkový souhrn: **136 hotovo**, **0 rozděláno**, **1 k úpravě**, **415 plán**, **2 zrušeno**.
### v3.30 (16. 11. 2026)
- Dokončen F4-02: typovaný databázový `MessageStore`, neměnný `MessageCatalog` a pevné mapování tří překladových domén. Integrační test ověřuje skutečnou registraci DI, načítání cs/en ze všech tří tabulek, chybějící klíče, neměnnost katalogu a jediný SELECT na načtení.
- GitHub Actions i uživatelovo lokální `check.bat` úspěšně prošly. F4-02 uzavřen jako HOTOVO.
- F4: **2 hotovo**, **0 rozděláno**, **24 plán**, **3 zrušeno**. Celkový souhrn: **147 hotovo**, **0 rozděláno**, **1 k úpravě**, **401 plán**, **5 zrušeno**.

### v3.30 (16. 11. 2026)
- Zahájen F4-03: přidán cacheovaný `MessageStore` nad Nette Cache, oddělené klíče pro doménu a locale a tagová invalidace přes `MessageCacheInvalidator`. Databázové úložiště zůstává interním detailem dekorátoru.
- Přidán integrační test cache pro opakované načtení, oddělení domén/jazyků a cílenou i úplnou invalidaci. Čeká na CI a lokální ověření.
- F4: **2 hotovo**, **1 rozděláno**, **23 plán**, **3 zrušeno**. Celkový souhrn: **147 hotovo**, **1 rozděláno**, **1 k úpravě**, **400 plán**, **5 zrušeno**.

### v3.29 (16. 11. 2026)
- GitHub Actions běh #315 na commitu `d395a4a` úspěšně dokončil izolované MySQL 8.4 migrace, všechny automatické testy včetně `MessageStoreIntegration.phpt`, PHPStan, coding standard a Deptrac.
- F4-02 zůstává rozpracovaný do potvrzení lokálního `check.bat` uživatelem; rozsah ani souhrn kroků se nemění.

### v3.28 (16. 11. 2026)
- Zahájen F4-02: přidány `MessageDomain`, aplikační kontrakt `MessageStore`, neměnný DTO `MessageCatalog` a databázová implementace `DatabaseMessageStore`. Každé načtení vybírá jednu z doménových tabulek pevným mapováním a provede jediný dotaz filtrovaný podle locale; fallback ani cache se zde neřeší.
- `TranslationExtension` registruje databázové úložiště v DI. Přidán integrační test doménového oddělení, jazykového filtrování, prázdného katalogu, neměnnosti návratových dat a počtu dotazů. Lokální ověření zatím čeká.
- Zpřesněn plán podle DB-only pravidla a dokončené migrace F3-31: F4-12 zrušen, F4-13 přesměrován na databázové tabulky, duplicitní F4-26 a F4-28 zrušeny.
- F4: **1 hotovo**, **1 rozpracováno**, **24 plán**, **3 zrušeno**. Celkový souhrn: **146 hotovo**, **1 rozpracováno**, **1 k úpravě**, **401 plán**, **5 zrušeno**.

### v3.27 (16. 11. 2026)
- Dokončen F4-01: připravena struktura modulu Translation (`Api`, `Application`, `Domain`, `Infrastructure/DI`, `Infrastructure/Persistence`) a konvenčně registrovaná `TranslationExtension` odvozená od `Nette\DI\CompilerExtension`. Bootstrap ji najde podle již existujícího `ModuleRegistry`; centrální registrace ani souborové překladové katalogy se nepřidávají.
- Integrační test `tests/Modules/Translation/TranslationExtension.phpt` ověřuje přítomnost modulu v registru, platnost DI extension a její skutečné objevení při kompilaci kontejneru přes Bootstrap. Uživatel potvrdil `All active checks passed.`; GitHub Actions běh #308 na commitu `945deca` úspěšně dokončil migrace, MySQL integrační testy, PHPStan, coding standard a Deptrac.
- F4: **1 hotovo**, **0 rozděláno**, **28 plán**. Celkový souhrn: **146 hotovo**, **0 rozděláno**, **1 k úpravě**, **405 plán**, **2 zrušeno**.

### v3.26 (16. 11. 2026)
- Zahájen F4-01: připravena struktura modulu Translation (`Api`, `Application`, `Domain`, `Infrastructure/DI`, `Infrastructure/Persistence`) a `TranslationExtension` odvozená od `Nette\DI\CompilerExtension`. Bootstrap ji najde podle již existujícího `ModuleRegistry`; centrální registrace ani souborové překladové katalogy se nepřidávají.
- Přidán `tests/Modules/Translation/TranslationExtension.phpt`, který ověřuje přítomnost modulu v registru, platnost DI extension a její skutečné objevení při kompilaci kontejneru přes Bootstrap. Lokální ověření uživatelem zatím čeká.
- F4: **0 hotovo**, **1 rozděláno**, **28 plán**. Celkový souhrn: **145 hotovo**, **1 rozděláno**, **1 k úpravě**, **405 plán**, **2 zrušeno**.

### v3.25 (15. 11. 2026)
- Dokončen F3-32: všechny čtyři demo objednávky jsou označeny a databázově odděleny od provozního Outboxu i skladových pohybů; běžné objednávky zůstávají funkční. Integrační test ověřuje klasifikaci, neměnnost, shodu Outbox vazby a payloadu, zákaz demo vedlejších efektů i zachování běžného provozu.
- Obě dopředné migrace (`protect-demo-orders` a `classify-demo-orders`) uživatel úspěšně aplikoval; následné spuštění potvrdilo, že nezůstala žádná čekající migrace. `check.bat` skončil výsledkem `All active checks passed.`
- Aktualizovány `docs/schema.md` na revizi 1.9 a `docs/DATABASE.md` na revizi 2.0.
- F3: **33 hotovo**, **0 rozděláno**, **0 plán**, **1 zrušeno**. Celkový souhrn: **145 hotovo**, **0 rozděláno**, **1 k úpravě**, **406 plán**, **2 zrušeno**.

### v3.24 (15. 11. 2026)
- Zahájen F3-32: přidáno `shop_order.is_demo`, FK `outbox_message.shop_order_id`, databázové triggery proti provozním Outbox událostem i skladovým pohybům demo objednávek a explicitní kontrakt pro události `order.*`. Všechny čtyři generace demo objednávek (`2026-000001` až `2026-000004`) jsou označeny samostatnou seed migrací.
- Doplněny integrační testy klasifikace a izolace Outboxu; lokální aplikace migrací a `check.bat` čekají na potvrzení.

### v3.23 (15. 11. 2026)
- Dokončen F3-31: systémové překlady byly rozděleny do vlastnických tabulek Catalog, Cart a Checkout. Dopředná migrace zachovala všech 18 záznamů a všechna metadata; starou centrální tabulku odstranila až po úplné kontrole shody. Test ověřil počty 8/4/6, klíče, jazyky, ochranné příznaky, unikátní indexy a jazykové FK.
- Aktualizovány `docs/schema.md` na revizi 1.7 a `docs/TRANSLATIONS.md` na revizi 1.4. Translation nyní vlastní společnou jazykovou infrastrukturu; systémové texty patří příslušným doménám.
- Uživatel potvrdil `All active checks passed.`
- F3: **32 hotovo**, **0 rozděláno**, **1 plán**, **1 zrušeno**. Celkový souhrn: **144 hotovo**, **0 rozděláno**, **1 k úpravě**, **407 plán**, **2 zrušeno**.

### v3.22 (15. 11. 2026)
- Dokončen F3-30: doplněny úplné české a anglické texty a SEO metadata tří demo produktů, dvě úplné uzavřené demo objednávky s adresními a položkovými snapshoty, počáteční skladové příjmy a osm systémových textů v obou jazycích.
- Nová opravná seed migrace doplnila dva krátké popisy. `DemoDataIntegrity.phpt` ověřuje počet a přesnost počátečních pohybů dynamicky podle kladných stavů `stock_item`; `DatabaseProductRepositoryIntegration.phpt` odpovídá novému kompletnímu textu produktu.
- Uživatel potvrdil `All active checks passed.`. `docs/schema.md` aktualizováno na revizi 1.6 včetně pravidel skladového deníku a zdrojových demo migrací.
- F3: **31 hotovo**, **0 rozděláno**, **2 plán**, **1 zrušeno**. Celkový souhrn: **143 hotovo**, **0 rozděláno**, **1 k úpravě**, **408 plán**, **2 zrušeno**.

### v3.21 (15. 11. 2026)
- Dokončen F3-29: integrační test `DefaultVariantSwitchIntegration.phpt` ověřuje databázový unikátní index nad generovaným `default_flag`, zákaz dvou výchozích variant jednoho produktu, zachování stavu po neúspěšném pokusu, rollback savepointu a transakční přepnutí.
- Uživatel potvrdil úspěšný samostatný test i kompletní `check.bat`; databázová struktura nevyžadovala novou migraci.
- `docs/schema.md` aktualizováno na revizi 1.5; doplněno pravidlo jediné výchozí varianty produktu a transakčního přepnutí.
- F3: **30 hotovo**, **0 rozděláno**, **3 plán**, **1 zrušeno**. Celkový souhrn: **142 hotovo**, **0 rozděláno**, **1 k úpravě**, **409 plán**, **2 zrušeno**.

### v3.20 (15. 11. 2026)
- Dokončen F3-28: dopředná migrace `2026-11-15-180000-archive-products-and-variants.sql` zavádí archivaci produktů místo fyzického mazání. Archivace produktu automaticky deaktivuje jeho aktivní varianty; databáze nedovolí aktivní variantu archivovaného produktu ani její opětovnou aktivaci.
- FK `product_variant.product_id` používá `ON DELETE RESTRICT`; samostatné databázové triggery odmítají přímé `DELETE` produktů i variant, včetně produktů bez variant. Historické vazby a záznamy zůstávají zachovány.
- Integrační test `ProductArchivalIntegration.phpt` ověřil archivaci, deaktivaci variant, zákaz neplatné aktivace, zákaz fyzického mazání a zachování záznamů. Uživatel potvrdil úspěšný samostatný test i kompletní `check.bat`.
- `docs/schema.md` aktualizováno na revizi 1.4; doplněny archivační invarianty a zdrojová migrace.
- F3: **29 hotovo**, **0 rozděláno**, **4 plán**, **1 zrušeno**. Celkový souhrn: **141 hotovo**, **0 rozděláno**, **1 k úpravě**, **410 plán**, **2 zrušeno**.

### v3.19 (15. 11. 2026)
- Dokončen F3-27: dopředná migrace `2026-11-15-170000-order-accounting-invariants.sql` přidala `shop_order.adjustments_net_minor`, lokální `CHECK` invarianty a databázové triggery pro agregované ověření při uzavření objednávky.
- Účetní model stanoví `line_gross_minor = line_net_minor + line_tax_minor` a `grand_total_minor = subtotal_net_minor + adjustments_net_minor + tax_total_minor`; `tax_total_minor` zahrnuje daň z položek i úprav. `placed_at IS NOT NULL` uzavírá účetní snapshot. Po uzavření jsou chráněny finanční souhrny, měna a daňový režim, položky, jejich volby i úpravy; nefinanční změny objednávky zůstávají povolené.
- MySQL integrační test `OrderAccountingIntegration.phpt` ověřil uzavření konzistentní objednávky, odmítnutí nekonzistentních součtů, ochranu draftů pomocí `CHECK` a neměnnost uzavřeného snapshotu. Uživatel potvrdil `All active checks passed.`
- `docs/schema.md` aktualizováno na revizi 1.3; doplněny účetní invarianty objednávek a zdrojová migrace.
- F3: **28 hotovo**, **0 rozděláno**, **5 plán**, **1 zrušeno**. Celkový souhrn: **140 hotovo**, **0 rozděláno**, **1 k úpravě**, **411 plán**, **2 zrušeno**.
### v3.18 (15. 11. 2026)
- Dokončen F3-26: dopředná migrace doplnila 11 chybějících cizích klíčů ze sloupců `locale` na `language(code)`. Všech 13 locale vazeb je nyní chráněno; povinné překlady a `cart`/`shop_order` používají `ON DELETE RESTRICT`, volitelné `customer.locale` používá `ON DELETE SET NULL`.
- Integrační test ověřuje všech 13 FK v `information_schema`, odmítnutí odstranění používaného jazyka a zachování zákazníka při nastavení `locale` na `NULL`. Uživatel potvrdil úspěšnou lokální migraci i `All active checks passed.`
- `docs/schema.md` aktualizováno na revizi 1.2: 49 tabulek, 72 FK, doplněny locale vazby do diagramu, pravidla mazání a zdrojová migrace.
- F3: **27 hotovo**, **0 rozděláno**, **6 plán**, **1 zrušeno**. Celkový souhrn: **139 hotovo**, **0 rozděláno**, **1 k úpravě**, **411 plán**, **2 zrušeno**.

### v3.17 (15. 11. 2026)
- Dokončen F3-25: `docs/schema.md` revize 1.1 popisuje význam tabulek a datové invarianty, přesnou kanonizaci SHA-256 hashe varianty a pravidla cizích klíčů/mazacích akcí. Při kontrole byla opravena poškozená část seznamu kanonizace a doplněn úplný namespace `App\\Modules\\Catalog\\Domain\\Variant\\VariantCombinationHash`.
- Uživatel potvrdil `All active checks passed.` a následně správný obsah dokumentace i v lokálním prostředí.
- F3: **26 hotovo**, **0 rozděláno**, **6 plán**, **1 zrušeno**. Celkový souhrn: **138 hotovo**, **0 rozděláno**, **1 k úpravě**, **412 plán**, **2 zrušeno**.

### v3.16 (15. 11. 2026)
- Dokončen F3-24: dopředná migrace mění obě rizikové vazby v `product_variant_attribute_value` z `ON DELETE CASCADE` na `ON DELETE RESTRICT`. Mazání osy varianty ani použité enum hodnoty tak nemůže potichu odstranit obchodní data varianty; překlady enum hodnot zůstávají samostatně na `CASCADE`.
- Migrace byla lokálně úspěšně provedena na MySQL 8.4. Ověřený výpis `SHOW CREATE TABLE` potvrzuje obě omezení `RESTRICT`. Integrační test ověřuje odmítnutí obou mazání a zachování obou přiřazení; uživatel potvrdil úspěšný samostatný test i kompletní `check.bat`.
- GitHub Actions běh #238 na commitu `645d9ce` skončil úspěšně.
- F3: **25 hotovo**, **0 rozděláno**, **8 plán**, **1 zrušeno**. Celkový souhrn: **137 hotovo**, **0 rozděláno**, **1 k úpravě**, **414 plán**, **2 zrušeno**.


### v3.13 (15. 11. 2026)
- Dokončen F3-19: deterministická kanonizace kombinací variant a SHA-256 hash v Catalog. Jednotkový test pokrývá řazení, normalizaci čísel včetně záporné nuly, bool/enum/text, UTF-8, escapování a neplatné vstupy; MySQL integrační test potvrzuje shodu PHP SHA-256 s `SHA2(..., 256)` pro demo varianty.
- Uživatel potvrdil oba samostatné testy a kompletní `check.bat`: Nette Tester 19 testů OK, PHPStan bez chyb, PHP-CS-Fixer 0 souborů k opravě a Deptrac 0 porušení.
- F3: **22 hotovo**, **0 rozděláno**, **11 plán**, **1 zrušeno**. Celkový souhrn: **134 hotovo**, **0 rozděláno**, **1 k úpravě**, **417 plán**, **2 zrušeno**.

### v3.12 (15. 11. 2026)
- Dokončen F3-15: sjednocený integrační bootstrap, oddělená testovací databáze a účty, dokumentace a izolovaná testovací konzole jsou ověřeny. GitHub Actions používá MySQL 8.4, aplikuje dopředné migrace výhradně na testovací databázi a vyžaduje integrační testy; následně spouští Composer audit, PHPStan, coding standard a Deptrac.
- GitHub Actions běh prošel; po `git pull` uživatel potvrdil `All active checks passed.` také lokálně. Vývojová databáze nebyla CI použita.
- F3: **21 hotovo**, **0 rozděláno**, **12 plán**, **1 zrušeno**. Celkový souhrn: **133 hotovo**, **0 rozděláno**, **1 k úpravě**, **418 plán**, **2 zrušeno**.

### v3.10 (15. 11. 2026)
- Dokončen F3-14: audit bezpečného skládání SQL nad 57 PHP soubory aplikačního kódu a relevantními databázovými integračními testy nenašel SQL injection přes konkatenaci uživatelského vstupu.
- Zpřísněn `DbResetCommand`: před destruktivní operací validuje celý seznam databázových objektů a povoluje pouze `BASE TABLE` a `VIEW`; názvy identifikátorů escapuje přes DBAL. Přidán regresní test odmítnutí neočekávaného typu objektu a dokumentována pravidla parametrizace hodnot, allowlistu/escapování identifikátorů a zákaz uživatelských SQL fragmentů.
- Uživatel potvrdil samostatný `DbResetCommandSafety.phpt`, kompletní `composer test` (17 testů OK) a čistý PHPStan. Samostatný Outbox test po přechodném selhání rovněž prošel.
- F3: **20 hotovo**, **0 rozděláno**, **0 k úpravě**, **13 plán**, **1 zrušeno**. Celkový souhrn: **132 hotovo**, **0 rozděláno**, **1 k úpravě**, **417 plán**, **2 zrušeno**.

### v3.09 (15. 11. 2026)
- Dokončen F3-13: vestavěný `Nette\Bridges\DatabaseTracy\ConnectionPanel` zobrazuje SQL dotazy pouze při explicitním `app.environment: development`. `DebugModePolicy` fail-closed odmítá `testing`, `production`, chybějící i neznámé prostředí; diagnostický presenter navíc kontroluje Tracy debug režim.
- V prohlížeči ověřena diagnostická stránka: 2 aktivní jazyky, 3 SQL dotazy a naměřený čas 5,5 ms. V samostatném spuštění s `local.testing.neon` Tracy panel nebyl aktivní a přímý přístup na diagnostickou URL skončil 404. Dočasný vstupní bod `www/testing.php` byl po ověření odstraněn.
- PHPStan a test `DebugModePolicy.phpt` prošly; uživatel potvrdil funkční chování v development i blokaci v testing.
- F3: **19 hotovo**, **0 rozděláno**, **0 k úpravě**, **14 plán**, **1 zrušeno**. Celkový souhrn: **131 hotovo**, **0 rozděláno**, **1 k úpravě**, **418 plán**, **2 zrušeno**.

### v3.08 (15. 11. 2026)
- Dokončen F3-12: nový fail-closed MySQL integrační test `TransactionIntegration.phpt` ověřuje skutečnou registraci `Transaction` / `NetteTransaction` v Nette DI, commit, rollback, propagaci `Exception` a `Error` a vnořené transakce včetně sdílené atomicity bez savepointů.
- Uživatel potvrdil úspěšný samostatný integrační test i kompletní `check.bat`: všechny aktivní kontroly prošly. Produkční transakční adaptér nebylo nutné měnit.
- F3: **18 hotovo**, **0 rozděláno**, **0 k úpravě**, **15 plán**, **1 zrušeno**. Celkový souhrn: **130 hotovo**, **0 rozděláno**, **1 k úpravě**, **419 plán**, **2 zrušeno**.

### v3.07 (15. 11. 2026)
- Dokončeny F3-10 a F3-11: první čtecí repozitář katalogu a typované DTO produktu i překladů. Repozitář používá Nette Database Explorer, mapuje `ActiveRow` na DTO uvnitř persistence vrstvy a je automaticky registrován přes konvenci `*Repository` v Nette DI.
- Fail-closed MySQL integrační test ověřuje produkt podle ID/kódu, nenalezené záznamy, UTC časové údaje a překlady. Po přesunu interních DTO do `Catalog/Application/Dto` Deptrac respektuje hranici CatalogApi/CatalogInternal; konfigurace architektury nebyla oslabena.
- Uživatel potvrdil úspěšné kompletní `check.bat`: všechny aktivní kontroly prošly.
- F3: **17 hotovo**, **0 rozděláno**, **0 k úpravě**, **16 plán**, **1 zrušeno**. Celkový souhrn: **129 hotovo**, **0 rozděláno**, **1 k úpravě**, **420 plán**, **2 zrušeno**.
### v3.05 (15. 11. 2026)
- Dokončeny F3-08 a F3-09: integrační test `SchemaConventionsIntegration.phpt` ověřuje konvence primárních a cizích klíčů na izolované MySQL testovací databázi; existující `ExplorerRelationsIntegration.phpt` pokrývá výjimky a explicitní relace Nette Database Exploreru bez duplicitního testu.
- Doplněna dopředná migrace pro sjednocení názvu FK `iso4217_currency.iso4217_catalog_release_id`; původní historická migrace zůstala beze změny. Aktualizována databázová dokumentace.
- Uživatel potvrdil oba integrační testy i kompletní `check.bat`: všechny aktivní kontroly prošly.
- F3: **15 hotovo**, **0 rozděláno**, **0 k úpravě**, **18 plán**, **1 zrušeno**. Celkový souhrn: **127 hotovo**, **0 rozděláno**, **1 k úpravě**, **422 plán**, **2 zrušeno**.

### v3.04 (15. 11. 2026)
- Dokončen F3-07: integrační test ověřil `ref()` a `related()` na reálné MySQL testovací databázi včetně vícenásobných cizích klíčů a M:N vazby. Opraveno očekávání testu tak, aby ověřovalo `category_id` vazebního řádku, nikoli jeho vlastní primární ID.
- Uživatel potvrdil úspěšné kompletní `check.bat`: Nette Tester 12 testů OK, PHPStan bez chyb, PHP-CS-Fixer 0 souborů k opravě a Deptrac 0 porušení.
- F3: **13 hotovo**, **0 rozděláno**, **0 k úpravě**, **20 plán**, **1 zrušeno**. Celkový souhrn: **125 hotovo**, **0 rozděláno**, **1 k úpravě**, **424 plán**, **2 zrušeno**.

### v3.03 (15. 11. 2026)
- Uzavřen F3-16: bezpečnostní požadavek na vývojový `db:reset` je již splněn implementací F3-33. Fail-closed kontrola prostředí probíhá před databázovým dotazem; následné kontroly databáze, migračního účtu a dvojí potvrzení zůstávají zachovány.
- Nebyla přidávána duplicitní implementace ani test. Stav byl uzavřen na základě existující implementace a uživatelem potvrzených aktivních kontrol F3-33.
- F2: **20 hotovo**, **0 rozděláno**, **0 plán**. F3: **12 hotovo**, **0 rozděláno**, **0 k úpravě**, **21 plán**, **1 zrušeno**. Celkový souhrn: **124 hotovo**, **0 rozděláno**, **1 k úpravě**, **425 plán**, **2 zrušeno**.

### v3.02 (15. 11. 2026)
- Dokončen F2-20: ověřen kontrakt zpracování Transactional Outbox. Worker poskytuje at-least-once doručení, stabilní `messageId` napříč pokusy, exponenciální retry/backoff, limit pokusů, stav `dead`, evidenci chyb a ochranu lease tokenem.
- Rozšířený MySQL integrační test ověřuje retry, vyčerpání pokusů, chybějící a duplicitní handlery, expirovaný lease i ochranu proti opožděnému workeru. Dokumentace stanovuje idempotenci handlerů, idempotency key pro externí API a limity automatického opakování.
- Uživatel potvrdil, že všechny aktivní kontroly prošly.
- F2: **20 hotovo**, **0 rozděláno**, **0 plán**. Celkový souhrn: **123 hotovo**, **0 rozděláno**, **2 k úpravě**, **425 plán**, **2 zrušeno**.

### v3.01 (15. 11. 2026)
- Dokončen F2-19: aplikační kontrakt Transactional Outbox a atomický zápis jsou již implementovány v rámci F3-34. Integrační test ověřuje zákaz zápisu mimo transakci, potvrzení při úspěchu i rollback při chybě.
- Nebyla přidávána duplicitní implementace; F2-20 zůstává samostatným plánovaným krokem.
- F2: **19 hotovo**, **0 rozděláno**, **1 plán**. Celkový souhrn: **122 hotovo**, **0 rozděláno**, **2 k úpravě**, **426 plán**, **2 zrušeno**.

### v3.00 (15. 11. 2026)
- Dokončen F2-18: dokumentována hranice mezi synchronními interními doménovými událostmi a integračními zprávami Outboxu. Upřesněno, že transakci vlastní aplikační use-case, dispatcher transakci neřídí, výjimka musí opustit nejvyšší transakční callback a externí vedlejší účinky se provádějí až workerem po commitu.
- Rozlišeno interní `DomainEvent` od explicitního Outbox `eventName` a payloadu; automatická serializace interních událostí je zakázána.
- F2: **18 hotovo**, **0 rozděláno**, **2 plán**. Celkový souhrn: **121 hotovo**, **0 rozděláno**, **2 k úpravě**, **427 plán**, **2 zrušeno**.

### v2.99 (15. 11. 2026)
- Dokončen F2-16: v `STRUKTURA.md` jsou stanovena konkrétní kritéria pro umístění kódu do `Shared`, příklady toho, co do něj patří a nepatří, pravidlo výchozího vlastnictví modulu a přesná hranice závislostí. `ZAMER.md` obsahuje stručné závazné shrnutí a odkaz na detailní pravidla.
- F2: **17 hotovo**, **0 rozděláno**, **3 plán**. Celkový souhrn: **120 hotovo**, **0 rozděláno**, **2 k úpravě**, **428 plán**, **2 zrušeno**.

### v2.97 (15. 11. 2026)
- Dokončeny F2-03 a F2-17: lokální migrace katalogu ISO 4217, jednotkové a MySQL integrační testy i všechny aktivní kontroly `check.bat` prošly.
- `Currency` odděluje syntaktickou validaci od existence ISO kódu; databázový katalog vynucuje existenci měny a správnou přesnost 0–4, zatímco obchodní aktivita zůstává samostatná. `CurrencyProvider` poskytuje výchozí a aktivní měny.
- F2: **15 hotovo**, **0 rozděláno**, **5 plán**. Celkový souhrn: **118 hotovo**, **0 rozděláno**, **2 k úpravě**, **430 plán**, **2 zrušeno**.

### v2.96 (15. 11. 2026)
- Zahájena revize F2-03 a F2-17: `Currency` nyní přijímá pouze přesnost 0–4; přidán verzovaný katalog 155 běžných měn podle vydání SIX z 17. 9. 2026.
- Databázový složený cizí klíč vynucuje, že obchodní měna existuje v ISO katalogu a používá jeho přesnost. Aktivita měny zůstává samostatným nastavením obchodu.
- Doplněny jednotkové a MySQL integrační testy; lokální migrace a kontrolní sada čekají na ověření.
- F2: **13 hotovo**, **2 rozděláno**, **5 plán**. Celkový souhrn: **116 hotovo**, **2 rozděláno**, **2 k úpravě**, **432 plán**, **2 zrušeno**.

### v2.95 (15. 11. 2026)
- Dokončen F3-34: uživatel potvrdil úspěšné `check.bat` po změně workeru na postupné claimování jednotlivých zpráv.
- Worker, integrační testy a dokumentace Transactional Outbox jsou dokončeny; CLI příkaz `outbox:work` je připraven pro periodické spuštění cronem po registraci produkčních handlerů.
- F3: **11 hotovo**, **0 rozděláno**, **1 k úpravě**, **21 plán**. Celkový souhrn: **116 hotovo**, **0 rozděláno**, **3 k úpravě**, **433 plán**, **2 zrušeno**.

### v2.92 (15. 11. 2026)
- F3-34: přidán aplikační kontrakt `OutboxWriter` a produkční `DatabaseOutboxWriter`.
- Writer validuje název události, serializuje payload vždy jako JSON objekt, generuje ULID a ukládá explicitní UTC časy s mikrosekundami.
- Writer nezahajuje vlastní transakci a odmítá zápis, pokud sdílené PDO není v aktivní transakci. Tím vynucuje volání uvnitř obchodního `Transaction::run()`.
- Doplněny DI registrace a dokumentace struktury, transakčního kontraktu a databázové persistence. Lokální PHPStan/testy ještě čekají na ověření uživatelem.
- Souhrn beze změny: **115 hotovo**, **1 rozpracováno**, **3 k úpravě**, **433 plán**, **2 zrušeno**.
### v2.91 (15. 11. 2026)
- Ověřena dopředná migrace F3-34 v lokálním prostředí: Nextras Migrations provedly jednu migraci bez chyby.
- Uživatel potvrdil úspěšné `check.bat`: Nette Tester 8 testů OK, PHPStan bez chyb, PHP-CS-Fixer nalezl 0 souborů k opravě a Deptrac 0 porušení.
- F3-34 zůstává rozpracovaný; navazuje testování databázových invariantů a implementace aplikačního writeru/workeru s ověřením transakční atomicity.
- Souhrn beze změny: **115 hotovo**, **1 rozpracováno**, **3 k úpravě**, **433 plán**, **2 zrušeno**.
### v2.90 (15. 11. 2026)
- Dokončen F3-33: uživatel potvrdil čisté aktivní kontroly přes `check.bat`; ochrana `DbResetCommand` odmítá neexplicitní nebo neznámé prostředí před přístupem k databázi.
- Zahájen F3-34: přidána dopředná migrace samostatné tabulky `outbox_message` s ULID identifikátorem, JSON payloadem, stavovým modelem, lease tokenem, CHECK omezeními a indexy pro claim i obnovu expirovaných lease.
- Zapsáno rozhodnutí, že Outbox zůstává fyzicky oddělený od případné obecné databázové fronty. Lokální migrace, integrační testy a ověření atomického zápisu čekají na kontrolu.
- Souhrn: **115 hotovo**, **1 rozpracováno**, **3 k úpravě**, **433 plán**, **2 zrušeno**.

### v2.89 (15. 11. 2026)
- Zahájena implementace F3-33: explicitní fail-closed politika `app.environment`, povolen pouze přesný `development`, kontrola před prvním databázovým dotazem a samostatný test politiky.
- Lokální ověření a nastavení `config/local.neon` zůstávají před označením kroku jako hotového.
- Souhrn: **114 hotovo**, **1 rozpracováno**, **3 k úpravě**, **434 plán**, **2 zrušeno**.

### v2.88 (15. 11. 2026)
- Zpřesněn základní bezpečnostní a architektonický plán podle nezávislé revize: explicitní prostředí pro destruktivní příkazy, ISO 4217 katalog a doménový limit `minorUnits`, hranice synchronních doménových posluchačů, Transactional Outbox s idempotentním workerem a jednotná politika bezpečného logování.
- F2-03 a F3-16 vráceny k úpravě; doplněny kroky F2-17 až F2-20, F3-33 až F3-34 a F14-26. Aktualizovány `ZAMER.md` a `STRUKTURA.md`.
- Souhrn: **114 hotovo**, **0 rozděláno**, **3 k úpravě**, **435 plán**, **2 zrušeno**.

### v2.87 (14. 11. 2026)
- Dokončen F2-14: pět nových testů Nette Tester pokrývá Money/Currency, Quantity, Locale, Clock a PublicId/ULID. Opraveny také dva starší testy logování, které po zapojení Nette Testeru do `check.bat` odhalily chybnou syntaxi a nesprávné očekávání.
- Uživatel potvrdil, že všechny aktivní kontroly `check.bat` prošly: Nette Tester, PHPStan, PHP-CS-Fixer a Deptrac. Testovací sada je součástí lokálního i GitHub Actions kontrolního workflow.
- F2: **14 hotovo**, **0 rozděláno**, **2 plán**. Celkový souhrn: **116 hotovo**, **0 rozděláno**, **1 k úpravě**, **428 plán**, **2 zrušeno**.

### v2.86 (14. 11. 2026)
- Zahájen F2-14: přidáno pět samostatných testovacích souborů Nette Tester pro Money/Currency, Quantity, Locale, Clock a PublicId/ULID.
- Testy pokrývají běžné operace, neplatné vstupy, měnový nesoulad, přesnost tří desetinných míst, UTC, práci s časem, ULID validaci a ochranu proti celočíselnému přetečení. Lokální spuštění a kontrola `check.bat` čekají na ověření uživatelem.
- F2: **13 hotovo**, **1 rozděláno**, **2 plán**. Celkový souhrn: **115 hotovo**, **1 rozděláno**, **1 k úpravě**, **428 plán**, **2 zrušeno**.

### v2.85 (14. 11. 2026)
- Dokončen F2-13: implementována generická strukturálně neměnná `DtoCollection<T>` v aplikační vrstvě Shared. Runtime kontroluje očekávaný typ i všechny položky; kolekce přijímá `iterable`, zachovává pořadí a nabízí přesně typované iterování a čtecí operace.
- Funkční test obsahoval 21 úspěšných kontrol: prázdná/neprázdná kolekce, pořadí, iterace, generátor, nezávislost na vstupním i vráceném poli, ochrana přes iterátor, chybné typy a neplatné indexy. Uživatel potvrdil čistý `check.bat` (PHPStan, PHP-CS-Fixer, Deptrac).
- Aktualizovány kanonické dokumenty `ZAMER.md` a `STRUKTURA.md`, včetně pravidel pro budoucí rozšiřování a opravy číslování kapitol.
- F2: **13 hotovo**, **0 rozděláno**, **3 plán**. Celkový souhrn: **115 hotovo**, **0 rozděláno**, **1 k úpravě**, **429 plán**, **2 zrušeno**.

### v2.84 (14. 11. 2026)
- Dokončen F2-12: aplikační rozhraní `Transaction` a adaptér `NetteTransaction` jsou funkčně ověřeny na izolované SQLite databázi v paměti. Všech 12 kontrol potvrdilo návrat callbacku, commit, rollback, zachování a propagaci původních instancí `Exception` a `Error` i skutečné chování vnořených transakcí Nette Database 3.2.10 bez savepointů.
- Samostatný test Nette DI potvrdil registraci `Transaction` i `NetteTransaction` a jejich rozlišení na stejnou instanci služby. Uživatel potvrdil čistý `check.bat`; poslední formátovací nález PHP-CS-Fixer byl opraven a následná kontrola prošla.
- F2: **12 hotovo**, **0 rozděláno**, **4 plán**. Celkový souhrn: **114 hotovo**, **0 rozděláno**, **1 k úpravě**, **430 plán**, **2 zrušeno**.

### v2.83 (14. 11. 2026)
- Upřesněn aplikační kontrakt transakcí: vnořená volání sdílejí jednu transakci bez savepointů; zachycená vnitřní výjimka sama nevrací vnitřní změny zpět.
- Funkční test na izolované SQLite databázi v paměti potvrdil callback result, commit, rollback a propagaci `Exception` i `Error`. Test vnoření odhalil a doložil skutečné chování Nette Database 3.2.10; lokální DI a `check.bat` zůstávají k ověření.
