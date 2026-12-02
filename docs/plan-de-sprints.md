# Plan de sprints et organisation Jira

Projet : **Services pour les étudiants** — échéance de présentation : **09/12/2026**.

## 1. Rôles proposés

| Membre | Périmètre principal | Points |
| --- | --- | --- |
| Nizar (chef de projet) | Socle technique, authentification, intégration, coordination | ~19 |
| Abdellah | Base de données, parcours de demande | ~29 |
| Reda | Traitement des demandes, historique et recherche | ~27 |
| Aymen | Suivi, réclamations, notifications email | ~31 |
| Nafisa | UI/UX, tableau de bord, qualité, tests, documentation | ~25 |

## 2. Sprint 1 — Socle + parcours étudiant (02/12 → 05/12)

Objectif : un étudiant peut déposer une demande et obtenir un numéro de suivi.

- E1 — Socle technique et architecture (10 pts)
- E2 — Base de données et référentiels (10 pts)
- E3 — Espace étudiant : demande de document (19 pts)
- E11-1 — Maquettes et charte graphique (3 pts)

**Total : 42 points.**

## 3. Sprint 2 — Administration + livraison (05/12 → 09/12)

Objectif : démontrer le parcours complet (étudiant → administration → notification).

- E4 — Suivi et réclamations étudiant (10 pts)
- E5 — Authentification et sécurité admin (9 pts)
- E6 — Tableau de bord (8 pts)
- E7 — Traitement des demandes (17 pts, priorité sur les 5 premières stories)
- E8-1 — Page historique (3 pts)
- E9-1 et E9-3 — Réclamations admin (5 pts)
- E10 — Notifications email (12 pts)
- E11 — Tests, captures, soutenance (10 pts)

**Total : ~74 points** → à réduire si nécessaire en gardant en priorité les pages exigées pour le rendu
(Espace étudiant, Dashboard, Demande, Historique, Réclamation).

## 4. Définition of Done (à appliquer à chaque story)

- Code poussé sur une branche `feature/...` puis fusionné via Pull Request.
- Fonctionnalité testée manuellement sur la base de démonstration.
- Aucune erreur PHP, requêtes SQL préparées.
- Story déplacée en « Done » sur le tableau Jira uniquement après revue par un autre membre.
