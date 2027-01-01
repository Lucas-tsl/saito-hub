<?php
/**
 * Traduction anglaise du hub PrestaShop : php tests/test-i18n-prestashop.php
 */
define('_PS_VERSION_', '8.1.0');
define('_PS_MODULE_DIR_', '/inexistant/');
define('__PS_BASE_URI__', '/');

class Context
{
    public $language;
    public static $instance;

    public static function getContext()
    {
        return self::$instance;
    }
}

class Module
{
    public static function isInstalled($name)
    {
        return false;
    }
}

$failures = 0;
function check($label, $ok)
{
    global $failures;
    $failures += $ok ? 0 : 1;
    echo($ok ? 'ok   ' : 'FAIL ') . $label . "\n";
}

$dir = dirname(__DIR__) . '/prestashop';
require $dir . '/saitohub/load.php';
$hub = saito_hub();
$english = $hub::english();

// Textes affichés : arguments de t() et descriptions du catalogue.
$used = [];
foreach (array_merge([$dir . '/saitohub/SaitoHub.php'], glob($dir . '/controllers/admin/*.php')) as $file) {
    preg_match_all("/::t\\('((?:[^'\\\\]|\\\\.)*)'\\)/u", file_get_contents($file), $matches);
    $used = array_merge($used, array_map('stripslashes', $matches[1]));
}
foreach ($hub::catalog() as $info) {
    $used[] = $info['description'];
}
check('textes trouvés dans le code', count($used) > 10);
check('aucune traduction manquante : ' . implode(' | ', array_diff($used, array_keys($english))), !array_diff($used, array_keys($english)));
check('aucune traduction inutile : ' . implode(' | ', array_diff(array_keys($english), $used)), !array_diff(array_keys($english), $used));
foreach ($english as $fr => $en) {
    if (substr_count($fr, '%s') !== substr_count($en, '%s')) {
        check('variables de « ' . $fr . ' »', false);
    }
}

Context::$instance = new Context();
$pages = [];
foreach (['fr', 'en', 'gb', 'de'] as $iso) {
    Context::$instance->language = (object) ['iso_code' => $iso];
    $pages[$iso] = $hub::renderDashboard() . $hub::renderDocs();
}
check('français : textes d\'origine', false !== strpos($pages['fr'], 'Télécharger') && false === strpos($pages['fr'], 'Download'));
check('anglais : textes traduits', false !== strpos($pages['en'], 'Download') && !preg_match('/[éèêàç«]|Modules? de|nouvel/u', $pages['en']));
check('anglais britannique : comme en anglais', $pages['gb'] === $pages['en']);
check('autre langue : français', $pages['de'] === $pages['fr']);

exit($failures ? 1 : 0);
