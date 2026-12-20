<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\DB;

class WasteAiController extends Controller
{
    /**
     * Mengirim foto sampah ke Flask API.
     *
     * Tidak membuat transaksi, mengubah saldo,
     * atau menyimpan foto ke database.
     */
    public function predict(Request $request)
    {
        // Autentikasi khusus Warga SADAYA
$u = DB::table('users')
    ->where('id', $request->session()->get('sadaya_id'))
    ->where('status_akun', 'aktif')
    ->first();

abort_unless(
    $u
    && $request->session()->has('sadaya_stamp')
    && hash_equals(
        hash(
            'sha256',
            (string) $u->password_hash
            . '|'
            . $u->session_version
        ),
        (string) $request->session()->get('sadaya_stamp')
    ),
    403
);

abort_unless($u->role === 'warga', 403);

abort_if($u->wajib_ganti_password, 403);
	// Pemeriksaan status fitur AI
        if (!config('sadaya_ai.enabled')) {
            return response()->json([
                'success' => false,
                'message' => 'Fitur AI sedang dinonaktifkan. '
                    . 'Silakan pilih jenis sampah secara manual.',
            ], 503);
        }

        // Validasi file foto
        $request->validate([
            'image' => [
                'required',
                'file',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:2048',
            ],
        ], [
            'image.required' =>
                'Silakan unggah foto sampah terlebih dahulu.',

            'image.image' =>
                'File yang dipilih harus berupa gambar.',

            'image.mimes' =>
                'Gunakan format JPG, JPEG, PNG, atau WEBP.',

            'image.max' =>
                'Ukuran foto untuk identifikasi AI maksimal 2 MB.',
        ]);

        try {
            $image = $request->file('image');

            $extension = match ($image->getMimeType()) {
                'image/jpeg' => 'jpg',
                'image/png' => 'png',
                'image/webp' => 'webp',
                default => null,
            };

            if (!$extension) {
                return response()->json([
                    'success' => false,
                    'message' => 'Format foto tidak didukung AI.',
                ], 422);
            }

            $apiUrl = rtrim(
                config('sadaya_ai.url'),
                '/'
            );

            // Mengirim foto ke Flask API
            $response = Http::acceptJson()
                ->connectTimeout(
                    config('sadaya_ai.connect_timeout')
                )
                ->timeout(
                    config('sadaya_ai.timeout')
                )
                ->withoutRedirecting()
                ->attach(
                    'image',
                    file_get_contents($image->getRealPath()),
                    'waste.' . $extension
                )
                ->post($apiUrl . '/predict');

            // Penanganan API gagal
            if (!$response->successful()) {
                return response()->json([
                    'success' => false,
                    'message' => 'AI belum dapat mengidentifikasi foto. '
                        . 'Silakan pilih kategori secara manual.',
                ], 503);
            }

            $data = $response->json();

            if (!is_array($data) || !($data['success'] ?? false)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Hasil AI tidak tersedia. '
                        . 'Silakan pilih kategori secara manual.',
                ], 503);
            }

            // Memeriksa hasil kategori AI
            $category = strtolower(
                trim((string) ($data['predicted_class'] ?? ''))
            );

            $allowedCategories = config(
                'sadaya_ai.categories'
            );

            if (!in_array($category, $allowedCategories, true)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Kategori AI tidak dikenali. '
                        . 'Silakan pilih secara manual.',
                ], 422);
            }

            // Validasi confidence score
            $confidence = $data['confidence'] ?? null;

            if (
                !is_numeric($confidence)
                || !is_finite((float) $confidence)
                || (float) $confidence < 0
                || (float) $confidence > 1
            ) {
                return response()->json([
                    'success' => false,
                    'message' => 'Hasil identifikasi AI tidak valid.',
                ], 502);
            }

            $confidence = (float) $confidence;

            // Memeriksa alternatif prediksi
            $alternatives = [];

            foreach (($data['alternatives'] ?? []) as $item) {
                if (!is_array($item)) {
                    continue;
                }

                $alternativeCategory = $item['category'] ?? '';
                $alternativeScore = $item['confidence'] ?? null;

                if (
                    in_array(
                        $alternativeCategory,
                        $allowedCategories,
                        true
                    )
                    && is_numeric($alternativeScore)
                    && is_finite((float) $alternativeScore)
                    && $alternativeScore >= 0
                    && $alternativeScore <= 1
                ) {
                    $alternatives[] = [
                        'category' => $alternativeCategory,
                        'confidence_percent' => round(
                            (float) $alternativeScore * 100,
                            2
                        ),
                    ];
                }
            }

            $lowConfidence = $confidence < 0.70;

            return response()->json([
                'success' => true,

                'model' => 'MobileNetV2',

                'predicted_class' => $category,

                'confidence' => $confidence,

                'confidence_percent' => round(
                    $confidence * 100,
                    2
                ),

                'low_confidence' => $lowConfidence,

                'requires_confirmation' => true,

                'alternatives' => array_slice(
                    $alternatives,
                    0,
                    3
                ),

                'processing_time_ms' =>
                    $data['processing_time_ms'] ?? null,

                'message' => $lowConfidence
                    ? 'AI kurang yakin terhadap foto ini. '
                        . 'Silakan pilih kategori secara manual.'
                    : 'Rekomendasi AI tersedia. '
                        . 'Pastikan kategori sesuai dengan sampah.',
            ]);

        } catch (ConnectionException $exception) {

            Log::warning(
                'SADAYA AI API tidak dapat dihubungi.'
            );

            return response()->json([
                'success' => false,
                'message' => 'Layanan AI sedang tidak tersedia. '
                    . 'Pengajuan setoran tetap dapat dilakukan '
                    . 'secara manual.',
            ], 503);

        } catch (\Throwable $exception) {

            Log::error('SADAYA AI prediction failed.', [
                'exception' => get_class($exception),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Terjadi gangguan pada layanan AI. '
                    . 'Silakan pilih jenis sampah secara manual.',
            ], 500);
        }
    }
}