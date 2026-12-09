# ArgoMi-BestShop – záměr a rozhodnutí

**Stav:** aktuální kanonický dokument  
**Revize:** 1.69 · 9. 12. 2026
**Navazuje na:** [STRUKTURA](STRUKTURA.md), [DATABASE](DATABASE.md), [TRANSLATIONS](TRANSLATIONS.md), [ROADMAP](ROADMAP.md)

Tento dokument zachycuje záměr projektu a rozhodnutí autora. Nezaměňuje budoucí cíle za hotovou implementaci.

## 1. Vize a priority

ArgoMi-BestShop je modulární e-shop postavený na PHP a Nette. Cílem je nabídnout ucelený systém s rozsáhlou sadou funkcí v jádře, nikoliv skládat základní funkčnost z povinných pluginů třetích stran.

Priority v pořadí:
1. bezpečnost a ochrana dat,
2. čitelná, udržitelná a typově kontrolovaná architektura,
3. úplná a konzistentní funkčnost jádra,
4. výuková hodnota a srozumitelná dokumentace,
5. možnost provozovat samostatné instalace obchodů.

Projekt je modulární monolit. Moduly jsou hranice odpovědností uvnitř jedné aplikace, nikoliv samostatně instalované balíčky.

## 2. Distribuce, repozitář a práva

- GitHub repozitář je **veřejný**.
- Veřejná dostupnost zdrojového kódu sama o sobě neposkytuje právo k jeho používání, kopírování, úpravám ani šíření.
- Projekt není open source a nesmí být označován jako open source.
- Výchozí autorskoprávní stav: **všechna práva vyhrazena**. Připraví se návrh studentské licence a podmínek služby; jejich konečné znění, stejně jako případná licence pro zákazníky a související právní texty, musí před distribucí nebo komerčním spuštěním zkontrolovat právník.
- V repozitáři nesmí zůstat zavádějící metadata MIT, BSD, GPL nebo ISC. Metadata balíčků musí odpovídat proprietárnímu režimu; právní dokumenty musí určit skutečné podmínky.
- Příspěvky třetích stran a oprávnění k jejich začlenění musí být právně ošetřeny před jejich přijetím.

## 3. Provozní model a architektura

- Jedna instalace představuje jeden obchod.
- Každý obchod má vlastní instanci aplikace a vlastní databázi.
- V první architektuře se nepoužívá `shop_id` ani multistore model.
- Aplikace je modulární monolit; veřejná rozhraní modulů a pravidla závislostí jsou popsána v [STRUKTURA](STRUKTURA.md).
- `Shared` je stabilní základní vrstva pouze pro skutečně průřezové doménové typy, aplikační kontrakty a jejich technické adaptéry. Neobsahuje obchodní logiku ani data vlastněná konkrétním modulem a nesmí záviset na žádné interní části aplikace; přesná kritéria a příklady stanoví [STRUKTURA](STRUKTURA.md).
- Rozšiřitelnost se řeší přes interní rozhraní, adaptéry, nastavení a doménové události, ne načítáním libovolného cizího kódu do jádra.
- Funkce určené pro všechny obchody patří do jádra. Externí poskytovatelé plateb, dopravy nebo vyhledávání se připojují přes adaptéry.
- Platební integrace bude používat vlastní rozhraní `PaymentProvider`; konkrétní platební brána se vybere až před produkčním nasazením podle cílového trhu, podporovaných metod, poplatků a podmínek. Objednávkový proces nebude závislý na konkrétním poskytovateli.
- Doručovací integrace bude používat vlastní rozhraní `ShippingProvider` a samostatné adaptéry jednotlivých dopravců. Architektura umožní používat více dopravců současně; konkrétní integrace se vyberou podle cílového trhu a potřeb obchodu.
- Vyhledávání produktů má vlastní rozhraní `ProductSearch`; výchozí implementací je MySQL FULLTEXT. Elasticsearch nebo OpenSearch lze později připojit jako volitelnou implementaci přes stejné rozhraní.

## 4. Technologie a vývojová pravidla

| Oblast | Rozhodnutí |
|---|---|
| PHP | PHP 8.3+ |
| Framework | Nette; Composer constraints `^3.2`, aktuální `composer.lock` resolves hlavní komponenty 3.3.1 |
| Šablony | Latte 3 |
| Databáze | MySQL 8.x, InnoDB, utf8mb4 |
| Přístup k databázi | Nette Database Explorer |
| Migrace | Nextras Migrations, čisté SQL |
| Statická analýza | PHPStan level max, bez baseline |
| Coding standard | PER Coding Style 3.0 (PER-CS 3.0), nástupce PSR-12 |
| Testy | Nette Tester; unit, integrační a architektonické testy podle potřeby |
| Front-end CSS | Sass |
| Bundling | esbuild |
| WYSIWYG editor | HugeRTE (MIT), lokálně hostovaný; vlastní integrace přes Nette Forms a projektový Admin JS |
| Sanitizace HTML | HTMLPurifier 4.19.1; serverový explicitní allowlist, editor není bezpečnostní hranice |
| Obrazové zpracování | Intervention Image 4.4.0 + intervention/gif 5.0.2; originály a WebP deriváty |
| Administrační vzhled | AdminLTE 4.10.2, Bootstrap Icons 1.13.2 |
| Administrační datagrid | Ublaboo Datagrid 7.2.0; použitý v administračním výpisu produktů přes projektový adaptér |
| Front-end framework | Bootstrap 5.3.8; Bootswatch Cosmo 5.3.8 je schválený cíl pro budoucí Front, ale aktuálně není importován do Sass bundle |
| AJAX | Naja 3 |
| Vite | Nepoužívat |
| Dependency Injection | Striktní konstruktorová injekce |
| Debug | Tracy ve vývojovém prostředí |

Ublaboo Datagrid 7.2.0 je nainstalován a používá se v administračním seznamu produktů. UI jej obaluje vlastními datovými zdroji a továrnou; doménové moduly na knihovně nezávisí.

Front-end assety se sestavují vlastními skripty Sass a esbuild. Front a Admin mají oddělené vstupy a výstupy. Nesmí se do projektu vrátit Vite jen proto, že jej obsahuje výchozí Nette skeleton.

Vývojovým prostředím projektu je Laragon na Windows. Docker ani DDEV se zavádět nebudou. Přenositelnost na další počítač zajistí zdokumentované a verzované požadavky na nástroje a jejich verze, instalační postup pro Laragon a reprodukovatelný postup zkopírování projektu. Cílem je po instalaci odpovídajících verzí Laragonu a nástrojů pokračovat s kopií projektu bez změny architektury.

Pravidla:
- `declare(strict_types=1);` v PHP souborech.
- PHP kód dodržuje **PER Coding Style 3.0 (PER-CS 3.0)**; kontrolu a automatické formátování zajišťuje projektový coding-standard nástroj.
- Žádný service locator, žádné statické získávání služeb.
- Databázové dotazy patří do repozitářů; presentery nepracují přímo s databází.
- `ActiveRow` neopouští infrastrukturní/persistence hranici modulu; veřejně se předávají typovaná DTO nebo value objecty.
- Žádné `noescape` v Latte.
- Žádné skládání SQL z nedůvěryhodných řetězců.
- Závislosti se přijímají pouze po ověření údržby, kompatibility, licence a přínosu.


### Verzování a changelog

- Vydání platformy se verzují podle **Semantic Versioning (SemVer)** ve formátu `MAJOR.MINOR.PATCH`: MAJOR označuje nekompatibilní změny, MINOR zpětně kompatibilní nové funkce a PATCH opravy chyb a bezpečnostní opravy.
- Každé produkční vydání dostane neměnný Git tag ve formátu `vMAJOR.MINOR.PATCH` (např. `v1.4.2`).
- Repozitář bude obsahovat `CHANGELOG.md` s přehledem nových funkcí, změn, oprav a bezpečnostních oprav.
- Provozovatelé obchodů dostanou srozumitelný přehled změn, které se jich týkají; interní technické změny není nutné prezentovat jako uživatelské novinky.
- Verze označuje vydání platformy, nikoliv samostatnou verzi každého obchodu. Jednotlivé instalace mohou aktualizace nasazovat v různém čase.
- Databázové změny jsou součástí vydání a provádějí se dopřednými migracemi. Již provedené historické migrace se nepřepisují; před rizikovou migrací se pořizuje záloha podle provozních zásad.


### Generování faktur a PDF

- Pro generování PDF dokumentů se používá knihovna **mPDF** v rámci PHP aplikace; nepřidává se samostatná Python služba ani externí proces WeasyPrint.
- Faktury a další právně významné doklady se generují ze spravovaných šablon a po vystavení se uchovávají jako neměnný dokument. Opravy a změny se řeší novým opravným nebo navazujícím dokladem, nikoliv přepsáním již vystaveného PDF.
- Výstupní PDF musí být ověřen bezpečnostně i vizuálně; obsah dokladu vychází z neměnného snímku objednávky a údajů platných při vystavení.

### Fronty a plánované úlohy

- Úlohy se ukládají do databázové fronty a zpracovávají samostatným workerem.
- Spouštění workeru a plánovaných úloh zajišťuje systémový **cron**; cron tedy slouží jako spouštěč, nikoliv jako náhrada databázové fronty.
- Návrh umožní pozdější provoz samostatných nebo více souběžných workerů bez změny aplikačního rozhraní pro zadávání úloh.

### Šablony e-mailů

- E-mailové šablony se budou ukládat jako **soubory Latte** v repozitáři, nikoliv do databáze.
- Šablony jsou verzované společně s aplikací a jejich změny procházejí běžnou kontrolou kódu.
- Administrátor nebude v první verzi upravovat zdrojové Latte šablony přímo v administraci; případná správa textového obsahu e-mailů se řeší odděleně od šablonovací logiky.

### Rich-text editor produktových popisů
- Pro administrační WYSIWYG editor produktových popisů je schválen **HugeRTE** pod licencí MIT.
- Editor se hostuje lokálně v projektu; nepoužívá se CDN, vzdálené fonty ani externí upload služba. Integrace využívá stávající esbuild a Admin JavaScript.
- HugeRTE je pouze prezentační editor. Autoritativní validace a sanitizace HTML probíhá na serveru přes HtmlPurifier s explicitním allowlistem značek, atributů a bezpečných URL. Klientský editor ani jeho konfigurace nejsou bezpečnostní hranicí.
- Obsah se ukládá jako HTML v lokalizovaných překladech produktu. Editor nesmí zavádět proprietární datový formát ani obcházet Nette Forms, oprávnění, CSRF nebo aplikační validační kontrakty.
- Vkládání obrázků bude napojeno na vlastní Media modul F5-22; do jeho dokončení se nepřidává externí upload ani veřejně zapisovatelné URL.
- Knihovna médií a obrazových variant používá již schválený intervention/image a centrální pravidla generování uvedená níže.
- Modul `Media` vlastní obecné mediální soubory, jejich bezpečné přijetí, neměnné originály, metadata, deriváty, fyzické úložiště a administrační knihovnu. Nezná produkty, varianty ani katalogové vztahy.
- Modul `Catalog` vlastní pouze vazby mediálních položek na produkt a konkrétní variantu, jejich pořadí, ALT text a označení hlavního obrázku. Na Media komunikuje výhradně přes jeho veřejné API; nesmí přistupovat k jeho repozitářům ani souborovému úložišti.
- Media nesmí poskytovat přímé veřejné zápisové URL. Upload prochází autentizovanou administrací, kontrolou oprávnění, limity velikosti a pixelů, dekódováním skutečného obsahu a bezpečným uložením mimo `www/`.
- Mediální položky jsou **soukromé ve výchozím stavu**. Veřejná dostupnost vzniká pouze explicitní akcí publikování administrátorem; `published_at` je autoritativní podmínka veřejného čtení. Neprůhledný `public_token` je pouze identifikátor, nikoliv autorizační tajemství.
- Veřejný endpoint vrací pouze známé odvozené varianty (`thumbnail`, `listing`, `detail`), nikdy originál. HugeRTE picker nabízí pouze publikované položky. Zrušení publikování okamžitě odebere veřejnou dostupnost bez nutnosti mazat soubor nebo token.
- Mazání mediální položky musí být blokováno, dokud na ni existuje produktová vazba nebo jiná reference. Smazání vazby v Catalog samo o sobě nemaže mediální originál; životní cyklus souboru řídí Media.

### Generování a velikosti miniatur obrázků

- Originální nahrané obrázky se vždy zachovávají beze změny; miniatury a odvozené varianty se generují z originálu.
- Výchozím formátem generovaných obrazových variant je **WebP**. **AVIF** se může generovat jako další optimalizovaná varianta, pokud je jeho generování dostupné a provozně přiměřené.
- Aktuální veřejné zobrazení používá publikované WebP deriváty; originál není veřejným fallbackem. Další výstupní formáty lze přidat jako nové odvozené varianty bez zpřístupnění originálu.
- Systém používá centrálně definované velikosti/varianty podle účelu zobrazení. Jejich rozměry a kvalita se řídí konfigurací, nikoliv hodnotami rozptýlenými v jednotlivých modulech.
- Generování respektuje poměr stran a podporuje definovaný způsob ořezu; front-end využívá responzivní varianty obrázků podle velikosti zobrazovací plochy.

