<script src="{{ asset('assets/js/jquery.min.js') }}"></script>
<script src="{{ asset('assets/js/bootstrap.bundle.min.js') }}"></script>
<script src="{{ asset('plugins/sweet-alert2/sweetalert2.min.js') }}"></script>
@livewireScripts
<script>
    // Cloudflare Turnstile is loaded only when a protected action needs it (never on plain page views)
    window.ssLoadTurnstile = function () {
        if (window.__ssTs) return window.__ssTs;
        window.__ssTs = new Promise(function (resolve, reject) {
            if (window.turnstile) { resolve(); return; }
            window.__ssTsReady = resolve;
            var s = document.createElement('script');
            s.src = 'https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit&onload=__ssTsReady';
            s.async = true; s.defer = true; s.onerror = reject;
            document.head.appendChild(s);
        });
        return window.__ssTs;
    };
    // Turnstile widget used by the bot-protection Blade component. Global, because Livewire does not run inline scripts
    // that arrive in a re-render (e.g. moving to the "Review & send" step).
    // A submit that arrives before Cloudflare has answered is held (not sent without a token, which the server would
    // refuse) and sent automatically as soon as the token arrives, with a visible "checking" note meanwhile.
    window.ssTurnstile = function (siteKey, action, onToken) {
        return {
            id: null, token: '', pending: false, failed: false, form: null, box: null, note: null, onSubmit: null,
            init: function () {
                var self = this;
                self.box = self.$el.querySelector('.ss-turnstile-box') || self.$el;
                self.note = self.$el.querySelector('.ss-turnstile-wait');
                self.form = self.$el.closest('form');
                self.onSubmit = function (e) {
                    if (!self.form || e.target !== self.form || self.token) return;
                    e.preventDefault(); e.stopImmediatePropagation();
                    self.pending = true;
                    self.say(self.failed ? @js(__('The human check could not load. Reload the page, or try another browser or network.')) : @js(__('Checking that you are human… your request will be sent automatically.')), self.failed);
                };
                window.addEventListener('submit', self.onSubmit, true);
                window.ssLoadTurnstile().then(function () {
                    self.id = turnstile.render(self.box, {
                        sitekey: siteKey, action: action, theme: document.body.classList.contains('wl-dark') ? 'dark' : 'light',
                        callback: function (t) {
                            self.token = t; self.failed = false; onToken(t);
                            if (self.pending) { self.pending = false; self.say(''); self.form.requestSubmit ? self.form.requestSubmit() : self.form.dispatchEvent(new Event('submit', { cancelable: true })); }
                        },
                        'expired-callback': function () { self.token = ''; onToken(''); },
                        'error-callback': function () { self.token = ''; self.failed = true; onToken(''); if (self.pending) self.say(@js(__('The human check could not load. Reload the page, or try another browser or network.')), true); }
                    });
                }).catch(function () { self.failed = true; });
            },
            say: function (text, isError) { if (!this.note) return; this.note.textContent = text; this.note.classList.toggle('is-error', !!isError); this.note.style.display = text ? '' : 'none'; },
            reset: function () { this.token = ''; if (this.id !== null && window.turnstile) turnstile.reset(this.id); },
            destroy: function () { window.removeEventListener('submit', this.onSubmit, true); }
        };
    };
    window.ssToast = function (icon, text) {
        Swal.mixin({ toast: true, position: 'top-end', showConfirmButton: false, timer: 3000, timerProgressBar: true })
            .fire({ icon: icon, title: text });
    };
    document.addEventListener('livewire:init', function () {
        Livewire.on('toast', function (e) { var d = Array.isArray(e) ? e[0] : e; ssToast(d.type || 'success', d.text); });
        // Safety net against "I clicked and nothing happened": after an action (a button or form, not a field update),
        // bring the first error into view; an error the page does not display at all is shown as a toast.
        Livewire.hook('commit', function (h) {
            var acted = h.commit && h.commit.calls && h.commit.calls.some(function (c) { return c.method && c.method.charAt(0) !== '$' && c.method !== '_finishUpload'; });
            h.succeed(function (res) {
                var errs; try { errs = JSON.parse(res.snapshot).memo.errors || {}; } catch (e) { return; }
                var msgs = []; Object.keys(errs).forEach(function (k) { (errs[k] || []).forEach(function (m) { if (msgs.indexOf(m) < 0) msgs.push(m); }); });
                if (!msgs.length || !acted) return;
                setTimeout(function () {
                    var root = h.component.el, shown = null, missing = [];
                    msgs.forEach(function (m) {
                        var hit = Array.prototype.find.call(root.querySelectorAll('.invalid-feedback, .text-danger, .alert, strong, div, span, li'), function (el) {
                            return el.children.length < 3 && el.offsetParent !== null && el.textContent.trim().indexOf(m) !== -1;
                        });
                        if (hit) { shown = shown || hit; } else { missing.push(m); }
                    });
                    if (shown) { var r = shown.getBoundingClientRect(); if (r.top < 60 || r.bottom > window.innerHeight) shown.scrollIntoView({ behavior: 'smooth', block: 'center' }); }
                    if (missing.length) Swal.mixin({ toast: true, position: 'top-end', showConfirmButton: false, timer: 7000, timerProgressBar: true }).fire({ icon: 'error', title: missing[0] });
                }, 80);
            });
        });
        Livewire.hook('request', function (h) {
            h.fail(function (r) { if (r && !r.content) ssToast('error', @js(__('Connection problem. Check your internet connection and try again.'))); });
        });
    });
    @if (session('toast'))
        document.addEventListener('DOMContentLoaded', function () { ssToast('success', @js(session('toast'))); });
    @endif
</script>
@stack('scripts')
