<?php

namespace GlpiPlugin\Gestaoeventos;

use Plugin;
use Session;

/**
 * Assistente da Gestão de Eventos: perguntas e respostas SÓ sobre eventos, para a Central de Ajuda (gancho ajuda_assist).
 *
 *  - Assunto próprio: nas telas do módulo o chat abre "fechado" no assunto Gestão de Eventos (Embed com context.subject = 'gestaoeventos') e só
 *    responde com a base daqui. Na conversa geral do Portal responde quando a pergunta é claramente de eventos (claims).
 *  - Duas fontes: (1) o conhecimento escrito (self::topics(): como usar cada tela, etapa e aba) e (2) dados ao vivo, sempre com as
 *    permissões de quem pergunta: próximos eventos, eventos em andamento, atrasados, aprovações pendentes e os leads que foram para o CRM.
 *
 * Sem a Central de Ajuda o plugin segue normal: ninguém chama esta classe.
 */
class Assistente
{
    public const KEY = 'gestaoeventos';

    /** Registro para $PLUGIN_HOOKS['ajuda_assist']['gestaoeventos']. */
    public static function registration(): array
    {
        return [
            'key' => self::KEY, 'subject' => self::KEY, 'subject_name' => 'Gestão de Eventos',
            'name' => 'Gestão de Eventos: eventos, etapas, aprovações e leads', 'icon' => 'ti-calendar-event', 'color' => '#f97316',
            'desc' => 'Tira dúvidas só sobre a Gestão de Eventos (criar o evento, etapas e SLOs, aprovações, compras, financeiro, leads e CRM) e consulta, com as suas '
                . 'permissões, os próximos eventos, os que estão em andamento ou atrasados, as aprovações pendentes e os leads enviados ao CRM.',
            'answer' => fn (string $q, bool $strict = false): ?array => self::answer($q, $strict),
            'claims' => fn (string $q): bool => self::claims($q),
            'examples' => fn (): array => self::examples(),
            'snapshot' => fn (): ?array => self::snapshot(),
            'pulse' => fn (): string => self::pulse(),
        ];
    }

    private static function canView(): bool
    {
        return Session::haveRight(Evento::$rightname, READ);
    }

    /** O que está acontecendo agora: próximos eventos e pontos de atenção. */
    public static function snapshot(): ?array
    {
        if (!self::canView()) {
            return null;
        }
        [$t1, $a1] = self::upcoming('');
        [$t2, $a2] = self::attention();
        return [$t1 . "\n\n" . $t2, array_slice(array_merge($a1, $a2), 0, 6), []];
    }

    /** Uma linha com o momento: eventos em andamento, próximo evento e aprovações pendentes. */
    public static function pulse(): string
    {
        if (!self::canView()) {
            return '';
        }
        $rows = self::events(['status' => Evento::OPEN, 'is_draft' => 0]);
        $next = self::events(['status' => Evento::OPEN, ['date_start' => ['>=', date('Y-m-d')]]], 'date_start ASC', 1)[0] ?? null;
        return count($rows) . ' evento(s) em andamento' . ($next ? ' · próximo: ' . $next['name'] . ' em ' . self::day($next['date_start']) : '') . ' · ' . count(self::pendingApprovals()) . ' aprovação(ões) esperando decisão';
    }

    // ------------------------------------------------------------------ texto

    public static function fold(string $s): string
    {
        return strtr(mb_strtolower(trim($s)), ['á' => 'a', 'à' => 'a', 'â' => 'a', 'ã' => 'a', 'é' => 'e', 'ê' => 'e', 'í' => 'i', 'ó' => 'o', 'ô' => 'o', 'õ' => 'o', 'ú' => 'u', 'ü' => 'u', 'ç' => 'c']);
    }

    private const STOP = ['a', 'o', 'as', 'os', 'um', 'uma', 'uns', 'umas', 'de', 'do', 'da', 'dos', 'das', 'para', 'pra', 'pro', 'por', 'no', 'na', 'nos', 'nas', 'meu', 'minha', 'meus', 'minhas',
        'e', 'ou', 'esse', 'essa', 'este', 'esta', 'esses', 'essas', 'ao', 'aos', 'pelo', 'pela', 'em', 'eu', 'me', 'se', 'que', 'com', 'sem', 'ja', 'so', 'mais', 'muito', 'tem', 'ter', 'sao', 'ser', 'foi', 'vai', 'esta', 'estao'];

    /** Radicais (5 letras) das palavras úteis: "registrar", "registro" e "registrei" se encontram. */
    private static function stems(string $s): array
    {
        $out = [];
        foreach (preg_split('/[^a-z0-9]+/', self::fold($s)) ?: [] as $w) {
            if ($w === '' || in_array($w, self::STOP, true)) {
                continue;
            }
            $out[] = strlen($w) > 5 ? substr($w, 0, 5) : (strlen($w) === 5 && str_ends_with($w, 's') ? substr($w, 0, 4) : $w);
        }
        return array_values(array_unique($out));
    }

    private const TICKET_RE = '/\b(chamad\w*|tickets?|incidentes?)\b/';
    /** Termos que só existem na Gestão de Eventos: pergunta com eles é do assunto. */
    private const ANCHOR_RE = '/\b(gestao de eventos|eventos?|briefing de evento|calendario de eventos|proximos eventos|feira|congresso|brainstorm|centro de custo do evento|alcadas?|slo|checkpoint de compras|leads? (do|de|dos|dos?) evento\w*|leads? captad\w*|enviar leads|leads? (foram|enviad\w*) (para|ao) crm|ev-?\d{4}-?\d+|patrocinadores?|brindes?|convidados?|dossie|esteira de eventos|painel de eventos|painel de compras)\b/';

    /** A pergunta é do assunto Gestão de Eventos? (usada na conversa geral do Portal e para avisar nas telas de outros assuntos) */
    public static function claims(string $q): bool
    {
        $f = self::fold($q);
        // chamado é de outro assunto, sempre (mesmo citando cliente ou oportunidade)
        if (preg_match(self::TICKET_RE, $f)) {
            return false;
        }
        // termos do assunto ou uma pergunta que a base escrita responde com segurança (usado para avisar nas telas de outros assuntos)
        return self::anchored($q) || self::topicAnswer($q, $f, false, false) !== null;
    }

    /** Só os termos que são do assunto (gate da conversa geral do Portal: nunca responde pergunta de outro lugar). */
    public static function anchored(string $q): bool
    {
        $f = self::fold($q);
        return !preg_match(self::TICKET_RE, $f) && (bool) preg_match(self::ANCHOR_RE, $f);
    }


    // ------------------------------------------------------------------ resposta

