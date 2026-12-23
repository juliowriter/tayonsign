/*
 * TayonSign front-end (no build step): uploads, PDF rendering (pdf.js), the field editor,
 * the signing view, the signature adopt pad and in-browser SHA-256 for verification.
 */
(function () {
    'use strict';

    var PT = {
        signature: [160, 44], initials: [64, 38], date: [92, 20], text: [170, 20], checkbox: [14, 14],
        name: [150, 20], email: [180, 20], company: [150, 20], dropdown: [140, 20], radio: [140, 20]
    };

    // ---------------------------------------------------------------- pdf.js page renderer
    var pdfCache = {};
    function loadPdf(url) {
        if (!pdfCache[url]) {
            window.pdfjsLib.GlobalWorkerOptions.workerSrc = window.SS_PDF_WORKER;
            pdfCache[url] = window.pdfjsLib.getDocument({ url: url, isEvalSupported: false, enableXfa: false, withCredentials: true }).promise;
        }
        return pdfCache[url];
    }

    /** Lazily renders every [data-ss-page] canvas inside root when it scrolls into view. */
    function renderPages(root) {
        if (!root) return null;
        var io = new IntersectionObserver(function (entries) {
            entries.forEach(function (en) {
                if (!en.isIntersecting) return;
                var canvas = en.target;
                io.unobserve(canvas);
                drawPage(canvas);
            });
        }, { rootMargin: '600px 0px' });
        root.querySelectorAll('canvas[data-ss-page]').forEach(function (c) { io.observe(c); });
        var resizeT;
        window.addEventListener('resize', function () {
            clearTimeout(resizeT);
            resizeT = setTimeout(function () {
                root.querySelectorAll('canvas[data-ss-page][data-drawn]').forEach(function (c) { drawPage(c); });
            }, 250);
        });
        return io;
    }

    function drawPage(canvas) {
        var url = canvas.getAttribute('data-url');
        var n = parseInt(canvas.getAttribute('data-ss-page'), 10);
        loadPdf(url).then(function (pdf) { return pdf.getPage(n); }).then(function (page) {
            var cssW = canvas.parentElement.clientWidth || 800;
            var base = page.getViewport({ scale: 1 });
            var scale = cssW / base.width;
            var ratio = Math.min(window.devicePixelRatio || 1, 2);
            var vp = page.getViewport({ scale: scale * ratio });
            canvas.width = Math.floor(vp.width);
            canvas.height = Math.floor(vp.height);
            canvas.style.width = '100%';
            canvas.style.height = 'auto';
            canvas.setAttribute('data-drawn', '1');
            return page.render({ canvasContext: canvas.getContext('2d'), viewport: vp }).promise;
        }).catch(function (e) { console.warn('pdf render failed', e); });
    }

    // ---------------------------------------------------------------- uploads (one file per request)
    window.ssUploader = function (opts) {
        return {
            over: false, uploads: [], busy: false,
            addFiles: function (list) {
                var self = this;
                Array.prototype.forEach.call(list || [], function (f) {
                    var u = { id: Math.random().toString(36).slice(2), name: f.name, progress: 0, error: null, file: f };
                    if (!/\.pdf$/i.test(f.name) && f.type !== 'application/pdf') u.error = opts.texts.type;
                    else if (f.size > opts.maxBytes) u.error = opts.texts.size;
                    self.uploads.push(u);
                });
                this.next();
            },
            next: function () {
                if (this.busy) return;
                var u = this.uploads.find(function (x) { return !x.error && x.progress === 0; });
                if (!u) return;
                this.busy = true;
                var self = this;
                var fd = new FormData();
                fd.append('file', u.file);
                var xhr = new XMLHttpRequest();
                xhr.open('POST', opts.url);
                xhr.setRequestHeader('X-CSRF-TOKEN', document.querySelector('meta[name=csrf-token]').content);
                xhr.setRequestHeader('Accept', 'application/json');
                xhr.upload.onprogress = function (e) { if (e.lengthComputable) u.progress = Math.max(1, Math.round(e.loaded / e.total * 95)); };
                xhr.onload = function () {
                    self.busy = false;
                    var res = {};
                    try { res = JSON.parse(xhr.responseText); } catch (e) {}
                    if (xhr.status === 429) { u.error = opts.texts.slow; return; }
                    if (!res.ok) { u.error = res.error || opts.texts.failed; self.next(); return; }
                    u.progress = 100;
                    if (res.redirect) { window.location.href = res.redirect; return; }
                    self.uploads = self.uploads.filter(function (x) { return x.id !== u.id; });
                    if (opts.onDone) opts.onDone(res);
                    self.next();
                };
                xhr.onerror = function () { self.busy = false; u.error = opts.texts.failed; self.next(); };
                if (u.progress === 0) u.progress = 1;
                xhr.send(fd);
            },
            dismiss: function (id) { this.uploads = this.uploads.filter(function (x) { return x.id !== id; }); }
        };
    };

    // ---------------------------------------------------------------- field editor
    window.ssEditor = function (cfg) {
        return {
            docs: cfg.docs, signers: cfg.signers, fields: cfg.fields || [], texts: cfg.texts,
            current: cfg.signers.length ? cfg.signers[0].uuid : null,
            placing: null, selected: null, saving: false, savedAt: null, dirty: false, saveT: null,
            init: function () {
                var self = this;
                this.$nextTick(function () { renderPages(self.$refs.pages || self.$el.querySelector('.ss-signpages, .ss-fe-pages')); });
                document.addEventListener('keydown', function (e) {
                    if (!self.selected || /INPUT|TEXTAREA|SELECT/.test(document.activeElement.tagName)) return;
                    if (e.key === 'Delete' || e.key === 'Backspace') { e.preventDefault(); self.remove(self.selected); }
                    if (e.key === 'Escape') { self.selected = null; self.placing = null; }
                });
                window.addEventListener('beforeunload', function (e) { if (self.dirty) { self.flush(); } });
            },
            signer: function (uuid) { return this.signers.find(function (s) { return s.uuid === uuid; }) || { color: '#999', name: '?' }; },
            sel: function () { var u = this.selected; return this.fields.find(function (f) { return f.uuid === u; }); },
            pageFields: function (doc, page) { return this.fields.filter(function (f) { return f.doc === doc && f.page === page; }); },
            countFor: function (uuid) { return this.fields.filter(function (f) { return f.recipient === uuid; }).length; },
            startPlacing: function (type) { this.placing = this.placing === type ? null : type; this.selected = null; },
            uuid: function () {
                if (window.crypto && crypto.randomUUID) return crypto.randomUUID();
                return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, function (c) { var r = Math.random() * 16 | 0; return (c === 'x' ? r : (r & 0x3 | 0x8)).toString(16); });
            },
            pageClick: function (e, doc, page, size) {
                if (!this.placing || !this.current) { this.selected = null; return; }
                var rect = e.currentTarget.getBoundingClientRect();
                var d = PT[this.placing] || [140, 20];
                var w = d[0] / size[0], h = d[1] / size[1];
                var x = (e.clientX - rect.left) / rect.width - w / 2;
                var y = (e.clientY - rect.top) / rect.height - h / 2;
                var f = {
                    uuid: this.uuid(), type: this.placing, doc: doc, page: page, recipient: this.current,
                    x: Math.max(0, Math.min(1 - w, x)), y: Math.max(0, Math.min(1 - h, y)), w: w, h: h,
                    required: this.placing !== 'checkbox', label: null,
                    options: (this.placing === 'dropdown' || this.placing === 'radio') ? { choices: [this.texts.option + ' 1', this.texts.option + ' 2'] } : null
                };
                this.fields.push(f);
                this.selected = f.uuid;
                if (!e.shiftKey) this.placing = null;
                this.changed();
            },
            dragStart: function (e, f, mode) {
                e.preventDefault(); e.stopPropagation();
                this.selected = f.uuid;
                var layer = e.target.closest('.ss-page');
                var rect = layer.getBoundingClientRect();
                var sx = e.clientX, sy = e.clientY, ox = f.x, oy = f.y, ow = f.w, oh = f.h;
                var self = this, moved = false;
                function move(ev) {
                    var dx = (ev.clientX - sx) / rect.width, dy = (ev.clientY - sy) / rect.height;
                    if (Math.abs(dx) + Math.abs(dy) > 0.001) moved = true;
                    if (mode === 'move') {
                        f.x = Math.max(0, Math.min(1 - f.w, ox + dx));
                        f.y = Math.max(0, Math.min(1 - f.h, oy + dy));
                    } else {
                        f.w = Math.max(0.015, Math.min(1 - f.x, ow + dx));
                        f.h = Math.max(0.01, Math.min(1 - f.y, oh + dy));
                        if (f.type === 'checkbox') { f.h = f.w * (rect.width / rect.height); }
                    }
                }
                function up() {
                    window.removeEventListener('pointermove', move); window.removeEventListener('pointerup', up);
                    if (moved) self.changed();
                }
                window.addEventListener('pointermove', move); window.addEventListener('pointerup', up);
            },
            remove: function (uuid) { this.fields = this.fields.filter(function (f) { return f.uuid !== uuid; }); this.selected = null; this.changed(); },
            duplicate: function (uuid) {
                var f = this.fields.find(function (x) { return x.uuid === uuid; });
                if (!f) return;
                var c = JSON.parse(JSON.stringify(f));
                c.uuid = this.uuid(); c.y = Math.min(1 - c.h, c.y + c.h + 0.01);
                this.fields.push(c); this.selected = c.uuid; this.changed();
            },
            addChoice: function (f) { f.options = f.options || { choices: [] }; f.options.choices.push(this.texts.option + ' ' + (f.options.choices.length + 1)); this.changed(); },
            removeChoice: function (f, i) { f.options.choices.splice(i, 1); this.changed(); },
            changed: function () {
                this.dirty = true;
                clearTimeout(this.saveT);
                var self = this;
                this.saveT = setTimeout(function () { self.flush(); }, 700);
            },
            flush: function () {
                if (!this.dirty) return Promise.resolve();
                this.dirty = false; this.saving = true;
                var self = this;
                return this.$wire.saveFields(JSON.parse(JSON.stringify(this.fields))).then(function () {
                    self.saving = false; self.savedAt = new Date();
                }).catch(function () { self.saving = false; self.dirty = true; });
            },
            style: function (f) {
                var c = this.signer(f.recipient).color;
                return 'left:' + (f.x * 100) + '%;top:' + (f.y * 100) + '%;width:' + (f.w * 100) + '%;height:' + (f.h * 100) + '%;--c:' + c;
            }
        };
    };

    // ---------------------------------------------------------------- signing view
    window.ssSigner = function (cfg) {
        return {
            docs: cfg.docs, fields: cfg.fields, values: cfg.values || {}, texts: cfg.texts, adopted: cfg.adopted || {},
            pad: null, padOpen: false, padKind: 'signature', padTab: 'type', typed: '', font: 'dancing-script', pendingField: null,
            uploadData: null, agreeing: false, busy: false, errors: [],
            init: function () {
                var self = this;
                this.fields.forEach(function (f) { if (self.values[f.uuid] === undefined) self.values[f.uuid] = f.prefill || ''; });
                this.$nextTick(function () { renderPages(self.$refs.pages || self.$el.querySelector('.ss-signpages, .ss-fe-pages')); });
            },
            pageFields: function (doc, page) { return this.fields.filter(function (f) { return f.doc === doc && f.page === page; }); },
            style: function (f) { return 'left:' + (f.x * 100) + '%;top:' + (f.y * 100) + '%;width:' + (f.w * 100) + '%;height:' + (f.h * 100) + '%'; },
            isDone: function (f) {
                if (f.type === 'signature' || f.type === 'initials') return !!this.values[f.uuid] && !!this.adopted[f.type];
                if (f.type === 'checkbox') return this.values[f.uuid] === '1' || !f.required;
                if (f.auto) return true;
                return String(this.values[f.uuid] || '').trim() !== '';
            },
            remaining: function () { var self = this; return this.fields.filter(function (f) { return f.required && !self.isDone(f); }).length; },
            nextField: function () {
                var self = this;
                var f = this.fields.find(function (x) { return x.required && !self.isDone(x); }) || this.fields.find(function (x) { return !self.isDone(x); });
                if (!f) return;
                var el = document.getElementById('f-' + f.uuid);
                if (el) { el.scrollIntoView({ behavior: 'smooth', block: 'center' }); setTimeout(function () { el.focus(); }, 350); }
            },
            clickSig: function (f) {
                if (this.adopted[f.type]) { this.values[f.uuid] = this.values[f.uuid] ? '' : 'adopted'; return; }
                this.openPad(f.type, f);
            },
            toggle: function (f) { this.values[f.uuid] = this.values[f.uuid] === '1' ? '' : '1'; },
            openPad: function (kind, f) {
                this.padKind = kind; this.pendingField = f || null; this.padOpen = true; this.padTab = 'type'; this.uploadData = null;
                this.typed = kind === 'initials' ? cfg.initials : cfg.name;
                this.errors = [];
            },
            initDraw: function () {
                var c = this.$refs.draw;
                if (!c) return;
                var ratio = Math.max(window.devicePixelRatio || 1, 1);
                c.width = c.offsetWidth * ratio; c.height = c.offsetHeight * ratio;
                c.getContext('2d').scale(ratio, ratio);
                if (this.pad) this.pad.off();
                this.pad = new window.SignaturePad(c, { penColor: '#1b2a6b', minWidth: 0.8, maxWidth: 2.6, backgroundColor: 'rgba(0,0,0,0)' });
            },
            fontFamily: function (k) { return { 'dancing-script': 'SS Dancing', 'great-vibes': 'SS Vibes', 'caveat': 'SS Caveat', 'homemade-apple': 'SS Apple' }[k]; },
            typedPng: function () {
                var text = (this.typed || '').trim();
                if (!text) return null;
                var c = document.createElement('canvas');
                var W = this.padKind === 'initials' ? 300 : 900, H = 240;
                c.width = W; c.height = H;
                var ctx = c.getContext('2d');
                var size = 130;
                ctx.fillStyle = '#1b2a6b';
                ctx.textBaseline = 'middle';
                do { ctx.font = size + 'px "' + this.fontFamily(this.font) + '"'; size -= 4; } while (ctx.measureText(text).width > W - 40 && size > 24);
                ctx.fillText(text, 20, H / 2);
                return this.trim(c);
            },
            uploadPick: function (file) {
                var self = this;
                if (!file || !/^image\/(png|jpeg|webp)$/.test(file.type) || file.size > 4 * 1048576) { self.errors = [self.texts.badImage]; return; }
                var img = new Image();
                img.onload = function () {
                    var c = document.createElement('canvas');
                    var scale = Math.min(900 / img.width, 300 / img.height, 1);
                    c.width = Math.max(40, Math.round(img.width * scale)); c.height = Math.max(20, Math.round(img.height * scale));
                    var ctx = c.getContext('2d');
                    ctx.drawImage(img, 0, 0, c.width, c.height);
                    var d = ctx.getImageData(0, 0, c.width, c.height);
                    for (var i = 0; i < d.data.length; i += 4) {   // white paper → transparent
                        var lum = (d.data[i] + d.data[i + 1] + d.data[i + 2]) / 3;
                        if (lum > 215) d.data[i + 3] = 0;
                    }
                    ctx.putImageData(d, 0, 0);
                    self.uploadData = self.trim(c);
                    URL.revokeObjectURL(img.src);
                };
                img.src = URL.createObjectURL(file);
            },
            /** Crop transparent margins and return a PNG data URL. */
            trim: function (c) {
                var ctx = c.getContext('2d'), d = ctx.getImageData(0, 0, c.width, c.height).data;
                var minX = c.width, minY = c.height, maxX = -1, maxY = -1;
                for (var y = 0; y < c.height; y++) for (var x = 0; x < c.width; x++) {
                    if (d[(y * c.width + x) * 4 + 3] > 10) { if (x < minX) minX = x; if (x > maxX) maxX = x; if (y < minY) minY = y; if (y > maxY) maxY = y; }
                }
                if (maxX < 0) return null;
                var pad = 8, w = Math.min(c.width, maxX - minX + pad * 2), h = Math.min(c.height, maxY - minY + pad * 2);
                var o = document.createElement('canvas'); o.width = Math.max(w, 30); o.height = Math.max(h, 15);
                o.getContext('2d').drawImage(c, Math.max(0, minX - pad), Math.max(0, minY - pad), w, h, 0, 0, w, h);
                return o.toDataURL('image/png');
            },
            adopt: function () {
                var data = null, method = this.padTab === 'type' ? 'typed' : (this.padTab === 'draw' ? 'drawn' : 'uploaded');
                if (method === 'typed') data = this.typedPng();
                if (method === 'drawn') data = this.pad && !this.pad.isEmpty() ? this.trim(this.$refs.draw) : null;
                if (method === 'uploaded') data = this.uploadData;
                if (!data) { this.errors = [this.texts.empty]; return; }
                var self = this;
                this.busy = true;
                this.$wire.adopt(this.padKind, method, data, method === 'typed' ? this.typed : null, method === 'typed' ? this.font : null).then(function (res) {
                    self.busy = false;
                    if (!res || !res.ok) { self.errors = [res && res.error ? res.error : self.texts.failed]; return; }
                    self.adopted[self.padKind] = data;
                    if (self.pendingField) self.values[self.pendingField.uuid] = 'adopted';
                    self.padOpen = false; self.errors = [];
                    self.$nextTick(function () { self.nextField(); });
                });
            },
            finish: function () {
                var self = this;
                if (this.remaining() > 0) { this.nextField(); return; }
                Swal.fire({
                    title: this.texts.finishTitle, html: this.texts.finishHtml, icon: 'question', showCancelButton: true,
                    confirmButtonText: this.texts.finishYes, cancelButtonText: this.texts.cancel, reverseButtons: true, focusConfirm: false
                }).then(function (r) {
                    // the SweetAlert2 build shipped with the Tayon theme predates `isConfirmed`: it resolves { value: true }
                    if (!(r && (r.isConfirmed || r.value === true))) return;
                    self.busy = true;
                    self.$wire.finish(JSON.parse(JSON.stringify(self.values))).then(function (res) {
                        if (res && res.errors && res.errors.length) {
                            self.busy = false;
                            self.errors = res.errors;
                            window.scrollTo({ top: 0, behavior: 'smooth' }); // the messages are shown above the document
                            return;
                        }
                        window.location.reload(); // show the "signed" page (the signing area is wire:ignore'd)
                    });
                });
            }
        };
    };

    // ---------------------------------------------------------------- verification (hash locally)
    window.ssVerify = function (cfg) {
        return {
            over: false, result: null, name: '', hash: '', busy: false,
            check: function (file) {
                if (!file) return;
                var self = this;
                this.busy = true; this.name = file.name; this.result = null;
                file.arrayBuffer().then(function (buf) { return crypto.subtle.digest('SHA-256', buf); }).then(function (d) {
                    self.hash = Array.from(new Uint8Array(d)).map(function (b) { return b.toString(16).padStart(2, '0'); }).join('');
                    self.busy = false;
                    if (cfg.final && self.hash === cfg.final) self.result = 'final';
                    else if (cfg.certificate && self.hash === cfg.certificate) self.result = 'certificate';
                    else if ((cfg.originals || []).indexOf(self.hash) !== -1) self.result = 'original';
                    else self.result = 'nomatch';
                }).catch(function () { self.busy = false; self.result = 'error'; });
            }
        };
    };

    window.ssCopy = function (text, okText) {
        (navigator.clipboard ? navigator.clipboard.writeText(text) : Promise.reject()).then(function () { window.ssToast && ssToast('success', okText || 'Copied'); }).catch(function () {});
    };
})();
