from helpers import *
from ev_a import *


def etapa(n, nome, area, slo, req, para, tela, passos, campos, nxt, devolver, erros, figs=None, extra=""):
    NAV.append(("sub", "e%d" % n, "%d. %s" % (n, nome), "Etapa a etapa" if n == 1 else None))
    h = '<div class="phase" id="e%d"><h3><span class="num">%d</span>%s</h3>' % (n, n, nome)
    h += '<div class="meta"><span>Área: %s</span><span>SLO: %s</span><span>Para concluir: %s</span></div>' % (area, slo, req)
    h += "<h4>Para que serve</h4><p>%s</p>" % para
    h += "<h4>Onde fazer</h4><p>%s</p>" % tela
    h += "".join(figs or [])
    h += "<h4>Passo a passo</h4>" + steps(passos)
    if campos:
        h += "<h4>O que exige</h4>" + table(["Exigência", "Como cumprir"], campos)
    h += extra
    h += "<h4>Ao concluir</h4>" + ul([
        "A passagem fica registrada na <b>linha do tempo</b>: início, fim, duração contra o SLO, quem concluiu e o comentário.",
        "O <b>chamado</b> da etapa é resolvido e o Gantt do evento é atualizado.",
        "O evento segue: " + nxt,
        "A área da nova etapa recebe o aviso <b>“Nova etapa para sua área”</b> (sino, pop-up e Teams) e abre-se um chamado para o grupo dela.",
    ])
    h += "<h4>Se precisar devolver</h4><p>%s</p>" % devolver
    h += "<h4>Erros comuns</h4>" + ul(erros)
    h += "</div>"
    return h


