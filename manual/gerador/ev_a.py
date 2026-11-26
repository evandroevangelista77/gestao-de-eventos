from helpers import *


def head():
    o = []
    o.append("<h1>Manual da Gestão de Eventos</h1>")
    o.append('<p class="lead">Guia tela a tela: do briefing ao encerramento do evento, com cada etapa, cada aba, cada campo, aprovações, relatórios e avisos.</p>')
    o.append('<p><span class="tag">Versão 1.3.0</span><span class="tag">GLPI 11 e 12</span><span class="tag">8 etapas</span></p>')
    o.append(note("<b>Como ler este manual.</b> A seção 1 mostra cada tela do plugin, com print e explicação. A seção 4 mostra como criar e enviar um evento. A seção 6 traz <b>uma seção por etapa</b> (as 8 etapas do fluxo) e a seção 7 explica <b>cada aba</b> do evento. As telas foram capturadas no GLPI de teste (tema escuro), com os eventos de demonstração do laboratório: nomes, valores e datas são fictícios."))
    return o


def tour():
    o = []
    o.append(sec("tour", 1, "Conhecendo a Gestão de Eventos, tela por tela", "Começando"))
    o.append("<p>Antes de entrar no processo, veja cada parte do plugin: o que é, para que serve e como usar.</p>")

    o.append(sub("t-menu", "1.1 Menu lateral"))
    o.append(shot("tour-menu.png", "Menu lateral com a seção <b>Gestão de Eventos</b> aberta."))
    o.append("<p><b>O que é.</b> A entrada para tudo. A seção <b>Gestão de Eventos</b> fica no menu lateral do GLPI. Depois de instalar ou atualizar o plugin, saia e entre de novo no GLPI para o menu aparecer.</p>")
    o.append(table(["Item do menu", "Para que serve", "Quem vê"], [
        ["Eventos", "Lista de todos os eventos. Daqui você abre ou cria um evento.", "Quem pode ler"],
        ["Calendário", "Os eventos como barras no mês, com marcos e prazos.", "Módulo Calendário"],
        ["Painel de Eventos", "Indicadores, gráficos e o pop-up de próximos eventos.", "Módulo Painel"],
        ["Aprovações", "Suas pendências, a fila por alçada e as últimas decisões.", "Módulo Aprovações"],
        ["Relatórios", "Relatórios com filtros e exportação CSV.", "Módulo Relatórios"],
        ["Documentos", "Biblioteca de todos os anexos dos eventos.", "Módulo Documentos"],
        ["Etapas e SLOs", "Configuração do fluxo: grupo, prazo e alerta de cada etapa.", "Só administradores"],
        ["Alçadas e regras", "Alçadas de aprovação, regras gerais, categorias, tarifas, Uber, avisos e acesso.", "Só administradores"],
    ]))

    o.append(sub("t-lista", "1.2 Lista de eventos"))
    o.append(shot("tour-lista.png", "Tela <b>Eventos</b>: todos os eventos que você pode ver, com situação, etapa e aprovação."))
    o.append("<p><b>O que é.</b> A lista de todos os eventos, com a busca padrão do GLPI. Cada linha é um evento, com código no formato <b>EV-ano-número</b>.</p>")
    o.append(table(["Parte da tela", "O que é e como usar"], [
        ["Botões <b>Painel</b>, <b>Calendário</b> e <b>Novo evento</b>", "Atalhos para as outras telas. Novo evento abre o formulário do briefing (só para quem pode criar)."],
        ["<b>Pesquisar</b> e <b>Ordenação</b>", "Filtros do GLPI: por situação, etapa, aprovação, projeto, tipo, GP, fabricante, datas. A Ordenação muda a coluna usada para ordenar."],
        ["Coluna <b>Evento / Código</b>", "O nome em azul abre o evento. Abaixo dele, o código EV-ano-número."],
        ["Coluna <b>Situação</b>", "Em andamento, Concluído ou Cancelado."],
        ["Coluna <b>Etapa atual</b>", "Em qual das 8 etapas o evento está agora."],
        ["Coluna <b>Aprovação</b>", "Rascunho, Em triagem, Em aprovação, Aprovado, Rejeitado ou Postergado."],
        ["Coluna <b>Status do projeto</b>", "Não iniciado, Em planejamento, Em execução, Em risco, Concluído ou Cancelado."],
        ["Demais colunas", "Datas, cidade, fabricante/parceiro, dono, GP, solicitante e orçamento previsto (este só para quem pode ver valores)."],
    ]))

    o.append(sub("t-calendario", "1.3 Calendário"))
    o.append(shot("tour-calendario.png", "Tela <b>Calendário</b>: cada barra é um evento; marcos, prazos e aprovações aparecem nos dias."))
    o.append("<p><b>O que é.</b> Os eventos no mês, para planejar a agenda. Abaixo do calendário, o bloco <b>Eventos do mês</b> lista os mesmos eventos em tabela.</p>")
    o.append(table(["Parte da tela", "O que é"], [
        ["Barra colorida", "O evento nos dias em que acontece. <b>Verde</b> concluído, <b>azul</b> em andamento, <b>vermelha</b> etapa atrasada, <b>âmbar</b> aguardando aprovação, <b>cinza</b> rascunho, <b>tracejada</b> cancelado."],
        ["Marcas nos dias", "Bandeira = marco do cronograma; alarme = prazo crítico; assinatura = aprovação com vencimento."],
        ["Passe o mouse", "Mostra data, local, etapa, aprovação e GP."],
        ["Clique", "Na barra abre o evento; no dia abre o resumo do dia."],
        ["Setas, <b>Hoje</b> e filtros", "Mês anterior e próximo, volta ao mês atual, e filtros por tipo, GP e fabricante/parceiro."],
        ["<b>Lista</b> / <b>Calendário</b>", "Alterna entre a lista de eventos e o calendário."],
    ]))

    o.append(sub("t-painel", "1.4 Painel de Eventos"))
    o.append(shot("tour-painel.png", "Tela <b>Painel de Eventos</b>: oito cartões, tempo por etapa, esteira dos eventos e tabelas."))
    o.append("<p><b>O que é.</b> O resumo de todos os eventos num só lugar: quanto tempo o fluxo leva, onde ele para, o que está atrasado, o que está pendente de aprovação e como estão Budget e EAC.</p>")
    o.append(table(["Parte da tela", "O que é"], [
        ["Filtros do topo", "<b>Concluídos nos últimos</b> (meses), tipo, GP, etapa e fabricante/parceiro. Valem para o painel inteiro."],
        ["Botão <b>Próximos eventos</b>", "Abre o pop-up com a contagem regressiva dos próximos eventos (abaixo)."],
        ["Oito <b>cartões</b>", "Em andamento, Concluídos, Ciclo médio × meta, Etapas no SLO, Aprovações pendentes, Devoluções, Em risco e Budget × EAC. Clique num cartão para abrir o resumo no painel lateral."],
        ["<b>Tempo médio por etapa × SLO</b>", "Uma barra por etapa: dias médios contra o prazo. Verde no prazo, vermelha acima do SLO. Clique na barra para ver os eventos."],
        ["<b>Onde os eventos estão agora</b>", "Esteira das etapas com os eventos em cada uma e os dias contra o SLO. Vermelho = atrasado."],
        ["Gráficos e tabelas abaixo", "Ciclo médio por mês × meta, Budget × EAC × Realizado por evento, etapas atrasadas, o que está comigo, próximos eventos e aprovações."],
    ]))
    o.append(shot("popup-proximos.png", "Pop-up <b>Próximos eventos</b>: contagem regressiva de cada evento da janela configurada."))
    o.append("<p>O pop-up mostra, para cada evento, a contagem (dias, horas, minutos e segundos), o nome, a data, o local, o tipo, a etapa, a aprovação, o selo de risco e o GP. O botão <b>Abrir</b> leva ao evento. A cor da barra lateral é azul, âmbar (menos de 7 dias) ou vermelha (menos de 48 horas). Se estiver ligado, abre sozinho uma vez por dia ao entrar no Painel; marque “Não abrir sozinho de novo hoje” para silenciar.</p>")

    o.append(sub("t-aprov", "1.5 Aprovações"))
    o.append(shot("tour-aprovacoes.png", "Tela <b>Aprovações</b>: minhas pendências, fila por alçada e últimas decisões."))
    o.append("<p><b>O que é.</b> A central de decisões. Nenhuma despesa é comprometida sem aprovação formal registrada aqui.</p>")
    o.append(table(["Parte da tela", "O que é"], [
        ["<b>Minhas pendências</b>", "O que espera a sua decisão, com os botões Aprovar, Rejeitar e Postergar."],
        ["<b>Fila por alçada</b>", "O que está pendente com outras pessoas, com o prazo (vermelho = vencida)."],
        ["<b>Últimas decisões</b>", "As 60 decisões mais recentes dos eventos que você enxerga."],
        ["Código do evento", "É um link: abre o evento."],
    ]))

    o.append(sub("t-rel", "1.6 Relatórios"))
    o.append(shot("tour-relatorios.png", "Tela <b>Relatórios</b>: relatórios gerenciais com filtros e exportação em CSV."))
    o.append("<p><b>O que é.</b> Relatórios com os mesmos números da tela, que podem ser exportados em CSV para o Excel. Os relatórios financeiros só aparecem para perfis com o módulo Financeiro. O detalhe está na <a href='#rel'>seção 8</a>.</p>")

    o.append(sub("t-docs", "1.7 Biblioteca de documentos"))
    o.append(shot("tour-documentos.png", "Tela <b>Documentos</b>: pastas à esquerda, busca e a lista de arquivos de todos os eventos."))
    o.append("<p><b>O que é.</b> Todos os documentos anexados aos eventos (contratos, NFs, comprovantes, peças, atas…). PDF e imagens abrem num painel lateral, sem sair da página; os demais são baixados. As pastas à esquerda filtram por evento, categoria e etapa; a busca procura pelo nome do arquivo.</p>")

    o.append(sub("t-etapas", "1.8 Etapas e SLOs"))
    o.append(shot("tour-config.png", "Tela <b>Etapas e SLOs</b>: grupo responsável, prazo e alerta de cada etapa."))
    o.append("<p><b>O que é.</b> Onde o administrador define, para cada etapa, o grupo do GLPI que a executa, o SLO em dias, o alerta e o relógio. Detalhes na <a href='#adm'>seção 9</a>.</p>")

    o.append(sub("t-admin", "1.9 Alçadas e regras"))
    o.append(shot("tour-admin.png", "Tela <b>Alçadas e regras</b>, com as abas Alçadas, Regras gerais, Categorias, Tarifas, Uber, Avisos e Acesso por perfil."))
    o.append("<p><b>O que é.</b> A configuração do plugin em sete abas. A primeira, <b>Alçadas</b>, define quem aprova o quê e em qual faixa de valor. Detalhes na <a href='#adm'>seção 9</a>.</p>")

    o.append(sub("t-ficha", "1.10 Ficha do evento"))
    o.append(shot("tour-ficha.png", "Ficha de um evento: abas à esquerda, cabeçalho, linha das etapas, etapa atual e “O que fazer agora”."))
    o.append("<p><b>O que é.</b> A tela de trabalho de um evento. De cima para baixo:</p>")
    o.append(table(["Parte da tela", "O que é e como usar"], [
        ["<b>Abas</b> à esquerda", "Evento, Aprovações, Planejamento, Checklists, Marketing, Compras, Financeiro, Viagens, Logística, Execução, Encerramento, Linha do tempo, Avisos, Documentos e Histórico. Os números mostram quantos registros a aba tem. Cada aba é explicada na seção 7."],
        ["<b>Cabeçalho</b>", "Código, nome, selos (situação, aprovação e status do projeto), tipo, datas e cidade; dias no ciclo, etapa atual com os dias nela, devoluções; orçamento previsto e o semáforo (o que deixa o evento “em risco”)."],
        ["<b>Linha das etapas</b>", "As 8 etapas. Concluídas em verde, atual em azul (vermelha se atrasada), futuras em cinza. Embaixo de cada uma, os dias contra o SLO (ex.: “3,0d / 3”)."],
        ["<b>Etapa atual</b>", "O que a etapa faz, onde fazer, o que falta para concluir e os botões Concluir, Devolver, comentário, pular e cancelar."],
        ["<b>O que fazer agora</b>", "O assistente de dicas: o que impede concluir, o que é urgente, atenções, sugestões, quem deve agir e a etapa seguinte."],
        ["<b>Briefing e dados do evento</b>", "O formulário do evento, em seis seções (seção 4)."],
    ]))
    o.append(table(["Status do evento", "Quando"], [
        ["Em andamento", "O evento está vivo, entre o envio do briefing e a conclusão."],
        ["Concluído", "A etapa 8 foi concluída; o ciclo fecha e o dossiê é gerado."],
        ["Cancelado", "Cancelado com motivo; as aprovações pendentes são encerradas e o histórico fica."],
    ]))
    return o


