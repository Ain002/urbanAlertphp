# Suivi d'avancement du binôme

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.

## Identité du binôme

| Champ | Valeur |
|---|---|
| Membre 1 (nom, prénom) | 0vyFrite |
| ETU 1 (numéro étudiant du membre 1) | 4028 |
| Membre 2 (nom, prénom) | Ain002 |
| ETU 2 (numéro étudiant du membre 2) | 3925 |
| Contexte choisi (gargote, papeterie, autre) | service communautaire |
| Nom du projet | UrbanAlert |
| Adresse du dépôt Git | https://github.com/Ain002/urbanAlertphp |

**Légende des statuts :** `À faire` · `En cours`https://github.com/Ain002/urbanAlertphp · `Terminé` · `Bloqué`

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Organisation du binôme | Terminé | 05/12/2026 |
| 2 | Environnement installé | Terminé | 07/12/2026 |
| 3 | Premier « Hello » avec Flight | Terminé | 07/12/2026 |
| 4 | Cahier des charges lu et note de recherche commencée | Terminé | 07/12/2026 |
| 5 | Modèle de données et base SQLite | Terminé | 07/12/2026 |
| 6 | Première entité de bout en bout (clients) | En cours | … |
| 7 | Authentification et rôles | À faire | … |
| 8 | Maquettes et retours visuels | À faire | … |
| 9 | Jalon de fin de séance | À faire | … |

---

## Étape 1 : Organisation du binôme

- [x] Contexte et nom du projet choisis
- [x] Dépôt Git partagé créé, les deux membres y ont accès
- [x] `.gitignore` en place (au minimum `vendor/`)
- [x] Règles de travail écrites (branches, messages de commit)

**Répartition du travail pour cette étape :** 
4028 : `.gitignore` en place
3925 : Dépôt Git
4028 et 3925 : Contexte et règles de travail

**Difficultés rencontrées :** …

---

## Étape 2 : Environnement

- [x] PHP installé (version : 8.1)
- [x] Composer installé (version : 2.2.6)
- [x] Extension `pdo_sqlite` présente (vérifiée avec `php -m`)
- [x] Environnement identique ou comparable chez les deux membres

**Difficultés rencontrées et solutions trouvées :** …

---

## Étape 3 : Premier « Hello » avec Flight

- [x] FlightPHP installé
- [x] Une première route répond dans le navigateur
- [x] Choix de départ : minimal / squelette (barrer la mention inutile)
- [x] Le rôle de chaque dossier ou fichier principal est compris

**Explication, en 3 lignes, du chemin parcouru par une requête (navigateur, route, réponse) :**

…

---

## Étape 4 : Cahier des charges et note de recherche

- [x] Cahier des charges lu par les deux membres
- [x] Rôles et droits de chaque rôle définis (tableau ci-dessous)
- [x] Réponses aux pistes de recherche commencées

**Droits par rôle :**

| Action | Visiteur | Utilisateur | Gestionnaire | Administrateur |
|---|---|---|---|---|
| … | … | … | … | … |

**Pistes de recherche traitées :**

| Piste | Réponse en 3 à 5 lignes | Source consultée |
|---|---|---|
| … | … | … |

---

## Étape 5 : Modèle de données et base SQLite

- [x] Attributs, types, clés et contraintes définis pour chaque entité
- [x] Schéma du modèle dessiné (image ou fichier ajouté au dépôt)
- [x] Fichier `schema.sql` écrit
- [x] Fichier `seed.sql` avec des données de démonstration
- [x] Base SQLite créée à partir des scripts
- [x] Connexion PDO fonctionnelle

**Entités retenues et choix importants (clés, contraintes, suppression logique ou non) :**

…

**Difficultés rencontrées :** …

---

## Étape 6 : Première entité de bout en bout (clients)

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Liste | [x] | 07/12/2026 | 4028 |
| Pagination | [x] | 07/12/2026 | 4028 |
| Détail | [x] | 07/12/2026 | 3925 |
| Page 404 pour un identifiant inexistant | [ ] | … |ETU … |
| Formulaire de création avec validation côté serveur | [x] | 07/10/2026 | 3925 |
| Modification | [x] | 08/12/2026 | 4028 |
| Suppression avec confirmation | [ ] | … | … |

**Choix techniques justifiés (organisation du code, gestion des erreurs, validation) :**

…

---

## Étape 7 : Authentification et rôles

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Inscription | [ ] | … | … |
| Connexion avec mot de passe haché | [ ] | … | … |
| Déconnexion | [ ] | … | … |
| Protection des pages selon le rôle | [ ] | … | … |
| Contrôle des droits sur chaque route | [ ] | … | … |

**Test de sécurité réalisé (exemple : changer l'identifiant dans l'adresse) et résultat :**

…

---

## Étape 8 : Maquettes et retours visuels

- [ ] Croquis ou maquettes des écrans principaux ajoutés au dépôt
- [ ] Messages de succès et d'erreur présents
- [ ] État « liste vide » présent
- [ ] Indicateur de chargement ou retour après une action

**Décisions de design prises (couleurs, polices, composants) :** …

---

## Étape 9 : Jalon de fin de séance

- [ ] Dépôt Git propre, avec un historique de commits lisible
- [ ] `README` expliquant comment installer et lancer le projet
- [ ] Base SQLite créée par script
- [ ] Liste des clients affichée depuis la base

**Adresse du dernier commit : …**

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |ETU
|---|---|---|---|---|
| … | … | … | … | … |

---

## Répartition globale du travail

| Membre | Principales contributions |
|---|---|
| Membre 1 | … |
| Membre 2 | … |

---

## Bilan du binôme

**Points réussis :** …

**Difficultés principales du projet :** …

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** …

**Points à reprendre avec l'enseignant :** …
