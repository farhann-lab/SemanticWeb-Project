<?php

namespace App\Services;

use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class HeritageChatService
{
    private const CLARIFY = 'Coba kirim satu pertanyaan lengkap dengan nama negara atau situs, misalnya “Kapan Borobudur ditetapkan?”';
    private const CATEGORIES = ['natural' => 'alam', 'cultural' => 'budaya', 'mixed' => 'campuran'];

    public function __construct(
        private SearchService $search,
        private HeritageService $heritage,
        private FilterService $filters,
    ) {}

    public function answer(array $call): array
    {
        $args = $call['args'] ?? [];
        if (!is_array($args)) {
            return ['answer' => self::CLARIFY];
        }

        return match ($call['name'] ?? '') {
            'cari_situs' => $this->searchSites($args),
            'fakta_situs' => $this->siteFact($args),
            'bantuan' => ['answer' => ($args['alasan'] ?? '') === 'di_luar_cakupan'
                ? 'Informasi itu belum tersedia lewat chatbot ini. Aku bisa mencari jumlah, daftar, negara, kategori, kriteria, deskripsi, atau tahun penetapan situs.'
                : self::CLARIFY],
            default => ['answer' => self::CLARIFY],
        };
    }

    private function searchSites(array $args): array
    {
        $rules = [
            'mode' => 'required|string|in:jumlah,daftar',
            'negara' => ['sometimes', 'required', 'string', 'regex:/^[A-Z]{2}$/D'],
            'kategori' => 'sometimes|required|string|in:cultural,natural,mixed',
            'tahun' => 'sometimes|required|integer|between:1,2100',
        ];
        if (array_diff_key($args, $rules) || Validator::make($args, $rules)->fails()) {
            return ['answer' => self::CLARIFY];
        }

        $filters = [];
        $scope = '';
        if (isset($args['kategori'])) {
            $filters['category'] = $args['kategori'];
            $scope .= ' '.self::CATEGORIES[$args['kategori']];
        }
        if (isset($args['negara'])) {
            $country = collect($this->filters->all()['countries'])->firstWhere('value', $args['negara']);
            if (!$country) {
                return ['answer' => 'Negara tersebut belum ditemukan di pilihan negara pada dataset.'];
            }
            $filters['country'] = $args['negara'];
            $scope .= ' di '.$country['label'];
        }
        if (isset($args['tahun'])) {
            $filters['year_min'] = $filters['year_max'] = (int) $args['tahun'];
            $scope .= ' yang ditetapkan pada '.$args['tahun'];
        }

        $list = $args['mode'] === 'daftar';
        $result = $this->search->search($filters + ['limit' => $list ? 5 : 1, 'sort' => 'name_asc']);
        $total = $result['total'];
        $answer = "Ada {$total} situs{$scope} dalam dataset.";
        if ($list && $total > 0) {
            $names = array_column($result['data'], 'name');
            $answer .= "\n".($total > count($names) ? 'Lima hasil pertama' : 'Daftar situs')."\n• ".implode("\n• ", $names);
        }

        return [
            'answer' => $answer,
            'source' => ['label' => 'Lihat hasil pencarian', 'url' => route('explore', $filters + ['sort' => 'name_asc'], false)],
        ];
    }

    private function siteFact(array $args): array
    {
        $rules = [
            'nama' => 'required|string|max:180',
            'kolom' => 'required|string|in:tahun,negara,kategori,kriteria,deskripsi',
        ];
        if (array_diff_key($args, $rules) || Validator::make($args, $rules)->fails()) {
            return ['answer' => self::CLARIFY];
        }

        $key = $this->nameKey($args['nama']);
        if ($key === '') {
            return ['answer' => self::CLARIFY];
        }

        $matches = [];
        $exact = [];
        foreach ($this->heritage->getAll() as $site) {
            $siteKey = $this->nameKey($site['name']);
            if ($siteKey === $key) {
                $exact[$site['id']] = $site;
            } elseif (str_contains(" {$siteKey} ", " {$key} ")) {
                $matches[$site['id']] = $site;
            }
        }
        $matches = array_values($exact ?: $matches);
        if (!$matches) {
            return ['answer' => 'Nama situs tersebut belum ditemukan. Coba bagian namanya, misalnya “Borobudur”.'];
        }
        if (count($matches) > 1) {
            $names = array_map(fn ($s) => $this->clean($s['name']), array_slice($matches, 0, 5));
            return ['answer' => "Ada beberapa situs yang cocok. Kirim ulang pertanyaan dengan nama lengkap salah satunya.\n• ".implode("\n• ", $names)];
        }

        $site = $this->heritage->getById($matches[0]['id']);
        if (!$site) {
            return ['answer' => 'Detail situs tersebut belum tersedia di dataset.'];
        }

        [$title, $value] = match ($args['kolom']) {
            'tahun' => ['Tahun penetapan', $site['inscriptionYear']],
            'negara' => ['Negara', $site['country']],
            'kategori' => ['Kategori', $site['category']],
            'kriteria' => ['Kriteria', implode(', ', $site['criteria'])],
            'deskripsi' => ['Deskripsi', $site['description']],
        };
        $value = $this->clean((string) $value);
        $name = $this->clean($site['name']);

        $answer = $value === '' ? "{$title} untuk {$name} belum tercantum di dataset." : match ($args['kolom']) {
            'tahun' => "{$name} ditetapkan sebagai Situs Warisan Dunia pada {$value}.",
            'negara' => "{$name} berada di {$value}.",
            'kategori' => "{$name} termasuk dalam kategori {$value}.",
            'kriteria' => "Kriteria untuk {$name} adalah {$value}.",
            'deskripsi' => $name."\n".Str::limit($value, 700),
        };

        return [
            'answer' => $answer,
            'source' => ['label' => 'Lihat detail situs', 'url' => route('heritage.show', ['id' => $site['id']], false)],
        ];
    }

    private function clean(string $text): string
    {
        return Str::squish(strip_tags(html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8')));
    }

    private function nameKey(string $name): string
    {
        $name = $this->clean($name);
        $ascii = trim(Str::ascii($name));
        return Str::squish(preg_replace('/[^\p{L}\p{N}]+/u', ' ', Str::lower($ascii !== '' ? $ascii : $name)));
    }
}