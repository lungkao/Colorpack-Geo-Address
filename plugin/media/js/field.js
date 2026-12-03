/**
 * Colorpack Geo Address — address picker (Country → level 1 → level 2 → …)
 *
 * A custom element, so it also starts by itself inside subforms, modals and
 * anything added to the page later. No dependencies.
 *
 * (C) 2026 COLORPACK CREATION CO., LTD. — https://colorpack.co.th/
 * License: GNU General Public License version 2 or later
 */
(() => {
  'use strict';

  if (window.customElements && customElements.get('colorpack-geo')) {
    return;
  }

  const cache = new Map();

  /** fetch JSON once per URL; a failed request is not cached */
  const load = (url) => {
    if (!cache.has(url)) {
      cache.set(url, fetch(url, { credentials: 'same-origin' })
        .then((r) => {
          if (!r.ok) {
            const e = new Error(`HTTP ${r.status} ${url}`);
            e.status = r.status;
            throw e;
          }
          return r.json();
        })
        .catch((e) => {
          cache.delete(url);
          throw e;
        }));
    }
    return cache.get(url);
  };

  /** like load() but a missing file (404) resolves to null */
  const loadOptional = (url) => load(url).catch((e) => {
    if (e.status === 404) {
      return null;
    }
    throw e;
  });

  const el = (tag, attrs = {}, ...kids) => {
    const n = document.createElement(tag);
    Object.entries(attrs).forEach(([k, v]) => {
      if (v === false || v === null || v === undefined) return;
      if (k === 'class') n.className = v;
      else if (k === 'text') n.textContent = v;
      else n.setAttribute(k, v === true ? '' : v);
    });
    kids.flat().forEach((k) => k && n.append(k));
    return n;
  };

  const parseValue = (raw) => {
    if (!raw) return null;
    try {
      const v = JSON.parse(raw);
      return v && typeof v === 'object' ? v : null;
    } catch (e) {
      return { line: String(raw) }; // old plain-text value
    }
  };

  let uid = 0;

  class ColorpackGeo extends HTMLElement {
    connectedCallback() {
      if (this.started) return;
      this.started = true;
      this.start().catch((e) => this.fail(e));
    }

    async start() {
      this.cfg = JSON.parse(this.dataset.config || '{}');
      this.i18n = this.cfg.i18n || {};
      this.input = this.querySelector('[data-cpgeo-value]');
      this.value = parseValue(this.input.value) || {};
      this.uid = this.input.id || `cpgeo${++uid}`;

      const lang = this.cfg.lang || document.documentElement.lang || 'en';
      this.lang = lang;
      this.langPrimary = lang.split('-')[0].toLowerCase();
      this.langRegion = (lang.split('-')[1] || '').toUpperCase();
      try {
        this.collator = new Intl.Collator(lang, { sensitivity: 'base', numeric: true });
      } catch (e) {
        this.collator = new Intl.Collator('en');
      }

      this.rows = [];  // [{wrap, control, items: Map|null}]
      this.meta = null;

      const list = await load(this.url('countries.json'));
      const allowed = (this.cfg.countries || []).filter(Boolean);
      this.countries = new Map(
        (list.items || [])
          .filter((c) => !allowed.length || allowed.includes(c.c))
          .map((c) => [c.c, c]),
      );

      this.build();

      const stored = this.value.country && this.value.country.c;
      let cc = stored || this.cfg.defaultCountry || '';
      if (!this.countries.has(cc)) cc = this.countries.size === 1 ? [...this.countries.keys()][0] : '';
      if (stored && !this.countries.has(stored)) {
        // keep a stored country that is no longer allowed/known visible instead of dropping it
        this.countries.set(stored, { c: stored, n: this.value.country.n || stored, l: this.value.country.l, legacy: 1 });
        this.fillCountries();
        cc = stored;
      }

      this.countrySel.value = cc;
      await this.setCountry(cc, true);
      this.querySelector('.cpgeo__summary')?.remove();
      this.classList.add('is-ready');
    }

    url(file) {
      const v = this.cfg.ver ? `?v=${encodeURIComponent(this.cfg.ver)}` : '';
      return `${String(this.cfg.base).replace(/\/$/, '')}/${file}${v}`;
    }

    /* ---------- names ---------- */

    isLocal(cc) {
      const mode = this.cfg.nameMode || 'auto';
      if (mode === 'local') return true;
      if (mode === 'international') return false;
      return this.langRegion === cc || (!!this.meta && this.meta.c === cc && this.meta.lang === this.langPrimary);
    }

    nameOf(item, cc) {
      if (!item) return '';
      if (this.isLocal(cc) && item.l) return item.l;
      const t = item.t || {};
      return t[this.lang] || t[this.langPrimary] || item.n;
    }

    levelLabel(i) {
      const lv = this.meta && this.meta.levels && this.meta.levels[i];
      if (lv) {
        if (lv.local && this.isLocal(this.meta.c)) return lv.local;
        return this.i18n[`type_${lv.type}`] || lv.en || lv.type;
      }
      return (this.i18n.level || 'Level %d').replace('%d', i + 1);
    }

    /* ---------- building ---------- */

    build() {
      const dis = !!this.cfg.disabled;
      this.ui = el('div', { class: 'cpgeo__ui' });

      this.countrySel = el('select', {
        class: 'form-select cpgeo__select', id: `${this.uid}_country`, disabled: dis,
        required: !!this.cfg.required, 'aria-required': this.cfg.required ? 'true' : false,
      });
      this.fillCountries();
      this.countrySel.addEventListener('change', () => this.setCountry(this.countrySel.value, false).then(() => this.write()));

      const hideCountry = this.cfg.lockCountry && this.countries.size === 1;
      this.countryRow = this.row(this.i18n.country || 'Country', this.countrySel, hideCountry);
      this.levelsBox = el('div', { class: 'cpgeo__levels' });

      this.ui.append(this.countryRow, this.levelsBox);

      if (this.cfg.postcode) {
        this.pcInput = el('input', {
          type: 'text', class: 'form-control cpgeo__postcode', id: `${this.uid}_postcode`,
          inputmode: 'text', autocomplete: 'postal-code', maxlength: '16', disabled: dis,
        });
        this.pcInput.value = this.value.postcode || '';
        this.pcInput.addEventListener('input', () => {
          this.pcAuto = false;
          this.write();
          clearTimeout(this.pcTimer);
          this.pcTimer = setTimeout(() => this.lookupPostcode(), 350);
        });
        this.pcHelp = el('div', { class: 'cpgeo__pick', 'aria-live': 'polite' });
        const r = this.row(this.i18n.postcode || 'Postcode', this.pcInput);
        r.append(this.pcHelp);
        this.ui.append(r);
      }

      if (this.cfg.line) {
        this.lineInput = el('input', {
          type: 'text', class: 'form-control cpgeo__line', id: `${this.uid}_line`, maxlength: '255',
          autocomplete: 'street-address', placeholder: this.i18n.line_hint || '', disabled: dis,
        });
        this.lineInput.value = this.value.line || '';
        this.lineInput.addEventListener('input', () => this.write());
        const r = this.row(this.i18n.line || 'Address', this.lineInput);
        r.classList.add('cpgeo__row--wide');
        this.ui.prepend(r);
      }

      this.append(this.ui);
    }

    fillCountries() {
      const sel = this.countrySel;
      const keep = sel.value;
      const items = [...this.countries.values()]
        .map((c) => ({ c, label: this.nameOf(c, c.c) }))
        .sort((a, b) => this.collator.compare(a.label, b.label));
      sel.replaceChildren(el('option', { value: '', text: this.i18n.choose || '–' }));
      items.forEach(({ c, label }) => {
        const flag = this.cfg.flags && c.e ? `${c.e} ` : '';
        sel.append(el('option', { value: c.c, text: flag + label + (c.legacy ? ` ${this.i18n.legacy || ''}` : '') }));
      });
      sel.value = keep;
    }

    row(label, control, hidden = false) {
      const wrap = el('div', { class: 'cpgeo__row', hidden });
      wrap.append(el('label', { class: 'form-label cpgeo__label', for: control.id, text: label }), control);
      return wrap;
    }

    /* ---------- levels ---------- */

    async setCountry(cc, restore) {
      this.rows = [];
      this.levelsBox.replaceChildren();
      this.meta = null;
      if (this.pcHelp) this.pcHelp.textContent = '';

      if (!restore) {
        this.value.levels = [];
        if (this.pcInput && this.pcAuto) this.pcInput.value = '';
      }

      if (!cc) return;

      const country = this.countries.get(cc);
      const root = country && country.d ? await loadOptional(this.url(`${cc}/_.json`)) : null;
      this.meta = (root && root.meta) || { c: cc, levels: [] };
      this.fillCountries(); // names may switch script once meta.lang is known

      await this.renderFrom(0, root ? root.items : null, restore ? (this.value.levels || []) : []);
    }

    /**
     * Render level i (and following levels when restoring).
     * items === null → no list for this level (free text or stop).
     */
    async renderFrom(i, items, restoreLevels) {
      this.rows.splice(i).forEach((r) => r.wrap.remove());
      if (i >= this.cfg.levels) return;

      const want = restoreLevels[i];

      if (!items || !items.length) {
        if (!this.cfg.freetext) return;
        // free text for this level and every remaining level, filled in one go
        for (let j = i; j < this.cfg.levels; j++) {
          this.addTextRow(j, restoreLevels[j]);
        }
        return;
      }

      const cc = this.meta.c;
      const map = new Map(items.map((it) => [String(it.c), it]));
      const sel = el('select', {
        class: 'form-select cpgeo__select', id: `${this.uid}_l${i}`, disabled: !!this.cfg.disabled,
        'data-level': i, required: this.cfg.required && i < this.cfg.minLevels,
      });
      sel.append(el('option', { value: '', text: this.i18n.choose || '–' }));
      items
        .map((it) => ({ it, label: this.nameOf(it, cc) }))
        .sort((a, b) => this.collator.compare(a.label, b.label))
        .forEach(({ it, label }) => sel.append(el('option', { value: it.c, text: label })));

      if (want && want.c && !map.has(String(want.c))) {
        // stored code no longer in the data: keep it visible, do not lose it silently
        const legacy = { c: want.c, n: want.n, l: want.l, x: want.x, legacy: 1 };
        map.set(String(want.c), legacy);
        sel.append(el('option', { value: want.c, text: `${this.nameOf(legacy, cc)} ${this.i18n.legacy || ''}` }));
      }

      const wrap = this.row(this.levelLabel(i), sel);
      this.levelsBox.append(wrap);
      this.rows[i] = { wrap, control: sel, items: map };

      sel.addEventListener('change', () => this.onPick(i).then(() => this.write()));

      if (want && want.c) {
        sel.value = String(want.c);
        await this.openChildren(i, restoreLevels);
      }
    }

    addTextRow(i, restore) {
      const input = el('input', {
        type: 'text', class: 'form-control cpgeo__text', id: `${this.uid}_l${i}`, maxlength: '200',
        placeholder: this.i18n.type_here || '', disabled: !!this.cfg.disabled, 'data-level': i,
      });
      if (restore && !restore.c && restore.n) input.value = restore.n;
      input.addEventListener('input', () => this.write());
      const wrap = this.row(this.levelLabel(i), input);
      this.levelsBox.append(wrap);
      this.rows[i] = { wrap, control: input, items: null };
    }

    async onPick(i) {
      const row = this.rows[i];
      const item = row.items.get(row.control.value);
      if (item && item.p && this.pcInput && (this.pcAuto || !this.pcInput.value)) {
        this.pcInput.value = item.p;
        this.pcAuto = true;
      }
      if (this.pcHelp) this.pcHelp.textContent = '';
      await this.openChildren(i, []);
    }

    async openChildren(i, restoreLevels) {
      const row = this.rows[i];
      const code = row.control.value;
      const item = code ? row.items.get(code) : null;
      this.rows.splice(i + 1).forEach((r) => r.wrap.remove());
      if (!item || i + 1 >= this.cfg.levels) return;

      let children = null;
      if (item.k && !item.legacy) {
        const file = await loadOptional(this.url(`${this.meta.c}/${encodeURIComponent(code)}.json`));
        children = file ? file.items : null;
      }
      await this.renderFrom(i + 1, children, restoreLevels);
    }

    /* ---------- postcode ---------- */

    async lookupPostcode() {
      if (!this.meta || !this.meta.pc || !this.pcInput) return;
      const pc = this.pcInput.value.trim().toUpperCase();
      this.pcHelp.textContent = '';
      if (pc.length < 3) return;
      if (this.meta.pr) {
        try {
          if (!new RegExp(this.meta.pr).test(pc)) return;
        } catch (e) { /* bad regex in data: ignore */ }
      }

      const index = await loadOptional(this.url(`${this.meta.c}/_postcodes.json`));
      const paths = (index && index[pc]) || [];

      if (!paths.length) {
        this.pcHelp.textContent = this.i18n.postcode_none || '';
        return;
      }
      if (paths.length === 1) {
        await this.applyPath(paths[0].split('/'));
        this.write();
        return;
      }

      // several places: offer buttons with readable names
      const labels = await Promise.all(paths.map((p) => this.describePath(p.split('/'))));
      this.pcHelp.replaceChildren(el('span', { class: 'cpgeo__pick-title', text: this.i18n.postcode_pick || '' }));
      paths.forEach((p, n) => {
        const b = el('button', { type: 'button', class: 'btn btn-sm btn-outline-secondary cpgeo__chip', text: labels[n] });
        b.addEventListener('click', async () => {
          this.pcHelp.textContent = '';
          await this.applyPath(p.split('/'));
          this.write();
        });
        this.pcHelp.append(b);
      });
    }

    async describePath(codes) {
      const cc = this.meta.c;
      const names = [];
      let parent = '_';
      for (const code of codes.slice(0, this.cfg.levels)) {
        const file = await loadOptional(this.url(`${cc}/${parent}.json`));
        const it = file && file.items.find((x) => String(x.c) === code);
        names.unshift(it ? this.nameOf(it, cc) : code);
        parent = code;
      }
      return names.join(this.isLocal(cc) && cc === 'TH' ? ' › ' : ', ');
    }

    async applyPath(codes) {
      await this.renderFrom(0, (await load(this.url(`${this.meta.c}/_.json`))).items,
        codes.slice(0, this.cfg.levels).map((c) => ({ c })));
    }

    /* ---------- value ---------- */

    collect() {
      const cc = this.countrySel.value;
      if (!cc) {
        const line = this.lineInput ? this.lineInput.value.trim() : '';
        return line ? { v: 1, country: null, levels: [], line } : null;
      }
      const c = this.countries.get(cc) || { c: cc, n: cc };
      const v = { v: 1, country: { c: cc, n: c.n }, levels: [] };
      if (c.l) v.country.l = c.l;

      for (const row of this.rows) {
        if (!row) break;
        const val = row.control.value.trim();
        if (!val) break;
        if (row.items) {
          const it = row.items.get(val);
          if (!it) break;
          const lv = { c: String(it.c), n: it.n };
          if (it.l) lv.l = it.l;
          if (it.x) lv.x = it.x;
          v.levels.push(lv);
        } else {
          v.levels.push({ n: val });
        }
      }

      const pc = this.pcInput ? this.pcInput.value.trim() : (this.value.postcode || '');
      if (pc) v.postcode = pc;
      const line = this.lineInput ? this.lineInput.value.trim() : (this.value.line || '');
      if (line) v.line = line;
      return v;
    }

    write() {
      const v = this.collect();
      this.value = v || {};
      const json = v ? JSON.stringify(v) : '';
      if (this.input.value !== json) {
        this.input.value = json;
        this.input.dispatchEvent(new Event('change', { bubbles: true }));
        this.dispatchEvent(new CustomEvent('colorpack-geo:change', { bubbles: true, detail: v }));
      }
    }

    fail(err) {
      // never touch the stored value when the data cannot be loaded
      console.error('[colorpack-geo]', err);
      const msg = el('div', { class: 'cpgeo__msg alert alert-warning', role: 'alert', text: (this.cfg && this.cfg.i18n && this.cfg.i18n.load_error) || 'Address data could not be loaded.' });
      this.append(msg);
    }
  }

  customElements.define('colorpack-geo', ColorpackGeo);
})();
