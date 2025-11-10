<?php
namespace App\Utils;

use PDO;
use PDOException;

/**
 * データベース接続を管理するクラス
 */
class Database {
    private static ?PDO $pdo = null;
    
    /**
     * PDOインスタンスを取得（シングルトンパターン）
     * 
     * @return PDO
     * @throws PDOException
     */
    public static function getInstance(): PDO {
        if (self::$pdo === null) {
            try {
                self::$pdo = new PDO(
                    'mysql:host=mysql;dbname=mydb;charset=utf8mb4',
                    'dbuser',
                    'dbpass',
                    [
                        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                        PDO::ATTR_EMULATE_PREPARES => false
                    ]
                );
            } catch (PDOException $e) {
                error_log("DB接続エラー: " . $e->getMessage());
                throw new PDOException("データベースに接続できませんでした");
            }
        }
        
        return self::$pdo;
    }
}

