let chartLimites = null;
let chartProjecao = null;

const moeda = (v) => Number(v).toLocaleString('pt-BR', { style: 'currency', currency: 'BRL' });

const ehInvestimento = (tipo) => tipo === 'CDB' || tipo === 'Previdência Privada';

function estiloBadgeConta(tipo) {
    if (tipo === 'CDB') {
        return 'background:rgba(168,85,247,0.18); color:#d8b4fe;';
    }
    if (tipo === 'Previdência Privada') {
        return 'background:rgba(245,158,11,0.18); color:#fcd34d;';
    }
    if (tipo === 'Poupança') {
        return 'background:rgba(16,185,129,0.16); color:#6ee7b7;';
    }
    return 'background:rgba(59,130,246,0.16); color:#93c5fd;';
}

function atualizarRotulosLancamento() {
    const selectCat = document.getElementById('categoria_id');
    const isRecorrenteEl = document.getElementById('is_recorrente');
    const labelValor = document.getElementById('label_valor');
    const labelParc = document.getElementById('label_parcelas');
    const selectCartao = document.getElementById('cartao_id');

    if (!selectCat || !labelValor || !labelParc) return;

    const textoCat = selectCat.selectedOptions[0]?.textContent || '';
    const isReceita = textoCat.includes('(RECEITA)');
    const isRecorrente = Boolean(isRecorrenteEl?.checked);

    if (isReceita) {
        labelValor.textContent = isRecorrente ? 'Valor Mensal Previsto (R$)' : 'Valor da Provisão (R$)';
        labelParc.textContent = 'Repetir por quantos meses?';
        if (selectCartao) selectCartao.value = '';
    } else {
        labelValor.textContent = isRecorrente ? 'Valor Mensal (R$)' : 'Valor Total (R$)';
        labelParc.textContent = isRecorrente ? 'Quantidade de Meses' : 'Quantidade de Parcelas';
    }
}

