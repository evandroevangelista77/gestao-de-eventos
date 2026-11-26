from helpers import *


def acompanhar():
    o = []
    o.append(sec("rel", 8, "Painel e relatórios", "Acompanhamento"))
    o.append(sub("p-painel", "8.1 Painel de Eventos"))
    o.append("<p>Em <b>Gestão de Eventos → Painel de Eventos</b>. Os filtros do topo (período, tipo, GP, etapa e fabricante/parceiro) valem para tudo. Os valores financeiros só aparecem para quem tem o módulo Financeiro.</p>")
    o.append(shot("painel-cartoes.png", "Os oito cartões do Painel. Cada um abre um resumo no painel lateral."))
    o.append(table(["Cartão", "O que mostra"], [
        ["Em andamento", "Eventos abertos; embaixo, quantos têm etapa atrasada e quantos são rascunho."],
        ["Concluídos", "Eventos concluídos no período."],
        ["Ciclo médio", "Média de dias do briefing à conclusão, contra a meta (soma dos SLOs das etapas)."],
        ["Etapas no SLO", "Percentual de etapas concluídas dentro do prazo."],
        ["Aprovações pendentes", "Quantas aguardam decisão; embaixo, quantas vencidas e quantas estão com você."],
        ["Devoluções", "Retrabalho no período."],
        ["Em risco", "Eventos com semáforo vermelho agora."],
        ["Budget × EAC", "Total do EAC contra o Budget aprovado e o estouro, se houver."],
    ]))
    o.append(shot("painel-lateral-risco.png", "Resumo lateral do cartão “Em risco”: cada evento e o motivo do semáforo."))
    o.append("<p>Ao clicar num cartão, o resumo abre num painel lateral, sem sair da página, com a lista detalhada e os links para os eventos.</p>")
    o.append(shot("painel-tempo-etapa.png", "Tempo médio por etapa × SLO."))
    o.append("<p><b>Tempo médio por etapa × SLO.</b> Uma barra por etapa com os dias médios das etapas concluídas. Verde no prazo, vermelha acima do SLO; a faixa clara é o prazo. Clique na barra para ver os eventos daquela etapa.</p>")
    o.append(shot("painel-onde.png", "Onde os eventos estão agora: esteira das etapas e eventos em cada uma."))
    o.append("<p><b>Onde os eventos estão agora.</b> A esteira das etapas: o número em cada marca é quantos eventos estão ali (vermelho se algum está atrasado). Abaixo, os eventos agrupados por etapa, com os dias contra o SLO e a barra de avanço. Clique para abrir o evento.</p>")
    o.append(shot("painel-mensal.png", "Ciclo médio por mês de conclusão, contra a meta."))
    o.append(shot("painel-budget.png", "Budget × EAC × Realizado por evento."))
    o.append(ul([
        "<b>Ciclo médio por mês</b>: a evolução da média de dias contra a meta.",
        "<b>Budget × EAC × Realizado por evento</b>: barras por evento, para ver onde o custo está acima do aprovado.",
        "<b>Tabelas</b>: etapas atrasadas agora, o que está com você, próximos eventos e aprovações pendentes.",
        "<b>Próximos eventos</b>: botão que abre o pop-up com a contagem regressiva (seção 1.4).",
    ]))

    o.append(sub("p-rel", "8.2 Relatórios e exportação"))
    o.append(shot("tour-relatorios.png", "Tela Relatórios."))
    o.append(table(["Relatório", "O que traz", "Quem vê"], [
        ["Eventos", "Lista dos eventos com situação, etapa, aprovação, datas e responsáveis.", "Módulo Relatórios"],
        ["Financeiro: Budget × EAC × Realizado", "Totais por evento.", "Módulo Financeiro"],
        ["Financeiro por categoria", "Totais por categoria de despesa e receita.", "Módulo Financeiro"],
        ["SLO por etapa", "Dias e SLO por etapa, no prazo ou fora.", "Módulo Relatórios"],
        ["Aprovações e tempos de decisão", "Cada aprovação, alçada, quem decidiu e quanto tempo levou.", "Módulo Relatórios"],
        ["Viagens simuladas", "Simulações de viagem por evento.", "Módulo Financeiro"],
    ]))
    o.append(ul([
        "<b>Filtros</b>: período de início, tipo, situação, GP e fabricante/parceiro.",
        "<b>Exportar CSV</b>: os mesmos números da tela, em arquivo para o Excel. A tela e o CSV usam a mesma consulta e sempre batem.",
        "O <b>relatório final</b> do evento (para imprimir ou salvar em PDF) e o <b>dossiê executivo</b> ficam na aba Encerramento.",
    ]))
    o.append(shot("relatorio-final.png", "Relatório final do evento (tela para imprimir)."))
    o.append(sub("p-docs", "8.3 Documentos e calendário"))
    o.append("<p>A <b>biblioteca de documentos</b> (seção 1.7) e o <b>calendário</b> (seção 1.3) também são formas de acompanhar: documentos por evento, categoria e etapa; eventos, marcos e prazos por mês.</p>")
    return o