    /** @return array{0:string,1:array,2?:array}|null texto, ações e atalhos; null = não é com a Gestão de Eventos */
    public static function answer(string $q, bool $strict = false, bool $lenient = true): ?array
    {
        if (!self::canView()) {
            return $strict ? ['Seu perfil não tem o direito Gestão de Eventos, por isso não consigo consultar nem explicar o módulo para você. Peça ao administrador para liberar em Administração → Perfis → aba Gestão de Eventos.', []] : null;
        }
        $f = self::fold($q);
        if ($strict) {
            if (preg_match(self::TICKET_RE, $f)) {
                return null; // chamado é de outro assunto: o núcleo avisa
            }
        } elseif (!self::anchored($q)) {
            return null;
        }
        if (class_exists(\GlpiPlugin\Ajuda\Training::class) && \GlpiPlugin\Ajuda\Training::isLearn($q) && ($strict || preg_match('/\beventos?\b/', $f))) {
            return \GlpiPlugin\Ajuda\Training::learn('gestaoeventos');
        }
        if (preg_match('/^(oi|ola|bom dia|boa tarde|boa noite|ajuda|help|menu|o que voce (sabe|faz|responde)|o que posso perguntar|no que voce (ajuda|pode ajudar)|com o que voce ajuda)\W*$/', $f)) {
            return self::help();
        }
        try {
            if (($d = self::dynamic($q, $f))) {
                return $d;
            }
        } catch (\Throwable $e) {
            \Toolbox::logInFile('gestaoeventos', 'Assistente (dados) falhou: ' . $e->getMessage() . "\n");
        }
        return self::topicAnswer($q, $f, $strict, $lenient);
    }

    private static function help(): array
    {
        $text = "Eu respondo só sobre a Gestão de Eventos. Posso explicar como usar cada tela e consultar, com as suas permissões, os próximos eventos, os que estão em andamento ou atrasados, as aprovações pendentes e os leads que foram para o CRM.\n\n"
            . "Alguns exemplos:\n• \"Quais são os próximos eventos?\"\n• \"Quais eventos estão atrasados?\"\n• \"Quantos leads foram para o CRM?\"\n• \"Como crio um evento?\"\n• \"Como funcionam as etapas e os SLOs?\"";
        return [$text, [], self::chips(array_keys(self::topics()), 6)];
    }

    // ------------------------------------------------------------------ conhecimento

    public const GROUPS = [
        'visao' => ['A Gestão de Eventos em geral', 'ti-info-circle'], 'criar' => ['Criar e acompanhar o evento', 'ti-calendar-plus'], 'etapas' => ['As etapas do fluxo', 'ti-route'],
        'abas' => ['As abas do evento', 'ti-layout-list'], 'compras' => ['Cotação, compras e financeiro', 'ti-shopping-cart'], 'leads' => ['Leads e CRM', 'ti-user-star'],
        'painel' => ['Calendário, painel e relatórios', 'ti-chart-dots-3'], 'aprov' => ['Aprovações e alçadas', 'ti-checklist'], 'admin' => ['Configuração e acesso', 'ti-settings'],
        'erros' => ['Quando algo não funciona', 'ti-alert-triangle'],
    ];

