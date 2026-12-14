<?php

namespace humhub\modules\eilmeldung;

use humhub\modules\eilmeldung\widgets\Hinweis;
use humhub\modules\ui\menu\MenuLink;
use Yii;

class Events
{
    /**
     * Startseite (auch für Gäste): laufende Eilmeldungen ganz oben über dem Stream. Vor dem Lauf ausgeben –
     * DashboardContent gibt den Stream direkt aus, ein an das Ergebnis gehängter Kasten stünde darunter.
     */
    public static function onDashboardContentBeforeRun($event)
    {
        try {
            echo Hinweis::widget();
        } catch (\Throwable $e) {
            Yii::error($e);
        }
    }

    /** Im Space „Rathaus Uffenheim“: Menüpunkt „Eilmeldungen“, nur für die Gruppe „Eilmeldungen“ */
    public static function onSpaceMenuInit($event)
    {
        try {
            $modul = Yii::$app->getModule('eilmeldung');
            if ($event->sender->space->url !== $modul->spaceUrl || !$modul->darfSchreiben(Yii::$app->user->getIdentity())) {
                return;
            }
            $event->sender->addEntry(new MenuLink([
                'label' => Yii::t('EilmeldungModule.base', 'Eilmeldungen'),
                'url' => $event->sender->space->createUrl('/eilmeldung/verwalten/index'),
                'icon' => 'exclamation-triangle',
                'sortOrder' => 70,
                'isActive' => Yii::$app->controller?->module?->id === 'eilmeldung' && Yii::$app->controller?->id === 'verwalten',
            ]));
        } catch (\Throwable $e) {
            Yii::error($e);
        }
    }
}
