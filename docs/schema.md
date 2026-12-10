# ArgoMi-BestShop – diagram databázového schématu

**Revize:** 2.27 · 10. 12. 2026  


**Autoritativní zdroj:** aktuální dopředné SQL migrace v `migrations/structures/`  
**Databáze:** MySQL 8.x / InnoDB

Tento dokument vizualizuje skutečné tabulky a cizí klíče po aplikaci všech aktuálních strukturálních migrací. Není samostatným zdrojem pravdy: při rozporu mají přednost SQL migrace. Diagram je rozdělen do modulových skupin podle vlastnictví dat popsaného v [DATABASE.md](DATABASE.md).

## 1. Přehled tabulek podle vlastníka

Schéma obsahuje **81 aplikačních tabulek** a **131 cizích klíčů** po započtení všech 51 strukturálních migračních souborů v aktuálním repozitáři; interní tabulka Nextras `migrations` se do aplikačního inventáře nepočítá. Vlastnictví označuje odpovědnost za doménová data, nikoli oprávnění jiných modulů přistupovat přímo do cizí persistence.

| Modul | Tabulek | Oblast |
|---|---:|---|
| Market | 2 | Prodejní trhy a povolené měny. |
| Catalog | 26 | Produkty, kategorie, atributy, varianty, jejich historická veřejná dostupnost, volby, produktové vztahy, obrazové deriváty, produktové šablony a katalogové systémové texty. Vlastní také jednotky a jejich překlady. |
| Pricing | 7 | Měny, katalog ISO 4217, ceny variant a jejich historie, ceny zákaznických voleb a jejich append-only historie. |
| Tax | 16 | Daňové třídy, sazby, profily a jejich verzované konfigurace, chráněné registrace, append-only audity a typované katalogy jurisdikcí, režimů a verzovaných pravidel scénářů. |
| Inventory | 3 | Skladové položky, neměnné pohyby a rezervace. |
| Customer | 2 | Zákazníci a jejich adresy. |
| Shipping | 4 | Způsoby dopravy, překlady, aktuální ceny a jejich append-only historie. |
| Payments | 2 | Platební metody a překlady. |
| Cart | 4 | Košíky, položky košíku, zvolené možnosti a systémové texty košíku. |
| Orders | 6 | Objednávky, položky, snapshoty voleb, úpravy, historie stavů a daňové komponenty. |
| Checkout | 1 | Systémové texty průchodu objednávkou. |
| Translation | 1 | Společný jazykový katalog a překladová infrastruktura. |
| Identity | 3 | Administrátorské účty, role a jejich vazby. |
| Media | 2 | Mediální položky a jejich obrazové deriváty. |
| Admin | 1 | Systémové texty administrační domény. |
| Shared | 1 | Technická tabulka Transactional Outbox; nese volitelnou vazbu na objednávku pro ochranu demo dat. |

## 2. Význam tabulek a datové invarianty

Následující poznámky doplňují diagram o doménový význam tabulek. Neopisují všechny sloupce; jejich přesné typy, klíče a omezení jsou autoritativně definovány SQL migracemi.

