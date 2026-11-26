<?php

use GlpiPlugin\Gestaoeventos\Acesso;
use GlpiPlugin\Gestaoeventos\Compras;
use GlpiPlugin\Gestaoeventos\Evento;
use GlpiPlugin\Gestaoeventos\Menu;

Session::checkRight(Evento::$rightname, READ);
if (!Acesso::canView('compras')) {
    Html::displayRightError();
}

Menu::header('Painel de Compras', 'compras');
Compras::page();
Html::footer();