def admin():
    o = []
    o.append(sec("adm", 9, "Administração", "Administração"))
    o.append("<p>Para quem configura o plugin. As telas ficam em <b>Etapas e SLOs</b> e <b>Alçadas e regras</b> (exigem o direito de configuração do GLPI).</p>")

    o.append(sub("ad-etapas", "9.1 Etapas e SLOs"))
    o.append(shot("tour-config.png", "Tela Etapas e SLOs."))
    o.append(table(["Coluna", "O que faz"], [
        ["Etapa", "Nome da etapa (editável) e a descrição do que acontece nela."],
        ["Vale para", "Todos os eventos ou todos menos a agenda comercial."],
        ["Grupo responsável", "Grupo do GLPI que executa a etapa: recebe o chamado e os avisos."],
        ["SLO (dias)", "Prazo em dias corridos. 0 = sem prazo. Passou do SLO, a etapa fica atrasada."],
        ["Alerta (%)", "Quando a etapa consome esse percentual do SLO, a área e o GP recebem um aviso preventivo."],
        ["Relógio", "Ao iniciar a etapa, ou a partir do início do evento (indicado para a Execução)."],
        ["Ativa", "Desligue para uma etapa não existir nos eventos novos."],
        ["SLO de cada aprovação", "Dias para o aprovador decidir; vencida, avisa e acende o semáforo (3 dias por padrão)."],
        ["Abrir chamado por etapa", "Liga ou desliga o chamado para o grupo quando a etapa começa."],
    ]))
    o.append(note("Os SLOs de fábrica são uma sugestão. Valem para as etapas que começarem depois de salvar."))

    o.append(sub("ad-alcadas", "9.2 Alçadas de aprovação"))
    o.append(shot("tour-admin.png", "Aba Alçadas: nome, tipo, faixa de valor, eventos, etapa, grupo, usuário e ativa."))
    o.append(table(["Coluna", "O que é"], [
        ["Nome", "Descrição da alçada, como “Compra: Financeiro (acima de R$ 20 mil)”."],
        ["Tipo", "Entrada, orçamento base, compra, mudança, aditivo, exceção, custo emergencial ou revisão."],
        ["De (R$) · Até (R$)", "Faixa de valor em que a alçada vale (0 = sem limite)."],
        ["Eventos", "Todos os tipos ou um tipo específico."],
        ["Etapa", "Mesmo número = aprovam em paralelo; números diferentes = em sequência (a 2ª só abre quando a 1ª aprovou)."],
        ["Grupo · Usuário", "Quem aprova. Sem os dois, decide quem tem o direito Aprovar no perfil. Ninguém aprova a própria solicitação."],
        ["Ativa · lixeira", "Liga/desliga; marque a lixeira e salve para remover. A linha “Nova alçada” no fim cria uma nova regra."],
    ]))
    o.append("<p><b>Exemplo:</b> compra de R$ 120.000 num evento de Marketing: etapa 1 em paralelo (gestor do evento e Financeiro) e, depois, etapa 2 em sequência (Diretoria, acima de R$ 100 mil).</p>")

    o.append(sub("ad-regras", "9.3 Regras gerais"))
    o.append(shot("admin-regras.png", "Aba Regras gerais."))
    o.append(table(["Campo", "O que é"], [
        ["Antecedência mínima (dias)", "Padrão 60. 0 desliga a regra."],
        ["Quando a antecedência é menor", "Exigir exceção, bloquear o envio ou só avisar."],
        ["Tolerância do EAC (%)", "Acima disso a aprovação do orçamento é reaberta (padrão 5%)."],
        ["Endereço-base do SharePoint", "Gera os links das oito pastas do evento."],
        ["Chamado por etapa", "Abre um chamado para o grupo da etapa quando ela começa."],
        ["Dicas · Aprovar o próprio pedido", "Liga o assistente de dicas; e (não recomendado) permite o solicitante aprovar o próprio pedido."],
    ]))

    o.append(sub("ad-cat", "9.4 Categorias financeiras"))
    o.append(shot("admin-categorias.png", "Aba Categorias financeiras."))
    o.append("<p>Categorias de receita e de despesa, uma por linha, no formato <code>Categoria &gt; Subcategoria</code>. Aparecem nos lançamentos e nas compras.</p>")

    o.append(sub("ad-tar", "9.5 Tarifas de viagem"))
    o.append(shot("admin-tarifas.png", "Aba Tarifas de viagem."))
    o.append("<p>Tarifa base, valor por km, multiplicador de pico, fator de rota, reembolso por km, diária de hotel, refeição e estacionamento. <b>Alterar qualquer valor cria uma nova versão</b>; as simulações antigas mantêm a versão usada. Confirme os valores com Financeiro e Marketing: os iniciais são de referência.</p>")

    o.append(sub("ad-uber", "9.6 Integração Uber (opcional)"))
    o.append(shot("admin-uber.png", "Aba Integração Uber."))
    o.append(table(["Campo", "O que é"], [
        ["Modo · Ambiente", "Modo: Desligado (padrão), Simulado (só para homologar a tela; rotulado “não é cotação Uber”) ou Cotação oficial. Ambiente: Produção ou o de testes da Uber."],
        ["Autorização formal da Uber", "Marque só depois que a Uber liberar o acesso ao endpoint de preços (a API de estimativa exige aprovação da Uber)."],
        ["Client ID · Client secret", "Credenciais do aplicativo. O segredo fica criptografado e nunca aparece de volta."],
        ["Limites", "Tempo limite, consultas por minuto e falhas seguidas até pausar a integração."],
        ["Testar conexão", "Mostra conectado, sem autorização ou erro, sem expor segredos."],
    ]))
    o.append(warn("A cotação é instantânea e <b>não garante</b> o preço da data do evento."))

    o.append(sub("ad-avisos", "9.7 Avisos e contagem"))
    o.append(shot("admin-avisos.png", "Aba Avisos e contagem."))
    o.append(table(["Campo", "O que é"], [
        ["Regra padrão", "Vale para todos os eventos que não têm regra própria (mesmos campos da aba Avisos do evento)."],
        ["Pop-up de próximos eventos", "Abrir ao entrar no Painel, janela em dias, quantidade máxima e hora de início padrão."],
        ["Hora de início padrão", "O briefing só tem a data; a contagem regressiva usa esta hora (08:00)."],
        ["Verificar avisos a cada", "Frequência com que o navegador pergunta ao servidor (segundos)."],
        ["Eventos com regra própria", "Lista dos eventos que fugiram do padrão."],
    ]))

    o.append(sub("ad-acesso", "9.8 Acesso por perfil"))
    o.append(shot("admin-acesso.png", "Aba Acesso por perfil: perfis × módulos e modelos prontos."))
    o.append(table(["Parte", "O que é"], [
        ["Linha por perfil", "Cada perfil do GLPI de interface padrão."],
        ["Geral", "Ler, Criar, Atualizar, Aprovar, Financeiro e Só envolvidos."],
        ["Colunas dos módulos", "V = só ver; E = ver e editar. Passe o mouse no ícone para ver o nome do módulo."],
        ["Modelo + Aplicar", "Preenche o perfil com um modelo pronto (seção 3)."],
    ]))
    o.append("<h4>Passo a passo para colocar em produção</h4>")
    o.append(steps([
        "Instale e ative o plugin (saia e entre de novo no GLPI).",
        "Crie os grupos das áreas: Marketing, Diretoria, PMO, Compras, Logística e Financeiro.",
        "Em <b>Etapas e SLOs</b>, escolha o grupo de cada etapa e ajuste os SLOs.",
        "Em <b>Alçadas e regras → Alçadas</b>, defina o grupo de cada alçada e as faixas de valor.",
        "Em <b>Regras gerais</b> e <b>Categorias</b>, ajuste antecedência, tolerância, SharePoint e a lista de categorias.",
        "Revise as <b>Tarifas de viagem</b> com Financeiro e Marketing.",
        "Configure os <b>Avisos</b> (regra padrão, som e pop-up do Painel).",
        "Aplique os modelos de acesso aos <b>Perfis</b> e ajuste a matriz. Faça um evento de teste do início ao fim antes de abrir para todos.",
    ]))
    return o