| Tabulka | Význam a důležité pravidlo |
|---|---|
| `product` | Katalogový produkt; jeho identita je oddělena od konkrétních prodejných variant. Produkt se nemaže, ale archivuje změnou `status` na `archived`; databázový trigger odmítá přímé `DELETE` a při archivaci deaktivuje všechny aktivní varianty. |
| `attribute` / `attribute_value` | Definice vlastnosti a její číselník. Enum hodnota patří právě jednomu atributu; překlady jsou závislá lokalizovaná data. |
| `product_variant_axis` | Určuje, které atributy tvoří konfigurační osy variant konkrétního produktu. Dvojice produktu a atributu je unikátní. |
| `product_variant` | Konkrétní prodejná varianta produktu. Kombinaci atributů identifikuje stabilní SHA-256 hash kanonického zápisu. Varianta se nemaže, ale deaktivuje přes `is_active = 0`; databáze odmítá přímé `DELETE`, aktivní variantu archivovaného produktu i opětovnou aktivaci varianty archivovaného produktu. Výchozí varianta je označena `is_default`; generovaný `default_flag` a unikátní index `(product_id, default_flag)` dovolují nejvýše jednu výchozí variantu produktu. Přepnutí probíhá v jedné transakci: nejprve se dosavadní výchozí varianta uvolní a poté se nastaví nová. |
| `product_variant_attribute_value` | Přiřazuje variantě právě jednu hodnotu atributu. CHECK omezení vyžaduje právě jednu z enum, číselné nebo textové hodnoty; vazba na osu i použitou enum hodnotu je chráněna přes `ON DELETE RESTRICT`. |
| `product_attribute_value` | Hodnota atributu na úrovni produktu, nikoli konkrétní varianty. |
| `variant_price` / `variant_price_history` | Aktuální cena varianty a její historické body. Obě tabulky vyžadují `sales_market_id NOT NULL` a složený FK na povolenou kombinaci trhu a měny. Unikátní klíče rozlišují variantu × trh × měnu; historie navíc okamžik `effective_at`. Historie se nemaže spolu s variantou automaticky; auditní body jsou append-only a nesou volitelného autora. |
| `option_value_price` / `option_value_price_history` | Aktuální cenový rozdíl zákaznické volby a jeho auditní historie podle hodnoty volby × trh × měna × čas účinnosti. Historie uchovává zdroj změny, autora a poznámku; RESTRICT FK a databázové triggery chrání historii před změnou či smazáním. |
| `shipping_method_price` / `shipping_method_price_history` | Aktuální cena dopravy a append-only historie změn podle metody × trh × měna × času účinnosti. Historická změna vyžaduje administrátorského autora a nelze ji upravit ani odstranit. |
| `stock_item` / `stock_movement` / `stock_reservation` | Aktuální stav zásoby varianty, neměnný skladový deník a rezervace konkrétní varianty. Rezervace je svázána s položkou živé objednávky až při spotřebě; aktivní, uvolněná, expirovaná a spotřebovaná rezervace mají databázově kontrolovaný životní cyklus. Demo seed vytváří pro každou variantu s kladným počátečním stavem právě jeden příjem `demo_opening_balance`, jehož množství odpovídá `stock_item.quantity_on_hand`. Pohyby navázané přes `reference_type = 'shop_order'` jsou databázově zakázány pro demo objednávky. |
| `catalog_message_translation` / `cart_message_translation` / `checkout_message_translation` / `admin_message_translation` | Systémové texty vlastní příslušné domény. Každá tabulka uchovává stabilní `message_key` a jazykové znění; klíč je unikátní v rámci locale a tabulky. Společná tabulka `language` zůstává vlastnictvím infrastruktury Translation. |
| `cart` | Košík uchovává `sales_market_id`; složený FK kontroluje, že jeho měna je povolena na daném trhu. `sales_market_id` je povinný (`NOT NULL`); všechny existující košíky byly explicitně namapovány na CZ. |
| `cart_item` | Položka košíku odkazuje na variantu a ukládá identitu produktu pro kontrolu složené vazby. |
| `shop_order` | Objednávka vyžaduje `sales_market_id NOT NULL` a uchovává identitu trhu i účetní souhrny v minor units. `adjustments_net_minor` je čistý součet úprav; `grand_total_minor` musí odpovídat součtu mezisoučtu, čistých úprav a daně. `placed_at IS NOT NULL` uzavírá finanční snapshot. Daňová hlavička uchovává stav, verzi, JSON TaxContext/TaxResolution, SHA-256 hash a čas vytvoření; nové objednávky se bez COMPLETE snapshotu neuzavřou. Historické uzavřené objednávky jsou LEGACY_UNAVAILABLE bez domýšlení vstupů. `is_demo = 1` označuje demonstrační objednávku; její klasifikace je po založení neměnná a databáze nedovolí zařadit ji do provozního Outboxu. |
| `shop_order_item` / `shop_order_item_option` | Historický nákupní snapshot. Hrubá částka řádku musí být součtem čisté částky a daně; po uzavření objednávky jsou položky i jejich volby neměnné. Snapshot nesmí být závislý na aktuálním názvu, ceně ani konfiguraci katalogu. |
| `shop_order_adjustment` | Historická úprava objednávky (např. doprava nebo sleva); hrubá částka je součtem čisté částky a daně. Souhrn čistých úprav je uložen v `shop_order.adjustments_net_minor`. Po uzavření objednávky nelze úpravy měnit. |
| `tax_profile` / `tax_profile_version` | Daňový profil je jedinečný v rámci kombinace trh × scénář (`uq_tax_profile_market_scenario`). Verze jsou číslované v rámci profilu; koncepty lze upravovat, publikované verze jsou neměnné a jejich účinnost se odvozuje od následující publikované verze. Interní ID zůstávají uvnitř Tax. |
| `tax_registration` / `tax_profile_version_registration` / `tax_registration_verification_event` / `tax_profile_audit_event` / `tax_registration_identifier_access_event` / `tax_registration_blind_index_reindex_event` | Registrační identifikátory jsou uloženy pouze jako šifrovaný ciphertext s verzovaným nonce/key metadata a HMAC blind indexem. Vazby registrací jsou povoleny jen pro konceptové verze; publikované vazby jsou neměnné. Historie ověřování je append-only a technická nedostupnost ověřovací služby se nesmí převést na REJECTED. `tax_registration_identifier_access_event` eviduje pouze registraci, administrátora, pevně typovaný účel a čas úspěšného odhalení. `tax_registration_blind_index_reindex_event` eviduje registraci, předchozí/novou HMAC verzi a čas reindexu; žádná z auditních tabulek neukládá plaintext, ciphertext, nonce ani blind index. Obě jsou append-only a databázové triggery zakazují UPDATE/DELETE. Změna blind indexu je povolena pouze s odpovídající novou událostí. |
| `sales_market` / `sales_market_currency` | Prodejní trh a jeho povolené měny. Šest obchodních tabulek (`variant_price`, `variant_price_history`, `option_value_price`, `shipping_method_price`, `cart`, `shop_order`) vyžaduje `sales_market_id NOT NULL` a používá složený FK `(sales_market_id, currency)` na tuto vazební tabulku. Čtyři cenové tabulky mají unikátní klíče v rozsahu položka × trh × měna; historie navíc rozlišuje `effective_at`. `default_market_id` je STORED generated sloupec s UNIQUE indexem; vynucuje nejvýše jednu výchozí měnu na trh. Právě jednu výchozí měnu při aktivaci ověřuje transakční služba. DE je založen, ale neaktivní a bez `default_locale`, dokud není připravena německá lokalizace. |
| `currency` / `iso4217_currency` | Obchodní měna je navázána na verzovaný katalog ISO 4217; složený FK vynucuje současnou shodu kódu a počtu minor units. |
| `admin_user` / `admin_role` / `admin_user_role` | Základ administrátorské identity. `admin_user_role` váže účet na seedovanou roli; nejde o kompletní ACL/RBAC správu. |
| `media_asset` / `media_asset_derivative` | Mediální položka a její odvozené obrazové soubory. Originály zůstávají v úložišti mimo `www/`; veřejný endpoint poskytuje pouze deriváty explicitně publikovaných položek. |
| `product_image_alt_translation` | Lokalizovaný ALT text katalogové vazby obrázku; složený primární klíč `(product_image_id, locale)`, kaskáda při odstranění vazby obrázku a ochrana jazyka přes `language(code)`. |
| `product_variant_availability_history` | Append-only časová osa veřejné dostupnosti varianty. Baseline vzniká až při migraci; triggery zaznamenávají vytvoření varianty a změny stavu produktu/varianty bez zpětného domýšlení historie. |
| `product_template` | Označení konceptu produktu jako opakovaně použitelné šablony. `product_id` je unikátní FK na `product(id)`; šablona musí zůstat ve stavu `draft`. |
| `product_image_derivative` | Odvozená varianta původní katalogové vazby obrázku; historická migrace zachovává stávající obrazové vazby. |
| `outbox_message` | Technická integrační zpráva s vlastním životním cyklem. Volitelný `shop_order_id` odkazuje na objednávku; události `order.*` jej musí uvádět a JSON `payload.orderId` musí přesně odpovídat FK; databáze odmítá vazbu na demo objednávku. Stejná ochrana platí pro skladové pohyby s `reference_type = 'shop_order'`. Payload nesmí obsahovat tajné údaje. |

### Tržní identita obchodních záznamů (F6-30d-02)

Migrace `2026-12-02-090000-add-sales-market-to-commerce-data.sql` doplnila `sales_market_id` do čtyř cenových tabulek, košíků a objednávek. Každá z těchto šesti tabulek má složený FK `(sales_market_id, currency)` na `sales_market_currency(sales_market_id, currency_code)`; neplatná kombinace trhu a měny proto není povolena.

Dummy-data migrace `2026-12-02-090000-backfill-sales-market-commerce-data.sql` přiřadila existující ceny, historii, příplatky, dopravu a legacy košíky trhu CZ. Čtyři známé demo objednávky byly mapovány výhradně podle čísel objednávek a demo identity. Jakákoliv další nezmapovaná objednávka zastavila migraci. Historické částky, měny, ID, časy a objednávkové snapshoty se neměnily.

Migrace `2026-12-03-080000-enforce-sales-market-commerce-identity.sql` převedla `sales_market_id` ve všech šesti tabulkách na NOT NULL a nahradila čtyři cenové unikátní klíče kombinacemi položka × trh × měna (u historie také `effective_at`). Audit zápisů a testovacích fixture byl dokončen; nové aplikační zápisy musí používat explicitní Market context. DE zůstává bez cen.

## 3. Kanonizace kombinace varianty

Kombinace atributů varianty se před výpočtem hashe převádí na jediný deterministický UTF-8 řetězec. Pravidla jsou implementována v `App\Modules\Catalog\Domain\Variant\VariantCombinationHash` a jsou součástí kontraktu mezi aplikační a databázovou kontrolou:

1. Vstup musí obsahovat alespoň jeden atribut. Kód atributu odpovídá `^[a-z][a-z0-9_]*$`.
2. Atributy se seřadí podle kódu binárním pořadím (`strcmp`), nezávisle na locale a pořadí vstupního pole.
3. Každá položka má tvar `attribute_code=canonical_value`; položky se spojí znakem `;`.
4. Hodnota se kanonizuje podle typu:
   - `enum`: neprázdný platný UTF-8 kód enum hodnoty;
   - `text`: neprázdný platný UTF-8 text;
   - `number`: desetinný řetězec odpovídající `DECIMAL(20,6)`, bez float; odstraní se koncové nuly a případná tečka, záporná nula se sjednotí s nulou;
   - `bool`: `1` pro true a `0` pro false.
5. V hodnotě se escapují rezervované znaky v tomto pořadí mapování: `%` → `%25`, `;` → `%3B`, `=` → `%3D`.
6. Výsledný řetězec se zahashuje pomocí SHA-256. Ukládá se 64 znaků hexadecimálního zápisu; PHP používá `hash('sha256', $canonical)`.

