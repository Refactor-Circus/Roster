import { c as e, i as t, n, r, s as i, t as ee, u as te } from "./TransferStatusBadge-C80F4lj4.js";
import { t as a } from "./RosterActionError-DqFXfLSN.js";
import { t as ne } from "./RosterPager-CFRR10Qn.js";
import { c as o, d as s, h as c, i as l, l as u, m as d, n as f, r as re, s as p } from "./users-JqW-WBif.js";
import { AtriumIntegrationScreen as ie, AtriumPageHeader as m } from "@refactor-circus/atrium";
import { UAvatar as h, UButton as g, UCard as ae, UEmpty as oe, UFileUpload as se, UForm as ce, UFormField as le, UInput as ue, ULink as de, USelect as fe, UTable as _ } from "@refactor-circus/atrium/ui";
import { computed as v, createBlock as y, createCommentVNode as b, createElementBlock as pe, createElementVNode as x, createSlots as me, createTextVNode as S, createVNode as C, defineComponent as w, isRef as he, normalizeClass as ge, openBlock as T, reactive as E, ref as D, toDisplayString as O, unref as k, watch as A, withCtx as j } from "vue";
import { useI18n as M } from "vue-i18n";
import { useRoute as N, useRouter as P } from "vue-router";
// src/pages/transfers/index.vue?vue&type=script&setup=true&lang.ts
var F = {
	class: "space-y-4",
	"data-testid": "roster-transfers"
}, I = { "data-testid": "roster-transfers-organization" }, L = { class: "space-y-4" }, _e = { class: "grid gap-4 lg:grid-cols-2" }, ve = { class: "font-medium" }, ye = {
	class: "mb-4 flex flex-wrap items-start gap-3",
	"data-testid": "roster-import-templates"
}, be = { class: "font-medium" }, R = /* @__PURE__ */ w({
	__name: "index",
	setup(w) {
		let { t: R } = M(), z = N(), xe = P(), B = d(), V = d(), H = d(), U = v(() => o(z.query.organization) ?? null), W = v(() => {
			let e = p(z.query.page);
			return {
				...U.value ? { organization: U.value } : {},
				...e > 1 ? { page: e } : {}
			};
		}), { client: G, data: K, pending: Se, failed: Ce, status: we } = c(async (e) => u(await e.GET("/transfers", { params: { query: W.value } })), W), q = v(() => K.value?.data ?? []), J = v(() => l(K.value)), Y = D(r[0]), X = E({
			type: r[0],
			organization: "",
			file: null
		}), Z = E({
			type: n[0],
			organization: "",
			externalSource: ""
		});
		A(U, (e) => {
			X.organization = e ?? "", Z.organization = e ?? "";
		}, { immediate: !0 });
		let Q = v(() => r.map((e) => ({
			label: R(`roster.transfers.types.${e}`),
			value: e
		}))), Te = v(() => n.map((e) => ({
			label: R(`roster.transfers.types.${e}`),
			value: e
		}))), Ee = v(() => [
			{
				id: "type",
				header: R("roster.transfers.fields.type")
			},
			{
				id: "organization",
				header: R("roster.transfers.fields.organization")
			},
			{
				id: "requested_by",
				header: R("roster.transfers.fields.requested_by")
			},
			{
				id: "status",
				header: R("roster.transfers.fields.status")
			},
			{
				id: "rows",
				header: R("roster.transfers.fields.rows"),
				meta: { class: {
					th: "text-right",
					td: "text-right tabular-nums"
				} }
			},
			{
				id: "created",
				header: R("roster.transfers.fields.created")
			}
		]);
		async function De() {
			if (!G) return;
			let e = Y.value;
			await B.run(async () => {
				let n = await G.GET("/imports/templates/{type}", {
					params: {
						path: { type: e },
						query: { type: e }
					},
					parseAs: "blob"
				}), r = u(n);
				i(r, t(n.response.headers.get("Content-Disposition"), `roster-${e}-template.csv`));
			});
		}
		async function $(t, n) {
			let r = { transfer: null };
			await n.run(async () => {
				r.transfer = await t();
			}) && r.transfer !== null && await xe.push(e(r.transfer.id));
		}
		async function Oe() {
			if (!G) return;
			let e = new FormData();
			e.append("type", X.type);
			let t = f(X.organization);
			t !== null && e.append("organization", t), X.file && e.append("file", X.file, X.file.name), await $(async () => u(await G.POST("/imports", { body: s(e) })).data, V);
		}
		async function ke() {
			if (!G) return;
			let e = { type: Z.type };
			Z.type === "export_members" && (e.organization = f(Z.organization)), Z.type === "export_organizations" && (e.filters = { external_source: f(Z.externalSource) }), await $(async () => u(await G.POST("/exports", { body: e })).data, H);
		}
		return (t, n) => {
			let r = m, i = fe, o = le, s = g, c = ue, l = h, u = se, d = ce, f = ae, p = oe, v = de, w = _, E = ie;
			return T(), pe("div", F, [C(r, { title: k(R)("roster.transfers.title") }, me({ _: 2 }, [k(U) ? {
				name: "description",
				fn: j(() => [x("span", I, O(k(U)), 1)]),
				key: "0"
			} : void 0]), 1032, ["title"]), C(E, { "screen-key": "roster.transfers" }, {
				default: j(() => [C(te, {
					ready: !k(Se) && k(K) !== null,
					failed: k(Ce),
					status: k(we)
				}, {
					default: j(() => [x("div", L, [
						x("div", _e, [C(f, { "data-testid": "roster-import-card" }, {
							header: j(() => [x("h2", ve, O(k(R)("roster.transfers.import.title")), 1)]),
							default: j(() => [
								x("div", ye, [C(o, { label: k(R)("roster.transfers.import.template") }, {
									default: j(() => [C(i, {
										modelValue: k(Y),
										"onUpdate:modelValue": n[0] ||= (e) => he(Y) ? Y.value = e : null,
										items: k(Q),
										class: "w-56",
										"data-testid": "roster-template-type"
									}, null, 8, ["modelValue", "items"])]),
									_: 1
								}, 8, ["label"]), C(s, {
									variant: "outline",
									icon: "i-lucide-download",
									loading: k(B).busy.value,
									class: "mt-field-label",
									"data-testid": "roster-template-download",
									onClick: De
								}, {
									default: j(() => [S(O(k(R)("roster.transfers.import.download_template")), 1)]),
									_: 1
								}, 8, ["loading"])]),
								C(a, { action: k(B) }, null, 8, ["action"]),
								C(d, {
									state: k(X),
									class: "flex flex-col gap-3",
									"data-testid": "roster-import-form",
									onSubmit: Oe
								}, {
									default: j(() => [
										C(a, { action: k(V) }, null, 8, ["action"]),
										C(o, {
											label: k(R)("roster.transfers.fields.type"),
											error: k(V).error("type"),
											required: ""
										}, {
											default: j(() => [C(i, {
												modelValue: k(X).type,
												"onUpdate:modelValue": n[1] ||= (e) => k(X).type = e,
												items: k(Q),
												class: "w-full",
												"data-testid": "roster-import-type"
											}, null, 8, ["modelValue", "items"])]),
											_: 1
										}, 8, ["label", "error"]),
										C(o, {
											label: k(R)("roster.transfers.fields.organization"),
											hint: k(R)("roster.transfers.import.organization_hint"),
											error: k(V).error("organization")
										}, {
											default: j(() => [C(c, {
												modelValue: k(X).organization,
												"onUpdate:modelValue": n[2] ||= (e) => k(X).organization = e,
												class: "w-full",
												"data-testid": "roster-import-organization"
											}, null, 8, ["modelValue"])]),
											_: 1
										}, 8, [
											"label",
											"hint",
											"error"
										]),
										C(o, {
											label: k(R)("roster.transfers.import.file"),
											hint: k(R)("roster.transfers.import.file_hint"),
											error: k(V).error("file")
										}, {
											default: j(() => [C(u, {
												modelValue: k(X).file,
												"onUpdate:modelValue": n[3] ||= (e) => k(X).file = e,
												accept: ".csv,text/csv",
												icon: "i-lucide-file-spreadsheet",
												label: k(R)("roster.transfers.import.file"),
												description: k(R)("roster.transfers.import.file_hint"),
												layout: "list",
												class: "min-h-24 w-full",
												"data-testid": "roster-import-file"
											}, {
												"file-leading": j(({ ui: e }) => [C(l, {
													icon: "i-lucide-file-spreadsheet",
													class: ge(e.fileLeadingAvatar())
												}, null, 8, ["class"])]),
												_: 1
											}, 8, [
												"modelValue",
												"label",
												"description"
											])]),
											_: 1
										}, 8, [
											"label",
											"hint",
											"error"
										]),
										x("div", null, [C(s, {
											type: "submit",
											icon: "i-lucide-upload",
											loading: k(V).busy.value,
											"data-testid": "roster-import-submit"
										}, {
											default: j(() => [S(O(k(R)("roster.transfers.import.submit")), 1)]),
											_: 1
										}, 8, ["loading"])])
									]),
									_: 1
								}, 8, ["state"])
							]),
							_: 1
						}), C(f, { "data-testid": "roster-export-card" }, {
							header: j(() => [x("h2", be, O(k(R)("roster.transfers.export.title")), 1)]),
							default: j(() => [C(d, {
								state: k(Z),
								class: "flex flex-col gap-3",
								"data-testid": "roster-export-form",
								onSubmit: ke
							}, {
								default: j(() => [
									C(a, { action: k(H) }, null, 8, ["action"]),
									C(o, {
										label: k(R)("roster.transfers.fields.type"),
										error: k(H).error("type"),
										required: ""
									}, {
										default: j(() => [C(i, {
											modelValue: k(Z).type,
											"onUpdate:modelValue": n[4] ||= (e) => k(Z).type = e,
											items: k(Te),
											class: "w-full",
											"data-testid": "roster-export-type"
										}, null, 8, ["modelValue", "items"])]),
										_: 1
									}, 8, ["label", "error"]),
									k(Z).type === "export_members" ? (T(), y(o, {
										key: 0,
										label: k(R)("roster.transfers.fields.organization"),
										hint: k(R)("roster.transfers.export.organization_hint"),
										error: k(H).error("organization")
									}, {
										default: j(() => [C(c, {
											modelValue: k(Z).organization,
											"onUpdate:modelValue": n[5] ||= (e) => k(Z).organization = e,
											class: "w-full",
											"data-testid": "roster-export-organization"
										}, null, 8, ["modelValue"])]),
										_: 1
									}, 8, [
										"label",
										"hint",
										"error"
									])) : b("", !0),
									k(Z).type === "export_organizations" ? (T(), y(o, {
										key: 1,
										label: k(R)("roster.transfers.export.external_source"),
										hint: k(R)("roster.transfers.export.external_source_hint"),
										error: k(H).error("filters.external_source")
									}, {
										default: j(() => [C(c, {
											modelValue: k(Z).externalSource,
											"onUpdate:modelValue": n[6] ||= (e) => k(Z).externalSource = e,
											class: "w-full",
											"data-testid": "roster-export-external-source"
										}, null, 8, ["modelValue"])]),
										_: 1
									}, 8, [
										"label",
										"hint",
										"error"
									])) : b("", !0),
									x("div", null, [C(s, {
										type: "submit",
										icon: "i-lucide-download",
										loading: k(H).busy.value,
										"data-testid": "roster-export-submit"
									}, {
										default: j(() => [S(O(k(R)("roster.transfers.export.submit")), 1)]),
										_: 1
									}, 8, ["loading"])])
								]),
								_: 1
							}, 8, ["state"])]),
							_: 1
						})]),
						k(q).length === 0 ? (T(), y(p, {
							key: 0,
							icon: "i-lucide-arrow-up-down",
							title: k(R)("roster.transfers.empty"),
							"data-testid": "roster-transfers-empty"
						}, null, 8, ["title"])) : (T(), y(w, {
							key: 1,
							data: k(q),
							columns: k(Ee),
							"data-testid": "roster-transfers-table"
						}, {
							"type-cell": j(({ row: { original: t } }) => [C(v, {
								to: k(e)(t.id),
								class: "font-medium text-default hover:underline",
								"data-testid": `roster-transfer-row-${t.id}`
							}, {
								default: j(() => [S(O(k(R)(`roster.transfers.types.${t.type}`)), 1)]),
								_: 2
							}, 1032, ["to", "data-testid"])]),
							"organization-cell": j(({ row: { original: e } }) => [S(O(e.organization ?? k(R)("roster.transfers.none")), 1)]),
							"requested_by-cell": j(({ row: { original: e } }) => [S(O(e.requested_by?.name || e.requested_by?.email || k(R)("roster.transfers.none")), 1)]),
							"status-cell": j(({ row: { original: e } }) => [C(ee, { status: e.status }, null, 8, ["status"])]),
							"rows-cell": j(({ row: { original: e } }) => [S(O(e.row_count ?? 0), 1)]),
							"created-cell": j(({ row: { original: e } }) => [S(O(k(re)(e.created_at) ?? k(R)("roster.transfers.none")), 1)]),
							_: 1
						}, 8, ["data", "columns"])),
						C(ne, {
							current: k(J).current,
							last: k(J).last,
							testid: "roster-transfers"
						}, null, 8, ["current", "last"])
					])]),
					_: 1
				}, 8, [
					"ready",
					"failed",
					"status"
				])]),
				_: 1
			})]);
		};
	}
});
export { R as default };
