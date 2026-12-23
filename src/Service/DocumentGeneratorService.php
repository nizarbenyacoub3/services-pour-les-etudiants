<?php
declare(strict_types=1);

namespace App\Service;

use App\Repository\DemandeRepository;
use App\Repository\NoteRepository;

/**
 * Generation des documents officiels (PDF) a partir des donnees du dossier :
 *   - attestation de scolarite
 *   - attestation de reussite (moyenne calculee depuis la table note)
 *   - releve de notes et resultats
 *   - convention de stage
 *
 * Le PDF genere est enregistre dans uploads/demandes/{id}/ et rattache a la
 * demande (table document), exactement comme un fichier televerse.
 */
class DocumentGeneratorService
{
    /** Seuil de validation en annees preparatoires (1ere et 2eme annee). */
    public const SEUIL_PREPA = 10.0;

    /** Seuil de validation en cycle ingenieur (3eme, 4eme et 5eme annee). */
    public const SEUIL_CYCLE_INGENIEUR = 12.0;

    private const UNIVERSITE = 'Université Abdelmalek Essaâdi';
    private const ECOLE = 'École Nationale des Sciences Appliquées de Tétouan';
    private const VILLE = 'Tétouan';

    private DemandeRepository $demandes;
    private NoteRepository $notes;
    private string $racineProjet;

    public function __construct(?DemandeRepository $demandes = null, ?NoteRepository $notes = null)
    {
        $this->demandes = $demandes ?? new DemandeRepository();
        $this->notes = $notes ?? new NoteRepository();
        $this->racineProjet = dirname(__DIR__, 2);
    }

    /**
     * @return array{ok: bool, erreur: ?string}
     */
    public function generer(int $demandeId, int $administrateurId): array
    {
        $demande = $this->demandes->trouverDetailPourAdmin($demandeId);

        if ($demande === null) {
            return $this->erreur('Demande introuvable.');
        }

        if ($demande['statut'] !== 'EN_ATTENTE') {
            return $this->erreur('Une demande traitée ne peut plus être modifiée.');
        }

        $infos = $this->informationsParLibelle($demandeId);
        $annee = trim((string) ($infos['Année universitaire'] ?? ''));
        $etudiantId = (int) $demande['etudiant_id'];

        switch ($demande['type_code']) {
            case 'SCOLARITE':
                if ($annee === '') {
                    return $this->erreur('Année universitaire manquante dans la demande.');
                }

                $pdf = $this->pdfScolarite($demande, $annee);
                $nomFichier = 'attestation_scolarite_' . $demande['numero_suivi'] . '.pdf';
                break;

            case 'REUSSITE':
                if ($annee === '') {
                    return $this->erreur('Année universitaire manquante dans la demande.');
                }

                $notes = $this->notes->pourEtudiantAnnee($etudiantId, $annee);

                if ($notes === []) {
                    return $this->erreur('Aucune note enregistrée pour l\'année universitaire ' . $annee . '.');
                }

                $pdf = $this->pdfReussite($demande, $annee, $this->moyenne($notes));
                $nomFichier = 'attestation_reussite_' . $demande['numero_suivi'] . '.pdf';
                break;

            case 'RELEVE':
                $semestre = trim((string) ($infos['Semestre'] ?? ''));

                if ($annee === '' || $semestre === '') {
                    return $this->erreur('Année universitaire ou semestre manquant dans la demande.');
                }

                $notes = $this->notes->pourEtudiantAnneeSemestre($etudiantId, $annee, $semestre);

                if ($notes === []) {
                    return $this->erreur('Aucune note enregistrée pour l\'année ' . $annee . ' (semestre ' . $semestre . ').');
                }

                $pdf = $this->pdfReleve($demande, $annee, $semestre, $notes, $this->moyenne($notes));
                $nomFichier = 'releve_notes_' . $demande['numero_suivi'] . '.pdf';
                break;

            case 'CONVENTION':
                $entreprise = trim((string) ($infos['Entreprise d\'accueil'] ?? ''));
                $debut = trim((string) ($infos['Date de début du stage'] ?? ''));
                $fin = trim((string) ($infos['Date de fin du stage'] ?? ''));

                if ($entreprise === '' || $debut === '' || $fin === '') {
                    return $this->erreur('Informations de stage incomplètes dans la demande.');
                }

                $pdf = $this->pdfConvention($demande, $entreprise, $debut, $fin);
                $nomFichier = 'convention_stage_' . $demande['numero_suivi'] . '.pdf';
                break;

            default:
                return $this->erreur('Type de document non pris en charge.');
        }

        try {
            $contenu = $pdf->Output('S');
            $cheminRelatif = 'uploads/demandes/' . $demandeId . '/' . bin2hex(random_bytes(10)) . '.pdf';
            $destination = $this->racineProjet . '/' . $cheminRelatif;
            $dossier = dirname($destination);

            if (!is_dir($dossier) && !mkdir($dossier, 0775, true) && !is_dir($dossier)) {
                throw new \RuntimeException('Impossible de préparer le dossier de stockage.');
            }

            $ancien = $this->demandes->documentDeLaDemande($demandeId);

            if (file_put_contents($destination, $contenu) === false) {
                throw new \RuntimeException('Impossible d\'écrire le fichier PDF.');
            }

            try {
                $this->demandes->enregistrerDocument(
                    $demandeId,
                    $nomFichier,
                    $cheminRelatif,
                    'application/pdf',
                    strlen($contenu)
                );

                $this->demandes->journaliser(
                    $administrateurId,
                    'GENERATION_DOCUMENT',
                    $demandeId,
                    'Type : ' . $demande['type_document']
                );
            } catch (\Throwable $exception) {
                @unlink($destination);

                throw $exception;
            }

            if ($ancien !== null && ($ancien['chemin_stockage'] ?? '') !== $cheminRelatif) {
                $ancienChemin = $this->cheminAbsolu($ancien['chemin_stockage']);

                if ($ancienChemin !== null) {
                    @unlink($ancienChemin);
                }
            }

            return ['ok' => true, 'erreur' => null];
        } catch (\Throwable $exception) {
            error_log('[document] ' . $exception->getMessage());

            return $this->erreur('La génération du document a échoué. Merci de réessayer.');
        }
    }

