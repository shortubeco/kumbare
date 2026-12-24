<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/** "En popüler" sıralaması: son 30 gündeki ödül kazanma ve kullanma işlemi sayısı. */
class UpdatePopularity extends Command
{
    protected $signature = 'kumbare:update-popularity';

    protected $description = 'Şubelerin popülerlik puanını yeniden hesaplar';

    public function handle(): int
    {
        $affected = DB::update(
            "UPDATE branches b
             LEFT JOIN (
                 SELECT branch_id, COUNT(*) AS cnt FROM wallet_transactions
                 WHERE created_at >= now() - INTERVAL 30 DAY AND type IN ('earn', 'redeem')
                 GROUP BY branch_id
             ) t ON t.branch_id = b.id
             SET b.popularity_score = COALESCE(t.cnt, 0), b.updated_at = now()
             WHERE b.popularity_score <> COALESCE(t.cnt, 0)"
        );

        $this->info("Güncellenen şube: {$affected}");

        return self::SUCCESS;
    }
}
