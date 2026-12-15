<?php
/**
 * @var string[] $leiste Kacheln in der Leiste, in der Reihenfolge der Person (Schlüssel aus Module::ziele())
 * @var string[] $mehr Kacheln unter „Mehr“
 */

use humhub\helpers\Html;
use humhub\modules\designwahl\Module;
use humhub\modules\ui\icon\widgets\Icon;

$t = fn($s, $p = []) => Yii::t('DesignwahlModule.base', $s, $p);
$this->title = $t('Navigationsleiste anpassen');
$ziele = Module::ziele();
$knopf = fn(string $art, string $icon, string $text) => Html::button('<i class="fa fa-' . $icon . '" aria-hidden="true"></i>',
    ['type' => 'button', 'class' => 'btn btn-light btn-sm', 'data-la' => $art, 'aria-label' => $text, 'title' => $text]);
$zeile = function (string $id, string $feld) use ($ziele, $knopf, $t) {
    $p = ['ziel' => Module::zielText($id)]; ?>
    <li class="list-group-item dn-<?= $ziele[$id][4] ?>" data-ziel="<?= Html::encode($id) ?>">
        <?= Html::hiddenInput($feld . '[]', $id) ?>
        <span class="la-icon dn-ziel-icon" aria-hidden="true"><?= Icon::get($ziele[$id][1]) ?></span>
        <span class="la-name"><strong><?= Html::encode($p['ziel']) ?></strong>
            <small class="la-platz text-muted" hidden><?= $t('Kein Platz auf diesem Gerät – steht hier unter „Mehr“') ?></small></span>
        <?= $knopf('rein', 'plus', $t('{ziel} in die Navigationsleiste', $p)) ?>
        <?= $knopf('raus', 'minus', $t('{ziel} unter „Mehr“', $p)) ?>
        <?= $knopf('hoch', 'arrow-up', $t('{ziel} nach oben', $p)) ?>
        <?= $knopf('runter', 'arrow-down', $t('{ziel} nach unten', $p)) ?>
    </li>
<?php };
?>
<div class="container">
<div class="panel panel-default" style="max-width:640px;margin:0 auto"<?= str_starts_with(Yii::$app->language, 'ar') ? ' dir="rtl"' : '' ?>>
    <div class="panel-body">
        <h1 style="font-size:1.4em;margin-top:0"><?= $t('Navigationsleiste anpassen') ?></h1>
        <p class="help-block"><?= $t('Wähle, was in deiner Navigationsleiste steht und in welcher Reihenfolge. Alles andere findest du unter „Mehr“. Das gilt für dein Konto auf allen Geräten.') ?></p>
        <p class="help-block"><?= $t('Die Navigationsleiste zeigt deine Änderungen sofort. Dauerhaft werden sie erst mit „Speichern“.') ?></p>
        <?= Html::beginForm(['/designwahl/leiste/index'], 'post', ['id' => 'dn-leiste-form', 'data-pjax-prevent' => 1]) ?>
            <h2 class="la-titel"><?= $t('In der Navigationsleiste') ?></h2>
            <p class="help-block"><?= $t('„Übersicht“ und „Mehr“ stehen immer in der Navigationsleiste.') ?></p>
            <ol class="list-group la-liste" data-feld="leiste" aria-label="<?= $t('In der Navigationsleiste') ?>"><?php foreach ($leiste as $id) { $zeile($id, 'leiste'); } ?></ol>
            <h2 class="la-titel"><?= $t('Unter „Mehr“') ?></h2>
            <ol class="list-group la-liste" data-feld="mehr" aria-label="<?= $t('Unter „Mehr“') ?>"><?php foreach ($mehr as $id) { $zeile($id, 'mehr'); } ?></ol>
            <div class="la-knoepfe">
                <button type="submit" class="btn btn-primary"><?= $t('Speichern') ?></button>
                <?= Html::a($t('Abbrechen'), ['/dashboard/dashboard'], ['class' => 'btn btn-link']) ?>
                <button type="submit" name="standard" value="1" class="btn btn-light"><?= $t('Auf Standard zurücksetzen') ?></button>
            </div>
            <div class="visually-hidden" role="status" aria-live="polite" id="la-status"></div>
        <?= Html::endForm() ?>
    </div>
