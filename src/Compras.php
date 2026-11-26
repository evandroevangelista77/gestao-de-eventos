<?php

namespace GlpiPlugin\Gestaoeventos;

use Html;
use RuntimeException;
use Session;

/**
 * Esteira de compras do evento (reunião com Compras, nov/2026): cada item de compra é uma requisição padrão
 * por tipo (coluna `code`), com teto de valor e sugestões, que anda entre três donos — Compras (conferir e cotar), o
 * fornecedor (pausa com data) e a área demandante (decidir com prazo). Toda ida e volta vira uma
 * "rodada de decisão" (registro `validacao`), e cada recotação conta como retrabalho.
 *
 *   requisição → [devolvida] → em cotação → [aguardando fornecedor] → com o demandante → [checkpoint]
 *              → decidida (fechar) → alçada → contrato → pedido → produção → recebido → pago
 */
class Compras
{
    /** tipo => [rótulo, ícone, dias de Compras para cotar, dias do demandante para decidir, [campo => rótulo] obrigatórios] */
    public const TIPOS = [
        'hotel'       => ['Hospedagem (hotel)', 'ti-bed', 10, 3, ['regiao' => 'Cidade / região', 'checkin' => 'Check-in', 'checkout' => 'Check-out', 'quartos' => 'Nº de quartos', 'tipo_quarto' => 'Tipo de quarto (single, duplo…)', 'regime' => 'Regime (café incluso, meia pensão…)']],
        'passagem'    => ['Passagem (aérea / rodoviária)', 'ti-plane', 5, 2, ['origem' => 'Origem', 'destino' => 'Destino', 'ida' => 'Data de ida', 'volta' => 'Data de volta', 'passageiros' => 'Passageiros', 'horario' => 'Preferência de horário']],
        'espaco'      => ['Espaço / local', 'ti-building', 10, 3, ['regiao' => 'Cidade / região', 'data' => 'Data e horário', 'capacidade' => 'Capacidade (pessoas)', 'layout' => 'Formato (auditório, coquetel…)']],
        'alimentacao' => ['Alimentação (coffee, buffet)', 'ti-tools-kitchen-2', 7, 3, ['data' => 'Data e horário', 'pessoas' => 'Nº de pessoas', 'servico' => 'Tipo de serviço', 'restricoes' => 'Restrições alimentares']],
        'transfer'    => ['Transfer / transporte', 'ti-bus', 5, 2, ['trajeto' => 'Trajeto', 'data' => 'Data e horário', 'passageiros' => 'Passageiros', 'veiculo' => 'Veículo']],
        'brinde'      => ['Brinde', 'ti-gift', 10, 3, ['especificacao' => 'Especificação', 'personalizacao' => 'Personalização (logo, cor…)', 'entrega' => 'Data de entrega']],
        'grafica'     => ['Gráfica / material', 'ti-printer', 7, 2, ['especificacao' => 'Especificação (formato, papel…)', 'entrega' => 'Data de entrega']],
        'audiovisual' => ['Audiovisual / estrutura', 'ti-device-tv', 7, 3, ['itens' => 'Itens (som, telão, palco…)', 'data' => 'Data e horário']],
        'servico'     => ['Outro serviço', 'ti-tool', 7, 3, ['especificacao' => 'O que precisa ser feito', 'data' => 'Quando']],
    ];

    /** situação do item => [rótulo, cor, com quem está] */
    public const STATES = [
        'requisicao' => ['Requisição (conferir)', '#64748b', 'compras'],
        'devolvida'  => ['Devolvida (falta informação)', '#ef4444', 'demandante'],
        'cotacao'    => ['Em cotação', '#f97316', 'compras'],
        'fornecedor' => ['Aguardando fornecedor', '#a855f7', 'fornecedor'],
        'decisao'    => ['Com o demandante', '#0ea5e9', 'demandante'],
        'checkpoint' => ['Checkpoint de dúvidas', '#eab308', 'demandante'],
        'negociacao' => ['Decidida (fechar)', '#14b8a6', 'compras'],
        'aprovacao'  => ['Na alçada', '#8b5cf6', 'alcada'],
        'contrato'   => ['Contrato', '#3b82f6', 'compras'],
        'pedido'     => ['Pedido emitido', '#3b82f6', 'compras'],
        'producao'   => ['Em produção / entrega', '#06b6d4', 'fornecedor'],
        'recebido'   => ['Recebido', '#22c55e', 'concluido'],
        'pago'       => ['Pago', '#16a34a', 'concluido'],
        'cancelado'  => ['Cancelado', '#94a3b8', 'concluido'],
    ];

    /** com quem está => [rótulo, cor, ordem] */
    public const OWNERS = [
        'demandante' => ['Com o demandante', '#0ea5e9', 1],
        'compras'    => ['Com Compras', '#f97316', 2],
        'fornecedor' => ['Com o fornecedor', '#a855f7', 3],
        'alcada'     => ['Na alçada de aprovação', '#8b5cf6', 4],
        'concluido'  => ['Concluídas', '#22c55e', 5],
    ];

    public const CHECKPOINT_MIN = 30;

    // ------------------------------------------------------------------ leitura

    public static function extra(array $r): array
    {
        $x = json_decode((string) ($r['extra'] ?? ''), true);
        return is_array($x) ? $x : [];
    }

    public static function tipo(array $r): array
    {
        return self::TIPOS[(string) $r['code']] ?? ['Outro', 'ti-shopping-cart', 7, 3, []];
    }

    public static function owner(array $r): string
    {
        return self::STATES[(string) $r['status']][2] ?? 'compras';
    }

    /** Requisitos do tipo que faltam na requisição. */
    public static function missingReq(array $r): array
    {
        $x = self::extra($r);
        $out = [];
        if ((float) $r['amount_budget'] <= 0) {
            $out[] = 'valor máximo (teto)';
        }
        if ((float) $r['qty'] <= 0) {
            $out[] = 'quantidade';
        }
        foreach (self::tipo($r)[4] as $k => $label) {
            if (trim((string) ($x['req'][$k] ?? '')) === '') {
                $out[] = mb_strtolower($label);
            }
        }
        return $out;
    }

    /** Desde quando o item está com o dono atual (segundos), sem contar a pausa do fornecedor. */
    public static function idle(array $r): int
    {
        $x = self::extra($r);
        $since = strtotime((string) ($x['since'] ?? $r['date_mod'] ?? $r['date_creation'] ?? 'now')) ?: time();
        return max(0, time() - $since);
    }

    /** "5 h", "2 d 3 h". */
    public static function dur(int $sec): string
    {
        $h = intdiv($sec, 3600);
        return $h < 24 ? max(1, $h) . ' h' : intdiv($h, 24) . ' d' . ($h % 24 ? ' ' . ($h % 24) . ' h' : '');
    }

    public static function proposals(int $evId, int $compraId): array
    {
        return array_values(array_filter(Registro::forEvento($evId, 'proposta'), fn ($p) => (int) $p['parent_id'] === $compraId));
    }

    public static function rounds(int $evId, int $compraId): array
    {
        return array_values(array_filter(Registro::forEvento($evId, 'validacao'), fn ($v) => (int) $v['parent_id'] === $compraId));
    }

    /** Rodada aberta (aguardando decisão ou em checkpoint). */
    public static function openRound(int $evId, int $compraId): ?array
    {
        foreach (array_reverse(self::rounds($evId, $compraId)) as $v) {
            if (in_array($v['status'], ['aguardando', 'checkpoint', 'pendente'], true)) {
                return $v;
            }
        }
        return null;
    }

