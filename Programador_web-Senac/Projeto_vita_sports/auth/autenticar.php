<?php
session_start();

require_once __DIR__ . '/../config/conexao.php';

// O endpoint de autenticação só aceita requisições POST.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../login.php');
    exit;
}

$email = trim($_POST['email'] ?? '');
$senha = $_POST['senha'] ?? '';

if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $senha === '') {
    error_log("[LOGIN] Falha: E-mail inválido ou senha vazia. E-mail fornecido: '$email'");
    header('Location: ../login.php?erro=1');
    exit;
}

// Busca o usuário e o hash da senha armazenado no banco.
$sql = 'SELECT id, nome, senha, tipo_usuario
        FROM usuarios
        WHERE email = :email
        LIMIT 1';

$stmt = $pdo->prepare($sql);
$stmt->execute([':email' => $email]);
$usuario = $stmt->fetch();

if (!$usuario) {
    error_log("[LOGIN] Falha: Nenhum usuário encontrado com o e-mail: '$email'");
    header('Location: ../login.php?erro=1');
    exit;
}

// A senha digitada é verificada contra o hash salvo no cadastro.
$senhaValida = false;
$senhaLimpa = trim($senha);

if (password_verify($senha, $usuario['senha']) || password_verify($senhaLimpa, $usuario['senha'])) {
    $senhaValida = true;
    if (password_needs_rehash($usuario['senha'], PASSWORD_DEFAULT)) {
        $novoHash = password_hash($senha, PASSWORD_DEFAULT);
        $up = $pdo->prepare('UPDATE usuarios SET senha = :senha WHERE id = :id');
        $up->execute([':senha' => $novoHash, ':id' => $usuario['id']]);
    }
} elseif ($usuario['senha'] === $senha || $usuario['senha'] === $senhaLimpa) {
    // Caso a senha tenha sido inserida manualmente no banco em texto puro (ex: phpMyAdmin/Workbench)
    $senhaValida = true;
    $novoHash = password_hash($senha, PASSWORD_DEFAULT);
    $up = $pdo->prepare('UPDATE usuarios SET senha = :senha WHERE id = :id');
    $up->execute([':senha' => $novoHash, ':id' => $usuario['id']]);
    error_log("[LOGIN] Aviso: Senha estava salva em texto puro no banco. Foi convertida para hash seguro com sucesso.");
} elseif ($usuario['senha'] === md5($senha) || $usuario['senha'] === sha1($senha)) {
    // Caso tenha sido inserida com MD5/SHA1 no banco
    $senhaValida = true;
    $novoHash = password_hash($senha, PASSWORD_DEFAULT);
    $up = $pdo->prepare('UPDATE usuarios SET senha = :senha WHERE id = :id');
    $up->execute([':senha' => $novoHash, ':id' => $usuario['id']]);
    error_log("[LOGIN] Aviso: Senha em MD5/SHA1 convertida para hash seguro com sucesso.");
} elseif (str_starts_with($usuario['senha'], '$2y$') && strlen($usuario['senha']) < 60) {
    error_log("[LOGIN] Erro crítico: O hash no banco está truncado (" . strlen($usuario['senha']) . " caracteres). A coluna 'senha' na tabela 'usuarios' deve ser VARCHAR(255).");
}

if (!$senhaValida) {
    $tamanhoHash = strlen($usuario['senha']);
    $inicioHash = substr($usuario['senha'], 0, 7);
    error_log("[LOGIN] Falha: Senha incorreta para o e-mail: '$email'. (Hash no banco tem $tamanhoHash caracteres, início: '$inicioHash...')");
    header('Location: ../login.php?erro=1');
    exit;
}

// Aceita somente os dois perfis previstos no sistema.
if (!in_array($usuario['tipo_usuario'], ['admin', 'cliente'], true)) {
    error_log("[LOGIN] Falha: tipo_usuario de usuário inválido ('" . $usuario['tipo_usuario'] . "') para o e-mail: '$email'");
    header('Location: ../login.php?erro=1');
    exit;
}

// Gera um novo ID de sessão após autenticação.
session_regenerate_id(true);

// Os dados de autorização vêm do banco, nunca de campos enviados pelo formulário.
$_SESSION['usuario_id'] = (int) $usuario['id'];
$_SESSION['usuario_nome'] = $usuario['nome'];
$_SESSION['tipo_usuario'] = $usuario['tipo_usuario'];

// Cada perfil recebe seu próprio destino após o login.
if ($usuario['tipo_usuario'] === 'admin') {
    print_r($usuario['tipo_usuario']);
    header('Location: ../admin/painelProdutos.php');
    exit;
}

header('Location: ../index.php');
exit;
