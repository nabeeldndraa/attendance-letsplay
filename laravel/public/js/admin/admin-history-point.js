/* ADMIN: HISTORY TAMBAHAN POINT */
(function () {
    "use strict";

    /* =====================================================
       1. DROPDOWN KUSTOM (Periode, Urutkan)
       Nilai disimpan di input hidden. Filter baru dikirim ke
       backend (GET) saat tombol "Cari" ditekan.
       ===================================================== */
    var daftar = [];

    function tutupSemua(kecuali) {
        daftar.forEach(function (d) {
            if (d.wrap !== kecuali) d.tutup();
        });
    }

    document.querySelectorAll("[data-select]").forEach(function (wrap) {
        var btn = wrap.querySelector(".hp-select-btn");
        var teks = wrap.querySelector(".hp-select-text");
        var input = wrap.querySelector('input[type="hidden"]');
        var list = wrap.querySelector(".hp-select-list");
        var opsi = Array.prototype.slice.call(
            list.querySelectorAll(".hp-option"),
        );
        var placeholder = opsi[0].textContent.trim();
        var kosongBerarti = opsi[0].getAttribute("data-value") === ""; // "Semua ..."

        function buka() {
            tutupSemua(wrap);
            list.hidden = false;
            btn.setAttribute("aria-expanded", "true");
            var sel = list.querySelector(".is-selected");
            if (sel) sel.scrollIntoView({ block: "nearest" });
        }

        function tutup() {
            list.hidden = true;
            btn.setAttribute("aria-expanded", "false");
        }

        daftar.push({ wrap: wrap, tutup: tutup });

        btn.addEventListener("click", function () {
            list.hidden ? buka() : tutup();
        });

        btn.addEventListener("keydown", function (e) {
            if (e.key === "ArrowDown") {
                e.preventDefault();
                buka();
                (list.querySelector(".is-selected") || opsi[0]).focus();
            }
        });

        list.addEventListener("keydown", function (e) {
            var i = opsi.indexOf(document.activeElement);
            if (e.key === "ArrowDown" && i < opsi.length - 1) {
                e.preventDefault();
                opsi[i + 1].focus();
            } else if (e.key === "ArrowUp" && i > 0) {
                e.preventDefault();
                opsi[i - 1].focus();
            } else if (e.key === "Escape") {
                tutup();
                btn.focus();
            }
        });

        opsi.forEach(function (o) {
            o.addEventListener("click", function () {
                var nilai = o.getAttribute("data-value") || "";
                input.value = nilai;
                teks.textContent = o.textContent.trim();
                teks.classList.toggle(
                    "is-placeholder",
                    kosongBerarti && nilai === "",
                );
                opsi.forEach(function (x) {
                    x.classList.toggle("is-selected", x === o);
                });
                tutup();
                btn.focus();
            });
        });
    });

    document.addEventListener("click", function (e) {
        var jalur = e.composedPath ? e.composedPath() : [];
        daftar.forEach(function (d) {
            if (jalur.indexOf(d.wrap) === -1) d.tutup();
        });
    });

    document.addEventListener("keydown", function (e) {
        if (e.key === "Escape") tutupSemua(null);
    });

    /* =====================================================
       2. POP-UP DETAIL (klik baris / tombol Detail / Enter)
       ===================================================== */
    var dialog = document.getElementById("hpDetail");
    var tabel = document.querySelector(".hp-table tbody");
    if (!dialog || !tabel) return;

    var baris = null;

    function isi(id, nilai) {
        document.getElementById(id).textContent = nilai;
    }

    function bukaDetail(tr) {
        baris = tr;
        var d = tr.dataset;

        isi("hpDPoin", d.poin || "0");
        isi("hpDNama", d.nama || "-");
        isi("hpDEmail", d.email || "-");
        isi("hpDInstansi", d.instansi || "-");
        isi("hpDTotal", d.total ? d.total + " poin" : "-");
        isi("hpDWaktu", d.waktu || "-");
        isi("hpDKet", d.ket || "Tanpa keterangan");

        if (typeof dialog.showModal === "function") {
            dialog.showModal();
        } else {
            dialog.setAttribute("open", "");
        }
        document.body.style.overflow = "hidden";
        dialog.querySelector(".hp-dialog-body").scrollTop = 0;
    }

    function tutupDetail() {
        if (typeof dialog.close === "function") {
            dialog.close();
        } else {
            dialog.removeAttribute("open");
            sesudahTutup();
        }
    }

    function sesudahTutup() {
        document.body.style.overflow = "";
        if (baris && document.contains(baris)) baris.focus();
    }

    tabel.addEventListener("click", function (e) {
        var tr = e.target.closest(".hp-row");
        if (tr && tabel.contains(tr)) bukaDetail(tr);
    });

    tabel.addEventListener("keydown", function (e) {
        if (e.key !== "Enter" && e.key !== " ") return;
        var tr = e.target.closest(".hp-row");
        if (!tr || tr !== e.target) return;
        e.preventDefault();
        bukaDetail(tr);
    });

    dialog.addEventListener("close", sesudahTutup); // juga untuk tombol Esc
    document.getElementById("hpDetailX").addEventListener("click", tutupDetail);
    document
        .getElementById("hpDetailTutup")
        .addEventListener("click", tutupDetail);

    // klik area gelap di luar kotak -> tutup
    dialog.addEventListener("click", function (e) {
        if (e.target === dialog) tutupDetail();
    });
})();