</div>
</div>
<style <?= Html::nonce() ?>>
    .la-titel { font-size: 1.15em; margin: 24px 0 4px; }
    /* HumHub macht .list-group unter 992 px waagerecht scrollbar (Space-Menü) – hier senkrecht lassen */
    .la-liste.list-group { flex-direction: column; overflow-x: visible; margin: 12px 0 16px; padding: 0; gap: 0; list-style: none; min-height: 12px; }
    .la-liste .list-group-item { display: flex; align-items: center; gap: 6px; margin: 0; padding: 8px 10px; white-space: normal; }
    .la-liste .la-icon { flex: 0 0 auto; width: 36px; height: 36px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 16px; }
    .la-liste .la-icon i { margin: 0; line-height: 1; }
    .la-liste .la-name { flex: 1; min-width: 0; padding-inline-start: 4px; overflow-wrap: anywhere; }
    .la-liste .la-platz { display: block; }
    .la-liste .la-platz[hidden] { display: none; }
    .la-liste .btn { flex: 0 0 auto; min-width: 36px; min-height: 36px; padding: 0; }
    .la-liste[data-feld="leiste"] [data-la="rein"], .la-liste[data-feld="mehr"] [data-la="raus"] { display: none; }
    /* ganz oben bzw. ganz unten geht es nicht weiter */
    .la-liste[data-feld="leiste"] .list-group-item:first-child [data-la="hoch"],
    .la-liste[data-feld="mehr"] .list-group-item:last-child [data-la="runter"] { visibility: hidden; }
    .la-knoepfe { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; }
    .la-knoepfe .btn-light { margin-inline-start: auto; }
    @media (max-width: 767px) { .la-knoepfe .btn-light { margin-inline-start: 0; } [dir=rtl] .la-knoepfe { padding-right: 64px; } } /* rechts sitzt Uffi */
</style>
<?php $this->registerJs(<<<JS
(function () {
    var form = document.getElementById('dn-leiste-form');
    if (!form) { return; }
    var leiste = form.querySelector('[data-feld="leiste"]'), mehr = form.querySelector('[data-feld="mehr"]');
    function ids(liste) { return Array.prototype.map.call(liste.children, function (li) { return li.dataset.ziel; }); }
    function zeigen() {
        [leiste, mehr].forEach(function (l) {
            l.querySelectorAll('input[type="hidden"]').forEach(function (i) { i.name = l.dataset.feld + '[]'; });
        });
        if (window.dnLeiste) { window.dnLeiste.ordnen(ids(leiste), ids(mehr)); }
    }
    function platz() { // was hier keinen Platz hat, kennzeichnen
        var raus = window.dnLeiste ? window.dnLeiste.raus() : [];
        form.querySelectorAll('.la-liste > li').forEach(function (li) {
            li.querySelector('.la-platz').hidden = li.parentNode !== leiste || raus.indexOf(li.dataset.ziel) === -1;
        });
    }
    form.addEventListener('click', function (e) {
        var knopf = e.target.closest('[data-la]');
        if (!knopf) { return; }
        var li = knopf.closest('li'), art = knopf.dataset.la;
        if (art === 'rein') { leiste.appendChild(li); }
        else if (art === 'raus') { mehr.prepend(li); }
        else if (art === 'hoch') {
            if (li.previousElementSibling) { li.parentNode.insertBefore(li, li.previousElementSibling); }
            else if (li.parentNode === mehr) { leiste.appendChild(li); }
        } else if (art === 'runter') {
            if (li.nextElementSibling) { li.parentNode.insertBefore(li.nextElementSibling, li); }
            else if (li.parentNode === leiste) { mehr.prepend(li); }
        }
        zeigen();
        platz();
        // Fokus bleibt an der Kachel; ist der Knopf dort nicht mehr da, der nächste sichtbare
        var ziel = li.querySelector('[data-la="' + art + '"]');
        function da(k) { var s = getComputedStyle(k); return s.display !== 'none' && s.visibility !== 'hidden'; }
        if (!da(ziel)) { ziel = Array.prototype.filter.call(li.querySelectorAll('[data-la]'), da)[0]; }
        if (ziel) { ziel.focus(); }
        document.getElementById('la-status').textContent = li.querySelector('strong').textContent + ': '
            + li.parentNode.getAttribute('aria-label') + ', ' + (Array.prototype.indexOf.call(li.parentNode.children, li) + 1);
    });
    document.addEventListener('dn-leiste', function neu() {
        if (!document.contains(form)) { document.removeEventListener('dn-leiste', neu); return; }
        platz();
    });
    platz();
})();
JS); ?>
