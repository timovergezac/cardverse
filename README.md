CardVerse – Application Web TCG

#Présentation du projet

CardVerse est une application web permettant aux passionnés de cartes à collectionner (TCG – Trading Card Game) d’explorer, rechercher et sauvegarder leurs cartes favorites.

Ce projet a été réalisé dans le cadre d’un exercice d’évaluation visant à démontrer :

- La conception d’une architecture web cohérente
- L’intégration d’une API publique externe
- La mise en place d’un système d’authentification sécurisé
- La gestion d’une base de données relationnelle
- La structuration d’un projet réel avec planification et budget

---

#API utilisée

## TCGdex – Pokémon TCG API

API officielle :
https://tcgdex.dev

#Architecture Technique

Le projet est structuré selon une séparation claire des responsabilités :

1. Front-End (PHP + HTML + CSS)

Le front-end est généré dynamiquement via PHP.

Fonctionnalités :

- Affichage des cartes sous forme de grille responsive
- Barre de recherche
- Filtres (type, rareté)
- Tri alphabétique
- Pagination
- Page détail carte
- Mode favoris
- Pages Login / Register

Le CSS est séparé dans `style.css`.

---

#2. Back-End (PHP)

Le back-end est responsable de :

- L’appel à l’API TCGdex (via cURL)
- Le traitement des paramètres (recherche, filtres, tri)
- La gestion des sessions utilisateur
- La gestion des favoris
- La sécurisation des accès

#3. Base de données
MySQL

Hypothèse :  
20 jours de développement  
TJM (Taux Journalier Moyen) : 350€

Planning: https://1drv.ms/x/c/34c6ce647e6369e2/IQD-7nSF8qc8Tq9BzDmpDh1VAf2EJEGPy7TwY9z8k6l8bgA?e=ZEynl3

| Tâche | Coût estimé |
|-------|---------------|-------------|
| Conception & Architecture | 700€ |
| Intégration API | 1 400€ |
| Développement UI | 1 400€ |
| Recherche & filtres | 1 050€ |
| Authentification | 1 050€ |
| Système Favoris | 700€ |
| Tests & optimisation | 700€ |
| **Total** | **7 000€** |

