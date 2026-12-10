<?php
// =====================================================
// admin/Backup.php — Download a full SQL backup
// Every table in the database is included automatically (structure + data).
// Restore: phpMyAdmin → select gym_db → Import → the .sql file
// =====================================================
require_once '../database/config.php';
require_admin($conn);

$tables = array_column(
    mysqli_fetch_all(mysqli_query($conn, "SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'")), 0);

header('Content-Type: application/sql; charset=utf-8');
header('Content-Disposition: attachment; filename="gym_backup_' . date('Y-m-d_His') . '.sql"');

echo __("-- جم السلام — نسخة احتياطية\n");
echo __("-- تاريخ: ") . date('Y-m-d H:i:s') . "\n";
echo __("-- الجداول: ") . implode(', ', $tables) . "\n\n";
echo "SET NAMES utf8mb4;\n";
echo "SET FOREIGN_KEY_CHECKS = 0;\n\n";   // allows dropping/creating tables in any order

foreach ($tables as $table) {
    $create = mysqli_fetch_row(mysqli_query($conn, "SHOW CREATE TABLE `$table`"))[1];
    echo "-- ----------------------------------------\n-- $table\n-- ----------------------------------------\n";
    echo "DROP TABLE IF EXISTS `$table`;\n";
    echo $create . ";\n\n";

    $result = mysqli_query($conn, "SELECT * FROM `$table`", MYSQLI_USE_RESULT);
    while ($row = mysqli_fetch_assoc($result)) {
        $cols   = '`' . implode('`, `', array_keys($row)) . '`';
        $values = array_map(
            fn($v) => $v === null ? 'NULL' : "'" . mysqli_real_escape_string($conn, (string) $v) . "'",
            array_values($row));
        echo "INSERT INTO `$table` ($cols) VALUES (" . implode(', ', $values) . ");\n";
    }
    mysqli_free_result($result);
    echo "\n";
}

echo "SET FOREIGN_KEY_CHECKS = 1;\n";
exit();