## 5. Databázové principy

- Interní primární klíče jsou celočíselné; veřejné identifikátory se používají tam, kde je to potřeba.
- Peníze se ukládají jako celočíselné minor units spolu s měnou. Nikdy `FLOAT`.
- Základní ceny produktů a cenové podklady se ukládají bez DPH. DPH se vypočítává z příslušné daňové třídy a platných daňových pravidel; způsob zobrazování cen s DPH nebo bez DPH řídí nastavení obchodu `tax_included`. Objednávka uchovává neměnný snímek použitých cen, sazeb a vypočtených částek.
- Množství se ukládá desetinným typem, nikoliv floatem.
- Čas se ukládá v UTC.
- Atributy, varianty a filtrovatelné vlastnosti jsou relační a typované; JSON není náhradou za relační model.
- Objednávka uchovává snímek údajů a cen z okamžiku nákupu.
- Historie cen se ukládá samostatně; zákonný výpočet nejnižší ceny za období je samostatná aplikační odpovědnost.
- Schéma v1 je jeden počáteční celek. Další změny budou přidávány inkrementálně pomocí migrací.

### Zákaznické volby produktu

- Zákaznické volby jsou samostatnou součástí konfigurace produktu v modulu Catalog; nejsou produktovými atributy ani osami variant. Atributy popisují vlastnosti produktu a varianty, zatímco zákaznické volby představují údaje nebo rozhodnutí zadané kupujícím při konfiguraci konkrétní položky.
- Základní typy voleb jsou `choice` (výběr jedné z obchodníkem definovaných hodnot) a `text` (vlastní text zákazníka). Každá volba má stabilní kód jedinečný v rámci produktu, příznak povinnosti a pořadí.
- Název každé volby a popisky všech nabízených hodnot jsou obsahové překlady pro každý aktivní jazyk. Aktivní jazyky se vždy načítají přes `LocaleProvider`; seznam jazyků se nesmí pevně zakódovat.
- Textový vstup má limit 500 znaků. Aplikační `OptionResolver` znovu ověřuje aktivní produkt, vlastnictví volby produktem, povinnost, typ vstupu a příslušnost vybrané hodnoty k dané volbě. Výsledkem je normalizovaný typovaný výběr bez cenových výpočtů.
- Správa definic, lokalizovaných názvů a hodnot patří do Catalog a musí být autorizována přes `CatalogPermission::canManage()`; aplikační služba je autoritativní hranicí, nikoliv pouze administrační formulář.
- Cenové rozdíly voleb vlastní modul Pricing. Catalog nesmí počítat ani ukládat peněžní částky; jejich napojení na `option_value_price` a výpočet příplatků patří do F6-08. Částky se ukládají v minor units a vždy s měnou.
- Košík uchovává identitu zvolené možnosti přes `cart_item_option`; objednávka uchovává neměnný snímek názvu, popisku a cenového rozdílu v `shop_order_item_option`. Identifikátory voleb/hodnot použité košíkem nelze odstranit, dokud je chrání cizí klíče `RESTRICT`.

### Transakce v aplikační vrstvě

- Aplikační kód provádí databázové operace v transakci přes rozhraní `App\Shared\Application\Transaction\Transaction` a jeho metodu `run(callable $operation): mixed`. Aplikační vrstva tak nezná Nette Database ani konkrétní databázové spojení.
- Produkční adaptér `NetteTransaction` v `Shared/Infrastructure/Transaction` obaluje `Nette\Database\Explorer::transaction()`. Frameworková závislost zůstává výhradně v infrastruktuře.
- Úspěšné dokončení callbacku znamená COMMIT. Výjimka nebo chyba znamená ROLLBACK; původní chyba se propaguje volajícímu. Callback nedostává Explorer ani databázové spojení.
- Vnořená volání `Transaction::run()` jsou povolena, ale sdílejí jednu databázovou transakci a nevytvářejí savepointy. Pokud vnější callback zachytí výjimku z vnořeného volání, změny provedené uvnitř zůstávají součástí vnější transakce; samostatný rollback vnořené operace není garantován. Rollback nastane, pokud chyba opustí nejvyšší transakční callback. Aplikační kód nesmí ručně provádět `BEGIN`, `COMMIT` ani `ROLLBACK`.
- Databázová transakce zajišťuje atomicitu databázových změn, nikoliv automatické vrácení vedlejších účinků mimo databázi.
- `SynchronousEventDispatcher` je určen pouze pro kritické interní posluchače, jejichž databázové změny patří do stejné aplikační transakce. Výjimka posluchače se propaguje a způsobí rollback nejvyšší transakce. Takový posluchač nesmí přímo volat externí API, odesílat e-mail/push zprávu, provádět platbu ani jiný nevratný vedlejší účinek.
- Integrační a notifikační události se zapisují do Transactional Outbox ve stejné databázové transakci jako obchodní změna, která je vyvolala. Teprve po potvrzení transakce je zpracuje samostatný worker. Zápis do Outboxu proto nesmí být oddělen od transakce obchodní operace.
- Doručování z Outboxu poskytuje nejméně jednou (at-least-once), nikoliv garantovaně právě jednou. Každá zpráva a její handler proto musí podporovat idempotentní zpracování; worker musí mít řízené opakování s prodlevou, evidenci pokusů a možnost bezpečného obnovení chybně zpracovatelných zpráv. Síťové volání nesmí probíhat uvnitř dlouho otevřené databázové transakce.
- Outbox je spolehlivý záznam události a zdroj pravdy pro její doručení. Může navazovat na obecnou databázovou frontu, ale případné sdílení fyzické infrastruktury nesmí porušit atomický zápis Outbox záznamu spolu s obchodní změnou.
- Outbox používá vlastní tabulku `outbox_message`; nesdílí fyzickou tabulku s obecnou databázovou frontou. Pozdější sdílení worker infrastruktury je možné pouze při zachování samostatného Outbox záznamu a jeho transakční atomicity.
- Aplikační kontrakt `OutboxWriter` zapisuje událost do Outboxu; produkční `DatabaseOutboxWriter` používá stejný sdílený Nette Database Explorer jako transakční adaptér. Objednávkové události používají prefix `order.` a musí předat `shopOrderId`; databáze ověřuje shodu `payload.orderId` s FK a nedovolí zařadit demo objednávku do provozního Outboxu. Skladové pohyby s `reference_type = 'shop_order'` jsou pro demo objednávky rovněž zakázány. Příznak `shop_order.is_demo` je po vytvoření neměnný. Writer nikdy nezahajuje ani nepotvrzuje vlastní transakci a před vložením vyžaduje aktivní PDO transakci. Obchodní use-case proto volá `OutboxWriter::record()` uvnitř `Transaction::run()`; chyba zápisu se propaguje a způsobí rollback obchodní změny.
- Veřejný identifikátor zprávy je ULID (26 znaků); interní primární klíč zůstává celočíselný. Název události je stabilní identifikátor typu/verze a payload je JSON objekt. Payload nesmí obsahovat hesla, přístupové tokeny, platební údaje ani jiné citlivé hodnoty.
- Stav zprávy je `pending`, `processing`, `delivered` nebo `dead`. Počet pokusů se zvyšuje při převzetí workerem; plánovaný čas dalšího pokusu určuje `available_at`.
- Převzetí probíhá v krátké DB transakci přes `SELECT ... FOR UPDATE SKIP LOCKED`. Worker nastaví náhodný 128bitový `lock_token` a dobu platnosti lease (`locked_until`), zvýší počet pokusů a transakci potvrdí ještě před externím voláním.
- Dokončení nebo naplánování retry smí worker zapsat pouze při shodě svého `lock_token` a platném lease. Tím se zabrání tomu, aby opožděný worker přepsal stav zprávy, kterou již převzal jiný worker.
- Při dočasné chybě se zpráva vrací do `pending` s budoucím `available_at`; po vyčerpání limitu pokusů přechází do `dead`. Úspěšné zpracování přechází do `delivered`. Limit pokusů a retry prodlevy jsou politikou workeru, nikoliv pevně zakódovaným databázovým limitem.
- Doručení je at-least-once. Pád po externím účinku a před potvrzením `delivered` může vyvolat opakování; idempotence handleru musí být založena na stabilním `message_id`. Externí volání nikdy neběží uvnitř dlouhé DB transakce.
- Časové údaje Outboxu používají UTC a databázové `DATETIME(6)`. Writer výslovně předává UTC hodnoty `created_at` a `available_at`; nespoléhá na `CURRENT_TIMESTAMP`, protože výchozí hodnota DATETIME závisí na časovém pásmu DB session. Worker používá `UTC_TIMESTAMP(6)` pro porovnání lease a dostupnosti. Záznamy se automaticky nemažou; retence a archivace vyžadují samostatné rozhodnutí.
- Aplikační `OutboxMessageHandler` zpracovává přesně jeden stabilní `eventName` a přijímá typovaný `OutboxMessage` se stabilním `messageId`, payloadem a číslem pokusu. Handlery se registrují přes DI tag `outboxMessageHandler`; pro jeden název události smí existovat právě jeden handler. Handler musí být idempotentní podle `messageId`.
- `DatabaseOutboxWorker::runOnce()` zpracuje jednu omezenou dávku. Zprávy claimuje jednotlivě a každou začne zpracovávat ihned po převzetí; nesmí předem claimnout celou dávku, protože lease pozdějších zpráv by mohl vypršet ještě před zahájením jejich handleru. Výchozí nastavení je nejvýše 8 pokusů, lease 300 sekund, exponenciální prodleva od 30 sekund do maxima 3600 sekund, výchozí dávka 10 a maximální dávka 100. Limity lze změnit konstruktorovou konfigurací. Selhání jedné zprávy neukončí zpracování ostatních zpráv v dávce.
- Při vyčerpání pokusů nebo expiraci lease po posledním povoleném pokusu přejde zpráva do `dead`. Do `last_error` a logu se ukládá pouze typ výjimky; její text ani payload se nezaznamenávají, protože mohou obsahovat citlivá data. Záznamy Outboxu se automaticky nemažou.
- Jednorázové dávkové spuštění zajišťuje CLI příkaz `php bin/console outbox:work --limit=10`. Systémový cron může tento příkaz periodicky spouštět; worker sám neobsahuje nekonečnou smyčku a po dokončení dávky skončí.

Přesný stav tabulek a migrací je v [DATABASE](DATABASE.md).

## 6. Jazyky, měny a demo data

- Základní jazyky systému jsou čeština (`cs`) a angličtina (`en`); oba jsou vedené v tabulce `language` stejně jako každý další jazyk. Při instalaci je výchozí čeština (`cs`).
- Aktivní jazyky a jediný výchozí jazyk se načítají z databáze. Žádný jazykový kód, včetně `cs` a `en`, nesmí být natvrdo zapsán v `RouterFactory` ani v konfiguraci rout.
- `RouterFactory` sestavuje povolené jazykové prefixy Front dynamicky podle aktivních záznamů z `LocaleProvider`; kořenová adresa `/` přesměruje na jazyk načtený jako výchozí z databáze. Přidání nebo deaktivace jazyka nevyžaduje změnu PHP kódu.
- `Locale` je neměnný hodnotový objekt identifikátoru jazyka v podporované podmnožině BCP 47: jazykový kód o 2–3 písmenech, volitelný čtyřpísmenný script a volitelný dvoupísmenný nebo třímístný region. Rozšíření, varianty a private-use části se nepřijímají; výsledný kód se normalizuje (jazyk malými písmeny, script s počátečním velkým písmenem, region velkými písmeny). Délka odpovídá databázovému sloupci `language.code` (`VARCHAR(10)`).
- Platnost `Locale` je oddělená od aktivity jazyka. Neaktivní jazyk lze nadále reprezentovat, například v uložené preferenci zákazníka; jeho dostupnost ověřuje `LocaleProvider`.
- `LocaleProvider` poskytuje právě jeden výchozí aktivní jazyk, seznam aktivních jazyků a kontrolu aktivity. Výchozí jazyk musí být aktivní; databázová tabulka `language` tuto podmínku vynucuje. Implementace `DatabaseLocaleProvider` používá Nette Database Explorer a nepředává `ActiveRow` mimo persistence vrstvu.
- Jazykový fallback není odpovědností `Locale` ani `LocaleProvider`. Překladová vrstva nejprve hledá přesný požadovaný jazyk, poté základní jazyk bez regionu/scriptu a nakonec výchozí jazyk systému. Pokud není dostupný ani výchozí překlad, musí nastat explicitně definovaná chybová situace; prázdný text se nesmí tiše vydávat za překlad.
- První verze e-shopu je zaměřena na B2C. Datový a doménový model ale od začátku počítá s firemními zákazníky a údaji IČO/DIČ; ověřování v ARES (ČR) a VIES (EU), B2B ceníky a individuální firemní podmínky se doplní později.
- Všechny jazykové varianty URL mají vždy explicitní jazykový prefix, včetně výchozího jazyka (např. `/cs/produkty`, `/en/products`).
- Výchozí měna: CZK.
- Další připravená měna: EUR.
- Ceny pro CZK a EUR jsou explicitní ceny; běžný nákup se nesmí spoléhat na automatický kurzový přepočet.
- Košík a objednávka používají jednu zvolenou měnu; měna objednávky se po vytvoření nemění.
- Doménové rozhraní `CurrencyProvider` poskytuje výchozí a aktivní měny. Výchozí měna musí být nastavena a aktivní; pokud chybí, poskytovatel vyhodí `DefaultCurrencyNotFoundException` místo tichého použití náhradní měny.
- Aktivní měny se načítají z tabulky `currency` a řadí podle `sort_order`, při shodě podle kódu. Doménový objekt `Currency` obsahuje pouze kód a počet desetinných míst; název a symbol zůstávají mimo peněžní výpočty. `minorUnits` je doménově omezeno na rozsah 0–4; technický rozsah databázového sloupce nesmí určovat doménové pravidlo.
- Syntakticky správný třípísmenný kód ještě neprokazuje existenci měny v ISO 4217. Systém proto používá centrální, verzovaný seznam ověřených ISO 4217 měn v databázovém katalogu. Do katalogu lze přidat pouze měnu z tohoto seznamu; administrace smí měnu aktivovat/deaktivovat, nikoliv vytvořit libovolný třípísmenný kód. Aplikační vstupy se ověřují proti katalogu před vytvořením obchodní operace; `CurrencyProvider` poskytuje pouze měny povolené a aktivní pro daný obchod.
- Demo data jsou součástí projektu a zůstávají i v produkční instalaci jako demonstrační obsah.
- Produkční provoz musí bezpečně oddělit demo zákazníky/objednávky od reálných operací. Demo záznam nesmí spustit skutečnou platbu, expedici ani odeslání zákaznického e-mailu.

