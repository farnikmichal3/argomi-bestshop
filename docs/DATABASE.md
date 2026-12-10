# ArgoMi-BestShop – databáze

**Revize:** 2.50 · 10. 12. 2026  
**Stav:** dokumentace aktuálního schématu a dopředných migrací  
  
**Databáze:** MySQL 8.x / InnoDB / utf8mb4

Tento dokument popisuje SQL migrace, které jsou skutečně v repozitáři. Nepředstírá, že budoucí moduly nebo plánované funkce už mají hotové tabulky.

## 1. Autoritativní migrační soubory

V aktuálním repozitáři je **117 SQL migračních souborů**:

| Skupina | Počet | Význam |
|---|---:|---|
| `structures` | 51 | Počáteční schéma a všechny dopředné strukturální změny |
| `basic-data` | 7 | Základní číselníky a referenční data |
| `dummy-data` | 59 | Demo obsah a verzované systémové překlady pro UI |

### Structures (51)

```text
migrations/structures/
2026-11-04-200000-init.sql
2026-11-15-120000-transactional-outbox.sql
2026-11-15-130000-iso4217-currency-catalog.sql
2026-11-15-140000-normalize-iso4217-release-fk.sql
2026-11-15-150000-protect-variant-attribute-values.sql
2026-11-15-160000-add-language-foreign-keys-to-locales.sql
2026-11-15-170000-order-accounting-invariants.sql
2026-11-15-180000-archive-products-and-variants.sql
2026-11-15-210000-split-system-message-translations.sql
2026-11-15-220000-protect-demo-orders.sql
2026-11-17-150000-admin-message-translation.sql
2026-11-18-150500-catalog-image-derivatives.sql
2026-11-20-220000-product-image-original-metadata.sql
2026-11-22-060000-protect-category-deletion.sql
2026-11-22-080000-add-product-type.sql
2026-11-22-110000-admin-identity-foundation.sql
2026-11-24-080000-product-variant-ean.sql
2026-11-25-090000-media-library.sql
2026-11-25-110000-product-image-management.sql
2026-11-25-160000-media-publication.sql
2026-11-27-100000-product-archive-terminal.sql
2026-11-27-102000-product-image-derivative-reuse.sql
2026-11-29-090000-product-image-alt-translations.sql
2026-11-29-091000-preserve-empty-product-image-alt.sql
2026-11-29-150000-product-templates.sql
2026-12-01-110000-customer-option-tax-and-price-inclusion.sql
2026-12-01-120000-require-explicit-customer-option-tax-class.sql
2026-12-02-080000-sales-market-foundation.sql
2026-12-02-090000-add-sales-market-to-commerce-data.sql
2026-12-03-080000-enforce-sales-market-commerce-identity.sql
2026-12-03-100000-order-tax-snapshot.sql
2026-12-04-080000-tax-profile-registration-foundation.sql
2026-12-04-090000-normalize-tax-profile-publisher-fk.sql
2026-12-04-100000-normalize-tax-verification-admin-fk.sql
2026-12-04-110000-unique-tax-profile-market-scenario.sql
2026-12-04-130000-tax-profile-audit-trail.sql
2026-12-04-180000-tax-registration-identifier-access-audit.sql
2026-12-04-190000-tax-registration-blind-index-reindex.sql
2026-12-04-200000-tax-registration-reindex-fk-naming.sql
2026-12-04-210000-tax-scenario-rule-catalog.sql
2026-12-05-090000-customer-option-tax-supply-role.sql
2026-12-05-110000-pricing-write-audit.sql
2026-12-06-140000-shipping-price-write-audit.sql
2026-12-07-060000-stock-reservations.sql
2026-12-07-070000-stock-order-consumption.sql
2026-12-07-080000-stock-movement-append-only.sql
2026-12-08-090000-stock-low-threshold.sql
2026-12-08-100000-stock-movement-actor-audit.sql
2026-12-09-090000-product-variant-availability-history.sql
2026-12-09-100000-product-variant-availability-events.sql
2026-12-09-110000-product-variant-availability-state.sql
```

### Basic data (7)

```text
migrations/basic-data/
2026-11-04-201000-basic-data.sql
2026-11-22-111000-admin-identity-roles.sql
2026-12-04-140000-tax-admin-roles.sql
2026-12-04-180000-tax-identifier-reveal-role.sql
2026-12-06-100000-pricing-admin-roles.sql
2026-12-06-150000-shipping-admin-role.sql
2026-12-08-100000-inventory-admin-roles.sql
```

### Dummy data (59)

```text
migrations/dummy-data/
2026-11-04-202000-demo-products.sql
2026-11-15-190000-complete-demo-data.sql
2026-11-15-200000-complete-demo-short-descriptions.sql
2026-11-15-230000-classify-demo-orders.sql
2026-11-17-140000-seed-catalog-add-to-cart.sql
2026-11-18-080000-seed-admin-translation.sql
2026-11-21-120000-seed-catalog-category-admin.sql
2026-11-22-030000-seed-catalog-category-create-form.sql
2026-11-22-040000-seed-catalog-category-editor.sql
2026-11-22-050000-seed-catalog-category-ordering.sql
2026-11-22-070000-seed-catalog-category-deletion.sql
2026-11-22-090000-seed-catalog-product-admin-list.sql
2026-11-22-100000-seed-admin-datagrid.sql
2026-11-22-112000-seed-admin-login-messages.sql
2026-11-22-120000-seed-admin-layout-navigation.sql
2026-11-22-130000-seed-adminlte-navigation.sql
2026-11-24-050000-seed-catalog-product-editor.sql
2026-11-24-060000-seed-catalog-product-variants-admin.sql
2026-11-24-070000-seed-catalog-variant-matrix-limit.sql
2026-11-24-080000-seed-catalog-product-variant-editor.sql
2026-11-24-090000-seed-catalog-attribute-admin.sql
2026-11-24-100000-seed-admin-attributes-navigation.sql
2026-11-24-110000-seed-catalog-product-configuration-editor.sql
2026-11-24-120000-seed-catalog-view-permission.sql
2026-11-25-080000-seed-catalog-customer-options.sql
2026-11-25-100000-seed-admin-media-library.sql
2026-11-25-120000-seed-product-image-management.sql
2026-11-25-130000-seed-product-image-management-form.sql
2026-11-25-140000-seed-catalog-product-editor-tabs.sql
2026-11-25-150000-seed-catalog-media-picker.sql
2026-11-25-170000-seed-admin-media-publication.sql
2026-11-25-180000-seed-catalog-media-picker-translations.sql
2026-11-25-190000-seed-catalog-product-relations-admin.sql
2026-11-27-093500-seed-catalog-product-activation-validation.sql
2026-11-27-101000-seed-catalog-product-lifecycle.sql
2026-11-27-103000-seed-catalog-product-copy.sql
2026-11-28-160000-seed-catalog-product-image-management.sql
2026-11-29-110000-seed-front-shell-translations.sql
2026-11-29-120000-demo-catalog-product-four.sql
2026-11-29-130000-correct-demo-product-four.sql
2026-11-29-140000-demo-catalog-product-five.sql
2026-11-29-160000-seed-catalog-product-templates.sql
2026-11-29-170000-seed-catalog-product-language-tabs.sql
2026-11-29-180000-seed-catalog-category-language-tabs.sql
2026-11-30-080000-seed-catalog-customer-option-locale-tabs.sql
2026-11-30-090000-seed-catalog-image-alt-locale-tabs.sql
2026-12-01-120000-seed-catalog-customer-option-tax-classes.sql
2026-12-02-090000-backfill-sales-market-commerce-data.sql
2026-12-04-150000-seed-tax-admin-ui.sql
2026-12-04-160000-seed-tax-draft-editor.sql
2026-12-04-170000-seed-tax-registration-assignment-ui.sql
2026-12-05-100000-seed-catalog-customer-option-tax-supply-role.sql
2026-12-06-110000-seed-demo-pricing-history.sql
2026-12-06-120000-seed-pricing-admin-translations.sql
2026-12-06-130000-seed-pricing-missing-price-translations.sql
2026-12-06-160000-seed-shipping-admin-translations.sql
2026-12-06-170000-seed-demo-shipping-methods.sql
2026-12-08-110000-seed-inventory-admin-translations.sql
2026-12-09-080000-move-inventory-admin-translations.sql
```

## 2. Schéma v1 – tabulky

