# Changelog

## 1.2.0 — 2026-12-03

**[EN]**
- Language switch (ไทย | EN) on the plugin settings; Thai or English country names in the settings and in the address picker on back-end screens follow the switch, following the Colorpack design standard §5. The choice is remembered and shared by every Colorpack extension, and it changes only this extension's own text; the rest of the Joomla back end keeps its language.

**[TH]**
- ปุ่มสลับภาษา (ไทย | EN) ที่หน้าตั้งค่าปลั๊กอิน และชื่อประเทศในหน้าตั้งค่ากับช่องเลือกที่อยู่ในหลังบ้านเปลี่ยนตามปุ่มนี้ ตามมาตรฐานการออกแบบ Colorpack ข้อ 5 ระบบจำค่าที่เลือกไว้และใช้ร่วมกับทุก extension ของ Colorpack โดยเปลี่ยนเฉพาะข้อความของ extension นี้ ส่วนอื่นของหลังบ้าน Joomla ใช้ภาษาเดิม

## 1.1.1 — 2026-12-03

**[EN]**
- "Allowed countries" in the plugin and field settings now uses the same autosuggest as the address field. Type a country in Thai, English, any of 36 languages, or as a code (e.g. ไทย, Laos, กัมพู, burma, VN) and pick it. Chosen countries appear as chips that you remove with ×, or with Backspace while the box is empty. Countries already chosen are left out of the suggestions.
- "Default country" is an autosuggest box as well.
- The settings still save the standard <select> inside the box, so they also work without JavaScript, and values from older versions are kept.

**[TH]**
- "ประเทศที่อนุญาต" ในหน้าตั้งค่าปลั๊กอินและตั้งค่าฟิลด์ ใช้ช่องแนะนำอัตโนมัติแบบเดียวกับฟิลด์ที่อยู่แล้ว พิมพ์ชื่อประเทศภาษาไทย อังกฤษ หรือภาษาอื่นใน 36 ภาษา หรือพิมพ์รหัส (เช่น ไทย, Laos, กัมพู, burma, VN) แล้วเลือก ประเทศที่เลือกแสดงเป็นป้าย กด × เพื่อลบ หรือกด Backspace ตอนช่องว่าง ประเทศที่เลือกแล้วจะไม่ขึ้นในรายการแนะนำซ้ำ
- "ประเทศเริ่มต้น" เป็นช่องแนะนำอัตโนมัติเช่นกัน
- ค่ายังบันทึกผ่าน <select> มาตรฐานที่อยู่ในช่อง จึงใช้ได้แม้ไม่มี JavaScript และค่าจากเวอร์ชันก่อนยังใช้ได้ตามเดิม

## 1.1.0 — 2026-12-03

**[EN]**
- Autosuggest input, now the default. Type part of a name in any language, or a code, and pick from the suggestions. Examples: "เชียง" suggests Chiang Rai and Chiang Mai, "mueang" finds เมืองเชียงใหม่, "ลาว" finds Laos, and "osa" finds Ōsaka.
- Keyboard and screen-reader support follows the WAI-ARIA combobox pattern: ↑ ↓ Enter Esc Tab. Pressing Enter inside the list never submits the form.
- New setting "Input style": Autosuggest or Drop-down list (the old behaviour).
- Country names in 36 languages from Unicode CLDR, including Thai, Lao, Khmer, Burmese and Vietnamese. A Thai site now lists ลาว, กัมพูชา, ญี่ปุ่น and so on, and "Allowed countries" can be searched by Thai name.
- tools/build-data.php: new --cldr provider, included in --download.

**[TH]**
- ช่องเลือกแบบแนะนำอัตโนมัติ (ตั้งเป็นค่าเริ่มต้น) พิมพ์บางส่วนของชื่อในภาษาใดก็ได้ หรือพิมพ์รหัส แล้วเลือกจากรายการที่แนะนำ ตัวอย่าง: "เชียง" ได้เชียงราย เชียงใหม่ / "mueang" ได้เมืองเชียงใหม่ / "ลาว" ได้ลาว / "osa" ได้ Ōsaka
- รองรับแป้นพิมพ์และโปรแกรมอ่านหน้าจอตามแบบ WAI-ARIA combobox: ↑ ↓ Enter Esc Tab และกด Enter ในรายการจะไม่ส่งฟอร์ม
- ตั้งค่าใหม่ "รูปแบบช่องเลือก": แนะนำอัตโนมัติ หรือดรอปดาวน์ (แบบเดิม)
- ชื่อประเทศ 36 ภาษาจาก Unicode CLDR รวมไทย ลาว เขมร พม่า เวียดนาม เว็บภาษาไทยจะแสดง ลาว กัมพูชา ญี่ปุ่น ฯลฯ และค้น "ประเทศที่อนุญาต" ด้วยชื่อภาษาไทยได้
- tools/build-data.php: เพิ่มแหล่งข้อมูล --cldr (ดาวน์โหลดให้พร้อมกับ --download)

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
