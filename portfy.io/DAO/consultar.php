<?php

namespace gerador_portfolio\Projeto\DAO;

use PDO;
use PDOException;
use gerador_portfolio\Projeto\Model\Usuario;

class Consultar
{
    public function consultarUsuarioPorEmail(string $email): ?Usuario
    {
        try {
            $conn = Conexao::conectar();
            $sql = "SELECT * FROM usuarios WHERE email = :email LIMIT 1";
            $stmt = $conn->prepare($sql);
            $stmt->execute([':email' => $email]);

            $dados = $stmt->fetch();

            if (!$dados) {
                return null;
            }

            $usuario = new Usuario(
                $dados['nome'],
                $dados['email'],
                $dados['senha'],
                $dados['telefone'] ?? null,
                $dados['endereco'] ?? null,
                $dados['titulo_profissional'] ?? null,
                $dados['biografia'] ?? null,
                $dados['foto_perfil'] ?? null,
                (int) ($dados['plano_id'] ?? 1),
                (int) ($dados['template_id'] ?? 1),
                $dados['cor_personalizada'] ?? '#00b8c8',
                $dados['data_cadastro'] ?? null,
                (int) $dados['id']
            );

            return $usuario;
        } catch (PDOException $erro) {
            return null;
        }
    }
}