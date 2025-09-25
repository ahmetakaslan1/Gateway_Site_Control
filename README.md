## Gateway – Link/Kategori Yönetimi (PHP, DB’siz)

### ⚡ Hızlı Başlangıç (Önemli)

Bu projeyi kullanmaya başlamadan önce yapmanız gereken tek özelleştirme:

1) Admin kullanıcı adı ve parola HASH değerini tanımlayın.

- `admin.php` içinde şu satırları doldurun:
  ```php
  $valid_username = 'admin';
  $valid_password_hash = '$2y$10$.................................................';
  ```
- Hash üretmek için (Windows/macOS/Linux) windows için cmd kullanın ve bu kodu yapıştırın:
  ```bash
  php -r "echo password_hash('BurayaKendiSifreniziYazın', PASSWORD_DEFAULT), PHP_EOL;"
  ```

Detaylar için: Aşağıda bkz. "🔐 Admin Girişi Ayarı" bölümüne bakınız.

Kolayca linklerini kategorize et, yönet ve modern bir arayüzde görüntüle. Sadece PHP destekli bir sunucu yeterli; veritabanı gerekmez. Veri JSON dosyalarında saklanır.

### ✨ Özellikler

- **Kategori Yönetimi**: Ekle, düzenle, sil; kategori renkleriyle görsel ayrım.
- **Link Yönetimi (CRUD)**: Başlık, açıklama, URL, kategori, renk.
- **Sürükle–Bırak**: Admin’de linkleri ve kategorileri yeniden sırala.
- **Dinamik Yazı Boyutları**: `Font Settings` ile anasayfa tipografisini ayarla.
- **Açılır/Kapanır Bölümler (Accordion)**: Admin’de karışıklığı azaltır; durumları `localStorage` ile kalıcıdır.
- **Başlık Renk Seçimi**: Her admin bölüm başlığında 4 hazır renkten seçim; tercih tarayıcıda saklanır.
- **İçe/Dışa Aktar (JSON)**: Tüm veriyi tek dosyayla yedekle/geri yükle.
- **Tarih ve “X zaman önce”**: Her link için eklenme zamanı ve göreli zaman.
- **Arama/Filtreleme/Sıralama**: Başlığa göre filtre ve sıralama seçenekleri.
- **Basit Admin Girişi**: Kullanıcı adı + `password_hash()` ile güvenli doğrulama.
- **DB Yok**: Tüm veriler `links.json`, `categories.json`, `settings.json` dosyalarında.

### 🗂️ Proje Yapısı

- `index.php`: Anasayfa (kategorilere göre gruplama, filtre/sıralama, UI).
- `admin.php`: Yönetim paneli (kategori/link CRUD, sürükle–bırak, font ayarları, içe/dışa aktar).
- `links.json`: Link verileri.
- `categories.json`: Kategori verileri.
- `settings.json`: Dinamik font ayarları.

## 🚀 Kurulum

1) PHP yüklü olmalı (7.4+ önerilir).
2) Tüm dosyaları PHP destekli sunucuya yükleyin.
3) JSON dosyalarının yazılabilir olduğundan emin olun (Linux):
```bash
chmod 664 links.json categories.json settings.json
```
4) Yerelde denemek için:
```bash
php -S localhost:8000
```
Tarayıcıda `http://localhost:8000/index.php` ve `http://localhost:8000/admin.php`

## 🔐 Admin Girişi Ayarı

Parola düz metin tutulmaz; `password_hash()` ile üretilmiş hash saklanır ve girişte `password_verify()` ile doğrulanır.

### 1) Parola hash’i üret

- Windows PowerShell:
```powershell
php -r "echo password_hash('GucluSifre', PASSWORD_DEFAULT), PHP_EOL;"
```

- Windows CMD:
```bat
php -r "echo password_hash('GucluSifre', PASSWORD_DEFAULT), PHP_EOL;"
```

- macOS/Linux:
```bash
php -r "echo password_hash('GucluSifre', PASSWORD_DEFAULT), PHP_EOL;"
```