Počáteční soubor `2026-11-04-200000-init.sql` vytváří **46 tabulek**. Po všech 51 aktuálních strukturálních migračních souborech obsahuje aplikační schéma **81 tabulek** a **131 fyzických cizích klíčů** (bez interní tabulky Nextras `migrations`). F6-30e přidala pět tabulek profilů, verzí, registrací, vazeb a historie ověření; F6-30h-06 přidává `tax_profile_audit_event` se čtyřmi FK a F6-30e-03e přidává `tax_registration_identifier_access_event` se dvěma FK a F6-30e-03f přidává `tax_registration_blind_index_reindex_event` se dvěma FK; F6-30h-04 přidává šest tabulek typovaného katalogu jurisdikcí, režimů a verzovaných pravidel scénářů se šesti FK; F6-12 přidává `option_value_price_history` a pět FK pro auditní autory a cenovou historii; F6-11b přidává `shipping_method_price_history` se třemi FK a databázovou append-only ochranou. F6-17 přidává `stock_reservation`; F6-18 rozšiřuje její životní cyklus o spotřebu a vazbu na `shop_order_item`, přičemž prodejní odpis zapisuje do `stock_movement`. F6-19 doplňuje veřejné transakční zápisy příjmu, vratky a korekce; databázové triggery v `2026-12-07-080000-stock-movement-append-only.sql` zakazují UPDATE/DELETE historie pohybů. F6-21 přidává `stock_item.low_stock_threshold` jako přesný nezáporný decimal limit pro každou variantu; `0.000` upozornění vypíná. Migrace `2026-12-08-090000-stock-low-threshold.sql` přidává pouze sloupec a CHECK. F6-22 přidává do `stock_movement` typ autora a vazbu `admin_user_id` s FK na `admin_user`; nevzniká nová tabulka. Manuální `receipt`, `return` a `adjustment` vyžadují aktivní administrátorský účet. Historické řádky zůstávají `legacy`, protože jejich skutečného autora nelze zpětně rekonstruovat. Prodejní `sale` je databázově svázán se spotřebou rezervace a odpovídající položkou objednávky. Nová FK vazba zvyšuje celkový počet na 131.

| Oblast | Tabulky |
|---|---|
| Jazyk a jednotky | `language`, `unit`, `unit_translation` |
| Systémové překlady | `catalog_message_translation`, `cart_message_translation`, `checkout_message_translation`, `admin_message_translation` (každá doména vlastní svou tabulku) |
| Trhy | `sales_market`, `sales_market_currency` |
| Daně | `tax_class`, `tax_rate`, `tax_profile`, `tax_profile_version`, `tax_registration`, `tax_profile_version_registration`, `tax_registration_verification_event`, `tax_profile_audit_event`, `tax_registration_identifier_access_event`, `tax_registration_blind_index_reindex_event`, `tax_jurisdiction_catalog`, `tax_regime_catalog`, `tax_scenario_rule_set`, `tax_scenario_rule_set_jurisdiction`, `tax_scenario_rule_set_regime`, `tax_scenario_rule_set_registration_requirement` |
| Katalog | `product`, `product_translation`, `category`, `category_translation`, `product_category`, `attribute`, `attribute_translation`, `attribute_value`, `attribute_value_translation`, `product_variant_axis`, `product_variant`, `product_attribute_value`, `product_variant_attribute_value`, `product_option`, `product_option_translation`, `product_option_value`, `product_option_value_translation`, `product_relation`, `product_image` (vazby na Media), `product_image_alt_translation`, `product_image_derivative` (odvozené katalogové vazby médií), `product_variant_availability_history` (append-only důkaz veřejné dostupnosti variant), `product_template` (označení konceptu jako opakovaně použitelné šablony) |
| Média | `media_asset`, `media_asset_derivative` |
| Administrátorská identita | `admin_user`, `admin_role`, `admin_user_role` |
| Ceník a měny | `currency`, `iso4217_catalog_release`, `iso4217_currency` |
| Sdílená infrastruktura | `outbox_message` (Transactional Outbox) |
| Ceny | `variant_price`, `variant_price_history`, `option_value_price`, `option_value_price_history` |
| Sklad | `stock_item`, `stock_reservation`, `stock_movement` |
| Zákazníci | `customer`, `customer_address` |
| Doprava | `shipping_method`, `shipping_method_translation`, `shipping_method_price`, `shipping_method_price_history` |
| Platby | `payment_method`, `payment_method_translation` |
| Košík | `cart`, `cart_item`, `cart_item_option` |
| Objednávky | `shop_order`, `shop_order_item`, `shop_order_item_option`, `shop_order_adjustment`, `shop_order_status_history`, `shop_order_tax_component` |

Počet a názvy tabulek jsou odvozené z počátečního `init.sql` a všech 51 strukturálních migračních souborů. Tabulky administrátorské identity jsou doplněny dopřednou migrací; zákaznická Identity, Mailing, Settings a samostatný Checkout workflow zatím implementovány nejsou. Přítomnost připravených modulových adresářů neznamená, že jejich aplikační workflow existuje.

### Produktové šablony

Tabulka `product_template` označuje koncept produktu jako opakovaně použitelnou šablonu. `product_id` je unikátní FK na `product(id)` s `ON DELETE CASCADE`; šablona zůstává konceptem a není novým stavem produktu. Životní cyklus a kopírovací pravidla popisuje [Catalog README](../app/Modules/Catalog/README.md).

## 3. Základní data

Soubor `basic-data` vkládá referenční data pro:
- jazyky,
- měny,
- jednotky a jejich překlady,
- daňové třídy a sazby.

Základní kódy projektu zahrnují češtinu a angličtinu, CZK a EUR a jednotky používané katalogem. Přesné hodnoty a identifikátory jsou definované SQL seedem, nikoliv ručně opisované v této dokumentaci.

## 4. Demo data

Soubor `dummy-data` vytváří počáteční demonstrační obsah pro:
- kategorie,
- atributy a hodnoty atributů,
- produkty a jejich překlady,
- přiřazení produktů do kategorií,
- varianty, osy a hodnoty variant,
- volby a hodnoty voleb,
- produktové vztahy,
- ceny a historii cen,
- skladové položky,
- způsoby dopravy a platby,
- zákazníky a adresy,
- ukázkové objednávky, položky, úpravy a historii stavů,
- počáteční systémové texty.

Demo data jsou záměrně součástí i produkční instalace jako demonstrační obsah. Nesmí se však zaměnit za skutečné obchodní transakce.

### Bezpečnostní pravidla demo dat

Každý demo záznam, který může vyvolat vedlejší efekt, musí být rozpoznatelný jako demo. Implementace musí zajistit:
- demo objednávka nikdy nespustí skutečnou platbu,
- demo objednávka nikdy nevytvoří skutečnou expedici ani štítek,
- demo zákazník nedostane reálný e-mail,
- testovací webhook nebo opakované zpracování nemůže proměnit demo objednávku ve skutečnou transakci,
- demo data lze bezpečně zobrazovat a vysvětlovat v administraci.

Objednávky používají explicitní `shop_order.is_demo`. Příznak se po vytvoření nemění; databázová migrace a seed označují všechny čtyři historické demo objednávky. Provozní události `order.*` musí nést `shop_order_id`; databáze odmítá demo objednávku v Outboxu i skladový pohyb s `reference_type = 'shop_order'`. Demo zákaznické notifikace a další externí operace musí být navázány na objednávkovou událost a zpracovány až po databázové kontrole. Nelze spoléhat pouze na text názvu nebo e-mailovou adresu.

## 5. Databázové konvence

- Tabulky jsou v jednotném čísle, anglicky, `snake_case`.
- Běžné tabulky používají primární klíč `id`. Katalogová tabulka, jejíž neměnný přirozený klíč pochází z autoritativního externího standardu, může mít tento přirozený klíč přímo jako primární klíč; výjimka musí být výslovně zdokumentována. Konkrétně `iso4217_currency.code` je primárním klíčem podle třípísmenného kódu ISO 4217. Přidání umělého `id` by zde nepřineslo doménovou hodnotu.
- Cizí klíče odkazující na primární klíč `id` se standardně pojmenovávají `<referenced_table>_id`; platí to i pro vazby uvnitř referenčních katalogů (např. `iso4217_currency.iso4217_catalog_release_id` → `iso4217_catalog_release.id`). Výjimky musí být explicitně zdokumentovány a pokryty integračním testem:
  - `category.parent_id` – samovazba kategorie;
  - `product_relation.related_product_id` – druhá vazba z tabulky produktových vztahů na `product.id`;
  - `currency` – obchodní sloupec odkazující na přirozený klíč `currency.code` (používá se v cenových tabulkách, košíku a objednávce);
  - `locale` – jazykový kód odkazující na přirozený klíč `language.code`; používají jej zákaznické a transakční tabulky (`customer`, `cart`, `shop_order`), překladové tabulky katalogu a jednotlivých modulů (`*_translation`) i systémové překladové tabulky (`admin_message_translation`, `cart_message_translation`, `catalog_message_translation`, `checkout_message_translation`). Povinné jazykové vazby používají `ON DELETE RESTRICT`; pouze volitelné `customer.locale` používá `ON DELETE SET NULL`.
  - `currency(code, minor_units)` → `iso4217_currency(code, minor_units)` – složená vazba, která vynucuje současnou shodu kódu měny a její přesnosti;
  - `product_variant_attribute_value(product_id, attribute_id)` → `product_variant_axis(product_id, attribute_id)` – vazba na složený unikátní klíč osy varianty; zdrojové a cílové sloupce mají shodné názvy i pořadí.