Příklad strukturálního zápisu před hashováním: `color=blue;size=large`. Pořadí atributů ve vstupu výsledek nemění. Kanonizace nesmí používat PHP `float`, databázové locale ani implicitní formátování čísel. Jednotkový test pokrývá typy, řazení, normalizaci, UTF-8, escapování a neplatné vstupy; MySQL integrační test porovnává PHP SHA-256 s SQL `SHA2(..., 256)`.

## 4. Pravidla cizích klíčů a mazání

Cizí klíče chrání referenční integritu. Volba mazací akce vyjadřuje životní cyklus závislých dat; není pouze technickým nastavením:

| Akce | Použití |
|---|---|
| `ON DELETE CASCADE` | Pouze skutečně závislá podřízená data, jejichž samostatná existence po odstranění rodiče nedává smysl (např. překlady produktu nebo řádky vazební tabulky). |
| `ON DELETE RESTRICT` | Obchodní nebo historická data, která musí zabránit odstranění odkazovaného záznamu; také referenční hodnoty používané v konfiguraci variant, cenách, skladu a objednávkách. |
| `ON DELETE SET NULL` | Volitelná vazba, jejíž ztráta nemá odstranit vlastní záznam (např. odpojení zákazníka od košíku či objednávky). |

Závazné zvláštní případy:

- Všech 16 sloupců `locale` odkazuje na `language(code)`. Povinné locale v překladových tabulkách (`unit_translation`, `catalog_message_translation`, `cart_message_translation`, `checkout_message_translation`, `admin_message_translation`, `product_translation`, `category_translation`, `attribute_translation`, `attribute_value_translation`, `product_option_translation`, `product_option_value_translation`, `shipping_method_translation` a `payment_method_translation`) používá `ON DELETE RESTRICT`, takže jazyk nelze odstranit, dokud existují jeho překlady. `cart.locale` a `shop_order.locale` rovněž používají `RESTRICT`. Volitelné `customer.locale` používá `ON DELETE SET NULL`; odstranění jazyka tedy zákazníka zachová a pouze zruší jeho preferované locale.

- `product_variant_attribute_value` → `product_variant_axis`: `RESTRICT`. Osa se nesmí odstranit, dokud je použita variantou.
- `product_variant_attribute_value` → `attribute_value`: `RESTRICT`. Použitá enum hodnota se nesmí odstranit. Její překlady zůstávají závislými lokalizovanými daty a mohou být odstraněny kaskádou až po povoleném odstranění samotné hodnoty.
- `product_variant_attribute_value` → `product_variant`: `CASCADE` zůstává zachováno pro odstranění celé varianty; chráněna jsou její jednotlivá přiřazení před nepřímým smazáním osy nebo hodnoty.
- `product_variant` → `product`: FK používá `ON DELETE RESTRICT`; produkt ani jeho varianty se fyzicky nemažou. Produkt se archivuje přes `product.status = 'archived'`, což automaticky deaktivuje všechny jeho aktivní varianty (`is_active = 0`). Databázové triggery odmítají přímé mazání produktu i varianty, vložení aktivní varianty k archivovanému produktu a opětovnou aktivaci varianty archivovaného produktu. Historické vazby a záznamy tak zůstávají zachovány.
- `category.parent_id`: `RESTRICT`, aby odstranění rodičovské kategorie nezanechalo osiřelou hierarchii.
- Ceny a skladové záznamy používají `RESTRICT` vůči variantě; historické obchodní záznamy se nesmějí ztratit pouhou změnou katalogu.

Před změnou mazací akce se musí posoudit celý řetězec navazujících FK a obchodní význam dat. Kaskáda je vhodná pro čistě odvozená/dependentní data, nikoli pro hodnoty variant, cenovou historii, skladové pohyby nebo objednávkové snapshoty. Změny existujícího schématu se provádějí výhradně novou dopřednou migrací; historické migrace se nepřepisují.

## 5. Účetní invarianty objednávek

Finanční hodnoty objednávky se ukládají jako celočíselné částky v minor units. Databáze chrání lokální aritmetické vztahy pomocí `CHECK` a agregované vztahy i životní cyklus snapshotu pomocí triggerů.

### 5.1. Výpočet souhrnů

Pro každou položku objednávky platí:

\[
line\_gross\_minor = line\_net\_minor + line\_tax\_minor
\]

Pro objednávku platí:

\[
adjustments\_net\_minor = \sum shop\_order\_adjustment.amount\_net\_minor
\]

\[
grand\_total\_minor = subtotal\_net\_minor + adjustments\_net\_minor + tax\_total\_minor
\]

`tax_total_minor` zahrnuje daň z položek i daň z úprav. Hrubá částka každé úpravy je samostatně kontrolována jako součet její čisté částky a daně (`amount_gross_minor = amount_net_minor + amount_tax_minor`).

### 5.2. Kontrola při uzavření objednávky

Přechod `placed_at` z `NULL` na neprázdnou hodnotu představuje uzavření účetního snapshotu. Při tomto přechodu databázový trigger ověřuje agregované součty položek a úprav proti souhrnům objednávky. Nekonzistentní objednávku nelze uzavřít.

`CHECK` omezení souhrnu `grand_total_minor` platí i pro draft objednávky; nejde pouze o kontrolu při uzavření. `CHECK` omezení hrubé částky položky obdobně platí pro každý řádek bez ohledu na stav objednávky.

### 5.3. Neměnnost po uzavření

Po `placed_at IS NOT NULL` databáze odmítá:
- změnu finančních souhrnů, měny, režimu `prices_include_tax` a času uzavření;
- vložení, změnu nebo odstranění položek objednávky;
- vložení, změnu nebo odstranění úprav objednávky;
- vložení, změnu nebo odstranění snapshotů voleb položek;
- odstranění uzavřené objednávky.

Triggery na podřízených tabulkách zamykají nadřazenou objednávku pomocí `SELECT ... FOR UPDATE` před kontrolou jejího stavu. Tím serializují souběžné změny položek, úprav a voleb s uzavřením objednávky. Změny nefinančních údajů objednávky, například stavu nebo kontaktního e-mailu, zůstávají povolené, pokud nemění uzavřený účetní snapshot.

Agregace napříč tabulkami nelze v MySQL vyjádřit běžným `CHECK`; proto jsou ověřovány při uzavření triggerem. Lokální aritmetické invarianty zůstávají v `CHECK` omezeních, aby chránily i drafty.
## 6. Vztahy tabulek po modulech

Šipka vede od tabulky obsahující cizí klíč k odkazované tabulce. Popisek uvádí dvojici zdrojových a cílových sloupců ve stejném pořadí; u složených FK jsou uvedeny všechny sloupce. Vazby mezi různými subgrafy jsou záměrné a zobrazují skutečné databázové FK přes hranice vlastnických modulů.

