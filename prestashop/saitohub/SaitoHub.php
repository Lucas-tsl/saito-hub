<?php
/**
 * Saito Hub pour PrestaShop : menu « Saito » du back-office, commun aux
 * modules Saito (équivalent du menu Saito des plugins WordPress).
 *
 * Personnaliser > Saito
 *   - Tableau de bord : les modules Saito, installés ou non ;
 *   - un ou plusieurs onglets par module installé, ajoutés par le module ;
 *   - Documentation : code source, téléchargement, journal des versions.
 *
 * Les onglets communs (Saito, Tableau de bord, Documentation) appartiennent
 * à l'un des modules Saito installés. Quand il est désinstallé ou désactivé,
 * un autre module Saito actif les reprend (PrestaShop supprime ou masque les
 * onglets d'un module avec lui) ; sans autre module, ils partent avec lui.
 *
 * Utilisation dans un module (voir le README du dépôt saito-hub) :
 *   install()   : $hub = saito_hub(); $hub::install($this, ['AdminSaitoCache' => ['fr' => 'Saito Cache', 'en' => 'Saito Cache']]);
 *   uninstall() : $hub = saito_hub(); $hub::uninstall($this);  (AVANT parent::uninstall())
 *   enable()    : parent::enable() puis $hub::enable($this);
 *   disable()   : $hub::disable($this); puis parent::disable();
 *   hookDisplayBackOfficeHeader() : $hub = saito_hub(); return $hub::backOfficeHeader();
 *   getContent() : $hub = saito_hub(); return $output . $hub::supportLink();
 *   hookActionAdminMenuTabsModifier($params) : $hub = saito_hub(); $hub::menuTabs($params['tabs']);
 *
 * @author    Troteseil Lucas
 * @license   https://opensource.org/licenses/MIT MIT (voir saitohub/LICENSE)
 */

if (!defined('_PS_VERSION_')) {
    exit;
}

class SaitoHub_1_0_7
{
    const VERSION = '1.0.7';

    /** Page Buy Me a Coffee de l'auteur. */
    const SUPPORT_URL = 'https://buymeacoffee.com/lucastsl';

    /** Onglet « Saito » du menu, dans la section Personnaliser. */
    const MENU = 'AdminSaito';
    const DASHBOARD = 'AdminSaitoDashboard';
    const DOCS = 'AdminSaitoDocs';
    const SECTION = 'IMPROVE';

    /**
     * Modules Saito pour PrestaShop, dans l'ordre d'affichage.
     *
     * @return array nom technique => informations
     */
    public static function catalog()
    {
        return [
            'navi' => [
                'name' => 'Saito Navi',
                'description' => 'Bouton flottant : consentement cookies (Google Consent Mode v2), accessibilité, ajout au panier sticky, stories vidéo et mini-panier.',
                'github' => 'https://github.com/Lucas-tsl/saito-navi-prestashop',
                'docs' => 'https://lucas-troteseil.fr/saito/saito-navi',
                'zip' => 'navi.zip',
            ],
            'saitoaidisclosure' => [
                'name' => 'Saito AI Disclosure',
                'description' => 'Mentions « généré / modifié par IA » sur les produits, images, pages CMS et catégories, icônes officielles de l\'UE, JSON-LD et registre IA.',
                'github' => 'https://github.com/Lucas-tsl/saito-ai-disclosure-prestashop',
                'docs' => 'https://lucas-troteseil.fr/saito/saito-ai-disclosure',
                'zip' => 'saitoaidisclosure.zip',
            ],
            'saitocache' => [
                'name' => 'Saito Cache',
                'description' => 'Cache de pages complet et gratuit : pages catalogue servies en 0,1 s aux visiteurs non connectés au panier vide.',
                'github' => 'https://github.com/Lucas-tsl/saito-cache-prestashop',
                'docs' => 'https://lucas-troteseil.fr/saito/saito-cache',
                'zip' => 'saitocache.zip',
            ],
            'saitotopbar' => [
                'name' => 'Saito Top Bar',
                'description' => 'Barre d\'information défilante en haut de page : note des avis clients et messages promotionnels.',
                'github' => 'https://github.com/Lucas-tsl/saito-topbar-prestashop',
                'zip' => '',
                'docs' => 'https://lucas-troteseil.fr/saito/saito-topbar',
            ],
        ];
    }

    /* ------------------------------------------------------------------
     * Installation et désinstallation (appelées par chaque module)
     * ------------------------------------------------------------------ */

