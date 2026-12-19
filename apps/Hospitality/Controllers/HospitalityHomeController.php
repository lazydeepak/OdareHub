<?php
declare(strict_types=1);

namespace Apps\Hospitality\Controllers;

/**
 * Responsibility: Hospitality home entry: renders the Hospitality landing page.
 * Layer: Apps\Hospitality\Controllers
 * Dependencies: No file-level imports; collaborators are resolved inline.
 * Key Side Effects: None beyond returning its computed data.
 */

final class HospitalityHomeController
{
    public static function index($view): void
    {
        $view->render('hospitality::home.php', [
            'pageTitle' => t('hospitality.app.name'),
        ]);
    }
}
