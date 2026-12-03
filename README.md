# Colorpack Geo Address — Joomla custom field

[EN] An address field for Joomla 4.4 / 5 / 6: **Country → Province/State → District → Subdistrict**, for every country. It uses open data and has postcode lookup, free-text fallback and server-side validation.
[TH] ฟิลด์ที่อยู่สำหรับ Joomla 4.4 / 5 / 6: **ประเทศ → จังหวัด/รัฐ → อำเภอ → ตำบล** ใช้ได้ทุกประเทศ ใช้ข้อมูลเปิด ค้นจากรหัสไปรษณีย์ได้ ถ้าไม่มีรายการก็พิมพ์เองได้ และตรวจสอบค่าฝั่งเซิร์ฟเวอร์

[![Buy me a coffee](https://img.shields.io/badge/Buy%20me%20a%20coffee-FFDD00?logo=buymeacoffee&logoColor=000)](https://buymeacoffee.com/cheuachatchai)

---

## How it works / หลักการ

| | EN | TH |
|---|---|---|
| Data | Each parent level is stored as its own small static JSON file (`data/TH/1001.json` holds the children of 1001). The browser loads only the levels the user opens. This is the same approach as Google's address data service (libaddressinput). | ข้อมูลเป็นไฟล์ JSON เล็กๆ แยกตามระดับแม่ (`data/TH/1001.json` = ตำบลในเขตพระนคร) เบราว์เซอร์โหลดเฉพาะระดับที่เปิดดู แนวเดียวกับ Google libaddressinput |
| No DB | The data needs no tables, no AJAX endpoint and no PHP work while picking. Browsers and CDNs can cache the files, so it runs well on shared hosting. | ไม่มีตาราง ไม่มี AJAX ไม่กิน PHP ตอนเลือก แคชได้ทั้งเบราว์เซอร์และ CDN เหมาะกับ shared hosting |
| Stored value | JSON that holds the stable **codes** plus a snapshot of the names (see below). | JSON เก็บ **รหัส** ที่คงที่ และสำเนาชื่อไว้ |
| Fallback | If a country has no list for a level, the field shows a text box for it. If the data cannot be loaded, the stored value is never touched. | ประเทศไหนไม่มีรายการระดับนั้น จะเปิดช่องพิมพ์แทน ถ้าโหลดข้อมูลไม่ได้ จะไม่แตะค่าเดิม |
| Security | The server trusts only the codes. It checks each code against the data and replaces the names with the ones from the data. | เซิร์ฟเวอร์เชื่อแค่รหัส ตรวจกับข้อมูลจริง แล้วเขียนชื่อจากข้อมูลทับ |

### Stored value (schema v1) / ค่าที่บันทึก

```json
{"v":1,
 "country":{"c":"TH","n":"Thailand","l":"ประเทศไทย"},
 "levels":[
   {"c":"10","n":"Bangkok","l":"กรุงเทพมหานคร"},
   {"c":"1001","n":"Phra Nakhon","l":"พระนคร","x":"เขต"},
   {"c":"100101","n":"Phra Borom Maha Ratchawang","l":"พระบรมมหาราชวัง","x":"แขวง"}],
 "postcode":"10200","line":"99/1 ถนนหน้าพระลาน"}
```

`c` = code (ISO 3166 / DOPA codes, …), `n` = international name, `l` = local name, `x` = local prefix. A level without `c` was typed by the user. The `v` key leaves room for later schema changes.
`c` = รหัส, `n` = ชื่อสากล, `l` = ชื่อท้องถิ่น, `x` = คำนำหน้า (เขต/แขวง/อำเภอ/ตำบล/จังหวัด) ระดับที่ไม่มี `c` คือข้อความที่ผู้ใช้พิมพ์เอง

## Data included / ข้อมูลที่ให้มา

| Source | Covers | License |
|---|---|---|
| [dr5hn/countries-states-cities-database](https://github.com/dr5hn/countries-states-cities-database) | 250 countries, ~5,300 states/provinces (multi-level, e.g. France region → department), 19 name translations, postcode regex | ODbL-1.0 |
| [Unicode CLDR](https://github.com/unicode-org/cldr-json) | Country names in 36 languages (Thai, Lao, Khmer, …) | Unicode-3.0 |
| [kongvut/thai-province-data](https://github.com/kongvut/thai-province-data) | Thailand: 77 provinces, 928 districts, 7,436 subdistricts with postcodes | MIT |

Bundled build: about 2.5 MB of JSON in 1,446 files. Cities for the whole world (~150k) are an optional build (`--with-cities`).
ชุดที่ให้มามีขนาดประมาณ 2.5 MB รวม 1,446 ไฟล์ ถ้าต้องการเมืองทั่วโลก (~150k) ให้สร้างเพิ่มด้วย `--with-cities`

> **ODbL:** show the credit “Data by Countries States Cities Database (ODbL)” somewhere on the site, for example on the privacy or credits page. If you publish a modified copy of the database, it must stay under ODbL.
> **ODbL:** ต้องใส่เครดิต “Data by Countries States Cities Database (ODbL)” ไว้ที่ใดที่หนึ่งบนเว็บ ถ้าเผยแพร่ฐานข้อมูลที่แก้ไขแล้ว ต้องใช้ ODbL ต่อ

## Install / ติดตั้ง

1. Install `plg_fields_colorpackgeo-1.1.1.zip` in *System → Install → Extensions*. ติดตั้งไฟล์ zip
2. Enable *Fields - Colorpack Geo Address*. Set the defaults there (default country TH, 3 levels, …). เปิดใช้ปลั๊กอินและตั้งค่าเริ่มต้น
3. In *Content → Fields → New*, choose type **Address – Country / Province / District**. Each field can override any setting. สร้างฟิลด์ใหม่แล้วเลือกประเภทนี้ ตั้งค่าแยกรายฟิลด์ได้

Requirements: Joomla 4.4+, 5.x, 6.x; PHP 7.4+. Joomla 3 is not supported.
ต้องใช้ Joomla 4.4+, 5.x, 6.x และ PHP 7.4 ขึ้นไป ไม่รองรับ Joomla 3

### Settings / ตั้งค่า

| Setting | EN | TH |
|---|---|---|
| Allowed countries | Autosuggest with chips: type *Thailand*, *ไทย*, *Laos*, *KH* … and pick. Stored as `TH,LA,KH`. Empty = all | ช่องแนะนำอัตโนมัติแบบป้าย: พิมพ์ *ไทย*, *ลาว*, *Laos*, *KH* … แล้วเลือก ระบบเก็บเป็น `TH,LA,KH` เว้นว่าง = ทุกประเทศ |
| Number of levels / Required levels | Levels to collect / levels that must be filled (only where that level exists) | จำนวนระดับ / ระดับที่บังคับ (บังคับเฉพาะที่มีจริง) |
| Free text where no list | Text box for levels without data | ช่องพิมพ์เมื่อไม่มีรายการ |
| Postcode | In Thailand, typing a postcode fills in the address, and choosing a subdistrict fills in the postcode | พิมพ์รหัสไปรษณีย์แล้วเติมที่อยู่ เลือกตำบลแล้วเติมรหัส |
| Names | Auto: Thai names on a th-TH site, translated or English names otherwise | อัตโนมัติ: เว็บภาษาไทยใช้ชื่อไทย นอกนั้นใช้ชื่อแปลหรือภาษาอังกฤษ |
| Input style | **Autosuggest** (default): type any part of a name in any language, or a code. Drop-down: classic select | **แนะนำอัตโนมัติ** (ค่าเริ่มต้น): พิมพ์บางส่วนของชื่อภาษาใดก็ได้หรือรหัส / ดรอปดาวน์: แบบเดิม |
| Strict validation | Server checks the codes against the data | ตรวจรหัสกับข้อมูลบนเซิร์ฟเวอร์ |
| Data folder / Data URL | Custom data set or CDN | ใช้ชุดข้อมูลเองหรือ CDN |

## Use in your own extension / ใช้ในส่วนขยายของเราเอง (เช่น com_membership)

```xml
<field name="address" type="colorpackgeo"
       addfieldprefix="Colorpack\Plugin\Fields\Colorpackgeo\Field"
       label="Address" countries="TH,LA,KH" default_country="TH"
       levels="3" min_levels="3" show_postcode="1" show_line="1" required="true" />
```

```php
use Colorpack\Plugin\Fields\Colorpackgeo\Helper\GeoValue;

echo htmlspecialchars(GeoValue::format($row->address, ['lang' => 'th-TH']));
// 99/1 ถนนหน้าพระลาน แขวงพระบรมมหาราชวัง เขตพระนคร กรุงเทพมหานคร 10200 ประเทศไทย
$provinceCode = GeoValue::decode($row->address)['levels'][0]['c'] ?? null; // "10"
```

Filter articles by province (MySQL 5.7+ / MariaDB 10.2+) / กรองบทความตามจังหวัด:

```sql
SELECT item_id FROM #__fields_values
WHERE field_id = 7 AND JSON_UNQUOTE(JSON_EXTRACT(value, '$.levels[0].c')) = '10';
```

Overrides / override ได้:
- Output: `templates/<tpl>/html/plg_fields_colorpackgeo/colorpackgeo.php`
- Input: `templates/<tpl>/html/layouts/plugins/fields/colorpackgeo/field.php`
- JS event: `colorpack-geo:change` (`event.detail` = the value)

## Build / update data — สร้าง/อัปเดตข้อมูล

```bash
cd tools
php build-data.php --download --out=../plugin/media/data            # default set / ชุดมาตรฐาน
php build-data.php --download --with-cities --out=/path/to/data      # + world cities / เพิ่มเมืองทั่วโลก
php build-data.php --download --csv=examples/custom-country.csv --out=../plugin/media/data
php build-data.php --download --only=TH,LA,KH,MM,VN --out=...        # smaller / เล็กลง
```

To add or override a country, use a CSV with the columns `country,level,code,parent,name,local,prefix,postcode,type`. A country in the CSV replaces that country's whole tree. A row with level 0 describes the country itself. Codes must be unique within a country and must never change, because they are what gets stored.
เพิ่มหรือแทนที่ประเทศด้วย CSV ได้ ประเทศที่อยู่ใน CSV จะถูกแทนที่ทั้งต้น แถว level 0 คือข้อมูลของประเทศเอง รหัสต้องไม่ซ้ำภายในประเทศและห้ามเปลี่ยน เพราะรหัสคือสิ่งที่ถูกบันทึก

To keep a custom build safe from updates, put it in `images/colorpackgeo-data` and set *Data folder* to that path.
ถ้าสร้างข้อมูลเอง ให้วางไว้ที่ `images/colorpackgeo-data` แล้วตั้ง *โฟลเดอร์ข้อมูล* ไปที่นั่น อัปเดตปลั๊กอินจะได้ไม่ทับ

## Roadmap ideas / ต่อยอด

- GeoNames / OpenStreetMap provider for level 2–3 in more countries · ตัวดึงข้อมูล GeoNames/OSM สำหรับระดับ 2–3 ในอีกหลายประเทศ
- Searchable select (type to filter) for very long lists · ช่องเลือกที่พิมพ์ค้นได้สำหรับรายการยาว
- Smart search filter module (by province) · โมดูลกรองตามจังหวัด
- Lat/long per item for maps · พิกัดของแต่ละพื้นที่สำหรับแผนที่

---

© 2026 บริษัท คัลเลอร์แพค ครีเอชั่น จำกัด / COLORPACK CREATION CO., LTD. — [colorpack.co.th](https://colorpack.co.th/)
Code: GPL-2.0-or-later. Data: see `media/plg_fields_colorpackgeo/data/manifest.json`.
