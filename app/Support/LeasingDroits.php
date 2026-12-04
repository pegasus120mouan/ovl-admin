<?php

namespace App\Support;

final class LeasingDroits
{
    /** @var array<string, string> */
    public const LABELS = [
        'dashboard' => 'Tableau de bord',
        'livreurs' => 'Liste des livreurs',
        'livreurs_creer' => 'Créer / modifier un livreur',
        'motos' => 'Liste des motos',
        'motos_creer' => 'Créer / modifier une moto',
        'contrats' => 'Contrats',
        'contrats_creer' => 'Créer un contrat / louer',
        'gerants' => 'Liste des gérants',
        'gerants_creer' => 'Créer un gérant',
        'finances' => 'Gestion des finances',
        'depenses' => 'Dépenses moto',
        'depenses_creer' => 'Créer / annuler une dépense',
    ];

    /** @var list<string> */
    public const GROUPES = [
        'Vue d\'ensemble' => ['dashboard', 'finances'],
        'Parc & contrats' => ['livreurs', 'livreurs_creer', 'motos', 'motos_creer', 'contrats', 'contrats_creer'],
        'Organisation' => ['gerants', 'gerants_creer', 'depenses', 'depenses_creer'],
    ];

    /**
     * @return array<string, bool>
     */
    public static function tousActifs(): array
    {
        $droits = [];
        foreach (array_keys(self::LABELS) as $cle) {
            $droits[$cle] = true;
        }

        return $droits;
    }

    /**
     * Droits par défaut pour un manager classique.
     *
     * @return array<string, bool>
     */
    public static function defautManager(): array
    {
        return [
            'dashboard' => true,
            'livreurs' => true,
            'livreurs_creer' => true,
            'motos' => true,
            'motos_creer' => true,
            'contrats' => true,
            'contrats_creer' => true,
            'gerants' => false,
            'gerants_creer' => false,
            'finances' => false,
            'depenses' => true,
            'depenses_creer' => true,
        ];
    }

    /**
     * @param  array<string, mixed>|null  $stockes
     * @return array<string, bool>
     */
    public static function normaliser(?array $stockes, bool $estAdmin = false): array
    {
        if ($estAdmin) {
            return self::tousActifs();
        }

        $base = self::defautManager();
        if (! is_array($stockes)) {
            return $base;
        }

        foreach (array_keys(self::LABELS) as $cle) {
            if (array_key_exists($cle, $stockes)) {
                $base[$cle] = filter_var($stockes[$cle], FILTER_VALIDATE_BOOLEAN);
            }
        }

        return $base;
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, bool>
     */
    public static function depuisFormulaire(array $input): array
    {
        $droits = [];
        foreach (array_keys(self::LABELS) as $cle) {
            $droits[$cle] = ! empty($input[$cle]);
        }

        return $droits;
    }

    /**
     * @param  array<string, bool>  $droits
     */
    public static function compterActifs(array $droits): int
    {
        return count(array_filter($droits));
    }
}
