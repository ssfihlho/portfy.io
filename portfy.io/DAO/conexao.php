<?php

namespace gerador_portfolio\Projeto\DAO;

use mysqli;
use mysqli_sql_exception;

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

class Conexao
{
    public static function conectar(): mysqli
    {
        try {
            $host = 'localhost';
            $user = 'root';
            $pass = '';
            $db   = 'gerador_portfolio';

            $conn = new mysqli($host, $user, $pass, $db);
            $conn->set_charset('utf8mb4');

            return $conn;
            }catch (mysqli_sql_exception $erro) {
            die("Erro na conexão com o banco de dados: " . $erro->getMessage());
        }
    }
}