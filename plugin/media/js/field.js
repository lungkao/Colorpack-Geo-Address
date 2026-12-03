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


  /* ---------- autosuggest combobox ---------- */

  const fold = (s) => String(s || '').normalize('NFKD').replace(/\p{M}/gu, '').toLowerCase().trim();
  let sgId = 0;

  /**
   * Accessible combobox (WAI-ARIA 1.2 pattern) that behaves like a <select>:
   * .value is the chosen code, it fires "change", it has .id / .disabled / .required.
   * Type part of any name (local, international, translated) or the code to filter.
   */
  class Suggest extends EventTarget {
    constructor({ id, placeholder = '', disabled = false, required = false, limit = 100, i18n = {} }) {
      super();
      this.items = [];
      this.matches = [];
      this.active = -1;
      this.current = '';
      this.limit = limit;
      this.i18n = i18n;
      this.listId = `${id}_list`;
      this.wrap = el('div', { class: 'cpgeo-sg' });
      this.input = el('input', {
        type: 'text', id, class: 'form-control cpgeo-sg__input', role: 'combobox',
        'aria-autocomplete': 'list', 'aria-expanded': 'false', 'aria-controls': this.listId,
        autocomplete: 'off', autocapitalize: 'off', spellcheck: 'false',
        placeholder, disabled, required,
      });
      this.toggle = el('button', {
        type: 'button', class: 'cpgeo-sg__toggle', tabindex: '-1', disabled,
        'aria-label': i18n.show_all || 'Show all', text: '▾',
      });
      this.list = el('ul', { class: 'cpgeo-sg__list', role: 'listbox', id: this.listId, hidden: true });
      this.wrap.append(this.input, this.toggle, this.list);

      this.input.addEventListener('input', () => this.open(this.input.value));
      this.input.addEventListener('focus', () => this.input.select());
      this.input.addEventListener('click', () => this.list.hidden && this.open(''));
      this.input.addEventListener('keydown', (e) => this.key(e));
      this.input.addEventListener('blur', () => setTimeout(() => this.commitTyped(), 150));
      this.toggle.addEventListener('mousedown', (e) => {
        e.preventDefault();
        if (this.list.hidden) { this.input.focus(); this.open(''); } else this.close();
      });
      this.list.addEventListener('mousedown', (e) => e.preventDefault()); // keep focus in the input
      this.list.addEventListener('click', (e) => {
        const li = e.target.closest('[data-i]');
        if (li) this.pick(this.matches[Number(li.dataset.i)]);
      });
    }

    get id() { return this.input.id; }

    get value() { return this.current; }

    set value(v) {
      this.current = v ? String(v) : '';
      const it = this.items.find((x) => x.value === this.current);
      this.input.value = it ? it.label : '';
    }

    set disabled(b) { this.input.disabled = b; this.toggle.disabled = b; }

    setItems(items) {
      const keep = this.current;
      this.items = items.map((it) => ({ ...it, key: fold([it.label, ...(it.search || [])].join(' | ')), lab: fold(it.label) }));
      this.value = keep;
    }

    filter(q) {
      const f = fold(q);
      if (!f) return this.items;
      const scored = [];
      for (const it of this.items) {
        let rank = -1;
        if (it.lab.startsWith(f)) rank = 0;
        else if (it.key.split(/[\s|/(),.-]+/).some((w) => w.startsWith(f))) rank = 1;
        else if (it.key.includes(f)) rank = 2;
        if (rank >= 0) scored.push([rank, it]);
      }
      return scored.sort((a, b) => a[0] - b[0]).map((x) => x[1]); // stable: keeps alphabetical order per rank
    }

    open(q) {
      this.matches = this.filter(q);
      this.active = this.matches.length && fold(q) ? 0 : this.matches.findIndex((m) => m.value === this.current);
      this.render();
    }

    render() {
      const shown = this.matches.slice(0, this.limit);
      this.list.replaceChildren();
      if (!shown.length) {
        this.list.append(el('li', { class: 'cpgeo-sg__empty', text: this.i18n.no_match || '—' }));
      }
      shown.forEach((m, i) => {
        this.list.append(el('li', {
          id: `${this.listId}_${i}`, role: 'option', 'data-i': i,
          class: `cpgeo-sg__opt${i === this.active ? ' is-active' : ''}${m.value === this.current ? ' is-selected' : ''}`,
          'aria-selected': m.value === this.current ? 'true' : 'false', text: m.label,
        }));
      });
      if (this.matches.length > shown.length) {
        this.list.append(el('li', { class: 'cpgeo-sg__more', text: (this.i18n.more || '+%d').replace('%d', this.matches.length - shown.length) }));
      }
      this.list.hidden = false;
      this.input.setAttribute('aria-expanded', 'true');
      this.input.setAttribute('aria-activedescendant', this.active >= 0 && this.active < shown.length ? `${this.listId}_${this.active}` : '');
      const act = this.list.querySelector('.is-active');
      if (act) act.scrollIntoView({ block: 'nearest' });
    }

    close() {
      this.list.hidden = true;
      this.input.setAttribute('aria-expanded', 'false');
      this.input.removeAttribute('aria-activedescendant');
    }

    key(e) {
      const max = Math.min(this.matches.length, this.limit) - 1;
      if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
        e.preventDefault();
        if (this.list.hidden) { this.open(''); return; }
        this.active = e.key === 'ArrowDown' ? Math.min(max, this.active + 1) : Math.max(0, this.active - 1);
        this.render();
      } else if (e.key === 'Enter') {
        if (!this.list.hidden) {
          e.preventDefault(); // never submit the form from inside the list
          if (this.active >= 0 && this.matches[this.active]) this.pick(this.matches[this.active]);
        }
      } else if (e.key === 'Escape') {
        if (!this.list.hidden) { e.preventDefault(); this.close(); this.value = this.current; }
      } else if (e.key === 'Tab' && !this.list.hidden && fold(this.input.value) && this.matches.length === 1) {
        this.pick(this.matches[0]);
      }
    }

    pick(item) {
      this.close();
      const changed = item.value !== this.current;
      this.value = item.value;
      if (changed) this.dispatchEvent(new Event('change'));
    }

    /** on blur: accept an exact (or single) match, clear on empty text, otherwise restore */
    commitTyped() {
      if (document.activeElement === this.input) return;
      this.close();
      const f = fold(this.input.value);
      const cur = this.items.find((x) => x.value === this.current);
      if (cur && f === cur.lab) return;
      if (!f) {
        if (this.current) { this.current = ''; this.dispatchEvent(new Event('change')); }
        return;
      }
      const m = this.filter(this.input.value);
      const exact = m.find((x) => x.lab === f || fold(x.value) === f);
      if (exact || m.length === 1) this.pick(exact || m[0]);
      else this.value = this.current;
    }
  }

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

    /* ---------- controls ---------- */

    /** autosuggest box (default) or a plain <select> when ui === 'select' */
    makeChoice(id, attrs = {}) {
      if (this.cfg.ui === 'select') {
        return el('select', { class: 'form-select cpgeo__select', id, disabled: !!this.cfg.disabled, ...attrs });
      }
      return new Suggest({
        id, disabled: !!this.cfg.disabled, required: !!attrs.required,
        placeholder: this.i18n.search || '', i18n: this.i18n,
      });
    }

    /** items: [{value, label, search[]}] already sorted */
    setChoices(ctrl, items) {
      if (ctrl instanceof Suggest) {
        ctrl.setItems(items);
        return;
      }
      const keep = ctrl.value;
      ctrl.replaceChildren(el('option', { value: '', text: this.i18n.choose || '–' }),
        ...items.map((it) => el('option', { value: it.value, text: it.label })));
      ctrl.value = keep;
    }

    searchKeys(item) {
      return [item.n, item.l, item.c, ...Object.values(item.t || {})].filter(Boolean);
    }

    /* ---------- building ---------- */

    build() {
      const dis = !!this.cfg.disabled;
      this.ui = el('div', { class: 'cpgeo__ui' });

      this.countrySel = this.makeChoice(`${this.uid}_country`, { required: !!this.cfg.required });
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
      const items = [...this.countries.values()]
        .map((c) => ({ c, name: this.nameOf(c, c.c) }))
        .sort((a, b) => this.collator.compare(a.name, b.name))
        .map(({ c, name }) => ({
          value: c.c,
          label: (this.cfg.flags && c.e ? `${c.e} ` : '') + name + (c.legacy ? ` ${this.i18n.legacy || ''}` : ''),
          search: this.searchKeys(c),
        }));
      this.setChoices(this.countrySel, items);
    }

    row(label, control, hidden = false) {
      const wrap = el('div', { class: 'cpgeo__row', hidden });
      wrap.append(el('label', { class: 'form-label cpgeo__label', for: control.id, text: label }), control.wrap || control);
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
      const sel = this.makeChoice(`${this.uid}_l${i}`, { required: this.cfg.required && i < this.cfg.minLevels });
      const choices = items
        .map((it) => ({ it, name: this.nameOf(it, cc) }))
        .sort((a, b) => this.collator.compare(a.name, b.name))
        .map(({ it, name }) => ({ value: String(it.c), label: name, search: this.searchKeys(it) }));

      if (want && want.c && !map.has(String(want.c))) {
        // stored code no longer in the data: keep it visible, do not lose it silently
        const legacy = { c: want.c, n: want.n, l: want.l, x: want.x, legacy: 1 };
        map.set(String(want.c), legacy);
        choices.push({ value: String(want.c), label: `${this.nameOf(legacy, cc)} ${this.i18n.legacy || ''}`, search: this.searchKeys(legacy) });
      }
      this.setChoices(sel, choices);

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

  /* ---------- country picker for settings (single or multiple, autosuggest) ---------- */

  /**
   * <colorpack-geo-countries data-i18n='{…}'><select [multiple] name=…>…</select></colorpack-geo-countries>
   * The native <select> stays in the form (hidden) and is what gets submitted,
   * so the setting still works if this script does not run.
   */
  class ColorpackGeoCountries extends HTMLElement {
    connectedCallback() {
      if (this.started) return;
      this.started = true;
      const i18n = JSON.parse(this.dataset.i18n || '{}');
      this.i18n = i18n;
      this.select = this.querySelector('select');
      if (!this.select) return;
      this.multiple = this.select.multiple;

      const opts = [...this.select.options];
      this.all = opts.filter((o) => o.value !== '').map((o) => ({
        value: o.value, label: o.textContent.trim(), search: [o.dataset.s || '', o.value],
      }));
      this.emptyText = (opts.find((o) => o.value === '') || {}).textContent || '';

      this.sg = new Suggest({
        id: `${this.select.id || 'cpgeo-cs'}_sg`, i18n, disabled: this.select.disabled,
        placeholder: this.multiple ? (i18n.placeholder || '') : (this.emptyText.trim() || i18n.search || ''),
      });
      this.chips = el('ul', { class: 'cpgeo-cs__chips', 'aria-live': 'polite' });
      this.ui = el('div', { class: 'cpgeo-cs' }, this.multiple ? this.chips : null, this.sg.wrap);
      this.select.hidden = true;
      this.select.setAttribute('aria-hidden', 'true');
      this.select.tabIndex = -1;
      this.append(this.ui);

      // let the label of the original field focus the search box
      const label = this.select.id && document.querySelector(`label[for="${CSS.escape(this.select.id)}"]`);
      if (label) label.htmlFor = this.sg.id;

      this.sg.addEventListener('change', () => this.onPick());
      if (this.multiple) {
        this.sg.input.addEventListener('keydown', (e) => {
          if (e.key === 'Backspace' && !this.sg.input.value) {
            const last = [...this.select.selectedOptions].pop();
            if (last) this.remove(last.value);
          }
        });
      }
      this.refresh();
    }

    selected() {
      return [...this.select.selectedOptions].map((o) => o.value).filter(Boolean);
    }

    refresh() {
      const sel = this.selected();
      if (this.multiple) {
        this.sg.setItems(this.all.filter((it) => !sel.includes(it.value)));
        this.sg.value = '';
        this.chips.replaceChildren(...sel.map((v) => {
          const it = this.all.find((x) => x.value === v) || { value: v, label: v };
          const x = el('button', {
            type: 'button', class: 'cpgeo-cs__x', 'aria-label': `${this.i18n.remove || '×'} ${it.label}`, text: '×',
            disabled: this.select.disabled,
          });
          x.addEventListener('click', () => this.remove(v));
          return el('li', { class: 'cpgeo-cs__chip' }, el('span', { text: it.label }), x);
        }));
        this.sg.input.placeholder = sel.length ? (this.i18n.add || '') : (this.i18n.placeholder || '');
      } else {
        this.sg.setItems(this.all);
        this.sg.value = sel[0] || '';
      }
    }

    onPick() {
      const v = this.sg.value;
      if (this.multiple) {
        if (!v) return;
        const o = [...this.select.options].find((x) => x.value === v);
        if (o) o.selected = true;
      } else {
        this.select.value = v;
      }
      this.changed();
    }

    remove(v) {
      const o = [...this.select.options].find((x) => x.value === v);
      if (o) o.selected = false;
      this.changed();
      this.sg.input.focus();
    }

    changed() {
      this.refresh();
      this.select.dispatchEvent(new Event('change', { bubbles: true }));
    }
  }

  customElements.define('colorpack-geo-countries', ColorpackGeoCountries);
})();
