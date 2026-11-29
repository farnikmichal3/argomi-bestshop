-- ArgoMi BestShop · F5-40 · Product template administration messages (cs/en)
-- Idempotent seed; existing system and customized translations remain unchanged.

SET NAMES utf8mb4;

INSERT INTO catalog_message_translation
    (message_key, locale, message_text, source, is_customized, default_hash, is_outdated)
VALUES
    ('products.templates.title', 'cs', 'Produktové šablony', 'core', 0, NULL, 0),
    ('products.templates.title', 'en', 'Product templates', 'core', 0, NULL, 0),
    ('products.templates.description', 'cs', 'Znovupoužitelné koncepty produktů pro rychlé založení dalších produktů.', 'core', 0, NULL, 0),
    ('products.templates.description', 'en', 'Reusable product drafts for quickly creating additional products.', 'core', 0, NULL, 0),
    ('products.templates.empty', 'cs', 'Zatím nemáte žádné produktové šablony. Otevřete koncept produktu a označte jej jako šablonu.', 'core', 0, NULL, 0),
    ('products.templates.empty', 'en', 'There are no product templates yet. Open a product draft and mark it as a template.', 'core', 0, NULL, 0),
    ('products.templates.actions', 'cs', 'Akce', 'core', 0, NULL, 0),
    ('products.templates.actions', 'en', 'Actions', 'core', 0, NULL, 0),
    ('products.templates.action.mark', 'cs', 'Označit jako šablonu', 'core', 0, NULL, 0),
    ('products.templates.action.mark', 'en', 'Mark as template', 'core', 0, NULL, 0),
    ('products.templates.action.remove', 'cs', 'Odebrat šablonu', 'core', 0, NULL, 0),
    ('products.templates.action.remove', 'en', 'Remove template', 'core', 0, NULL, 0),
    ('products.templates.action.create', 'cs', 'Vytvořit z šablony', 'core', 0, NULL, 0),
    ('products.templates.action.create', 'en', 'Create from template', 'core', 0, NULL, 0),
    ('products.templates.confirm', 'cs', 'Potvrdit', 'core', 0, NULL, 0),
    ('products.templates.confirm', 'en', 'Confirm', 'core', 0, NULL, 0),
    ('products.templates.mark.description', 'cs', 'Tento koncept bude označen jako šablona. Jeho původní data se nezmění a nebude možné jej archivovat, dokud označení neodeberete.', 'core', 0, NULL, 0),
    ('products.templates.mark.description', 'en', 'This draft will be marked as a template. Its original data will remain unchanged and it cannot be archived until the template marker is removed.', 'core', 0, NULL, 0),
    ('products.templates.remove.description', 'cs', 'Odebere se pouze označení šablony. Původní koncept produktu zůstane beze změny.', 'core', 0, NULL, 0),
    ('products.templates.remove.description', 'en', 'Only the template marker will be removed. The original product draft will remain unchanged.', 'core', 0, NULL, 0),
    ('products.templates.create.description', 'cs', 'Vznikne nový koncept s novými ID, kódem a SKU. Přenesou se katalogová struktura, překlady, kategorie, atributy, varianty a zákaznické volby. Ceny, obrázky, EAN a skladové množství se nepřenášejí.', 'core', 0, NULL, 0),
    ('products.templates.create.description', 'en', 'A new draft with new IDs, code, and SKUs will be created. Catalog structure, translations, categories, attributes, variants, and customer options are copied. Prices, images, EANs, and stock quantities are not copied.', 'core', 0, NULL, 0),
    ('products.templates.mark.success', 'cs', 'Produkt byl označen jako šablona.', 'core', 0, NULL, 0),
    ('products.templates.mark.success', 'en', 'The product was marked as a template.', 'core', 0, NULL, 0),
    ('products.templates.remove.success', 'cs', 'Označení produktové šablony bylo odebráno.', 'core', 0, NULL, 0),
    ('products.templates.remove.success', 'en', 'The product template marker was removed.', 'core', 0, NULL, 0),
    ('products.templates.create.success', 'cs', 'Nový koncept produktu byl vytvořen z šablony.', 'core', 0, NULL, 0),
    ('products.templates.create.success', 'en', 'A new product draft was created from the template.', 'core', 0, NULL, 0),
    ('products.templates.error.invalid', 'cs', 'Operaci nelze provést. Ověřte stav produktu a jeho označení šablony.', 'core', 0, NULL, 0),
    ('products.templates.error.invalid', 'en', 'The operation cannot be completed. Check the product status and its template marker.', 'core', 0, NULL, 0)
ON DUPLICATE KEY UPDATE
    id = id;