async function carregarDashboard() {
    const mesInput = document.getElementById('mesRef').value;
    const res = await fetch(`dashboard_dados.php?mes=${mesInput}-01`);
    const data = await res.json();

    if (data.erro) {
        alert(data.erro);
        return;
    }

    const contas = data.contas || [];

    // Calcula saldo líquido de Conta Corrente + Poupança caso o backend inclua Previdência Privada em saldo_bancos
    const saldoCorrentePoupança = contas
        .filter(ct => !ehInvestimento(ct.tipo_conta || 'Conta Corrente'))
        .reduce((acc, ct) => acc + Number(ct.saldo_atual || 0), 0);

    const saldoBancosExibido = contas.length > 0
        ? saldoCorrentePoupança
        : Number(data.resumo.saldo_bancos ?? 0);

    const totalInvestimentos = contas
        .filter(ct => ehInvestimento(ct.tipo_conta || 'Conta Corrente'))
        .reduce((acc, ct) => acc + Number(ct.saldo_atual || 0), 0);

    // 1. Atualiza KPIs
    document.getElementById('kpiBancos').textContent   = moeda(saldoBancosExibido);
    document.getElementById('kpiReceber').textContent  = moeda(data.resumo.total_receber);
    document.getElementById('kpiDespesas').textContent = moeda(data.resumo.total_despesas);

    const dispEl = document.getElementById('kpiDisponivel');
    dispEl.textContent = moeda(data.resumo.valor_disponivel);
    dispEl.className = data.resumo.valor_disponivel >= 0 ? 'positivo' : 'negativo';

    const kpiCdbEl = document.getElementById('kpiCdb');
    if (kpiCdbEl) {
        const valorInvest = contas.length > 0
            ? totalInvestimentos
            : Number(data.resumo.total_cdb ?? 0);
        kpiCdbEl.textContent = moeda(valorInvest);
    }

    // 1b. Renderiza Saldo por Banco e Tipo de Conta (Conta Corrente, Poupança, CDB, Previdência Privada)
    const listaContas = document.getElementById('listaContas');
    if (contas.length === 0) {
        listaContas.innerHTML = '<p style="color:var(--muted); font-size:0.88rem;">Nenhuma conta bancária cadastrada.</p>';
    } else {
        listaContas.innerHTML = contas.map(ct => {
            const saldoNum = Number(ct.saldo_atual);
            const tipo = ct.tipo_conta || 'Conta Corrente';
            const isInvestimento = ehInvestimento(tipo);
            const corSaldo = isInvestimento ? '' : (saldoNum >= 0 ? 'positivo' : 'negativo');

            const badgeStyle = estiloBadgeConta(tipo);
            const rotuloExtra = isInvestimento
                ? '<small style="display:block; color:var(--muted); font-size:0.75rem; margin-top:2px;">Investimento (não entra no saldo disponível)</small>'
                : '';

            return `
                <div class="cartao-item" style="${isInvestimento ? 'opacity:0.92; border-style:dashed;' : ''}">
                    <div class="cartao-topo">
                        <span>${ct.nome}</span>
                        <span class="badge pago" style="${badgeStyle}">${tipo}</span>
                    </div>
                    ${rotuloExtra}
                    <div style="margin-top:10px; display:flex; align-items:center; justify-content:space-between; gap:8px;">
                        <span style="font-size:1.2rem; font-weight:700;" class="${corSaldo}">
                            ${moeda(saldoNum)}
                        </span>
                        <button type="button" onclick="abrirEdicaoConta(${ct.id})" class="btn-secondary" style="padding:4px 10px; font-size:0.78rem;">
                            Editar
                        </button>
                    </div>
                </div>
            `;
        }).join('');
    }

    // 1c. Renderiza Provisões de Recebimento do Mês (Salário, PLR, Férias) com botão Editar
    const provisoes = data.provisoes_recebimento || [];
    const tabelaProvisoes = document.getElementById('tabelaProvisoes');
    if (tabelaProvisoes) {
        if (provisoes.length === 0) {
            tabelaProvisoes.innerHTML = '<tr><td colspan="6" style="text-align:center; color:#94a3b8;">Nenhuma provisão de recebimento para este mês.</td></tr>';
        } else {
            tabelaProvisoes.innerHTML = provisoes.map(p => `
                <tr>
                    <td>${p.data_vencimento.split('-').reverse().join('/')}</td>
                    <td>${p.tipo}</td>
                    <td>${p.descricao}</td>
                    <td><strong>${p.parcela_label}</strong></td>
                    <td class="positivo"><strong>${moeda(p.valor_parcela)}</strong></td>
                    <td>
                        <button type="button" onclick="abrirEdicaoLancamento(${p.parcela_id})" class="btn-secondary" style="padding:4px 10px; font-size:0.78rem;">
                            Editar
                        </button>
                    </td>
                </tr>
            `).join('');
        }
    }

    // 2. Popula selects dos modais dinamicamente
    const selectCat = document.getElementById('categoria_id');
    selectCat.innerHTML = data.categorias.map(cat =>
        `<option value="${cat.id}">${cat.nome} (${cat.natureza})</option>`
    ).join('');
    atualizarRotulosLancamento();

    const selectCartao = document.getElementById('cartao_id');
    selectCartao.innerHTML = '<option value="">-- Sem Cartão (Débito / Boleto / Recebimento) --</option>' +
        data.cartoes.map(c => `<option value="${c.id}">${c.nome}</option>`).join('');

    const editCat = document.getElementById('edit_categoria_id');
    editCat.innerHTML = data.categorias.map(cat =>
        `<option value="${cat.id}">${cat.nome} (${cat.natureza})</option>`
    ).join('');

    const editCartao = document.getElementById('edit_cartao_id');
    editCartao.innerHTML = '<option value="">-- Sem Cartão (Débito / Boleto) --</option>' +
        data.cartoes.map(c => `<option value="${c.id}">${c.nome}</option>`).join('');

    const saldosCartao = document.getElementById('saldos_cartao_id');
    saldosCartao.innerHTML = '<option value="">-- Não alterar cartão --</option>' +
        data.cartoes.map(c => `<option value="${c.id}" data-limite="${c.limite_total}" data-fech="${c.dia_fechamento}" data-venc="${c.dia_vencimento}">${c.nome}</option>`).join('');

    const saldosConta = document.getElementById('saldos_conta_id');
    saldosConta.innerHTML = '<option value="">-- Não alterar banco --</option>' +
        contas.map(ct => `<option value="${ct.id}" data-nome="${ct.nome}" data-tipo="${ct.tipo_conta || 'Conta Corrente'}" data-saldo="${ct.saldo_atual}">${ct.nome} (${ct.tipo_conta || 'Conta Corrente'})</option>`).join('');

    // 3. Renderiza Cards de Limite dos Cartões
    const listaCartoes = document.getElementById('listaCartoes');
    listaCartoes.innerHTML = data.cartoes.map(c => {
        const usado = Number(c.limite_utilizado);
        const total = Number(c.limite_total);
        const disp  = Number(c.limite_disponivel);
        const pct   = total > 0 ? Math.min(100, Math.round((usado / total) * 100)) : 100;
        const cor   = pct >= 90 ? '#ef4444' : (pct >= 70 ? '#f59e0b' : '#10b981');
        const borda = c.cor_hex ? `border-top: 3px solid ${c.cor_hex};` : '';

        return `
            <div class="cartao-item" style="${borda}">
                <div class="cartao-topo">
                    <span>${c.nome}</span>
                    <span>${pct}%</span>
                </div>
                <div class="barra-bg">
                    <div class="barra-fill" style="width:${pct}%; background:${cor};"></div>
                </div>
                <div class="cartao-rodape">
                    <span>Comprometido: ${moeda(usado)}</span>
                    <span>Disp: ${moeda(disp)}</span>
                </div>
                <div class="cartao-rodape" style="margin-top:4px;">
                    <span>Fatura mês: ${moeda(c.fatura_mes_atual)}</span>
                    <span>Limite: ${moeda(total)}</span>
                </div>
            </div>
        `;
    }).join('');

    // 4. Gráfico de Limites (Barras Empilhadas Horizontais)
    const ctxLim = document.getElementById('graficoLimites').getContext('2d');
    if (chartLimites) chartLimites.destroy();
    chartLimites = new Chart(ctxLim, {
        type: 'bar',
        data: {
            labels: data.cartoes.map(c => c.nome),
            datasets: [
                {
                    label: 'Limite Comprometido (R$)',
                    data: data.cartoes.map(c => c.limite_utilizado),
                    backgroundColor: '#ef4444'
                },
                {
                    label: 'Limite Disponível (R$)',
                    data: data.cartoes.map(c => Math.max(0, c.limite_disponivel)),
                    backgroundColor: '#10b981'
                }
            ]
        },
        options: {
            indexAxis: 'y',
            responsive: true,
            scales: {
                x: { stacked: true, ticks: { color: '#94a3b8' } },
                y: { stacked: true, ticks: { color: '#f8fafc' } }
            },
            plugins: { legend: { labels: { color: '#f8fafc' } } }
        }
    });

    // 5. Gráfico de Projeção Futura (13 Meses)
    const ctxProj = document.getElementById('graficoProjecao').getContext('2d');
    if (chartProjecao) chartProjecao.destroy();
    chartProjecao = new Chart(ctxProj, {
        type: 'bar',
        data: {
            labels: data.projecao.map(p => p.mes_label),
            datasets: [
                {
                    label: 'Despesas do Mês (R$)',
                    data: data.projecao.map(p => p.despesas_mes ?? p.total_mes),
                    backgroundColor: '#3b82f6',
                    borderRadius: 6
                },
                {
                    label: 'Saldo Restante / Transportado (R$)',
                    data: data.projecao.map(p => p.saldo_restante ?? 0),
                    backgroundColor: '#10b981',
                    borderRadius: 6
                }
            ]
        },
        options: {
            responsive: true,
            scales: {
                x: { ticks: { color: '#94a3b8' } },
                y: { ticks: { color: '#94a3b8' } }
            },
            plugins: { legend: { labels: { color: '#f8fafc' } } }
        }
    });

    // 5b. Tabela de projeção mês a mês
    const tabelaProj = document.getElementById('tabelaProjecao');
    if (tabelaProj) {
        tabelaProj.innerHTML = data.projecao.map(p => {
            const restante = Number(p.saldo_restante ?? 0);
            const restaPagar = Number(p.resta_a_pagar_mes ?? 0);
            const classeRest = restante >= 0 ? 'positivo' : 'negativo';
            return `
                <tr>
                    <td><strong>${p.mes_label}</strong></td>
                    <td>${moeda(p.saldo_inicial ?? 0)}</td>
                    <td class="positivo">${moeda(p.receitas_mes ?? 0)}</td>
                    <td class="negativo">${moeda(restaPagar)}</td>
                    <td class="${classeRest}"><strong>${moeda(restante)}</strong></td>
                </tr>
            `;
        }).join('');
    }

    // 6. Tabela de Despesas do Mês
    const tbody = document.getElementById('tabelaDespesas');
    if (data.despesas.length === 0) {
        tbody.innerHTML = '<tr><td colspan="8" style="text-align:center; color:#94a3b8;">Nenhum lançamento para este mês.</td></tr>';
    } else {
        tbody.innerHTML = data.despesas.map(d => {
            const tags = [
                d.recorrente_fixo ? '<small style="color:#60a5fa;">(Recorrente)</small>' : '',
                d.is_divida_negociada ? '<small style="color:#f59e0b;">(Acordo)</small>' : ''
            ].filter(Boolean).join(' ');

            return `
                <tr>
                    <td>${d.data_vencimento.split('-').reverse().join('/')}</td>
                    <td>${d.tipo}</td>
                    <td>${d.cartao ?? 'Débito / Boleto'}</td>
                    <td>${d.descricao} ${tags}</td>
                    <td><strong>${d.parcela_label}</strong></td>
                    <td>${moeda(d.valor_parcela)}</td>
                    <td>
                        <button onclick="alternarPagamento(${d.parcela_id})" class="badge ${d.pago ? 'pago' : 'pendente'}" title="Clique para alternar">
                            ${d.pago ? 'Paga ✔' : 'A Pagar'}
                        </button>
                    </td>
                    <td>
                        <button type="button" onclick="abrirEdicaoLancamento(${d.parcela_id})" class="btn-secondary" style="padding:4px 10px; font-size:0.78rem;">
                            Editar
                        </button>
                    </td>
                </tr>
            `;
        }).join('');
    }
}