    /** Análise automática das cotações: menor valor, dentro do teto, validade, sugestão. */
    public static function analysis(array $c, array $props, ?string $until = null): array
    {
        $teto = (float) $c['amount_budget'];
        $valid = array_values(array_filter($props, fn ($p) => $p['status'] !== 'descartada'));
        usort($valid, fn ($a, $b) => (float) $a['amount_budget'] <=> (float) $b['amount_budget']);
        $notes = [];
        $best = $valid[0] ?? null;
        $inside = array_values(array_filter($valid, fn ($p) => $teto <= 0 || (float) $p['amount_budget'] <= $teto));
        if (count($valid) < 3) {
            $notes[] = ['warn', count($valid) . ' cotação(ões): o padrão são 3.'];
        }
        if ($best) {
            $notes[] = ['ok', 'Menor valor: ' . $best['supplier'] . ' — ' . Menu::money((float) $best['amount_budget']) . '.'];
        }
        if ($teto > 0 && $valid && !$inside) {
            $notes[] = ['bad', 'Nenhuma opção cabe no teto de ' . Menu::money($teto) . '.'];
        } elseif ($teto > 0 && $inside) {
            $notes[] = ['ok', count($inside) . ' de ' . count($valid) . ' dentro do teto de ' . Menu::money($teto) . '.'];
        }
        $limit = $until ?: date('Y-m-d');
        foreach ($valid as $p) {
            if ($p['date_due'] && $p['date_due'] < $limit) {
                $notes[] = ['bad', 'A proposta de ' . $p['supplier'] . ' vence em ' . Menu::date($p['date_due']) . ', antes do prazo de decisão.'];
            } elseif ($p['date_due'] && strtotime($p['date_due']) - time() < 3 * 86400) {
                $notes[] = ['warn', 'A proposta de ' . $p['supplier'] . ' vence em ' . Menu::date($p['date_due']) . '.'];
            }
        }
        $suggest = $inside[0] ?? null;
        if ($suggest) {
            $notes[] = ['tip', 'Sugestão: ' . $suggest['supplier'] . ' (menor valor dentro do teto).'];
        }
        return ['best' => $best, 'suggest' => $suggest, 'notes' => $notes, 'count' => count($valid)];
    }

    // ------------------------------------------------------------------ permissões

    public static function canCompras(): bool
    {
        return Acesso::canEdit('compras');
    }

    /** Área demandante: quem tem o módulo de decisão ou é solicitante, dono ou GP do evento. */
    public static function canDemand(Evento $ev): bool
    {
        $me = (int) Session::getLoginUserID();
        return Acesso::canEdit('validacao')
            || in_array($me, [(int) $ev->fields['users_id_requester'], (int) $ev->fields['users_id_owner'], (int) $ev->fields['users_id_gp']], true);
    }

    /** Quem recebe os avisos do lado demandante e do lado de Compras. */
    private static function demandUsers(Evento $ev): array
    {
        return [(int) $ev->fields['users_id_requester'], (int) $ev->fields['users_id_owner'], (int) $ev->fields['users_id_gp']];
    }

    private static function comprasUsers(Evento $ev): array
    {
        $p = Fase::forEvento($ev->getID())['compras'] ?? null;
        return $p && (int) $p['groups_id'] ? Avisos::members((int) $p['groups_id']) : [];
    }

    // ------------------------------------------------------------------ ações

    private static function touch(int $id, array $set, array $extra = []): void
    {
        global $DB;
        $r = Registro::row($id);
        $x = array_merge(self::extra($r ?? []), $extra, ['since' => $_SESSION['glpi_currenttime']]);
        $DB->update(Registro::getTable(), $set + ['extra' => json_encode($x, JSON_UNESCAPED_UNICODE), 'date_mod' => $_SESSION['glpi_currenttime']], ['id' => $id]);
    }

