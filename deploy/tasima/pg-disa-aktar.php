<?php

/**
 * Eski sunucudaki PostgreSQL verisini MariaDB'ye aktarılabilir tek bir .sql.gz dosyasına yazar.
 * Yalnızca okur; eski veritabanında hiçbir şeyi değiştirmez.
 *
 * Eski sunucuda (kumbare-backend klasörü içinden) çalıştırılır:
 *   cd /home/sozcpdjd/kumbare-backend && /opt/alt/php82/usr/bin/php /home/sozcpdjd/pg-disa-aktar.php /home/sozcpdjd/kumbare-veri.sql.gz
 *
 * Çıktı, yeni sunucuda kumbare-schema.sql yüklendikten SONRA phpMyAdmin > İçe Aktar ile yüklenir.
 * DİKKAT: Dosya müşteri bilgilerini içerir; public klasörüne konmaz, iş bitince silinir.
 */
if (PHP_SAPI !== 'cli' || empty($argv[1])) {
    exit("Kullanım: php pg-disa-aktar.php CIKTI.sql.gz\n");
}

require getcwd().'/vendor/autoload.php';
$app = require getcwd().'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$pg = Illuminate\Support\Facades\DB::connection('pgsql')->getPdo();
$pg->exec("SET TIME ZONE 'Europe/Istanbul'");
$pg->exec('BEGIN ISOLATION LEVEL REPEATABLE READ READ ONLY'); // tüm tablolar aynı ana ait olsun

// Geçici tablolar (oturum, önbellek, kuyruk, şifre sıfırlama) taşınmaz.
$tables = [
    'cities', 'districts', 'categories', 'settings', 'plans', 'customer_no_counter', 'customers', 'businesses', 'branches',
    'panel_users', 'staff_permissions', 'branch_hours', 'branch_photos', 'reward_rate_history', 'favorites',
    'menu_categories', 'menu_items', 'campaigns', 'wallets', 'approval_requests', 'wallet_transactions',
    'monthly_branch_customers', 'monthly_branch_counters', 'payment_notifications', 'subscriptions', 'sponsorships',
    'reviews', 'review_replies', 'review_reports', 'panel_notifications', 'audit_logs', 'personal_access_tokens',
];

$out = gzopen($argv[1], 'wb6') ?: exit("Çıktı dosyası açılamadı.\n");
gzwrite($out, '-- Kumbare: PostgreSQL -> MariaDB veri aktarımı ('.date('Y-m-d H:i:s').")\nSET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS = 0;\nSTART TRANSACTION;\n");

$quote = fn (string $v): string => "'".strtr($v, ['\\' => '\\\\', "'" => "\\'", "\0" => '\\0', "\n" => '\\n', "\r" => '\\r', "\x1a" => '\\Z'])."'";

$convert = function (mixed $v, string $type, string $column) use ($quote): string {
    if ($v === null) {
        return 'NULL';
    }

    return match (true) {
        $type === 'boolean' => $v ? '1' : '0',
        $type === 'ARRAY' => trim($v, '{}') === '' ? 'NULL' : $quote(trim($v, '{}')), // {1,2,3} -> 1,2,3
        str_starts_with($type, 'timestamp') => $quote(substr($v, 0, 19)),             // Türkiye saati, saniye
        in_array($type, ['bigint', 'integer', 'smallint', 'numeric'], true) => (string) $v,
        $column === 'email' => $quote(mb_strtolower($v)),
        default => $quote((string) $v),
    };
};

foreach ($tables as $table) {
    $columns = $pg->query("SELECT column_name, data_type FROM information_schema.columns
        WHERE table_schema = 'public' AND table_name = '$table' ORDER BY ordinal_position")->fetchAll(PDO::FETCH_KEY_PAIR);
    $names = array_keys($columns);
    $head = "INSERT INTO `$table` (`".implode('`, `', $names)."`) VALUES\n";
    $tail = "\nON DUPLICATE KEY UPDATE ".implode(', ', array_map(fn ($c) => "`$c` = VALUES(`$c`)", $names)).";\n";
    $order = in_array('id', $names, true) ? 'id' : '"'.$names[0].'"';

    $count = 0;
    $pg->exec("DECLARE c NO SCROLL CURSOR FOR SELECT * FROM $table ORDER BY $order");
    while ($batch = $pg->query('FETCH 500 FROM c')->fetchAll(PDO::FETCH_ASSOC)) {
        $rows = [];
        foreach ($batch as $row) {
            $rows[] = '('.implode(', ', array_map(fn ($c) => $convert($row[$c], $columns[$c], $c), $names)).')';
        }
        $count += count($rows);
        gzwrite($out, $head.implode(",\n", $rows).$tail);
    }
    $pg->exec('CLOSE c');
    gzwrite($out, "-- $table: $count satır\n");
    echo str_pad($table, 28), $count, "\n";
}

gzwrite($out, "COMMIT;\nSET FOREIGN_KEY_CHECKS = 1;\n");
gzclose($out);
$pg->exec('ROLLBACK');
echo "Tamamlandı: {$argv[1]} (".round(filesize($argv[1]) / 1048576, 1)." MB)\n";
