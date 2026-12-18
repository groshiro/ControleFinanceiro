<?php require_once 'auth.php'; ?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Controle Financeiro & Limites de Cartão</title>
    <link rel="stylesheet" href="style.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
    <header class="topbar">
        <h1>Controle de Gastos & Limites</h1>
        <div style="display:flex; align-items:center; gap:16px; flex-wrap:wrap;">
            <div class="filtro-mes">
                <label for="mesRef">Mês de Referência:</label>
                <input type="month" id="mesRef" value="<?= date('Y-m') ?>">
            </div>
            <span style="color:var(--muted); font-size:0.85rem;">Olá, <?= htmlspecialchars($_SESSION['usuario_nome'] ?? 'Usuário') ?></span>
            <button type="button" id="btnAbrirContaUsuario" class="btn-secondary" style="font-size:0.85rem;">Minha Conta</button>
            <a href="logout.php" class="btn-secondary" style="text-decoration:none; font-size:0.85rem;">Sair</a>
        </div>
    </header>

    <main class="container">
        <!-- CARDS DE RESUMO -->
        <section class="kpis" style="grid-template-columns: repeat(auto-fit, minmax(190px, 1fr));">
            <div class="card kpi">
                <span>Saldo Contas Correntes</span>
                <strong id="kpiBancos">R$ 0,00</strong>
            </div>
            <div class="card kpi">
                <span>Investimentos (Previdência Privada Telos + CDB)</span>
                <strong id="kpiCdb" style="color:#d8b4fe;">R$ 0,00</strong>
            </div>
            <div class="card kpi">
                <span>A Receber no Mês</span>
                <strong id="kpiReceber" class="positivo">R$ 0,00</strong>
            </div>
            <div class="card kpi">
                <span>Despesas Totais</span>
                <strong id="kpiDespesas" class="negativo">R$ 0,00</strong>
            </div>
            <div class="card kpi destaque">
                <span>Saldo p/ Próximo Mês</span>
                <strong id="kpiDisponivel">R$ 0,00</strong>
                <small style="display:block; color:var(--muted); font-size:0.75rem; margin-top:4px;">Saldo CC + A Receber - Resta a Pagar</small>
            </div>
        </section>

        <!-- SALDO POR BANCO E TIPO DE CONTA -->
        <section class="card">
            <div class="table-header">
                <h3>Saldos por Banco e Tipo de Conta</h3>
                <button type="button" id="btnNovaConta" class="btn-secondary">+ Nova Conta Bancária</button>
            </div>
            <div id="listaContas" class="cartoes-grid"></div>
        </section>

        <!-- GRÁFICOS -->
        <section class="graficos-grid">
            <div class="card">
                <h3>Limite Utilizado vs. Disponível por Cartão</h3>
                <canvas id="graficoLimites"></canvas>
            </div>
            <div class="card">
                <h3>Projeção de Compromissos & Saldo (13 Meses)</h3>
                <canvas id="graficoProjecao"></canvas>
            </div>
        </section>

        <!-- TRANSPORTE DE SALDO MÊS A MÊS (13 MESES) -->
        <section class="card">
            <div class="table-header">
                <h3>Transporte de Saldo Mês a Mês (Próximos 13 Meses — Contas Correntes)</h3>
            </div>
            <table>
                <thead>
                    <tr>
                        <th>Mês</th>
                        <th>Saldo Transportado</th>
                        <th>A Receber</th>
                        <th>Resta a Pagar</th>
                        <th>Saldo Restante p/ Próximo Mês</th>
                    </tr>
                </thead>
                <tbody id="tabelaProjecao"></tbody>
            </table>
        </section>

        <!-- PAINEL DE CARTÕES -->
        <section class="card">
            <div class="table-header">
                <h3>Status dos Cartões de Crédito (Dívida Comprometida vs. Limite)</h3>
                <div style="display:flex; gap:8px; flex-wrap:wrap;">
                    <button type="button" id="btnNovoCartao" class="btn-primary">+ Novo Cartão</button>
                    <button type="button" id="btnAbrirSaldos" class="btn-secondary">⚙ Editar Limites / Bancos</button>
                </div>
            </div>
            <div id="listaCartoes" class="cartoes-grid"></div>
        </section>

        <!-- PROVISÕES DE RECEBIMENTO DO MÊS (SALÁRIO, PLR, FÉRIAS) -->
        <section class="card">
            <div class="table-header">
                <h3>Provisões de Recebimento do Mês (Salário, PLR, Férias)</h3>
            </div>
            <table>
                <thead>
                    <tr>
                        <th>Previsão</th>
                        <th>Categoria</th>
                        <th>Descrição</th>
                        <th>Mês / Parcela</th>
                        <th>Valor Previsto</th>
                        <th>Editar</th>
                    </tr>
                </thead>
                <tbody id="tabelaProvisoes"></tbody>
            </table>
        </section>

        <!-- TABELA DE LANÇAMENTOS DO MÊS -->
        <section class="card">
            <div class="table-header">
                <h3>Detalhamento Mensal</h3>
                <button type="button" id="btnNovo" class="btn-primary">+ Novo Lançamento</button>
            </div>
            <table>
                <thead>
                    <tr>
                        <th>Vencimento</th>
                        <th>Tipo</th>
                        <th>Cartão / Origem</th>
                        <th>Descrição</th>
                        <th>Parcela</th>
                        <th>Valor</th>
                        <th>Status / Ação</th>
                        <th>Editar</th>
                    </tr>
                </thead>
                <tbody id="tabelaDespesas"></tbody>
            </table>
        </section>
    </main>

    <!-- MODAL DE NOVO LANÇAMENTO -->
    <div id="modalNovo" class="modal-overlay">
        <div class="card modal-box">
            <h3>Novo Lançamento / Provisão</h3>
            <form id="formLancamento" class="form-grid">
                <div class="form-row">
                    <div>
                        <label for="descricao">Descrição</label>
                        <input type="text" id="descricao" placeholder="Ex.: Salário, PLR, Férias, Seguro HDI, Notebook..." required>
                    </div>
                    <div>
                        <label for="categoria_id">Tipo / Categoria</label>
                        <select id="categoria_id" required></select>
                    </div>
                </div>

                <div class="form-row">
                    <div>
                        <label for="cartao_id">Cartão (opcional para despesas)</label>
                        <select id="cartao_id">
                            <option value="">-- Sem Cartão (Débito / Boleto / Recebimento) --</option>
                        </select>
                    </div>
                    <div>
                        <label for="data_compra">Data / Mês de Referência</label>
                        <input type="date" id="data_compra" value="<?= date('Y-m-d') ?>" required>
                    </div>
                </div>

                <div class="form-row">
                    <div>
                        <label id="label_valor" for="valor_total">Valor Total (R$)</label>
                        <input type="number" step="0.01" id="valor_total" placeholder="0,00" required>
                    </div>
                    <div>
                        <label id="label_parcelas" for="total_parcelas">Quantidade de Meses / Parcelas</label>
                        <input type="number" id="total_parcelas" value="1" min="1" required>
                    </div>
                </div>

                <div class="form-row">
                    <div class="checkbox-wrap">
                        <input type="checkbox" id="is_recorrente">
                        <label for="is_recorrente">Recorrente mês a mês (não trava limite futuro do cartão)</label>
                    </div>
                    <div class="checkbox-wrap">
                        <input type="checkbox" id="is_divida_negociada">
                        <label for="is_divida_negociada">Dívida Negociada / Acordo</label>
                    </div>
                </div>

                <div class="modal-actions">
                    <button type="button" id="btnCancelar" class="btn-secondary">Cancelar</button>
                    <button type="submit" class="btn-primary">Salvar Lançamento</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL NOVO CARTÃO DE CRÉDITO -->
    <div id="modalNovoCartao" class="modal-overlay">
        <div class="card modal-box">
            <h3>Novo Cartão de Crédito</h3>
            <form id="formNovoCartao" class="form-grid">
                <div class="form-row">
                    <div>
                        <label for="cartao_nome">Nome do Cartão</label>
                        <input type="text" id="cartao_nome" placeholder="Ex: Itaú Visa, XP, Bradesco" required>
                    </div>
                    <div>
                        <label for="cartao_limite">Limite Total (R$)</label>
                        <input type="number" step="0.01" min="0.01" id="cartao_limite" placeholder="0,00" required>
                    </div>
                </div>

                <div class="form-row">
                    <div>
                        <label for="cartao_fechamento">Dia de Fechamento</label>
                        <input type="number" min="1" max="31" id="cartao_fechamento" value="1" required>
                    </div>
                    <div>
                        <label for="cartao_vencimento">Dia de Vencimento</label>
                        <input type="number" min="1" max="31" id="cartao_vencimento" value="10" required>
                    </div>
                </div>

                <div>
                    <label for="cartao_cor">Cor de Identificação</label>
                    <input type="color" id="cartao_cor" value="#3b82f6" style="height:38px; padding:2px; width:100%;">
                </div>

                <div class="modal-actions">
                    <button type="button" id="btnCancelarCartao" class="btn-secondary">Cancelar</button>
                    <button type="submit" class="btn-primary">Salvar Cartão</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL NOVA CONTA BANCÁRIA -->
    <div id="modalNovaConta" class="modal-overlay">
        <div class="card modal-box">
            <h3>Nova Conta Bancária</h3>
            <form id="formNovaConta" class="form-grid">
                <div>
                    <label for="conta_nome">Nome do Banco / Conta</label>
                    <input type="text" id="conta_nome" placeholder="Ex: Nubank, Itaú, Santander" required>
                </div>
                <div class="form-row">
                    <div>
                        <label for="conta_tipo">Tipo de Conta</label>
                        <select id="conta_tipo" required>
                            <option value="Conta Corrente">Conta Corrente</option>
                            <option value="CDB">CDB</option>
                            <option value="Poupança">Poupança</option>
                            <option value="Previdência Privada">Previdência Privada</option>
                        </select>
                    </div>
                    <div>
                        <label for="conta_saldo">Saldo Inicial (R$)</label>
                        <input type="number" step="0.01" id="conta_saldo" value="0.00" required>
                    </div>
                </div>
                <div class="modal-actions">
                    <button type="button" id="btnCancelarConta" class="btn-secondary">Cancelar</button>
                    <button type="submit" class="btn-primary">Salvar Conta</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL EDITAR LIMITES E SALDOS -->
    <div id="modalSaldos" class="modal-overlay">
        <div class="card modal-box">
            <h3>Editar Limites de Cartão e Conta Bancária</h3>
            <form id="formSaldos" class="form-grid">
                <div>
                    <label>Cartão de Crédito</label>
                    <select id="saldos_cartao_id">
                        <option value="">-- Não alterar cartão --</option>
                    </select>
                </div>
                <div class="form-row">
                    <div>
                        <label>Limite Total (R$)</label>
                        <input type="number" step="0.01" id="saldos_limite_total" placeholder="Ex: 3500.00">
                    </div>
                    <div>
                        <label>Fechamento / Vencimento</label>
                        <div style="display:grid; grid-template-columns:1fr 1fr; gap:6px;">
                            <input type="number" min="1" max="31" id="saldos_fechamento" placeholder="Fech.">
                            <input type="number" min="1" max="31" id="saldos_vencimento" placeholder="Venc.">
                        </div>
                    </div>
                </div>

                <hr style="border:0; border-top:1px solid var(--border); margin:4px 0;">

                <div>
                    <label>Conta Bancária</label>
                    <select id="saldos_conta_id">
                        <option value="">-- Não alterar banco --</option>
                    </select>
                </div>
                <div class="form-row">
                    <div>
                        <label for="saldos_conta_nome">Nome da Conta</label>
                        <input type="text" id="saldos_conta_nome" placeholder="Ex: Nubank, Itaú">
                    </div>
                    <div>
                        <label for="saldos_conta_tipo">Tipo de Conta</label>
                        <select id="saldos_conta_tipo">
                            <option value="Conta Corrente">Conta Corrente</option>
                            <option value="CDB">CDB</option>
                            <option value="Poupança">Poupança</option>
                            <option value="Previdência Privada">Previdência Privada</option>
                        </select>
                    </div>
                </div>
                <div>
                    <label for="saldos_saldo_atual">Saldo em Banco (R$)</label>
                    <input type="number" step="0.01" id="saldos_saldo_atual" placeholder="Ex: 2500.00">
                </div>

                <div class="modal-actions">
                    <button type="button" id="btnFecharSaldos" class="btn-secondary">Cancelar</button>
                    <button type="submit" class="btn-primary">Salvar Alterações</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL EDITAR LANÇAMENTO -->
    <div id="modalEditarLancamento" class="modal-overlay">
        <div class="card modal-box">
            <h3>Editar Lançamento</h3>
            <form id="formEditarLancamento" class="form-grid">
                <input type="hidden" id="edit_parcela_id">
                <input type="hidden" id="edit_mestre_id">

                <div>
                    <label for="edit_descricao">Descrição</label>
                    <input type="text" id="edit_descricao" required>
                </div>

                <div class="form-row">
                    <div>
                        <label for="edit_categoria_id">Tipo / Categoria</label>
                        <select id="edit_categoria_id" required></select>
                    </div>
                    <div>
                        <label for="edit_cartao_id">Cartão (opcional)</label>
                        <select id="edit_cartao_id">
                            <option value="">-- Sem Cartão (Débito / Boleto / Recebimento) --</option>
                        </select>
                    </div>
                </div>

                <div class="form-row">
                    <div>
                        <label for="edit_data_vencimento">Data de Vencimento / Referência</label>
                        <input type="date" id="edit_data_vencimento" required>
                    </div>
                    <div>
                        <label for="edit_valor_parcela">Valor da Parcela / Provisão (R$)</label>
                        <input type="number" step="0.01" id="edit_valor_parcela" required>
                    </div>
                </div>

                <div class="form-row">
                    <div class="checkbox-wrap" style="padding-top:6px;">
                        <input type="checkbox" id="edit_is_recorrente">
                        <label for="edit_is_recorrente">Recorrente mês a mês (não trava limite futuro)</label>
                    </div>
                    <div class="checkbox-wrap" style="padding-top:6px;">
                        <input type="checkbox" id="edit_is_divida_negociada">
                        <label for="edit_is_divida_negociada">Dívida Negociada / Acordo</label>
                    </div>
                </div>

                <div class="form-row">
                    <div class="checkbox-wrap" style="padding-top:6px;">
                        <input type="checkbox" id="edit_aplicar_todas">
                        <label for="edit_aplicar_todas">Aplicar valor em todas as parcelas</label>
                    </div>
                </div>

                <div class="modal-actions">
                    <button type="button" id="btnFecharEditLanc" class="btn-secondary">Cancelar</button>
                    <button type="submit" class="btn-primary">Salvar Edição</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL ALTERAR LOGIN E SENHA -->
    <div id="modalContaUsuario" class="modal-overlay">
        <div class="card modal-box">
            <h3>Alterar Login e Senha</h3>
            <form id="formContaUsuario" class="form-grid">
                <div>
                    <label for="usuario_novo_login">Login / Usuário</label>
                    <input type="text" id="usuario_novo_login" value="<?= htmlspecialchars($_SESSION['usuario_login'] ?? '') ?>" required>
                </div>

                <div>
                    <label for="usuario_senha_atual">Senha Atual</label>
                    <input type="password" id="usuario_senha_atual" placeholder="Digite sua senha atual" required>
                </div>

                <div class="form-row">
                    <div>
                        <label for="usuario_nova_senha">Nova Senha (opcional)</label>
                        <input type="password" id="usuario_nova_senha" placeholder="Deixe em branco para manter">
                    </div>
                    <div>
                        <label for="usuario_confirma_senha">Confirmar Nova Senha</label>
                        <input type="password" id="usuario_confirma_senha" placeholder="Repita a nova senha">
                    </div>
                </div>

                <div class="modal-actions">
                    <button type="button" id="btnCancelarContaUsuario" class="btn-secondary">Cancelar</button>
                    <button type="submit" class="btn-primary">Salvar Alterações</button>
                </div>
            </form>
        </div>
    </div>

    <script src="app.js"></script>
</body>
</html>
