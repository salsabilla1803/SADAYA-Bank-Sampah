
# ==================================================
# SADAYA - PENGUJIAN MODEL CNN LOKAL
# Tahap 27E
# ==================================================

import os
os.environ["TF_CPP_MIN_LOG_LEVEL"] = "2"

import json
import numpy as np
import tensorflow as tf
import keras

from pathlib import Path

# Konfigurasi lokasi file
BASE_DIR = Path(__file__).resolve().parent.parent

MODEL_PATH = BASE_DIR / "models" / "sadaya_final.keras"
CLASS_PATH = BASE_DIR / "models" / "class_names.json"

print("=" * 50)
print("PENGUJIAN MODEL CNN SADAYA")
print("=" * 50)

print("TensorFlow:", tf.__version__)
print("Keras:", keras.__version__)

# Pemeriksaan file
assert MODEL_PATH.exists(), "File model tidak ditemukan!"
assert CLASS_PATH.exists(), "File kategori tidak ditemukan!"

print("\nFile model: TERSEDIA")
print("File kategori: TERSEDIA")

# Memuat kategori sampah
with open(CLASS_PATH, encoding="utf-8") as file:
    CLASSES = json.load(file)

# Memuat model CNN
model = keras.models.load_model(
    MODEL_PATH,
    compile=False
)

print("\nModel berhasil dimuat!")
print("Kategori:", CLASSES)
print("Input shape:", model.input_shape)
print("Output shape:", model.output_shape)

assert model.output_shape[-1] == len(CLASSES)

# Membuat gambar dummy untuk pengujian
dummy_image = np.full(
    (1, 224, 224, 3),
    128,
    dtype=np.float32
)

# Menjalankan prediksi
prediction = model.predict(
    dummy_image,
    verbose=0
)[0]

assert np.all(np.isfinite(prediction))
assert np.isclose(np.sum(prediction), 1.0)

print("\nHASIL PENGUJIAN INFERENCE")

for category, score in zip(CLASSES, prediction):
    print(f"{category:10s}: {score:.2%}")

print("\nTotal probability:", prediction.sum())

print("=" * 50)
print("MODEL CNN SADAYA BERHASIL DIJALANKAN")
print("Model siap diintegrasikan ke Flask API.")
print("=" * 50)
