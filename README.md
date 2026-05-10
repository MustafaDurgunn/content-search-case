# İçerik Arama ve Skorlama Sistemi

Symfony tabanlı bu proje, JSON ve XML provider'lardan gelen içerikleri tek bir yapıda birleştirip normalize eden, skorlayan ve API üzerinden arama yapılabilmesini sağlayan bir içerik yönetim sistemidir.

---

# Özellikler

- Çoklu provider desteği
- JSON ve XML veri işleme
- Veri normalize etme katmanı
- Dinamik skor hesaplama sistemi
- Arama API’si
- Filtreleme
- Pagination desteği
- Dashboard ekranı
- Doctrine ORM entegrasyonu
- MySQL / MariaDB desteği
- Rate limiting
- Retry / backoff mekanizması
- Cache desteği
- Logging sistemi
- PHPUnit test desteği

---

# Kullanılan Teknolojiler

- PHP 8.2
- Symfony 7
- MySQL / MariaDB
- Doctrine ORM
- Twig
- PHPUnit

---

# Kurulum

## Paketleri yükleme

```bash
composer install
```

## Veritabanı bağlantısı

`.env` dosyasını düzenleyin:

```env
DATABASE_URL="mysql://root:@127.0.0.1:3306/content_search_case?serverVersion=10.4.32-MariaDB&charset=utf8mb4"
```

## Migration çalıştırma

```bash
php bin/console doctrine:migrations:migrate
```

## Provider verilerini içeri aktarma

```bash
php bin/console app:import-contents
```

## Projeyi çalıştırma

```bash
php -S 127.0.0.1:8000 -t public
```

---

# API Endpointleri

## İçerik Arama

```http
GET /api/search
```

## Parametreler

| Parametre | Açıklama |
|---|---|
| q | Başlık/provider içerisinde arama yapar ve alakalılık skoru üretir |
| type | İçerik türüne göre filtreleme |
| page | Sayfalama |
| limit | Sayfa başına kayıt sayısı |

## Örnek Kullanım

```http
/api/search?q=Go&type=video&page=1&limit=5
```

---

# Dashboard

```http
/dashboard
```

Dashboard ekranında:

- içerik listesi
- provider bilgisi
- skor
- görüntülenme
- beğeni sayıları

görüntülenebilir.

---

# Mimari Kararlar

## Provider yaklaşımı

Case PDF’inde verilen mock JSON/XML provider içerikleri `data/` klasöründe lokal fixture olarak tutulmuştur. Bu tercih, projenin dış ağ bağımlılığı olmadan kurulup test edilebilmesi için yapılmıştır.

Provider katmanı `ProviderInterface` üzerinden genişletilebilir yapıdadır. Yeni bir provider eklemek için `App\Provider\ProviderInterface` implementasyonu oluşturmak yeterlidir; servis container provider sınıflarını otomatik olarak `app.content_provider` etiketiyle import sürecine dahil eder.

## Skorlama ve sıralama

İçerik skoru aşağıda verilen formüle göre hesaplanır:

```text
Final Skor = (Temel Puan * İçerik Türü Katsayısı) + Güncellik Puanı + Etkileşim Puanı
```

Arama sorgusu gönderildiğinde API önce alakalılık skoruna, sonra içerik skoruna göre sıralama yapar. Exact title eşleşmesi, başlık başlangıcı eşleşmesi, başlık içinde geçme ve provider eşleşmesi ayrı ağırlıklarla değerlendirilir.

## Veri bütünlüğü

`provider + external_id` alanları için unique index eklenmiştir. Böylece aynı provider kaydı tekrar import edildiğinde duplicate kayıt oluşması engellenir. Skor ve tür bazlı listeleme için ek index’ler tanımlanmıştır.

## Teknoloji tercihleri

- Symfony, hızlı geliştirme, güçlü dependency injection ve console command desteği nedeniyle tercih edildi.
- Doctrine ORM, migration ve entity yönetimini standartlaştırmak için kullanıldı.
- MySQL/MariaDB, case gereksinimleriyle uyumlu kalıcı veri saklama çözümü olarak seçildi.
- PHPUnit, skor ve relevance gibi iş kurallarını net beklenen değerlerle test etmek için kullanıldı.

---

# Test Çalıştırma

```bash
php bin/phpunit
```

---

# Mimari Yapı

```text
Provider
    ↓
Normalizer
    ↓
Score Service
    ↓
Database
    ↓
API / Dashboard
```

---

# Proje Notları

Sistem genişletilebilir mimariyle geliştirilmiştir. Yeni provider eklemek için yalnızca yeni bir provider sınıfı oluşturulması yeterlidir.

Farklı veri formatları normalize edilerek tek veri modeli altında birleştirilmiştir.

Production senaryoları için cache, retry/backoff, logging ve request limiting desteği eklenmiştir.
