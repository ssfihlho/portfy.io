<?php

namespace gerador_portfolio\Projeto\DAO;

use PDO;
use PDOException;
use gerador_portfolio\Projeto\Model\Usuario;

class Cadastrar
{
    public function cadastrarUsuario(Usuario $u): bool
    {
        try {
            $conn = Conexao::conectar();
            $sql = "INSERT INTO usuarios (nome, email, telefone, senha) VALUES (:nome, :email, :telefone, :senha)";
            $stmt = $conn->prepare($sql);

            return $stmt->execute([
                ':nome'     => $u->getNome(),
                ':email'    => $u->getEmail(),
                ':telefone' => $u->getTelefone(),
                ':senha'    => $u->getSenha()
            ]);
        } catch (PDOException $erro) {
            die("Erro no banco: " . $erro->getMessage());
        }
    }
}