async function alternarPagamento(parcelaId) {
    await fetch('pagar_parcela.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ parcela_id: parcelaId })
    });
    carregarDashboard();
}

// Eventos do Modal de Novo Lançamento
document.getElementById('btnNovo')?.addEventListener('click', () => {
    const modal = document.getElementById('modalNovo') || document.getElementById('modalLancamento');
    if (modal) modal.style.display = 'flex';
    atualizarRotulosLancamento();
});

document.getElementById('btnCancelar')?.addEventListener('click', () => {
    const modal = document.getElementById('modalNovo') || document.getElementById('modalLancamento');
    if (modal) modal.style.display = 'none';
});

document.getElementById('categoria_id')?.addEventListener('change', atualizarRotulosLancamento);
document.getElementById('is_recorrente')?.addEventListener('change', atualizarRotulosLancamento);

document.getElementById('formLancamento')?.addEventListener('submit', async (e) => {
    e.preventDefault();
    const payload = {
        descricao: document.getElementById('descricao').value,
        categoria_id: document.getElementById('categoria_id').value,
        cartao_id: document.getElementById('cartao_id').value,
        data_compra: document.getElementById('data_compra').value,
        valor_total: document.getElementById('valor_total').value,
        total_parcelas: document.getElementById('total_parcelas').value,
        is_recorrente: Boolean(document.getElementById('is_recorrente')?.checked),
        is_divida_negociada: document.getElementById('is_divida_negociada').checked
    };

    const res = await fetch('salvar_lancamento.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload)
    });

    const data = await res.json();
    if (data.sucesso) {
        const modal = document.getElementById('modalNovo') || document.getElementById('modalLancamento');
        if (modal) modal.style.display = 'none';
        document.getElementById('formLancamento').reset();
        atualizarRotulosLancamento();
        carregarDashboard();
    } else {
        alert('Erro ao salvar: ' + (data.erro || 'Verifique o banco de dados'));
    }
});

