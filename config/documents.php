<?php
declare(strict_types=1);

/**
 * Champs complementaires par type de document (EF-06, RG-03).
 *
 * L'annee universitaire est choisie dans une liste (2019-2020 a 2026-2027).
 * La moyenne generale n'est plus saisie par l'etudiant : elle est calculee
 * a partir des notes enregistrees dans la table `note`.
 */

$annees = [];

for ($annee = 2019; $annee <= 2026; $annee++) {
    $libelle = $annee . '-' . ($annee + 1);
    $annees[$libelle] = $libelle;
}

$champAnnee = [
    'nom'     => 'annee_universitaire',
    'libelle' => 'Année universitaire',
    'type'    => 'select',
    'requis'  => true,
    'options' => $annees,
];

return [
    'SCOLARITE' => [
        'champs' => [$champAnnee],
    ],

    'REUSSITE' => [
        'champs' => [$champAnnee],
    ],

    'RELEVE' => [
        'champs' => [
            $champAnnee,
            [
                'nom'     => 'semestre',
                'libelle' => 'Semestre',
                'type'    => 'select',
                'requis'  => true,
                'options' => [
                    'S1'  => 'Semestre 1',
                    'S2'  => 'Semestre 2',
                    'S3'  => 'Semestre 3',
                    'S4'  => 'Semestre 4',
                    'S5'  => 'Semestre 5',
                    'S6'  => 'Semestre 6',
                    'S7'  => 'Semestre 7',
                    'S8'  => 'Semestre 8',
                    'S9'  => 'Semestre 9',
                    'S10' => 'Semestre 10',
                ],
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