- U složených cizích klíčů, které začínají odkazem na `id`, musí první zdrojový sloupec dodržet konvenci `<referenced_table>_id`; další sloupce vyjadřují doplňující část složené identity a jejich pořadí musí odpovídat cílovým sloupcům.
- Peněžní částky jsou celočíselné minor units a vždy mají měnu.
- Množství je desetinný typ; nepoužívat float.
- Časové údaje jsou v UTC.
- Peněžní výpočty nesmí používat binární floating point.
- Hash kombinací variant a konfigurací je SHA-256, tedy 64 hexadecimálních znaků; přesná kanonizace vstupu musí být sdílená mezi PHP a SQL a testovaná.
- Změny cen se zaznamenávají do historie.
- Výchozí varianta produktu se přepíná transakčně.
- `product_variant.ean` je volitelný globálně unikátní identifikátor typu EAN-8 nebo EAN-13. Sloupec používá ASCII a binární porovnání; databázový CHECK omezuje délku a povoluje pouze číslice. Aplikační doménový validátor navíc ověřuje kontrolní číslici. Více variant může mít `NULL`, ale konkrétní EAN smí být přiřazen pouze jednou.
- `product_variant.weight_g` je volitelná nezáporná hmotnost v celých gramech (`INT UNSIGNED`). SKU zůstává globálně unikátní.
- Přepnutí `is_default` nejprve zruší dosavadní výchozí variantu daného produktu a následně nastaví novou v jedné transakci. Unikátní index nad generovaným `default_flag` vynucuje nejvýše jednu výchozí variantu produktu.
- Skladové rezervace a skutečné odpisy jsou odlišné operace.
- Objednávkové položky uchovávají historický snapshot názvů, cen, daní, voleb a adres. Historický nákup nesmí záviset na aktuálním katalogu.
- Stav objednávky je řízen stavovým automatem v aplikační vrstvě.
- FK a CHECK omezení se testují na přesné produkční verzi MySQL.

### Bezpečné skládání SQL

- Hodnoty předávané do SQL se vždy předávají jako parametrizované hodnoty; nesmějí se vkládat do SQL řetězce konkatenací ani interpolací.
- Dynamické identifikátory (názvy tabulek, sloupců nebo řadicích výrazů) nelze bezpečně předat jako běžné SQL parametry. Musí pocházet z pevného aplikačního allowlistu a při vložení do SQL se musí escapovat databázovou vrstvou.
- Pokud databázový příkaz vyžaduje dynamický SQL fragment, celý fragment musí být sestaven pouze z pevně definovaných aplikačních variant. Uživatelský vstup nesmí určovat SQL syntaxi, operátory, klauzule ani fragmenty.
- Řazení, filtrování a další dynamické části dotazů se mapují na předem definované SQL varianty; nepoužívají se přímo hodnoty dodané klientem.
- Přímé SQL je přípustné tam, kde databázová vrstva neposkytuje potřebnou operaci nebo kde je nutná specifická atomická databázová konstrukce. I v takovém případě musí být všechny hodnoty parametrizované a dynamické identifikátory validované allowlistem a escapované.
- Testy bezpečnosti SQL musí ověřovat také odmítnutí neočekávaných hodnot a typů objektů; bezpečnostní validace musí proběhnout před první destruktivní operací.

## 6. Vlastnictví dat moduly

| Datová oblast | Vlastník |
|---|---|
| Produkty, kategorie, atributy, varianty a volby | Catalog |
| Ceníky a cenová historie | Pricing |
| Daňové třídy a sazby | Tax |
| Sklad a pohyby | Inventory |
| Košíky | Cart |
| Zákazníci a adresy | Customer |
| Objednávky a snapshoty | Orders |
| Způsoby dopravy a ceny dopravy | Shipping |
| Platební metody a budoucí transakce | Payments |
| Systémové překlady a překladová infrastruktura | Translation |
| Jednotky a referenční překlady jednotek | Catalog; `unit` a `unit_translation` jsou katalogová referenční data, Translation zajišťuje pouze společnou překladovou infrastrukturu |

Vlastnictví je aplikační hranice; cizí klíče v současném schématu jsou popsány podle skutečných SQL vazeb a samy o sobě neznamenají povolení přímého přístupu z cizího modulu.

## 7. Systémové překlady podle vlastníka

Historickou centrální tabulku `translation_message` odstranila dopředná migrace `2026-11-15-210000-split-system-message-translations.sql`; původní migrace `init.sql` zůstává beze změny. Systémové texty jsou fyzicky oddělené do tabulek `catalog_message_translation`, `cart_message_translation`, `checkout_message_translation` a `admin_message_translation`. Poslední tabulku vytváří `2026-11-17-150000-admin-message-translation.sql` a navazující seed `2026-11-18-080000-seed-admin-translation.sql` vkládá administrační klíče pro češtinu a angličtinu.

Všechny systémové tabulky používají stejnou ochrannou strukturu: `source`, `is_customized`, `default_hash` a `is_outdated`; unikátní dvojice `(locale, message_key)` a FK na `language(code)` brání duplicitám a osiřelým jazykovým záznamům. Admin seed ukládá SHA-1 přesné výchozí znění do `default_hash` a při konfliktu zachovává celý existující řádek. Runtime čtení i zápis probíhá výhradně přes modul Translation; systémový zdroj `core` je aplikačně chráněn před změnou a odstraněním. Podrobnosti jsou v [TRANSLATIONS](TRANSLATIONS.md).

## 8. Transactional Outbox

Dopředná migrace `2026-11-15-120000-transactional-outbox.sql` přidává samostatnou tabulku `outbox_message`. Fyzicky nesdílí tabulku s budoucí obecnou databázovou frontou.

| Sloupec | Význam |
|---|---|
| `id` | Interní celočíselný primární klíč |
| `message_id` | Veřejný ULID (26 znaků), unikátní identifikátor pro idempotenci a korelaci |
| `event_name` | Stabilní název/verze typu události; objednávkové události používají prefix `order.` |
| `shop_order_id` | Volitelný FK na objednávku; pro `order.*` povinný a demo objednávky jsou databázově odmítnuty |
| `payload` | JSON objekt s daty události; bez tajných a citlivých údajů |
| `status` | `pending`, `processing`, `delivered` nebo `dead` |
| `attempts` | Počet převzetí workerem |
| `available_at` | Nejbližší čas, kdy lze zprávu převzít nebo znovu zkusit |
| `locked_until` / `lock_token` | Lease a náhodný 128bitový lease token aktuálního workeru |
| `created_at` | Čas vytvoření záznamu |
| `delivered_at` / `dead_at` | Čas přechodu do koncového stavu |
| `last_error` | Bezpečný stručný popis poslední chyby, bez stack trace a citlivých údajů |

Časové sloupce používají DATETIME(6) a ukládají UTC. Aplikační writer musí při vložení výslovně dodat UTC hodnoty `created_at` a `available_at`; nespoléháme na `CURRENT_TIMESTAMP`, jehož výsledek u DATETIME závisí na časovém pásmu DB session. Worker porovnává termíny s `UTC_TIMESTAMP(6)`. Tabulka má unikátní klíče pro `message_id` a aktivní `lock_token`, index pro dostupné zprávy (`status`, `available_at`, `id`) a index pro vypršené lease (`status`, `locked_until`, `id`). CHECK omezení vynucují neprázdný název události, JSON objekt, konzistenci lease a vzájemnou výlučnost koncových stavů.

### Stavový model a bezpečné převzetí

- Nový záznam začíná ve stavu `pending` s `attempts = 0` a `available_at` nastaveným na aktuální UTC čas.
- Worker v krátké transakci vybírá dostupné `pending` záznamy a `processing` záznamy s vypršeným `locked_until` pomocí `SELECT ... FOR UPDATE SKIP LOCKED`. Nastaví nový `lock_token`, `locked_until` a zvýší `attempts`; transakci potvrdí před externím voláním.
- Výsledek worker zapíše pouze při shodě `lock_token` a dosud platném lease. Worker, jehož lease vypršel nebo byl nahrazen, nesmí přepsat výsledek novějšího převzetí.
- Dočasná chyba vrací zprávu do `pending` s budoucím `available_at`. Po vyčerpání konfigurovaného limitu pokusů přejde do `dead`. Úspěch přechází do `delivered`.
- Externí volání nikdy neběží uvnitř dlouho otevřené databázové transakce. Pád po úspěšném externím účinku, ale před označením zprávy jako doručené, může způsobit opakování; proto je doručení at-least-once a handler musí být idempotentní podle `message_id`.
- Záznamy se automaticky nemažou. Retence a archivace budou samostatným provozním rozhodnutím.