```mermaid
flowchart LR
  subgraph Catalog["Catalog"]
    direction TB
    unit["unit"]
    unit_translation["unit_translation"]
    product["product"]
    product_template["product_template"]
    product_translation["product_translation"]
    category["category"]
    category_translation["category_translation"]
    product_category["product_category"]
    attribute["attribute"]
    attribute_translation["attribute_translation"]
    attribute_value["attribute_value"]
    attribute_value_translation["attribute_value_translation"]
    product_variant_axis["product_variant_axis"]
    product_variant["product_variant"]
    product_attribute_value["product_attribute_value"]
    product_variant_attribute_value["product_variant_attribute_value"]
    product_option["product_option"]
    product_option_translation["product_option_translation"]
    product_option_value["product_option_value"]
    product_option_value_translation["product_option_value_translation"]
    product_relation["product_relation"]
    product_image["product_image"]
    product_image_derivative["product_image_derivative"]
    product_image_alt_translation["product_image_alt_translation"]
    product_variant_availability_history["product_variant_availability_history"]
    catalog_message_translation["catalog_message_translation"]
  end
  subgraph Pricing["Pricing"]
    direction TB
    currency["currency"]
    variant_price["variant_price"]
    variant_price_history["variant_price_history"]
    option_value_price["option_value_price"]
    option_value_price_history["option_value_price_history"]
    iso4217_catalog_release["iso4217_catalog_release"]
    iso4217_currency["iso4217_currency"]
  end
  subgraph Market["Market"]
    direction TB
    sales_market["sales_market"]
    sales_market_currency["sales_market_currency"]
  end
  subgraph Tax["Tax"]
    direction TB
    tax_class["tax_class"]
    tax_rate["tax_rate"]
    tax_profile["tax_profile"]
    tax_profile_version["tax_profile_version"]
    tax_registration["tax_registration"]
    tax_profile_version_registration["tax_profile_version_registration"]
    tax_registration_verification_event["tax_registration_verification_event"]
    tax_profile_audit_event["tax_profile_audit_event"]
    tax_registration_identifier_access_event["tax_registration_identifier_access_event"]
    tax_registration_blind_index_reindex_event["tax_registration_blind_index_reindex_event"]
    tax_jurisdiction_catalog["tax_jurisdiction_catalog"]
    tax_regime_catalog["tax_regime_catalog"]
    tax_scenario_rule_set["tax_scenario_rule_set"]
    tax_scenario_rule_set_jurisdiction["tax_scenario_rule_set_jurisdiction"]
    tax_scenario_rule_set_regime["tax_scenario_rule_set_regime"]
    tax_scenario_rule_set_registration_requirement["tax_scenario_rule_set_registration_requirement"]
  end
  subgraph Inventory["Inventory"]
    direction TB
    stock_item["stock_item"]
    stock_movement["stock_movement"]
    stock_reservation["stock_reservation"]
  end
  subgraph Customer["Customer"]
    direction TB
    customer["customer"]
    customer_address["customer_address"]
  end
  subgraph Shipping["Shipping"]
    direction TB
    shipping_method["shipping_method"]
    shipping_method_translation["shipping_method_translation"]
    shipping_method_price["shipping_method_price"]
    shipping_method_price_history["shipping_method_price_history"]
  end
  subgraph Payments["Payments"]
    direction TB
    payment_method["payment_method"]
    payment_method_translation["payment_method_translation"]
  end
  subgraph Cart["Cart"]
    direction TB
    cart["cart"]
    cart_item["cart_item"]
    cart_item_option["cart_item_option"]
    cart_message_translation["cart_message_translation"]
  end
  subgraph Checkout["Checkout"]
    direction TB
    checkout_message_translation["checkout_message_translation"]
  end
  subgraph Orders["Orders"]
    direction TB
    shop_order["shop_order"]
    shop_order_item["shop_order_item"]
    shop_order_item_option["shop_order_item_option"]
    shop_order_adjustment["shop_order_adjustment"]
    shop_order_status_history["shop_order_status_history"]
    shop_order_tax_component["shop_order_tax_component"]
  end
  subgraph Identity["Identity"]
    direction TB
    admin_user["admin_user"]
    admin_role["admin_role"]
    admin_user_role["admin_user_role"]
  end
  subgraph Media["Media"]
    direction TB
    media_asset["media_asset"]
    media_asset_derivative["media_asset_derivative"]
  end
  subgraph Admin["Admin"]
    direction TB
    admin_message_translation["admin_message_translation"]
  end
  subgraph Translation["Translation"]
    direction TB
    language["language"]
  end
  subgraph Shared["Shared"]
    direction TB
    outbox_message["outbox_message"]
  end

  unit_translation -->|unit_id → id| unit
  unit_translation -->|locale → code| language
  catalog_message_translation -->|locale → code| language
  cart_message_translation -->|locale → code| language
  checkout_message_translation -->|locale → code| language
  admin_message_translation -->|locale → code| language
  product_translation -->|locale → code| language
  category_translation -->|locale → code| language
  attribute_translation -->|locale → code| language
  attribute_value_translation -->|locale → code| language
  product_option_translation -->|locale → code| language
  product_option_value_translation -->|locale → code| language
  shipping_method_translation -->|locale → code| language
  payment_method_translation -->|locale → code| language
  customer -->|locale → code| language
  sales_market -->|default_locale → code| language
  sales_market_currency -->|sales_market_id → id| sales_market
  sales_market_currency -->|currency_code → code| currency
  tax_rate -->|tax_class_id → id| tax_class
  product -->|tax_class_id → id| tax_class
  product_template -->|product_id → id| product
  product_translation -->|product_id → id| product
  category -->|parent_id → id| category
  category_translation -->|category_id → id| category
  product_category -->|product_id → id| product
  product_category -->|category_id → id| category
  attribute -->|unit_id → id| unit
  attribute_translation -->|attribute_id → id| attribute
  attribute_value -->|attribute_id → id| attribute
  attribute_value_translation -->|attribute_value_id → id| attribute_value
  product_variant_axis -->|product_id → id| product
  product_variant_axis -->|attribute_id → id| attribute
  product_variant -->|product_id → id| product
  product_attribute_value -->|product_id → id| product
  product_attribute_value -->|attribute_id → id| attribute
  product_attribute_value -->|attribute_value_id, attribute_id → id, attribute_id| attribute_value
  product_variant_attribute_value -->|product_variant_id, product_id → id, product_id| product_variant
  product_variant_attribute_value -->|product_id, attribute_id → product_id, attribute_id| product_variant_axis
  product_variant_attribute_value -->|attribute_id → id| attribute
  product_variant_attribute_value -->|attribute_value_id, attribute_id → id, attribute_id| attribute_value
  product_option -->|product_id → id| product
  product_option_translation -->|product_option_id → id| product_option
  product_option_value -->|product_option_id → id| product_option
  product_option_value_translation -->|product_option_value_id → id| product_option_value
  product_relation -->|product_id → id| product
  product_relation -->|related_product_id → id| product
  product_image -->|product_id → id| product
  product_image -->|media_asset_id → id| media_asset
  product_image_derivative -->|product_image_id → id| product_image
  product_image_derivative -->|media_asset_derivative_id → id| media_asset_derivative
  product_image_alt_translation -->|product_image_id → id| product_image
  product_image_alt_translation -->|locale → code| language
  product_variant_availability_history -->|product_variant_id → id| product_variant
  media_asset_derivative -->|media_asset_id → id| media_asset
  product_image -->|product_variant_id, product_id → id, product_id| product_variant
  variant_price -->|product_variant_id → id| product_variant
  variant_price -->|currency → code| currency
  variant_price -->|sales_market_id, currency → sales_market_id, currency_code| sales_market_currency
  variant_price_history -->|product_variant_id → id| product_variant
  variant_price_history -->|currency → code| currency
  variant_price_history -->|sales_market_id, currency → sales_market_id, currency_code| sales_market_currency
  variant_price_history -->|admin_user_id → id| admin_user
  option_value_price -->|product_option_value_id → id| product_option_value
  option_value_price -->|currency → code| currency
  option_value_price -->|sales_market_id, currency → sales_market_id, currency_code| sales_market_currency
  option_value_price_history -->|product_option_value_id → id| product_option_value
  option_value_price_history -->|sales_market_id → id| sales_market
  option_value_price_history -->|currency → code| currency
  option_value_price_history -->|admin_user_id → id| admin_user
  stock_item -->|product_variant_id → id| product_variant
  stock_movement -->|product_variant_id → id| product_variant
  stock_movement -->|admin_user_id → id| admin_user
  stock_reservation -->|product_variant_id → id| product_variant
  stock_reservation -->|shop_order_item_id → id| shop_order_item
  customer_address -->|customer_id → id| customer
  shipping_method -->|tax_class_id → id| tax_class
  shipping_method_translation -->|shipping_method_id → id| shipping_method
  shipping_method_price -->|shipping_method_id → id| shipping_method
  shipping_method_price -->|currency → code| currency
  shipping_method_price -->|sales_market_id, currency → sales_market_id, currency_code| sales_market_currency
  shipping_method_price_history -->|shipping_method_id → id| shipping_method
  shipping_method_price_history -->|sales_market_id, currency → sales_market_id, currency_code| sales_market_currency
  shipping_method_price_history -->|admin_user_id → id| admin_user
  payment_method_translation -->|payment_method_id → id| payment_method
  cart -->|customer_id → id| customer
  cart -->|currency → code| currency
  cart -->|sales_market_id, currency → sales_market_id, currency_code| sales_market_currency
  cart -->|locale → code| language
  cart_item -->|cart_id → id| cart
  cart_item -->|product_variant_id, product_id → id, product_id| product_variant
  cart_item_option -->|cart_item_id, product_id → id, product_id| cart_item
  cart_item_option -->|product_option_id, product_id → id, product_id| product_option
  cart_item_option -->|product_option_value_id, product_option_id → id, product_option_id| product_option_value
  shop_order -->|customer_id → id| customer
  shop_order -->|currency → code| currency
  shop_order -->|sales_market_id, currency → sales_market_id, currency_code| sales_market_currency
  shop_order -->|locale → code| language
  shop_order_item -->|shop_order_id → id| shop_order
  shop_order_item_option -->|shop_order_item_id → id| shop_order_item
  shop_order_adjustment -->|shop_order_id → id| shop_order
  shop_order_status_history -->|shop_order_id → id| shop_order
  shop_order_tax_component -->|shop_order_item_id, shop_order_id → id, shop_order_id| shop_order_item
  shop_order_tax_component -->|shop_order_adjustment_id, shop_order_id → id, shop_order_id| shop_order_adjustment
  iso4217_currency -->|iso4217_catalog_release_id → id| iso4217_catalog_release
  currency -->|code, minor_units → code, minor_units| iso4217_currency
  outbox_message -->|shop_order_id → id| shop_order
  admin_user_role -->|admin_user_id → id| admin_user
  admin_user_role -->|admin_role_id → id| admin_role
  tax_scenario_rule_set_jurisdiction -->|tax_scenario_rule_set_id → id| tax_scenario_rule_set
  tax_scenario_rule_set_jurisdiction -->|tax_jurisdiction_catalog_id → id| tax_jurisdiction_catalog
  tax_scenario_rule_set_regime -->|tax_scenario_rule_set_id → id| tax_scenario_rule_set
  tax_scenario_rule_set_regime -->|tax_regime_catalog_id → id| tax_regime_catalog
  tax_scenario_rule_set_registration_requirement -->|tax_scenario_rule_set_id → id| tax_scenario_rule_set
  tax_profile_version -->|tax_scenario_rule_set_id → id| tax_scenario_rule_set
  tax_profile -->|sales_market_id → id| sales_market
  tax_profile_version -->|tax_profile_id → id| tax_profile
  tax_profile_version -->|admin_user_id → id| admin_user
  tax_registration -->|supersedes_registration_id → id| tax_registration
  tax_profile_version_registration -->|tax_profile_version_id → id| tax_profile_version
  tax_profile_version_registration -->|tax_registration_id → id| tax_registration
  tax_registration_verification_event -->|tax_registration_id → id| tax_registration
  tax_registration_verification_event -->|admin_user_id → id| admin_user
  tax_registration_verification_event -->|correction_of_event_id, tax_registration_id → id, tax_registration_id| tax_registration_verification_event
  tax_profile_audit_event -->|tax_profile_id → id| tax_profile
  tax_profile_audit_event -->|tax_profile_version_id → id| tax_profile_version
  tax_profile_audit_event -->|tax_registration_id → id| tax_registration
  tax_profile_audit_event -->|admin_user_id → id| admin_user
  tax_registration_identifier_access_event -->|tax_registration_id → id| tax_registration
  tax_registration_identifier_access_event -->|admin_user_id → id| admin_user
  tax_registration_blind_index_reindex_event -->|tax_registration_id → id| tax_registration
  tax_registration -->|tax_registration_blind_index_reindex_event_id, id → id, tax_registration_id| tax_registration_blind_index_reindex_event
```