def etapas():
    o = []
    o.append(sec("etapas", 6, "Etapa a etapa: o fluxo de 8 etapas"))
    o.append("<p>Cada seção abaixo segue o mesmo roteiro: para que serve, onde fazer, passo a passo, o que a etapa exige, o que acontece ao concluir, como devolver e erros comuns.</p>")

    o.append(etapa(1, "Solicitação e briefing", "Marketing", "3 dias", "briefing completo · triagem aceita · antecedência (ou exceção aprovada)",
        "O Marketing faz a <b>triagem</b> do briefing enviado pelo solicitante: confere se está claro, completo e viável. É o filtro antes de pedir a aprovação da diretoria.",
        "Aba <b>Evento</b> (cartão da etapa). O briefing é preenchido na seção 4.",
        ["O solicitante envia o briefing (“Enviar à triagem do Marketing”); o evento fica <b>Em triagem</b> e o Marketing é avisado.",
         "O Marketing abre o evento. No cartão da etapa aparecem o campo de <b>observação</b> e os botões <b>Aceitar triagem</b> e <b>Devolver ao solicitante</b>.",
         "Briefing bom: clique em <b>Aceitar triagem</b>. Falta algo: escreva o motivo (obrigatório) e clique em <b>Devolver ao solicitante</b>; o evento volta a rascunho e conta como devolução.",
         "Se a antecedência for menor que o mínimo e o modo for “exigir exceção”, a aprovação da exceção precisa estar concluída (aba Aprovações).",
         "Com tudo preenchido, clique em <b>Concluir etapa</b>."],
        [["Briefing completo", "Todos os campos obrigatórios (*) preenchidos."], ["Triagem aceita", "O Marketing aceitou o briefing."], ["Antecedência", "Mínimo de dias respeitado, ou exceção aprovada."]],
        "a <b>Avaliação e aprovação</b> (etapa 2), com chamado para a Diretoria.",
        "O Marketing devolve ao solicitante com o motivo. O solicitante lê o motivo em vermelho no cartão “Rascunho”, corrige e reenvia; o relógio recomeça no reenvio. Quem faz a triagem: quem está no grupo da etapa 1 ou tem o direito Atualizar.",
        ["“O briefing está incompleto”: preencha os campos listados no cartão.", "“Antecedência de X dias, abaixo do mínimo”: informe a justificativa da exceção ou ajuste a data."]))

    o.append(etapa(2, "Avaliação e aprovação", "Diretoria", "5 dias", "centro de custo informado · aprovação formal de entrada",
        "A Diretoria decide se o evento será feito. Sem a <b>aprovação formal de entrada</b>, nada é contratado.",
        "Aba <b>Aprovações</b> (solicitar e decidir) e o campo Centro de custo no briefing.",
        ["O dono ou o GP informa o <b>Centro de custo</b> no briefing (Financeiro valida) e anexa o contrato ou a confirmação de participação, se já houver.",
         "Na aba <b>Aprovações</b>, em “Solicitar aprovação”, escolha o tipo <b>Entrada</b>, confira o valor (vem do orçamento previsto), escreva um resumo e clique em <b>Solicitar</b>. Só dá para pedir depois que o Marketing aceitou a triagem.",
         "As alçadas configuradas são avisadas e o prazo (SLO da aprovação) começa.",
         "Quem decide: abre o pedido, lê tipo, valor e motivo, escreve a justificativa (obrigatória para rejeitar ou postergar) e clica em <b>Aprovar</b>, <b>Rejeitar</b> ou <b>Postergar</b>.",
         "Aprovado em todas as alçadas, o evento avança sozinho para o Planejamento."],
        [["Centro de custo", "Informado no briefing."], ["Aprovação formal de entrada", "Pedido do tipo Entrada, aprovado por todas as alçadas."]],
        "a <b>Abertura e planejamento</b> (etapa 3), com chamado para o PMO.",
        "Rejeitado ou postergado: o evento não avança. Devolva para ajustar e solicite de novo. Esta etapa <b>não pode ser pulada</b>.",
        ["“Quem solicitou não aprova o próprio pedido”: peça a outra pessoa da alçada (ou delegue).", "“Você não está na alçada desta aprovação”: confira em Alçadas quem aprova."]))

    o.append(etapa(3, "Abertura e planejamento", "PMO", "7 dias", "GP · projeto GLPI · kickoff · marcos · RACI · orçamento base aprovado",
        "O PMO transforma o evento em projeto: designa o GP, cria o projeto no GLPI, gera o cronograma, registra o kickoff, define quem faz o quê (RACI) e aprova o orçamento base.",
        "Abas <b>Planejamento</b> e <b>Financeiro</b> (seção 7).",
        ["Designe o <b>GP</b> no briefing.",
         "Na aba <b>Planejamento</b>, vincule o projeto do GLPI ou clique em <b>Criar projeto no GLPI</b> (nome = código + evento, gerente = GP, datas do evento).",
         "Clique em <b>Gerar cronograma do modelo</b>: cria os marcos de T-60 a T+15 dias e, com projeto, as tarefas.",
         "Registre o <b>kickoff</b> (assunto, data realizada, evidência e ata) e carregue a <b>matriz RACI</b> padrão.",
         "Na aba <b>Financeiro</b>, cadastre as linhas de Budget das despesas e clique em <b>Solicitar aprovação do orçamento base</b>.",
         "Com as exigências prontas, o responsável recebe “Etapa pronta para concluir”. Clique em <b>Concluir etapa</b>."],
        [["GP", "Designado no briefing."], ["Projeto GLPI", "Vinculado ao evento. Cada evento tem o seu; o GLPI recusa um projeto que já é de outro."],
         ["Kickoff", "Registrado na aba Planejamento."], ["Marcos", "Pelo menos um marco."], ["RACI", "Matriz definida e salva."], ["Orçamento base", "Aprovado pela alçada (Budget das despesas)."]],
        "as <b>Cotações e contratações</b> (etapa 4), com chamado para Compras.",
        "Pode devolver para a Avaliação e aprovação.",
        ["Projeto já ligado a outro evento: crie um novo pela aba Planejamento.", "Sem orçamento base aprovado, nenhuma compra é contratada."],
        [shot("aba-planejamento.png", "Aba <b>Planejamento</b>: projeto no GLPI, tarefas do projeto, kickoff e marcos.")]))

    o.append(etapa(4, "Cotações e contratações", "Compras", "15 dias", "nenhuma compra pendente de cotação, aprovação ou contrato",
        "Compras cota, negocia e contrata. O sistema <b>recusa</b> a contratação se faltar qualquer pré-requisito (seção 7, aba Compras).",
        "Aba <b>Compras</b>.",
        ["Confira a faixa no alto da aba: verde = contratação liberada; vermelha = lista o que impede.",
         "Cadastre cada <b>requisição</b>: descrição, fornecedor, valor orçado, data limite e a linha do orçamento.",
         "Registre as <b>propostas</b> dos fornecedores e use a estrela para escolher uma (as demais são descartadas).",
         "Use a lista suspensa da linha para mudar a etapa da compra: Requisição → Cotação → Negociação → Em aprovação → Contrato → Pedido → Recebimento → Pago.",
         "Para ir a <b>Contrato</b>, peça a aprovação da alçada pelo botão que aparece na linha em Negociação.",
         "Registre contratos, aditivos, recebimentos e documentos fiscais. Quando nada estiver pendente, clique em <b>Concluir etapa</b>."],
        [["Compras", "Nenhuma em requisição, cotação, negociação ou aprovação."], ["Contratos", "Assinados."], ["Aprovações", "Sem pendentes."]],
        "a <b>Produção e logística</b> (etapa 5).",
        "Pode devolver para a Abertura e planejamento (por exemplo, para revisar o orçamento).",
        ["“Não é possível contratar: …”: veja a faixa vermelha (falta aprovação, confirmação de participação, centro de custo, orçamento base ou saldo).", "Cancelar compra com pagamento: faça o estorno pelo Financeiro."],
        [shot("aba-compras.png", "Aba <b>Compras</b>: faixa de liberação, requisições, propostas, contratos, aditivos, recebimentos e documentos fiscais.")]))

    o.append(etapa(5, "Produção e logística", "Marketing / Logística", "20 dias", "checklists críticos · entregas · peças resolvidos",
        "Marketing e Logística produzem o que o evento precisa: peças, brindes, convidados, materiais, passagens e hospedagens.",
        "Abas <b>Marketing</b>, <b>Checklists</b>, <b>Logística</b> e <b>Viagens</b>.",
        ["Marketing: monte o plano de comunicação e as peças, os brindes, os convidados (importe do Excel) e os patrocinadores.",
         "Carregue o <b>modelo de checklist</b> e dê andamento aos itens; os críticos bloqueiam o avanço.",
         "Logística: registre materiais (envio, entrega, devolução), passagens, hospedagens e vouchers.",
         "Financeiro: simule as viagens na aba Viagens e vincule o total ao EAC.",
         "Resolva entregas divergentes e pendências críticas e clique em <b>Concluir etapa</b>."],
        [["Checklists críticos", "Itens críticos de compras e produção concluídos."], ["Entregas", "Sem entrega divergente."], ["Pendências", "Sem pendência crítica."], ["Peças", "Peças de identidade visual e brindes aprovados pelo Marketing."]],
        "a <b>Preparação final</b> (etapa 6).",
        "Pode devolver para Cotações e contratações, se faltar contratar algo.",
        ["Item crítico pendente impede concluir.", "Aprovar peças e brindes é só do Marketing."],
        [shot("aba-marketing.png", "Aba <b>Marketing</b>: convidados, galeria de brindes, plano de comunicação, patrocinadores e KPIs.")]))

    o.append(etapa(6, "Preparação final", "PMO + Marketing", "3 dias", "aceite do GP e do Marketing · contingência · sem item crítico",
        "A última conferência antes do evento: tudo crítico resolvido, plano de contingência registrado e aceite dos dois responsáveis.",
        "Cartão da etapa (aceites) e aba <b>Logística</b> (contingência).",
        ["Resolva os itens críticos de checklists e pendências.",
         "Na aba <b>Logística</b>, registre a contingência: atividade, contato, telefone e ação para cada fornecedor crítico.",
         "O GP dá o aceite no cartão da etapa: <b>Aceite do GP</b>.",
         "O Marketing dá o aceite: <b>Aceite do Marketing</b>.",
         "Clique em <b>Concluir etapa</b>."],
        [["Aceite do GP", "Gerente do projeto do evento, ou quem tem Atualizar."], ["Aceite do Marketing", "Quem está no grupo da etapa 1, ou tem Atualizar."], ["Contingência", "Registrada na aba Logística."]],
        "a <b>Execução</b> (etapa 7). Essa etapa conta o SLO a partir do <b>início do evento</b>: concluir a prontidão cedo demais não acusa atraso.",
        "Pode devolver para a Produção e logística.",
        ["Concluir sem contingência: a etapa não conclui."],
        [shot("aba-logistica.png", "Aba <b>Logística</b>: aceites de prontidão, materiais, passagens, hospedagens, contingência e contatos.")]))

    o.append(etapa(7, "Execução", "Marketing", "3 dias (conta do início do evento)", "evento realizado · sem ocorrência crítica aberta",
        "O evento acontece. O Marketing e o GP registram as atividades, as ocorrências e qualquer custo emergencial.",
        "Aba <b>Execução</b>.",
        ["Registre as <b>atividades executadas</b> (previsto, efetivo, responsável e comprovante).",
         "Registre as <b>ocorrências</b>: severidade (baixa a crítica), responsável, custo adicional, solução e evidência.",
         "Custo emergencial: clique no botão da moeda para pedir a aprovação como exceção; sem decisão, não vira despesa.",
         "Marque a presença dos convidados na aba Marketing (alimenta o custo por participante).",
         "Depois do evento, com nenhuma ocorrência crítica aberta, clique em <b>Concluir etapa</b>."],
        [["Evento realizado", "A data de término já passou."], ["Ocorrências", "Nenhuma crítica aberta."], ["Custo emergencial", "Nenhum pendente de aprovação."]],
        "o <b>Pós-evento e encerramento</b> (etapa 8).",
        "Pode devolver para a Preparação final.",
        ["Ocorrência crítica aberta impede concluir."],
        [shot("aba-execucao.png", "Aba <b>Execução</b>: atividades executadas e ocorrências.")]))

    o.append(etapa(8, "Pós-evento e encerramento", "PMO / Financeiro", "30 dias", "Definition of Done · aceite formal do dono",
        "Fechar o evento: conciliar o financeiro, registrar resultados, leads e lições, e obter o aceite do dono.",
        "Aba <b>Encerramento</b>.",
        ["Concilie os lançamentos realizados (Financeiro) com o botão <b>Conciliar os lançamentos realizados</b>.",
         "Registre o <b>resultado dos objetivos</b>, os <b>leads</b> (com follow-up e confirmação do Comercial), as <b>lições aprendidas</b> e a <b>satisfação</b>.",
         "Confira a <b>Definition of Done</b> (12 itens). Cada linha mostra se está cumprida e o que falta; clique para ir à aba.",
         "O dono do evento dá o <b>aceite formal</b> no cartão da etapa.",
         "Clique em <b>Concluir etapa</b>: o evento vira Concluído, o ciclo fecha e o dossiê é gerado e anexado."],
        [["Definition of Done", "Doze itens: conciliação, documentos fiscais, compras, patrocínios, logística, resultados, leads, lições, ocorrências, aprovações, SharePoint e aceite do dono."], ["Aceite do dono", "Dado no cartão da etapa."]],
        "<b>o evento termina</b>: situação Concluído, ciclo fechado, dossiê em PDF anexado aos documentos e aviso de evento concluído.",
        "Pode devolver para a Execução.",
        ["Leads sem follow-up ou sem confirmação do Comercial impedem o encerramento.", "O projeto no GLPI não fecha sozinho: finalize-o depois."],
        [shot("aba-encerramento.png", "Aba <b>Encerramento</b>: Definition of Done, resultados, leads, lições e satisfação.")]))
    return o