Notlar:
- Parolanızı `GucluSifre` yerine kendi güçlü şifrenizle değiştirin.
- Hash her seferinde farklı görünür; bu normaldir (salt içerir).

### 2) Uygulamaya tanıt

İki yöntemden birini seçin.

- Yöntem A – Dosyaya yaz (hızlı başlangıç):
  `admin.php` içinde:
  ```php
  $valid_username = 'admin'; // sizin kullanıcı adınız değiştirebilirsiniz
  $valid_password_hash = '$2y$10$.................................................'; // ürettiğiniz hash
  ```

- Yöntem B – Environment variable (önerilir, repo temiz kalır):
  `admin.php` içinde:
  ```php
  $valid_username = getenv('ADMIN_USERNAME') ?: '';
  $valid_password_hash = getenv('ADMIN_PASSWORD_HASH') ?: '';
  ```
  Apache örneği (`.htaccess`):
  ```apache
  SetEnv ADMIN_USERNAME "admin"
  SetEnv ADMIN_PASSWORD_HASH "$2y$10$................................................."
  ```

Güvenlik:
- Parolayı düz metin olarak asla commit etmeyin.
- Hash’i repoda paylaşmayın; deploy’da env ile verin.

## 🛠️ Kullanım

### Admin Paneli
- Adres: `admin.php`
- Bölümler: Font Settings, Category Management, Add/Edit Link, Existing Links, Data Import/Export
- Tüm bu başlıklar açılır/kapanır. Durumlar `localStorage` ile hatırlanır (tarayıcıya özeldir).
- Başlık yanındaki küçük renk düğmesiyle başlık metni rengi için hazır renkler seçilebilir; seçim tarayıcıda saklanır.

### Kategori Yönetimi
- Kategori adı ve renk seçin (hazır palet + özel hex).
- Sürükle–bırak ile sırala.
- İsim güncellendiğinde ilişkili linkler yeni ada otomatik uyarlanır.

### Link Yönetimi
- Başlık, açıklama, URL, kategori, renk.
- Sürükle–bırak ile kategori içinde sırala veya kategori başlığına bırakarak kategori değiştir.
- Tıklanma sayısı ve eklenme tarihi görüntülenir.

### İçe/Dışa Aktar
- Dışa aktar: JSON indir.
- İçe aktar: JSON yükle, mevcut yapıya uygula. Başarılı olduğunda aynı sayfada bildirim gösterilir (sayfa atlamaz).

## 🎨 Görsel ve Tipografi

- Anasayfa tipografi boyutlarını `Font Settings` üzerinden değiştirebilirsiniz:
  - `category_title`, `content_title`, `content_description`, `content_url`, `added_time`, `time_ago`
- Değerler örn. `1rem`, `16px`, `1.125rem` gibi girilebilir.
- “Reset to Defaults” ile varsayılan değerlere dönebilirsiniz.

## 💾 Veri Kalıcılığı

- Veriler JSON dosyalarında saklanır:
  - `links.json`, `categories.json`, `settings.json`
- Admin UI tercihleri (accordion açık/kapalı, başlık renkleri), cihazınızdaki tarayıcıda `localStorage` ile saklanır. Önbellek temizliği bu verileri silmez; “Site verileri” temizlenirse silinebilir.

## 🧩 Bilinen Sınırlar

- Yüksek trafik ve sık yazma gerektiren senaryolarda JSON dosyaları yetersiz kalabilir; o durumda bir veritabanı çözümü (MySQL, PostgreSQL vb.) önerilir.
- `localStorage` cihaz/tarayıcı bazlıdır; kullanıcı değiştiğinde tercihleri yeniden seçmek gerekir.

## ❓ SSS

- “Önbellek temizleyince tercihlerim kaybolur mu?”
  - Sadece “önbellek” temizlenirse hayır. “Site verileri / çerezler ve diğer veriler” temizlenirse evet.
- “Sunucu gereksinimi?”
  - PHP olan herhangi bir sunucu. DB gerekmez.

## 📜 Lisans

MIT (tercihine göre güncelleyebilirsin)

Katkılar (PR) ve sorun bildirimleri (Issues) memnuniyetle karşılanır.