    public static function action(Evento $ev, array $in): string
    {
        global $DB;
        $act = (string) ($in['cmp_action'] ?? '');
        $id = (int) ($in['cmp_id'] ?? 0);
        $now = $_SESSION['glpi_currenttime'];
        $me = (int) Session::getLoginUserID();
        $txt = fn (string $k) => trim((string) ($in[$k] ?? ''));
        $evId = $ev->getID();

        if ($act === 'new' || $act === 'edit') {
            if (!self::canDemand($ev) && !self::canCompras()) {
                throw new RuntimeException('Só a área demandante (ou Compras) abre requisições.');
            }
            $tipo = (string) ($in['tipo'] ?? '');
            if (!isset(self::TIPOS[$tipo])) {
                throw new RuntimeException('Escolha o tipo da requisição.');
            }
            $title = $txt('title');
            if ($title === '') {
                throw new RuntimeException('Descreva o que precisa ser comprado.');
            }
            $req = array_map(fn ($v) => trim((string) $v), (array) ($in['req'][$tipo] ?? []));
            $row = [
                'title' => mb_substr($title, 0, 255), 'code' => $tipo, 'qty' => (float) str_replace(',', '.', $txt('qty')), 'unit' => mb_substr($txt('unit'), 0, 20),
                'amount_budget' => Menu::parseMoney($txt('teto')), 'date_due' => $txt('date_due') ?: null, 'detail' => $txt('detail'),
            ];
            if ($act === 'new') {
                $DB->insert(Registro::getTable(), $row + [
                    'plugin_gestaoeventos_eventos_id' => $evId, 'kind' => 'compra', 'status' => 'requisicao', 'phase' => 'compras', 'category' => 'Locação e serviços',
                    'users_id' => $me, 'users_id_owner' => $me, 'extra' => json_encode(['req' => $req, 'sug' => $txt('sug'), 'since' => $now, 'rounds' => 0], JSON_UNESCAPED_UNICODE),
                    'date_creation' => $now, 'date_mod' => $now,
                ]);
                $id = (int) $DB->insertId();
                $r = Registro::row($id);
                $miss = self::missingReq($r);
                Historico::record($evId, 'compras', 'change', 'Requisição aberta: ' . $title . ' (' . self::TIPOS[$tipo][0] . ', teto ' . Menu::money((float) $row['amount_budget']) . ')' . ($miss ? ' — incompleta: ' . implode(', ', $miss) : ''));
                Avisos::send($ev, 'compra_requisicao', self::comprasUsers($ev), 'Nova requisição de compra', $title . ' · teto ' . Menu::money((float) $row['amount_budget']), 'info');
                return $miss ? 'Requisição aberta, mas ainda falta: ' . implode(', ', $miss) . '. Compras pode devolver.' : 'Requisição aberta e enviada a Compras.';
            }
            $r = Registro::row($id, $evId);
            if (!$r || $r['kind'] !== 'compra' || !in_array($r['status'], ['requisicao', 'devolvida'], true)) {
                throw new RuntimeException('Só dá para editar a requisição antes de Compras iniciar a cotação.');
            }
            $x = self::extra($r);
            self::touch($id, $row + ['status' => 'requisicao'], ['req' => $req, 'sug' => $txt('sug')]);
            if ($r['status'] === 'devolvida') {
                Historico::record($evId, 'compras', 'change', 'Requisição corrigida e reenviada a Compras: ' . $title);
                Avisos::send($ev, 'compra_reenviada', self::comprasUsers($ev), 'Requisição reenviada', $title, 'info');
            }
            unset($x);
            return 'Requisição atualizada.';
        }

        $r = Registro::row($id, $evId);
        if (!$r || $r['kind'] !== 'compra') {
            throw new RuntimeException('Requisição não encontrada neste evento.');
        }
        $x = self::extra($r);
        $st = (string) $r['status'];
        $needCompras = function () {
            if (!self::canCompras()) {
                throw new RuntimeException('Esta ação é de Compras.');
            }
        };
        $needDemand = function () use ($ev) {
            if (!self::canDemand($ev)) {
                throw new RuntimeException('Esta decisão é da área demandante.');
            }
        };
        $title = (string) $r['title'];

        switch ($act) {
            case 'start':
                $needCompras();
                if ($st !== 'requisicao') {
                    throw new RuntimeException('A requisição não está em conferência.');
                }
                if ($miss = self::missingReq($r)) {
                    throw new RuntimeException('A requisição está incompleta (' . implode(', ', $miss) . '): devolva ao demandante.');
                }
                self::touch($id, ['status' => 'cotacao']);
                Historico::record($evId, 'compras', 'change', "Cotação iniciada por Compras: $title");
                return 'Cotação iniciada.';

            case 'return_req':
                $needCompras();
                if (!in_array($st, ['requisicao', 'cotacao'], true) || $txt('comment') === '') {
                    throw new RuntimeException('Informe o que falta na requisição.');
                }
                self::touch($id, ['status' => 'devolvida'], ['returned' => (int) ($x['returned'] ?? 0) + 1, 'return_reason' => $txt('comment')]);
                Historico::record($evId, 'compras', 'req_return', "Requisição devolvida ao demandante ($title): " . $txt('comment'));
                Avisos::send($ev, 'compra_devolvida', self::demandUsers($ev), 'Requisição devolvida por Compras', "$title — falta: " . $txt('comment'), 'warning');
                return 'Requisição devolvida ao demandante.';

            case 'proposal':
                $needCompras();
                if (!in_array($st, ['cotacao', 'fornecedor'], true)) {
                    throw new RuntimeException('Cotações entram com o item em cotação.');
                }
                $sup = $txt('supplier');
                $val = Menu::parseMoney($txt('amount'));
                if ($sup === '' || $val <= 0) {
                    throw new RuntimeException('Informe o fornecedor e o valor da cotação.');
                }
                $DB->insert(Registro::getTable(), [
                    'plugin_gestaoeventos_eventos_id' => $evId, 'kind' => 'proposta', 'parent_id' => $id, 'title' => '', 'supplier' => mb_substr($sup, 0, 255), 'amount_budget' => $val,
                    'date_due' => $txt('valid') ?: null, 'detail' => $txt('detail'), 'doc_ref' => mb_substr($txt('doc'), 0, 255), 'status' => 'recebida', 'phase' => 'compras',
                    'users_id' => $me, 'date_creation' => $now, 'date_mod' => $now,
                ]);
                Historico::record($evId, 'compras', 'change', "Cotação registrada para $title: $sup — " . Menu::money($val));
                return 'Cotação registrada.';

            case 'drop_proposal':
                $needCompras();
                $p = Registro::row((int) ($in['prop_id'] ?? 0), $evId);
                if ($p && $p['kind'] === 'proposta' && (int) $p['parent_id'] === $id && in_array($st, ['cotacao', 'fornecedor'], true)) {
                    $DB->delete(Registro::getTable(), ['id' => (int) $p['id']]);
                }
                return 'Cotação removida.';

            case 'hold':
                $needCompras();
                if (!in_array($st, ['cotacao', 'fornecedor'], true) || $txt('until') === '') {
                    throw new RuntimeException('Informe até quando o fornecedor deve responder.');
                }
                self::touch($id, ['status' => 'fornecedor'], ['hold_until' => $txt('until'), 'hold_reason' => $txt('comment')]);
                Historico::record($evId, 'compras', 'paused', "Aguardando fornecedor até " . Menu::date($txt('until')) . " ($title)" . ($txt('comment') !== '' ? ': ' . $txt('comment') : ''));
                return 'Item em pausa aguardando o fornecedor. O tempo de Compras não corre até a data.';

            case 'resume':
                $needCompras();
                self::touch($id, ['status' => 'cotacao'], ['hold_until' => null]);
                Historico::record($evId, 'compras', 'change', "Retorno do fornecedor recebido ($title): cotação retomada.");
                return 'Cotação retomada.';

            case 'send':
                $needCompras();
                if (!in_array($st, ['cotacao', 'fornecedor'], true)) {
                    throw new RuntimeException('Só um item em cotação vai para a decisão.');
                }
                $props = array_values(array_filter(self::proposals($evId, $id), fn ($p) => $p['status'] !== 'descartada'));
                if (!$props) {
                    throw new RuntimeException('Registre ao menos uma cotação (nova) antes de enviar.');
                }
                if (count($props) < 3 && $txt('just3') === '') {
                    throw new RuntimeException('Há menos de 3 cotações: informe a justificativa.');
                }
                $default = date('Y-m-d', strtotime('+' . self::tipo($r)[3] . ' days'));
                $until = $txt('until') ?: $default;
                if ($until < date('Y-m-d')) {
                    throw new RuntimeException('O prazo de retorno não pode estar no passado.');
                }
                if ($until !== $default && $txt('just_prazo') === '') {
                    throw new RuntimeException('Prazo diferente do padrão (' . Menu::date($default) . '): informe a justificativa (ex.: validade da proposta).');
                }
                $an = self::analysis($r, $props, $until);
                $n = count(self::rounds($evId, $id)) + 1;
                $DB->insert(Registro::getTable(), [
                    'plugin_gestaoeventos_eventos_id' => $evId, 'kind' => 'validacao', 'parent_id' => $id, 'title' => "Rodada $n — $title", 'status' => 'aguardando', 'date_due' => $until,
                    'detail' => $txt('comment'), 'phase' => 'validacao', 'users_id' => $me, 'date_creation' => $now, 'date_mod' => $now,
                    'extra' => json_encode(['sla_days' => self::tipo($r)[3], 'default_until' => $default, 'just_prazo' => $txt('just_prazo'), 'just3' => $txt('just3'),
                        'analise' => array_map(fn ($n) => $n[1], $an['notes'])], JSON_UNESCAPED_UNICODE),
                ]);
                self::touch($id, ['status' => 'decisao']);
                Historico::record($evId, 'validacao', 'change', "Cotações de $title enviadas para decisão (rodada $n, " . count($props) . " opção(ões)), retorno até " . Menu::date($until)
                    . ($txt('just_prazo') !== '' ? '. Prazo diferente do padrão: ' . $txt('just_prazo') : ''));
                Avisos::send($ev, 'compra_decisao', self::demandUsers($ev), 'Cotações prontas para sua decisão', "$title — " . count($props) . ' opção(ões). Retorno até ' . Menu::date($until) . '.', 'warning',
                    ['Retorno até' => Menu::date($until)]);
                return 'Cotações enviadas ao demandante com retorno até ' . Menu::date($until) . '.';

            case 'decide':
                $needDemand();
                $round = self::openRound($evId, $id);
                if (!$round || !in_array($st, ['decisao', 'checkpoint'], true)) {
                    throw new RuntimeException('Não há cotação aguardando decisão neste item.');
                }
                $p = Registro::row((int) ($in['prop_id'] ?? 0), $evId);
                if (!$p || $p['kind'] !== 'proposta' || (int) $p['parent_id'] !== $id) {
                    throw new RuntimeException('Escolha uma das cotações.');
                }
                $obs = $txt('comment');
                if ((float) $r['amount_budget'] > 0 && (float) $p['amount_budget'] > (float) $r['amount_budget'] && $obs === '') {
                    throw new RuntimeException('A opção escolhida passa do teto: justifique na observação.');
                }
                $DB->update(Registro::getTable(), ['status' => 'descartada'], ['kind' => 'proposta', 'parent_id' => $id, 'NOT' => ['id' => (int) $p['id']]]);
                $DB->update(Registro::getTable(), ['status' => 'escolhida', 'date_mod' => $now], ['id' => (int) $p['id']]);
                $DB->update(Registro::getTable(), ['status' => $obs !== '' ? 'ressalva' : 'validada', 'supplier' => $p['supplier'], 'amount_budget' => $p['amount_budget'], 'date_done' => date('Y-m-d'),
                    'users_id_approver' => $me, 'detail' => trim($round['detail'] . ($obs !== '' ? "\nDecisão: $obs" : '')), 'date_mod' => $now], ['id' => (int) $round['id']]);
                self::touch($id, ['status' => 'negociacao', 'supplier' => $p['supplier']]);
                Historico::record($evId, 'validacao', 'decided', "Demandante seguiu com $p[supplier] (" . Menu::money((float) $p['amount_budget']) . ") em $title" . ($obs !== '' ? ": $obs" : '') . '.');
                Avisos::send($ev, 'compra_decidida', self::comprasUsers($ev), 'Cotação decidida: pode fechar', "$title — seguir com $p[supplier] (" . Menu::money((float) $p['amount_budget']) . ')', 'success');
                Fase::maybeAdvance($ev);
                return 'Decisão registrada. Compras foi avisado para fechar a compra.';

            case 'requote':
                $needDemand();
                $round = self::openRound($evId, $id);
                if (!$round || $txt('comment') === '') {
                    throw new RuntimeException('Informe o que precisa mudar na nova cotação.');
                }
                $DB->update(Registro::getTable(), ['status' => 'reprovada', 'date_done' => date('Y-m-d'), 'users_id_approver' => $me, 'detail' => trim($round['detail'] . "\nRecotar: " . $txt('comment')), 'date_mod' => $now], ['id' => (int) $round['id']]);
                $DB->update(Registro::getTable(), ['status' => 'descartada'], ['kind' => 'proposta', 'parent_id' => $id]);
                $rounds = (int) ($x['rounds'] ?? 0) + 1;
                self::touch($id, ['status' => 'cotacao'], ['rounds' => $rounds]);
                Historico::record($evId, 'validacao', 'requote', "Recotação pedida em $title (retrabalho nº $rounds): " . $txt('comment'));
                Avisos::send($ev, 'compra_recotar', self::comprasUsers($ev), 'Recotação solicitada', "$title — " . $txt('comment'), 'warning');
                if ($rounds >= 3) {
                    Historico::record($evId, 'validacao', 'escalated', "Atenção: $title já voltou $rounds vezes para Compras. Vale alinhar escopo e teto com as áreas.");
                    Avisos::send($ev, 'compra_retrabalho', array_merge(self::demandUsers($ev), self::comprasUsers($ev), Avisos::approvers()), 'Retrabalho em cotação',
                        "$title voltou $rounds vezes para Compras sem consenso.", 'danger');
                }
                return 'Pedido de recotação enviado a Compras.';

            case 'checkpoint':
                $needDemand();
                $round = self::openRound($evId, $id);
                if (!$round || $txt('when') === '' || $txt('pauta') === '') {
                    throw new RuntimeException('Informe a data/hora e a pauta das dúvidas (o checkpoint é só para tirar dúvidas, até 30 minutos).');
                }
                $rx = self::extra($round);
                $rx['checkpoint'] = ['quando' => $txt('when'), 'pauta' => $txt('pauta'), 'por' => $me];
                $DB->update(Registro::getTable(), ['status' => 'checkpoint', 'extra' => json_encode($rx, JSON_UNESCAPED_UNICODE), 'date_mod' => $now], ['id' => (int) $round['id']]);
                self::touch($id, ['status' => 'checkpoint']);
                Historico::record($evId, 'validacao', 'checkpoint', "Checkpoint de dúvidas agendado para " . Menu::date(str_replace('T', ' ', $txt('when')), true) . " ($title). Pauta: " . $txt('pauta'));
                Avisos::send($ev, 'compra_checkpoint', self::comprasUsers($ev), 'Checkpoint de dúvidas (30 min)', "$title — " . Menu::date(str_replace('T', ' ', $txt('when')), true) . '. Pauta: ' . $txt('pauta'), 'info');
                return 'Checkpoint agendado. Compras foi avisado com a pauta.';

            case 'checkpoint_done':
                $round = self::openRound($evId, $id);
                if (!$round || $round['status'] !== 'checkpoint') {
                    throw new RuntimeException('Não há checkpoint agendado neste item.');
                }
                if (!self::canDemand($ev) && !self::canCompras()) {
                    throw new RuntimeException('Sem permissão.');
                }
                $ini = strtotime(str_replace('T', ' ', $txt('start')));
                $fim = strtotime(str_replace('T', ' ', $txt('end')));
                if (!$ini || !$fim || $fim <= $ini || $txt('ata') === '') {
                    throw new RuntimeException('Informe início, fim e a ata do checkpoint.');
                }
                $min = (int) round(($fim - $ini) / 60);
                $rx = self::extra($round);
                $rx['checkpoint'] = array_merge($rx['checkpoint'] ?? [], ['inicio' => date('Y-m-d H:i', $ini), 'fim' => date('Y-m-d H:i', $fim), 'minutos' => $min, 'ata' => $txt('ata')]);
                $DB->update(Registro::getTable(), ['status' => 'aguardando', 'extra' => json_encode($rx, JSON_UNESCAPED_UNICODE), 'date_mod' => $now], ['id' => (int) $round['id']]);
                self::touch($id, ['status' => 'decisao']);
                Historico::record($evId, 'validacao', 'checkpoint', "Checkpoint de $title realizado em $min min" . ($min > self::CHECKPOINT_MIN ? ' (passou do timebox de 30 min)' : '') . '. Ata: ' . $txt('ata'));
                return "Checkpoint registrado ($min min). A decisão volta para o demandante.";
        }
        throw new RuntimeException('Ação desconhecida.');
    }

