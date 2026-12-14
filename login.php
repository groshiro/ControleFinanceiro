<?php
session_start();
require_once 'connect_db.php';

if (!empty($_SESSION['usuario_id'])) {
    header('Location: index.php');
    exit;
}

$erro = '';
$sucesso = '';
$abaAtiva = ($_POST['acao'] ?? '') === 'cadastrar' ? 'cadastrar' : 'entrar';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $acao = $_POST['acao'] ?? 'entrar';

    if ($acao === 'entrar') {
        $login = trim($_POST['login'] ?? '');
        $senha = (string)($_POST['senha'] ?? '');

        if ($login === '' || $senha === '') {
            $erro = 'Preencha o usuário e a senha.';
        } else {
            $stmt = $pdo->prepare("SELECT id, nome, login, senha_hash, ativo FROM usuarios WHERE login = :login LIMIT 1");
            $stmt->execute([':login' => $login]);
            $usuario = $stmt->fetch();

            $senhaOk = false;
            if ($usuario && ($usuario['ativo'] ?? true)) {
                $hash = (string)($usuario['senha_hash'] ?? '');
                $senhaOk = password_verify($senha, $hash) || ($hash !== '' && hash_equals($hash, $senha));
            }

            if ($senhaOk) {
                session_regenerate_id(true);
                $_SESSION['usuario_id']    = (int)$usuario['id'];
                $_SESSION['usuario_nome']  = $usuario['nome'] ?: $usuario['login'];
                $_SESSION['usuario_login'] = $usuario['login'];
                header('Location: index.php');
                exit;
            } else {
                $erro = 'Usuário ou senha inválidos.';
            }
        }
    } elseif ($acao === 'cadastrar') {
        $nome  = trim($_POST['nome'] ?? '');
        $login = trim($_POST['novo_login'] ?? '');
        $senha = (string)($_POST['nova_senha'] ?? '');
        $conf  = (string)($_POST['confirma_senha'] ?? '');

        if ($nome === '' || $login === '' || $senha === '') {
            $erro = 'Preencha nome, usuário e senha para criar a conta.';
        } elseif ($senha !== $conf) {
            $erro = 'A senha e a confirmação não coincidem.';
        } elseif (strlen($senha) < 6) {
            $erro = 'A senha deve ter pelo menos 6 caracteres.';
        } else {
            $stmtCheck = $pdo->prepare("SELECT id FROM usuarios WHERE login = :login LIMIT 1");
            $stmtCheck->execute([':login' => $login]);

            if ($stmtCheck->fetchColumn()) {
                $erro = 'Esse usuário já está cadastrado.';
            } else {
                $hashNovo = password_hash($senha, PASSWORD_DEFAULT);
                $stmtIns = $pdo->prepare("
                    INSERT INTO usuarios (nome, login, senha_hash, ativo)
                    VALUES (:nome, :login, :senha_hash, TRUE)
                    RETURNING id
                ");
                $stmtIns->execute([
                    ':nome'       => $nome,
                    ':login'      => $login,
                    ':senha_hash' => $hashNovo
                ]);
                $novoId = (int)$stmtIns->fetchColumn();

                session_regenerate_id(true);
                $_SESSION['usuario_id']    = $novoId;
                $_SESSION['usuario_nome']  = $nome;
                $_SESSION['usuario_login'] = $login;
                header('Location: index.php');
                exit;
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
    <title>Controle Financeiro — Acesso</title>
    <style>
        :root {
            --card-bg: rgba(24, 28, 38, 0.92);
            --border: rgba(255, 255, 255, 0.11);
            --text: #f8fafc;
            --muted: #94a3b8;
            --blue: #0066ff;
            --blue-bright: #1a75ff;
            --emerald: #10b981;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
        }

        body {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            color: var(--text);
            background:
                radial-gradient(circle at 12% 25%, rgba(14, 165, 233, 0.28), transparent 36%),
                radial-gradient(circle at 88% 72%, rgba(220, 38, 38, 0.32), transparent 38%),
                linear-gradient(145deg, #0b1120, #111827 55%, #19131c);
        }

        .circulo-card {
            width: 650px;
            height: 650px;
            border-radius: 50%;
            background: var(--card-bg);
            border: 1px solid var(--border);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            box-shadow: 0 30px 80px rgba(0, 0, 0, 0.65), inset 0 1px 0 rgba(255, 255, 255, 0.08);
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 44px 115px;
            transition: height 0.25s ease, padding 0.25s ease;
        }

        .circulo-card.modo-cadastro {
            width: 710px;
            height: 710px;
            padding: 46px 110px;
        }

        .status-pill {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 5px 14px;
            border-radius: 999px;
            font-size: 0.72rem;
            font-weight: 700;
            letter-spacing: 0.04em;
            text-transform: uppercase;
            color: #6ee7b7;
            background: rgba(16, 185, 129, 0.12);
            border: 1px solid rgba(16, 185, 129, 0.35);
            margin-bottom: 10px;
        }

        .status-dot {
            width: 6px;
            height: 6px;
            border-radius: 50%;
            background: var(--emerald);
        }

        .titulo-box {
            text-align: center;
            margin-bottom: 14px;
        }

        .titulo-box h1 {
            font-size: 1.55rem;
            font-weight: 800;
            letter-spacing: -0.02em;
        }

        .titulo-box p {
            font-size: 0.82rem;
            color: var(--muted);
            margin-top: 3px;
        }

        .switch-abas {
            width: 100%;
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 6px;
            padding: 5px;
            border-radius: 999px;
            background: rgba(9, 12, 20, 0.85);
            border: 1px solid var(--border);
            margin-bottom: 14px;
        }

        .switch-btn {
            border: 0;
            background: transparent;
            color: var(--muted);
            padding: 9px 12px;
            border-radius: 999px;
            font-size: 0.84rem;
            font-weight: 700;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            transition: all 0.2s ease;
        }

        .switch-btn.ativo {
            background: linear-gradient(180deg, var(--blue-bright), var(--blue));
            color: #fff;
            box-shadow: 0 0 22px rgba(0, 102, 255, 0.55);
        }

        .form-area {
            width: 100%;
            display: none;
            flex-direction: column;
            gap: 10px;
        }

        .form-area.ativo {
            display: flex;
        }

        .grupo {
            display: flex;
            flex-direction: column;
            gap: 4px;
        }

        .grupo label {
            font-size: 0.78rem;
            font-weight: 700;
            color: #e2e8f0;
            padding-left: 8px;
        }

        .input-box {
            position: relative;
            display: flex;
            align-items: center;
        }

        .input-icon {
            position: absolute;
            left: 15px;
            color: #64748b;
            font-size: 0.9rem;
            pointer-events: none;
        }

        .input-campo {
            width: 100%;
            padding: 10px 42px 10px 38px;
            border-radius: 999px;
            border: 1px solid rgba(255, 255, 255, 0.14);
            background: rgba(38, 42, 54, 0.9);
            color: var(--text);
            font-size: 0.88rem;
            outline: none;
            transition: border-color 0.2s ease, box-shadow 0.2s ease;
        }

        .input-campo:focus {
            border-color: var(--blue-bright);
            box-shadow: 0 0 0 3px rgba(0, 102, 255, 0.25);
        }

        .btn-olho {
            position: absolute;
            right: 13px;
            background: none;
            border: 0;
            color: #94a3b8;
            cursor: pointer;
            font-size: 0.88rem;
            padding: 2px;
        }

        .btn-entrar {
            margin-top: 4px;
            width: 100%;
            padding: 12px 18px;
            border: 0;
            border-radius: 999px;
            background: linear-gradient(180deg, var(--blue-bright), var(--blue));
            color: #fff;
            font-size: 0.92rem;
            font-weight: 700;
            cursor: pointer;
            box-shadow: 0 8px 26px rgba(0, 102, 255, 0.5);
            transition: transform 0.15s ease, filter 0.2s ease;
        }

        .btn-entrar:hover {
            filter: brightness(1.07);
            transform: translateY(-1px);
        }

        .rodape-link {
            margin-top: 12px;
            padding-top: 10px;
            width: 78%;
            border-top: 1px solid rgba(255, 255, 255, 0.08);
            text-align: center;
            font-size: 0.78rem;
            color: var(--muted);
        }

        .rodape-link button {
            background: none;
            border: 0;
            color: #38bdf8;
            font-weight: 600;
            cursor: pointer;
            font-size: 0.78rem;
        }

        .msg-erro {
            width: 100%;
            padding: 7px 14px;
            border-radius: 999px;
            background: rgba(239, 68, 68, 0.18);
            border: 1px solid rgba(239, 68, 68, 0.4);
            color: #fca5a5;
            font-size: 0.78rem;
            text-align: center;
            margin-bottom: 10px;
        }

        @media (max-width: 740px) {
            .circulo-card,
            .circulo-card.modo-cadastro {
                width: 100%;
                max-width: 440px;
                height: auto;
                min-height: 440px;
                border-radius: 36px;
                padding: 32px 24px;
            }
        }
    </style>
</head>
<body>
    <div id="cardCirculo" class="circulo-card <?= $abaAtiva === 'cadastrar' ? 'modo-cadastro' : '' ?>">
        <div class="status-pill">
            <span class="status-dot"></span>
            Acesso Seguro
        </div>

        <div class="titulo-box">
            <h1>Controle Financeiro</h1>
            <p>Gestão de Saldos, Cartões &amp; Projeções</p>
        </div>

        <div class="switch-abas">
            <button type="button" id="btnTabEntrar" class="switch-btn <?= $abaAtiva === 'entrar' ? 'ativo' : '' ?>" onclick="alternarAba('entrar')">
                <span>&#8618;</span> Acessar Conta
            </button>
            <button type="button" id="btnTabCadastrar" class="switch-btn <?= $abaAtiva === 'cadastrar' ? 'ativo' : '' ?>" onclick="alternarAba('cadastrar')">
                <span>+</span> Criar Conta
            </button>
        </div>

        <?php if ($erro !== ''): ?>
            <div class="msg-erro"><?= htmlspecialchars($erro) ?></div>
        <?php endif; ?>

        <!-- ABA ENTRAR -->
        <form id="formLogin" method="POST" class="form-area <?= $abaAtiva === 'entrar' ? 'ativo' : '' ?>">
            <input type="hidden" name="acao" value="entrar">

            <div class="grupo">
                <label for="login">Usuário</label>
                <div class="input-box">
                    <span class="input-icon">&#128100;</span>
                    <input type="text" id="login" name="login" class="input-campo" placeholder="Digite seu login" required autofocus>
                </div>
            </div>

            <div class="grupo">
                <label for="senha">Senha</label>
                <div class="input-box">
                    <span class="input-icon">&#128274;</span>
                    <input type="password" id="senha" name="senha" class="input-campo" placeholder="••••••••" required>
                    <button type="button" class="btn-olho" onclick="toggleSenha('senha', this)" title="Mostrar/ocultar senha">&#128065;</button>
                </div>
            </div>

            <button type="submit" class="btn-entrar">Entrar &#128682;</button>
        </form>

        <!-- ABA CRIAR CONTA -->
        <form id="formCadastro" method="POST" class="form-area <?= $abaAtiva === 'cadastrar' ? 'ativo' : '' ?>">
            <input type="hidden" name="acao" value="cadastrar">

            <div class="grupo">
                <label for="nome">Nome</label>
                <div class="input-box">
                    <span class="input-icon">&#9998;</span>
                    <input type="text" id="nome" name="nome" class="input-campo" placeholder="Seu nome" required>
                </div>
            </div>

            <div class="grupo">
                <label for="novo_login">Usuário</label>
                <div class="input-box">
                    <span class="input-icon">&#128100;</span>
                    <input type="text" id="novo_login" name="novo_login" class="input-campo" placeholder="Escolha um login" required>
                </div>
            </div>

            <div class="grupo">
                <label for="nova_senha">Senha</label>
                <div class="input-box">
                    <span class="input-icon">&#128274;</span>
                    <input type="password" id="nova_senha" name="nova_senha" class="input-campo" placeholder="Mínimo 6 caracteres" required>
                    <button type="button" class="btn-olho" onclick="toggleSenha('nova_senha', this)" title="Mostrar/ocultar senha">&#128065;</button>
                </div>
            </div>

            <div class="grupo">
                <label for="confirma_senha">Confirmar Senha</label>
                <div class="input-box">
                    <span class="input-icon">&#128274;</span>
                    <input type="password" id="confirma_senha" name="confirma_senha" class="input-campo" placeholder="Repita a senha" required>
                </div>
            </div>

            <button type="submit" class="btn-entrar">Criar Conta</button>
        </form>

        <div class="rodape-link">
            <span id="textoRodape">Ainda não tem conta?</span>
            <button type="button" id="btnRodapeAcao" onclick="alternarAba('<?= $abaAtiva === 'entrar' ? 'cadastrar' : 'entrar' ?>')">
                <?= $abaAtiva === 'entrar' ? 'Criar Conta' : 'Acessar Conta' ?>
            </button>
        </div>
    </div>

    <script>
        function alternarAba(aba) {
            const isEntrar = aba === 'entrar';
            const card = document.getElementById('cardCirculo');

            card.classList.toggle('modo-cadastro', !isEntrar);
            document.getElementById('btnTabEntrar').classList.toggle('ativo', isEntrar);
            document.getElementById('btnTabCadastrar').classList.toggle('ativo', !isEntrar);
            document.getElementById('formLogin').classList.toggle('ativo', isEntrar);
            document.getElementById('formCadastro').classList.toggle('ativo', !isEntrar);

            document.getElementById('textoRodape').textContent = isEntrar ? 'Ainda não tem conta?' : 'Já possui cadastro?';
            const btnRodape = document.getElementById('btnRodapeAcao');
            btnRodape.textContent = isEntrar ? 'Criar Conta' : 'Acessar Conta';
            btnRodape.setAttribute('onclick', `alternarAba('${isEntrar ? 'cadastrar' : 'entrar'}')`);
        }

        function toggleSenha(idCampo, btn) {
            const input = document.getElementById(idCampo);
            if (!input) return;
            input.type = input.type === 'password' ? 'text' : 'password';
            btn.style.color = input.type === 'text' ? '#f8fafc' : '#94a3b8';
        }
    </script>
</body>
</html>
