<?php
/**
 * Saito Hub : Saito > Tableau de bord.
 * Copie du dépôt saito-hub (prestashop/), ne pas modifier dans un module.
 *
 * @license   https://opensource.org/licenses/MIT MIT (voir saitohub/LICENSE)
 */

if (!defined('_PS_VERSION_')) {
    exit;
}

require_once dirname(__DIR__, 2) . '/saitohub/load.php';

class AdminSaitoDashboardController extends ModuleAdminController
{
    public function __construct()
    {
        $this->bootstrap = true;
        parent::__construct();
        $hub = saito_hub();
        $this->meta_title = $hub::t('Saito · Tableau de bord');
    }

    public function initContent()
    {
        parent::initContent();
        $hub = saito_hub();
        $this->content = $hub::renderDashboard();
        $this->context->smarty->assign('content', $this->content);
    }
}