## 7. Poznámky k interpretaci

- Diagram zahrnuje také složené cizí klíče, samovazbu `category.parent_id`, obě vazby `product_relation` na `product` a vazby měny/jazyka přes přirozené kódy.
- Tabulka `currency` má složený FK `(code, minor_units)` do `iso4217_currency(code, minor_units)`; tím databáze vynucuje shodu kódu a přesnosti měny.
- `iso4217_currency.iso4217_catalog_release_id` odkazuje na verzované vydání katalogu ISO 4217.
- `outbox_message.shop_order_id` je volitelný FK na `shop_order`. Každá událost s prefixem `order.` musí uvést ID objednávky; databázové triggery odmítnou demo objednávku. Ostatní typy Outbox zpráv mohou zůstat bez objednávkové vazby.
- Diagram zobrazuje fyzické databázové cizí klíče; další logické vazby mohou být vyjádřeny pouze aplikačně.

## 8. Zdrojové migrace

- `migrations/structures/2026-11-04-200000-init.sql` – počáteční schéma.
- `migrations/structures/2026-11-15-120000-transactional-outbox.sql` – `outbox_message`.
- `migrations/structures/2026-11-15-130000-iso4217-currency-catalog.sql` – katalog ISO 4217 a složený FK měny.
- `migrations/structures/2026-11-15-140000-normalize-iso4217-release-fk.sql` – přejmenování FK sloupce na `iso4217_catalog_release_id`.
- `migrations/structures/2026-11-15-150000-protect-variant-attribute-values.sql` – ochrana hodnot variant před nepřímým smazáním osy nebo enum hodnoty pomocí `ON DELETE RESTRICT`.
- `migrations/structures/2026-11-15-160000-add-language-foreign-keys-to-locales.sql` – doplnění 11 chybějících FK `locale` → `language(code)`; povinné překlady používají `RESTRICT`, volitelné locale zákazníka `SET NULL`.
- `migrations/structures/2026-11-15-170000-order-accounting-invariants.sql` – účetní invarianty objednávek: souhrnná čistá hodnota úprav, kontroly hrubých částek, agregované ověření při uzavření a neměnnost uzavřeného snapshotu.
- `migrations/structures/2026-11-15-180000-archive-products-and-variants.sql` – archivace produktů a deaktivace variant, FK `ON DELETE RESTRICT` a databázové triggery zakazující fyzické mazání a neplatnou aktivaci variant.
- `migrations/structures/2026-11-15-210000-split-system-message-translations.sql` – rozdělení systémových textů do vlastnických tabulek Catalog, Cart a Checkout; převod zachovává ID i všechna data a starou tabulku odstraní až po úplné kontrole shody.
- `migrations/structures/2026-11-15-220000-protect-demo-orders.sql` – klasifikace demo objednávek, neměnnost příznaku, FK Outboxu a databázové triggery blokující provozní Outbox události i skladové pohyby demo objednávek.
- `migrations/structures/2026-11-17-150000-admin-message-translation.sql` – systémové texty administrační domény.
- `migrations/structures/2026-11-18-150500-catalog-image-derivatives.sql` – deriváty katalogových obrázků.
- `migrations/structures/2026-11-20-220000-product-image-original-metadata.sql` – metadata původního obrázku.
- `migrations/structures/2026-11-22-060000-protect-category-deletion.sql` – ochrana hierarchie kategorií.
- `migrations/structures/2026-11-22-080000-add-product-type.sql` – typ produktu.
- `migrations/structures/2026-11-22-110000-admin-identity-foundation.sql` – tabulky administrátorských účtů a rolí.
- `migrations/structures/2026-11-24-080000-product-variant-ean.sql` – volitelný unikátní EAN varianty.
- `migrations/structures/2026-11-25-090000-media-library.sql` – knihovna Media, deriváty a migrace existujících obrázků bez změny jejich ID.
- `migrations/structures/2026-11-25-110000-product-image-management.sql` – hlavní obrázek a unikátní slot produktové/variantní skupiny.
- `migrations/structures/2026-11-25-160000-media-publication.sql` – explicitní publikování; existující média zůstávají neveřejná.

