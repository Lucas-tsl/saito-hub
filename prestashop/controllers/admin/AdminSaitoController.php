<?php
/**
 * Saito Hub : onglet « Saito » du menu, renvoie vers le tableau de bord.
 * Copie du dépôt saito-hub (prestashop/), ne pas modifier dans un module.
 *
 * @license   https://opensource.org/licenses/MIT MIT (voir saitohub/LICENSE)
 */

if (!defined('_PS_VERSION_')) {
    exit;
}

class AdminSaitoController extends ModuleAdminController
{
    public function initContent()
    {
        Tools::redirectAdmin($this->context->link->getAdminLink('AdminSaitoDashboard'));
    }
}
