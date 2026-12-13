<?php
declare(strict_types=1);

/**
 * Champs complementaires par type de document (EF-06, RG-03).
 *
 * La liste exacte reste a confirmer avec l'administration (point P-02) ;
 * ces valeurs servent de base de travail.
 */

return [
    'SCOLARITE' => [
        'champs' => [
            [
                'nom'         => 'annee_universitaire',
                'libelle'     => 'Année universitaire',
                'type'        => 'text',
                'requis'      => true,
                'placeholder' => '2025-2026',
            ],
        ],
    ],

    'REUSSITE' => [
        'champs' => [
            [
                'nom'         => 'annee_universitaire',
                'libelle'     => 'Année universitaire',
                'type'        => 'text',
                'requis'      => true,
                'placeholder' => '2025-2026',
            ],
            [
                'nom'         => 'moyenne',
                'libelle'     => 'Moyenne générale',
                'type'        => 'number',
                'requis'      => true,
                'min'         => '0',
                'max'         => '20',
                'step'        => '0.01',
                'placeholder' => '14.50',
            ],
        ],
    ],

    'RELEVE' => [
        'champs' => [
            [
                'nom'     => 'semestre',
                'libelle' => 'Semestre',
                'type'    => 'select',
                'requis'  => true,
                'options' => [
                    'S1' => 'Semestre 1',
                    'S2' => 'Semestre 2',
                    'S3' => 'Semestre 3',
                    'S4' => 'Semestre 4',
                    'S5' => 'Semestre 5',
                    'S6' => 'Semestre 6',
                ],
            ],
            [
                'nom'         => 'annee_universitaire',
                'libelle'     => 'Année universitaire',
                'type'        => 'text',
                'requis'      => true,
                'placeholder' => '2025-2026',
            ],
        ],
    ],

    'CONVENTION' => [
        'champs' => [
            [
                'nom'         => 'entreprise',
                'libelle'     => 'Entreprise d\'accueil',
                'type'        => 'text',
                'requis'      => true,
                'placeholder' => 'Nom de l\'entreprise',
            ],
            [
                'nom'     => 'date_debut',
                'libelle' => 'Date de début du stage',
                'type'    => 'date',
                'requis'  => true,
            ],
            [
                'nom'     => 'date_fin',
                'libelle' => 'Date de fin du stage',
                'type'    => 'date',
                'requis'  => true,
            ],
        ],
    ],
];