    /**
     * Crée ou complète le menu Saito et ajoute les onglets du module.
     *
     * @param Module $module
     * @param array $tabs Onglets du module : classe => ['fr' => libellé, 'en' => libellé]
     *
     * @return bool
     */
    public static function install(Module $module, array $tabs = [])
    {
        $ok = self::ensureHubTab(self::MENU, self::SECTION, ['fr' => 'Saito', 'en' => 'Saito'], 'extension', $module->name);
        $ok = self::ensureHubTab(self::DASHBOARD, self::MENU, ['fr' => 'Tableau de bord', 'en' => 'Dashboard'], '', $module->name) && $ok;
        $ok = self::ensureHubTab(self::DOCS, self::MENU, ['fr' => 'Documentation', 'en' => 'Documentation'], '', $module->name) && $ok;
        foreach ($tabs as $class => $labels) {
            $ok = self::saveTab($class, self::MENU, (array) $labels, '', $module->name) && $ok;
        }
        // Hooks d'affichage (logo, menu ouvert) : sans effet sur le résultat,
        // pour qu'ils ne fassent jamais échouer une installation ou une mise à jour.
        foreach (['displayBackOfficeHeader', 'actionAdminMenuTabsModifier'] as $hook) {
            if (!$module->isRegisteredInHook($hook)) {
                $module->registerHook($hook);
            }
        }
        self::sortMenu();

        return $ok;
    }

    /**
     * À appeler AVANT parent::uninstall() : PrestaShop supprime ensuite tous
     * les onglets du module. Les onglets communs passent avant cela à un
     * autre module Saito installé, s'il y en a un.
     *
     * @param Module $module
     *
     * @return bool
     */
    public static function uninstall(Module $module)
    {
        $heir = self::heir($module->name, true);
        self::handOver($module->name, '' !== $heir ? $heir : self::heir($module->name, false));

        return true;
    }

    /**
     * À appeler AVANT parent::disable() : PrestaShop masque ensuite les
     * onglets du module. Les onglets communs passent avant cela à un autre
     * module Saito actif, s'il y en a un.
     *
     * @param Module $module
     *
     * @return bool
     */
    public static function disable(Module $module)
    {
        self::handOver($module->name, self::heir($module->name, true));

        return true;
    }

    /**
     * À appeler APRÈS parent::enable() : si le menu Saito a été masqué avec
     * un module désactivé, le module réactivé le reprend.
     *
     * @param Module $module
     *
     * @return bool
     */
    public static function enable(Module $module)
    {
        foreach ([self::MENU, self::DASHBOARD, self::DOCS] as $class) {
            $id = (int) Tab::getIdFromClassName($class);
            if (!$id) {
                continue;
            }
            $tab = new Tab($id);
            if (!$tab->active || !self::canHost($tab->module) || !Module::isEnabled($tab->module)) {
                $tab->module = $module->name;
                $tab->active = 1;
                $tab->save();
            }
        }

        return true;
    }

    /**
     * Premier autre module Saito capable de porter les onglets communs.
     *
     * @param string $exclude Module qui s'en va
     * @param bool $enabled Exiger un module actif
     *
     * @return string Nom technique, ou chaîne vide
     */
    protected static function heir($exclude, $enabled)
    {
        foreach (array_keys(self::catalog()) as $name) {
            if ($name !== $exclude && self::canHost($name) && (!$enabled || Module::isEnabled($name))) {
                return $name;
            }
        }

        return '';
    }

    /**
     * Transfère les onglets communs du module $from au module $to.
     *
     * @param string $from
     * @param string $to
     */
    protected static function handOver($from, $to)
    {
        if ('' === $to) {
            return;
        }
        foreach ([self::MENU, self::DASHBOARD, self::DOCS] as $class) {
            $id = (int) Tab::getIdFromClassName($class);
            if ($id) {
                $tab = new Tab($id);
                if ($tab->module === $from) {
                    $tab->module = $to;
                    $tab->save();
                }
            }
        }
    }

    /**
     * Le module peut-il porter les onglets communs (installé et contrôleurs présents) ?
     *
     * @param string $name
     *
     * @return bool
     */
    protected static function canHost($name)
    {
        return '' !== (string) $name
            && Module::isInstalled($name)
            && is_file(_PS_MODULE_DIR_ . $name . '/controllers/admin/' . self::DASHBOARD . 'Controller.php');
    }

    /**
     * Onglet commun : créé s'il manque, repris si son module n'est plus là
     * ou est désactivé.
     *
     * @return bool
     */
    protected static function ensureHubTab($class, $parent, array $labels, $icon, $owner)
    {
        $id = (int) Tab::getIdFromClassName($class);
        if ($id) {
            $tab = new Tab($id);
            if ($tab->active && self::canHost($tab->module) && Module::isEnabled($tab->module)) {
                return true;
            }
        }

        return self::saveTab($class, $parent, $labels, $icon, $owner);
    }