def avisos():
    o = []
    o.append(sec("avisos", 10, "Notificações e avisos", "Avisos e apoio"))
    o.append("<p>O plugin avisa as pessoas certas por quatro caminhos: <b>chamado por etapa</b>, <b>avisos</b> (sino, pop-up e Teams, pelo plugin Avisos), <b>pop-up com contagem regressiva e som</b> e a <b>ação automática de atrasos</b>.</p>")
    o.append(sub("av-chamado", "10.1 Chamado por etapa"))
    o.append("<p>Quando uma etapa começa, abre-se um chamado para o grupo responsável (se a opção estiver ligada em <i>Regras gerais</i> e a etapa tiver grupo). A área trabalha na fila de chamados como em qualquer requisição e recebe os e-mails de chamado do GLPI. Ao concluir a etapa, o chamado é resolvido.</p>")
    o.append(sub("av-eventos", "10.2 Avisos no sino, pop-up e Teams"))
    o.append("<p>Com o plugin <b>Avisos</b> ativo, os eventos abaixo viram avisos no sino do GLPI, pop-up e canal do Teams.</p>")
    o.append(table(["Evento", "Quando acontece"], [
        ["Nova etapa", "Uma etapa começa (avisa a área da etapa)."],
        ["Devolução", "Uma etapa é devolvida (avisa a área de destino)."],
        ["Etapa pronta para concluir", "Tudo o que a etapa exige ficou preenchido (inclusive por conclusão de tarefa no projeto)."],
        ["Perto do prazo", "A etapa consumiu o percentual de alerta do SLO."],
        ["Atraso", "A etapa passou do SLO."],
        ["Aprovação pendente / decidida / vencida", "Um pedido chegou à alçada, foi decidido ou passou do prazo de decisão."],
        ["Marco crítico vencido · Prazo crítico", "O marco do cronograma ou o prazo crítico do briefing venceu ou está chegando."],
        ["Evento concluído ou cancelado", "O evento foi encerrado."],
    ]))
    o.append(sub("av-count", "10.3 Contagem regressiva com pop-up e som"))
    o.append(ul([
        "<b>Pop-up no canto da tela</b>, em qualquer tela do GLPI: nome do evento, etapa, aprovações pendentes e a contagem regressiva ao vivo. Cores: azul, âmbar (menos de 7 dias) e vermelho (menos de 48 horas).",
        "Botões: <b>Abrir</b> (vai ao evento), <b>Adiar</b> (15 minutos, 1 hora, 4 horas ou amanhã) e <b>Dispensar</b> (some só para você; os outros responsáveis continuam recebendo).",
        "<b>Som</b> gerado no navegador (sino suave, bip duplo, sineta ou alarme), com volume, repetição até dispensar e botão de silenciar. O navegador só libera som depois de um clique na página.",
        "<b>Regra por evento</b> (aba Avisos) ou <b>padrão</b> (Alçadas e regras → Avisos e contagem): momentos como <code>30d,14d,7d,3d,1d,2h,0</code>, quem recebe, som, volume, repetição e presença no Painel.",
    ]))
    o.append(sub("av-atraso", "10.4 Ação automática de atrasos"))
    o.append("<p>A ação automática <code>eventosatrasos</code> roda de hora em hora (Configurar → Ações automáticas) e avisa uma vez por ocorrência: etapas atrasadas e perto do prazo, aprovações vencidas, marcos críticos vencidos e os momentos da contagem regressiva (também no sino e no Teams, se o plugin Avisos estiver ativo).</p>")
    return o


