-- =====================================================================
-- KUMBARE - Örnek verileri silme
--
-- 01..08-ornek-veri.sql ile eklenen örnek işletmeleri, şubeleri, panel
-- kullanıcılarını, müşterileri ve tüm ilişkili kayıtları siler.
-- Gerçek kayıtlara dokunmaz:
--   * örnek işletmeler: yöneticisi isletme<N>@example.com olanlar
--   * örnek müşteriler: e-postası musteri<N>@example.com olanlar
-- Kategoriler silinmez (gerçek kullanımda da işe yarar).
--
-- phpMyAdmin > İçe Aktar ile (veya mariadb komutuyla) tek seferde çalıştırın.
-- Hata olursa COMMIT'e ulaşılmaz; hiçbir şey silinmez.
-- =====================================================================

SET NAMES utf8mb4;
START TRANSACTION;

CREATE TEMPORARY TABLE _ornek_isletme (PRIMARY KEY (id)) AS
    SELECT DISTINCT business_id AS id FROM panel_users
    WHERE role = 'business_owner' AND email REGEXP '^isletme[0-9]+@example[.]com$';

CREATE TEMPORARY TABLE _ornek_sube (PRIMARY KEY (id)) AS
    SELECT id FROM branches WHERE business_id IN (SELECT id FROM _ornek_isletme);

CREATE TEMPORARY TABLE _ornek_musteri (PRIMARY KEY (id)) AS
    SELECT id FROM customers WHERE email REGEXP '^musteri[0-9]+@example[.]com$';

CREATE TEMPORARY TABLE _ornek_panel (PRIMARY KEY (id)) AS
    SELECT id FROM panel_users
    WHERE business_id IN (SELECT id FROM _ornek_isletme) OR branch_id IN (SELECT id FROM _ornek_sube);

CREATE TEMPORARY TABLE _ornek_kumbara (PRIMARY KEY (id)) AS
    SELECT id FROM wallets
    WHERE branch_id IN (SELECT id FROM _ornek_sube) OR customer_id IN (SELECT id FROM _ornek_musteri);

-- Silme korumaları yalnızca bu oturumda kapatılır (bkz. kumbare-schema.sql, tetikleyiciler).
SET @kumbare_bakim = 1;

DELETE FROM review_reports WHERE review_id IN (
    SELECT id FROM reviews WHERE branch_id IN (SELECT id FROM _ornek_sube) OR customer_id IN (SELECT id FROM _ornek_musteri));
DELETE FROM review_replies WHERE review_id IN (
    SELECT id FROM reviews WHERE branch_id IN (SELECT id FROM _ornek_sube) OR customer_id IN (SELECT id FROM _ornek_musteri));
DELETE FROM reviews WHERE branch_id IN (SELECT id FROM _ornek_sube) OR customer_id IN (SELECT id FROM _ornek_musteri);
DELETE FROM favorites WHERE branch_id IN (SELECT id FROM _ornek_sube) OR customer_id IN (SELECT id FROM _ornek_musteri);

DELETE FROM monthly_branch_customers WHERE branch_id IN (SELECT id FROM _ornek_sube) OR customer_id IN (SELECT id FROM _ornek_musteri);
DELETE FROM monthly_branch_counters WHERE branch_id IN (SELECT id FROM _ornek_sube);

-- İşlemler ve onay istekleri birbirine bağlı olduğu için ikisi birlikte silinirken
-- yabancı anahtar denetimi kapatılır.
SET FOREIGN_KEY_CHECKS = 0;
DELETE FROM wallet_transactions WHERE wallet_id IN (SELECT id FROM _ornek_kumbara);
DELETE FROM approval_requests WHERE wallet_id IN (SELECT id FROM _ornek_kumbara);
SET FOREIGN_KEY_CHECKS = 1;
DELETE FROM wallets WHERE id IN (SELECT id FROM _ornek_kumbara);

DELETE FROM campaigns WHERE branch_id IN (SELECT id FROM _ornek_sube);
DELETE FROM sponsorships WHERE branch_id IN (SELECT id FROM _ornek_sube);
DELETE FROM subscriptions WHERE branch_id IN (SELECT id FROM _ornek_sube);
DELETE FROM payment_notifications WHERE branch_id IN (SELECT id FROM _ornek_sube);

DELETE FROM panel_notifications WHERE panel_user_id IN (SELECT id FROM _ornek_panel);
DELETE FROM staff_permissions WHERE panel_user_id IN (SELECT id FROM _ornek_panel);
DELETE FROM reward_rate_history WHERE branch_id IN (SELECT id FROM _ornek_sube);
DELETE FROM personal_access_tokens WHERE tokenable_type = 'App\\Models\\PanelUser' AND tokenable_id IN (SELECT id FROM _ornek_panel);
DELETE FROM personal_access_tokens WHERE tokenable_type = 'App\\Models\\Customer' AND tokenable_id IN (SELECT id FROM _ornek_musteri);
DELETE FROM panel_users WHERE id IN (SELECT id FROM _ornek_panel);

DELETE FROM branch_hours WHERE branch_id IN (SELECT id FROM _ornek_sube);
DELETE FROM branch_photos WHERE branch_id IN (SELECT id FROM _ornek_sube);
DELETE FROM branches WHERE id IN (SELECT id FROM _ornek_sube);
DELETE FROM menu_items WHERE business_id IN (SELECT id FROM _ornek_isletme);
DELETE FROM menu_categories WHERE business_id IN (SELECT id FROM _ornek_isletme);
DELETE FROM businesses WHERE id IN (SELECT id FROM _ornek_isletme);

DELETE FROM customer_password_reset_tokens WHERE email REGEXP '^musteri[0-9]+@example[.]com$';
DELETE FROM customers WHERE id IN (SELECT id FROM _ornek_musteri);

-- Not: Müşteri numaraları tekrar kullanılmaz kuralı gereği sayaç geri alınmaz;
-- ilk gerçek müşteri 2001 numarasını alır. Gerçek yayına geçmeden önce
-- numaraların 1'den başlamasını istiyorsanız ve başka müşteri YOKSA
-- aşağıdaki satırın başındaki "--" işaretini kaldırın:
-- UPDATE customer_no_counter SET `last_value` = 0 WHERE id = 1 AND NOT EXISTS (SELECT 1 FROM customers);

COMMIT;
SET @kumbare_bakim = NULL;
DROP TEMPORARY TABLE _ornek_isletme, _ornek_sube, _ornek_musteri, _ornek_panel, _ornek_kumbara;