    /**
     * Assuntos. Formato: chave => [grupo, pergunta (título), palavras-chave, texto, botões [rótulo, ícone, caminho]].
     * O título também vale como palavra-chave. Cada palavra-chave é uma frase: todas as palavras dela precisam estar na pergunta (em qualquer ordem).
     */
    public static function topics(): array
    {
        $T = [];
        $add = function (string $key, string $group, string $title, array $kw, string $text, array $btn = []) use (&$T): void {
            $T[$key] = [$group, $title, $kw, $text, $btn];
        };
        $lista = ['Abrir os eventos', 'ti-calendar-event', '/front/evento.php'];
        $novo = ['Novo evento', 'ti-plus', '/front/evento.form.php'];
        $cal = ['Abrir o calendário', 'ti-calendar', '/front/calendario.php'];
        $painel = ['Abrir o painel', 'ti-chart-dots-3', '/front/painel.php'];
        $aprov = ['Abrir Meu Painel', 'ti-checklist', '/front/aprovacoes.php'];
        $compras = ['Painel de Compras', 'ti-shopping-cart', '/front/compras.php'];
        $rel = ['Abrir os relatórios', 'ti-report-analytics', '/front/relatorios.php'];
        $docs = ['Abrir os documentos', 'ti-files', '/front/documentos.php'];
        $etapas = ['Etapas e SLOs', 'ti-settings', '/front/config.php'];
        $admin = ['Configurações', 'ti-adjustments', '/front/admin.php'];

        $add('oque_e', 'visao', 'O que é a Gestão de Eventos e para que serve?', ['o que e gestao de eventos', 'para que serve gestao de eventos', 'sobre gestao de eventos', 'modulo de eventos', 'resumo gestao de eventos', 'apresentar gestao de eventos', 'funcionalidades gestao de eventos'],
            "A Gestão de Eventos leva cada evento (feira, congresso, evento de parceiro ou fabricante, participação, iniciativa interna e agenda comercial) do escopo ao encerramento, com aprovações por alçada, SLO em cada etapa, avisos, painel e relatórios. Cada evento tem um código EV-ano-número e passa por 11 etapas: Escopo do evento, Aprovações, Brainstorm, Centro de custo, Cotação, Aprovação do marketing, Compras, Produção e logística, Preparação final, Execução e Pós-evento e encerramento. O módulo controla o fluxo de governança; não substitui o ERP nem a contabilidade. Os leads captados no evento podem ser enviados ao CRM.", [$lista]);
        $add('menu_telas', 'visao', 'Quais são as telas da Gestão de Eventos?', ['telas da gestao de eventos', 'menu da gestao de eventos', 'itens do menu eventos', 'onde fica calendario de eventos', 'menu lateral eventos', 'o que tem no modulo de eventos'],
            "No menu lateral, seção Gestão de Eventos: Eventos (a lista e o formulário de cada evento), Calendário (os eventos no mês), Painel de Eventos (indicadores, tempo por etapa e o pop-up de próximos eventos), Painel de Compras (a esteira de compras de todos os eventos), Meu Painel (aprovações e pendências suas), Relatórios (com exportação CSV) e Documentos (biblioteca de anexos). Só administradores veem Etapas e SLOs e Configurações. Cada tela aparece conforme o seu perfil; depois de instalar ou atualizar o plugin, saia e entre de novo no GLPI.", [$lista]);
        $add('perfis', 'visao', 'Quem pode ver e fazer o quê?', ['perfis de acesso eventos', 'direitos eventos', 'quem pode criar evento', 'quem pode aprovar evento', 'modulos por perfil', 'acesso por perfil eventos', 'permissoes de eventos', 'so envolvidos'],
            "O acesso é por perfil, em Administração → Perfis → aba Gestão de Eventos: ler, criar, editar, excluir, mais os direitos extras Aprovar (decidir aprovações) e Financeiro (ver valores, orçamento e a aba Financeiro) e o marcador \"só envolvidos\", que faz o perfil enxergar apenas os eventos em que atua (solicitante, dono, GP, membro do grupo de uma etapa ou aprovador). Os módulos Calendário, Painel, Compras, Aprovações, Relatórios e Documentos também são liberados por perfil, em Configurações → Acesso por perfil.", [$admin]);
        $add('criar_evento', 'criar', 'Como crio um evento?', ['criar evento', 'novo evento', 'cadastrar evento', 'registrar evento', 'abrir evento', 'criar briefing', 'definir escopo do evento'],
            "Eventos → Novo evento (precisa do direito Criar). Preencha o escopo: nome, área demandante, objetivo, escopo, cidade, datas de início e término, dono do evento, público estimado e orçamento previsto; tipo (Evento de Marketing, Participação, Evento de parceiro/fabricante, Iniciativa interna ou Agenda comercial), formato (presencial, híbrido ou remoto) e prioridade. Salve como rascunho quantas vezes quiser. Quando o escopo estiver completo, envie para a triagem; o sistema mostra o que ainda falta. O evento recebe o código EV-ano-número e a esteira começa pela etapa Escopo do evento.", [$novo, $lista]);
        $add('rascunho_triagem', 'criar', 'O que é rascunho, triagem e envio do evento?', ['rascunho do evento', 'enviar para triagem', 'evento em triagem', 'enviar escopo', 'o que falta para enviar', 'aprovacao do evento rascunho', 'evento nao avanca'],
            "O evento nasce como Rascunho e só avança quando o escopo está completo: nome, área demandante, objetivo, escopo, cidade, datas, dono, público estimado e orçamento previsto, mais o checklist de necessidades detalhado. A aprovação do evento tem estados próprios: Rascunho, Em triagem, Em aprovação, Aprovado, Rejeitado e Postergado. Enquanto estiver faltando algo, a etapa mostra em \"O que fazer agora\" exatamente o que preencher.");
        $add('antecedencia', 'criar', 'O que é a antecedência mínima do evento?', ['antecedencia minima', 'antecedencia do evento', 'prazo minimo para evento', 'dias de antecedencia', 'evento com pouca antecedencia', 'excecao de antecedencia', 'lead days'],
            "É o número mínimo de dias entre o pedido do evento e a data de início (padrão 60 dias; o administrador ajusta em Configurações → Regras gerais). Se o evento tem antecedência menor, o sistema avisa e, conforme o modo configurado, exige uma justificativa de exceção ou bloqueia o envio. A Agenda comercial não entra nesta regra.", [$admin]);
        $add('tipos_status', 'criar', 'Quais são o status, a aprovação e o status do projeto?', ['status do evento', 'situacao do evento', 'status do projeto', 'em risco evento', 'em andamento concluido cancelado', 'estados do evento', 'quatro status'],
            "São quatro indicadores separados: (1) Situação: Em andamento, Concluído ou Cancelado; (2) Etapa atual: uma das 11 etapas; (3) Aprovação: Rascunho, Em triagem, Em aprovação, Aprovado, Rejeitado ou Postergado; (4) Status do projeto: Não iniciado, Em planejamento, Em execução, Em risco, Concluído ou Cancelado. \"Em risco\" vem do semáforo: etapa atrasada, risco alto aberto, marco crítico vencido, aprovação vencida ou orçamento estourado.");
        $add('semaforo', 'criar', 'O que deixa o evento em risco (semáforo vermelho)?', ['semaforo do evento', 'evento em risco', 'por que esta em risco', 'semaforo vermelho', 'risco do evento', 'evento vermelho'],
            "O semáforo fica vermelho e o status do projeto vira Em risco quando acontece qualquer um destes: a etapa atual passou do SLO; há um risco de probabilidade ou impacto alto ainda aberto; um marco crítico venceu sem ser concluído; uma aprovação pendente passou do prazo; ou o EAC estourou o orçamento. O cabeçalho do evento lista os motivos.");
        $add('cancelar', 'criar', 'Como cancelo ou reabro um evento?', ['cancelar evento', 'reabrir evento', 'cancelar etapa', 'pular etapa', 'devolver etapa', 'concluir etapa', 'evento cancelado'],
            "Na etapa atual do evento há os botões Concluir, Devolver (volta a etapa anterior com motivo), comentar, Pular (quando a etapa não se aplica, com justificativa) e Cancelar o evento (com motivo). Cancelar encerra as aprovações pendentes e mantém o histórico. Reabrir uma etapa concluída é feito pelo mesmo painel, quando o perfil permite; tudo fica registrado na linha do tempo.");
        $add('etapas_fluxo', 'etapas', 'Quais são as etapas do fluxo e quem faz cada uma?', ['etapas do fluxo', 'etapas do evento', 'fluxo de eventos', 'fases do evento', 'quem faz cada etapa', 'ordem das etapas', '11 etapas', 'processo do evento'],
            "1. Escopo do evento (Marketing): define natureza, budget, público, datas e o checklist de necessidades. 2. Aprovações (Diretoria ou gestão responsável, conforme as alçadas). 3. Brainstorm (GP/PMO): reunião com ata, participantes e conformidade do GP. 4. Centro de custo (Gestão de Centro de Custo): devolve o número do C.C. e o GP encaminha as requisições. 5. Cotação (Compras): 3 cotações por item, com checkpoint em caso de dúvida. 6. Aprovação do marketing: autoriza a compra com uma das opções, não autoriza ou pede recotação. 7. Compras: efetua as compras autorizadas. 8. Produção e logística: peças, brindes, viagens e reservas. 9. Preparação final: checklist, contatos e contingência. 10. Execução: programação e ocorrências. 11. Pós-evento e encerramento: conciliação, resultados, leads, lições e aceite formal. Cada etapa tem um grupo responsável e um SLO em dias.", [$etapas]);
        $add('slo', 'etapas', 'O que é o SLO de cada etapa?', ['slo', 'prazo da etapa', 'etapa atrasada', 'sla do evento', 'dias por etapa', 'alerta antes do prazo', 'relogio da etapa', 'tempo da etapa'],
            "SLO é o prazo, em dias corridos, que cada etapa tem para ser concluída (por exemplo: Escopo 5, Cotação 10, Produção 20 e Encerramento 30). O relógio conta a partir do início da etapa (na Execução, a partir do início do evento). O administrador ajusta grupo responsável, SLO, alerta antes do prazo e se a etapa está ativa em Etapas e SLOs. Etapa que passa do SLO fica vermelha na linha das etapas, deixa o evento em risco e dispara o escalonamento configurado.", [$etapas]);
        $add('fazer_agora', 'etapas', 'O que é o quadro "O que fazer agora"?', ['o que fazer agora', 'dicas do evento', 'proximo passo evento', 'o que falta para concluir etapa', 'assistente de dicas', 'o que impede concluir'],
            "É o assistente de dicas na ficha do evento: mostra o que impede de concluir a etapa atual, o que é urgente, atenções, sugestões, quem deve agir e qual é a etapa seguinte. Resolva os itens listados e o botão Concluir libera.");
        $add('cotacao_etapa', 'etapas', 'Como funciona a cotação e o checkpoint?', ['cotacao', 'cotar itens', 'tres cotacoes', 'checkpoint de compras', 'duvida na cotacao', 'recotacao', 'pedir recotacao', 'propostas de fornecedores'],
            "Na etapa Cotação, Compras cota cada item do escopo (3 cotações por item, com anexo) e envia ao Marketing. Se surgir dúvida, pausa a cotação e abre um checkpoint com o Marketing e o GP, com ata. Na etapa seguinte, Aprovação do marketing, o Marketing autoriza a compra com uma das opções, não autoriza (com justificativa) ou pede recotação. Só depois Compras efetua a compra. As propostas ficam na aba Cotação; use a estrela para escolher a vencedora.");
        $add('abas_evento', 'abas', 'Quais abas o evento tem?', ['abas do evento', 'abas da ficha do evento', 'ficha do evento', 'telas do evento', 'onde registro no evento'],
            "A ficha do evento tem uma aba por etapa: Escopo do evento, Aprovações, Brainstorm (com o plano do projeto), Centro de custo, Cotação, Aprovação do marketing, Compras, Produção e logística (reúne Marketing, Logística e Viagens), Preparação final (Checklists), Execução e Encerramento. Há ainda Financeiro (só com o direito Financeiro), Avisos, Linha do tempo, Documentos e o Acompanhamento (cabeçalho, linha das etapas e o quadro O que fazer agora).");
        $add('aba_marketing', 'abas', 'O que tem na aba Marketing?', ['aba marketing', 'convidados do evento', 'importar convidados', 'brindes do evento', 'patrocinadores', 'pecas de comunicacao', 'programacao do evento', 'palestrantes', 'kpis do evento'],
            "Na aba Marketing (dentro de Produção e logística): público estimado, convidados e confirmados; galeria de brindes com foto, quantidade e fornecedor; plano de comunicação e peças (Rascunho, Em aprovação, Aprovada, Publicada); convidados com importação de planilha Excel (baixe o modelo; colunas Nome, Empresa, Perfil e Situação); patrocinadores e fabricantes (previsto, comprometido e recebido, que entram como receita no Financeiro); programação e palestrantes; objetivos e KPIs comparados no encerramento; e os Leads captados, que podem ser enviados ao CRM.");
        $add('aba_viagens', 'abas', 'Como funciona a simulação de viagens?', ['viagens do evento', 'simulador de viagens', 'custo de viagem', 'uber viagem', 'viajantes', 'tarifa de viagem', 'aereo evento'],
            "Na aba Viagens (Produção e logística) adicione cada viajante com nome, modo (Uber, veículo próprio ou Uber + aéreo) e CEPs de origem e destino. O sistema calcula a distância e estima os trechos (ida, volta, hotel e refeição) com as tarifas vigentes (versionadas em Configurações → Tarifas). É uma estimativa preliminar, nunca preço contratual; o botão Vincular ao EAC leva o total ao EAC sem mexer no Budget.");
        $add('aba_logistica', 'abas', 'O que registro em Logística, Checklists e Execução?', ['aba logistica', 'checklist do evento', 'checklists criticos', 'preparacao final', 'ocorrencias do evento', 'execucao do evento', 'contingencia'],
            "Logística controla entregas, reservas e dependências. Checklists (Preparação final) reúne os itens por fase; os críticos precisam estar feitos para concluir as etapas de Produção e Preparação final, e o aceite de prontidão é do GP e do Marketing. Em Execução registre a programação cumprida, as ocorrências (abertas e resolvidas) e a presença dos convidados; custos emergenciais seguem para exceção.");
        $add('encerramento', 'abas', 'Como encerro o evento?', ['encerrar evento', 'encerramento do evento', 'pos evento', 'definition of done', 'dod', 'aceite formal', 'licoes aprendidas', 'conciliacao', 'dossie do evento', 'relatorio final do evento'],
            "Na aba Encerramento (etapa Pós-evento e encerramento): concilie os lançamentos financeiros, registre os resultados contra as metas dos KPIs, os leads, as lições aprendidas e os arquivos, cumpra o Definition of Done e colete o aceite formal do dono do evento. Ao concluir, o ciclo fecha e o dossiê do evento é gerado, com o relatório final.");
        $add('aba_avisos', 'abas', 'Como funcionam os avisos de cada evento?', ['avisos do evento', 'contagem regressiva', 'pop up de evento', 'notificacoes de evento', 'teams eventos', 'avisar antes do evento', 'sino de avisos'],
            "Cada etapa abre um chamado para o grupo responsável e os avisos chegam no sino do GLPI, em pop-up e, se configurado, no Teams. Em cada evento a aba Avisos define a regra: quem avisar e quando. Há também a contagem regressiva dos próximos eventos, com pop-up e som, no Painel, e uma ação automática para atrasos.", [$admin]);
        $add('compras_bloqueio', 'compras', 'O que bloqueia uma contratação?', ['bloqueio de compra', 'nao consigo contratar', 'compra bloqueada', 'contratacao recusada', 'pre requisitos da compra', 'operacao bloqueada', 'saldo insuficiente evento'],
            "O sistema recusa a contratação (e registra \"Operação bloqueada\" na linha do tempo) se faltar: evento aprovado pela Diretoria; participação confirmada (link do contrato ou documento); centro de custo informado; orçamento base aprovado na aba Financeiro; saldo disponível (Budget menos realizado e comprometido) para o valor; e a aprovação da compra pela alçada. A faixa vermelha na aba Compras lista o que impede; verde significa liberado.", [$compras]);
        $add('compras_caminho', 'compras', 'Qual é o caminho de uma compra?', ['caminho da compra', 'etapas da compra', 'status da compra', 'requisicao pedido pago', 'contrato aditivo', 'recebimento nf', 'fluxo de compras'],
            "Requisição → Cotação → Negociação → Em aprovação → Contrato → Pedido emitido → Produção/recebimento → Pago. Cada compra liga a uma linha do orçamento (o comprometido e o pago vêm das compras; sem linha nasce uma \"fora do Budget\" para o estouro aparecer). Aditivos só alteram o valor depois de aprovados. O Painel de Compras mostra a esteira de todos os eventos e com quem está cada requisição.", [$compras]);
        $add('financeiro', 'compras', 'O que mostra a aba Financeiro?', ['aba financeiro', 'budget eac realizado', 'orcamento do evento', 'lancamentos financeiros', 'orcamento base', 'saldo do evento', 'receita do evento', 'despesas por categoria'],
            "Mostra Budget, EAC (estimativa no término), comprometido em aberto, realizado, saldo, receita e resultado líquido; o orçamento base (botão Solicitar aprovação com a soma do Budget de despesas); os lançamentos (despesa ou receita, categoria, fornecedor, NF, centro de custo e situação Previsto, Comprometido, Realizado, Conciliado ou Cancelado); e as despesas por categoria com o desvio. Saldo negativo bloqueia novas contratações até uma revisão do orçamento ser aprovada. Só aparece para perfis com o direito Financeiro.");
        $add('leads_captar', 'leads', 'Como registro os leads captados no evento?', ['leads do evento', 'captar leads', 'registrar lead no evento', 'leads captados', 'cadastrar lead evento', 'lead de evento', 'temperatura do lead'],
            "Abra o evento, aba Marketing, bloco Leads captados, e cadastre cada contato: nome, empresa, cargo, e-mail, telefone, interesse (Segurança, Cloud, Infraestrutura, Software e licenças, Serviços...), temperatura (Quente, Morno ou Frio) e observações. Os leads podem ser registrados durante o evento e conferidos no encerramento.");
        $add('leads_crm', 'leads', 'Como envio os leads do evento para o CRM?', ['enviar leads para o crm', 'leads para o crm', 'mandar leads crm', 'leads foram para o crm', 'integracao com crm', 'gestao de leads', 'botao enviar leads'],
            "Na aba Marketing do evento, o cartão Leads do evento mostra quantos leads ainda não foram enviados e o botão Enviar leads para o CRM (precisa de permissão para editar o evento e do plugin CRM ativo). Cada lead vai para CRM → Gestão de Leads, onde o Comercial contata, qualifica e converte em oportunidade. O envio não duplica: leads já enviados ficam marcados como Enviado ao CRM, e um que já existia no CRM é só reconhecido. O evento registra na linha do tempo quantos foram enviados.");
        $add('leads_botao', 'leads', 'Por que o botão Enviar leads para o CRM está cinza?', ['botao enviar leads cinza', 'enviar leads desabilitado', 'nao consigo enviar leads', 'botao leads bloqueado', 'crm nao esta ativo'],
            "Ou não há leads com situação Novo no evento (todos já foram enviados ou ainda não foram cadastrados), ou você não pode editar o evento, ou o plugin CRM não está ativo neste GLPI.");
        $add('leads_depois', 'leads', 'O que acontece com o lead depois de ir para o CRM?', ['lead no crm', 'o que o comercial faz com o lead', 'converter lead em oportunidade', 'status do lead crm', 'lead convertido', 'acompanhar lead'],
            "No CRM o lead entra como Novo em Gestão de Leads, com o evento de origem. O Comercial muda a situação (Contatado, Qualificado, Descartado) e, quando há interesse, usa Converter em oportunidade, que cria a oportunidade no funil já com os dados do contato. O alerta Novo lead avisa a equipe comercial se os avisos do CRM estiverem ligados.");
        $add('calendario', 'painel', 'Como uso o calendário de eventos?', ['calendario de eventos', 'agenda de eventos', 'eventos no mes', 'ver eventos no calendario', 'marcos no calendario', 'filtrar calendario'],
            "Eventos → Calendário mostra cada evento como uma barra nos dias em que acontece (verde concluído, azul em andamento, vermelha etapa atrasada, âmbar aguardando aprovação, cinza rascunho, tracejada cancelado), com marcas de marcos (bandeira), prazos críticos (alarme) e aprovações com vencimento. Passe o mouse para os detalhes, clique para abrir o evento ou o resumo do dia, e filtre por tipo, GP e fabricante/parceiro. Alterne entre calendário e lista.", [$cal]);
        $add('painel_eventos', 'painel', 'O que mostra o Painel de Eventos?', ['painel de eventos', 'indicadores de eventos', 'ciclo medio', 'tempo por etapa', 'budget eac painel', 'devolucoes de etapa', 'dashboard de eventos'],
            "Oito cartões (Em andamento, Concluídos, Ciclo médio contra a meta, Etapas no SLO, Aprovações pendentes, Devoluções, Em risco e Budget × EAC), o tempo médio por etapa contra o SLO, a esteira com os eventos em cada etapa, as etapas atrasadas, o que está com você e os próximos eventos. Os filtros do topo valem para o painel inteiro; clicar em um cartão abre o resumo no painel lateral.", [$painel]);
        $add('proximos_popup', 'painel', 'Como vejo os próximos eventos com a contagem regressiva?', ['proximos eventos', 'popup de proximos eventos', 'contagem regressiva', 'quando e o proximo evento', 'proximo evento'],
            "No Painel de Eventos, o botão Próximos eventos abre o pop-up com a contagem (dias, horas, minutos e segundos), o nome, a data, o local, o tipo, a etapa, a aprovação, o selo de risco e o GP de cada evento da janela configurada. A barra lateral fica azul, âmbar (menos de 7 dias) ou vermelha (menos de 48 horas). Também pode perguntar aqui: \"Quais são os próximos eventos?\".", [$painel]);
        $add('relatorios', 'painel', 'Como exporto relatórios e documentos de eventos?', ['relatorios de eventos', 'exportar eventos', 'csv de eventos', 'relatorio financeiro eventos', 'biblioteca de documentos', 'documentos dos eventos', 'demonstrativo'],
            "Relatórios traz relatórios gerenciais com filtros e exportação CSV (eventos, financeiro, SLO por etapa, aprovações e viagens); os financeiros só aparecem para quem tem o direito Financeiro. O relatório final de cada evento fica na aba Encerramento. Em Documentos está a biblioteca de todos os anexos (contratos, NFs, comprovantes, peças, atas): PDF e imagens abrem no painel lateral e as pastas filtram por evento, categoria e etapa.", [$rel, $docs]);
        $add('aprovacao_como', 'aprov', 'Como aprovo, rejeito ou postergo?', ['aprovar evento', 'rejeitar evento', 'postergar', 'minhas pendencias', 'aprovacao pendente', 'fila de aprovacao', 'decisoes de aprovacao', 'onde aprovo'],
            "Em Meu Painel (ou na aba Aprovações do evento) estão suas pendências, com os botões Aprovar, Rejeitar e Postergar; a fila por alçada mostra o que está com outras pessoas (vermelho quando vencido) e as últimas decisões ficam registradas. Nenhuma despesa é comprometida sem a aprovação formal registrada. Para decidir é preciso o direito Aprovar e ser o aprovador da alçada. Rejeitar e postergar pedem justificativa.", [$aprov]);
        $add('alcadas', 'aprov', 'O que são as alçadas de aprovação?', ['alcadas', 'alcada de aprovacao', 'quem aprova', 'faixa de valor', 'aprovador do evento', 'aprovacao por valor', 'diretoria aprova'],
            "Alçada define quem aprova o quê e em qual faixa de valor: a entrada do evento, o orçamento base, compras, aditivos e exceções. O administrador cadastra as alçadas (aprovador ou grupo, faixa e prazo) em Configurações → Alçadas. Quando uma aprovação vence, o evento fica em risco e o escalonamento avisa a gestão.", [$admin]);
        $add('config_etapas', 'admin', 'Como configuro as etapas, grupos e SLOs?', ['configurar etapas', 'etapas e slos', 'grupo responsavel etapa', 'mudar slo', 'desativar etapa', 'configurar fluxo eventos'],
            "Em Etapas e SLOs (só administradores) defina, para cada etapa, o grupo do GLPI que a executa (recebe o chamado e os avisos), o SLO em dias corridos, o alerta antes do prazo, o relógio e se a etapa está ativa. A ordem e a regra para concluir cada etapa vêm do processo e são fixas.", [$etapas]);
        $add('config_gerais', 'admin', 'O que há em Configurações do módulo?', ['configuracoes da gestao de eventos', 'regras gerais eventos', 'categorias financeiras', 'tarifas de viagem', 'integracao uber', 'acesso por perfil modulos', 'abas de configuracao'],
            "Configurações tem sete abas: Alçadas, Regras gerais (antecedência mínima e modo, tolerâncias, chamados), Categorias financeiras, Tarifas de viagem (versionadas), Integração Uber (opcional), Avisos e contagem, e Acesso por perfil (quais módulos cada perfil vê).", [$admin]);
        $add('instalar_eventos', 'admin', 'Como instalo ou atualizo a Gestão de Eventos?', ['instalar gestao de eventos', 'atualizar gestao de eventos', 'plugin gestaoeventos', 'ativar eventos', 'menu nao aparece eventos', 'versao eventos'],
            "Copie a pasta para plugins/gestaoeventos e, em Configurar → Plugins, clique em Instalar e Ativar (ou php bin/console plugin:install gestaoeventos e plugin:activate gestaoeventos). Depois de atualizar, rode o plugin:install de novo, saia e entre no GLPI para o menu e os direitos aparecerem. Libere o direito em Administração → Perfis → aba Gestão de Eventos. O CRM e o Escalations são opcionais: o módulo funciona sem eles.");
        $add('erro_nao_vejo', 'erros', 'Não encontro um evento que deveria existir', ['nao encontro evento', 'evento sumiu', 'nao vejo o evento', 'evento nao aparece', 'evento nao aparece na lista', 'nao acho o evento'],
            "Veja: (1) a lista tem filtros de situação, etapa e datas: limpe-os; (2) rascunhos só aparecem para quem os criou e para os administradores; (3) se o seu perfil é \"só envolvidos\", você vê só os eventos em que atua (solicitante, dono, GP, grupo de etapa ou aprovador); (4) o evento pode estar cancelado ou concluído, o que muda a situação mostrada.", [$lista]);
        $add('erro_nao_avanca', 'erros', 'Por que não consigo concluir a etapa?', ['nao consigo concluir etapa', 'botao concluir bloqueado', 'etapa nao avanca', 'o que falta para concluir', 'concluir etapa erro', 'evento travado'],
            "O botão Concluir só libera quando a regra da etapa foi cumprida: por exemplo, escopo completo com antecedência, aprovação da diretoria, brainstorm com ata e conformidade do GP, número do centro de custo, todos os itens cotados, compras autorizadas efetuadas, checklists críticos sem pendência ou Definition of Done. O quadro \"O que fazer agora\" lista exatamente o que falta; resolva e conclua de novo.");
        $add('erro_leads_crm', 'erros', 'Enviei os leads, mas não aparecem no CRM', ['leads nao aparecem no crm', 'lead nao chegou no crm', 'enviei leads e nao vejo', 'gestao de leads vazia', 'lead enviado sumiu'],
            "Confira: (1) o evento mostra os leads como Enviado ao CRM; (2) no CRM, abra Gestão de Leads e limpe os filtros (situação e evento); (3) quem não tem o direito do CRM não vê a lista; (4) lead repetido (mesmo e-mail no mesmo evento) entra uma vez só e a mensagem do envio diz quantos já existiam.");

        return $T;
    }