    // ------------------------------------------------------------------ telas

    /** Item da esteira: requisição, cotações, análise, rodadas e as ações de quem está com a bola. */
    public static function card(Evento $ev, array $c, string $back): string
    {
        $e = [Menu::class, 'e'];
        $id = (int) $c['id'];
        $evId = $ev->getID();
        $x = self::extra($c);
        [$tl, $ticon] = self::tipo($c);
        [$sl, $sc, $own] = self::STATES[$c['status']] ?? [$c['status'], '#64748b', 'compras'];
        $props = self::proposals($evId, $id);
        $rounds = self::rounds($evId, $id);
        $open = self::openRound($evId, $id);
        $an = self::analysis($c, $props, $open['date_due'] ?? null);
        $fin = Acesso::canView('compras') || Evento::canFinance();
        $money = fn ($v) => $fin ? $e(Menu::money((float) $v)) : '—';
        $action = $e(Evento::getFormURL());
        $hid = "<input type='hidden' name='id' value='$evId'><input type='hidden' name='_back' value='" . $e($back) . "'><input type='hidden' name='cmp_id' value='$id'>";
        $form = function (string $act, string $body, string $btn, string $cls = 'btn-primary') use ($action, $hid) {
            ob_start();
            echo "<form method='post' action='$action' class='ge-cmp-form'>$hid$body<button class='btn btn-sm $cls mt-2' name='cmp_action' value='$act'>$btn</button>";
            Html::closeForm();
            return ob_get_clean();
        };

        $h = "<div class='ge-cmp'><div class='d-flex flex-wrap gap-2 align-items-center mb-2'><span class='badge ge-badge' style='--c:$sc'>" . $e($sl) . "</span>"
            . "<span class='small text-secondary'><i class='ti $ticon me-1'></i>" . $e($tl) . ' · ' . $e(self::OWNERS[$own][0]) . ' há ' . $e(self::dur(self::idle($c))) . '</span></div>';

        // requisição
        $req = '';
        foreach (self::tipo($c)[4] as $k => $label) {
            $v = trim((string) ($x['req'][$k] ?? ''));
            $req .= "<div class='col-6'><div class='small text-secondary'>" . $e($label) . "</div><div class='" . ($v === '' ? 'text-danger' : 'fw-bold') . "'>" . ($v === '' ? 'não informado' : $e($v)) . '</div></div>';
        }
        $miss = self::missingReq($c);
        $h .= "<div class='ge-cmp-sec'><div class='ge-cmp-t'><i class='ti ti-clipboard-list me-1'></i>Requisição</div><div class='row g-2'>"
            . "<div class='col-6'><div class='small text-secondary'>Quantidade</div><div class='fw-bold'>" . $e(Menu::num((float) $c['qty'], 0) . ' ' . ($c['unit'] ?: '')) . '</div></div>'
            . "<div class='col-6'><div class='small text-secondary'>Valor máximo (teto)</div><div class='fw-bold'>" . $money($c['amount_budget']) . '</div></div>'
            . "<div class='col-6'><div class='small text-secondary'>Precisa até</div><div class='fw-bold'>" . $e(Menu::date($c['date_due'])) . '</div></div>' . $req
            . ((string) $c['detail'] !== '' ? "<div class='col-12'><div class='small text-secondary'>Especificação</div><div>" . nl2br($e($c['detail'])) . '</div></div>' : '')
            . (!empty($x['sug']) ? "<div class='col-12'><div class='small text-secondary'>Sugestões do demandante (sem cotar com o fornecedor)</div><div>" . nl2br($e($x['sug'])) . '</div></div>' : '')
            . '</div>' . ($miss ? "<div class='alert alert-warning py-1 px-2 small mt-2 mb-0'><i class='ti ti-alert-triangle me-1'></i>Falta: " . $e(implode(', ', $miss)) . '</div>' : '')
            . (!empty($x['return_reason']) && $c['status'] === 'devolvida' ? "<div class='alert alert-danger py-1 px-2 small mt-2 mb-0'>Devolvida por Compras: " . $e($x['return_reason']) . '</div>' : '')
            . (!empty($x['hold_until']) && $c['status'] === 'fornecedor' ? "<div class='alert alert-info py-1 px-2 small mt-2 mb-0'><i class='ti ti-player-pause me-1'></i>Aguardando fornecedor até " . $e(Menu::date($x['hold_until'])) . (!empty($x['hold_reason']) ? ': ' . $e($x['hold_reason']) : '') . '</div>' : '')
            . '</div>';

        // cotações + análise
        if ($props) {
            $h .= "<div class='ge-cmp-sec'><div class='ge-cmp-t'><i class='ti ti-scale me-1'></i>Cotações (" . $an['count'] . ' válidas' . (count($props) > $an['count'] ? ', ' . (count($props) - $an['count']) . ' descartada(s)' : '') . ')</div><div class="ge-cmp-props">';
            foreach ($props as $p) {
                $tags = [];
                if ($an['best'] && (int) $an['best']['id'] === (int) $p['id']) {
                    $tags[] = "<span class='badge bg-green-lt'>menor valor</span>";
                }
                if ($an['suggest'] && (int) $an['suggest']['id'] === (int) $p['id']) {
                    $tags[] = "<span class='badge bg-blue-lt'>sugerida</span>";
                }
                if ((float) $c['amount_budget'] > 0 && (float) $p['amount_budget'] > (float) $c['amount_budget']) {
                    $tags[] = "<span class='badge bg-red-lt'>acima do teto</span>";
                }
                if ($p['status'] === 'escolhida') {
                    $tags[] = "<span class='badge bg-teal'>escolhida</span>";
                } elseif ($p['status'] === 'descartada') {
                    $tags[] = "<span class='badge bg-secondary-lt'>descartada</span>";
                }
                $h .= "<div class='ge-cmp-prop" . ($p['status'] === 'descartada' ? ' off' : '') . "'><div class='d-flex justify-content-between gap-2'><b>" . $e($p['supplier']) . '</b><b>' . $money($p['amount_budget']) . '</b></div>'
                    . "<div class='small text-secondary'>" . ($p['date_due'] ? 'Válida até ' . $e(Menu::date($p['date_due'])) : 'sem validade informada') . ((string) $p['doc_ref'] !== '' ? " · <a href='" . $e($p['doc_ref']) . "' target='_blank' rel='noopener'>proposta</a>" : '') . '</div>'
                    . ((string) $p['detail'] !== '' ? "<div class='small mt-1'>" . nl2br($e($p['detail'])) . '</div>' : '') . "<div class='mt-1 d-flex flex-wrap gap-1'>" . implode('', $tags) . '</div>';
                if (self::canCompras() && in_array($c['status'], ['cotacao', 'fornecedor'], true)) {
                    $h .= $form('drop_proposal', "<input type='hidden' name='prop_id' value='" . (int) $p['id'] . "'>", "<i class='ti ti-trash'></i>", 'btn-ghost-danger btn-icon');
                }
                $h .= '</div>';
            }
            $h .= "</div><ul class='ge-cmp-notes mt-2'>";
            foreach ($an['notes'] as [$lvl, $txt]) {
                $icon = ['ok' => 'ti-circle-check text-green', 'warn' => 'ti-alert-triangle text-yellow', 'bad' => 'ti-alert-octagon text-red', 'tip' => 'ti-bulb text-azure'][$lvl];
                $h .= "<li><i class='ti $icon me-1'></i>" . $e($txt) . '</li>';
            }
            $h .= '</ul></div>';
        }

        // ações de quem está com a bola
        $acts = '';
        $st = (string) $c['status'];
        if (self::canCompras()) {
            if ($st === 'requisicao') {
                $acts .= $form('start', '', "<i class='ti ti-player-play me-1'></i>Iniciar cotação") . ' ';
            }
            if (in_array($st, ['requisicao', 'cotacao'], true)) {
                $acts .= "<details class='ge-cmp-more'><summary>Devolver ao demandante (falta informação)</summary>"
                    . $form('return_req', "<textarea class='form-control form-control-sm' name='comment' rows='2' placeholder='O que falta? Ex.: número de quartos e teto' required></textarea>", 'Devolver', 'btn-outline-danger') . '</details>';
            }
            if (in_array($st, ['cotacao', 'fornecedor'], true)) {
                $acts .= "<details class='ge-cmp-more' open><summary>Registrar cotação</summary>" . $form('proposal',
                    "<div class='row g-2'><div class='col-7'><input class='form-control form-control-sm' name='supplier' placeholder='Fornecedor / agência' required></div><div class='col-5'><input class='form-control form-control-sm' name='amount' placeholder='Valor (R$)' required></div>"
                    . "<div class='col-6'><label class='small text-secondary'>Válida até</label><input type='date' class='form-control form-control-sm' name='valid'></div><div class='col-6'><label class='small text-secondary'>Link da proposta</label><input class='form-control form-control-sm' name='doc' placeholder='https://'></div>"
                    . "<div class='col-12'><textarea class='form-control form-control-sm' name='detail' rows='2' placeholder='O que inclui, condições, o que pode ser retirado'></textarea></div></div>", "<i class='ti ti-plus me-1'></i>Adicionar cotação") . '</details>';
                $acts .= $st === 'fornecedor'
                    ? $form('resume', '', "<i class='ti ti-player-play me-1'></i>Fornecedor respondeu: retomar", 'btn-outline-secondary')
                    : "<details class='ge-cmp-more'><summary>Aguardando fornecedor (pausa)</summary>" . $form('hold', "<div class='row g-2'><div class='col-5'><input type='date' class='form-control form-control-sm' name='until' required></div><div class='col-7'><input class='form-control form-control-sm' name='comment' placeholder='Ex.: hotel confirma disponibilidade'></div></div>", 'Pausar até a data', 'btn-outline-secondary') . '</details>';
                $default = date('Y-m-d', strtotime('+' . self::tipo($c)[3] . ' days'));
                $acts .= "<details class='ge-cmp-more'" . ($props ? ' open' : '') . "><summary>Enviar para decisão do demandante</summary>" . $form('send',
                    "<div class='row g-2'><div class='col-6'><label class='small text-secondary'>Retorno até (padrão: " . self::tipo($c)[3] . " dia(s))</label><input type='date' class='form-control form-control-sm' name='until' value='$default' data-default='$default' data-ge-prazo></div>"
                    . "<div class='col-6 ge-prazo-just' hidden><label class='small text-secondary'>Por que outro prazo?</label><input class='form-control form-control-sm' name='just_prazo' placeholder='Ex.: proposta do hotel vale até dia 30'></div>"
                    . (count($props) < 3 ? "<div class='col-12'><input class='form-control form-control-sm' name='just3' placeholder='Menos de 3 cotações: justificativa (obrigatória)'></div>" : '')
                    . "<div class='col-12'><textarea class='form-control form-control-sm' name='comment' rows='2' placeholder='Observações para o demandante (opcional)'></textarea></div></div>",
                    "<i class='ti ti-send me-1'></i>Enviar para decisão", 'btn-success') . '</details>';
            }
        }
        if (self::canDemand($ev)) {
            if ($st === 'devolvida') {
                $acts .= self::reqForm($ev, $back, $c);
            }
            if ($open && in_array($st, ['decisao', 'checkpoint'], true)) {
                $late = $open['date_due'] && $open['date_due'] < date('Y-m-d');
                $opts = '';
                foreach (array_filter($props, fn ($p) => $p['status'] !== 'descartada') as $p) {
                    $opts .= "<option value='" . (int) $p['id'] . "'" . ($an['suggest'] && (int) $an['suggest']['id'] === (int) $p['id'] ? ' selected' : '') . '>' . $e($p['supplier']) . ' — ' . $e(Menu::money((float) $p['amount_budget'])) . '</option>';
                }
                $acts .= "<div class='ge-cmp-sec ge-cmp-decide'><div class='ge-cmp-t'><i class='ti ti-gavel me-1'></i>Sua decisão · retorno até <b class='" . ($late ? 'text-danger' : '') . "'>" . $e(Menu::date($open['date_due'])) . '</b>' . ($late ? ' (vencido)' : '') . '</div>'
                    . $form('decide', "<select class='form-select form-select-sm' name='prop_id'>$opts</select><input class='form-control form-control-sm mt-2' name='comment' placeholder='Observação / ressalva (obrigatória se passar do teto)'>", "<i class='ti ti-check me-1'></i>Seguir com esta opção", 'btn-success')
                    . "<details class='ge-cmp-more'><summary>Recotar</summary>" . $form('requote', "<textarea class='form-control form-control-sm' name='comment' rows='2' placeholder='O que precisa mudar? Ex.: hotel mais perto do local, teto de R\$ 15.000' required></textarea>", 'Devolver para Compras recotar', 'btn-outline-danger') . '</details>'
                    . ($st === 'decisao' ? "<details class='ge-cmp-more'><summary>Tenho dúvidas: agendar checkpoint (30 min)</summary>" . $form('checkpoint', "<input type='datetime-local' class='form-control form-control-sm' name='when' required><textarea class='form-control form-control-sm mt-2' name='pauta' rows='2' placeholder='Pauta: as dúvidas, já discutidas entre a área' required></textarea>", 'Agendar checkpoint', 'btn-outline-warning') . '</details>' : '')
                    . '</div>';
            }
        }
        if ($open && $open['status'] === 'checkpoint' && (self::canDemand($ev) || self::canCompras())) {
            $cp = self::extra($open)['checkpoint'] ?? [];
            $acts .= "<div class='ge-cmp-sec'><div class='ge-cmp-t'><i class='ti ti-users me-1'></i>Checkpoint " . $e(Menu::date(str_replace('T', ' ', (string) ($cp['quando'] ?? '')), true)) . '</div><div class="small mb-1">Pauta: ' . $e($cp['pauta'] ?? '') . '</div>'
                . $form('checkpoint_done', "<div class='row g-2'><div class='col-6'><label class='small text-secondary'>Início</label><input type='datetime-local' class='form-control form-control-sm' name='start' required></div><div class='col-6'><label class='small text-secondary'>Fim</label><input type='datetime-local' class='form-control form-control-sm' name='end' required></div>"
                    . "<div class='col-12'><textarea class='form-control form-control-sm' name='ata' rows='2' placeholder='Ata: dúvidas respondidas' required></textarea></div></div>", 'Registrar checkpoint', 'btn-outline-secondary') . '</div>';
        }
        if ($acts !== '') {
            $h .= "<div class='ge-cmp-sec'><div class='ge-cmp-t'><i class='ti ti-hand-finger me-1'></i>Ações</div>$acts</div>";
        }

        // rodadas (trilha das idas e vindas)
        if ($rounds) {
            $h .= "<div class='ge-cmp-sec'><div class='ge-cmp-t'><i class='ti ti-arrows-exchange me-1'></i>Rodadas de decisão</div><ul class='ge-cmp-rounds'>";
            foreach ($rounds as $v) {
                [$vl, $vc] = self::ROUND[$v['status']] ?? [$v['status'], '#64748b'];
                $vx = self::extra($v);
                $cp = $vx['checkpoint'] ?? [];
                $h .= "<li><span class='badge ge-badge' style='--c:$vc'>" . $e($vl) . '</span> <b>' . $e($v['title']) . '</b>'
                    . "<div class='small text-secondary'>retorno até " . $e(Menu::date($v['date_due'])) . ($v['date_done'] ? ' · decidida em ' . $e(Menu::date($v['date_done'])) : '')
                    . ($v['date_done'] && $v['date_due'] && $v['date_done'] > $v['date_due'] ? " <span class='text-danger'>(fora do prazo)</span>" : '')
                    . (!empty($vx['just_prazo']) ? ' · prazo ajustado: ' . $e($vx['just_prazo']) : '') . (!empty($vx['just3']) ? ' · menos de 3 cotações: ' . $e($vx['just3']) : '') . (isset($cp['minutos']) ? ' · checkpoint de ' . (int) $cp['minutos'] . ' min' . ((int) $cp['minutos'] > self::CHECKPOINT_MIN ? ' (passou do timebox)' : '') : '') . '</div>'
                    . ((string) $v['detail'] !== '' ? "<div class='small'>" . nl2br($e($v['detail'])) . '</div>' : '') . '</li>';
            }
            $h .= '</ul></div>';
        }
        return $h . '</div>';
    }

