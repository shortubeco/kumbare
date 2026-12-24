<?php

namespace App\Support;

/** MariaDB'ye özgü küçük SQL parçaları (ham sorgularda kullanılır). */
final class Sql
{
    /**
     * İki tarih arasındaki her gün/ay için bir satır üreten alt sorgu.
     * Bağlanacak değerler sırayla: başlangıç tarihi, bitiş tarihi (ikisi de dahil).
     */
    public static function dateSeries(string $unit, string $column): string
    {
        $unit = match ($unit) {
            'day' => 'DAY',
            'month' => 'MONTH',
        };

        return "(WITH RECURSIVE seri AS (
                SELECT CAST(? AS DATE) AS $column
                UNION ALL
                SELECT $column + INTERVAL 1 $unit FROM seri WHERE $column + INTERVAL 1 $unit <= ?
            ) SELECT $column FROM seri) seri_$column";
    }

    /** Tarih-saat ifadesini gün / hafta (Pazartesi) / ay başına indirir; sonuç 'YYYY-AA-GG'. */
    public static function periodStart(string $granularity, string $expr): string
    {
        return match ($granularity) {
            'day' => "DATE($expr)",
            'week' => "DATE($expr) - INTERVAL WEEKDAY($expr) DAY",
            'month' => "CAST(DATE_FORMAT($expr, '%Y-%m-01') AS DATE)",
        };
    }

    /**
     * Metin aramasında kullanılacak kolon ifadesi: büyük/küçük harf ve Türkçe harf
     * farkı gözetmez ("cigkofte" → "Çiğköfte", "isparta" → "Isparta").
     */
    public static function searchable(string $expr): string
    {
        return "REPLACE($expr, 'ı', 'i') COLLATE utf8mb4_unicode_ci";
    }

    /** searchable() ile karşılaştırılacak LIKE değeri; kullanıcının yazdığı % ve _ düz karakter sayılır. */
    public static function searchTerm(string $term): string
    {
        return '%'.addcslashes(strtr(trim($term), ['ı' => 'i', 'İ' => 'i']), '%_\\').'%';
    }
}