// Eventos do Modal de Novo Cartão de Crédito
document.getElementById('btnNovoCartao')?.addEventListener('click', () => {
    const modal = document.getElementById('modalNovoCartao');
    if (modal) {
        modal.style.display = 'flex';
        setTimeout(() => document.getElementById('cartao_nome')?.focus(), 60);
    }
});

document.getElementById('btnCancelarCartao')?.addEventListener('click', () => {
    const modal = document.getElementById('modalNovoCartao');
    if (modal) modal.style.display = 'none';
});

document.getElementById('formNovoCartao')?.addEventListener('submit', async (e) => {
    e.preventDefault();
    const payload = {
        nome:           document.getElementById('cartao_nome').value.trim(),
        limite_total:   document.getElementById('cartao_limite').value,
        dia_fechamento: document.getElementById('cartao_fechamento').value,
        dia_vencimento: document.getElementById('cartao_vencimento').value,
        cor_hex:        document.getElementById('cartao_cor')?.value || '#3b82f6'
    };

    const res = await fetch('salvar_cartao.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload)
    });

    const data = await res.json();
    if (data.sucesso) {
        document.getElementById('modalNovoCartao').style.display = 'none';
        document.getElementById('formNovoCartao').reset();
        carregarDashboard();
    } else {
        alert('Erro ao salvar cartão: ' + (data.erro || 'Verifique os dados'));
    }
});

