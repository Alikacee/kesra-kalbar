// ===== Format Rupiah real-time untuk Nilai RAB pada mode Tambah Pengajuan =====
(function () {
	var displayInput = document.getElementById("rabDisplayInput");
	var rawInput = document.getElementById("rabRawInput");
	if (!displayInput || !rawInput) return;

	var MAX_INT_DIGITS = 13; // Mendukung hingga DECIMAL(15,2)
	var PLACEHOLDER_DEFAULT = "0,00";

	function normalisasiInput(teks) {
		var bersih = "";
		var sudahKoma = false;
		for (var i = 0; i < teks.length; i++) {
			var ch = teks.charAt(i);
			if (ch >= "0" && ch <= "9") {
				bersih += ch;
			} else if (ch === "," && !sudahKoma) {
				bersih += ",";
				sudahKoma = true;
			}
		}

		var idxKoma = bersih.indexOf(",");
		var hasComma = idxKoma !== -1;
		var intPart = hasComma ? bersih.slice(0, idxKoma) : bersih;
		var decPart = hasComma ? bersih.slice(idxKoma + 1).slice(0, 2) : "";
		var autoZeroPrefixed = false;

		if (intPart === "" && hasComma) {
			intPart = "0";
			autoZeroPrefixed = true;
		} else if (intPart.length > 1) {
			intPart = intPart.replace(/^0+/, "");
			if (intPart === "") {
				intPart = "0";
			}
		}

		if (intPart.length > MAX_INT_DIGITS) {
			intPart = intPart.slice(0, MAX_INT_DIGITS);
		}

		return {
			intPart: intPart,
			decPart: decPart,
			hasComma: hasComma,
			autoZeroPrefixed: autoZeroPrefixed,
		};
	}

	function formatRibuan(intPart) {
		return intPart.replace(/\B(?=(\d{3})+(?!\d))/g, ".");
	}

	function hitungTokenSebelumKursor(teks, caretPos) {
		var count = 0;
		var sudahKoma = false;
		var batas = Math.min(caretPos, teks.length);
		for (var i = 0; i < batas; i++) {
			var ch = teks.charAt(i);
			if (ch >= "0" && ch <= "9") {
				count++;
			} else if (ch === "," && !sudahKoma) {
				count++;
				sudahKoma = true;
			}
		}
		return count;
	}

	function cariPosisiKursor(formatted, targetTokens) {
		if (targetTokens <= 0) return 0;
		var seen = 0;
		for (var i = 0; i < formatted.length; i++) {
			var ch = formatted.charAt(i);
			if ((ch >= "0" && ch <= "9") || ch === ",") {
				seen++;
				if (seen >= targetTokens) {
					return i + 1;
				}
			}
		}
		return formatted.length;
	}

	function perbaruiNilaiRaw(parsed, paksaDuaDesimal) {
		if (parsed.intPart === "" && !parsed.hasComma) {
			rawInput.value = "";
			return;
		}
		var intVal = parsed.intPart || "0";
		if (paksaDuaDesimal) {
			var dec2 = (parsed.decPart + "00").slice(0, 2);
			rawInput.value = intVal + "." + dec2;
		} else if (parsed.hasComma && parsed.decPart !== "") {
			rawInput.value = intVal + "." + parsed.decPart;
		} else {
			rawInput.value = intVal;
		}
	}

	function terapkanFormatSaatKetik(customValue, customCaret) {
		var nilai =
			typeof customValue === "string" ? customValue : displayInput.value;
		var caret =
			typeof customCaret === "number"
				? customCaret
				: displayInput.selectionStart || 0;

		if (nilai === "") {
			rawInput.value = "";
			return;
		}

		var tokensBefore = hitungTokenSebelumKursor(nilai, caret);
		var parsed = normalisasiInput(nilai);

		if (parsed.intPart === "" && !parsed.hasComma) {
			displayInput.value = "";
			rawInput.value = "";
			return;
		}

		var formatted =
			formatRibuan(parsed.intPart) +
			(parsed.hasComma ? "," + parsed.decPart : "");
		displayInput.value = formatted;
		perbaruiNilaiRaw(parsed, false);

		var newCaret = parsed.autoZeroPrefixed
			? formatted.indexOf(",") + 1
			: cariPosisiKursor(formatted, tokensBefore);

		if (
			document.activeElement === displayInput &&
			displayInput.setSelectionRange
		) {
			displayInput.setSelectionRange(newCaret, newCaret);
		}
	}

	displayInput.addEventListener("focus", function () {
		displayInput.placeholder = "";
	});

	displayInput.addEventListener("keydown", function (e) {
		if (displayInput.selectionStart !== displayInput.selectionEnd) {
			return;
		}
		var pos = displayInput.selectionStart || 0;
		var val = displayInput.value;

		// Jika Backspace tepat setelah pemisah ribuan '.', hapus digit di sebelah kirinya
		if (e.key === "Backspace" && pos >= 2 && val.charAt(pos - 1) === ".") {
			e.preventDefault();
			var nextVal = val.slice(0, pos - 2) + val.slice(pos);
			terapkanFormatSaatKetik(nextVal, pos - 2);
		}
		// Jika Delete tepat sebelum pemisah ribuan '.', hapus digit di sebelah kanannya
		else if (
			e.key === "Delete" &&
			pos + 1 < val.length &&
			val.charAt(pos) === "."
		) {
			e.preventDefault();
			var nextValDel = val.slice(0, pos) + val.slice(pos + 2);
			terapkanFormatSaatKetik(nextValDel, pos);
		}
	});

	displayInput.addEventListener("input", function () {
		terapkanFormatSaatKetik();
	});

	displayInput.addEventListener("paste", function (e) {
		var clipboard = e.clipboardData || window.clipboardData;
		if (!clipboard) return;
		var pasted = clipboard.getData("text");
		if (!pasted) return;

		// Jika teks tempel memakai format desimal titik (mis. 1500000.50), konversi ke koma
		var trimmed = pasted.replace(/^\s*(?:Rp\.?\s*)?/i, "").trim();
		if (trimmed.indexOf(",") === -1 && /^\d+\.\d{1,2}$/.test(trimmed)) {
			e.preventDefault();
			var converted = trimmed.replace(".", ",");
			var start = displayInput.selectionStart || 0;
			var end = displayInput.selectionEnd || 0;
			var val = displayInput.value;
			var merged = val.slice(0, start) + converted + val.slice(end);
			terapkanFormatSaatKetik(merged, start + converted.length);
		}
	});

	displayInput.addEventListener("blur", function () {
		if (displayInput.value.trim() === "") {
			displayInput.value = "";
			rawInput.value = "";
			displayInput.placeholder = PLACEHOLDER_DEFAULT;
			return;
		}

		var parsed = normalisasiInput(displayInput.value);
		if (parsed.intPart === "" && !parsed.hasComma) {
			displayInput.value = "";
			rawInput.value = "";
			displayInput.placeholder = PLACEHOLDER_DEFAULT;
			return;
		}

		var dec2 = (parsed.decPart + "00").slice(0, 2);
		displayInput.value = formatRibuan(parsed.intPart) + "," + dec2;
		perbaruiNilaiRaw(parsed, true);
	});

	// Pastikan nilai raw ter-sinkron sebelum submit (mis. tekan Enter tanpa blur)
	var form = document.getElementById("proposal");
	if (form) {
		form.addEventListener("submit", function () {
			if (displayInput.value.trim() === "") {
				rawInput.value = "";
				return;
			}
			var parsed = normalisasiInput(displayInput.value);
			perbaruiNilaiRaw(parsed, true);
		});
	}
})();