- `migrations/structures/2026-11-29-150000-product-templates.sql` – tabulka `product_template` pro samostatné označení konceptu produktu jako šablony.
- `migrations/structures/2026-12-04-210000-tax-scenario-rule-catalog.sql` – šest tabulek typovaného katalogu jurisdikcí, režimů a verzovaných pravidel scénářů; publikovaná verze daňového profilu připíná konkrétní sadu pravidel.
- `migrations/structures/2026-12-05-090000-customer-option-tax-supply-role.sql` – typovaná klasifikace vztahu hodnoty zákaznické volby k hlavnímu plnění.

## 9. Demo data

Demo seed rozšiřuje základní katalog a obchodní příklady; samostatná seed migrace označuje všechny čtyři ukázkové objednávky:

- `migrations/dummy-data/2026-11-15-190000-complete-demo-data.sql` doplňuje české a anglické krátké i dlouhé popisy a SEO metadata tří demo produktů; vytváří úplné adresní a položkové snapshoty dvou dalších uzavřených objednávek; doplňuje snapshot zvolené produktové možnosti, dopravy a historie stavů; zakládá počáteční skladové příjmy a systémové texty pro katalog, košík a checkout.
- `migrations/dummy-data/2026-11-15-200000-complete-demo-short-descriptions.sql` zpřesňuje dva krátké popisy tak, aby byly samostatně srozumitelné a splňovaly minimální délku ověřovanou testem.
- `migrations/dummy-data/2026-11-15-230000-classify-demo-orders.sql` označuje objednávky `2026-000001` až `2026-000004` jako demo a ověřuje jejich úplnost.
- `DemoDataIntegrity.phpt` ověřuje úplnost lokalizací, účetní a adresní snapshoty objednávek, označení demo objednávek, skladové počáteční pohyby i systémové texty.
- `DemoOrderIsolationIntegration.phpt` ověřuje zákaz provozních Outbox událostí a skladových pohybů pro demo objednávky, neměnnost klasifikace a zachování běžného objednávkového provozu. `DatabaseProductRepositoryIntegration.phpt` ověřuje, že katalogový repozitář vrací aktuální demo texty.

Při změně schématu se diagram aktualizuje ve stejném kroku jako příslušná migrace. Nikdy neupravuj historické migrace jen kvůli změně diagramu.



## Plánovaná změna mimo aktuální diagram

Aktuální diagram zobrazuje skutečný stav po 41 strukturálních migracích: 77 aplikačních tabulek a 119 fyzických FK (bez interní tabulky Nextras `migrations`). F3-35 plánuje doplnit čtyři vazby z `updated_by` v systémových překladových tabulkách na `admin_user(id)` s `ON DELETE SET NULL`. Tyto vazby zatím nejsou v diagramu zakresleny, protože dosud nebyly migrovány. Po jejich implementaci se inventář zvýší na 123 fyzických FK; počet tabulek zůstane 77.


## 5. Prodejní trhy a daně (F6-30)

Základní tržní tabulky `sales_market` a `sales_market_currency` i jejich vazby na šest obchodních tabulek patří do aktuálního diagramu. Daňové profily, jejich verze, registrace a historie ověření jsou fyzicky implementovány migrací F6-30e-04; objednávkový daňový snapshot a jeho komponentní rozpad migrací F6-30f-02; append-only audit profilu migrací F6-30h-06 a audit odhalení identifikátoru migrací F6-30e-03e. Aktuální inventář činí 77 aplikačních tabulek a 119 fyzických FK po 41 strukturálních migracích.

Návrh musí oddělit:
- prodejní trh a jeho zemi,
- povolené měny (vazba více-na-mnoho),
- daňový profil trhu,
- daňový kontext konkrétní transakce a jeho neměnný snapshot v objednávce.

Příklad: český trh může povolit CZK i EUR; použití EUR nemění trh ani jeho výchozí daňový profil. Přeshraniční transakce se však musí vyhodnotit podle skutečného místa plnění a dalších právně relevantních okolností, nikoliv pouze podle země trhu.

Konkrétní tabulky, klíče, FK a objednávkové snapshoty jsou zakresleny v aktuálním fyzickém diagramu. Relační katalog jurisdikcí, režimů a verzovaných pravidel scénářů je implementován; konkrétní právní konfigurace se zatím neseedují bez ověření. Aplikační workflow Tax se dále rozvíjí. Historické SQL migrace se neupravují.


## 6. Dopad schváleného modelu trh × měna na ceny (F6-30)

Aktuální tabulka `variant_price` má unikátní klíč `(product_variant_id, currency)`. Tento klíč je pro více trhů nedostatečný: stejná varianta a měna nemohou mít rozdílnou cenu na českém a německém trhu. Cílový klíč musí zahrnout identifikátor prodejního trhu, tedy logicky `(sales_market_id, product_variant_id, currency)` (konkrétní fyzický návrh může použít normalizovanou vazbu trhu a měny).

Globální `currency.is_default` nadále určuje výchozí měnu instalace, zatímco `sales_market_currency` již určuje výchozí měnu každého trhu samostatně. Tržní sloupec je doplněn a legacy data jsou přiřazena CZ; starý unikátní klíč zatím zůstává kvůli kompatibilitě zápisů. Následující aplikační krok zavede Market context a poté nahradí unikátní klíče kombinacemi trhu a měny. Historické částky se nepřepočítávají.


## 7. Zbývající entity F6-30 – částečně implementováno

Fyzicky existují `sales_market` a `sales_market_currency`. Tržní identita je doplněna do cen variant, historie cen, příplatků voleb, cen dopravy, košíků a objednávek; složené FK kontrolují povolenou kombinaci trhu a měny. Daňové profily, jejich verze, registrace, neměnný TaxContext a objednávkový daňový snapshot zatím fyzicky vytvořeny nejsou. Jejich přesné sloupce, FK a indexy se uzavřou v F6-30e/f.