Zápis do `outbox_message` musí používat stejný databázový connection a stejnou nejvyšší transakci jako obchodní změna. `OutboxWriter::record()` přijímá volitelné `shopOrderId`; události `order.*` jej musí předat a `payload.orderId` musí odpovídat. Databázový FK a triggery odmítají demo objednávky při vložení i aktualizaci Outbox zprávy. Skladové triggery obdobně odmítají `stock_movement` s `reference_type = 'shop_order'` pro demo objednávku. Počáteční skladové příjmy `demo_opening_balance` tím nejsou dotčeny. Samostatný commit Outbox záznamu není povolen. Aplikační kontrakt `OutboxWriter` a produkční `DatabaseOutboxWriter` jsou implementovány. Writer používá `Clock` pro explicitní UTC čas a `PublicIdGenerator` pro ULID; payload vždy serializuje jako JSON objekt. Před vložením ověřuje `PDO::inTransaction()` a mimo aktivní transakci vyhodí `LogicException`. Vlastní transakci nezahajuje. Claim/retry worker, testovací databáze a integrační testy atomicity navazují samostatnými kroky.

## 9. Známé mezery a navazující práce

- ověřit všechny FK, CHECK a mazací strategie,
- `[HOTOVO]` vytvořit diagramy schématu podle modulů – viz [schema.md](schema.md), který zachycuje 81 aplikačních tabulek a 131 fyzických FK podle aktuálních strukturálních migrací,
- doplnit testy součtů objednávek a snapshotů,
- dokončit pravidla archivace produktů/variant,
- doplnit úplné demo snapshoty a další vlny produktů,
- navrhnout rozdělení systémových překladů do doménových tabulek,
- ověřit všechny migrace na cílové verzi MySQL.

## 10. Databázové účty a oprávnění

Databáze `argomi_bestshop` používá `utf8mb4` a kolaci `utf8mb4_0900_ai_ci`. Pro lokální vývoj jsou vytvořeny dva účty omezené na `argomi_bestshop`; pro testy jsou samostatné dva účty omezené výhradně na `argomi_bestshop_test`:

| Účet | Oprávnění | Účel |
|---|---|---|
| `argomi_app` | `SELECT`, `INSERT`, `UPDATE`, `DELETE` | Běžný provoz aplikace; bez oprávnění měnit schéma |
| `argomi_migrator` | DML/DDL oprávnění nad `argomi_bestshop.*` | Migrace vývojové databáze |
| `argomi_test_app` | DML oprávnění nad `argomi_bestshop_test.*` | Výhradně aplikační připojení integračních testů |
| `argomi_test_migrator` | DML/DDL oprávnění nad `argomi_bestshop_test.*` | Reset testovací databáze a její migrace |

Hesla jsou generována MySQL a patří pouze do lokální konfigurace/bezpečného úložiště. Nikdy se neukládají do repozitáře ani do dokumentace. Účty nemají globální oprávnění ani `GRANT OPTION`.

## 11. Oddělení aplikační a migrační databáze

Projekt používá dvě lokální databáze s rozdílným účelem:

| Databáze | Účel | Kdo ji používá |
|---|---|---|
| `argomi_bestshop` | Vývojová databáze lokálního webu; automatické testy ji nikdy nepoužívají | `config/local.neon`, běžné lokální webové prostředí a jednorázový příkaz `db:reset` |
| `argomi_bestshop_test` | Jediná databáze pro integrační testy, jejich seed a ověření migrací | Aplikační připojení i Nextras DBAL v `config/local.testing.neon`; vstupní bod `bin/console-testing` |

**Zásadní izolace:** Nette Tester i všechny integrační testy používají výhradně `argomi_bestshop_test`. Aplikační testovací účet `argomi_test_app` má DML oprávnění pouze nad touto databází. Vývojová databáze `argomi_bestshop` není dostupná z testovací konfigurace ani z oprávnění testovacího aplikačního účtu.

### Lokální konfigurace

Vzor je verzovaný v `config/local.testing.neon.example`; skutečný soubor `config/local.testing.neon` je ignorovaný Gitem. Vytvoř kopii:

```powershell
Copy-Item config/local.testing.neon.example config/local.testing.neon
```

Je-li potřeba vytvořit nebo obnovit lokální testovací účty, spusť následující SQL jako lokální MySQL administrátor. Nahraď oba zástupné řetězce vlastními silnými hesly; hesla nikdy neukládej do repozitáře. Účty jsou vytvořené pro oba loopback hosty, aby připojení fungovalo konzistentně přes `localhost` i `127.0.0.1`.

```sql
CREATE USER IF NOT EXISTS 'argomi_test_app'@'localhost' IDENTIFIED BY 'REPLACE_WITH_APP_PASSWORD';
CREATE USER IF NOT EXISTS 'argomi_test_app'@'127.0.0.1' IDENTIFIED BY 'REPLACE_WITH_APP_PASSWORD';
ALTER USER 'argomi_test_app'@'localhost' IDENTIFIED BY 'REPLACE_WITH_APP_PASSWORD';
ALTER USER 'argomi_test_app'@'127.0.0.1' IDENTIFIED BY 'REPLACE_WITH_APP_PASSWORD';

-- Pokud tyto účty dříve měly přístup k vývojové DB, odvolej jej:
-- REVOKE ALL PRIVILEGES ON argomi_bestshop.* FROM 'argomi_test_app'@'localhost';
-- REVOKE ALL PRIVILEGES ON argomi_bestshop.* FROM 'argomi_test_app'@'127.0.0.1';

GRANT SELECT, INSERT, UPDATE, DELETE
    ON argomi_bestshop_test.*
    TO 'argomi_test_app'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE
    ON argomi_bestshop_test.*
    TO 'argomi_test_app'@'127.0.0.1';

CREATE USER IF NOT EXISTS 'argomi_test_migrator'@'localhost' IDENTIFIED BY 'REPLACE_WITH_MIGRATOR_PASSWORD';
CREATE USER IF NOT EXISTS 'argomi_test_migrator'@'127.0.0.1' IDENTIFIED BY 'REPLACE_WITH_MIGRATOR_PASSWORD';
ALTER USER 'argomi_test_migrator'@'localhost' IDENTIFIED BY 'REPLACE_WITH_MIGRATOR_PASSWORD';
ALTER USER 'argomi_test_migrator'@'127.0.0.1' IDENTIFIED BY 'REPLACE_WITH_MIGRATOR_PASSWORD';

GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, DROP, INDEX, REFERENCES,
    CREATE ROUTINE, ALTER ROUTINE, EXECUTE, TRIGGER
    ON argomi_bestshop_test.*
    TO 'argomi_test_migrator'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, DROP, INDEX, REFERENCES,
    CREATE ROUTINE, ALTER ROUTINE, EXECUTE, TRIGGER
    ON argomi_bestshop_test.*
    TO 'argomi_test_migrator'@'127.0.0.1';
```

Testovací aplikační účet nesmí mít globální oprávnění ani další oprávnění k `argomi_bestshop`. Migrační účet nemá oprávnění `DROP DATABASE`; reset odstraňuje pouze objekty uvnitř povolené testovací databáze.

Obě připojení v této konfiguraci musí mířit na `argomi_bestshop_test`:

- `database:` – Nette Database Explorer a účet `argomi_test_app` s oprávněními `SELECT, INSERT, UPDATE, DELETE`;
- `dbal:` – Nextras Migrations a účet `argomi_test_migrator` s DDL/DML oprávněními omezenými na `argomi_bestshop_test`.

Vytvoř oddělené účty pro hosty `localhost` a `127.0.0.1`, pokud je lokální MySQL používá. Testovací aplikační účet nesmí mít globální oprávnění ani oprávnění k `argomi_bestshop`. Hesla zůstávají pouze v ignorovaném `local.testing.neon`.

Parametr `parameters.app.environment` musí být přesně `testing`. `bin/console-testing` kontroluje cílovou databázi a aplikační účet ještě před startem kontejneru; integrační bootstrap znovu ověřuje nakonfigurované DSN i skutečnou identitu připojení. Testovací kontejner používá vlastní cache `temp/testing`.

### Automatický reset testovací databáze

Každé spuštění `composer test` nejprve provede:

```powershell
php bin/console-testing db:test-reset
```

Příkaz ověří `app.environment=testing`, skutečnou databázi `argomi_bestshop_test` a vyhrazený migrační účet. Poté odstraní pouze tabulky a pohledy v této databázi, obnoví čítače AUTO_INCREMENT jejich opětovným vytvořením a spustí všech 117 migrací od začátku. Následně Composer spustí Nette Tester. Testovací reset není interaktivní, ale selže uzavřeně při jakémkoliv nesouladu databáze nebo účtu.

### Jednorázová obnova vývojové databáze

Vývojovou databázi obnovuj pouze vědomě a samostatným příkazem:

```powershell
php bin/console db:reset
```

Příkaz je dostupný jen při explicitním `app.environment=development`, pro databázi `argomi_bestshop` a účet `argomi_migrator`. Vyžaduje potvrzení i přesné zadání názvu databáze. Po migracích se administrátor vytvoří interaktivně:

```powershell
php bin/console identity:admin:create
```

Migrace vytvářejí tabulky Identity a základní roli `admin`, ale žádný výchozí účet ani heslo. Administrátorský účet se tedy nezálohuje ani neseeduje.

### GitHub Actions

