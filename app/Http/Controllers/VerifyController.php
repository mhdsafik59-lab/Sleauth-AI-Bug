<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\View\View;

class VerifyController extends Controller
{
    /**
     * URL endpoint Python FastAPI.
     * Development : http://127.0.0.1:8000
     * Production  : https://api.domain-kamu.com
     */
    private string $pythonApiUrl;

    public function __construct()
    {
        $this->pythonApiUrl = env('PYTHON_API_URL', 'http://127.0.0.1:8000');
    }

    // -------------------------------------------------------------------------
    // Tampilkan Halaman Utama
    // -------------------------------------------------------------------------

    public function index(): View
    {
        return view('verify');
    }

    // -------------------------------------------------------------------------
    // Proses Analisis — Kirim ke Python FastAPI & Teruskan Response Lengkap
    // -------------------------------------------------------------------------

    public function analyze(Request $request): JsonResponse
    {
        // ── FIX TIMEOUT PHP ──
        // Set batas eksekusi PHP ke 300 detik (5 menit)
        // Request pertama bisa ~2 menit untuk build cache korpus
        // Request berikutnya ~5-10 detik (pakai cache)
        set_time_limit(300);

        $request->validate([
            'teks_input' => 'required|string|min:10|max:5000',
        ], [
            'teks_input.required' => 'Teks tidak boleh kosong.',
            'teks_input.min'      => 'Teks minimal 10 karakter.',
            'teks_input.max'      => 'Teks maksimal 5000 karakter.',
        ]);

        $teksInput = $request->input('teks_input');

        try {
            // ── KIRIM KE PYTHON FastAPI ──
            // timeout(300): sama dengan set_time_limit di atas
            // retry DIMATIKAN agar tidak double-build cache saat timeout
            $response = Http::timeout(300)
                ->post("{$this->pythonApiUrl}/api/v1/deteksi", [
                    'teks_input' => $teksInput,
                ]);

            // ── HANDLE HTTP ERROR ──
            if ($response->failed()) {
                $statusCode = $response->status();

                if ($statusCode === 422 || $statusCode === 400) {
                    $detail = $response->json('detail', 'Input tidak valid.');
                    return response()->json([
                        'success' => false,
                        'message' => is_array($detail)
                            ? ($detail[0]['msg'] ?? 'Input tidak valid.')
                            : $detail,
                    ], 400);
                }

                return response()->json([
                    'success' => false,
                    'message' => "Server analisis error (HTTP {$statusCode}). Coba lagi nanti.",
                ], 502);
            }

            // ── PARSING RESPONSE ──
            $data = $response->json();

            if (!isset($data['kemiripan_tertinggi'], $data['status'])) {
                return response()->json([
                    'success' => false,
                    'message' => 'Response server tidak valid.',
                ], 500);
            }

            // ── TERUSKAN SEMUA DATA KE FRONTEND ──
            return response()->json([
                'success'                    => true,
                'teks_asli'                  => $data['teks_asli']                  ?? $teksInput,
                'teks_setelah_preprocessing' => $data['teks_setelah_preprocessing'] ?? '-',
                'kemiripan_tertinggi'        => $data['kemiripan_tertinggi']         ?? 0,
                'status'                     => $data['status']                      ?? 'TIDAK DIKETAHUI',
                'keterangan'                 => $data['keterangan']                  ?? '-',
                'term_manipulatif'           => $data['term_manipulatif']            ?? [],
                'pesan_bantahan'             => $data['pesan_bantahan']              ?? '',
                'referensi'                  => $data['referensi']                   ?? [],
            ]);

        // ── Python server mati / tidak bisa diakses ──
        } catch (\Illuminate\Http\Client\ConnectionException $e) {
            return response()->json([
                'success' => false,
                'message' => '⚠️ Server analisis tidak dapat dihubungi. Pastikan Python sudah berjalan: python main.py',
            ], 503);

        // ── Timeout (build cache pertama kali terlalu lama) ──
        } catch (\Illuminate\Http\Client\RequestException $e) {
            return response()->json([
                'success' => false,
                'message' => '⏱️ Server sedang membangun cache untuk pertama kali. Tunggu 1-2 menit lalu coba lagi.',
            ], 504);

        // ── Error tak terduga ──
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage(),
            ], 500);
        }
    }
}