## 7. Překlady

Překladový model se řídí dokumentem [TRANSLATIONS](TRANSLATIONS.md).

Závazná rozhodnutí:
- Překlady budou rozdělené podle domén/modulů; nebude se dlouhodobě používat jediná obří tabulka pro všechny systémové texty.
- **Veškerý překládaný text je za běhu aplikace uložen výhradně v databázi.** Platí to pro obsahové překlady, systémové texty dodané aplikací i vlastní texty administrátora/obchodníka. SQL databázové migrace a seed skripty smějí obsahovat výchozí systémové překladové hodnoty pro vložení nebo aktualizaci databáze. Nesmějí však existovat runtime souborové katalogy ani fallback ze souborů; aplikace načítá překlady výhradně z databáze. Kód obsahuje pouze stabilní identifikátory/klíče a technickou logiku.
- Obsahové překlady entit zůstávají u příslušné domény (např. produktové překlady u katalogu).
- Systémové texty dodávané aplikací jsou chráněné. Administrátor je nesmí přímo přepisovat.
- Administrátor smí spravovat vlastní překlady a vlastní obsahové texty v rozsahu svých oprávnění.
- Společný modul Translation poskytuje databázovou infrastrukturu, správu systémových klíčů, import/aktualizaci databázových záznamů, fallback, cache a kontrolu konzistence; nevlastní obsahové překlady všech modulů. Výchozí systémové hodnoty se do databáze dostávají řízenou databázovou migrací nebo seedem; SQL soubory mohou obsahovat jejich výchozí znění, ale nikdy se z nich nenačítá překlad za běhu aplikace.
- Přechod ze současné tabulky `translation_message` musí proběhnout migrací bez ztráty dat.

## 8. Bezpečnost a identity

Bezpečnost se zavádí postupně podle ROADMAP; dokumentace nesmí tvrdit, že neimplementované prvky již fungují.

### Identity a administrátorské účty
- Zákaznická identita a administrátorská identita jsou dvě oddělené oblasti; administrátorské účty se nepoužívají jako zákaznické účty a nebudou sdílet jejich přihlašovací workflow.
- Administrátor se autentizuje pomocí e-mailu a bezpečně uloženého hashovaného hesla. Do identity Nette se nesmí ukládat samotné heslo ani jeho hash; identity obsahuje ID, role a nezbytné bezpečné údaje.
- Role jsou stabilní kódy. Aplikační moduly vyhodnocují přístup přes své permission/resolver kontrakty, nikoliv pouze skrytím prvků UI. První role/permission integrace je záměrně jednoduchá a není kompletní ACL/RBAC matice.
- Zákaznická a administrátorská session používají oddělené PHP session names, nezávislá session ID a fyzicky oddělené serverové adresáře `var/sessions/public` a `var/sessions/admin`. Výběr probíhá podle cesty požadavku ještě před Nette DI a smart session autostartem. I při shodném ID tak nemohou načíst stejný session soubor. Administrátorská cookie používá vlastní název, path `/admin`, `HttpOnly`, `SameSite=Strict` a `Secure` při HTTPS; veřejná session používá samostatný název a `SameSite=Lax`.
- Přihlášení regeneruje session ID prostřednictvím Nette `SessionStorage`, administrátorská identita má 30minutovou posuvnou dobu nečinnosti a odhlášení je pouze POST s CSRF ochranou. Aktuální admin presentery musí používat společnou serverovou ochranu; samotné skrytí prvků UI nestačí.
- Výchozí administrátor ani známé heslo se nikdy neseeduje. První účet se vytváří explicitním CLI příkazem `php bin/console identity:admin:create`; heslo se zadává skrytě a databáze dostane pouze hash.
- Role `admin` je pro aktuální základní provozní rozsah oprávněna spravovat Catalog a Translation přes jejich existující permission resolvery. Nejde o kompletní ACL/RBAC. 2FA, throttling/lockout, audit, správa účtů v UI a pokročilá session politika zůstávají samostatnými navazujícími kroky F8.

### Prostředí a destruktivní nástroje
- Aplikační prostředí (`development`, `testing`, `staging`, `production`) musí být určeno explicitní konfigurací `parameters.app.environment`; nesmí se odvozovat pouze z `debugMode`. Výchozí hodnota v `common.neon` je `null` (fail-closed). Každé nasazení musí prostředí výslovně nastavit ve své lokální/deploy konfiguraci.
- Destruktivní vývojové příkazy, zejména `db:reset`, jsou aktuálně povoleny pouze při přesné hodnotě `development`. Prostředí `testing` lze povolit až samostatnou změnou, a to výhradně pro izolovanou testovací databázi. Příkaz musí nejprve ověřit explicitní allowlist prostředí a při neznámém, chybějícím, testing, stagingovém nebo produkčním prostředí okamžitě skončit chybou ještě před databázovými dotazy a jakoukoliv změnou dat.
- Kontrola prostředí je pouze jedna z nezávislých pojistek. Zachovávají se také kontroly názvu databáze, databázového účtu/oprávnění a explicitní potvrzení operátora. Debug režim nikdy není bezpečnostní oprávnění.

Cílové zásady:
- CSP s nonce a bez `unsafe-inline`, kde to architektura umožňuje.
- CSRF ochrana formulářů a citlivých akcí.
- Kontextové escapování výstupu, validace vstupů.
- Textový obsah ukládat jako čistý Markdown, nikoliv jako HTML. Markdown se při vykreslení převede na HTML a výsledné HTML se bezpečně vyčistí přes HTMLPurifier nebo schválený ekvivalent; libovolné HTML vložené autorem se nepovažuje za důvěryhodné.
- Hesla ukládat výhradně bezpečným hashováním.
- Omezení pokusů o přihlášení, bezpečné session a ochrana obnovy hesla.
- Oddělené zákaznické a administrátorské identity a oprávnění.
- RBAC a audit citlivých administrátorských operací.
- 2FA pro administrátory.
- OAuth 2.0 jako budoucí rozšíření, nikoliv předpoklad první implementace.
- Platební údaje karet neukládat; používat tokenizaci poskytovatele.
- Nahrané soubory ukládat mimo webroot a kontrolovat na serveru.
- Logy nesmějí obsahovat hesla, tokeny, tajné klíče, platební autentizační údaje ani nepotřebné osobní údaje.
- Logovací kontext se vytváří jako explicitní seznam povolených, minimálních a typovaných údajů. Nesmějí se logovat celé objekty zákazníka, objednávky, platby, HTTP requesty/response ani surové payloady externích poskytovatelů.
- Texty doménových a aplikačních výjimek musí být bezpečné a nesmějí v sobě nést osobní údaje, tokeny ani jiné tajné hodnoty. Pro diagnostiku se používá typ výjimky, stabilní chybový kód, korelační identifikátor a bezpečný kontext.
- `SensitiveDataProcessor` je obranná vrstva pro maskování známých citlivých klíčů a tokenových vzorů, nikoliv obecný detektor PII. Nelze spoléhat na automatické rozpoznání e-mailů, telefonů nebo osobních údajů ve volném textu; jejich předání do logu je zakázáno již na straně volajícího.

## 9. Provoz, zálohy a obnova

Provozní připravenost je součást ROADMAP. Cílem je:
- zálohovat databázi i soubory,
- uchovávat zálohy odděleně od produkčního serveru,
- definovat retenci a odpovědnost,
- před rizikovou migrací pořídit ověřitelnou zálohu,
- pravidelně zkoušet obnovu,
- mít postup pro rollback aplikace a obnovu dat,
- monitorovat dostupnost, chyby, kapacitu a běh úloh.

Konkrétní RPO/RTO a retence zůstávají otevřenými provozními parametry.

## 10. Demo produkty

**Závazný katalog tvoří 15 demo produktů rozdělených do čtyř vln.** Tento seznam je kanonický a při další práci se již znovu nehledá ani nevymýšlí. Slouží k ověření širokého spektra typů produktů a obchodních scénářů. Jeden produkt může záměrně demonstrovat více souvisejících funkcí.

### Vlna 1 – základy katalogu a variant

| # | Produkt | Ověřované scénáře |
|---:|---|---|
| 1 | Bavlněné tričko | Varianty velikost × barva, SKU, EAN, sklad a hash kombinace |
| 2 | GaN nabíječka | Varianty podle výkonu, počtu portů a barvy |
| 3 | USB-C kabel | Varianty délky, konektorů a barvy |
| 4 | Kniha / výběrová káva | Jednoduchý produkt, výchozí varianta, pevná cena a sklad |
| 5 | Hrnek s vlastním potiskem | Zákaznické volby, vlastní text, příplatky a dynamická cena |

### Vlna 2 – ceny, sklad a množství

| # | Produkt | Ověřované scénáře |
|---:|---|---|
| 6 | Dárková sada | Bundle, dostupnost podle skladových zásob komponent a odpis komponent |
| 7 | Kancelářský papír / balení šroubů | Množstevní cenové hladiny a přepočet jednotkové ceny |
| 8 | Limitovaná edice tenisek | Předobjednávky a očekávané datum naskladnění/doručení |
| 9 | Látka / kabel na metráž | Desetinná množství, prodejní krok a přesné výpočty bez floatů |
| 10 | Koupelnová dlažba / podlaha | Cena za m², prodej na celá balení, výpočet plochy a zaokrouhlení |

### Vlna 3 – speciální druhy zboží

| # | Produkt | Ověřované scénáře |
|---:|---|---|
| 11 | Elektronická licence / e-kniha | Digitální produkt, licenční klíč a doručení bez fyzické dopravy |
| 12 | Řemeslné pivo ve vratné lahvi | Věkové omezení, ověření při předání a vratná záloha za obal |

### Vlna 4 – pokročilé funkce

| # | Produkt | Ověřované scénáře |
|---:|---|---|
| 13 | Dárkový poukaz | Unikátní kód, platnost, částečné čerpání a použití jako platební metoda |
| 14 | Konfigurovatelná fotokniha | Konfigurace parametrů, upload PDF/TIFF, validace a zabezpečené uložení souboru |
| 15 | Kávové předplatné | Pravidelné odběry, tokenizace platební karty a automatické platby |

Produkt č. 12 záměrně spojuje věkové omezení a vratnou zálohu. Produkt č. 14 spojuje konfigurátor a upload zákaznického souboru. Tím katalog pokrývá všech 15 původně navržených funkčních scénářů v rámci 15 produktů.

**První tři produkty jsou již součástí aktuálního demo seed SQL:** tričko, USB-C kabel a GaN nabíječka. Kanonické pořadí katalogu je tričko, GaN nabíječka, USB-C kabel; pořadí a identifikátory existujících záznamů v SQL se tímto dokumentačním rozhodnutím nemění. Jejich případné sjednocení v seed datech se provede samostatně a kontrolovanou změnou.

Tento seznam určuje cílový obsah demo katalogu, nikoliv tvrzení, že všechny uvedené funkce již databáze nebo aplikace implementuje. Před realizací každého scénáře se ověří aktuální SQL a existující aplikační řešení; doplní se pouze skutečně chybějící části.

## 11. Otevřené body před produkčním nasazením

Následující body nejsou nevyřešenými architektonickými rozhodnutími. Jde o právní, provozní nebo implementační detaily, které musí být dopracovány před odpovídajícím nasazením:

