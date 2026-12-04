# Admin UI

Administrace používá společný Latte layout \`@layout.latte\` postavený na **AdminLTE 4**. Login zůstává samostatnou stránkou bez administrační navigace.

## AdminLTE 4

- Verze šablony: \`admin-lte@4.10.2\` (MIT).
- Základ: Bootstrap 5.3; jQuery není používáno.
- Ikony: Bootstrap Icons \`1.13.2\`.
- Struktura layoutu: \`app-wrapper\`, \`app-header\`, \`app-sidebar\`, \`app-main\`, \`app-footer\`.
- Responzivní levé menu ovládá AdminLTE PushMenu přes \`data-lte-toggle="sidebar"\`.
- Navigace se vykresluje z jediného sdíleného layoutu a nové odkazy se doplňují postupně s oprávněním a překlady.

## Navigace a překlady

\`AdminAccessTrait\` ověřuje přihlášení při startu presenteru a před vykreslením poskytuje layoutu:

- \`canViewCatalog\` z \`CatalogPermission::canView()\`;
- \`canViewTranslations\` z \`TranslationPermission::canView()\`;
- `adminLocaleCode` z administrační session přes `AdminAccessTrait::getAdminLocale()`;
- \`adminTranslator\`, překladač domény \`Admin\` nezávislý na překladové doméně aktuální stránky.

Navigační popisky Produkty a Kategorie se proto vždy překládají přes doménu Admin, nikoliv přes doménu Catalog právě otevřeného presenteru. Skrytí odkazu je pouze prezentační pomůcka; cílové presentery nadále samostatně kontrolují oprávnění.

## Jazyk administračního rozhraní

`AdminAccessTrait::getAdminLocale()` čte volbu administrátora ze session a společný `TranslatedPresenter` ji používá pro všechny presentery pod `Admin:`. Přepínač v horní liště nabízí aktivní jazyky z databáze; změna jazyka nemění URL ani jazyk zákaznického Frontu.

Editor produktu má vlastní dynamické jazykové záložky pro obsah produktu. Tyto záložky se řídí aktivními jazyky z databáze, ale nemění jazyk administrace. Dlouhé popisy používají HugeRTE s odloženou inicializací; před přepnutím záložky a odesláním formuláře se obsah editorů synchronizuje do textarea. Při validační chybě se otevře záložka s chybným polem.

Editor kategorií používá dynamické jazykové záložky pro název a popis. Stejný vzor používá vytváření/editace atributů (lokalizovaný název), enum hodnot (lokalizovaný popisek), zákaznických voleb a jejich hodnot i ALT textů médií a produktových obrázků. Záložky se vytvářejí z aktivních jazyků v databázi. Přepnutí jazyka obsahu nemění administrační locale. Obecný JavaScript obsluhuje přepínání záložek, po serverové validaci otevře jazyk s chybou a před odesláním aktivuje panel s první klientskou validační chybou. Neaktivní překlady se při běžné editaci zachovávají.

## Knihovna médií (F5-22)

`Admin:Media` poskytuje autorizovanou knihovnu mediálních položek a nahrávání přes `MediaAssetWriter`. Náhledy se čtou přes veřejný `MediaAssetContentReader`; fyzické cesty a souborové úložiště zůstávají skryté uvnitř Media. Přístup k náhledům i uploadu kontroluje MediaPermission na serveru a aplikační službě. Role `catalog_viewer` může knihovnu prohlížet, `catalog_manager` a `admin` mohou nahrávat a mazat.

### Publikování médií (F5-22)

Knihovna rozlišuje soukromé a publikované položky. Nový upload ani historicky importované médium není automaticky veřejné. Správa publikování je vyhrazena rolím s Media MANAGE; veřejný HugeRTE picker zobrazuje pouze publikované položky. Zrušení publikování znepřístupní veřejnou URL, aniž by smazalo soubor nebo produktovou vazbu. Veřejná URL poskytuje pouze odvozenou variantu detail, nikoliv originál.

## Editor produktů (F5-16)

- Seznam produktů zůstává stránkovaným DataGrid read modelem.
- Akce vytvoření a úpravy vedou na samostatné stránky presenteru
  `Admin:Products:create` a `Admin:Products:edit`.
- Formulář základních údajů pracuje s aktivními jazyky z databáze,
  hierarchickým výběrem kategorií, stavem, typem a daňovou třídou.
- Zápisy předává aplikačnímu `ProductWriteService`; presenter neobsahuje
  databázové dotazy ani vlastní transakční logiku.
- Oprávnění `CatalogPermission::canManage()` se kontroluje v presenteru
  i znovu v aplikační zapisovací službě.
- Vnořené hodnoty formuláře (jazykové kontejnery a výběr kategorií) se
  předávají handleru jako pole pomocí typovaného `array` návratového mapování
  Nette Forms; výchozí `ArrayHash` se nesmí zaměňovat za PHP pole.
- Po úspěšném zápisu následuje Post/Redirect/Get a potvrzení přes Nette flash
  session, které vykresluje společný administrační layout.

## Matice variant (F5-17)

Z editoru produktu vede odkaz na presenter `Admin:Products:Variants`. Podle Nette presenter mappingu `Admin: [App\\UI\\Admin, *, **Presenter]` je třída umístěna v namespace `App\\UI\\Admin\\Products\\Variants` a souboru `Products/Variants/VariantsPresenter.php`; šablona matice zůstává explicitně načítána z `Products/variants.latte`.
Matice načítá veřejný `ProductVariantMatrixReader` a změny předává
veřejnému `ProductVariantGenerator`; UI neobsahuje databázové
dotazy ani vlastní výpočet hashů. Serverová kontrola
`CatalogPermission::canManage()` platí pro načtení i změnu.

Stránka zobrazuje existující i chybějící kombinace. Obchodník vybírá pouze
chybějící kombinace, které chce vytvořit. Generování je transakční a idempotentní;
existující varianty ani jejich SKU, aktivita, výchozí příznak, ceny, sklad,
obrázky a historické vazby se nemění. Nové varianty dostanou dočasné SKU,
aktivní stav a nejsou automaticky označeny jako výchozí; ruční správa údajů
konkrétní varianty navazuje ve F5-18.

Enum hodnoty se načítají z číselníku, logické osy mají hodnoty Ano/Ne a
číselné/textové hodnoty se v této iteraci odvozují z existujících variant.
Pokud taková osa zatím nemá žádnou hodnotu, stránka generování zablokuje;
zadávání nových hodnot naváže na správu atributů a os. Matice je omezena
na 256 kombinací. F5-17 je dokončeno; lokální testy i funkčnost stránky
v prohlížeči byly potvrzeny uživatelem.
## Editor konkrétní varianty (F5-18)

Z matice variant vede akce úpravy existující varianty na
`Admin:Products:Variant:edit`. Presenter používá veřejné kontrakty
`ProductVariantEditorReader` a `ProductVariantWriter`; databázové dotazy
ani transakční logika nejsou součástí UI. Formulář spravuje SKU, EAN,
hmotnost v gramech a výchozí příznak. Výchozí může být pouze aktivní varianta
a změna výchozí varianty probíhá atomicky. Texty jsou v doméně Catalog.


## Správa katalogových atributů (F5-19)

Administrace atributů je dostupná přes `Admin:Catalog:Attributes` a používá veřejné kontrakty `AttributeAdminReader` a `AttributeWriter`. Stránka nabízí seznam a vytvoření/úpravu/bezpečné odstranění atributu; u typu `enum` také samostatnou správu lokalizovaných hodnot. Formuláře pracují s aktivními jazyky z `LocaleProvider`, jednotky načítají z databáze a zápisy předávají transakční aplikační službě. Oprávnění `CatalogPermission` se kontroluje v presenteru i aplikační vrstvě. Navigační popisek patří do domény Admin, obsah stránky do domény Catalog.

## Správa daňových profilů (F6-30h-07)

Presenter `Admin:Tax` zobrazuje profily a jejich verze přes veřejnou `TaxFacade`; UI nepřistupuje přímo k daňovým tabulkám a nezná interní ID. Kontext se určuje explicitně kódem trhu a měnou. Měny se nabízejí z aktivního katalogu a `MarketFacade` znovu ověřuje, že trh je aktivní a měna pro něj povolená. Výchozí aktuálně připravený kontext je CZ/CZK; neaktivní DE se odmítne.

Oprávnění `TaxPermission` kontroluje přístup na serveru. `tax_viewer` smí pouze číst, `tax_manager` může spravovat a `admin` má plný přístup. Navigační odkaz je jen prezentační pomůcka; samotný presenter i POST handlery kontrolují oprávnění znovu. F6-30h-07-02 přidává formuláře pro vytvoření profilu s prvním konceptem, vytvoření další verze a editaci pouze konceptu. Nette Forms používá výchozí CSRF ochranu. Identita aktéra se odvozuje ze serverové autentizace; formuláře nepřijímají ID administrátora a zapisovací služba ověřuje aktivní účet před uložením. Auditní události konceptů tak nesou `actor_type=ADMIN`. Správa přiřazení registrací, publikační validace a publikace zůstávají v dalších podkrocích.

## JavaScript a CSS

- \`assets/js/admin.js\` je jediný vstupní bod Adminu. Načte AdminLTE CSS, Bootstrap Icons, \`shared.js\` a AdminLTE JavaScript v tomto pořadí.
- \`shared.js\` inicializuje Bootstrap, Naja a Nette Forms právě jednou.
- esbuild z JS vstupu vytvoří \`www/assets/admin.js\` a společný CSS bundle \`www/assets/admin.css\`.
- \`assets/scss/admin.scss\` obsahuje pouze vlastní styly administrace a DataGridu; Sass jej sestavuje do \`www/assets/admin-custom.css\`.
- Layout načítá \`admin.css\` a \`admin-custom.css\` právě jednou. Jednotlivé šablony nesmějí znovu vkládat ani inicializovat Bootstrap, Naja, Nette Forms nebo AdminLTE.
- Presenterové skripty patří do Latte bloku \`scripts\`, který se vykreslí až po společném bundle.

## Front UI – současný rozsah

Zákaznický Front má vlastní `app/UI/Front/@layout.latte`, domovskou stránku `Home/default.latte` a samostatné vstupy `assets/scss/front.scss` a `assets/js/front.js`. Layout obsahuje responzivní hlavičku, navigaci, přístupný odkaz pro přeskočení navigace, mobilní menu a patičku. Mobilní menu podporuje otevření/zavření tlačítkem, Escape a přesun fokusu; text přístupného popisku se mění podle stavu.

Front je zatím prezentační základ, nikoliv hotový obchod. Vyhledávací pole je záměrně neaktivní; katalog, účet, košík a checkout se implementují v navazujících etapách. Veřejný `MediaPresenter` poskytuje pouze publikované odvozené varianty médií.

## Login

Login používá vlastní jednoduchou šablonu bez administračního layoutu a navigace. Sdílí pouze CSS bundle a formulářové styly.

V rámci F12-01 se přihlašovací stránka vizuálně dokončí s využitím schváleného vzhledu AdminLTE 4 (samostatná login karta, identita ArgoMi BestShop, responzivní rozložení a přístupná práce s heslem). Zůstává bez administrační navigace a nesmí se tím měnit autentizační tok, oddělení administrační session/cookie, CSRF ochrana ani serverová validace.


## Oprávnění katalogu (F5-26)

Role `catalog_viewer` smí prohlížet seznam produktů, kategorie, atributy
a matici variant. V seznamu produktů má dostupnou akci Varianty, ale nemá
akci Úprava; v matici variant nevidí odkazy na editaci konkrétní varianty
ani formulář generování kombinací. Zpět se vrací na seznam produktů, nikoliv
do editoru, ke kterému nemá přístup.

Role `catalog_manager` a `admin` mají plný přístup ke správě. Všechny
prezentační akce a formulářové/POST handlery kontrolují oprávnění na serveru;
aplikační zapisovací služby provádějí vlastní kontrolu znovu. Skrytí odkazu
nebo tlačítka nikdy nenahrazuje serverovou autorizaci.


## Zákaznické volby produktu (F5-21)

Editor produktu obsahuje samostatnou kartu zákaznických voleb. Čtení a
zápis probíhají přes veřejné kontrakty
`ProductCustomerOptionReader` a `ProductCustomerOptionWriter`;
databázové dotazy ani transakční logika nejsou součástí presenteru.

Obchodník může spravovat typ `choice` s lokalizovanými hodnotami nebo
typ `text` s limitem 500 znaků, lokalizované názvy, povinnost a pořadí.
Aktivní jazyky se načítají dynamicky z databáze. Oprávnění
`CatalogPermission::canManage()` kontroluje presenter i aplikační služba.
Cenové příplatky zůstávají mimo tuto kartu a patří do Pricing (F6-08).

Ověření mazání proti skutečným položkám košíku bude provedeno po
implementaci Cart (F7), protože košík zatím není dostupný.


## Závěrečný audit UI (F5-41)

Jazyk administračního rozhraní je uložený v session a je nezávislý na jazyku zákaznického Frontu, jazyku editovaného obsahu i obchodním výchozím locale. Dynamické jazykové záložky podle aktivních jazyků v databázi používají produktový editor, kategorie, atributy, enum hodnoty, zákaznické volby a hodnoty i ALT texty médií/produktových obrázků. Při validační chybě se aktivuje správný panel. U ALT textů zůstává kompatibilní fallback navázán na obchodní default locale, nikoliv na jazyk administračního UI.

Vytváření a editace produktu sdílejí prezentační partial a společný header. Akce správy variant je umístěna v hlavičce karty Varianty; duplicitní tlačítko v horní liště bylo odstraněno. Admin karty a DataGrid používají sjednocené styly. Front má vlastní layout a přístupné mobilní menu; jeho katalog, vyhledávání, účet, košík a checkout nejsou součástí hotového rozsahu.


## Dokončení hromadných akcí v knihovně Media (F12-21)

Knihovna médií má dostat hromadné označování položek a hromadné odstranění s potvrzením. Výběr „označit vše“ se vztahuje pouze na položky aktuálně zobrazené na stránce; výběr se nesmí nepozorovaně rozšířit na další stránky výsledků. Akce musí být autorizována na serveru a respektovat ochranu referencí Media. Pokud je médium stále použito produktem nebo jiným záznamem, hromadné mazání je nesmí obejít ani fyzicky odstranit. UI musí jasně odlišit odebrání produktové vazby od odstranění mediální položky.