def visao():
    o = []
    o.append(sec("visao", 2, "Visão geral do processo"))
    o.append("<p>A Gestão de Eventos leva cada evento (feira, congresso, evento de parceiro ou fabricante, iniciativa interna, participação e agenda comercial) <b>do briefing ao encerramento</b>, com aprovações por alçada, SLO em cada etapa, avisos, painel e relatórios. O plugin não substitui o ERP, o CRM nem a contabilidade: ele controla o fluxo de governança do evento.</p>")
    o.append(ul([
        "Um <b>cadastro único</b> com código (EV-ano-número).",
        "<b>Aprovação por alçada</b>, com justificativa e histórico.",
        "<b>Budget, EAC e Realizado</b> no mesmo lugar.",
        "Cada etapa com <b>responsável, prazo (SLO) e pendências</b>.",
        "O sistema <b>bloqueia compra</b> sem aprovação e sem saldo.",
        "<b>Avisos</b> e pop-up com som antes do evento.",
        "<b>Painel, calendário e relatórios</b> prontos; <b>dossiê executivo</b> em PDF ao final.",
        "<b>Auditoria</b>: tudo fica na linha do tempo.",
    ]))
    o.append(sub("v-etapas", "2.1 As 8 etapas"))
    o.append(table(["#", "Etapa", "Área sugerida", "SLO sugerido", "Para concluir"], [
        ["1", "Solicitação e briefing", "Marketing", "3", "briefing completo, triagem aceita, antecedência (ou exceção aprovada)"],
        ["2", "Avaliação e aprovação", "Diretoria", "5", "centro de custo e aprovação formal de entrada"],
        ["3", "Abertura e planejamento", "PMO", "7", "GP, projeto GLPI, kickoff, marcos, RACI e orçamento base aprovado"],
        ["4", "Cotações e contratações", "Compras", "15", "nenhuma compra pendente de cotação, aprovação ou contrato"],
        ["5", "Produção e logística", "Marketing / Logística", "20", "checklists críticos, entregas e peças resolvidos"],
        ["6", "Preparação final", "PMO + Marketing", "3", "aceite do GP e do Marketing, contingência, sem item crítico"],
        ["7", "Execução", "Marketing", "3 (conta a partir do início do evento)", "evento realizado, sem ocorrência crítica aberta"],
        ["8", "Pós-evento e encerramento", "PMO / Financeiro", "30", "Definition of Done e aceite formal do dono"],
    ], first_bold=False))
    o.append(note("O <b>SLO</b> é o prazo da etapa em dias corridos. Os valores acima são sugestão de fábrica: meça os primeiros eventos e ajuste em <b>Etapas e SLOs</b>. A <b>agenda comercial</b> fica fora da regra de antecedência e de algumas etapas (o fluxo simplificado dela será definido pela empresa)."))
    o.append(sub("v-status", "2.2 Quatro status que não se misturam"))
    o.append(table(["Status", "Pergunta que responde", "Valores"], [
        ["Situação", "O evento está vivo?", "Em andamento, Concluído, Cancelado"],
        ["Etapa atual", "Onde ele está no fluxo?", "As 8 etapas"],
        ["Aprovação", "A diretoria autorizou?", "Rascunho, Em triagem, Em aprovação, Aprovado, Rejeitado, Postergado"],
        ["Status do projeto", "Como anda a execução?", "Não iniciado, Em planejamento, Em execução, Em risco, Concluído, Cancelado"],
    ]))
    o.append("<p>Exemplo: um evento pode estar <i>Em andamento</i>, na etapa <i>Compras</i>, <i>Aprovado</i> e com status de projeto <i>Em risco</i>. O <b>semáforo “Em risco”</b> acende quando há etapa atrasada, risco alto aberto, marco crítico vencido ou aprovação vencida.</p>")
    o.append(sub("v-papeis", "2.3 Quem usa e o que cada papel faz"))
    o.append(table(["Papel", "O que faz no plugin"], [
        ["Solicitante / dono do evento", "Preenche o briefing, acompanha o andamento e dá o aceite final do evento."],
        ["Marketing", "Faz a triagem do briefing, cuida de peças, brindes, convidados e patrocínio; aprova identidade visual."],
        ["Diretoria / alçadas", "Decide as aprovações: entrada, orçamento, compras de maior valor, mudanças e exceções."],
        ["PMO / Gerente do projeto (GP)", "Coordena as etapas, cria o projeto no GLPI, mantém marcos, RACI, riscos e checklists."],
        ["Compras / Contratos", "Cotações, propostas, contratos, aditivos e recebimentos."],
        ["Financeiro", "Budget, EAC, realizado, conciliação, viagens e relatórios financeiros."],
        ["Logística / Comercial", "Materiais, reservas, contingência; leads e confirmação de resultados."],
        ["Administrador do plugin", "Etapas e SLOs, alçadas, regras, tarifas, avisos e acesso por perfil."],
    ]))
    o.append(sub("v-conceitos", "2.4 Palavras que aparecem o tempo todo"))
    o.append(table(["Termo", "O que significa"], [
        ["Evento", "O registro principal, com código, briefing, etapas, aprovações e tudo o que acontece com ele."],
        ["Etapa", "Uma das 8 fases do fluxo. Só uma fica ativa por vez; ao concluir, a próxima começa. Não confundir com <b>aba</b>."],
        ["Exigência (gate)", "O que precisa estar pronto para concluir a etapa. O cartão da etapa lista o que falta."],
        ["SLO", "Prazo da etapa em dias corridos. Passou do SLO, a etapa fica atrasada e o evento entra em risco."],
        ["Alçada", "Quem aprova o quê, por faixa de valor. Pode ser em sequência ou em paralelo."],
        ["Marco", "Data importante do cronograma. Pode ser crítico. Cada marco tem uma tarefa no projeto do GLPI."],
        ["Budget · EAC · Realizado", "Orçamento aprovado · estimativa vigente do custo final · o que já foi pago. Saldo = Budget − realizado − comprometido aberto."],
        ["Semáforo", "O que deixa o evento “em risco”: etapa atrasada, risco alto aberto, marco crítico vencido ou aprovação vencida."],
        ["Dossiê", "O PDF completo do evento, com briefing, aprovações, financeiro, execução e trilha de auditoria."],
    ]))
    o.append(sub("v-fin", "2.5 Definições financeiras"))
    o.append(ul([
        "<b>Budget</b> = orçamento aprovado (soma das linhas de despesa na aprovação).",
        "<b>EAC</b> = estimativa vigente do custo final; nunca fica abaixo do comprometido nem do realizado; inclui mudanças aprovadas.",
        "<b>Realizado</b> = o que foi liquidado. <b>Comprometido aberto</b> = comprometido − realizado, sem dupla contagem.",
        "<b>Saldo</b> = Budget − realizado − comprometido aberto. <b>Desvio</b> = EAC − Budget (positivo é estouro).",
        "Custo é sempre positivo, com natureza <i>despesa</i>. Receita realizada só conta com recebimento confirmado. Patrocinadores da aba Marketing entram como receita.",
    ]))
    return o