- Připravit a právně zkontrolovat studentskou licenci, podmínky služby a případné licenční podmínky pro zákazníky.
- Připravit DPA a GDPR dokumentaci pro hostované obchody; finální znění ověří právník a specialista na ochranu osobních údajů.
- Při implementaci nastavení obchodu určit výchozí hodnotu `tax_included`; cenový model již stanoví ukládání základních cen bez DPH.
- Konkrétní platební brány a dopravce vybrat podle cílového trhu před produkčním nasazením.
- Docker ani DDEV nezavádět; Laragon na Windows zůstává jediným podporovaným vývojovým prostředím projektu. Přenositelnost zajistit přesným popisem verzí a postupem přípravy dalšího počítače.
- Před hostovaným provozem určit konkrétní monitoring, reakční doby incidentů a provozní parametry SLA; cílová dostupnost 99,5 % měsíčně je již schválena.
- Pro konkrétní hosting stanovit cíle RPO/RTO.
- Stanovit přesné retenční lhůty jednotlivých kategorií dat podle právních povinností a provozních potřeb.

## 12. Exportní produktové feedy

Export produktů bude řešen společným interním rozhraním a samostatnými adaptéry pro jednotlivé externí platformy. První cílové platformy jsou **Heureka, Zboží.cz a Google Shopping**.

- Interní katalog a doménový model zůstávají nezávislé na formátech a požadavcích jednotlivých platforem.
- Společná exportní vrstva poskytne adaptérům normalizovaná produktová data.
- Každý adaptér odpovídá za mapování polí, kategorií, dostupnosti, cen a dalších požadavků konkrétní platformy.
- Přidání další platformy nesmí vyžadovat změnu základního katalogového modelu, pokud nejde o skutečně chybějící obecnou produktovou informaci.
- Konkrétní formáty, povinná pole, plánování exportů, aktualizace a chybové stavy se specifikují při realizaci exportních feedů.

## 13. Import produktů

Import produktů bude řešen společným interním rozhraním a samostatnými adaptéry pro vstupní formáty **CSV a XML**.

- Importní vrstva převede vstupní data na normalizovaný interní formát nezávislý na konkrétním zdroji.
- Adaptéry odpovídají za načtení a mapování sloupců či polí ze zdrojového formátu.
- Před zápisem do katalogu proběhne validace a kontrola konzistence dat.
- Uživatel dostane náhled připravovaných změn a možnost import zkontrolovat před potvrzením.
- Výsledek importu bude obsahovat protokol úspěšně zpracovaných i chybových záznamů, včetně důvodu chyby.
- Konkrétní pravidla párování existujících produktů, aktualizací, duplicit a řešení konfliktů budou upřesněna při návrhu implementace.

## 14. SLA a dostupnost hostované služby

Pro budoucí hostovanou službu stanovujeme výchozí cílovou dostupnost **99,5 % za kalendářní měsíc**.

- Plánovaná údržba bude předem oznámena a evidována samostatně.
- Dostupnost, chyby a výkon služby budou průběžně monitorovány.
- Budou definovány reakční doby pro jednotlivé úrovně incidentů.
- V této fázi se nezavádějí finanční kompenzace za nedodržení SLA; případné kompenzace se posoudí podle zkušeností z reálného provozu.
- Toto SLA se vztahuje na budoucí hostovanou službu, nikoli na lokální instalace.

## 15. Zálohování a obnova po havárii

Pro budoucí hostovanou službu stanovujeme tyto základní zásady zálohování a obnovy:

- Provádět denní plné zálohy databáze.
- Průběžně zálohovat databázové změny pomocí binárních logů (binlogů), aby byla možná obnova k určitému okamžiku.
- Ukládat zálohy mimo hlavní provozní server.
- Zálohy chránit šifrováním při přenosu i při uložení.
- Pravidelně prakticky testovat obnovu ze záloh.
- Konkrétní cíle RPO (maximální přípustná ztráta dat) a RTO (cílová doba obnovy služby) stanovit podle požadavků a možností konkrétního provozního prostředí.

## 16. Historie rozhodnutí

| Datum | Změna |
|---|---|
| 1. 12. 2026 | v1.53: zavedeno závazné pravidlo správy dokumentace – každá obsahová změna zvyšuje verzi/revizi, aktualizuje datum a historii; stav implementace, CI a lokální ověření se zapisují pouze podle skutečně potvrzených výsledků. |
| 4. 11. 2026 | Původní dokument ZÁMĚR v0.1/v0.2. |
| 8. 11. 2026 | v1.0: sjednocení s potvrzenou strukturou aplikace, veřejným repozitářem s vyhrazenými právy, doménovým přístupem k překladům a skutečným stavem databáze. |
| 8. 11. 2026 | Rozhodnutí: PHP kód se řídí PER Coding Style 3.0 (PER-CS 3.0). |
| 8. 11. 2026 | F0-16: Zachováváme režim „všechna práva vyhrazena“. Připravíme návrh studentské licence a podmínek služby; finální znění před distribucí nebo komerčním spuštěním zkontroluje právník. |
| 8. 11. 2026 | F0-17: Připravíme návrh smlouvy o zpracování osobních údajů (DPA) a GDPR dokumentace pro hostované obchody; finální znění a související retenční pravidla před spuštěním zkontroluje právník a specialista na ochranu osobních údajů. |
| 8. 11. 2026 | F0-18: MySQL FULLTEXT jako výchozí vyhledávání; Elasticsearch/OpenSearch jako možné pozdější implementace přes `ProductSearch`. |
| 8. 11. 2026 | F0-19: Laragon na Windows zůstává hlavním vývojovým prostředím; původní možnost budoucího Dockeru/DDEV byla následně zamítnuta. |
| 10. 11. 2026 | Konečné rozhodnutí k F1-35: zůstáváme výhradně u Laragonu. Přenositelnost zajistí shodné verze nástrojů a reprodukovatelný postup přípravy dalšího počítače; Docker ani DDEV nebudeme zavádět. |
| 8. 11. 2026 | F0-20: Základní ceny se ukládají bez DPH; DPH se vypočítává podle daňových pravidel a `tax_included` řídí zobrazování cen. |
| 8. 11. 2026 | F0-21: Všechny jazykové varianty URL mají explicitní prefix, včetně výchozího jazyka (`/cs`, `/en`). |
| 8. 11. 2026 | F0-22: První verze je B2C; datový a doménový model počítá s firemními zákazníky a údaji IČO/DIČ, zatímco ověřování ARES/VIES a pokročilé B2B funkce se odkládají. |
| 8. 11. 2026 | F0-23: Platební integrace bude postavena na vlastním rozhraní `PaymentProvider`; konkrétního poskytovatele vybereme až před produkčním nasazením. |
| 8. 11. 2026 | F0-24: Doručovací integrace bude používat `ShippingProvider` a samostatné adaptéry; systém umožní současné použití více dopravců. |
| 8. 11. 2026 | F0-26: Pro administrační tabulky byl zvolen Ublaboo Datagrid. Zatím není implementován ani nakonfigurován; bude použit při tvorbě administrace a zapouzdřen vlastní aplikační vrstvou. |
| 8. 11. 2026 | F0-27: Obsahové texty se ukládají jako čistý Markdown; při vykreslení se převádějí na HTML a výsledné HTML se čistí přes HTMLPurifier nebo schválený ekvivalent. |
| 8. 11. 2026 | F0-28: Platforma používá SemVer, produkční vydání označuje Git tag, změny eviduje `CHANGELOG.md` a obchodníkům poskytuje srozumitelný přehled relevantních změn; verze je společná pro vydání platformy, nikoliv samostatná pro každý obchod. Databázové změny probíhají dopřednými migracemi. |
| 8. 11. 2026 | F0-29: Pro generování PDF se volí mPDF. Doklady se generují ze spravovaných šablon, vycházejí z neměnného snímku objednávky a po vystavení se uchovávají beze změn. |
| 8. 11. 2026 | F0-30: Originály obrázků se zachovávají; miniatury se generují primárně ve WebP, AVIF je doplňková optimalizovaná varianta. Velikosti a kvalita se řídí centrální konfigurací, s podporou ořezu, poměru stran a responzivního zobrazování. |
| 8. 11. 2026 | F0-32: E-mailové šablony se ukládají jako Latte soubory v repozitáři a verzují se společně s aplikací; jejich zdrojový kód se neupravuje v administraci. |
| 8. 11. 2026 | F0-31: Úlohy se ukládají do databázové fronty a zpracovává je worker spouštěný cronem. Architektura umožní pozdější provoz samostatných či více souběžných workerů bez změny aplikačního rozhraní. |
| 9. 11. 2026 | Schválen závazný katalog 15 demo produktů ve čtyřech vlnách; první tři položky navazují na existující demo seed SQL. Dvě položky kombinují související scénáře (věkové omezení + vratná záloha; konfigurátor + upload). |
| 9. 11. 2026 | F0-38: Exportní produktové feedy budou používat společné interní rozhraní a samostatné adaptéry pro Heureku, Zboží.cz a Google Shopping; katalog zůstane nezávislý na platformách. |
| 9. 11. 2026 | F0-39: Import produktů bude používat společné interní rozhraní a adaptéry CSV/XML, validaci, náhled před potvrzením a protokol výsledků včetně chyb. |
| 9. 11. 2026 | F0-40: Pro budoucí hostovanou službu platí výchozí cíl dostupnosti 99,5 % měsíčně, monitoring, předem oznámená údržba a definované reakční doby; bez finančních kompenzací v této fázi. |
| 9. 11. 2026 | F0-41: Zálohování hostované služby bude zahrnovat denní plné zálohy, průběžné binlogy, oddělené a šifrované uložení a pravidelné testy obnovy; RPO/RTO se stanoví pro konkrétní prostředí. |
| 9. 11. 2026 | F0-42: Historie cen bude sloužit k automatickému určení nejnižší ceny za předchozích 30 dnů při slevách; uchování historie a zákonné výjimky budou součástí implementace. |
| 9. 11. 2026 | F0-43: Oficiální název projektu je **ArgoMi-BestShop**, technický název databáze zůstává **`argomi_bestshop`**; existující repozitář a projektová cesta `argomi-bestshop` se nemění. |
| 9. 11. 2026 | F0-45: Projekt nebude podporovat instalovatelné pluginy třetích stran. Funkce budou součástí vlastního jádra a interních modulů; externí služby se napojují přes interní rozhraní a adaptéry. |
| 9. 11. 2026 | F0-46: Tracy pro vývojovou diagnostiku, Monolog pro aplikační logování, strukturované logy s úrovněmi DEBUG až CRITICAL, zákaz zápisu citlivých údajů; Sentry případně později pro produkční hlášení chyb. |
| 9. 11. 2026 | F0-47: Během současného vývoje se pracuje přímo ve větvi `main` s lokální zálohou; po prvním vydání se přejde na stabilní `main`, vývojové větve, Pull Requesty a Git tagy podle SemVer. |
| 9. 11. 2026 | F0-48: Závazným cílem přístupnosti zákaznického rozhraní i administrace je WCAG 2.1 AA. |
| 9. 11. 2026 | F0-49: Stanovena pravidla pro zákonné uchovávání objednávek a dokladů, GDPR odstranění/anonymizaci osobních údajů, retenci logů a ochranu auditních záznamů; přesné lhůty se stanoví podle práva a provozu. |
| 9. 11. 2026 | F0-50: Kontrolují se licence přímých i nepřímých závislostí; upřednostňují se licence slučitelné s komerčním použitím a povinnosti se evidují a kontrolují před vydáním. |
| 9. 11. 2026 | F0-53: Demo data a testovací operace musí být oddělené od skutečného provozu; demo objednávky nesmějí vyvolat reálné platby, expedici ani jiné externí operace. |
| 9. 11. 2026 | F0-54: Nette Database Explorer je jedinou databázovou vrstvou běžného aplikačního kódu; Nextras ORM bude odstraněno, zatímco Nextras Migrations/DBAL mohou zůstat pro migrace a testování. Kontrola PHP a NEON souborů potvrdila jako jedinou zbývající referenci `OrmModel.php`; jeho odstranění je vedeno ve F1-37. |

| 13. 11. 2026 | F2-06: `Locale` používá omezenou podmnožinu BCP 47; `cs` a `en` jsou databázové základní jazyky, aktivní prefixy routeru se generují z DB a překladový fallback patří modulu Translation. |
| 15. 11. 2026 | F2-16: stanovena kritéria pro umístění kódu do `Shared`; výchozím vlastníkem zůstává konkrétní modul a `Shared` smí záviset pouze na PHP a externích knihovnách. Podrobnosti a příklady jsou v `STRUKTURA.md`. |
| 15. 11. 2026 | F2-18: synchronní doménové události slouží pouze pro krátké kritické interní reakce; transakci vlastní aplikační use-case a výjimka musí opustit nejvyšší transakční callback, aby nastal rollback. Externí a notifikační účinky se zapisují jako explicitní integrační zprávy do Transactional Outbox ve stejné transakci; worker je zpracuje až po commitu. Interní `DomainEvent` se automaticky neserializuje do Outboxu. Podrobnosti jsou v `STRUKTURA.md`. |
| 15. 11. 2026 | F2-20: Outbox doručuje at-least-once; handler deduplikuje podle stabilního `messageId`, databázový účinek ukládá atomicky s deduplikačním záznamem a externím API předává idempotency key, pokud jej podporuje. Handler musí skončit před vypršením lease; `dead` zprávy se bez samostatného auditovatelného provozního zásahu automaticky neobnovují. Podrobnosti jsou v `STRUKTURA.md`. |
| 22. 11. 2026 | F8-12: potvrzeno provozní minimum administrátorské identity: samostatné login workflow, oddělené PHP sessions/cookies a serverová úložiště pro Front/Admin, regenerace session ID, 30minutová nečinnost, POST logout s CSRF a CLI provisioning prvního administrátora bez seedovaného účtu či hesla. Rozsah záměrně nezahrnuje kompletní ACL/RBAC, 2FA, audit ani správu účtů v UI; tyto části zůstávají v navazujících krocích F8. |

