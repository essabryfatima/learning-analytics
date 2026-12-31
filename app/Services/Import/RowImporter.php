<?php

namespace App\Services\Import;

use App\Models\User;

/** Règles propres à un type de fichier. Une instance par import. */
abstract class RowImporter
{
    public function __construct(protected readonly User $user, protected readonly ImportDirectory $directory) {}

    /** @return array<string, bool> colonne => obligatoire */
    abstract public static function columns(): array;

    /** @return list<list<string>> lignes d'exemple du modèle à télécharger */
    abstract public static function examples(): array;

    abstract public function table(): string;

    /** @return list<string> colonnes identifiant un enregistrement */
    abstract public function uniqueBy(): array;

    /**
     * Valide une ligne et la traduit en colonnes de base. Le résultat n'est utilisé
     * que si le parseur n'a relevé aucune erreur.
     */
    abstract public function map(RowParser $row): array;

    public function tracksBatch(): bool
    {
        return true;
    }
}
