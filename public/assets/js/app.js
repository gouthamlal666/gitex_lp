/* RAG Holdings at GITEX GLOBAL 2026 · Alpine components
   Page states (8 and 12 Dec), [CONFIRM] switches, WhatsApp links, GA4 dataLayer, lead form. */

/* =====================================================================
   CONFIG: the only block Marketing / dev should need to edit.
   ===================================================================== */
window.RAG_CONFIG = {
  // Force a page state: null (auto by Dubai date), 'summit', 'week' or 'after'.
  // QA override per visit: ?state=summit|week|after
  forceState: null,

  // [CONFIRM] items (brief section 10). true = main copy, false = approved fallback.
  confirm: {
    offer24h: true,       // Hero "Business setup in 24 hours." tag
    benefitGolden: true,  // Founder Pass: Golden Visa eligibility check
    benefitBank: true,    // Founder Pass: bank-readiness check
    benefitDay: true,     // Founder Pass: a day at RAG Biz HQ
    benefitClub: true,    // Founder Pass: RAG Club invitation
    replyTime: true,      // "within one working day"
    smartAccess: true,    // "One licence can give you access to all three."
    qatarBig5: true,      // Qatar Big 5 line
    celebrities: true,    // Leclerc, Sania Mirza, Pjanic tiles
    hugoBoss: true,       // HUGO BOSS UAE band
    incubatorSeal: false  // Seal image (Dubai SME marks). Text only until cleared.
  },

  // Lead endpoint: POST JSON, 2xx = success. '/leads' saves to the Laravel database (admin at /admin).
  // Empty = demo mode (simulated success, payload logged to the console).
  formEndpoint: '/leads',
  recaptchaSiteKey: '', // reCAPTCHA v3, invisible. Empty = skipped.

  phone: '971586046586',
  waText: {
    gitex: 'Hi RAG, I would like to book a meeting during GITEX GLOBAL 2026.',
    after: 'Hi RAG, I would like my Founder Pass.'
  },
  appendSourceToWhatsApp: true,

  // Popup form. Opens once per visit, never after a lead is sent, never while the main form is on screen.
  // QA: ?popup=1 opens it straight away.
  popup: {
    enabled: true,
    exitIntent: true,      // desktop: pointer leaves through the top of the window
    minSeconds: 15,        // earliest automatic open
    scrollPercent: 35,     // ...and only after this much of the page is read
    fallbackSeconds: 45,   // or after this long, whatever the scroll
    ctaOpensPopup: true    // header and sticky-bar "Book a meeting" open the popup instead of scrolling
  },
  reviewsUrl: 'https://www.google.com/maps/search/?api=1&query=RAG+Global+Business+Hub+Al+Qusais+Dubai'
};