    public const ROUND = [
        'aguardando' => ['Aguardando decisão', '#0ea5e9'], 'pendente' => ['Aguardando decisão', '#0ea5e9'], 'checkpoint' => ['Checkpoint', '#eab308'],
        'validada' => ['Seguir', '#22c55e'], 'ressalva' => ['Seguir com ressalva', '#84cc16'], 'reprovada' => ['Recotar', '#ef4444'],
    ];

    /** Formulário da requisição padrão (nova ou corrigir a devolvida). */
    public static function reqForm(Evento $ev, string $back, ?array $c = null): string
    {
        $e = [Menu::class, 'e'];
        $x = $c ? self::extra($c) : [];
        $tipo = (string) ($c['code'] ?? '');
        $opts = "<option value=''>Escolha…</option>";
        foreach (self::TIPOS as $k => [$label]) {
            $opts .= "<option value='$k'" . ($k === $tipo ? ' selected' : '') . '>' . $e($label) . '</option>';
        }
        $groups = '';
        foreach (self::TIPOS as $k => [$label, , $dc, $dd, $fields]) {
            $groups .= "<div class='row g-2 ge-req' data-tipo='$k'" . ($k === $tipo ? '' : ' hidden') . "><div class='col-12 small text-secondary'>Prazos de referência: Compras cota em até $dc dia(s); a decisão volta em até $dd dia(s).</div>";
            foreach ($fields as $f => $fl) {
                $groups .= "<div class='col-md-4'><label class='form-label small required'>" . $e($fl) . "</label><input class='form-control form-control-sm' name='req[$k][$f]' value='" . $e($k === $tipo ? ($x['req'][$f] ?? '') : '') . "'></div>";
            }
            $groups .= '</div>';
        }
        ob_start();
        echo "<form method='post' action='" . $e(Evento::getFormURL()) . "' class='ge-cmp-form'><input type='hidden' name='id' value='" . $ev->getID() . "'><input type='hidden' name='_back' value='" . $e($back) . "'>"
            . ($c ? "<input type='hidden' name='cmp_id' value='" . (int) $c['id'] . "'>" : '')
            . "<div class='row g-2'><div class='col-md-4'><label class='form-label small required'>Tipo</label><select class='form-select form-select-sm' name='tipo' data-ge-tipo required>$opts</select></div>"
            . "<div class='col-md-8'><label class='form-label small required'>O que precisa</label><input class='form-control form-control-sm' name='title' maxlength='255' value='" . $e($c['title'] ?? '') . "' placeholder='Ex.: Hospedagem da equipe em São Paulo' required></div>"
            . "<div class='col-md-2'><label class='form-label small required'>Quantidade</label><input class='form-control form-control-sm' name='qty' value='" . $e($c ? Menu::num((float) $c['qty'], 0) : '') . "'></div>"
            . "<div class='col-md-2'><label class='form-label small'>Unidade</label><input class='form-control form-control-sm' name='unit' value='" . $e($c['unit'] ?? '') . "' placeholder='diárias, un.…'></div>"
            . "<div class='col-md-4'><label class='form-label small required'>Valor máximo (teto)</label><input class='form-control form-control-sm' name='teto' value='" . $e($c ? Menu::num((float) $c['amount_budget']) : '') . "' placeholder='R\$ 15.000,00' required></div>"
            . "<div class='col-md-4'><label class='form-label small'>Precisa até</label><input type='date' class='form-control form-control-sm' name='date_due' value='" . $e($c['date_due'] ?? '') . "'></div></div>"
            . "<div class='mt-2'>$groups</div><div class='row g-2 mt-1'>"
            . "<div class='col-md-6'><label class='form-label small'>Especificação</label><textarea class='form-control form-control-sm' name='detail' rows='2'>" . $e($c['detail'] ?? '') . '</textarea></div>'
            . "<div class='col-md-6'><label class='form-label small'>Sugestões (locais, fornecedores) — sem cotar com eles</label><textarea class='form-control form-control-sm' name='sug' rows='2'>" . $e($x['sug'] ?? '') . '</textarea></div></div>'
            . "<button class='btn btn-sm btn-primary mt-2' name='cmp_action' value='" . ($c ? 'edit' : 'new') . "'><i class='ti ti-send me-1'></i>" . ($c ? 'Corrigir e reenviar a Compras' : 'Enviar requisição a Compras') . '</button>';
        Html::closeForm();
        return ob_get_clean();
    }