def abas():
    o = []
    o.append(sec("abas", 7, "As abas do evento, uma por uma", "As abas"))
    o.append("<p>Cada aba mostra, no alto, a <b>etapa a que pertence</b> (situação, SLO, o que falta e o botão Concluir etapa), de modo que dá para andar o fluxo de qualquer uma. O que se cadastra numa aba alimenta as exigências das etapas seguintes. No alto de cada aba há também a faixa <b>Dicas para esta aba</b>.</p>")

    o.append(sub("b-aprov", "7.1 Aprovações"))
    o.append(shot("aba-aprovacoes.png", "Aba <b>Aprovações</b>: situação, decisões pendentes, solicitar aprovação e histórico."))
    o.append(table(["Parte da tela", "O que é"], [
        ["Quadros do topo", "Situação da aprovação, exceção de antecedência, Budget aprovado e quantas decisões estão pendentes."],
        ["Decisões pendentes", "Cada pedido mostra tipo, valor, alçada, quem decide, prazo e o motivo."],
        ["Justificativa + Aprovar / Rejeitar / Postergar", "Rejeitar e postergar exigem justificativa. Se alguém rejeita, o pedido inteiro para."],
        ["Delegar", "Escolha a pessoa e a validade. Não há delegação retroativa."],
        ["Solicitar aprovação", "Tipo (Entrada, Orçamento base, Exceção, Mudança, Revisão), valor e motivo."],
        ["Histórico de decisões", "Quem pediu, qual alçada, situação, quem decidiu, quando e a justificativa."],
    ]))
    o.append(ul([
        "<b>Alçada</b> = quem aprova o quê, por faixa de valor. Etapas iguais aprovam <b>em paralelo</b>; etapas diferentes aprovam <b>em sequência</b>.",
        "Ninguém aprova o próprio pedido. A alçada pode ser um grupo, um usuário ou, sem grupo, quem tem o direito Aprovar.",
        "Aprovação vencida avisa o aprovador e acende o semáforo. A decisão não pode ser desfeita: para mudar, peça uma nova (revisão ou mudança).",
        "<b>Revisão automática:</b> EAC acima da tolerância (padrão 5%), mudança de prazo ou de escopo depois da aprovação abrem uma revisão (nova versão; a anterior fica preservada).",
    ]))

    o.append(sub("b-plan", "7.2 Planejamento (projeto, marcos, RACI, riscos)"))
    o.append(shot("aba-planejamento.png", "Aba <b>Planejamento</b>."))
    o.append(table(["Parte da tela", "O que é"], [
        ["Projeto no GLPI", "Link do projeto do evento ou o botão <b>Criar projeto no GLPI</b>."],
        ["Gerar cronograma do modelo", "Cria os marcos de T-60 a T+15 dias e, com projeto, as tarefas."],
        ["Sincronizar marcos com o projeto", "Cria a tarefa dos marcos que ainda não têm. Aparece quando há projeto."],
        ["Tarefas do projeto", "Lista do projeto: início, fim, % feito e a coluna Marco (ligada ao marco do evento)."],
        ["Kickoff e ritos", "Assunto, data realizada, evidência (link) e a ata. Exigência da etapa 3."],
        ["Marcos e cronograma", "Marco, responsável, prazo, concluído em, situação, crítico e “depende de”. Marco crítico vencido acende o semáforo."],
        ["RACI", "R executa, A responde, C consultado, I informado, por atividade e por área. <b>Carregar a matriz padrão</b> cria o modelo; <b>Salvar RACI</b> registra a revisão."],
        ["Riscos · Mudanças · Pendências · Checkpoints", "Risco (probabilidade, impacto, dono, tratamento; risco alto aberto acende o semáforo); mudança de custo, prazo ou escopo com impacto no EAC (precisa de aprovação); dependências e pendências críticas; pontos de controle."],
    ]))
    o.append("<h4>Como o evento e o projeto andam juntos</h4>")
    o.append(table(["No projeto do GLPI", "No evento"], [
        ["Concluir a tarefa (100% ou estado finalizado)", "O marco vira Concluído, com a data de hoje; a linha do tempo registra."],
        ["Reabrir a tarefa (abaixo de 100%)", "O marco volta para Em andamento."],
        ["Mudar a data de fim da tarefa", "O prazo do marco muda para a mesma data."],
    ]))
    o.append(table(["No evento", "No projeto do GLPI"], [
        ["Concluir o marco", "A tarefa vai a 100% e recebe o estado finalizado."],
        ["Reabrir o marco", "A tarefa volta a 0%."],
        ["Mudar o prazo do marco", "A data de fim da tarefa muda."],
        ["Criar um marco novo (com projeto ligado)", "A tarefa correspondente é criada sozinha."],
    ]))
    o.append(note("Só <b>marco</b> e <b>tarefa</b> são sincronizados. Equipe, custos e anexos do projeto não vão para o evento, e apagar um marco não apaga a tarefa (só o vínculo)."))

    o.append(sub("b-check", "7.3 Checklists"))
    o.append(shot("aba-checklists.png", "Aba <b>Checklists</b>: andamento por etapa e itens."))
    o.append(table(["Parte da tela", "O que é"], [
        ["Andamento por etapa", "Um cartão por etapa com % feito e os itens críticos pendentes."],
        ["Carregar o modelo de checklist", "Cria os itens padrão de cada etapa (sem duplicar)."],
        ["Item", "Descrição, etapa, responsável, prazo, crítico, situação e evidência."],
        ["Crítico (bloqueia)", "Item crítico pendente impede concluir as etapas de Produção e de Prontidão. Item crítico vencido avisa o GP e o responsável."],
    ]))

    o.append(sub("b-mkt", "7.4 Marketing"))
    o.append(shot("aba-marketing.png", "Aba <b>Marketing</b>."))
    o.append(table(["Parte da tela", "O que é"], [
        ["Quadros do topo", "Público estimado, convidados, confirmados e presentes."],
        ["Galeria de brindes", "Cartões com foto, quantidade, fornecedor e situação. Passe o mouse e clique para ampliar."],
        ["Plano de comunicação e peças", "Tipo, versão, responsável, prazo e situação (Rascunho, Em aprovação, Aprovada, Publicada). Aprovar é só do Marketing."],
        ["Convidados e importação do Excel", "Baixe o modelo (.xlsx), preencha as colunas <b>Nome, Empresa, Perfil e Situação</b> e envie (aceita .xlsx, .xls e .csv). Perfil: Cliente, Prospect, Parceiro, Interno ou Palestrante. Situação: Convidado, Confirmado, Recusado, Presente ou Ausente. Repetidos (mesmo nome + empresa) são ignorados."],
        ["Patrocinadores e fabricantes", "Previsto, comprometido e recebido, com ND/comprovante. Entram como receita no Financeiro; só contam quando o recebimento é confirmado."],
        ["Programação e palestrantes", "Atividade, palestrante, data e horário."],
        ["Objetivos e KPIs", "Indicador, unidade, meta e resultado. No encerramento, o resultado é comparado com a meta."],
        ["Leads", "Leads captados (podem ser enviados ao CRM, versão 1.3.0)."],
    ]))

    o.append(sub("b-compras", "7.5 Compras"))
    o.append(shot("aba-compras.png", "Aba <b>Compras</b>."))
    o.append("<p><b>O sistema recusa a contratação</b> (e registra o motivo como “Operação bloqueada” na linha do tempo, mesmo numa tentativa direta no servidor) se qualquer um destes itens faltar:</p>")
    o.append(table(["Pré-requisito", "O que é"], [
        ["Evento aprovado", "Aprovação formal de entrada concluída pela Diretoria."],
        ["Participação confirmada", "Link do contrato/confirmação no briefing ou documento anexado na etapa 2."],
        ["Centro de custo", "Informado no briefing."],
        ["Orçamento base aprovado", "Budget de despesas aprovado na aba Financeiro."],
        ["Saldo disponível", "O valor da compra cabe no saldo (Budget − realizado − comprometido)."],
        ["Aprovação da compra", "A alçada daquela compra aprovou, antes de contrato e pedido."],
    ]))
    o.append(table(["Parte da tela", "O que é"], [
        ["Faixa de bloqueio", "Vermelha: lista o que impede contratar. Verde: contratação liberada."],
        ["Requisições e contratações", "Descrição, fornecedor, orçado, contratado, pago, data limite, linha do orçamento e etapa da compra."],
        ["Linha do orçamento", "Liga a compra à linha do Budget: o comprometido e o pago dela vêm das compras. Sem linha, nasce uma linha “fora do Budget” para o estouro aparecer."],
        ["Propostas de fornecedores", "Compare propostas; use a estrela para escolher (as demais são descartadas). Compra de valor relevante com menos de duas propostas exige comparação ou justificativa."],
        ["Contratos · Aditivos · Recebimentos · NF", "Contrato assinado; aditivo (só altera o valor depois de aprovado); recebimento e divergências; documentos fiscais."],
    ]))
    o.append("<p><b>O caminho de uma compra:</b> Requisição → Cotação → Negociação → Em aprovação → Contrato → Pedido emitido → Produção/recebimento → Pago.</p>")

    o.append(sub("b-fin", "7.6 Financeiro"))
    o.append(shot("aba-financeiro.png", "Aba <b>Financeiro</b>: quadros, orçamento base, lançamentos e categorias."))
    o.append(table(["Parte da tela", "O que é"], [
        ["Quadros", "Budget, EAC, comprometido aberto, realizado, saldo, receita e resultado líquido (Budget, EAC e Realizado)."],
        ["Orçamento base", "Botão <b>Solicitar aprovação de R$ …</b> com a soma do Budget de despesas."],
        ["Demonstrativo (CSV)", "Exporta os lançamentos do evento."],
        ["Lançamentos", "Natureza (despesa ou receita), categoria, descrição, fornecedor/fonte, Budget, EAC, comprometido, realizado, vencimento, pago em, NF/documento, centro de custo, solicitante, aprovador e situação (Previsto, Comprometido, Realizado, Conciliado, Cancelado). O check concilia um lançamento realizado; conciliado não pode ser removido."],
        ["Despesas por categoria", "Budget, EAC, comprometido, realizado, desvio e barra de consumo."],
    ]))
    o.append(warn("Saldo negativo bloqueia novas contratações até uma revisão do orçamento ser aprovada. Esta aba só aparece para perfis com o módulo <b>Financeiro</b>."))

    o.append(sub("b-via", "7.7 Viagens (simulador de custos)"))
    o.append(shot("aba-viagens.png", "Aba <b>Viagens</b>: simulação por viajante e parâmetros vigentes."))
    o.append(table(["Parte da tela", "O que é"], [
        ["Total estimado e parâmetros", "Soma dos viajantes e a versão das tarifas usada (v1, v2…)."],
        ["Adicionar viajante", "Nome, modo (Uber, veículo próprio ou Uber + aéreo), CEP de origem e CEP do local."],
        ["Trechos", "Cada linha: ida, volta, hotel, refeição. A coluna mostra a origem do valor."],
        ["Buscar CEP / coordenadas", "Localiza os CEPs e calcula a distância (linha reta × fator de rota). Não é rota oficial."],
        ["Sugerir aeroportos", "Para Uber + aéreo: o aeroporto mais próximo (aproximação)."],
        ["Recalcular e Vincular ao EAC", "Recalcula com as tarifas vigentes; leva o total ao EAC, sem mudar o Budget."],
    ]))
    o.append(warn("É uma <b>estimativa preliminar</b>, nunca preço contratual. A cotação oficial da Uber (opcional) só vale com aprovação da Uber e não garante o preço da data do evento."))

    o.append(sub("b-log", "7.8 Logística"))
    o.append(shot("aba-logistica.png", "Aba <b>Logística</b>."))
    o.append(table(["Parte da tela", "O que é"], [
        ["Aceite de prontidão", "Dois quadros: GP e Marketing. Verde quando dado (são dados no cartão da etapa 6)."],
        ["Materiais", "Envio, entrega, recebimento e devolução, com local, responsável e divergência."],
        ["Passagens, hospedagens e transporte", "Reservas, voucher e situação."],
        ["Contingência e contatos", "Atividade, contato, telefone e ação. Exigência da etapa 6."],
    ]))

    o.append(sub("b-exec", "7.9 Execução"))
    o.append(shot("aba-execucao.png", "Aba <b>Execução</b>."))
    o.append(table(["Parte da tela", "O que é"], [
        ["Quadros", "Atividades feitas, fora do previsto, ocorrências abertas e custo adicional."],
        ["Atividades executadas", "Previsto, efetivo, responsável e comprovante."],
        ["Ocorrências", "Severidade (baixa a crítica), responsável, custo adicional, solução e evidência. Ocorrência crítica aberta impede concluir a Execução."],
        ["Botão da moeda", "Pede aprovação do custo emergencial como exceção."],
    ]))

    o.append(sub("b-enc", "7.10 Encerramento"))
    o.append(shot("aba-encerramento.png", "Aba <b>Encerramento</b>."))
    o.append(table(["Parte da tela", "O que é"], [
        ["Lista de verificação (Definition of Done)", "Doze itens. Cada linha mostra se está cumprida e o que falta; clique para ir à aba."],
        ["Dossiê executivo (PDF)", "Gera o PDF completo do evento: capa, briefing, fluxo e SLO, aprovações, planejamento, marketing, compras, financeiro, viagens, logística, execução, encerramento, documentos e trilha de auditoria."],
        ["Relatório final (tela)", "Versão para imprimir ou salvar em PDF pelo navegador."],
        ["Conciliar os lançamentos realizados", "Concilia de uma vez todos os lançamentos realizados (Financeiro)."],
        ["Resultados, leads, lições e satisfação", "Resultado dos objetivos (atingido, parcial ou não), leads originados e influenciados com follow-up e confirmação do Comercial, lições (área, lição, recomendação) e satisfação (respostas, nota média, comentários)."],
    ]))

    o.append(sub("b-tl", "7.11 Linha do tempo e trilha de auditoria"))
    o.append(shot("aba-historico.png", "Aba <b>Linha do tempo</b>: resumo do ciclo, Gantt por etapa, detalhe de cada passagem e trilha de auditoria."))
    o.append(table(["Parte da tela", "O que é"], [
        ["Resumo do ciclo", "Dias totais, etapa mais longa, tempo além do SLO e devoluções."],
        ["Gantt por etapa", "Cada barra é uma passagem pela etapa. Verde no SLO, laranja fora do SLO, azul em andamento, vermelha atrasada. O traço é o SLO. Passe o mouse para ver datas e motivos."],
        ["Detalhe de cada passagem", "Tabela com datas, duração, responsável e comentário."],
        ["Trilha de auditoria", "Quem fez o quê e quando: decisões, bloqueios, mudanças e financeiro. Não pode ser editada."],
    ]))

    o.append(sub("b-avisos", "7.12 Avisos (regra por evento)"))
    o.append(shot("aba-avisos.png", "Aba <b>Avisos</b>: quando avisar, som, quem recebe e a agenda dos avisos."))
    o.append(table(["Campo", "O que é"], [
        ["Quando avisar", "Momentos separados por vírgula: <code>30d</code> (dias), <code>12h</code> (horas), <code>30m</code> (minutos), <code>0</code> (no início)."],
        ["Som · Volume · Testar o som", "Escolha o som e ouça antes de salvar."],
        ["Quem recebe o pop-up", "Dono, GP, solicitante, área da etapa, aprovadores pendentes, Marketing e pessoas extras."],
        ["Repetir o som a cada (segundos)", "0 toca uma vez; maior que 0 repete até dispensar ou adiar."],
        ["Chaves", "Pop-up em qualquer tela · aparecer no Painel · avisar também no sino e no Teams."],
        ["Agenda dos avisos", "Cada momento, quando dispara e se já disparou; e quem recebe agora."],
        ["Personalizar para este evento / Voltar ao padrão", "Cria a regra própria do evento ou a remove."],
    ]))

    o.append(sub("b-docs", "7.13 Documentos"))
    o.append(shot("aba-documentos.png", "Aba <b>Documentos</b>: pasta SharePoint, lista de arquivos e anexar."))
    o.append(table(["Parte da tela", "O que é"], [
        ["Pasta SharePoint", "As oito pastas padrão (01_Abertura a 08_Encerramento) e o endereço da pasta do evento."],
        ["Lista de arquivos", "Ícone, nome, tamanho, etapa e categoria. PDF e imagens abrem no painel lateral."],
        ["Anexar arquivos", "Arraste ou escolha vários; informe categoria, etapa e observação."],
    ]))
    o.append(note("Anexe o <b>contrato de participação</b> na etapa 2: ele libera as compras."))
    return o