    /**
     * Crée ou met à jour un onglet.
     *
     * @return bool
     */
    protected static function saveTab($class, $parent, array $labels, $icon, $owner)
    {
        $id = (int) Tab::getIdFromClassName($class);
        $tab = $id ? new Tab($id) : new Tab();
        $tab->class_name = $class;
        $tab->module = $owner;
        $tab->id_parent = (int) Tab::getIdFromClassName($parent);
        $tab->active = 1;
        if ('' !== $icon && property_exists($tab, 'icon')) {
            $tab->icon = $icon;
        }
        $tab->name = [];
        foreach (Language::getLanguages(false) as $lang) {
            $iso = strtolower($lang['iso_code']);
            $tab->name[(int) $lang['id_lang']] = isset($labels[$iso]) ? $labels[$iso] : (isset($labels['en']) ? $labels['en'] : reset($labels));
        }

        return (bool) $tab->save();
    }

    /**
     * Ordre du menu : Tableau de bord, modules dans l'ordre du catalogue, Documentation.
     */
    protected static function sortMenu()
    {
        $menu = (int) Tab::getIdFromClassName(self::MENU);
        if (!$menu) {
            return;
        }
        $rows = Db::getInstance()->executeS(
            'SELECT `id_tab`, `class_name`, `module` FROM `' . _DB_PREFIX_ . 'tab` WHERE `id_parent` = ' . $menu . ' ORDER BY `position`'
        ) ?: [];
        $order = array_flip(array_keys(self::catalog()));
        $keyed = [];
        foreach ($rows as $index => $row) {
            if (self::DASHBOARD === $row['class_name']) {
                $group = 0;
            } elseif (self::DOCS === $row['class_name']) {
                $group = 2;
            } else {
                $group = 1;
            }
            // Groupe, puis module dans l'ordre du catalogue, puis ordre actuel.
            $keyed[] = [$group, isset($order[$row['module']]) ? $order[$row['module']] : 999, $index, (int) $row['id_tab']];
        }
        sort($keyed);
        foreach ($keyed as $position => $key) {
            Db::getInstance()->update('tab', ['position' => (int) $position], '`id_tab` = ' . $key[3]);
        }
    }

    /* ------------------------------------------------------------------
     * Back-office
     * ------------------------------------------------------------------ */

    /**
     * Logo Saito en blanc à la place de l'icône du menu (une seule fois par
     * page), comme les icônes natives du back-office : blanc, bleu quand le
     * menu est actif. L'icône garde la boîte des icônes natives (même police,
     * même taille, donc même alignement avec le libellé) : son texte devient
     * transparent et le logo est peint par-dessus, en masque.
     *
     * @return string
     */
    public static function backOfficeHeader()
    {
        static $done = false;
        if ($done) {
            return '';
        }
        $done = true;
        $logo = 'url("' . self::e(__PS_BASE_URI__ . 'modules/' . basename(dirname(__DIR__)) . '/saitohub/logo-menu.png') . '") center/contain no-repeat';
        $icon = '#subtab-' . self::MENU . ' > a > .material-icons:not(.sub-tabs-arrow)';

        return '<style>' . $icon . '{color:transparent!important;background-color:#fff;-webkit-mask:' . $logo . ';mask:' . $logo . '}'
            . '#subtab-' . self::MENU . '.link-active > a > .material-icons:not(.sub-tabs-arrow){background-color:#25b9d7}</style>';
    }

    /**
     * Hook actionAdminMenuTabsModifier : sur la configuration d'un module
     * Saito (AdminModules&configure=…), le menu Saito reste ouvert et l'onglet
     * du module actif, comme si on était resté dans Saito. Sans cela, le
     * back-office ouvre le menu Modules.
     *
     * @param array $tabs Arbre du menu, modifié sur place
     */
    public static function menuTabs(array &$tabs)
    {
        $module = (string) Tools::getValue('configure');
        if ('AdminModules' !== Tools::getValue('controller') || !isset(self::catalog()[$module])) {
            return;
        }
        $path = self::findPath($tabs, $module);
        if (!$path) {
            return;
        }
        self::clearCurrent($tabs);
        $node = &$tabs;
        foreach ($path as $index) {
            $node[$index]['current'] = true;
            $node[$index]['current_level'] = count($path) - 1;
            $node = &$node[$index]['sub_tabs'];
        }
    }

