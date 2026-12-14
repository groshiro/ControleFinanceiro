# 💰 Controle Financeiro & Gestão de Limites

Sistema web full-stack de controle financeiro pessoal desenvolvido com **PHP 8**, **PostgreSQL (PDO)**, **HTML5**, **CSS3** e **JavaScript (ES6 + Chart.js)**. A aplicação permite gerenciar receitas, despesas parceladas e recorrentes, limites e faturas de cartões de crédito, saldos em múltiplas contas bancárias e projeções financeiras de 13 meses com isolamento completo de dados por usuário.

---

## ✨ Funcionalidades Principais

- **Autenticação e Isolamento Multi-Usuário:**
  - Tela de login modernizada com modal animado para cadastro independente de novos usuários.
  - Senhas protegidas com `password_hash` / `password_verify` e controle de sessão (`auth.php`).
  - Isolamento total dos dados (`usuario_id`) garantindo que cada usuário visualize e gerencie apenas suas próprias contas, cartões e lançamentos.

- **Painel Executivo (KPIs em Tempo Real):**
  - **Saldo em Bancos:** soma consolidada das contas bancárias ativas.
  - **A Receber no Mês:** total de entradas previstas para o mês de referência.
  - **Despesas Totais:** compromissos mensais consolidados (cartões, boletos, débitos e acordos).
  - **Valor Disponível:** cálculo automático de liquidez líquida (`Saldo em Bancos + A Receber - Despesas Totais`).

- **Gestão de Contas Bancárias:**
  - Cadastro e edição de contas com classificação por tipo (**Conta Corrente**, **CDB** e **Poupança**).
  - Atualização rápida de nome, modalidade e saldo diretamente pelos cards do dashboard.

- **Controle de Cartões de Crédito & Parcelamentos:**
  - Acompanhamento de **limite total**, **limite comprometido**, **limite disponível** e **fatura do mês**.
  - Cálculo automático do mês de vencimento da fatura com base no dia de fechamento e vencimento de cada cartão.
  - Geração automática de parcelas com ajuste preciso de centavos na primeira parcela.
  - Suporte a **despesas recorrentes mensais** e sinalização de **dívidas negociadas / acordos**.
  - Edição individual ou em lote (aplicando alterações de valor a todas as parcelas de um lançamento) e alternância rápida de status (`A Pagar` / `Paga`).

- **Visualização Gráfica e Projeção Futura:**
  - Gráfico de barras empilhadas horizontais comparando **Limite Comprometido vs. Disponível** por cartão.
  - Gráfico de **Projeção de Compromissos para os próximos 13 meses**, auxiliando no planejamento de médio e longo prazo.

---

## 🛠️ Tecnologias Utilizadas

- **Back-end:** PHP 8.x (PDO com Prepared Statements)
- **Banco de Dados:** PostgreSQL (local e compatível com Render PostgreSQL)
- **Front-end:** HTML5, CSS3 (Dark Theme / Glassmorphism), JavaScript ES6+ (Fetch API)
- **Gráficos:** [Chart.js](https://www.chartjs.org/)

---

## 📂 Estrutura do Projeto

```text
ControleFinanceiro/
├── index.php               # Dashboard principal e modais interativos
├── login.php               # Autenticação e modal de cadastro de usuários
├── logout.php              # Encerramento de sessão
├── auth.php                # Middleware de proteção de rotas e sessão
├── connect_db.php          # Conexão PDO com PostgreSQL
├── dashboard_dados.php     # API JSON com KPIs, gráficos, contas, cartões e lançamentos
├── salvar_lancamento.php   # Criação de receitas, despesas parceladas e recorrentes
├── editar_lancamento.php   # Edição individual ou em lote de parcelas
├── buscar_lancamento.php   # Consulta de dados de uma parcela para edição
├── pagar_parcela.php       # Alternância de status de pagamento
├── salvar_conta.php        # Cadastro de novas contas bancárias
├── editar_saldos.php       # Atualização de limites de cartões e saldos/tipos de contas
├── app.js                  # Lógica de interface, requisições assíncronas e gráficos
└── style.css               # Estilização responsiva em tema escuro
🚀 Como Executar Localmente
Pré-requisitos:

Servidor local com PHP 8+ (ex.: XAMPP) e extensão pdo_pgsql habilitada no php.ini.

PostgreSQL 14+ e pgAdmin 4.

Configuração do Banco de Dados:

Crie um banco de dados chamado controle_financeiro no PostgreSQL.

Crie as tabelas (usuarios, contas_bancarias, cartoes, categorias, lancamentos_mestres e parcelas_mensais) com suporte a usuario_id e tipo_conta.

Configuração da Conexão:

Ajuste as credenciais de acesso (host, port, dbname, user, password) no arquivo connect_db.php.

Execução:

Coloque a pasta ControleFinanceiro no diretório htdocs do XAMPP.

Inicie o Apache e acesse http://localhost/ControleFinanceiro/login.php.

🔒 Boas Práticas Aplicadas
Uso de Prepared Statements (PDO) em todas as consultas SQL para prevenção contra SQL Injection.

Transações atômicas (beginTransaction / commit / rollBack) no lançamento e edição de parcelas.

Escapamento de saída HTML (htmlspecialchars) e regeneração de ID de sessão (session_regenerate_id) no login.
