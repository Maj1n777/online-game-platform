<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';
if (PHP_SAPI !== 'cli') {
    exit(1);
}
try {
    \App\Core\Database::transaction(static function (PDO $db): void {
        $db->exec(file_get_contents(BASE_PATH . '/app/Database/schema.sql'));
    });
    echo "База данных GameHub готова. Существующие данные сохранены.\n";
} catch (Throwable $error) {
    fwrite(STDERR, "Ошибка инициализации: " . $error->getMessage() . "\n");
    exit(1);
}
