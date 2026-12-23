# Workflow — Étudiant

L'étudiant n'a pas de compte : il s'identifie avec les trois informations de son
dossier (adresse email universitaire `@etu.uae.ac.ma`, numéro Apogée, CIN),
vérifiées simultanément dans la base pré-remplie (EF-03, RG-05). Il peut ensuite
suivre sa demande avec son numéro de suivi et déposer une réclamation.

Préconditions : la base des étudiants est pré-remplie (`sql/seed.sql`), le site
est accessible sur `http://localhost:8000`.

## Étape par étape

| # | Écran / URL | Action | Résultat attendu | Règle | Capture |
| --- | --- | --- | --- | --- | --- |
| 1 | Accueil `/` | Aucune (page d'entrée) | Trois accès clairs : Demande, Suivi, Réclamation | EF-01, EF-18 | `etudiant/01-accueil.png` |
| 2 | Demande `/demande` | Affichage du formulaire unique | Champs d'identification (email, Apogée, CIN), choix du type de document (4 types), zone d'informations complémentaires | EF-01, EF-02, EF-05 | `etudiant/02-demande-formulaire.png` |
| 3 | Demande `/demande` | Saisie de l'identité, sélection de « Relevé de notes », année universitaire `2026-2027` (liste déroulante) et semestre `S1` | Les champs complémentaires du relevé s'affichent (année + semestre) | EF-06, RG-02, RG-03 | `etudiant/03-demande-choix-releve.png` |
| 4 | Demande `/demande` | Soumission avec un CIN erroné (`ST000000`) | Message générique « Les informations saisies ne correspondent à aucun étudiant inscrit. », valeurs conservées, aucune demande créée | EF-04, RG-06 | `etudiant/04-demande-erreur-identification.png` |
| 5 | Confirmation `/demande/succes` | Correction du CIN puis « Envoyer la demande » | Demande enregistrée au statut `EN_ATTENTE`, numéro de suivi unique affiché (ex. `DEM-20261223-79312`), email de confirmation journalisé | EF-08 à EF-11, RG-07, RG-09, RG-10 | `etudiant/05-demande-confirmation.png` |
| 6 | Suivi `/suivi` | Saisie du numéro `DEM-20261222-58104` + email de Nada Berrada | Carte de suivi : type de document, date de soumission, statut **En attente**, message d'information | EF-13 à EF-16, RG-11 | `etudiant/06-suivi-en-attente.png` |
| 7 | Suivi `/suivi` | Saisie du numéro `DEM-20261209-23815` + email de Salma Bennani | Statut **Acceptée**, date de traitement, bouton **Télécharger le document** | EF-15, EF-16, EF-36, RG-11 | `etudiant/07-suivi-acceptee.png` |
| 8 | Suivi `/suivi` | Saisie du numéro `DEM-20261212-31902` + email de Hamza Ouazzani | Statut **Refusée**, motif du refus affiché, lien pour déposer une réclamation | EF-16, EF-17, RG-23 | `etudiant/08-suivi-refusee.png` |
| 9 | Réclamation `/reclamation` | Saisie email, numéro de suivi (facultatif), motif « Problème technique », description | Formulaire prêt à être envoyé | EF-18 à EF-20, RG-28, RG-29 | `etudiant/09-reclamation-formulaire.png` |
| 10 | Confirmation `/reclamation/succes` | Envoi de la réclamation | Réclamation enregistrée au statut `EN_ATTENTE` avec référence unique (ex. `REC-20261223-72465`) | EF-21, EF-22, RG-31 | `etudiant/10-reclamation-confirmation.png` |
| 11 | Téléchargement `/suivi/document` | Clic sur « Télécharger le document » depuis le suivi d'une demande acceptée | Le PDF généré (attestation de scolarité de Salma Bennani) est téléchargé ; il est signé et cacheté | EF-36, RG-22 | `etudiant/11-document-telecharge.png` |

## Contrôles effectués

- **Identification** : les trois informations sont vérifiées en même temps ;
  un message générique est renvoyé en cas d'échec (aucune indication du champ
  fautif) et aucune demande n'est créée.
- **Format** : email limité au domaine `@etu.uae.ac.ma`, Apogée sur 8 chiffres,
  CIN au format 2 lettres + 5 ou 6 chiffres.
- **Type de document** : seuls les 4 types actifs de `type_document` sont
  proposés ; les champs complémentaires dépendent du type choisi (année
  universitaire en liste, semestre pour le relevé, entreprise et dates pour la
  convention). La moyenne générale n'est pas saisie par l'étudiant : elle est
  calculée depuis ses notes et la validation applique le seuil du cycle
  (10/20 en années préparatoires, 12/20 en cycle ingénieur).
- **Suivi** : le numéro de suivi et l'email doivent correspondre à la même
  demande ; même message générique dans le cas contraire (RG-12).
- **Document** : téléchargeable uniquement si la demande est **Acceptée** et
  après consultation du suivi dans la même session ; il est également envoyé en
  pièce jointe de l'email d'acceptation.
- **Réclamation** : l'email doit correspondre à un étudiant inscrit ; le numéro
  de suivi est facultatif et rattache la réclamation à la demande lorsqu'il
  correspond.
