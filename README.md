# MAYSİ — Merkezi Akademik Yönetim Sistemi

Figma'daki **MAYSI** tasarımının saf PHP + Bootstrap 5 (Metronic 8 demo1) ile kodlanmış arayüzü.
Sayfalar şu an örnek veriyle çalışır; backend eklendiğinde yalnızca `data/` çağrılarının yerini veritabanı sorguları alır.

## Kurulum

1. Projeyi PHP 8.1+ çalıştıran bir sunucuya koyun (XAMPP, Laragon veya `php -S localhost:8000`).
2. Metronic 8 **demo1** (HTML / Bootstrap sürümü) içindeki şu dosyaları `assets/metronic/` altına kopyalayın:

   ```
   assets/metronic/css/style.bundle.css
   assets/metronic/js/scripts.bundle.js
   assets/metronic/plugins/global/plugins.bundle.js
   ```

   Metronic'in başka dosyasına ihtiyaç yoktur. Uygulama bir alt klasörde çalışıyorsa adres otomatik bulunur;
   gerekirse `config/app.php` içindeki `base_url` değerini elle verin.
3. Tarayıcıda `index.php` (oturum açma) sayfasını açın.

## Klasör yapısı

```
├── index.php, dashboard.php, ...   Sayfalar (her ekran tek dosya)
├── config/
│   ├── app.php                     Uygulama adı, saat dilimi, base_url
│   ├── navigation.php              Role göre sol menü
│   └── statuses.php                Durum etiketleri ve renkleri
├── includes/
│   ├── init.php                    Her sayfanın başında çağrılır
│   └── helpers.php                 e(), url(), asset(), icon(), component(), layout_start()/layout_end()
├── layouts/
│   ├── app.php                     Panel iskeleti (sidebar + header + içerik + footer)
│   └── auth.php                    Giriş ekranları iskeleti
├── partials/                       Layout parçaları: head, header, sidebar, footer, scripts, auth-aside-*
├── components/                     Tekrar eden arayüz parçaları (kart başlığı, rozet, form alanı, sekme ...)
├── data/                           Örnek veriler (backend gelince sorgularla değişecek)
└── assets/
    ├── css/maysi.css               MAYSİ renkleri, ölçüleri ve bileşenleri (Metronic üzerine)
    ├── js/maysi.js                 Tema seçimi, parola göster/gizle, dosya seçimi
    ├── media/icons/                Tasarımda kullanılan Lucide ikonları (SVG)
    ├── media/halls, media/auth     Salon ve giriş ekranı görselleri
    └── metronic/                   Metronic tema dosyaları (repoya eklenmez, bkz. Kurulum)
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
