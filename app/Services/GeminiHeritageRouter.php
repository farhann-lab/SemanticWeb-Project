<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class GeminiHeritageRouter
{
    public function choose(string $message): array
    {
        $key = config('services.gemini.key');
        $model = config('services.gemini.model');
        abort_unless(is_string($key) && trim($key) !== '', 503, 'GEMINI_API_KEY belum terisi di Laravel.');
        abort_unless(is_string($model) && trim($model) !== '', 503, 'GEMINI_MODEL belum terisi di Laravel.');

        $instructions = <<<'PROMPT'
Pilih tepat satu fungsi untuk satu pertanyaan tentang Situs Warisan Dunia.
Untuk jumlah atau daftar situs, gunakan cari_situs. Gunakan hanya filter yang disebut pengguna.
Negara menggunakan kode ISO dua huruf, misalnya Indonesia menjadi ID. Tahun adalah tahun penetapan.
Untuk fakta satu situs, gunakan fakta_situs. Kirim kata kunci nama situs, misalnya "Borobudur"
untuk "Candi Borobudur". Jangan mengarang nama, ID, fakta, atau menebak situs dari konteks yang hilang.
Jika pertanyaan memerlukan filter atau fakta di luar skema, pilih bantuan dengan alasan "di_luar_cakupan".
Contohnya harga tiket, jam buka, jumlah pengunjung, atau situs tertua. Jangan membuang filter agar pertanyaan cocok.
Jika maksudnya ambigu, ada beberapa permintaan, atau nama situs belum disebut, pilih bantuan dengan alasan "perlu_rincian".
PROMPT;

        $endpoint = 'https://generativelanguage.googleapis.com/v1beta/models/'.rawurlencode($model).':generateContent';
        try {
            $response = Http::acceptJson()->withHeaders(['x-goog-api-key' => $key])
                ->connectTimeout(5)->timeout(25)->post($endpoint, [
                    'systemInstruction' => ['parts' => [['text' => $instructions]]],
                    'contents' => [['role' => 'user', 'parts' => [['text' => $message]]]],
                    'tools' => [['functionDeclarations' => $this->functions()]],
                    'toolConfig' => ['functionCallingConfig' => ['mode' => 'ANY']],
                ]);
        } catch (ConnectionException) {
            abort(503, 'Laravel belum dapat terhubung ke Gemini. Cek koneksi internet.');
        }

        if ($response->failed()) {
            $status = $response->status();
            Log::warning('Permintaan ke Gemini gagal.', ['status' => $status]);
            if ($status === 429) {
                abort(429, 'Kuota atau batas permintaan Gemini tercapai. Cek pemakaian di AI Studio.');
            }
            if (in_array($status, [400, 401, 403, 404], true)) {
                abort(502, "Gemini menolak permintaan (HTTP {$status}). Cek API key, akses proyek, dan ID model.");
            }
            abort(503, 'Layanan Gemini sedang tidak tersedia.');
        }

        $parts = $response->json('candidates.0.content.parts') ?? [];
        $calls = collect(is_array($parts) ? $parts : [])->pluck('functionCall')->filter()->values();
        if ($calls->count() !== 1 || !is_array($calls->first())) {
            return ['name' => 'bantuan', 'args' => ['alasan' => 'perlu_rincian']];
        }

        return $calls->first();
    }

    private function functions(): array
    {
        $text = ['type' => 'STRING'];

        return [
            [
                'name' => 'cari_situs',
                'description' => 'Hitung atau tampilkan situs menurut negara, kategori, atau satu tahun penetapan.',
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'mode' => $text + ['enum' => ['jumlah', 'daftar']],
                        'negara' => $text + ['description' => 'Kode ISO dua huruf kapital. Hilangkan jika tidak disebut.'],
                        'kategori' => $text + ['enum' => ['cultural', 'natural', 'mixed']],
                        'tahun' => ['type' => 'INTEGER', 'description' => 'Satu tahun penetapan yang diminta.'],
                    ],
                    'required' => ['mode'],
                ],
            ],
            [
                'name' => 'fakta_situs',
                'description' => 'Ambil satu fakta dari satu situs dengan nama yang disebut pengguna.',
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'nama' => $text + ['description' => 'Nama situs atau bagian namanya yang khas.'],
                        'kolom' => $text + ['enum' => ['tahun', 'negara', 'kategori', 'kriteria', 'deskripsi']],
                    ],
                    'required' => ['nama', 'kolom'],
                ],
            ],
            [
                'name' => 'bantuan',
                'description' => 'Pertanyaannya membutuhkan rincian atau berada di luar kemampuan chatbot.',
                'parameters' => [
                    'type' => 'OBJECT',
                    'properties' => ['alasan' => $text + ['enum' => ['di_luar_cakupan', 'perlu_rincian']]],
                    'required' => ['alasan'],
                ],
            ],
        ];
    }
}