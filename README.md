# 💰 Controle Financeiro & Gestão de Limites

Aplicação web full-stack para controle financeiro pessoal desenvolvida com **PHP 8**, **PostgreSQL (PDO)**, **HTML5**, **CSS3** e **JavaScript (ES6+)** com **Chart.js**. Permite gerenciar receitas e provisões, despesas parceladas e recorrentes, limites e faturas de cartões de crédito, saldos por tipo de conta e transporte de saldo mês a mês ao longo de 13 meses, com isolamento completo de dados por usuário.

---

## ✨ Funcionalidades Principais

### 🔐 Autenticação e Isolamento Multi-Usuário
* Tela de login com modal animado para cadastro de novos usuários.
* Senhas protegidas com `password_hash` / `password_verify` e controle de sessão (`auth.php`).
* Isolamento por `usuario_id` em todas as consultas, garantindo que cada usuário acesse apenas seus próprios dados.
* Atualização de login e senha pelo painel (`alterar_credenciais.php`).

### 📊 Painel Executivo (KPIs)
* **Saldo Contas Correntes:** soma operacional das contas ativas do tipo `Conta Corrente`.
* **Investimentos (CDB):** saldo de contas `CDB` separado como investimento à parte, fora do fluxo operacional de gastos.
* **A Receber no Mês:** total de receitas e provisões previstas (como salário, 13º salário, PLR e férias) para o mês selecionado, com edição direta na tabela.
* **Despesas Totais:** compromissos mensais consolidados (cartões, débitos, boletos e acordos).
* **Saldo p/ Próximo Mês:** cálculo considerando saldo em conta corrente, valores a receber e o que resta a pagar, encadeado mês a mês.

### 🏦 Gestão de Contas Bancárias
* Cadastro (`salvar_conta.php`) e edição (`editar_saldos.php`) de contas classificadas como **Conta Corrente**, **CDB** ou **Poupança**.
* Identificação visual diferenciada para investimentos (`CDB`) e atualização rápida diretamente nos cards.

### 💳 Cartões de Crédito & Parcelamentos
* Cadastro de novos cartões (`salvar_cartao.php`) com limite total, dias de fechamento e vencimento e cor de identificação.
* Acompanhamento de limite total, limite comprometido, limite disponível e fatura do mês.
* Geração automática de parcelas com ajuste de centavos na primeira parcela.
* Suporte a despesas recorrentes mensais (`recorrente_fixo`) sem travar o limite futuro inteiro do cartão, além de sinalização de dívidas negociadas / acordos.
* Edição individual ou em lote de parcelas e alternância rápida de status (**A Pagar** / **Paga ✔**).

### 📈 Visualização Gráfica & Projeção (13 Meses)
* Gráfico de barras empilhadas horizontais comparando **Limite Comprometido vs. Disponível** por cartão.
* Gráfico e tabela de projeção para **13 meses** com transporte de saldo mês a mês.

---

## 🗄️ Modelo de Dados (ERD)

![Diagrama ERD do Banco de Dados](Diagrama_ERD.png)

Principais entidades e relacionamentos no schema `public`:
* **`usuarios`:** cadastro e autenticação (`id`, `nome`, `login`, `senha_hash`, `ativo`), isolando os registros por `usuario_id`.
* **`contas_bancarias`:** contas do usuário (`id`, `nome`, `saldo_atual`, `ativo`, `tipo_conta`, `usuario_id`).
* **`cartoes`:** cartões de crédito (`id`, `nome`, `limite_total`, `dia_fechamento`, `dia_vencimento`, `cor_hex`, `ativo`, `usuario_id`).
* **`categorias`:** classificação de lançamentos (`id`, `nome`, `natureza`).
* **`lancamentos_mestres`:** lançamento base (`id`, `descricao`, `categoria_id`, `cartao_id`, `conta_pagamento_id`, `data_compra`, `valor_total`, `total_parcelas`, `recorrente_fixo`, `is_divida_negociada`, `usuario_id`).
* **`parcelas_mensais`:** parcelas e meses de referência (`id`, `mestre_id`, `numero_parcela`, `mes_referencia`, `data_vencimento`, `valor_parcela`, `pago`, `data_pagamento`)[cite: 11].

