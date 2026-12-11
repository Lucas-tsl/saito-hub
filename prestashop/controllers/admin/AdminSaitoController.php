<?php
/**
 * Saito Hub : onglet « Saito » du menu, renvoie vers le tableau de bord.
 * Copie du dépôt saito-hub (prestashop/), ne pas modifier dans un module.
 *
 * @license   https://www.gnu.org/licenses/gpl-2.0.html GPL-2.0-or-later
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
