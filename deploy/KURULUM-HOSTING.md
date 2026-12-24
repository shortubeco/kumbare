# Kumbare – cPanel Kurulum Rehberi (SSH olmadan, MariaDB)

Adres: **https://kumbare.hakanegne.xyz** (web sitesi, paneller, API ve web uygulaması aynı adreste)
Paket: `deploy/kumbare-backend-mariadb.zip`
Veritabanı: MariaDB 11.4 (cPanel'de "MySQL" adıyla geçer)

SSH olmadığı için Laravel komutları cPanel → **Cron Jobs** bölümünden **tek seferlik** görevlerle çalıştırılır: görev eklenir, 5 dakika beklenir, sonuç dosyası kontrol edilir, görev silinir. Komutlardaki `$HOME` ev klasörünüzü kendiliğinden bulur; komutları **olduğu gibi** yapıştırın.

> **Eski `guncelleme-1 … 25` paketleri ve `kumbare-backend.zip` bu sunucuya yüklenmez.** Onlar PostgreSQL içindir; içerikleri yeni pakette zaten vardır.

---

## Adım 1 – PHP ayarları

cPanel → **Select PHP Version**:

1. PHP sürümü **8.2**.
2. **Extensions** sekmesinde işaretli olsun: `pdo_mysql`, `mbstring`, `intl`, `gd`, `fileinfo`, `openssl`, `zip`, `curl`, `tokenizer`, `xml`, `ctype`, `dom`. (`pdo_mysql` seçilemiyorsa `nd_pdo_mysql` aynı işi görür.)

## Adım 2 – Veritabanını oluşturma

cPanel → **MySQL Databases** (veya **Manage My Databases**):

1. **Create New Database** → ad: `kumbare`. cPanel başına kullanıcı adınızı ekler; tam adı not edin (ör. `kullanici_kumbare`).
2. **Add New User** → ad: `kumbareuser`, güçlü bir şifre üretin ve not edin. Şifrede `"`, `$` ve `\` kullanmayın.
3. **Add User To Database** → kullanıcıyı ve veritabanını seçin → **ALL PRIVILEGES** → kaydedin.

## Adım 3 – Tabloları yükleme

cPanel → **phpMyAdmin** → solda yeni veritabanına tıklayın → **Import / İçe Aktar**. Sırayla, tek tek:

1. `database/kumbare-schema.sql` (tablolar, paketler ve ayarlar)
2. `database/kumbare-il-ilce.sql` (81 il, 973 ilçe)

> Her içe aktarmada **"Allow the interruption of an import…" / "İçe aktarmanın kesilmesine izin ver"** kutusunun işaretini kaldırın. Dosyaların tek seferde çalışması gerekir.

Sonunda solda 41 tablo görünmelidir.

## Adım 4 – Dosyaları yükleme

1. cPanel → **File Manager** → ev klasörünüz. `public_html`'in **içine değil**, onunla aynı seviyeye.
2. **Upload** ile `kumbare-backend-mariadb.zip` dosyasını yükleyin.
3. Sağ tık → **Extract**. `kumbare-backend` klasörü oluşur. ZIP dosyasını silin.

> Ev klasöründe eski siteden kalma bir `kumbare-backend` klasörü varsa önce adını `kumbare-backend-eski` yapın; üzerine açmayın.

## Adım 5 – Alan adını klasöre bağlama

`kumbare.hakanegne.xyz` tanımlı ve SSL'i çalışıyor, ancak şu an boş bir klasörü gösteriyor ("Index of /"). cPanel → **Domains** → `kumbare.hakanegne.xyz` satırında **Manage** → **New Document Root**: `kumbare-backend/public` → **Update**.

## Adım 6 – `.env` dosyasını doldurma

1. File Manager → sağ üstte **Settings** → **Show Hidden Files**.
2. `kumbare-backend/.env` → sağ tık → **Edit**. `DOLDURUN_` ile başlayan değerleri değiştirin (tırnak işaretleri kalsın):
   - **DB_DATABASE / DB_USERNAME / DB_PASSWORD**: Adım 2'de not ettikleriniz.
   - **MAIL_…** (şifre sıfırlama e-postaları): cPanel → **Email Accounts** → `noreply@hakanegne.xyz` hesabını açın, şifresini yazın. **MAIL_HOST** sunucunun kendi adıdır (`serverXXX.web-hosting.com`); Adım 7'deki sonuç dosyasının ilk satırında yazar.
3. Kaydedin. **`APP_KEY` satırına dokunmayın.**

## Adım 7 – Kurulum komutu

cPanel → **Cron Jobs** → Common Settings: **Once Per Five Minutes** → Command:

```
cd $HOME/kumbare-backend && (hostname; /opt/alt/php82/usr/bin/php artisan config:cache; /opt/alt/php82/usr/bin/php artisan route:cache; /opt/alt/php82/usr/bin/php artisan view:cache) > $HOME/kumbare-kurulum.txt 2>&1
```

5 dakika içinde ev klasöründe `kumbare-kurulum.txt` oluşur. İçinde sunucu adı ve üç "cached successfully" satırı görünmelidir. **Ardından görevi silin.**

- Dosyada "No such file or directory" yazıyorsa PHP yolu bu sunucuda farklıdır: komutlardaki `/opt/alt/php82/usr/bin/php` yerine `/opt/cpanel/ea-php82/root/usr/bin/php` yazın.
- `.env` dosyasını sonradan her değiştirdiğinizde (ör. MAIL_HOST) bu adımı tekrarlayın.

## Adım 8 – Platform yöneticisi hesabı

Yeni cron görevi (Once Per Five Minutes). E-posta, ad, soyad ve şifreyi kendi bilgilerinizle değiştirin:

```
cd $HOME/kumbare-backend && /opt/alt/php82/usr/bin/php artisan kumbare:create-admin --email='siz@ornek.com' --first-name='Ad' --last-name='Soyad' --password='EnAz12KarakterliSifre' > $HOME/kumbare-admin.txt 2>&1
```

- Şifre en az 12 karakter. **`%` ve `'` kullanmayın** (cron bunları özel karakter sayar).
- `kumbare-admin.txt` içinde "Platform yöneticisi oluşturuldu" yazınca **görevi ve dosyayı hemen silin**; şifre görev listesinde açık yazılı durur.

## Adım 9 – Kalıcı zamanlanmış görev

Bu görev **silinmez**. Common Settings: **Once Per Five Minutes**:

```
cd $HOME/kumbare-backend && /opt/alt/php82/usr/bin/php artisan schedule:run >> /dev/null 2>&1
```

> Zamanlanmış görevlerin saatleri 5'in katı olan dakikalara göre ayarlıdır (`routes/console.php`).

## Adım 10 – Kontrol

| Adres | Beklenen |
|---|---|
| https://kumbare.hakanegne.xyz/up | "Application up" sayfası |
| https://kumbare.hakanegne.xyz | Ana sayfa |
| https://kumbare.hakanegne.xyz/api/v1/cities | 81 ilin listesi (JSON) |
| https://kumbare.hakanegne.xyz/uygulama/ana-sayfa | Müşteri uygulamasının giriş ekranı |
| https://kumbare.hakanegne.xyz/panel/giris | Panel girişi (Adım 8'deki hesapla) |
| https://kumbare.hakanegne.xyz/.env | **Açılmamalı** (403 veya 404) |

---

## İsteğe bağlı A – Örnek veriyle denemek

Adım 8'den **sonra**, phpMyAdmin → Import ile `database/ornek-veri/01-ornek-veri.sql` … `07-ornek-veri.sql` dosyaları numara sırasıyla yüklenir (her biri yaklaşık 3,6 MB). Tüm örnek hesapların şifresi `Kumbare2026!`. Gerçek kullanıma geçmeden `99-ornek-veriyi-sil.sql` aynı yolla çalıştırılır; platform yöneticisi, kategoriler ve gerçek kayıtlar kalır.

> Örnek kayıtların tarihleri Kasım 2026'dır; o aya ait kampanya, sponsorluk ve aboneliklerin bir bölümü süresi dolmuş görünür.

## İsteğe bağlı B – Eski sitedeki verileri taşımak

Yalnızca eski hosting hesabına (cPanel) hâlâ girilebiliyorsa. Örnek veri (A) ile **birlikte yapılmaz**.

1. `deploy/tasima/pg-disa-aktar.php` dosyasını eski hesabın ev klasörüne yükleyin (`public` içine değil).
2. Eski hesapta tek seferlik cron:
   ```
   cd $HOME/kumbare-backend && /opt/alt/php82/usr/bin/php $HOME/pg-disa-aktar.php $HOME/kumbare-veri.sql.gz > $HOME/aktarim.txt 2>&1
   ```
   Eski ve yeni site aynı cPanel hesabındaysa ve eski klasörün adını Adım 4'te değiştirdiyseniz `kumbare-backend` yerine `kumbare-backend-eski` yazın. Betik eski veritabanını yalnızca okur.
3. `aktarim.txt` sonunda "Tamamlandı" yazınca görevi silin, `kumbare-veri.sql.gz` dosyasını bilgisayara indirin.
4. Yeni sunucuda **Adım 3'ten sonra, Adım 8'den önce** phpMyAdmin → Import ile yükleyin. Yöneticiler dahil tüm hesaplar eski şifreleriyle gelir; Adım 8 gerekmez.
5. Eski `kumbare-backend/public/uploads` ve `kumbare-backend/storage/app/private/dekontlar` klasörlerini yeni sunucuda aynı yerlere kopyalayın.
6. `kumbare-veri.sql.gz` müşteri bilgilerini içerir: iki sunucudan ve bilgisayardan silin.

---

## Sorun giderme

| Belirti | Çözüm |
|---|---|
| 500 hatası | `kumbare-backend/storage/logs/` içindeki en yeni `laravel-….log` dosyasına bakın |
| "could not find driver" | Adım 1'de `pdo_mysql` (veya `nd_pdo_mysql`) açık değil |
| "Access denied for user" | `.env` veritabanı bilgileri yanlış ya da Adım 2'de yetki verilmemiş; düzeltip **Adım 7'yi tekrarlayın** |
| Tablolar yüklenirken "SUPER privilege" / `log_bin_trust_function_creators` hatası (#1419) | Hosting tetikleyici oluşturmayı kapatmış; destek ekibinden veritabanınız için tetikleyici (trigger) izni isteyin |
| `storage` ile ilgili izin hatası | `storage` ve `bootstrap/cache` klasörlerine **Change Permissions** → 755 (alt klasörlerle) |
| "Index of /" veya 404 | Adım 5'teki Document Root `kumbare-backend/public` olmalı |

## Güncelleme (yeni sürüm yüklerken)

### Tam paket (`kumbare-backend-mariadb.zip`)

1. Yeni ZIP'i yükleyip **`.env` dosyası hariç** dosyaların üzerine açın. Yeni paketteki `.env`'i silin, mevcut `.env`'iniz kalsın.
2. Adım 7'yi tekrarlayın.

### Küçük güncelleme paketleri (`guncelleme-N-....zip`)

Bu paketlerde yalnızca değişen dosyalar, `kumbare-backend/...` klasör yapısıyla bulunur; `.env` içermez.

1. cPanel → **File Manager** → ev klasörü → **Upload** ile ZIP'i yükleyin.
2. ZIP'e sağ tık → **Extract** → hedef: ev klasörü → üzerine yazmayı onaylayın.
3. Pakette **rota** değiştiyse (yeni sayfa/adres eklendiyse) önbelleği yenileyin — cPanel → **Cron Jobs** → **Once Per Five Minutes**:
   ```
   cd $HOME/kumbare-backend && (/opt/alt/php82/usr/bin/php artisan route:cache; /opt/alt/php82/usr/bin/php artisan view:cache) > $HOME/guncelleme.txt 2>&1
   ```
   5 dakika içinde `guncelleme.txt` oluşur; içinde iki "successfully" satırı görününce görevi **silin**. `.env` değiştiyse komutun başına `config:cache` da eklenir.
   Yalnızca görünüm, CSS/JS veya denetleyici değiştiyse cron gerekmez (görünümler kendiliğinden yenilenir); tarayıcıda Ctrl+F5 yeterlidir.

Yeni sunucudaki paket numaraları 26'dan başlar. 1–25 eski (PostgreSQL) sunucuya aittir ve yüklenmez; içerikleri git geçmişindedir.

| Paket | İçerik | Cron |
|---|---|---|

## Panel adresleri

| Kim | Adres |
|---|---|
| Tüm panel kullanıcıları (giriş) | https://kumbare.hakanegne.xyz/panel/giris |
| Platform yöneticisi | https://kumbare.hakanegne.xyz/yonetim |
| İşletme (marka) yöneticisi | https://kumbare.hakanegne.xyz/panel/isletme |
| Şube yöneticisi / çalışan | https://kumbare.hakanegne.xyz/panel/islem (yönetici ayrıca `/panel/genel-bakis`, `/panel/paket`, `/panel/sponsorluk`) |

Şube fotoğrafları ve kampanya görselleri `kumbare-backend/public/uploads/` altına yazılır (herkese açık). Bu klasör güncelleme paketlerinde yoktur; silinmemeli ve üzerine yazılmamalıdır.

Havale dekontları sunucuda `kumbare-backend/storage/app/private/dekontlar/` altında tutulur; bu klasör dışarıdan açılamaz. `storage` klasörünün yazma izni (755) bozulursa dekont yüklenemez.

## Güvenlik notları

- `.env` dosyası veritabanı şifresini ve uygulama anahtarını (`APP_KEY`) içerir. Kimseyle paylaşmayın.
- `APP_KEY` değişirse oturumlar ve şifreli veriler geçersiz olur. Bir kez kurduktan sonra değiştirmeyin.
- `deploy/kumbare-backend-mariadb.zip` de bu anahtarı içerir. Kurulumdan sonra bilgisayarınızda güvenli tutun veya silin.


## Web uygulaması (PWA) güncelleme

Müşteri uygulamasının iPhone/web sürümü `kumbare-backend/public/uygulama` klasöründedir (derleme çıktısı, depoya girmez).

1. Bilgisayarda `mobile` klasöründe `node scripts/build-web.mjs` çalıştırılır: canlı API adresiyle derler ve `backend/public/uygulama` klasörüne kopyalar (giriş dosyası `app.html`; klasördeki `.htaccess` `DirectoryIndex app.html` ve manifest dosya türünü içerir).
2. `public/uygulama` klasörünün tamamı `kumbare-backend/public/uygulama` yoluyla ZIP'lenir; File Manager'da ev klasörüne Extract edilir. Eski karma adlı JS dosyaları sunucuda kalabilir, zararsızdır.
3. Yalnızca uygulama değiştiyse cron gerekmez. `/uygulama/...` alt adreslerini `Web\AppController` karşılar (`app.html` döner).

## Android uygulaması (APK) yeni sürüm yayımlama

Android uygulaması siteden indirilir: `kumbare-backend/public/indir/kumbare.apk`. Aynı klasördeki `android.json` en son sürümü tanımlar; telefondaki uygulama açılışta bu dosyaya bakar ve kendi sürümünden yeniyse "Yeni sürüm var" kutusunu gösterir.

1. `mobile/app.json` içinde `version` (ör. 1.0.3) ve `android.versionCode` (bir artır) güncellenir.
2. Derleme Expo bulutunda (EAS) yapılır; bilgisayardaki PowerShell'de:
   ```
   cd C:\claude-lessons\kumbare.com\mobile
   npx eas-cli@latest build -p android --profile apk
   ```
   Derleme kuyrukla birlikte 20–50 dakika sürebilir. Bitince ekranda APK bağlantısı çıkar.
3. APK `kumbare.apk` adıyla `kumbare-backend/public/indir/` yoluna konur; `android.json` içinde `version_code`, `version_name` ve isteğe bağlı `notes` güncellenir. İkisi birlikte ZIP'lenip ev klasörüne Extract edilir. **Cron gerekmez.**
4. Kontrol: `/mobil-uygulama` sayfasında yeni sürüm ve boyut görünmeli; eski sürümü kullanan telefonda uygulama tamamen kapatılıp açılınca "Yeni sürüm var" çıkmalı.

**İmza anahtarı:** Bütün sürümler aynı anahtarla imzalanmalıdır; anahtar Expo hesabında (`hakanegne`) saklanır. Yedeği `npx eas-cli@latest credentials -p android` → `apk` profili → Keystore → "Download existing keystore" ile indirilip güvenli bir yerde tutulmalıdır. Anahtar kaybolursa telefonlara kurulu uygulama güncellenemez; kullanıcıların silip yeniden kurması gerekir.
