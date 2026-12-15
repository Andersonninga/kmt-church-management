/*
 * KMT front-end helpers (Alpine.js components).
 * Loaded BEFORE Alpine so the component factories are available.
 */

/**
 * Cascading Diocese → Jimbo → Tawi selector. Options are fetched live from
 * the server, so newly registered units appear immediately.
 */
function orgSelector(cfg) {
    return {
        level: cfg.level,
        diocese: cfg.diocese ? String(cfg.diocese) : '',
        jimbo: cfg.jimbo ? String(cfg.jimbo) : '',
        tawi: cfg.tawi ? String(cfg.tawi) : '',
        dioceses: [],
        majimbo: [],
        tawis: [],
        loading: false,

        async init() {
            this.loading = true;
            this.dioceses = await this.fetchJson(cfg.urls.dioceses);
            if (!this.diocese && this.dioceses.length === 1) {
                this.diocese = String(this.dioceses[0].id);
            }
            await this.loadMajimbo(false);
            this.loading = false;
        },

        async loadMajimbo(reset) {
            if (reset) { this.jimbo = ''; this.tawi = ''; }
            this.majimbo = [];
            this.tawis = [];
            if (!this.diocese || this.level === 'diocese') return;
            this.majimbo = await this.fetchJson(cfg.urls.majimbo.replace('__ID__', this.diocese));
            if (!this.jimbo && this.majimbo.length === 1) {
                this.jimbo = String(this.majimbo[0].id);
            }
            await this.loadTawis(false);
        },

        async loadTawis(reset) {
            if (reset) { this.tawi = ''; }
            this.tawis = [];
            if (!this.jimbo || this.level !== 'tawi') return;
            this.tawis = await this.fetchJson(cfg.urls.tawis.replace('__ID__', this.jimbo));
            if (!this.tawi && this.tawis.length === 1) {
                this.tawi = String(this.tawis[0].id);
            }
        },

        async fetchJson(url) {
            try {
                const res = await fetch(url, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
                return res.ok ? await res.json() : [];
            } catch (e) {
                return [];
            }
        },
    };
}

/**
 * Toggle password visibility inside any .kmt-password-wrap container.
 */
window.togglePasswordVisibility = function (btn) {
    const wrap = btn.closest('.kmt-password-wrap');
    if (!wrap) return;
    const input = wrap.querySelector('input');
    if (!input) return;
    const show = input.type === 'password';
    input.type = show ? 'text' : 'password';
    btn.setAttribute('aria-pressed', show ? 'true' : 'false');
    const open = btn.querySelector('.eye-open');
    const closed = btn.querySelector('.eye-closed');
    if (open) open.classList.toggle('hidden', show);
    if (closed) closed.classList.toggle('hidden', !show);
};

/**
 * Searchable, expandable organizational tree:
 * KMT → Dayosisi → Jimbo → Tawi.
 */
function orgTree(tree) {
    return {
        tree: tree,
        q: '',
        open: {},

        norm(v) { return (v === null || v === undefined ? '' : String(v)).toLowerCase(); },
        searching() { return this.q.trim() !== ''; },

        matches(node) {
            const q = this.norm(this.q).trim();
            if (!q) return true;
            return [node.name, node.code, node.region, node.district, node.leader]
                .some(v => this.norm(v).includes(q));
        },

        jimboHasMatch(j) { return this.matches(j) || j.children.some(t => this.matches(t)); },
        showDiocese(d) { return !this.searching() || this.matches(d) || d.children.some(j => this.jimboHasMatch(j)); },
        showJimbo(j, d) { return !this.searching() || this.matches(d) || this.jimboHasMatch(j); },
        showTawi(t, j, d) { return !this.searching() || this.matches(d) || this.matches(j) || this.matches(t); },

        isOpen(key) { return this.searching() || !!this.open[key]; },
        toggle(key) { this.open[key] = !this.open[key]; },

        expandAll() {
            const open = {};
            this.tree.forEach(d => {
                open['d' + d.id] = true;
                d.children.forEach(j => { open['j' + j.id] = true; });
            });
            this.open = open;
        },
        collapseAll() { this.open = {}; },

        countTawis(d) { return d.children.reduce((n, j) => n + j.children.length, 0); },
        matchCount() {
            if (!this.searching()) return null;
            let n = 0;
            this.tree.forEach(d => {
                if (this.matches(d)) n++;
                d.children.forEach(j => {
                    if (this.matches(j)) n++;
                    j.children.forEach(t => { if (this.matches(t)) n++; });
                });
            });
            return n;
        },
    };
}

/**
 * Toggle password visibility inside any .kmt-password-wrap container.
 */
window.togglePasswordVisibility = function (btn) {
    const wrap = btn.closest('.kmt-password-wrap');
    if (!wrap) return;
    const input = wrap.querySelector('input');
    if (!input) return;
    const show = input.type === 'password';
    input.type = show ? 'text' : 'password';
    btn.setAttribute('aria-pressed', show ? 'true' : 'false');
    const open = btn.querySelector('.eye-open');
    const closed = btn.querySelector('.eye-closed');
    if (open) open.classList.toggle('hidden', show);
    if (closed) closed.classList.toggle('hidden', !show);
};
