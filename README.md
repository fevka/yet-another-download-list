# Yet Another Download List (YADL)

A professional and lightweight WordPress download management plugin. Categorize your files, track download counts automatically, and display them with beautiful responsive themes.

---

# 🇬🇧 English

## 🚀 Features

- **Easy File Management** - Add, edit, delete, and duplicate files with one click.
- **Automatic File Size** - Plugin automatically calculates file size from the URL.
- **Download Counter** - Real-time tracking of download numbers for every file.
- **Category Tree** - Organize files into hierarchical categories with custom icons.
- **Drag & Drop Ordering** - Easily sort your files and categories by dragging.
- **Shortcode System** - Display lists anywhere using `[yadl_list]` with advanced filters.
- **3 Premium Themes** - Modern Card, Minimal List, and Table Style.
- **Multi-language** - Full support for English, Turkish, German, Spanish, and Dutch.
- **Dashboard Review** - Quick overview of total stats, top downloads, and recent files.

---

## 📥 Installation

1. Upload the plugin folder to `/wp-content/plugins/`.
2. Activate **Yet Another Download List** from the WordPress Plugins menu.
3. Access the **YADL** menu from your admin sidebar.

---

## 📖 How to Use

### Managing Files
1. Navigate to **YADL → Files**.
2. Click **Add New File**.
3. Enter a **Title**, the **File URL**, and optional **Additional Info**.
4. Select a **Category** and click **Save**.
5. *Note: File size is calculated automatically when you save, provided the URL is public.*

### Managing Categories
1. Navigate to **YADL → Categories**.
2. Create categories with names and **Icons** (emojis supported).
3. Use the list to manage parent/child relationships and sorting.

### Displaying Lists (Shortcode)
Add the following to any page or post editor:

- **Basic List:** `[yadl_list]`
- **By Category:** `[yadl_list category="software"]` (uses category slug)
- **Specific Theme:** `[yadl_list theme="table-style"]`
- **Limit Items:** `[yadl_list limit="5"]`

**Available Parameters:**
| Parameter | Description | Options | Default |
|-----------|-------------|---------|---------|
| `theme` | Visual style | modern-card, minimal-list, table-style | modern-card |
| `category`| Filter by slug | (category slug) | all |
| `limit` | Max items | (number) | 50 |
| `orderby` | Sort by | title, date, downloads, menu_order | menu_order |
| `order` | Direction | ASC, DESC | ASC |

---

## ⚙️ Settings & Customization

- **Default Theme:** Set the global style for all lists from Settings page.
- **Button Styling:** Customize "Download" button text, background color, and text color.
- **Dashboard Management:** Reset all download statistics or clear cache from the Dashboard top actions.

---

## 🎨 Theme Preview

- **Modern Card:** Sleek cards with gradients and interactive hover states. Best for showcasing items visually.
- **Minimal List:** Clean, simple text-based list. Best for straightforward file listings.
- **Table Style:** Professional tabular layout. Best for archives or data-heavy lists.

---

## 🔒 Security & Performance
- Full **Nonce** protection for all admin actions.
- **Sanitized** inputs and **Prepared** SQL queries.
- **Cached** dashboard statistics for lightning-fast admin loads.

---

## 📝 FAQ

**Q: Does it support remote URLs?**
**A:** Yes, you can use any valid public URL.

**Q: How do I duplicate a file?**
**A:** Hover over a file in the list and click the **Duplicate** (copy) icon.

**Q: How can I reset download counts?**
**A:** Go to **YADL → Dashboard** and click the **Reset All Stats** button.

---

## 📜 License
GNU General Public License v2 or later.

---
---
---

# 🇹🇷 Türkçe

Profesyonel ve hafif bir WordPress indirme yönetim eklentisi. Dosyalarınızı kategorize edin, indirme sayılarını otomatik takip edin ve şık, duyarlı temalarla sergileyin.

## 🚀 Özellikler

