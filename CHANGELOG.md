# Changelog

## 1.0.1 — 2026-12-03

**[EN]**
- "Allowed countries" is now a searchable multi-select. Click the box and type a country name or code, e.g. Thailand, Laos or TH, to add it. Leave it empty to allow every country.
- "Default country" is now a searchable list as well.
- The settings descriptions now include examples.
- Values saved by 1.0.0 (such as "TH,LA") are read automatically.

**[TH]**
- "ประเทศที่อนุญาต" เปลี่ยนเป็นช่องเลือกหลายประเทศแบบพิมพ์ค้นได้ คลิกแล้วพิมพ์ชื่อประเทศหรือรหัส เช่น Thailand, Laos หรือ TH เพื่อเพิ่ม เว้นว่างไว้ = อนุญาตทุกประเทศ
- "ประเทศเริ่มต้น" เปลี่ยนเป็นรายการที่พิมพ์ค้นได้เช่นกัน
- คำอธิบายในหน้าตั้งค่ามีตัวอย่างแล้ว
- ค่าที่บันทึกไว้จากเวอร์ชัน 1.0.0 (เช่น "TH,LA") ยังอ่านได้ตามเดิม

## 1.0.0 — 2026-12-03

**[EN]**
- New custom field type for Joomla 4.4 / 5 / 6: Country → level 1 → level 2 → level 3 (up to 6 levels).
- Data for 250 countries and their states or provinces (multi-level). Full data for Thailand: province, district, subdistrict and postcode.
- Postcode lookup. If the postcode matches one place, the address is filled in. If it matches several, the user picks one. Choosing a subdistrict fills in the postcode.
- A text box appears for any level that has no list.
- Names follow the site language: Thai names on a th-TH site, translated or English names otherwise.
- Server-side clean-up and strict validation. Only the codes are trusted, and the names are rewritten from the data.
- Values are stored as versioned JSON, with codes plus a name snapshot.
- Works in subforms and in any extension's form XML.
- `GeoValue` and `GeoData` helpers for developers.
- `tools/build-data.php`: builds the data from dr5hn (ODbL), kongvut (MIT) and your own CSV files. Optional world cities and a country filter.

**[TH]**
- ฟิลด์แบบใหม่สำหรับ Joomla 4.4 / 5 / 6: ประเทศ → ระดับ 1 → ระดับ 2 → ระดับ 3 (ได้สูงสุด 6 ระดับ)
- ข้อมูล 250 ประเทศพร้อมรัฐหรือจังหวัด (หลายระดับ) ประเทศไทยมีครบทั้งจังหวัด อำเภอ ตำบล และรหัสไปรษณีย์
- ค้นจากรหัสไปรษณีย์ ถ้ารหัสตรงกับพื้นที่เดียวจะเติมที่อยู่ให้ ถ้าตรงหลายพื้นที่ให้ผู้ใช้เลือก และเลือกตำบลแล้วจะเติมรหัสไปรษณีย์ให้
- ระดับที่ไม่มีรายการจะแสดงช่องให้พิมพ์เอง
- ชื่อแสดงตามภาษาของเว็บ เว็บภาษาไทยใช้ชื่อไทย นอกนั้นใช้ชื่อแปลหรือภาษาอังกฤษ
- ทำความสะอาดค่าและตรวจสอบเข้มงวดฝั่งเซิร์ฟเวอร์ เชื่อเฉพาะรหัส แล้วเขียนชื่อจากข้อมูลทับ
- บันทึกค่าเป็น JSON ที่มีเวอร์ชัน เก็บรหัสพร้อมสำเนาชื่อ
- ใช้ใน subform และในฟอร์ม XML ของส่วนขยายอื่นได้
- มี helper `GeoValue` และ `GeoData` สำหรับนักพัฒนา
- `tools/build-data.php` สร้างข้อมูลจาก dr5hn (ODbL), kongvut (MIT) และ CSV ของเราเอง เลือกเพิ่มเมืองทั่วโลกหรือกรองเฉพาะบางประเทศได้