def apoio():
    o = []
    o.append(sec("apoio", 11, "Apoio: bloqueios, perguntas e rotina por papel"))
    o.append(sub("ap-bloq", "11.1 O sistema me bloqueou: o que fazer?"))
    o.append(table(["Mensagem", "O que fazer"], [
        ["“O briefing está incompleto”", "Preencha os campos listados (nome, área, objetivo, escopo, cidade, datas, dono, público e orçamento)."],
        ["“Antecedência de X dias, abaixo do mínimo”", "Informe a justificativa da exceção e envie, ou ajuste a data se o modo for bloqueio."],
        ["“Falta para concluir: …”", "Resolva cada item da lista do cartão da etapa e conclua de novo."],
        ["“Não é possível contratar: …”", "Veja a faixa vermelha na aba Compras: falta aprovação, confirmação de participação, centro de custo, orçamento base ou saldo."],
        ["“Quem solicitou não aprova o próprio pedido”", "Peça a outra pessoa da alçada para decidir (ou delegar)."],
        ["“Você não está na alçada desta aprovação”", "Confira em Alçadas quem aprova; o administrador pode ajustar."],
        ["“Este projeto já está ligado ao evento …”", "Cada evento tem o seu projeto: crie um novo pela aba Planejamento."],
        ["“Seu perfil não tem permissão para editar …”", "Peça ao administrador o direito de Editar do módulo (Perfis → Gestão de Eventos)."],
    ]))
    o.append(sub("ap-faq", "11.2 Perguntas frequentes"))
    o.append("<h4>Posso corrigir o briefing depois de enviado?</h4><p>Sim, se você é dono, GP, solicitante ou administrador. Mudanças de custo, prazo ou escopo depois de aprovado reabrem a aprovação.</p>")
    o.append("<h4>Quem pode pular uma etapa?</h4><p>Só quem tem o direito Atualizar, com motivo. A etapa Avaliação e aprovação não pode ser pulada.</p>")
    o.append("<h4>O que acontece ao cancelar?</h4><p>As aprovações pendentes são encerradas, o impacto financeiro fica registrado e o histórico é mantido. Administradores podem reabrir.</p>")
    o.append("<h4>Dá para desfazer uma aprovação?</h4><p>Não. A decisão é registrada. Para mudar, peça uma nova (revisão ou mudança).</p>")
    o.append("<h4>O projeto fecha sozinho no fim do evento?</h4><p>Não. Marcos e tarefas se sincronizam, mas encerrar o projeto no GLPI é manual.</p>")
    o.append("<h4>Os valores de viagem são o preço final?</h4><p>Não. São estimativas preliminares, com a versão das tarifas usada.</p>")
    o.append("<h4>Por que não vejo a aba Financeiro?</h4><p>Seu perfil não tem o módulo Financeiro. Peça ao administrador.</p>")
    o.append(sub("ap-papel", "11.3 Seu dia a dia por papel"))
    o.append(table(["Papel", "Rotina"], [
        ["Solicitante", "Preencher o briefing → enviar à triagem → acompanhar “O que fazer agora” → dar o aceite final como dono."],
        ["Marketing", "Triagem → peças e brindes (com foto) → convidados (importar do Excel) → patrocínio → aceite de prontidão → execução."],
        ["Diretoria", "Aprovações → decidir com justificativa → acompanhar Painel e Calendário."],
        ["PMO / GP", "Criar o projeto → cronograma do modelo → marcos, RACI, riscos → checklists → concluir etapas → fechar o ciclo."],
        ["Compras", "Requisição → propostas → aprovação → contrato → pedido → recebimento → NF."],
        ["Financeiro", "Linhas de Budget → pedir orçamento base → acompanhar EAC e saldo → viagens → conciliar → relatórios."],
        ["Administrador", "Etapas e SLOs → alçadas → regras → tarifas → avisos → acesso por perfil."],
    ]))
    o.append("<h4>Glossário rápido</h4>")
    o.append(table(["Termo", "Significado"], [
        ["EAC", "Estimativa vigente do custo final do evento."],
        ["DoD", "Definition of Done: a lista de 12 itens do encerramento."],
        ["RACI", "Matriz de responsabilidades: Responsável, Aprovador, Consultado, Informado."],
        ["Alçada", "Quem aprova o quê, por faixa de valor."],
        ["Semáforo", "Indicador de risco do evento."],
        ["Gate", "Exigência que precisa estar pronta para concluir a etapa."],
    ]))
    return o
