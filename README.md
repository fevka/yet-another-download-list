# Yet Another Download List (YADL)

A professional WordPress download management plugin. Categorize your files, track download counts, and create beautiful download lists.

---

# 🇬🇧 English

## 🚀 Features

- **Easy File Management** - Add, edit, and categorize files
- **Download Counter** - Automatically track how many times each file is downloaded
- **Categories** - Organize your files into categories
- **Shortcode Support** - Easily add download lists to pages and posts
- **Multi-language Support** - Turkish, English, German, Spanish, Dutch
- **5 Different Themes** - Modern, Classic, Minimal, Cards, Compact
- **Dashboard Statistics** - Most downloaded files and summary info
- **Responsive Design** - Perfect display on all devices

---

## 📥 Installation

1. Upload the plugin files to `/wp-content/plugins/yet-another-download-list/` directory
2. Go to **Plugins** menu in WordPress admin panel
3. Activate **Yet Another Download List** plugin
4. **YADL** menu will appear in the left sidebar

---

## 📖 User Guide

### Adding Files

1. Go to **YADL → Files** menu
2. Click **Add New File** button
3. Fill out the form:
   - **Title**: Display name of the file
   - **File URL**: Full URL address of the downloadable file
   - **File Size**: e.g., 2.5 MB, 150 KB
   - **Category**: File category (optional)
4. Click **Save** button

### Adding Categories

1. Go to **YADL → Categories** menu
2. Click **Add New Category** button
3. Enter category name and icon
4. Click **Save** button

### Shortcode Usage

Use shortcodes to add download lists to pages or posts:

#### List All Files
```
[yadl_list]
```

#### List Specific Category
```
[yadl_list category="documents"]
```

#### Set Limit
```
[yadl_list limit="10"]
```

#### Select Theme
```
[yadl_list theme="cards"]
```

Available themes: `modern`, `classic`, `minimal`, `cards`, `compact`

#### All Parameters
```
[yadl_list category="documents" limit="5" theme="modern" orderby="downloads" order="DESC"]
```

| Parameter | Description | Default |
|-----------|-------------|---------|
| `category` | Category slug | All |
| `limit` | Number of files to display | 10 |
| `theme` | Display theme | modern |
| `orderby` | Sort criteria (title, date, downloads) | title |
| `order` | Sort direction (ASC, DESC) | ASC |

---

## ⚙️ Settings

From **YADL → Settings** menu you can configure:

### General Settings
- **Default Theme**: Default appearance of download lists
- **Files Per Page**: Number of files shown in Dashboard

### Button Settings
- **Button Text**: Download button text
- **Button Color**: Button background color
- **Button Text Color**: Button text color

---

## 🎨 Themes

### Modern (Default)
Gradient background, hover effects, and modern look.

### Classic
Traditional table view, clean and simple design.

### Minimal
Very light and minimal design, fast loading.

### Cards
Card-based view, visually rich.

### Compact
Compressed view, space-saving list.

---

## 📊 Dashboard

From **YADL → Dashboard** menu:

- **Total Files**: All files in the system
- **Category Count**: Created categories
- **Total Downloads**: Total download count of all files
- **Top Downloads**: List of popular files
- **Recent Files**: Recently added files

---

## 🔧 Quick Edit

In file or category list:
1. Hover over the relevant row
2. Click the **Edit** icon
3. Make changes in the modal that opens
4. Click **Save** button

---

## 🌐 Multi-language Support

The plugin supports the following languages:
- 🇹🇷 Turkish (tr_TR)
- 🇺🇸 English (en_US)
- 🇩🇪 German (de_DE)
- 🇪🇸 Spanish (es_ES)
- 🇳🇱 Dutch (nl_NL)

The appropriate language is automatically selected based on your WordPress language settings.

---

## 🔒 Security

- All AJAX requests are protected with nonce verification
- File operations go through permission checks
- Prepared statements are used in SQL queries
- User inputs are sanitized

---

