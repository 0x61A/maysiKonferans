# MAYSİ — Merkezi Akademik Yönetim Sistemi

Figma'daki **MAYSI** tasarımının saf PHP + Bootstrap 5 (Metronic 8 demo1) ile kodlanmış arayüzü.
Sayfalar şu an örnek veriyle çalışır; backend eklendiğinde yalnızca `data/` çağrılarının yerini veritabanı sorguları alır.

## Kurulum

1. Projeyi PHP 8.1+ çalıştıran bir sunucuya koyun (XAMPP, Laragon veya `php -S localhost:8000`).
2. Ortam ayarlarını oluşturun ve veritabanını kurun:

```bash
cp .env.example .env            # Varsayılan: SQLite (ek kurulum gerektirmez)
php database/migrate.php        # 15 tabloyu oluşturur (--fresh ile sıfırlar)
php database/seed.php           # Demo kullanıcı, salon ve talepleri yükler
php database/verify.php         # Faz 1 altyapı ve güvenlik doğrulamasını çalıştırır
php database/verify_phase2.php  # Faz 2 kimlik doğrulama ve yetkilendirme testini çalıştırır
php database/verify_phase3.php  # Faz 3 salon, takvim, talep ve rapor testini çalıştırır
php database/verify_phase4.php  # Faz 4 SKS onay/ret ve çakışma kilidi testini çalıştırır
php database/verify_phase5.php  # Faz 5 yönetici paneli ve bildirim testini çalıştırır
php database/verify_phase6.php  # Faz 6 personel dosya paylaşımı testini çalıştırır
```

   - **MySQL / MariaDB (XAMPP / Laragon)** kullanmak için `.env` içinde `DB_CONNECTION=mysql` ve veritabanı bilgilerini yazıp aynı `migrate.php` ve `seed.php` komutlarını çalıştırın.
   - Demo hesaplar (`@bartin.edu.tr`):
     - `ahmet.kart@bartin.edu.tr` (`admin`) — `AhmetKart2026!`
     - `fetret.zaman@bartin.edu.tr` (`sks`) — `Fetret2026!`
     - `omer.dikbasan@bartin.edu.tr` (`staff`) — `Omer2026!`
     - `mehmet.yanbasan@bartin.edu.tr` (`user`) — `Mehmet2026!`
     - `ahmet.akkaya@bartin.edu.tr` (`user`) — `AhmetAkkaya2026!`
     - `haktan.temur@bartin.edu.tr` (`staff`, pasif) — `Haktan2026!`
3. Uygulama bir alt klasörde çalışıyorsa adres otomatik bulunur; gerekirse `.env` içinde `APP_BASE_URL` değerini verin.
4. Tarayıcıda `index.php` (oturum açma) sayfasını açın.

## Klasör yapısı

