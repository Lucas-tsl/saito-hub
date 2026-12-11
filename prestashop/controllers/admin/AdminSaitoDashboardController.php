<?php
/**
 * Saito Hub : Saito > Tableau de bord.
 * Copie du dépôt saito-hub (prestashop/), ne pas modifier dans un module.
 *
 * @license   https://www.gnu.org/licenses/gpl-2.0.html GPL-2.0-or-later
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
        $this->meta_title = 'Saito · Tableau de bord';
    }

    public function initContent()
    {
        parent::initContent();
        $hub = saito_hub();
        $this->content = $hub::renderDashboard();
        $this->context->smarty->assign('content', $this->content);
    }
}