(function () {
  var C = window.RAG_CONFIG;
  var params = new URLSearchParams(location.search);

  // 8 Dec 00:00 Dubai = 7 Dec 20:00 UTC; 12 Dec 00:00 Dubai = 11 Dec 20:00 UTC
  var WEEK_FROM = Date.UTC(2026, 11, 7, 20, 0, 0);
  var AFTER_FROM = Date.UTC(2026, 11, 11, 20, 0, 0);
  var SUMMIT_AT = Date.UTC(2026, 11, 6, 20, 0, 0); // 7 Dec 00:00 Dubai

  function resolveState() {
    var q = params.get('state');
    if (q && /^(summit|week|after)$/.test(q)) return { s: q, forced: true };
    if (C.forceState) return { s: C.forceState, forced: true };
    var n = Date.now();
    return { s: n >= AFTER_FROM ? 'after' : n >= WEEK_FROM ? 'week' : 'summit', forced: false };
  }
  var R = resolveState();

  // UTMs kept in sessionStorage
  var UTM_KEYS = ['utm_source', 'utm_medium', 'utm_campaign', 'utm_content'];
  var utm = {};
  UTM_KEYS.forEach(function (k) {
    var v = params.get(k);
    try { if (v) sessionStorage.setItem('rag_' + k, v); utm[k] = v || sessionStorage.getItem('rag_' + k) || ''; }
    catch (e) { utm[k] = v || ''; }
  });

  window.dataLayer = window.dataLayer || [];
  function track(event, data) {
    window.dataLayer.push(Object.assign({ event: event }, data || {}));
    if (event === 'generate_lead' && typeof window.fbq === 'function') window.fbq('track', 'Lead');
  }
  function isMobile() { return window.matchMedia('(max-width: 1023px)').matches || /Mobi|Android|iPhone/i.test(navigator.userAgent); }

  var NUM = ['zero', 'one', 'two', 'three', 'four', 'five'];

  var TITLES = {
    gitex: 'RAG Holdings at GITEX GLOBAL 2026 | Book a Meeting',
    after: 'RAG Holdings Founder Pass | Start Your UAE Business'
  };

  document.addEventListener('alpine:init', function () {

    /* ---------- Page root ---------- */
    Alpine.data('page', function () {
      return {
        state: R.s,
        forced: R.forced,
        cf: C.confirm,
        utm: utm,
        scrolled: false,
        heroGone: false,
        formOn: false,
        mobile: isMobile(),
        cd: { d: '00', h: '00', m: '00', s: '00', live: false },
        popup: false,
        popupKey: 0,
        t0: Date.now(),

        init: function () {
          var self = this;
          document.title = this.state === 'after' ? TITLES.after : TITLES.gitex;
          this.onScroll();
          window.addEventListener('scroll', function () { self.onScroll(); }, { passive: true });
          window.addEventListener('resize', function () { self.mobile = isMobile(); });
          this.tick();
          setInterval(function () { self.tick(); self.autoPopup(); }, 1000);
          if (C.popup.enabled && C.popup.exitIntent) {
            document.addEventListener('mouseout', function (e) {
              if (!e.relatedTarget && e.clientY <= 0 && Date.now() - self.t0 > 5000) self.openPopup('exit_intent', true);
            });
          }
          this.$watch('popup', function (v) {
            document.body.classList.toggle('popup-open', v);
            if (window.lenis) { v ? window.lenis.stop() : window.lenis.start(); }
          });
          window.addEventListener('lead-done', function () { try { sessionStorage.setItem('rag_lead', '1'); } catch (e) {} });
          if (params.get('popup') === '1') setTimeout(function () { self.openPopup('qa'); }, 600);
        },
        onScroll: function () { this.scrolled = window.scrollY > 40; },

        /* ---------- Popup ---------- */
        flag: function (k) { try { return sessionStorage.getItem(k) === '1'; } catch (e) { return false; } },
        autoPopup: function () {
          var P = C.popup;
          if (!P.enabled || this.popup) return;
          var secs = (Date.now() - this.t0) / 1000;
          var h = document.documentElement, read = (window.scrollY + window.innerHeight) / h.scrollHeight * 100;
          if ((secs >= P.minSeconds && read >= P.scrollPercent) || secs >= P.fallbackSeconds) this.openPopup('auto', true);
        },
        openPopup: function (trigger, auto) {
          if (this.popup) return;
          if (auto && (this.flag('rag_popup_seen') || this.flag('rag_lead') || this.formOn)) return;
          try { sessionStorage.setItem('rag_popup_seen', '1'); } catch (e) {}
          this.popupKey++;
          this.popup = true;
          track('popup_view', { trigger: trigger });
        },
        closePopup: function (how) {
          if (!this.popup) return;
          this.popup = false;
          track('popup_close', { method: how || 'button' });
        },
        cta: function (loc) {
          if (C.popup.enabled && C.popup.ctaOpensPopup) this.openPopup(loc); else this.toForm();
        },
        tick: function () {
          var ms = SUMMIT_AT - Date.now();
          if (ms <= 0 || this.state !== 'summit') { this.cd.live = false; return; }
          var p = function (n) { return String(n).padStart(2, '0'); };
          this.cd = { d: p(Math.floor(ms / 864e5)), h: p(Math.floor(ms / 36e5) % 24), m: p(Math.floor(ms / 6e4) % 60), s: p(Math.floor(ms / 1e3) % 60), live: true };
        },

        get isSummit() { return this.state === 'summit'; },
        get isAfter() { return this.state === 'after'; },
        get passCount() {
          var c = this.cf; return 1 + [c.benefitGolden, c.benefitBank, c.benefitDay, c.benefitClub].filter(Boolean).length;
        },
        get passWord() { return NUM[this.passCount]; },
        passNum: function (key) {
          // Renumber visible Founder Pass items in order
          var order = ['base', 'benefitGolden', 'benefitBank', 'benefitDay', 'benefitClub'];
          var c = this.cf, n = 0;
          for (var i = 0; i < order.length; i++) {
            if (order[i] === 'base' || c[order[i]]) n++;
            if (order[i] === key) return String(n).padStart(2, '0');
          }
          return '';
        },
        get waUrl() {
          var t = this.isAfter ? C.waText.after : C.waText.gitex;
          if (C.appendSourceToWhatsApp && this.utm.utm_source) t += ' (' + this.utm.utm_source + ')';
          return 'https://wa.me/' + C.phone + '?text=' + encodeURIComponent(t);
        },
        get waTarget() { return this.mobile ? null : '_blank'; },
        get showSticky() { return this.heroGone && !this.formOn; },
        reviewsUrl: C.reviewsUrl,

        wa: function (loc) { track('whatsapp_click', { button_location: loc }); },
        call: function (loc) { track('call_click', { button_location: loc }); },
        faq: function (q) { track('faq_open', { question: q }); },
        toForm: function () {
          var el = document.getElementById(window.innerWidth < 1024 ? 'form-anchor' : 'book');
          var y = el.getBoundingClientRect().top + window.scrollY - (window.innerWidth < 1024 ? 90 : 0);
          if (window.lenis) window.lenis.scrollTo(y, { duration: 1.4 });
          else window.scrollTo({ top: y, behavior: 'smooth' });
        }
      };
    });

    /* ---------- Founder Pass card tilt ---------- */
    Alpine.data('tilt', function () {
      return {
        rx: 0, ry: 0, mx: 30, my: 20,
        move: function (e) {
          if (window.matchMedia('(hover: none)').matches) return;
          var r = this.$el.getBoundingClientRect();
          var x = (e.clientX - r.left) / r.width, y = (e.clientY - r.top) / r.height;
          this.ry = (x - 0.5) * 14; this.rx = (0.5 - y) * 12; this.mx = x * 100; this.my = y * 100;
        },
        leave: function () { this.rx = 0; this.ry = 0; this.mx = 30; this.my = 20; },
        get style() { return 'transform: perspective(1100px) rotateX(' + this.rx + 'deg) rotateY(' + this.ry + 'deg); --mx:' + this.mx + '%; --my:' + this.my + '%'; }
      };
    });

    /* ---------- Count-up numbers ---------- */
    Alpine.data('countUp', function (to, opts) {
      opts = opts || {};
      return {
        val: opts.start != null ? opts.start : 0,
        done: false,
        run: function () {
          if (this.done) return; this.done = true;
          var self = this, from = this.val, t0 = performance.now(), dur = opts.dur || 1600;
          if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) { self.val = to; return; }
          (function step(t) {
            var p = Math.min(1, (t - t0) / dur), e = 1 - Math.pow(1 - p, 4);
            self.val = Math.round(from + (to - from) * e);
            if (p < 1) requestAnimationFrame(step);
          })(t0);
        },
        get text() { return (opts.comma ? this.val.toLocaleString('en-US') : this.val) + (opts.suffix || ''); }
      };
    });

    /* ---------- Simple carousel (reviews on mobile) ---------- */
    Alpine.data('snap', function () {
      return {
        i: 0,
        onScroll: function () {
          var t = this.$refs.track, kids = t.children, best = 1e9, idx = 0;
          for (var k = 0; k < kids.length; k++) {
            var d = Math.abs(kids[k].getBoundingClientRect().left - t.getBoundingClientRect().left - 20);
            if (d < best) { best = d; idx = k; }
          }
          this.i = idx;
        },
        go: function (k) { var c = this.$refs.track.children[k]; if (c) this.$refs.track.scrollTo({ left: c.offsetLeft - 20, behavior: 'smooth' }); }
      };
    });

    /* ---------- Lead form (3 short steps) ---------- */
    Alpine.data('leadForm', function (opts) {
      opts = opts || {};
      var where = opts.where || 'page';
      return {
        where: where,
        step: 1,
        steps: 3,
        sending: false,
        done: false,
        started: false,
        failMsg: '',
        countries: window.RAG_COUNTRIES || [],
        f: { meet_how: '', setting_up: '', start_when: '', full_name: '', cc: '971', phone: '', visas: '', email: '', company_website: '', company_fax: '' },
        e: {},

        get meetOptions() {
          var o = ['At RAG Biz HQ, Sheikh Zayed Road', 'Online video call', 'WhatsApp chat first'];
          if (Alpine.$data(document.body).isSummit) o.unshift('At the GITEX Summit (7 Dec)');
          return o;
        },
        setup: ['New UAE company', 'UAE branch of an existing company', 'Moving a company to the UAE', 'Not sure yet'],
        when: ['This month', 'In 1 to 3 months', 'Later'],
        visaOpts: ['1', '2 to 5', '6 or more', 'Not sure yet'],

        get progress() { return this.done ? 100 : Math.round(((this.step - 1) / this.steps) * 100 + 100 / this.steps / 2); },

        start: function () { if (!this.started) { this.started = true; track('form_start', { form_location: where }); } },
        pick: function (k, v) { this.start(); this.f[k] = v; delete this.e[k]; this.e = Object.assign({}, this.e); },

        e164: function () {
          var cc = this.f.cc, d = String(this.f.phone || '').replace(/\D/g, '');
          if (d.indexOf('00' + cc) === 0) d = d.slice(2 + cc.length);
          else if (d.indexOf(cc) === 0 && d.length > 9) d = d.slice(cc.length);
          d = d.replace(/^0+/, '');
          return { v: '+' + cc + d, n: d };
        },

        check: function (s) {
          var e = {};
          if (s === 1) { if (!this.f.meet_how) e.meet_how = 'Please choose how you would like to meet.'; }
          if (s === 2) {
            if (!this.f.setting_up) e.setting_up = 'Please choose what you are setting up.';
            if (!this.f.start_when) e.start_when = 'Please choose when you want to start.';
          }
          if (s === 3) {
            if (this.f.full_name.trim().length < 2) e.full_name = 'Please enter your full name.';
            var p = this.e164(); if (p.n.length < 6 || p.n.length > 14) e.phone = 'Please enter a valid WhatsApp number.';
            var em = this.f.email.trim(); if (em && !/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(em)) e.email = 'Please check your email address.';
            var w = this.f.company_website.trim(); if (w && !/^(https?:\/\/)?([\w-]+\.)+[a-z]{2,}(\/\S*)?$/i.test(w)) e.company_website = 'Please check the website address.';
          }
          this.e = e;
          return Object.keys(e).length === 0;
        },
        next: function () {
          if (!this.check(this.step)) return this.focusErr();
          this.step = Math.min(this.steps, this.step + 1);
          var self = this;
          this.$nextTick(function () {
            if (where === 'page') self.$refs.card.scrollIntoView({ behavior: 'smooth', block: 'start' });
            else { self.$refs.card.scrollTop = 0; var b = self.$refs.card.querySelector('button.f-chip, input'); if (b) b.focus({ preventScroll: true }); }
          });
        },
        back: function () { this.e = {}; this.step = Math.max(1, this.step - 1); },
        focusErr: function () {
          var self = this;
          this.$nextTick(function () { var el = self.$root.querySelector('[data-err="true"]'); if (el) { el.scrollIntoView({ behavior: 'smooth', block: 'center' }); var i = el.querySelector('input,button'); if (i) i.focus({ preventScroll: true }); } });
        },

        dubaiNow: function () {
          var o = {}; new Intl.DateTimeFormat('en-GB', { timeZone: 'Asia/Dubai', year: 'numeric', month: '2-digit', day: '2-digit', hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: false })
            .formatToParts(new Date()).forEach(function (p) { o[p.type] = p.value; });
          return o.year + '-' + o.month + '-' + o.day + 'T' + o.hour + ':' + o.minute + ':' + o.second + '+04:00';
        },
        token: function () {
          return new Promise(function (res) {
            if (!C.recaptchaSiteKey || !window.grecaptcha) return res('');
            window.grecaptcha.ready(function () { window.grecaptcha.execute(C.recaptchaSiteKey, { action: 'gitex_lead' }).then(res, function () { res(''); }); });
          });
        },

        submit: function () {
          if (this.sending) return;
          this.failMsg = '';
          // Validate every step; jump back to the first one with a gap
          for (var s = 1; s <= 3; s++) { if (!this.check(s)) { this.step = s; return this.focusErr(); } }
          if (this.f.company_fax) { this.done = true; return; } // honeypot
          this.sending = true;
          var self = this, root = Alpine.$data(document.body);
          var data = {
            full_name: this.f.full_name.trim(), whatsapp: this.e164().v, meet_how: this.f.meet_how,
            setting_up: this.f.setting_up, start_when: this.f.start_when, visas: this.f.visas,
            email: this.f.email.trim(), company_website: this.f.company_website.trim(),
            utm_source: utm.utm_source, utm_medium: utm.utm_medium, utm_campaign: utm.utm_campaign, utm_content: utm.utm_content,
            page_url: location.href, referrer: document.referrer || '', submitted_at: this.dubaiNow(),
            device: isMobile() ? 'mobile' : 'desktop', page_state: root.state, form_location: where
          };
          data.email_subject = 'GITEX meeting request: ' + data.full_name + ' · ' + data.meet_how + ' · ' + data.setting_up + ' · ' + data.start_when + ' · ' + (data.utm_source || 'direct');

          this.token().then(function (tk) {
            data.recaptcha_token = tk;
            if (!C.formEndpoint) {
              console.info('[RAG GITEX] Demo mode, no formEndpoint set. Lead payload:', data);
              return new Promise(function (r) { setTimeout(r, 900); });
            }
            return fetch(C.formEndpoint, { method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' }, body: JSON.stringify(data) })
              .then(function (r) { if (!r.ok) throw new Error('HTTP ' + r.status); });
          }).then(function () {
            track('generate_lead', { meet_how: data.meet_how, setting_up: data.setting_up, start_when: data.start_when, visas: data.visas || '', utm_source: data.utm_source || '', form_location: where });
            self.done = true;
            window.dispatchEvent(new CustomEvent('lead-done', { detail: { where: where } }));
            self.$nextTick(function () {
              if (where === 'page') self.$refs.card.scrollIntoView({ behavior: 'smooth', block: 'center' });
              self.$refs.thanks && self.$refs.thanks.focus({ preventScroll: true });
            });
          }).catch(function () {
            self.failMsg = 'Sorry, we could not send your request. Please try again, or message us on WhatsApp.';
          }).finally(function () { self.sending = false; });
        }
      };
    });
  });

  if (C.recaptchaSiteKey) {
    var s = document.createElement('script');
    s.src = 'https://www.google.com/recaptcha/api.js?render=' + encodeURIComponent(C.recaptchaSiteKey);
    s.async = true; document.head.appendChild(s);
  }
})();

/* Every country, UAE first. [iso, name, dial] */
window.RAG_COUNTRIES = ('AE,United Arab Emirates,971|SA,Saudi Arabia,966|QA,Qatar,974|KW,Kuwait,965|BH,Bahrain,973|OM,Oman,968|IN,India,91|PK,Pakistan,92|GB,United Kingdom,44|US,United States,1|' +
  'AF,Afghanistan,93|AL,Albania,355|DZ,Algeria,213|AD,Andorra,376|AO,Angola,244|AG,Antigua and Barbuda,1|AR,Argentina,54|AM,Armenia,374|AU,Australia,61|AT,Austria,43|AZ,Azerbaijan,994|BS,Bahamas,1|BD,Bangladesh,880|BB,Barbados,1|BY,Belarus,375|BE,Belgium,32|BZ,Belize,501|BJ,Benin,229|BT,Bhutan,975|BO,Bolivia,591|BA,Bosnia and Herzegovina,387|BW,Botswana,267|BR,Brazil,55|BN,Brunei,673|BG,Bulgaria,359|BF,Burkina Faso,226|BI,Burundi,257|KH,Cambodia,855|CM,Cameroon,237|CA,Canada,1|CV,Cape Verde,238|CF,Central African Republic,236|TD,Chad,235|CL,Chile,56|CN,China,86|CO,Colombia,57|KM,Comoros,269|CG,Congo,242|CD,Congo (DRC),243|CR,Costa Rica,506|CI,Côte d\'Ivoire,225|HR,Croatia,385|CU,Cuba,53|CY,Cyprus,357|CZ,Czechia,420|DK,Denmark,45|DJ,Djibouti,253|DM,Dominica,1|DO,Dominican Republic,1|EC,Ecuador,593|EG,Egypt,20|SV,El Salvador,503|GQ,Equatorial Guinea,240|ER,Eritrea,291|EE,Estonia,372|SZ,Eswatini,268|ET,Ethiopia,251|FJ,Fiji,679|FI,Finland,358|FR,France,33|GA,Gabon,241|GM,Gambia,220|GE,Georgia,995|DE,Germany,49|GH,Ghana,233|GR,Greece,30|GD,Grenada,1|GT,Guatemala,502|GN,Guinea,224|GW,Guinea-Bissau,245|GY,Guyana,592|HT,Haiti,509|HN,Honduras,504|HK,Hong Kong,852|HU,Hungary,36|IS,Iceland,354|ID,Indonesia,62|IR,Iran,98|IQ,Iraq,964|IE,Ireland,353|IL,Israel,972|IT,Italy,39|JM,Jamaica,1|JP,Japan,81|JO,Jordan,962|KZ,Kazakhstan,7|KE,Kenya,254|KI,Kiribati,686|XK,Kosovo,383|KG,Kyrgyzstan,996|LA,Laos,856|LV,Latvia,371|LB,Lebanon,961|LS,Lesotho,266|LR,Liberia,231|LY,Libya,218|LI,Liechtenstein,423|LT,Lithuania,370|LU,Luxembourg,352|MO,Macao,853|MG,Madagascar,261|MW,Malawi,265|MY,Malaysia,60|MV,Maldives,960|ML,Mali,223|MT,Malta,356|MH,Marshall Islands,692|MR,Mauritania,222|MU,Mauritius,230|MX,Mexico,52|FM,Micronesia,691|MD,Moldova,373|MC,Monaco,377|MN,Mongolia,976|ME,Montenegro,382|MA,Morocco,212|MZ,Mozambique,258|MM,Myanmar,95|NA,Namibia,264|NR,Nauru,674|NP,Nepal,977|NL,Netherlands,31|NZ,New Zealand,64|NI,Nicaragua,505|NE,Niger,227|NG,Nigeria,234|KP,North Korea,850|MK,North Macedonia,389|NO,Norway,47|PW,Palau,680|PS,Palestine,970|PA,Panama,507|PG,Papua New Guinea,675|PY,Paraguay,595|PE,Peru,51|PH,Philippines,63|PL,Poland,48|PT,Portugal,351|PR,Puerto Rico,1|RO,Romania,40|RU,Russia,7|RW,Rwanda,250|KN,Saint Kitts and Nevis,1|LC,Saint Lucia,1|VC,Saint Vincent and the Grenadines,1|WS,Samoa,685|SM,San Marino,378|ST,São Tomé and Príncipe,239|SN,Senegal,221|RS,Serbia,381|SC,Seychelles,248|SL,Sierra Leone,232|SG,Singapore,65|SK,Slovakia,421|SI,Slovenia,386|SB,Solomon Islands,677|SO,Somalia,252|ZA,South Africa,27|KR,South Korea,82|SS,South Sudan,211|ES,Spain,34|LK,Sri Lanka,94|SD,Sudan,249|SR,Suriname,597|SE,Sweden,46|CH,Switzerland,41|SY,Syria,963|TW,Taiwan,886|TJ,Tajikistan,992|TZ,Tanzania,255|TH,Thailand,66|TL,Timor-Leste,670|TG,Togo,228|TO,Tonga,676|TT,Trinidad and Tobago,1|TN,Tunisia,216|TR,Türkiye,90|TM,Turkmenistan,993|TV,Tuvalu,688|UG,Uganda,256|UA,Ukraine,380|UY,Uruguay,598|UZ,Uzbekistan,998|VU,Vanuatu,678|VA,Vatican City,39|VE,Venezuela,58|VN,Vietnam,84|YE,Yemen,967|ZM,Zambia,260|ZW,Zimbabwe,263')
  .split('|').map(function (r) {
    var p = r.split(',');
    var flag = p[0].replace(/./g, function (c) { return String.fromCodePoint(127397 + c.charCodeAt(0)); });
    return { iso: p[0], name: p[1], dial: p[2], flag: flag, key: p[0] + p[2] };
  });
