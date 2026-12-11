<?php
/**
 * Saito Hub : Saito > Documentation.
 * Copie du dépôt saito-hub (prestashop/), ne pas modifier dans un module.
 *
 * @license   https://opensource.org/licenses/MIT MIT (voir saitohub/LICENSE)
 */

if (!defined('_PS_VERSION_')) {
    exit;
}

require_once dirname(__DIR__, 2) . '/saitohub/load.php';

class AdminSaitoDocsController extends ModuleAdminController
{
    public function __construct()
    {
        $this->bootstrap = true;
        parent::__construct();
        $this->meta_title = 'Saito · Documentation';
    }

    public function initContent()
    {
        parent::initContent();
        $hub = saito_hub();
        $this->content = $hub::renderDocs();
        $this->context->smarty->assign('content', $this->content);
    }
}