    // ------------------------------------------------------------------
    // Mise en page commune
    // ------------------------------------------------------------------

    private function nouveauPdf(string $titre, string $annee, ?string $sousTitre = null): PdfDocument
    {
        $pdf = new PdfDocument('P', 'mm', 'A4');
        $pdf->SetAutoPageBreak(true, 18);
        $pdf->SetMargins(15, 12, 15);
        $pdf->AddPage();

        $this->enTete($pdf, $annee, $titre, $sousTitre);

        return $pdf;
    }

    private function enTete(PdfDocument $pdf, string $annee, string $titre, ?string $sousTitre = null): void
    {
        $pdf->SetTextColor(20, 20, 20);
        $pdf->SetDrawColor(90, 90, 90);
        $pdf->SetLineWidth(0.3);
        $pdf->Rect(15, 12, 180, 21);

        $pdf->SetFont('Helvetica', 'B', 9.5);
        $pdf->SetXY(18, 14);
        $pdf->Cell(100, 5, self::UNIVERSITE);

        $pdf->SetFont('Helvetica', 'B', 9);
        $pdf->SetXY(105, 14);
        $pdf->Cell(87, 5, 'Année universitaire ' . $annee, 0, 0, 'R');

        $pdf->SetFont('Helvetica', 'B', 8.8);
        $pdf->SetXY(18, 21.5);
        $pdf->Cell(125, 5, self::ECOLE);

        $pdf->SetFont('Helvetica', '', 8.5);
        $pdf->SetXY(125, 21.5);
        $pdf->Cell(67, 5, 'Service de scolarité', 0, 0, 'R');

        $pdf->SetFillColor(222, 226, 231);
        $pdf->SetFont('Helvetica', 'B', 13);
        $pdf->SetXY(35, 40);
        $pdf->Cell(140, 10, $titre, 1, 1, 'C', true);

        $y = 55;

        if ($sousTitre !== null && $sousTitre !== '') {
            $pdf->SetFillColor(236, 238, 241);
            $pdf->SetFont('Helvetica', '', 9.5);
            $pdf->SetXY(70, 51.5);
            $pdf->Cell(70, 6, $sousTitre, 1, 1, 'C', true);
            $y = 62;
        }

        $pdf->SetY($y);
        $pdf->SetLineWidth(0.2);
    }

