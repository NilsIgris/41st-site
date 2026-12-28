# 41st Légion d'Élite

Site de la 41st Légion d'Élite (Nexus Community, Clone Wars RP) : effectif, organigramme, documents, promotions et médailles. Connexion par matricule, droits selon le grade et le poste, plus des sets de permissions.

Il faut PHP 8.0 ou plus récent (`pdo_mysql`, `mbstring`, `fileinfo`) et une base MySQL 5.7+ ou MariaDB 10.3+. Rien à compiler.

## Installation

1. Crée une base MySQL dans le panneau de l'hébergeur. Une base existante convient : les tables ont leur propre préfixe.
2. Importe ce dépôt dans le dossier web (`www`, `public_html`, ou un sous-dossier).
3. Ouvre `https://ton-site/install.php` et remplis la page. Ajoute le fichier `donnees-privees.json`, gardé hors du dépôt.
4. Vérifie que `https://ton-site/app/seed.php` et `https://ton-site/.git/config` répondent 403 ou 404.
5. Les membres créent leur compte depuis la page de connexion et choisissent leur mot de passe. Le compte n'ouvre aucune page tant qu'un administrateur ne l'a pas relié à une fiche dans **Administration, Comptes**. Vérifie l'identité de la personne avant : n'importe qui peut saisir un matricule.

Le bouton **Créer les comptes manquants** reste disponible pour préparer des accès avec des mots de passe provisoires, affichés une seule fois.

L'installateur se verrouille dès que le site est configuré. Installe le site juste après l'import, pour que personne ne le fasse à ta place.

Active le HTTPS chez l'hébergeur, puis retire les `#` des deux dernières lignes de `.htaccess` pour l'imposer.

## Mises à jour

Pousse sur GitHub, puis relance l'import chez l'hébergeur. Si la base est plus ancienne que les fichiers, le site la met à jour tout seul à la première visite. Fais un export phpMyAdmin avant. L'effectif, les comptes et les documents sont en base : le dépôt ne les modifie pas.

L'installateur range les réglages et les fichiers déposés dans `41st-donnees`, à côté du dossier web, quand l'hébergeur le permet. Sinon ils vont dans `app/config.php` et `stockage/`. Dans ce second cas, vérifie que l'import **met à jour** le dossier sans l'effacer, sinon ces fichiers seraient perdus.

## Ce qui ne va jamais sur GitHub

`donnees-privees.json` (Steam ID, blâmes, blacklist), `app/config.php` (mot de passe de la base), le contenu de `stockage/` et les exports SQL. Le fichier `.gitignore` les exclut déjà.

## Droits

Le **grade** donne le niveau, le **poste** donne la section ou la compagnie concernée. Un changement agit à la page suivante.

| Niveau | Droits |
| --- | --- |
| Compte inscrit, pas encore relié | Aucun accès. |
| Homme du rang (CT à CPL-C) | Lecture seule. |
| Sous-officier (SGT à S-LTN) | Voit la blacklist. Propose promotions et médailles. Responsable de groupe, adjoint et chef ajoutent des documents dans leur spécialité. Chef et adjoint promeuvent jusqu'à CPL-C dans leur section. Le chef décerne la 3e classe et les deux premiers rubans. |
| Officier (LTN à MJR) | Ajoute, modifie et supprime les documents de son périmètre. Promeut en dessous de son grade. Voit le tableau de bord et les blâmes. Officier de compagnie : 2e et 3e classes, affectations dans ses sections sauf chef de section. |
| Officier supérieur (V-CMD, CMD, CC) et Staff | Administrateurs : tout. |
| Jedi (GNL, CMDJ) | Promeuvent dans toute la légion sans dépasser le grade du poste (art. 17). Proposent le reste. |
| ARC, à partir de sous-officier | Observations sur les documents (art. 16). |

Les **personnages RP** (Gree, Luminara Unduli) sont des rôles joués par des membres de l'effectif. Ils n'ont ni fiche, ni compte, ni droits. Ils se gèrent en bas de la page Effectif.

Le niveau d'un grade se règle dans **Administration, Grades**. Le rôle Staff se donne dans **Administration, Comptes**.

### Sets de permissions

Un set **ajoute** des droits à un membre sans changer son grade. Il ne retire jamais un droit de base. Seuls les administrateurs créent les sets et les donnent, dans **Administration, Permissions** ou sur la fiche du membre.

- **Administrateur** est fourni : accès complet, comme un officier supérieur. Il ne se modifie pas et ne se supprime pas.
- Les autres sets se composent en cochant des permissions. Un membre peut en avoir plusieurs. Modifier un set agit tout de suite sur tous ses membres.
- Personne ne change ses propres permissions, et le site refuse de perdre son dernier administrateur.
- « Gérer l'effectif » ne permet pas de changer un grade, ni de modifier sa propre fiche ou celle d'un administrateur.
- Un membre qui quitte la légion perd ses sets.

## Sauvegarde

Garde la base (export phpMyAdmin) et le dossier `41st-donnees`, ou `stockage/` et `app/config.php`.

## En cas de problème

- **« Le site a rencontré un problème »** : le détail est dans le journal d'erreurs PHP, sur une ligne qui commence par `[41st]`.
- **Erreur 500 dès l'ouverture** : l'hébergeur refuse peut-être `Options -Indexes` dans `.htaccess`. Retire cette ligne.
- **Fichier trop lourd** : augmente `upload_max_filesize` et `post_max_size`.
- **Plus aucun administrateur** : dans phpMyAdmin, table `l41_comptes`, passe `staff` à 1 sur un compte qui fonctionne.
- **Serveur Nginx** : les `.htaccess` n'y ont pas d'effet. Ajoute `location ~ /(app|stockage|\.git)/ { deny all; }`.