CI vytváří pouze izolovanou databázi `argomi_bestshop_test` a dva účty s rozdílnými oprávněními. `composer test` ji resetuje, aplikuje všech 117 migrací a spustí integrační testy. CI vůbec nevytváří, nemigruje ani nepoužívá vývojovou databázi `argomi_bestshop`. `TEST_DATABASE_REQUIRED=1` zajišťuje, že integrační testy nesmějí být v CI přeskočeny kvůli chybějící konfiguraci.

### Bezpečnostní hranice

- Integrační testy smějí být spuštěny pouze proti `argomi_bestshop_test`; jiná databáze je odmítnuta ještě před startem aplikačního kontejneru.
- Testovací aplikační účet má pouze DML oprávnění nad `argomi_bestshop_test`; testovací migrační účet má DDL/DML oprávnění pouze nad stejnou databází.
- `bin/console-testing` povoluje pouze `db:test-reset`, dopředné migrace a read-only diagnostiku; vývojový `db:reset` zde není dostupný.
- Testovací a vývojová Nette cache jsou oddělené.
- `db:reset` zůstává zakázán v prostředí `testing`; testovací reset naopak odmítne prostředí `development`.
- Nikdy nepoužívej `migrations:reset` ani ruční mazání schématu jako náhradu za řízené resetovací příkazy.

## 12. Bezpečnost migrací a provozu

- Migrace se spouští řízeně a jejich pořadí určuje Nextras Migrations.
- Před produkční migrací musí existovat ověřená záloha databáze.
- Produkční seed nesmí bez rozmyslu přepisovat uživatelská data.
- Demo seed musí být idempotentní nebo mít jasně definované jednorázové chování.
- Zálohy a obnova jsou provozní požadavek, ne pouze příkaz pro vývojáře.

## F6-12 – cenová historie a demo ceníky

Migrace `2026-12-05-110000-pricing-write-audit.sql` doplňuje autora do `variant_price_history`, zakládá `option_value_price_history` a databázově zakazuje UPDATE/DELETE obou historických tabulek. Historické variantní záznamy zůstávají zachovány; starším řádkům se autor zpětně nedoplňuje. Nová historie zákaznických voleb má RESTRICT vazby na hodnotu volby, trh, měnu a případného administrátorského autora.

Základní seed `2026-12-06-100000-pricing-admin-roles.sql` přidává systémové role `pricing_viewer` a `pricing_manager` bez změny existujících přiřazení. Demo seed `2026-12-06-110000-seed-demo-pricing-history.sql` doplňuje počáteční auditní body čtyř demo příplatků a fail-closed ověřuje kompletnost cen: 15 aktivních variant prvních tří demo produktů má CZK i EUR (30 cen), dvě zákaznické volby mají CZK i EUR (4 cenové rozdíly). Žádné ceny se nekopírují do neaktivního DE trhu. Překladový seed `2026-12-06-120000-seed-pricing-admin-translations.sql` dodává CS/EN texty administrační správy ceníků a nepřepisuje existující překlady. Seed `2026-12-06-130000-seed-pricing-missing-price-translations.sql` doplňuje CS/EN systémový text `pricing.price_unavailable` idempotentně a zachovává případné vlastní překlady.

## 13. Historie

| 10. 12. 2026 | v2.50: F6-28 zahajuje izolaci integračních testů: testy i migrace běží výhradně nad `argomi_bestshop_test`; `composer test` před každým během obnoví databázi a aplikuje všech 117 migrací. CI run `48493305446` prošel (162 PHPT, 1 záměrný skip, PHPStan, CS-Fixer 0/506 a Deptrac). Lokální reset obou DB čeká na uživatelské ověření. Aktuální inventář: 117 SQL souborů (51 structures, 7 basic-data, 59 dummy-data), 81 tabulek a 131 fyzických FK. |
| 8. 12. 2026 | v2.48: F6-21 přidává `stock_item.low_stock_threshold` pro limit nízkého skladu na úrovni varianty; `0.000` upozornění vypíná. Bez nové tabulky a FK. Inventář 110 SQL souborů (47 structures, 6 basic-data, 57 dummy-data), 80 tabulek a 129 fyzických FK; 153 PHPT. CI run `48002786401` i lokální migrace a `check.bat` potvrzeny. |
| 8. 12. 2026 | v2.47: F6-20 doplňuje dvouspojenový integrační test souběžných rezervací posledního kusu. Produkční `SELECT ... FOR UPDATE` ochrana již existovala; schéma ani migrace se nemění. Inventář zůstává 109 SQL souborů (46 structures, 6 basic-data, 57 dummy-data), 80 tabulek a 129 fyzických FK. CI (152 PHPT) i lokální `check.bat` jsou potvrzeny. |

| 6. 12. 2026 | v2.45: F6-10 přidává CS/EN systémový překlad `pricing.price_unavailable` idempotentním seedem. Inventář 102 SQL souborů (42 structures, 5 basic-data, 55 dummy-data); schéma zůstává na 78 aplikačních tabulkách a 124 fyzických FK. CI run `47632072685` prošel (138 PHPT, obě DB migrace, PHPStan, coding standards a Deptrac); lokální migrace a `check.bat` uživatelem potvrzeny. |

| 4. 12. 2026 | v2.38: přidán CS/EN seed formulářů konceptů daní; inventář 89 SQL souborů (36 structures, 3 basic-data, 50 dummy-data), schéma zůstává na 69 aplikačních tabulkách a 109 fyzických FK. CI run `47324761027` prošel; lokální ověření čeká. |
| 4. 12. 2026 | v2.37: F6-30h-06 přidává append-only `tax_profile_audit_event` se čtyřmi FK; inventář 86 SQL souborů (36 structures, 2 basic-data, 48 dummy-data), 69 aplikačních tabulek a 109 fyzických FK. CI a lokální ověření čekají. |

| 30. 11. 2026 | v2.12: inventář synchronizován se skutečným stromem repozitáře: 74 SQL souborů (26 structures, 2 basic-data, 46 dummy-data), schéma zůstává na 60 tabulkách a 84 fyzických FK. Doplněny seedy jazykových záložek zákaznických voleb a ALT textů obrázků; schéma se nemění. |



| 29. 11. 2026 | v2.9: integrační testy Nette Testeru používají aplikační databázi `argomi_bestshop`; `argomi_bestshop_test` je vyhrazena pouze pro ověřování migrací. CI zakládá obě databáze v izolované MySQL službě a testuje odděleně aplikační schéma i migrační průchod. |
| 29. 11. 2026 | v2.10: opraveny souhrnné počty migračních souborů (23/2/37, celkem 62). Integrační test životního cyklu nyní ověřuje kopírování lokalizovaných ALT textů obrázků; kopírování produktu přenáší i záznamy `product_image_alt_translation`. |
| 29. 11. 2026 | v2.8: 62 SQL migrací (23 structures, 2 basic-data, 37 dummy-data). Migrace `2026-11-29-090000-product-image-alt-translations.sql` přidává lokalizované ALT texty a zvyšuje schéma na 59 tabulek a 83 fyzických FK. Idempotentní seed `2026-11-28-160000-seed-catalog-product-image-management.sql` dodává 20 systémových textů správy obrázků v cs/en. |
| 27. 11. 2026 | v2.6: 59 SQL migrací (22 structures, 2 basic-data, 35 dummy-data); dopředná migrace `2026-11-27-102000-product-image-derivative-reuse.sql` odstraňuje globální unikátnost cesty z katalogové vazby derivátu. Fyzickou unikátnost nadále vlastní `media_asset_derivative.storage_key`. Schéma zůstává na 58 tabulkách a 81 fyzických FK. |
| 27. 11. 2026 | v2.5: 58 SQL migrací (21 structures, 2 basic-data, 35 dummy-data); nová dopředná migrace `2026-11-27-100000-product-archive-terminal.sql` přidává databázovou ochranu terminálního stavu archived. Schéma zůstává na 58 tabulkách a 81 fyzických FK. |
| 18. 11. 2026 | v2.2: doplněna samostatná tabulka `admin_message_translation`, cs/en seed administračních textů a jejich SHA-1 `default_hash` (F4-17/F4-24). |
| Datum | Změna |
|---|---|
| 4. 11. 2026 | Vytvořeno počáteční schéma a seed data v SQL. |
| 8. 11. 2026 | v1.0: dokumentována skutečná časově značená struktura migrací a 46 tabulek. |
| 8. 11. 2026 | v1.1: popsány oddělené databázové účty `argomi_app` a `argomi_migrator` a jejich minimální oprávnění. |
| 15. 11. 2026 | v1.2: doplněna migrace a stavový model samostatné tabulky `outbox_message` (F3-34). |
| 15. 11. 2026 | v1.3: popsán aplikační `OutboxWriter` a transakční guard produkční implementace `DatabaseOutboxWriter`. |
| 15. 11. 2026 | v1.4: upřesněna konvence primárních klíčů a úplně zdokumentovány přirozené a pojmenovací výjimky cizích klíčů (F3-08). |
| 15. 11. 2026 | Dopřednou migrací sjednocen název FK sloupce katalogu ISO 4217 na `iso4217_catalog_release_id` podle standardní konvence. |
| 15. 11. 2026 | v1.5: doplněna pravidla bezpečného skládání SQL, parametrizace hodnot a allowlistu dynamických identifikátorů (F3-14). |
| 15. 11. 2026 | v1.6: zdokumentována izolovaná testovací databáze, oddělené účty a bezpečný vstupní bod pro dopředné migrace (F3-15b). |
| 15. 11. 2026 | v1.7: popsáno povinné spuštění MySQL integračních testů nad izolovanou MySQL 8.4 službou v GitHub Actions (F3-15c). |
| 15. 11. 2026 | v1.9: doplněno explicitní označení demo objednávek a databázová ochrana Outboxu i skladových pohybů (F3-32). |
| 15. 11. 2026 | v2.0: F3-32 lokálně ověřen; obě migrace aplikovány, integrační ochrany a aktivní kontroly prošly. |


