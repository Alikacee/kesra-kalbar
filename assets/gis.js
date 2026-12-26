(() => {
	"use strict";
	const get = (id) => document.getElementById(id);
	if (!get("gis-data")) return;
	const { masjid, pilihan, form, batas } = JSON.parse(
		get("gis-data").textContent,
	);
	const town = "Kota Pontianak";
	// The registry currently accepts Pontianak addresses only, including records without a pin.
	const totals = (name) => (name === town ? masjid : []);
	const byId = (id) => masjid.find((m) => Number(m.id) === Number(id));
	const make = (tag, text) => {
		const el = document.createElement(tag);
		el.textContent = text;
		return el;
	};
	const point = (m) => [Number(m.latitude), Number(m.longitude)];
	const mapped = (m) => m.latitude !== null && m.longitude !== null;
	const gis = get("gis-form"),
		proposal = get("proposal"),
		lat = get("latitude"),
		lng = get("longitude");
	const choice = get("masjid");
	const coords = () =>
		[lat, lng].map((input) => Number(input.value.trim().replace(",", ".")));
	function contains([lat, lng], ring) {
		let inside = false;
		for (let i = 0, j = ring.length - 1; i < ring.length; j = i++) {
			const [x, y] = ring[i],
				[xx, yy] = ring[j];
			if (y > lat !== yy > lat && lng < ((xx - x) * (lat - y)) / (yy - y) + x)
				inside = !inside;
		}
		return inside;
	}
	function region(pos) {
		return batas.features.find((f) =>
			f.geometry.coordinates.some(
				([outer, ...holes]) =>
					contains(pos, outer) && !holes.some((hole) => contains(pos, hole)),
			),
		)?.properties.name;
	}
	let map,
		base,
		roads,
		marker,
		preview = () => {},
		selected = "",
		refresh = () => {};
	const pinIcon = () =>
		L.divIcon({
			className: "geopin",
			html: "<b></b>",
			iconSize: [32, 36],
			iconAnchor: [16, 36],
			popupAnchor: [0, -32],
		});
	if (get("map")) {
		map = L.map("map", {
			zoomControl: false,
			zoomSnap: 0.1,
			zoomDelta: 0.5,
			scrollWheelZoom: false,
			maxZoom: 19,
			minZoom: 4,
			attributionControl: false,
		});
		L.control
			.zoom({
				position: "bottomright",
				zoomInTitle: "Perbesar",
				zoomOutTitle: "Perkecil",
			})
			.addTo(map);
		L.control
			.attribution({ prefix: false, position: "bottomleft" })
			.addTo(map)
			.addAttribution("Batas indikatif · BPS / HDX 2020");
		const paint = (f) => ({
			color: selected === f.properties.name ? "#17583d" : "#fff",
			weight: selected === f.properties.name ? 3 : 1.5,
			fillColor: f.properties.color,
			fillOpacity:
				gis && selected !== f.properties.name
					? 0.07
					: roads && map.hasLayer(roads)
						? gis
							? 0.1
							: 0.55
						: 1,
		});
		base = L.geoJSON(batas, {
			style: paint,
			interactive: !gis,
			onEachFeature: (f, layer) => {
				if (gis) return;
				const name = f.properties.name;
				const count = totals(name).length;
				layer.bindTooltip(
					make(
						"span",
						name + (count ? " · " + count + " masjid" : " · Belum ada data"),
					),
					{ sticky: true },
				);
				layer.on("click", () => {
					layer.closeTooltip();
					refresh(name);
				});
				layer.on("mouseover", () =>
					layer.setStyle({ weight: 2.5, color: "#3e8167" }),
				);
				layer.on("mouseout", () => layer.setStyle(paint(f)));
			},
		}).addTo(map);
		const fit = (layer) =>
			map.fitBounds(layer.getBounds(), {
				animate: false,
				paddingTopLeft: [18, 56],
				paddingBottomRight: [18, 28],
			});
		const city = base
			.getLayers()
			.find((l) => l.feature.properties.name === town);
		if (gis) {
			selected = town;
			get("home-map").lastChild.textContent = " Kota Pontianak";
			fit(city);
		}
		const updateStyle = () => base.setStyle(paint);
		get("roads").onclick = () => {
			if (!roads)
				roads = L.tileLayer("https://tile.openstreetmap.org/{z}/{x}/{y}.png", {
					maxZoom: 19,
					attribution:
						'&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">OpenStreetMap</a>',
				});
			if (map.hasLayer(roads)) map.removeLayer(roads);
			else roads.addTo(map);
			get("roads").setAttribute("aria-pressed", String(map.hasLayer(roads)));
			updateStyle();
		};
		get("home-map").onclick = () => (gis ? fit(city) : refresh(""));
		if (gis) {
			function place(e) {
				lat.value = e.lat.toFixed(7);
				lng.value = e.lng.toFixed(7);
				validate();
			}
			map.on("click", (e) => place(e.latlng));
			preview = (valid, center) => {
				if (!valid) {
					if (marker) marker.remove();
					return;
				}
				if (!marker) {
					marker = L.marker(coords(), {
						icon: pinIcon(),
						draggable: true,
						title: "Geser lokasi masjid",
					});
					marker.on("dragend", () => place(marker.getLatLng()));
				}
				marker.setLatLng(coords()).addTo(map);
				const mosque = byId(choice.value);
				if (mosque) marker.bindPopup(make("strong", mosque.nama)).openPopup();
				else marker.unbindPopup();
				if (center)
					map.setView(coords(), Math.max(map.getZoom(), 14), {
						animate: false,
					});
			};
		} else {
			const dialog = get("region-detail");
			map.on("zoomend", () =>
				get("map").classList.toggle("compact-map", map.getZoom() < 6.35),
			);
			map.on("resize", () => fit(base));
			const detail = L.map("detail-map", {
				zoomSnap: 0.1,
				scrollWheelZoom: false,
				attributionControl: false,
			});
			L.control
				.attribution({ prefix: false })
				.addTo(detail)
				.addAttribution("BPS / HDX 2020");
			const pins = L.layerGroup().addTo(detail);
			const streets = L.tileLayer(
				"https://tile.openstreetmap.org/{z}/{x}/{y}.png",
				{
					maxZoom: 19,
					attribution:
						'&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
				},
			);
			const places = get("places"),
				summary = get("map-summary");
			const short = (name) => name.replace(/^(Kota|Kabupaten) /, "");
			const features = [...batas.features].sort((a, b) =>
				short(a.properties.name).localeCompare(short(b.properties.name)),
			);
			features.forEach(({ properties: p }) => {
				const number = totals(p.name).length || "—",
					label = short(p.name);
				const button = make("button", "");
				button.type = "button";
				button.dataset.district = p.name;
				const dot = make("i", "");
				dot.style.background = p.color;
				button.append(dot, make("span", label), make("strong", number));
				button.onclick = () => refresh(p.name);
				get("districts").append(button);
				const west = ["Pontianak", "Singkawang", "Mempawah"].includes(label);
				const caption = make("div", "");
				caption.append(make("strong", number), make("span", label));
				const icon = L.divIcon({
					className: "geocount" + (west ? " west" : ""),
					html: caption,
					iconSize: [28, 28],
					iconAnchor: [14, 14],
				});
				L.marker(p.center, {
					icon,
					title:
						p.name +
						" · " +
						(number === "—" ? "Belum ada data" : number + " masjid"),
					alt: p.name,
				})
					.on("click", () => refresh(p.name))
					.addTo(map);
			});
			function openPin(m) {
				const div = make("div", "");
				div.append(
					make("strong", m.nama),
					make("small", m.alamat),
					make("small", m.latitude + ", " + m.longitude),
				);
				const edit = make("a", "Edit lokasi");
				edit.href = form + "?masjid=" + m.id;
				div.append(edit);
				return L.marker(point(m), {
					icon: pinIcon(),
					title: m.nama,
					alt: m.nama,
				})
					.bindPopup(div)
					.addTo(pins);
			}
			refresh = (name, focus) => {
				if (!name) {
					fit(base);
					return;
				}
				pins.clearLayers();
				places.replaceChildren();
				const feature = features.find((f) => f.properties.name === name);
				const list = totals(name),
					count = list.filter(mapped).length;
				get("region-name").textContent = name;
				get("region-count").textContent =
					"Kalimantan Barat   /   " +
					(list.length
						? list.length + " masjid terdaftar"
						: "Data belum tersedia");
				summary.textContent = count
					? "Ketuk pin untuk melihat nama masjid."
					: list.length
						? "Pilih masjid di bawah untuk mengisi koordinat."
						: "Belum ada data masjid di wilayah ini.";
				if (!dialog.open) dialog.showModal();
				dialog.scrollTop = 0;
				detail.invalidateSize({ pan: false });
				const area = L.geoJSON(feature, {
					interactive: false,
					style: {
						color: "#216650",
						weight: 2,
						fillColor: feature.properties.color,
						fillOpacity: 0.55,
					},
				}).addTo(pins);
				detail.fitBounds(area.getBounds(), {
					animate: false,
					padding: [26, 26],
				});
				if (!detail.hasLayer(streets)) streets.addTo(detail);
				list.forEach((m) => {
					if (!mapped(m)) {
						const link = make("a", m.nama);
						link.href = form + "?masjid=" + m.id;
						link.append(make("small", "Isi koordinat →"));
						places.append(link);
						return;
					}
					const pin = openPin(m);
					const button = make("button", m.nama);
					button.type = "button";
					button.onclick = () => {
						detail.panTo(point(m), { animate: false });
						pin.openPopup();
					};
					places.append(button);
					if (focus === m) pin.openPopup();
				});
			};
			const focus = byId(pilihan);
			fit(base);
			if (focus) refresh(town, focus);
		}
	}
	if (gis) get("roads").click();
	if (!choice) return;
	function validate(center = false) {
		const status = get("coord-status");
		const values = [lat, lng].map((el) => el.value.trim());
		const blank = values.every((v) => !v);
		const validNumbers = values.every((v) =>
			/^[+-]?\d{1,3}([.,]\d+)?$/.test(v),
		);
		const area = validNumbers
			? region(coords().map((x) => +x.toFixed(7))) === town
			: null;
		const issue =
			area || blank
				? ""
				: !validNumbers
					? "Lengkapi kedua koordinat dengan angka desimal."
					: "Titik di luar Kota Pontianak. Periksa latitude dan longitude.";
		lng.setCustomValidity(issue);
		status.textContent = issue || (area ? "Lokasi terdeteksi · " + town : "");
		status.classList.toggle("invalid", !!issue);
		if (gis) {
			get("district-name").textContent = town;
			gis.querySelector("[type=submit]").disabled = !area || !choice.value;
			preview(!!area, center);
		}
	}
	function populate(row) {
		if (proposal) {
			proposal.elements.asal_surat.value = row?.nama || "";
			proposal.elements.alamat.value = row?.alamat || "";
		}
		if (gis) {
			get("gis-address").textContent =
				row?.alamat ||
				"Cari nama masjid atau alamatnya di daftar pengajuan Pontianak.";
			gis.querySelector("button[type=submit] span").textContent =
				row && mapped(row) ? "Perbarui lokasi" : "Simpan lokasi";
		}
		lat.value = row?.latitude ?? "";
		lng.value = row?.longitude ?? "";
		if (proposal) toggle();
		if (gis && (!row || !mapped(row))) {
			get("home-map").click();
		}
		validate(true);
	}
	function toggle() {
		const worship = proposal.elements.kategori.value === "rumah_ibadah";
		get("masjid-lookup").hidden = !worship;
		const visible =
			worship &&
			/^(masjid|mesjid)\s/i.test(proposal.elements.asal_surat.value.trim());
		get("lokasi-proposal").hidden = !visible;
		lat.disabled = lng.disabled = !visible;
		if (visible) validate();
	}
	for (const m of masjid) choice.add(new Option(m.nama, m.id));
	const select = $(choice).select2({
		width: "100%",
		placeholder: "Cari nama masjid atau alamat",
		allowClear: true,
		language: {
			noResults: () => "Masjid tidak ditemukan",
			searching: () => "Mencari…",
		},
		matcher: (params, data) => {
			const q = (params.term || "").toLowerCase().trim(),
				m = byId(data.id);
			if (!q) return data;
			return m && (m.nama + " " + m.alamat).toLowerCase().includes(q)
				? data
				: null;
		},
		templateResult: (data) => {
			const m = byId(data.id);
			if (!m) return data.text;
			const result = make("div", "");
			result.append(
				make("b", m.nama),
				make(
					"small",
					(mapped(m) ? town : "Belum dipetakan") + " · " + m.alamat,
				),
			);
			return $(result);
		},
	});
	select.on("change", () => populate(byId(choice.value)));
	select.on("select2:open", () =>
		document
			.querySelector(".select2-container--open .select2-search__field")
			?.focus(),
	);
	[lat, lng].forEach((input) => {
		input.addEventListener("input", () => validate());
		input.addEventListener("change", () => validate(true));
	});
	if (gis && pilihan) select.val(String(pilihan)).trigger("change");
	if (proposal) {
		const name = proposal.elements.asal_surat,
			address = proposal.elements.alamat;
		const existing = masjid.find(
			(m) => m.nama === name.value && m.alamat === address.value,
		);
		if (existing) {
			select.val(String(existing.id)).trigger("change.select2");
			lat.value = existing.latitude ?? "";
			lng.value = existing.longitude ?? "";
		}
		proposal.elements.kategori.addEventListener("change", toggle);
		[name, address].forEach((input) =>
			input.addEventListener("input", () => {
				if (choice.value) {
					select.val(null).trigger("change.select2");
					lat.value = lng.value = "";
				}
				toggle();
			}),
		);
		toggle();
	}
})();
