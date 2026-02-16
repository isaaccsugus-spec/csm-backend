<?php
// api/categorias.php
require_once '../db.php';
header("Content-Type: application/json; charset=utf-8");

try {
    $stmt = $pdo->query("SELECT id, nombre FROM categorias ORDER BY id ASC");
    $categorias = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode($categorias);
} catch (Exception $e) {
    echo json_encode([]);
}