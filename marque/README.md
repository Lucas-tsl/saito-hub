# Marque Saito

Identité « Assemblage » : deux pièces identiques s'emboîtent pour former le S, comme un assemblage de menuiserie japonaise. Le module et la boutique.

## Logo

| Fichier (`logo/`) | Usage |
|---|---|
| `logo-couleur` | Fond blanc ou Papier |
| `logo-fond-sombre` | Fond Sapin |
| `logo-noir`, `logo-blanc` | Une seule couleur |
| `symbole-*` | Le S seul : avatar, favicon, menu (`symbole-blanc`) |

Garder autour du logo un vide d'au moins la moitié de la hauteur du S. Ne pas changer les couleurs des deux pièces ni fermer l'espace entre elles.

## Couleurs

| Nom | Valeur | Rôle |
|---|---|---|
| Sapin | `#0B3D2E` | Fonds, titres |
| Feuillage | `#0B5D43` | Première pièce du S, liens et accents d'interface |
| Pousse | `#2FB57C` | Deuxième pièce du S, aplats (pas de texte blanc dessus) |
| Bois clair | `#F0C987` | Détail des icônes |
| Papier | `#F1F6F1` | Fonds clairs |

## Typographie

Funnel Display (Google Fonts, licence OFL) : 700 pour les titres, 400 pour le texte. Dans les SVG, les textes sont déjà vectorisés.

## Icônes et bannières

`modules/<module>/icon.svg` et `banner.svg` sont les sources. Exports attendus :

- **WordPress.org** (`.wordpress-org/assets/`) : `icon-128x128.png`, `icon-256x256.png`, `banner-772x250.png`, `banner-1544x500.png`.
- **PrestaShop** : `logo.png` à la racine du module ; 57 × 57 px pour la fiche Addons.
- **GitHub** : bannière en tête du README, depuis `.wordpress-org/assets/` (WordPress) ou `.github/banner.png` (PrestaShop, hors du zip du module).
- **Menus** : `hub/assets/` (WordPress) et `prestashop/saitohub/` (PrestaShop), recopiés dans chaque extension par `bin/`.
