
# ==========================================================
# SADAYA - REST API TESTING
# ==========================================================

import requests
import pandas as pd

from pathlib import Path

BASE_DIR = Path(__file__).resolve().parent.parent

TEST_DIR = BASE_DIR / "test_images"

EVAL_DIR = BASE_DIR / "evaluation"

API_URL = "http://127.0.0.1:5000"

CLASSES = [
    "cardus",
    "botol",
    "duplex",
    "kaleng",
    "rosokan"
]

print("=" * 60)
print("PENGUJIAN REST API SADAYA")
print("=" * 60)

# ==========================================================
# 1. MEMERIKSA STATUS API
# ==========================================================

try:

    response = requests.get(
        f"{API_URL}/health",
        timeout=30
    )

    response.raise_for_status()

    health = response.json()

    print("Status API:", health["status"])
    print("Model loaded:", health["model_loaded"])

except requests.RequestException as error:

    print("API belum aktif.")
    print("Jalankan python api\\app.py terlebih dahulu.")
    raise SystemExit(1)

# ==========================================================
# 2. PENGUJIAN FOTO
# ==========================================================

results = []

for image_path in sorted(TEST_DIR.iterdir()):

    if not image_path.is_file():
        continue

    if image_path.suffix.lower() not in [
        ".jpg", ".jpeg", ".png", ".webp"
    ]:
        continue

    actual = image_path.stem.lower()

    if actual not in CLASSES:
        actual = "unknown"

    print("\n" + "-" * 50)
    print("File:", image_path.name)
    print("Kategori aktual:", actual)

    try:

        with open(image_path, "rb") as image:

            response = requests.post(

                f"{API_URL}/predict",

                files={
                    "image": (
                        image_path.name,
                        image
                    )
                },

                timeout=120

            )

        response.raise_for_status()

        data = response.json()

        predicted = data["predicted_class"]

        confidence = data["confidence_percent"]

        correct = (
            predicted == actual
            if actual != "unknown"
            else None
        )

        print("Prediksi AI:", predicted)
        print("Confidence:", confidence, "%")
        print("Waktu proses:",
              data["processing_time_ms"], "ms")

        print("Pesan:", data["message"])

        print("\nAlternatif prediksi:")

        for item in data["alternatives"]:

            print(
                item["category"],
                ":",
                item["confidence_percent"],
                "%"
            )

        results.append({

            "filename": image_path.name,
            "actual_class": actual,
            "predicted_class": predicted,
            "confidence_percent": confidence,
            "correct": correct,
            "processing_time_ms":
                data["processing_time_ms"],
            "low_confidence":
                data["low_confidence"]

        })

    except requests.RequestException as error:

        print("Pengujian gagal:", error)

# ==========================================================
# 3. MENYIMPAN HASIL PENGUJIAN
# ==========================================================

if results:

    df = pd.DataFrame(results)

    print("\n" + "=" * 60)
    print("RINGKASAN HASIL PENGUJIAN")
    print("=" * 60)

    print(df.to_string(index=False))

    EVAL_DIR.mkdir(
        parents=True,
        exist_ok=True
    )

    output_path = (
        EVAL_DIR / "api_testing_results.csv"
    )

    df.to_csv(
        output_path,
        index=False
    )

    print("\nHasil disimpan di:")
    print(output_path)

    print("\nPENGUJIAN API SELESAI!")

else:

    print("\nBelum ada foto yang berhasil diuji.")
    print("Periksa folder test_images.")