def acesso():
    o = []
    o.append(sec("acesso", 3, "Acesso e permissões"))
    o.append("<p>Em <b>Administração → Perfis → aba Gestão de Eventos</b> há o direito geral e uma matriz por módulo.</p>")
    o.append(table(["Direito geral", "O que permite"], [
        ["Ler", "Ver os eventos. A instalação dá Ler e Criar a todos os perfis da interface padrão."],
        ["Criar", "Abrir eventos (briefing)."],
        ["Atualizar", "Editar qualquer evento, mover as etapas, pular, cancelar e reabrir."],
        ["Excluir permanentemente", "Apagar um evento e seus registros."],
        ["Aprovar", "Decidir aprovações de alçadas que não têm grupo definido."],
        ["Financeiro", "Ver e editar valores, viagens e relatórios financeiros."],
        ["Só envolvidos", "O perfil vê apenas os eventos em que é solicitante, dono, GP, membro do grupo de alguma etapa ou aprovador."],
    ]))
    o.append("<p>Sem <i>Atualizar</i>, o solicitante, o dono e o GP editam o próprio evento, e quem está no grupo da etapa atual a conclui ou devolve.</p>")
    o.append("<p>A matriz por <b>módulo</b> tem <i>Ver</i> e <i>Editar</i> para: Painel, Calendário, Relatórios, Exportar CSV, Dossiê PDF, Linha do tempo, Dicas, Aprovações, Decidir aprovações, Planejamento, Checklists, Marketing, Compras, Logística, Execução, Encerramento, Documentos, Financeiro, Viagens e Avisos. A aba some para quem não vê, e o servidor recusa a edição sem o direito.</p>")
    o.append(table(["Modelo pronto", "Direito geral", "O que faz"], [
        ["Solicitante", "Ler e Criar", "Abre e acompanha. Anexa documentos. Não vê valores."],
        ["Marketing", "Ler e Criar", "Edita Marketing, Checklists, Logística, Execução e Documentos. Sem financeiro."],
        ["PMO / GP", "Ler, Criar e Atualizar", "Edita planejamento, checklists, logística, execução e encerramento; decide como GP."],
        ["Compras", "Ler e Criar", "Edita Compras e Documentos. Não vê o orçamento."],
        ["Financeiro", "Ler, Criar e Financeiro", "Edita Financeiro, Viagens, Compras e Encerramento; exporta CSV."],
        ["Diretoria", "Ler e Aprovar", "Decide aprovações e vê tudo, inclusive o financeiro. Não edita."],
        ["Somente leitura", "Ler", "Acompanha sem valores e sem editar."],
        ["Administrador do plugin", "Tudo", "Edita, aprova, vê o financeiro, exporta e configura."],
    ]))
    o.append(warn("Perfis que administram a configuração do GLPI acessam tudo. Sem o direito de <b>Editar</b> do módulo, o servidor recusa a alteração mesmo que o botão apareça."))
    return o