## Lokalizované ALT texty katalogových obrázků (F5-32)

Dopředná migrace `2026-11-29-090000-product-image-alt-translations.sql` přidává `product_image_alt_translation`. Každá vazba obrázku produktu může mít samostatný ALT text pro každý aktivní jazyk. Přirozený složený primární klíč tvoří `(product_image_id, locale)`; FK na `product_image(id)` používá `ON DELETE CASCADE`, FK na `language(code)` používá `ON DELETE RESTRICT`. Existující `product_image.alt_text` zůstává zachován jako kompatibilní výchozí hodnota a migrace jej převede do výchozího aktivního jazyka. Při čtení se upřednostní požadované locale a při chybějícím překladu se použije kompatibilní výchozí hodnota. Aplikační zápis ukládá jednotlivá locale; překlady neaktivních jazyků, které formulář neposílá, se nemažou.


## 10. Plánovaná oprava referenční integrity auditních překladů (F3-35)

Čtyři systémové překladové tabulky obsahují volitelný sloupec `updated_by`, ale v aktuálním schématu nemají vazbu na administrační identitu:

- `admin_message_translation.updated_by`
- `catalog_message_translation.updated_by`
- `cart_message_translation.updated_by`
- `checkout_message_translation.updated_by`

Plánovaný F3-35 doplní u všech čtyř sloupců FK na `admin_user(id)` s akcí `ON DELETE SET NULL`. Překlad tak zůstane zachován i po odstranění účtu, který jej naposledy upravil; odstraní se pouze odkaz na auditního aktéra.

Před aplikací migrace se musí ověřit, že žádná existující nenulová hodnota `updated_by` neodkazuje na neexistujícího administrátora. Případná nekonzistence se musí vyřešit explicitně, nikoliv skrytě odstranit při migraci. Integrační test ověří odmítnutí neexistujícího ID a nastavení `updated_by = NULL` po smazání administrátora při zachování překladu.

Jde o plánovanou změnu, nikoliv o aktuální stav databáze: současné schéma má **71 aplikačních tabulek a 113 fyzických FK**. Po dokončení F3-35 se počet tabulek nezmění a počet FK vzroste na 117. Již aplikované historické migrace se neupravují; změna bude provedena novou dopřednou migrací.


## Doménový model prodejních trhů a daňové konfigurace (F6-30)

Následující body shrnují schválený doménový směr a aktuální stav databázové implementace. Tabulky `sales_market` a `sales_market_currency` již fyzicky existují; tržní identita je doplněna také do cen, košíků a objednávek. Tabulky `tax_profile`, `tax_profile_version`, `tax_registration`, `tax_profile_version_registration` a `tax_registration_verification_event` jsou fyzicky implementované; aplikační zápis konceptů a bezpečné čtení metadat se doplňují ve F6-30h.

- Země/prodejní trh a měna musí být oddělené. Vazba trhu na povolené měny bude mnoho-na-mnoho: jeden trh může povolit více měn a stejná měna může být dostupná na více trzích.
- Ceník variant je identifikován kombinací `product_variant_id`, prodejního trhu a měny. Globální výchozí měna byla nahrazena výchozí měnou v rámci konkrétního trhu; historické ceny a identity byly zachovány.
- Daňová konfigurace se váže k trhu prostřednictvím verzovatelného daňového profilu, nikoliv přímo ke kódu měny. Český trh tak může přijímat EUR a nadále používat český výchozí daňový profil.
- Samostatný daňový kontext transakce musí zaznamenat skutečné místo plnění, typ transakce, relevantní status zákazníka/registrace a právně rozhodné datum. Tyto údaje nelze spolehlivě odvodit pouze z měny ani z výchozí země trhu.
- Konfigurační formulář/průvodce bude ukládat daňové třídy, sazby, jejich účinnost a další povinné údaje v podobě vhodné pro ověření a audit. Neúplný nebo nekonzistentní profil nebude možné aktivovat.
- Historické objednávky budou ukládat neměnný snapshot použitého profilu/verze, transakčního daňového kontextu a výsledného rozpadu základu, daně a brutto.
- Relační základ profilů, registrací a objednávkového snapshotu je implementován dopřednými migracemi F6-30. Zbývají validační brány, publikace a úplné administrační workflow; historická migrace `2026-11-04-200000-init.sql` se neupravuje.

Po dopředných migracích F6-30d-01/02/04, F6-30f-02, F6-30e-04, F6-30h-06, F6-30e-03e, F6-30e-03f, F6-30h-04 a F6-12 obsahuje aktuální inventář **78 aplikačních tabulek a 124 fyzických FK** po 42 strukturálních migracích. Všech šest obchodních tabulek má povinný `sales_market_id NOT NULL` a složený FK na povolenou kombinaci trhu a měny. Čtyři cenové tabulky používají unikátní klíče rozšířené o trh a měnu.


## F6-27b – historická dostupnost a referenční cena