    /**
     * Bloc d'identification de l'etudiant (releve de notes).
     */
    private function blocEtudiant(PdfDocument $pdf, array $demande): void
    {
        $pdf->SetTextColor(20, 20, 20);
        $pdf->SetFont('Helvetica', 'B', 10.5);
        $pdf->Cell(0, 6, $demande['prenom'] . ' ' . $demande['nom'], 0, 1, 'L');

        $pdf->SetFont('Helvetica', '', 9.5);
        $pdf->Cell(90, 5.5, 'N° Étudiant : ' . $demande['numero_apogee'], 0, 0, 'L');
        $pdf->Cell(90, 5.5, 'CNE : ' . ($demande['cne'] ?: '—'), 0, 1, 'L');
        $pdf->Cell(0, 5.5, 'Né(e) le : ' . $this->dateFr($demande['date_naissance'])
            . ' à ' . ($demande['lieu_naissance'] ?: '—'), 0, 1, 'L');

        $pdf->SetFont('Helvetica', 'B', 10);
        $pdf->Cell(0, 6, 'Inscrit(e) en : ' . $this->formation($demande), 0, 1, 'L');
    }

    /**
     * Bloc centre utilise dans les attestations.
     */
    private function blocIdentite(PdfDocument $pdf, array $demande): void
    {
        $pdf->SetTextColor(20, 20, 20);
        $pdf->SetFont('Helvetica', 'B', 12);
        $pdf->Cell(0, 7, $demande['prenom'] . ' ' . $demande['nom'], 0, 1, 'C');

        $pdf->SetFont('Helvetica', '', 10);
        $pdf->Cell(0, 5.5, 'Né(e) le ' . $this->dateFr($demande['date_naissance'])
            . ' à ' . ($demande['lieu_naissance'] ?: '—'), 0, 1, 'C');
        $pdf->Cell(0, 5.5, 'CNE : ' . ($demande['cne'] ?: '—')
            . '  —  N° Étudiant : ' . $demande['numero_apogee']
            . '  —  CIN : ' . $demande['cin'], 0, 1, 'C');

        $pdf->SetFont('Helvetica', 'B', 10.5);
        $pdf->Cell(0, 6.5, $this->formation($demande), 0, 1, 'C');
        $pdf->Ln(4);
    }

    private function paragraphe(PdfDocument $pdf, string $texte, float $hauteur = 5.8): void
    {
        $pdf->SetTextColor(20, 20, 20);
        $pdf->SetFont('Helvetica', '', 10.5);
        $pdf->MultiCell(0, $hauteur, $texte, 0, 'J');
        $pdf->Ln(3);
    }

    private function piedDocument(PdfDocument $pdf, string $mention, bool $avecSignature = true): void
    {
        if ($avecSignature) {
            $this->imagesSignature($pdf, 228);
        }

        $pdf->SetY(252);
        $pdf->SetTextColor(20, 20, 20);
        $pdf->SetFont('Helvetica', '', 9.5);
        $pdf->Cell(0, 5, 'Fait à ' . self::VILLE . ', le ' . date('d/m/Y'), 0, 1, 'L');

        $pdf->SetFont('Helvetica', 'B', 9.5);
        $pdf->SetX(125);
        $pdf->Cell(70, 5, 'Le Directeur', 0, 1, 'R');

        $pdf->Ln(1);
        $pdf->SetX(15);
        $pdf->SetFont('Helvetica', 'I', 7.5);
        $pdf->SetTextColor(100, 100, 100);
        $pdf->MultiCell(180, 4, $mention, 0, 'C');
    }

    /**
     * Cachet de l'ecole et signature du Directeur (images PNG dans public/assets/img).
     */
    private function imagesSignature(PdfDocument $pdf, float $y): void
    {
        $cachet = $this->racineProjet . '/public/assets/img/cachet.png';
        $signature = $this->racineProjet . '/public/assets/img/signature.png';

        if (is_file($cachet)) {
            $pdf->Image($cachet, 99, $y, 30, 30, 'PNG');
        }

        if (is_file($signature)) {
            $pdf->Image($signature, 123, $y + 2, 48, 0, 'PNG');
        }
    }

    // ------------------------------------------------------------------
    // Documents
    // ------------------------------------------------------------------

