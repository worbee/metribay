// node_modules/vanilla-cookieconsent/dist/cookieconsent.mjs
var e = "opt-in", t = "opt-out", n = "show--consent", r = "show--preferences", i = "disable--interaction", a = "data-category", o = "button", s = "aria-hidden", c = "btn-group", l = "click", u = "data-role", d = "consentModal", f = "preferencesModal", p = class {
	constructor() {
		this.t = {
			mode: e,
			revision: 0,
			autoShow: !0,
			lazyHtmlGeneration: !0,
			autoClearCookies: !0,
			manageScriptTags: !0,
			hideFromBots: !0,
			respectGpc: !1,
			cookie: {
				name: "cc_cookie",
				expiresAfterDays: 182,
				domain: "",
				path: "/",
				secure: !0,
				sameSite: "Lax"
			}
		}, this.o = {
			i: {},
			l: "",
			_: {},
			u: {},
			p: {},
			m: [],
			v: !1,
			h: null,
			C: null,
			S: null,
			M: "",
			k: !0,
			D: !1,
			T: !1,
			N: !1,
			A: !1,
			H: [],
			j: !1,
			I: !0,
			P: [],
			L: !1,
			V: "",
			F: !1,
			O: [],
			R: [],
			B: [],
			$: [],
			G: !1,
			U: !1,
			J: !1,
			q: [],
			K: [],
			W: [],
			X: {},
			Y: {},
			Z: {},
			ee: {},
			te: {},
			oe: []
		}, this.ne = {
			ae: {},
			se: {}
		}, this.ce = {}, this.re = {
			ie: "cc:onFirstConsent",
			le: "cc:onConsent",
			de: "cc:onChange",
			_e: "cc:onModalShow",
			fe: "cc:onModalHide",
			ue: "cc:onModalReady"
		};
	}
}, m = new p(), h = (e, t) => e.indexOf(t), g = (e, t) => h(e, t) !== -1, _ = (e) => Object.keys(e), v = (e) => Array.from(new Set(e)), y = (e) => {
	if (typeof e != "object" || !e) return e;
	if (e instanceof Date) return new Date(e.getTime());
	let t = Array.isArray(e) ? [] : {};
	for (let n in e) t[n] = y(e[n]);
	return t;
}, b = (e, t) => {
	let n = e || [], r = t || [];
	return n.filter((e) => !g(r, e)).concat(r.filter((e) => !g(n, e)));
}, x = () => document.activeElement, S = (e) => e.preventDefault(), C = (e, t) => e.querySelectorAll(t), w = (e) => e.dispatchEvent(new Event("change")), T = (e, t) => {
	let n = document.createElement(e);
	return e === o && (n.type = e), t && k(n, t), n;
}, E = (e, t, n) => e.setAttribute(t, n), D = (e, t, n) => {
	e.removeAttribute(n ? "data-" + t : t);
}, ee = (e, t, n) => e.getAttribute(n ? "data-" + t : t), O = (e, t) => e.appendChild(t), k = (e, t) => e.classList.add(t), A = (e, t) => k(e, "cm__" + t), j = (e, t) => k(e, "pm__" + t), te = (e, t) => e.classList.remove(t), M = (e, t, n, r) => {
	e.addEventListener(t, n), r && m.o.m.push({
		pe: e,
		me: t,
		ge: n
	});
}, ne = (e, t, n) => {
	e && (t && (e.tabIndex = -1), e.focus({ preventScroll: n }), t && e.removeAttribute("tabindex"));
}, re = () => {
	let { be: e, ve: t } = m.ne;
	return [.../* @__PURE__ */ new Set([e, t])].filter((e) => e);
}, ie = (e, t, n = re()) => {
	for (let r of n) r.classList.toggle(e, !!t);
}, ae, oe = (e) => {
	clearTimeout(ae);
	let t = re();
	e ? ie(i, !0, t) : ae = setTimeout(() => {
		ie(i, !1, t);
	}, 500);
}, se = (e) => Array.isArray(e), ce = (e) => typeof e == "string", le = (e) => !!e && typeof e == "object" && !se(e), ue = (e) => typeof e == "function", de = () => {
	let e = m.ne.ae;
	if (!e) return [];
	let t = [];
	for (let n in e) e[n].checked && t.push(n);
	return t;
}, fe = () => m.t.respectGpc && m.o.k && !0 === navigator.globalPrivacyControl, pe = (e, t, n) => {
	let r = m.o;
	return !!r.F[e].readOnly || (n ? t ? g(r.Y[e], t) : g(r.R, e) : g(r.$, e));
}, me = (e) => {
	let { ae: t, se: n } = m.ne;
	for (let r in t) {
		let i = [];
		t[r].checked = pe(r, "", e);
		for (let t in n[r]) {
			let a = n[r][t];
			a.checked = pe(r, t, e), a.checked && i.push(t);
		}
		m.o.Z[r] = i;
	}
}, he = (e) => {
	m.o.R = v(e), m.o.V = (() => {
		let e = "custom", { R: t, O: n, B: r } = m.o, i = t.length;
		return i === n.length ? e = "all" : i === r.length && (e = "necessary"), e;
	})();
}, ge = (e, t) => dispatchEvent(new CustomEvent(e, { detail: t })), _e = (e, t, n) => {
	let { de: r, le: i, ie: a, fe: o, ue: s, _e: c } = m.ce, l = m.re;
	if (t) {
		let r = { modalName: t };
		return e === l._e ? ue(c) && c(r) : e === l.fe ? ue(o) && o(r) : (r.modal = n, ue(s) && s(r)), ge(e, r);
	}
	let u = { cookie: m.o.p };
	e === l.ie ? ue(a) && a(y(u)) : e === l.le ? ue(i) && i(y(u)) : (u.changedCategories = m.o.P, u.changedServices = m.o.ee, ue(r) && r(y(u))), ge(e, y(u));
}, ve = () => {
	let { R: e, Y: t, ee: n, O: r, X: i, oe: o, P: s } = m.o;
	for (let e of r) {
		let r = n[e], a = r && r.length > 0 ? r : t[e] || [];
		for (let n of a) {
			let r = i[e][n];
			if (!r) continue;
			let { onAccept: a, onReject: o } = r;
			!r.he && g(t[e], n) ? (r.he = !0, ue(a) && a()) : r.he && !g(t[e], n) && (r.he = !1, ue(o) && o());
		}
	}
	if (!m.t.manageScriptTags) return;
	let c = (r, i) => {
		if (i >= r.length) return;
		let l = o[i];
		if (l.ye) return c(r, i + 1);
		let u = l.Ce, d = l.we, f = l.Se, p = g(e, d), m = !!f && g(t[d], f);
		if (!f && !l.xe && p || !f && l.xe && !p && g(s, d) || f && !l.xe && m || f && l.xe && !m && g(n[d] || [], f)) {
			l.ye = !0;
			let e = ee(u, "type", !0);
			D(u, "type", !!e), D(u, a);
			let t = ee(u, "src", !0);
			t && D(u, "src", !0);
			let n = T("script");
			n.textContent = u.innerHTML;
			for (let { nodeName: e } of u.attributes) E(n, e, u[e] || ee(u, e));
			e && (n.type = e), t ? n.src = t : t = u.src;
			let o = !!t && (!e || ["text/javascript", "module"].includes(e));
			if (o && (n.onload = n.onerror = () => {
				c(r, ++i);
			}), u.replaceWith(n), o) return;
		}
		c(r, ++i);
	};
	c(o, 0);
}, ye = (e, t, n, r) => {
	let i = "accept-", { show: a, showPreferences: o, hide: s, hidePreferences: c, acceptCategory: u } = t, d = e || document, f = (e) => C(d, `[data-cc="${e}"]`), p = (e, t) => {
		S(e), u(t), c(), s();
	}, h = f("show-preferencesModal"), g = f("show-consentModal"), _ = f(i + "all"), v = f(i + "necessary"), y = f(i + "custom"), b = m.t.lazyHtmlGeneration;
	for (let e of h) E(e, "aria-haspopup", "dialog"), M(e, l, (e) => {
		S(e), o();
	}, !0), b && (M(e, "mouseenter", (e) => {
		S(e), m.o.A || n(t, r);
	}, !0), M(e, "focus", () => {
		m.o.A || n(t, r);
	}, !0));
	for (let e of g) E(e, "aria-haspopup", "dialog"), M(e, l, (e) => {
		S(e), a(!0);
	}, !0);
	for (let e of _) M(e, l, (e) => {
		p(e, "all");
	}, !0);
	for (let e of y) M(e, l, (e) => {
		p(e);
	}, !0);
	for (let e of v) M(e, l, (e) => {
		p(e, []);
	}, !0);
}, be = (e) => {
	let t = m.ne, n = m.o;
	((e) => {
		let r = e === t.Me;
		M(n.i.disablePageInteraction ? t.be : r ? t.ke : t.be, "keydown", (i) => {
			if (i.key !== "Tab" || !(r ? n.T && !n.N : n.N)) return;
			let a = x(), o = r ? n.q : n.K;
			if (o.length !== 0) {
				if (i.shiftKey) {
					let n = r ? t.De : t.Te;
					a !== o[0] && a !== n && e.contains(a) || (S(i), ne(o[1]));
				} else a !== o[1] && e.contains(a) || (S(i), ne(o[0]));
			}
		}, !0);
	})(e);
}, xe = [
	"[href]",
	o,
	"input",
	"details",
	"[tabindex]"
].map((e) => e + ":not([tabindex=\"-1\"])").join(","), Se = (e) => {
	let { o: t, ne: n } = m, r = (e, t) => {
		let n = C(e, xe);
		t[0] = n[0], t[1] = n[n.length - 1];
	};
	e === 1 && t.D && r(n.Me, t.q), e === 2 && t.A && r(n.Ee, t.K);
}, Ce = [
	"M 19.5 4.5 L 4.5 19.5 M 4.5 4.501 L 19.5 19.5",
	"M 3.572 13.406 L 8.281 18.115 L 20.428 5.885",
	"M 21.999 6.94 L 11.639 17.18 L 2.001 6.82 "
], we = (e = 0, t = 1.5) => `<svg aria-hidden="true" viewBox="0 0 24 24" stroke-width="${t}"><path d="${Ce[e]}"/></svg>`, Te = "bottom", Ee = "left", De = "center", Oe = "right", ke = "inline", Ae = "wide", je = "pm--", Me = [
	"middle",
	"top",
	Te
], Ne = [
	Ee,
	De,
	Oe
], Pe = {
	box: {
		Ne: [Ae, ke],
		Ae: Me,
		He: Ne,
		je: Te,
		Ie: Oe
	},
	cloud: {
		Ne: [ke],
		Ae: Me,
		He: Ne,
		je: Te,
		Ie: De
	},
	bar: {
		Ne: [ke],
		Ae: Me.slice(1),
		He: [],
		je: Te,
		Ie: ""
	}
}, Fe = {
	box: {
		Ne: [],
		Ae: [],
		He: [],
		je: "",
		Ie: ""
	},
	bar: {
		Ne: [Ae],
		Ae: [],
		He: [Ee, Oe],
		je: "",
		Ie: Ee
	}
}, Ie = (e) => {
	let t = m.o.i.guiOptions, n = t && t.consentModal, r = t && t.preferencesModal;
	e === 0 && Le(m.ne.Me, Pe, n, "cm--", "box", "cm"), e === 1 && Le(m.ne.Ee, Fe, r, je, "box", "pm");
}, Le = (e, t, n, r, i, a) => {
	e.className = a;
	let o = n && n.layout, s = n && n.position, c = n && n.flipButtons, l = !n || !1 !== n.equalWeightButtons, u = o && o.split(" ") || [], d = u[0], f = u[1], p = d in t ? d : i, h = t[p], _ = g(h.Ne, f) && f, v = s && s.split(" ") || [], y = v[0], b = r === je ? v[0] : v[1], x = g(h.Ae, y) ? y : h.je, S = g(h.He, b) ? b : h.Ie, C = (t) => {
		t && k(e, r + t);
	};
	C(p), C(_), C(x), C(S), c && C("flip");
	let w = a + "__btn--secondary";
	if (a === "cm") {
		let { Pe: e, Le: t } = m.ne;
		e && (l ? te(e, w) : k(e, w)), t && (l ? te(t, w) : k(t, w));
	} else {
		let { Ve: e } = m.ne;
		e && (l ? te(e, w) : k(e, w));
	}
}, Re = (e, t) => {
	let n = m.o, r = m.ne, { hide: i, hidePreferences: a, acceptCategory: d } = e, p = (e) => {
		d(e), a(), i();
	}, h = n.u && n.u.preferencesModal;
	if (!h) return;
	let g = h.title, v = h.closeIconLabel, y = h.acceptAllBtn, b = h.acceptNecessaryBtn, x = h.savePreferencesBtn, S = h.sections || [], C = y || b || x;
	if (r.Fe) r.Oe = T("div", "pm__body");
	else {
		r.Fe = T("div", "pm-wrapper");
		let e = T("div", "pm-overlay");
		O(r.Fe, e), M(e, l, a), r.Ee = T("div", "pm"), E(r.Ee, "role", "dialog"), E(r.Ee, s, !0), E(r.Ee, "aria-modal", !0), E(r.Ee, "aria-labelledby", "pm__title"), M(r.be, "keydown", (e) => {
			e.key === "Escape" && a();
		}, !0), r.Re = T("div", "pm__header"), r.Be = T("h2", "pm__title"), r.Be.id = "pm__title", r.$e = T(o, "pm__close-btn"), E(r.$e, "aria-label", h.closeIconLabel || ""), M(r.$e, l, a), r.Ge = T("span"), r.Ge.innerHTML = we(), O(r.$e, r.Ge), r.Ue = T("div", "pm__body"), r.Je = T("div", "pm__footer"), r.ze = T("div"), r.qe = T("div"), j(r.ze, c), j(r.qe, c), O(r.Je, r.ze), O(r.Je, r.qe), O(r.Re, r.Be), O(r.Re, r.$e), r.Te = r.Be, E(r.Te, "tabIndex", -1), O(r.Ee, r.Re), O(r.Ee, r.Ue), O(r.Fe, r.Ee);
	}
	let w;
	g && (r.Be.innerHTML = g, v && E(r.$e, "aria-label", v)), S.forEach((e, t) => {
		let i = e.title, a = e.description, c = e.linkedCategory, l = c && n.F[c], u = e.cookieTable, d = u && u.body, f = d && d.length > 0, p = !!l, m = p && n.X[c], g = le(m) && _(m) || [], v = p && !!i && (!!a || !!f || _(m).length > 0), y = g.length, b = c + "-desc", x = T("div", "pm__section"), S, C;
		if ((v || a) && (S = T("div", "pm__section-desc-wrapper")), v && y > 0 && O(S, ze(m, g, l, c)), i) {
			let e = T("div");
			if (C = T(p ? o : "div"), j(e, "section-title-wrapper"), j(C, "section-title"), C.innerHTML = i, O(e, C), p) {
				x.className += "--toggle";
				let t = We(i, c, l), n = h.serviceCounterLabel;
				if (y > 0 && ce(n) && O(C, Be(y, n)), v) {
					let t = T("span");
					t.innerHTML = we(2, 3.5), j(t, "section-arrow"), O(e, t), j(x, "section--expandable"), E(C, "aria-expanded", !1), E(C, "aria-controls", b);
				}
				O(e, t);
			} else E(C, "role", "heading"), E(C, "aria-level", "3");
			O(x, e);
		}
		if (a) {
			let e = T("p", "pm__section-desc");
			e.innerHTML = a, O(S, e);
		}
		v && (E(S, s, "true"), S.id = b, Ve(C, x, S), f && O(S, He(u, t))), (v || a) && O(x, S);
		let D = r.Oe || r.Ue;
		p ? (w ||= T("div", "pm__section-toggles"), w.appendChild(x)) : w = null, O(D, w || x);
	}), y && (r.Ke || (r.Ke = T(o, "pm__btn"), E(r.Ke, u, "all"), O(r.ze, r.Ke), M(r.Ke, l, () => p("all"))), r.Ke.innerHTML = y), b && (r.Ve || (r.Ve = T(o, "pm__btn"), E(r.Ve, u, "necessary"), O(r.ze, r.Ve), M(r.Ve, l, () => p([]))), r.Ve.innerHTML = b), x && (r.Qe || (r.Qe = T(o, "pm__btn"), j(r.Qe, "btn--secondary"), E(r.Qe, u, "save"), O(r.qe, r.Qe), M(r.Qe, l, () => p())), r.Qe.innerHTML = x), r.Oe && (r.Ee.replaceChild(r.Oe, r.Ue), r.Ue = r.Oe), C && O(r.Ee, r.Je), Ie(1), n.A || (n.A = !0, _e(m.re.ue, f, r.Ee), t(), O(r.ke, r.Fe), be(r.Ee), setTimeout(() => k(r.Fe, "cc--anim"), 100)), Se(2);
}, ze = (e, t, n, r) => {
	let i = T("div", "pm__section-services");
	for (let a of t) {
		let t = e[a], o = t && t.label || a, s = T("div"), c = T("div"), l = T("div"), u = T("div");
		j(s, "service"), j(u, "service-title"), j(c, "service-header"), j(l, "service-icon");
		let d = We(o, a, n, !0, r);
		u.innerHTML = o, O(c, l), O(c, u), O(s, c), O(s, d), O(i, s);
	}
	return i;
}, Be = (e, t) => {
	let n = T("span", "pm__badge");
	if (j(n, "service-counter"), E(n, s, !0), E(n, "data-servicecounter", e), t) {
		let r = t.split("|");
		t = r.length > 1 && e > 1 ? r[1] : r[0], E(n, "data-counterlabel", t);
	}
	return n.innerHTML = e + (t ? " " + t : ""), n;
}, Ve = (e, t, n) => {
	M(e, l, () => {
		t.classList.contains("is-expanded") ? (te(t, "is-expanded"), E(e, "aria-expanded", "false"), E(n, s, "true")) : (k(t, "is-expanded"), E(e, "aria-expanded", "true"), D(n, s));
	});
}, He = (e, t) => {
	let n = T("table"), r = T("thead"), i = T("tbody"), a = e.caption;
	if (a) {
		let e = T("caption", "pm__table-caption");
		e.innerHTML = a, n.appendChild(e);
	}
	j(n, "section-table"), j(r, "table-head"), j(i, "table-body");
	let o = e.headers, s = _(o), c = m.ne.We.createDocumentFragment(), l = T("tr");
	for (let e of s) {
		let n = o[e], r = T("th");
		r.id = "cc__row-" + e + t, E(r, "scope", "col"), j(r, "table-th"), r.innerHTML = n, O(c, r);
	}
	O(l, c), O(r, l);
	let u = m.ne.We.createDocumentFragment();
	for (let n of e.body) {
		let e = T("tr", "pm__table-tr");
		for (let r of s) {
			let i = o[r], a = n[r], s = T("td"), c = T("div");
			j(s, "table-td"), E(s, "data-column", i), E(s, "headers", "cc__row-" + r + t), c.insertAdjacentHTML("beforeend", a), O(s, c), O(e, s);
		}
		O(u, e);
	}
	return O(i, u), O(n, r), O(n, i), n;
}, Ue = (e) => {
	let t = T("template");
	t.innerHTML = e;
	let n = "";
	for (let e of t.content.childNodes) e.nodeType === Node.TEXT_NODE && (n += e.textContent);
	return n;
};
function We(e, t, n, r, i) {
	let o = m.o, c = m.ne, u = T("label"), d = T("input"), f = T("span"), p = T("span"), h = T("span"), g = T("span"), _ = T("span");
	return g.innerHTML = we(1, 3), _.innerHTML = we(0, 3), d.type = "checkbox", k(u, "section__toggle-wrapper"), k(d, "section__toggle"), k(g, "toggle__icon-on"), k(_, "toggle__icon-off"), k(f, "toggle__icon"), k(p, "toggle__icon-circle"), k(h, "toggle__label"), E(f, s, "true"), r ? (k(u, "toggle-service"), E(d, a, i), d.name = "cc-" + i + "-" + t, c.se[i][t] = d) : (d.name = "cc-" + t, c.ae[t] = d), r ? ((e) => {
		M(d, "change", () => {
			let t = c.se[e], n = c.ae[e];
			o.Z[e] = [];
			for (let n in t) {
				let r = t[n];
				r.checked && o.Z[e].push(r.value);
			}
			n.checked = o.Z[e].length > 0;
		});
	})(i) : ((e) => {
		M(d, l, () => {
			let t = c.se[e], n = d.checked;
			o.Z[e] = [];
			for (let r in t) t[r].checked = n, n && o.Z[e].push(r);
		});
	})(t), d.value = t, h.textContent = Ue(e), O(p, _), O(p, g), O(f, p), d.checked = r ? pe(i, t, !o.k) : pe(t, "", !o.k), n.readOnly && (d.disabled = !0), O(u, d), O(u, f), O(u, h), u;
}
var Ge = () => {
	let e = T("span");
	return m.ne.Xe || (m.ne.Xe = e), e;
}, Ke = (e, t) => {
	let n = m.o, r = m.ne, { hide: i, showPreferences: a, acceptCategory: f } = e, p = n.u && n.u.consentModal;
	if (!p) return;
	let h = p.acceptAllBtn, g = p.acceptNecessaryBtn, _ = p.showPreferencesBtn, v = p.closeIconLabel, y = p.footer, b = p.label, x = p.title, S = (e) => {
		i(), f(e);
	};
	if (!r.Ye) {
		r.Ye = T("div"), r.Me = T("div"), r.Ze = T("div"), r.et = T("div"), r.tt = T("div"), k(r.Ye, "cm-wrapper"), k(r.Me, "cm"), A(r.Ze, "body"), A(r.et, "texts"), A(r.tt, "btns"), E(r.Me, s, "true"), n.v ? (E(r.Me, "role", "dialog"), E(r.Me, "aria-modal", "true")) : E(r.Me, "role", "region"), !b && x && (E(r.Me, "aria-labelledby", "cm__title"), E(r.Me, "aria-describedby", "cm__desc"));
		let e = n.i.guiOptions, t = e && e.consentModal, i = (t && t.layout || "box").split(" ")[0] === "box";
		x && v && i && (r.Le || (r.Le = T(o), r.Le.innerHTML = we(), A(r.Le, "btn"), A(r.Le, "btn--close"), M(r.Le, l, () => {
			S([]);
		}), O(r.Ze, r.Le))), O(r.Ze, r.et), O(r.Me, r.Ze), O(r.Ye, r.Me), r.De = r.Me, E(r.De, "tabIndex", -1);
	}
	b && E(r.Me, "aria-label", b), r.Le && v && E(r.Le, "aria-label", v), x && (r.ot || (r.ot = T("h2"), r.ot.className = r.ot.id = "cm__title", O(r.et, r.ot)), r.ot.innerHTML = x);
	let C = p.description;
	if (C && (n.j && (C = C.replace("{{revisionMessage}}", n.I ? "" : p.revisionMessage || "")), r.nt || (r.nt = T("p"), r.nt.className = r.nt.id = "cm__desc", O(r.et, r.nt)), r.nt.innerHTML = C), h && (r.st || (r.st = T(o), O(r.st, Ge()), A(r.st, "btn"), E(r.st, u, "all"), M(r.st, l, () => {
		S("all");
	})), r.st.firstElementChild.innerHTML = h), g && (r.Pe || (r.Pe = T(o), O(r.Pe, Ge()), A(r.Pe, "btn"), E(r.Pe, u, "necessary"), M(r.Pe, l, () => {
		S([]);
	})), r.Pe.firstElementChild.innerHTML = g), _ && (r.ct || (r.ct = T(o), O(r.ct, Ge()), A(r.ct, "btn"), A(r.ct, "btn--secondary"), E(r.ct, u, "show"), E(r.ct, "aria-haspopup", "dialog"), M(r.ct, "mouseenter", () => {
		n.A || Re(e, t);
	}), M(r.ct, l, a)), r.ct.firstElementChild.innerHTML = _), r.rt || (r.rt = T("div", "cm__" + c), O(r.tt, r.rt)), r.st && O(r.rt, r.st), r.Pe && O(r.rt, r.Pe), r.ct && (r.Pe && r.st ? (r.it || (r.it = T("div", "cm__" + c), O(r.tt, r.it)), te(r.rt, "cm__" + c + "--uneven"), O(r.it, r.ct)) : (O(r.rt, r.ct), A(r.rt, c + "--uneven"))), (r.st || r.Pe || r.ct) && O(r.Ze, r.tt), y) {
		if (!r.lt) {
			let e = T("div"), t = T("div");
			r.lt = T("div"), A(e, "footer"), A(t, "links"), A(r.lt, "link-group"), O(t, r.lt), O(e, t), O(r.Me, e);
		}
		r.lt.innerHTML = y;
	}
	Ie(0), n.D || (n.D = !0, _e(m.re.ue, d, r.Me), t(), O(r.ke, r.Ye), be(r.Me)), Se(1), ye(r.Ze, e, Re, t);
}, qe = (e) => {
	if (!ce(e)) return null;
	let t = m.o._, n = (e) => Object.prototype.hasOwnProperty.call(t, e);
	if (n(e)) return e;
	let r = e.slice(0, 2);
	return n(r) ? r : null;
}, Je = () => m.o.l || m.o.i.language.default, Ye = (e) => {
	e && (m.o.l = e);
}, Xe = async (e) => {
	let t = m.o, n = qe(e) ?? Je(), r = t._[n];
	if (ce(r) ? r = await Qe(r) : ue(r) && (r = await r()), !r) throw `Could not load translation for the '${n}' language`;
	return t.u = r, Ye(n), !0;
}, Ze = () => {
	let e = m.o.i.language.rtl, t = m.ne.ke;
	e && t && (se(e) || (e = [e]), g(e, m.o.l) ? k(t, "cc--rtl") : te(t, "cc--rtl"));
}, Qe = async (e) => {
	try {
		let t = await fetch(e);
		return t.ok && await t.json();
	} catch (e) {
		return console.error(e), !1;
	}
}, $e = () => {
	let e = m.ne;
	e.ke || (e.ke = T("div"), e.ke.id = "cc-main", e.ke.setAttribute("data-nosnippet", ""), Ze(), (e.ve || e.We.body || e.be).appendChild(e.ke));
}, et = (e, t) => {
	try {
		return e();
	} catch (e) {
		return !t && console.warn("CookieConsent:", e), !1;
	}
}, tt = (e) => et(() => localStorage.removeItem(e)), nt = (e, t) => {
	if (t instanceof RegExp) return e.filter((e) => t.test(e));
	{
		let n = h(e, t);
		return n > -1 ? [e[n]] : [];
	}
}, rt = (t, n) => {
	let r = m.o;
	(t || n) && ve(), t && (_e(m.re.ie), _e(m.re.le), m.t.mode === e) ? r.L = !1 : (n && _e(m.re.de), r.L && (r.L = !1, location.reload()));
}, it = (e) => {
	let { hostname: t, protocol: n } = location, { name: r, path: i, domain: a, sameSite: o, useLocalStorage: s, secure: c } = m.t.cookie, l = e ? ut() : 864e5 * dt(), u = /* @__PURE__ */ new Date();
	u.setTime(u.getTime() + l), m.o.p.expirationTime = u.getTime();
	let d = JSON.stringify(m.o.p), f = r + "=" + encodeURIComponent(d) + (l === 0 ? "" : "; expires=" + u.toUTCString()) + "; Path=" + i + "; SameSite=" + o;
	a && g(t, ".") && (f += "; Domain=" + a), c && n === "https:" && (f += "; Secure"), s ? ((e, t) => {
		et(() => localStorage.setItem(e, t));
	})(r, d) : document.cookie = f, m.o.p;
}, at = (e, t, n) => {
	if (e.length === 0) return;
	let r = n || m.t.cookie.domain || location.hostname, i = t || m.t.cookie.path, a = r.slice(0, 4) === "www.", o = a && r.substring(4), s = (e, t) => {
		t && t.slice(0, 1) !== "." && (t = "." + t), document.cookie = e + "=; path=" + i + (t ? "; domain=" + t : "") + "; expires=Thu, 01 Jan 1970 00:00:01 GMT;";
	};
	for (let t of e) s(t, n), n || s(t, r), a && s(t, o);
}, ot = (e) => {
	let t = e || m.t.cookie.name, n = m.t.cookie.useLocalStorage;
	return ((e, t) => {
		let n;
		return n = et(() => JSON.parse(t ? e : decodeURIComponent(e)), !0), le(n) ? n : {};
	})(n ? (r = t, et(() => localStorage.getItem(r)) || "") : st(t, !0), n);
	var r;
}, st = (e, t) => {
	let n = e.replace(/[.*+?^${}()|[\]\\]/g, "\\$&"), r = document.cookie.match("(^|;)\\s*" + n + "\\s*=\\s*([^;]+)");
	return r ? t ? r.pop() : e : "";
}, ct = (e) => {
	let t = document.cookie.split(/;\s*/), n = [];
	for (let r of t) {
		let t = r.split("=")[0];
		e ? et(() => {
			e.test(t) && n.push(t);
		}) : n.push(t);
	}
	return n;
}, lt = () => "10000000-1000-4000-8000-100000000000".replace(/[018]/g, (e) => (e ^ crypto.getRandomValues(/* @__PURE__ */ new Uint8Array(1))[0] & 15 >> e / 4).toString(16)), ut = () => {
	let e = m.o.S, t = e ? /* @__PURE__ */ new Date() - e : 0;
	return 864e5 * dt() - t;
}, dt = () => {
	let e = m.t.cookie.expiresAfterDays;
	return ue(e) ? e(m.o.V) : e;
}, ft = (e, n, r) => {
	((e, t) => {
		let { O: n, R: r, B: i, A: a, Z: o, $: s, X: c, k: l } = m.o, u = [];
		if (e) se(e) ? u.push(...e) : ce(e) && (u = e === "all" ? n : [e]);
		else if (u = l ? [...r, ...s] : [...r], a) {
			let e = m.ne.ae;
			u = [...de(), ...u.filter((t) => !e[t])];
		}
		if (u = u.filter((e) => g(n, e) && !g(t, e)), e) for (let e of n) o[e] = g(u, e) ? _(c[e]) : [];
		u.push(...i), he(u);
	})(e, n), (() => {
		let e = m.o, { Z: t, B: n, Y: r, X: i, O: a } = e, o = a;
		e.te = y(r);
		for (let e of o) {
			let a = _(i[e]);
			a.length !== 0 && (r[e] = v(g(n, e) ? a : t[e] || []));
		}
	})(), ((e) => {
		let n = m.o;
		n.P = m.t.mode === t && n.k ? b(n.$, n.R) : b(n.R, n.p.categories);
		let r = n.P.length > 0, i = !1;
		for (let e of n.O) n.ee[e] = b(n.Y[e], n.te[e]), n.ee[e].length > 0 && (i = !0);
		me(!0), n.C ||= /* @__PURE__ */ new Date(), n.M ||= lt(), n.p = {
			categories: y(n.R),
			revision: m.t.revision,
			data: n.h,
			consentTimestamp: n.C.toISOString(),
			consentId: n.M,
			services: y(n.Y),
			languageCode: m.o.l
		}, n.S && (n.p.lastConsentTimestamp = n.S.toISOString());
		let a = !1, o = r || i;
		var s;
		(n.k || o) && (n.k && (n.k = !1, a = !0), n.S = n.S ? /* @__PURE__ */ new Date() : n.C, n.p.lastConsentTimestamp = n.S.toISOString(), it(), m.t.autoClearCookies && (a || o) && ((e) => {
			let t = m.o, n = ct(), r = ((e) => {
				let t = m.o;
				return (e ? t.O : t.P).filter((e) => {
					let n = t.F[e];
					return !!n && !n.readOnly && !!n.autoClear;
				});
			})(e);
			for (let e in t.ee) for (let r of t.ee[e]) {
				let i = t.X[e][r], a = i && i.cookies;
				if (!g(t.Y[e], r) && a) for (let e of a) at(nt(n, e.name), e.path, e.domain);
			}
			for (let i of r) {
				let r = t.F[i].autoClear, a = r && r.cookies || [], o = g(t.P, i), s = !g(t.R, i), c = o && s;
				if (e ? s : c) {
					r.reloadPage && c && (t.L = !0);
					for (let e of a) at(nt(n, e.name), e.path, e.domain);
				}
			}
		})(a)), e ? (s = () => n === m.o && rt(a, o), requestAnimationFrame(() => setTimeout(s))) : rt(a, o);
	})(r);
}, pt = (e, t = []) => ft(e, t), mt = () => !m.o.k || m.t.mode === t, ht = (e) => g(mt() ? m.o.R : [], e), gt = (e, t) => {
	let { O: n, X: r } = m.o;
	if (!(e && t && ce(t) && g(n, t) && _(r[t]).length !== 0)) return !1;
	((e, t) => {
		let n = m.o, { X: r, Z: i, A: a } = n, o = m.ne.se[t] || {}, s = m.ne.ae[t], c = _(r[t]);
		if (i[t] = [], ce(e)) {
			if (e === "all") {
				if (i[t].push(...c), a) for (let e in o) o[e].checked = !0, w(o[e]);
			} else if (g(c, e) && i[t].push(e), a) for (let t in o) o[t].checked = e === t, w(o[t]);
		} else if (se(e)) for (let n of c) {
			let r = g(e, n), a = o[n];
			r && i[t].push(n), a && (a.checked = r, w(a));
		}
		let l = i[t].length === 0;
		n.R = l ? n.R.filter((e) => e !== t) : v([...n.R, t]), s && (s.checked = !l, w(s));
	})(e, t), pt(void 0, g(m.o.R, t) ? [] : [t]);
}, _t = (e, t) => g(mt() && m.o.Y[t] || [], e), vt = (e) => st(e, !0) !== "", yt = (e, t, n) => {
	let r = [], i = (e) => {
		if (ce(e)) {
			let t = st(e);
			t !== "" && r.push(t);
		} else r.push(...ct(e));
	};
	if (se(e)) for (let t of e) i(t);
	else i(e);
	at(r, t, n);
}, bt = (e) => {
	let { ne: t, o: r } = m;
	r.T || (r.D || !e && !r.k || Ke(Tt, $e), r.D && (r.T = !0, r.U = x(), r.v && oe(!0), ie(n, !0), D(t.Me, s), setTimeout(() => {
		k(t.Ye, "cc--anim");
	}, 100), setTimeout(() => {
		ne(t.De, !1, !0);
	}, 200), _e(m.re._e, d)));
}, xt = () => {
	let { ne: e, o: t, re: r } = m;
	t.T && (t.T = !1, t.v && oe(), ne(e.Xe, !0, !0), ie(n), E(e.Me, s, "true"), ne(t.U), t.U = null, setTimeout(() => te(e.Ye, "cc--anim"), 100), _e(r.fe, d));
}, St = () => {
	let { ne: e, o: t } = m;
	t.N || (t.A || Re(Tt, $e), t.A && (t.N = !0, t.T ? t.J = x() : t.U = x(), ie(r, !0), D(e.Ee, s), setTimeout(() => {
		ne(e.Te, !1, !0);
	}, 200), _e(m.re._e, f)));
}, Ct = () => me(Mt()), wt = () => {
	let e = m.o;
	e.N && (e.N = !1, Ct(), ne(m.ne.Ge, !0, !0), ie(r), E(m.ne.Ee, s, "true"), e.T ? (ne(e.J, !1, !0), e.J = null) : (ne(e.U), e.U = null), _e(m.re.fe, f));
}, Tt = {
	show: bt,
	hide: xt,
	showPreferences: St,
	hidePreferences: wt,
	acceptCategory: (e) => ft(e, [], !0)
}, Et = async (e, t) => {
	if (!qe(e)) return !1;
	let n = m.o;
	return !(e === Je() && !0 !== t || !await Xe(e) || (n.D && Ke(Tt, $e), n.A && (Ct(), Re(Tt, $e)), Ze(), 0));
}, Dt = () => {
	let { accepted: e, rejected: t } = (() => {
		let { k: e, R: t, O: n } = m.o;
		return {
			accepted: t,
			rejected: e ? [] : n.filter((e) => !g(t, e))
		};
	})(), n = (() => {
		let e = {}, t = {}, { k: n, O: r, X: i, R: a, Y: o } = m.o;
		for (let s of r) e[s] = g(a, s) ? o[s] : [], t[s] = n ? [] : b(e[s], _(i[s]));
		return {
			accepted: e,
			rejected: t
		};
	})();
	return y({
		acceptType: m.o.V,
		acceptedCategories: e,
		rejectedCategories: t,
		acceptedServices: n.accepted,
		rejectedServices: n.rejected
	});
}, Ot = (e, t) => {
	let n = [...document.scripts].find((t) => ee(t, "src") === e);
	return new Promise((r) => {
		if (n) return r(!0);
		if (n = T("script"), le(t)) for (let e in t) E(n, e, t[e]);
		n.onload = () => r(!0), n.onerror = () => {
			n.remove(), r(!1);
		}, n.src = e, O(document.head, n);
	});
}, kt = (e) => {
	let t, n = e.value, r = e.mode, i = !1, a = m.o;
	if (r === "update") {
		a.h = t = At("data");
		let e = typeof t == typeof n;
		if (e && typeof t == "object") {
			!t && (t = {});
			for (let e in n) t[e] !== n[e] && (t[e] = n[e], i = !0);
		} else !e && t || t === n || (t = n, i = !0);
	} else t = n, i = !0;
	return i && (a.h = t, a.p.data = t, it(!0)), i;
}, At = (e, t) => {
	let n = ot(t);
	return e ? n[e] : n;
}, jt = (e) => {
	let t = m.t, n = m.o.i;
	return e ? t[e] || n[e] : {
		...t,
		...n,
		cookie: { ...t.cookie }
	};
}, Mt = () => !m.o.k, Nt = (e) => {
	let t = e && new Date(e);
	return t && !isNaN(t) ? t : void 0;
}, Pt = async (e) => {
	let { o: n, t: r, re: i } = m, o = window;
	if (!o._ccRun) {
		if (o._ccRun = !0, ((e) => {
			let { ne: n, t: r, o: i } = m, o = r, s = i, { cookie: c } = o, l = m.ce, u = e.cookie, d = e.categories || {}, f = _(d), p = navigator, h = document;
			n.We = h, n.be = h.documentElement;
			let v = e.root;
			n.ve = v && ce(v) ? h.querySelector(v) : v, c.domain = location.hostname, s.i = e, s.F = d, s.O = f, s._ = e.language.translations, s.v = !!e.disablePageInteraction, l.ie = e.onFirstConsent, l.le = e.onConsent, l.de = e.onChange, l.fe = e.onModalHide, l._e = e.onModalShow, l.ue = e.onModalReady;
			let { mode: y, autoShow: b, lazyHtmlGeneration: x, autoClearCookies: S, revision: w, manageScriptTags: T, hideFromBots: E, respectGpc: D } = e;
			y === t && (o.mode = y), typeof S == "boolean" && (o.autoClearCookies = S), typeof T == "boolean" && (o.manageScriptTags = T), typeof w == "number" && w >= 0 && (o.revision = w, s.j = !0), typeof b == "boolean" && (o.autoShow = b), typeof x == "boolean" && (o.lazyHtmlGeneration = x), !1 === E && (o.hideFromBots = !1), !0 === o.hideFromBots && p && (s.G = p.userAgent && /bot|crawl|spider|slurp|teoma/i.test(p.userAgent) || p.webdriver), typeof D == "boolean" && (o.respectGpc = D), le(u) && (o.cookie = {
				...c,
				...u
			}), o.autoClearCookies, s.j, o.manageScriptTags, ((e) => {
				let { F: t, X: n, Y: r, Z: i, B: a } = m.o;
				for (let o of e) {
					let e = t[o], s = e.services || {}, c = le(s) && _(s) || [];
					n[o] = {}, r[o] = [], i[o] = [], e.readOnly && (a.push(o), r[o] = c), m.ne.se[o] = {};
					for (let e of c) {
						let t = s[e];
						t.he = !1, n[o][e] = t;
					}
				}
			})(f), (() => {
				if (!m.t.manageScriptTags) return;
				let e = m.o, t = C(document, "script[" + a + "]");
				for (let n of t) {
					let t = ee(n, a), r = n.dataset.service || "", i = !1;
					if (t && t.charAt(0) === "!" && (t = t.slice(1), i = !0), r.charAt(0) === "!" && (r = r.slice(1), i = !0), g(e.O, t) && (e.oe.push({
						Ce: n,
						ye: !1,
						xe: i,
						we: t,
						Se: r
					}), r)) {
						let n = e.X[t];
						n[r] || (n[r] = { he: !1 });
					}
				}
			})(), Ye((() => {
				let e = m.o.i.language.autoDetect;
				if (e) {
					let t = {
						browser: navigator.languages && navigator.languages.length ? navigator.languages : [navigator.language],
						document: [document.documentElement.lang]
					}[e];
					if (se(t)) for (let e of t) {
						let t = qe(e);
						if (t) return t;
					}
				}
				return Je();
			})());
		})(e), n.G) return;
		(() => {
			let e = m.o, n = m.t, r = ot();
			n.cookie.useLocalStorage && (/* @__PURE__ */ new Date()).getTime() > (r.expirationTime || 0) && (tt(n.cookie.name), r = {});
			let { categories: i, services: a, consentId: o, consentTimestamp: s, lastConsentTimestamp: c, data: l, revision: u } = r, d = se(i);
			e.p = r, e.M = o;
			let f = !!o && ce(o);
			if (e.C = Nt(s), e.S = Nt(c), e.h = l === void 0 ? null : l, e.j && f && u !== n.revision && (e.I = !1), e.k = !(f && e.I && e.C && e.S && d), e.k, (() => {
				let e = m.o;
				for (let n of e.O) {
					let r = e.F[n];
					if (r.readOnly || r.enabled && !fe()) {
						e.$.push(n);
						let r = e.X[n] || {};
						for (let i in r) e.Z[n].push(i), e.i.mode !== t || g(e.Y[n], i) || e.Y[n].push(i);
					}
				}
			})(), e.k) n.mode === t && (e.R = [...e.$]);
			else {
				for (let t of e.O) {
					let n = a && a[t], r = _(e.X[t]);
					g(e.B, t) ? e.Y[t] = r : se(n) ? e.Y[t] = n.filter((e) => g(r, e)) : g(i, t) || (e.Y[t] = []);
				}
				e.Z = { ...e.Y }, he([...e.B, ...i.filter((t) => g(e.O, t))]);
			}
		})();
		let c = Mt(), l;
		if (await Xe().catch((e) => {
			l = e;
		}) && (ye(null, s = Tt, Re, $e), m.o.k && !m.t.lazyHtmlGeneration && Ke(s, $e), m.t.lazyHtmlGeneration || Re(s, $e), !r.autoShow || Mt() || fe() || bt(!0)), c ? (ve(), _e(i.le)) : r.mode === t && ve(), l) throw l;
	}
	var s;
};
Object.freeze({
	__proto__: null,
	acceptCategory: pt,
	acceptService: gt,
	acceptedCategory: ht,
	acceptedService: _t,
	eraseCookies: yt,
	getConfig: jt,
	getCookie: At,
	getUserPreferences: Dt,
	hide: xt,
	hidePreferences: wt,
	loadScript: Ot,
	reset: (e) => {
		let { ke: t } = m.ne, { name: a, path: o, domain: s, useLocalStorage: c } = m.t.cookie;
		e && (c ? tt(a) : yt(a, o, s));
		for (let { pe: e, me: t, ge: n } of m.o.m) e.removeEventListener(t, n);
		t && t.remove();
		for (let e of re()) e.classList.remove(i, r, n);
		let l = new p();
		for (let e in m) m[e] = l[e];
		window._ccRun = !1;
	},
	run: Pt,
	setCookieData: kt,
	setLanguage: Et,
	show: bt,
	showPreferences: St,
	validConsent: Mt,
	validCookie: vt
});
// resources/js/usage-payload.js
var Ft = ["signup_submitted", "signup_completed"], It = [
	"cloud",
	"personal",
	"desktop",
	"demo"
], Lt = [
	"home",
	"overview",
	"project",
	"new-project",
	"project-settings",
	"settings",
	"profile",
	"events",
	"add-source",
	"workspaces",
	"new-workspace",
	"login",
	"signup",
	"check-email"
];
function Rt(e) {
	return e === "cloud" ? "cc_cookie" : `metribay_${["desktop", "demo"].includes(e) ? e : "personal"}_usage`;
}
function zt(e, t) {
	try {
		let n = e.split(";").map((e) => e.trim()).find((e) => e.startsWith(`${t}=`)), r = JSON.parse(decodeURIComponent(n?.slice(t.length + 1) || ""));
		return r.revision === 1 && Array.isArray(r.categories) && r.categories.includes("analytics");
	} catch {
		return !1;
	}
}
function Bt(e, t = null) {
	return !Lt.includes(e.page) || !It.includes(e.edition) || t !== null && !Ft.includes(t) ? null : {
		website: e.website,
		hostname: e.edition === "cloud" ? "app.metribay.com" : `metribay.${e.edition}`,
		url: `/${e.edition}/${e.page}`,
		title: `Metribay ${e.edition}: ${e.page}`,
		referrer: "",
		...t ? { name: t } : {}
	};
}
// resources/js/usage-tracker.js
function Vt(e, { allowed: t, appendScript: n, track: r }) {
	let i = !1, a = !1, o = () => {
		if (a || !t()) return;
		a = !0, r(Bt(e));
		let n = e.event && Bt(e, e.event);
		n && t() && r(n);
	};
	return {
		get started() {
			return i;
		},
		enable() {
			t() && !i && (i = !0, n(o, () => {
				i = !1;
			}));
		},
		beforeSend(n, r) {
			return !t() || n !== "event" ? !1 : Bt(e, r.name || null) || !1;
		}
	};
}
// resources/js/usage-analytics.js
var Ht = document.getElementById("metribay-analytics");
if (Ht) {
	let e;
	try {
		e = JSON.parse(Ht.textContent);
	} catch {}
	e && Bt(e) && Ut(e);
}
function Ut(e) {
	let t = (t) => e.strings?.[t] || t, n = e.edition === "cloud", r = Rt(e.edition), i = () => zt(document.cookie, r), a = Vt(e, {
		allowed: i,
		track: (e) => window.umami?.track(e),
		appendScript: (t, n) => {
			let r = document.createElement("script");
			r.defer = !0, r.src = e.script, r.referrerPolicy = "no-referrer", r.dataset.websiteId = e.website, r.dataset.autoTrack = "false", r.dataset.beforeSend = "metribayUsageBeforeSend", r.onload = t, r.onerror = () => {
				n(), r.remove();
			}, document.head.append(r);
		}
	});
	window.metribayUsageBeforeSend = a.beforeSend;
	let o = () => a.enable(), s = () => {
		a.started && !i() ? window.location.reload() : o();
	}, c = t(n ? "With your permission, we use Umami to measure visits and how Metribay is used. No advertising or session recordings. Your choice applies to this website and Metribay Cloud." : "Help improve Metribay by sharing limited usage statistics. This is optional and stays off unless you agree.");
	Pt({
		mode: "opt-in",
		revision: 1,
		manageScriptTags: !1,
		disablePageInteraction: !1,
		cookie: {
			name: r,
			domain: n && ["metribay.com", "app.metribay.com"].includes(location.hostname) ? "metribay.com" : "",
			path: "/",
			secure: location.protocol === "https:",
			sameSite: "Lax",
			expiresAfterDays: 182
		},
		guiOptions: {
			consentModal: {
				layout: "box",
				position: "bottom right",
				equalWeightButtons: !0
			},
			preferencesModal: {
				layout: "box",
				equalWeightButtons: !0
			}
		},
		categories: {
			necessary: {
				enabled: !0,
				readOnly: !0
			},
			analytics: { enabled: !1 }
		},
		language: {
			default: "current",
			translations: { current: {
				consentModal: {
					title: t(n ? "Your privacy choices" : "Share usage statistics?"),
					description: c,
					acceptAllBtn: t("Accept analytics"),
					acceptNecessaryBtn: t("Reject analytics"),
					showPreferencesBtn: t("Preferences"),
					footer: `<a href="https://metribay.com/privacy" target="_blank" rel="noopener noreferrer">${t("Privacy policy")}</a>`
				},
				preferencesModal: {
					title: t("Privacy settings"),
					acceptAllBtn: t("Accept analytics"),
					acceptNecessaryBtn: t("Reject analytics"),
					savePreferencesBtn: t("Save preferences"),
					closeIconLabel: t("Close"),
					sections: [{
						title: t("Necessary"),
						description: t("Required for sign-in, security and remembering this choice."),
						linkedCategory: "necessary"
					}, {
						title: t("Analytics"),
						description: t("Optional page views and usage events sent to s.worbee.com. No names, emails or project data.") + " " + t("The analytics server receives your IP address to process requests."),
						linkedCategory: "analytics"
					}]
				}
			} }
		},
		onConsent: o,
		onChange: s
	}), window.addEventListener("focus", s), document.addEventListener("visibilitychange", () => {
		document.hidden || s();
	});
}
// node_modules/@kurkle/color/dist/color.esm.js
function Wt(e) {
	return e + .5 | 0;
}
var Gt = (e, t, n) => Math.max(Math.min(e, n), t);
function Kt(e) {
	return Gt(Wt(e * 255 / 100), 0, 255);
}
function N(e) {
	return Gt(Wt(e * 255), 0, 255);
}
function qt(e) {
	return Gt(Wt(e / 2.55) / 100, 0, 1);
}
function Jt(e) {
	return Gt(Wt(e * 100), 0, 100);
}
function Yt(e, t) {
	if (e === void 0) return 255;
	let n = e === "none" ? 0 : +e;
	return t ? Kt(n) : N(n);
}
var P = {
	0: 0,
	1: 1,
	2: 2,
	3: 3,
	4: 4,
	5: 5,
	6: 6,
	7: 7,
	8: 8,
	9: 9,
	A: 10,
	a: 10,
	B: 11,
	b: 11,
	C: 12,
	c: 12,
	D: 13,
	d: 13,
	E: 14,
	e: 14,
	F: 15,
	f: 15
}, Xt = [..."0123456789ABCDEF"], Zt = (e) => Xt[e & 15], Qt = (e) => Xt[(e & 240) >> 4] + Xt[e & 15], $t = (e) => (e & 240) >> 4 == (e & 15), en = (e) => $t(e.r) && $t(e.g) && $t(e.b) && $t(e.a);
function tn(e) {
	if (e[0] !== "#") return;
	let t = e.length;
	if (t === 4 || t === 5) return {
		a: t === 5 ? P[e[4]] << 4 | P[e[4]] : 255,
		b: P[e[3]] << 4 | P[e[3]],
		g: P[e[2]] << 4 | P[e[2]],
		r: P[e[1]] << 4 | P[e[1]]
	};
	if (t === 7 || t === 9) return {
		a: t === 9 ? P[e[7]] << 4 | P[e[8]] : 255,
		b: P[e[5]] << 4 | P[e[6]],
		g: P[e[3]] << 4 | P[e[4]],
		r: P[e[1]] << 4 | P[e[2]]
	};
}
var nn = (e, t) => e < 255 ? t(e) : "";
function rn(e) {
	let t = e && en(e) ? Zt : Qt;
	return e ? `#${t(e.r)}${t(e.g)}${t(e.b)}${nn(e.a, t)}` : void 0;
}
var an = /^(hsla?|hwb|hsv)\(\s*([-+.e\d]+)(?:deg)?[\s,]+([-+.e\d]+)%[\s,]+([-+.e\d]+)%(?:[\s,/]+([-+.e\d]+)(%)?)?\s*\)$/;
function on(e, t, n) {
	let r = t * Math.min(n, 1 - n), i = (t, i = (t + e / 30) % 12) => n - r * Math.max(Math.min(i - 3, 9 - i, 1), -1);
	return [
		i(0),
		i(8),
		i(4)
	];
}
function sn(e, t, n) {
	let r = (r, i = (r + e / 60) % 6) => n - n * t * Math.max(Math.min(i, 4 - i, 1), 0);
	return [
		r(5),
		r(3),
		r(1)
	];
}
function cn(e, t, n) {
	let r = on(e, 1, .5), i;
	for (t + n > 1 && (i = 1 / (t + n), t *= i, n *= i), i = 0; i < 3; i++) r[i] *= 1 - t - n, r[i] += t;
	return r;
}
function ln(e, t, n, r, i) {
	return e === i ? (t - n) / r + (t < n ? 6 : 0) : t === i ? (n - e) / r + 2 : (e - t) / r + 4;
}
function un(e) {
	let t = e.r / 255, n = e.g / 255, r = e.b / 255, i = Math.max(t, n, r), a = Math.min(t, n, r), o = (i + a) / 2, s = 0, c = 0, l;
	return i !== a && (l = i - a, c = o > .5 ? l / (2 - i - a) : l / (i + a), s = ln(t, n, r, l, i), s = s * 60 + .5), [
		s | 0,
		c || 0,
		o
	];
}
function dn(e, t, n, r) {
	return (Array.isArray(t) ? e(t[0], t[1], t[2]) : e(t, n, r)).map(N);
}
function fn(e, t, n) {
	return dn(on, e, t, n);
}
function pn(e, t, n) {
	return dn(cn, e, t, n);
}
function mn(e, t, n) {
	return dn(sn, e, t, n);
}
function hn(e) {
	return (e % 360 + 360) % 360;
}
function gn(e) {
	let t = an.exec(e), n;
	if (!t) return;
	let r = Yt(t[5], t[6]), i = hn(+t[2]), a = t[3] / 100, o = t[4] / 100;
	return n = t[1] === "hwb" ? pn(i, a, o) : t[1] === "hsv" ? mn(i, a, o) : fn(i, a, o), {
		a: r,
		b: n[2],
		g: n[1],
		r: n[0]
	};
}
function _n(e, t) {
	let n = un(e), r = on(hn(n[0] + t), n[1], n[2]);
	e.r = N(r[0]), e.g = N(r[1]), e.b = N(r[2]);
}
function vn(e) {
	if (!e) return;
	let t = un(e), n = t[0], r = Jt(t[1]), i = Jt(t[2]);
	return e.a < 255 ? `hsla(${n}, ${r}%, ${i}%, ${qt(e.a)})` : `hsl(${n}, ${r}%, ${i}%)`;
}
var yn = "alicebluef0f8ff antiquewhitefaebd7 aqua00ffff aquamarine7fffd4 azuref0ffff beigef5f5dc bisqueffe4c4 black000000 blanchedalmondffebcd blue0000ff blueviolet8a2be2 browna52a2a burlywooddeb887 cadetblue5f9ea0 chartreuse7fff00 chocolated2691e coralff7f50 cornflowerblue6495ed cornsilkfff8dc crimsondc143c cyan00ffff darkblue00008b darkcyan008b8b darkgoldenrodb8860b darkgraya9a9a9 darkgreen006400 darkgreya9a9a9 darkkhakibdb76b darkmagenta8b008b darkolivegreen556b2f darkorangeff8c00 darkorchid9932cc darkred8b0000 darksalmone9967a darkseagreen8fbc8f darkslateblue483d8b darkslategray2f4f4f darkslategrey2f4f4f darkturquoise00ced1 darkviolet9400d3 deeppinkff1493 deepskyblue00bfff dimgray696969 dimgrey696969 dodgerblue1e90ff firebrickb22222 floralwhitefffaf0 forestgreen228b22 fuchsiaff00ff gainsborodcdcdc ghostwhitef8f8ff goldffd700 goldenroddaa520 gray808080 green008000 greenyellowadff2f grey808080 honeydewf0fff0 hotpinkff69b4 indianredcd5c5c indigo4b0082 ivoryfffff0 khakif0e68c lavendere6e6fa lavenderblushfff0f5 lawngreen7cfc00 lemonchiffonfffacd lightblueadd8e6 lightcoralf08080 lightcyane0ffff lightgoldenrodyellowfafad2 lightgrayd3d3d3 lightgreen90ee90 lightgreyd3d3d3 lightpinkffb6c1 lightsalmonffa07a lightseagreen20b2aa lightskyblue87cefa lightslategray778899 lightslategrey778899 lightsteelblueb0c4de lightyellowffffe0 lime00ff00 limegreen32cd32 linenfaf0e6 magentaff00ff maroon800000 mediumaquamarine66cdaa mediumblue0000cd mediumorchidba55d3 mediumpurple9370db mediumseagreen3cb371 mediumslateblue7b68ee mediumspringgreen00fa9a mediumturquoise48d1cc mediumvioletredc71585 midnightblue191970 mintcreamf5fffa mistyroseffe4e1 moccasinffe4b5 navajowhiteffdead navy000080 oldlacefdf5e6 olive808000 olivedrab6b8e23 orangeffa500 orangeredff4500 orchidda70d6 palegoldenrodeee8aa palegreen98fb98 paleturquoiseafeeee palevioletreddb7093 papayawhipffefd5 peachpuffffdab9 perucd853f pinkffc0cb plumdda0dd powderblueb0e0e6 purple800080 rebeccapurple663399 redff0000 rosybrownbc8f8f royalblue4169e1 saddlebrown8b4513 salmonfa8072 sandybrownf4a460 seagreen2e8b57 seashellfff5ee siennaa0522d silverc0c0c0 skyblue87ceeb slateblue6a5acd slategray708090 slategrey708090 snowfffafa springgreen00ff7f steelblue4682b4 tand2b48c teal008080 thistled8bfd8 tomatoff6347 turquoise40e0d0 violetee82ee wheatf5deb3 whiteffffff whitesmokef5f5f5 yellowffff00 yellowgreen9acd32";
function bn() {
	let e = {};
	for (let t of yn.split(" ")) {
		let n = parseInt(t.slice(-6), 16);
		e[t.slice(0, -6)] = [
			n >> 16 & 255,
			n >> 8 & 255,
			n & 255
		];
	}
	return e;
}
var xn;
function Sn(e) {
	xn || (xn = bn(), xn.transparent = [
		0,
		0,
		0,
		0
	]);
	let t = xn[e.toLowerCase()];
	return t && {
		a: t.length === 4 ? t[3] : 255,
		b: t[2],
		g: t[1],
		r: t[0]
	};
}
function Cn(e) {
	return e <= .0031308 ? e * 12.92 : e ** (1 / 2.4) * 1.055 - .055;
}
function wn(e) {
	return e <= .04045 ? e / 12.92 : ((e + .055) / 1.055) ** 2.4;
}
function Tn(e, t, n) {
	let r = wn(qt(e.r)), i = wn(qt(e.g)), a = wn(qt(e.b));
	return {
		a: e.a + n * (t.a - e.a),
		b: N(Cn(a + n * (wn(qt(t.b)) - a))),
		g: N(Cn(i + n * (wn(qt(t.g)) - i))),
		r: N(Cn(r + n * (wn(qt(t.r)) - r)))
	};
}
var En = /^oklch\(\s*([-+.e\d]+|none)(%)?[\s,]+([-+.e\d]+|none)(%)?[\s,]+([-+.e\d]+|none)(deg|rad|grad|turn)?(?:[\s,/]+([-+.e\d]+|none)(%)?)?\s*\)$/, Dn = {
	deg: 1,
	grad: .9,
	rad: 180 / Math.PI,
	turn: 360
};
function On(e, t, n) {
	let r = wn(e / 255), i = wn(t / 255), a = wn(n / 255), o = Math.cbrt(.4122214708 * r + .5363325363 * i + .0514459929 * a), s = Math.cbrt(.2119034982 * r + .6806995451 * i + .1073969566 * a), c = Math.cbrt(.0883024619 * r + .2817188376 * i + .6299787005 * a);
	return [
		.2104542553 * o + .793617785 * s - .0040720468 * c,
		1.9779984951 * o - 2.428592205 * s + .4505937099 * c,
		.0259040371 * o + .7827717662 * s - .808675766 * c
	];
}
function kn(e, t, n) {
	let r = e + .3963377774 * t + .2158037573 * n, i = e - .1055613458 * t - .0638541728 * n, a = e - .0894841775 * t - 1.291485548 * n, o = r * r * r, s = i * i * i, c = a * a * a;
	return [
		Cn(4.0767416621 * o - 3.3077115913 * s + .2309699292 * c),
		Cn(-1.2684380046 * o + 2.6097574011 * s - .3413193965 * c),
		Cn(-.0041960863 * o - .7034186147 * s + 1.707614701 * c)
	];
}
function An(e) {
	let [t, n, r] = On(e.r, e.g, e.b), i = Math.hypot(n, r), a = 0;
	return i >= 1e-4 && (a = Math.atan2(r, n) * 180 / Math.PI, a < 0 && (a += 360)), [
		t,
		i,
		a
	];
}
function jn(e, t, n) {
	let r, i, a;
	Array.isArray(e) ? (r = e[0], i = e[1], a = e[2]) : (r = e, i = t, a = n);
	let o = a * Math.PI / 180, s = kn(r, i * Math.cos(o), i * Math.sin(o));
	return s[0] = N(s[0]), s[1] = N(s[1]), s[2] = N(s[2]), s;
}
function Mn(e) {
	return e === "none" ? 0 : +e;
}
function Nn(e) {
	let t = En.exec(e);
	if (!t) return;
	let n = Mn(t[1]), r = Gt(t[2] ? n / 100 : n, 0, 1), i = Mn(t[3]), a = Math.max(t[4] ? i / 100 * .4 : i, 0), o = Mn(t[5]) * (t[6] ? Dn[t[6]] : 1), s = Yt(t[7], !!t[8]), c = jn(r, a, o);
	return {
		a: s,
		b: c[2],
		g: c[1],
		r: c[0]
	};
}
function Pn(e) {
	if (!e) return;
	let [t, n, r] = An(e), i = Math.round(t * 1e4) / 1e4, a = Math.round(n * 1e4) / 1e4, o = Math.round(r * 100) / 100;
	return e.a < 255 ? `oklch(${i} ${a} ${o} / ${qt(e.a)})` : `oklch(${i} ${a} ${o})`;
}
var Fn = String.raw`([-+]?(?:\d*\.\d+|\d+)(?:[eE][-+]?\d+)?)`, In = new RegExp(String.raw`^rgba?\(\s*${Fn}(%)?[\s,]+${Fn}(%)?[\s,]+${Fn}(%)?(?:[\s,/]+${Fn}(%)?)?\s*\)$`);
function Ln(e) {
	let t = In.exec(e), n = 255, r, i, a;
	if (t) {
		if (t[7] !== void 0) {
			let e = +t[7];
			n = t[8] ? Kt(e) : Gt(e * 255, 0, 255);
		}
		return r = +t[1], i = +t[3], a = +t[5], r = t[2] ? Kt(r) : Wt(Gt(r, 0, 255)), i = t[4] ? Kt(i) : Wt(Gt(i, 0, 255)), a = t[6] ? Kt(a) : Wt(Gt(a, 0, 255)), {
			a: n,
			b: a,
			g: i,
			r
		};
	}
}
function Rn(e) {
	return e && (e.a < 255 ? `rgba(${e.r}, ${e.g}, ${e.b}, ${qt(e.a)})` : `rgb(${e.r}, ${e.g}, ${e.b})`);
}
var zn = /\/\*[\s\S]*?\*\//g;
function Bn(e, t, n) {
	if (e) {
		let r = un(e);
		r[t] = Math.max(0, Math.min(r[t] + r[t] * n, t === 0 ? 360 : 1));
		let i = on(r[0], r[1], r[2]);
		e.r = N(i[0]), e.g = N(i[1]), e.b = N(i[2]);
	}
}
function Vn(e, t) {
	return e && Object.assign(t || {}, e);
}
function Hn(e) {
	let t = {
		a: 255,
		b: 0,
		g: 0,
		r: 0
	};
	return Array.isArray(e) ? e.length >= 3 && (t = {
		a: 255,
		b: e[2],
		g: e[1],
		r: e[0]
	}, e.length > 3 && (t.a = N(e[3]))) : (t = Vn(e, {
		a: 1,
		b: 0,
		g: 0,
		r: 0
	}), t.a = N(t.a)), t;
}
function Un(e) {
	let t = (e.indexOf("/*") === -1 ? e : e.replace(zn, "")).trim(), n = t.charAt(0);
	return n === "r" ? Ln(t) : n === "o" ? Nn(t) : gn(t);
}
var Wn = class e {
	constructor(t) {
		if (t instanceof e) return t;
		let n = typeof t, r;
		n === "object" ? r = Hn(t) : n === "string" && (r = tn(t) || Sn(t) || Un(t)), this.h = r, this.i = !!r;
	}
	get valid() {
		return this.i;
	}
	get rgb() {
		let e = Vn(this.h);
		return e && (e.a = qt(e.a)), e;
	}
	set rgb(e) {
		this.h = Hn(e);
	}
	rgbString() {
		return this.i ? Rn(this.h) : void 0;
	}
	hexString() {
		return this.i ? rn(this.h) : void 0;
	}
	hslString() {
		return this.i ? vn(this.h) : void 0;
	}
	oklchString() {
		return this.i ? Pn(this.h) : void 0;
	}
	mix(e, t = .5) {
		if (e) {
			let n = this.h, r = e.h, i = qt(n.a), a = qt(r.a), o = 2 * t - 1, s = i - a, c = ((o * s === -1 ? o : (o + s) / (1 + o * s)) + 1) / 2, l = 1 - c;
			n.r = 255 & c * n.r + l * r.r + .5, n.g = 255 & c * n.g + l * r.g + .5, n.b = 255 & c * n.b + l * r.b + .5, n.a = N(t * i + (1 - t) * a);
		}
		return this;
	}
	interpolate(e, t) {
		return e && (this.h = Tn(this.h, e.h, t)), this;
	}
	clone() {
		return new e(this.rgb);
	}
	alpha(e) {
		return this.h.a = N(e), this;
	}
	clearer(e) {
		let t = this.h;
		return t.a *= 1 - e, this;
	}
	greyscale() {
		let e = this.h;
		return e.r = e.g = e.b = Wt(e.r * .3 + e.g * .59 + e.b * .11), this;
	}
	opaquer(e) {
		let t = this.h;
		return t.a *= 1 + e, this;
	}
	negate() {
		let e = this.h;
		return e.r = 255 - e.r, e.g = 255 - e.g, e.b = 255 - e.b, this;
	}
	lighten(e) {
		return Bn(this.h, 2, e), this;
	}
	darken(e) {
		return Bn(this.h, 2, -e), this;
	}
	saturate(e) {
		return Bn(this.h, 1, e), this;
	}
	desaturate(e) {
		return Bn(this.h, 1, -e), this;
	}
	rotate(e) {
		return _n(this.h, e), this;
	}
};
// node_modules/chart.js/dist/chunks/helpers.dataset.js
function Gn(e) {
	if (e && typeof e == "object") {
		let t = e.toString();
		return t === "[object CanvasPattern]" || t === "[object CanvasGradient]";
	}
	return !1;
}
function Kn(e) {
	return Gn(e) ? e : new Wn(e);
}
function qn(e) {
	return Gn(e) ? e : new Wn(e).saturate(.5).darken(.1).hexString();
}
function Jn() {}
var Yn = (() => {
	let e = 0;
	return () => e++;
})();
function F(e) {
	return e == null;
}
function I(e) {
	if (Array.isArray && Array.isArray(e)) return !0;
	let t = Object.prototype.toString.call(e);
	return t.slice(0, 7) === "[object" && t.slice(-6) === "Array]";
}
function L(e) {
	return e !== null && Object.prototype.toString.call(e) === "[object Object]";
}
function R(e) {
	return (typeof e == "number" || e instanceof Number) && isFinite(+e);
}
function z(e, t) {
	return R(e) ? e : t;
}
function B(e, t) {
	return e === void 0 ? t : e;
}
var Xn = (e, t) => typeof e == "string" && e.endsWith("%") ? parseFloat(e) / 100 * t : +e;
function V(e, t, n) {
	if (e && typeof e.call == "function") return e.apply(n, t);
}
function H(e, t, n, r) {
	let i, a, o;
	if (I(e)) {
		if (a = e.length, r) for (i = a - 1; i >= 0; i--) t.call(n, e[i], i);
		else for (i = 0; i < a; i++) t.call(n, e[i], i);
	} else if (L(e)) for (o = Object.keys(e), a = o.length, i = 0; i < a; i++) t.call(n, e[o[i]], o[i]);
}
function Zn(e, t) {
	let n, r, i, a;
	if (!e || !t || e.length !== t.length) return !1;
	for (n = 0, r = e.length; n < r; ++n) if (i = e[n], a = t[n], i.datasetIndex !== a.datasetIndex || i.index !== a.index) return !1;
	return !0;
}
function Qn(e) {
	if (I(e)) return e.map(Qn);
	if (L(e)) {
		let t = Object.create(null), n = Object.keys(e), r = n.length, i = 0;
		for (; i < r; ++i) t[n[i]] = Qn(e[n[i]]);
		return t;
	}
	return e;
}
function $n(e) {
	return [
		"__proto__",
		"prototype",
		"constructor"
	].indexOf(e) === -1;
}
function er(e, t, n, r) {
	if (!$n(e)) return;
	let i = t[e], a = n[e];
	L(i) && L(a) ? tr(i, a, r) : t[e] = Qn(a);
}
function tr(e, t, n) {
	let r = I(t) ? t : [t], i = r.length;
	if (!L(e)) return e;
	n ||= {};
	let a = n.merger || er, o;
	for (let t = 0; t < i; ++t) {
		if (o = r[t], !L(o)) continue;
		let i = Object.keys(o);
		for (let t = 0, r = i.length; t < r; ++t) a(i[t], e, o, n);
	}
	return e;
}
function nr(e, t) {
	return tr(e, t, { merger: rr });
}
function rr(e, t, n) {
	if (!$n(e)) return;
	let r = t[e], i = n[e];
	L(r) && L(i) ? nr(r, i) : Object.prototype.hasOwnProperty.call(t, e) || (t[e] = Qn(i));
}
var ir = Object.create(null);
ir[""] = (e) => e, ir.x = (e) => e.x, ir.y = (e) => e.y;
function ar(e) {
	let t = e.split("."), n = [], r = "";
	for (let e of t) r += e, r.endsWith("\\") ? r = r.slice(0, -1) + "." : (n.push(r), r = "");
	return n;
}
function or(e) {
	let t = ar(e);
	return (e) => {
		for (let n of t) {
			if (n === "") break;
			e &&= e[n];
		}
		return e;
	};
}
function sr(e, t) {
	return (ir[t] || (ir[t] = or(t)))(e);
}
function cr(e) {
	return e.charAt(0).toUpperCase() + e.slice(1);
}
var lr = (e) => e !== void 0, ur = (e) => typeof e == "function", dr = (e, t) => {
	if (e.size !== t.size) return !1;
	for (let n of e) if (!t.has(n)) return !1;
	return !0;
};
function fr(e, t) {
	return e.type === "mouseup" ? !t || !t.includes("click") : e.type === "click" || e.type === "contextmenu";
}
function pr(e, t, n) {
	return e && (!t || n);
}
function mr(e, t) {
	return Object.prototype.hasOwnProperty.call(e, t);
}
function hr(e) {
	return !!e && ur(e.getPointPositionForValue);
}
var U = Math.PI, W = 2 * U, gr = W + U, _r = 1e400, vr = U / 180, G = U / 2, yr = U / 4, br = U * 2 / 3, xr = Math.log10, Sr = Math.sign;
function Cr(e, t, n) {
	return Math.abs(e - t) < n;
}
function wr(e) {
	let t = Math.round(e);
	e = Cr(e, t, e / 1e3) ? t : e;
	let n = 10 ** Math.floor(xr(e)), r = e / n;
	return (r <= 1 ? 1 : r <= 2 ? 2 : r <= 5 ? 5 : 10) * n;
}
function Tr(e) {
	let t = [], n = Math.sqrt(e), r = 1;
	for (; r < n; r++) e % r === 0 && (t.push(r), t.push(e / r));
	return n === (n | 0) && t.push(n), t.sort((e, t) => e - t).pop(), t;
}
function Er(e) {
	return typeof e == "symbol" || typeof e == "object" && !!e && !(Symbol.toPrimitive in e || "toString" in e || "valueOf" in e);
}
function Dr(e) {
	return !Er(e) && !isNaN(parseFloat(e)) && isFinite(e);
}
function Or(e, t) {
	let n = Math.round(e);
	return n - t <= e && n + t >= e;
}
function kr(e, t, n) {
	let r, i, a;
	for (r = 0, i = e.length; r < i; r++) a = e[r][n], isNaN(a) || (t.min = Math.min(t.min, a), t.max = Math.max(t.max, a));
}
function Ar(e) {
	return U / 180 * e;
}
function jr(e) {
	return 180 / U * e;
}
function Mr(e) {
	if (!R(e)) return;
	let t = 1, n = 0;
	for (; Math.round(e * t) / t !== e;) if (t *= 10, n++, !isFinite(t)) return;
	return n;
}
function Nr(e, t) {
	let n = t.x - e.x, r = t.y - e.y, i = Math.sqrt(n * n + r * r), a = Math.atan2(r, n);
	return a < -.5 * U && (a += W), {
		angle: a,
		distance: i
	};
}
function Pr(e, t) {
	return Math.sqrt((t.x - e.x) ** 2 + (t.y - e.y) ** 2);
}
function Fr(e, t) {
	return (e - t + gr) % W - U;
}
function K(e) {
	return (e % W + W) % W;
}
function Ir(e, t, n, r) {
	let i = K(e), a = K(t), o = K(n), s = K(a - i), c = K(o - i), l = K(i - a), u = K(i - o);
	return i === a || i === o || r && a === o || s > c && l < u;
}
function q(e, t, n) {
	return Math.max(t, Math.min(n, e));
}
function Lr(e) {
	return q(e, -32768, 32767);
}
function Rr(e, t, n, r = 1e-6) {
	return e >= Math.min(t, n) - r && e <= Math.max(t, n) + r;
}
function zr(e) {
	return !e || F(e.size) || F(e.family) ? null : (e.style ? e.style + " " : "") + (e.weight ? e.weight + " " : "") + e.size + "px " + e.family;
}
function Br(e, t, n, r, i) {
	let a = t[i];
	return a || (a = t[i] = e.measureText(i).width, n.push(i)), a > r && (r = a), r;
}
function Vr(e, t, n, r) {
	r ||= {};
	let i = r.data = r.data || {}, a = r.garbageCollect = r.garbageCollect || [];
	r.font !== t && (i = r.data = {}, a = r.garbageCollect = [], r.font = t), e.save(), e.font = t;
	let o = 0, s = n.length, c, l, u, d, f;
	for (c = 0; c < s; c++) if (d = n[c], d != null && !I(d)) o = Br(e, i, a, o, d);
	else if (I(d)) for (l = 0, u = d.length; l < u; l++) f = d[l], f != null && !I(f) && (o = Br(e, i, a, o, f));
	e.restore();
	let p = a.length / 2;
	if (p > n.length) {
		for (c = 0; c < p; c++) delete i[a[c]];
		a.splice(0, p);
	}
	return o;
}
function Hr(e, t, n) {
	let r = e.currentDevicePixelRatio, i = n === 0 ? 0 : Math.max(n / 2, .5);
	return Math.round((t - i) * r) / r + i;
}
function Ur(e, t) {
	(t || e) && (t ||= e.getContext("2d"), t.save(), t.resetTransform(), t.clearRect(0, 0, e.width, e.height), t.restore());
}
function Wr(e, t, n, r) {
	Gr(e, t, n, r, null);
}
function Gr(e, t, n, r, i) {
	let a, o, s, c, l, u, d, f, p = t.pointStyle, m = t.rotation, h = t.radius, g = (m || 0) * vr;
	if (p && typeof p == "object" && (a = p.toString(), a === "[object HTMLImageElement]" || a === "[object HTMLCanvasElement]")) e.save(), e.translate(n, r), e.rotate(g), e.drawImage(p, -p.width / 2, -p.height / 2, p.width, p.height), e.restore();
	else if (!(isNaN(h) || h <= 0)) {
		switch (e.beginPath(), p) {
			default:
				i ? e.ellipse(n, r, i / 2, h, 0, 0, W) : e.arc(n, r, h, 0, W), e.closePath();
				break;
			case "triangle":
				u = i ? i / 2 : h, e.moveTo(n + Math.sin(g) * u, r - Math.cos(g) * h), g += br, e.lineTo(n + Math.sin(g) * u, r - Math.cos(g) * h), g += br, e.lineTo(n + Math.sin(g) * u, r - Math.cos(g) * h), e.closePath();
				break;
			case "rectRounded":
				l = h * .516, c = h - l, o = Math.cos(g + yr) * c, d = Math.cos(g + yr) * (i ? i / 2 - l : c), s = Math.sin(g + yr) * c, f = Math.sin(g + yr) * (i ? i / 2 - l : c), e.arc(n - d, r - s, l, g - U, g - G), e.arc(n + f, r - o, l, g - G, g), e.arc(n + d, r + s, l, g, g + G), e.arc(n - f, r + o, l, g + G, g + U), e.closePath();
				break;
			case "rect":
			case "rectRot":
				if (p === "rect") {
					if (!m) {
						c = Math.SQRT1_2 * h, u = i ? i / 2 : c, e.rect(n - u, r - c, 2 * u, 2 * c);
						break;
					}
					g += yr;
				}
				d = Math.cos(g) * (i ? i / 2 : h), o = Math.cos(g) * h, s = Math.sin(g) * h, f = Math.sin(g) * (i ? i / 2 : h), e.moveTo(n - d, r - s), e.lineTo(n + f, r - o), e.lineTo(n + d, r + s), e.lineTo(n - f, r + o), e.closePath();
				break;
			case "crossRot":
			case "cross":
				p === "crossRot" && (g += yr), d = Math.cos(g) * (i ? i / 2 : h), o = Math.cos(g) * h, s = Math.sin(g) * h, f = Math.sin(g) * (i ? i / 2 : h), e.moveTo(n - d, r - s), e.lineTo(n + d, r + s), e.moveTo(n + f, r - o), e.lineTo(n - f, r + o);
				break;
			case "star":
				d = Math.cos(g) * (i ? i / 2 : h), o = Math.cos(g) * h, s = Math.sin(g) * h, f = Math.sin(g) * (i ? i / 2 : h), e.moveTo(n - d, r - s), e.lineTo(n + d, r + s), e.moveTo(n + f, r - o), e.lineTo(n - f, r + o), g += yr, d = Math.cos(g) * (i ? i / 2 : h), o = Math.cos(g) * h, s = Math.sin(g) * h, f = Math.sin(g) * (i ? i / 2 : h), e.moveTo(n - d, r - s), e.lineTo(n + d, r + s), e.moveTo(n + f, r - o), e.lineTo(n - f, r + o);
				break;
			case "line":
				o = i ? i / 2 : Math.cos(g) * h, s = Math.sin(g) * h, e.moveTo(n - o, r - s), e.lineTo(n + o, r + s);
				break;
			case "dash":
				e.moveTo(n, r), e.lineTo(n + Math.cos(g) * (i ? i / 2 : h), r + Math.sin(g) * h);
				break;
			case !1: e.closePath();
		}
		e.fill(), t.borderWidth > 0 && e.stroke();
	}
}
function Kr(e, t, n) {
	return n ||= .5, !t || e && e.x > t.left - n && e.x < t.right + n && e.y > t.top - n && e.y < t.bottom + n;
}
function qr(e, t) {
	e.save(), e.beginPath(), e.rect(t.left, t.top, t.right - t.left, t.bottom - t.top), e.clip();
}
function Jr(e) {
	e.restore();
}
function Yr(e, t, n, r, i) {
	if (!t) return e.lineTo(n.x, n.y);
	if (i === "middle") {
		let r = (t.x + n.x) / 2;
		e.lineTo(r, t.y), e.lineTo(r, n.y);
	} else i === "after" == !!r ? e.lineTo(n.x, t.y) : e.lineTo(t.x, n.y);
	e.lineTo(n.x, n.y);
}
function Xr(e, t, n, r) {
	if (!t) return e.lineTo(n.x, n.y);
	e.bezierCurveTo(r ? t.cp1x : t.cp2x, r ? t.cp1y : t.cp2y, r ? n.cp2x : n.cp1x, r ? n.cp2y : n.cp1y, n.x, n.y);
}
function Zr(e, t) {
	t.translation && e.translate(t.translation[0], t.translation[1]), F(t.rotation) || e.rotate(t.rotation), t.color && (e.fillStyle = t.color), t.textAlign && (e.textAlign = t.textAlign), t.textBaseline && (e.textBaseline = t.textBaseline);
}
function Qr(e, t, n, r, i) {
	if (i.strikethrough || i.underline) {
		let a = e.measureText(r), o = t - a.actualBoundingBoxLeft, s = t + a.actualBoundingBoxRight, c = n - a.actualBoundingBoxAscent, l = n + a.actualBoundingBoxDescent, u = i.strikethrough ? (c + l) / 2 : l;
		e.strokeStyle = e.fillStyle, e.beginPath(), e.lineWidth = i.decorationWidth || 2, e.moveTo(o, u), e.lineTo(s, u), e.stroke();
	}
}
function $r(e, t) {
	let n = e.fillStyle;
	e.fillStyle = t.color, e.fillRect(t.left, t.top, t.width, t.height), e.fillStyle = n;
}
function ei(e, t, n, r, i, a = {}) {
	let o = I(t) ? t : [t], s = a.strokeWidth > 0 && a.strokeColor !== "", c, l;
	for (e.save(), e.font = i.string, Zr(e, a), c = 0; c < o.length; ++c) l = o[c], a.backdrop && $r(e, a.backdrop), s && (a.strokeColor && (e.strokeStyle = a.strokeColor), F(a.strokeWidth) || (e.lineWidth = a.strokeWidth), e.strokeText(l, n, r, a.maxWidth)), e.fillText(l, n, r, a.maxWidth), Qr(e, n, r, l, a), r += Number(i.lineHeight);
	e.restore();
}
function ti(e, t) {
	let { x: n, y: r, w: i, h: a, radius: o } = t;
	e.arc(n + o.topLeft, r + o.topLeft, o.topLeft, 1.5 * U, U, !0), e.lineTo(n, r + a - o.bottomLeft), e.arc(n + o.bottomLeft, r + a - o.bottomLeft, o.bottomLeft, U, G, !0), e.lineTo(n + i - o.bottomRight, r + a), e.arc(n + i - o.bottomRight, r + a - o.bottomRight, o.bottomRight, G, 0, !0), e.lineTo(n + i, r + o.topRight), e.arc(n + i - o.topRight, r + o.topRight, o.topRight, 0, -G, !0), e.lineTo(n + o.topLeft, r);
}
function ni(e, t, n) {
	let r = e.length - 1, i = 0;
	for (; r - i > 1;) {
		let a = i + r >> 1;
		(n ? n(a) : e[a] < t) ? i = a : r = a;
	}
	return {
		lo: i,
		hi: r
	};
}
function ri(e, t, n, r) {
	let i = e.length - 1, a = 0;
	for (; i - a > 1;) {
		let o = a + i >> 1, s = e[o][t];
		s < n || r && s === n && e[o + 1][t] === n ? a = o : i = o;
	}
	return {
		lo: a,
		hi: i
	};
}
function ii(e, t, n) {
	let r = e.length - 1, i = 0;
	for (; r - i > 1;) {
		let a = i + r >> 1;
		e[a][t] >= n ? i = a : r = a;
	}
	return {
		lo: i,
		hi: r
	};
}
function ai(e, t, n) {
	let r = 0, i = e.length;
	for (; r < i && e[r] < t;) r++;
	for (; i > r && e[i - 1] > n;) i--;
	return r > 0 || i < e.length ? e.slice(r, i) : e;
}
var oi = [
	"push",
	"pop",
	"shift",
	"splice",
	"unshift"
];
function si(e, t, n) {
	let r = e.length, i = n[0], a = () => {
		let e = Math.trunc(+i) || 0;
		return n[0] = e < 0 ? Math.max(r + e, 0) : Math.min(e, r), n[0];
	}, o = t === Array.prototype.splice;
	if (o && i !== null && (typeof i == "object" || typeof i == "function") ? n[0] = { valueOf: a } : a(), !o) {
		let e = r - n[0];
		n[1] = n.length === 1 ? e : Math.min(Math.max(Math.trunc(+n[1]) || 0, 0), e);
	}
	let s = t.apply(e, n);
	return o && (n[1] = s.length), s;
}
function ci(e, t) {
	e._chartjs ? e._chartjs.listeners.push(t) : (Object.defineProperty(e, "_chartjs", {
		configurable: !0,
		enumerable: !1,
		value: { listeners: [t] }
	}), oi.forEach((t) => {
		let n = "_onData" + cr(t), r = e[t];
		Object.defineProperty(e, t, {
			configurable: !0,
			enumerable: !1,
			value(...i) {
				let a = t === "splice" && i.length ? si(this, r, i) : r.apply(this, i);
				return e._chartjs.listeners.forEach((e) => {
					typeof e[n] == "function" && e[n](...i);
				}), a;
			}
		});
	}));
}
function li(e, t) {
	let n = e._chartjs;
	if (!n) return;
	let r = n.listeners, i = r.indexOf(t);
	i !== -1 && r.splice(i, 1), r.length > 0 || (oi.forEach((t) => {
		delete e[t];
	}), delete e._chartjs);
}
function ui(e) {
	let t = new Set(e);
	return t.size === e.length ? e : Array.from(t);
}
function di(e, t = [""], n, r, i = () => e[0]) {
	let a = n || e;
	return r === void 0 && (r = Oi("_fallback", e)), new Proxy({
		[Symbol.toStringTag]: "Object",
		_cacheable: !0,
		_scopes: e,
		_rootScopes: a,
		_fallback: r,
		_getTarget: i,
		override: (n) => di([n, ...e], t, a, r)
	}, {
		deleteProperty(t, n) {
			return delete t[n], delete t._keys, delete e[0][n], !0;
		},
		get(n, r) {
			return gi(n, r) ? n[r] : _i(n, r, Di(r, t, e, n));
		},
		getOwnPropertyDescriptor(e, t) {
			return Reflect.getOwnPropertyDescriptor(e._scopes[0], t);
		},
		getPrototypeOf() {
			return Reflect.getPrototypeOf(e[0]);
		},
		has(e, t) {
			return ki(e).includes(t);
		},
		ownKeys(e) {
			return ki(e);
		},
		set(e, t, n) {
			let r = e._storage ||= i();
			return e[t] = r[t] = n, delete e._keys, !0;
		}
	});
}
function fi(e, t, n, r) {
	let i = {
		_cacheable: !1,
		_proxy: e,
		_context: t,
		_subProxy: n,
		_stack: /* @__PURE__ */ new Set(),
		_descriptors: pi(e, r),
		setContext: (t) => fi(e, t, n && n.setContext(t), r),
		override: (i) => fi(e.override(i), t, n && n.override(i), r)
	};
	return new Proxy(i, {
		deleteProperty(t, n) {
			return delete t[n], delete e[n], !0;
		},
		get(e, t, n) {
			return gi(e, t) ? e[t] : _i(e, t, vi(e, t, n));
		},
		getOwnPropertyDescriptor(t, n) {
			return t._descriptors.allKeys ? Reflect.has(e, n) ? {
				enumerable: !0,
				configurable: !0
			} : void 0 : Reflect.getOwnPropertyDescriptor(e, n);
		},
		getPrototypeOf() {
			return Reflect.getPrototypeOf(e);
		},
		has(t, n) {
			return Reflect.has(e, n);
		},
		ownKeys() {
			return Reflect.ownKeys(e);
		},
		set(t, n, r) {
			return e[n] = r, delete t[n], !0;
		}
	});
}
function pi(e, t = {
	scriptable: !0,
	indexable: !0
}) {
	let { _scriptable: n = t.scriptable, _indexable: r = t.indexable, _allKeys: i = t.allKeys } = e;
	return {
		allKeys: i,
		scriptable: n,
		indexable: r,
		isScriptable: ur(n) ? n : () => n,
		isIndexable: ur(r) ? r : () => r
	};
}
var mi = (e, t) => e ? e + cr(t) : t, hi = (e, t) => L(t) && e !== "adapters" && (Object.getPrototypeOf(t) === null || t.constructor === Object);
function gi(e, t) {
	return Object.prototype.hasOwnProperty.call(e, t) || t === "constructor";
}
function _i(e, t, n) {
	return e[t] = n, n;
}
function vi(e, t, n) {
	let { _proxy: r, _context: i, _subProxy: a, _descriptors: o } = e, s = r[t];
	return ur(s) && o.isScriptable(t) && (s = yi(t, s, e, n)), I(s) && s.length && (s = bi(t, s, e, o.isIndexable)), hi(t, s) && (s = fi(s, i, a && a[t], o)), s;
}
function yi(e, t, n, r) {
	let { _proxy: i, _context: a, _subProxy: o, _stack: s } = n;
	if (s.has(e)) throw Error("Recursion detected: " + Array.from(s).join("->") + "->" + e);
	s.add(e);
	let c = t(a, o || r);
	return s.delete(e), hi(e, c) && (c = wi(i._scopes, i, e, c)), c;
}
function bi(e, t, n, r) {
	let { _proxy: i, _context: a, _descriptors: o } = n;
	if (a.index !== void 0 && r(e)) return t[a.index % t.length];
	if (L(t[0])) {
		let n = t, r = i._scopes.filter((e) => e !== n);
		t = [];
		for (let s of n) {
			let n = wi(r, i, e, s);
			t.push(fi(n, a, void 0, o));
		}
	}
	return t;
}
function xi(e, t, n) {
	return ur(e) ? e(t, n) : e;
}
var Si = (e, t) => e === !0 ? t : typeof e == "string" ? sr(t, e) : void 0;
function Ci(e, t, n, r, i) {
	for (let a of t) {
		let t = Si(n, a);
		if (!I(t)) {
			if (t) {
				e.add(t);
				let a = xi(t._fallback, n, i);
				if (a !== void 0 && a !== n && a !== r) return a;
			} else if (t === !1 && r !== void 0 && n !== r) return null;
		}
	}
	return !1;
}
function wi(e, t, n, r) {
	let i = t._rootScopes, a = xi(t._fallback, n, r), o = [...e, ...i], s = /* @__PURE__ */ new Set();
	s.add(r);
	let c = Ti(s, o, n, a || n, r);
	return c === null || a !== void 0 && a !== n && (c = Ti(s, o, a, c, r), c === null) ? !1 : di(Array.from(s), [""], i, a, () => Ei(t, n, r));
}
function Ti(e, t, n, r, i) {
	for (; n;) n = Ci(e, t, n, r, i);
	return n;
}
function Ei(e, t, n) {
	let r = e._getTarget();
	t in r || (r[t] = {});
	let i = r[t];
	return I(i) && L(n) ? n : i || {};
}
function Di(e, t, n, r) {
	let i;
	for (let a of t) if (i = Oi(mi(a, e), n), i !== void 0) return hi(e, i) ? wi(n, r, e, i) : i;
}
function Oi(e, t) {
	for (let n of t) {
		if (!n) continue;
		let t = n[e];
		if (t !== void 0) return t;
	}
}
function ki(e) {
	let t = e._keys;
	return t ||= e._keys = Ai(e._scopes);
}
function Ai(e) {
	let t = /* @__PURE__ */ new Set();
	for (let n of e) for (let e of Object.keys(n).filter((e) => !e.startsWith("_"))) t.add(e);
	return Array.from(t);
}
var ji = 2 ** -52 || 1e-14, Mi = (e, t) => t < e.length && !e[t].skip && e[t], Ni = (e) => e === "x" ? "y" : "x";
function Pi(e, t, n, r) {
	let i = e.skip ? t : e, a = t, o = n.skip ? t : n, s = Pr(a, i), c = Pr(o, a), l = s / (s + c), u = c / (s + c);
	l = isNaN(l) ? 0 : l, u = isNaN(u) ? 0 : u;
	let d = r * l, f = r * u;
	return {
		previous: {
			x: a.x - d * (o.x - i.x),
			y: a.y - d * (o.y - i.y)
		},
		next: {
			x: a.x + f * (o.x - i.x),
			y: a.y + f * (o.y - i.y)
		}
	};
}
function Fi(e, t, n) {
	let r = e.length, i, a, o, s, c, l = Mi(e, 0);
	for (let u = 0; u < r - 1; ++u) c = l, l = Mi(e, u + 1), c && l && (Cr(t[u], 0, ji) ? n[u] = n[u + 1] = 0 : (i = n[u] / t[u], a = n[u + 1] / t[u], s = i ** 2 + a ** 2, s <= 9 || (o = 3 / Math.sqrt(s), n[u] = i * o * t[u], n[u + 1] = a * o * t[u])));
}
function Ii(e, t, n = "x") {
	let r = Ni(n), i = e.length, a, o, s, c = Mi(e, 0);
	for (let l = 0; l < i; ++l) {
		if (o = s, s = c, c = Mi(e, l + 1), !s) continue;
		let i = s[n], u = s[r];
		o && (a = (i - o[n]) / 3, s[`cp1${n}`] = i - a, s[`cp1${r}`] = u - a * t[l]), c && (a = (c[n] - i) / 3, s[`cp2${n}`] = i + a, s[`cp2${r}`] = u + a * t[l]);
	}
}
function Li(e, t = "x") {
	let n = Ni(t), r = e.length, i = Array(r).fill(0), a = Array(r), o, s, c, l = Mi(e, 0);
	for (o = 0; o < r; ++o) if (s = c, c = l, l = Mi(e, o + 1), c) {
		if (l) {
			let e = l[t] - c[t];
			i[o] = e === 0 ? 0 : (l[n] - c[n]) / e;
		}
		a[o] = s ? l ? Sr(i[o - 1]) === Sr(i[o]) ? (i[o - 1] + i[o]) / 2 : 0 : i[o - 1] : i[o];
	}
	Fi(e, i, a), Ii(e, a, t);
}
function Ri(e, t, n) {
	return Math.max(Math.min(e, n), t);
}
function zi(e, t) {
	let n, r, i, a, o, s = Kr(e[0], t);
	for (n = 0, r = e.length; n < r; ++n) o = a, a = s, s = n < r - 1 && Kr(e[n + 1], t), a && (i = e[n], o && (i.cp1x = Ri(i.cp1x, t.left, t.right), i.cp1y = Ri(i.cp1y, t.top, t.bottom)), s && (i.cp2x = Ri(i.cp2x, t.left, t.right), i.cp2y = Ri(i.cp2y, t.top, t.bottom)));
}
function Bi(e, t, n, r, i) {
	let a, o, s, c;
	if (t.spanGaps && (e = e.filter((e) => !e.skip)), t.cubicInterpolationMode === "monotone") Li(e, i);
	else {
		let n = r ? e[e.length - 1] : e[0];
		for (a = 0, o = e.length; a < o; ++a) s = e[a], c = Pi(n, s, e[Math.min(a + 1, o - +!r) % o], t.tension), s.cp1x = c.previous.x, s.cp1y = c.previous.y, s.cp2x = c.next.x, s.cp2y = c.next.y, n = s;
	}
	t.capBezierPoints && zi(e, n);
}
function Vi() {
	return typeof window < "u" && typeof document < "u";
}
function Hi(e) {
	let t = e.parentNode;
	return t && t.toString() === "[object ShadowRoot]" && (t = t.host), t;
}
function Ui(e, t, n) {
	let r;
	return typeof e == "string" ? (r = parseInt(e, 10), e.indexOf("%") !== -1 && (r = r / 100 * t.parentNode[n])) : r = e, r;
}
var Wi = {}, Gi = (e) => {
	let t = e.ownerDocument.defaultView;
	return t ? t.getComputedStyle(e, null) : Wi;
};
function Ki(e, t) {
	let n = Gi(e);
	return n === Wi ? "" : n.getPropertyValue(t);
}
var qi = [
	"top",
	"right",
	"bottom",
	"left"
];
function Ji(e, t, n) {
	let r = {};
	n = n ? "-" + n : "";
	for (let i = 0; i < 4; i++) {
		let a = qi[i];
		r[a] = parseFloat(e[t + "-" + a + n]) || 0;
	}
	return r.width = r.left + r.right, r.height = r.top + r.bottom, r;
}
var Yi = (e, t, n) => (e > 0 || t > 0) && (!n || !n.shadowRoot);
function Xi(e, t) {
	let n = e.touches, r = n && n.length ? n[0] : e, { offsetX: i, offsetY: a } = r, o = !1, s, c;
	if (Yi(i, a, e.target)) s = i, c = a;
	else {
		let e = t.getBoundingClientRect();
		s = r.clientX - e.left, c = r.clientY - e.top, o = !0;
	}
	return {
		x: s,
		y: c,
		box: o
	};
}
function Zi(e, t) {
	if ("native" in e) return e;
	let { canvas: n, currentDevicePixelRatio: r } = t, i = Gi(n), a = i.boxSizing === "border-box", o = Ji(i, "padding"), s = Ji(i, "border", "width"), { x: c, y: l, box: u } = Xi(e, n), d = o.left + (u && s.left), f = o.top + (u && s.top), { width: p, height: m } = t;
	return a && (p -= o.width + s.width, m -= o.height + s.height), {
		x: Math.round((c - d) / p * n.width / r),
		y: Math.round((l - f) / m * n.height / r)
	};
}
function Qi(e, t, n) {
	let r, i;
	if (t === void 0 || n === void 0) {
		let a = e && Hi(e);
		if (!a) t = e.clientWidth, n = e.clientHeight;
		else {
			let e = a.getBoundingClientRect(), o = Gi(a), s = Ji(o, "border", "width"), c = Ji(o, "padding");
			t = e.width - c.width - s.width, n = e.height - c.height - s.height, r = Ui(o.maxWidth, a, "clientWidth"), i = Ui(o.maxHeight, a, "clientHeight");
		}
	}
	return {
		width: t,
		height: n,
		maxWidth: r || _r,
		maxHeight: i || _r
	};
}
var $i = (e) => Math.round(e * 10) / 10;
function ea(e, t) {
	let n = Hi(e), r = e.style;
	if (!n || !r) return;
	let i = r.height;
	r.height = `${t}px`;
	let a = Gi(n), o = parseFloat(a.height);
	return a.boxSizing === "border-box" && (o -= Ji(a, "padding").height + Ji(a, "border", "width").height), r.height = i, isNaN(o) ? void 0 : o;
}
function ta(e, t, n, r) {
	let i = Gi(e), a = Ji(i, "margin"), o = Ui(i.maxWidth, e, "clientWidth") || _r, s = Ui(i.maxHeight, e, "clientHeight") || _r, c = Qi(e, t, n), { width: l, height: u } = c;
	if (i.boxSizing === "content-box") {
		let e = Ji(i, "border", "width"), t = Ji(i, "padding");
		l -= t.width + e.width, u -= t.height + e.height;
	}
	if (l = Math.max(0, l - a.width), u = Math.max(0, r ? l / r : u - a.height), l = $i(Math.min(l, o, c.maxWidth)), u = $i(Math.min(u, s, c.maxHeight)), l && !u && (u = $i(l / 2)), (t !== void 0 || n !== void 0) && r && c.height && u > c.height) {
		let t = ea(e, u);
		t === void 0 ? (u = c.height, l = $i(Math.floor(u * r))) : t < u - .5 && (u = $i(t), l = $i(Math.floor(u * r)));
	}
	return {
		width: l,
		height: u
	};
}
function na(e, t, n) {
	let r = t || 1, i = $i(e.height * r), a = $i(e.width * r);
	e.height = $i(e.height), e.width = $i(e.width);
	let o = e.canvas;
	o.style && (n || !o.style.height && !o.style.width) && (o.style.height = `${e.height}px`, o.style.width = `${e.width}px`);
	let s = Math.floor(i), c = Math.floor(a);
	return e.currentDevicePixelRatio !== r || o.height !== s || o.width !== c ? (e.currentDevicePixelRatio = r, o.height = s, o.width = c, e.ctx.setTransform(r, 0, 0, r, 0, 0), !0) : !1;
}
var ra = function() {
	let e = !1;
	try {
		let t = { get passive() {
			return e = !0, !1;
		} };
		Vi() && (window.addEventListener("test", null, t), window.removeEventListener("test", null, t));
	} catch {}
	return e;
}();
function ia(e, t) {
	let n = Ki(e, t), r = n && n.match(/^(\d+)(\.\d+)?px$/);
	return r ? +r[1] : void 0;
}
var aa = (e) => e === 0 || e === 1, oa = (e, t, n) => -(2 ** (10 * --e) * Math.sin((e - t) * W / n)), sa = (e, t, n) => 2 ** (-10 * e) * Math.sin((e - t) * W / n) + 1, ca = {
	linear: (e) => e,
	easeInQuad: (e) => e * e,
	easeOutQuad: (e) => -e * (e - 2),
	easeInOutQuad: (e) => (e /= .5) < 1 ? .5 * e * e : -.5 * (--e * (e - 2) - 1),
	easeInCubic: (e) => e * e * e,
	easeOutCubic: (e) => --e * e * e + 1,
	easeInOutCubic: (e) => (e /= .5) < 1 ? .5 * e * e * e : .5 * ((e -= 2) * e * e + 2),
	easeInQuart: (e) => e * e * e * e,
	easeOutQuart: (e) => -(--e * e * e * e - 1),
	easeInOutQuart: (e) => (e /= .5) < 1 ? .5 * e * e * e * e : -.5 * ((e -= 2) * e * e * e - 2),
	easeInQuint: (e) => e * e * e * e * e,
	easeOutQuint: (e) => --e * e * e * e * e + 1,
	easeInOutQuint: (e) => (e /= .5) < 1 ? .5 * e * e * e * e * e : .5 * ((e -= 2) * e * e * e * e + 2),
	easeInSine: (e) => -Math.cos(e * G) + 1,
	easeOutSine: (e) => Math.sin(e * G),
	easeInOutSine: (e) => -.5 * (Math.cos(U * e) - 1),
	easeInExpo: (e) => e === 0 ? 0 : 2 ** (10 * (e - 1)),
	easeOutExpo: (e) => e === 1 ? 1 : -(2 ** (-10 * e)) + 1,
	easeInOutExpo: (e) => aa(e) ? e : e < .5 ? .5 * 2 ** (10 * (e * 2 - 1)) : .5 * (-(2 ** (-10 * (e * 2 - 1))) + 2),
	easeInCirc: (e) => e >= 1 ? e : -(Math.sqrt(1 - e * e) - 1),
	easeOutCirc: (e) => Math.sqrt(1 - --e * e),
	easeInOutCirc: (e) => (e /= .5) < 1 ? -.5 * (Math.sqrt(1 - e * e) - 1) : .5 * (Math.sqrt(1 - (e -= 2) * e) + 1),
	easeInElastic: (e) => aa(e) ? e : oa(e, .075, .3),
	easeOutElastic: (e) => aa(e) ? e : sa(e, .075, .3),
	easeInOutElastic(e) {
		let t = .1125, n = .45;
		return aa(e) ? e : e < .5 ? .5 * oa(e * 2, t, n) : .5 + .5 * sa(e * 2 - 1, t, n);
	},
	easeInBack(e) {
		return e * e * (2.70158 * e - 1.70158);
	},
	easeOutBack(e) {
		return --e * e * (2.70158 * e + 1.70158) + 1;
	},
	easeInOutBack(e) {
		let t = 1.70158;
		return (e /= .5) < 1 ? .5 * (e * e * (((t *= 1.525) + 1) * e - t)) : .5 * ((e -= 2) * e * (((t *= 1.525) + 1) * e + t) + 2);
	},
	easeInBounce: (e) => 1 - ca.easeOutBounce(1 - e),
	easeOutBounce(e) {
		let t = 7.5625, n = 2.75;
		return e < 1 / n ? t * e * e : e < 2 / n ? t * (e -= 1.5 / n) * e + .75 : e < 2.5 / n ? t * (e -= 2.25 / n) * e + .9375 : t * (e -= 2.625 / n) * e + .984375;
	},
	easeInOutBounce: (e) => e < .5 ? ca.easeInBounce(e * 2) * .5 : ca.easeOutBounce(e * 2 - 1) * .5 + .5
}, la = function() {
	return typeof window > "u" ? function(e) {
		return e();
	} : window.requestAnimationFrame;
}();
function ua(e, t) {
	let n = [], r = !1;
	return function(...i) {
		n = i, r || (r = !0, la.call(window, () => {
			r = !1, e.apply(t, n);
		}));
	};
}
function da(e, t) {
	let n, r = function(...r) {
		return t ? (clearTimeout(n), n = setTimeout(e, t, ...r)) : e.apply(this, r), t;
	};
	return r.cancel = () => clearTimeout(n), r;
}
var fa = (e) => e === "start" ? "left" : e === "end" ? "right" : "center", pa = (e, t, n) => e === "start" ? t : e === "end" ? n : (t + n) / 2;
function ma(e, t, n) {
	let r = t.length, i = 0, a = r;
	if (e._sorted) {
		let { iScale: o, vScale: s, _parsed: c } = e, l = e.dataset && e.dataset.options ? e.dataset.options.spanGaps : null, u = o.axis, { min: d, max: f, minDefined: p, maxDefined: m } = o.getUserBounds();
		if (p) {
			if (i = Math.min(ri(c, u, d).lo, n ? r : ri(t, u, o.getPixelForValue(d)).lo), l) {
				let e = c.slice(0, i + 1).reverse().findIndex((e) => !F(e[s.axis]));
				i -= Math.max(0, e);
			}
			i = q(i, 0, r - 1);
		}
		if (m) {
			let e = Math.max(ri(c, o.axis, f, !0).hi + 1, n ? 0 : ri(t, u, o.getPixelForValue(f), !0).hi + 1);
			if (l) {
				let t = c.slice(e - 1).findIndex((e) => !F(e[s.axis]));
				e += Math.max(0, t);
			}
			a = q(e, i, r) - i;
		} else a = r - i;
	}
	return {
		start: i,
		count: a
	};
}
function ha(e) {
	let { xScale: t, yScale: n, _scaleRanges: r } = e, i = {
		xmin: t.min,
		xmax: t.max,
		ymin: n.min,
		ymax: n.max
	};
	if (!r) return e._scaleRanges = i, !0;
	let a = r.xmin !== t.min || r.xmax !== t.max || r.ymin !== n.min || r.ymax !== n.max;
	return Object.assign(r, i), a;
}
function ga(e, t, n, r) {
	return {
		x: e.x + n * (t.x - e.x),
		y: e.y + n * (t.y - e.y)
	};
}
function _a(e, t, n, r) {
	return {
		x: e.x + n * (t.x - e.x),
		y: r === "middle" ? n < .5 ? e.y : t.y : r === "after" ? n < 1 ? e.y : t.y : n > 0 ? t.y : e.y
	};
}
function va(e, t, n, r) {
	let i = {
		x: e.cp2x,
		y: e.cp2y
	}, a = {
		x: t.cp1x,
		y: t.cp1y
	}, o = ga(e, i, n), s = ga(i, a, n), c = ga(a, t, n);
	return ga(ga(o, s, n), ga(s, c, n), n);
}
var ya = /* @__PURE__ */ new Map();
function ba(e, t) {
	t ||= {};
	let n = e + JSON.stringify(t), r = ya.get(n);
	return r || (r = new Intl.NumberFormat(e, t), ya.set(n, r)), r;
}
function xa(e, t, n) {
	return ba(t, n).format(e);
}
var Sa = [
	"x",
	"y",
	"borderWidth",
	"radius",
	"tension"
], Ca = [
	"color",
	"borderColor",
	"backgroundColor"
];
function wa(e) {
	e.set("animation", {
		delay: void 0,
		duration: 1e3,
		easing: "easeOutQuart",
		fn: void 0,
		from: void 0,
		loop: void 0,
		to: void 0,
		type: void 0
	}), e.describe("animation", {
		_fallback: !1,
		_indexable: !1,
		_scriptable: (e) => e !== "onProgress" && e !== "onComplete" && e !== "fn"
	}), e.set("animations", {
		colors: {
			type: "color",
			properties: Ca
		},
		numbers: {
			type: "number",
			properties: Sa
		}
	}), e.describe("animations", { _fallback: "animation" }), e.set("transitions", {
		active: { animation: { duration: 400 } },
		resize: { animation: { duration: 0 } },
		show: { animations: {
			colors: { from: "transparent" },
			visible: {
				type: "boolean",
				duration: 0
			}
		} },
		hide: { animations: {
			colors: { to: "transparent" },
			visible: {
				type: "boolean",
				easing: "linear",
				fn: (e) => e | 0
			}
		} }
	});
}
function Ta(e) {
	e.set("layout", {
		autoPadding: !0,
		padding: {
			top: 0,
			right: 0,
			bottom: 0,
			left: 0
		}
	});
}
function Ea(e, t) {
	return Object.assign(e, t), e.minimumFractionDigits > e.maximumFractionDigits && (t.minimumFractionDigits === void 0 ? e.minimumFractionDigits = e.maximumFractionDigits : t.maximumFractionDigits === void 0 && (e.maximumFractionDigits = e.minimumFractionDigits)), e;
}
var Da = {
	values(e) {
		return I(e) ? e : "" + e;
	},
	numeric(e, t, n) {
		let r = this.chart.options.locale;
		if (e === 0) return xa(0, r, Ea({
			minimumFractionDigits: 0,
			maximumFractionDigits: 0
		}, this.options.ticks.format));
		let i, a = e;
		if (n.length > 1) {
			let t = Math.max(Math.abs(n[0].value), Math.abs(n[n.length - 1].value));
			(t < 1e-4 || t > 1e15) && (i = "scientific"), a = Oa(e, n);
		}
		let o = xr(Math.abs(a)), s = isNaN(o) ? 1 : Math.max(Math.min(-1 * Math.floor(o), 20), 0);
		return xa(e, r, Ea({
			notation: i,
			minimumFractionDigits: s,
			maximumFractionDigits: s
		}, this.options.ticks.format));
	},
	logarithmic(e, t, n) {
		if (e === 0) return "0";
		let r = n[t].significand || e / 10 ** Math.floor(xr(e));
		return [
			1,
			2,
			3,
			5,
			10,
			15
		].includes(r) || t > .8 * n.length ? Da.numeric.call(this, e, t, n) : "";
	}
};
function Oa(e, t) {
	let n = t.length > 3 ? t[2].value - t[1].value : t[1].value - t[0].value;
	return Math.abs(n) >= 1 && e !== Math.floor(e) && (n = e - Math.floor(e)), n;
}
var ka = { formatters: Da };
function Aa(e) {
	e.set("scale", {
		display: !0,
		offset: !1,
		reverse: !1,
		beginAtZero: !1,
		bounds: "ticks",
		clip: !0,
		grace: 0,
		grid: {
			display: !0,
			lineWidth: 1,
			drawOnChartArea: !0,
			drawTicks: !0,
			tickLength: 8,
			tickWidth: (e, t) => t.lineWidth,
			tickColor: (e, t) => t.color,
			offset: !1
		},
		border: {
			display: !0,
			dash: [],
			dashOffset: 0,
			width: 1
		},
		title: {
			display: !1,
			text: "",
			padding: {
				top: 4,
				bottom: 4
			}
		},
		ticks: {
			minRotation: 0,
			maxRotation: 50,
			mirror: !1,
			textStrokeWidth: 0,
			textStrokeColor: "",
			padding: 3,
			display: !0,
			autoSkip: !0,
			autoSkipPadding: 3,
			labelOffset: 0,
			callback: ka.formatters.values,
			minor: {},
			major: {},
			align: "center",
			crossAlign: "near",
			showLabelBackdrop: !1,
			backdropColor: "rgba(255, 255, 255, 0.75)",
			backdropPadding: 2
		}
	}), e.route("scale.ticks", "color", "", "color"), e.route("scale.grid", "color", "", "borderColor"), e.route("scale.border", "color", "", "borderColor"), e.route("scale.title", "color", "", "color"), e.describe("scale", {
		_fallback: !1,
		_scriptable: (e) => !e.startsWith("before") && !e.startsWith("after") && e !== "callback" && e !== "parser",
		_indexable: (e) => e !== "borderDash" && e !== "tickBorderDash" && e !== "dash"
	}), e.describe("scales", { _fallback: "scale" }), e.describe("scale.ticks", {
		_scriptable: (e) => e !== "backdropPadding" && e !== "callback",
		_indexable: (e) => e !== "backdropPadding"
	});
}
var ja = Object.create(null), Ma = Object.create(null), Na = [
	"__proto__",
	"prototype",
	"constructor"
];
function Pa(e, t, n) {
	if (Na.includes(t) || e && !mr(e, t) && t in Object(e)) throw Error(`Invalid defaults scope: ${n}`);
}
function Fa(e, t, n) {
	for (let r of t) Pa(e, r, n), e &&= e[r];
}
var Ia = (e) => e ? e.split(".") : [];
function La(e, t) {
	let n = Ia(t);
	Fa(e, n, t);
	for (let t of n) e = e[t] || (e[t] = Object.create(null));
	return e;
}
function Ra(e, t, n, r) {
	(mr(t, e) || !(e in t)) && er(e, t, n, r);
}
function za(e, t, n) {
	return typeof t == "string" ? tr(La(e, t), n, { merger: Ra }) : tr(La(e, ""), t, { merger: Ra });
}
var J = /* #__PURE__ */ new class {
	constructor(e, t) {
		this.animation = void 0, this.backgroundColor = "rgba(0,0,0,0.1)", this.borderColor = "rgba(0,0,0,0.1)", this.color = "#666", this.datasets = {}, this.devicePixelRatio = (e) => e.chart.platform.getDevicePixelRatio(), this.elements = {}, this.events = [
			"mousemove",
			"mouseout",
			"click",
			"touchstart",
			"touchmove"
		], this.font = {
			family: "'Helvetica Neue', 'Helvetica', 'Arial', sans-serif",
			size: 12,
			style: "normal",
			lineHeight: 1.2,
			weight: null
		}, this.hover = {}, this.hoverBackgroundColor = (e, t) => qn(t.backgroundColor), this.hoverBorderColor = (e, t) => qn(t.borderColor), this.hoverColor = (e, t) => qn(t.color), this.indexAxis = "x", this.interaction = {
			mode: "nearest",
			intersect: !0,
			includeInvisible: !1
		}, this.maintainAspectRatio = !0, this.onHover = null, this.onClick = null, this.parsing = !0, this.plugins = {}, this.responsive = !0, this.scale = void 0, this.scales = {}, this.showLine = !0, this.drawActiveElementsOnTop = !0, this.describe(e), this.apply(t);
	}
	set(e, t) {
		return za(this, e, t);
	}
	get(e) {
		return La(this, e);
	}
	describe(e, t) {
		return za(Ma, e, t);
	}
	override(e, t) {
		return za(ja, e, t);
	}
	route(e, t, n, r) {
		let i = "_" + t;
		[
			Ia(e).concat(t),
			Ia(e).concat(i),
			Ia(n).concat(r)
		].forEach((e) => Fa(this, e, e.join(".")));
		let a = La(this, e), o = La(this, n), s = function() {
			let e = this[i], t = o[r];
			return L(e) ? Object.assign({}, t, e) : B(e, t);
		};
		s.route = Object.freeze({
			scope: e,
			name: t,
			targetScope: n,
			targetName: r
		}), Object.defineProperties(a, {
			[i]: {
				value: a[t],
				writable: !0
			},
			[t]: {
				enumerable: !0,
				get: s,
				set(e) {
					this[i] = e;
				}
			}
		});
	}
	apply(e) {
		e.forEach((e) => e(this));
	}
}({
	_scriptable: (e) => !e.startsWith("on"),
	_indexable: (e) => e !== "events",
	hover: { _fallback: "interaction" },
	interaction: {
		_scriptable: !1,
		_indexable: !1
	}
}, [
	wa,
	Ta,
	Aa
]), Ba = /^(normal|(\d+(?:\.\d+)?)(px|em|%)?)$/, Va = /^(normal|italic|initial|inherit|unset|(oblique( -?[0-9]?[0-9]deg)?))$/;
function Ha(e, t) {
	let n = ("" + e).match(Ba);
	if (!n || n[1] === "normal") return t * 1.2;
	switch (e = +n[2], n[3]) {
		case "px": return e;
		case "%": e /= 100;
	}
	return t * e;
}
var Ua = (e) => +e || 0;
function Wa(e, t) {
	let n = {}, r = L(t), i = r ? Object.keys(t) : t, a = L(e) ? r ? (n) => B(e[n], e[t[n]]) : (t) => e[t] : () => e;
	for (let e of i) n[e] = Ua(a(e));
	return n;
}
function Ga(e) {
	return Wa(e, {
		top: "y",
		right: "x",
		bottom: "y",
		left: "x"
	});
}
function Ka(e) {
	return Wa(e, [
		"topLeft",
		"topRight",
		"bottomLeft",
		"bottomRight"
	]);
}
function qa(e) {
	let t = Ga(e);
	return t.width = t.left + t.right, t.height = t.top + t.bottom, t;
}
function Y(e, t) {
	e ||= {}, t ||= J.font;
	let n = B(e.size, t.size);
	typeof n == "string" && (n = parseInt(n, 10));
	let r = B(e.style, t.style);
	r && !("" + r).match(Va) && (console.warn("Invalid font style specified: \"" + r + "\""), r = void 0);
	let i = {
		family: B(e.family, t.family),
		lineHeight: Ha(B(e.lineHeight, t.lineHeight), n),
		size: n,
		style: r,
		weight: B(e.weight, t.weight),
		string: ""
	};
	return i.string = zr(i), i;
}
function Ja(e, t, n, r) {
	let i = !0, a, o, s;
	for (a = 0, o = e.length; a < o; ++a) if (s = e[a], s !== void 0 && (t !== void 0 && typeof s == "function" && (s = s(t), i = !1), n !== void 0 && I(s) && (s = s[n % s.length], i = !1), s !== void 0)) return r && !i && (r.cacheable = !1), s;
}
function Ya(e, t, n) {
	let { min: r, max: i } = e, a = Xn(t, (i - r) / 2), o = (e, t) => n && e === 0 ? 0 : e + t;
	return {
		min: o(r, -Math.abs(a)),
		max: o(i, a)
	};
}
function Xa(e, t) {
	return Object.assign(Object.create(e), t);
}
var Za = function(e, t) {
	return {
		x(n) {
			return e + e + t - n;
		},
		setWidth(e) {
			t = e;
		},
		textAlign(e) {
			return e === "center" ? e : e === "right" ? "left" : "right";
		},
		xPlus(e, t) {
			return e - t;
		},
		leftForLtr(e, t) {
			return e - t;
		}
	};
}, Qa = function() {
	return {
		x(e) {
			return e;
		},
		setWidth(e) {},
		textAlign(e) {
			return e;
		},
		xPlus(e, t) {
			return e + t;
		},
		leftForLtr(e, t) {
			return e;
		}
	};
};
function $a(e, t, n) {
	return e ? Za(t, n) : Qa();
}
function eo(e, t) {
	(t === "ltr" || t === "rtl") && (e.prevTextDirection = e.direction, e.direction = t);
}
function to(e, t) {
	let n = e.prevTextDirection;
	n !== void 0 && (delete e.prevTextDirection, e.direction = n);
}
var no = {
	between: Ir,
	compare: Fr,
	normalize: K
}, ro = {
	between: Rr,
	compare: (e, t) => e - t,
	normalize: (e) => e
};
function io(e) {
	return e === "angle" ? no : ro;
}
function ao({ between: e, compare: t }, n, r, i, a) {
	return n || e(r, i, a) && t(r, i) !== 0;
}
function oo({ between: e, compare: t }, n, r, i, a) {
	return !n || t(r, a) === 0 || e(r, i, a);
}
function so({ start: e, end: t, count: n, loop: r, style: i }) {
	return {
		start: e % n,
		end: t % n,
		loop: r && (t - e + 1) % n === 0,
		style: i
	};
}
function co(e, t, n) {
	let { property: r, start: i, end: a } = n, { between: o, normalize: s } = io(r), c = t.length, { start: l, end: u, loop: d } = e, f, p;
	if (d) {
		for (l += c, u += c, f = 0, p = c; f < p && o(s(t[l % c][r]), i, a); ++f) l--, u--;
		l %= c, u %= c;
	}
	return u < l && (u += c), {
		start: l,
		end: u,
		loop: d,
		style: e.style
	};
}
function lo(e, t, n) {
	if (!n) return [e];
	let { property: r, start: i, end: a } = n, o = t.length, s = io(r), { compare: c, between: l, normalize: u } = s, { start: d, end: f, loop: p, style: m } = co(e, t, n), h = [], g = !1, _ = null, v, y, b;
	for (let e = d, n = d; e <= f; ++e) y = t[e % o], y.skip || (v = u(y[r]), v !== b && (g = l(v, i, a), _ === null && ao(s, g, i, b, v) && (_ = c(v, i) === 0 ? e : n), _ !== null && oo(s, g, a, b, v) && (h.push(so({
		start: _,
		end: e,
		loop: p,
		count: o,
		style: m
	})), _ = null), n = e, b = v));
	return _ !== null && h.push(so({
		start: _,
		end: f,
		loop: p,
		count: o,
		style: m
	})), h;
}
function uo(e, t) {
	let n = [], r = e.segments;
	for (let i = 0; i < r.length; i++) {
		let a = lo(r[i], e.points, t);
		a.length && n.push(...a);
	}
	return n;
}
function fo(e, t, n, r) {
	let i = 0, a = t - 1;
	if (n && !r) for (; i < t && !e[i].skip;) i++;
	for (; i < t && e[i].skip;) i++;
	for (i %= t, n && (a += i); a > i && e[a % t].skip;) a--;
	return a %= t, {
		start: i,
		end: a
	};
}
function po(e, t, n, r) {
	let i = e.length, a = [], o = t, s = e[t], c;
	for (c = t + 1; c <= n; ++c) {
		let n = e[c % i];
		n.skip || n.stop ? s.skip || (r = !1, a.push({
			start: t % i,
			end: (c - 1) % i,
			loop: r
		}), t = o = n.stop ? c : null) : (o = c, s.skip && (t = c)), s = n;
	}
	return o !== null && a.push({
		start: t % i,
		end: o % i,
		loop: r
	}), a;
}
function mo(e, t) {
	let n = e.points, r = e.options.spanGaps, i = n.length;
	if (!i) return [];
	let a = !!e._loop, { start: o, end: s } = fo(n, i, a, r);
	return r === !0 ? ho(e, [{
		start: o,
		end: s,
		loop: a
	}], n, t) : ho(e, po(n, o, s < o ? s + i : s, !!e._fullLoop && o === 0 && s === i - 1), n, t);
}
function ho(e, t, n, r) {
	return !r || !r.setContext || !n ? t : go(e, t, n, r);
}
function go(e, t, n, r) {
	let i = e._chart.getContext(), a = _o(e.options), { _datasetIndex: o, options: { spanGaps: s } } = e, c = n.length, l = [], u = a, d = t[0].start, f = d;
	function p(e, t, r, i) {
		let a = s ? -1 : 1;
		if (e !== t) {
			for (e += c; n[e % c].skip;) e -= a;
			for (; n[t % c].skip;) t += a;
			e % c !== t % c && (l.push({
				start: e % c,
				end: t % c,
				loop: r,
				style: i
			}), u = i, d = t % c);
		}
	}
	for (let e of t) {
		d = s ? d : e.start;
		let t = n[d % c], a;
		for (f = d + 1; f <= e.end; f++) {
			let s = n[f % c];
			a = _o(r.setContext(Xa(i, {
				type: "segment",
				p0: t,
				p1: s,
				p0DataIndex: (f - 1) % c,
				p1DataIndex: f % c,
				datasetIndex: o
			}))), vo(a, u) && p(d, f - 1, e.loop, u), t = s, u = a;
		}
		d < f - 1 && p(d, f - 1, e.loop, u);
	}
	return l;
}
function _o(e) {
	return {
		backgroundColor: e.backgroundColor,
		borderCapStyle: e.borderCapStyle,
		borderDash: e.borderDash,
		borderDashOffset: e.borderDashOffset,
		borderJoinStyle: e.borderJoinStyle,
		borderWidth: e.borderWidth,
		borderColor: e.borderColor
	};
}
function vo(e, t) {
	if (!t) return !1;
	let n = [], r = function(e, t) {
		return Gn(t) ? (n.includes(t) || n.push(t), n.indexOf(t)) : t;
	};
	return JSON.stringify(e, r) !== JSON.stringify(t, r);
}
function yo(e, t, n) {
	return e.options.clip ? e[n] : t[n];
}
function bo(e, t) {
	let { xScale: n, yScale: r } = e;
	return n && r ? {
		left: yo(n, t, "left"),
		right: yo(n, t, "right"),
		top: yo(r, t, "top"),
		bottom: yo(r, t, "bottom")
	} : t;
}
function xo(e, t) {
	let n = t._clip;
	if (n.disabled) return !1;
	let r = bo(t, e.chartArea);
	return {
		left: n.left === !1 ? 0 : r.left - (n.left === !0 ? 0 : n.left),
		right: n.right === !1 ? e.width : r.right + (n.right === !0 ? 0 : n.right),
		top: n.top === !1 ? 0 : r.top - (n.top === !0 ? 0 : n.top),
		bottom: n.bottom === !1 ? e.height : r.bottom + (n.bottom === !0 ? 0 : n.bottom)
	};
}
var So = /* #__PURE__ */ new class {
	constructor() {
		this._request = null, this._charts = /* @__PURE__ */ new Map(), this._running = !1, this._lastDate = void 0;
	}
	_notify(e, t, n, r) {
		let i = t.listeners[r], a = t.duration;
		i.forEach((r) => r({
			chart: e,
			initial: t.initial,
			numSteps: a,
			currentStep: Math.min(n - t.start, a)
		}));
	}
	_refresh() {
		this._request ||= (this._running = !0, la.call(window, () => {
			this._update(), this._request = null, this._running && this._refresh();
		}));
	}
	_update(e = Date.now()) {
		let t = 0;
		this._charts.forEach((n, r) => {
			if (!n.running || !n.items.length) return;
			let i = n.items, a = i.length - 1, o = !1, s;
			for (; a >= 0; --a) s = i[a], s._active ? (s._total > n.duration && (n.duration = s._total), s.tick(e), o = !0) : (i[a] = i[i.length - 1], i.pop());
			o && (r.draw(), this._notify(r, n, e, "progress")), i.length || (n.running = !1, this._notify(r, n, e, "complete"), n.initial = !1), t += i.length;
		}), this._lastDate = e, t === 0 && (this._running = !1);
	}
	_getAnims(e) {
		let t = this._charts, n = t.get(e);
		return n || (n = {
			running: !1,
			initial: !0,
			items: [],
			listeners: {
				complete: [],
				progress: []
			}
		}, t.set(e, n)), n;
	}
	listen(e, t, n) {
		this._getAnims(e).listeners[t].push(n);
	}
	add(e, t) {
		t && t.length && this._getAnims(e).items.push(...t);
	}
	has(e) {
		return this._getAnims(e).items.length > 0;
	}
	start(e) {
		let t = this._charts.get(e);
		t && (t.running = !0, t.start = Date.now(), t.duration = t.items.reduce((e, t) => Math.max(e, t._duration), 0), this._refresh());
	}
	running(e) {
		if (!this._running) return !1;
		let t = this._charts.get(e);
		return !(!t || !t.running || !t.items.length);
	}
	stop(e) {
		let t = this._charts.get(e);
		if (!t || !t.items.length) return;
		let n = t.items, r = n.length - 1;
		for (; r >= 0; --r) n[r].cancel();
		t.items = [], this._notify(e, t, Date.now(), "complete");
	}
	remove(e) {
		return this._charts.delete(e);
	}
}(), Co = "transparent", wo = {
	boolean(e, t, n) {
		return n > .5 ? t : e;
	},
	color(e, t, n) {
		let r = Kn(e || Co), i = r.valid && Kn(t || Co);
		return i && i.valid ? i.mix(r, n).hexString() : t;
	},
	number(e, t, n) {
		return e + (t - e) * n;
	}
}, To = class {
	constructor(e, t, n, r) {
		let i = t[n];
		r = Ja([
			e.to,
			r,
			i,
			e.from
		]);
		let a = Ja([
			e.from,
			i,
			r
		]);
		this._active = !0, this._fn = e.fn || wo[e.type || typeof a], this._easing = ca[e.easing] || ca.linear, this._start = Math.floor(Date.now() + (e.delay || 0)), this._duration = this._total = Math.floor(e.duration), this._loop = !!e.loop, this._target = t, this._prop = n, this._from = a, this._to = r, this._promises = void 0;
	}
	active() {
		return this._active;
	}
	update(e, t, n) {
		if (this._active) {
			this._notify(!1);
			let r = this._target[this._prop], i = n - this._start, a = this._duration - i;
			this._start = n, this._duration = Math.floor(Math.max(a, e.duration)), this._total += i, this._loop = !!e.loop, this._to = Ja([
				e.to,
				t,
				r,
				e.from
			]), this._from = Ja([
				e.from,
				r,
				t
			]);
		}
	}
	cancel() {
		this._active && (this.tick(Date.now()), this._active = !1, this._notify(!1));
	}
	tick(e) {
		let t = e - this._start, n = this._duration, r = this._prop, i = this._from, a = this._loop, o = this._to, s;
		this._active = i !== o && (a || t < n), this._active ? t < 0 ? this._target[r] = i : (s = t / n % 2, s = a && s > 1 ? 2 - s : s, s = this._easing(Math.min(1, Math.max(0, s))), this._target[r] = this._fn(i, o, s)) : (this._target[r] = o, this._notify(!0));
	}
	wait() {
		let e = this._promises ||= [];
		return new Promise((t, n) => {
			e.push({
				res: t,
				rej: n
			});
		});
	}
	_notify(e) {
		let t = e ? "res" : "rej", n = this._promises || [];
		for (let e = 0; e < n.length; e++) n[e][t]();
	}
}, Eo = class {
	constructor(e, t) {
		this._chart = e, this._properties = /* @__PURE__ */ new Map(), this.configure(t);
	}
	configure(e) {
		if (!L(e)) return;
		let t = Object.keys(J.animation), n = this._properties;
		Object.getOwnPropertyNames(e).forEach((r) => {
			let i = e[r];
			if (!L(i)) return;
			let a = {};
			for (let e of t) a[e] = i[e];
			(I(i.properties) && i.properties || [r]).forEach((e) => {
				e !== r && n.has(e) || n.set(e, a);
			});
		});
	}
	_animateOptions(e, t) {
		let n = t.options, r = Ao(e, n);
		if (!r) return [];
		let i = this._createAnimations(r, n);
		return n.$shared && ko(e.options.$animations, n).then(() => {
			e.options = n;
		}, () => {}), i;
	}
	_createAnimations(e, t) {
		let n = this._properties, r = [], i = e.$animations ||= {}, a = Object.keys(t), o = Date.now(), s;
		for (s = a.length - 1; s >= 0; --s) {
			let c = a[s];
			if (c.charAt(0) === "$") continue;
			if (c === "options") {
				r.push(...this._animateOptions(e, t));
				continue;
			}
			let l = t[c], u = i[c], d = n.get(c);
			if (u) {
				if (d && u.active()) {
					u.update(d, l, o);
					continue;
				}
				u.cancel();
			}
			!d || !d.duration ? e[c] = l : (i[c] = u = new To(d, e, c, l), r.push(u));
		}
		return r;
	}
	update(e, t) {
		if (this._properties.size === 0) {
			Object.assign(e, t);
			return;
		}
		let n = this._createAnimations(e, t);
		if (n.length) return So.add(this._chart, n), !0;
	}
};
function Do(e, t, n) {
	return e.isScriptable(t) && ur(n) || e.isIndexable(t) && I(n);
}
function Oo(e) {
	let t = pi(e), n = e.animations;
	if (Do(t, "animations", n)) return !0;
	if (!L(n)) return !1;
	let r = pi(n, t), i = [...Object.keys(J.animation), "properties"];
	for (let e of Object.getOwnPropertyNames(n)) {
		let t = n[e];
		if (Do(r, e, t)) return !0;
		if (!L(t)) continue;
		let a = pi(t, r);
		for (let e of i) if (Do(a, e, t[e])) return !0;
	}
	return !1;
}
function ko(e, t) {
	let n = [], r = Object.keys(t);
	for (let t = 0; t < r.length; t++) {
		let i = e[r[t]];
		i && i.active() && n.push(i.wait());
	}
	return Promise.all(n);
}
function Ao(e, t) {
	if (!t) return;
	let n = e.options;
	if (!n) e.options = t;
	else return n.$shared && (e.options = n = Object.assign({}, n, {
		$shared: !1,
		$animations: {}
	})), n;
}
function jo(e, t) {
	let n = e && e.options || {}, r = n.reverse, i = n.min === void 0 ? t : 0, a = n.max === void 0 ? t : 0;
	return {
		start: r ? a : i,
		end: r ? i : a
	};
}
function Mo(e, t, n) {
	if (n === !1) return !1;
	let r = jo(e, n), i = jo(t, n);
	return {
		top: i.end,
		right: r.end,
		bottom: i.start,
		left: r.start
	};
}
function No(e) {
	let t, n, r, i;
	return L(e) ? (t = e.top, n = e.right, r = e.bottom, i = e.left) : t = n = r = i = e, {
		top: t,
		right: n,
		bottom: r,
		left: i,
		disabled: e === !1
	};
}
function Po(e, t) {
	let n = [], r = e._getSortedDatasetMetas(t), i, a;
	for (i = 0, a = r.length; i < a; ++i) n.push(r[i].index);
	return n;
}
function Fo(e, t, n, r = {}) {
	let i = e.keys, a = r.mode === "single", o, s, c, l;
	if (t === null) return;
	let u = !1;
	for (o = 0, s = i.length; o < s; ++o) {
		if (c = +i[o], c === n) {
			if (u = !0, r.all) continue;
			break;
		}
		l = e.values[c], R(l) && (a || t === 0 || Sr(t) === Sr(l)) && (t += l);
	}
	return !u && !r.all ? 0 : t;
}
function Io(e, t) {
	let { iScale: n, vScale: r } = t, i = n.axis === "x" ? "x" : "y", a = r.axis === "x" ? "x" : "y", o = Object.keys(e), s = Array(o.length), c, l, u;
	for (c = 0, l = o.length; c < l; ++c) u = o[c], s[c] = {
		[i]: u,
		[a]: e[u]
	};
	return s;
}
function Lo(e, t) {
	let n = e && e.options.stacked;
	return n || n === void 0 && t.stack !== void 0;
}
function Ro(e, t, n) {
	return `${e.id}.${t.id}.${n.stack || n.type}`;
}
function zo(e) {
	let { min: t, max: n, minDefined: r, maxDefined: i } = e.getUserBounds();
	return {
		min: r ? t : -1e400,
		max: i ? n : 1e400
	};
}
function Bo(e, t, n) {
	let r = e[t] || (e[t] = {});
	return r[n] || (r[n] = {});
}
function Vo(e, t, n, r) {
	for (let i of t.getMatchingVisibleMetas(r).reverse()) {
		let t = e[i.index];
		if (n && t > 0 || !n && t < 0) return i.index;
	}
	return null;
}
function Ho(e, t) {
	let { chart: n, _cachedMeta: r } = e, i = n._stacks ||= {}, { iScale: a, vScale: o, index: s } = r, c = a.axis, l = o.axis, u = Ro(a, o, r), d = t.length, f;
	for (let e = 0; e < d; ++e) {
		let n = t[e], { [c]: a, [l]: d } = n, p = n._stacks ||= {};
		f = p[l] = Bo(i, u, a), f[s] = d, f._top = Vo(f, o, !0, r.type), f._bottom = Vo(f, o, !1, r.type);
		let m = f._visualValues || (f._visualValues = {});
		m[s] = d;
	}
}
function Uo(e, t) {
	let n = e.scales;
	return Object.keys(n).filter((e) => n[e].axis === t).shift();
}
function Wo(e, t) {
	return Xa(e, {
		active: !1,
		dataset: void 0,
		datasetIndex: t,
		index: t,
		mode: "default",
		type: "dataset"
	});
}
function Go(e, t, n) {
	return Xa(e, {
		active: !1,
		dataIndex: t,
		parsed: void 0,
		raw: void 0,
		element: n,
		index: t,
		mode: "default",
		type: "data"
	});
}
function Ko(e, t) {
	let n = e.controller.index, r = e.vScale && e.vScale.axis;
	if (r) {
		t ||= e._parsed;
		for (let e = 0, i = t.length; e < i; ++e) {
			let i = t[e];
			i && qo(i._stacks, r, n);
		}
	}
}
function qo(e, t, n) {
	e && e[t] !== void 0 && e[t][n] !== void 0 && (delete e[t][n], e[t]._visualValues !== void 0 && e[t]._visualValues[n] !== void 0 && delete e[t]._visualValues[n]);
}
function Jo(e, t, n) {
	return e[n] === null || t && e[n] < t[n];
}
var Yo = (e) => e === "reset" || e === "none", Xo = (e, t) => t ? e : Object.assign({}, e), Zo = (e, t, n) => e && !t.hidden && t._stacked && {
	keys: Po(n, !0),
	values: null
}, Qo = class {
	static defaults = {};
	static datasetElementType = null;
	static dataElementType = null;
	constructor(e, t) {
		this.chart = e, this._ctx = e.ctx, this.index = t, this._cachedDataOpts = {}, this._cachedMeta = this.getMeta(), this._type = this._cachedMeta.type, this.options = void 0, this._parsing = !1, this._data = void 0, this._objectData = void 0, this._sharedOptions = void 0, this._drawStart = void 0, this._drawCount = void 0, this.enableOptionSharing = !1, this.supportsDecimation = !1, this.$context = void 0, this._syncList = [], this.datasetElementType = new.target.datasetElementType, this.dataElementType = new.target.dataElementType, this.initialize();
	}
	initialize() {
		let e = this._cachedMeta;
		this.configure(), this.linkScales(), e._stacked = Lo(e.vScale, e), this.addElements(), this.options.fill && !this.chart.isPluginEnabled("filler") && console.warn("Tried to use the 'fill' option without the 'Filler' plugin enabled. Please import and register the 'Filler' plugin and make sure it is not disabled in the options");
	}
	updateIndex(e) {
		this.index !== e && Ko(this._cachedMeta), this.index = e;
	}
	linkScales() {
		let e = this.chart, t = this._cachedMeta, n = this.getDataset(), r = (e, t, n, r) => e === "x" ? t : e === "r" ? r : n, i = t.xAxisID = B(n.xAxisID, Uo(e, "x")), a = t.yAxisID = B(n.yAxisID, Uo(e, "y")), o = t.rAxisID = B(n.rAxisID, Uo(e, "r")), s = t.indexAxis, c = t.iAxisID = r(s, i, a, o), l = t.vAxisID = r(s, a, i, o);
		t.xScale = this.getScaleForId(i), t.yScale = this.getScaleForId(a), t.rScale = this.getScaleForId(o), t.iScale = this.getScaleForId(c), t.vScale = this.getScaleForId(l);
	}
	getDataset() {
		return this.chart.data.datasets[this.index];
	}
	getMeta() {
		return this.chart.getDatasetMeta(this.index);
	}
	getScaleForId(e) {
		return this.chart.scales[e];
	}
	_getOtherScale(e) {
		let t = this._cachedMeta;
		return e === t.iScale ? t.vScale : t.iScale;
	}
	reset() {
		this._update("reset");
	}
	_destroy() {
		let e = this._cachedMeta;
		this._data && li(this._data, this), e._stacked && Ko(e);
	}
	_dataCheck() {
		let e = this.getDataset(), t = e.data ||= [], n = this._data;
		if (L(t)) {
			let e = this._cachedMeta;
			this._data = Io(t, e);
		} else if (n !== t) {
			if (n) {
				li(n, this);
				let e = this._cachedMeta;
				Ko(e), e._parsed = [];
			}
			t && Object.isExtensible(t) && ci(t, this), this._syncList = [], this._data = t;
		}
	}
	addElements() {
		let e = this._cachedMeta;
		this._dataCheck(), this.datasetElementType && (e.dataset = new this.datasetElementType());
	}
	buildOrUpdateElements(e) {
		let t = this._cachedMeta, n = this.getDataset(), r = !1;
		this._dataCheck();
		let i = t._stacked;
		t._stacked = Lo(t.vScale, t), t.stack !== n.stack && (r = !0, Ko(t), t.stack = n.stack), this._resyncElements(e), (r || i !== t._stacked) && (Ho(this, t._parsed), t._stacked = Lo(t.vScale, t));
	}
	configure() {
		let e = this.chart.config, t = e.datasetScopeKeys(this._type), n = e.getOptionScopes(this.getDataset(), t, !0);
		this.options = e.createResolver(n, this.getContext()), this._parsing = this.options.parsing, this._cachedDataOpts = {};
	}
	parse(e, t) {
		let { _cachedMeta: n, _data: r } = this, { iScale: i, _stacked: a } = n, o = i.axis, s = e === 0 && t === r.length || n._sorted, c = e > 0 && n._parsed[e - 1], l, u, d;
		if (this._parsing === !1) n._parsed = r, n._sorted = !0, d = r;
		else {
			d = I(r[e]) ? this.parseArrayData(n, r, e, t) : L(r[e]) ? this.parseObjectData(n, r, e, t) : this.parsePrimitiveData(n, r, e, t);
			let i = n._parsed;
			for (i.length < e + t && (i.length = e + t), l = 0; l < t; ++l) i[l + e] = u = d[l], s && (Jo(u, c, o) && (s = !1), c = u);
			n._sorted = s;
		}
		a && Ho(this, d);
	}
	parsePrimitiveData(e, t, n, r) {
		let { iScale: i, vScale: a } = e, o = i.axis, s = a.axis, c = i.getLabels(), l = i === a, u = Array(r), d, f, p;
		for (d = 0, f = r; d < f; ++d) p = d + n, u[d] = {
			[o]: l || i.parse(c[p], p),
			[s]: a.parse(t[p], p)
		};
		return u;
	}
	parseArrayData(e, t, n, r) {
		let { xScale: i, yScale: a } = e, o = Array(r), s, c, l, u;
		for (s = 0, c = r; s < c; ++s) l = s + n, u = t[l], o[s] = {
			x: i.parse(u[0], l),
			y: a.parse(u[1], l)
		};
		return o;
	}
	parseObjectData(e, t, n, r) {
		let { xScale: i, yScale: a } = e, { xAxisKey: o = "x", yAxisKey: s = "y" } = this._parsing, c = Array(r), l, u, d, f;
		for (l = 0, u = r; l < u; ++l) d = l + n, f = t[d], c[l] = {
			x: i.parse(sr(f, o), d),
			y: a.parse(sr(f, s), d)
		};
		return c;
	}
	getParsed(e) {
		return this._cachedMeta._parsed[e];
	}
	getDataElement(e) {
		return this._cachedMeta.data[e];
	}
	applyStack(e, t, n) {
		let r = this.chart, i = this._cachedMeta, a = t[e.axis];
		return Fo({
			keys: Po(r, !0),
			values: t._stacks[e.axis]._visualValues
		}, a, i.index, { mode: n });
	}
	updateRangeFromParsed(e, t, n, r) {
		let i = n[t.axis], a = i === null ? NaN : i, o = r && n._stacks[t.axis];
		r && o && (r.values = o, a = Fo(r, i, this._cachedMeta.index)), e.min = Math.min(e.min, a), e.max = Math.max(e.max, a);
	}
	getMinMax(e, t) {
		let n = this._cachedMeta, r = n._parsed, i = n._sorted && e === n.iScale, a = r.length, o = this._getOtherScale(e), s = Zo(t, n, this.chart), c = {
			min: 1e400,
			max: -1e400
		}, { min: l, max: u } = zo(o), d, f;
		function p() {
			f = r[d];
			let t = f[o.axis];
			return !R(f[e.axis]) || l > t || u < t;
		}
		for (d = 0; d < a && !(!p() && (this.updateRangeFromParsed(c, e, f, s), i)); ++d);
		if (i) {
			for (d = a - 1; d >= 0; --d) if (!p()) {
				this.updateRangeFromParsed(c, e, f, s);
				break;
			}
		}
		return c;
	}
	getAllParsedValues(e) {
		let t = this._cachedMeta._parsed, n = [], r, i, a;
		for (r = 0, i = t.length; r < i; ++r) a = t[r][e.axis], R(a) && n.push(a);
		return n;
	}
	getMaxOverflow() {
		return !1;
	}
	getLabelAndValue(e) {
		let t = this._cachedMeta, n = t.iScale, r = t.vScale, i = this.getParsed(e);
		return {
			label: n ? "" + n.getLabelForValue(i[n.axis]) : "",
			value: r ? "" + r.getLabelForValue(i[r.axis]) : ""
		};
	}
	_update(e) {
		let t = this._cachedMeta;
		this.update(e || "default"), t._clip = No(B(this.options.clip, Mo(t.xScale, t.yScale, this.getMaxOverflow())));
	}
	update(e) {}
	draw() {
		let e = this._ctx, t = this.chart, n = this._cachedMeta, r = n.data || [], i = t.chartArea, a = [], o = this._drawStart || 0, s = this._drawCount || r.length - o, c = this.options.drawActiveElementsOnTop, l;
		for (n.dataset && n.dataset.draw(e, i, o, s), l = o; l < o + s; ++l) {
			let t = r[l];
			t.hidden || (t.active && c ? a.push(t) : t.draw(e, i));
		}
		for (l = 0; l < a.length; ++l) a[l].draw(e, i);
	}
	_isDataVisible(e) {
		let t = this._cachedMeta.data[e];
		return !(t && t.hidden);
	}
	getStyle(e, t) {
		let n = t ? "active" : "default";
		return e === void 0 && this._cachedMeta.dataset ? this.resolveDatasetElementOptions(n) : this.resolveDataElementOptions(e || 0, n);
	}
	getContext(e, t, n) {
		let r = this.getDataset(), i;
		if (e >= 0 && e < this._cachedMeta.data.length) {
			let t = this._cachedMeta.data[e];
			i = t.$context ||= Go(this.getContext(), e, t), i.parsed = this.getParsed(e), i.raw = r.data[e], i.index = i.dataIndex = e;
		} else i = this.$context ||= Wo(this.chart.getContext(), this.index), i.dataset = r, i.index = i.datasetIndex = this.index;
		return i.active = !!t, i.mode = n, i;
	}
	resolveDatasetElementOptions(e) {
		return this._resolveElementOptions(this.datasetElementType.id, e);
	}
	resolveDataElementOptions(e, t) {
		return this._resolveElementOptions(this.dataElementType.id, t, e);
	}
	_resolveElementOptions(e, t = "default", n) {
		let r = t === "active", i = this._cachedDataOpts, a = e + "-" + t, o = i[a], s = this.enableOptionSharing && lr(n);
		if (o) return Xo(o, s);
		let c = this.chart.config, l = c.datasetElementScopeKeys(this._type, e), u = r ? [
			`${e}Hover`,
			"hover",
			e,
			""
		] : [e, ""], d = c.getOptionScopes(this.getDataset(), l), f = Object.keys(J.elements[e]), p = c.resolveNamedOptions(d, f, () => this.getContext(n, r, t), u);
		return p.$shared && (p.$shared = s, i[a] = Object.freeze(Xo(p, s))), p;
	}
	_resolveAnimations(e, t, n) {
		let r = this.chart, i = this._cachedDataOpts, a = `animation-${t}`, o = i[a];
		if (o) return o;
		let s, c = !0;
		if (r.options.animation !== !1) {
			let r = this.chart.config, l = r.datasetAnimationScopeKeys(this._type, t), u = r.getOptionScopes(this.getDataset(), l);
			s = r.createResolver(u), (o === !1 || Oo(s)) && (c = !1, i[a] = !1, s = r.createResolver(u, this.getContext(e, n, t)));
		}
		let l = new Eo(r, s && s.animations);
		return c && (i[a] = Object.freeze(l)), l;
	}
	getSharedOptions(e) {
		if (e.$shared) return this._sharedOptions ||= Object.assign({}, e);
	}
	includeOptions(e, t) {
		return !t || Yo(e) || this.chart._animationsDisabled;
	}
	_getSharedOptions(e, t) {
		let n = this.resolveDataElementOptions(e, t), r = this._sharedOptions, i = this.getSharedOptions(n), a = this.includeOptions(t, i) || i !== r;
		return this.updateSharedOptions(i, t, n), {
			sharedOptions: i,
			includeOptions: a
		};
	}
	updateElement(e, t, n, r) {
		Yo(r) ? Object.assign(e, n) : this._resolveAnimations(t, r).update(e, n);
	}
	updateSharedOptions(e, t, n) {
		e && !Yo(t) && this._resolveAnimations(void 0, t).update(e, n);
	}
	_setStyle(e, t, n, r) {
		e.active = r;
		let i = this.getStyle(t, r);
		this._resolveAnimations(t, n, r).update(e, { options: !r && this.getSharedOptions(i) || i });
	}
	_clearHoverStyle(e, t) {
		if (e.active = !1, t >= this._cachedMeta.data.length) return;
		let n = this.getSharedOptions(this.getStyle(t, !1));
		n && (e.options = n);
	}
	removeHoverStyle(e, t, n) {
		this._setStyle(e, n, "active", !1);
	}
	setHoverStyle(e, t, n) {
		this._setStyle(e, n, "active", !0);
	}
	_removeDatasetHoverStyle() {
		let e = this._cachedMeta.dataset;
		e && this._setStyle(e, void 0, "active", !1);
	}
	_setDatasetHoverStyle() {
		let e = this._cachedMeta.dataset;
		e && this._setStyle(e, void 0, "active", !0);
	}
	_resyncElements(e) {
		let t = this._data, n = this._cachedMeta.data, r = this._newElements = [];
		for (let [e, t, n] of this._syncList) this[e](t, n);
		this._syncList = [], this._newElements = void 0;
		let i = n.length, a = t.length, o = Math.min(a, i);
		o && this.parse(0, o), a > i ? this._insertElements(i, a - i, e) : a < i && this._removeElements(a, i - a), this._resetElements(r);
	}
	_resetElements(e) {
		if (!e.length) return;
		let t = this._cachedMeta.data, n = new Set(e), r = -1;
		for (let e = 0; e <= t.length; e++) {
			let i = e < t.length && n.has(t[e]);
			i && r < 0 ? r = e : !i && r >= 0 && (this.updateElements(t, r, e - r, "reset"), r = -1);
		}
	}
	_insertElements(e, t, n = !0) {
		let r = this._cachedMeta, i = r.data, a = e + t, o, s = (e) => {
			for (e.length += t, o = e.length - 1; o >= a; o--) e[o] = e[o - t];
		};
		for (s(i), o = e; o < a; ++o) i[o] = new this.dataElementType();
		this._parsing && s(r._parsed), this._newElements ? this._newElements.push(...i.slice(e, a)) : (this.parse(e, t), n && this.updateElements(i, e, t, "reset"));
	}
	updateElements(e, t, n, r) {}
	_removeElements(e, t) {
		let n = this._cachedMeta;
		if (this._parsing) {
			let r = n._parsed.splice(e, t);
			n._stacked && Ko(n, r);
		}
		n.data.splice(e, t);
	}
	_sync(e) {
		if (this._parsing) this._syncList.push(e);
		else {
			let [t, n, r] = e;
			this[t](n, r);
		}
		this.chart._dataChanges.push([this.index, ...e]);
	}
	_onDataPush() {
		let e = arguments.length;
		this._sync([
			"_insertElements",
			this.getDataset().data.length - e,
			e
		]);
	}
	_onDataPop() {
		this._sync([
			"_removeElements",
			this.getDataset().data.length,
			1
		]);
	}
	_onDataShift() {
		this._sync([
			"_removeElements",
			0,
			1
		]);
	}
	_onDataSplice(e, t) {
		t && this._sync([
			"_removeElements",
			e,
			t
		]);
		let n = arguments.length - 2;
		n > 0 && this._sync([
			"_insertElements",
			e,
			n
		]);
	}
	_onDataUnshift() {
		this._sync([
			"_insertElements",
			0,
			arguments.length
		]);
	}
};
function $o(e, t) {
	if (!e._cache.$bar) {
		let n = e.getMatchingVisibleMetas(t), r = [];
		for (let t = 0, i = n.length; t < i; t++) r = r.concat(n[t].controller.getAllParsedValues(e));
		e._cache.$bar = ui(r.sort((e, t) => e - t));
	}
	return e._cache.$bar;
}
function es(e, t, n, r) {
	let i = t.axis + "AxisID", a = e._getSortedDatasetMetas().filter((e) => e[i] === t.id && e.type === n && e.controller.options.grouped);
	if (t.options.stacked === !1) return a.filter((e) => e.visible);
	if (a.every((e) => e.visible)) return a;
	let o = new Set(a.filter((e) => e.visible && r(e)).map((e) => e.stack));
	return a.filter((e) => e.visible || e.stack !== void 0 && o.has(e.stack));
}
function ts(e, t, n, r) {
	let i = e._parsed;
	if (!e._sorted) return i.find((e) => e[t] === n);
	let a = i[r], o = r === 0 || i[r - 1] && i[r - 1][t] !== n;
	if (a && a[t] === n && o) return a;
	let { lo: s, hi: c } = ri(i, t, n);
	for (let e of [i[s], i[c]]) if (e && e[t] === n) return e;
}
function ns(e) {
	let t = e.iScale, n = $o(t, e.type), r = t._length, i, a, o, s, c = () => {
		o !== 32767 && o !== -32768 && (lr(s) && (r = Math.min(r, Math.abs(o - s) || r)), s = o);
	};
	for (i = 0, a = n.length; i < a; ++i) o = t.getPixelForValue(n[i]), c();
	for (s = void 0, i = 0, a = t.ticks.length; i < a; ++i) o = t.getPixelForTick(i), c();
	return r;
}
function rs(e, t, n, r) {
	let i = n.barThickness, a, o;
	return F(i) ? (a = t.min * n.categoryPercentage, o = n.barPercentage) : (a = i * r, o = 1), {
		chunk: a / r,
		ratio: o,
		start: t.pixels[e] - a / 2
	};
}
function is(e, t, n, r) {
	let i = t.pixels, a = i[e], o = e > 0 ? i[e - 1] : null, s = e < i.length - 1 ? i[e + 1] : null, c = n.categoryPercentage;
	o === null && (o = a - (s === null ? t.end - t.start : s - a)), s === null && (s = a + a - o);
	let l = a - (a - Math.min(o, s)) / 2 * c;
	return {
		chunk: Math.abs(s - o) / 2 * c / r,
		ratio: n.barPercentage,
		start: l
	};
}
function as(e, t, n, r) {
	let i = n.parse(e[0], r), a = n.parse(e[1], r), o = Math.min(i, a), s = Math.max(i, a), c = o, l = s;
	Math.abs(o) > Math.abs(s) && (c = s, l = o), t[n.axis] = l, t._custom = {
		barStart: c,
		barEnd: l,
		start: i,
		end: a,
		min: o,
		max: s
	};
}
function os(e, t, n, r) {
	return I(e) ? as(e, t, n, r) : t[n.axis] = n.parse(e, r), t;
}
function ss(e, t, n, r) {
	let i = e.iScale, a = e.vScale, o = i.getLabels(), s = i === a, c = [], l, u, d, f;
	for (l = n, u = n + r; l < u; ++l) f = t[l], d = {}, d[i.axis] = s || i.parse(o[l], l), c.push(os(f, d, a, l));
	return c;
}
function cs(e) {
	return e && e.barStart !== void 0 && e.barEnd !== void 0;
}
function ls(e, t, n) {
	return e === 0 ? (t.isHorizontal() ? 1 : -1) * (t.min >= n ? 1 : -1) : Sr(e);
}
function us(e) {
	let t, n, r, i, a;
	return e.horizontal ? (t = e.base > e.x, n = "left", r = "right") : (t = e.base < e.y, n = "bottom", r = "top"), t ? (i = "end", a = "start") : (i = "start", a = "end"), {
		start: n,
		end: r,
		reverse: t,
		top: i,
		bottom: a
	};
}
function ds(e, t, n, r) {
	let i = t.borderSkipped, a = {};
	if (!i) {
		e.borderSkipped = a;
		return;
	}
	if (i === !0) {
		e.borderSkipped = {
			top: !0,
			right: !0,
			bottom: !0,
			left: !0
		};
		return;
	}
	let { start: o, end: s, reverse: c, top: l, bottom: u } = us(e);
	i === "middle" && n && (e.enableBorderRadius = !0, (n._top || 0) === r ? i = l : (n._bottom || 0) === r ? i = u : (a[fs(u, o, s, c)] = !0, i = l)), a[fs(i, o, s, c)] = !0, e.borderSkipped = a;
}
function fs(e, t, n, r) {
	return r ? (e = ps(e, t, n), e = ms(e, n, t)) : e = ms(e, t, n), e;
}
function ps(e, t, n) {
	return e === t ? n : e === n ? t : e;
}
function ms(e, t, n) {
	return e === "start" ? t : e === "end" ? n : e;
}
function hs(e, { inflateAmount: t }, n) {
	e.inflateAmount = t === "auto" ? n === 1 ? .33 : 0 : t;
}
var gs = class extends Qo {
	static id = "bar";
	static defaults = {
		datasetElementType: !1,
		dataElementType: "bar",
		categoryPercentage: .8,
		barPercentage: .9,
		grouped: !0,
		animations: { numbers: {
			type: "number",
			properties: [
				"x",
				"y",
				"base",
				"width",
				"height"
			]
		} }
	};
	static overrides = { scales: {
		_index_: {
			type: "category",
			offset: !0,
			grid: { offset: !0 }
		},
		_value_: {
			type: "linear",
			beginAtZero: !0
		}
	} };
	parsePrimitiveData(e, t, n, r) {
		return ss(e, t, n, r);
	}
	parseArrayData(e, t, n, r) {
		return ss(e, t, n, r);
	}
	parseObjectData(e, t, n, r) {
		let { iScale: i, vScale: a } = e, { xAxisKey: o = "x", yAxisKey: s = "y" } = this._parsing, c = i.axis === "x" ? o : s, l = a.axis === "x" ? o : s, u = [], d, f, p, m;
		for (d = n, f = n + r; d < f; ++d) m = t[d], p = {}, p[i.axis] = i.parse(sr(m, c), d), u.push(os(sr(m, l), p, a, d));
		return u;
	}
	updateRangeFromParsed(e, t, n, r) {
		super.updateRangeFromParsed(e, t, n, r);
		let i = n._custom;
		i && t === this._cachedMeta.vScale && (e.min = Math.min(e.min, i.min), e.max = Math.max(e.max, i.max));
	}
	getMaxOverflow() {
		return 0;
	}
	getLabelAndValue(e) {
		let { iScale: t, vScale: n } = this._cachedMeta, r = this.getParsed(e), i = r._custom, a = cs(i) ? "[" + i.start + ", " + i.end + "]" : "" + n.getLabelForValue(r[n.axis]);
		return {
			label: "" + t.getLabelForValue(r[t.axis]),
			value: a
		};
	}
	_isDataVisible(e) {
		return this.chart.getDataVisibility(e) && super._isDataVisible(e);
	}
	initialize() {
		this.enableOptionSharing = !0, super.initialize();
		let e = this._cachedMeta;
		e.stack = this.getDataset().stack;
	}
	update(e) {
		let t = this._cachedMeta;
		this.updateElements(t.data, 0, t.data.length, e);
	}
	updateElements(e, t, n, r) {
		let i = r === "reset", { index: a, _cachedMeta: { vScale: o } } = this, s = o.getBasePixel(), c = o.isHorizontal(), l = this._getRuler(), { sharedOptions: u, includeOptions: d } = this._getSharedOptions(t, r);
		for (let f = t; f < t + n; f++) {
			let t = this.getParsed(f), n = i || F(t[o.axis]) ? {
				base: s,
				head: s
			} : this._calculateBarValuePixels(f), p = this._calculateBarIndexPixels(f, l), m = (t._stacks || {})[o.axis], h = {
				horizontal: c,
				base: n.base,
				enableBorderRadius: !m || cs(t._custom) || a === m._top || a === m._bottom,
				x: c ? n.head : p.center,
				y: c ? p.center : n.head,
				height: c ? p.size : Math.abs(n.size),
				width: c ? Math.abs(n.size) : p.size
			};
			d && (h.options = u || this.resolveDataElementOptions(f, e[f].active ? "active" : r));
			let g = h.options || e[f].options;
			ds(h, g, m, a), hs(h, g, l.ratio), this.updateElement(e[f], f, h, r);
		}
	}
	_getStacks(e, t) {
		let { iScale: n } = this._cachedMeta, r = n.options.stacked, i = [], a = this._cachedMeta.controller.getParsed(t), o = a && a[n.axis], s = (e) => {
			let r = ts(e, n.axis, o, t), i = r && r[e.vScale.axis];
			if (F(i) || isNaN(i)) return !0;
		}, c = es(this.chart, n, this._type, (e) => t === void 0 || !s(e));
		for (let n of c) if (!(t !== void 0 && s(n)) && ((r === !1 || i.indexOf(n.stack) === -1 || r === void 0 && n.stack === void 0) && i.push(n.stack), n.index === e)) break;
		return i.length || i.push(void 0), i;
	}
	_getStackCount(e) {
		return this._getStacks(void 0, e).length;
	}
	_getAxisCount() {
		return this._getAxis().length;
	}
	getFirstScaleIdForIndexAxis() {
		let e = this.chart.scales, t = this.chart.options.indexAxis;
		return Object.keys(e).filter((n) => e[n].axis === t).shift();
	}
	_getAxis() {
		let e = {}, t = this.getFirstScaleIdForIndexAxis(), n = this.chart.config.type;
		for (let r of this.chart.data.datasets) (r.type || n) === this._type && (e[B(this.chart.options.indexAxis === "x" ? r.xAxisID : r.yAxisID, t)] = !0);
		return Object.keys(e);
	}
	_getStackIndex(e, t, n) {
		let r = this._getStacks(e, n), i = t === void 0 ? -1 : r.indexOf(t);
		return i === -1 ? r.length - 1 : i;
	}
	_getRuler() {
		let e = this.options, t = this._cachedMeta, n = t.iScale, r = [], i, a;
		for (i = 0, a = t.data.length; i < a; ++i) r.push(n.getPixelForValue(this.getParsed(i)[n.axis], i));
		let o = e.barThickness;
		return {
			min: o || ns(t),
			pixels: r,
			start: n._startPixel,
			end: n._endPixel,
			stackCount: this._getStackCount(),
			scale: n,
			grouped: e.grouped,
			ratio: o ? 1 : e.categoryPercentage * e.barPercentage
		};
	}
	_resolveBase(e) {
		let t = this._cachedDataOpts;
		if (t.$base) return t.$base.base;
		let n = this.chart.config, r = n.getOptionScopes(this.getDataset(), n.datasetScopeKeys(this._type)), i = n.resolveNamedOptions(r, ["base"], () => this.getContext(e));
		return i.$shared && (t.$base = i), i.base;
	}
	_calculateBarValuePixels(e) {
		let { _cachedMeta: { vScale: t, _stacked: n, index: r }, options: { minBarLength: i } } = this, a = this._resolveBase(e), o = a || 0, s = this.getParsed(e), c = s._custom, l = cs(c), u = s[t.axis], d = 0, f = n ? this.applyStack(t, s, n) : u, p, m;
		f !== u && (d = f - u, f = u), l && (u = c.barStart, f = c.barEnd - c.barStart, u !== 0 && Sr(u) !== Sr(c.barEnd) && (d = 0), d += u);
		let h = !F(a) && !l ? a : d, g = t.getPixelForValue(h);
		if (p = this.chart.getDataVisibility(e) ? t.getPixelForValue(d + f) : g, m = p - g, Math.abs(m) < i) {
			m = ls(m, t, o) * i, u === o && (g -= m / 2);
			let e = t.getPixelForDecimal(0), a = t.getPixelForDecimal(1);
			g = Math.max(Math.min(g, Math.max(e, a)), Math.min(e, a)), p = g + m, n && !l && (s._stacks[t.axis]._visualValues[r] = t.getValueForPixel(p) - t.getValueForPixel(g));
		}
		if (g === t.getPixelForValue(o)) {
			let e = Sr(m) * t.getLineWidthForValue(o) / 2;
			g += e, m -= e;
		}
		return {
			size: m,
			base: g,
			head: p
		};
	}
	_calculateBarIndexPixels(e, t) {
		let n = t.scale, r = this.options, i = r.skipNull, a = B(r.maxBarThickness, 1e400), o, s, c = this._getAxisCount();
		if (t.grouped) {
			let n = i ? this._getStackCount(e) : t.stackCount, l = r.barThickness === "flex" ? is(e, t, r, n * c) : rs(e, t, r, n * c), u = this.chart.options.indexAxis === "x" ? this.getDataset().xAxisID : this.getDataset().yAxisID, d = this._getAxis().indexOf(B(u, this.getFirstScaleIdForIndexAxis())), f = this._getStackIndex(this.index, this._cachedMeta.stack, i ? e : void 0) + d;
			o = l.start + l.chunk * f + l.chunk / 2, s = Math.min(a, l.chunk * l.ratio);
		} else o = n.getPixelForValue(this.getParsed(e)[n.axis], e), s = Math.min(a, t.min * t.ratio);
		return {
			base: o - s / 2,
			head: o + s / 2,
			center: o,
			size: s
		};
	}
	draw() {
		let e = this._cachedMeta, t = e.vScale, n = e.data, r = n.length, i = 0;
		for (; i < r; ++i) this.getParsed(i)[t.axis] !== null && !n[i].hidden && n[i].draw(this._ctx);
	}
}, _s = class extends Qo {
	static id = "line";
	static defaults = {
		datasetElementType: "line",
		dataElementType: "point",
		showLine: !0,
		spanGaps: !1
	};
	static overrides = { scales: {
		_index_: { type: "category" },
		_value_: { type: "linear" }
	} };
	initialize() {
		this.enableOptionSharing = !0, this.supportsDecimation = !0, super.initialize();
	}
	update(e) {
		let t = this._cachedMeta, { dataset: n, data: r = [], _dataset: i } = t, a = this.chart._animationsDisabled, { start: o, count: s } = ma(t, r, a);
		this._drawStart = o, this._drawCount = s, ha(t) && (o = 0, s = r.length), n._chart = this.chart, n._datasetIndex = this.index, n._decimated = !!i._decimated, n.points = r;
		let c = this.resolveDatasetElementOptions(e);
		this.options.showLine || (c.borderWidth = 0), c.segment = this.options.segment, this.updateElement(n, void 0, {
			animated: !a,
			options: c
		}, e), this.updateElements(r, o, s, e);
	}
	updateElements(e, t, n, r) {
		let i = r === "reset", { iScale: a, vScale: o, _stacked: s, _dataset: c } = this._cachedMeta, { sharedOptions: l, includeOptions: u } = this._getSharedOptions(t, r), d = a.axis, f = o.axis, { spanGaps: p, segment: m } = this.options, h = Dr(p) ? p : 1e400, g = this.chart._animationsDisabled || i || r === "none", _ = t + n, v = e.length, y = t > 0 && this.getParsed(t - 1);
		for (let n = 0; n < v; ++n) {
			let p = e[n], v = g ? p : {};
			if (n < t || n >= _) {
				v.skip = !0;
				continue;
			}
			let b = this.getParsed(n), x = F(b[f]), S = v[d] = a.getPixelForValue(b[d], n), C = v[f] = i || x ? o.getBasePixel() : o.getPixelForValue(s ? this.applyStack(o, b, s) : b[f], n);
			v.skip = isNaN(S) || isNaN(C) || x, v.stop = n > 0 && Math.abs(b[d] - y[d]) > h, m && (v.parsed = b, v.raw = c.data[n]), u && (v.options = l || this.resolveDataElementOptions(n, p.active ? "active" : r)), g || this.updateElement(p, n, v, r), y = b;
		}
	}
	getMaxOverflow() {
		let e = this._cachedMeta, t = e.dataset, n = t.options && t.options.borderWidth || 0, r = e.data || [];
		if (!r.length) return n;
		let i = r[0].size(this.resolveDataElementOptions(0)), a = r[r.length - 1].size(this.resolveDataElementOptions(r.length - 1));
		return Math.max(n, i, a) / 2;
	}
	draw() {
		let e = this._cachedMeta;
		e.dataset.updateControlPoints(this.chart.chartArea, e.iScale.axis), super.draw();
	}
};
function vs() {
	throw Error("This method is not implemented: Check that a complete date adapter is provided.");
}
var ys = { _date: class e {
	static override(t) {
		Object.assign(e.prototype, t);
	}
	options;
	constructor(e) {
		this.options = e || {};
	}
	init() {}
	formats() {
		return vs();
	}
	parse() {
		return vs();
	}
	format() {
		return vs();
	}
	add() {
		return vs();
	}
	diff() {
		return vs();
	}
	startOf() {
		return vs();
	}
	endOf() {
		return vs();
	}
} };
function bs(e, t, n) {
	return e._getAreaCenter ? e._getAreaCenter(t, n) : void 0;
}
function xs(e, t, n, r) {
	let { controller: i, data: a, _sorted: o } = e, s = i._cachedMeta.iScale, c = e.dataset && e.dataset.options ? e.dataset.options.spanGaps : null;
	if (s && t === s.axis && t !== "r" && o && a.length) {
		let o = s._reversePixels ? ii : ri;
		if (!r) {
			let r = o(a, t, n);
			if (c) {
				let { vScale: t } = i._cachedMeta, { _parsed: n } = e, a = n.slice(0, r.lo + 1).reverse().findIndex((e) => !F(e[t.axis]));
				r.lo -= Math.max(0, a);
				let o = n.slice(r.hi).findIndex((e) => !F(e[t.axis]));
				r.hi += Math.max(0, o);
			}
			return r;
		}
		if (i._sharedOptions) {
			let e = a[0], r = typeof e.getRange == "function" && e.getRange(t);
			if (r) {
				let e = o(a, t, n - r), i = o(a, t, n + r);
				return {
					lo: e.lo,
					hi: i.hi
				};
			}
		}
	}
	return {
		lo: 0,
		hi: a.length - 1
	};
}
function Ss(e, t, n, r, i) {
	let a = e.getSortedVisibleDatasetMetas(), o = n[t];
	for (let e = 0, n = a.length; e < n; ++e) {
		let { index: n, data: s } = a[e], { lo: c, hi: l } = xs(a[e], t, o, i);
		for (let e = c; e <= l; ++e) {
			let t = s[e];
			t.skip || r(t, n, e);
		}
	}
}
function Cs(e) {
	let t = e.indexOf("x") !== -1, n = e.indexOf("y") !== -1;
	return function(e, r) {
		let i = t ? Math.abs(e.x - r.x) : 0, a = n ? Math.abs(e.y - r.y) : 0;
		return Math.sqrt(i ** 2 + a ** 2);
	};
}
function ws(e, t, n, r, i) {
	let a = [];
	return !i && !e.isPointInArea(t) || Ss(e, n, t, function(n, o, s) {
		if (n.inRange(t.x, t.y, r)) {
			if (!i) {
				let t = bs(n, e.chartArea, r);
				if (!(t === void 0 ? Kr(n, e.chartArea, 0) : t !== null)) return;
			}
			a.push({
				element: n,
				datasetIndex: o,
				index: s
			});
		}
	}, !0), a;
}
function Ts(e, t, n, r) {
	let i = [];
	function a(e, n, a) {
		let { startAngle: o, endAngle: s } = e.getProps(["startAngle", "endAngle"], r), { angle: c } = Nr(e, {
			x: t.x,
			y: t.y
		});
		Ir(c, o, s) && i.push({
			element: e,
			datasetIndex: n,
			index: a
		});
	}
	return Ss(e, n, t, a), i;
}
function Es(e, t, n, r, i, a) {
	let o = [], s = Cs(n), c = 1e400;
	function l(n, o, c) {
		let l = n.inRange(t.x, t.y, i);
		if (r && !l) return;
		let d = bs(n, e.chartArea, i);
		if (d !== void 0) {
			let e = d || (a ? n.getCenterPoint(i) : null);
			e && u(s(t, e), n, o, c);
			return;
		}
		let f = n.getCenterPoint(i);
		(a || e.isPointInArea(f) || l) && u(s(t, f), n, o, c);
	}
	function u(e, t, n, r) {
		e < c ? (o = [{
			element: t,
			datasetIndex: n,
			index: r
		}], c = e) : e === c && o.push({
			element: t,
			datasetIndex: n,
			index: r
		});
	}
	return Ss(e, n, t, l), o;
}
function Ds(e, t, n, r, i, a) {
	return !a && !e.isPointInArea(t) ? [] : n === "r" && !r ? Ts(e, t, n, i) : Es(e, t, n, r, i, a);
}
function Os(e, t, n, r, i) {
	let a = [], o = n === "x" ? "inXRange" : "inYRange", s = !1;
	return Ss(e, n, t, (e, r, c) => {
		e[o] && e[o](t[n], i) && (a.push({
			element: e,
			datasetIndex: r,
			index: c
		}), s ||= e.inRange(t.x, t.y, i));
	}), r && !s ? [] : a;
}
var ks = {
	evaluateInteractionItems: Ss,
	modes: {
		index(e, t, n, r) {
			let i = Zi(t, e), a = n.axis || "x", o = n.includeInvisible || !1, s = n.intersect ? ws(e, i, a, r, o) : Ds(e, i, a, !1, r, o), c = [];
			return s.length ? (e.getSortedVisibleDatasetMetas().forEach((e) => {
				let t = s[0].index, n = e.data[t];
				n && !n.skip && c.push({
					element: n,
					datasetIndex: e.index,
					index: t
				});
			}), c) : [];
		},
		dataset(e, t, n, r) {
			let i = Zi(t, e), a = n.axis || "xy", o = n.includeInvisible || !1, s = n.intersect ? ws(e, i, a, r, o) : Ds(e, i, a, !1, r, o);
			if (s.length > 0) {
				let t = s[0].datasetIndex, n = e.getDatasetMeta(t).data;
				s = [];
				for (let e = 0; e < n.length; ++e) s.push({
					element: n[e],
					datasetIndex: t,
					index: e
				});
			}
			return s;
		},
		point(e, t, n, r) {
			return ws(e, Zi(t, e), n.axis || "xy", r, n.includeInvisible || !1);
		},
		nearest(e, t, n, r) {
			let i = Zi(t, e), a = n.axis || "xy", o = n.includeInvisible || !1;
			return Ds(e, i, a, n.intersect, r, o);
		},
		x(e, t, n, r) {
			return Os(e, Zi(t, e), "x", n.intersect, r);
		},
		y(e, t, n, r) {
			return Os(e, Zi(t, e), "y", n.intersect, r);
		}
	}
}, As = [
	"left",
	"top",
	"right",
	"bottom"
];
function js(e, t) {
	return e.filter((e) => e.pos === t);
}
function Ms(e, t) {
	return e.filter((e) => As.indexOf(e.pos) === -1 && e.box.axis === t);
}
function Ns(e, t) {
	return e.sort((e, n) => {
		let r = t ? n : e, i = t ? e : n;
		return r.weight === i.weight ? r.index - i.index : r.weight - i.weight;
	});
}
function Ps(e) {
	let t = [], n, r, i, a, o, s;
	for (n = 0, r = (e || []).length; n < r; ++n) i = e[n], {position: a, options: {stack: o, stackWeight: s = 1}} = i, t.push({
		index: n,
		box: i,
		pos: a,
		horizontal: i.isHorizontal(),
		weight: i.weight,
		stack: o && a + o,
		stackWeight: s
	});
	return t;
}
function Fs(e) {
	let t = {};
	for (let n of e) {
		let { stack: e, pos: r, stackWeight: i } = n;
		if (!e || !As.includes(r)) continue;
		let a = t[e] || (t[e] = {
			count: 0,
			placed: 0,
			weight: 0,
			size: 0
		});
		a.count++, a.weight += i;
	}
	return t;
}
function Is(e, t) {
	let n = Fs(e), { vBoxMaxWidth: r, hBoxMaxHeight: i } = t, a, o, s;
	for (a = 0, o = e.length; a < o; ++a) {
		s = e[a];
		let { fullSize: o } = s.box, c = n[s.stack], l = c && s.stackWeight / c.weight;
		s.horizontal ? (s.width = l ? l * r : o && t.availableWidth, s.height = i) : (s.width = r, s.height = l ? l * i : o && t.availableHeight);
	}
	return n;
}
function Ls(e) {
	let t = Ps(e), n = Ns(t.filter((e) => e.box.fullSize), !0), r = Ns(js(t, "left"), !0), i = Ns(js(t, "right")), a = Ns(js(t, "top"), !0), o = Ns(js(t, "bottom")), s = Ms(t, "x"), c = Ms(t, "y");
	return {
		fullSize: n,
		leftAndTop: r.concat(a),
		rightAndBottom: i.concat(c).concat(o).concat(s),
		chartArea: js(t, "chartArea"),
		vertical: r.concat(i).concat(c),
		horizontal: a.concat(o).concat(s)
	};
}
function Rs(e, t, n, r) {
	return Math.max(e[n], t[n]) + Math.max(e[r], t[r]);
}
function zs(e, t) {
	e.top = Math.max(e.top, t.top), e.left = Math.max(e.left, t.left), e.bottom = Math.max(e.bottom, t.bottom), e.right = Math.max(e.right, t.right);
}
function Bs(e, t, n, r) {
	let { pos: i, box: a } = n, o = e.maxPadding;
	if (!L(i)) {
		n.size && (e[i] -= n.size);
		let t = r[n.stack] || {
			size: 0,
			count: 1
		};
		t.size = Math.max(t.size, n.horizontal ? a.height : a.width), n.size = t.size / t.count, e[i] += n.size;
	}
	a.getPadding && zs(o, a.getPadding());
	let s = Math.max(0, t.outerWidth - Rs(o, e, "left", "right")), c = Math.max(0, t.outerHeight - Rs(o, e, "top", "bottom")), l = s !== e.w, u = c !== e.h;
	return e.w = s, e.h = c, n.horizontal ? {
		same: l,
		other: u
	} : {
		same: u,
		other: l
	};
}
function Vs(e) {
	let t = e.maxPadding;
	function n(n) {
		let r = Math.max(t[n] - e[n], 0);
		return e[n] += r, r;
	}
	e.y += n("top"), e.x += n("left"), n("right"), n("bottom");
}
function Hs(e, t) {
	let n = t.maxPadding;
	function r(e) {
		let r = {
			left: 0,
			top: 0,
			right: 0,
			bottom: 0
		};
		return e.forEach((e) => {
			r[e] = Math.max(t[e], n[e]);
		}), r;
	}
	return r(e ? ["left", "right"] : ["top", "bottom"]);
}
function Us(e, t, n, r) {
	let i = [], a, o, s, c, l, u;
	for (a = 0, o = e.length, l = 0; a < o; ++a) {
		s = e[a], c = s.box, c.update(s.width || t.w, s.height || t.h, Hs(s.horizontal, t));
		let { same: o, other: d } = Bs(t, n, s, r);
		l |= o && i.length, u ||= d, c.fullSize || i.push(s);
	}
	return l && Us(i, t, n, r) || u;
}
function Ws(e, t, n, r, i) {
	e.top = n, e.left = t, e.right = t + r, e.bottom = n + i, e.width = r, e.height = i;
}
function Gs(e, t, n, r) {
	let i = n.padding, { x: a, y: o } = t;
	for (let s of e) {
		let e = s.box, c = r[s.stack] || {
			placed: 0,
			weight: 1
		}, l = s.stackWeight / c.weight || 1;
		if (s.horizontal) {
			let r = t.w * l, a = c.size || e.height;
			lr(c.start) && (o = c.start), e.fullSize ? Ws(e, i.left, o, n.outerWidth - i.right - i.left, a) : Ws(e, t.left + c.placed, o, r, a), c.start = o, c.placed += r, o = e.bottom;
		} else {
			let r = t.h * l, o = c.size || e.width;
			lr(c.start) && (a = c.start), e.fullSize ? Ws(e, a, i.top, o, n.outerHeight - i.bottom - i.top) : Ws(e, a, t.top + c.placed, o, r), c.start = a, c.placed += r, a = e.right;
		}
	}
	t.x = a, t.y = o;
}
var Ks = {
	addBox(e, t) {
		e.boxes ||= [], t.fullSize = t.fullSize || !1, t.position = t.position || "top", t.weight = t.weight || 0, t._layers = t._layers || function() {
			return [{
				z: 0,
				draw(e) {
					t.draw(e);
				}
			}];
		}, e.boxes.push(t);
	},
	removeBox(e, t) {
		let n = e.boxes ? e.boxes.indexOf(t) : -1;
		n !== -1 && e.boxes.splice(n, 1);
	},
	configure(e, t, n) {
		t.fullSize = n.fullSize, t.position = n.position, t.weight = n.weight;
	},
	update(e, t, n, r) {
		if (!e) return;
		let i = qa(e.options.layout.padding), a = Math.max(t - i.width, 0), o = Math.max(n - i.height, 0), s = Ls(e.boxes), c = s.vertical, l = s.horizontal;
		H(e.boxes, (e) => {
			typeof e.beforeLayout == "function" && e.beforeLayout();
		});
		let u = c.reduce((e, t) => t.box.options && t.box.options.display === !1 ? e : e + 1, 0) || 1, d = Object.freeze({
			outerWidth: t,
			outerHeight: n,
			padding: i,
			availableWidth: a,
			availableHeight: o,
			vBoxMaxWidth: a / 2 / u,
			hBoxMaxHeight: o / 2
		}), f = Object.assign({}, i);
		zs(f, qa(r));
		let p = Object.assign({
			maxPadding: f,
			w: a,
			h: o,
			x: i.left,
			y: i.top
		}, i), m = Is(c.concat(l), d);
		Us(s.fullSize, p, d, m), Us(c, p, d, m), Us(l, p, d, m) && Us(c, p, d, m), Vs(p), Gs(s.leftAndTop, p, d, m), p.x += p.w, p.y += p.h, Gs(s.rightAndBottom, p, d, m), e.chartArea = {
			left: p.left,
			top: p.top,
			right: p.left + p.w,
			bottom: p.top + p.h,
			height: p.h,
			width: p.w
		}, H(s.chartArea, (t) => {
			let n = t.box;
			Object.assign(n, e.chartArea), n.update(p.w, p.h, {
				left: 0,
				top: 0,
				right: 0,
				bottom: 0
			});
		});
	}
}, qs = class {
	acquireContext(e, t) {}
	releaseContext(e) {
		return !1;
	}
	addEventListener(e, t, n) {}
	removeEventListener(e, t, n) {}
	getDevicePixelRatio() {
		return 1;
	}
	getMaximumSize(e, t, n, r) {
		return t = Math.max(0, t || e.width), n ||= e.height, {
			width: t,
			height: Math.max(0, r ? Math.floor(t / r) : n)
		};
	}
	isAttached(e) {
		return !0;
	}
	updateConfig(e) {}
}, Js = class extends qs {
	acquireContext(e) {
		return e && e.getContext && e.getContext("2d") || null;
	}
	updateConfig(e) {
		e.options.animation = !1;
	}
}, Ys = "$chartjs", Xs = {
	touchstart: "mousedown",
	touchmove: "mousemove",
	touchend: "mouseup",
	pointerenter: "mouseenter",
	pointerdown: "mousedown",
	pointermove: "mousemove",
	pointerup: "mouseup",
	pointerleave: "mouseout",
	pointerout: "mouseout"
}, Zs = (e) => e === null || e === "";
function Qs(e, t) {
	let n = e.style, r = e.getAttribute("height"), i = e.getAttribute("width");
	if (e[Ys] = { initial: {
		height: r,
		width: i,
		style: {
			display: n.display,
			height: n.height,
			width: n.width
		}
	} }, n.display = n.display || "block", n.boxSizing = n.boxSizing || "border-box", Zs(i)) {
		let t = ia(e, "width");
		t !== void 0 && (e.width = t);
	}
	if (Zs(r)) {
		if (e.style.height === "") e.height = e.width / (t || 2);
		else {
			let t = ia(e, "height");
			t !== void 0 && (e.height = t);
		}
	}
	return e;
}
var $s = ra ? { passive: !0 } : !1;
function ec(e, t, n) {
	e && e.addEventListener(t, n, $s);
}
function tc(e, t, n) {
	e && e.canvas && e.canvas.removeEventListener(t, n, $s);
}
function nc(e, t) {
	let n = Xs[e.type] || e.type, { x: r, y: i } = Zi(e, t);
	return {
		type: n,
		chart: t,
		native: e,
		x: r === void 0 ? null : r,
		y: i === void 0 ? null : i
	};
}
function rc(e, t) {
	for (let n of e) if (n === t || n.contains(t)) return !0;
}
function ic(e, t, n) {
	let r = e.canvas, i = new MutationObserver((e) => {
		let t = !1;
		for (let n of e) t ||= rc(n.addedNodes, r), t &&= !rc(n.removedNodes, r);
		t && n();
	});
	return i.observe(document, {
		childList: !0,
		subtree: !0
	}), i;
}
function ac(e, t, n) {
	let r = e.canvas, i = new MutationObserver((e) => {
		let t = !1;
		for (let n of e) t ||= rc(n.removedNodes, r), t &&= !rc(n.addedNodes, r);
		t && n();
	});
	return i.observe(document, {
		childList: !0,
		subtree: !0
	}), i;
}
var oc = /* @__PURE__ */ new Map(), sc = 0;
function cc() {
	let e = window.devicePixelRatio;
	e !== sc && (sc = e, oc.forEach((t, n) => {
		n.currentDevicePixelRatio !== e && t();
	}));
}
function lc(e, t) {
	oc.size || window.addEventListener("resize", cc), oc.set(e, t);
}
function uc(e) {
	oc.delete(e), oc.size || window.removeEventListener("resize", cc);
}
function dc(e, t, n) {
	let r = e.canvas, i = r && Hi(r);
	if (!i) return;
	let a = ua((e, t) => {
		let r = i.clientWidth;
		n(e, t), r < i.clientWidth && n();
	}, window), o = new ResizeObserver((e) => {
		let t = e[0], n = t.contentRect.width, r = t.contentRect.height;
		(n !== 0 || r !== 0) && a(n, r);
	});
	return o.observe(i), lc(e, a), o;
}
function fc(e, t, n) {
	n && n.disconnect(), t === "resize" && uc(e);
}
function pc(e, t, n) {
	let r = e.canvas, i = ua((t) => {
		e.ctx !== null && n(nc(t, e));
	}, e);
	return ec(r, t, i), i;
}
var mc = class extends qs {
	acquireContext(e, t) {
		let n = e && e.getContext && e.getContext("2d");
		return n && n.canvas === e ? (Qs(e, t), n) : null;
	}
	releaseContext(e) {
		let t = e.canvas;
		if (!t[Ys]) return !1;
		let n = t[Ys].initial;
		["height", "width"].forEach((e) => {
			let r = n[e];
			F(r) ? t.removeAttribute(e) : t.setAttribute(e, r);
		});
		let r = n.style || {};
		return Object.keys(r).forEach((e) => {
			t.style[e] = r[e];
		}), t.width = t.width, delete t[Ys], !0;
	}
	addEventListener(e, t, n) {
		this.removeEventListener(e, t);
		let r = e.$proxies ||= {};
		r[t] = ({
			attach: ic,
			detach: ac,
			resize: dc
		}[t] || pc)(e, t, n);
	}
	removeEventListener(e, t) {
		let n = e.$proxies ||= {}, r = n[t];
		r && (({
			attach: fc,
			detach: fc,
			resize: fc
		}[t] || tc)(e, t, r), n[t] = void 0);
	}
	getDevicePixelRatio() {
		return window.devicePixelRatio;
	}
	getMaximumSize(e, t, n, r) {
		return ta(e, t, n, r);
	}
	isAttached(e) {
		let t = e && Hi(e);
		return !!(t && t.isConnected);
	}
};
function hc(e) {
	return !Vi() || typeof OffscreenCanvas < "u" && e instanceof OffscreenCanvas ? Js : mc;
}
var gc = class {
	static defaults = {};
	static defaultRoutes = void 0;
	x;
	y;
	active = !1;
	options;
	$animations;
	tooltipPosition(e) {
		let { x: t, y: n } = this.getProps(["x", "y"], e);
		return {
			x: t,
			y: n
		};
	}
	hasValue() {
		return Dr(this.x) && Dr(this.y);
	}
	getProps(e, t) {
		let n = this.$animations;
		if (!t || !n) return this;
		let r = {};
		return e.forEach((e) => {
			r[e] = n[e] && n[e].active() ? n[e]._to : this[e];
		}), r;
	}
};
function _c(e, t) {
	let n = e.options.ticks, r = xc(e, t), i = Math.min(n.maxTicksLimit || r, r), a = n.major.enabled ? Tc(t) : [], o = a.length, s = [];
	if (o > i) return Ec(t, s, a, o / i), s;
	let c = Math.ceil(wc(a, t, i));
	if (o === 0) return Dc((e) => s.push(t[e]), c, 0, t.length - 1), s;
	if (bc(t)) {
		let e = t.length - 1;
		return yc(a, t.length), vc(t.length, a, c, (n) => s.push(t[e - n])), s.reverse();
	}
	return vc(t.length, a, c, (e) => s.push(t[e])), s;
}
function vc(e, t, n, r) {
	let i = t.length, a = t[0], o = t[i - 1], s = i > 1 ? Math.round((o - a) / (i - 1)) : null, c = s === null ? 0 : Math.max(a - s, 0), l = s === null ? e - 1 : o + s - n;
	Dc(r, n, a - Math.floor((a - c) / n) * n, a - n);
	for (let a = 0; a < i; a++) {
		let o = a < i - 1 ? t[a + 1] - n : l;
		Dc(r, n, t[a], Math.min(Math.max(o, t[a]), e - 1));
	}
}
function yc(e, t) {
	e.reverse();
	for (let n = 0; n < e.length; n++) e[n] = t - 1 - e[n];
}
function bc(e) {
	let t = e[0].value, n = e[e.length - 1].value;
	return typeof t == "number" && typeof n == "number" && t > n;
}
function xc(e, t) {
	let n = e.options.offset, r = e._tickSize(), i = e._length / r + +!n, a = e._maxLength / r, o = Math.floor(Math.min(i, a)), s = Sc(e, t, r);
	return Number.isFinite(s) ? Math.min(o, s) : o;
}
function Sc(e, t, n) {
	if (!t.length) return NaN;
	let r = Cc(e, t[0].value), i = Cc(e, t[t.length - 1].value), a = Math.abs(i - r) / e._valueRange * e._length / n;
	return Math.floor(a * (1 + 1e-9)) + 1;
}
function Cc(e, t) {
	return e._valueToAxis ? e._valueToAxis(t) : +t;
}
function wc(e, t, n) {
	let r = Oc(e), i = t.length / n;
	if (!r) return Math.max(i, 1);
	for (let e of Tr(r)) if (e > i) return e;
	return Math.max(i, 1);
}
function Tc(e) {
	let t = [], n, r;
	for (n = 0, r = e.length; n < r; n++) e[n].major && t.push(n);
	return t;
}
function Ec(e, t, n, r) {
	let i = 0, a = n[0], o;
	for (r = Math.ceil(r), o = 0; o < e.length; o++) o === a && (t.push(e[o]), i++, a = n[i * r]);
}
function Dc(e, t, n, r) {
	for (let i = n; i <= r; i += t) e(i);
}
function Oc(e) {
	let t = e.length, n, r;
	if (t < 2) return !1;
	for (r = e[1] - e[0], n = 2; n < t; ++n) if (e[n] - e[n - 1] !== r) return !1;
	return r;
}
var kc = (e) => e === "left" ? "right" : e === "right" ? "left" : e, Ac = (e, t, n) => t === "top" || t === "left" ? e[t] + n : e[t] - n, jc = (e, t) => Math.min(t || e, e);
function Mc(e, t) {
	let n = [], r = e.length / t, i = e.length, a = 0;
	for (; a < i; a += r) n.push(e[Math.floor(a)]);
	return n;
}
function Nc(e, t, n) {
	let r = e.ticks.length, i = Math.min(t, r - 1), a = e._startPixel, o = e._endPixel, s = 1e-6, c = e.getPixelForTick(i), l;
	if (!(n && (l = r === 1 ? Math.max(c - a, o - c) : t === 0 ? (e.getPixelForTick(1) - c) / 2 : (c - e.getPixelForTick(i - 1)) / 2, c += i < t ? l : -l, c < a - s || c > o + s))) return c;
}
function Pc(e, t) {
	H(e, (e) => {
		let n = e.gc, r = n.length / 2, i;
		if (r > t) {
			for (i = 0; i < r; ++i) delete e.data[n[i]];
			n.splice(0, r);
		}
	});
}
function Fc(e) {
	return e.drawTicks ? e.tickLength : 0;
}
function Ic(e, t) {
	if (!e.display) return 0;
	let n = Y(e.font, t), r = qa(e.padding);
	return (I(e.text) ? e.text.length : 1) * n.lineHeight + r.height;
}
function Lc(e, t) {
	return Xa(e, {
		scale: t,
		type: "scale"
	});
}
function Rc(e, t, n) {
	return Xa(e, {
		tick: n,
		index: t,
		type: "tick"
	});
}
function zc(e, t, n) {
	let r = fa(e);
	return (n && t !== "right" || !n && t === "right") && (r = kc(r)), r;
}
function Bc(e, t, n, r) {
	let { top: i, left: a, bottom: o, right: s, chart: c } = e, { chartArea: l, scales: u } = c, d = 0, f, p, m, h = o - i, g = s - a;
	if (e.isHorizontal()) {
		if (p = pa(r, a, s), L(n)) {
			let e = Object.keys(n)[0], r = n[e];
			m = u[e].getPixelForValue(r) + h - t;
		} else m = n === "center" ? (l.bottom + l.top) / 2 + h - t : Ac(e, n, t);
		f = s - a;
	} else {
		if (L(n)) {
			let e = Object.keys(n)[0], r = n[e];
			p = u[e].getPixelForValue(r) - g + t;
		} else p = n === "center" ? (l.left + l.right) / 2 - g + t : Ac(e, n, t);
		m = pa(r, o, i), d = n === "left" ? -G : G;
	}
	return {
		titleX: p,
		titleY: m,
		maxWidth: f,
		rotation: d
	};
}
var Vc = class e extends gc {
	constructor(e) {
		super(), this.id = e.id, this.type = e.type, this.options = void 0, this.ctx = e.ctx, this.chart = e.chart, this.top = void 0, this.bottom = void 0, this.left = void 0, this.right = void 0, this.width = void 0, this.height = void 0, this._margins = {
			left: 0,
			right: 0,
			top: 0,
			bottom: 0
		}, this.maxWidth = void 0, this.maxHeight = void 0, this.paddingTop = void 0, this.paddingBottom = void 0, this.paddingLeft = void 0, this.paddingRight = void 0, this.axis = void 0, this.labelRotation = void 0, this.min = void 0, this.max = void 0, this._range = void 0, this.ticks = [], this._gridLineItems = null, this._labelItems = null, this._labelSizes = null, this._length = 0, this._maxLength = 0, this._longestTextCache = {}, this._startPixel = void 0, this._endPixel = void 0, this._reversePixels = !1, this._userMax = void 0, this._userMin = void 0, this._suggestedMax = void 0, this._suggestedMin = void 0, this._ticksLength = 0, this._borderValue = 0, this._cache = {}, this._dataLimitsCached = !1, this.$context = void 0;
	}
	init(e) {
		this.options = e.setContext(this.getContext()), this.axis = e.axis, this._userMin = this.parse(e.min), this._userMax = this.parse(e.max), this._suggestedMin = this.parse(e.suggestedMin), this._suggestedMax = this.parse(e.suggestedMax);
	}
	parse(e, t) {
		return e;
	}
	getUserBounds() {
		let { _userMin: e, _userMax: t, _suggestedMin: n, _suggestedMax: r } = this;
		return e = z(e, 1e400), t = z(t, -1e400), n = z(n, 1e400), r = z(r, -1e400), {
			min: z(e, n),
			max: z(t, r),
			minDefined: R(e),
			maxDefined: R(t)
		};
	}
	getMinMax(e) {
		let { min: t, max: n, minDefined: r, maxDefined: i } = this.getUserBounds(), a;
		if (r && i) return {
			min: t,
			max: n
		};
		let o = this.getMatchingVisibleMetas();
		for (let s = 0, c = o.length; s < c; ++s) a = o[s].controller.getMinMax(this, e), r || (t = Math.min(t, a.min)), i || (n = Math.max(n, a.max));
		return t = i && t > n ? n : t, n = r && t > n ? t : n, {
			min: z(t, z(n, t)),
			max: z(n, z(t, n))
		};
	}
	getPadding() {
		return {
			left: this.paddingLeft || 0,
			top: this.paddingTop || 0,
			right: this.paddingRight || 0,
			bottom: this.paddingBottom || 0
		};
	}
	getTicks() {
		return this.ticks;
	}
	getLabels() {
		let e = this.chart.data;
		return this.options.labels || (this.isHorizontal() ? e.xLabels : e.yLabels) || e.labels || [];
	}
	getLabelItems(e = this.chart.chartArea) {
		return this._labelItems ||= this._computeLabelItems(e);
	}
	beforeLayout() {
		this._cache = {}, this._dataLimitsCached = !1;
	}
	beforeUpdate() {
		V(this.options.beforeUpdate, [this]);
	}
	update(e, t, n) {
		let { beginAtZero: r, grace: i, ticks: a } = this.options, o = a.sampleSize;
		if (this.beforeUpdate(), this.maxWidth = e, this.maxHeight = t, this._margins = n = Object.assign({
			left: 0,
			right: 0,
			top: 0,
			bottom: 0
		}, n), this.ticks = null, this._labelSizes = null, this._gridLineItems = null, this._labelItems = null, this.beforeSetDimensions(), this.setDimensions(), this.afterSetDimensions(), this._maxLength = this.isHorizontal() ? this.width + n.left + n.right : this.height + n.top + n.bottom, !this._dataLimitsCached) {
			this.beforeDataLimits(), this.determineDataLimits(), this.afterDataLimits();
			let e = Ya(this, i, r), { minDefined: t, maxDefined: n } = this.getUserBounds();
			this._range = {
				min: t ? this.min : e.min,
				max: n ? this.max : e.max
			}, this._dataLimitsCached = !0;
		}
		this.beforeBuildTicks(), this.ticks = this.buildTicks() || [], this.afterBuildTicks();
		let s = o < this.ticks.length;
		this._convertTicksToLabels(s ? Mc(this.ticks, o) : this.ticks), this.configure(), this.beforeCalculateLabelRotation(), this.calculateLabelRotation(), this.afterCalculateLabelRotation(), a.display && (a.autoSkip || a.source === "auto") && (this.ticks = _c(this, this.ticks), this._labelSizes = null, this.afterAutoSkip()), s && this._convertTicksToLabels(this.ticks), this.beforeFit(), this.fit(), this.afterFit(), this.afterUpdate();
	}
	configure() {
		let e = this.options.reverse, t, n;
		this.isHorizontal() ? (t = this.left, n = this.right) : (t = this.top, n = this.bottom, e = !e), this._startPixel = t, this._endPixel = n, this._reversePixels = e, this._length = n - t, this._alignToPixels = this.options.alignToPixels;
	}
	afterUpdate() {
		V(this.options.afterUpdate, [this]);
	}
	beforeSetDimensions() {
		V(this.options.beforeSetDimensions, [this]);
	}
	setDimensions() {
		this.isHorizontal() ? (this.width = this.maxWidth, this.left = 0, this.right = this.width) : (this.height = this.maxHeight, this.top = 0, this.bottom = this.height), this.paddingLeft = 0, this.paddingTop = 0, this.paddingRight = 0, this.paddingBottom = 0;
	}
	afterSetDimensions() {
		V(this.options.afterSetDimensions, [this]);
	}
	_callHooks(e) {
		this.chart.notifyPlugins(e, this.getContext()), V(this.options[e], [this]);
	}
	beforeDataLimits() {
		this._callHooks("beforeDataLimits");
	}
	determineDataLimits() {}
	afterDataLimits() {
		this._callHooks("afterDataLimits");
	}
	beforeBuildTicks() {
		this._callHooks("beforeBuildTicks");
	}
	buildTicks() {
		return [];
	}
	afterBuildTicks() {
		this._callHooks("afterBuildTicks");
	}
	beforeTickToLabelConversion() {
		V(this.options.beforeTickToLabelConversion, [this]);
	}
	generateTickLabels(e) {
		let t = this.options.ticks, n, r, i;
		for (n = 0, r = e.length; n < r; n++) i = e[n], i.label = V(t.callback, [
			i.value,
			n,
			e
		], this);
	}
	afterTickToLabelConversion() {
		V(this.options.afterTickToLabelConversion, [this]);
	}
	beforeCalculateLabelRotation() {
		V(this.options.beforeCalculateLabelRotation, [this]);
	}
	calculateLabelRotation() {
		let e = this.options, t = e.ticks, n = jc(this.ticks.length, e.ticks.maxTicksLimit), r = t.minRotation || 0, i = t.maxRotation, a = r, o, s, c;
		if (!this._isVisible() || !t.display || r >= i || n <= 1 || !this.isHorizontal()) {
			this.labelRotation = r;
			return;
		}
		let l = this._getLabelSizes(), u = l.widest.width, d = l.highest.height, f = q(this.chart.width - u, 0, this.maxWidth);
		o = e.offset ? this.maxWidth / n : f / (n - 1), u + 6 > o && (o = f / (n - (e.offset ? .5 : 1)), s = this.maxHeight - Fc(e.grid) - t.padding - Ic(e.title, this.chart.options.font), c = Math.sqrt(u * u + d * d), a = jr(Math.min(Math.asin(q((l.highest.height + 6) / o, -1, 1)), Math.asin(q(s / c, -1, 1)) - Math.asin(q(d / c, -1, 1)))), a = Math.max(r, Math.min(i, a))), this.labelRotation = a;
	}
	afterCalculateLabelRotation() {
		V(this.options.afterCalculateLabelRotation, [this]);
	}
	afterAutoSkip() {}
	beforeFit() {
		V(this.options.beforeFit, [this]);
	}
	fit() {
		let e = {
			width: 0,
			height: 0
		}, { chart: t, options: { ticks: n, title: r, grid: i } } = this, a = this._isVisible(), o = this.isHorizontal();
		if (a) {
			let a = Ic(r, t.options.font);
			if (o ? (e.width = this.maxWidth, e.height = Fc(i) + a) : (e.height = this.maxHeight, e.width = Fc(i) + a), n.display && this.ticks.length) {
				let { first: t, last: r, widest: i, highest: a } = this._getLabelSizes(), s = n.padding * 2, c = Ar(this.labelRotation), l = Math.cos(c), u = Math.sin(c);
				if (o) {
					let t = n.mirror ? 0 : u * i.width + l * a.height;
					e.height = Math.min(this.maxHeight, e.height + t + s);
				} else {
					let t = n.mirror ? 0 : l * i.width + u * a.height;
					e.width = Math.min(this.maxWidth, e.width + t + s);
				}
				this._calculatePadding(t, r, u, l);
			}
		}
		this._handleMargins(), o ? (this.width = this._length = t.width - this._margins.left - this._margins.right, this.height = e.height) : (this.width = e.width, this.height = this._length = t.height - this._margins.top - this._margins.bottom);
	}
	_calculatePadding(e, t, n, r) {
		let { ticks: { align: i, padding: a }, position: o } = this.options, s = this.labelRotation !== 0, c = o !== "top" && this.axis === "x";
		if (this.isHorizontal()) {
			let o = this.getPixelForTick(0) - this.left, l = this.right - this.getPixelForTick(this.ticks.length - 1), u = 0, d = 0;
			s ? c ? (u = r * e.width, d = n * t.height) : (u = n * e.height, d = r * t.width) : i === "start" ? d = t.width : i === "end" ? u = e.width : i !== "inner" && (u = e.width / 2, d = t.width / 2), this.paddingLeft = Math.max((u - o + a) * this.width / (this.width - o), 0), this.paddingRight = Math.max((d - l + a) * this.width / (this.width - l), 0);
		} else {
			let n = t.height / 2, r = e.height / 2;
			i === "start" ? (n = 0, r = e.height) : i === "end" && (n = t.height, r = 0), this.paddingTop = n + a, this.paddingBottom = r + a;
		}
	}
	_handleMargins() {
		this._margins && (this._margins.left = Math.max(this.paddingLeft, this._margins.left), this._margins.top = Math.max(this.paddingTop, this._margins.top), this._margins.right = Math.max(this.paddingRight, this._margins.right), this._margins.bottom = Math.max(this.paddingBottom, this._margins.bottom));
	}
	afterFit() {
		V(this.options.afterFit, [this]);
	}
	isHorizontal() {
		let { axis: e, position: t } = this.options;
		return t === "top" || t === "bottom" || e === "x";
	}
	isFullSize() {
		return this.options.fullSize;
	}
	_convertTicksToLabels(e) {
		this.beforeTickToLabelConversion(), this.generateTickLabels(e);
		let t, n, r, i = 0;
		for (t = 0, n = e.length; t < n; t++) r = e[t], F(r.label) || (e[i++] = r);
		e.length = i, this.afterTickToLabelConversion();
	}
	_getLabelSizes() {
		let e = this._labelSizes;
		if (!e) {
			let t = this.options.ticks.sampleSize, n = this.ticks;
			t < n.length && (n = Mc(n, t)), this._labelSizes = e = this._computeLabelSizes(n, n.length, this.options.ticks.maxTicksLimit);
		}
		return e;
	}
	_computeLabelSizes(e, t, n) {
		let { ctx: r, _longestTextCache: i } = this, a = [], o = [], s = Math.floor(t / jc(t, n)), c = 0, l = 0, u, d, f, p, m, h, g, _, v, y, b;
		for (u = 0; u < t; u += s) {
			if (p = e[u].label, m = this._resolveTickFontOptions(u), r.font = h = m.string, g = i[h] = i[h] || {
				data: {},
				gc: []
			}, _ = m.lineHeight, v = y = 0, !F(p) && !I(p)) v = Br(r, g.data, g.gc, v, p), y = _;
			else if (I(p)) for (d = 0, f = p.length; d < f; ++d) b = p[d], !F(b) && !I(b) && (v = Br(r, g.data, g.gc, v, b), y += _);
			a.push(v), o.push(y), c = Math.max(v, c), l = Math.max(y, l);
		}
		Pc(i, t);
		let x = a.indexOf(c), S = o.indexOf(l), C = (e) => ({
			width: a[e] || 0,
			height: o[e] || 0
		});
		return {
			first: C(0),
			last: C(t - 1),
			widest: C(x),
			highest: C(S),
			widths: a,
			heights: o
		};
	}
	getLabelForValue(e) {
		return e;
	}
	getPixelForValue(e, t) {
		return NaN;
	}
	getValueForPixel(e) {}
	getPixelForTick(e) {
		let t = this.ticks;
		return e < 0 || e > t.length - 1 ? null : this.getPixelForValue(t[e].value);
	}
	getPixelForDecimal(e) {
		this._reversePixels && (e = 1 - e);
		let t = this._startPixel + e * this._length;
		return Lr(this._alignToPixels ? Hr(this.chart, t, 0) : t);
	}
	getDecimalForPixel(e) {
		let t = (e - this._startPixel) / this._length;
		return this._reversePixels ? 1 - t : t;
	}
	getBasePixel() {
		return this.getPixelForValue(this.getBaseValue());
	}
	getBaseValue() {
		let { min: e, max: t } = this;
		return e < 0 && t < 0 ? t : e > 0 && t > 0 ? e : 0;
	}
	getContext(e) {
		let t = this.ticks || [];
		if (e >= 0 && e < t.length) {
			let n = t[e];
			return n.$context ||= Rc(this.getContext(), e, n);
		}
		return this.$context ||= Lc(this.chart.getContext(), this);
	}
	_tickSize() {
		let e = this.options.ticks, t = Ar(this.labelRotation), n = Math.abs(Math.cos(t)), r = Math.abs(Math.sin(t)), i = this._getLabelSizes(), a = e.autoSkipPadding || 0, o = i ? i.widest.width + a : 0, s = i ? i.highest.height + a : 0;
		return this.isHorizontal() ? s * n > o * r ? o / n : s / r : s * r < o * n ? s / n : o / r;
	}
	_isVisible() {
		let e = this.options.display;
		return e === "auto" ? this.getMatchingVisibleMetas().length > 0 : !!e;
	}
	_computeGridLineItems(e) {
		let t = this.axis, n = this.chart, r = this.options, { grid: i, position: a, border: o } = r, s = i.offset, c = this.isHorizontal(), l = this.ticks.length + +!!s, u = Fc(i), d = [], f = o.setContext(this.getContext()), p = f.display ? f.width : 0, m = p / 2, h = function(e) {
			return Hr(n, e, p);
		}, g, _, v, y, b, x, S, C, w, T, E, D;
		if (a === "top") g = h(this.bottom), x = this.bottom - u, C = g - m, T = h(e.top) + m, D = e.bottom;
		else if (a === "bottom") g = h(this.top), T = e.top, D = h(e.bottom) - m, x = g + m, C = this.top + u;
		else if (a === "left") g = h(this.right), b = this.right - u, S = g - m, w = h(e.left) + m, E = e.right;
		else if (a === "right") g = h(this.left), w = e.left, E = h(e.right) - m, b = g + m, S = this.left + u;
		else if (t === "x") {
			if (a === "center") g = h((e.top + e.bottom) / 2 + .5);
			else if (L(a)) {
				let e = Object.keys(a)[0], t = a[e];
				g = h(this.chart.scales[e].getPixelForValue(t));
			}
			T = e.top, D = e.bottom, x = g + m, C = x + u;
		} else if (t === "y") {
			if (a === "center") g = h((e.left + e.right) / 2);
			else if (L(a)) {
				let e = Object.keys(a)[0], t = a[e];
				g = h(this.chart.scales[e].getPixelForValue(t));
			}
			b = g - m, S = b - u, w = e.left, E = e.right;
		}
		let ee = B(r.ticks.maxTicksLimit, l), O = Math.max(1, Math.ceil(l / ee));
		for (_ = 0; _ < l; _ += O) {
			let e = this.getContext(_), t = i.setContext(e), r = o.setContext(e), a = t.lineWidth, l = t.color, u = r.dash || [], f = r.dashOffset, p = t.tickWidth, m = t.tickColor, h = t.tickBorderDash || [], g = t.tickBorderDashOffset;
			v = Nc(this, _, s), v !== void 0 && (y = Hr(n, v, a), c ? b = S = w = E = y : x = C = T = D = y, d.push({
				tx1: b,
				ty1: x,
				tx2: S,
				ty2: C,
				x1: w,
				y1: T,
				x2: E,
				y2: D,
				width: a,
				color: l,
				borderDash: u,
				borderDashOffset: f,
				tickWidth: p,
				tickColor: m,
				tickBorderDash: h,
				tickBorderDashOffset: g
			}));
		}
		return this._ticksLength = l, this._borderValue = g, d;
	}
	_computeLabelItems(e) {
		let t = this.axis, n = this.options, { position: r, ticks: i } = n, a = this.isHorizontal(), o = this.ticks, { align: s, crossAlign: c, padding: l, mirror: u } = i, d = Fc(n.grid), f = d + l, p = u ? -l : f, m = -Ar(this.labelRotation), h = [], g, _, v, y, b, x, S, C, w, T, E, D, ee = "middle";
		if (r === "top") x = this.bottom - p, S = this._getXAxisLabelAlignment();
		else if (r === "bottom") x = this.top + p, S = this._getXAxisLabelAlignment();
		else if (r === "left") {
			let e = this._getYAxisLabelAlignment(d);
			S = e.textAlign, b = e.x;
		} else if (r === "right") {
			let e = this._getYAxisLabelAlignment(d);
			S = e.textAlign, b = e.x;
		} else if (t === "x") {
			if (r === "center") x = (e.top + e.bottom) / 2 + f;
			else if (L(r)) {
				let e = Object.keys(r)[0], t = r[e];
				x = this.chart.scales[e].getPixelForValue(t) + f;
			}
			S = this._getXAxisLabelAlignment();
		} else if (t === "y") {
			if (r === "center") b = (e.left + e.right) / 2 - f;
			else if (L(r)) {
				let e = Object.keys(r)[0], t = r[e];
				b = this.chart.scales[e].getPixelForValue(t);
			}
			S = this._getYAxisLabelAlignment(d).textAlign;
		}
		t === "y" && (s === "start" ? ee = "top" : s === "end" && (ee = "bottom"));
		let O = this._getLabelSizes(), k = o.length - 1, A = k > 0 && this.getPixelForTick(0) > this.getPixelForTick(k);
		for (g = 0, _ = o.length; g < _; ++g) {
			v = o[g], y = v.label;
			let e = i.setContext(this.getContext(g));
			C = this.getPixelForTick(g) + i.labelOffset, w = this._resolveTickFontOptions(g), T = w.lineHeight, E = I(y) ? y.length : 1;
			let t = E / 2, n = e.color, s = e.textStrokeColor, l = e.textStrokeWidth, d = S;
			a ? (b = C, S === "inner" && (d = g === _ - 1 ? A ? "left" : "right" : g === 0 ? A ? "right" : "left" : "center"), D = r === "top" ? c === "near" || m !== 0 ? -E * T + T / 2 : c === "center" ? -O.highest.height / 2 - t * T + T : -O.highest.height + T / 2 : c === "near" || m !== 0 ? T / 2 : c === "center" ? O.highest.height / 2 - t * T : O.highest.height - E * T, u && (D *= -1), m !== 0 && !e.showLabelBackdrop && (b += T / 2 * Math.sin(m))) : (x = C, D = (1 - E) * T / 2);
			let f;
			if (e.showLabelBackdrop) {
				let t = qa(e.backdropPadding), n = O.heights[g], r = O.widths[g], i = D - t.top, a = 0 - t.left;
				switch (ee) {
					case "middle":
						i -= n / 2;
						break;
					case "bottom": i -= n;
				}
				switch (d) {
					case "center":
						a -= r / 2;
						break;
					case "right": a -= r;
				}
				f = {
					left: a,
					top: i,
					width: r + t.width,
					height: n + t.height,
					color: e.backdropColor
				};
			}
			h.push({
				label: y,
				font: w,
				textOffset: D,
				options: {
					rotation: m,
					color: n,
					strokeColor: s,
					strokeWidth: l,
					textAlign: d,
					textBaseline: ee,
					translation: [b, x],
					backdrop: f
				}
			});
		}
		return h;
	}
	_getXAxisLabelAlignment() {
		let { position: e, ticks: t } = this.options;
		if (-Ar(this.labelRotation)) return e === "top" ? "left" : "right";
		let n = "center";
		return t.align === "start" ? n = "left" : t.align === "end" ? n = "right" : t.align === "inner" && (n = "inner"), n;
	}
	_getYAxisLabelAlignment(e) {
		let { position: t, ticks: { crossAlign: n, mirror: r, padding: i } } = this.options, a = this._getLabelSizes(), o = e + i, s = a.widest.width, c, l;
		return t === "left" ? r ? (l = this.right + i, n === "near" ? c = "left" : n === "center" ? (c = "center", l += s / 2) : (c = "right", l += s)) : (l = this.right - o, n === "near" ? c = "right" : n === "center" ? (c = "center", l -= s / 2) : (c = "left", l = this.left)) : t === "right" ? r ? (l = this.left + i, n === "near" ? c = "right" : n === "center" ? (c = "center", l -= s / 2) : (c = "left", l -= s)) : (l = this.left + o, n === "near" ? c = "left" : n === "center" ? (c = "center", l += s / 2) : (c = "right", l = this.right)) : c = "right", {
			textAlign: c,
			x: l
		};
	}
	_computeLabelArea() {
		if (this.options.ticks.mirror) return;
		let e = this.chart, t = this.options.position;
		if (t === "left" || t === "right") return {
			top: 0,
			left: this.left,
			bottom: e.height,
			right: this.right
		};
		if (t === "top" || t === "bottom") return {
			top: this.top,
			left: 0,
			bottom: this.bottom,
			right: e.width
		};
	}
	drawBackground() {
		let { ctx: e, options: { backgroundColor: t }, left: n, top: r, width: i, height: a } = this;
		t && (e.save(), e.fillStyle = t, e.fillRect(n, r, i, a), e.restore());
	}
	getLineWidthForValue(e) {
		let t = this.options.grid;
		if (!this._isVisible() || !t.display) return 0;
		let n = this.ticks.findIndex((t) => t.value === e);
		return n >= 0 ? t.setContext(this.getContext(n)).lineWidth : 0;
	}
	drawGrid(e) {
		let t = this.options.grid, n = this.ctx, r = this._gridLineItems ||= this._computeGridLineItems(e), i, a, o = (e, t, r) => {
			r.width && r.color && (n.save(), n.lineWidth = r.width, n.strokeStyle = r.color, n.setLineDash(r.borderDash || []), n.lineDashOffset = r.borderDashOffset, n.beginPath(), n.moveTo(e.x, e.y), n.lineTo(t.x, t.y), n.stroke(), n.restore());
		};
		if (t.display) for (i = 0, a = r.length; i < a; ++i) {
			let e = r[i];
			t.drawOnChartArea && o({
				x: e.x1,
				y: e.y1
			}, {
				x: e.x2,
				y: e.y2
			}, e), t.drawTicks && o({
				x: e.tx1,
				y: e.ty1
			}, {
				x: e.tx2,
				y: e.ty2
			}, {
				color: e.tickColor,
				width: e.tickWidth,
				borderDash: e.tickBorderDash,
				borderDashOffset: e.tickBorderDashOffset
			});
		}
	}
	drawBorder() {
		let { chart: e, ctx: t, options: { border: n, grid: r } } = this, i = n.setContext(this.getContext()), a = n.display ? i.width : 0;
		if (!a) return;
		let o = r.setContext(this.getContext(0)).lineWidth, s = this._borderValue, c, l, u, d;
		this.isHorizontal() ? (c = Hr(e, this.left, a) - a / 2, l = Hr(e, this.right, o) + o / 2, u = d = s) : (u = Hr(e, this.top, a) - a / 2, d = Hr(e, this.bottom, o) + o / 2, c = l = s), t.save(), t.lineWidth = i.width, t.strokeStyle = i.color, t.beginPath(), t.moveTo(c, u), t.lineTo(l, d), t.stroke(), t.restore();
	}
	drawLabels(e) {
		if (!this.options.ticks.display) return;
		let t = this.ctx, n = this._computeLabelArea();
		n && qr(t, n);
		let r = this.getLabelItems(e);
		for (let e of r) {
			let n = e.options, r = e.font;
			ei(t, e.label, 0, e.textOffset, r, n);
		}
		n && Jr(t);
	}
	drawTitle() {
		let { ctx: e, options: { position: t, title: n, reverse: r } } = this;
		if (!n.display) return;
		let i = Y(n.font), a = qa(n.padding), o = n.align, s = i.lineHeight / 2;
		t === "bottom" || t === "center" || L(t) ? (s += a.bottom, I(n.text) && (s += i.lineHeight * (n.text.length - 1))) : s += a.top;
		let { titleX: c, titleY: l, maxWidth: u, rotation: d } = Bc(this, s, t, o);
		ei(e, n.text, 0, 0, i, {
			color: n.color,
			maxWidth: u,
			rotation: d,
			textAlign: zc(o, t, r),
			textBaseline: "middle",
			translation: [c, l],
			strokeColor: n.strokeColor,
			strokeWidth: n.strokeWidth
		});
	}
	draw(e) {
		this._isVisible() && (this.drawBackground(), this.drawGrid(e), this.drawBorder(), this.drawTitle(), this.drawLabels(e));
	}
	_layers() {
		let t = this.options, n = t.ticks && t.ticks.z || 0, r = B(t.grid && t.grid.z, -1), i = B(t.border && t.border.z, 0);
		return !this._isVisible() || this.draw !== e.prototype.draw ? [{
			z: n,
			draw: (e) => {
				this.draw(e);
			}
		}] : [
			{
				z: r,
				draw: (e) => {
					this.drawBackground(), this.drawGrid(e), this.drawTitle();
				}
			},
			{
				z: i,
				draw: () => {
					this.drawBorder();
				}
			},
			{
				z: n,
				draw: (e) => {
					this.drawLabels(e);
				}
			}
		];
	}
	getMatchingVisibleMetas(e) {
		let t = this.chart.getSortedVisibleDatasetMetas(), n = this.axis + "AxisID", r = [], i, a;
		for (i = 0, a = t.length; i < a; ++i) {
			let a = t[i];
			a[n] !== this.id || e && a.type !== e || r.push(a);
		}
		return r;
	}
	_resolveTickFontOptions(e) {
		return Y(this.options.ticks.setContext(this.getContext(e)).font);
	}
	_maxDigits() {
		let e = this._resolveTickFontOptions(0).lineHeight;
		return (this.isHorizontal() ? this.width : this.height) / e;
	}
}, Hc = class {
	constructor(e, t, n) {
		this.type = e, this.scope = t, this.override = n, this.items = Object.create(null);
	}
	isForType(e) {
		return Object.prototype.isPrototypeOf.call(this.type.prototype, e.prototype);
	}
	register(e) {
		let t = Object.getPrototypeOf(e), n;
		Gc(t) && (n = this.register(t));
		let r = this.items, i = e.id, a = this.scope + "." + i;
		if (!i) throw Error("class does not have id: " + e);
		return i in r || (r[i] = e, Uc(e, a, n), this.override && J.override(e.id, e.overrides)), a;
	}
	get(e) {
		return this.items[e];
	}
	unregister(e) {
		let t = this.items, n = e.id, r = this.scope;
		n in t && delete t[n], r && n in J[r] && (delete J[r][n], this.override && delete ja[n]);
	}
};
function Uc(e, t, n) {
	let r = tr(Object.create(null), [
		n ? J.get(n) : {},
		J.get(t),
		e.defaults
	]);
	J.set(t, r), e.defaultRoutes && Wc(t, e.defaultRoutes), e.descriptors && J.describe(t, e.descriptors);
}
function Wc(e, t) {
	Object.keys(t).forEach((n) => {
		let r = n.split("."), i = r.pop(), a = [e].concat(r).join("."), o = t[n].split("."), s = o.pop(), c = o.join(".");
		J.route(a, i, c, s);
	});
}
function Gc(e) {
	return "id" in e && "defaults" in e;
}
var Kc = /* #__PURE__ */ new class {
	constructor() {
		this.controllers = new Hc(Qo, "datasets", !0), this.elements = new Hc(gc, "elements"), this.plugins = new Hc(Object, "plugins"), this.scales = new Hc(Vc, "scales"), this._typedRegistries = [
			this.controllers,
			this.scales,
			this.elements
		];
	}
	add(...e) {
		this._each("register", e);
	}
	remove(...e) {
		this._each("unregister", e);
	}
	addControllers(...e) {
		this._each("register", e, this.controllers);
	}
	addElements(...e) {
		this._each("register", e, this.elements);
	}
	addPlugins(...e) {
		this._each("register", e, this.plugins);
	}
	addScales(...e) {
		this._each("register", e, this.scales);
	}
	getController(e) {
		return this._get(e, this.controllers, "controller");
	}
	getElement(e) {
		return this._get(e, this.elements, "element");
	}
	getPlugin(e) {
		return this._get(e, this.plugins, "plugin");
	}
	getScale(e) {
		return this._get(e, this.scales, "scale");
	}
	removeControllers(...e) {
		this._each("unregister", e, this.controllers);
	}
	removeElements(...e) {
		this._each("unregister", e, this.elements);
	}
	removePlugins(...e) {
		this._each("unregister", e, this.plugins);
	}
	removeScales(...e) {
		this._each("unregister", e, this.scales);
	}
	_each(e, t, n) {
		[...t].forEach((t) => {
			let r = n || this._getRegistryForType(t);
			n || r.isForType(t) || r === this.plugins && t.id ? this._exec(e, r, t) : t && typeof t == "object" && Object.values(t).forEach((t) => {
				let r = n || this._getRegistryForType(t);
				this._exec(e, r, t);
			});
		});
	}
	_exec(e, t, n) {
		let r = cr(e);
		V(n["before" + r], [], n), t[e](n), V(n["after" + r], [], n);
	}
	_getRegistryForType(e) {
		for (let t = 0; t < this._typedRegistries.length; t++) {
			let n = this._typedRegistries[t];
			if (n.isForType(e)) return n;
		}
		return this.plugins;
	}
	_get(e, t, n) {
		let r = t.get(e);
		if (r === void 0) throw Error("\"" + e + "\" is not a registered " + n + ".");
		return r;
	}
}(), qc = class {
	constructor() {
		this._init = void 0;
	}
	notify(e, t, n, r) {
		if (t === "beforeInit" && (this._init = this._createDescriptors(e, !0), this._notify(this._init, e, "install")), this._init === void 0) return;
		let i = r ? this._descriptors(e).filter(r) : this._descriptors(e), a = this._notify(i, e, t, n);
		return t === "afterDestroy" && (this._notify(i, e, "stop"), this._notify(this._init, e, "uninstall"), this._init = void 0), a;
	}
	_notify(e, t, n, r) {
		r ||= {};
		for (let i of e) {
			let e = i.plugin;
			if (V(e[n], [
				t,
				r,
				i.options
			], e) === !1 && r.cancelable) return !1;
		}
		return !0;
	}
	invalidate() {
		F(this._cache) || (this._oldCache = this._cache, this._cache = void 0);
	}
	_descriptors(e) {
		if (this._cache) return this._cache;
		let t = this._cache = this._createDescriptors(e);
		return this._notifyStateChanges(e), t;
	}
	_createDescriptors(e, t) {
		let n = e && e.config, r = B(n.options && n.options.plugins, {}), i = Jc(n);
		return r === !1 && !t ? [] : Xc(e, i, r, t);
	}
	_notifyStateChanges(e) {
		let t = this._oldCache || [], n = this._cache, r = (e, t) => e.filter((e) => !t.some((t) => e.plugin.id === t.plugin.id));
		this._notify(r(t, n), e, "stop"), this._notify(r(n, t), e, "start");
	}
};
function Jc(e) {
	let t = {}, n = [], r = Object.keys(Kc.plugins.items);
	for (let e = 0; e < r.length; e++) n.push(Kc.getPlugin(r[e]));
	let i = e.plugins || [];
	for (let e = 0; e < i.length; e++) {
		let r = i[e];
		n.indexOf(r) === -1 && (n.push(r), t[r.id] = !0);
	}
	return {
		plugins: n,
		localIds: t
	};
}
function Yc(e, t) {
	return !t && e === !1 ? null : e === !0 ? {} : e;
}
function Xc(e, { plugins: t, localIds: n }, r, i) {
	let a = [], o = e.getContext();
	for (let s of t) {
		let t = s.id, c = Yc(r[t], i);
		c !== null && a.push({
			plugin: s,
			options: Zc(e.config, {
				plugin: s,
				local: n[t]
			}, c, o)
		});
	}
	return a;
}
function Zc(e, { plugin: t, local: n }, r, i) {
	let a = e.pluginScopeKeys(t), o = e.getOptionScopes(r, a);
	return n && t.defaults && o.push(t.defaults), e.createResolver(o, i, [""], {
		scriptable: !1,
		indexable: !1,
		allKeys: !0
	});
}
function Qc(e, t) {
	let n = J.datasets[e] || {};
	return ((t.datasets || {})[e] || {}).indexAxis || t.indexAxis || n.indexAxis || "x";
}
function $c(e, t) {
	let n = e;
	return e === "_index_" ? n = t : e === "_value_" && (n = t === "x" ? "y" : "x"), n;
}
function el(e, t) {
	return e === t ? "_index_" : "_value_";
}
function tl(e) {
	if (e === "x" || e === "y" || e === "r") return e;
}
function nl(e) {
	if (e === "top" || e === "bottom") return "x";
	if (e === "left" || e === "right") return "y";
}
function rl(e, t) {
	let n = e.length > 1 && tl(e[0].toLowerCase());
	return !n || !t || n === "r" === hr(t.prototype) ? n : void 0;
}
function il(e, t) {
	let n = Kc.scales.get(t), r = J.scales[t] || {};
	return rl(e, n) || r.axis || nl(r.position) || (n && hr(n.prototype) ? "r" : void 0);
}
function al(e, t, n) {
	if (tl(e)) return e;
	let r = t.axis || nl(t.position) || n || il(e, t.type);
	if (r) return r;
	throw Error(`Cannot determine type of '${e}' axis. Please provide 'axis' or 'position' option.`);
}
function ol(e, t) {
	let n = (t.data && t.data.datasets || []).find((t) => t.xAxisID === e || t.yAxisID === e || t.rAxisID === e);
	if (n) return [
		"x",
		"y",
		"r"
	].find((t) => n[t + "AxisID"] === e);
}
var sl = (e) => L(e) && mr(e, "type");
function cl(e, t, n) {
	let r = ja[e.type] || { scales: {} }, i = t.scales || {}, a = Qc(e.type, t), o = Object.create(null), s = Object.create(null);
	return Object.keys(i).forEach((t) => {
		let c = i[t];
		if (!L(c)) return console.error(`Invalid scale configuration for scale: ${t}`);
		if (c._proxy) return console.warn(`Ignoring resolver passed as options for scale: ${t}`);
		let l = al(t, c, ol(t, e)), u = el(l, a), d = r.scales || {}, f = n.get(c) || { implied: !1 };
		o[t] = nr(Object.create(null), [{ axis: l }, c]), s[t] = {
			chart: [d[l], d[u]],
			datasets: [],
			scaleType: void 0,
			implied: f.implied
		}, n.set(o[t], f);
	}), e.data.datasets.forEach((r) => {
		let a = r.type || e.type, c = r.indexAxis || Qc(a, t), l = (ja[a] || {}).scales || {};
		Object.keys(l).forEach((e) => {
			let t = $c(e, c), a = r[t + "AxisID"] || t;
			if (!o[a]) {
				let e = n.get(i[a]) || { implied: !0 };
				o[a] = nr(Object.create(null), [{ axis: t }, i[a]]), s[a] = {
					chart: [],
					datasets: [],
					scaleType: void 0,
					implied: e.implied
				}, n.set(o[a], e);
			}
			s[a].datasets.push(l[e]);
		});
	}), Object.keys(o).forEach((e) => {
		let { chart: t, datasets: n } = s[e], r = sl(o[e]) ? o[e] : t.find(sl) || n.find(sl);
		s[e].scaleType = J.scales[r && r.type];
	}), {
		stored: o,
		sources: s
	};
}
function ll(e) {
	let t = Object.create(null);
	return Object.keys(e).forEach((n) => {
		let { chart: r, datasets: i, scaleType: a, implied: o } = e[n], s = t[n] = Object.create(null);
		o || nr(s, r), nr(s, i), nr(s, a);
	}), { scales: t };
}
function ul(e, t, n) {
	let { stored: r, sources: i } = cl(e, t, n);
	return Object.keys(r).forEach((e) => {
		let { chart: t, datasets: n, scaleType: a } = i[e];
		nr(r[e], t), nr(r[e], n), nr(r[e], [a, J.scale]);
	}), t.scales = r, i;
}
function dl(e, t) {
	let n = e.options ||= {};
	return n.plugins = B(n.plugins, {}), ul(e, n, t);
}
function fl(e) {
	return e ||= {}, e.datasets = e.datasets || [], e.labels = e.labels || [], e;
}
function pl(e) {
	return e ||= {}, e.data = fl(e.data), e;
}
var ml = /* @__PURE__ */ new Map(), hl = /* @__PURE__ */ new Set();
function gl(e, t) {
	let n = ml.get(e);
	return n || (n = t(), ml.set(e, n), hl.add(n)), n;
}
var _l = (e, t, n) => {
	let r = sr(t, n);
	r !== void 0 && e.add(r);
}, vl = class {
	constructor(e) {
		this._config = pl(e), this._scaleRecords = /* @__PURE__ */ new WeakMap(), this._scaleSources = dl(this._config, this._scaleRecords), this._derived = void 0, this._scopeCache = /* @__PURE__ */ new Map(), this._resolverCache = /* @__PURE__ */ new Map();
	}
	get _derivedOptions() {
		return this._derived ||= ll(this._scaleSources);
	}
	get platform() {
		return this._config.platform;
	}
	get type() {
		return this._config.type;
	}
	set type(e) {
		this._config.type = e;
	}
	get data() {
		return this._config.data;
	}
	set data(e) {
		this._config.data = fl(e);
	}
	get options() {
		return this._config.options;
	}
	set options(e) {
		this._config.options = e;
	}
	get plugins() {
		return this._config.plugins;
	}
	update() {
		let e = this._config;
		this.clearCache(), this._scaleSources = dl(e, this._scaleRecords), this._derived = void 0;
	}
	clearCache() {
		this._scopeCache.clear(), this._resolverCache.clear();
	}
	datasetScopeKeys(e) {
		return gl(e, () => [[`datasets.${e}`, ""]]);
	}
	datasetAnimationScopeKeys(e, t) {
		return gl(`${e}.transition.${t}`, () => [[`datasets.${e}.transitions.${t}`, `transitions.${t}`], [`datasets.${e}`, ""]]);
	}
	datasetElementScopeKeys(e, t) {
		return gl(`${e}-${t}`, () => [[
			`datasets.${e}.elements.${t}`,
			`datasets.${e}`,
			`elements.${t}`,
			""
		]]);
	}
	pluginScopeKeys(e) {
		let t = e.id;
		return gl(`${this.type}-plugin-${t}`, () => [[`plugins.${t}`, ...e.additionalOptionScopes || []]]);
	}
	_cachedScopes(e, t) {
		let n = this._scopeCache, r = n.get(e);
		return (!r || t) && (r = /* @__PURE__ */ new Map(), n.set(e, r)), r;
	}
	getOptionScopes(e, t, n) {
		let { options: r, type: i } = this, a = this._cachedScopes(e, n), o = a.get(t);
		if (o) return o;
		let s = /* @__PURE__ */ new Set();
		t.forEach((t) => {
			e && (s.add(e), t.forEach((t) => _l(s, e, t))), t.forEach((e) => _l(s, r, e)), t.forEach((e) => _l(s, ja[i] || {}, e)), t.forEach((e) => _l(s, J, e)), t.forEach((e) => _l(s, Ma, e));
		});
		let c = Array.from(s);
		return c.length === 0 && c.push(Object.create(null)), hl.has(t) && a.set(t, c), c;
	}
	chartOptionScopes() {
		let { options: e, type: t } = this;
		return [
			e,
			ja[t] || {},
			J.datasets[t] || {},
			{ type: t },
			J,
			Ma
		];
	}
	resolveNamedOptions(e, t, n, r = [""]) {
		let i = { $shared: !0 }, { resolver: a, subPrefixes: o } = yl(this._resolverCache, e, r), s = a;
		if (xl(a, t)) {
			i.$shared = !1, n = ur(n) ? n() : n;
			let t = this.createResolver(e, n, o);
			s = fi(a, n, t);
		}
		for (let e of t) i[e] = s[e];
		return i;
	}
	createResolver(e, t, n = [""], r) {
		let { resolver: i } = yl(this._resolverCache, e, n);
		return L(t) ? fi(i, t, void 0, r) : i;
	}
};
function yl(e, t, n) {
	let r = e.get(t);
	r || (r = /* @__PURE__ */ new Map(), e.set(t, r));
	let i = n.join(), a = r.get(i);
	return a || (a = {
		resolver: di(t, n),
		subPrefixes: n.filter((e) => !e.toLowerCase().includes("hover"))
	}, r.set(i, a)), a;
}
var bl = (e) => L(e) && Object.getOwnPropertyNames(e).some((t) => ur(e[t]));
function xl(e, t) {
	let { isScriptable: n, isIndexable: r } = pi(e);
	for (let i of t) {
		let t = n(i), a = r(i), o = (a || t) && e[i];
		if (t && (ur(o) || bl(o)) || a && I(o)) return !0;
	}
	return !1;
}
var Sl = "4.6.3", Cl = [
	"top",
	"bottom",
	"left",
	"right",
	"chartArea"
];
function wl(e, t) {
	return e === "top" || e === "bottom" || Cl.indexOf(e) === -1 && t === "x";
}
function Tl(e, t) {
	return function(n, r) {
		return n[e] === r[e] ? n[t] - r[t] : n[e] - r[e];
	};
}
function El(e) {
	let t = e.chart, n = t.options.animation;
	t.notifyPlugins("afterRender"), V(n && n.onComplete, [e], t);
}
function Dl(e) {
	let t = e.chart, n = t.options.animation;
	V(n && n.onProgress, [e], t);
}
function Ol(e) {
	return Vi() && typeof e == "string" ? e = document.getElementById(e) : e && e.length && (e = e[0]), e && e.canvas && (e = e.canvas), e;
}
var kl = {}, Al = (e) => {
	let t = Ol(e);
	return Object.values(kl).filter((e) => e.canvas === t).pop();
};
function jl(e, t, n) {
	let r = Object.keys(e);
	for (let i of r) {
		let r = +i;
		if (r >= t) {
			let a = e[i];
			delete e[i], (n > 0 || r > t) && (e[r + n] = a);
		}
	}
}
function Ml(e, t, n, r) {
	return !n || e.type === "mouseout" ? null : r ? t : e;
}
var Nl = class {
	static defaults = J;
	static instances = kl;
	static overrides = ja;
	static registry = Kc;
	static version = Sl;
	static getChart = Al;
	static register(...e) {
		Kc.add(...e), Pl();
	}
	static unregister(...e) {
		Kc.remove(...e), Pl();
	}
	constructor(e, t) {
		let n = this.config = new vl(t), r = Ol(e), i = Al(r);
		if (i) throw Error("Canvas is already in use. Chart with ID '" + i.id + "' must be destroyed before the canvas with ID '" + i.canvas.id + "' can be reused.");
		let a = n.createResolver(n.chartOptionScopes(), this.getContext());
		this.platform = new (n.platform || (hc(r)))(), this.platform.updateConfig(n);
		let o = this.platform.acquireContext(r, a.aspectRatio), s = o && o.canvas, c = s && s.height, l = s && s.width;
		this.id = Yn(), this.ctx = o, this.canvas = s, this.width = l, this.height = c, this._options = a, this._aspectRatio = this.aspectRatio, this._layers = [], this._metasets = [], this._metasetByDataset = /* @__PURE__ */ new Map(), this._stacks = void 0, this.boxes = [], this.currentDevicePixelRatio = void 0, this.chartArea = void 0, this._active = [], this._activeSetByCode = !1, this._lastEvent = void 0, this._listeners = {}, this._responsiveListeners = void 0, this._sortedMetasets = [], this.scales = {}, this._plugins = new qc(), this.$proxies = {}, this._hiddenIndices = {}, this.attached = !1, this._animationsDisabled = void 0, this.$context = void 0, this._doResize = da((e) => this.update(e), a.resizeDelay || 0), this._dataChanges = [], kl[this.id] = this, !o || !s ? console.error("Failed to create chart: can't acquire context from the given item") : (So.listen(this, "complete", El), So.listen(this, "progress", Dl), this._initialize(), this.attached && this.update());
	}
	get aspectRatio() {
		let { options: { aspectRatio: e, maintainAspectRatio: t }, width: n, height: r, _aspectRatio: i } = this;
		return F(e) ? t && i ? i : r ? n / r : null : e;
	}
	get data() {
		return this.config.data;
	}
	set data(e) {
		this.config.data = e;
	}
	get options() {
		return this._options;
	}
	set options(e) {
		this.config.options = e;
	}
	get registry() {
		return Kc;
	}
	_initialize() {
		return this.notifyPlugins("beforeInit"), this.options.responsive ? this.resize() : na(this, this.options.devicePixelRatio), this.bindEvents(), this.notifyPlugins("afterInit"), this;
	}
	clear() {
		return Ur(this.canvas, this.ctx), this;
	}
	stop() {
		return So.stop(this), this;
	}
	resize(e, t) {
		So.running(this) ? this._resizeBeforeDraw = {
			width: e,
			height: t
		} : this._resize(e, t);
	}
	_resize(e, t) {
		let n = this.options, r = this.canvas, i = n.maintainAspectRatio && this.aspectRatio, a = this.platform.getMaximumSize(r, e, t, i), o = n.devicePixelRatio || this.platform.getDevicePixelRatio(), s = this.width ? "resize" : "attach";
		this.width = a.width, this.height = a.height, this._aspectRatio = this.aspectRatio, na(this, o, !0) && (this.notifyPlugins("resize", { size: a }), V(n.onResize, [this, a], this), this.attached && this.canvas && (s === "attach" || !this.chartArea ? this.update(s) : this._doResize(s) && this.render()));
	}
	ensureScalesHaveIDs() {
		H(this.options.scales || {}, (e, t) => {
			e.id = t;
		});
	}
	buildOrUpdateScales() {
		let e = this.options, t = e.scales, n = this.scales, r = Object.keys(n).reduce((e, t) => (e[t] = !1, e), {}), i = [];
		t && (i = i.concat(Object.keys(t).map((e) => {
			let n = t[e], r = al(e, n), i = r === "r", a = r === "x";
			return {
				options: n,
				dposition: i ? "chartArea" : a ? "bottom" : "left",
				dtype: i ? "radialLinear" : a ? "category" : "linear"
			};
		}))), H(i, (t) => {
			let i = t.options, a = i.id, o = al(a, i), s = B(i.type, t.dtype);
			(i.position === void 0 || wl(i.position, o) !== wl(t.dposition)) && (i.position = t.dposition), r[a] = !0;
			let c = null;
			a in n && n[a].type === s ? c = n[a] : (c = new (Kc.getScale(s))({
				id: a,
				type: s,
				ctx: this.ctx,
				chart: this
			}), n[c.id] = c), c.init(i, e);
		}), H(r, (e, t) => {
			e || delete n[t];
		}), H(n, (e) => {
			Ks.configure(this, e, e.options), Ks.addBox(this, e);
		});
	}
	_updateMetasets() {
		let e = this._metasets, t = this.data.datasets.length, n = e.length;
		if (e.sort((e, t) => e.index - t.index), n > t) {
			for (let e = t; e < n; ++e) this._destroyDatasetMeta(e);
			e.splice(t, n - t);
		}
		this._sortedMetasets = e.slice(0).sort(Tl("order", "index"));
	}
	_removeUnreferencedMetasets() {
		let { _metasets: e, data: { datasets: t } } = this;
		e.length > t.length && delete this._stacks;
		let n = new Set(t);
		e.forEach((e, t) => {
			n.has(e._dataset) || this._destroyDatasetMeta(t);
		});
	}
	buildOrUpdateControllers() {
		let e = [], t = this.data.datasets, n, r;
		for (this._removeUnreferencedMetasets(), n = 0, r = t.length; n < r; n++) {
			let r = t[n], i = this.getDatasetMeta(n), a = r.type || this.config.type;
			if (i.type && i.type !== a && (this._destroyDatasetMeta(this._metasets.indexOf(i)), i = this.getDatasetMeta(n)), i.type = a, i.indexAxis = r.indexAxis || Qc(a, this.options), i.order = r.order || 0, i.index = n, i.label = "" + r.label, i.visible = this.isDatasetVisible(n), i.controller) i.controller.updateIndex(n), i.controller.linkScales();
			else {
				let t = Kc.getController(a), { datasetElementType: r, dataElementType: o } = J.datasets[a];
				Object.assign(t, {
					dataElementType: Kc.getElement(o),
					datasetElementType: r && Kc.getElement(r)
				}), i.controller = new t(this, n), e.push(i.controller);
			}
		}
		return this._updateMetasets(), e;
	}
	_resetElements() {
		H(this.data.datasets, (e, t) => {
			this.getDatasetMeta(t).controller.reset();
		}, this);
	}
	reset() {
		this._resetElements(), this.notifyPlugins("reset");
	}
	update(e) {
		let t = this.config;
		t.update();
		let n = this._options = t.createResolver(t.chartOptionScopes(), this.getContext()), r = this._animationsDisabled = !n.animation;
		if (this._updateScales(), this._checkEventBindings(), this._updateHiddenIndices(), this._plugins.invalidate(), this.notifyPlugins("beforeUpdate", {
			mode: e,
			cancelable: !0
		}) === !1) return;
		let i = this.buildOrUpdateControllers();
		this.notifyPlugins("beforeElementsUpdate");
		let a = 0;
		for (let e = 0, t = this.data.datasets.length; e < t; e++) {
			let { controller: t } = this.getDatasetMeta(e), n = !r && i.indexOf(t) === -1;
			t.buildOrUpdateElements(n), a = Math.max(+t.getMaxOverflow(), a);
		}
		a = this._minPadding = n.layout.autoPadding ? a : 0, this._updateLayout(a), r || H(i, (e) => {
			e.reset();
		}), this._deactivateHidden(), this._updateDatasets(e), this.notifyPlugins("afterUpdate", { mode: e }), this._layers.sort(Tl("z", "_idx")), this._replayActive(), this.render();
	}
	_deactivateHidden() {
		let e = this._active;
		if (!e.length) return;
		let t = this._activeFilter(), n = [], r = /* @__PURE__ */ new Set(), i, a;
		for (let o of e) t(o) ? n.push(o) : (o.datasetIndex !== i && (i = o.datasetIndex, r.add(i), a = this.data.datasets[i] && this.getDatasetMeta(i).controller), a ? a._clearHoverStyle(o.element, o.index) : o.element.active = !1);
		n.length !== e.length && (this._active = n, this.options.hover.mode === "dataset" && this._deactivateDatasetElements(r, n));
	}
	_deactivateDatasetElements(e, t) {
		for (let { datasetIndex: n } of t) e.delete(n);
		for (let t of e) {
			let e = this.data.datasets[t] && this.getDatasetMeta(t);
			e && e.dataset && (e.dataset.active = !1);
		}
	}
	_replayActive() {
		let { _active: e, _lastEvent: t } = this;
		t ? this._eventHandler(t, !0) : e.length && this._updateHoverStyles(e, e, !0);
	}
	_updateScales() {
		H(this.scales, (e) => {
			Ks.removeBox(this, e);
		}), this.ensureScalesHaveIDs(), this.buildOrUpdateScales();
	}
	_checkEventBindings() {
		let e = this.options;
		dr(new Set(Object.keys(this._listeners)), new Set(e.events)) && !!this._responsiveListeners === e.responsive || (this.unbindEvents(), this.bindEvents());
	}
	_updateHiddenIndices() {
		let { _hiddenIndices: e } = this, t = this._getUniformDataChanges() || [];
		for (let { method: n, start: r, count: i } of t) jl(e, r, n === "_removeElements" ? -i : i);
	}
	_getUniformDataChanges() {
		let e = this._dataChanges;
		if (!e || !e.length) return;
		this._dataChanges = [];
		let t = this.data.datasets.length, n = (t) => new Set(e.filter((e) => e[0] === t).map((e, t) => t + "," + e.splice(1).join(","))), r = n(0);
		for (let e = 1; e < t; e++) if (!dr(r, n(e))) return;
		return Array.from(r).map((e) => e.split(",")).map((e) => ({
			method: e[1],
			start: +e[2],
			count: +e[3]
		}));
	}
	_updateLayout(e) {
		if (this.notifyPlugins("beforeLayout", { cancelable: !0 }) === !1) return;
		Ks.update(this, this.width, this.height, e);
		let t = this.chartArea, n = t.width <= 0 || t.height <= 0;
		this._layers = [], H(this.boxes, (e) => {
			n && e.position === "chartArea" || (e.configure && e.configure(), this._layers.push(...e._layers()));
		}, this), this._layers.forEach((e, t) => {
			e._idx = t;
		}), this.notifyPlugins("afterLayout");
	}
	_updateDatasets(e) {
		if (this.notifyPlugins("beforeDatasetsUpdate", {
			mode: e,
			cancelable: !0
		}) !== !1) {
			for (let e = 0, t = this.data.datasets.length; e < t; ++e) this.getDatasetMeta(e).controller.configure();
			for (let t = 0, n = this.data.datasets.length; t < n; ++t) this._updateDataset(t, ur(e) ? e({ datasetIndex: t }) : e);
			this.notifyPlugins("afterDatasetsUpdate", { mode: e });
		}
	}
	_updateDataset(e, t) {
		let n = this.getDatasetMeta(e), r = {
			meta: n,
			index: e,
			mode: t,
			cancelable: !0
		};
		this.notifyPlugins("beforeDatasetUpdate", r) !== !1 && (n.controller._update(t), r.cancelable = !1, this.notifyPlugins("afterDatasetUpdate", r));
	}
	render() {
		this.notifyPlugins("beforeRender", { cancelable: !0 }) !== !1 && (So.has(this) ? this.attached && !So.running(this) && So.start(this) : (this.draw(), El({ chart: this })));
	}
	draw() {
		let e;
		if (this._resizeBeforeDraw) {
			let { width: e, height: t } = this._resizeBeforeDraw;
			this._resizeBeforeDraw = null, this._resize(e, t);
		}
		if (this.clear(), this.width <= 0 || this.height <= 0 || this.notifyPlugins("beforeDraw", { cancelable: !0 }) === !1) return;
		let t = this._layers;
		for (e = 0; e < t.length && t[e].z <= 0; ++e) t[e].draw(this.chartArea);
		for (this._drawDatasets(); e < t.length; ++e) t[e].draw(this.chartArea);
		this.notifyPlugins("afterDraw");
	}
	_getSortedDatasetMetas(e) {
		let t = this._sortedMetasets, n = [], r, i;
		for (r = 0, i = t.length; r < i; ++r) {
			let i = t[r];
			(!e || i.visible) && n.push(i);
		}
		return n;
	}
	getSortedVisibleDatasetMetas() {
		return this._getSortedDatasetMetas(!0);
	}
	_drawDatasets() {
		if (this.notifyPlugins("beforeDatasetsDraw", { cancelable: !0 }) === !1) return;
		let e = this.getSortedVisibleDatasetMetas();
		for (let t = e.length - 1; t >= 0; --t) this._drawDataset(e[t]);
		this.notifyPlugins("afterDatasetsDraw");
	}
	_drawDataset(e) {
		let t = this.ctx, n = {
			meta: e,
			index: e.index,
			cancelable: !0
		}, r = xo(this, e);
		this.notifyPlugins("beforeDatasetDraw", n) !== !1 && (r && qr(t, r), e.controller.draw(), r && Jr(t), n.cancelable = !1, this.notifyPlugins("afterDatasetDraw", n));
	}
	isPointInArea(e) {
		return Kr(e, this.chartArea, this._minPadding);
	}
	getElementsAtEventForMode(e, t, n, r) {
		let i = ks.modes[t];
		return typeof i == "function" ? i(this, e, n, r) : [];
	}
	getDatasetMeta(e) {
		let t = this.data.datasets[e], n = this._metasetByDataset.get(t);
		return n || (n = {
			type: null,
			data: [],
			dataset: null,
			controller: null,
			hidden: null,
			xAxisID: null,
			yAxisID: null,
			order: t && t.order || 0,
			index: e,
			_dataset: t,
			_parsed: [],
			_sorted: !1
		}, this._metasets.push(n), this._metasetByDataset.set(t, n)), n;
	}
	getContext() {
		return this.$context ||= Xa(null, {
			chart: this,
			type: "chart"
		});
	}
	getVisibleDatasetCount() {
		return this.getSortedVisibleDatasetMetas().length;
	}
	isDatasetVisible(e) {
		let t = this.data.datasets[e];
		if (!t) return !1;
		let n = this.getDatasetMeta(e);
		return typeof n.hidden == "boolean" ? !n.hidden : !t.hidden;
	}
	setDatasetVisibility(e, t) {
		let n = this.getDatasetMeta(e);
		n.hidden = !t;
	}
	toggleDataVisibility(e) {
		this._hiddenIndices[e] = !this._hiddenIndices[e];
	}
	getDataVisibility(e) {
		return !this._hiddenIndices[e];
	}
	_updateVisibility(e, t, n) {
		let r = n ? "show" : "hide", i = this.getDatasetMeta(e), a = i.controller._resolveAnimations(void 0, r);
		lr(t) ? (i.data[t].hidden = !n, this.update()) : (this.setDatasetVisibility(e, n), a.update(i, { visible: n }), this.update((t) => t.datasetIndex === e ? r : void 0));
	}
	hide(e, t) {
		this._updateVisibility(e, t, !1);
	}
	show(e, t) {
		this._updateVisibility(e, t, !0);
	}
	_destroyDatasetMeta(e) {
		let t = this._metasets[e];
		t && (t.controller && t.controller._destroy(), this._metasetByDataset.delete(t._dataset)), delete this._metasets[e];
	}
	_stop() {
		let e, t;
		for (this.stop(), So.remove(this), e = 0, t = this.data.datasets.length; e < t; ++e) this._destroyDatasetMeta(e);
	}
	destroy() {
		this.notifyPlugins("beforeDestroy");
		let { canvas: e, ctx: t } = this;
		this._stop(), this._doResize.cancel(), this.config.clearCache(), e && (this.unbindEvents(), Ur(e, t), this.platform.releaseContext(t), this.canvas = null, this.ctx = null), delete kl[this.id], this.notifyPlugins("afterDestroy");
	}
	toBase64Image(...e) {
		return this.canvas.toDataURL(...e);
	}
	bindEvents() {
		this.bindUserEvents(), this.options.responsive ? this.bindResponsiveEvents() : this.attached = !0;
	}
	bindUserEvents() {
		let e = this._listeners, t = this.platform, n = (n, r) => {
			t.addEventListener(this, n, r), e[n] = r;
		}, r = (e, t, n) => {
			e.offsetX = t, e.offsetY = n, this._eventHandler(e);
		};
		H(this.options.events, (e) => n(e, r));
	}
	bindResponsiveEvents() {
		this._responsiveListeners ||= {};
		let e = this._responsiveListeners, t = this.platform, n = (n, r) => {
			t.addEventListener(this, n, r), e[n] = r;
		}, r = (n, r) => {
			e[n] && (t.removeEventListener(this, n, r), delete e[n]);
		}, i = (e, t) => {
			this.canvas && this.resize(e, t);
		}, a, o = () => {
			r("attach", o), this.attached = !0, this.resize(), n("resize", i), n("detach", a);
		};
		a = () => {
			this.attached = !1, r("resize", i), this._stop(), this._resize(0, 0), n("attach", o);
		}, t.isAttached(this.canvas) ? o() : a();
	}
	unbindEvents() {
		H(this._listeners, (e, t) => {
			this.platform.removeEventListener(this, t, e);
		}), this._listeners = {}, H(this._responsiveListeners, (e, t) => {
			this.platform.removeEventListener(this, t, e);
		}), this._responsiveListeners = void 0;
	}
	updateHoverStyle(e, t, n) {
		let r = n ? "set" : "remove", i, a, o, s;
		for (t === "dataset" && (i = this.getDatasetMeta(e[0].datasetIndex), i.controller["_" + r + "DatasetHoverStyle"]()), o = 0, s = e.length; o < s; ++o) {
			a = e[o];
			let t = a && this.getDatasetMeta(a.datasetIndex).controller;
			t && t[r + "HoverStyle"](a.element, a.datasetIndex, a.index);
		}
	}
	getActiveElements() {
		return this._active || [];
	}
	setActiveElements(e) {
		let t = this._active || [], n = this._filterActive(e.map(({ datasetIndex: e, index: t }) => {
			let n = this.getDatasetMeta(e);
			if (!n) throw Error("No dataset found at index " + e);
			return {
				datasetIndex: e,
				element: n.data[t],
				index: t
			};
		}).filter(({ element: e }) => e));
		this._activeSetByCode = !0, Zn(n, t) || (this._active = n, this._lastEvent = null, this._updateHoverStyles(n, t));
	}
	notifyPlugins(e, t, n) {
		return this._plugins.notify(this, e, t, n);
	}
	isPluginEnabled(e) {
		return this._plugins._cache.filter((t) => t.plugin.id === e).length === 1;
	}
	_updateHoverStyles(e, t, n) {
		let r = this.options.hover, i = (e, t) => e.filter((e) => !t.some((t) => e.datasetIndex === t.datasetIndex && e.index === t.index)), a = i(t, e), o = n ? e : i(e, t);
		a.length && this.updateHoverStyle(a, r.mode, !1), o.length && r.mode && this.updateHoverStyle(o, r.mode, !0);
	}
	_activeFilter() {
		let e, t;
		return (n) => (n.datasetIndex !== e && (e = n.datasetIndex, t = this.isDatasetVisible(e) && this.getDatasetMeta(e).controller), !!t && !!t._cachedMeta.data[n.index] && t._isDataVisible(n.index));
	}
	_filterActive(e) {
		return e.length ? e.filter(this._activeFilter()) : e;
	}
	_eventHandler(e, t) {
		let n = {
			event: e,
			replay: t,
			cancelable: !0,
			inChartArea: this.isPointInArea(e)
		}, r = (t) => (t.options.events || this.options.events).includes(e.native.type);
		if (this.notifyPlugins("beforeEvent", n, r) === !1) return;
		let i = this._handleEvent(e, t, n.inChartArea);
		return n.cancelable = !1, this.notifyPlugins("afterEvent", n, r), (i || n.changed) && this.render(), this;
	}
	_handleEvent(e, t, n) {
		let { _active: r = [], options: i } = this, a = t, o = this._filterActive(this._getActiveElements(e, r, n, a)), s = r, c = fr(e, i.events), l = Ml(e, this._lastEvent, n, c);
		n && (this._lastEvent = null, V(i.onHover, [
			e,
			o,
			this
		], this), c && V(i.onClick, [
			e,
			o,
			this
		], this), o = this._filterActive(o), s = this._active);
		let u = !Zn(o, s);
		return (u || t) && (this._active = o, this._updateHoverStyles(o, s, t)), pr(n, t, u) && (this._activeSetByCode = !1), this._lastEvent = l, u;
	}
	_getActiveElements(e, t, n, r) {
		if (e.type === "mouseout") return [];
		if (!n) return this._activeSetByCode ? t : [];
		let i = this.options.hover;
		return this.getElementsAtEventForMode(e, i.mode, i, r);
	}
};
function Pl() {
	return H(Nl.instances, (e) => e._plugins.invalidate());
}
function Fl(e, t, n = t) {
	e.lineCap = B(n.borderCapStyle, t.borderCapStyle), e.setLineDash(B(n.borderDash, t.borderDash)), e.lineDashOffset = B(n.borderDashOffset, t.borderDashOffset), e.lineJoin = B(n.borderJoinStyle, t.borderJoinStyle), e.lineWidth = B(n.borderWidth, t.borderWidth), e.strokeStyle = B(n.borderColor, t.borderColor);
}
function Il(e, t, n) {
	e.lineTo(n.x, n.y);
}
function Ll(e) {
	return e.stepped ? Yr : e.tension || e.cubicInterpolationMode === "monotone" ? Xr : Il;
}
function Rl(e, t, n = {}) {
	let r = e.length, { start: i = 0, end: a = r - 1 } = n, { start: o, end: s } = t, c = Math.max(i, o), l = Math.min(a, s), u = i < o && a < o || i > s && a > s;
	return {
		count: r,
		start: c,
		loop: t.loop,
		ilen: l < c && !u ? r + l - c : l - c
	};
}
function zl(e, t, n, r) {
	let { points: i, options: a } = t, { count: o, start: s, loop: c, ilen: l } = Rl(i, n, r), u = Ll(a), { move: d = !0, reverse: f } = r || {}, p, m, h;
	for (p = 0; p <= l; ++p) m = i[(s + (f ? l - p : p)) % o], m.skip || (d ? (e.moveTo(m.x, m.y), d = !1) : u(e, h, m, f, a.stepped), h = m);
	return c && (m = i[(s + (f ? l : 0)) % o], u(e, h, m, f, a.stepped)), !!c;
}
function Bl(e, t, n, r) {
	let i = t.points, { count: a, start: o, ilen: s } = Rl(i, n, r), { move: c = !0, reverse: l } = r || {}, u = 0, d = 0, f, p, m, h, g, _;
	for (c && (p = i[(o + (l ? s : 0)) % a], e.moveTo(p.x, p.y)), f = 0; f <= s; ++f) {
		if (p = i[(o + (l ? s - f : f)) % a], p.skip) continue;
		let t = p.x, n = p.y, r = t | 0;
		r === m ? (n < h ? h = n : n > g && (g = n), u = (d * u + t) / ++d) : (Vl(e, u, h, g, _), e.lineTo(t, n), m = r, d = 0, h = g = n), _ = n;
	}
	Vl(e, u, h, g, _);
}
function Vl(e, t, n, r, i) {
	n !== r && (e.lineTo(t, r), e.lineTo(t, n), e.lineTo(t, i));
}
function Hl(e) {
	let t = e.options, n = t.borderDash && t.borderDash.length;
	return !e._decimated && !e._loop && !t.tension && t.cubicInterpolationMode !== "monotone" && !t.stepped && !n ? Bl : zl;
}
function Ul(e) {
	return e.stepped ? _a : e.tension || e.cubicInterpolationMode === "monotone" ? va : ga;
}
function Wl(e, t, n, r) {
	let i = t._path;
	i || (i = t._path = new Path2D(), t.path(i, n, r) && i.closePath()), Fl(e, t.options), e.stroke(i);
}
function Gl(e, t, n, r) {
	let { segments: i, options: a } = t, o = Hl(t);
	for (let s of i) Fl(e, a, s.style), e.beginPath(), o(e, t, s, {
		start: n,
		end: n + r - 1
	}) && e.closePath(), e.stroke();
}
var Kl = typeof Path2D == "function";
function ql(e, t, n, r) {
	Kl && !t.options.segment ? Wl(e, t, n, r) : Gl(e, t, n, r);
}
var Jl = class extends gc {
	static id = "line";
	static defaults = {
		borderCapStyle: "butt",
		borderDash: [],
		borderDashOffset: 0,
		borderJoinStyle: "miter",
		borderWidth: 3,
		capBezierPoints: !0,
		cubicInterpolationMode: "default",
		fill: !1,
		spanGaps: !1,
		stepped: !1,
		tension: 0
	};
	static defaultRoutes = {
		backgroundColor: "backgroundColor",
		borderColor: "borderColor"
	};
	static descriptors = {
		_scriptable: !0,
		_indexable: (e) => e !== "borderDash" && e !== "fill"
	};
	constructor(e) {
		super(), this.animated = !0, this.options = void 0, this._chart = void 0, this._loop = void 0, this._fullLoop = void 0, this._path = void 0, this._points = void 0, this._segments = void 0, this._decimated = !1, this._pointsUpdated = !1, this._datasetIndex = void 0, e && Object.assign(this, e);
	}
	updateControlPoints(e, t) {
		let n = this.options;
		if ((n.tension || n.cubicInterpolationMode === "monotone") && !n.stepped && !this._pointsUpdated) {
			let r = n.spanGaps ? this._loop : this._fullLoop;
			Bi(this._points, n, e, r, t), this._pointsUpdated = !0;
		}
	}
	set points(e) {
		this._points = e, delete this._segments, delete this._path, this._pointsUpdated = !1;
	}
	get points() {
		return this._points;
	}
	get segments() {
		return this._segments ||= mo(this, this.options.segment);
	}
	first() {
		let e = this.segments, t = this.points;
		return e.length && t[e[0].start];
	}
	last() {
		let e = this.segments, t = this.points, n = e.length;
		return n && t[e[n - 1].end];
	}
	interpolate(e, t) {
		let n = this.options, r = e[t], i = this.points, a = uo(this, {
			property: t,
			start: r,
			end: r
		});
		if (!a.length) return;
		let o = [], s = Ul(n), c, l;
		for (c = 0, l = a.length; c < l; ++c) {
			let { start: l, end: u } = a[c], d = i[l], f = i[u];
			if (d === f) {
				o.push(d);
				continue;
			}
			let p = s(d, f, Math.abs((r - d[t]) / (f[t] - d[t])), n.stepped);
			p[t] = e[t], o.push(p);
		}
		return o.length === 1 ? o[0] : o;
	}
	pathSegment(e, t, n) {
		return Hl(this)(e, this, t, n);
	}
	path(e, t, n) {
		let r = this.segments, i = Hl(this), a = this._loop;
		t ||= 0, n ||= this.points.length - t;
		for (let o of r) a &= i(e, this, o, {
			start: t,
			end: t + n - 1
		});
		return !!a;
	}
	draw(e, t, n, r) {
		let i = this.options || {};
		(this.points || []).length && i.borderWidth && (e.save(), ql(e, this, n, r), e.restore()), this.animated && (this._pointsUpdated = !1, this._path = void 0);
	}
};
function Yl(e, t, n, r) {
	let i = e.options, { [n]: a } = e.getProps([n], r);
	return Math.abs(t - a) < i.radius + i.hitRadius;
}
var Xl = class extends gc {
	static id = "point";
	parsed;
	skip;
	stop;
	static defaults = {
		borderWidth: 1,
		hitRadius: 1,
		hoverBorderWidth: 1,
		hoverRadius: 4,
		pointStyle: "circle",
		radius: 3,
		rotation: 0
	};
	static defaultRoutes = {
		backgroundColor: "backgroundColor",
		borderColor: "borderColor"
	};
	constructor(e) {
		super(), this.options = void 0, this.parsed = void 0, this.skip = void 0, this.stop = void 0, e && Object.assign(this, e);
	}
	inRange(e, t, n) {
		let r = this.options, { x: i, y: a } = this.getProps(["x", "y"], n);
		return (e - i) ** 2 + (t - a) ** 2 < (r.hitRadius + r.radius) ** 2;
	}
	inXRange(e, t) {
		return Yl(this, e, "x", t);
	}
	inYRange(e, t) {
		return Yl(this, e, "y", t);
	}
	getCenterPoint(e) {
		let { x: t, y: n } = this.getProps(["x", "y"], e);
		return {
			x: t,
			y: n
		};
	}
	size(e) {
		e = e || this.options || {};
		let t = e.radius || 0;
		t = Math.max(t, t && e.hoverRadius || 0);
		let n = t && e.borderWidth || 0;
		return (t + n) * 2;
	}
	draw(e, t) {
		let n = this.options;
		this.skip || n.radius < .1 || !Kr(this, t, this.size(n) / 2) || (e.strokeStyle = n.borderColor, e.lineWidth = n.borderWidth, e.fillStyle = n.backgroundColor, Wr(e, n, this.x, this.y));
	}
	getRange() {
		let e = this.options || {};
		return e.radius + e.hitRadius;
	}
};
function Zl(e, t) {
	let { x: n, y: r, base: i, width: a, height: o } = e.getProps([
		"x",
		"y",
		"base",
		"width",
		"height"
	], t), s, c, l, u, d;
	return e.horizontal ? (d = o / 2, s = Math.min(n, i), c = Math.max(n, i), l = r - d, u = r + d) : (d = a / 2, s = n - d, c = n + d, l = Math.min(r, i), u = Math.max(r, i)), {
		left: s,
		top: l,
		right: c,
		bottom: u
	};
}
function Ql(e, t, n, r) {
	return e ? 0 : q(t, n, r);
}
function $l(e, t, n) {
	let r = e.options.borderWidth, i = e.borderSkipped, a = Ga(r);
	return {
		t: Ql(i.top, a.top, 0, n),
		r: Ql(i.right, a.right, 0, t),
		b: Ql(i.bottom, a.bottom, 0, n),
		l: Ql(i.left, a.left, 0, t)
	};
}
function eu(e, t, n) {
	let { enableBorderRadius: r } = e.getProps(["enableBorderRadius"]), i = e.options.borderRadius, a = Ka(i), o = Math.min(t, n), s = e.borderSkipped, c = r || L(i);
	return {
		topLeft: Ql(!c || s.top || s.left, a.topLeft, 0, o),
		topRight: Ql(!c || s.top || s.right, a.topRight, 0, o),
		bottomLeft: Ql(!c || s.bottom || s.left, a.bottomLeft, 0, o),
		bottomRight: Ql(!c || s.bottom || s.right, a.bottomRight, 0, o)
	};
}
function tu(e) {
	let t = Zl(e), n = t.right - t.left, r = t.bottom - t.top, i = $l(e, n / 2, r / 2), a = eu(e, n / 2, r / 2);
	return {
		outer: {
			x: t.left,
			y: t.top,
			w: n,
			h: r,
			radius: a
		},
		inner: {
			x: t.left + i.l,
			y: t.top + i.t,
			w: n - i.l - i.r,
			h: r - i.t - i.b,
			radius: {
				topLeft: Math.max(0, a.topLeft - Math.max(i.t, i.l)),
				topRight: Math.max(0, a.topRight - Math.max(i.t, i.r)),
				bottomLeft: Math.max(0, a.bottomLeft - Math.max(i.b, i.l)),
				bottomRight: Math.max(0, a.bottomRight - Math.max(i.b, i.r))
			}
		}
	};
}
function nu(e, t, n, r) {
	let i = t === null, a = n === null, o = e && !(i && a) && Zl(e, r);
	return o && (i || Rr(t, o.left, o.right)) && (a || Rr(n, o.top, o.bottom));
}
function ru(e) {
	return e.topLeft || e.topRight || e.bottomLeft || e.bottomRight;
}
function iu(e, t) {
	e.rect(t.x, t.y, t.w, t.h);
}
function au(e, t, n = {}) {
	let r = e.x === n.x ? 0 : -t, i = e.y === n.y ? 0 : -t, a = (e.x + e.w === n.x + n.w ? 0 : t) - r, o = (e.y + e.h === n.y + n.h ? 0 : t) - i;
	return {
		x: e.x + r,
		y: e.y + i,
		w: e.w + a,
		h: e.h + o,
		radius: e.radius
	};
}
var ou = class e extends gc {
	static id = "bar";
	static defaults = {
		borderSkipped: "start",
		borderWidth: 0,
		borderRadius: 0,
		inflateAmount: "auto",
		pointStyle: void 0
	};
	static defaultRoutes = {
		backgroundColor: "backgroundColor",
		borderColor: "borderColor"
	};
	constructor(e) {
		super(), this.options = void 0, this.horizontal = void 0, this.base = void 0, this.width = void 0, this.height = void 0, this.inflateAmount = void 0, e && Object.assign(this, e);
	}
	draw(e) {
		let { inflateAmount: t, options: { borderColor: n, backgroundColor: r } } = this, { inner: i, outer: a } = tu(this), o = ru(a.radius) ? ti : iu;
		e.save(), (a.w !== i.w || a.h !== i.h) && (e.beginPath(), o(e, au(a, t, i)), e.clip(), o(e, au(i, -t, a)), e.fillStyle = n, e.fill("evenodd")), e.beginPath(), o(e, au(i, t)), e.fillStyle = r, e.fill(), e.restore();
	}
	inRange(e, t, n) {
		return nu(this, e, t, n);
	}
	inXRange(e, t) {
		return nu(this, e, null, t);
	}
	inYRange(e, t) {
		return nu(this, null, e, t);
	}
	getCenterPoint(e) {
		let { x: t, y: n, base: r, horizontal: i } = this.getProps([
			"x",
			"y",
			"base",
			"horizontal"
		], e);
		return {
			x: i ? (t + r) / 2 : t,
			y: i ? n : (n + r) / 2
		};
	}
	_getAreaCenter(t, n) {
		if (this.getCenterPoint !== e.prototype.getCenterPoint) return;
		let r = Zl(this, n), i = Math.max(r.left, t.left), a = Math.min(r.right, t.right), o = Math.max(r.top, t.top), s = Math.min(r.bottom, t.bottom);
		return i <= a && o <= s ? {
			x: (i + a) / 2,
			y: (o + s) / 2
		} : null;
	}
	getRange(e) {
		return e === "x" ? this.width / 2 : this.height / 2;
	}
};
function su(e, t, n) {
	let r = e.segments, i = e.points, a = t.points, o = [];
	for (let e of r) {
		let { start: r, end: s } = e;
		s = uu(r, s, i);
		let c = cu(n, i[r], i[s], e.loop);
		if (!t.segments) {
			o.push({
				source: e,
				target: c,
				start: i[r],
				end: i[s]
			});
			continue;
		}
		let l = uo(t, c);
		for (let t of l) {
			let r = cu(n, a[t.start], a[t.end], t.loop), s = lo(e, i, r);
			for (let e of s) o.push({
				source: e,
				target: t,
				start: { [n]: du(c, r, "start", Math.max) },
				end: { [n]: du(c, r, "end", Math.min) }
			});
		}
	}
	return o;
}
function cu(e, t, n, r) {
	if (r) return;
	let i = t[e], a = n[e];
	return e === "angle" && (i = K(i), a = K(a)), {
		property: e,
		start: i,
		end: a
	};
}
function lu(e, t) {
	let { x: n = null, y: r = null } = e || {}, i = t.points, a = [];
	return t.segments.forEach(({ start: e, end: t }) => {
		t = uu(e, t, i);
		let o = i[e], s = i[t];
		r === null ? n !== null && (a.push({
			x: n,
			y: o.y
		}), a.push({
			x: n,
			y: s.y
		})) : (a.push({
			x: o.x,
			y: r
		}), a.push({
			x: s.x,
			y: r
		}));
	}), a;
}
function uu(e, t, n) {
	for (; t > e; t--) {
		let e = n[t];
		if (!isNaN(e.x) && !isNaN(e.y)) break;
	}
	return t;
}
function du(e, t, n, r) {
	return e && t ? r(e[n], t[n]) : e ? e[n] : t ? t[n] : 0;
}
function fu(e, t) {
	let n = [], r = !1;
	return I(e) ? (r = !0, n = e) : n = lu(e, t), n.length ? new Jl({
		points: n,
		options: { tension: 0 },
		_loop: r,
		_fullLoop: r
	}) : null;
}
function pu(e) {
	return e && e.fill !== !1;
}
function mu(e, t, n) {
	let r = e[t].fill, i = [t], a;
	if (!n) return r;
	for (; r !== !1 && i.indexOf(r) === -1;) {
		if (!R(r)) return r;
		if (a = e[r], !a) return !1;
		if (a.visible) return r;
		i.push(r), r = a.fill;
	}
	return !1;
}
function hu(e, t, n) {
	let r = yu(e);
	if (L(r)) return !isNaN(r.value) && r;
	let i = parseFloat(r);
	return R(i) && Math.floor(i) === i ? gu(r[0], t, i, n) : [
		"origin",
		"start",
		"end",
		"stack",
		"shape"
	].indexOf(r) >= 0 && r;
}
function gu(e, t, n, r) {
	return (e === "-" || e === "+") && (n = t + n), n === t || n < 0 || n >= r ? !1 : n;
}
function _u(e, t) {
	let n = null;
	return e === "start" ? n = t.bottom : e === "end" ? n = t.top : L(e) ? n = t.getPixelForValue(e.value) : t.getBasePixel && (n = t.getBasePixel()), n;
}
function vu(e, t, n) {
	return e === "start" ? n : e === "end" ? t.options.reverse ? t.min : t.max : L(e) ? e.value : t.getBaseValue();
}
function yu(e) {
	let t = e.options, n = t.fill, r = B(n && n.target, n);
	return r === void 0 && (r = !!t.backgroundColor), r === !1 || r === null ? !1 : r === !0 ? "origin" : r;
}
function bu(e) {
	let { scale: t, index: n, line: r } = e, i = [], a = r.segments, o = r.points, s = xu(t, n);
	s.push(fu({
		x: null,
		y: t.bottom
	}, r));
	for (let e = 0; e < a.length; e++) {
		let t = a[e];
		for (let e = t.start; e <= t.end; e++) Su(i, o[e], s);
	}
	return new Jl({
		points: i,
		options: {}
	});
}
function xu(e, t) {
	let n = [], r = e.getMatchingVisibleMetas("line");
	for (let e = 0; e < r.length; e++) {
		let i = r[e];
		if (i.index === t) break;
		i.hidden || n.unshift(i.dataset);
	}
	return n;
}
function Su(e, t, n) {
	let r = [];
	for (let i = 0; i < n.length; i++) {
		let { first: a, last: o, point: s } = Cu(n[i], t, "x");
		if (!(!s || a && o)) {
			if (a) r.unshift(s);
			else if (e.push(s), !o) break;
		}
	}
	e.push(...r);
}
function Cu(e, t, n) {
	let r = e.interpolate(t, n);
	if (!r) return {};
	let i = r[n], a = e.segments, o = e.points, s = !1, c = !1;
	for (let e = 0; e < a.length; e++) {
		let t = a[e], r = o[t.start][n], l = o[t.end][n];
		if (Rr(i, r, l)) {
			s = i === r, c = i === l;
			break;
		}
	}
	return {
		first: s,
		last: c,
		point: r
	};
}
var wu = class {
	constructor(e) {
		this.x = e.x, this.y = e.y, this.radius = e.radius;
	}
	pathSegment(e, t, n) {
		let { x: r, y: i, radius: a } = this;
		return t ||= {
			start: 0,
			end: W
		}, e.arc(r, i, a, t.end, t.start, !0), !n.bounds;
	}
	interpolate(e) {
		let { x: t, y: n, radius: r } = this, i = e.angle;
		return {
			x: t + Math.cos(i) * r,
			y: n + Math.sin(i) * r,
			angle: i
		};
	}
};
function Tu(e) {
	let { chart: t, fill: n, line: r } = e;
	if (R(n)) return Eu(t, n);
	if (n === "stack") return bu(e);
	if (n === "shape") return !0;
	let i = Du(e);
	return i instanceof wu ? i : fu(i, r);
}
function Eu(e, t) {
	let n = e.getDatasetMeta(t);
	return n && e.isDatasetVisible(t) ? n.dataset : null;
}
function Du(e) {
	return hr(e.scale || {}) ? ku(e) : Ou(e);
}
function Ou(e) {
	let { scale: t = {}, fill: n } = e, r = _u(n, t);
	if (R(r)) {
		let e = t.isHorizontal();
		return {
			x: e ? r : null,
			y: e ? null : r
		};
	}
	return null;
}
function ku(e) {
	let { scale: t, fill: n } = e, r = t.options, i = t.getLabels().length, a = r.reverse ? t.max : t.min, o = vu(n, t, a), s = [];
	if (r.grid.circular) {
		let e = t.getPointPositionForValue(0, a);
		return new wu({
			x: e.x,
			y: e.y,
			radius: t.getDistanceFromCenterForValue(o)
		});
	}
	for (let e = 0; e < i; ++e) s.push(t.getPointPositionForValue(e, o));
	return s;
}
function Au(e, t, n) {
	let r = Tu(t), { chart: i, index: a, line: o, scale: s, axis: c } = t, l = o.options, u = l.fill, d = l.backgroundColor, { above: f = d, below: p = d } = u || {}, m = i.getDatasetMeta(a), h = xo(i, m);
	r && o.points.length && (qr(e, ju(n, m.iScale)), Mu(e, {
		line: o,
		target: r,
		above: f,
		below: p,
		area: n,
		scale: s,
		axis: c,
		clip: h
	}), Jr(e));
}
function ju(e, t) {
	if (!t || hr(t)) return e;
	let n = t.getPixelForValue(t.min), r = t.getPixelForValue(t.max), i = Math.min(n, r), a = Math.max(n, r);
	return t.isHorizontal() ? {
		...e,
		left: Math.max(e.left, i),
		right: Math.min(e.right, a)
	} : {
		...e,
		top: Math.max(e.top, i),
		bottom: Math.min(e.bottom, a)
	};
}
function Mu(e, t) {
	let { line: n, target: r, above: i, below: a, area: o, scale: s, clip: c } = t, l = n._loop ? "angle" : t.axis;
	e.save();
	let u = a;
	a !== i && (l === "x" ? (Nu(e, r, o.top), Fu(e, {
		line: n,
		target: r,
		color: i,
		scale: s,
		property: l,
		clip: c
	}), e.restore(), e.save(), Nu(e, r, o.bottom)) : l === "y" && (Pu(e, r, o.left), Fu(e, {
		line: n,
		target: r,
		color: a,
		scale: s,
		property: l,
		clip: c
	}), e.restore(), e.save(), Pu(e, r, o.right), u = i)), Fu(e, {
		line: n,
		target: r,
		color: u,
		scale: s,
		property: l,
		clip: c
	}), e.restore();
}
function Nu(e, t, n) {
	let { segments: r, points: i } = t, a = !0, o = !1;
	e.beginPath();
	for (let s of r) {
		let { start: r, end: c } = s, l = i[r], u = i[uu(r, c, i)];
		a ? (e.moveTo(l.x, l.y), a = !1) : (e.lineTo(l.x, n), e.lineTo(l.x, l.y)), o = !!t.pathSegment(e, s, { move: o }), o ? e.closePath() : e.lineTo(u.x, n);
	}
	e.lineTo(t.first().x, n), e.closePath(), e.clip();
}
function Pu(e, t, n) {
	let { segments: r, points: i } = t, a = !0, o = !1;
	e.beginPath();
	for (let s of r) {
		let { start: r, end: c } = s, l = i[r], u = i[uu(r, c, i)];
		a ? (e.moveTo(l.x, l.y), a = !1) : (e.lineTo(n, l.y), e.lineTo(l.x, l.y)), o = !!t.pathSegment(e, s, { move: o }), o ? e.closePath() : e.lineTo(n, u.y);
	}
	e.lineTo(n, t.first().y), e.closePath(), e.clip();
}
function Fu(e, t) {
	let { line: n, target: r, property: i, color: a, scale: o, clip: s } = t, c = su(n, r, i);
	for (let { source: t, target: l, start: u, end: d } of c) {
		let { style: { backgroundColor: c = a } = {} } = t, f = r !== !0;
		e.save(), e.fillStyle = c, Iu(e, o, s, f && cu(i, u, d)), e.beginPath();
		let p = !!n.pathSegment(e, t), m;
		if (f) {
			p ? e.closePath() : Lu(e, r, d, i);
			let t = !!r.pathSegment(e, l, {
				move: p,
				reverse: !0
			});
			m = p && t, m || Lu(e, r, u, i);
		}
		e.closePath(), e.fill(m ? "evenodd" : "nonzero"), e.restore();
	}
}
function Iu(e, t, n, r) {
	let i = t.chart.chartArea, { property: a, start: o, end: s } = r || {};
	if (a === "x" || a === "y") {
		let t, r, c, l;
		a === "x" ? (t = o, r = i.top, c = s, l = i.bottom) : (t = i.left, r = o, c = i.right, l = s), e.beginPath(), n && (t = Math.max(t, n.left), c = Math.min(c, n.right), r = Math.max(r, n.top), l = Math.min(l, n.bottom)), e.rect(t, r, c - t, l - r), e.clip();
	}
}
function Lu(e, t, n, r) {
	let i = t.interpolate(n, r);
	i && e.lineTo(i.x, i.y);
}
var Ru = {
	id: "filler",
	afterDatasetsUpdate(e, t, n) {
		let r = (e.data.datasets || []).length, i = [], a, o, s, c;
		for (o = 0; o < r; ++o) a = e.getDatasetMeta(o), s = a.dataset, c = null, s && s.options && s instanceof Jl && (c = {
			visible: e.isDatasetVisible(o),
			index: o,
			fill: hu(s, o, r),
			chart: e,
			axis: a.controller.options.indexAxis,
			scale: a.vScale,
			line: s
		}), a.$filler = c, i.push(c);
		for (o = 0; o < r; ++o) c = i[o], c && c.fill !== !1 && (c.fill = mu(i, o, n.propagate));
	},
	beforeDraw(e, t, n) {
		let r = n.drawTime === "beforeDraw", i = e.getSortedVisibleDatasetMetas(), a = e.chartArea;
		for (let t = i.length - 1; t >= 0; --t) {
			let n = i[t].$filler;
			n && (n.line.updateControlPoints(a, n.axis), r && n.fill && Au(e.ctx, n, a));
		}
	},
	beforeDatasetsDraw(e, t, n) {
		if (n.drawTime !== "beforeDatasetsDraw") return;
		let r = e.getSortedVisibleDatasetMetas();
		for (let t = r.length - 1; t >= 0; --t) {
			let n = r[t].$filler;
			pu(n) && Au(e.ctx, n, e.chartArea);
		}
	},
	beforeDatasetDraw(e, t, n) {
		let r = t.meta.$filler;
		pu(r) && n.drawTime === "beforeDatasetDraw" && Au(e.ctx, r, e.chartArea);
	},
	defaults: {
		propagate: !0,
		drawTime: "beforeDatasetDraw"
	}
};
function zu(e) {
	return e && e.chart ? e.chart.chartArea : void 0;
}
function Bu(e, t) {
	return t && e._getAreaCenter && e._getAreaCenter(t) || e.getCenterPoint();
}
function Vu(e, t) {
	let n = e.tooltipPosition(), r = t && e._getAreaCenter && e._getAreaCenter(t);
	if (!r) return n;
	let i = e.getCenterPoint(), a = {
		x: 2 * i.x - n.x,
		y: 2 * i.y - n.y
	};
	return Kr(n, t) && Kr(a, t) ? n : r;
}
var Hu = {
	average(e) {
		if (!e.length) return !1;
		let t = zu(this), n, r, i = /* @__PURE__ */ new Set(), a = 0, o = 0;
		for (n = 0, r = e.length; n < r; ++n) {
			let r = e[n].element;
			if (r && r.hasValue()) {
				let e = Vu(r, t);
				i.add(e.x), a += e.y, ++o;
			}
		}
		return o === 0 || i.size === 0 ? !1 : {
			x: [...i].reduce((e, t) => e + t) / i.size,
			y: a / o
		};
	},
	nearest(e, t) {
		if (!e.length) return !1;
		let n = zu(this), r = t.x, i = t.y, a = 1e400, o, s, c;
		for (o = 0, s = e.length; o < s; ++o) {
			let r = e[o].element;
			if (r && r.hasValue()) {
				let e = Pr(t, Bu(r, n));
				e < a && (a = e, c = r);
			}
		}
		if (c) {
			let e = Vu(c, n);
			r = e.x, i = e.y;
		}
		return {
			x: r,
			y: i
		};
	}
};
function Uu(e, t) {
	return t && (I(t) ? Array.prototype.push.apply(e, t) : e.push(t)), e;
}
function Wu(e) {
	return (typeof e == "string" || e instanceof String) && e.indexOf("\n") > -1 ? e.split("\n") : e;
}
function Gu(e, t) {
	let { element: n, datasetIndex: r, index: i } = t, a = e.getDatasetMeta(r).controller, { label: o, value: s } = a.getLabelAndValue(i);
	return {
		chart: e,
		label: o,
		parsed: a.getParsed(i),
		raw: e.data.datasets[r].data[i],
		formattedValue: s,
		dataset: a.getDataset(),
		dataIndex: i,
		datasetIndex: r,
		element: n
	};
}
function Ku(e, t) {
	let n = e.chart.ctx, { body: r, footer: i, title: a } = e, { boxWidth: o, boxHeight: s } = t, c = Y(t.bodyFont), l = Y(t.titleFont), u = Y(t.footerFont), d = a.length, f = i.length, p = r.length, m = qa(t.padding), h = m.height, g = 0, _ = r.reduce((e, t) => e + t.before.length + t.lines.length + t.after.length, 0);
	if (_ += e.beforeBody.length + e.afterBody.length, d && (h += d * l.lineHeight + (d - 1) * t.titleSpacing + t.titleMarginBottom), _) {
		let e = t.displayColors ? Math.max(s, c.lineHeight) : c.lineHeight;
		h += p * e + (_ - p) * c.lineHeight + (_ - 1) * t.bodySpacing;
	}
	f && (h += t.footerMarginTop + f * u.lineHeight + (f - 1) * t.footerSpacing);
	let v = 0, y = function(e) {
		g = Math.max(g, n.measureText(e).width + v);
	};
	return n.save(), n.font = l.string, H(e.title, y), n.font = c.string, H(e.beforeBody.concat(e.afterBody), y), v = t.displayColors ? o + 2 + t.boxPadding : 0, H(r, (e) => {
		H(e.before, y), H(e.lines, y), H(e.after, y);
	}), v = 0, n.font = u.string, H(e.footer, y), n.restore(), g += m.width, {
		width: g,
		height: h
	};
}
function qu(e, t) {
	let { y: n, height: r } = t;
	return n < r / 2 ? "top" : n > e.height - r / 2 ? "bottom" : "center";
}
function Ju(e, t, n, r) {
	let { x: i, width: a } = r, o = n.caretSize + n.caretPadding;
	if (e === "left" && i + a + o > t.width || e === "right" && i - a - o < 0) return !0;
}
function Yu(e, t, n, r) {
	let { x: i, width: a } = n, { width: o, chartArea: { left: s, right: c } } = e, l = "center";
	return r === "center" ? l = i <= (s + c) / 2 ? "left" : "right" : i <= a / 2 ? l = "left" : i >= o - a / 2 && (l = "right"), Ju(l, e, t, n) && (l = "center"), l;
}
function Xu(e, t, n) {
	let r = n.yAlign || t.yAlign || qu(e, n);
	return {
		xAlign: n.xAlign || t.xAlign || Yu(e, t, n, r),
		yAlign: r
	};
}
function Zu(e, t) {
	let { x: n, width: r } = e;
	return t === "right" ? n -= r : t === "center" && (n -= r / 2), n;
}
function Qu(e, t, n) {
	let { y: r, height: i } = e;
	return t === "top" ? r += n : r -= t === "bottom" ? i + n : i / 2, r;
}
function $u(e, t, n, r) {
	let { caretSize: i, caretPadding: a, cornerRadius: o } = e, { xAlign: s, yAlign: c } = n, l = i + a, { topLeft: u, topRight: d, bottomLeft: f, bottomRight: p } = Ka(o), m = Zu(t, s), h = Qu(t, c, l);
	return c === "center" ? s === "left" ? m += l : s === "right" && (m -= l) : s === "left" ? m -= Math.max(u, f) + i : s === "right" && (m += Math.max(d, p) + i), {
		x: q(m, 0, r.width - t.width),
		y: q(h, 0, r.height - t.height)
	};
}
function ed(e, t, n) {
	let r = qa(n.padding);
	return t === "center" ? e.x + e.width / 2 : t === "right" ? e.x + e.width - r.right : e.x + r.left;
}
function td(e) {
	return Uu([], Wu(e));
}
function nd(e, t, n) {
	return Xa(e, {
		tooltip: t,
		tooltipItems: n,
		type: "tooltip"
	});
}
function rd(e, t) {
	let n = t && t.dataset && t.dataset.tooltip && t.dataset.tooltip.callbacks;
	return n ? e.override(n) : e;
}
var id = {
	beforeTitle: Jn,
	title(e) {
		if (e.length > 0) {
			let t = e[0], n = t.chart.data.labels, r = n ? n.length : 0;
			if (this && this.options && this.options.mode === "dataset") return t.dataset.label || "";
			if (t.label) return t.label;
			if (r > 0 && t.dataIndex < r) return n[t.dataIndex];
		}
		return "";
	},
	afterTitle: Jn,
	beforeBody: Jn,
	beforeLabel: Jn,
	label(e) {
		if (this && this.options && this.options.mode === "dataset") return e.label + ": " + e.formattedValue || e.formattedValue;
		let t = e.dataset.label || "";
		t && (t += ": ");
		let n = e.formattedValue;
		return F(n) || (t += n), t;
	},
	labelColor(e) {
		let t = e.chart.getDatasetMeta(e.datasetIndex).controller.getStyle(e.dataIndex);
		return {
			borderColor: t.borderColor,
			backgroundColor: t.backgroundColor,
			borderWidth: t.borderWidth,
			borderDash: t.borderDash,
			borderDashOffset: t.borderDashOffset,
			borderRadius: 0
		};
	},
	labelTextColor() {
		return this.options.bodyColor;
	},
	labelPointStyle(e) {
		let t = e.chart.getDatasetMeta(e.datasetIndex).controller.getStyle(e.dataIndex);
		return {
			pointStyle: t.pointStyle,
			rotation: t.rotation
		};
	},
	afterLabel: Jn,
	afterBody: Jn,
	beforeFooter: Jn,
	footer: Jn,
	afterFooter: Jn
};
function X(e, t, n, r) {
	let i = e[t].call(n, r);
	return i === void 0 ? id[t].call(n, r) : i;
}
var ad = class extends gc {
	static positioners = Hu;
	constructor(e) {
		super(), this.opacity = 0, this._active = [], this._activeSetByCode = !1, this._eventPosition = void 0, this._size = void 0, this._cachedAnimations = void 0, this._tooltipItems = [], this.$animations = void 0, this.$context = void 0, this.chart = e.chart, this.options = e.options, this.dataPoints = void 0, this.title = void 0, this.beforeBody = void 0, this.body = void 0, this.afterBody = void 0, this.footer = void 0, this.xAlign = void 0, this.yAlign = void 0, this.x = void 0, this.y = void 0, this.height = void 0, this.width = void 0, this.caretX = void 0, this.caretY = void 0, this.labelColors = void 0, this.labelPointStyles = void 0, this.labelTextColors = void 0;
	}
	initialize(e) {
		this.options = e, this._cachedAnimations = void 0, this.$context = void 0;
	}
	_resolveAnimations() {
		let e = this._cachedAnimations;
		if (e) return e;
		let t = this.chart, n = this.options.setContext(this.getContext()), r = n.enabled && t.options.animation && n.animations, i = new Eo(this.chart, r);
		return r._cacheable && (this._cachedAnimations = Object.freeze(i)), i;
	}
	getContext() {
		return this.$context ||= nd(this.chart.getContext(), this, this._tooltipItems);
	}
	getTitle(e, t) {
		let { callbacks: n } = t, r = X(n, "beforeTitle", this, e), i = X(n, "title", this, e), a = X(n, "afterTitle", this, e), o = [];
		return o = Uu(o, Wu(r)), o = Uu(o, Wu(i)), o = Uu(o, Wu(a));
	}
	getBeforeBody(e, t) {
		return td(X(t.callbacks, "beforeBody", this, e));
	}
	getBody(e, t) {
		let { callbacks: n } = t, r = [];
		return H(e, (e) => {
			let t = {
				before: [],
				lines: [],
				after: []
			}, i = rd(n, e);
			Uu(t.before, Wu(X(i, "beforeLabel", this, e))), Uu(t.lines, X(i, "label", this, e)), Uu(t.after, Wu(X(i, "afterLabel", this, e))), r.push(t);
		}), r;
	}
	getAfterBody(e, t) {
		return td(X(t.callbacks, "afterBody", this, e));
	}
	getFooter(e, t) {
		let { callbacks: n } = t, r = X(n, "beforeFooter", this, e), i = X(n, "footer", this, e), a = X(n, "afterFooter", this, e), o = [];
		return o = Uu(o, Wu(r)), o = Uu(o, Wu(i)), o = Uu(o, Wu(a));
	}
	_createItems(e) {
		let t = this._active, n = this.chart.data, r = [], i = [], a = [], o = [], s, c;
		for (s = 0, c = t.length; s < c; ++s) o.push(Gu(this.chart, t[s]));
		return e.filter && (o = o.filter((t, r, i) => e.filter(t, r, i, n))), e.itemSort && (o = o.sort((t, r) => e.itemSort(t, r, n))), H(o, (t) => {
			let n = rd(e.callbacks, t);
			r.push(X(n, "labelColor", this, t)), i.push(X(n, "labelPointStyle", this, t)), a.push(X(n, "labelTextColor", this, t));
		}), this.labelColors = r, this.labelPointStyles = i, this.labelTextColors = a, this.dataPoints = o, o;
	}
	update(e, t) {
		let n = this.options.setContext(this.getContext()), r = this._active, i, a = [];
		if (r.length && (a = this._createItems(n)), a.length) {
			let e = Hu[n.position].call(this, r, this._eventPosition);
			this.title = this.getTitle(a, n), this.beforeBody = this.getBeforeBody(a, n), this.body = this.getBody(a, n), this.afterBody = this.getAfterBody(a, n), this.footer = this.getFooter(a, n);
			let t = this._size = Ku(this, n), o = Object.assign({}, e, t), s = Xu(this.chart, n, o), c = $u(n, o, s, this.chart);
			this.xAlign = s.xAlign, this.yAlign = s.yAlign, i = {
				opacity: 1,
				x: c.x,
				y: c.y,
				width: t.width,
				height: t.height,
				caretX: e.x,
				caretY: e.y
			};
		} else {
			if (r.length) {
				this.title = [], this.beforeBody = [], this.body = [], this.afterBody = [], this.footer = [];
				let e = Hu[n.position].call(this, r, this._eventPosition);
				e !== !1 && (this.caretX = e.x, this.caretY = e.y);
			}
			this.opacity !== 0 && (i = { opacity: 0 });
		}
		this._tooltipItems = a, this.$context = void 0, i && this._resolveAnimations().update(this, i), e && n.external && n.external.call(this, {
			chart: this.chart,
			tooltip: this,
			replay: t
		});
	}
	drawCaret(e, t, n, r) {
		let i = this.getCaretPosition(e, n, r);
		t.lineTo(i.x1, i.y1), t.lineTo(i.x2, i.y2), t.lineTo(i.x3, i.y3);
	}
	getCaretPosition(e, t, n) {
		let { xAlign: r, yAlign: i } = this, { caretSize: a, cornerRadius: o } = n, { topLeft: s, topRight: c, bottomLeft: l, bottomRight: u } = Ka(o), { x: d, y: f } = e, { width: p, height: m } = t, h, g, _, v, y, b;
		return i === "center" ? (y = f + m / 2, r === "left" ? (h = d, g = h - a, v = y + a, b = y - a) : (h = d + p, g = h + a, v = y - a, b = y + a), _ = h) : (g = r === "left" ? d + Math.max(s, l) + a : r === "right" ? d + p - Math.max(c, u) - a : this.caretX, i === "top" ? (v = f, y = v - a, h = g - a, _ = g + a) : (v = f + m, y = v + a, h = g + a, _ = g - a), b = v), {
			x1: h,
			x2: g,
			x3: _,
			y1: v,
			y2: y,
			y3: b
		};
	}
	drawTitle(e, t, n) {
		let r = this.title, i = r.length, a, o, s;
		if (i) {
			let c = $a(n.rtl, this.x, this.width);
			for (e.x = ed(this, n.titleAlign, n), t.textAlign = c.textAlign(n.titleAlign), t.textBaseline = "middle", a = Y(n.titleFont), o = n.titleSpacing, t.fillStyle = n.titleColor, t.font = a.string, s = 0; s < i; ++s) t.fillText(r[s], c.x(e.x), e.y + a.lineHeight / 2), e.y += a.lineHeight + o, s + 1 === i && (e.y += n.titleMarginBottom - o);
		}
	}
	_drawColorBox(e, t, n, r, i) {
		let a = this.labelColors[n], o = this.labelPointStyles[n], { boxHeight: s, boxWidth: c } = i, l = Y(i.bodyFont), u = ed(this, "left", i), d = r.x(u), f = s < l.lineHeight ? (l.lineHeight - s) / 2 : 0, p = t.y + f;
		if (i.usePointStyle) {
			let t = {
				radius: Math.min(c, s) / 2,
				pointStyle: o.pointStyle,
				rotation: o.rotation,
				borderWidth: 1
			}, n = r.leftForLtr(d, c) + c / 2, l = p + s / 2;
			e.strokeStyle = i.multiKeyBackground, e.fillStyle = i.multiKeyBackground, Wr(e, t, n, l), e.strokeStyle = a.borderColor, e.fillStyle = a.backgroundColor, Wr(e, t, n, l);
		} else {
			e.lineWidth = L(a.borderWidth) ? Math.max(...Object.values(a.borderWidth)) : a.borderWidth || 1, e.strokeStyle = a.borderColor, e.setLineDash(a.borderDash || []), e.lineDashOffset = a.borderDashOffset || 0;
			let t = r.leftForLtr(d, c), n = r.leftForLtr(r.xPlus(d, 1), c - 2), o = Ka(a.borderRadius);
			Object.values(o).some((e) => e !== 0) ? (e.beginPath(), e.fillStyle = i.multiKeyBackground, ti(e, {
				x: t,
				y: p,
				w: c,
				h: s,
				radius: o
			}), e.fill(), e.stroke(), e.fillStyle = a.backgroundColor, e.beginPath(), ti(e, {
				x: n,
				y: p + 1,
				w: c - 2,
				h: s - 2,
				radius: o
			}), e.fill()) : (e.fillStyle = i.multiKeyBackground, e.fillRect(t, p, c, s), e.strokeRect(t, p, c, s), e.fillStyle = a.backgroundColor, e.fillRect(n, p + 1, c - 2, s - 2));
		}
		e.fillStyle = this.labelTextColors[n];
	}
	drawBody(e, t, n) {
		let { body: r } = this, { bodySpacing: i, bodyAlign: a, displayColors: o, boxHeight: s, boxWidth: c, boxPadding: l } = n, u = Y(n.bodyFont), d = u.lineHeight, f = 0, p = $a(n.rtl, this.x, this.width), m = function(n) {
			t.fillText(n, p.x(e.x + f), e.y + d / 2), e.y += d + i;
		}, h = p.textAlign(a), g, _, v, y, b, x, S;
		for (t.textAlign = a, t.textBaseline = "middle", t.font = u.string, e.x = ed(this, h, n), t.fillStyle = n.bodyColor, H(this.beforeBody, m), f = o && h !== "right" ? a === "center" ? c / 2 + l : c + 2 + l : 0, y = 0, x = r.length; y < x; ++y) {
			for (g = r[y], _ = this.labelTextColors[y], t.fillStyle = _, H(g.before, m), v = g.lines, o && v.length && (this._drawColorBox(t, e, y, p, n), d = Math.max(u.lineHeight, s)), b = 0, S = v.length; b < S; ++b) m(v[b]), d = u.lineHeight;
			H(g.after, m);
		}
		f = 0, d = u.lineHeight, H(this.afterBody, m), e.y -= i;
	}
	drawFooter(e, t, n) {
		let r = this.footer, i = r.length, a, o;
		if (i) {
			let s = $a(n.rtl, this.x, this.width);
			for (e.x = ed(this, n.footerAlign, n), e.y += n.footerMarginTop, t.textAlign = s.textAlign(n.footerAlign), t.textBaseline = "middle", a = Y(n.footerFont), t.fillStyle = n.footerColor, t.font = a.string, o = 0; o < i; ++o) t.fillText(r[o], s.x(e.x), e.y + a.lineHeight / 2), e.y += a.lineHeight + n.footerSpacing;
		}
	}
	drawBackground(e, t, n, r) {
		let { xAlign: i, yAlign: a } = this, { x: o, y: s } = e, { width: c, height: l } = n, { topLeft: u, topRight: d, bottomLeft: f, bottomRight: p } = Ka(r.cornerRadius);
		t.fillStyle = r.backgroundColor, t.strokeStyle = r.borderColor, t.lineWidth = r.borderWidth, t.beginPath(), t.moveTo(o + u, s), a === "top" && this.drawCaret(e, t, n, r), t.lineTo(o + c - d, s), t.quadraticCurveTo(o + c, s, o + c, s + d), a === "center" && i === "right" && this.drawCaret(e, t, n, r), t.lineTo(o + c, s + l - p), t.quadraticCurveTo(o + c, s + l, o + c - p, s + l), a === "bottom" && this.drawCaret(e, t, n, r), t.lineTo(o + f, s + l), t.quadraticCurveTo(o, s + l, o, s + l - f), a === "center" && i === "left" && this.drawCaret(e, t, n, r), t.lineTo(o, s + u), t.quadraticCurveTo(o, s, o + u, s), t.closePath(), t.fill(), r.borderWidth > 0 && t.stroke();
	}
	_updateAnimationTarget(e) {
		let t = this.chart, n = this.$animations, r = n && n.x, i = n && n.y;
		if (r || i) {
			let n = Hu[e.position].call(this, this._active, this._eventPosition);
			if (!n) return;
			let a = this._size = Ku(this, e), o = Object.assign({}, n, this._size), s = Xu(t, e, o), c = $u(e, o, s, t);
			(r._to !== c.x || i._to !== c.y) && (this.xAlign = s.xAlign, this.yAlign = s.yAlign, this.width = a.width, this.height = a.height, this.caretX = n.x, this.caretY = n.y, this._resolveAnimations().update(this, c));
		}
	}
	_willRender() {
		return !!this.opacity;
	}
	draw(e) {
		let t = this.options.setContext(this.getContext()), n = this.opacity;
		if (!n) return;
		this._updateAnimationTarget(t);
		let r = {
			width: this.width,
			height: this.height
		}, i = {
			x: this.x,
			y: this.y
		};
		n = Math.abs(n) < .001 ? 0 : n;
		let a = qa(t.padding), o = this.title.length || this.beforeBody.length || this.body.length || this.afterBody.length || this.footer.length;
		t.enabled && o && (e.save(), e.globalAlpha = n, this.drawBackground(i, e, r, t), eo(e, t.textDirection), i.y += a.top, this.drawTitle(i, e, t), this.drawBody(i, e, t), this.drawFooter(i, e, t), to(e), e.restore());
	}
	_dropHiddenActive() {
		let e = this._active, t = this.chart._filterActive(e);
		t.length !== e.length && (this._active = t, (this.options.enabled || this.options.external) && this.update(!0));
	}
	getActiveElements() {
		return this._active || [];
	}
	setActiveElements(e, t) {
		let n = this._active, r = e.map(({ datasetIndex: e, index: t }) => {
			let n = this.chart.getDatasetMeta(e);
			if (!n) throw Error("Cannot find a dataset at index " + e);
			return {
				datasetIndex: e,
				element: n.data[t],
				index: t
			};
		}).filter(({ element: e }) => e);
		this._activeSetByCode = !0;
		let i = !Zn(n, r), a = this._positionChanged(r, t);
		(i || a) && (this._active = r, this._eventPosition = t, this._ignoreReplayEvents = !0, this.update(!0));
	}
	handleEvent(e, t, n = !0) {
		if (t && this._ignoreReplayEvents) return !1;
		this._ignoreReplayEvents = !1;
		let r = this.options, i = this._active || [], a = this._getActiveElements(e, i, t, n), o = this._positionChanged(a, e), s = !Zn(a, i), c = t || s || o;
		return pr(n, t, s) && (this._activeSetByCode = !1), c && (this._active = a, (r.enabled || r.external) && (this._eventPosition = {
			x: e.x,
			y: e.y
		}, this.update(!0, t))), c;
	}
	_getActiveElements(e, t, n, r) {
		let i = this.options;
		if (e.type === "mouseout") return [];
		if (!r) return this._activeSetByCode ? this.chart._filterActive(t) : [];
		let a = this.chart.getElementsAtEventForMode(e, i.mode, i, n);
		return i.reverse && a.reverse(), a;
	}
	_positionChanged(e, t) {
		let { caretX: n, caretY: r, options: i } = this, a = Hu[i.position].call(this, e, t);
		return a !== !1 && (n !== a.x || r !== a.y);
	}
}, od = {
	id: "tooltip",
	_element: ad,
	positioners: Hu,
	afterInit(e, t, n) {
		n && (e.tooltip = new ad({
			chart: e,
			options: n
		}));
	},
	beforeUpdate(e, t, n) {
		e.tooltip && e.tooltip.initialize(n);
	},
	afterUpdate(e) {
		e.tooltip && e.tooltip._dropHiddenActive();
	},
	reset(e, t, n) {
		e.tooltip && e.tooltip.initialize(n);
	},
	afterDraw(e) {
		let t = e.tooltip;
		if (t && t._willRender()) {
			let n = { tooltip: t };
			if (e.notifyPlugins("beforeTooltipDraw", {
				...n,
				cancelable: !0
			}) === !1) return;
			t.draw(e.ctx), e.notifyPlugins("afterTooltipDraw", n);
		}
	},
	afterEvent(e, t) {
		if (e.tooltip) {
			let n = t.replay;
			e.tooltip.handleEvent(t.event, n, t.inChartArea) && (t.changed = !0);
		}
	},
	defaults: {
		enabled: !0,
		external: null,
		position: "average",
		backgroundColor: "rgba(0,0,0,0.8)",
		titleColor: "#fff",
		titleFont: { weight: "bold" },
		titleSpacing: 2,
		titleMarginBottom: 6,
		titleAlign: "left",
		bodyColor: "#fff",
		bodySpacing: 2,
		bodyFont: {},
		bodyAlign: "left",
		footerColor: "#fff",
		footerSpacing: 2,
		footerMarginTop: 6,
		footerFont: { weight: "bold" },
		footerAlign: "left",
		padding: 6,
		caretPadding: 2,
		caretSize: 5,
		cornerRadius: 6,
		boxHeight: (e, t) => t.bodyFont.size,
		boxWidth: (e, t) => t.bodyFont.size,
		multiKeyBackground: "#fff",
		displayColors: !0,
		boxPadding: 0,
		borderColor: "rgba(0,0,0,0)",
		borderWidth: 0,
		animation: {
			duration: 400,
			easing: "easeOutQuart"
		},
		animations: {
			numbers: {
				type: "number",
				properties: [
					"x",
					"y",
					"width",
					"height",
					"caretX",
					"caretY"
				]
			},
			opacity: {
				easing: "linear",
				duration: 200
			}
		},
		callbacks: id
	},
	defaultRoutes: {
		bodyFont: "font",
		footerFont: "font",
		titleFont: "font"
	},
	descriptors: {
		_scriptable: (e) => e !== "filter" && e !== "itemSort" && e !== "external",
		_indexable: !1,
		callbacks: {
			_scriptable: !1,
			_indexable: !1
		},
		animation: { _fallback: !1 },
		animations: { _fallback: "animation" }
	},
	additionalOptionScopes: ["interaction"]
}, sd = (e, t) => e === t || I(e) && I(t) && e.length === t.length && e.every((e, n) => e === t[n]);
function cd(e, t, n) {
	if (!I(t)) return n ? e.lastIndexOf(t) : e.indexOf(t);
	if (!n) return e.findIndex((e) => sd(e, t));
	let r = e.length - 1;
	for (; r >= 0 && !sd(e[r], t);) r--;
	return r;
}
var ld = (e, t, n) => (typeof t == "string" || I(t) ? n = e.push(t) - 1 : isNaN(t) && (n = null), n);
function ud(e, t, n) {
	let r = cd(e, t);
	return r === -1 ? ld(e, t, n) : r === cd(e, t, !0) ? r : n;
}
var dd = (e, t) => e === null ? null : q(Math.round(e), 0, t);
function fd(e) {
	let t = this.getLabels();
	return e >= 0 && e < t.length ? t[e] : e;
}
var pd = class extends Vc {
	static id = "category";
	static defaults = { ticks: { callback: fd } };
	constructor(e) {
		super(e), this._startValue = void 0, this._valueRange = 0, this._labels = void 0;
	}
	init(e) {
		this._labels = void 0, super.init(e), this._labels = void 0;
	}
	getLabels() {
		return this._labels ||= super.getLabels().slice();
	}
	beforeLayout() {
		super.beforeLayout();
		let e = this.options;
		this._userMin = this.parse(e.min), this._userMax = this.parse(e.max), this._suggestedMin = this.parse(e.suggestedMin), this._suggestedMax = this.parse(e.suggestedMax);
	}
	parse(e, t) {
		if (F(e)) return null;
		let n = this.getLabels();
		return t = isFinite(t) && sd(n[t], e) ? t : ud(n, e, B(t, e)), dd(t, n.length - 1);
	}
	determineDataLimits() {
		let { minDefined: e, maxDefined: t } = this.getUserBounds(), { min: n, max: r } = this.getMinMax(!0);
		this.options.bounds === "ticks" && (e || (n = 0), t || (r = this.getLabels().length - 1)), this.min = n, this.max = r;
	}
	buildTicks() {
		let e = this.min, t = this.max, n = this.options.offset, r = [], i = this.getLabels();
		i = e === 0 && t === i.length - 1 ? i : i.slice(e, t + 1), this._valueRange = Math.max(i.length - +!n, 1), this._startValue = this.min - (n ? .5 : 0);
		for (let n = e; n <= t; n++) r.push({ value: n });
		return r;
	}
	getLabelForValue(e) {
		return fd.call(this, e);
	}
	configure() {
		super.configure(), this.isHorizontal() || (this._reversePixels = !this._reversePixels);
	}
	getPixelForValue(e) {
		return typeof e != "number" && (e = this.parse(e)), e === null ? NaN : this.getPixelForDecimal((e - this._startValue) / this._valueRange);
	}
	getPixelForTick(e) {
		let t = this.ticks;
		return e < 0 || e > t.length - 1 ? null : this.getPixelForValue(t[e].value);
	}
	getValueForPixel(e) {
		return Math.round(this._startValue + this.getDecimalForPixel(e) * this._valueRange);
	}
	getBasePixel() {
		return this.bottom;
	}
};
function md(e, t, n) {
	let r = Math.max((Math.abs(t) + Math.abs(e)) / n * 2 * 2 ** -52, 1e-14);
	return Or((t - e) / n, r);
}
function hd(e, t) {
	let n = [], { bounds: r, step: i, min: a, max: o, precision: s, count: c, maxTicks: l, maxDigits: u, includeBounds: d } = e, f = i || 1, p = l - 1, { min: m, max: h } = t, g = !F(a), _ = !F(o), v = !F(c), y = (h - m) / (u + 1), b = wr((h - m) / p / f) * f, x, S, C, w;
	if (b < 1e-14 && !g && !_) return [{ value: m }, { value: h }];
	if (w = Math.ceil(h / b) - Math.floor(m / b), w > p && (b = wr(w * b / p / f) * f), F(s) || (x = 10 ** s, b = Math.ceil(b * x) / x), r === "ticks") {
		let e = 10 ** Mr(b);
		S = z(Math.round(Math.floor(m / b) * b * e) / e, m), C = z(Math.round(Math.ceil(h / b) * b * e) / e, h);
	} else S = m, C = h;
	if (g && _ && i && md(a, o, i) ? (w = Math.round(Math.min((o - a) / b, l)), b = (o - a) / w, S = a, C = o) : v ? (S = g ? a : S, C = _ ? o : C, w = c - 1, b = (C - S) / w) : (w = (C - S) / b, w = md(S, C, b) ? Math.round(w) : Math.ceil(w)), !R(w) || !R(b)) return [{ value: S }, { value: C }];
	let T = Math.max(Mr(b), Mr(S));
	if (x = 10 ** (F(s) ? T : s), !R(Math.max(Math.abs(S), Math.abs(C)) * x)) return [{ value: S }, { value: C }];
	S = Math.round(S * x) / x, C = Math.round(C * x) / x;
	let E = 0;
	for (g && (d && S !== a ? (n.push({ value: a }), S < a && E++, Cr(Math.round((S + E * b) * x) / x, a, gd(a, y, e)) && E++) : S < a && E++); E < w; ++E) {
		let e = Math.round((S + E * b) * x) / x;
		if (_ && e > o) break;
		n.push({ value: e });
	}
	return _ && d && C !== o ? n.length && Cr(n[n.length - 1].value, o, gd(o, y, e)) ? n[n.length - 1].value = o : n.push({ value: o }) : _ && C !== o || n.length && n[n.length - 1].value === C || n.push({ value: C }), n;
}
function gd(e, t, { horizontal: n, minRotation: r }) {
	let i = Ar(r), a = (n ? Math.sin(i) : Math.cos(i)) || .001, o = .75 * t * ("" + e).length;
	return Math.min(t / a, o);
}
var _d = class extends Vc {
	constructor(e) {
		super(e), this.start = void 0, this.end = void 0, this._startValue = void 0, this._endValue = void 0, this._valueRange = 0;
	}
	parse(e, t) {
		return F(e) || (typeof e == "number" || e instanceof Number) && !R(+e) ? null : +e;
	}
	handleTickRangeOptions() {
		let { beginAtZero: e } = this.options, { minDefined: t, maxDefined: n } = this.getUserBounds(), { min: r, max: i } = this, a = (e) => r = t ? r : e, o = (e) => i = n ? i : e;
		if (e) {
			let e = Sr(r), t = Sr(i);
			e < 0 && t < 0 ? o(0) : e > 0 && t > 0 && a(0);
		}
		if (r === i) {
			let t = i === 0 ? 1 : Math.abs(i * .05);
			o(i + t), e || a(r - t);
		}
		this.min = r, this.max = i;
	}
	getTickLimit() {
		let { maxTicksLimit: e, stepSize: t } = this.options.ticks, n;
		if (t) {
			let { min: e, max: r } = this._range || this;
			n = Math.ceil(r / t) - Math.floor(e / t) + 1, n > 1e3 && (console.warn(`scales.${this.id}.ticks.stepSize: ${t} would result generating up to ${n} ticks. Limiting to 1000.`), n = 1e3);
		} else n = this.computeTickLimit(), e ||= 11;
		return e && (n = Math.min(e, n)), n;
	}
	computeTickLimit() {
		return 1e400;
	}
	buildTicks() {
		let e = this.options, t = e.ticks, n = this.getTickLimit();
		n = Math.max(2, n);
		let r = hd({
			maxTicks: n,
			bounds: e.bounds,
			min: e.min,
			max: e.max,
			precision: t.precision,
			step: t.stepSize,
			count: t.count,
			maxDigits: this._maxDigits(),
			horizontal: this.isHorizontal(),
			minRotation: t.minRotation || 0,
			includeBounds: t.includeBounds !== !1
		}, this._range || this);
		return e.bounds === "ticks" && kr(r, this, "value"), e.reverse ? (r.reverse(), this.start = this.max, this.end = this.min) : (this.start = this.min, this.end = this.max), r;
	}
	configure() {
		let e = this.ticks, t = this.min, n = this.max;
		if (super.configure(), this.options.offset && e.length) {
			let r = (n - t) / Math.max(e.length - 1, 1) / 2;
			t -= r, n += r;
		}
		this._startValue = t, this._endValue = n, this._valueRange = n - t;
	}
	getLabelForValue(e) {
		return xa(e, this.chart.options.locale, this.options.ticks.format);
	}
}, vd = class extends _d {
	static id = "linear";
	static defaults = { ticks: { callback: ka.formatters.numeric } };
	determineDataLimits() {
		let { min: e, max: t } = this.getMinMax(!0);
		this.min = R(e) ? e : 0, this.max = R(t) ? t : 1, this.handleTickRangeOptions();
	}
	computeTickLimit() {
		let e = this.isHorizontal(), t = e ? this.width : this.height, n = Ar(this.options.ticks.minRotation), r = (e ? Math.sin(n) : Math.cos(n)) || .001, i = this._resolveTickFontOptions(0);
		return Math.ceil(t / Math.min(40, i.lineHeight / r));
	}
	getPixelForValue(e) {
		return e === null ? NaN : this.getPixelForDecimal((e - this._startValue) / this._valueRange);
	}
	getValueForPixel(e) {
		return this._startValue + this.getDecimalForPixel(e) * this._valueRange;
	}
}, yd = (e) => Math.floor(xr(e)), bd = (e, t) => 10 ** (yd(e) + t);
function xd(e) {
	return e / 10 ** yd(e) == 1;
}
function Sd(e, t, n) {
	let r = 10 ** n, i = Math.floor(e / r);
	return Math.ceil(t / r) - i;
}
function Cd(e, t) {
	let n = yd(t - e);
	for (; Sd(e, t, n) > 10;) n++;
	for (; Sd(e, t, n) < 10;) n--;
	return Math.min(n, yd(e));
}
function wd(e, { min: t, max: n }) {
	t = z(e.min, t);
	let r = [], i = yd(t), a = Cd(t, n), o = a < 0 ? 10 ** Math.abs(a) : 1, s = 10 ** a, c = i > a ? 10 ** i : 0, l = Math.round((t - c) * o), u = Math.floor((t - c) / s / 10) * s * 10, d = Math.floor((l - Math.round(u * o)) / Math.round(s * o)), f = z(e.min, Math.round((c + u + d * 10 ** a) * o) / o);
	for (; f < n;) r.push({
		value: f,
		major: xd(f),
		significand: d
	}), d >= 10 ? d = d < 15 ? 15 : 20 : d++, d >= 20 && (a++, d = 2, o = a >= 0 ? 1 : o), f = Math.round((c + u + d * 10 ** a) * o) / o;
	let p = z(e.max, f);
	return r.push({
		value: p,
		major: xd(p),
		significand: d
	}), r;
}
(class extends Vc {
	static id = "logarithmic";
	static defaults = { ticks: {
		callback: ka.formatters.logarithmic,
		major: { enabled: !0 }
	} };
	constructor(e) {
		super(e), this.start = void 0, this.end = void 0, this._startValue = void 0, this._valueRange = 0;
	}
	parse(e, t) {
		let n = _d.prototype.parse.apply(this, [e, t]);
		if (n === 0) this._zero = !0;
		else return R(n) && n > 0 ? n : null;
	}
	determineDataLimits() {
		let { min: e, max: t } = this.getMinMax(!0);
		this.min = R(e) ? Math.max(0, e) : null, this.max = R(t) ? Math.max(0, t) : null, this.options.beginAtZero && (this._zero = !0), this._zero && this.min !== this._suggestedMin && !R(this._userMin) && (this.min = e === bd(this.min, 0) ? bd(this.min, -1) : bd(this.min, 0)), this.handleTickRangeOptions();
	}
	handleTickRangeOptions() {
		let { minDefined: e, maxDefined: t } = this.getUserBounds(), n = this.min, r = this.max, i = (t) => n = e ? n : t, a = (e) => r = t ? r : e;
		n === r && (n <= 0 ? (i(1), a(10)) : (i(bd(n, -1)), a(bd(r, 1)))), n <= 0 && i(bd(r, -1)), r <= 0 && a(bd(n, 1)), this.min = n, this.max = r;
	}
	buildTicks() {
		let e = this.options, t = wd({
			min: this._userMin,
			max: this._userMax
		}, this);
		return e.bounds === "ticks" && kr(t, this, "value"), e.reverse ? (t.reverse(), this.start = this.max, this.end = this.min) : (this.start = this.min, this.end = this.max), t;
	}
	getLabelForValue(e) {
		return e === void 0 ? "0" : xa(e, this.chart.options.locale, this.options.ticks.format);
	}
	configure() {
		let e = this.min;
		super.configure(), this._startValue = xr(e), this._valueRange = xr(this.max) - xr(e);
	}
	_valueToAxis(e) {
		return xr(e);
	}
	getPixelForValue(e) {
		return (e === void 0 || e === 0) && (e = this.min), e === null || isNaN(e) ? NaN : this.getPixelForDecimal(e === this.min ? 0 : (xr(e) - this._startValue) / this._valueRange);
	}
	getValueForPixel(e) {
		let t = this.getDecimalForPixel(e);
		return 10 ** (this._startValue + t * this._valueRange);
	}
});
function Td(e) {
	let t = e.ticks;
	if (t.display && e.display) {
		let e = qa(t.backdropPadding);
		return B(t.font && t.font.size, J.font.size) + e.height;
	}
	return 0;
}
function Ed(e, t, n) {
	return n = I(n) ? n : [n], {
		w: Vr(e, t.string, n),
		h: n.length * t.lineHeight
	};
}
function Dd(e, t, n, r, i) {
	return e === r || e === i ? {
		start: t - n / 2,
		end: t + n / 2
	} : e < r || e > i ? {
		start: t - n,
		end: t
	} : {
		start: t,
		end: t + n
	};
}
function Od(e) {
	let t = {
		l: e.left + e._padding.left,
		r: e.right - e._padding.right,
		t: e.top + e._padding.top,
		b: e.bottom - e._padding.bottom
	}, n = Object.assign({}, t), r = [], i = [], a = e._pointLabels.length, o = e.options.pointLabels, s = o.centerPointLabels ? U / a : 0;
	for (let c = 0; c < a; c++) {
		let a = o.setContext(e.getPointLabelContext(c));
		i[c] = a.padding;
		let l = e.getPointPosition(c, e.drawingArea + i[c], s), u = Y(a.font), d = Ed(e.ctx, u, e._pointLabels[c]);
		r[c] = d;
		let f = K(e.getIndexAngle(c) + s), p = Math.round(jr(f));
		kd(n, t, f, Dd(p, l.x, d.w, 0, 180), Dd(p, l.y, d.h, 90, 270));
	}
	e.setCenterPoint(t.l - n.l, n.r - t.r, t.t - n.t, n.b - t.b), e._pointLabelItems = Md(e, r, i);
}
function kd(e, t, n, r, i) {
	let a = Math.abs(Math.sin(n)), o = Math.abs(Math.cos(n)), s = 0, c = 0;
	r.start < t.l ? (s = (t.l - r.start) / a, e.l = Math.min(e.l, t.l - s)) : r.end > t.r && (s = (r.end - t.r) / a, e.r = Math.max(e.r, t.r + s)), i.start < t.t ? (c = (t.t - i.start) / o, e.t = Math.min(e.t, t.t - c)) : i.end > t.b && (c = (i.end - t.b) / o, e.b = Math.max(e.b, t.b + c));
}
function Ad(e, t, n) {
	let r = e.drawingArea, { extra: i, additionalAngle: a, padding: o, size: s } = n, c = e.getPointPosition(t, r + i + o, a), l = Math.round(jr(K(c.angle + G))), u = Fd(c.y, s.h, l), d = Nd(l), f = Pd(c.x, s.w, d);
	return {
		visible: !0,
		x: c.x,
		y: u,
		textAlign: d,
		left: f,
		top: u,
		right: f + s.w,
		bottom: u + s.h
	};
}
function jd(e, t) {
	if (!t) return !0;
	let { left: n, top: r, right: i, bottom: a } = e;
	return !(Kr({
		x: n,
		y: r
	}, t) || Kr({
		x: n,
		y: a
	}, t) || Kr({
		x: i,
		y: r
	}, t) || Kr({
		x: i,
		y: a
	}, t));
}
function Md(e, t, n) {
	let r = [], i = e._pointLabels.length, a = e.options, { centerPointLabels: o, display: s } = a.pointLabels, c = {
		extra: Td(a) / 2,
		additionalAngle: o ? U / i : 0
	}, l;
	for (let a = 0; a < i; a++) {
		c.padding = n[a], c.size = t[a];
		let i = Ad(e, a, c);
		r.push(i), s === "auto" && (i.visible = jd(i, l), i.visible && (l = i));
	}
	return r;
}
function Nd(e) {
	return e === 0 || e === 180 ? "center" : e < 180 ? "left" : "right";
}
function Pd(e, t, n) {
	return n === "right" ? e -= t : n === "center" && (e -= t / 2), e;
}
function Fd(e, t, n) {
	return n === 90 || n === 270 ? e -= t / 2 : (n > 270 || n < 90) && (e -= t), e;
}
function Id(e, t, n) {
	let { left: r, top: i, right: a, bottom: o } = n, { backdropColor: s } = t;
	if (!F(s)) {
		let n = Ka(t.borderRadius), c = qa(t.backdropPadding);
		e.fillStyle = s;
		let l = r - c.left, u = i - c.top, d = a - r + c.width, f = o - i + c.height;
		Object.values(n).some((e) => e !== 0) ? (e.beginPath(), ti(e, {
			x: l,
			y: u,
			w: d,
			h: f,
			radius: n
		}), e.fill()) : e.fillRect(l, u, d, f);
	}
}
function Ld(e, t) {
	let { ctx: n, options: { pointLabels: r } } = e;
	for (let i = t - 1; i >= 0; i--) {
		let t = e._pointLabelItems[i];
		if (!t.visible) continue;
		let a = r.setContext(e.getPointLabelContext(i));
		Id(n, a, t);
		let o = Y(a.font), { x: s, y: c, textAlign: l } = t;
		ei(n, e._pointLabels[i], s, c + o.lineHeight / 2, o, {
			color: a.color,
			textAlign: l,
			textBaseline: "middle"
		});
	}
}
function Rd(e, t, n, r) {
	let { ctx: i } = e;
	if (n) i.arc(e.xCenter, e.yCenter, t, 0, W);
	else {
		let n = e.getPointPosition(0, t);
		i.moveTo(n.x, n.y);
		for (let a = 1; a < r; a++) n = e.getPointPosition(a, t), i.lineTo(n.x, n.y);
	}
}
function zd(e, t, n, r, i) {
	let a = e.ctx, o = t.circular, { color: s, lineWidth: c } = t;
	!o && !r || !s || !c || n < 0 || (a.save(), a.strokeStyle = s, a.lineWidth = c, a.setLineDash(i.dash || []), a.lineDashOffset = i.dashOffset, a.beginPath(), Rd(e, n, o, r), a.closePath(), a.stroke(), a.restore());
}
function Bd(e, t, n) {
	return Xa(e, {
		label: n,
		index: t,
		type: "pointLabel"
	});
}
(class extends _d {
	static id = "radialLinear";
	static defaults = {
		display: !0,
		animate: !0,
		position: "chartArea",
		angleLines: {
			display: !0,
			lineWidth: 1,
			borderDash: [],
			borderDashOffset: 0
		},
		grid: { circular: !1 },
		startAngle: 0,
		ticks: {
			showLabelBackdrop: !0,
			callback: ka.formatters.numeric
		},
		pointLabels: {
			backdropColor: void 0,
			backdropPadding: 2,
			display: !0,
			font: { size: 10 },
			callback(e) {
				return e;
			},
			padding: 5,
			centerPointLabels: !1
		}
	};
	static defaultRoutes = {
		"angleLines.color": "borderColor",
		"pointLabels.color": "color",
		"ticks.color": "color"
	};
	static descriptors = { angleLines: { _fallback: "grid" } };
	constructor(e) {
		super(e), this.xCenter = void 0, this.yCenter = void 0, this.drawingArea = void 0, this._pointLabels = [], this._pointLabelItems = [];
	}
	setDimensions() {
		let e = this._padding = qa(Td(this.options) / 2), t = this.width = this.maxWidth - e.width, n = this.height = this.maxHeight - e.height;
		this.xCenter = Math.floor(this.left + t / 2 + e.left), this.yCenter = Math.floor(this.top + n / 2 + e.top), this.drawingArea = Math.floor(Math.min(t, n) / 2);
	}
	determineDataLimits() {
		let { min: e, max: t } = this.getMinMax(!1);
		this.min = R(e) && !isNaN(e) ? e : 0, this.max = R(t) && !isNaN(t) ? t : 0, this.handleTickRangeOptions();
	}
	computeTickLimit() {
		return Math.ceil(this.drawingArea / Td(this.options));
	}
	generateTickLabels(e) {
		_d.prototype.generateTickLabels.call(this, e), this._pointLabels = this.getLabels().map((e, t) => {
			let n = V(this.options.pointLabels.callback, [e, t], this);
			return n || n === 0 ? n : "";
		}).filter((e, t) => this.chart.getDataVisibility(t));
	}
	fit() {
		let e = this.options;
		e.display && e.pointLabels.display ? Od(this) : this.setCenterPoint(0, 0, 0, 0);
	}
	setCenterPoint(e, t, n, r) {
		this.xCenter += Math.floor((e - t) / 2), this.yCenter += Math.floor((n - r) / 2), this.drawingArea -= Math.min(this.drawingArea / 2, Math.max(e, t, n, r));
	}
	getIndexAngle(e) {
		let t = W / (this._pointLabels.length || 1), n = this.options.startAngle || 0;
		return K(e * t + Ar(n));
	}
	getDistanceFromCenterForValue(e) {
		if (F(e)) return NaN;
		let t = this.drawingArea / (this.max - this.min);
		return this.options.reverse ? (this.max - e) * t : (e - this.min) * t;
	}
	getValueForDistanceFromCenter(e) {
		if (F(e)) return NaN;
		let t = e / (this.drawingArea / (this.max - this.min));
		return this.options.reverse ? this.max - t : this.min + t;
	}
	getPointLabelContext(e) {
		let t = this._pointLabels || [];
		if (e >= 0 && e < t.length) {
			let n = t[e];
			return Bd(this.getContext(), e, n);
		}
	}
	getPointPosition(e, t, n = 0) {
		let r = this.getIndexAngle(e) - G + n;
		return {
			x: Math.cos(r) * t + this.xCenter,
			y: Math.sin(r) * t + this.yCenter,
			angle: r
		};
	}
	getPointPositionForValue(e, t) {
		return this.getPointPosition(e, this.getDistanceFromCenterForValue(t));
	}
	getBasePosition(e) {
		return this.getPointPositionForValue(e || 0, this.getBaseValue());
	}
	getPointLabelPosition(e) {
		let { left: t, top: n, right: r, bottom: i } = this._pointLabelItems[e];
		return {
			left: t,
			top: n,
			right: r,
			bottom: i
		};
	}
	drawBackground() {
		let { backgroundColor: e, grid: { circular: t } } = this.options;
		if (e) {
			let n = this.ctx;
			n.save(), n.beginPath(), Rd(this, this.getDistanceFromCenterForValue(this._endValue), t, this._pointLabels.length), n.closePath(), n.fillStyle = e, n.fill(), n.restore();
		}
	}
	drawGrid() {
		let e = this.ctx, t = this.options, { angleLines: n, grid: r, border: i } = t, a = this._pointLabels.length, o, s, c;
		if (t.pointLabels.display && Ld(this, a), r.display && this.ticks.forEach((e, t) => {
			if (t !== 0 || t === 0 && this.min < 0) {
				s = this.getDistanceFromCenterForValue(e.value);
				let n = this.getContext(t), o = r.setContext(n), c = i.setContext(n);
				zd(this, o, s, a, c);
			}
		}), n.display) {
			for (e.save(), o = a - 1; o >= 0; o--) {
				let r = n.setContext(this.getPointLabelContext(o)), { color: i, lineWidth: a } = r;
				a && i && (e.lineWidth = a, e.strokeStyle = i, e.setLineDash(r.borderDash), e.lineDashOffset = r.borderDashOffset, s = this.getDistanceFromCenterForValue(t.reverse ? this.min : this.max), c = this.getPointPosition(o, s), e.beginPath(), e.moveTo(this.xCenter, this.yCenter), e.lineTo(c.x, c.y), e.stroke());
			}
			e.restore();
		}
	}
	drawBorder() {}
	drawLabels() {
		let e = this.ctx, t = this.options, n = t.ticks;
		if (!n.display) return;
		let r = this.getIndexAngle(0), i, a;
		e.save(), e.translate(this.xCenter, this.yCenter), e.rotate(r), e.textAlign = "center", e.textBaseline = "middle", this.ticks.forEach((r, o) => {
			if (o === 0 && this.min >= 0 && !t.reverse) return;
			let s = n.setContext(this.getContext(o)), c = Y(s.font);
			if (i = this.getDistanceFromCenterForValue(this.ticks[o].value), s.showLabelBackdrop) {
				e.font = c.string, a = e.measureText(r.label).width, e.fillStyle = s.backdropColor;
				let t = qa(s.backdropPadding);
				e.fillRect(-a / 2 - t.left, -i - c.size / 2 - t.top, a + t.width, c.size + t.height);
			}
			ei(e, r.label, 0, -i, c, {
				color: s.color,
				strokeColor: s.textStrokeColor,
				strokeWidth: s.textStrokeWidth
			});
		}), e.restore();
	}
	drawTitle() {}
});
var Vd = {
	millisecond: {
		common: !0,
		size: 1,
		steps: 1e3
	},
	second: {
		common: !0,
		size: 1e3,
		steps: 60
	},
	minute: {
		common: !0,
		size: 6e4,
		steps: 60
	},
	hour: {
		common: !0,
		size: 36e5,
		steps: 24
	},
	day: {
		common: !0,
		size: 864e5,
		steps: 30
	},
	week: {
		common: !1,
		size: 6048e5,
		steps: 4
	},
	month: {
		common: !0,
		size: 2628e6,
		steps: 12
	},
	quarter: {
		common: !1,
		size: 7884e6,
		steps: 4
	},
	year: {
		common: !0,
		size: 3154e7
	}
}, Z = /* #__PURE__ */ Object.keys(Vd);
function Hd(e, t) {
	return e - t;
}
function Ud(e, t) {
	if (F(t)) return null;
	let n = e._adapter, { parser: r, round: i, isoWeekday: a } = e._parseOpts, o = t;
	return typeof r == "function" && (o = r(o)), R(o) || (o = typeof r == "string" ? n.parse(o, r) : n.parse(o)), o === null ? null : (i && (o = i === "week" && (Dr(a) || a === !0) ? n.startOf(o, "isoWeek", a) : n.startOf(o, i)), +o);
}
function Wd(e, t, n, r) {
	let i = Z.length;
	for (let a = Z.indexOf(e); a < i - 1; ++a) {
		let e = Vd[Z[a]], i = e.steps ? e.steps : 2 ** 53 - 1;
		if (e.common && Math.ceil((n - t) / (i * e.size)) <= r) return Z[a];
	}
	return Z[i - 1];
}
function Gd(e, t, n, r, i) {
	for (let a = Z.length - 1; a >= Z.indexOf(n); a--) {
		let n = Z[a];
		if (Vd[n].common && e._adapter.diff(i, r, n) >= t - 1) return n;
	}
	return Z[n ? Z.indexOf(n) : 0];
}
function Kd(e) {
	for (let t = Z.indexOf(e) + 1, n = Z.length; t < n; ++t) if (Vd[Z[t]].common) return Z[t];
}
function qd(e, t, n) {
	let r = t;
	if (n) {
		if (!n.length) return;
		let { lo: e, hi: i } = ni(n, t);
		r = n[e] >= t ? n[e] : n[i];
	}
	e[e.length - 1] !== r && e.push(r);
}
function Jd(e, t, n, r) {
	let i = e._adapter, a = +i.startOf(t[0].value, r), o = t[t.length - 1].value, s, c;
	for (s = a; s <= o; s = +i.add(s, 1, r)) c = n.get(s), c >= 0 && (t[c].major = !0);
	return t;
}
function Yd(e, t, n) {
	let r = t.length, i = Array(r), a = 0;
	for (; a < r; ++a) i[a] = {
		value: t[a],
		major: !1
	};
	if (r === 0 || !n) return i;
	let o = /* @__PURE__ */ new Map();
	for (a = 0; a < r; ++a) o.set(t[a], a);
	return Jd(e, i, o, n);
}
var Xd = class extends Vc {
	static id = "time";
	static defaults = {
		bounds: "data",
		adapters: {},
		time: {
			parser: !1,
			unit: !1,
			round: !1,
			isoWeekday: !1,
			minUnit: "millisecond",
			displayFormats: {}
		},
		ticks: {
			source: "auto",
			callback: !1,
			major: { enabled: !1 }
		}
	};
	constructor(e) {
		super(e), this._cache = {
			data: [],
			labels: [],
			all: []
		}, this._unit = "day", this._majorUnit = void 0, this._offsets = {}, this._normalized = !1, this._parseOpts = void 0;
	}
	init(e, t = {}) {
		let n = e.time ||= {}, r = this._adapter = new ys._date(e.adapters.date);
		r.init(t), nr(n.displayFormats, r.formats()), this._parseOpts = {
			parser: n.parser,
			round: n.round,
			isoWeekday: n.isoWeekday
		}, super.init(e), this._normalized = t.normalized;
	}
	parse(e, t) {
		return e === void 0 ? null : Ud(this, e);
	}
	beforeLayout() {
		super.beforeLayout(), this._cache = {
			data: [],
			labels: [],
			all: []
		};
	}
	determineDataLimits() {
		let e = this.options, t = this._adapter, n = e.time.unit || "day", { min: r, max: i, minDefined: a, maxDefined: o } = this.getUserBounds();
		function s(e) {
			!a && !isNaN(e.min) && (r = Math.min(r, e.min)), !o && !isNaN(e.max) && (i = Math.max(i, e.max));
		}
		a && o || (s(this._getLabelBounds()), (e.bounds !== "ticks" || e.ticks.source !== "labels") && s(this.getMinMax(!1))), r = R(r) && !isNaN(r) ? r : +t.startOf(Date.now(), n), i = R(i) && !isNaN(i) ? i : +t.endOf(Date.now(), n) + 1, this.min = Math.min(r, i - 1), this.max = Math.max(r + 1, i);
	}
	_getLabelBounds() {
		let e = this.getLabelTimestamps(), t = 1e400, n = -1e400;
		return e.length && (t = e[0], n = e[e.length - 1]), {
			min: t,
			max: n
		};
	}
	buildTicks() {
		let e = this.options, t = e.time, n = e.ticks, r = n.source === "labels" ? this.getLabelTimestamps() : this._generate();
		e.bounds === "ticks" && r.length && (this.min = this._userMin || r[0], this.max = this._userMax || r[r.length - 1]);
		let i = this.min, a = ai(r, i, this.max);
		this._unit = t.unit || (n.autoSkip ? Wd(t.minUnit, this.min, this.max, this._getLabelCapacity(i)) : Gd(this, a.length, t.minUnit, this.min, this.max)), this._majorUnit = !n.major.enabled || this._unit === "year" ? void 0 : Kd(this._unit), this.initOffsets(r);
		let o = Yd(this, a, this._majorUnit);
		return e.reverse ? o.reverse() : o;
	}
	afterAutoSkip() {
		this.options.offsetAfterAutoskip && this.initOffsets(this.ticks.map((e) => +e.value));
	}
	initOffsets(e = []) {
		let t = 0, n = 0, r, i;
		this.options.offset && e.length && (r = this.getDecimalForValue(e[0]), t = e.length === 1 ? 1 - r : (this.getDecimalForValue(e[1]) - r) / 2, i = this.getDecimalForValue(e[e.length - 1]), n = e.length === 1 ? i : (i - this.getDecimalForValue(e[e.length - 2])) / 2);
		let a = e.length < 3 ? .5 : .25;
		t = q(t, 0, a), n = q(n, 0, a), this._offsets = {
			start: t,
			end: n,
			factor: 1 / (t + 1 + n)
		};
	}
	_generate() {
		let e = this._adapter, t = this.min, n = this.max, r = this.options, i = r.time, a = i.unit || Wd(i.minUnit, t, n, this._getLabelCapacity(t)), o = B(r.ticks.stepSize, 1), s = a === "week" && i.isoWeekday, c = Dr(s) || s === !0, l = [], u = t, d, f;
		if (c && (u = +e.startOf(u, "isoWeek", s)), u = +e.startOf(u, c ? "day" : a), e.diff(n, t, a) > 1e5 * o) throw Error(t + " and " + n + " are too far apart with stepSize of " + o + " " + a);
		let p = r.ticks.source === "data" && this.getDataTimestamps();
		for (d = u, f = 0; d < n; d = +e.add(d, o, a), f++) qd(l, d, p);
		return (d === n || r.bounds === "ticks" || f === 1) && qd(l, d, p), l;
	}
	getLabelForValue(e) {
		let t = this._adapter, n = this.options.time;
		return n.tooltipFormat ? t.format(e, n.tooltipFormat) : t.format(e, n.displayFormats.datetime);
	}
	format(e, t) {
		let n = this.options.time.displayFormats, r = this._unit, i = t || n[r];
		return this._adapter.format(e, i);
	}
	_tickFormatFunction(e, t, n, r) {
		let i = this.options, a = i.ticks.callback;
		if (a) return V(a, [
			e,
			t,
			n
		], this);
		let o = i.time.displayFormats, s = this._unit, c = this._majorUnit, l = s && o[s], u = c && o[c], d = n[t], f = c && u && d && d.major;
		return this._adapter.format(e, r || (f ? u : l));
	}
	generateTickLabels(e) {
		let t = this.options.ticks.callback, n, r, i;
		for (n = 0, r = e.length; n < r; ++n) i = e[n], i.label = t ? V(t, [
			i.value,
			n,
			e
		], this) : this._tickFormatFunction(i.value, n, e);
	}
	getDecimalForValue(e) {
		return e === null ? NaN : (e - this.min) / (this.max - this.min);
	}
	getPixelForValue(e) {
		let t = this._offsets, n = this.getDecimalForValue(e);
		return this.getPixelForDecimal((t.start + n) * t.factor);
	}
	getValueForPixel(e) {
		let t = this._offsets, n = this.getDecimalForPixel(e) / t.factor - t.start;
		return this.min + n * (this.max - this.min);
	}
	_getLabelSize(e) {
		let t = this.options.ticks, n = this.ctx.measureText(e).width, r = Ar(this.isHorizontal() ? t.maxRotation : t.minRotation), i = Math.cos(r), a = Math.sin(r), o = this._resolveTickFontOptions(0).size;
		return {
			w: n * i + o * a,
			h: n * a + o * i
		};
	}
	_getLabelCapacity(e) {
		let t = this.options.time, n = t.displayFormats, r = n[t.unit] || n.millisecond, i = this._tickFormatFunction(e, 0, Yd(this, [e], this._majorUnit), r), a = this._getLabelSize(i), o = Math.floor(this.isHorizontal() ? this.width / a.w : this.height / a.h) - 1;
		return o > 0 ? o : 1;
	}
	getDataTimestamps() {
		let e = this._cache.data || [], t, n;
		if (e.length) return e;
		let r = this.getMatchingVisibleMetas();
		if (this._normalized && r.length) return this._cache.data = r[0].controller.getAllParsedValues(this);
		for (t = 0, n = r.length; t < n; ++t) e = e.concat(r[t].controller.getAllParsedValues(this));
		return this._cache.data = this.normalize(e);
	}
	getLabelTimestamps() {
		let e = this._cache.labels || [], t, n;
		if (e.length) return e;
		let r = this.getLabels();
		for (t = 0, n = r.length; t < n; ++t) e.push(Ud(this, r[t]));
		return this._cache.labels = this._normalized ? e : this.normalize(e);
	}
	normalize(e) {
		return ui(e.sort(Hd));
	}
};
function Zd(e, t, n) {
	let r = 0, i = e.length - 1, a, o, s, c;
	n ? (t >= e[r].pos && t <= e[i].pos && ({lo: r, hi: i} = ri(e, "pos", t)), {pos: a, time: s} = e[r], {pos: o, time: c} = e[i]) : (t >= e[r].time && t <= e[i].time && ({lo: r, hi: i} = ri(e, "time", t)), {time: a, pos: s} = e[r], {time: o, pos: c} = e[i]);
	let l = o - a;
	return l ? s + (c - s) * (t - a) / l : s;
}
(class extends Xd {
	static id = "timeseries";
	static defaults = Xd.defaults;
	constructor(e) {
		super(e), this._table = [], this._minPos = void 0, this._tableRange = void 0;
	}
	initOffsets() {
		let e = this._getTimestampsForTable(), t = this._table = this.buildLookupTable(e);
		this._minPos = Zd(t, this.min), this._tableRange = Zd(t, this.max) - this._minPos, super.initOffsets(e);
	}
	buildLookupTable(e) {
		let { min: t, max: n } = this, r = [], i = [], a, o, s, c, l;
		for (a = 0, o = e.length; a < o; ++a) c = e[a], c >= t && c <= n && r.push(c);
		if (r.length < 2) return [{
			time: t,
			pos: 0
		}, {
			time: n,
			pos: 1
		}];
		for (a = 0, o = r.length; a < o; ++a) l = r[a + 1], s = r[a - 1], c = r[a], Math.round((l + s) / 2) !== c && i.push({
			time: c,
			pos: a / (o - 1)
		});
		return i;
	}
	_generate() {
		let e = this.min, t = this.max, n = super.getDataTimestamps();
		return n.includes(e) && n.length || n.splice(0, 0, e), n.includes(t) && n.length !== 1 || n.push(t), n.sort((e, t) => e - t);
	}
	_getTimestampsForTable() {
		let e = this._cache.all || [];
		if (e.length) return e;
		let t = this.getDataTimestamps(), n = this.getLabelTimestamps();
		return e = t.length && n.length ? this.normalize(t.concat(n)) : t.length ? t : n, e = this._cache.all = e;
	}
	getDecimalForValue(e) {
		return (Zd(this._table, e) - this._minPos) / this._tableRange;
	}
	getValueForPixel(e) {
		let t = this._offsets, n = this.getDecimalForPixel(e) / t.factor - t.start;
		return Zd(this._table, n * this._tableRange + this._minPos, !0);
	}
});
// resources/js/hourly-refresh.js
function Qd() {
	let e = 36e5, t = 5e3, n = /* @__PURE__ */ new WeakMap(), r = /* @__PURE__ */ new WeakMap();
	function i(n) {
		return !n.matches("[data-import-pending]") && !n.querySelector("[data-import-pending]") ? (r.delete(n), e) : (r.has(n) || r.set(n, Date.now()), Date.now() - r.get(n) < 6e5 ? t : e);
	}
	let a = !1;
	async function o() {
		let e = [...document.querySelectorAll("[data-hourly-refresh]")];
		for (let t of e) n.has(t) || n.set(t, Date.now());
		if (!(a || document.hidden)) {
			a = !0;
			try {
				for (let t of e) {
					let e = n.get(t);
					if (Date.now() - e < i(t)) continue;
					let r = window.Livewire?.find(t.getAttribute("wire:id"));
					if (r) try {
						await r.$refresh(), n.set(t, Date.now());
					} catch {
						n.set(t, Date.now());
					}
				}
			} finally {
				a = !1;
			}
		}
	}
	o(), setInterval(o, t), document.addEventListener("visibilitychange", o), document.addEventListener("livewire:navigated", o);
}
var $d = [
	"revenue",
	"audience",
	"conversions",
	"product",
	"social",
	"search",
	"seo",
	"development",
	"distribution",
	"content",
	"competitors",
	"reliability",
	"page_speed"
], ef = /^[a-z][a-z0-9_]{0,39}$/;
function tf(e, t) {
	let n = [...String(e || "").split(","), ...t].map((e) => String(e).trim()).filter((e) => ef.test(e));
	return n.length ? [...new Set(n)] : $d;
}
function nf(e, t, n) {
	return `metribay.groups.v1.${e}.${t}.${n}`;
}
function rf(e) {
	try {
		let t = decodeURIComponent(e.slice(1));
		return t ? document.getElementById(t) : null;
	} catch {
		return null;
	}
}
function af(e, t = $d) {
	let n;
	try {
		n = JSON.parse(e);
	} catch {
		return [];
	}
	if (!Array.isArray(n)) return [];
	let r = new Set(t);
	return [...new Set(n.filter((e) => typeof e == "string" && r.has(e)))];
}
var of = /* @__PURE__ */ new Map(), sf = /* @__PURE__ */ new Set(), cf = !1, lf = null, uf = () => {}, df = null, ff = !1, pf = /* @__PURE__ */ new Map(), mf = /* @__PURE__ */ new Set();
function hf() {
	try {
		return globalThis.localStorage;
	} catch {
		return null;
	}
}
function gf(e, t = $d) {
	if (!e) return [];
	if (cf) return af(JSON.stringify(of.get(e) ?? []), t);
	let n = hf();
	if (!n) return cf = !0, [];
	try {
		return af(n.getItem(e), t);
	} catch {
		return cf = !0, of.get(e) ?? [];
	}
}
function _f(e, t, n = $d) {
	let r = af(JSON.stringify(t), n);
	if (!e) {
		of.set("page", r), cf = !0;
		return;
	}
	if (cf) {
		of.set(e, r);
		return;
	}
	let i = hf();
	if (!i) cf = !0, of.set(e, r);
	else try {
		i.setItem(e, JSON.stringify(r));
	} catch {
		cf = !0, of.set(e, r);
	}
}
function vf() {
	return document.querySelector("[data-group-scope]");
}
function yf(e) {
	let t = e ? [...e.querySelectorAll("[data-collapsible][data-group-key]")].map((e) => e.dataset.groupKey) : [];
	return tf(e?.dataset.groupKeys, t);
}
function bf(e = vf()) {
	return !e?.dataset.viewerId || !e.dataset.workspaceId || !e.dataset.projectId ? null : nf(e.dataset.viewerId, e.dataset.workspaceId, e.dataset.projectId);
}
function xf(e, t) {
	if (!e || e.dataset.folded === void 0 || !e.dataset.projectId) return null;
	let n = e.dataset.projectId;
	if (pf.has(n)) return af(JSON.stringify(pf.get(n)), t);
	let r = af(e.dataset.folded, t);
	if (r.length === 0 && !mf.has(n)) {
		mf.add(n);
		let r = gf(bf(e), t);
		if (r.length > 0) {
			Sf(e, r, t);
			try {
				globalThis.localStorage?.removeItem(bf(e));
			} catch {}
			return r;
		}
	}
	return r;
}
function Sf(e, t, n) {
	let r = af(JSON.stringify(t), n);
	pf.set(e.dataset.projectId, r), df?.(Number(e.dataset.projectId), r);
}
function Cf(e, t) {
	return xf(e, t) ?? gf(bf(e), t);
}
function wf(e, t, n) {
	xf(e, n) === null ? _f(bf(e), t, n) : Sf(e, t, n);
}
function Tf(e = vf()) {
	return Cf(e, yf(e)).filter((e) => !sf.has(e));
}
function Ef(e, t) {
	let n = e.querySelector("[data-group-toggle]"), r = e.querySelector("[data-group-body]");
	if (!n || !r) return;
	n.setAttribute("aria-expanded", String(t)), r.hidden = !t;
	let i = n.querySelector(".sr-only"), a = t ? n.dataset.labelExpanded : n.dataset.labelCollapsed;
	i && i.textContent !== a && (i.textContent = a);
}
function Df() {
	let e = [...document.querySelectorAll("[data-group-toggle]")].some((e) => e.getAttribute("aria-expanded") === "false");
	document.querySelectorAll("[data-group-recovery]").forEach((t) => {
		t.hidden = !e;
	});
}
function Of() {
	let e = vf();
	if (!e) return;
	let t = bf(e) ?? "";
	t !== lf && (sf.clear(), lf = t);
	let n = new Set(Tf(e));
	e.querySelectorAll("[data-collapsible]").forEach((e) => Ef(e, !n.has(e.dataset.groupKey))), Df();
}
function kf(e) {
	let t = e?.closest?.("[data-collapsible]");
	if (!t) return !1;
	let n = t.querySelector("[data-group-toggle]");
	return !n || n.getAttribute("aria-expanded") !== "false" ? !1 : (t.dataset.groupKey && sf.add(t.dataset.groupKey), Ef(t, !0), Df(), uf(), !0);
}
function Af(e, t) {
	let n = vf(), r = yf(n), i = new Set(Cf(n, r));
	t(i), e && sf.delete(e), wf(n, [...i], r);
}
function jf(e) {
	let t = e.closest?.(".group-title h2");
	return !t || e.closest("a, button, input, select, textarea, label") ? null : t.closest(".group-title")?.querySelector("[data-group-toggle]") ?? null;
}
function Mf(e) {
	let t = e.target.closest?.("[data-group-toggle]") ?? jf(e.target);
	if (t) {
		let e = t.closest("[data-collapsible]"), n = e?.dataset.groupKey, r = t.getAttribute("aria-expanded") !== "false";
		Af(n, (e) => {
			r ? e.add(n) : e.delete(n);
		}), e && Ef(e, !r), Df(), uf();
		return;
	}
	let n = e.target.closest?.("[data-group-expand-all]");
	if (n) {
		let e = document.activeElement === n ? vf()?.querySelector("[data-group-toggle][aria-expanded=\"false\"]") : null;
		sf.clear(), wf(vf(), [], yf(vf())), Of(), e?.focus(), uf();
		return;
	}
	if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
	let r = e.target.closest?.("a[href]");
	if (!r || r.target && r.target !== "_self" || r.hasAttribute("download")) return;
	let i;
	try {
		i = new URL(r.href, window.location.href);
	} catch {
		return;
	}
	if (i.origin !== window.location.origin || i.pathname !== window.location.pathname || i.search !== window.location.search || !i.hash) return;
	let a = rf(i.hash);
	a && (i.hash === window.location.hash ? (e.preventDefault(), window.dispatchEvent(new HashChangeEvent("hashchange"))) : kf(a));
}
function Nf(e = () => {}, t = null) {
	uf = e, df = t, ff || typeof document > "u" || (ff = !0, document.addEventListener("click", Mf));
}
function Pf(e, t, n) {
	return `metribay.views.v1.${e}.${t}.${n}`;
}
function Ff(e) {
	return String(e ?? "").replace(/[\u0000-\u001F\u007F]/g, "").trim().slice(0, 40);
}
function If(e, t = $d) {
	if (!Array.isArray(e)) return [];
	let n = new Set(t), r = /* @__PURE__ */ new Set();
	for (let t of e) typeof t == "string" && n.has(t) && r.add(t);
	return t.filter((e) => r.has(e));
}
function Lf(e, t = $d) {
	let n;
	try {
		n = JSON.parse(e);
	} catch {
		return [];
	}
	if (!Array.isArray(n)) return [];
	let r = [], i = /* @__PURE__ */ new Set(), a = /* @__PURE__ */ new Set();
	for (let e of n) {
		if (!e || typeof e != "object") continue;
		let n = typeof e.id == "string" && /^[a-z0-9]{8,16}$/.test(e.id) ? e.id : "", o = typeof e.name == "string" ? Ff(e.name) : "", s = If(e.groups, t);
		if (n && o && s.length !== 0 && !a.has(n) && !i.has(o) && (a.add(n), i.add(o), r.push({
			id: n,
			name: o,
			groups: s
		}), r.length === 12)) break;
	}
	return r;
}
function Rf() {
	let e = /* @__PURE__ */ new Uint8Array(12);
	if (globalThis.crypto?.getRandomValues) globalThis.crypto.getRandomValues(e);
	else for (let t = 0; t < e.length; t++) e[t] = Math.floor(Math.random() * 256);
	return [...e].map((e) => "abcdefghijklmnopqrstuvwxyz0123456789"[e % 36]).join("");
}
function zf(e, t, n = $d, r = 12) {
	let i = Ff(t?.name), a = If(t?.groups, n);
	if (!i) return {
		views: e,
		error: "name",
		saved: null
	};
	if (a.length === 0) return {
		views: e,
		error: "groups",
		saved: null
	};
	let o = e.findIndex((e) => e.name === i);
	if (o === -1 && e.length >= r) return {
		views: e,
		error: "limit",
		saved: null
	};
	let s = {
		id: o === -1 ? typeof t.id == "string" && /^[a-z0-9]{8,16}$/.test(t.id) ? t.id : Rf() : e[o].id,
		name: i,
		groups: a
	}, c = e.slice();
	return o === -1 ? c.push(s) : c[o] = s, {
		views: c,
		error: null,
		saved: s
	};
}
function Bf(e, t, n) {
	let r = Ff(n);
	if (!r) return {
		views: e,
		error: "name"
	};
	let i = e.findIndex((e) => e.id === t);
	if (i === -1) return {
		views: e,
		error: "missing"
	};
	if (e.some((e) => e.id !== t && e.name === r)) return {
		views: e,
		error: "taken"
	};
	let a = e.slice();
	return a[i] = {
		...a[i],
		name: r
	}, {
		views: a,
		error: null
	};
}
function Vf(e, t) {
	return e.filter((e) => e.id !== t);
}
function Hf(e, t) {
	let n = e instanceof URL ? e : new URL(e, "http://localhost"), r = new URL(t, n);
	if (r.pathname !== n.pathname) return !1;
	let i = /* @__PURE__ */ new Set([...r.searchParams.keys(), ...n.searchParams.keys()]);
	for (let e of i) {
		let t = r.searchParams.getAll(e), i = n.searchParams.getAll(e);
		if (t.length !== i.length || t.some((e, t) => e !== i[t])) return !1;
	}
	return !0;
}
function Uf(e, t) {
	let n = If(e), r = If(t);
	return n.length === r.length && n.every((e, t) => e === r[t]);
}
function Wf(e, t, n) {
	let r = new URL(e, "http://localhost"), i = new FormData(t);
	for (let [e, t] of i) e !== "groups" && e !== "groups[]" && t !== "" && r.searchParams.append(e, t);
	let a = If(n);
	return a.length && r.searchParams.set("groups", a.join(",")), `${r.pathname}${r.search}`;
}
var Gf = /* @__PURE__ */ new Map(), Kf = !1, qf = !1;
function Jf() {
	try {
		return globalThis.localStorage;
	} catch {
		return null;
	}
}
function Yf(e, t = $d) {
	if (!e) return [];
	if (Kf) return Lf(JSON.stringify(Gf.get(e) ?? []), t);
	let n = Jf();
	if (!n) return Kf = !0, [];
	try {
		return Lf(n.getItem(e), t);
	} catch {
		return Kf = !0, Gf.get(e) ?? [];
	}
}
function Xf(e) {
	if (e) {
		Gf.delete(e);
		try {
			Jf()?.removeItem(e);
		} catch {}
	}
}
function Zf(e) {
	return Lf(e.dataset.views ?? "[]", np(e));
}
async function Qf(e, t, n) {
	let r = document.querySelector("meta[name=\"csrf-token\"]")?.content ?? "", i = await fetch(e, {
		method: t,
		credentials: "same-origin",
		headers: {
			"Content-Type": "application/json",
			Accept: "application/json",
			"X-CSRF-TOKEN": r,
			"X-Requested-With": "XMLHttpRequest"
		},
		body: JSON.stringify({ views: n })
	});
	if (!i.ok) throw Error(`HTTP ${i.status}`);
	return (await i.json()).views;
}
function $f(e, t) {
	let n = Lf(JSON.stringify(t), np(e));
	return e.dataset.views = JSON.stringify(n), e.dataset.viewsUrl ? Qf(e.dataset.viewsUrl, "PUT", n).then((t) => {
		e.dataset.views = JSON.stringify(t), sp();
	}).catch(() => {
		ip(e, "msgFailed");
	}) : Promise.resolve();
}
function ep(e) {
	return e.closest("[data-group-scope]");
}
function tp(e) {
	let t = ep(e);
	return !t?.dataset.viewerId || !t.dataset.workspaceId || !t.dataset.projectId ? null : Pf(t.dataset.viewerId, t.dataset.workspaceId, t.dataset.projectId);
}
function np(e) {
	let t = (e.dataset.knownGroups || "").split(",").filter((e) => $d.includes(e));
	return t.length ? t : $d;
}
function rp(e) {
	return [...e.querySelectorAll("[data-group]:checked")].map((e) => e.value);
}
function ip(e, t, n = {}) {
	let r = e.dataset[t] || "";
	for (let [e, t] of Object.entries(n)) r = r.replaceAll(`:${e}`, t);
	let i = e.querySelector("[data-view-status]");
	return i && (i.textContent = r), r;
}
function ap(e) {
	return If((e.dataset.activeGroups || "").split(","));
}
function op(e, t, n) {
	let r = e.querySelector("[data-saved-link]"), i = e.querySelector("[data-saved-input]"), a = n.querySelector("[data-custom-view-form]");
	r.href = Wf(a.action, a, t.groups), r.textContent = t.name, i.value = t.name, e.dataset.id = t.id, n.dataset.viewsUrl || e.querySelectorAll("[data-saved-rename], [data-saved-remove]").forEach((e) => e.remove()), n.dataset.match === "custom" && Uf(t.groups, ap(n)) ? r.setAttribute("aria-current", "page") : r.removeAttribute("aria-current");
}
function sp() {
	document.activeElement?.matches?.("[data-saved-input], [data-view-name]") || document.querySelectorAll("[data-project-views]").forEach((e) => {
		let t = e.querySelector("[data-saved-views]"), n = e.querySelector("[data-saved-view-template]"), r = e.querySelector("[data-saved-empty]"), i = e.querySelector("[data-saved-heading]"), a = e.querySelector("[data-custom-view-form]");
		if (!t || !n || !a) return;
		let o = Zf(e), s = e.querySelector("[data-views-keep]");
		if (s) {
			let t = e.dataset.keepUrl ? Yf(tp(e), np(e)) : [];
			s.hidden = t.length === 0;
			let n = s.querySelector("[data-views-keep-count]");
			n && (n.textContent = (s.dataset.label || "").replaceAll(":count", String(t.length)));
		}
		let c = JSON.stringify([
			e.dataset.match,
			e.dataset.activeGroups,
			Wf(a.action, a, []),
			o
		]);
		if (t.dataset.rendered === c) return;
		t.dataset.rendered = c, t.replaceChildren();
		for (let r of o) {
			let i = n.content.firstElementChild.cloneNode(!0);
			op(i, r, e), t.append(i);
		}
		r && (r.hidden = o.length > 0), i && (i.hidden = o.length === 0);
		let l = e.querySelector("summary"), u = o.find((t) => e.dataset.match === "custom" && Uf(t.groups, ap(e)));
		l && e.dataset.summaryLabel && (l.textContent = u ? u.name : e.dataset.summaryLabel);
	});
}
function cp(e) {
	let t = e.target.closest?.("[data-project-views]");
	if (!t) return;
	let n = e.target.closest("[data-saved-rename]"), r = e.target.closest("[data-saved-rename-save]"), i = e.target.closest("[data-saved-remove]"), a = e.target.closest("[data-view-save]"), o = e.target.closest("[data-views-keep-yes]"), s = e.target.closest("[data-views-keep-no]");
	if (o || s) {
		let e = tp(t), n = Yf(e, np(t)), r = () => {
			Xf(e), sp();
		};
		if (s || !t.dataset.keepUrl) {
			r();
			return;
		}
		Qf(t.dataset.keepUrl, "POST", n).then((e) => {
			t.dataset.views = JSON.stringify(e), ip(t, "msgKept"), r();
		}).catch(() => ip(t, "msgFailed"));
		return;
	}
	if (n) {
		let e = n.closest("[data-saved-row]");
		e.querySelector("[data-saved-link]").hidden = !0;
		let t = e.querySelector("[data-saved-input]");
		t.hidden = !1, n.hidden = !0, e.querySelector("[data-saved-rename-save]").hidden = !1, t.focus(), t.select();
		return;
	}
	if (r) {
		let e = r.closest("[data-saved-row]"), n = Bf(Zf(t), e.dataset.id, e.querySelector("[data-saved-input]").value);
		if (n.error) {
			ip(t, n.error === "taken" ? "msgTaken" : "msgName"), e.querySelector("[data-saved-input]").focus();
			return;
		}
		$f(t, n.views), ip(t, "msgRenamed"), document.activeElement?.matches?.("[data-saved-input]") && document.activeElement.blur(), sp();
		return;
	}
	if (i) {
		let e = i.closest("[data-saved-row]");
		$f(t, Vf(Zf(t), e.dataset.id)), ip(t, "msgRemoved"), sp();
		return;
	}
	if (!a) return;
	let c = np(t), l = t.querySelector("[data-view-name]")?.value ?? "", u = zf(Zf(t), {
		name: l,
		groups: rp(t)
	}, c, Number(t.dataset.max) || 12);
	if (u.error) {
		ip(t, u.error === "limit" ? "msgLimit" : u.error === "groups" ? "msgGroups" : "msgName", { count: t.dataset.max || "12" }), t.querySelector(u.error === "groups" ? "[data-group]" : "[data-view-name]")?.focus();
		return;
	}
	let d = $f(t, u.views), f = t.querySelector("[data-custom-view-form]"), p = Wf(f.action, f, u.saved.groups);
	if (!Hf(window.location.href, p)) {
		d.then(() => window.location.assign(p));
		return;
	}
	ip(t, "msgSaved");
	let m = t.querySelector("[data-view-name]");
	m && (m.value = "", document.activeElement === m && m.blur()), sp();
}
function lp(e) {
	let t = e.target;
	if (!t?.matches?.("[data-custom-view-form]")) return;
	e.preventDefault();
	let n = rp(t.closest("[data-project-views]"));
	window.location.assign(Wf(t.action, t, n));
}
function up(e) {
	if (e.target.matches?.("[data-view-name]") && e.key === "Enter") {
		e.preventDefault(), e.stopPropagation(), e.target.closest("[data-project-views]")?.querySelector("[data-view-save]")?.click();
		return;
	}
	let t = e.target.closest?.("[data-saved-input]");
	if (!t || !["Enter", "Escape"].includes(e.key)) return;
	e.stopPropagation();
	let n = t.closest("[data-saved-row]");
	e.preventDefault(), e.key === "Escape" ? (t.value = n.querySelector("[data-saved-link]").textContent, t.hidden = !0, n.querySelector("[data-saved-link]").hidden = !1, n.querySelector("[data-saved-rename]").hidden = !1, n.querySelector("[data-saved-rename-save]").hidden = !0, n.querySelector("[data-saved-rename]").focus()) : n.querySelector("[data-saved-rename-save]").click();
}
function dp() {
	sp(), qf || typeof document > "u" || (qf = !0, document.addEventListener("click", cp), document.addEventListener("submit", lp), document.addEventListener("keydown", up, !0));
}
// resources/js/passkeys.js
function fp(e) {
	let t = new Uint8Array(e), n = "";
	for (let e of t) n += String.fromCharCode(e);
	return btoa(n).replace(/\+/g, "-").replace(/\//g, "_").replace(/=+$/, "");
}
function pp(e) {
	let t = e.replace(/-/g, "+").replace(/_/g, "/"), n = atob(t + "=".repeat((4 - t.length % 4) % 4)), r = new Uint8Array(n.length);
	for (let e = 0; e < n.length; e += 1) r[e] = n.charCodeAt(e);
	return r.buffer;
}
var mp = (e) => (e || []).map((e) => ({
	...e,
	id: pp(e.id)
}));
function hp(e) {
	return {
		...e,
		challenge: pp(e.challenge),
		user: {
			...e.user,
			id: pp(e.user.id)
		},
		excludeCredentials: mp(e.excludeCredentials)
	};
}
function gp(e) {
	return {
		...e,
		challenge: pp(e.challenge),
		allowCredentials: mp(e.allowCredentials)
	};
}
function _p(e) {
	let { response: t } = e, n = { clientDataJSON: fp(t.clientDataJSON) };
	return t.attestationObject ? (n.attestationObject = fp(t.attestationObject), typeof t.getTransports == "function" && (n.transports = t.getTransports())) : (n.authenticatorData = fp(t.authenticatorData), n.signature = fp(t.signature), t.userHandle && (n.userHandle = fp(t.userHandle))), {
		id: e.id,
		rawId: fp(e.rawId),
		type: e.type,
		response: n
	};
}
function vp(e = window) {
	return !!(e.PublicKeyCredential && e.navigator?.credentials?.create && e.isSecureContext);
}
async function yp(e, t = "GET", n = void 0) {
	let r = document.querySelector("meta[name=\"csrf-token\"]")?.content || "", i = await fetch(e, {
		method: t,
		credentials: "same-origin",
		headers: {
			Accept: "application/json",
			"X-Requested-With": "XMLHttpRequest",
			...n ? {
				"Content-Type": "application/json",
				"X-CSRF-TOKEN": r
			} : {}
		},
		body: n ? JSON.stringify(n) : void 0
	}), a = {};
	try {
		a = await i.json();
	} catch {}
	return {
		response: i,
		data: a
	};
}
function bp(e, t) {
	return (e?.errors ? Object.values(e.errors).flat() : [])[0] || e?.message || t;
}
function xp(e, t) {
	let n = e.querySelector("[data-passkey-error]"), r = e.querySelectorAll("button"), i = (e) => {
		n && (n.textContent = e, n.hidden = !e);
	}, a = (e) => r.forEach((t) => {
		t.disabled = e;
	});
	async function o(e) {
		i(""), a(!0);
		try {
			await e();
		} catch (e) {
			i(e?.name === "NotAllowedError" ? t("The passkey prompt was cancelled or timed out.") : e?.userMessage || t("The passkey could not be used. Try again.")), a(!1);
		}
	}
	let s = (e) => Object.assign(Error(e), { userMessage: e });
	async function c() {
		let n = await yp(e.dataset.optionsUrl);
		if (!n.response.ok) throw s(bp(n.data, t("The passkey could not be used. Try again.")));
		let r = await navigator.credentials.get({ publicKey: gp(n.data.options) }), i = e.querySelector("[data-passkey-remember]") || document.querySelector("input[name=\"remember\"]"), a = await yp(e.dataset.submitUrl, "POST", {
			credential: _p(r),
			remember: !!i?.checked
		});
		if (!a.response.ok) throw s(bp(a.data, t("The passkey could not be used. Try again.")));
		window.location.assign(e.dataset.redirect || a.data.redirect || "/");
	}
	async function l(n) {
		let r = await yp(e.dataset.optionsUrl);
		if (r.response.status === 423) {
			window.location.assign(e.dataset.confirmUrl);
			return;
		}
		if (!r.response.ok) throw s(bp(r.data, t("The passkey could not be added. Try again.")));
		let i = await navigator.credentials.create({ publicKey: hp(r.data.options) }), a = await yp(e.dataset.submitUrl, "POST", {
			name: n,
			credential: _p(i)
		});
		if (a.response.status === 423) window.location.assign(e.dataset.confirmUrl);
		else {
			if (!a.response.ok) throw s(bp(a.data, t("The passkey could not be added. Try again.")));
			window.location.reload();
		}
	}
	e.matches("form") ? e.addEventListener("submit", (t) => {
		t.preventDefault();
		let n = e.querySelector("input[name=\"name\"]")?.value.trim() || "";
		o(() => l(n));
	}) : e.querySelector("[data-passkey-start]")?.addEventListener("click", () => o(c));
}
function Sp(e) {
	let t = document.querySelectorAll("[data-passkey]");
	if (!t.length) return;
	let n = vp();
	document.querySelectorAll("[data-passkey-unsupported]").forEach((e) => {
		e.hidden = n;
	}), n && t.forEach((t) => {
		t.hidden = !1, xp(t, e);
	});
}
// resources/js/provider-filter.js
function Cp(e) {
	return e.normalize("NFD").replace(/[̀-ͯ]/g, "").toLowerCase().replace(/\s+/g, " ").trim();
}
function wp(e, t) {
	let n = Cp(t), r = 0;
	e.querySelectorAll("[data-provider-group]").forEach((e) => {
		let t = Cp(e.querySelector("h3")?.textContent ?? ""), i = 0;
		e.querySelectorAll("[data-provider-row]").forEach((e) => {
			e.hidden = n !== "" && !t.includes(n) && !Cp(e.textContent).includes(n), e.hidden || i++;
		}), e.hidden = i === 0, r += i;
	});
	let i = e.querySelector("[data-provider-empty]");
	return i && (i.hidden = r > 0), r;
}
// resources/js/app.js
Nl.register(_s, Jl, Xl, gs, ou, pd, vd, od, Ru);
var Tp = document.documentElement, Ep = /* @__PURE__ */ new Set(), Dp = window.metribayPreferences ?? null, Op = [
	"theme",
	"numbers",
	"density"
];
function kp(e) {
	if (!Dp?.url) return Promise.resolve(!1);
	let t = document.querySelector("meta[name=\"csrf-token\"]")?.content ?? "";
	return fetch(Dp.url, {
		method: "POST",
		credentials: "same-origin",
		headers: {
			"Content-Type": "application/json",
			Accept: "application/json",
			"X-CSRF-TOKEN": t,
			"X-Requested-With": "XMLHttpRequest"
		},
		body: JSON.stringify(e)
	}).then((e) => e.ok).catch(() => !1);
}
function Ap(e, t) {
	Dp && (Dp.values[e] = t, Dp.chosen.includes(e) || Dp.chosen.push(e));
}
var jp = {
	get(e, t) {
		if (Dp && Op.includes(e) && Dp.chosen.includes(e)) return Dp.values[e];
		try {
			return localStorage.getItem(`metribay.${e}`) || t;
		} catch {
			return t;
		}
	},
	set(e, t) {
		try {
			localStorage.setItem(`metribay.${e}`, t);
		} catch {}
		Dp && Op.includes(e) && (Ap(e, t), kp({ [e]: t }));
	}
};
function Mp() {
	if (!Dp) return;
	let e = {
		theme: [
			"light",
			"dark",
			"system"
		],
		numbers: ["full", "compact"],
		density: ["comfortable", "compact"]
	}, t = {};
	for (let n of Op) {
		if (Dp.chosen.includes(n)) continue;
		let r = null;
		try {
			r = localStorage.getItem(`metribay.${n}`);
		} catch {}
		r && e[n].includes(r) && (t[n] = r);
	}
	if (Object.keys(t).length !== 0) {
		for (let [e, n] of Object.entries(t)) Ap(e, n);
		kp(t);
	}
}
var Np = window.matchMedia("(prefers-color-scheme: dark)"), Pp = !1, Fp = {};
try {
	Fp = JSON.parse(document.getElementById("metribay-i18n")?.textContent || "{}");
} catch {}
function Q(e, t = {}) {
	let n = Fp[e] ?? e;
	for (let [e, r] of Object.entries(t)) n = n.replaceAll(`:${e}`, r);
	return n;
}
function Ip() {
	let e = jp.get("theme", "system");
	return [
		"light",
		"dark",
		"system"
	].includes(e) ? e : "system";
}
function Lp(e = Ip(), t = !1) {
	if (![
		"light",
		"dark",
		"system"
	].includes(e)) return;
	t && jp.set("theme", e), Tp.dataset.theme = e === "system" ? Np.matches ? "dark" : "light" : e, document.querySelector("meta[name=\"theme-color\"]")?.setAttribute("content", Tp.dataset.theme === "dark" ? "#101925" : "#fafaf7");
	let n = {
		light: Q("Light"),
		dark: Q("Dark"),
		system: Q("System")
	};
	document.querySelectorAll("[data-theme-input]").forEach((t) => {
		t.checked = t.value === e;
	}), document.querySelectorAll("[data-theme-menu]").forEach((t) => {
		t.setAttribute("aria-label", Q("Color theme: :current", { current: n[e] }));
	}), document.querySelectorAll("[data-theme-choice]").forEach((t) => {
		t.setAttribute("aria-pressed", String(t.dataset.themeChoice === e));
	}), document.querySelectorAll("[data-theme-system-hint]").forEach((e) => {
		e.textContent = Q("Matches this device. Right now, :appearance.", { appearance: n[Tp.dataset.theme] });
	}), lm();
}
Np.addEventListener("change", () => {
	Ip() === "system" && Lp();
});
function $(e) {
	return e != null && e !== "" && Number.isFinite(Number(e)) ? Number(e) : null;
}
function Rp(e, t = "count", n = !1, r = null) {
	if (e === null) return Q("Unavailable");
	if (t === "status") return {
		0: Q("Paused"),
		1: Q("Not checked yet"),
		2: Q("Up"),
		8: Q("Seems down"),
		9: Q("Down")
	}[e] ?? String(e);
	if (t === "seconds") return zp(e);
	if (t === "currency" && r) return new Intl.NumberFormat(document.documentElement.lang || "en", {
		style: "currency",
		currency: r,
		notation: n && Math.abs(e) >= 1e3 ? "compact" : "standard"
	}).format(e);
	let i = { maximumFractionDigits: t === "score" ? 0 : t === "rating" ? 1 : t === "ratio" ? 3 : t === "percent" ? 2 : +!Number.isInteger(e) };
	n && Math.abs(e) >= 1e3 && ![
		"percent",
		"ms",
		"score",
		"rating",
		"ratio"
	].includes(t) && (i.notation = "compact", i.maximumFractionDigits = 1);
	let a = new Intl.NumberFormat(document.documentElement.lang || "en", i).format(e);
	return t === "percent" ? `${a}%` : t === "ms" ? `${a} ms` : t === "score" ? `${a}/100` : t === "rating" ? `${a}/5` : a;
}
function zp(e) {
	let t = Math.max(0, Math.round(e)), n = (e) => String(e).padStart(2, "0");
	return t < 60 ? `${t} s` : t < 3600 ? `${Math.floor(t / 60)} min ${n(t % 60)} s` : `${Math.floor(t / 3600)} h ${n(Math.floor(t % 3600 / 60))} min`;
}
function Bp(e, t = !1) {
	let n = /* @__PURE__ */ new Date(`${e}T12:00:00Z`);
	return Number.isNaN(n.getTime()) ? e : new Intl.DateTimeFormat(document.documentElement.lang || "en", {
		day: "numeric",
		month: "short",
		...t ? { year: "numeric" } : {},
		timeZone: "UTC"
	}).format(n);
}
function Vp(e) {
	let t = /* @__PURE__ */ new Date(`${String(e).slice(0, 7)}-15T12:00:00Z`);
	return Number.isNaN(t.getTime()) ? e : new Intl.DateTimeFormat(document.documentElement.lang || "en", {
		month: "short",
		year: "numeric",
		timeZone: "UTC"
	}).format(t);
}
function Hp() {
	let e = jp.get("numbers", "full") === "compact";
	document.querySelectorAll("[data-metric-number]").forEach((t) => {
		let n = $(t.dataset.metricNumber);
		if (n === null) return;
		let r = Rp(n, t.dataset.unit, e);
		t.textContent !== r && (t.textContent = r), t.title = Rp(n, t.dataset.unit, !1);
	});
}
function Up() {
	let e = getComputedStyle(Tp);
	return Object.fromEntries([
		"chart-line",
		"chart-previous",
		"chart-grid",
		"text-muted",
		"page",
		"surface",
		"text",
		"event-blue",
		"event-green",
		"event-amber",
		"event-violet",
		"event-automatic"
	].map((t) => [t, e.getPropertyValue(`--${t}`).trim()]));
}
var Wp = {
	id: "metribayEvents",
	afterDatasetsDraw(e, t, n) {
		let r = n.events ?? [];
		if (!r.length) return;
		let { ctx: i, chartArea: { top: a, bottom: o }, scales: { x: s } } = e;
		i.save();
		for (let e of r) {
			let t = n.labels.indexOf(e.date);
			if (t < 0) continue;
			let r = s.getPixelForValue(t), c = n.colors[`event-${e.automatic ? "automatic" : e.color}`] || n.colors["event-blue"];
			i.strokeStyle = c, i.fillStyle = c, i.lineWidth = 1.4, i.setLineDash(e.automatic ? [2, 3] : [4, 3]), i.beginPath(), i.moveTo(r, a + 6), i.lineTo(r, o), i.stroke(), i.setLineDash([]), i.beginPath(), e.automatic ? (i.moveTo(r, a - 1), i.lineTo(r + 4, a + 3), i.lineTo(r, a + 7), i.lineTo(r - 4, a + 3), i.closePath()) : i.arc(r, a + 3, 3.5, 0, Math.PI * 2), i.fill();
		}
		i.restore();
	}
}, Gp = null;
function Kp(e, t) {
	if (e !== Gp) {
		Gp = e;
		for (let n of Ep) n.metribayCrossDate = e, n !== t && n.draw();
	}
}
var qp = {
	id: "metribayCrosshair",
	afterEvent(e, t) {
		let { event: n } = t;
		if (n.type === "mouseout" || !t.inChartArea) {
			Gp !== null && (Kp(null, e), t.changed = !0);
			return;
		}
		if (![
			"mousemove",
			"touchstart",
			"touchmove"
		].includes(n.type)) return;
		let r = Math.round(e.scales.x.getValueForPixel(n.x)), i = e.data.labels[Math.max(0, Math.min(e.data.labels.length - 1, r))] ?? null;
		i !== Gp && (Kp(i, e), t.changed = !0);
	},
	afterDatasetsDraw(e) {
		let t = Gp === null ? -1 : e.data.labels.indexOf(Gp);
		if (t < 0) return;
		let { ctx: n, chartArea: { top: r, bottom: i }, scales: { x: a, y: o } } = e, s = e.metribayColors, c = a.getPixelForValue(t);
		n.save(), n.strokeStyle = s["text-muted"], n.globalAlpha = .55, n.lineWidth = 1, n.beginPath(), n.moveTo(c, r), n.lineTo(c, i), n.stroke();
		let l = e.isDatasetVisible(0) ? $(e.data.datasets[0].data[t]) : null;
		l !== null && !e.tooltip?.getActiveElements().length && (n.globalAlpha = 1, n.fillStyle = s["chart-line"], n.strokeStyle = s.surface, n.lineWidth = 2, n.beginPath(), n.arc(c, o.getPixelForValue(l), 3.5, 0, Math.PI * 2), n.fill(), n.stroke()), n.restore();
	}
};
function Jp(e, t, n) {
	let r = Up(), i = [
		"l",
		"s",
		"n"
	].includes(t.size) ? t.size : "l", a = i === "l", o = i === "n", s = Array.isArray(t.series) ? t.series : [], c = !o && Array.isArray(t.previous) ? t.previous : [], l = s.map((e) => e.date), u = c.some((e) => $(e.value) !== null), d = o || !Array.isArray(t.events) ? [] : t.events.filter((e) => l.includes(e.date)), f = (e) => d.filter((t) => t.date === e), p = (e, n) => {
		if (!t.eventsUrl || !d.length) return null;
		let r = null;
		for (let t of new Set(d.map((e) => e.date))) {
			let i = Math.abs(e.scales.x.getPixelForValue(l.indexOf(t)) - n.x);
			i <= 6 && (!r || i < r.distance) && (r = {
				date: t,
				distance: i
			});
		}
		return r?.date ?? null;
	}, m = (e) => {
		let n = f(e);
		n.length && t.eventsUrl && window.location.assign(`${t.eventsUrl}${t.eventsUrl.includes("?") ? "&" : "?"}date=${e}#${n.length === 1 ? n[0].anchor : `day-${e}`}`);
	}, h = (e) => $(s[e]?.value) !== null, g = (e) => h(e) && !h(e - 1) && !h(e + 1), _ = s.length - 1, v = [{
		label: Q("Selected period"),
		data: s.map((e) => $(e.value)),
		borderColor: r["chart-line"],
		backgroundColor: `${r["chart-line"]}${o ? "14" : "0c"}`,
		borderWidth: a ? 2 : 1.6,
		pointRadius(e) {
			return e.dataIndex === _ && s[_]?.partial ? a ? 3 : 2.3 : g(e.dataIndex) ? 2 : 0;
		},
		pointHoverRadius: o ? 2.5 : 4,
		pointBorderWidth: 1.5,
		pointBackgroundColor(e) {
			return s[e.dataIndex]?.partial ? r.surface : r["chart-line"];
		},
		pointBorderColor: r["chart-line"],
		segment: { borderDash(e) {
			return s[e.p1DataIndex]?.partial ? [2, 2.5] : void 0;
		} },
		spanGaps: !1,
		tension: .18,
		fill: !0,
		stepped: t.unit === "status"
	}];
	u && v.push({
		label: Q("Previous period"),
		data: l.map((e, t) => $(c[t]?.value)),
		borderColor: r["chart-previous"],
		backgroundColor: "transparent",
		borderDash: [3, 3],
		borderWidth: 1.2,
		pointRadius: 0,
		pointHoverRadius: a ? 3 : 2,
		spanGaps: !1,
		tension: .18,
		fill: !1,
		stepped: t.unit === "status"
	});
	let y = e.closest("[data-chart-group]");
	for (let [e, t] of v.entries()) t.hidden = y?.querySelector(`[data-chart-toggle="${e}"]`)?.getAttribute("aria-pressed") === "false";
	let b = {
		family: "system-ui",
		size: 10
	}, x = new Nl(e, {
		type: "line",
		data: {
			labels: l,
			datasets: v
		},
		plugins: [Wp, qp],
		options: {
			responsive: !0,
			maintainAspectRatio: !1,
			animation: !1,
			normalized: !0,
			interaction: {
				mode: "index",
				intersect: !1
			},
			onClick(e, t, n) {
				let r = p(n, e);
				r && m(r);
			},
			onHover(e, t, n) {
				n.canvas.style.cursor = p(n, e) ? "pointer" : "";
			},
			layout: { padding: {
				top: d.length ? 10 : 4,
				left: 0,
				right: o ? 3 : 2,
				bottom: o ? 2 : 0
			} },
			plugins: {
				legend: { display: !1 },
				metribayEvents: {
					events: d,
					labels: l,
					colors: r
				},
				tooltip: {
					enabled: !0,
					backgroundColor: r.text,
					titleColor: r.page,
					bodyColor: r.page,
					padding: o ? 8 : 10,
					displayColors: a,
					titleFont: {
						family: "system-ui",
						size: 11,
						weight: "normal"
					},
					bodyFont: {
						family: "system-ui",
						size: 11
					},
					callbacks: {
						title(e) {
							return e.length ? Bp(s[e[0].dataIndex]?.date ?? "", !0) : "";
						},
						label(e) {
							let n = (e.datasetIndex === 0 ? s : c)[e.dataIndex], r = Rp($(e.raw), t.unit, !1, t.currency);
							return `${e.datasetIndex === 0 ? t.label : Q("Previous (:date)", { date: Bp(n?.date ?? "") })}: ${r}${n?.partial ? ` · ${Q("partial")}` : ""}`;
						},
						afterBody(e) {
							if (!e.length) return [];
							let t = (e[0].datasetIndex === 0 ? s : c)[e[0].dataIndex];
							return [...t?.context?.collection_start ? [`${t.context.collection_start} – ${t.context.collection_end}`] : [], ...f(s[e[0].dataIndex]?.date).map((e) => `${e.automatic ? "◆" : "●"} ${e.title}`)];
						}
					}
				}
			},
			scales: {
				x: {
					display: !o,
					grid: {
						display: !1,
						drawTicks: !1
					},
					border: { display: !1 },
					ticks: a ? {
						color: r["text-muted"],
						maxTicksLimit: 5,
						maxRotation: 0,
						align: "inner",
						padding: 8,
						font: b,
						callback(e) {
							return Bp(l[e] ?? "");
						}
					} : {
						color: r["text-muted"],
						autoSkip: !1,
						maxRotation: 0,
						align: "inner",
						padding: 5,
						font: b,
						callback(e, t) {
							return t === 0 || t === _ ? Bp(l[e] ?? "") : "";
						}
					}
				},
				y: {
					display: !o,
					beginAtZero: !o && !["percent", "score"].includes(t.unit),
					suggestedMax: !o && ["percent", "score"].includes(t.unit) ? 100 : void 0,
					grid: {
						color: r["chart-grid"],
						drawTicks: !1
					},
					border: { display: !1 },
					ticks: a ? {
						color: r["text-muted"],
						maxTicksLimit: 4,
						stepSize: t.unit === "status" ? 1 : void 0,
						padding: 8,
						font: b,
						callback(e) {
							return Rp(e, t.unit, !0, t.currency);
						}
					} : {
						display: !1,
						maxTicksLimit: 3
					}
				}
			}
		}
	});
	return x.metribaySignature = n, x.metribayColors = r, x.metribayCrossDate = Gp, Ep.add(x), o || (e.tabIndex = 0, e.setAttribute("aria-keyshortcuts", "ArrowLeft ArrowRight"), e.addEventListener("keydown", (n) => {
		if (![
			"ArrowLeft",
			"ArrowRight",
			"Escape",
			"Enter"
		].includes(n.key)) return;
		let r = Nl.getChart(e);
		if (r) {
			if (n.key === "Enter") {
				let e = s[r.metribayCursor]?.date;
				e && f(e).length && (n.preventDefault(), m(e));
			} else {
				if (n.preventDefault(), n.key === "Escape") r.setActiveElements([]), r.tooltip.setActiveElements([], {
					x: 0,
					y: 0
				});
				else {
					let i = n.key === "ArrowRight" ? 1 : -1, a = r.metribayCursor ?? r.getActiveElements()[0]?.index ?? (i > 0 ? -1 : s.length), o = Math.max(0, Math.min(s.length - 1, a + i)), l = (e) => r.data.datasets.some((t, n) => r.isDatasetVisible(n) && $(t.data[e]) !== null);
					for (; !l(o) && o + i >= 0 && o + i < s.length;) o += i;
					r.metribayCursor = o;
					let d = e.closest(".metric")?.querySelector("[data-chart-announcement]");
					if (d) {
						let e = [];
						r.isDatasetVisible(0) && e.push(`${Bp(s[o]?.date ?? "", !0)}. ${t.label}: ${Rp($(s[o]?.value), t.unit, !1, t.currency)}${s[o]?.partial ? `. ${Q("Partial date.")}` : ""}`), u && r.isDatasetVisible(1) && e.push(`${Q("Previous period")} ${Bp(c[o]?.date ?? "", !0)}: ${Rp($(c[o]?.value), t.unit, !1, t.currency)}${c[o]?.partial ? `. ${Q("Partial date.")}` : ""}`);
						for (let t of f(s[o]?.date)) e.push(Q("Event: :title", { title: t.title }));
						d.textContent = e.join(". ");
					}
					let p = r.data.datasets.map((e, t) => ({
						datasetIndex: t,
						index: o
					})).filter((e) => r.isDatasetVisible(e.datasetIndex) && $(r.data.datasets[e.datasetIndex].data[o]) !== null);
					r.setActiveElements(p), r.tooltip.setActiveElements(p, {
						x: r.scales.x.getPixelForValue(o),
						y: r.chartArea.top
					});
				}
				r.update("none");
			}
		}
	}, { signal: Zp(x) })), x;
}
function Yp(e, t, n) {
	let r = Up(), i = getComputedStyle(Tp), a = Array.isArray(t.series) ? t.series : [], o = a.map((e) => e.date), s = t.period === "month", c = t.gaps === !0, l = (e, t = !1) => s ? Vp(e) : Bp(e, t), u = (t.datasets ?? []).map((e, t) => ({
		label: e.label,
		data: a.map((t) => t.values ? c ? $(t.values[e.key]) : $(t.values[e.key]) ?? 0 : null),
		backgroundColor: i.getPropertyValue(`--channel-${t + 1}`).trim() || r["chart-previous"],
		borderWidth: 0,
		stack: "visits",
		categoryPercentage: .92,
		barPercentage: .92
	})), d = {
		family: "system-ui",
		size: 10
	}, f = new Nl(e, {
		type: "bar",
		data: {
			labels: o,
			datasets: u
		},
		options: {
			responsive: !0,
			maintainAspectRatio: !1,
			animation: !1,
			interaction: {
				mode: "index",
				intersect: !1
			},
			plugins: {
				legend: { display: !1 },
				tooltip: {
					backgroundColor: r.text,
					titleColor: r.page,
					bodyColor: r.page,
					footerColor: r.page,
					padding: 10,
					titleFont: {
						family: "system-ui",
						size: 11,
						weight: "normal"
					},
					bodyFont: {
						family: "system-ui",
						size: 11
					},
					footerFont: {
						family: "system-ui",
						size: 11,
						weight: "normal"
					},
					itemSort: (e, t) => t.datasetIndex - e.datasetIndex,
					filter: (e) => $(e.raw) !== null && $(e.raw) > 0,
					callbacks: {
						title(e) {
							return e.length ? l(o[e[0].dataIndex] ?? "", !0) : "";
						},
						label(e) {
							return `${e.dataset.label}: ${Rp($(e.raw))}`;
						},
						footer(e) {
							if (!e.length) return "";
							let n = a[e[0].dataIndex];
							if (!n?.values) return Q("No data");
							let r = (t.datasets ?? []).map((e) => $(n.values[e.key]));
							if (c && r.some((e) => e === null)) return "";
							let i = Object.values(n.values).reduce((e, t) => e + ($(t) ?? 0), 0);
							return `${t.totalLabel ?? Q("Visits")}: ${Rp(i)}${n.partial ? ` · ${Q("partial")}` : ""}`;
						}
					}
				}
			},
			scales: {
				x: {
					stacked: !0,
					grid: {
						display: !1,
						drawTicks: !1
					},
					border: { display: !1 },
					ticks: {
						color: r["text-muted"],
						maxTicksLimit: 6,
						maxRotation: 0,
						padding: 6,
						font: d,
						callback(e) {
							return l(o[e] ?? "");
						}
					}
				},
				y: {
					stacked: !0,
					beginAtZero: !0,
					grid: {
						color: r["chart-grid"],
						drawTicks: !1
					},
					border: { display: !1 },
					ticks: {
						color: r["text-muted"],
						maxTicksLimit: 4,
						padding: 8,
						font: d,
						callback(e) {
							return Rp(e, "count", !0);
						}
					}
				}
			}
		}
	});
	return f.metribaySignature = n, Ep.add(f), f;
}
function Xp() {
	document.querySelectorAll("[data-channel-chart]").forEach((e) => {
		if (e.closest("[hidden]")) return;
		let t = e.querySelector("canvas");
		if (!t) return;
		let n = `${e.dataset.channelChart}|${Tp.dataset.theme}`, r = Nl.getChart(t);
		if (r?.metribaySignature !== n) {
			r && Qp(r);
			try {
				Yp(t, JSON.parse(e.dataset.channelChart), n);
			} catch (e) {
				console.error("The channel chart could not be rendered.", e);
			}
		}
	});
}
function Zp(e) {
	return e.metribayAbort = new AbortController(), e.metribayAbort.signal;
}
function Qp(e) {
	e.metribayAbort?.abort(), e.destroy(), Ep.delete(e);
}
function $p() {
	for (let e of Ep) e.canvas?.isConnected || Qp(e);
	document.querySelectorAll("canvas[data-metric-chart]").forEach((e) => {
		if (e.closest("[hidden]")) return;
		let t = e.closest("[data-chart-container]").dataset.chartConfig, n = `${t}|${Tp.dataset.theme}|${Tp.dataset.density}`, r = Nl.getChart(e);
		if (r?.metribaySignature !== n) {
			r && Qp(r);
			try {
				let r = JSON.parse(t);
				e.setAttribute("aria-label", r.ariaLabel), Jp(e, r, n);
			} catch (t) {
				console.error("A metric chart could not be rendered.", t);
				let n = document.createElement("p");
				n.className = "field-hint", n.textContent = Q("The chart could not load. Daily values remain available below."), e.replaceWith(n);
			}
		}
	});
}
var em = /* @__PURE__ */ new Map();
function tm(e) {
	let t = em.get(e.id) ?? {}, n = [...e.querySelectorAll("[data-query-source-panel]")], r = n.find((e) => e.dataset.querySourcePanel === t.source) ?? n[0];
	if (!r) return;
	let i = [...e.querySelectorAll("[data-query-view]")], a = i.some((e) => e.dataset.queryView === t.view) ? t.view : i.find((e) => e.getAttribute("aria-selected") === "true")?.dataset.queryView, o = (r.dataset.queryCounts || "").split(",");
	n.forEach((e) => {
		e.hidden = e !== r;
	}), e.querySelectorAll("[data-query-source]").forEach((e) => e.setAttribute("aria-pressed", String(e.dataset.querySource === r.dataset.querySourcePanel))), i.forEach((t, n) => {
		let i = t.dataset.queryView === a;
		t.setAttribute("aria-selected", String(i)), t.tabIndex = i ? 0 : -1, t.setAttribute("aria-controls", `${e.id}-${r.dataset.querySourcePanel}-${t.dataset.queryView}`);
		let s = t.querySelector("[data-query-count]");
		if (s && o[n] !== void 0) {
			let e = new Intl.NumberFormat(document.documentElement.lang || "en").format(Number(o[n]));
			s.textContent !== e && (s.textContent = e);
		}
	}), r.querySelectorAll("[data-query-panel]").forEach((e) => {
		e.hidden = e.dataset.queryPanel !== a;
		let n = (t.expanded ?? []).includes(e.id);
		e.querySelectorAll("[data-query-extra]").forEach((e) => {
			e.hidden = !n;
		});
		let r = e.querySelector("[data-query-more]");
		if (r) {
			r.setAttribute("aria-expanded", String(n));
			let e = n ? r.dataset.labelLess : r.dataset.labelMore;
			r.textContent !== e && (r.textContent = e);
		}
	});
}
var nm = /* @__PURE__ */ new Map();
function rm(e, t) {
	let n = [...e.querySelectorAll("[data-variant-panel]")];
	n.some((e) => e.dataset.variantPanel === t) && (n.forEach((e) => {
		e.hidden = e.dataset.variantPanel !== t;
	}), e.querySelectorAll("[data-variant]").forEach((e) => e.setAttribute("aria-pressed", String(e.dataset.variant === t))));
}
function im() {
	document.querySelectorAll("[data-variant-card]").forEach((e) => {
		nm.has(e.dataset.variantCard) && rm(e, nm.get(e.dataset.variantCard));
	});
}
function am() {
	document.querySelectorAll("[data-query-block]").forEach((e) => {
		em.has(e.id) && tm(e);
	});
}
function om(e, t) {
	let n = {
		expanded: [],
		...em.get(e.id) ?? {}
	};
	t(n), em.set(e.id, n), tm(e), Xp();
}
function sm() {
	let e = document.querySelector("[data-project-search]");
	if (!e) return;
	let t = e.value.trim().toLocaleLowerCase(), n = 0;
	document.querySelectorAll("[data-project-name]").forEach((e) => {
		e.hidden = !e.dataset.projectName.includes(t), e.hidden || n++;
	});
	let r = document.querySelector("[data-search-empty]");
	r && (r.hidden = !t || n > 0);
}
function cm() {
	let e = document.querySelector("[data-number-preference]"), t = document.querySelector("[data-density-preference]");
	e && (e.value = jp.get("numbers", "full")), t && (t.value = jp.get("density", "comfortable")), document.querySelectorAll("[data-theme-input]").forEach((e) => {
		e.checked = e.value === Ip();
	});
}
function lm() {
	Pp || (Pp = !0, requestAnimationFrame(() => {
		Pp = !1, Of(), sp(), im(), $p(), Xp(), Hp(), am(), sm();
	}));
}
function um(e, t = !1) {
	let n = e.querySelector("[data-provider-switch]")?.value;
	if (!n) return;
	e.querySelectorAll("[data-provider-panel]").forEach((e) => {
		e.hidden = e.dataset.providerPanel !== n, e.disabled = e.hidden;
	});
	let r = e.querySelector("[data-connection-select]");
	if (r) {
		let i = n === "wporg", a = r.querySelector("option[value=\"\"]");
		a && (a.textContent = Q(i ? "No credentials needed" : "Choose a connected account")), r.querySelectorAll("[data-provider-kind]").forEach((e) => {
			e.hidden = e.dataset.providerKind !== n, e.disabled = e.hidden;
		}), (t || r.selectedOptions[0]?.disabled) && (r.value = ""), r.required = !i;
		let o = e.querySelector("[data-connection-hint]");
		o && (o.hidden = i);
	}
	let i = e.querySelector("[data-provider-timezone]"), a = [...e.querySelectorAll("[data-provider-panel]")].find((e) => e.dataset.providerPanel === n);
	i && t && a?.dataset.defaultTimezone && (i.value = a.dataset.defaultTimezone);
}
function dm() {
	let e = document.querySelector("[data-preference-status]");
	e && (e.textContent = Q(Dp ? "Preference saved to your account." : "Preference saved in this browser."));
}
function fm() {
	let e = rf(window.location.hash);
	if (!e || e.tagName === "DIALOG") return;
	let t = e.closest("details");
	t && !t.open && (t.open = !0);
	let n = kf(e);
	if (e.matches("[data-query-panel]")) {
		let t = e.closest("[data-query-block]"), n = e.closest("[data-query-source-panel]");
		t && n && om(t, (t) => {
			t.source = n.dataset.querySourcePanel, t.view = e.dataset.queryPanel;
		});
	}
	let r = () => {
		if (e.scrollIntoView({ block: "center" }), e.classList.add("is-target"), e.closest("[data-chart-group]")) {
			let t = (e.matches("h1, h2, h3") ? e : e.querySelector("h2, h3")) || e;
			!t.matches("a, button, input, select, textarea, summary") && !t.hasAttribute("tabindex") && (t.tabIndex = -1), t.focus({ preventScroll: !0 });
		}
		setTimeout(() => e.classList.remove("is-target"), 2400);
	};
	n || e.closest("[data-group-body]") ? requestAnimationFrame(() => requestAnimationFrame(r)) : r();
}
window.addEventListener("hashchange", fm);
function pm() {
	hm(), Mp(), Lp(), cm(), Of(), dp(), document.querySelectorAll("dialog[data-open-on-load]").forEach((e) => {
		e.open || e.showModal();
	}), fm(), document.querySelector("[data-validation-errors]")?.focus(), document.querySelectorAll("[data-provider-form]").forEach((e) => um(e)), lm();
}
document.addEventListener("click", (e) => {
	let t = e.target.closest("[data-copy-error-reference]");
	if (t) {
		let e = document.getElementById("error-reference"), n = document.querySelector("[data-copy-error-status]");
		Promise.resolve().then(() => navigator.clipboard.writeText(e.textContent)).then(() => {
			t.textContent = t.dataset.copied, n.textContent = t.dataset.copied;
		}).catch(() => {
			let r = window.getSelection();
			if (r) {
				let t = document.createRange();
				t.selectNodeContents(e), r.removeAllRanges(), r.addRange(t);
			}
			n.textContent = t.dataset.copyFailed, n.classList.remove("sr-only");
		});
	}
	let n = e.target.closest("[data-dialog-open]");
	n && document.getElementById(n.dataset.dialogOpen)?.showModal();
	let r = e.target.closest("[data-dialog-close]");
	r && r.closest("dialog")?.close();
	let i = e.target.closest("[data-theme-choice]");
	if (i) {
		Lp(i.dataset.themeChoice, !0);
		let e = i.closest("details");
		e && (e.open = !1);
	}
	let a = e.target.closest("[data-chart-toggle]");
	if (a) {
		let e = Number(a.dataset.chartToggle), t = a.getAttribute("aria-pressed") === "false";
		a.setAttribute("aria-pressed", String(t)), a.closest("[data-chart-group]")?.querySelectorAll("canvas[data-metric-chart]").forEach((n) => {
			let r = Nl.getChart(n);
			r?.data.datasets[e] && (r.setDatasetVisibility(e, t), r.update("none"));
		});
	}
	let o = e.target.closest("[data-variant]"), s = o?.closest("[data-variant-card]");
	s && (nm.set(s.dataset.variantCard, o.dataset.variant), rm(s, o.dataset.variant), lm());
	let c = e.target.closest("[data-query-block]"), l = e.target.closest("[data-query-view]"), u = e.target.closest("[data-query-source]"), d = e.target.closest("[data-query-more]");
	if (c && l && om(c, (e) => {
		e.view = l.dataset.queryView;
	}), c && u && om(c, (e) => {
		e.source = u.dataset.querySource;
	}), c && d) {
		let e = d.closest("[data-query-panel]");
		om(c, (t) => {
			t.expanded = t.expanded.includes(e.id) ? t.expanded.filter((t) => t !== e.id) : [...t.expanded, e.id];
		}), d.getAttribute("aria-expanded") === "false" && d.scrollIntoView({ block: "nearest" });
	}
	let f = e.target.closest("[data-row-href]");
	f && !e.target.closest("a, button, input, select, label") && !window.getSelection()?.toString() && (e.metaKey || e.ctrlKey ? window.open(f.dataset.rowHref, "_blank", "noopener") : window.location.assign(f.dataset.rowHref));
	let p = e.target.closest("[data-two-factor-toggle]");
	if (p) {
		let e = p.closest("form"), t = e.querySelector("[data-recovery-field]"), n = e.querySelector("[data-authenticator-field]"), r = t.hidden;
		t.hidden = !r, n.hidden = r, t.querySelector("input").disabled = !r, n.querySelector("input").disabled = r, t.querySelector("input").required = r, n.querySelector("input").required = !r, p.textContent = Q(r ? "Use an authenticator code" : "Use a recovery code"), (r ? t : n).querySelector("input").focus();
	}
});
function mm(e) {
	let t = e.target;
	return t instanceof Element ? t : t.parentElement;
}
function hm(e = document) {
	e.querySelectorAll(".account-menu, .range-picker, .view-menu").forEach((e) => {
		if (e.querySelector(":scope > .menu-dismiss")) return;
		let t = document.createElement("button");
		t.type = "button", t.className = "menu-dismiss", t.tabIndex = -1, t.setAttribute("aria-hidden", "true"), e.prepend(t);
	});
}
function gm(e) {
	let t = mm(e);
	if (!t) return;
	let n = t.closest(".menu-dismiss");
	n && e.preventDefault(), document.querySelectorAll(".account-menu[open], .range-picker[open], .view-menu[open]").forEach((e) => {
		n && e.contains(n) ? e.open = !1 : e.contains(t) || (e.open = !1);
	});
}
document.addEventListener("pointerdown", gm), document.addEventListener("change", (e) => {
	let t = e.target;
	t.matches("[data-theme-input]") && (Lp(t.value, !0), dm()), t.matches("[data-number-preference]") && (jp.set("numbers", t.value), Hp(), dm()), t.matches("[data-density-preference]") && (jp.set("density", t.value), Tp.dataset.density = t.value, lm(), dm()), t.matches("[data-provider-switch]") && um(t.closest("form"), !0), t.matches("[data-auto-submit]") && t.form.requestSubmit();
}), document.addEventListener("input", (e) => {
	e.target.matches("[data-project-search]") && sm();
}), document.addEventListener("submit", (e) => {
	let t = e.target;
	if (t.dataset.confirm && !window.confirm(t.dataset.confirm)) {
		e.preventDefault();
		return;
	}
	let n = e.submitter;
	n && !t.hasAttribute("wire:submit") && (n.dataset.originalLabel = n.textContent, n.setAttribute("aria-busy", "true"), queueMicrotask(() => {
		e.defaultPrevented || (n.disabled = !0);
	}));
}), document.addEventListener("keydown", (e) => {
	let t = e.target.closest("[role=\"tab\"]");
	if (!t || ![
		"ArrowLeft",
		"ArrowRight",
		"Home",
		"End"
	].includes(e.key)) return;
	let n = [...t.closest("[role=\"tablist\"]").querySelectorAll("[role=\"tab\"]")], r = n.indexOf(t), i = n[{
		ArrowLeft: (r - 1 + n.length) % n.length,
		ArrowRight: (r + 1) % n.length,
		Home: 0,
		End: n.length - 1
	}[e.key]];
	e.preventDefault(), i.focus(), i.click();
}), document.addEventListener("keydown", (e) => {
	e.key === "Escape" && document.querySelectorAll(".account-menu[open], .range-picker[open], .view-menu[open]").forEach((e) => {
		e.open = !1, e.querySelector("summary")?.focus();
	});
}), document.addEventListener("focusin", (e) => {
	document.querySelectorAll(".account-menu[open], .range-picker[open], .view-menu[open]").forEach((t) => {
		t.contains(e.target) || (t.open = !1);
	});
}), window.addEventListener("pageshow", () => {
	document.querySelectorAll("button[aria-busy=\"true\"]").forEach((e) => {
		e.disabled = !1, e.removeAttribute("aria-busy");
	});
}), new MutationObserver(lm).observe(document.body, {
	childList: !0,
	subtree: !0,
	attributes: !0,
	attributeFilter: ["data-chart-config"]
}), document.addEventListener("livewire:navigated", pm), document.addEventListener("livewire:init", () => {
	window.Livewire.hook("morphed", () => {
		hm(), lm();
	});
}), Nf(lm, (e, t) => kp({ folded: {
	project: e,
	groups: t
} })), pm();
function _m() {
	document.querySelectorAll("[data-resource-search]").forEach((e) => {
		e.oninput = () => document.querySelectorAll("[data-resource-row]").forEach((t) => {
			t.hidden = !t.textContent.toLowerCase().includes(e.value.toLowerCase());
		});
	}), document.querySelectorAll("[data-provider-search]").forEach((e) => {
		e.oninput = () => wp(document, e.value), e.value && wp(document, e.value);
	});
}
document.addEventListener("DOMContentLoaded", _m), document.addEventListener("livewire:navigated", _m), Qd(), Sp(Q);
function vm() {
	document.querySelectorAll("select[data-submit-on-change]").forEach((e) => e.form?.classList.add("is-enhanced"));
}
document.addEventListener("change", (e) => {
	let t = e.target instanceof HTMLSelectElement && e.target.matches("[data-submit-on-change]") ? e.target : null;
	t?.form && t.form.requestSubmit();
}), document.addEventListener("DOMContentLoaded", vm), document.addEventListener("livewire:navigated", vm);