```
├── index.php, logout.php, download.php, notifications.php, ...  Sayfalar ve uç noktalar
├── .env.example                    Ortam değişkenleri şablonu (SQLite / MySQL)
├── config/
│   ├── app.php                     Uygulama adı, saat dilimi, base_url, yükleme/oturum ayarları
│   ├── database.php                SQLite ve MySQL PDO bağlantı ayarları
│   ├── navigation.php              Role göre sol menü
│   └── statuses.php                Durum etiketleri ve renkleri
├── database/
│   ├── schema.sqlite.sql           SQLite 3 veritabanı şeması (15 tablo)
│   ├── schema.mysql.sql            MySQL 8 / MariaDB veritabanı şeması (15 tablo)
│   ├── migrate.php                 CLI şema kurulumu (--fresh destekli)
│   ├── seed.php                    CLI idempotent demo veri yükleyici
│   ├── verify.php                  CLI Faz 1 altyapı doğrulama betiği
│   ├── verify_phase2.php           CLI Faz 2 Auth & RBAC doğrulama betiği
│   ├── verify_phase3.php           CLI Faz 3 Salon/Takvim/Talep/Rapor doğrulama betiği
│   ├── verify_phase4.php           CLI Faz 4 SKS Kontrol Paneli ve İnceleme doğrulama betiği
│   ├── verify_phase5.php           CLI Faz 5 Yönetici Paneli ve Bildirimler doğrulama betiği
│   └── verify_phase6.php           CLI Faz 6 Personel Dosya Paylaşımı doğrulama betiği
├── includes/
│   ├── init.php                    Her sayfanın başında çağrılır
│   ├── env.php                     .env okuyucu
│   ├── db.php                      PDO veritabanı ve transaction yardımcıları
│   ├── security.php                Güvenli oturum, CSRF, parola hash, yönlendirme
│   ├── flash.php                   Flash bildirim ve PRG form durum yönetimi
│   ├── validation.php              Sunucu tarafı doğrulama kuralları
│   ├── storage.php                 Güvenli dosya yükleme, indirme ve yol koruması
│   ├── audit.php                   Denetim kaydı (audit_logs) ve bildirim yardımcıları
│   ├── auth.php                    Oturum, Beni hatırla, parola ve rol koruması (RBAC)
│   ├── halls.php                   Salonlar, haftalık takvim, talep ve rapor iş mantığı
│   ├── sks.php                     SKS kontrol paneli, uygunluk denetimi ve karar akışı
│   ├── admin.php                   Yönetici kullanıcı, birim, rol ve denetim kaydı işlemleri
│   ├── documents.php               Belge paylaşımı, klasörler, sürümleme ve erişim kontrolü
│   └── helpers.php                 e(), url(), asset(), icon(), component(), layout_start()/layout_end()
├── storage/                        Yerel SQLite veritabanı ve yüklenen dosyalar (web erişimine kapalı)
├── layouts/
│   ├── app.php                     Panel iskeleti (sidebar + header + içerik + footer)
│   └── auth.php                    Giriş ekranları iskeleti
├── partials/                       Layout parçaları: head, header, sidebar, footer, scripts, auth-aside-*
├── components/                     Tekrar eden arayüz parçaları (kart başlığı, rozet, form alanı, sekme ...)
├── data/                           Örnek veriler (backend gelince sorgularla değişecek)
└── assets/
    ├── css/style.bundle.css        Metronic 8.3.3 demo1 tema stili
    ├── css/maysi.css               MAYSİ renkleri, ölçüleri ve bileşenleri (Metronic üzerine)
    ├── js/scripts.bundle.js        Metronic tema betikleri (menü, drawer)
    ├── js/maysi.js                 Tema seçimi, parola göster/gizle, dosya seçimi
    ├── plugins/global/             Metronic eklenti paketi (Bootstrap, Popper ...)
    ├── media/icons/                Tasarımda kullanılan Lucide ikonları (SVG)
    └── media/halls, media/auth     Salon ve giriş ekranı görselleri
```

## Sayfa yazma kalıbı

```php
<?php
require __DIR__ . '/includes/init.php';

$requests = data('requests');               // backend: veritabanı sorgusu

layout_start('app', [
    'title' => 'Taleplerim',
    'role'  => 'user',                       // user | staff | sks | admin
    'nav'   => 'requests',                   // config/navigation.php içindeki key
]);
?>
    <?php component('page-header', ['title' => 'Salon taleplerim']); ?>
    ...
<?php layout_end(); ?>
```

- Kullanıcıdan gelen her veri `e()` ile basılır.
- İkonlar `icon('bell')` ile satır içi SVG olarak gelir; rengi CSS'teki `color` değerinden alır.
- Yeni bir tekrar eden parça gerekiyorsa `components/` altına ekleyip `component('ad', [...])` ile çağırın.
- Oturum açan kullanıcı `$_SESSION['user']` içine yazıldığında `current_user()` onu döndürür; yoksa sayfanın rolüne ait örnek kullanıcı gösterilir.

## Ekranlar

| Sayfa | Ekran | Rol |
|---|---|---|
| `index.php` | Oturum açma | — |
| `account-request.php` | Hesap talebi ve iletişim | — |
| `dashboard.php` | Kullanıcı ana menüsü | Kullanıcı |
| `halls.php` | Konferans salonu seçimi | Tümü |
| `hall-calendar.php` | Haftalık salon müsaitliği | Tümü |
| `request-create.php` | Etkinlik salon talep formu | Tümü |
| `requests.php` | Salon talebi takip paneli | Tümü |
| `request-detail.php` | Tamamlanan talep ve etkinlik sonrası rapor | Tümü |
| `staff-dashboard.php` | Personel ana menüsü | Personel |
| `files.php` | Yapay zekâ destekli dosya paylaşımı | Personel, SKS |
| `sks-dashboard.php` | SKS ana kontrol paneli | SKS |
| `sks-review.php` | SKS talep inceleme | SKS |
| `account.php` | Hesap detayları ve ayarlar | Tümü |
| `admin-users.php` | Admin hesap yönetim paneli | Yönetici |