---

## 🛠️ Tecnologias Utilizadas

| Camada | Tecnologia |
| :--- | :--- |
| **Back-end** | PHP 8.x (`PDO` com Prepared Statements e `sslmode=require`) |
| **Banco de Dados** | PostgreSQL 14+ (local via pgAdmin 4 e hospedado no Render) |
| **Front-end** | HTML5, CSS3 (Dark Theme / Glassmorphism), JavaScript ES6+ (`Fetch API`) |
| **Gráficos & Deploy** | Chart.js, Docker e Render Web Service |

---

## 📂 Estrutura do Projeto

```text
ControleFinanceiro/
├── index.php                # Dashboard principal e modais interativos
├── login.php                # Autenticação e modal de cadastro de usuários
├── logout.php               # Encerramento de sessão
├── auth.php                 # Middleware de proteção de rotas e sessão
├── connect_db.php           # Conexão PDO com PostgreSQL (SSL)
├── dashboard_dados.php      # API JSON com KPIs, gráficos, contas, cartões e projeção
├── salvar_lancamento.php    # Criação de receitas, provisões, despesas parceladas e recorrentes
├── buscar_lancamento.php    # Consulta de dados de uma parcela para edição
├── editar_lancamento.php    # Edição individual ou em lote de parcelas
├── pagar_parcela.php        # Alternância de status de pagamento
├── salvar_conta.php         # Cadastro de novas contas bancárias
├── salvar_cartao.php        # Cadastro de novos cartões de crédito
├── editar_saldos.php        # Atualização de limites de cartões e saldos/tipos de contas
├── alterar_credenciais.php  # Alteração de login e senha do usuário autenticado
├── app.js                   # Lógica de interface, requisições assíncronas e gráficos
├── style.css                # Estilização responsiva em tema escuro
├── Diagrama_ERD.png         # Diagrama entidade-relacionamento exportado do pgAdmin 4
└── Dockerfile               # Build e execução do serviço PHP/Apache no Render
🚀 Como Executar Localmente
Pré-requisitos
Servidor local com PHP 8+ (ex.: XAMPP) e extensão pdo_pgsql habilitada no php.ini.

PostgreSQL 14+ e pgAdmin 4.

Configuração do Banco de Dados
Crie um banco de dados no PostgreSQL (ex.: controle_financeiro).

Crie as tabelas (usuarios, contas_bancarias, cartoes, categorias, lancamentos_mestres e parcelas_mensais) com suporte a usuario_id, tipo_conta e recorrente_fixo.

Configuração da Conexão e Execução
Ajuste os parâmetros de conexão (host, port, dbname, user, password) no arquivo connect_db.php.

Coloque a pasta ControleFinanceiro no diretório htdocs do XAMPP (ou sirva via PHP/Apache).

Acesse http://localhost/ControleFinanceiro/login.php no navegador.

☁️ Deploy no Render (Docker + PostgreSQL)
Configure as variáveis de ambiente (DB_HOST, DB_PORT, DB_NAME, DB_USER, DB_PASS) no Web Service do Render.

Ao restaurar um backup do banco local no PostgreSQL do Render via pgAdmin 4, limpe o schema public previamente (DROP SCHEMA IF EXISTS public CASCADE; CREATE SCHEMA public;) sem forçar OWNER ou TABLESPACE incompatíveis com o ambiente.

Envie as alterações para o GitHub para disparar o build automático via Dockerfile.

🔒 Boas Práticas Aplicadas
Uso de Prepared Statements (PDO) em todas as consultas SQL contra SQL Injection.

Transações atômicas (beginTransaction / commit / rollBack) na criação e edição de lançamentos e parcelas.

Escapamento de saída HTML (htmlspecialchars) e regeneração de ID de sessão (session_regenerate_id) no login.

Transações atômicas (beginTransaction / commit / rollBack) na criação e edição de lançamentos e parcelas.

Escapamento de saída HTML (htmlspecialchars) e regeneração de ID de sessão (session_regenerate_id) no login.