// Eventos do Modal de Nova Conta Bancária
document.getElementById('btnNovaConta')?.addEventListener('click', () => {
    document.getElementById('modalNovaConta').style.display = 'flex';
    setTimeout(() => document.getElementById('conta_nome').focus(), 60);
});

document.getElementById('btnCancelarConta')?.addEventListener('click', () => {
    document.getElementById('modalNovaConta').style.display = 'none';
});

document.getElementById('formNovaConta')?.addEventListener('submit', async (e) => {
    e.preventDefault();
    const payload = {
        nome:        document.getElementById('conta_nome').value,
        tipo_conta:  document.getElementById('conta_tipo').value,
        saldo_atual: document.getElementById('conta_saldo').value
    };

    const res = await fetch('salvar_conta.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload)
    });

    const texto = await res.text();
    let data;
    try {
        data = JSON.parse(texto);
    } catch {
        alert('Resposta inesperada do servidor: ' + texto);
        return;
    }

    if (data.sucesso) {
        document.getElementById('modalNovaConta').style.display = 'none';
        document.getElementById('formNovaConta').reset();
        carregarDashboard();
    } else {
        alert('Erro ao salvar conta: ' + (data.erro || 'Verifique os dados'));
    }
});

// Eventos do Modal de Limites e Saldos / Edição de Conta
function abrirEdicaoConta(contaId) {
    const selectConta = document.getElementById('saldos_conta_id');
    selectConta.value = String(contaId);
    const opt = selectConta.selectedOptions[0];

    document.getElementById('saldos_conta_nome').value  = opt?.dataset?.nome || '';
    document.getElementById('saldos_conta_tipo').value  = opt?.dataset?.tipo || 'Conta Corrente';
    document.getElementById('saldos_saldo_atual').value = opt?.dataset?.saldo || '';

    document.getElementById('modalSaldos').style.display = 'flex';
}

document.getElementById('btnAbrirSaldos')?.addEventListener('click', () => {
    document.getElementById('modalSaldos').style.display = 'flex';
});

document.getElementById('btnFecharSaldos')?.addEventListener('click', () => {
    document.getElementById('modalSaldos').style.display = 'none';
});

document.getElementById('saldos_cartao_id')?.addEventListener('change', (e) => {
    const opt = e.target.selectedOptions[0];
    document.getElementById('saldos_limite_total').value = opt?.dataset?.limite || '';
    document.getElementById('saldos_fechamento').value   = opt?.dataset?.fech || '';
    document.getElementById('saldos_vencimento').value   = opt?.dataset?.venc || '';
});

document.getElementById('saldos_conta_id')?.addEventListener('change', (e) => {
    const opt = e.target.selectedOptions[0];
    document.getElementById('saldos_conta_nome').value  = opt?.dataset?.nome || '';
    document.getElementById('saldos_conta_tipo').value  = opt?.dataset?.tipo || 'Conta Corrente';
    document.getElementById('saldos_saldo_atual').value = opt?.dataset?.saldo || '';
});

document.getElementById('formSaldos')?.addEventListener('submit', async (e) => {
    e.preventDefault();
    const payload = {
        cartao_id:      document.getElementById('saldos_cartao_id').value,
        limite_total:   document.getElementById('saldos_limite_total').value,
        dia_fechamento: document.getElementById('saldos_fechamento').value,
        dia_vencimento: document.getElementById('saldos_vencimento').value,
        conta_id:       document.getElementById('saldos_conta_id').value,
        conta_nome:     document.getElementById('saldos_conta_nome').value,
        conta_tipo:     document.getElementById('saldos_conta_tipo').value,
        saldo_atual:    document.getElementById('saldos_saldo_atual').value
    };

    const res = await fetch('editar_saldos.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload)
    });

    const data = await res.json();
    if (data.sucesso) {
        document.getElementById('modalSaldos').style.display = 'none';
        document.getElementById('formSaldos').reset();
        carregarDashboard();
    } else {
        alert('Erro ao salvar limites/saldos: ' + (data.erro || 'Verifique os valores'));
    }
});

