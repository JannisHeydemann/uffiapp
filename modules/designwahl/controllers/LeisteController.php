<?php

namespace humhub\modules\designwahl\controllers;

use humhub\components\access\ControllerAccess;
use humhub\components\Controller;
use humhub\modules\designwahl\Module;
use Yii;

/**
 * „Navigationsleiste anpassen“: eigene Auswahl und Reihenfolge der Kacheln in der Navigationsleiste, gilt für das Konto auf allen
 * Geräten. Wie viele davon Platz haben, entscheidet das Gerät (neu.js, einpassen).
 *
 * @property Module $module
 */
class LeisteController extends Controller
{
    protected function getAccessRules()
    {
        return [[ControllerAccess::RULE_LOGGED_IN_ONLY]];
    }

    public function actionIndex()
    {
        if ($this->module->getDesign() !== 'neu') { // die Leiste gibt es so nur im neuen Design
            return $this->redirect(['/dashboard/dashboard']);
        }
        $request = Yii::$app->request;
        if ($request->isPost) {
            if ($request->post('standard') !== null) {
                $this->module->setLeiste(null, null);
            } else {
                $this->module->setLeiste((array)$request->post('leiste', []), (array)$request->post('mehr', []));
            }
            $this->view->saved();
            return $this->redirect(['/dashboard/dashboard']);
        }
        [$leiste, $mehr] = $this->module->getLeiste();
        return $this->render('index', ['leiste' => $leiste, 'mehr' => $mehr]);
    }
}
