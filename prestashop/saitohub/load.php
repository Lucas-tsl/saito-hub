<?php
/**
 * Saito Hub pour PrestaShop : chargeur.
 *
 * Chaque module Saito embarque une copie de ce dossier (saitohub/) et fait
 * require_once de ce fichier. Chaque copie déclare sa version ; saito_hub()
 * renvoie la classe de la copie la plus récente parmi les modules Saito
 * présents sur la boutique. Le menu « Saito » existe ainsi dès qu'un module
 * Saito est installé, sans module supplémentaire.
 *
 * Ne pas modifier dans un module : la source est le dépôt saito-hub
 * (prestashop/, recopié par bin/sync-prestashop.sh).
 *
 * @author    Troteseil Lucas
 * @license   https://opensource.org/licenses/MIT MIT (voir saitohub/LICENSE)
 */

if (!defined('_PS_VERSION_')) {
    exit;
}

if (!function_exists('saito_hub_register')) {
    /**
     * Déclare une copie du hub.
     *
     * @param string $version
     * @param string $class Nom de la classe de cette copie (versionné)
     * @param string $file Fichier qui la définit
     */
    function saito_hub_register($version, $class, $file)
    {
        if (!isset($GLOBALS['saito_hub_copies']) || !is_array($GLOBALS['saito_hub_copies'])) {
            $GLOBALS['saito_hub_copies'] = [];
        }
        if (!isset($GLOBALS['saito_hub_copies'][$version])) {
            $GLOBALS['saito_hub_copies'][$version] = [$class, $file];
        }
    }

    /**
     * Classe du hub le plus récent (appels statiques : $hub = saito_hub(); $hub::install(...)).
     *
     * @return string
     */
    function saito_hub()
    {
        static $scanned = false;
        if (!$scanned) {
            $scanned = true;
            // Modules Saito connus : leurs copies sont comparées même si le
            // module n'est pas chargé dans cette requête.
            foreach (['navi', 'saitoaidisclosure', 'saitocache', 'saitotopbar'] as $name) {
                $file = _PS_MODULE_DIR_ . $name . '/saitohub/load.php';
                if (is_file($file)) {
                    require_once $file;
                }
            }
        }
        $copies = $GLOBALS['saito_hub_copies'];
        uksort($copies, 'version_compare');
        $latest = end($copies);
        if (!class_exists($latest[0], false)) {
            require_once $latest[1];
        }

        return $latest[0];
    }
}

saito_hub_register('1.0.2', 'SaitoHub_1_0_2', __DIR__ . '/SaitoHub.php');