    /** Atalhos (rótulo, ícone, pergunta) de assuntos da Gestão de Eventos. */
    private static function chips(array $keys, int $max = 6): array
    {
        $T = self::topics();
        $out = [];
        foreach ($keys as $k) {
            if (isset($T[$k]) && count($out) < $max) {
                $out[] = ['label' => $T[$k][1], 'icon' => self::GROUPS[$T[$k][0]][1] ?? 'ti-help-circle', 'ask' => $T[$k][1]];
            }
        }
        return $out;
    }

    /** Saudação do assunto: duas listas de atalhos (o que consultar e como usar). */
    public static function examples(): array
    {
        $consult = [
            ['label' => 'Próximos eventos', 'icon' => 'ti-calendar-event', 'ask' => 'Quais são os próximos eventos?'],
            ['label' => 'Eventos em andamento', 'icon' => 'ti-progress', 'ask' => 'Quais eventos estão em andamento?'],
            ['label' => 'Eventos atrasados', 'icon' => 'ti-alert-triangle', 'ask' => 'Quais eventos estão atrasados?'],
            ['label' => 'Aprovações pendentes', 'icon' => 'ti-checklist', 'ask' => 'Quais aprovações estão pendentes?'],
            ['label' => 'Leads enviados ao CRM', 'icon' => 'ti-user-star', 'ask' => 'Quantos leads foram para o CRM?'],
            ['label' => 'Eventos deste mês', 'icon' => 'ti-calendar', 'ask' => 'Quais eventos acontecem neste mês?'],
        ];
        return [
            ['title' => 'Consultar agora', 'icon' => 'ti-search', 'chips' => $consult],
            ['title' => 'Como usar a Gestão de Eventos', 'icon' => 'ti-help-circle', 'chips' => self::chips(['criar_evento', 'etapas_fluxo', 'leads_crm', 'aprovacao_como', 'compras_bloqueio', 'antecedencia'], 6)],
        ];
    }