## 8. Relační model F6-30b (Market implementován, Tax návrhový)

- `sales_market` 1:N `sales_market_currency`; vazba na existující globální `currency`.
- `sales_market` 1:N `tax_profile`; `tax_profile` 1:N `tax_profile_version`; verze N:M `tax_registration` přes `tax_profile_version_registration`.
- Cenové entity variant a zákaznických voleb jsou identifikovány trhem i měnou.
- `cart` a `shop_order` odkazují na trh; objednávka uchovává neměnnou verzi profilu a daňový kontext.

Vazby `sales_market` a `sales_market_currency` jsou fyzicky implementované. Tax entity zůstávají pracovním konceptuálním modelem; jejich přesné sloupce, FK, indexy, unikátní a CHECK constraints se doplní až ve F6-30e a otestují v MySQL 8.4.


## 9. F6-30b – rozšířený návrhový ERD a audit cen

První verze používá pravidlo **jeden prodejní trh = jedna země**. `sales_market.country_code` je povinné bez globálního UNIQUE omezení. Trh může povolit více měn přes `sales_market_currency`; právě jedna z nich může být výchozí. Stejná měna může být povolena na více trzích.

```mermaid
erDiagram
    SALES_MARKET ||--o{ SALES_MARKET_CURRENCY : allows
    CURRENCY ||--o{ SALES_MARKET_CURRENCY : available_on
    SALES_MARKET ||--o{ TAX_PROFILE : configures
    TAX_PROFILE ||--o{ TAX_PROFILE_VERSION : versions
    TAX_PROFILE_VERSION ||--o{ TAX_PROFILE_VERSION_REGISTRATION : uses
    TAX_REGISTRATION ||--o{ TAX_PROFILE_VERSION_REGISTRATION : assigned
    TAX_PROFILE ||--o{ TAX_PROFILE_AUDIT_EVENT : audited
    TAX_PROFILE_VERSION ||--o{ TAX_PROFILE_AUDIT_EVENT : audit_version
    TAX_REGISTRATION ||--o{ TAX_PROFILE_AUDIT_EVENT : audit_registration
    TAX_REGISTRATION ||--o{ TAX_REGISTRATION_IDENTIFIER_ACCESS_EVENT : reveal_audit
    ADMIN_USER ||--o{ TAX_REGISTRATION_IDENTIFIER_ACCESS_EVENT : accessed_by
```

Cenový audit potvrdil čtyři tabulky: `variant_price`, `variant_price_history`, `option_value_price` (Pricing) a `shipping_method_price` (Shipping). Všechny vyžadují `sales_market_id NOT NULL` a složený FK na povolenou měnu trhu. Jejich unikátní klíče rozlišují položku × trh × měnu, takže jsou možné odlišné ceny na dvou trzích se stejnou měnou.

`cart` a `shop_order` rovněž vyžadují tržní identitu `NOT NULL` a používají stejný složený FK. tax_rate a jeho vazba na verzi profilu zůstávají předmětem F6-30e; objednávkový rozpad daně F6-30f. Daňové entity v tomto oddílu jsou návrhové; základní tržní entity jsou již součástí fyzického schématu.


## 10. F6-30b – verzování daňových profilů a registrace (návrh)

```mermaid
erDiagram
    SALES_MARKET ||--o{ TAX_PROFILE : configures
    TAX_PROFILE ||--o{ TAX_PROFILE_VERSION : versions
    TAX_PROFILE_VERSION ||--o{ TAX_PROFILE_VERSION_REGISTRATION : references
    TAX_REGISTRATION ||--o{ TAX_PROFILE_VERSION_REGISTRATION : assigned
    TAX_PROFILE ||--o{ TAX_PROFILE_AUDIT_EVENT : audited
    TAX_PROFILE_VERSION ||--o{ TAX_PROFILE_AUDIT_EVENT : audit_version
    TAX_REGISTRATION ||--o{ TAX_PROFILE_AUDIT_EVENT : audit_registration
```

- `tax_profile`: logický profil trhu, unikát `(sales_market_id, code)`.
- `tax_profile_version`: append-only verze profilu, unikát `(tax_profile_id, version_no)`; publikovaná verze vyžaduje `effective_from` a nese `is_enabled`; vypnutí se provede novou publikovanou verzí s `is_enabled = 0`. Účinnost končí dnem předcházejícím následující publikované verzi stejného profilu; `effective_to` se záměrně neukládá.
- `tax_registration`: schéma registrace, země vydání, normalizované registrační číslo, vlastní interval platnosti a ověřovací stav. Země vydání může být jiná než země trhu.
- `tax_profile_version_registration`: vazba N:M s `usage_code`; výběr konkrétní registrace provádí TaxContext, nikoliv měna nebo náhodné pořadí.

Více profilů jednoho trhu může být účinných současně pro různé scénáře. TaxContext proto musí profil vybírat explicitně. Draft verze se nesmí použít pro výpočet; publikované verze se neupravují. Registrace se nesmí mazat, pokud je použita v historickém snapshotu.

Stávající `tax_rate` zůstává bez změny; jeho napojení na profil/verzi a režim je navazující aplikační práce F6-30e. Tabulky `tax_profile`, `tax_profile_version`, `tax_registration`, `tax_profile_version_registration` a `tax_registration_verification_event` jsou fyzicky vytvořeny migrací F6-30e-04; `tax_profile_audit_event` přidává migrace F6-30h-06 a `tax_registration_identifier_access_event` migrace F6-30e-03e. Autor publikace používá standardní FK sloupec `tax_profile_version.admin_user_id`. Samoodkazující FK pro nástupnickou registraci záměrně používá `supersedes_registration_id`, protože vyjadřuje konkrétní doménovou roli; tato přesná výjimka je kontrolována allowlistem konvencí.
## 11. F6-30b – historie a integritní pravidla (cílový návrh)

Kardinality: sales_market 1:N sales_market_currency; sales_market 1:N tax_profile; tax_profile 1:N tax_profile_version; tax_profile_version N:M tax_registration přes tax_profile_version_registration; tax_registration 1:N tax_registration_verification_event a tax_registration_blind_index_reindex_event; tax_profile/version/registration mají navíc vazby na append-only tax_profile_audit_event; registrace a administrátor mají vazby na append-only tax_registration_identifier_access_event.

- sales_market_currency má složený klíč (sales_market_id, currency_code); generated UNIQUE klíč vynutí nejvýše jednu výchozí měnu na trh, transakční služba zajistí právě jednu při aktivaci.
- tax_profile má unikát (sales_market_id, code); tax_profile_version má unikát (tax_profile_id, version_no) a (tax_profile_id, effective_from).
- Publikované verze a jejich registrační vazby jsou append-only. Konec účinnosti verze se odvodí od začátku další publikované verze stejného profilu.
- `tax_registration_verification_event` uchovává historii všech ověřovacích událostí; stav registrace se nepřepisuje tak, aby zanikl dřívější stav.
- Historické vazby používají ON DELETE RESTRICT; žádná daňová historie se nemaže kaskádou.
- Objednávkový snapshot uchovává profilovou verzi, TaxContext, použité registrační a ověřovací údaje, sazby a rozpad základu/DPH/brutto.

Jde o návrh daňových tabulek; dvě základní tržní tabulky a šest složených FK na povolené měny již existují. Podrobnosti FK a unikátních klíčů jsou v ADR-0002. tax_rate se rozhodne ve F6-30e.


## 12. F6-30b – přesné cílové vazby (návrh, nikoli fyzické schéma)