    private function pdfScolarite(array $demande, string $annee): PdfDocument
    {
        $pdf = $this->nouveauPdf('ATTESTATION DE SCOLARITÉ', $annee);

        $this->paragraphe($pdf, 'Je soussigné, Directeur de l\'École Nationale des Sciences Appliquées de Tétouan, '
            . 'atteste que l\'étudiant(e) :');
        $this->blocIdentite($pdf, $demande);
        $this->paragraphe($pdf, 'est régulièrement inscrit(e) au titre de l\'année universitaire ' . $annee
            . ' en ' . $this->formation($demande) . ' au sein de l\'École Nationale des Sciences Appliquées de Tétouan.');
        $this->paragraphe($pdf, 'En foi de quoi la présente attestation est délivrée à l\'intéressé(e) '
            . 'pour servir et valoir ce que de droit.');

        $this->piedDocument($pdf, 'Cette attestation ne peut être délivrée qu\'en un seul exemplaire.');

        return $pdf;
    }

    private function pdfReussite(array $demande, string $annee, float $moyenne): PdfDocument
    {
        $pdf = $this->nouveauPdf('ATTESTATION DE RÉUSSITE', $annee);

        $this->paragraphe($pdf, 'Je soussigné, Directeur de l\'École Nationale des Sciences Appliquées de Tétouan, '
            . 'atteste que l\'étudiant(e) :');
        $this->blocIdentite($pdf, $demande);
        $this->paragraphe($pdf, 'a suivi régulièrement ses études en ' . $this->formation($demande)
            . ' au titre de l\'année universitaire ' . $annee
            . ' et a obtenu une moyenne générale de ' . $this->formatMoyenne($moyenne) . ' / 20.');

        $seuil = $this->seuilValidation($demande['niveau']);
        $pdf->SetFont('Helvetica', 'B', 11);
        $pdf->SetTextColor(20, 20, 20);
        $pdf->SetFillColor(236, 238, 241);
        $pdf->Cell(0, 8, 'Décision du jury : ' . $this->decision($moyenne, $demande['niveau']), 1, 1, 'C', true);
        $pdf->SetFont('Helvetica', 'I', 8);
        $pdf->SetTextColor(90, 90, 90);
        $pdf->Cell(0, 4.5, 'Seuil de validation appliqué : ' . $this->formatSeuil($seuil) . '/20 ('
            . $this->libelleCycle($demande['niveau']) . ').', 0, 1, 'C');
        $pdf->SetTextColor(20, 20, 20);
        $pdf->Ln(4);

        $this->paragraphe($pdf, 'En foi de quoi la présente attestation est délivrée à l\'intéressé(e) '
            . 'pour servir et valoir ce que de droit.');

        $this->piedDocument($pdf, 'Cette attestation ne peut être délivrée qu\'en un seul exemplaire.');

        return $pdf;
    }

    private function pdfReleve(
        array $demande,
        string $annee,
        string $semestre,
        array $notes,
        float $moyenne
    ): PdfDocument {
        $pdf = $this->nouveauPdf('RELEVÉ DE NOTES ET RÉSULTATS', $annee, 'Semestre ' . $semestre);

        $this->blocEtudiant($pdf, $demande);
        $pdf->Ln(3);

        $colonnes = [
            ['Module', 78, 'L'],
            ['Note/Barème', 28, 'C'],
            ['Résultat', 26, 'C'],
            ['Session', 28, 'C'],
            ['Pts jury', 20, 'C'],
        ];

        $pdf->SetFont('Helvetica', 'B', 8.8);
        $pdf->SetFillColor(230, 232, 235);
        $pdf->SetTextColor(20, 20, 20);

        foreach ($colonnes as $colonne) {
            $pdf->Cell($colonne[1], 8, $colonne[0], 1, 0, $colonne[2], true);
        }
        $pdf->Ln();

        $pdf->SetFont('Helvetica', '', 8.6);
        $seuil = $this->seuilValidation($demande['niveau']);

        foreach ($notes as $note) {
            $valeur = number_format((float) $note['note'], 2, ',', ' ')
                . ' / ' . number_format((float) $note['bareme'], 0, ',', ' ');
            $resultat = (float) $note['note'] >= $seuil ? 'Validé' : 'Non Validé';

            $pdf->Cell(78, 7, ' ' . $note['module'], 1, 0, 'L');
            $pdf->Cell(28, 7, $valeur, 1, 0, 'C');
            $pdf->Cell(26, 7, $resultat, 1, 0, 'C');
            $pdf->Cell(28, 7, $note['session'], 1, 0, 'C');
            $pdf->Cell(20, 7, $note['points_jury'] !== null ? (string) $note['points_jury'] : '—', 1, 0, 'C');
            $pdf->Ln();
        }

        $pdf->Ln(3);
        $pdf->SetFont('Helvetica', 'B', 10);
        $pdf->Cell(105, 7, 'Résultat d\'admission :', 0, 0, 'L');
        $pdf->Cell(40, 7, $this->formatMoyenne($moyenne) . ' / 20', 0, 0, 'L');
        $pdf->Cell(35, 7, $this->decision($moyenne, $demande['niveau']), 0, 1, 'R');

        $pdf->SetFont('Helvetica', 'I', 8);
        $pdf->SetTextColor(90, 90, 90);
        $pdf->Ln(1);
        $pdf->MultiCell(0, 4, 'Moyenne calculée à partir des notes enregistrées dans le dossier de l\'étudiant '
            . '(semestre ' . $semestre . ', année universitaire ' . $annee . '). '
            . 'Seuil de validation : ' . $this->formatSeuil($seuil) . '/20 ('
            . $this->libelleCycle($demande['niveau']) . ').', 0, 'L');

        $this->piedDocument($pdf, 'Avis important : il ne peut être délivré qu\'un seul exemplaire du présent relevé. '
            . 'Aucun duplicata ne sera fourni.');

        return $pdf;
    }

