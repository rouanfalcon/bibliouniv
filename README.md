# BiblioUniv

Site web de gestion de la bibliothèque de la faculté : catalogue en ligne, réservations, emprunts et espace bibliothécaire.

## Vidéo de démonstration

À COMPLÉTER : lien YouTube

## Membres du groupe

| N° | Nom | Prénom | Groupe |
|----|-----|--------|--------|
| 1 | STEILA |Noureddine | G1 |
| 2 | | | |
| 3 | | | |

## Technologies

- HTML5, CSS3 personnalisé (sans framework), JavaScript (Fetch API)
- PHP 8.1 ou plus, sessions, PDO
- MySQL / MariaDB
- Chart.js 4 pour les graphiques (inclus dans `assets/js/`, licence MIT)

## Installation avec XAMPP

1. Copier le dossier `bibliouniv` dans `C:\xampp\htdocs\`.
2. Démarrer **Apache** et **MySQL** dans le panneau de contrôle XAMPP.
3. Ouvrir `http://localhost/phpmyadmin`, puis **Importer** le fichier `database/database.sql`. La base `bibliouniv` est créée automatiquement.
4. Vérifier les paramètres dans `includes/config.php` :
   - `DB_USER` et `DB_PASS` : `root` et mot de passe vide par défaut dans XAMPP ;
   - `BASE_URL` : `/bibliouniv`, à changer si le dossier porte un autre nom.
5. Ouvrir `http://localhost/bibliouniv/`.

Réimporter `database.sql` efface les données et remet celles de test.

## Identifiants de test

| Compte | E-mail | Mot de passe | Situation |
|--------|--------|--------------|-----------|
| Administrateur | admin@bibliouniv.test | Admin@2026 | |
| Étudiante | lina.test@bibliouniv.test | Etudiant@2026 | Aucun emprunt : peut réserver |
| Étudiante | amina.test@bibliouniv.test | Etudiant@2026 | 1 livre en retard |
| Étudiant | yacine.test@bibliouniv.test | Etudiant@2026 | 1 livre en retard |
| Étudiante | sara.test@bibliouniv.test | Etudiant@2026 | Limite de 3 atteinte |
| Étudiant | karim.test@bibliouniv.test | Etudiant@2026 | 1 emprunt et 1 réservation |
| Étudiant | nadir.test@bibliouniv.test | Etudiant@2026 | Compte désactivé |

## Fonctionnalités réalisées

### Visiteur

- Page d'accueil avec horaires et 6 derniers livres ajoutés
- Catalogue en cartes, recherche dynamique, filtres et pagination (9 livres par page)
- Fiche détaillée d'un livre
- Inscription validée en JavaScript et en PHP, connexion, déconnexion
- Formulaire de contact

### Étudiant

- Tableau de bord avec alerte en cas de retard
- Réservation d'un livre et annulation tant qu'elle est en attente
- Emprunts en cours, retards en rouge et historique
- Modification du profil et du mot de passe

### Administrateur

- Tableau de bord avec statistiques et 2 graphiques
- Gestion des catégories et des livres, avec upload de la couverture (JPG/PNG, 2 Mo maximum)
- Recherche, activation et désactivation des étudiants
- Validation ou refus des réservations
- Enregistrement des retours et liste des retards
- Lecture des messages

### Bonus

- Export des emprunts en CSV
- Notification des retards à l'ouverture de l'espace étudiant

## Règles métier

- 3 emprunts et réservations actifs maximum par étudiant
- Impossible de réserver un livre déjà réservé ou emprunté par le même étudiant
- Réservation refusée si l'étudiant a un retard
- Durée d'emprunt : 14 jours
- Le stock diminue à la validation d'une réservation et augmente au retour
- Un livre déjà réservé ou emprunté ne peut pas être supprimé, pour conserver l'historique

## Scripts AJAX (réponses en JSON)

| Script | Rôle |
|--------|------|
| `rechercher_livres.php` | Recherche dynamique, filtres et pagination |
| `verifier_unicite.php` | Vérification de l'e-mail et du matricule à l'inscription |
| `envoyer_message.php` | Envoi du formulaire de contact |
| `reserver_livre.php` | Réservation d'un livre |
| `annuler_reservation.php` | Annulation d'une réservation |
| `supprimer_livre.php` | Suppression d'un livre |
| `supprimer_categorie.php` | Suppression d'une catégorie |
| `traiter_reservation.php` | Validation ou refus d'une réservation |
| `enregistrer_retour.php` | Enregistrement d'un retour |
| `changer_compte.php` | Activation ou désactivation d'un compte |
| `marquer_lu.php` | Message marqué comme lu |

## Sécurité

- Requêtes préparées avec PDO pour toutes les données saisies
- Mots de passe hachés avec `password_hash()` et vérifiés avec `password_verify()`
- Affichages échappés avec `htmlspecialchars()`
- Session et rôle vérifiés sur chaque page protégée et chaque script AJAX protégé
- Jeton CSRF sur les formulaires et les actions
- Contrôle du contenu réel des images et renommage aléatoire

## Structure

```
bibliouniv/
├── index.php, catalogue.php, livre.php, contact.php
├── auth/        connexion, inscription, déconnexion
├── etudiant/    tableau de bord, emprunts, profil
├── admin/       gestion de la bibliothèque
├── ajax/        scripts PHP renvoyant du JSON
├── includes/    configuration, connexion PDO, fonctions, en-tête, pied de page
├── assets/      css/, js/, uploads/
├── database/    database.sql
└── README.md
```