def criar():
    o = []
    o.append(sec("criar", 4, "Criando o evento (briefing)"))
    o.append("<p>Um evento nasce do <b>briefing</b>: o formulário com os campos do template de entrada. Pode ser salvo como <b>rascunho</b> a qualquer momento; o rascunho não entra no fluxo e não tem SLO.</p>")
    o.append(sub("c-passos", "4.1 Passo a passo"))
    o.append(steps([
        "Menu <b>Gestão de Eventos → Eventos</b> e clique em <b>Novo evento</b>.",
        "Preencha o briefing. Comece por nome, tipo, dono, objetivo, escopo, público, datas, cidade e orçamento previsto.",
        "Clique em <b>Salvar rascunho</b>. O evento ganha o código EV-ano-número.",
        "Complete o que faltar: o cartão <b>Rascunho</b> lista, em amarelo, os campos obrigatórios que faltam.",
        "Confira a <b>antecedência</b>: com menos de 60 dias, escreva a justificativa da exceção no campo que aparece.",
        "Clique em <b>Enviar à triagem do Marketing</b>. O relógio do ciclo começa, a etapa 1 inicia e o Marketing é avisado.",
        "Acompanhe pelo cartão <b>O que fazer agora</b>. Se o Marketing devolver, ajuste e reenvie.",
    ]))
    o.append(note("Já tem o contrato ou a confirmação de participação? Informe o link no briefing agora: sem ele, as compras ficam bloqueadas mais adiante. Tem um evento parecido? Use <b>Duplicar briefing</b> no evento antigo: cria um rascunho novo, sem aprovações."))
    o.append(sub("c-rasc", "4.2 O rascunho e o envio à triagem"))
    o.append(shot("ficha-rascunho.png", "Evento em rascunho: o cartão explica o que ainda falta para enviar à triagem."))
    o.append(table(["Parte do cartão", "O que é"], [
        ["Cartão “Rascunho”", "Explica que o briefing ainda não entrou no fluxo."],
        ["Para enviar", "Lista os campos obrigatórios que faltam. Enquanto houver, o botão fica travado."],
        ["Aviso de antecedência", "Se faltam menos de 60 dias, mostra a regra. No modo “exceção”, aparece o campo de justificativa."],
        ["Enviar à triagem do Marketing", "Muda o evento para Em triagem, inicia o relógio do ciclo e a etapa 1."],
        ["O que fazer agora", "Cartão de dicas com o próximo passo e quem deve agir."],
    ]))
    o.append(sub("c-ant", "4.3 A regra da antecedência mínima"))
    o.append("<p>A antecedência conta do envio do briefing até o início do evento (padrão <b>60 dias</b>). O administrador escolhe o que acontece quando é menor, em <i>Alçadas e regras → Regras gerais</i>:</p>")
    o.append(table(["Modo", "O que acontece"], [
        ["Exigir exceção (padrão)", "O briefing é enviado com uma justificativa. O sistema abre uma aprovação de exceção, e a etapa 1 só conclui depois que ela é aprovada."],
        ["Bloquear o envio", "Não envia: o solicitante precisa ajustar a data do evento."],
        ["Só avisar", "Mostra o aviso, mas segue sem exceção."],
    ]))
    o.append(sub("c-campos", "4.4 Campos do briefing"))
    o.append("<p>O formulário tem 28 campos, em seis seções.</p>")
    o.append(shot("briefing-identificacao.png", "Briefing: seções <b>Identificação</b>, <b>Objetivo</b> e <b>Data e local</b>."))
    o.append(table(["Campo", "O que é e como preencher"], [
        ["Nome do evento *", "Como o evento será conhecido. Ex.: TECH Summit 2026."],
        ["Tipo", "Evento de Marketing, Participação em evento, Evento de parceiro/fabricante, Iniciativa interna ou Agenda comercial."],
        ["Área demandante *", "Quem pediu (Comercial, Marketing…)."],
        ["Dono do evento *", "Responsável estratégico. Dá o aceite final."],
        ["Gerente do projeto (GP)", "Quem coordena o planejamento. Pode ser definido depois, mas a etapa 3 exige."],
        ["Fabricante / parceiro", "Se o evento é de um parceiro (usado em filtros e relatórios)."],
        ["Prioridade comercial · Público-alvo", "Baixa, média ou alta · quem se quer atingir."],
        ["Objetivo * · Escopo *", "O resultado esperado e o que está previsto (estrutura, número de salas, ações)."],
        ["Público estimado *", "Número de pessoas esperadas. Alimenta a meta de confirmados."],
        ["Início * · Término *", "Datas do evento. O término não pode ser anterior ao início."],
        ["Prazo crítico", "Marco importante antes do evento; gera aviso quando se aproxima."],
        ["Formato", "Presencial, híbrido ou remoto."],
        ["Cidade *, Local, Endereço", "Onde acontece. <b>Local confirmado</b> indica se já está fechado."],
    ]))
    o.append(shot("briefing-necessidades.png", "Briefing: seções <b>Necessidades</b> e <b>Orçamento e aprovação</b>."))
    o.append(table(["Campo", "O que é e como preencher"], [
        ["Estrutura necessária", "Salas, estandes, credenciamento, palco."],
        ["Coffee break / happy hour · Almoço ou jantar", "Alimentação e experiência com clientes."],
        ["Viagens · Hospedagem · Transporte e logística", "Deslocamentos, diárias e frete de material."],
        ["Brindes", "Descrição e quantidade de cada brinde."],
        ["Audiovisual e tecnologia", "Som, projeção, streaming, internet."],
        ["Comunicação e materiais de Marketing", "Convites, sinalização, credenciais."],
        ["Fornecedores previstos", "Quem você já imagina contratar."],
        ["Orçamento previsto (R$) *", "Estimativa inicial. Não é o Budget aprovado."],
        ["Patrocínio previsto (R$)", "Receita esperada de patrocinadores."],
        ["Centro de custo · Descrição", "Código validado pelo Financeiro. A etapa 2 exige."],
        ["Contrato / confirmação de participação", "Link do documento. Sem ele (ou anexo na etapa 2) as compras ficam bloqueadas."],
        ["Projeto no GLPI", "Aparece depois de criado o evento (aba Planejamento)."],
        ["Pasta SharePoint do evento", "Endereço da pasta do evento."],
        ["Observações", "Qualquer particularidade do evento."],
    ]))
    o.append("<p>No fim do formulário ficam os botões <b>Salvar dados</b>, <b>Dossiê executivo (PDF)</b> e <b>Duplicar briefing</b> (e, para quem tem o direito de excluir, a lixeira).</p>")
    o.append(sub("c-cab", "4.5 O cabeçalho e a linha das etapas"))
    o.append(shot("ficha-cabecalho.png", "Cabeçalho do evento: código, selos, indicadores, orçamento, semáforo e linha das etapas."))
    o.append(table(["Parte", "O que é"], [
        ["Código e nome", "EV-ano-número e o nome do evento."],
        ["Selos", "Situação, aprovação e status do projeto, lado a lado."],
        ["Dias no ciclo", "Do envio do briefing até agora (ou até a conclusão)."],
        ["Etapa atual", "Nome, dias nela e se está atrasada."],
        ["Devoluções", "Quantas vezes o evento voltou para uma etapa anterior (retrabalho)."],
        ["Orçamento previsto e semáforo", "Valor do briefing e o que está deixando o evento “em risco”."],
        ["Linha das etapas", "Concluídas em verde, atual em azul (vermelha se atrasada), futuras em cinza. “3,0d / 3” é o tempo gasto contra o SLO."],
    ]))
    return o