## 📝 FAQ

### Download counter not working?
Make sure the file URL is correct. The counter automatically increases when the download link is clicked.

### How to change category icons?
You can enter any emoji or symbol in the icon field in the category edit screen.

### Shortcode not working?
Make sure the plugin is active and the shortcode is written correctly.

### Is file size calculated automatically?
No, you need to enter the file size manually (e.g., 2.5 MB).

---

## 📄 Changelog

### Version 1.0.0
- Initial release
- File and category management
- Download counter
- 5 different themes
- Multi-language support
- Dashboard statistics
- Shortcode system

---

## 📜 License

This plugin is distributed under the GPL v2 or later license.

```
Yet Another Download List is free software: you can redistribute it and/or modify
it under the terms of the GNU General Public License as published by
the Free Software Foundation, either version 2 of the License, or
any later version.
```

---
---
---

# 🇹🇷 Türkçe

Profesyonel bir WordPress indirme yönetimi eklentisi. Dosyalarınızı kategorize edin, indirme sayılarını takip edin ve güzel indirme listeleri oluşturun.

## 🚀 Özellikler

- **Kolay Dosya Yönetimi** - Dosya ekleyin, düzenleyin ve kategorize edin
- **İndirme Sayacı** - Her dosyanın kaç kez indirildiğini otomatik takip edin
- **Kategoriler** - Dosyalarınızı kategorilere ayırın ve düzenli tutun
- **Shortcode Desteği** - Sayfalara ve yazılara kolayca indirme listeleri ekleyin
- **Çoklu Dil Desteği** - Türkçe, İngilizce, Almanca, İspanyolca, Felemenkçe
- **5 Farklı Tema** - Modern, Classic, Minimal, Cards, Compact
- **Dashboard İstatistikleri** - En çok indirilen dosyalar ve özet bilgiler
- **Responsive Tasarım** - Tüm cihazlarda mükemmel görünüm

---

## 📥 Kurulum

1. Eklenti dosyalarını `/wp-content/plugins/yet-another-download-list/` klasörüne yükleyin
2. WordPress yönetim panelinde **Eklentiler** menüsüne gidin
3. **Yet Another Download List** eklentisini etkinleştirin
4. Sol menüde **YADL** menüsü görünecektir

---

## 📖 Kullanım Kılavuzu

### Dosya Ekleme

1. **YADL → Dosyalar** menüsüne gidin
2. **Yeni Dosya Ekle** butonuna tıklayın
3. Formu doldurun:
   - **Başlık**: Dosyanın görünen adı
   - **Dosya URL**: İndirilecek dosyanın tam URL adresi
   - **Dosya Boyutu**: Örn: 2.5 MB, 150 KB
   - **Kategori**: Dosyanın kategorisi (opsiyonel)
4. **Kaydet** butonuna tıklayın

### Kategori Ekleme

1. **YADL → Kategoriler** menüsüne gidin
2. **Yeni Kategori Ekle** butonuna tıklayın
3. Kategori adı ve ikonunu girin
4. **Kaydet** butonuna tıklayın

### Shortcode Kullanımı

İndirme listelerini sayfalara veya yazılara eklemek için shortcode kullanın:

#### Tüm Dosyaları Listele
```
[yadl_list]
```

#### Belirli Kategoriyi Listele
```
[yadl_list category="belgeler"]
```

#### Limit Belirleme
```
[yadl_list limit="10"]
```

#### Tema Seçimi
```
[yadl_list theme="cards"]
```

Kullanılabilir temalar: `modern`, `classic`, `minimal`, `cards`, `compact`

#### Tüm Parametreler
```
[yadl_list category="belgeler" limit="5" theme="modern" orderby="downloads" order="DESC"]
```

| Parametre | Açıklama | Varsayılan |
|-----------|----------|------------|
| `category` | Kategori slug'ı | Tümü |
| `limit` | Gösterilecek dosya sayısı | 10 |
| `theme` | Görünüm teması | modern |
| `orderby` | Sıralama kriteri (title, date, downloads) | title |
| `order` | Sıralama yönü (ASC, DESC) | ASC |

