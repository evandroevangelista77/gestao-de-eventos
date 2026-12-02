<?php
/**
 * Testa o assistente da Gestão de Eventos (Central de Ajuda).
 *   sudo -u www-data env GLPI_ROOT=/var/www/glpi php tests/assistente.php
 */
$root = getenv('GLPI_ROOT') ?: '/var/www/glpi';
chdir($root);
require $root . '/vendor/autoload.php';
$kernel = new Glpi\Kernel\Kernel('production');
$kernel->boot();
$user = new User();
$user->getFromDBbyName('glpi');
$auth = new Auth();
$auth->auth_succeded = true;
$auth->user = $user;
Session::init($auth);
$_SESSION['glpi_currenttime'] = date('Y-m-d H:i:s');

use GlpiPlugin\Gestaoeventos\Assistente;

$fails = 0;
$cases = [
    'Como crio um evento?' => 'Novo evento',
    'Quais são as etapas do fluxo?' => 'Brainstorm',
    'O que é o SLO de cada etapa?' => 'dias corridos',
    'Como envio os leads do evento para o CRM?' => 'Gestão de Leads',
    'Por que o botão Enviar leads para o CRM está cinza?' => 'situação Novo',
    'O que bloqueia uma contratação?' => 'orçamento base',
    'Como aprovo um evento?' => 'Meu Painel',
    'O que é a antecedência mínima?' => 'dias',
    'Como uso o calendário de eventos?' => 'barra',
    'Quais são os próximos eventos?' => 'róximos eventos',
    'Quais eventos estão em andamento?' => 'andamento',
    'Quais eventos estão atrasados?' => 'risco',
    'Quais aprovações estão pendentes?' => 'aprova',
    'Quantos leads foram para o CRM?' => 'lead',
    'Quais eventos acontecem neste mês?' => 'Eventos',
    'Como aprendo a usar a gestão de eventos?' => 'rilha',
];
foreach ($cases as $q => $needle) {
    $r = Assistente::answer($q, true);
    $t = $r[0] ?? '';
    $ok = $t !== '' && mb_stripos($t, $needle) !== false;
    echo ($ok ? 'OK   ' : 'FALHA') . " $q" . ($ok ? '' : '  -> ' . mb_substr($t, 0, 120)) . "\n";
    $fails += $ok ? 0 : 1;
}
$ok = Assistente::answer('Abri um chamado sobre evento', true) === null;
echo ($ok ? 'OK   ' : 'FALHA') . " chamado fica fora do assunto\n"; $fails += $ok ? 0 : 1;
$ok = Assistente::answer('Como faço uma campanha de e-mail?', false) === null;
echo ($ok ? 'OK   ' : 'FALHA') . " pergunta de outro assunto não é reclamada no Portal\n"; $fails += $ok ? 0 : 1;
$ok = Assistente::answer('Quais são os próximos eventos?', false) !== null;
echo ($ok ? 'OK   ' : 'FALHA') . " Portal reconhece pergunta de eventos\n"; $fails += $ok ? 0 : 1;
$reg = Assistente::registration();
$ok = $reg['subject'] === 'gestaoeventos' && count(Assistente::topics()) >= 35 && is_callable($reg['answer']);
echo ($ok ? 'OK   ' : 'FALHA') . " registro e base\n"; $fails += $ok ? 0 : 1;
echo $fails ? "\n$fails falha(s)\n" : "\nTudo certo\n";
exit($fails ? 1 : 0);