## 17. Historie cen a pravidla pro slevy (Omnibus)

Produktový cenový model musí uchovávat historii tak, aby bylo možné při oznámení snížení ceny doložit předchozí nejnižší celkovou spotřebitelskou cenu podle pravidel příslušného trhu.

- Právní a doménový kontrakt pro první verzi je popsán v [ADR-0003](adr/ADR-0003-reference-price-and-configurations.md). Vychází z čl. 6a směrnice 98/6/ES, pokynů Komise 2021/C 526/02, českého § 12a zákona č. 634/1992 Sb. a německého § 11 PAngV.
- Referenční cena se vyhodnocuje v explicitním kontextu prodejního trhu a měny. Pokud se cena nebo rozsah nabídky liší podle prodejního kanálu, kanál je samostatnou součástí identity; historie různých kanálů se nesmí bez důkazu sloučit.
- Veřejné slevové kampaně, výprodeje, Black Friday a veřejně dostupné slevové kódy jsou potenciálním oznámením snížení ceny. Individuální nabídku nelze za individuální považovat pouze proto, že má jednorázový kód nebo je dostupná po přihlášení.
- Historický výpočet musí zahrnout cenu účinnou již na začátku referenčního období, i když její auditní řádek vznikl dříve. Nestačí minimum změn, jejichž časové razítko leží uvnitř okna.
- Referenční částkou je celková spotřebitelská cena včetně správného historického daňového zacházení. Pricing vlastní cenové složky; historickou daňovou klasifikaci a sazby vyhodnocuje Tax. Současná sazba se nesmí zpětně aplikovat na starší cenu.
- U nepřerušeného postupného zvyšování slevy se zachová vazba na první fázi a referenční cenu před jejím zahájením, pokud to vyžaduje příslušná právní úprava.
- Výjimky pro nové zboží a rychle se kazící zboží se řídí pravidly konkrétního trhu. Česká kratší doba nabídky se nesmí automaticky přenést do Německa.
- První verze zahrne i produkty s proměnnou cenou konfigurace. Technická identita `PricedConfiguration` používá stabilní ID varianty a vybraných hodnot, verzi definice konfigurace a případně verzi deterministického cenového vzorce. Tato granularita sama o sobě neurčuje právní jednotku výrobku; pro každý trh a sortiment musí být právní referenční jednotka ověřena. Do té doby se výsledek předá k ručnímu posouzení.
- Pevné předdefinované volby lze automaticky ocenit pouze při úplné historické evidenci cen, dostupnosti a daní. Parametrické konfigurace vyžadují verzovaný deterministický vzorec. Individuální ruční cenové nabídky bez reprodukovatelného pravidla nejsou automaticky způsobilé.
- Chybějící historická cena, neznámý vzorec, nejasný kanál nebo daňový kontext nesmějí být nahrazeny nulou, současnou hodnotou ani odhadem. Výsledek musí být typovaný jako automaticky vypočitatelný, vyžadující ruční posouzení nebo odmítnutý.
- Konkrétní právní konfigurace pro ČR a DE musí být před produkční aktivací ověřena odborníkem. Toto rozhodnutí je technickým kontraktem, nikoliv právním stanoviskem.

## 18. Název projektu a databáze

Oficiální název projektu je **ArgoMi-BestShop**. Technický název databáze zůstává **`argomi_bestshop`**.

- Název projektu se používá v dokumentaci a uživatelské prezentaci.
- Repozitář, technický identifikátor projektu a existující projektová cesta používají podobu `argomi-bestshop`.
- Existující databáze `argomi_bestshop` se nepřejmenovává.
- Toto rozhodnutí sjednocuje pojmenování; nevyžaduje změnu databáze ani projektové cesty.


## 19. Rozšiřování systému a integrace externích služeb

ArgoMi-BestShop nebude poskytovat systém instalovatelných pluginů třetích stran. Funkce e-shopu budou součástí vlastního jádra a jeho interních modulů.

- Nebude existovat veřejný mechanismus pro instalaci, načítání ani správu pluginů třetích stran.
- Rozšiřování funkcí bude probíhat vývojem a verzováním vlastních modulů v rámci projektu.
- Napojení externích služeb (například platebních bran, dopravců nebo vyhledávacích služeb) bude řešeno interními rozhraními a adaptéry, nikoliv pluginovým systémem.
- Externí poskytovatelé služeb nejsou pluginy a jejich integrace nesmí umožnit obcházení bezpečnostních a doménových pravidel jádra.


## 20. Logování a sledování chyb

ArgoMi-BestShop používá jednotný standard logování a diagnostiky napříč moduly. Podrobné bezpečnostní zásady jsou závazné pro všechny moduly a adaptéry.

- **Tracy** slouží pro vývojové prostředí, ladění a diagnostiku.
- **Monolog** je standardní aplikační vrstvou pro zapisování logů.
- Logy jsou strukturované a používají úrovně DEBUG, INFO, WARNING, ERROR a CRITICAL.
- Kontext logu je allowlist: pouze nezbytné, typované a bezpečné hodnoty. Celé doménové objekty, DTO, requesty, response, payloady platebních bran a neomezené serializace objektů se nezapisují.
- Výjimky nesmějí v message ani v kontextu obsahovat PII, hesla, tokeny, tajné klíče nebo platební údaje. Původní výjimka se do logu nepředává automaticky; diagnostika používá bezpečný typ, stabilní kód a korelační ID.
- `SensitiveDataProcessor` provádí další maskování známých citlivých klíčů a tokenových vzorů, včetně vnořených polí a objektů výjimek. Není však detektorem všech PII a nenahrazuje bezpečné vytváření kontextu.
- **Sentry** lze doplnit později pro automatický sběr a hlášení chyb z produkčního prostředí; musí dodržovat stejnou politiku sanitizace a minimalizace údajů.


## 21. Strategie práce s větvemi v Gitu

Během současné aktivní fáze vývoje bude projekt vyvíjen přímo ve větvi `main`. Samostatné vývojové větve a Pull Requesty nejsou pro tuto fázi povinné.

- Aktuální vývojový režim: jedna pracovní větev `main`.
- Předpokladem tohoto režimu je průběžná lokální záloha projektu a možnost obnovy.
- Po dokončení systému a jeho prvním vydání se přejde na řízenější práci s větvemi: `main` bude stabilní větev a nové funkce či opravy se budou připravovat v samostatných větvích a slučovat přes Pull Request.
- Vydané verze budou označovány Git tagy podle SemVer.
- Přechod na tento režim proběhne jako samostatný krok před navazujícím vývojem po prvním vydání.


## 22. Přístupnost uživatelského rozhraní

Závazným cílem přístupnosti zákaznického rozhraní i administrace je **WCAG 2.1 na úrovni AA**.

Při návrhu a implementaci se bude dbát zejména na ovládání klávesnicí, dostatečný kontrast, popisky formulářových polí, sémantickou strukturu nadpisů, přístupné chybové hlášky a podporu čteček obrazovky. Soulad se bude ověřovat průběžně při vývoji a před vydáním.


## 23. Mazání dat a doby uchovávání

ArgoMi-BestShop bude uplatňovat řízená pravidla pro mazání dat a uchovávání záznamů v souladu s právními povinnostmi a zásadami ochrany osobních údajů.

- Objednávky a účetní doklady se nesmějí odstranit, pokud trvá zákonná povinnost jejich uchovávání.
- Zákaznické účty musí podporovat bezpečné odstranění nebo anonymizaci osobních údajů v souladu s GDPR a souvisejícími právními povinnostmi.
- Aplikační logy budou mít definovanou dobu uchovávání; po jejím uplynutí budou automaticky mazány.
- Bezpečnostní a auditní záznamy budou chráněny před neoprávněnou změnou či odstraněním.
- Konkrétní retenční lhůty jednotlivých kategorií dat budou stanoveny podle právních požadavků a potřeb skutečného provozu.


## 24. Licence knihoven a závislostí

Před zařazením knihovny do projektu a před každým vydáním bude ověřena licence všech přímých i nepřímých PHP a JavaScript závislostí.

- Upřednostňovány budou otevřené licence vhodné pro komerční použití a distribuci, zejména MIT, BSD a Apache 2.0.
- Nebudou přidávány knihovny s licenčními podmínkami, které by mohly nepřijatelně omezit komerční použití nebo distribuci ArgoMi-BestShop.
- Licence a relevantní licenční povinnosti závislostí budou evidovány v projektové dokumentaci.
- Kontrola licencí bude součástí přípravy každého vydání; nejasné nebo nekompatibilní licence musí být vyřešeny před vydáním.


## 25. Oddělení demo dat od skutečného provozu

Demo data a testovací operace musí být jednoznačně rozlišitelné od skutečných zákaznických a provozních dat.

- Demo data budou jasně označena a oddělena od skutečných dat.
- Demo objednávky nesmějí spustit skutečné platby, expedici ani jiné externí provozní operace.
- Testovací platební brány, dopravci a další externí služby smějí být používáni pouze v odpovídajícím testovacím režimu.
- Produkční prostředí musí bezpečně zabránit použití demo dat a testovacích konfigurací; demo režim nesmí být možné omylem aktivovat pro skutečný provoz.
- Konkrétní technické pojistky a testy tohoto oddělení budou součástí implementace a přípravy vydání.


## 26. Databázová vrstva a ORM

**Nette Database Explorer** je jedinou povolenou databázovou vrstvou pro běžný aplikační kód ArgoMi-BestShop. Moduly, repozitáře a aplikační služby budou pro práci s provozními daty používat Nette Database Explorer; Nextras ORM se v aplikační vrstvě používat nebude.

- Nextras ORM není součástí cílové architektury. Kontrola všech aktuálních PHP a NEON souborů potvrdila, že jedinou zbývající referencí je `OrmModel.php`; model i přímá závislost `nextras/orm` budou odstraněny v rámci F1-37.
- Nepoužívaný soubor `app/Shared/Infrastructure/Persistence/OrmModel.php` bude odstraněn společně s ORM.
- Oddělené nástroje pro databázové migrace a testování jsou povoleny. Zejména Nextras Migrations a případně Nextras DBAL mohou zůstat jako vývojové/migrační nástroje; jejich použití neznamená použití ORM v aplikační vrstvě.
- Migrace, testy ani pomocné nástroje nesmějí zavádět druhou ORM vrstvu do běžného aplikačního kódu.



## 27. Doménový model peněz a měn

Peníze se v doméně reprezentují neměnným hodnotovým objektem `Money`. Částka je vždy celočíselná hodnota v nejmenších jednotkách měny (minor units); desetinná aritmetika ani `float` se nepoužívají.

- `Money` obsahuje celočíselnou částku v minor units a hodnotový objekt `Currency`.
- `Currency` obsahuje syntakticky ověřený třípísmenný velký kód měny a počet desetinných míst (minor units) v rozsahu 0–4. Samotná syntaxe nezaručuje existenci kódu v ISO 4217; hodnotový objekt zůstává nezávislý na katalogu a databázi.
- Katalog ISO 4217 je verzovaný a spravovaný řízenými databázovými migracemi. Autoritativním zdrojem je SIX jako Maintenance Agency ISO 4217. Do obchodního katalogu přebíráme pouze běžné měny z aktuálního List One s minor unit 0–4; fondové kódy, drahé kovy a speciální kódy bez použitelné přesnosti se vynechávají. Verze katalogu, datum vydání a zdroj jsou uloženy v databázi.
- Tabulka `currency` uchovává obchodní název, symbol, přesnost a nastavení aktivity/výchozí měny. Složený cizí klíč (`code`, `minor_units`) na katalog ISO vynucuje existenci kódu i správnou přesnost. `CurrencyProvider` vrací pouze aktivní obchodní měny; samotná registrace v ISO katalogu měnu neaktivuje. Libovolný kód typu `XYZ` se nesmí stát obchodní měnou pouze proto, že odpovídá regexu.
- Sčítání, odčítání a porovnávání jsou povoleny pouze pro stejnou měnu. Rozdílná měna vyvolá doménovou výjimku; automatický kurzový přepočet se neprovádí.
- Násobení v základní implementaci `Money` přijímá pouze celočíselný faktor. Násobení desetinným množstvím a pravidla zaokrouhlování se doplní až ve spolupráci s hodnotovými objekty `Quantity` a `Percentage`.
- Přetečení celočíselného rozsahu musí být explicitně odmítnuto výjimkou; nesmí dojít k tichému převodu na `float`.
- `CurrencyProvider`, výběr výchozí a aktivní měny a načítání ověřených měn z databáze jsou samostatnou odpovědností F2-03 a navazujícího zpřesnění katalogu ISO 4217.
- Běžný nákup nepřepočítává CZK a EUR automaticky. Košík a objednávka používají jednu zvolenou měnu a měna objednávky se po vytvoření nemění.


