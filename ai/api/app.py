
# ==========================================================
# SADAYA - WASTE CLASSIFICATION REST API
# CNN MobileNetV2 Transfer Learning
# Tahap 27E.2 - Integrasi AI
# ==========================================================

import os

os.environ["TF_CPP_MIN_LOG_LEVEL"] = "2"

import json
import time
import numpy as np
import tensorflow as tf
import keras

from pathlib import Path
from PIL import Image, ImageOps, UnidentifiedImageError
from flask import Flask, request, jsonify
from threading import Lock
from waitress import serve

# ==========================================================
# 1. KONFIGURASI APLIKASI
# ==========================================================

app = Flask(__name__)

# Maksimal ukuran request 10 MB
app.config["MAX_CONTENT_LENGTH"] = 10 * 1024 * 1024

BASE_DIR = Path(__file__).resolve().parent.parent

MODEL_PATH = BASE_DIR / "models" / "sadaya_final.keras"

CLASS_PATH = BASE_DIR / "models" / "class_names.json"

IMG_SIZE = (224, 224)

ALLOWED_EXTENSIONS = {
    "jpg", "jpeg", "png", "webp"
}

ALLOWED_FORMATS = {
    "JPEG", "PNG", "WEBP"
}

MAX_IMAGE_PIXELS = 20_000_000

CONFIDENCE_THRESHOLD = 0.70

PREDICTION_LOCK = Lock()

# ==========================================================
# 2. MEMUAT MODEL DAN LABEL
# ==========================================================

print("=" * 60)
print("MEMUAT MODEL AI SADAYA")
print("=" * 60)

with open(CLASS_PATH, encoding="utf-8") as file:
    CLASSES = json.load(file)

model = keras.models.load_model(
    MODEL_PATH,
    compile=False
)

assert model.output_shape[-1] == len(CLASSES)

# Warm-up model
dummy = np.full(
    (1, 224, 224, 3),
    128,
    dtype=np.float32
)

model(dummy, training=False)

print("Model berhasil dimuat!")
print("TensorFlow:", tf.__version__)
print("Kategori:", CLASSES)

# ==========================================================
# 3. FUNGSI VALIDASI FILE
# ==========================================================

def allowed_file(filename):

    return (
        "." in filename
        and filename.rsplit(".", 1)[1].lower()
        in ALLOWED_EXTENSIONS
    )

# ==========================================================
# 4. PREPROCESSING GAMBAR
# ==========================================================

def preprocess_image(file):

    with Image.open(file.stream) as image:

        if image.format not in ALLOWED_FORMATS:
            raise ValueError("Format gambar tidak didukung.")

        if image.width * image.height > MAX_IMAGE_PIXELS:
            raise ValueError("Resolusi gambar terlalu besar.")

        image = ImageOps.exif_transpose(image)

        image = image.convert("RGB")

        # Sama dengan preprocessing training Cell 24
        image = ImageOps.pad(
            image,
            IMG_SIZE,
            color=(128, 128, 128)
        )

        image_array = np.asarray(
            image,
            dtype=np.float32
        )

    # Model sudah memiliki layer Rescaling.
    # Tidak perlu normalisasi ulang.

    return np.expand_dims(
        image_array,
        axis=0
    )

# ==========================================================
# 5. HEALTH CHECK API
# ==========================================================

@app.get("/")
@app.get("/health")
def health():

    return jsonify({

        "success": True,
        "status": "online",
        "service": "SADAYA AI Classification",
        "model": "MobileNetV2",
        "model_loaded": True,
        "categories": CLASSES,
        "tensorflow_version": tf.__version__

    })

# ==========================================================
# 6. ENDPOINT PREDIKSI SAMPAH
# ==========================================================

@app.post("/predict")
def predict():

    start_time = time.perf_counter()

    if "image" not in request.files:

        return jsonify({
            "success": False,
            "message": "Foto sampah belum dikirim."
        }), 400

    file = request.files["image"]

    if not file.filename:

        return jsonify({
            "success": False,
            "message": "Nama file kosong."
        }), 400

    if not allowed_file(file.filename):

        return jsonify({
            "success": False,
            "message": "Gunakan JPG, JPEG, PNG atau WEBP."
        }), 400

    try:

        image_array = preprocess_image(file)

        with PREDICTION_LOCK:

            probabilities = model(
                image_array,
                training=False
            ).numpy()[0]

        if not np.all(np.isfinite(probabilities)):
            raise RuntimeError("Prediksi tidak valid.")

        best_index = int(
            np.argmax(probabilities)
        )

        predicted_class = CLASSES[best_index]

        confidence = float(
            probabilities[best_index]
        )

        # Mengurutkan alternatif prediksi
        ranking = np.argsort(
            probabilities
        )[::-1]

        alternatives = [

            {
                "category": CLASSES[int(index)],
                "confidence": round(
                    float(probabilities[index]), 6
                ),
                "confidence_percent": round(
                    float(probabilities[index]) * 100,
                    2
                )
            }

            for index in ranking[:3]

        ]

        low_confidence = (
            confidence < CONFIDENCE_THRESHOLD
        )

        if low_confidence:

            message = (
                "AI kurang yakin. Silakan periksa "
                "dan pilih kategori secara manual."
            )

        else:

            message = (
                "Rekomendasi AI tersedia. "
                "Silakan konfirmasi kategori sampah."
            )

        elapsed_time = (
            time.perf_counter() - start_time
        ) * 1000

        return jsonify({

            "success": True,
            "model": "MobileNetV2",

            "predicted_class": predicted_class,

            "confidence": round(confidence, 6),

            "confidence_percent": round(
                confidence * 100, 2
            ),

            "low_confidence": low_confidence,

            "requires_confirmation": True,

            "alternatives": alternatives,

            "processing_time_ms": round(
                elapsed_time, 2
            ),

            "message": message

        })

    except (
        UnidentifiedImageError,
        OSError,
        ValueError,
        Image.DecompressionBombError
    ):

        return jsonify({

            "success": False,
            "message": "File gambar tidak valid."

        }), 400

    except Exception:

        app.logger.exception("Prediction failed")

        return jsonify({

            "success": False,
            "message": "Terjadi kesalahan pada AI."

        }), 500

# ==========================================================
# 7. PENANGANAN UKURAN FILE
# ==========================================================

@app.errorhandler(413)
def file_too_large(error):

    return jsonify({

        "success": False,
        "message": "Ukuran request melebihi 10 MB."

    }), 413

# ==========================================================
# 8. MENJALANKAN SERVER API
# ==========================================================

if __name__ == "__main__":

    print("=" * 60)
    print("SADAYA AI API BERHASIL DIAKTIFKAN")
    print("=" * 60)

    print("Server   : http://127.0.0.1:5000")
    print("Health   : http://127.0.0.1:5000/health")
    print("Predict  : http://127.0.0.1:5000/predict")

    print("\nTekan Ctrl+C untuk menghentikan server.")

    serve(
        app,
        host="127.0.0.1",
        port=5000,
        threads=2
    )
