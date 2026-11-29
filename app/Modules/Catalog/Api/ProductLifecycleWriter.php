<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Api;

/** Veřejné operace životního cyklu produktu a opakovaně použitelných šablon. */
interface ProductLifecycleWriter
{
    /** Nevratně archivuje produkt a databáze deaktivuje jeho aktivní varianty. */
    public function archive(int $productId): void;

    /** Vytvoří nový koncept z archivovaného produktu včetně jeho obchodního nastavení. */
    public function createCopyFromArchived(int $productId): int;

    /** Označí existující koncept jako znovupoužitelnou produktovou šablonu. */
    public function markAsTemplate(int $productId): void;

    /** Odebere označení šablony; původní produkt zůstane beze změny. */
    public function removeTemplate(int $productId): void;

    /** Vytvoří nový koncept ze šablony bez cen, obrázků, EAN a skladových množství. */
    public function createCopyFromTemplate(int $productId): int;
}
