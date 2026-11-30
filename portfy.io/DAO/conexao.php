<?php

    namespace gerador_portfolio\Projeto\DAO;
    use PDO;
    use PDOException;

    class Conexao{
        public static function conectar(): PDO{
            try{
                $dsn = "mysql:host=localhost;dbname=gerador_portfolio;charset=utf8mb4";
                $conn = new PDO($dsn, 'root', '',   
                                                    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                                                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);

                if($conn){
                    //Echo "Conectado!";
                    return $conn;
                }else{
                    echo "Conexão Falhou!";
                }

            }
            catch(PDOException $erro){
                die("Erro na conexão: " . $erro->getMessage());
            }
        }//Fim do metodo conexao



    }//Fim da classe



?>