---

## ⚙️ Ayarlar

**YADL → Ayarlar** menüsünden şunları yapabilirsiniz:

### Genel Ayarlar
- **Varsayılan Tema**: İndirme listelerinin varsayılan görünümü
- **Sayfa Başına Dosya**: Dashboard'da gösterilecek dosya sayısı

### Buton Ayarları
- **Buton Metni**: İndirme butonunun yazısı
- **Buton Rengi**: Buton arka plan rengi
- **Buton Yazı Rengi**: Buton metin rengi

---

## 🎨 Temalar

### Modern (Varsayılan)
Gradient arka plan, hover efektleri ve modern görünüm.

### Classic
Geleneksel tablo görünümü, sade ve temiz tasarım.

### Minimal
Çok hafif ve minimal tasarım, hızlı yükleme.

### Cards
Kart tabanlı görünüm, görsel olarak zengin.

### Compact
Sıkıştırılmış görünüm, az yer kaplayan liste.

---

## 📊 Dashboard

**YADL → Dashboard** menüsünden:

- **Toplam Dosya Sayısı**: Sistemdeki tüm dosyalar
- **Kategori Sayısı**: Oluşturulan kategoriler
- **Toplam İndirme**: Tüm dosyaların toplam indirme sayısı
- **En Çok İndirilenler**: Popüler dosyaların listesi
- **Son Eklenenler**: Yeni eklenen dosyalar

---

## 🔧 Hızlı Düzenleme

Dosya veya kategori listesinde:
1. İlgili satırın üzerine gelin
2. **Düzenle** ikonuna tıklayın
3. Açılan modal'da değişiklikleri yapın
4. **Kaydet** butonuna tıklayın

---

## 🌐 Çoklu Dil Desteği

Eklenti aşağıdaki dilleri destekler:
- 🇹🇷 Türkçe (tr_TR)
- 🇺🇸 İngilizce (en_US)
- 🇩🇪 Almanca (de_DE)
- 🇪🇸 İspanyolca (es_ES)
- 🇳🇱 Felemenkçe (nl_NL)

WordPress dil ayarlarınıza göre otomatik olarak uygun dil seçilir.

---

## 🔒 Güvenlik

- Tüm AJAX istekleri nonce doğrulaması ile korunur
- Dosya işlemleri yetki kontrolünden geçer
- SQL sorgularında prepared statements kullanılır
- Kullanıcı girdileri sanitize edilir

---

## 📝 Sık Sorulan Sorular

### İndirme sayacı çalışmıyor?
Dosya URL'sinin doğru olduğundan emin olun. İndirme linki tıklandığında sayaç otomatik artar.

### Kategori ikonları nasıl değiştirilir?
Kategori düzenleme ekranında ikon alanına istediğiniz emoji veya sembolü yazabilirsiniz.

### Shortcode çalışmıyor?
Eklentinin aktif olduğundan ve shortcode'un doğru yazıldığından emin olun.

### Dosya boyutu otomatik hesaplanıyor mu?
Hayır, dosya boyutunu manuel olarak girmeniz gerekmektedir (örn: 2.5 MB).

---

## 📄 Değişiklik Günlüğü

### Versiyon 1.0.0
- İlk sürüm
- Dosya ve kategori yönetimi
- İndirme sayacı
- 5 farklı tema
- Çoklu dil desteği
- Dashboard istatistikleri
- Shortcode sistemi

---

## 👨‍💻 Destek

Sorularınız veya önerileriniz için iletişime geçebilirsiniz.

---

## 📜 Lisans

Bu eklenti GPL v2 veya üzeri lisansı altında dağıtılmaktadır.

```
Yet Another Download List is free software: you can redistribute it and/or modify
it under the terms of the GNU General Public License as published by
the Free Software Foundation, either version 2 of the License, or
any later version.
```