    // ------------------------------------------------------------------ casamento das perguntas com os assuntos

    private const HOWTO_RE = '/\b(como|onde|o que|oque|por que|porque|posso|consigo|preciso|devo|para que|significa|quando|qual a regra|quais as regras)\b/';

    private static function topicAnswer(string $q, string $f, bool $strict, bool $lenient = true): ?array
    {
        $qs = self::stems($q);
        if (!$qs) {
            return null;
        }
        $howto = (bool) preg_match(self::HOWTO_RE, $f);
        $best = '';
        $bestScore = 0;
        foreach (self::topics() as $key => [, $title, $words]) {
            $score = 0;
            foreach (array_merge($words, [$title]) as $i => $w) {
                $ws = self::stems($w);
                if (!$ws || array_diff($ws, $qs)) {
                    continue;
                }
                $score = max($score, count($ws) * 2 + ($i === count($words) ? 2 : 0));
            }
            if ($score > $bestScore) {
                [$best, $bestScore] = [$key, $score];
            }
        }
        // telas da Gestão de Eventos, sem acerto exato: tenta pelo vocabulário (radicais parecidos); responde o melhor e oferece os parecidos
        if ($best === '' && $strict && $lenient && self::onTopic($f) && ($len = self::lenient($qs))) {
            [$key, $others] = $len;
            [$text, $actions, $chips] = self::render($key);
            $alt = self::chips($others, 2);
            return ['Acho que você quer saber isto:' . "\n\n" . $text, $actions, array_merge($alt, array_slice($chips, 0, 2))];
        }
        // conversa geral: precisa de uma frase de ao menos 2 palavras (ou 1 palavra, mas em pergunta de "como/onde"); nas telas da Gestão de Eventos qualquer acerto vale
        if ($best === '' || (!$strict && $bestScore < 4 && !($bestScore >= 2 && $howto))) {
            return null;
        }
        return self::render($best);
    }