    /**
     * Chemin (indices) jusqu'au premier onglet propre au module sous le menu Saito.
     *
     * @return int[] Vide si introuvable
     */
    protected static function findPath(array $tabs, $module, array $path = [], $inMenu = false)
    {
        foreach ($tabs as $index => $tab) {
            $here = array_merge($path, [$index]);
            // Les onglets communs (Tableau de bord, Documentation) peuvent appartenir au module : ignorés.
            if ($inMenu && isset($tab['module']) && $tab['module'] === $module
                && !in_array($tab['class_name'], [self::DASHBOARD, self::DOCS], true)) {
                return $here;
            }
            if (!empty($tab['sub_tabs'])) {
                $found = self::findPath($tab['sub_tabs'], $module, $here, $inMenu || self::MENU === $tab['class_name']);
                if ($found) {
                    return $found;
                }
            }
        }

        return [];
    }

    protected static function clearCurrent(array &$tabs)
    {
        foreach ($tabs as &$tab) {
            $tab['current'] = false;
            unset($tab['current_level']);
            if (!empty($tab['sub_tabs'])) {
                self::clearCurrent($tab['sub_tabs']);
            }
        }
        unset($tab);
    }

    /**
     * Téléchargement de la dernière version : zip au nom fixe, sinon page des releases.
     *
     * @param array $info
     *
     * @return string
     */
    protected static function downloadUrl(array $info)
    {
        return '' !== $info['zip'] ? $info['github'] . '/releases/latest/download/' . $info['zip'] : $info['github'] . '/releases/latest';
    }

    /**
     * Lien vers la configuration d'un module.
     *
     * @param string $name
     *
     * @return string
     */
    public static function settingsUrl($name)
    {
        return Context::getContext()->link->getAdminLink('AdminModules', true, [], ['configure' => $name]);
    }

