"use strict";
const one = (selector) => document.querySelector(selector);
const all = (selector) => document.querySelectorAll(selector);

function sidebar(open) {
	one("#sidebar").classList.toggle("open", open);
	one("#toggle").setAttribute("aria-expanded", String(open));
	one("#shade").hidden = !open;
	(open ? one("#sidebar a") : one("#toggle")).focus();
}
one("#toggle")?.addEventListener("click", () => sidebar(true));
one("#shade")?.addEventListener("click", () => sidebar(false));
document.addEventListener("keydown", (e) => {
	if (e.key === "Escape" && one("#sidebar.open")) sidebar(false);
});
all("[data-close]").forEach(
	(button) => (button.onclick = () => button.closest("dialog").close()),
);
const login = one("#login");
one("#login-open")?.addEventListener("click", (e) => {
	if (!login.showModal || e.metaKey || e.ctrlKey) return;
	e.preventDefault();
	login.showModal();
	login.querySelector("input").focus();
});
if (login?.hasAttribute("data-error")) login.showModal();
one("#showPass")?.addEventListener("click", function () {
	const input = this.previousElementSibling;
	const show = input.type === "password";
	input.type = show ? "text" : "password";
	this.setAttribute("aria-pressed", String(show));
	this.setAttribute(
		"aria-label",
		show ? "Sembunyikan kata sandi" : "Tampilkan kata sandi",
	);
});
function selectCategory(key) {
	all("[data-doc]").forEach(
		(el) => (el.hidden = key !== "all" && el.dataset.doc !== key),
	);
	all("[data-cat]").forEach((el) =>
		el.setAttribute("aria-pressed", String(el.dataset.cat === key)),
	);
}
selectCategory("0");
all("[data-cat]").forEach(
	(button) =>
		(button.onclick = () => {
			selectCategory(button.dataset.cat);
			if (matchMedia("(max-width: 760px)").matches)
				one("#documents").scrollIntoView({ block: "start" });
		}),
);

function expand(button, open) {
	document.getElementById(button.getAttribute("aria-controls")).hidden = !open;
	button.setAttribute("aria-expanded", String(open));
	button.closest("tbody").classList.toggle("expanded", open);
}
all(".record").forEach((row) =>
	row.addEventListener("click", (e) => {
		if (e.target.closest("a,.iconbtn")) return;
		const button = row.querySelector(".reveal");
		expand(button, button.getAttribute("aria-expanded") !== "true");
	}),
);

// Keep the edited record in view after returning to the same list.
all("[data-edit]").forEach(
	(a) =>
		(a.onclick = () => {
			try {
				sessionStorage.setItem(
					"kesra-edit",
					JSON.stringify({
						id: a
							.closest("tbody")
							.querySelector(".reveal")
							.getAttribute("aria-controls"),
						page: location.href,
						time: Date.now(),
					}),
				);
			} catch {}
		}),
);
if (one(".panel table") && !one(".stats")) {
	try {
		const edit = JSON.parse(sessionStorage.getItem("kesra-edit"));
		sessionStorage.removeItem("kesra-edit");
		if (
			edit &&
			Date.now() - edit.time < 1800000 &&
			new URL(edit.page).pathname === location.pathname
		) {
			const detail = document.getElementById(edit.id);
			if (detail) {
				expand(detail.closest("tbody").querySelector(".reveal"), true);
				detail.scrollIntoView({ block: "center" });
			} else if (new URL(edit.page).searchParams.has("halaman"))
				location.replace(edit.page);
		}
	} catch {}
}
all("[data-confirm]").forEach(
	(button) =>
		(button.onclick = () => {
			const dialog = one("#confirm"),
				form = dialog.querySelector("form");
			const action = button.dataset.confirm;
			const name = button.closest("tbody")?.querySelector(".reveal span")
				.firstChild.textContent;
			const descriptions = {
				Keluar: "Anda perlu masuk kembali untuk mengelola proposal.",
				"Hapus permanen":
					"Riwayat ini akan dihapus permanen. Tindakan ini tidak dapat dibatalkan.",
				Tolak: "Proposal akan dipindahkan ke arsip dengan status Ditolak.",
				Hapus:
					"Proposal akan dihapus dari daftar pengajuan. Riwayatnya tetap tersedia di arsip.",
			};
			form.reset();
			form.action = button.dataset.action;
			one("#question").textContent =
				action + (name ? " · " + name : " dari akun") + "?";
			one("#explain").textContent = descriptions[action];
			form.querySelector("label").hidden = form.querySelector(
				"textarea",
			).disabled = action !== "Tolak";
			const submit = form.querySelector("[type=submit]");
			submit.textContent = action;
			submit.classList.toggle("red", action !== "Keluar");
			dialog.showModal();
		}),
);

const form = one("#proposal");
if (form) {
	const boxes = () => [
		...form.querySelectorAll("fieldset:not([disabled]) input"),
	];
	function update() {
		const inputs = boxes(),
			count = inputs.filter((el) => el.checked).length;
		one("progress").max = inputs.length;
		one("progress").value = count;
		one("#progress").textContent =
			count + " dari " + inputs.length + " dokumen dicentang";
		one("#all").textContent =
			count === inputs.length ? "Batalkan semua" : "Centang semua";
	}
	function category() {
		all("[data-kind]").forEach((section) => {
			section.hidden = section.disabled =
				section.dataset.kind !== form.elements.kategori.value;
		});
		update();
	}
	form.addEventListener("change", category);
	category();
	one("#all").onclick = () => {
		const checked = !boxes().every((input) => input.checked);
		boxes().forEach((input) => (input.checked = checked));
		update();
	};
	const duplicate = one("#duplicate");
	let confirmed = false;
	one("#proceed").onclick = () => {
		duplicate.close();
		confirmed = true;
		form.requestSubmit();
	};
	form.addEventListener("submit", async (e) => {
		if (confirmed) return;
		e.preventDefault();
		const submit = form.querySelector("[type=submit]");
		if (submit.disabled) return;
		submit.disabled = true;
		const params = new URLSearchParams({ id: form.dataset.id });
		for (const field of ["asal_surat", "alamat", "tanggal_terima"])
			params.set(field, form.elements[field].value);
		let result;
		try {
			const response = await fetch(form.dataset.check + "?" + params, {
				headers: { "X-Requested-With": "XMLHttpRequest" },
			});
			result = await response.json();
		} catch {
			// Preserve the original fallback when duplicate detection is unavailable.
		} finally {
			submit.disabled = false;
		}
		if (!result?.duplikat) {
			if (form.reportValidity()) form.submit();
			return;
		}
		one("#matches").replaceChildren(
			...result.daftar.map((row) => {
				const card = document.createElement("p");
				card.className = "notice";
				card.textContent = [
					row.asal_surat,
					row.nomor_surat,
					row.kategori,
					row.alamat,
					row.tanggal_terima,
				].join(" · ");
				return card;
			}),
		);
		duplicate.showModal();
	});
}
