<?php

// Começa a sessão
session_start();

// Limpa as variaveis da sessão
$_SESSION = [];

// Verifica se a sessão possui cookies e se está ativa
// Ini_get: Faz a leitura da configuração da sessão
if (ini_get("session.use_cookies")) {
    // Recupera as informações de sessão para dentro da variavel -> $params
    $params = session_get_cookie_params();
    // Tudo que está dentro do $params é informação da sessão
    setcookie(
        // Recupera o nome do cookie da sessão
        session_name(),

        // Define o valor do cookie como vazio
        "",

        // Define um tempo de epiração
        time() - 42000,

        // Caminho do site em que o cookie funciona
        $params["path"],

        // Dominio associado ao cookie
        $params["domain"],

        // Define se o cookie pode ser enviado somente por https
        $params["secure"],

        // Impede que o JS acesse diretamente o cookie
        $params["httponly"]

    );
}

// destroi a sessão do servidor
session_destroy();

//Redireciona para a pagina inicial
header("Location: ../index.php");
exit;