    private function pdfConvention(array $demande, string $entreprise, string $debut, string $fin): PdfDocument
    {
        $pdf = $this->nouveauPdf('CONVENTION DE STAGE', $this->anneeUniversitaireCourante());

        $pdf->SetTextColor(20, 20, 20);

        $pdf->SetFont('Helvetica', 'B', 10.5);
        $pdf->Cell(0, 5.5, 'Entre :', 0, 1);
        $this->paragraphe($pdf, 'L\'École Nationale des Sciences Appliquées de Tétouan, représentée par son Directeur, '
            . 'ci-après désignée « l\'Établissement » ;', 5.2);

        $pdf->SetFont('Helvetica', 'B', 10.5);
        $pdf->Cell(0, 5.5, 'Et :', 0, 1);
        $this->paragraphe($pdf, $entreprise . ', ci-après désignée « l\'Organisme d\'accueil » ;', 5.2);

        $pdf->SetFont('Helvetica', 'B', 10.5);
        $pdf->Cell(0, 5.5, 'Et :', 0, 1);
        $this->paragraphe($pdf, $demande['prenom'] . ' ' . $demande['nom'] . ', étudiant(e) en '
            . $this->formation($demande) . ', N° Étudiant ' . $demande['numero_apogee']
            . ', CNE ' . ($demande['cne'] ?: '—') . ', ci-après désigné(e) « le Stagiaire ».', 5.2);

        $this->article($pdf, 'Article 1 — Objet',
            'Le présent stage s\'inscrit dans le cadre de la formation dispensée à l\'École Nationale des Sciences Appliquées de Tétouan.');
        $this->article($pdf, 'Article 2 — Période du stage',
            'Le stage se déroulera du ' . $this->dateFr($debut) . ' au ' . $this->dateFr($fin)
            . ' au sein de l\'organisme d\'accueil « ' . $entreprise . ' ».');
        $this->article($pdf, 'Article 3 — Encadrement',
            'Le stagiaire sera encadré par un tuteur désigné par l\'Organisme d\'accueil et suivi par un enseignant de l\'Établissement.');
        $this->article($pdf, 'Article 4 — Obligations du stagiaire',
            'Le stagiaire s\'engage à respecter le règlement intérieur de l\'Organisme d\'accueil ainsi que les règles de confidentialité.');

        // Signatures : cachet et signature du Directeur au-dessus de la colonne Etablissement
        $cachet = $this->racineProjet . '/public/assets/img/cachet.png';
        $signature = $this->racineProjet . '/public/assets/img/signature.png';

        if (is_file($cachet)) {
            $pdf->Image($cachet, 153, 196, 24, 24, 'PNG');
        }

        if (is_file($signature)) {
            $pdf->Image($signature, 143, 200, 42, 0, 'PNG');
        }

        $pdf->SetY(-66);
        $pdf->SetFont('Helvetica', 'B', 9.5);
        $pdf->SetTextColor(20, 20, 20);
        $pdf->Cell(60, 5, 'L\'Étudiant(e)', 0, 0, 'C');
        $pdf->Cell(60, 5, 'L\'Organisme d\'accueil', 0, 0, 'C');
        $pdf->Cell(60, 5, 'Pour l\'Établissement', 0, 1, 'C');
        $pdf->SetFont('Helvetica', 'I', 8);
        $pdf->SetTextColor(100, 100, 100);
        $pdf->Cell(60, 5, 'Lu et approuvé', 0, 0, 'C');
        $pdf->Cell(60, 5, 'Cachet et signature', 0, 0, 'C');
        $pdf->Cell(60, 5, 'Le Directeur', 0, 1, 'C');

        $this->piedDocument($pdf, 'Convention à établir en trois exemplaires originaux.', false);

        return $pdf;
    }

