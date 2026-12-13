<?php
declare(strict_types=1);

namespace App\Service;

use App\Repository\DemandeRepository;

/**
 * Suivi public d'une demande (E4 : EF-13 a EF-16, RG-11, RG-12).
 */
class SuiviService
{
    public const LIBELLES_STATUT = [
        'EN_ATTENTE' => 'En attente',
        'ACCEPTEE'   => 'Acceptée',
        'REFUSEE'    => 'Refusée',
    ];

    private DemandeRepository $demandes;

    public function __construct(?DemandeRepository $demandes = null)
    {
        $this->demandes = $demandes ?? new DemandeRepository();
    }

    /**
     * Controle le format du numero de suivi et de l'email.
     *
     * @return array{erreurs: array, donnees: array}
     */
    public function valider(array $saisie): array
    {
        $erreurs = [];

        $numero = strtoupper(trim((string) ($saisie['numero_suivi'] ?? '')));
        $email = strtolower(trim((string) ($saisie['email'] ?? '')));

        if ($numero === '' || $email === '') {
            $erreurs[] = 'Veuillez saisir votre numéro de suivi et votre adresse email.';
        } else {
            if (!preg_match('/^DEM-[0-9]{8}-[0-9]{5}$/', $numero)) {
                $erreurs[] = 'Le numéro de suivi doit être au format DEM-AAAAMMJJ-NNNNN.';
            }

            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $erreurs[] = 'Adresse email invalide.';
            }
        }

        return [
            'erreurs' => $erreurs,
            'donnees' => ['numero_suivi' => $numero, 'email' => $email],
        ];
    }

    /**
     * Retourne uniquement les informations affichables (RG-11) : type, date, statut
     * et motif si la demande est refusee. Null si numero et email ne correspondent pas.
     */
    public function rechercher(string $numeroSuivi, string $email): ?array
    {
        $demande = $this->demandes->trouverPourSuivi($numeroSuivi, $email);

        if ($demande === null) {
            return null;
        }

        return [
            'numero_suivi'    => $demande['numero_suivi'],
            'type_document'   => $demande['type_document'],
            'date_soumission' => $demande['date_soumission'],
            'date_traitement' => $demande['date_traitement'],
            'statut'          => $demande['statut'],
            'statut_libelle'  => self::LIBELLES_STATUT[$demande['statut']] ?? $demande['statut'],
            'motif_refus'     => $demande['statut'] === 'REFUSEE' ? $demande['motif_refus'] : null,
        ];
    }
}