    /** A pergunta fala de algo da Gestão de Eventos? Sem isso, o assistente não "adivinha" por palavras soltas. */
    private static function onTopic(string $f): bool
    {
        return self::anchored($f) || (bool) preg_match('/\b(evento\w*|etapa\w*|slo|aprov\w*|alcada\w*|compra\w*|cotac\w*|financeir\w*|orcament\w*|budget|eac|viage\w*|convidad\w*|brinde\w*|lead\w*|crm|checklist\w*|calendario|painel|relatorio\w*|documento\w*|aba|abas|escopo|briefing|centro de custo|fornecedor\w*|contrat\w*|encerr\w*|execuc\w*|producao|logistica|marketing|prazo\w*|semaforo|risco)\b/', $f);
    }

    /** Radicais "parecidos" (mesmo começo): mudar/mudo, fechar/fechamento. */
    private static function same(string $a, string $b): bool
    {
        if ($a === $b) {
            return true;
        }
        $n = min(strlen($a), strlen($b));
        $c = 0;
        while ($c < $n && $a[$c] === $b[$c]) {
            $c++;
        }
        return $c >= 4 || ($c >= 3 && $n <= 5);
    }

    /** Melhor assunto por vocabulário: cobre a maior parte das palavras da pergunta. @return array{0:string,1:array}|null chave e os parecidos */
    private static function lenient(array $qs): ?array
    {
        $qs = array_values(array_filter($qs, fn ($w) => strlen($w) >= 3));
        if (count($qs) < 2) {
            return null;
        }
        $scored = [];
        foreach (self::topics() as $key => [, $title, $words]) {
            $bag = [];
            foreach (array_merge($words, [$title]) as $w) {
                $bag = array_merge($bag, self::stems($w));
            }
            $bag = array_unique($bag);
            $hits = 0;
            foreach ($qs as $q) {
                foreach ($bag as $b) {
                    if (self::same($q, $b)) {
                        $hits++;
                        break;
                    }
                }
            }
            if ($hits >= 2 && $hits / count($qs) >= 0.6) {
                $scored[$key] = $hits / count($qs) + $hits / 100 - count($bag) / 10000;
            }
        }
        if (!$scored) {
            return null;
        }
        arsort($scored);
        $keys = array_keys($scored);
        return [$keys[0], array_slice($keys, 1, 2)];
    }