    /**
     * @param string $value
     *
     * @return string
     */
    protected static function e($value)
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }

    /**
     * Texte du hub dans la langue du back-office : anglais si elle est
     * anglaise (en, gb), français sinon. Un module peut embarquer une copie
     * plus ancienne que celle utilisée : les textes voyagent donc avec cette
     * classe et pas dans les traductions du module.
     *
     * @param string $text Texte français
     *
     * @return string
     */
    public static function t($text)
    {
        $context = Context::getContext();
        $iso = isset($context->language->iso_code) ? strtolower($context->language->iso_code) : '';
        $english = self::english();

        return in_array($iso, ['en', 'gb'], true) && isset($english[$text]) ? $english[$text] : $text;
    }

    /**
     * Textes anglais du hub. tests/test-i18n-prestashop.php vérifie qu'il n'en manque aucun.
     *
     * @return array texte français => texte anglais
     */
    public static function english()
    {
        return [
            'Bouton flottant : consentement cookies (Google Consent Mode v2), accessibilité, ajout au panier sticky, stories vidéo et mini-panier.' => 'Floating button: cookie consent (Google Consent Mode v2), accessibility, sticky add to cart, video stories and mini cart.',
            'Mentions « généré / modifié par IA » sur les produits, images, pages CMS et catégories, icônes officielles de l\'UE, JSON-LD et registre IA.' => '“AI-generated / modified” notices on products, images, CMS pages and categories, official EU icons, JSON-LD and AI register.',
            'Cache de pages complet et gratuit : pages catalogue servies en 0,1 s aux visiteurs non connectés au panier vide.' => 'Complete, free page cache: catalog pages served in 0.1 s to visitors who are not logged in and have an empty cart.',
            'Barre d\'information défilante en haut de page : note des avis clients et messages promotionnels.' => 'Scrolling information bar at the top of the page: customer review rating and promotional messages.',
            'Saito · Tableau de bord' => 'Saito · Dashboard',
            'Les modules Saito installés sur cette boutique, et ceux qui peuvent l\'être.' => 'The Saito modules installed in this shop, and those that can be.',
            'Actif, version %s' => 'Active, version %s',
            'Installé mais désactivé, version %s' => 'Installed but disabled, version %s',
            'Non installé' => 'Not installed',
            'Réglages' => 'Settings',
            'Offrir un café' => 'Buy me a coffee',
            'Télécharger' => 'Download',
            'Les modules Saito et leur documentation.' => 'The Saito modules and their documentation.',
            'Documentation de %s (nouvel onglet)' => 'Documentation for %s (new tab)',
        ];
    }

    /**
     * Lien « Offrir un café », à ajouter en bas de l'écran de configuration du module.
     *
     * @return string
     */
    public static function supportLink()
    {
        return '<p class="text-center" style="margin-top:8px"><a href="' . self::e(self::SUPPORT_URL) . '" target="_blank" rel="noopener noreferrer">'
            . self::e(self::t('Offrir un café')) . '</a></p>';
    }

    /**
     * En-tête commun des pages du hub.
     *
     * @param string $intro
     *
     * @return string
     */
    protected static function header($intro)
    {
        $logo = __PS_BASE_URI__ . 'modules/' . basename(dirname(__DIR__)) . '/saitohub/logo.png';

        return '<style>.saito-hub-head{display:flex;align-items:center;gap:12px;margin:0 0 16px}.saito-hub-head p{margin:0;font-size:14px}'
            . '.saito-hub-cards{display:flex;flex-wrap:wrap;gap:16px;margin-bottom:16px}.saito-hub-card{flex:1 1 280px;max-width:420px;margin:0;display:flex;flex-direction:column}'
            . '.saito-hub-card.is-active{border-top:3px solid #0b5d43!important}.saito-hub-card .saito-hub-status{font-weight:600}.saito-hub-card .saito-hub-actions{margin-top:auto;margin-bottom:0}.saito-hub-card .saito-hub-actions .btn i{margin-right:4px}</style>'
            . '<div class="saito-hub-head"><img src="' . self::e($logo) . '" alt="" width="40" height="40"><p>' . self::e($intro) . '</p></div>';
    }

    /**
     * Saito > Tableau de bord.
     *
     * @return string
     */
    public static function renderDashboard()
    {
        $html = self::header(self::t('Les modules Saito installés sur cette boutique, et ceux qui peuvent l\'être.')) . '<div class="saito-hub-cards">';
        foreach (self::catalog() as $name => $info) {
            $installed = Module::isInstalled($name);
            $module = $installed ? Module::getInstanceByName($name) : null;
            $active = $module && Module::isEnabled($name);
            if ($module && $active) {
                $status = sprintf(self::t('Actif, version %s'), $module->version);
            } elseif ($module) {
                $status = sprintf(self::t('Installé mais désactivé, version %s'), $module->version);
            } else {
                $status = self::t('Non installé');
            }
            if ($module) {
                $action = '<a class="btn btn-primary" href="' . self::e(self::settingsUrl($name)) . '"><i class="icon-cogs"></i> ' . self::e(self::t('Réglages')) . '</a>'
                    . ' <a class="btn btn-link" href="' . self::e($info['docs']) . '" target="_blank" rel="noopener noreferrer">Documentation</a>';
            } else {
                $action = '<a class="btn btn-default" href="' . self::e(self::downloadUrl($info)) . '" target="_blank" rel="noopener noreferrer"><i class="icon-download"></i> ' . self::e(self::t('Télécharger')) . '</a>'
                    . ' <a class="btn btn-link" href="' . self::e($info['docs']) . '" target="_blank" rel="noopener noreferrer">Documentation</a>';
            }
            $html .= '<div class="panel saito-hub-card' . ($module ? ' is-active' : '') . '">'
                . '<div class="panel-heading">' . self::e($info['name']) . '</div>'
                . '<p class="saito-hub-status">' . self::e($status) . '</p>'
                . '<p>' . self::e(self::t($info['description'])) . '</p>'
                . '<p class="saito-hub-actions">' . $action . '</p></div>';
        }

        return $html . '</div>';
    }

    /**
     * Saito > Documentation.
     *
     * @return string
     */
    public static function renderDocs()
    {
        $html = self::header(self::t('Les modules Saito et leur documentation.'))
            . '<div class="panel"><div class="panel-heading"><i class="icon-book"></i> Documentation</div><table class="table"><thead><tr>'
            . '<th>Module</th><th>Description</th><th class="text-center">Documentation</th></tr></thead><tbody>';
        foreach (self::catalog() as $info) {
            $label = sprintf(self::t('Documentation de %s (nouvel onglet)'), $info['name']);
            $html .= '<tr><td><strong>' . self::e($info['name']) . '</strong></td>'
                . '<td>' . self::e(self::t($info['description'])) . '</td>'
                . '<td class="text-center"><a class="btn btn-default btn-sm" href="' . self::e($info['docs']) . '" target="_blank" rel="noopener noreferrer"'
                . ' title="' . self::e($label) . '" aria-label="' . self::e($label) . '"><i class="icon-book" aria-hidden="true"></i></a></td></tr>';
        }

        return $html . '</tbody></table></div><p class="help-block">Saito Hub ' . self::e(self::VERSION) . ' · Lucas Troteseil</p>';
    }
}
