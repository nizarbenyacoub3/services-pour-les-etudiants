<?php
declare(strict_types=1);

namespace App\Service;

use App\Repository\DemandeRepository;
use App\Repository\EtudiantRepository;
use App\Repository\TypeDocumentRepository;

/**
 * Logique metier du parcours public de demande de document (E3).
 */
class DemandeService
{
    private EtudiantRepository $etudiants;
    private TypeDocumentRepository $types;
    private DemandeRepository $demandes;
    private array $documentsConfig;

    public function __construct(
        ?EtudiantRepository $etudiants = null,
        ?TypeDocumentRepository $types = null,
        ?DemandeRepository $demandes = null
    ) {
        $this->etudiants = $etudiants ?? new EtudiantRepository();
        $this->types = $types ?? new TypeDocumentRepository();
        $this->demandes = $demandes ?? new DemandeRepository();

        /** @var array $documentsConfig */
        $documentsConfig = require dirname(__DIR__, 2) . '/config/documents.php';
        $this->documentsConfig = $documentsConfig;
    }

    /**
     * Controle le format des trois informations d'identification (EF-02, RG-04).
     *
     * @return array{erreurs: array, donnees: array}
     */
    public function validerIdentification(array $saisie): array
    {
        $erreurs = [];

        $email = strtolower(trim((string) ($saisie['email'] ?? '')));
        $apogee = trim((string) ($saisie['numero_apogee'] ?? ''));
        $cin = strtoupper(trim((string) ($saisie['cin'] ?? '')));

        if ($email === '' || $apogee === '' || $cin === '') {
            $erreurs[] = 'Veuillez remplir les trois champs.';
        }

        if ($email !== '' && !preg_match('/^[a-z0-9._%+\-]+@etu\.uae\.ac\.ma$/', $email)) {
            $erreurs[] = 'Adresse email invalide : utilisez votre adresse @etu.uae.ac.ma.';
        }

        if ($apogee !== '' && !preg_match('/^[0-9]{8}$/', $apogee)) {
            $erreurs[] = 'Le numéro Apogée doit contenir 8 chiffres.';
        }

        if ($cin !== '' && !preg_match('/^[A-Z]{2}[0-9]{5,6}$/', $cin)) {
            $erreurs[] = 'Le CIN doit être au format 2 lettres suivies de 5 chiffres (ex. AB12345).';
        }

        return [
            'erreurs' => $erreurs,
            'donnees' => [
                'email'         => $email,
                'numero_apogee' => $apogee,
                'cin'           => $cin,
            ],
        ];
    }

    /**
     * Verifie que le triplet correspond a un etudiant (EF-03, EF-04, RG-05, RG-06).
     *
     * @param array $donnees email, numero_apogee, cin (deja normalises)
     */
    public function trouverEtudiant(array $donnees): ?array
    {
        return $this->etudiants->trouverParIdentifiants(
            $donnees['email'],
            $donnees['numero_apogee'],
            $donnees['cin']
        );
    }

    public function etudiantParId(int $id): ?array
    {
        return $this->etudiants->trouverParId($id);
    }

    public function typesDocuments(): array
    {
        return $this->types->actifs();
    }

    public function typeDocument(int $id): ?array
    {
        return $this->types->trouverParId($id);
    }

    /**
     * Champs complementaires prevus pour un type de document.
     */
    public function champsPourType(string $code): array
    {
        return $this->documentsConfig[$code]['champs'] ?? [];
    }

    /**
     * Valide les champs complementaires et prepare les lignes a enregistrer (RG-03).
     *
     * @return array{erreurs: array, informations: array}
     */
    public function validerInformations(string $code, array $saisie): array
    {
        $erreurs = [];
        $informations = [];
        $valeurs = [];

        foreach ($this->champsPourType($code) as $champ) {
            $valeur = trim((string) ($saisie[$champ['nom']] ?? ''));

            if ($champ['requis'] && $valeur === '') {
                $erreurs[] = 'Le champ « ' . $champ['libelle'] . ' » est obligatoire.';
                continue;
            }

            if ($valeur === '') {
                continue;
            }

            switch ($champ['type']) {
                case 'number':
                    if (!is_numeric($valeur)) {
                        $erreurs[] = 'Le champ « ' . $champ['libelle'] . ' » doit être un nombre.';
                    } elseif (isset($champ['min'], $champ['max'])
                        && ((float) $valeur < (float) $champ['min'] || (float) $valeur > (float) $champ['max'])) {
                        $erreurs[] = 'Le champ « ' . $champ['libelle'] . ' » doit être compris entre '
                            . $champ['min'] . ' et ' . $champ['max'] . '.';
                    }
                    break;

                case 'date':
                    $date = \DateTime::createFromFormat('Y-m-d', $valeur);
                    if (!$date || $date->format('Y-m-d') !== $valeur) {
                        $erreurs[] = 'Le champ « ' . $champ['libelle'] . ' » doit être une date valide.';
                    }
                    break;

                case 'select':
                    if (!array_key_exists($valeur, $champ['options'] ?? [])) {
                        $erreurs[] = 'La valeur du champ « ' . $champ['libelle'] . ' » est invalide.';
                    }
                    break;

                default:
                    if (strlen($valeur) > 255) {
                        $erreurs[] = 'Le champ « ' . $champ['libelle'] . ' » est trop long.';
                    }
            }

            $valeurs[$champ['nom']] = $valeur;
            $informations[] = ['libelle' => $champ['libelle'], 'valeur' => $valeur];
        }

        if ($code === 'CONVENTION'
            && !empty($valeurs['date_debut'])
            && !empty($valeurs['date_fin'])
            && $valeurs['date_fin'] < $valeurs['date_debut']) {
            $erreurs[] = 'La date de fin du stage doit être postérieure à la date de début.';
        }

        return ['erreurs' => $erreurs, 'informations' => $informations];
    }

    /**
     * Genere un numero de suivi non sequentiel : DEM-AAAAMMJJ-NNNNN (EF-10, RG-09, RG-13).
     */
    public function genererNumeroSuivi(): string
    {
        for ($tentative = 0; $tentative < 10; $tentative++) {
            $numero = 'DEM-' . date('Ymd') . '-' . str_pad(
                (string) random_int(0, 99999),
                5,
                '0',
                STR_PAD_LEFT
            );

            if (!$this->demandes->numeroSuiviExiste($numero)) {
                return $numero;
            }
        }

        throw new \RuntimeException('Impossible de générer un numero de suivi unique.');
    }

    /**
     * Enregistre la demande et retourne le numero de suivi (EF-08, EF-09).
     */
    public function enregistrerDemande(int $etudiantId, array $type, array $informations): string
    {
        $numeroSuivi = $this->genererNumeroSuivi();

        $demandeId = $this->demandes->creer(
            [
                'etudiant_id'      => $etudiantId,
                'type_document_id' => (int) $type['id'],
                'numero_suivi'     => $numeroSuivi,
            ],
            $informations
        );

        // Email de confirmation avec le numero de suivi (EF-12, RG-10).
        // Un echec d'envoi est journalise mais n'annule pas la demande (ENF-08).
        (new NotificationService())->confirmationSoumission($demandeId);

        return $numeroSuivi;
    }
}