    /** Linhas da Tabela principal (aba do evento e Painel de Compras). */
    public static function rows(Evento $ev, array $items, string $back, string &$drawers, bool $withEvent = false): array
    {
        $e = [Menu::class, 'e'];
        $buckets = [];
        $fin = Acesso::canView('compras') || Evento::canFinance();
        foreach ($items as $c) {
            [$sl, $sc, $own] = self::STATES[$c['status']] ?? [$c['status'], '#64748b', 'compras'];
            [$ol, $oc, $oo] = self::OWNERS[$own];
            $buckets[$oo] ??= ['title' => $ol, 'color' => $oc, 'rows' => []];
            $x = self::extra($c);
            $props = self::proposals((int) $c['plugin_gestaoeventos_eventos_id'], (int) $c['id']);
            $open = self::openRound((int) $c['plugin_gestaoeventos_eventos_id'], (int) $c['id']);
            $an = self::analysis($c, $props, $open['date_due'] ?? null);
            $idle = self::idle($c);
            $due = $open['date_due'] ?? ($c['status'] === 'fornecedor' ? ($x['hold_until'] ?? null) : null);
            $late = $due && $due < date('Y-m-d');
            $slaDays = $own === 'compras' ? self::tipo($c)[2] : self::tipo($c)[3];
            $stuck = $own !== 'concluido' && $own !== 'fornecedor' && $idle > $slaDays * 86400;
            $key = 'cmp' . (int) $c['id'];
            $buckets[$oo]['rows'][] = [
                'name' => $c['title'], 'sub' => ($withEvent ? $ev->fields['code'] . ' · ' . $ev->fields['name'] . ' · ' : '') . self::tipo($c)[0] . ((int) ($x['rounds'] ?? 0) ? ' · ' . (int) $x['rounds'] . ' recotação(ões)' : ''),
                'url' => Evento::tabUrl($ev->getID(), 'compras'), 'late' => $late || $stuck, 'drawer' => $key,
                'cells' => [
                    [Lista::stCell($sl, $sc), 'gl-cell-st'],
                    [$fin ? $e(Menu::money((float) $c['amount_budget'])) : '—', 'gl-cell-val'],
                    [$an['count'] . '/3' . ($an['best'] && $fin ? "&nbsp;<small class='text-secondary'>· " . $e(Menu::money((float) $an['best']['amount_budget'])) . '</small>' : ''), 'gl-cell-val'],
                    [$own === 'concluido' ? '—' : $e(self::dur($idle)) . ($stuck ? " <i class='ti ti-alert-triangle text-red' title='Acima do prazo de referência'></i>" : ''), 'gl-cell-dl' . ($stuck ? ' late' : '')],
                    [$due ? $e(Lista::shortDate($due)) : '—', 'gl-cell-dl' . ($late ? ' late' : '')],
                ],
            ];
            $drawers .= "<template id='dr-$key' data-title='" . $e($c['title']) . "' data-icon='" . self::tipo($c)[1] . "' data-color='$sc'>" . self::card($ev, $c, $back) . '</template>';
        }
        return Lista::groups($buckets);
    }