// Eventos do Modal de Edição de Lançamento
async function abrirEdicaoLancamento(parcelaId) {
    const res = await fetch(`buscar_lancamento.php?parcela_id=${parcelaId}`);
    const data = await res.json();

    if (!data.sucesso) {
        alert(data.erro || 'Não foi possível carregar o lançamento.');
        return;
    }

    const l = data.lancamento;
    document.getElementById('edit_parcela_id').value           = l.parcela_id;
    document.getElementById('edit_mestre_id').value            = l.mestre_id;
    document.getElementById('edit_descricao').value            = l.descricao;
    document.getElementById('edit_categoria_id').value         = l.categoria_id;
    document.getElementById('edit_cartao_id').value            = l.cartao_id || '';
    document.getElementById('edit_data_vencimento').value      = l.data_vencimento;
    document.getElementById('edit_valor_parcela').value        = l.valor_parcela;
    if (document.getElementById('edit_is_recorrente')) {
        document.getElementById('edit_is_recorrente').checked  = Boolean(l.recorrente_fixo);
    }
    document.getElementById('edit_is_divida_negociada').checked = Boolean(l.is_divida_negociada);
    document.getElementById('edit_aplicar_todas').checked      = false;

    document.getElementById('modalEditarLancamento').style.display = 'flex';
}

document.getElementById('btnFecharEditLanc')?.addEventListener('click', () => {
    document.getElementById('modalEditarLancamento').style.display = 'none';
});

document.getElementById('formEditarLancamento')?.addEventListener('submit', async (e) => {
    e.preventDefault();
    const payload = {
        parcela_id:          document.getElementById('edit_parcela_id').value,
        mestre_id:           document.getElementById('edit_mestre_id').value,
        descricao:           document.getElementById('edit_descricao').value,
        categoria_id:        document.getElementById('edit_categoria_id').value,
        cartao_id:           document.getElementById('edit_cartao_id').value,
        data_vencimento:     document.getElementById('edit_data_vencimento').value,
        valor_parcela:       document.getElementById('edit_valor_parcela').value,
        is_recorrente:       Boolean(document.getElementById('edit_is_recorrente')?.checked),
        is_divida_negociada: document.getElementById('edit_is_divida_negociada').checked,
        aplicar_todas:       document.getElementById('edit_aplicar_todas').checked
    };

    const res = await fetch('editar_lancamento.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload)
    });

    const data = await res.json();
    if (data.sucesso) {
        document.getElementById('modalEditarLancamento').style.display = 'none';
        carregarDashboard();
    } else {
        alert('Erro ao editar lançamento: ' + (data.erro || 'Verifique os dados'));
    }
});

// Eventos do Modal de Alterar Login e Senha
document.getElementById('btnAbrirContaUsuario')?.addEventListener('click', () => {
    const modal = document.getElementById('modalContaUsuario');
    if (modal) {
        document.getElementById('usuario_senha_atual').value = '';
        document.getElementById('usuario_nova_senha').value = '';
        document.getElementById('usuario_confirma_senha').value = '';
        modal.style.display = 'flex';
        setTimeout(() => document.getElementById('usuario_novo_login')?.focus(), 60);
    }
});

document.getElementById('btnCancelarContaUsuario')?.addEventListener('click', () => {
    const modal = document.getElementById('modalContaUsuario');
    if (modal) modal.style.display = 'none';
});

document.getElementById('formContaUsuario')?.addEventListener('submit', async (e) => {
    e.preventDefault();
    const payload = {
        novo_login:     document.getElementById('usuario_novo_login').value.trim(),
        senha_atual:    document.getElementById('usuario_senha_atual').value,
        nova_senha:     document.getElementById('usuario_nova_senha').value,
        confirma_senha: document.getElementById('usuario_confirma_senha').value
    };

    const res = await fetch('alterar_credenciais.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload)
    });

    const data = await res.json();
    if (data.sucesso) {
        alert(data.mensagem || 'Credenciais atualizadas!');
        document.getElementById('modalContaUsuario').style.display = 'none';
        document.getElementById('formContaUsuario').reset();
    } else {
        alert(data.erro || 'Não foi possível atualizar.');
    }
});

document.getElementById('mesRef')?.addEventListener('change', carregarDashboard);
document.addEventListener('DOMContentLoaded', carregarDashboard);
