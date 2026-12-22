// Rich text editor for the admin area: formatting toolbar, preview and HTML view.
// No third-party library, so it costs a few kilobytes on slow networks.
// Whatever it produces is cleaned again on the server (App\Support\HtmlSanitizer).

const COLORS = ['#0f172a', '#475569', '#1c39c4', '#2563eb', '#0891b2', '#059669', '#529130', '#ca8a04', '#ea580c', '#dc2626', '#db2777', '#7c3aed'];
const HIGHLIGHTS = ['transparent', '#fef9c3', '#dcfce7', '#dbeafe', '#fce7f3', '#ede9fe', '#ffedd5'];

window.richEditor = (opts = {}) => ({
    mode: 'write',
    html: opts.value || '',
    words: 0,
    range: null,
    linkOpen: false,
    linkUrl: '',
    imageOpen: false,
    imageUrl: '',
    uploading: false,
    error: '',
    colorsOpen: false,
    colors: COLORS,
    highlights: HIGHLIGHTS,
    active: {},
    block: 'p',

    init() {
        this.$refs.editor.innerHTML = this.html;
        this.count();
        document.addEventListener('selectionchange', () => {
            const sel = window.getSelection();
            if (sel.rangeCount && this.$refs.editor.contains(sel.anchorNode)) {
                this.range = sel.getRangeAt(0).cloneRange();
                this.refreshState();
            }
        });
        this.$el.closest('form')?.addEventListener('submit', () => this.sync(), true);
        this.$refs.editor.addEventListener('paste', (e) => this.paste(e));
        this.$refs.editor.addEventListener('drop', (e) => {
            const file = e.dataTransfer?.files?.[0];
            if (file && file.type.startsWith('image/')) { e.preventDefault(); this.upload(file); }
        });
    },

    restore() {
        const el = this.$refs.editor;
        el.focus();
        if (this.range) {
            const sel = window.getSelection();
            sel.removeAllRanges();
            sel.addRange(this.range);
        }
    },

    exec(cmd, value = null) {
        if (this.mode !== 'write') this.mode = 'write';
        this.restore();
        document.execCommand('styleWithCSS', false, !['formatBlock', 'insertHTML'].includes(cmd));
        document.execCommand(cmd, false, value);
        this.sync();
        this.refreshState();
    },

    formatBlock(tag) { this.exec('formatBlock', tag === 'p' ? 'P' : tag.toUpperCase()); },
    font(name) { if (name) this.exec('fontName', name); },
    size(n) { if (n) this.exec('fontSize', n); },
    color(c) { this.exec('foreColor', c); this.colorsOpen = false; },
    highlight(c) { this.exec('hiliteColor', c); this.colorsOpen = false; },

    refreshState() {
        const q = (c) => { try { return document.queryCommandState(c); } catch { return false; } };
        this.active = {
            bold: q('bold'), italic: q('italic'), underline: q('underline'), strikeThrough: q('strikeThrough'),
            insertUnorderedList: q('insertUnorderedList'), insertOrderedList: q('insertOrderedList'),
            justifyLeft: q('justifyLeft'), justifyCenter: q('justifyCenter'), justifyRight: q('justifyRight'),
        };
        try { this.block = (document.queryCommandValue('formatBlock') || 'p').toLowerCase().replace(/[<>]/g, '') || 'p'; } catch { /* ignore */ }
    },

    openLink() {
        this.restore();
        const a = window.getSelection().anchorNode?.parentElement?.closest('a');
        this.linkUrl = a ? a.getAttribute('href') : 'https://';
        this.linkOpen = true;
        this.$nextTick(() => this.$refs.linkInput?.select());
    },
    applyLink() {
        const url = this.linkUrl.trim();
        this.linkOpen = false;
        if (!url || url === 'https://') { this.exec('unlink'); return; }
        if (!/^(https?:|mailto:|tel:|\/|#)/i.test(url)) return;
        const sel = this.range && !this.range.collapsed;
        if (sel) this.exec('createLink', url);
        else this.exec('insertHTML', `<a href="${url.replace(/"/g, '&quot;')}">${url.replace(/</g, '&lt;')}</a>`);
        this.$refs.editor.querySelectorAll('a[href^="http"]').forEach((a) => {
            if (!a.href.startsWith(location.origin)) a.setAttribute('target', '_blank');
        });
        this.sync();
    },

    insertImage() {
        const url = this.imageUrl.trim();
        this.imageOpen = false;
        if (!/^(https?:\/\/|\/)/i.test(url)) return;
        this.exec('insertHTML', `<img src="${url.replace(/"/g, '&quot;')}" alt="">`);
        this.imageUrl = '';
    },

    async upload(file) {
        if (!opts.uploadUrl || !file) return;
        this.uploading = true;
        this.error = '';
        try {
            const body = new FormData();
            body.append('file', file);
            const res = await fetch(opts.uploadUrl, {
                method: 'POST', body, credentials: 'same-origin',
                headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content || '', Accept: 'application/json' },
            });
            const json = await res.json();
            if (res.ok && json.url) this.exec('insertHTML', `<img src="${json.url}" alt="${(json.alt || '').replace(/"/g, '&quot;')}">`);
            else this.error = json.message || 'The picture could not be uploaded.';
        } catch {
            this.error = 'The picture could not be uploaded. Check your connection and try again.';
        } finally {
            this.uploading = false;
            this.imageOpen = false;
        }
    },

    insertTable() {
        const cell = '<td>&nbsp;</td>';
        const row = `<tr>${cell.repeat(3)}</tr>`;
        this.exec('insertHTML', `<table><thead><tr><th>Heading</th><th>Heading</th><th>Heading</th></tr></thead><tbody>${row}${row}</tbody></table><p></p>`);
    },

    paste(e) {
        // Keep structure from Word/Google Docs but drop their styling noise; the server cleans the rest.
        const html = e.clipboardData?.getData('text/html');
        if (!html) return;
        e.preventDefault();
        const tmp = document.createElement('div');
        tmp.innerHTML = html;
        tmp.querySelectorAll('script,style,meta,link,title,o\\:p').forEach((n) => n.remove());
        tmp.querySelectorAll('*').forEach((n) => {
            [...n.attributes].forEach((a) => {
                if (!['href', 'src', 'alt', 'colspan', 'rowspan'].includes(a.name)) n.removeAttribute(a.name);
            });
        });
        document.execCommand('insertHTML', false, tmp.innerHTML);
        this.sync();
    },

    setMode(m) {
        if (this.mode === 'html' && m !== 'html') this.$refs.editor.innerHTML = this.html;
        if (this.mode === 'write') this.sync();
        this.mode = m;
    },

    fromSource() { this.count(); },

    // Preview only: drop anything executable. The server applies the full allow-list on save.
    safe(h) {
        const doc = new DOMParser().parseFromString(`<div>${h || ''}</div>`, 'text/html');
        doc.querySelectorAll('script,style,iframe,object,embed,form,link,meta,svg').forEach((n) => n.remove());
        doc.querySelectorAll('*').forEach((n) => [...n.attributes].forEach((a) => {
            if (/^on/i.test(a.name) || (/^(href|src)$/i.test(a.name) && /^\s*(javascript|data|vbscript):/i.test(a.value))) n.removeAttribute(a.name);
        }));
        return doc.body.firstChild.innerHTML;
    },

    sync() {
        if (this.mode === 'write') {
            let h = this.$refs.editor.innerHTML.trim();
            if (h === '<br>' || h === '<p><br></p>') h = '';
            this.html = h;
        }
        this.count();
    },

    count() {
        const t = document.createElement('div');
        t.innerHTML = this.html;
        const text = (t.textContent || '').trim();
        this.words = text ? text.split(/\s+/).length : 0;
    },
});
