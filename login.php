<?php
session_start();
require_once 'connect_db.php';

if (!empty($_SESSION['usuario_id'])) {
    header('Location: index.php');
    exit;
}

$erro = '';
$sucesso = '';
$modoCadastro = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $acao = $_POST['acao'] ?? 'login';

    if ($acao === 'login') {
        $login = trim($_POST['login'] ?? '');
        $senha = $_POST['senha'] ?? '';

        if ($login === '' || $senha === '') {
            $erro = 'Preencha usuário e senha.';
        } else {
            $stmt = $pdo->prepare("SELECT id, nome, senha_hash FROM usuarios WHERE login = :login AND ativo = TRUE");
            $stmt->execute([':login' => $login]);
            $user = $stmt->fetch();

            if ($user && password_verify($senha, $user['senha_hash'])) {
                session_regenerate_id(true);
                $_SESSION['usuario_id'] = $user['id'];
                $_SESSION['usuario_nome'] = $user['nome'];
                header('Location: index.php');
                exit;
            } else {
                $erro = 'Usuário ou senha inválidos.';
            }
        }
    } elseif ($acao === 'cadastrar') {
        $modoCadastro = true;
        $nome  = trim($_POST['novo_nome'] ?? '');
        $login = trim($_POST['novo_login'] ?? '');
        $senha = $_POST['nova_senha'] ?? '';

        if ($nome === '' || $login === '' || $senha === '') {
            $erro = 'Preencha nome, usuário e senha para criar o login.';
        } elseif (strlen($senha) < 4) {
            $erro = 'A senha deve ter pelo menos 4 caracteres.';
        } else {
            try {
                $stmtCheck = $pdo->prepare("SELECT id FROM usuarios WHERE login = :login");
                $stmtCheck->execute([':login' => $login]);

                if ($stmtCheck->fetch()) {
                    $erro = 'Esse usuário de login já existe. Escolha outro.';
                } else {
                    $hash = password_hash($senha, PASSWORD_DEFAULT);
                    $stmtIns = $pdo->prepare("
                        INSERT INTO usuarios (nome, login, senha_hash, ativo)
                        VALUES (:nome, :login, :hash, TRUE)
                    ");
                    $stmtIns->execute([
                        ':nome'  => $nome,
                        ':login' => $login,
                        ':hash'  => $hash
                    ]);

                    $sucesso = "Login '{$login}' criado com sucesso! Agora você já pode entrar.";
                    $modoCadastro = false;
                }
            } catch (PDOException $e) {
                $erro = 'Erro ao criar login no banco: ' . $e->getMessage();
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Acesso - Controle Financeiro</title>
    <link rel="stylesheet" href="style.css">
    <style>
        * {
            box-sizing: border-box;
        }

        body {
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            margin: 0;
            padding: 20px;
            overflow: hidden;
            position: relative;
            background: #070d1a;
            color: #f8fafc;
            font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
        }

        /* Orbes animados de fundo */
        .orb {
            position: fixed;
            border-radius: 50%;
            filter: blur(70px);
            pointer-events: none;
            z-index: 0;
        }

        .orb-1 {
            width: 360px;
            height: 360px;
            background: rgba(59, 130, 246, 0.28);
            top: -80px;
            left: -80px;
            animation: driftOne 12s ease-in-out infinite alternate;
        }

        .orb-2 {
            width: 340px;
            height: 340px;
            background: rgba(16, 185, 129, 0.22);
            bottom: -90px;
            right: -70px;
            animation: driftTwo 14s ease-in-out infinite alternate;
        }

        .orb-3 {
            width: 240px;
            height: 240px;
            background: rgba(99, 102, 241, 0.2);
            top: 55%;
            left: 55%;
            animation: driftThree 10s ease-in-out infinite alternate;
        }

        @keyframes driftOne {
            0% { transform: translate(0, 0) scale(1); }
            100% { transform: translate(70px, 55px) scale(1.18); }
        }

        @keyframes driftTwo {
            0% { transform: translate(0, 0) scale(1); }
            100% { transform: translate(-65px, -50px) scale(1.15); }
        }

        @keyframes driftThree {
            0% { transform: translate(-50%, -50%) scale(0.95); }
            100% { transform: translate(-30%, -65%) scale(1.2); }
        }

        @keyframes modalEntrance {
            0% {
                opacity: 0;
                transform: translateY(28px) scale(0.92);
            }
            70% {
                opacity: 1;
                transform: translateY(-4px) scale(1.01);
            }
            100% {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
        }

        @keyframes pulseBorder {
            0%, 100% {
                box-shadow: 0 25px 65px rgba(0, 0, 0, 0.65), 0 0 0 1px rgba(96, 165, 250, 0.25);
            }
            50% {
                box-shadow: 0 28px 75px rgba(0, 0, 0, 0.72), 0 0 28px rgba(59, 130, 246, 0.22);
            }
        }

        @keyframes popSheet {
            0% {
                opacity: 0;
                transform: translateY(22px) scale(0.9);
            }
            100% {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
        }

        .login-stage {
            position: relative;
            z-index: 1;
            width: 100%;
            max-width: 410px;
            animation: modalEntrance 0.65s cubic-bezier(0.22, 1, 0.36, 1) both;
        }

        /* Modal principal bem arredondado */
        .round-login-modal {
            background: rgba(18, 28, 48, 0.86);
            backdrop-filter: blur(18px);
            -webkit-backdrop-filter: blur(18px);
            border: 1px solid rgba(148, 163, 184, 0.22);
            border-radius: 32px;
            padding: 32px 28px 28px;
            animation: pulseBorder 5s ease-in-out infinite;
            transition: transform 0.3s cubic-bezier(0.22, 1, 0.36, 1);
        }

        .round-login-modal:hover {
            transform: translateY(-3px);
        }

        .modal-brand {
            text-align: center;
            margin-bottom: 24px;
        }

        .status-pill {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 6px 14px;
            border-radius: 999px;
            font-size: 0.75rem;
            font-weight: 600;
            color: #6ee7b7;
            background: rgba(16, 185, 129, 0.14);
            border: 1px solid rgba(16, 185, 129, 0.35);
            margin-bottom: 12px;
        }

        .status-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: #10b981;
            box-shadow: 0 0 10px #10b981;
            animation: blinkDot 2s infinite;
        }

        @keyframes blinkDot {
            0%, 100% { opacity: 1; transform: scale(1); }
            50% { opacity: 0.45; transform: scale(0.8); }
        }

        .modal-brand h1 {
            margin: 0 0 6px;
            font-size: 1.55rem;
            font-weight: 700;
            letter-spacing: -0.02em;
            color: #f8fafc;
        }

        .modal-brand p {
            margin: 0;
            font-size: 0.85rem;
            color: #94a3b8;
        }

        .round-form {
            display: flex;
            flex-direction: column;
            gap: 15px;
        }

        .field-group {
            display: flex;
            flex-direction: column;
            gap: 6px;
        }

        .field-group label {
            font-size: 0.8rem;
            font-weight: 500;
            color: #cbd5e1;
            padding-left: 6px;
        }

        .round-input {
            width: 100%;
            padding: 12px 18px;
            border-radius: 999px;
            border: 1px solid rgba(148, 163, 184, 0.25);
            background: rgba(9, 15, 29, 0.85) !important;
            color: #f8fafc !important;
            font-size: 0.92rem;
            transition: all 0.22s ease;
        }

        .round-input::placeholder {
            color: #64748b;
        }

        .round-input:focus {
            outline: none;
            border-color: #3b82f6;
            background: rgba(12, 20, 38, 0.98) !important;
            box-shadow: 0 0 0 4px rgba(59, 130, 246, 0.22);
            transform: scale(1.01);
        }

        /* Remove fundo branco do autofill */
        .round-input:-webkit-autofill,
        .round-input:-webkit-autofill:hover,
        .round-input:-webkit-autofill:focus,
        .round-input:-webkit-autofill:active {
            -webkit-text-fill-color: #f8fafc !important;
            -webkit-box-shadow: 0 0 0 1000px #090f1d inset !important;
            border: 1px solid rgba(59, 130, 246, 0.45) !important;
            transition: background-color 9999s ease-in-out 0s;
        }

        .btn-pill-primary {
            width: 100%;
            padding: 12px 20px;
            margin-top: 4px;
            border-radius: 999px;
            border: none;
            background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);
            color: #ffffff;
            font-size: 0.95rem;
            font-weight: 700;
            cursor: pointer;
            box-shadow: 0 10px 24px rgba(37, 99, 235, 0.4);
            transition: all 0.22s cubic-bezier(0.22, 1, 0.36, 1);
        }

        .btn-pill-primary:hover {
            transform: translateY(-2px) scale(1.01);
            box-shadow: 0 14px 28px rgba(37, 99, 235, 0.55);
            filter: brightness(1.08);
        }

        .btn-pill-primary:active {
            transform: translateY(0) scale(0.98);
        }

        .modal-divider {
            margin: 18px 0 14px;
            height: 1px;
            background: linear-gradient(90deg, transparent, rgba(148, 163, 184, 0.28), transparent);
        }

        .btn-pill-create {
            width: 100%;
            padding: 11px 18px;
            border-radius: 999px;
            border: 1px solid rgba(16, 185, 129, 0.45);
            background: rgba(16, 185, 129, 0.12);
            color: #34d399;
            font-size: 0.88rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.22s cubic-bezier(0.22, 1, 0.36, 1);
        }

        .btn-pill-create:hover {
            background: rgba(16, 185, 129, 0.22);
            border-color: #10b981;
            color: #6ee7b7;
            transform: translateY(-2px);
            box-shadow: 0 10px 22px rgba(16, 185, 129, 0.2);
        }

        .btn-pill-create:active {
            transform: scale(0.98);
        }

        /* Modal redondo de criar novo login */
        .overlay-round {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(3, 7, 18, 0.78);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            align-items: center;
            justify-content: center;
            padding: 20px;
            z-index: 999;
        }

        .overlay-round.aberto {
            display: flex;
        }

        .sheet-round {
            width: 100%;
            max-width: 410px;
            background: rgba(18, 28, 48, 0.95);
            border: 1px solid rgba(16, 185, 129, 0.35);
            border-radius: 32px;
            padding: 28px 26px;
            box-shadow: 0 28px 70px rgba(0, 0, 0, 0.72), 0 0 30px rgba(16, 185, 129, 0.14);
            animation: popSheet 0.35s cubic-bezier(0.22, 1, 0.36, 1);
        }

        .sheet-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 18px;
        }

        .sheet-top h2 {
            margin: 0;
            font-size: 1.15rem;
            color: #34d399;
            padding-left: 4px;
        }

        .btn-round-close {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            border: 1px solid rgba(148, 163, 184, 0.25);
            background: rgba(15, 23, 42, 0.8);
            color: #cbd5e1;
            font-size: 1rem;
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .btn-round-close:hover {
            background: rgba(239, 68, 68, 0.2);
            border-color: #ef4444;
            color: #fca5a5;
            transform: rotate(90deg);
        }

        .sheet-actions {
            display: grid;
            grid-template-columns: 1fr 1.3fr;
            gap: 10px;
            margin-top: 6px;
        }

        .btn-pill-cancel {
            padding: 11px 16px;
            border-radius: 999px;
            border: 1px solid rgba(148, 163, 184, 0.3);
            background: transparent;
            color: #cbd5e1;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .btn-pill-cancel:hover {
            background: rgba(255, 255, 255, 0.06);
            color: #fff;
        }

        .btn-pill-confirm {
            padding: 11px 16px;
            border-radius: 999px;
            border: none;
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            color: #032218;
            font-weight: 700;
            cursor: pointer;
            box-shadow: 0 10px 22px rgba(16, 185, 129, 0.32);
            transition: all 0.2s ease;
        }

        .btn-pill-confirm:hover {
            filter: brightness(1.08);
            transform: translateY(-1px);
        }

        .msg-box {
            padding: 10px 16px;
            border-radius: 999px;
            font-size: 0.82rem;
            text-align: center;
            margin-bottom: 14px;
            animation: popSheet 0.28s ease;
        }

        .msg-erro {
            background: rgba(239, 68, 68, 0.16);
            border: 1px solid rgba(239, 68, 68, 0.5);
            color: #fca5a5;
        }

        .msg-sucesso {
            background: rgba(16, 185, 129, 0.16);
            border: 1px solid rgba(16, 185, 129, 0.5);
            color: #6ee7b7;
        }
    </style>
</head>
<body>
    <div class="orb orb-1"></div>
    <div class="orb orb-2"></div>
    <div class="orb orb-3"></div>

    <div class="login-stage">
        <div class="round-login-modal">
            <div class="modal-brand">
                <div class="status-pill">
                    <span class="status-dot"></span>
                    Acesso Seguro
                </div>
                <h1>Controle Financeiro</h1>
                <p>Entre na sua conta ou crie um novo login</p>
            </div>

            <?php if ($erro): ?>
                <div class="msg-box msg-erro"><?= htmlspecialchars($erro) ?></div>
            <?php endif; ?>

            <?php if ($sucesso): ?>
                <div class="msg-box msg-sucesso"><?= htmlspecialchars($sucesso) ?></div>
            <?php endif; ?>

            <form method="POST" class="round-form" autocomplete="off">
                <input type="hidden" name="acao" value="login">

                <div class="field-group">
                    <label for="login">Usuário</label>
                    <input type="text" id="login" name="login" class="round-input" placeholder="Ex: admin" required autofocus>
                </div>

                <div class="field-group">
                    <label for="senha">Senha</label>
                    <input type="password" id="senha" name="senha" class="round-input" placeholder="••••••••" required>
                </div>

                <button type="submit" class="btn-pill-primary">Entrar</button>
            </form>

            <div class="modal-divider"></div>

            <button type="button" id="btnAbrirCadastroModal" class="btn-pill-create">
                + Criar novo login
            </button>
        </div>
    </div>

    <!-- MODAL REDONDO E ANIMADO PARA CRIAR NOVO LOGIN -->
    <div id="modalCadastroOverlay" class="overlay-round <?= $modoCadastro ? 'aberto' : '' ?>" role="dialog" aria-modal="true">
        <div class="sheet-round">
            <div class="sheet-top">
                <h2>Criar Novo Login</h2>
                <button type="button" id="btnFecharCadastroX" class="btn-round-close" title="Fechar">✕</button>
            </div>

            <form method="POST" class="round-form" autocomplete="off">
                <input type="hidden" name="acao" value="cadastrar">

                <div class="field-group">
                    <label for="novo_nome">Seu Nome</label>
                    <input type="text" id="novo_nome" name="novo_nome" class="round-input" placeholder="Ex: Carlos Silva" required>
                </div>

                <div class="field-group">
                    <label for="novo_login">Novo Usuário (Login)</label>
                    <input type="text" id="novo_login" name="novo_login" class="round-input" placeholder="Ex: carlos.ads" required>
                </div>

                <div class="field-group">
                    <label for="nova_senha">Nova Senha</label>
                    <input type="password" id="nova_senha" name="nova_senha" class="round-input" placeholder="Mínimo 4 caracteres" required>
                </div>

                <div class="sheet-actions">
                    <button type="button" id="btnCancelarCadastro" class="btn-pill-cancel">Cancelar</button>
                    <button type="submit" class="btn-pill-confirm">Cadastrar Login</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        const overlayCadastro = document.getElementById('modalCadastroOverlay');
        const btnAbrirCadastro = document.getElementById('btnAbrirCadastroModal');
        const btnFecharX = document.getElementById('btnFecharCadastroX');
        const btnCancelarCad = document.getElementById('btnCancelarCadastro');

        function abrirCadastro() {
            overlayCadastro.classList.add('aberto');
            setTimeout(() => document.getElementById('novo_nome').focus(), 90);
        }

        function fecharCadastro() {
            overlayCadastro.classList.remove('aberto');
        }

        btnAbrirCadastro.addEventListener('click', abrirCadastro);
        btnFecharX.addEventListener('click', fecharCadastro);
        btnCancelarCad.addEventListener('click', fecharCadastro);

        overlayCadastro.addEventListener('click', (e) => {
            if (e.target === overlayCadastro) {
                fecharCadastro();
            }
        });

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && overlayCadastro.classList.contains('aberto')) {
                fecharCadastro();
            }
        });
    </script>
</body>
</html>
</html>