## 28. Doménový model množství

Množství se v doméně reprezentuje neměnným hodnotovým objektem `Quantity` s pevnou přesností tří desetinných míst. Interně se ukládá jako celočíselný počet tisícin; desetinná aritmetika typu `float` se nepoužívá.

- Konstruktor přijímá pouze celočíselnou hodnotu v tisícinách. Pro běžné vytváření slouží pojmenované metody `fromDecimal()` a `fromInteger()`.
- `fromDecimal()` přijímá desetinný řetězec s tečkou a nejvýše třemi desetinnými místy. Vstup s vyšší přesností, čárkou, exponentem nebo jiným neplatným formátem se odmítne; žádné automatické zaokrouhlování ani tichá změna hodnoty nejsou povoleny.
- `toDecimalString()` vrací stabilní desetinný zápis vždy se třemi místy a tečkou. Lokalizované formátování patří do prezentační vrstvy.
- Sčítání, odčítání, porovnávání a celočíselné násobení pracují výhradně s interním integerem. Přetečení se odmítne výjimkou; desetinné násobení a dělení nejsou součástí základního API, dokud nebudou stanovena přesná pravidla zaokrouhlování.
- Záporné hodnoty jsou povoleny, protože mohou vyjadřovat například skladový výdej nebo korekci množství.
- `Quantity` neobsahuje měrnou jednotku a samo nepřevádí mezi kusy, kilogramy, litry ani jinými jednotkami. Kompatibilitu a převody jednotek řeší samostatná doménová odpovědnost.
- Přesnost odpovídá databázovým sloupcům množství typu `DECIMAL(12,3)`; rozsah samotného hodnotového objektu je navíc omezen bezpečným celočíselným rozsahem PHP.


## 29. Doménový model procentní sazby

Procentní sazba se v doméně reprezentuje neměnným hodnotovým objektem `Percentage`. Interní hodnota je podepsané celé číslo v bazických bodech (basis points, bp); jeden bazický bod představuje 0,01 % a 10 000 bp představuje 100 %. Desetinná aritmetika typu `float` se nepoužívá.

- Konstruktor přijímá pouze celočíselnou hodnotu v bazických bodech. Pro běžné vytváření slouží pojmenované metody `fromPercent()` a `fromBasisPoints()`.
- `fromPercent()` přijímá desetinný řetězec s tečkou a nejvýše dvěma desetinnými místy. Zápis s čárkou, exponentem, mezerami nebo vyšší přesností se odmítne; žádné automatické zaokrouhlování není povoleno.
- `toBasisPoints()` vrací interní celočíselnou hodnotu. `toPercentString()` vrací stabilní desetinný zápis procent vždy se dvěma místy a tečkou; lokalizované formátování patří do prezentační vrstvy.
- Porovnání, kontrola rovnosti a ověření nulové hodnoty pracují výhradně s celočíselnými bazickými body.
- Záporné hodnoty i sazby vyšší než 100 % jsou povoleny. Obecný hodnotový objekt nevynucuje obchodní rozsah 0–100 %; konkrétní limity stanoví příslušná doména, například Tax, Pricing nebo Order.
- Převod vstupu i formátování musí bezpečně pracovat s celým rozsahem PHP integeru, včetně `PHP_INT_MIN`. Přetečení se explicitně odmítne výjimkou; nesmí dojít k tichému převodu na `float`.
- `Percentage` samo nepočítá procentní podíl z `Money`, neprovádí násobení ani zaokrouhlování peněžních částek. Aplikace sazby na peníze bude samostatnou odpovědností, která nejprve stanoví přesná pravidla a směr zaokrouhlování.


## 30. Doménový model jazyka a jazykové routování

Jazyk se reprezentuje neměnným hodnotovým objektem `Locale`. Podporovaná syntaxe je záměrně omezená na běžné BCP 47 identifikátory: jazykový kód o 2–3 písmenech, volitelný čtyřpísmenný script a volitelný dvoupísmenný nebo třímístný region. Kód se normalizuje do kanonického zápisu; rozšíření, varianty a private-use části se odmítají. Maximální délka odpovídá `language.code VARCHAR(10)`.

Rozhraní `LocaleProvider` poskytuje `getDefault(): Locale`, `getActiveLocales(): array` a `isActive(Locale): bool`. Právě jeden jazyk je výchozí a současně aktivní. Základní jazyky systému jsou `cs` a `en`, ale ani ty nejsou v aplikačním kódu routeru pevně zakódované; oba se načítají z databáze. Při instalaci je výchozí `cs`.

`RouterFactory` získává `LocaleProvider` přes DI. Povolené jazykové prefixy Front i jazyk kořenového přesměrování sestavuje z databázových údajů. Přidání nebo deaktivace jazyka proto nevyžaduje úpravu `RouterFactory` ani konfigurace rout.

Aktivita jazyka není součástí identity `Locale`. Neaktivní jazyk lze reprezentovat v uložených preferencích; dostupnost pro aktuální obchod ověřuje poskytovatel. Fallback překladů patří do modulu Translation: přesný jazyk, základní jazyk bez regionu a výchozí jazyk systému. Pokud chybí i výchozí překlad, aplikace vyvolá definovanou chybu místo tichého vrácení prázdného textu.

## 31. Společné hodiny a časové pásmo

Veškerý čas používaný v doménové a aplikační logice se získává přes rozhraní `Clock`. Kanonickým časovým pásmem systému je UTC; čas se ukládá do databáze v UTC a lokalizuje se až při zobrazení uživateli.

- `Clock::now(): DateTimeImmutable` vrací aktuální okamžik vždy v časovém pásmu UTC. Doménová a aplikační logika nesmí přímo číst systémové hodiny.
- Produkční implementace `SystemClock` vytváří aktuální čas s explicitním `DateTimeZone('UTC')`; nespoléhá na výchozí časové pásmo PHP, operačního systému ani webového serveru.
- Testovací implementace `FrozenClock` umožňuje nastavit pevný okamžik a posouvat jej pomocí `DateInterval`. Vstupní čas normalizuje do UTC, takže testy jsou deterministické bez čekání na reálný čas.
- Do Nette DI se registruje pouze `SystemClock`. `FrozenClock` se používá explicitně v testech a nesmí vytvářet nejednoznačnost při autowiringu produkční služby.
- Převod UTC na časové pásmo obchodu nebo zákazníka patří do prezentační či aplikační vrstvy. Samotný `Clock` žádné uživatelské časové pásmo nezná.
- Časové intervaly a kalendářní pravidla se vyhodnocují s explicitně určeným časovým pásmem; pro ukládání a porovnávání okamžiků zůstává základem UTC.


## 32. Veřejné identifikátory ULID

Veřejné identifikátory se reprezentují vlastním neměnným hodnotovým objektem `PublicId`. Používá se standardní ULID v kanonickém 26znakovém zápisu Crockford Base32.

- Interní primární klíče databáze zůstávají celočíselné. Veřejné ULID je samostatný identifikátor určený pro URL, API a další externí rozhraní; nesmí se zaměňovat za databázový primární klíč.
- `PublicId` ověřuje kanonický zápis ULID a nezná knihovnu použitou pro generování. Neplatné, malými písmeny zapsané ani nekanonické hodnoty se nepřijímají.
- Rozhraní `PublicIdGenerator` odděluje doménu od generovací technologie. Produkční implementace `SymfonyUlidGenerator` používá komponentu `symfony/uid` z větve `^7.4`.
- Zvolená větev Symfony 7.4 je LTS a vyžaduje PHP nejméně 8.2; projekt proto zachovává podporu PHP 8.3 a současně používá stejnou implementaci na vývojovém PHP 8.5. Vyšší hlavní verze knihovny se přijímají až po samostatném ověření kompatibility.
- Závislost na `symfony/uid` je výhradně v infrastruktuře. Doménové API zůstává nezávislé na Symfony a umožňuje budoucí výměnu generátoru bez změny obchodní logiky.
- ULID je lexikograficky řaditelný a obsahuje časovou složku; z veřejného identifikátoru proto lze odvodit přibližnou dobu jeho vytvoření. Není to autorizační prostředek, tajný token ani náhrada kontroly přístupu.


## 33. Společná hierarchie doménových výjimek

Sdílené doménové výjimky mají společné typy podle významu chyby, nikoliv podle technické vrstvy, ve které byla zachycena.

- `App\Shared\Domain\Exception\DomainException` je abstraktní základ doménových výjimek a dědí z vestavěné PHP `\DomainException`. Konkrétní doménové výjimky tak zůstávají kompatibilní s obecným zachytáváním nativních doménových chyb.
- `NotFoundException` je konkrétní rozšiřitelná výjimka pro situaci, kdy požadovaný doménový objekt nebo záznam nebyl nalezen. Sama neurčuje HTTP status ani prezentační chování.
- `InvalidInputException` dědí z vestavěné PHP `\InvalidArgumentException`, aby zachovala sémantiku neplatného argumentu a kompatibilitu se stávajícím zachytáváním těchto chyb.
- Specializované výjimky mohou dědit z odpovídajícího společného typu. Existující výjimky se převádějí pouze tehdy, pokud jejich význam odpovídá nové kategorii; nesmějí se mechanicky sjednotit za cenu změny chování.
- Chyba chybějící konfigurace, například nenastavená výchozí měna nebo jazyk, není automaticky chybou nenalezeného doménového objektu. Její samostatná sémantika se zachovává.
- Výjimky nejsou služby a neregistrují se v Nette DI. Mapování na HTTP odpovědi, formulářové chyby nebo jiné výstupy řeší příslušná aplikační a prezentační vrstva.


## 34. Doménové události a jejich synchronní doručování

Doménové události slouží k volné komunikaci mezi moduly. Událost oznamuje skutečnost, která již nastala; není příkazem, který jinému modulu nařizuje provést konkrétní operaci.

- `DomainEvent` je společné doménové rozhraní bez povinných metadat. Konkrétní událost nese pouze data potřebná k popisu dané skutečnosti a nezná dispatcher, posluchače ani infrastrukturu.
- `EventDispatcher` je aplikační rozhraní `dispatch(DomainEvent): void`. Moduly používají pouze tento kontrakt a nejsou závislé na konkrétní implementaci doručování.
- `DomainEventListener` je aplikační kontrakt posluchače. Metoda `supports()` určuje, zda posluchač danou událost zpracovává; `handle()` provede vlastní reakci.
- `SynchronousEventDispatcher` je výchozí infrastrukturní implementace. Posluchače prochází synchronně v pořadí, ve kterém byly předány, a zavolá pouze ty, jejichž `supports()` vrátí `true`.
- Výjimky z metod posluchače se nezachytávají ani nepotlačují. Přeruší doručování a předají se volajícímu; volající tak jednoznačně pozná, že zpracování události selhalo. Již provedené vedlejší účinky předchozích posluchačů tím nejsou automaticky vráceny zpět.
- Produkční dispatcher se registruje v Nette DI jako jediná implementace `EventDispatcher`. V konstruktoru dostává seznam služeb označených tagem `domainEventListener` pomocí kompilátorového výrazu `tagged(domainEventListener)`; kontejner tedy seznam sestaví při kompilaci a dispatcher za běhu kontejner neprohledává.
- Každý modul registruje svého posluchače jako běžnou DI službu a označí ji tagem `domainEventListener`. Centrální dispatcher nezná konkrétní třídy ani moduly. Služby bez tohoto tagu se mezi posluchače nezařadí; prázdný seznam je platný.
- Pořadí posluchačů odpovídá pořadí, v jakém je Nette DI předá v seznamu tagovaných služeb. Nepřidáváme vlastní prioritu ani dodatečné řazení; posluchače, které potřebují pořadí, musí být v DI konfiguraci zaregistrovány v požadovaném pořadí.
- Synchronní doručování nezajišťuje transakční atomicitu, opakování ani trvalé uložení událostí. Transakční pravidla se řeší samostatně; asynchronní/outbox zpracování není součástí tohoto základu.


## 35. Typované neměnné kolekce pro DTO

Veřejná API modulů mohou vracet více DTO stejného typu. Pro tyto případy se používá společná generická kolekce `App\Shared\Application\Collection\DtoCollection<T>`. Cílem je sjednotit chování kolekcí, zachovat přesné typování položek a zabránit tomu, aby příjemce mohl měnit členství v kolekci.

### Umístění a odpovědnost

- Implementace patří do `Shared/Application/Collection/DtoCollection.php`, protože jde o aplikační pomůcku pro předávání datových přenosových objektů, nikoliv o doménový pojem ani databázovou infrastrukturu.
- Kolekce je sdílená pouze proto, že stejné technické chování potřebují různá veřejná API modulů. Neobsahuje pravidla konkrétního modulu ani znalost databáze, Nette nebo prezentační vrstvy.
- DTO konkrétního modulu zůstávají v jeho `Api/Dto`. Kolekce je pouze obaluje; nepřebírá jejich vlastnictví ani odpovědnost za jejich vytvoření.
- Repozitář nadále mapuje databázové řádky na DTO. Kolekce se používá až pro bezpečné předání hotových DTO aplikační nebo veřejnou API vrstvou.

