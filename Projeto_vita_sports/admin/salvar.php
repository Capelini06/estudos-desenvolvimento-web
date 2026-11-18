<?php

session_start();
require_once __DIR__ . "/../config/conexao.php";
require_once __DIR__ . "/../include/funcoes.php";

exigirAdmin();

if($_SERVER["REQUEST_METHOD"] !== "POST"){
    header("Location: produtos.php");
    exit;
}

$id = (int) ($_POST["id"] ?? 0);
$nome = trim($_POST["nome"] ?? "");
$preco = filter_input(INPUT_POST, "preco", FILTER_VALIDATE_FLOAT);
$estoque = filter_input(INPUT_POST, "estoque", FILTER_VALIDATE_INT);

if(
    $nome === "" || $preco === null ||
    $preco = false || $preco<0 ||
    $estoque === false || $estoque === null || $estoque <0){
        exit("Dados inválidos!");
    }

$produto = [
    ":nome" => $nome,
    ":id_categoria" => ($_POST["id_categoria"] ?? "")!=="" ? (int)$_POST["id_categoria"]: null,
    ":preco" => $preco,
    ":estoque" => $estoque,
    ":descricao" => trim($_POST["descricao"] ?? ""),
    ":imagem_url" => trim($_POST["imagem_url"] ?? ""),
    ":tamanho" => trim($_POST["tamanho"] ?? "")
];

if($id){
    $produto[":id"]=$id;
    $sql = "UPDATE produtos SET nome = :nome, id_categoria = :id_categoria, preco = :preco, estoque = :estoque, descricao = :descricao,  imagem_url = :imagem_url, tamanho = :tamanho WHERE id=:id";
} else {
    $sql = "INSERT INTO produtos(nome, id_categoria, preco, estoque, descricao,  imagem_url, tamanho) VALUES (:nome, :id_categoria, :preco, :estoque, :descricao,  :imagem_url, :tamanho)";
}

$banco = $pdo ->prepare($sql);
$banco->execute($produto);
header("Location: painelProdutos.php");
exit;