    private function article(PdfDocument $pdf, string $titre, string $texte): void
    {
        $pdf->SetTextColor(20, 20, 20);
        $pdf->SetFont('Helvetica', 'B', 10);
        $pdf->Cell(0, 5.5, $titre, 0, 1);
        $pdf->SetFont('Helvetica', '', 9.5);
        $pdf->MultiCell(0, 5, $texte, 0, 'J');
        $pdf->Ln(2);
    }

    // ------------------------------------------------------------------
    // Utilitaires
    // ------------------------------------------------------------------

    private function informationsParLibelle(int $demandeId): array
    {
        $resultat = [];

        foreach ($this->demandes->informationsComplementaires($demandeId) as $information) {
            $resultat[$information['libelle']] = $information['valeur'];
        }

        return $resultat;
    }

    private function moyenne(array $notes): float
    {
        $somme = 0.0;
        $total = 0;

        foreach ($notes as $note) {
            $bareme = (float) $note['bareme'] > 0 ? (float) $note['bareme'] : 20.0;
            $somme += ((float) $note['note'] / $bareme) * 20.0;
            $total++;
        }

        return $total > 0 ? round($somme / $total, 2) : 0.0;
    }

    private function formatMoyenne(float $moyenne): string
    {
        return number_format($moyenne, 2, ',', ' ');
    }

    /**
     * Seuil de validation selon le cycle :
     *  - 1ere et 2eme annee (annees preparatoires) : 10/20 ;
     *  - 3eme, 4eme et 5eme annee (cycle ingenieur) : 12/20.
     */
    public function seuilValidation(?string $niveau): float
    {
        return $this->estAnneePreparatoire($niveau) ? self::SEUIL_PREPA : self::SEUIL_CYCLE_INGENIEUR;
    }

    public function estAnneePreparatoire(?string $niveau): bool
    {
        $niveau = trim((string) $niveau);

        if ($niveau === '') {
            return false;
        }

        if (preg_match('/^(1|2)(ère|ere|ème|eme|e)?\s*ann[ée]e/iu', $niveau)) {
            return true;
        }

        return stripos($niveau, 'préparatoire') !== false || stripos($niveau, 'preparatoire') !== false;
    }

    public function libelleCycle(?string $niveau): string
    {
        return $this->estAnneePreparatoire($niveau) ? 'année préparatoire' : 'cycle ingénieur';
    }

    private function formatSeuil(float $seuil): string
    {
        return number_format($seuil, 0, ',', ' ');
    }

    private function decision(float $moyenne, ?string $niveau = null): string
    {
        return $moyenne >= $this->seuilValidation($niveau) ? 'Admis' : 'Non admis';
    }

    private function formation(array $demande): string
    {
        return trim(($demande['niveau'] ?? '') . ' ' . ($demande['filiere'] ?? ''));
    }

    private function dateFr(?string $date): string
    {
        if ($date === null || $date === '' || $date === '0000-00-00') {
            return '—';
        }

        $horodatage = strtotime($date);

        return $horodatage ? date('d/m/Y', $horodatage) : $date;
    }

    private function anneeUniversitaireCourante(): string
    {
        $annee = (int) date('Y');

        if ((int) date('n') < 9) {
            $annee--;
        }

        return $annee . '-' . ($annee + 1);
    }

    private function cheminAbsolu(string $cheminStockage): ?string
    {
        $cheminStockage = trim($cheminStockage);

        if ($cheminStockage === '') {
            return null;
        }

        $chemin = is_file($cheminStockage)
            ? $cheminStockage
            : $this->racineProjet . '/' . ltrim(str_replace('\\', '/', $cheminStockage), '/');

        $reel = realpath($chemin);
        $base = realpath($this->racineProjet . '/uploads');

        if ($reel === false || !is_file($reel) || $base === false) {
            return null;
        }

        return strpos($reel, $base) === 0 ? $reel : null;
    }

    /**
     * @return array{ok: bool, erreur: string}
     */
    private function erreur(string $message): array
    {
        return ['ok' => false, 'erreur' => $message];
    }
}