    public const COLS = [['Situação', '190px'], ['Teto', '120px'], ['Cotações', '110px'], ['Parado há', '110px'], ['Prazo', '100px']];

    /** Indicadores da esteira (aba e painel). */
    public static function kpis(array $items): string
    {
        $count = ['compras' => 0, 'demandante' => 0, 'fornecedor' => 0, 'late' => 0, 'redo' => 0, 'expiring' => 0];
        foreach ($items as $c) {
            $own = self::owner($c);
            if (isset($count[$own])) {
                $count[$own]++;
            }
            $open = self::openRound((int) $c['plugin_gestaoeventos_eventos_id'], (int) $c['id']);
            if ($open && $open['date_due'] && $open['date_due'] < date('Y-m-d')) {
                $count['late']++;
            }
            $count['redo'] += (int) (self::extra($c)['rounds'] ?? 0);
            if (in_array($c['status'], ['cotacao', 'fornecedor', 'decisao', 'checkpoint'], true)) {
                foreach (self::proposals((int) $c['plugin_gestaoeventos_eventos_id'], (int) $c['id']) as $p) {
                    if ($p['status'] !== 'descartada' && $p['date_due'] && strtotime($p['date_due']) - time() < 3 * 86400) {
                        $count['expiring']++;
                        break;
                    }
                }
            }
        }
        return "<div class='row g-3 mb-3'>" . Aprovacao::tile('Com Compras', (string) $count['compras'], '#f97316') . Aprovacao::tile('Com o demandante', (string) $count['demandante'], '#0ea5e9')
            . Aprovacao::tile('Aguardando fornecedor', (string) $count['fornecedor'], '#a855f7') . Aprovacao::tile('Decisão vencida', (string) $count['late'], $count['late'] ? '#ef4444' : '#22c55e')
            . Aprovacao::tile('Propostas vencendo (3 dias)', (string) $count['expiring'], $count['expiring'] ? '#f59e0b' : '#22c55e') . Aprovacao::tile('Recotações (retrabalho)', (string) $count['redo'], $count['redo'] ? '#ef4444' : '#22c55e') . '</div>';
    }

    /** Aba Cotações do evento. */
    public static function tab(Evento $ev, string $back, string $banner): void
    {
        $items = array_values(array_filter(Registro::forEvento($ev->getID(), 'compra'), fn ($c) => $c['status'] !== 'cancelado'));
        echo "<div class='ge ge-tab'>$banner" . self::kpis($items);
        if (self::canDemand($ev) || self::canCompras()) {
            echo "<details class='card mb-3 ge-cmp-new'" . ($items ? '' : ' open') . "><summary class='card-header'><h3 class='card-title'><i class='ti ti-plus me-2'></i>Nova requisição de compra</h3>"
                . "<div class='card-actions small text-secondary'>requisição padrão por tipo, com teto</div></summary><div class='card-body'>" . self::reqForm($ev, $back)
                . "<div class='small text-secondary mt-2'>A área demandante informa o que precisa, o teto e sugestões; quem cota é Compras (sem pré-cotação com o fornecedor, para não perder a negociação).</div></div></details>";
        }
        $drawers = '';
        echo "<h3 class='ge-list-title'><i class='ti ti-shopping-cart me-2'></i>Esteira de compras <em>" . count($items) . '</em></h3>'
            . Lista::mainTable(self::COLS, self::rows($ev, $items, $back, $drawers), 'Nenhuma requisição ainda.') . $drawers;
        echo "<div class='small text-secondary mt-2'>Clique numa linha para ver a requisição, as cotações com a análise automática e as ações de quem está com a bola. "
            . 'Compras confere, cota (3 opções) e envia para decisão com prazo; o demandante segue com uma opção, pede recotação ou agenda um checkpoint de 30 minutos. Cada ida e volta fica registrada.</div></div>';
    }

