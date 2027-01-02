<picture>
  <source media="(prefers-color-scheme: dark)" srcset="marque/logo/logo-fond-sombre.svg">
  <img src="marque/logo/logo-couleur.svg" alt="Saito" width="220">
</picture>

# Saito Hub

Menu « Saito » commun aux extensions Saito, pour **WordPress** et pour **PrestaShop** : un seul dépôt, deux dossiers.

| Dossier | Pour | Embarqué dans |
|---|---|---|
| `hub/` | WordPress | chaque plugin Saito (`includes/saito-hub/`) : Navi, FAQ, Calendar Event, Store Locator… |
| `prestashop/` | PrestaShop | chaque module Saito (`saitohub/`) : Saito Navi, Saito AI Disclosure, Saito Cache, Saito Top Bar |

Saito Hub n'est ni un plugin ni un module : il n'a **pas de release ni de zip**. Il est recopié dans chaque
extension (`bin/sync.sh` pour WordPress, `bin/sync-prestashop.sh` pour PrestaShop) et arrive sur les sites
avec elles. Les zips à installer sont ceux des extensions.

## WordPress

- **Saito > Tableau de bord** : les plugins Saito, installés ou non.
- **Un sous-menu par plugin actif**, ajouté par le plugin lui-même.
- **Saito > Documentation** : code source, documentation, Notion, WordPress.org.
- **Extensions** : un lien « Offrir un café » (Buy Me a Coffee) sur la ligne de chaque plugin Saito actif.

### Fonctionnement

Ce n'est pas un plugin : `hub/` est embarqué dans chaque plugin Saito (`includes/saito-hub/`). Chaque copie déclare sa version (`hub/load.php`) ; sur `plugins_loaded`, seule la plus récente est chargée. Le menu existe dès qu'un plugin Saito est actif.

### Mettre à jour

1. Modifier `hub/` ici (les textes en anglais, avec la traduction française de chaque nouveau texte dans `hub/i18n.php`, vérifiée par
   `php tests/test-i18n.php`), et augmenter la version dans `hub/load.php` (`saito_hub_register_version( 'x.y.z', … )`).
2. `bin/sync.sh` recopie `hub/` dans chaque plugin, avec son text domain.
3. Publier une version de **chaque** plugin : le hub le plus récent l'emporte sur un site où plusieurs plugins Saito sont installés.

### Ajouter un plugin Saito

1. L'ajouter au catalogue (`saito_hub_catalog()` dans `hub/hub.php`) et à la liste de `bin/sync.sh`.
2. Dans le plugin : `require_once …/includes/saito-hub/load.php;`, déclarer le plugin via le filtre `saito_hub_plugins` (`version`, `settings_url`, `menu_slugs`), ajouter ses pages avec `add_submenu_page( saito_hub_menu_slug(), … )`, et `require __DIR__ . '/includes/saito-hub/uninstall.php';` dans son `uninstall.php`.

## PrestaShop

`prestashop/` est l'équivalent pour les modules PrestaShop Saito (Saito Navi, Saito AI Disclosure,
Saito Cache, Saito Top Bar). Il ajoute le menu **Personnaliser > Saito** du back-office :

- **Tableau de bord** : les modules Saito, installés ou non, avec leur version, un bouton Réglages ou Télécharger et un lien vers leur page sur lucas-troteseil.fr/saito ;
- **un ou plusieurs onglets par module installé**, ajoutés par le module ;
- **Documentation** : chaque module, sa description et un lien vers sa page sur lucas-troteseil.fr/saito.

### Fonctionnement

- `prestashop/saitohub/` est embarqué dans chaque module (`<module>/saitohub/`), avec les contrôleurs
  communs `AdminSaito`, `AdminSaitoDashboard` et `AdminSaitoDocs` (`<module>/controllers/admin/`).
- Chaque copie déclare sa version (`saito_hub_register()` dans `load.php`) ; `saito_hub()` charge la plus
  récente des copies présentes dans les modules Saito et renvoie le nom de sa classe (`SaitoHub_1_0_7` pour la version 1.0.7).
- Les onglets communs appartiennent à un seul module Saito. PrestaShop supprime les onglets d'un module
  désinstallé et masque ceux d'un module désactivé : avant cela, le hub les transmet à un autre module
  Saito actif. À l'activation ou à l'installation, un module reprend un menu orphelin ou masqué.
- Le logo Saito remplace l'icône du menu (hook `displayBackOfficeHeader`).
- `$hub::supportLink()` renvoie le lien « Offrir un café », que chaque module ajoute en bas de sa configuration (`getContent()`).
- Les textes sont en français dans le code. Sur un back-office en anglais (`en`, `gb`), `t()` les remplace par
  ceux de `english()` : ajouter là la traduction de chaque nouveau texte (`php tests/test-i18n-prestashop.php`).

### Licence

`prestashop/` est sous licence **MIT** (`prestashop/saitohub/LICENSE`, recopié avec le hub), pour pouvoir être
embarqué dans tous les modules Saito quelle que soit leur licence (MIT, GPL, AFL). `hub/` (WordPress) reste
sous GPL-2.0, comme WordPress.

### Mettre à jour

1. Modifier `prestashop/` ici. Pour un changement de comportement, créer une nouvelle classe
   (`SaitoHub_1_1_0`, fichier `SaitoHub.php`) et augmenter la version dans `load.php` :
   deux copies d'une même version ne doivent pas différer.
2. `bin/sync-prestashop.sh` recopie le hub dans chaque module (ou `bin/sync-prestashop.sh saitocache`).
3. Publier une version de **chaque** module.

### Ajouter un module Saito

1. L'ajouter au catalogue (`catalog()` dans `prestashop/saitohub/SaitoHub.php`), à la liste de `load.php`
   et à celle de `bin/sync-prestashop.sh`.
2. Dans le module :

```php
require_once __DIR__ . '/saitohub/load.php';

// install(), après parent::install()
$hub = saito_hub();
$hub::install($this, ['AdminSaitoMonModule' => ['fr' => 'Saito Mon Module', 'en' => 'Saito My Module']]);

// uninstall(), AVANT parent::uninstall()
$hub = saito_hub();
$hub::uninstall($this);

// enable() : parent::enable() puis $hub::enable($this)
// disable() : $hub::disable($this) puis parent::disable()

public function hookDisplayBackOfficeHeader()
{
    $hub = saito_hub();

    return $hub::backOfficeHeader();
}
```

3. Créer `controllers/admin/AdminSaitoMonModuleController.php` (une redirection vers
   `AdminModules&configure=<module>` suffit), et un script `upgrade/upgrade-x.y.z.php` qui appelle
   `$hub::install()` pour les boutiques déjà équipées.