- `sales_market` 1:N `sales_market_currency`; `currency` 1:N `sales_market_currency`. Vazební tabulka má složený PK `(sales_market_id, currency_code)`; generated STORED sloupec s UNIQUE indexem vynutí nejvýše jednu výchozí měnu na trh.
- `sales_market` 1:N `tax_profile` s UNIQUE `(sales_market_id, code)`; `tax_profile` 1:N `tax_profile_version` s UNIQUE `(tax_profile_id, version_no)` a `(tax_profile_id, effective_from)`.
- `tax_profile_version` N:M `tax_registration` přes `tax_profile_version_registration`; unikátní kombinace je `(tax_profile_version_id, tax_registration_id, usage_code)`.
- `tax_registration` 1:N `tax_registration_verification_event`; ověřovací události jsou append-only a rozlišují čas požadavku `requested_at`, odpovědi `responded_at` a záznamu `recorded_at`. Korekční událost používá složenou self-reference `(correction_of_event_id, tax_registration_id) → (id, tax_registration_id)`, takže nemůže odkazovat na událost jiné registrace; název `correction_of_event_id` je záměrná doménová výjimka z konvence názvů FK.
- `tax_registration` 1:N `tax_registration_blind_index_reindex_event`; audit reindexu uchovává pouze přechod HMAC verzí a čas. Volitelný FK `tax_registration.tax_registration_blind_index_reindex_event_id` spolu s `id` odkazuje na `(id, tax_registration_id)` události, takže poslední reindex událost musí patřit stejné registraci.
- Publikované verze a jejich podřízené vazby se nesmějí měnit; historické FK používají RESTRICT. Objednávkový snapshot ve F6-30f uchová i kopie rozhodných vstupů a výsledku.
- Ceny, košík a objednávka vyžadují `sales_market_id NOT NULL` a odkazují složeným FK na povolenou kombinaci trhu a měny; všech šest tabulek má odpovídající indexový prefix. Čtyři cenové tabulky mají tržně/měnově specifické unikátní klíče.

Daňové tabulky jsou fyzicky implementovány migrací F6-30e-04 a navazujícími migracemi: `tax_profile`, `tax_profile_version`, `tax_registration`, `tax_profile_version_registration`, `tax_registration_verification_event`, `tax_profile_audit_event`, `tax_registration_identifier_access_event` a `tax_registration_blind_index_reindex_event`. Aktuální fyzické aplikační schéma obsahuje **77 tabulek / 119 FK** po 41 strukturálních migracích. Typované tabulky katalogu jurisdikcí, režimů a pravidel scénářů jsou implementovány; konkrétní právní pravidla se do nich vloží až po ověření. Napojení klasifikace zákaznických voleb na TaxContext navazuje ve F6-08f/g. Autor publikace verze profilu je uložen ve sloupci `tax_profile_version.admin_user_id`, který používá standardní pojmenování FK na `admin_user(id)`; dopředná migrace `2026-12-04-090000-normalize-tax-profile-publisher-fk.sql` zachovává dosavadní hodnoty.


## F6-12 – auditní historie cen

Pricing nyní vlastní také tabulku `option_value_price_history` (sedmá tabulka v doménové skupině Pricing). Každý historický bod zákaznického cenového rozdílu obsahuje identitu hodnoty volby, trh, měnu, částku, `tax_included`, čas účinnosti, zdroj změny, volitelnou poznámku a volitelného administrátorského autora. Čtyři FK používají strategii RESTRICT. Historie variantních cen navíc získala volitelný FK autora na `admin_user`; starší historické řádky zůstávají s autorem NULL. Triggery zakazují UPDATE/DELETE obou historických tabulek. Tím strukturální migrace F6-12 přidala jednu tabulku a pět fyzických FK.

## 13. F6-30c – cenové klíče podle trhu a měny (implementováno)

Cenové tabulky variant, historie cen, příplatků zákaznických voleb a dopravy nesou tržní identitu. Unikátní klíče jsou vynuceny pro kombinaci položky × trh × měna (u historie také `effective_at`):

- `variant_price`: `(product_variant_id, sales_market_id, currency)`.
- `variant_price_history`: `(product_variant_id, sales_market_id, currency, effective_at)`.
- `option_value_price`: `(product_option_value_id, sales_market_id, currency)`.
- `shipping_method_price`: `(shipping_method_id, sales_market_id, currency)`.

Čtyři aktuální ceníkové tabulky mají složený FK `(sales_market_id, currency)` na `sales_market_currency(sales_market_id, currency_code)` a vlastní index začínající dvojicí FK sloupců. `option_value_price_history` je samostatná append-only auditní tabulka s oddělenými RESTRICT FK na trh a měnu a s časovou unikátností pro hodnotu volby. `cart` a `shop_order` mají stejnou tržní/měnovou vazbu. Existující částky, ID a historické časové body zůstaly zachovány; přiřazení trhu provedl F6-30d-02b.

Tržní sloupce, indexy a složené FK jsou implementovány F6-30d-02. Tržní unikátní klíče a NOT NULL jsou implementovány migrací F6-30d-04 po auditu aplikačních zápisů.


## 14. F6-30d – legacy mapování a bezpečnostní pravidla

Demo objednávky mají adresy v ČR, včetně EUR objednávky. Měna se nepoužívá k odhadu trhu. V F6-30d-02b byly všechny dosavadní ceny, cenová historie, příplatky, ceny dopravy a legacy košíky přiřazeny k CZ. Čtyři známé demo objednávky byly mapovány výhradně podle čísel `2026-000001` až `2026-000004` a `is_demo = 1`. Jakákoliv další nezmapovaná objednávka migraci zastaví. Historické částky a časové body zůstávají beze změny.


## 15. F6-30d – schválený backfill trhů

Počáteční vazby: CZ = CZK (default) + EUR; DE = EUR (default). ISO katalog již obsahuje CZK/EUR. Migrace F6-30d-02a přidala tržní identitu do šesti obchodních tabulek a složené FK. Migrace F6-30d-02b provedla backfill legacy cen, historie, příplatků, dopravy a košíků na CZ a explicitně zmapovala čtyři známé demo objednávky. Kontrolní procedura odmítne neznámou objednávku bez explicitního trhu a ověřuje, že do DE nebyly zkopírovány žádné ceny. Migrace F6-30d-04 po zavedení Market contextu a auditu zápisů vynutila NOT NULL a tržní unikátní klíče. Německý trh zůstává neaktivní a bez cen.

### Daňové profily a ověřovací historie (F6-30e)

Tabulky `tax_profile`, `tax_profile_version`, `tax_registration`, `tax_profile_version_registration` a `tax_registration_verification_event` tvoří základ daňových profilů a evidence registrací. Publikované verze profilu a ověřovací události jsou neměnné; identifikátory registrací se ukládají šifrovaně a pro vyhledání duplicity se používá oddělený HMAC blind index. Technická nedostupnost VIES se eviduje jako `UNAVAILABLE`, nikoli jako zamítnutí registrace.

Administrátorská vazba v `tax_profile_version.admin_user_id` i volitelná vazba aktéra v `tax_registration_verification_event.admin_user_id` dodržují konvenci `admin_user_id`. Druhá vazba byla sjednocena dopřednou migrací `2026-12-04-100000-normalize-tax-verification-admin-fk.sql`; historická migrační definice zůstává beze změny. Doménová self-reference `tax_registration.supersedes_registration_id` a korekční vazba `tax_registration_verification_event.correction_of_event_id` jsou výslovně vedené jako pojmenovací výjimky.