    /** Aba Decisão das cotações: só o que espera o demandante, com o comparativo aberto. */
    public static function decisionTab(Evento $ev, string $back, string $banner): void
    {
        $items = Registro::forEvento($ev->getID(), 'compra');
        $wait = array_values(array_filter($items, fn ($c) => in_array($c['status'], ['decisao', 'checkpoint', 'devolvida'], true)));
        $done = array_values(array_filter($items, fn ($c) => in_array($c['status'], ['negociacao', 'aprovacao', 'contrato', 'pedido', 'producao', 'recebido', 'pago'], true)));
        echo "<div class='ge ge-tab'>$banner";
        echo "<div class='row g-3 mb-3'>" . Aprovacao::tile('Esperando sua decisão', (string) count(array_filter($wait, fn ($c) => $c['status'] !== 'devolvida')), '#0ea5e9')
            . Aprovacao::tile('Devolvidas por Compras', (string) count(array_filter($wait, fn ($c) => $c['status'] === 'devolvida')), '#ef4444')
            . Aprovacao::tile('Decididas', (string) count($done), '#22c55e')
            . Aprovacao::tile('Recotações', (string) array_sum(array_map(fn ($c) => (int) (self::extra($c)['rounds'] ?? 0), $items)), '#f97316') . '</div>';
        if (!$wait) {
            echo "<div class='card card-body text-secondary mb-3'><i class='ti ti-mood-check me-1'></i>Nada esperando a área demandante agora.</div>";
        }
        foreach ($wait as $c) {
            [$sl, $sc] = self::STATES[$c['status']];
            echo "<div class='card mb-3' style='border-left:4px solid $sc'><div class='card-header'><h3 class='card-title'><i class='ti " . self::tipo($c)[1] . " me-2'></i>" . Menu::e($c['title']) . '</h3></div><div class="card-body">'
                . self::card($ev, $c, $back) . '</div></div>';
        }
        echo "<div class='small text-secondary'>Compras não participa da discussão interna: decida entre a área e devolva só a conclusão. "
            . 'Se houver dúvida para Compras, agende um checkpoint (até 30 minutos, com pauta); o tempo dele fica registrado.</div></div>';
    }

    /** Painel de Compras: a esteira de todos os eventos visíveis. */
    public static function page(): void
    {
        global $DB;
        $e = [Menu::class, 'e'];
        $fOwner = (string) ($_GET['own'] ?? '');
        $fTipo = (string) ($_GET['tipo'] ?? '');
        $fEv = (int) ($_GET['ev'] ?? 0);
        $all = [];
        $events = [];
        foreach ($DB->request(['FROM' => Registro::getTable(), 'WHERE' => ['kind' => 'compra', 'NOT' => ['status' => 'cancelado']], 'ORDER' => 'date_mod DESC']) as $c) {
            $eid = (int) $c['plugin_gestaoeventos_eventos_id'];
            if (!isset($events[$eid])) {
                $ev = new Evento();
                $events[$eid] = $ev->getFromDB($eid) && !$ev->fields['is_deleted'] && $ev->canViewItem() ? $ev : false;
            }
            if ($events[$eid]) {
                $all[] = $c;
            }
        }
        $items = array_values(array_filter($all, fn ($c) => ($fOwner === '' || self::owner($c) === $fOwner) && ($fTipo === '' || $c['code'] === $fTipo) && (!$fEv || (int) $c['plugin_gestaoeventos_eventos_id'] === $fEv)));
        echo "<div class='ge'>" . Menu::title('Painel de Compras', 'compras', Menu::button('Eventos', Evento::getSearchURL(), 'ti-list', 'btn-outline-secondary'));
        echo self::kpis($items);
        $evOpts = ['' => 'Todos'];
        foreach (array_filter($events) as $id => $ev) {
            $evOpts[$id] = $ev->fields['code'] . ' · ' . $ev->fields['name'];
        }
        echo "<form method='get' class='card card-body mb-3'><div class='gl-filters'>"
            . Lista::filter('Com quem', "<select class='form-select form-select-sm' name='own'>" . Menu::options(['' => 'Todos'] + array_map(fn ($o) => $o[0], self::OWNERS), $fOwner) . '</select>')
            . Lista::filter('Tipo', "<select class='form-select form-select-sm' name='tipo'>" . Menu::options(['' => 'Todos'] + array_map(fn ($t) => $t[0], self::TIPOS), $fTipo) . '</select>')
            . Lista::filter('Evento', "<select class='form-select form-select-sm' name='ev'>" . Menu::options($evOpts, $fEv ?: '') . '</select>', 'min-width:260px')
            . "<div class='d-flex align-items-end gap-2'><button class='btn btn-sm btn-primary'><i class='ti ti-filter me-1'></i>Filtrar</button><a class='btn btn-sm btn-outline-secondary' href='?'>Limpar</a></div></div></form>";
        $groups = [];
        $drawers = '';
        $back = Menu::url('/front/compras.php');
        foreach ($items as $c) {
            $ev = $events[(int) $c['plugin_gestaoeventos_eventos_id']];
            foreach (self::rows($ev, [$c], $back, $drawers, true) as $g) {
                $k = $g['title'];
                $groups[$k] ??= ['title' => $g['title'], 'color' => $g['color'], 'rows' => [], 'o' => array_values(array_filter(self::OWNERS, fn ($o) => $o[0] === $k))[0][2] ?? 9];
                $groups[$k]['rows'] = array_merge($groups[$k]['rows'], $g['rows']);
            }
        }
        uasort($groups, fn ($a, $b) => $a['o'] <=> $b['o']);
        echo "<h3 class='ge-list-title'><i class='ti ti-shopping-cart me-2'></i>Esteira de compras <em>" . count($items) . '</em></h3>'
            . Lista::mainTable(self::COLS, array_values($groups), 'Nenhuma requisição com esses filtros.') . $drawers . '</div>'
            . Menu::script('drawer.js') . Menu::script('vivo.js');
    }

    /** Meu Painel: o que da esteira de compras está comigo (decisões do demandante ou trabalho de Compras). */
    public static function myQueue(string $back): string
    {
        global $DB;
        $events = [];
        $groups = [];
        $drawers = '';
        foreach ($DB->request(['FROM' => Registro::getTable(), 'WHERE' => ['kind' => 'compra', 'status' => ['requisicao', 'devolvida', 'cotacao', 'fornecedor', 'decisao', 'checkpoint', 'negociacao']], 'ORDER' => 'date_mod']) as $c) {
            $eid = (int) $c['plugin_gestaoeventos_eventos_id'];
            if (!isset($events[$eid])) {
                $ev = new Evento();
                $events[$eid] = $ev->getFromDB($eid) && !$ev->fields['is_deleted'] && $ev->canViewItem() ? $ev : false;
            }
            $ev = $events[$eid];
            if (!$ev) {
                continue;
            }
            $own = self::owner($c);
            if (!(($own === 'demandante' && self::canDemand($ev)) || (in_array($own, ['compras', 'fornecedor'], true) && self::canCompras()))) {
                continue;
            }
            foreach (self::rows($ev, [$c], $back, $drawers, true) as $g) {
                $groups[$g['title']] ??= ['title' => $g['title'], 'color' => $g['color'], 'rows' => []];
                $groups[$g['title']]['rows'] = array_merge($groups[$g['title']]['rows'], $g['rows']);
            }
        }
        $n = array_sum(array_map(fn ($g) => count($g['rows']), $groups));
        return "<div class='mb-4'><h3 class='ge-list-title'><i class='ti ti-shopping-cart me-2'></i>Compras comigo <em>$n</em></h3>"
            . Lista::mainTable(self::COLS, array_values($groups), 'Nenhuma requisição ou cotação esperando você.') . $drawers . '</div>' . Menu::script('drawer.js');
    }
}