Migrace \`2026-12-09-090000-product-variant-availability-history.sql\` zakládá append-only tabulku \`product_variant_availability_history\` s FK na variantu a baseline pro existující varianty v okamžiku migrace. Migrace \`2026-12-09-100000-product-variant-availability-events.sql\` doplňuje triggery pro vložení varianty a změnu stavu produktu. Baseline se nikdy nepovažuje za důkaz dostupnosti před časem migrace.

Historické body dostupnosti nelze aktualizovat ani odstranit. Pricing čte historické ceny variant a zákaznických voleb včetně posledního bodu před začátkem referenčního okna; kalkulátor sloučí časovou osu cen a dostupnosti. Netto složky bez historického daňového výsledku zůstávají na ručním posouzení. CI ověřilo 81 tabulek, 131 FK a 161 PHPT testů (1 záměrný skip); lokální migrace a \`check.bat\` čekají na potvrzení.

## Historie revizí

- **2.49 · 9. 12. 2026:** Inventář aktualizován na 116 migrací (50 structures, 7 basic-data, 59 dummy-data), 81 tabulek a 131 FK. Doplněna append-only historie veřejné dostupnosti variant a F6-27b reference-price read model; CI `48289834080` prošlo, lokální ověření čeká.
- **2.44 · 6. 12. 2026:** F6-12 přidává append-only `option_value_price_history`, auditní FK autora variantní historie a role `pricing_viewer` / `pricing_manager`. Demo ceny jsou ověřeny pro 15 variant a dvě zákaznické volby v CZK/EUR. Inventář 101 SQL souborů (42 structures, 5 basic-data, 54 dummy-data), 78 aplikačních tabulek, 124 fyzických FK a 137 PHPT; CI `47626481121` a lokální migrace, `check.bat` i prohlížeč potvrzeny.
- **2.43 · 5. 12. 2026:** F6-08d/e: doplněna migrace klasifikace zákaznických voleb a CS/EN systémové překlady. Inventář 97 SQL souborů (41 structures, 4 basic-data, 52 dummy-data), 77 aplikačních tabulek, 119 fyzických FK a 132 PHPT; CI `47501048631` prošlo. Lokální migrace a `check.bat` čekají na potvrzení.
- **2.42 · 5. 12. 2026:** F6-30h-04 přidává šest tabulek a šest FK pro typovaný katalog jurisdikcí, režimů a verzovaných pravidel scénářů. Inventář: 95 SQL souborů (40 structures, 4 basic-data, 51 dummy-data), 77 aplikačních tabulek, 119 fyzických FK a 132 PHPT. CI `47498802037` a lokální migrace/`check.bat` uživatelem potvrzeny. Právní konfigurace nejsou seedovány bez odborného ověření.
- **2.41 · 4. 12. 2026:** F6-30e-03f přidává auditovaný dávkový HMAC reindex, FK vazbu poslední reindex události a ochranu triggerem; inventář 94 SQL souborů (39 structures, 4 basic-data, 51 dummy-data), 71 aplikačních tabulek, 113 FK a 131 PHPT. CI run `47375040991` a lokální migrace/`check.bat` uživatelem potvrzeny.
- **2.40 · 4. 12. 2026:** přidána migrace `2026-12-04-180000-tax-registration-identifier-access-audit.sql` a systémová role `tax_identifier_revealer`; inventář 92 SQL souborů (37 structures, 4 basic-data, 51 dummy-data), 70 aplikačních tabulek a 111 fyzických FK. CI run `47364884572` prošel (130 PHPT, migrace, PHPStan, CS-Fixer, Deptrac).
- **2.39 · 4. 12. 2026:** přidán seed `2026-12-04-170000-seed-tax-registration-assignment-ui.sql`; inventář 90 SQL souborů (36 structures, 3 basic-data, 51 dummy-data). Schéma zůstává na 69 aplikačních tabulkách a 109 fyzických FK. CI run `47344335477` prošel (129 PHPT, PHPStan, CS-Fixer, Deptrac); lokální migrace a `check.bat` čekají na uživatele.

- **2.36 · 4. 12. 2026:** inventář synchronizován se skutečným repozitářem: 85 SQL souborů (35 structures, 2 basic-data, 48 dummy-data), 124 PHPT testů, 68 aplikačních tabulek a 105 fyzických FK. Doplněna migrace F6-30h-02 pro unikátní scénář daňového profilu na trhu a opraveny zastaralé popisy, které uváděly profilové tabulky jako návrh.

- **2.34 · 4. 12. 2026:** F6-30e-04 přidal pět daňových tabulek a devět FK. Inventář: 82 SQL souborů (32 structures, 2 basic-data, 48 dummy-data), 119 PHPT testů, 68 aplikačních tabulek a 105 fyzických FK. CI následně odhalilo a opravilo zastaralé allowlisty a pevné počty ve schématových testech.
- **2.35 · 4. 12. 2026:** dopředná migrace sjednotila autora publikace daňového profilu na `tax_profile_version.admin_user_id` podle konvence FK; původní hodnoty zůstávají zachovány. Schématový test nyní ověřuje standardní pojmenování bez výjimky.
- **2.33 · 4. 12. 2026:** inventář po přidání F6-30e-03c: 81 SQL migračních souborů (31 structures, 2 basic-data, 48 dummy-data), 118 PHPT testů, 63 aplikačních tabulek a 96 fyzických FK. Key provider nemění databázové schéma.

- **2.32 · 3. 12. 2026:** aktuální inventář po F6-30f a F6-30e bezpečnostních testech: 81 SQL migračních souborů (31 structures, 2 basic-data, 48 dummy-data), 118 PHPT testů, 63 aplikačních tabulek a 96 fyzických FK. Kryptografický základ registrací zatím nepřidává DB tabulky ani migrace.

- **2.31 · 3. 12. 2026:** F6-30f-02 přidal hlavičkový daňový snapshot a tabulku `shop_order_tax_component` se dvěma složenými FK na zdrojové položky/úpravy. CI run `47090704564` ověřil migraci na aplikační i migrační DB, 114 PHPT, PHPStan, CS-Fixer a Deptrac. Inventář: 81 SQL (31 structures, 2 basic-data, 48 dummy-data), 114 PHPT, 63 aplikačních tabulek a 96 fyzických FK. Lokální aplikace migrace uživatelem ještě čeká.
- **2.30 · 3. 12. 2026:** F6-30d uzavřeno. Nová strukturální migrace vynucuje `sales_market_id NOT NULL` v šesti obchodních tabulkách a tržně/měnové unikátní klíče ve čtyřech cenových tabulkách. CI, lokální migrace a `check.bat` potvrzeny. Inventář: 80 SQL (30 structures, 2 basic-data, 48 dummy-data), 113 PHPT, 62 tabulek a 93 FK.

- **2.15 · 2. 12. 2026:** doplněn požadavek samostatných ceníků pro kombinaci prodejního trhu a měny a migrace globální výchozí měny na nastavení trhu.

- **2.14 · 2. 12. 2026:** doplněn schválený návrhový směr pro prodejní trhy, více měn na trhu, daňové profily a transakční daňový kontext; výslovně odlišeno od aktuálně migrovaného schématu.


## 12. Cílové schéma prodejních trhů a cen (F6-30)

Následující body jsou cílové požadavky, nikoliv aktuálně migrované tabulky:

- Globální katalog `currency` a katalog ISO 4217 se znovu použijí. Vazební entita trhu a měny určí povolené měny a právě jednu výchozí měnu každého aktivního trhu.
- `SalesMarket` vlastní zemi a obchodní identitu; `TaxProfile` a jeho verze nejsou odvozovány z měny.
- Cenové záznamy variant, historie cen a zákaznické příplatky/slevy musí být jednoznačné pro trh i měnu. Stávající klíče bez trhu jsou nedostatečné a budou nahrazeny pouze dopřednou migrací.
- Košík a objednávka již uchovávají trh a složený FK na povolenou měnu. Objednávka nyní zachycuje neměnný daňový kontext a výsledek; tabulka `shop_order_tax_component` uchovává rozpad základu, daně a brutto po daňových složkách.
- Migrační návrh musí zachovat existující ceny a historické objednávky beze změny. Žádné historické SQL migrace se neupravují.


## 13. Relační návrh F6-30b – implementační stav

`sales_market` a `sales_market_currency` jsou fyzicky implementované tabulky Market. `tax_profile`, `tax_profile_version`, `tax_registration`, `tax_profile_version_registration` a `tax_registration_verification_event` jsou implementované entity Tax. Existující `currency` a `iso4217_currency` zůstávají globálním katalogem. Vazba trhu a měny je M:N; unikátní kombinace `(sales_market_id, currency_code)` a nejvýše jeden výchozí záznam na trh jsou fyzicky vynuceny. Alespoň jednu výchozí měnu aktivního trhu ověří transakční aplikační služba před aktivací.

Cenové tabulky `variant_price`, `variant_price_history`, `option_value_price` a `shipping_method_price` mají povinný `sales_market_id NOT NULL` a složený FK na povolenou měnu trhu. Stejnou povinnou tržní identitu mají `cart` a `shop_order`. Legacy řádky byly explicitně přiřazeny k CZ. Unikátní klíče cenových tabulek rozlišují položku × trh × měnu (u historie také `effective_at`). Objednávkové daňové snapshoty a rozpad daně budou řešeny samostatně v F6-30f. Historická data se nesmí přepočítat a historické migrace se nesmí upravovat.


## 10. F6-30b – audit tržního a cenového modelu (historický návrh, implementováno)

F6-30b potvrzuje pravidlo jeden trh = jedna země pro první verzi; country_code ale není globálně unikátní. Jeden trh může mít více povolených měn a právě jednu výchozí měnu z nich. Výchozí měna je vlastností vazby trhu a měny, nikoliv globálního katalogu currency.

`sales_market` a `sales_market_currency` jsou fyzicky implementované. Daňové profilové a registrační entity jsou implementované a jejich aktuální stav je popsán v oddílu 11 a 13. Aktivní trh musí mít právě jednu výchozí měnu; databázový generated UNIQUE key již zajišťuje nejvýše jednu, alespoň jednu ověří transakční aplikační služba při aktivaci. Verze daňového profilu budou po publikaci neměnné a překryvy účinnosti se budou kontrolovat transakčně.

Audit cenových tabulek doplnil do rozsahu také shipping_method_price (vlastník Shipping), vedle variant_price, variant_price_history a option_value_price (vlastník Pricing). Cílové unikátní klíče všech těchto cenových záznamů budou jednoznačné pro trh × měnu; jejich složené FK a tržní sloupce již existují, zatímco tržní unikátní klíče budou vynuceny po zavedení Market contextu. Historie zachová původní trh. Současné schéma nemá samostatnou tabulku cen platebních metod ani kupónů/promocí; poplatky a slevy se promítají do shop_order_adjustment.

tax_rate zůstává otevřeným bodem F6-30e: dnešní klíč země × daňová třída nemusí sám o sobě vystihnout profil, registraci a zvláštní režim. Stejně tak se nesmí odhadovat země existujících dat podle měny. Tržní tabulky, legacy backfill i daňové profilové migrace jsou implementovány dopřednými migracemi F6-30d a F6-30e. Historické migrace se neupravují.


## 11. F6-30b – registrace a verzování daňových profilů (implementační stav)

Implementovaný model používá `tax_profile` jako logickou konfiguraci trhu a `tax_profile_version` jako verzovanou revizi. Verze má `version_no`, stav, `is_enabled` a `effective_from`; konec účinnosti se neukládá, ale odvozuje se od začátku následující publikované verze stejného profilu. Tím se nemění historické verze při plánování dalšího období. Draft není použitelný pro výpočet. Různé scénáře stejného trhu mohou mít souběžnou účinnost; pro jeden scénář existuje na trhu právě jeden profil. TaxContext musí scénář vybrat explicitně.

`tax_registration` odděluje schéma registrace, zemi vydání, identifikátor, vlastní interval platnosti a stav ověření. Země vydání nemusí být zemí trhu; například profil cílového francouzského trhu může odkazovat na OSS registraci vydanou Německem. Vazební `tax_profile_version_registration` dovolí N:M vztah a eviduje účel použití registrace. TaxContext musí konkrétní registraci vybrat jednoznačně a ověřit její platnost a požadovaný stav. Samotná vazba není právním potvrzením použitelnosti registrace.

Stávající `tax_rate` zůstává beze změny. Jeho vazba na režim, registraci a verzi profilu se doplní v dalších krocích F6-30; země × daňová třída sama o sobě nestačí. Registrační identifikátory se normalizují podle schématu a země, ukládají se pouze šifrovaně a nesmějí se zapisovat do běžných logů. Profilové tabulky a jejich databázové ochrany jsou implementované migracemi F6-30e; bezpečný read model a tvorba konceptů se implementují ve F6-30h.
## F6-30b – kardinality a uchování daňové historie (návrh, bez migrace)

Uživatel potvrdil dlouhodobé uchování kompletní historie. Cílové kardinality: Market 1:N MarketCurrency; Market 1:N TaxProfile; TaxProfile 1:N TaxProfileVersion; TaxProfileVersion N:M TaxRegistration přes TaxProfileVersionRegistration; TaxRegistration 1:N TaxRegistrationVerification.

- sales_market_currency má složený PK/UNIQUE (sales_market_id, currency_code); ceny, košíky a objednávky odkazují na povolenou kombinaci složeným FK.
- Nejvýše jedna výchozí měna na trh vynutí UNIQUE generated key; právě jednu pro aktivní trh ověří transakční aplikační služba.
- Profil má UNIQUE (sales_market_id, code); verze UNIQUE (tax_profile_id, version_no) a (tax_profile_id, effective_from).
- Publikovaná verze a její registrační vazby jsou neměnné; další změna se zapisuje novou verzí. Konec starší účinnosti se odvodí od začátku následující publikované verze.
- Ověřovací historie v `tax_registration_verification_event` je append-only; aktuální stav registrace je projekce v `tax_registration`.
- Historické vazby a snapshoty používají ON DELETE RESTRICT; žádné kaskádové mazání daňové historie.
- Objednávkový snapshot uchová kopii rozhodných vstupů, registrace a ověřovací události, sazby a rozpad základu/DPH/brutto. Samotný FK na profilovou verzi nestačí.

Profilové a registrační entity jsou implementované. `tax_profile` má UNIQUE `(sales_market_id, code)` i `(sales_market_id, scenario_code)`; druhý klíč zajišťuje jediný profil daného scénáře na trhu. `tax_profile_version` má UNIQUE `(tax_profile_id, version_no)` a generovaný `published_effective_from` s unikátností v rámci profilu. Ověřovací historie je v append-only tabulce `tax_registration_verification_event`. `tax_rate` zůstává otevřené pro další propojení s režimem a pravidly. Podrobnosti jsou v ADR-0002.


## F6-30b – přesné integritní invarianty (aktuální schéma)

Následující body shrnují fyzicky aplikované databázové ochrany:

- `sales_market_currency` má složený PK `(sales_market_id, currency_code)`, FK na `sales_market` a `currency` s RESTRICT a CHECK pro `is_default`. STORED generated `default_market_id` + UNIQUE vynucuje nejvýše jednu výchozí měnu na trh; právě jednu pro aktivní trh ověří transakční služba.
- `tax_profile` má UNIQUE `(sales_market_id, code)` a `(sales_market_id, scenario_code)`; `tax_profile_version` má UNIQUE `(tax_profile_id, version_no)` a `(tax_profile_id, published_effective_from)`. Draft může mít NULL účinnost; publikace vyžaduje datum, auditní čas a autora.
- Publikované verze a jejich registrační vazby jsou neměnné. Databázové triggery odmítají UPDATE/DELETE publikované verze a změny podřízených vazeb po publikaci. Ověřovací události registrací jsou append-only.
- `tax_registration_verification_event` má FK na registraci s RESTRICT a časový index `(tax_registration_id, recorded_at, id)`. Historie je append-only; aktuální projekce stavu zůstává na `tax_registration`.
- Cenové tabulky, košík a objednávka používají povinný `sales_market_id NOT NULL` a složený FK `(sales_market_id, currency)` na povolenou měnu trhu. Všech šest tabulek má odpovídající levý indexový prefix.
- Historické vazby a snapshoty nepoužijí ON DELETE CASCADE. Administrátorské identity použité jako auditní autor jsou chráněny vazbou RESTRICT; účty se deaktivují/anonymizují, nikoliv fyzicky mažou.

MySQL 8.4 podporuje indexování STORED generated columns a UNIQUE index povoluje více NULL hodnot; tento mechanismus proto vynutí nejvýše jednu výchozí měnu. CHECK ani UNIQUE samy nevynutí existenci právě jedné výchozí měny pro aktivní trh ani nepřekryv časových intervalů napříč řádky. Tyto invarianty musí být ověřeny v transakci při aktivaci/publikaci.

**Aktuální fyzické aplikační schéma obsahuje 80 tabulek / 130 FK.** Tržní i daňové profilové tabulky jsou implementované. Registrační identifikátory jsou chráněny šifrováním a HMAC blind indexem; vazby registrací jsou povoleny jen pro koncepty a publikované verze jsou neměnné.


## F6-30c – implementované cenové klíče podle trhu × měna

| Tabulka | Cílový unikátní klíč | Tržní vazba |
|---|---|---|
| `variant_price` | `(product_variant_id, sales_market_id, currency)` | FK `(sales_market_id, currency)` |
| `variant_price_history` | `(product_variant_id, sales_market_id, currency, effective_at)` | FK `(sales_market_id, currency)`; historie append-only |
| `option_value_price` | `(product_option_value_id, sales_market_id, currency)` | FK `(sales_market_id, currency)` |
| `shipping_method_price` | `(shipping_method_id, sales_market_id, currency)` | FK `(sales_market_id, currency)`; vlastník Shipping |

Existující sloupec `currency` se ponechá. Složený FK odkazuje na `sales_market_currency(sales_market_id, currency_code)`; podřízená tabulka dostane vlastní index s levým prefixem `(sales_market_id, currency)`. Staré samostatné FK na `currency` se odstraní až po ověření nového složeného FK. Původní ID a částky se zachovají; záporné `option_value_price.delta_minor` zůstává povolené.

`cart` a `shop_order` mají povinný `sales_market_id NOT NULL` a stejný složený FK trhu a měny. Změna trhu/měny košíku vyžaduje úplné nové přecenění; umístěná objednávka má trh a měnu neměnné. Neexistující samostatný ceník platebních metod ani kupónů se nepředjímá.

Tento model je implementován dopřednými migracemi F6-30d-02 a F6-30d-04. Po auditu aplikačních zápisů a testovacích fixture jsou tržní sloupce povinné a cenové unikátní klíče rozlišují trh i měnu.


## F6-30d – zjištění a provedení legacy backfillu

Kontrola seedů zjistila, že první dvě demo objednávky mají v JSON adresním snapshotu pouze jméno bez `country_code`; další dvě mají `country_code = 'CZ'`. Všechny čtyři pevně identifikované demo objednávky byly přiřazeny k CZ podle identity demo fixture. EUR objednávka zůstává na českém trhu. Ceny variant, historie, zákaznických voleb i dopravy v CZK i EUR byly přiřazeny CZ. Jakákoliv další objednávka bez explicitního trhu zastaví migrační proceduru; měna se nikdy nepoužije jako odhad trhu.

F6-30d-01 vytvořil trhy CZ/DE a jejich povolené měny. F6-30d-02a doplnil `sales_market_id` a složené FK do cen, košíku a objednávky; F6-30d-02b provedl explicitní backfill. F6-30d-03 zavedl Market context read API, zapojil Pricing čtení a opravil nalezené kopírovací zápisy. F6-30d-04 vynutil NOT NULL a tržní unikátní klíče. Historické částky, měny, ID a časové body zůstaly beze změny.


## F6-30d – schválené počáteční trhy a backfill

Počáteční trhy: CZ s výchozí CZK a povolenou EUR; DE s výchozí EUR. ISO katalog již obsahuje obě měny. Všechny dosavadní variantové ceny, cenová historie, příplatky zákaznických voleb a ceny dopravy (včetně EUR) byly přiřazeny CZ. DE nedostal kopie těchto cen.

Čtyři známé demo objednávky `2026-000001` až `2026-000004` byly explicitně mapovány na CZ podle identity demo fixture a `is_demo = 1`. První dvě mají neúplný JSON adresní snapshot bez země. Další nezmapovaná objednávka způsobí selhání migrace. Legacy košíky byly přiřazeny CZ, protože vznikly v dosavadní jediné české storefront konfiguraci. Měna se nikdy nepoužívá k odhadu trhu.

Migrace F6-30d-01/02 založily trhy, doplnily tržní FK a provedly explicitní backfill; F6-30d-04 následně vynutil NOT NULL a tržní unikátní klíče. Všechna historická ID, částky, měny a časové body zůstaly beze změny. DE je založen, ale není automaticky aktivován k prodeji.
