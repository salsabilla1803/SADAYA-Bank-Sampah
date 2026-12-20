
/* =====================================================
   SADAYA AI CLASSIFICATION
   Mendukung maksimal lima item sampah dinamis
   ===================================================== */

(function () {
    "use strict";

    const form = document.querySelector(
        "[data-deposit-form]"
    );

    if (!form) return;

    if (form.dataset.aiInitialized === "true") return;

    form.dataset.aiInitialized = "true";

    const API_URL = form.dataset.aiUrl;

    const CSRF_TOKEN = form.querySelector(
        'input[name="_token"]'
    )?.value;

    const MAX_FILE_SIZE = 2 * 1024 * 1024;

    const states = new WeakMap();

    const allowedCategories = [
        "cardus",
        "botol",
        "duplex",
        "kaleng",
        "rosokan"
    ];

    /* =================================================
       1. STATE SETIAP ITEM
       ================================================= */

    function getState(item) {

        if (!states.has(item)) {

            states.set(item, {
                prediction: null,
                controller: null,
                version: 0
            });
        }

        return states.get(item);
    }

    /* =================================================
       2. ELEMEN AI SETIAP ITEM
       ================================================= */

    function getElements(item) {

        return {
            photo: item.querySelector("[data-photo]"),

            category: item.querySelector("[data-kind]"),

            predictButton:
                item.querySelector("[data-ai-predict]"),

            applyButton:
                item.querySelector("[data-ai-apply]"),

            message:
                item.querySelector("[data-ai-message]"),

            result:
                item.querySelector("[data-ai-result]"),

            categoryText:
                item.querySelector("[data-ai-category]"),

            confidence:
                item.querySelector("[data-ai-confidence]"),

            progress:
                item.querySelector("[data-ai-progress]"),

            alternatives:
                item.querySelector("[data-ai-alternatives]")
        };
    }

    /* =================================================
       3. MENAMPILKAN PESAN
       ================================================= */

    function showMessage(el, message, type = "info") {

        el.message.textContent = message;

        el.message.className =
            "sadaya-ai-message " + type;

        el.message.hidden = false;
    }

    /* =================================================
       4. RESET HASIL AI
       ================================================= */

    function resetPrediction(item) {

        const state = getState(item);
        const el = getElements(item);

        state.version++;

        if (state.controller) {

            state.controller.abort();
            state.controller = null;
        }

        state.prediction = null;

        if (!el.result) return;

        el.result.hidden = true;
        el.applyButton.hidden = true;
        el.message.hidden = true;

        el.alternatives.replaceChildren();

        el.predictButton.disabled = false;

        el.predictButton.textContent =
            "Identifikasi dengan AI";
    }

    /* =================================================
       5. NORMALISASI NAMA KATEGORI
       ================================================= */

    function normalizeCategory(value) {

        const text = String(value || "")
            .trim()
            .toLowerCase();

        if (text === "kardus") {
            return "cardus";
        }

        return text;
    }

    /* =================================================
       6. MENCARI KATEGORI DARI DATABASE
       ================================================= */

    function findOption(select, prediction) {

        const target = normalizeCategory(prediction);

        return Array.from(select.options).find(option => {

            if (!option.value || option.disabled) {
                return false;
            }

            const categoryName =
                option.dataset.aiCategory
                || option.textContent.split("—")[0];

            return normalizeCategory(categoryName)
                === target;

        }) || null;
    }

    /* =================================================
       7. MENCEGAH KATEGORI GANDA
       ================================================= */

    function categoryAlreadyUsed(item, categoryId) {

        return Array.from(
            form.querySelectorAll("[data-items] [data-item]")
        ).some(otherItem => {

            if (otherItem === item) return false;

            const select =
                otherItem.querySelector("[data-kind]");

            return select
                && select.value === categoryId;
        });
    }

    /* =================================================
       8. PREDIKSI AI
       ================================================= */

    async function predict(item) {

        resetPrediction(item);

        const state = getState(item);
        const el = getElements(item);

        if (!el.photo || !el.category) return;

        const file = el.photo.files[0];

        if (!file) {

            showMessage(
                el,
                "Silakan unggah foto sampah terlebih dahulu.",
                "warning"
            );

            return;
        }

        if (file.size > MAX_FILE_SIZE) {

            showMessage(
                el,
                "Ukuran foto maksimal 2 MB.",
                "warning"
            );

            return;
        }

        if (!API_URL || !CSRF_TOKEN) {

            showMessage(
                el,
                "Konfigurasi AI tidak tersedia. "
                + "Silakan pilih kategori secara manual.",
                "warning"
            );

            return;
        }

        const controller = new AbortController();

        state.controller = controller;

        const version = state.version;

        const timeout = setTimeout(
            () => controller.abort(),
            35000
        );

        const formData = new FormData();

        formData.append("image", file);

        el.predictButton.disabled = true;

        el.predictButton.textContent =
            "Sedang mengidentifikasi...";

        showMessage(
            el,
            "AI sedang memproses foto sampah.",
            "info"
        );

        try {

            const response = await fetch(API_URL, {

                method: "POST",

                credentials: "same-origin",

                headers: {
                    "Accept": "application/json",
                    "X-CSRF-TOKEN": CSRF_TOKEN
                },

                body: formData,

                signal: controller.signal
            });

            let data;

            try {

                data = await response.json();

            } catch {

                throw new Error(
                    "Respons layanan AI tidak valid."
                );
            }

            if (
                version !== state.version
                || !item.isConnected
            ) {
                return;
            }

            if (!response.ok || !data.success) {

                if (
                    response.status === 403
                    || response.status === 419
                ) {

                    throw new Error(
                        "Sesi tidak valid. "
                        + "Silakan login kembali."
                    );
                }

                throw new Error(
                    data.errors?.image?.[0]
                    || data.message
                    || "AI sedang tidak tersedia."
                );
            }

            const predictedClass = normalizeCategory(
                data.predicted_class
            );

            const confidence = Number(
                data.confidence_percent
            );

            if (
                !allowedCategories.includes(predictedClass)
                || !Number.isFinite(confidence)
                || confidence < 0
                || confidence > 100
            ) {

                throw new Error(
                    "Hasil identifikasi AI tidak valid."
                );
            }

            state.prediction = {
                ...data,
                predicted_class: predictedClass
            };

            el.categoryText.textContent =
                predictedClass;

            el.confidence.textContent =
                confidence.toFixed(2) + "%";

            el.progress.style.width =
                confidence + "%";

            el.progress.style.background =
                data.low_confidence
                ? "#d5a039"
                : "#087d70";

            el.alternatives.replaceChildren();

            if (Array.isArray(data.alternatives)) {

                data.alternatives
                    .slice(0, 3)
                    .forEach(alternative => {

                        const li =
                            document.createElement("li");

                        li.textContent =
                            alternative.category
                            + ": "
                            + alternative.confidence_percent
                            + "%";

                        el.alternatives.appendChild(li);
                    });
            }

            el.result.hidden = false;

            const option = findOption(
                el.category,
                predictedClass
            );

            const duplicate = option
                && categoryAlreadyUsed(
                    item,
                    option.value
                );

            el.applyButton.hidden =
                data.low_confidence
                || !option
                || duplicate;

            if (data.low_confidence) {

                showMessage(
                    el,
                    "AI kurang yakin. Silakan periksa "
                    + "dan pilih jenis sampah secara manual.",
                    "warning"
                );

            } else if (!option) {

                showMessage(
                    el,
                    "Kategori AI tidak tersedia pada "
                    + "daftar jenis sampah aktif.",
                    "warning"
                );

            } else if (duplicate) {

                showMessage(
                    el,
                    "Jenis sampah ini sudah dipilih "
                    + "pada rincian lain. Periksa kembali "
                    + "kategori atau gabungkan beratnya.",
                    "warning"
                );

            } else {

                showMessage(
                    el,
                    "Rekomendasi AI tersedia. "
                    + "Silakan periksa sebelum digunakan.",
                    "success"
                );
            }

        } catch (error) {

            if (
                version !== state.version
                || !item.isConnected
            ) {
                return;
            }

            state.prediction = null;

            el.result.hidden = true;
            el.applyButton.hidden = true;

            const message =
                error.name === "AbortError"
                    ? "Layanan AI terlalu lama merespons."
                    : error.message;

            showMessage(
                el,
                message
                + " Kamu tetap dapat memilih "
                + "jenis sampah secara manual.",
                "warning"
            );

        } finally {

            clearTimeout(timeout);

            if (
                version === state.version
                && item.isConnected
            ) {

                state.controller = null;

                el.predictButton.disabled = false;

                el.predictButton.textContent =
                    "Identifikasi dengan AI";
            }
        }
    }

    /* =================================================
       9. KONFIRMASI REKOMENDASI AI
       ================================================= */

    function applyPrediction(item) {

        const state = getState(item);
        const el = getElements(item);

        if (
            !state.prediction
            || state.prediction.low_confidence
        ) {
            return;
        }

        const option = findOption(
            el.category,
            state.prediction.predicted_class
        );

        if (!option) {

            showMessage(
                el,
                "Kategori tidak tersedia. "
                + "Silakan pilih secara manual.",
                "warning"
            );

            return;
        }

        if (
            categoryAlreadyUsed(item, option.value)
        ) {

            showMessage(
                el,
                "Kategori ini sudah digunakan pada "
                + "rincian sampah lain.",
                "warning"
            );

            return;
        }

        // Gunakan ID kategori yang berasal dari database.
        el.category.value = option.value;

        // Memicu kalkulasi estimasi harga existing.
        el.category.dispatchEvent(
            new Event("input", {
                bubbles: true
            })
        );

        el.category.dispatchEvent(
            new Event("change", {
                bubbles: true
            })
        );

        showMessage(
            el,
            "Rekomendasi AI telah digunakan. "
            + "Kategori masih dapat dikoreksi manual.",
            "success"
        );

        el.applyButton.hidden = true;
    }

    /* =================================================
       10. EVENT DELEGATION

       Bekerja juga pada item yang baru ditambahkan
       dari template form SADAYA.
       ================================================= */

    form.addEventListener("click", function (event) {

        const item = event.target.closest("[data-item]");

        if (!item) return;

        if (
            event.target.closest("[data-ai-predict]")
        ) {

            event.preventDefault();

            predict(item);

            return;
        }

        if (
            event.target.closest("[data-ai-apply]")
        ) {

            event.preventDefault();

            applyPrediction(item);
        }

    });

    /* =================================================
       11. RESET KETIKA FOTO DIGANTI
       ================================================= */

    form.addEventListener("change", function (event) {

        const item = event.target.closest("[data-item]");

        if (!item) return;

        if (event.target.matches("[data-photo]")) {

            resetPrediction(item);
        }

        if (event.target.matches("[data-kind]")) {

            const state = getState(item);
            const el = getElements(item);

            if (!state.prediction) return;

            const selected =
                event.target.selectedOptions[0];

            if (!selected || !selected.value) {

                showMessage(
                    el,
                    "Silakan konfirmasi jenis sampah.",
                    "info"
                );

                return;
            }

            const selectedName = normalizeCategory(
                selected.dataset.aiCategory
                || selected.textContent.split("—")[0]
            );

            if (
                selectedName
                !== state.prediction.predicted_class
            ) {

                showMessage(
                    el,
                    "Kategori dipilih secara manual. "
                    + "Rekomendasi AI hanya sebagai bantuan.",
                    "info"
                );
            }
        }
    });

    /* =================================================
       12. BATALKAN REQUEST ITEM YANG DIHAPUS
       ================================================= */

    const observer = new MutationObserver(records => {

        records.forEach(record => {

            record.removedNodes.forEach(node => {

                if (!(node instanceof Element)) {
                    return;
                }

                const removedItems = [];

                if (node.matches("[data-item]")) {
                    removedItems.push(node);
                }

                removedItems.push(
                    ...node.querySelectorAll("[data-item]")
                );

                removedItems.forEach(item => {

                    if (!item.isConnected) {

                        const state = states.get(item);

                        if (state) {

                            state.version++;
                            state.controller?.abort();
                            states.delete(item);
                        }
                    }
                });
            });
        });
    });

    observer.observe(form, {
        childList: true,
        subtree: true
    });

    console.log("SADAYA AI Classification initialized.");

})();