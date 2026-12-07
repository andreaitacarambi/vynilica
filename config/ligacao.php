<?php
/*
 * ligacao.php — ligação à base de dados (incluída pelas outras páginas)
 * Disponibiliza a variável $pdo.
 */
require_once __DIR__ . '/config.php';

try {
    $pdo = new PDO(
        'mysql:host=' . DB_HOST . ';dbname=' . DB_NOME . ';charset=utf8mb4',
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,  // erros SQL viram exceções
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,                   // prepared statements reais
        ]
    );
} catch (PDOException $e) {
    // Nunca mostrar a mensagem original: pode conter o utilizador e o servidor
    error_log('Falha na ligação à BD: ' . $e->getMessage());
    http_response_code(500);
    exit('Não foi possível ligar à base de dados. Tenta novamente mais tarde.');
}