    private static function render(string $key): array
    {
        $T = self::topics();
        [$group, $title, , $text, $buttons] = $T[$key];
        $actions = [];
        foreach ($buttons as [$label, $icon, $path]) {
            $actions[] = ['kind' => 'app', 'label' => $label, 'icon' => $icon, 'url' => Menu::url($path)];
        }
        // outras dúvidas do mesmo grupo
        $sibs = array_values(array_filter(array_keys($T), fn ($k) => $k !== $key && $T[$k][0] === $group));
        shuffle($sibs);
        return [$title . "\n\n" . $text, $actions, self::chips(array_slice($sibs, 0, 3), 3)];
    }

    // ------------------------------------------------------------------ consultas ao vivo (com as permissões de quem pergunta)

    private static function day(?string $d): string
    {
        return $d ? date('d/m/Y', strtotime($d)) : '—';
    }

    /** Eventos que a pessoa pode ver (rascunhos só os dela; perfil "só envolvidos" respeita o escopo). */
    private static function events(array $where = [], string $order = 'date_start ASC', int $limit = 500): array
    {
        global $DB;
        $t = Evento::getTable();
        $me = (int) Session::getLoginUserID();
        $crit = ['is_deleted' => 0] + Acesso::scope($t) + $where;
        $rows = iterator_to_array($DB->request(['FROM' => $t, 'WHERE' => $crit, 'ORDER' => [$order], 'LIMIT' => $limit]), false);
        return array_values(array_filter($rows, fn ($r) => !(int) ($r['is_draft'] ?? 0) || (int) ($r['users_id_requester'] ?? 0) === $me || Session::haveRight('config', UPDATE)));
    }

    private static function evLink(array $r): array
    {
        return ['kind' => 'app', 'label' => ($r['code'] ?: 'Evento') . ' · ' . mb_substr((string) $r['name'], 0, 26), 'icon' => 'ti-calendar-event', 'url' => Evento::getFormURLWithID((int) $r['id'])];
    }

    private static function evLine(array $r): string
    {
        $phase = !empty($r['current_phase']) ? Fase::name((string) $r['current_phase']) : '—';
        $appr = Evento::APPROVAL[$r['approval_status'] ?? ''][0] ?? '—';
        return '• ' . ($r['code'] ?: '') . ' · ' . $r['name'] . ' · ' . self::day($r['date_start']) . (!empty($r['city']) ? ' · ' . $r['city'] : '') . ' · etapa: ' . $phase . ' · ' . $appr;
    }

    private static function pendingApprovals(): array
    {
        global $DB;
        $me = (int) Session::getLoginUserID();
        $out = [];
        foreach ($DB->request(['FROM' => Aprovacao::getTable(), 'WHERE' => ['status' => 'pending'], 'LIMIT' => 500]) as $r) {
            if (in_array($me, Aprovacao::approverIds($r), true)) {
                $out[] = $r;
            }
        }
        return $out;
    }

    /** Próximos eventos (início de hoje em diante). @return array{0:string,1:array} */
    private static function upcoming(string $f): array
    {
        [$from, $to, $label] = self::period($f);
        $where = ['status' => Evento::OPEN, 'is_draft' => 0];
        if ($from && $label !== '' && $label !== 'hoje') {
            $where[] = ['date_start' => ['>=', substr($from, 0, 10)]];
            if ($to) {
                $where[] = ['date_start' => ['<', substr($to, 0, 10)]];
            } elseif (in_array($label, ['neste mês'], true)) {
                $where[] = ['date_start' => ['<', date('Y-m-01', strtotime('+1 month'))]];
            }
            $title = 'Eventos ' . $label;
        } else {
            $where[] = ['date_start' => ['>=', date('Y-m-d')]];
            $title = 'Próximos eventos';
        }
        $rows = self::events($where, 'date_start ASC', 8);
        if (!$rows) {
            return [$title . ': não há eventos para esse período entre os que você pode ver.', []];
        }
        $days = fn ($d) => max(0, (int) floor((strtotime($d) - strtotime(date('Y-m-d'))) / 86400));
        $lines = array_map(fn ($r) => self::evLine($r) . ' · em ' . $days($r['date_start']) . ' dia(s)', $rows);
        return [$title . ' (' . count($rows) . "):\n" . implode("\n", $lines), array_map([self::class, 'evLink'], array_slice($rows, 0, 4))];
    }

    private static function inProgress(): array
    {
        $rows = self::events(['status' => Evento::OPEN, 'is_draft' => 0], 'date_start ASC', 12);
        if (!$rows) {
            return ['Não há eventos em andamento entre os que você pode ver.', []];
        }
        return ['Eventos em andamento (' . count($rows) . "):\n" . implode("\n", array_map([self::class, 'evLine'], $rows)), array_map([self::class, 'evLink'], array_slice($rows, 0, 4))];
    }

    /** Eventos com semáforo vermelho (etapa atrasada, risco alto, marco crítico ou aprovação vencida). */
    private static function attention(): array
    {
        $late = [];
        foreach (self::events(['status' => Evento::OPEN, 'is_draft' => 0], 'date_start ASC', 200) as $r) {
            $ev = new Evento();
            if (!$ev->getFromDB((int) $r['id'])) {
                continue;
            }
            if ($why = Evento::semaforo($ev)) {
                $late[] = [$r, $why];
            }
        }
        if (!$late) {
            return ['Nenhum evento em andamento está em risco ou atrasado agora.', []];
        }
        $lines = array_map(fn ($x) => self::evLine($x[0]) . "\n   ↳ " . implode('; ', $x[1]), array_slice($late, 0, 8));
        return ['Eventos em risco ou atrasados (' . count($late) . "):\n" . implode("\n", $lines), array_map(fn ($x) => self::evLink($x[0]), array_slice($late, 0, 4))];
    }