- **Kolay Dosya Yönetimi** - Tek tıkla dosya ekleyin, düzenleyin, silin ve kopyalayın.
- **Otomatik Dosya Boyutu** - Eklenti, URL üzerinden dosya boyutunu otomatik hesaplar.
- **İndirme Sayacı** - Her dosya için gerçek zamanlı indirme takibi.
- **Kategori Ağacı** - Özel ikonlarla hiyerarşik kategoriler oluşturun.
- **Sürükle-Bırak Sıralama** - Dosya ve kategorileri sürükleyerek kolayca sıralayın.
- **Shortcode Sistemi** - `[yadl_list]` ile gelişmiş filtreleme seçeneklerini kullanın.
- **3 Farklı Tema** - Modern Kart, Minimal Liste ve Tablo Görünümü.
- **Çoklu Dil** - İngilizce, Türkçe, Almanca, İspanyolca ve Felemenkçe desteği.
- **Dashboard** - Toplam istatistikler, en çok indirilenler ve son dosyalar özeti.

---

## 📥 Kurulum

1. Eklenti klasörünü `/wp-content/plugins/` dizinine yükleyin.
2. WordPress Eklentiler menüsünden **Yet Another Download List** eklentisini etkinleştirin.
3. Yan menüdeki **YADL** panelinden yönetime başlayın.

---

## 📖 Nasıl Kullanılır?

### Dosyaları Yönetme
1. **YADL → Dosyalar** menüsüne gidin.
2. **Yeni Dosya Ekle** butonuna tıklayın.
3. **Başlık**, **Dosya URL** ve isteğe bağlı **Ek Bilgi** alanlarını doldurun.
4. Bir **Kategori** seçin ve **Kaydet**'e basın.
5. *Not: Dosya boyutu, public bir URL girildiğinde otomatik hesaplanacaktır.*

### Kategorileri Yönetme
1. **YADL → Kategoriler** menüsüne gidin.
2. İsim ve **İkon** (emoji destekli) belirleyerek kategoriler oluşturun.
3. Listeyi kullanarak alt/üst ilişkilerini ve sıralamayı yönetin.

### Listeleri Görüntüleme (Shortcode)
Herhangi bir sayfa veya yazı düzenleyicisine şunları ekleyin:

- **Temel Liste:** `[yadl_list]`
- **Kategoriye Göre:** `[yadl_list category="yazilim"]` (kategori kısa adını kullanır)
- **Özel Tema:** `[yadl_list theme="minimal-list"]`
- **Limit Belirleme:** `[yadl_list limit="5"]`

**Kullanılabilir Parametreler:**
| Parametre | Açıklama | Seçenekler | Varsayılan |
|-----------|----------|------------|------------|
| `theme` | Görsel stil | modern-card, minimal-list, table-style | modern-card |
| `category`| Kategori adı | (slug/kısa ad) | all |
| `limit` | Öge limit | (sayı) | 50 |
| `orderby` | Sıralama | title, date, downloads, menu_order | menu_order |
| `order` | Yön | ASC, DESC | ASC |

---

## ⚙️ Ayarlar ve Özelleştirme

- **Varsayılan Tema:** Tüm listeler için genel stili Ayarlar sayfasından belirleyin.
- **Buton Tasarımı:** İndirme butonu metni, arka plan rengi ve yazı rengini özelleştirin.
- **Veri Yönetimi:** Dashboard üzerindeki butonlarla tüm istatistikleri sıfırlayabilir veya önbelleği temizleyebilirsiniz.

---

## 🎨 Temalar

- **Modern Card:** Gradyanlar ve efektlerle şık kartlar. Görsel sunum için idealdir.
- **Minimal List:** Sade, metin odaklı liste. Basit dosya listelemeleri için idealdir.
- **Table Style:** Profesyonel tablo düzeni. Arşivler veya veri ağırlıklı listeler için uygundur.

---

## 🔒 Güvenlik ve Performans
- Tüm admin işlemleri için **Nonce** koruması.
- **Sanitize** edilmiş girdiler ve güvenli SQL sorguları.
- Hızlı panel yüklemesi için **Önbelleğe alınmış** (cached) dashboard verileri.

---

## 📝 Sık Sorulan Sorular

**S: Dış URL'leri destekliyor mu?**
**C:** Evet, herhangi bir geçerli genel URL kullanabilirsiniz.

**S: Bir dosyayı nasıl kopyalarım?**
**C:** Listedeki dosyanın üzerine gelin ve **Kopyala** (duplicate) ikonuna tıklayın.

**S: İndirme sayılarını nasıl sıfırlarım?**
**C:** **YADL → Dashboard** menüsüne gidin ve **Tüm İstatistikleri Sıfırla** butonuna basın.

---

## 📜 Lisans
GNU General Public License v2 veya sonrası.