### Typová bezpečnost

- `DtoCollection` je generická třída s PHPStan šablonou `T` omezenou na objekty (`@template T of object`). Díky tomu lze vyjádřit například `DtoCollection<ProductDto>` a statická analýza zná typ každé iterované položky i návratové hodnoty metod.
- Konstruktor obdrží `class-string<T>` očekávaného typu a `iterable<mixed>` položek. Každá položka se při vytvoření ověří operátorem `instanceof`; nesprávný typ způsobí okamžitou výjimku `InvalidArgumentException`. Tím se kontrola neopírá pouze o PHPDoc, který PHP samo za běhu nevynucuje.
- Kontrola přijímá i instance potomků očekávané třídy, protože jde o standardní polymorfní chování `instanceof`.
- Kolekce nepřijímá skalární hodnoty ani `null`; DTO jsou objekty.

### Neměnnost a životní cyklus

- Konstruktor přijímá `iterable`, takže zdrojem může být pole, iterator nebo generátor. Při konstrukci se všechny položky zkopírují do interního seznamu v pořadí, v jakém byly iterovány.
- Kolekce po vytvoření neposkytuje operace pro přidání, odebrání ani nahrazení položky. Její členství a pořadí se proto nemění.
- Kolekce je strukturálně neměnná, nikoliv hluboce neměnná: neklonuje ani nezamyká obsažené objekty. DTO předávaná přes veřejné API proto mají být sama navržena jako neměnná, typicky pomocí `final readonly class` a readonly vlastností.
- Změna původního pole nebo další použití původního generátoru po vytvoření kolekce nesmí změnit její obsah. Iterátor rovněž neposkytuje přístup k internímu poli kolekce.

### Veřejné operace

- `count(): int` vrací počet položek a umožňuje použití konstrukce `count($collection)`.
- `isEmpty(): bool` explicitně vyjadřuje, zda kolekce neobsahuje žádnou položku.
- `first(): ?T` vrací první položku nebo `null`, pokud je kolekce prázdná.
- `get(int $index): T` vrací položku podle nulově indexované pozice. Neplatný index včetně záporného vyvolá `OutOfBoundsException`; metoda nikdy tiše nevrací `null`.
- `toArray(): list<T>` vrací běžné pole v pořadí kolekce. Jde o nové pole; změna jeho struktury neovlivní kolekci.
- `getIterator(): Traversable<int, T>` umožňuje `foreach` bez odhalení interní reprezentace.
- Kolekce záměrně neimplementuje `ArrayAccess` a neposkytuje mutační metody. Nezavádí tak alternativní cestu, kterou by šlo členství měnit.

### Pravidla použití a rozšiřování

- Kolekci používáme pro homogenní seznam DTO stejného očekávaného typu, zejména ve veřejných module API. Není určena jako univerzální kontejner pro libovolné objekty ani jako náhrada doménových kolekcí, které vynucují obchodní invarianty.
- Pokud doména potřebuje například unikátnost, maximální počet položek, řazení podle obchodního pravidla nebo operace nad agregátem, patří tato pravidla do vlastní doménové kolekce. Nesmí se přidávat do obecné `DtoCollection`.
- Nové metody lze doplnit pouze tehdy, pokud zachovají typovou přesnost, strukturální neměnnost a obecnou použitelnost. Změna kontraktu musí být zaznamenána v tomto dokumentu a ve `STRUKTURA.md`.
- Kolekce není služba a neregistruje se v Nette DI. Vytváří se přímo tam, kde vzniká seznam DTO.
- Testy musí pokrýt prázdnou i neprázdnou kolekci, pořadí, všechny veřejné operace, generátor jako vstup, runtime odmítnutí chybného typu, hranice indexů a nezávislost struktury na původním vstupu i vráceném poli.


## 36. Jazyk administračního rozhraní a jazyk obsahu

Jazyk administrace a jazyk obsahu, který obchodník právě vyplňuje, jsou dvě nezávislé volby. Jazyk administračního UI se ukládá do samostatné administrační session a ovlivňuje systémové texty všech chráněných presenterů pod `Admin:`; neřídí se jazykem Frontu ani jazykem právě editovaného produktu. Nabídka přepínače vychází z aktivních jazyků v databázi.

Produktový editor, kategorie, atributy, enum hodnoty, zákaznické volby a jejich hodnoty i ALT texty obrázků zobrazují jazykové záložky dynamicky podle aktivních jazyků z databáze. Přepnutí záložky nesmí měnit jazyk administrace ani zahodit rozepsané hodnoty. Lazy inicializace HugeRTE, synchronizace obsahu před odesláním a otevření záložky s validační chybou jsou součástí tohoto kontraktu. Systémové popisky formulářů se překládají jazykem admin UI; obchodní fallback ALT textu zůstává navázán na výchozí aktivní jazyk obchodu.

## 37. Povinný kontrolní mezikrok po každé etapě F

Po dokončení každé funkční etapy F následuje samostatná kontrolní brána mezi dokončenou a další etapou (například F5 → F6). Další etapa nezačne, dokud autor nepředá a neprojedná své připomínky a mezikrok není výslovně uzavřen.

Každá připomínka se nejprve porovná s aktuálním kódem, tímto záměrem, ADR a roadmapou. Zařadí se jako: (1) již naplánovaný požadavek – ověří se konkrétní krok a jeho úplnost; (2) opomenutý schválený požadavek – doplní se na správné místo; (3) nová funkcionalita – vyhodnotí se a naplánuje; (4) oprava/nedostatek – zdokumentuje se reprodukce, příčina a nápravný krok. Nic se automaticky nepovažuje za novou funkci ani se bez posouzení nepřeskakuje pořadí roadmapy.

Výsledkem mezikroku je aktualizovaná roadmapa a podle povahy rozhodnutí také ZÁMĚR/ADR, technická dokumentace modulů a audit. Kontrolní brána je procesní milník, nikoliv očíslovaný implementační úkol; nezapočítává se do souhrnných počtů roadmapy. Stejné pravidlo platí po každé další etapě F.


## 38. Přesné výpočty a zaokrouhlování DPH

Výpočet DPH nejprve zachovává přesný výsledek jako zlomek minor units. Převod na peněžní částku `Money` se provádí až při explicitně zaokrouhleném výpočtu. Nepoužívá se `float` ani desetinná aritmetika.

- Zaokrouhluje se na nejbližší nejmenší peněžní jednotku měny podle `Currency::minorUnits`; interní hodnota `Money` je vždy celočíselný počet těchto minor units.
- Používá se komerční zaokrouhlení od nuly. Při přesné polovině se zaokrouhlí směrem od nuly: například `1,5 → 2` a `−1,5 → −2`. Pravidlo je symetrické pro kladné i záporné částky, včetně vratek a dobropisů.
- Zaokrouhluje se pouze vypočtená daň. Při výpočtu z částky bez DPH zůstává zadaný základ beze změny a celková částka s DPH se dopočítá jako základ plus zaokrouhlená daň.
- Při výpočtu z částky včetně DPH zůstává zadaná celková částka beze změny a základ bez DPH se dopočítá jako celková částka minus zaokrouhlená daň.
- Výsledkem musí vždy být přesná rovnost `net + tax = gross`; jednotlivé složky se nezaokrouhlují nezávisle.
- Přesný výsledek zůstává dostupný přes `TaxCalculation` / `TaxAmount`. Zaokrouhlený peněžní výsledek se předává samostatným DTO `RoundedTaxCalculation`. Volající si musí zvolit, zda potřebuje přesný nebo peněžní výsledek.

## 39. Verze a historie projektové dokumentace

Každý obsahově změněný projektový dokument musí při úpravě dostat zvýšenou vlastní verzi nebo revizi, aktuální datum a stručný záznam v historii změn. Platí to pro roadmapu, architektonickou a databázovou dokumentaci i README modulů, pokud daný dokument používá nebo nově zavede verzování.

Historie musí rozlišovat zahájení práce od dokončení. Za dokončený krok se označí pouze výsledek, který splňuje definici hotovo v roadmapě. CI run se uvádí jen u skutečně úspěšného běhu a lokální ověření jen po výslovném potvrzení uživatelem. Při zahájení navazující etapy se nejprve srovnají rozpory v dokumentech dotčených předchozí etapou; žádný dokument nesmí ponechat starý stav, který odporuje aktuální roadmapě nebo implementaci.


## 40. Prodejní trhy, měny a daňová konfigurace

ArgoMi používá univerzální konfigurační model. Země prodejního trhu, měna a daňová pravidla jsou tři samostatné doménové pojmy a nesmějí být svázány do jediné implicitní podmínky.

- **Prodejní trh (`SalesMarket`)** určuje zemi/trh, pro který obchodník provozuje nabídku a výchozí obchodní konfiguraci. Trh není automaticky konečným určením místa zdanění každé transakce.
- **Měna (`Currency`)** je samostatná vlastnost ceny/platby. Jeden prodejní trh může povolit více měn a stejná měna může být povolena na více trzích. Například český trh může přijímat CZK i EUR; přijetí EUR samo o sobě nemění český trh ani jeho výchozí daňový profil. Německý trh může rovněž používat EUR, ale s vlastní daňovou konfigurací.
- **Ceník** je vždy určen kombinací prodejního trhu a měny. Český trh tak může mít vlastní ceny v CZK i EUR, zatímco německý trh má vlastní ceny v EUR. Stejná měna neznamená sdílenou cenu napříč trhy. Ceny se zadávají samostatně; automatický kurzový přepočet se nepoužívá. Výchozí měna je vlastností trhu, nikoliv globální instalace.
- **Daňový profil (`TaxProfile`)** obsahuje spravovatelnou konfiguraci daňových tříd, sazeb, období platnosti, režimů a povinných údajů pro daný trh. Pravidla nejsou natvrdo programována jako stovky samostatných podmínek pro jednotlivé země; správce je zadává prostřednictvím konfiguračního průvodce.
- **Daňový kontext (`TaxContext`)** vyhodnocuje konkrétní transakci. Musí nést nebo bezpečně získat skutečné místo plnění, povahu transakce, zákaznický status, relevantní daňové registrace/režimy a právně rozhodné datum. Výchozí země trhu není náhradou za vyhodnocení přeshraničního místa plnění; datum objednávky ani systémové dnešní datum se nesmí bez pravidla považovat za rozhodné datum DPH.
- **Konfigurace a odpovědnost:** správce obchodu zadává a potvrzuje údaje odpovídající jeho skutečným daňovým povinnostem. Aplikace kontroluje povinná pole, datovou konzistenci, intervaly sazeb, návaznosti a úplnost; změny auditně zaznamenává a neúplný/neplatný profil nepovolí aktivovat. Potvrzení správce je auditním záznamem, nikoli vyloučením odpovědnosti za chybu softwaru nebo zárukou právní správnosti konfigurace.
- **Daňová klasifikace zákaznických voleb:** cenový příplatek nebo sleva není automaticky samostatným zdanitelným plněním. Konfigurace musí rozlišovat samostatné plnění od vedlejší/složené součásti hlavního plnění; skutečný daňový režim se určuje podle povahy transakce a ověřených pravidel příslušného trhu. `product_option_value.tax_class_id` je klasifikační údaj, nikoliv bez dalšího příkaz k samostatnému zdanění.
- **Historie:** objednávka musí zachovat neměnný daňový snapshot použitých vstupů a výsledků – trh, měnu, místo plnění/daňový kontext, rozhodné datum, identifikaci a verzi daňového profilu, daňové třídy a sazby, základ, daň a brutto. Pozdější změna konfigurace nesmí změnit historický výsledek.
- **Právní hranice:** univerzální datový model nenahrazuje právní posouzení. Před produkčním nasazením se musí konfigurace a scénáře ověřit pro skutečné trhy, zejména ČR, Německo a přeshraniční prodej v EU, s kvalifikovaným daňovým poradcem. Systém nesmí neověřenou situaci tiše dopočítat podle odhadnutého pravidla.

Tento model je závazným architektonickým směrem pro F6. Jeho doménový návrh a ADR jsou vedeny v kroku F6-30; do jeho schválení se nesmí uzavřít cenový výpočet F6-08 ani navazující ocenění košíku. Stávající migrace zůstávají neměnné; nutné změny se provedou pouze dopřednými migracemi.

### 17.1 Technická realizace historické referenční ceny (F6-27b)

