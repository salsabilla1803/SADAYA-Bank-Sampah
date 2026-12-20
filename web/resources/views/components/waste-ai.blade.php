
<div class="sadaya-ai-card" data-waste-ai>

    <div class="sadaya-ai-heading">
        <span class="sadaya-ai-badge">AI</span>

        <div>
            <strong>Identifikasi Sampah</strong>
            <small>CNN MobileNetV2</small>
        </div>
    </div>

    <p class="sadaya-ai-description">
        Dapatkan rekomendasi jenis sampah
        berdasarkan foto yang diunggah.
    </p>

    <button
        type="button"
        class="sadaya-ai-button"
        data-ai-predict
    >
        Identifikasi dengan AI
    </button>

    <div
        class="sadaya-ai-message"
        data-ai-message
        role="status"
        aria-live="polite"
        hidden
    ></div>

    <div
        class="sadaya-ai-result"
        data-ai-result
        hidden
    >
        <small>Rekomendasi jenis sampah</small>

        <strong
            class="sadaya-ai-category"
            data-ai-category
        ></strong>

        <div class="sadaya-ai-score">
            <span>Confidence score</span>
            <strong data-ai-confidence></strong>
        </div>

        <div class="sadaya-ai-progress">
            <div data-ai-progress></div>
        </div>

        <small>Alternatif prediksi:</small>

        <ul
            class="sadaya-ai-alternatives"
            data-ai-alternatives
        ></ul>

        <button
            type="button"
            class="sadaya-ai-apply"
            data-ai-apply
            hidden
        >
            Gunakan rekomendasi AI
        </button>
    </div>

    <p class="sadaya-ai-note">
        Hasil AI dapat mengalami kesalahan.
        Periksa kembali jenis sampah sebelum
        mengirim pengajuan.
    </p>

</div>