    private static function approvals(): array
    {
        $rows = self::pendingApprovals();
        $link = ['kind' => 'app', 'label' => 'Abrir Meu Painel', 'icon' => 'ti-checklist', 'url' => Menu::url('/front/aprovacoes.php')];
        if (!$rows) {
            return ['Você não tem aprovações esperando a sua decisão agora.', [$link]];
        }
        $lines = [];
        foreach (array_slice($rows, 0, 8) as $r) {
            $ev = new Evento();
            $name = $ev->getFromDB((int) $r['plugin_gestaoeventos_eventos_id']) ? ($ev->fields['code'] . ' · ' . $ev->fields['name']) : 'evento';
            $lines[] = '• ' . $name . ' · ' . ($r['label'] ?: ($r['kind'] ?? '')) . (!empty($r['date_due']) ? ' · prazo ' . self::day($r['date_due']) : '');
        }
        return ['Aprovações esperando a sua decisão (' . count($rows) . "):\n" . implode("\n", $lines), [$link]];
    }

    /** Leads dos eventos: captados, enviados ao CRM e o que o CRM fez com eles. */
    private static function leads(string $f): array
    {
        global $DB;
        $evs = self::events([], 'date_start DESC', 300);
        $ids = array_map(fn ($r) => (int) $r['id'], $evs);
        if (!$ids) {
            return ['Não há eventos para você consultar.', []];
        }
        $names = array_column($evs, null, 'id');
        $per = [];
        foreach ($DB->request(['SELECT' => ['plugin_gestaoeventos_eventos_id', 'status'], 'FROM' => Registro::getTable(), 'WHERE' => ['kind' => 'lead_contato', 'plugin_gestaoeventos_eventos_id' => $ids]]) as $r) {
            $e = (int) $r['plugin_gestaoeventos_eventos_id'];
            $per[$e]['total'] = ($per[$e]['total'] ?? 0) + 1;
            if ($r['status'] === Leads::SENT) {
                $per[$e]['sent'] = ($per[$e]['sent'] ?? 0) + 1;
            }
        }
        if (!$per) {
            return ['Ainda não há leads captados nos eventos que você pode ver. Cadastre-os na aba Marketing do evento (bloco Leads captados).', []];
        }
        $tot = array_sum(array_column($per, 'total'));
        $sent = array_sum(array_map(fn ($p) => $p['sent'] ?? 0, $per));
        $out = "Leads dos eventos: $tot captado(s), $sent enviado(s) ao CRM e " . ($tot - $sent) . " aguardando envio.\n";
        uasort($per, fn ($a, $b) => $b['total'] <=> $a['total']);
        $links = [];
        foreach (array_slice($per, 0, 8, true) as $id => $p) {
            $r = $names[$id];
            $out .= '• ' . $r['code'] . ' · ' . $r['name'] . ': ' . $p['total'] . ' lead(s), ' . ($p['sent'] ?? 0) . ' no CRM' . (($p['sent'] ?? 0) < $p['total'] ? ' (' . ($p['total'] - ($p['sent'] ?? 0)) . ' pendente(s))' : '') . "\n";
            if (count($links) < 3) {
                $links[] = self::evLink($r);
            }
        }
        // o que o CRM fez com eles (só se o plugin está ativo e a pessoa pode ver)
        if (Leads::crmAvailable() && Session::haveRight(\GlpiPlugin\Crm\Lead::$rightname, READ) && $DB->tableExists(\GlpiPlugin\Crm\Lead::getTable())) {
            $by = [];
            foreach ($DB->request(['SELECT' => ['status'], 'FROM' => \GlpiPlugin\Crm\Lead::getTable(), 'WHERE' => ['event_id' => $ids]]) as $r) {
                $by[$r['status']] = ($by[$r['status']] ?? 0) + 1;
            }
            if ($by) {
                $parts = [];
                foreach (\GlpiPlugin\Crm\Lead::STATUSES as $k => $def) {
                    if (!empty($by[$k])) {
                        $parts[] = $by[$k] . ' ' . mb_strtolower($def[0]);
                    }
                }
                $out .= "\nNo CRM (Gestão de Leads): " . implode(', ', $parts) . '.';
                $links[] = ['kind' => 'app', 'label' => 'Gestão de Leads (CRM)', 'icon' => 'ti-user-star', 'url' => '/plugins/crm/front/leads.php'];
            }
        }
        return [rtrim($out), $links];
    }

    private static function period(string $f): array
    {
        $months = ['janeiro' => 1, 'fevereiro' => 2, 'marco' => 3, 'abril' => 4, 'maio' => 5, 'junho' => 6, 'julho' => 7, 'agosto' => 8, 'setembro' => 9, 'outubro' => 10, 'novembro' => 11, 'dezembro' => 12];
        $names = [1 => 'janeiro', 2 => 'fevereiro', 3 => 'março', 4 => 'abril', 5 => 'maio', 6 => 'junho', 7 => 'julho', 8 => 'agosto', 9 => 'setembro', 10 => 'outubro', 11 => 'novembro', 12 => 'dezembro'];
        if (preg_match('/\bhoje\b/', $f)) {
            return [date('Y-m-d 00:00:00'), null, 'hoje'];
        }
        if (preg_match('/\b(este|esse|neste|nesse) mes\b|\bmes atual\b|\bno mes\b/', $f)) {
            return [date('Y-m-01 00:00:00'), null, 'neste mês'];
        }
        if (preg_match('/\b(' . implode('|', array_keys($months)) . ')\b(?: de (20\d\d))?/', $f, $m)) {
            $mo = $months[$m[1]];
            $y = (int) ($m[2] ?? 0) ?: (int) date('Y');
            return [sprintf('%04d-%02d-01 00:00:00', $y, $mo), date('Y-m-01 00:00:00', strtotime(sprintf('%04d-%02d-01 +1 month', $y, $mo))), 'em ' . $names[$mo] . ' de ' . $y];
        }
        return [null, null, ''];
    }

    private static function dynamic(string $q, string $f): ?array
    {
        $ask = (bool) preg_match('/\b(quais|quantos?|quantas?|quem|lista\w*|mostr\w*|status|situacao|como (esta|estao|anda|andam)|me (diga|fale|informe)|tenho|ha|existem?)\b/', $f);
        if (!$ask) {
            return null;
        }
        $leads = (bool) preg_match('/\bleads?\b/', $f);
        if ($leads && preg_match('/\b(crm|enviad\w*|foram|mandad\w*|captad\w*|evento\w*)\b/', $f) && !preg_match('/\bcomo\b/', $f)) {
            return self::leads($f);
        }
        if (preg_match('/\baprovacoes?\b|\bpendencias?\b/', $f) && preg_match('/\b(pendentes?|esperando|aguardando|minhas?|tenho)\b/', $f)) {
            return self::approvals();
        }
        if (preg_match('/\b(atrasad\w*|em risco|risco|vermelh\w*|com problema)\b/', $f) && preg_match('/\beventos?\b/', $f)) {
            return self::attention();
        }
        if (preg_match('/\beventos?\b/', $f) && preg_match('/\b(proxim\w*|futuros?|vem ai|acontecem|acontece|agendad\w*|calendario)\b/', $f)) {
            return self::upcoming($f);
        }
        if (preg_match('/\beventos?\b/', $f) && preg_match('/\b(andamento|abertos?|ativos?|em curso|correndo)\b/', $f)) {
            return self::inProgress();
        }
        return null;
    }
}