První technická verze historického výpočtu je implementována v Pricing a Catalog; její CI ověření proběhlo v runu \`48289834080\`. Lokální migrace a \`check.bat\` čekají na potvrzení.

- Catalog vede append-only \`product_variant_availability_history\`. Baseline pro existující varianty začíná okamžikem migrace; starší dostupnost se nedopočítává ani neodhaduje. Databázové triggery zachycují vložení varianty a změny stavu produktu.
- Pricing čte poslední cenový bod účinný nejpozději na začátku referenčního okna a všechny následující změny. Výpočet sloučí časovou osu cenových složek a doložené dostupnosti; nepoužívá pouhé \`MIN()\` nad změnami uvnitř okna.
- Identita první verze je trh, měna, veřejný kanál \`storefront\`, konkrétní varianta a kanonicky seřazená ID pevných zákaznických voleb. Výpočetní model je verzován jako \`fixed-option-deltas-v1\`.
- Výsledek nese \`AUTOMATIC\`, \`MANUAL_REVIEW\` nebo \`REJECTED\`, období, důvod a ID cenových i dostupnostních historických záznamů.
- Automatický výsledek je povolen pouze při úplné historii všech cenových složek uložených včetně daně. Netto složky, neúplná historie, období před baseline, parametrické vzorce bez verzované implementace a individuální ruční ceny končí ručním posouzením. Nikdy se nepoužije aktuální sazba daně pro minulost.
- Veřejný kontrakt \`PricingFacade::calculateLowestReferencePrice()\` je připraven pro budoucí promo workflow. Samostatný mechanismus kampaní/slev v projektu zatím neexistuje; veřejné oznámení slevy proto není implementováno.

Tato implementace je technický fail-closed základ, nikoliv právní potvrzení, že konkrétní produktová konfigurace představuje samostatnou právní referenční jednotku. Před produkční aktivací konkrétního sortimentu a pravidel zůstává nutné odborné ověření pro ČR a Německo.

## Historie revizí

- **1.69 · 9. 12. 2026:** F6-27b – implementována historická referenční cena s cenou účinnou na začátku okna, append-only historií dostupnosti variant, verzí pevného cenového modelu a auditními ID důkazů. Automatika pouze pro úplné gross složky; veřejné promo workflow zatím neexistuje. CI run `48289834080` prošel; lokální ověření čeká.
- **1.68 · 9. 12. 2026:** F6-27a – schválen doménový kontrakt referenční ceny včetně veřejných/individuálních nabídek, tržní a kanálové identity, konfigurovatelných produktů, historické daně a fail-closed výsledků; podrobnosti v ADR-0003. Bez změny kódu a schématu.


- **1.54 · 2. 12. 2026:** schválen univerzální model prodejních trhů, nezávislých měn, daňových profilů a kontextu transakce; doplněna odpovědnost správce, technické validační brány, audit a požadavek neměnného daňového snapshotu.
- **1.55 · 2. 12. 2026:** potvrzeny samostatné ceníky pro každou kombinaci prodejního trhu a povolené měny; měna trhu má vlastní výchozí nastavení a ceny se automaticky nepřepočítávají kurzem.


## 10.1 Realizační členění modelu trhů a daní (F6-30)

F6-30 je rozděleno na F6-30a až F6-30h: doménový model; databázové vazby a integrita; ceníky podle trhu a měny; bezpečný migrační plán; daňový profil a neměnný `TaxContext`; objednávkové daňové snapshoty; modulová API a validace; administrační průvodce, audit, testy a odborné daňové ověření. Do dokončení příslušných kroků jde o plán, nikoliv o hotovou implementaci.


## 10.2 Vlastnictví modulu Market (F6-30a)

Prodejní trhy budou samostatným modulem `Market`. Ten vlastní trh, jeho aktivaci a vazby na povolené měny včetně právě jedné výchozí měny. Obecný hodnotový objekt `Currency` a globální katalog ISO 4217 zůstávají ve `Shared`. Daňové profily a daňový kontext vlastní `Tax`; ceny podle trhu a měny vlastní `Pricing`. `Cart` a `Orders` ukládají identitu trhu, `Orders` navíc neměnný daňový snapshot. Admin pouze orchestruje veřejná API. Přímé mezimodulové čtení tabulek je zakázáno.


### 10.2.1 Implementační stav Market a tržní identity (F6-30d)

Fyzicky jsou založeny tabulky `sales_market` a `sales_market_currency` s počáteční konfigurací CZ (aktivní, CZK default + EUR povoleno) a DE (neaktivní, EUR default). Tržní identita je doplněna také do `variant_price`, `variant_price_history`, `option_value_price`, `shipping_method_price`, `cart` a `shop_order`; všech šest tabulek používá složený FK na povolenou kombinaci trhu a měny. Legacy ceny, cenová historie, příplatky, doprava a košíky jsou přiřazeny k CZ. Čtyři známé demo objednávky jsou mapovány přesně podle čísel objednávek a demo identity; další nezmapovaná objednávka zastaví migraci. Historické částky a snapshoty zůstávají nedotčené.

Po zavedení Market context read API, zapojení Pricing čtení a auditu všech nalezených aplikačních zápisů byla migrací `2026-12-03-080000-enforce-sales-market-commerce-identity.sql` vynucena hodnota `sales_market_id NOT NULL` ve všech šesti obchodních tabulkách. Čtyři cenové tabulky mají unikátní klíče rozšířené o trh a měnu (u historie také `effective_at`). Testovací fixture košíků a objednávek předávají explicitní CZ trh; EUR objednávky používají CZ/EUR. CI, lokální migrace a kompletní `check.bat` uživatelem potvrzeny. Daňové profily, registrace, TaxContext a objednávkový daňový snapshot zůstávají návrhové.

## 10.3 Pracovní relační model (F6-30b)

`sales_market` a `sales_market_currency` již tvoří fyzické databázové jádro modulu Market. Daňové entity `tax_profile`, `tax_profile_version`, `tax_registration` a vazba verze profilu na registrace zůstávají návrhem F6-30b/e. Ceny variant, historie, zákaznických voleb a dopravy, stejně jako košík a objednávka, mají povinnou tržní identitu `NOT NULL` a složený FK na povolenou měnu. Cenové unikátní klíče rozlišují položku × trh × měnu. Market context read API je implementováno; všechny budoucí zápisy musí vyžadovat explicitní kontext. Objednávka navíc v budoucnu ponese neměnný daňový kontext a rozpad.


### 10.4 Zpřesnění relačního návrhu F6-30b

Pro první verzi platí jeden prodejní trh = jedna země; země však nebude globálně unikátní napříč trhy. Trh může povolit více měn a má právě jednu výchozí měnu z povolených. Měna nikdy neurčuje daňový profil ani jurisdikci.

Audit cenového schématu zahrnuje nejen ceny variant, historii a příplatky zákaznických voleb, ale také shipping_method_price ve vlastnictví Shipping. Všechny ceny musí být oddělené podle trhu a měny. V aktuálním schématu není samostatná tabulka cen platebních metod ani kupónů/promocí; poplatky a slevy se zachycují jako objednávkové úpravy.

Profil může mít více neměnných verzí a verze může odkazovat na více registrací. Přesný výběr sazeb z tax_rate podle profilu, registrace a kontextu se uzavře ve F6-30e. Historická data se nikdy nepřiřazují k trhu odhadem podle měny a historické migrace se neupravují.


### 10.5 Verzování daňových profilů a registrace – návrh F6-30b

Daňový profil je logická konfigurace cílového trhu; jeho publikované verze jsou neměnné, nesou příznak `is_enabled` a jsou účinné od konkrétního data. Konec účinnosti verze se odvodí od začátku další publikované verze téhož profilu, nikoliv zpětnou editací staré verze. Různé profily stejného trhu mohou být souběžně účinné pro různé scénáře, ale TaxContext musí vždy určit konkrétní profil explicitně.

Daňová registrace je samostatná identita se schématem, zemí vydání, identifikačním číslem, intervalem platnosti a stavem ověření. Země vydání registrace se může lišit od země cílového trhu (například OSS registrace vydaná Německem pro konfiguraci francouzského trhu). Vazba verze profilu na registrace je N:M a eviduje účel použití. Samotné přiřazení registrace neznamená automatické oprávnění použít ji pro každý daňový scénář.

Stávající tax_rate se zatím nemění. Jeho napojení na verzi profilu a režimy se uzavře ve F6-30e. Registrační identifikátory musí být normalizovány podle země a schématu, chráněny před neoprávněným přístupem a nesmějí se zapisovat do běžných logů. Základní principy verzování a uchování historie jsou potvrzené; detailní vazba tax_rate a daňové scénáře zůstávají otevřené pro F6-30e. Jde o návrh bez migrací.
## Rozhodnutí F6-30b – úplné uchování daňové historie

Historie daňových pravidel, registrací, ověřování i výsledků objednávek musí být zachována dlouhodobě a nesmí se zpětně přepisovat.

- Každá publikovaná daňová konfigurace je neměnná verze. Změna nebo deaktivace vznikne novou verzí.
- Časová účinnost se určuje pomocí effective_from; konec předchozí verze je odvozen od začátku následující verze stejného profilu.
- Identita registrace je oddělena od historie jejího ověřování. Každé ověření vytvoří novou append-only událost.
- Registrační vazby publikované verze jsou neměnné. Historické záznamy a odkazy se nemažou kaskádou.
- Objednávka uchová odkaz na profilovou verzi i kopii rozhodného TaxContext, registračních a ověřovacích údajů, sazeb a daňového rozpadu.
- Odkazy na historické záznamy používají ON DELETE RESTRICT. Oprava identity nebo změna pravidel vytváří nový záznam/verzi.

Přesný relační návrh je popsán v ADR-0002 a F6-30b; implementace databáze následuje až po dokončení návrhu migrace a souvisejících kroků F6-30d až F6-30f.


## Technické upřesnění F6-30b – databázové invarianty

Cílový model používá složený PK `(sales_market_id, currency_code)` pro povolené měny trhu a stejnou dvojici jako FK z cen, košíků a objednávek. V každé podřízené tabulce bude index začínající touto dvojicí. Generated STORED sloupec a UNIQUE index vynutí nejvýše jednu výchozí měnu; právě jednu při aktivaci ověří transakční služba.

Daňový profil má UNIQUE `(sales_market_id, code)`; jeho verze UNIQUE `(tax_profile_id, version_no)` a `(tax_profile_id, effective_from)`. Publikovaná verze a její konfigurační vazby jsou neměnné a chráněné databázovými triggery; nové změny vznikají novou verzí. Registrace je samostatná identita, její ověřovací stavy jsou append-only události s vlastní časovou osou. Historické FK nepoužívají kaskádové mazání.

MySQL 8.4 dovoluje indexovat STORED generated columns a UNIQUE index dovoluje více NULL hodnot. Generated sloupec slouží pouze k unikátnosti a není cílem FK. Kontroly časových intervalů, aktivace trhu a publikace verze vyžadují transakční zamčení rodičovského záznamu. Citlivé identifikátory registrací budou šifrovány a jejich vyhledávací/unikátní otisk se rozhodne ve F6-30e.

Fyzické schéma se zatím nemění. Migrace, migrační mapování historických dat a objednávkové snapshoty mají samostatné kroky F6-30d až F6-30f.


## Rozhodnutí F6-30c – cenová identita trhu × měna

Každá obchodní cena bude určena konkrétní obchodní entitou, prodejním trhem a měnou. To platí pro ceny variant, historii cen, příplatky zákaznických voleb i ceny dopravy. Historické body cen vždy uchovají trh, měnu, částku a okamžik účinnosti. Stejná měna na dvou trzích neznamená stejný ceník ani kurzový přepočet.

Košík a objednávka nesou trh i měnu a databázový složený FK ověřuje, že daná měna je na trhu povolená. Změna trhu/měny košíku vyžaduje nové přecenění; po umístění objednávky je tato identita neměnná. Podrobný cílový návrh a migrační hranice jsou v ADR-0002, kroky F6-30c/d.


## Migrační pravidlo F6-30d – legacy data a měna EUR

Demo objednávky v aktuálních seed migracích mají všechny adresy v České republice, včetně objednávky vedené v EUR. To je důležitý příklad, že měna EUR neurčuje německou daňovou jurisdikci. Přiřazení existujících cen, košíků a objednávek k trhu musí vycházet z explicitního schváleného mapování; produkční/nejasné záznamy se nesmějí odhadovat. Před migrací je nutné potvrdit, zda se jako první vytvoří český trh a Německo se přidá později.


## Schválené počáteční trhy a legacy mapování F6-30d

Uživatel schválil založení obou trhů při první market migraci:

- CZ: výchozí CZK, povolené také EUR.
- DE: výchozí EUR.

Všechny dosavadní katalogové ceny a jejich historické body (varianty, zákaznické volby i doprava), a to v CZK i EUR, budou patřit českému trhu. Německé ceny se nevytvářejí kopírováním ani kurzem. Globální ISO katalog již obsahuje CZK a EUR.

Čtyři známé demo objednávky `2026-000001` až `2026-000004` se explicitně přiřadí CZ. První dvě mají v JSON snapshotu adres pouze jméno bez země, takže jejich přiřazení vychází z pevné identity demo fixture a českých demo adres, ne z měny. Další objednávky vyžadují vlastní explicitní mapování; žádná země se neodhaduje z měny. Legacy košíky vznikly před zavedením trhů v jediné české storefront konfiguraci, proto se přiřadí CZ. Migrace musí před NOT NULL ověřit úplnost mapování a při nejasnosti skončit chybou.

DE bude založen, ale jeho obchodní aktivace počká na daňový profil, registraci, ceníky a provozní konfiguraci.