def acoes():
    o = []
    o.append(sec("acoes", 5, "Ações comuns de uma etapa", "O fluxo"))
    o.append("<p>Toda etapa em andamento mostra o cartão <b>Etapa atual</b>, no alto do evento e no alto de cada aba. Ele é igual em todas as etapas; só muda o que está escrito dentro.</p>")
    o.append(shot("ficha-etapa-atual.png", "Cartão <b>Etapa atual</b>: o que falta, comentário, Concluir etapa, Devolver e os ícones de ação."))
    o.append(table(["Parte do cartão", "O que mostra"], [
        ["Título", "“Etapa atual: [nome]”, a área responsável, há quantos dias e o SLO. Aparece “atrasada” ou “perto do prazo”."],
        ["Onde fazer", "Atalhos para as abas onde se cumpre a etapa."],
        ["Para concluir", "A lista do que ainda falta. Quando vazia: “Tudo o que a etapa pede está preenchido”."],
        ["Comentário / motivo", "Obrigatório para devolver ou pular; opcional para concluir."],
        ["Concluir etapa", "Só habilita sem pendências. Avança para a próxima etapa."],
        ["Devolver para + Devolver", "Volta a uma etapa anterior, com motivo. Conta como retrabalho."],
        ["Ícone de balão", "Registra um comentário na linha do tempo."],
        ["Ícone de seta ⏭", "Pula a etapa (só quem tem o direito Atualizar; a etapa 2 não pode ser pulada)."],
        ["Ícone proibido ⛔", "Cancela o evento (dono ou quem edita), com motivo. Encerra as aprovações pendentes e registra o impacto financeiro, sem apagar o histórico."],
    ]))
    o.append(sub("a-dicas", "5.1 O que fazer agora"))
    o.append(shot("ficha-dicas.png", "Cartão <b>O que fazer agora</b>: dicas por urgência, quem deve agir e a etapa seguinte."))
    o.append(table(["Parte", "O que é"], [
        ["Contadores", "Quantas dicas de cada tipo: impede concluir, urgente, atenção, sugestão e pronto."],
        ["Cada dica", "O que fazer, quem deve agir (área) e o botão que leva à aba certa."],
        ["Impede concluir", "É exatamente o que falta para concluir a etapa atual."],
        ["Urgente e Atenção", "SLO estourado, aprovação vencida, saldo negativo, marco crítico vencido, evento chegando."],
        ["Sugestões", "O que costuma faltar na etapa (checklist, cronograma, KPIs, propostas, contingência, presença, lições…)."],
        ["Depois", "A etapa seguinte e o que ela vai exigir."],
    ]))
    o.append("<p>Só mostra o que o perfil enxerga. O administrador pode desligar as dicas em <i>Alçadas e regras → Regras gerais</i>.</p>")
    o.append(sub("a-conc", "5.2 Concluir, devolver, pular, cancelar e reabrir"))
    o.append(table(["Ação", "Quem pode", "O que faz"], [
        ["Concluir etapa", "Grupo da etapa, GP, dono ou quem tem Atualizar", "Fecha a etapa (guarda o tempo, resolve o chamado) e ativa a próxima."],
        ["Devolver", "Mesmos", "Volta o evento para uma etapa anterior. Exige motivo. Conta como retrabalho; a área de destino é avisada."],
        ["Pular", "Quem tem Atualizar", "Marca a etapa como pulada. Exige motivo."],
        ["Cancelar", "Dono ou quem edita", "Encerra o evento como Cancelado. Exige motivo."],
        ["Reabrir", "Quem tem Atualizar", "Botão no cartão do evento concluído ou cancelado. Volta para a última etapa que não terminou."],
    ]))
    o.append("<p>Ao concluir a etapa 8, o evento vira <b>Concluído</b>, o ciclo fecha e o <b>dossiê em PDF</b> é gerado e anexado sozinho aos documentos. O projeto no GLPI <b>não fecha sozinho</b>: finalize-o depois, manualmente.</p>")
    return o
