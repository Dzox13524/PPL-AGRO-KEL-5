<?php

namespace App\Http\Controllers;

use App\Services\BackendApi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        $auth = AuthController::resolveAuthFromRequest($request);
        if ($auth['token'] === null) {
            return redirect()->route('login');
        }

        if ($auth['role'] !== 'owner') {
            return redirect()->route('karyawan.tanaman');
        }

        $user = $this->resolveUserFallback($request, $auth['token']);
        $apiError = null;

        try {
            $meResponse = BackendApi::get('/auth/me', [], $request, $auth['token']);
            if ($meResponse->status() === 401) {
                return $this->redirectUnauthorized($request);
            }
            if ($meResponse->successful() && is_array($meResponse->json('data'))) {
                $user = array_merge($user, $meResponse->json('data'));
                if (($user['role'] ?? $auth['role']) !== 'owner') {
                    return redirect()->route('karyawan.tanaman');
                }
            }
        } catch (\Throwable) {
            $apiError = 'Tidak dapat terhubung ke layanan server untuk memuat data terbaru.';
        }

        $overview = [];
        $plants = [];
        $stockSummary = [];
        $stocks = [];
        $diagnosisStats = [];

        if ($apiError === null) {
            try {
                $overviewRes = BackendApi::get('/stocks/planted-overview', [], $request, $auth['token']);
                if ($overviewRes->successful() && is_array($overviewRes->json('data'))) {
                    $overview = $overviewRes->json('data');
                    $plants = $this->filterNonDeletedPlants(is_array($overview['plants'] ?? null) ? $overview['plants'] : []);
                    $stockSummary = is_array($overview['stock_summary'] ?? null) ? $overview['stock_summary'] : [];
                }

                // Jika tidak ada tanaman aktif, muat daftar seluruh tanaman (termasuk dipanen) dan samakan key latest_growth.
                if (count($plants) === 0) {
                    $allPlantsRes = BackendApi::get('/plants', ['per_page' => 20], $request, $auth['token']);
                    if ($allPlantsRes->successful() && is_array($allPlantsRes->json('data'))) {
                        $plants = array_map(static function (array $p): array {
                            if (!isset($p['latest_growth']) && is_array($p['latest_growth_record'] ?? null)) {
                                $p['latest_growth'] = $p['latest_growth_record'];
                            }
                            return $p;
                        }, $this->filterNonDeletedPlants($allPlantsRes->json('data')));
                    }
                }

                $stocksRes = BackendApi::get('/stocks', ['per_page' => 100], $request, $auth['token']);
                if ($stocksRes->successful()) {
                    $stocks = is_array($stocksRes->json('data')) ? $stocksRes->json('data') : [];
                    if (empty($stockSummary) && is_array($stocksRes->json('meta.summary'))) {
                        $stockSummary = $stocksRes->json('meta.summary');
                    }
                }

                $diagRes = BackendApi::get('/diagnosis/stats', [], $request, $auth['token']);
                if ($diagRes->successful() && is_array($diagRes->json('data'))) {
                    $diagnosisStats = $diagRes->json('data');
                }
            } catch (\Throwable) {
                $apiError = 'Sebagian data dasbor gagal dimuat. Silakan muat ulang halaman.';
            }
        }

        $plantDetails = [];
        foreach ($plants as $plant) {
            $plantId = $plant['id'] ?? null;
            if (!is_numeric($plantId)) {
                continue;
            }
            $pid = (int) $plantId;
            $records = [];
            $historyMeta = [];

            if ($apiError === null) {
                try {
                    $histRes = BackendApi::get("/plants/{$pid}/growth-history", [], $request, $auth['token']);
                    if ($histRes->successful()) {
                        $records = is_array($histRes->json('data')) ? $histRes->json('data') : [];
                        $historyMeta = is_array($histRes->json('meta')) ? $histRes->json('meta') : [];
                    }
                } catch (\Throwable) {
                    // Tetap lanjutkan agar data tanaman/kartu lain tetap tampil.
                }
            }

            $plantDetails[$pid] = [
                'records' => $records,
                'meta' => $historyMeta,
                'svg' => $this->buildSvgChartModel($records),
            ];
        }

        $firstPlant = $plants[0] ?? null;
        $firstPlantId = $firstPlant && isset($firstPlant['id']) ? (int) $firstPlant['id'] : null;

        $summaryCards = $this->buildSummaryCards(
            $plants,
            $stocks,
            $stockSummary,
            $diagnosisStats
        );

        return view('admin.dashboard.index', [
            'user' => $user,
            'overview' => $overview,
            'plants' => $plants,
            'plantDetails' => $plantDetails,
            'firstPlant' => $firstPlant,
            'firstPlantId' => $firstPlantId,
            'stocks' => $stocks,
            'stockSummary' => $stockSummary,
            'diagnosisStats' => $diagnosisStats,
            'summaryCards' => $summaryCards,
            'apiError' => $apiError,
        ]);
    }

    private function redirectUnauthorized(Request $request): RedirectResponse
    {
        if ($request->hasSession()) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        $redirect = redirect()->route('login');
        foreach (['hidara_token', 'hidara_role', 'hidara_user'] as $name) {
            $redirect->withCookie(Cookie::forget($name, '/'));
        }

        return $redirect;
    }

    private function resolveUserFallback(Request $request, string $token): array
    {
        $user = [
            'username' => 'owner',
            'nama' => 'Pemilik Mitra',
            'role' => 'owner',
        ];

        $rawCookie = $request->cookie('hidara_user');
        if (is_string($rawCookie) && $rawCookie !== '') {
            $decoded = json_decode($rawCookie, true);
            if (is_array($decoded)) {
                $user = array_merge($user, array_filter($decoded, fn ($v) => $v !== null && $v !== ''));
            }
        }

        $parts = explode('.', $token);
        if (count($parts) === 3) {
            $decoded = base64_decode(strtr($parts[1], '-_', '+/'), true);
            $claims = is_string($decoded) ? json_decode($decoded, true) : null;
            if (is_array($claims)) {
                foreach (['username', 'nama', 'role'] as $field) {
                    if (!empty($claims[$field]) && is_string($claims[$field])) {
                        $user[$field] = $claims[$field];
                    }
                }
            }
        }

        return $user;
    }

    private function extractLubangCount(?string $keterangan): int
    {
        if (!is_string($keterangan) || $keterangan === '') {
            return 0;
        }

        if (preg_match('/(\d+)\s*lubang/i', $keterangan, $matches)) {
            return (int) $matches[1];
        }

        return 0;
    }

    private function formatQty(float $value): string
    {
        $formatted = number_format($value, 2, ',', '.');
        return rtrim(rtrim($formatted, '0'), ',');
    }

    private function buildSvgChartModel(array $records): array
    {
        $points = [];
        $allVals = [1.0];
        foreach ($records as $rec) {
            if (!isset($rec['tinggi_cm']) || !is_numeric($rec['tinggi_cm'])) {
                continue;
            }
            $fVal = (float) $rec['tinggi_cm'];
            $idealVal = isset($rec['ideal_height_cm']) && is_numeric($rec['ideal_height_cm'])
                ? (float) $rec['ideal_height_cm']
                : null;
            $allVals[] = $fVal;
            if ($idealVal !== null) {
                $allVals[] = $idealVal;
            }
            $points[] = [
                'label' => 'Hari ' . ($rec['umur_tanaman'] ?? 0),
                'actual' => $fVal,
                'ideal' => $idealVal,
            ];
        }

        $maxVal = max($allVals);
        $step = $maxVal <= 8 ? 2 : 5;
        $maxY = max($step * 4, (int) (ceil($maxVal / $step) * $step));
        $yTicks = [
            ['y' => 30, 'label' => (string) $maxY],
            ['y' => 70, 'label' => (string) round($maxY * 0.75)],
            ['y' => 110, 'label' => (string) round($maxY * 0.5)],
            ['y' => 150, 'label' => (string) round($maxY * 0.25)],
            ['y' => 190, 'label' => '0'],
        ];

        $n = count($points);
        if ($n === 0) {
            return [
                'has_data' => false,
                'y_ticks' => $yTicks,
                'points' => [],
                'line_path' => '',
                'area_path' => '',
                'ideal_path' => '',
            ];
        }

        $xStart = 75.0;
        $xEnd = 540.0;
        $yTop = 30.0;
        $yBottom = 190.0;

        $plotted = [];
        $idealCoords = [];
        foreach ($points as $idx => $pt) {
            $x = $n === 1 ? ($xStart + $xEnd) / 2.0 : $xStart + ($idx / ($n - 1)) * ($xEnd - $xStart);
            $y = $yBottom - (($pt['actual'] / $maxY) * ($yBottom - $yTop));
            $plotted[] = [
                'x' => round($x, 1),
                'y' => round($y, 1),
                'label' => $pt['label'],
                'actual' => $pt['actual'],
                'is_last' => $idx === $n - 1,
            ];
            if ($pt['ideal'] !== null) {
                $iy = $yBottom - (($pt['ideal'] / $maxY) * ($yBottom - $yTop));
                $idealCoords[] = ['x' => round($x, 1), 'y' => round($iy, 1)];
            }
        }

        $linePath = '';
        foreach ($plotted as $idx => $p) {
            $linePath .= ($idx === 0 ? 'M ' : ' L ') . $p['x'] . ' ' . $p['y'];
        }
        $firstX = $plotted[0]['x'];
        $lastX = $plotted[$n - 1]['x'];
        $areaPath = $linePath . " L {$lastX} 190 L {$firstX} 190 Z";

        $idealPath = '';
        foreach ($idealCoords as $idx => $ip) {
            $idealPath .= ($idx === 0 ? 'M ' : ' L ') . $ip['x'] . ' ' . $ip['y'];
        }

        return [
            'has_data' => true,
            'y_ticks' => $yTicks,
            'points' => $plotted,
            'line_path' => $linePath,
            'area_path' => $areaPath,
            'ideal_path' => $idealPath,
        ];
    }

    private function resolvePlantLabel(array $plant): string
    {
        $nama = trim((string) ($plant['nama'] ?? ''));
        if ($nama !== '') {
            return $nama;
        }
        $kode = trim((string) ($plant['kode_tanaman'] ?? ''));
        if ($kode !== '' && stripos($kode, 'demo') === false) {
            return $kode;
        }

        return 'Tanaman';
    }

    private function buildSummaryCards(
        array $plants,
        array $stocks,
        array $stockSummary,
        array $diagnosisStats
    ): array {
        $totalBatches = count($plants);
        $totalLubang = 0;
        $nearestDays = null;
        $nearestPlantName = null;
        $readyCount = 0;
        $readyPlantName = null;

        foreach ($plants as $plant) {
            $lubang = $this->extractLubangCount($plant['keterangan'] ?? null);
            $totalLubang += $lubang;

            if (isset($plant['hari_menuju_panen']) && is_numeric($plant['hari_menuju_panen'])) {
                $days = (int) $plant['hari_menuju_panen'];
                $plantName = $this->resolvePlantLabel($plant);
                if ($days <= 0) {
                    $readyCount++;
                    if ($readyPlantName === null) {
                        $readyPlantName = $plantName;
                    }
                } elseif ($nearestDays === null || $days < $nearestDays) {
                    $nearestDays = $days;
                    $nearestPlantName = $plantName;
                }
            }
        }

        // Card 1: Panen Terdekat
        if ($readyCount > 0) {
            $harvestValue = (string) $readyCount;
            $harvestUnit = 'Batch';
            $harvestSub1 = $readyCount === 1 && $readyPlantName !== null
                ? "Siap Panen ({$readyPlantName})"
                : 'Siap Panen Sekarang';
        } elseif ($nearestDays !== null) {
            $harvestValue = (string) $nearestDays;
            $harvestUnit = 'Hari Lagi';
            $harvestSub1 = $nearestPlantName ?? 'Jadwal Terdekat';
        } else {
            $harvestValue = '-';
            $harvestUnit = '';
            $harvestSub1 = 'Belum Ada Jadwal';
        }

        // Card 2: Tanaman Aktif
        $activeSub2 = $totalBatches > 0 ? 'Terpantau aktif' : 'Belum ada tanaman';

        // Card 3: Ketersediaan Nutrisi & Stok
        $nutrisiItems = array_values(array_filter($stocks, fn ($s) => ($s['jenis'] ?? '') === 'nutrisi'));
        usort($nutrisiItems, function ($a, $b) {
            $aAb = stripos((string) ($a['nama_barang'] ?? ''), 'ab mix') !== false ? 0 : 1;
            $bAb = stripos((string) ($b['nama_barang'] ?? ''), 'ab mix') !== false ? 0 : 1;
            return $aAb <=> $bAb;
        });

        $bibitItems = array_values(array_filter($stocks, fn ($s) => ($s['jenis'] ?? '') === 'bibit'));
        $primaryNutrisi = $nutrisiItems[0] ?? null;
        $secondaryNutrisi = $nutrisiItems[1] ?? null;
        $totalBibitQty = array_sum(array_map(fn ($s) => (float) ($s['jumlah_stok'] ?? 0), $bibitItems));
        $lowStockCount = (int) ($stockSummary['low_stock_items'] ?? 0);

        $nutrientValue = $primaryNutrisi
            ? $this->formatQty((float) ($primaryNutrisi['jumlah_stok'] ?? 0))
            : '0';
        $nutrientUnit = $primaryNutrisi
            ? (($primaryNutrisi['satuan'] ?? 'unit') . ' ' . ($primaryNutrisi['nama_barang'] ?? 'Nutrisi'))
            : 'Item Nutrisi';
        $nutrientSub1 = $lowStockCount > 0 ? "{$lowStockCount} Stok Menipis" : 'Semua Stok Aman';
        $nutrientSub2Parts = [];
        if ($secondaryNutrisi) {
            $secName = explode('(', (string) ($secondaryNutrisi['nama_barang'] ?? 'Nutrisi'))[0];
            $secQty = $this->formatQty((float) ($secondaryNutrisi['jumlah_stok'] ?? 0));
            $nutrientSub2Parts[] = trim($secName) . ': ' . $secQty . ' ' . ($secondaryNutrisi['satuan'] ?? '');
        }
        $nutrientSub2Parts[] = 'Bibit: ' . number_format($totalBibitQty, 0, ',', '.') . ' biji';

        // Card 4: Temuan Diagnosis
        $totalDiag = (int) ($diagnosisStats['total'] ?? 0);
        if ($totalDiag > 0) {
            $healthyDiag = (int) ($diagnosisStats['healthy_count'] ?? ($diagnosisStats['stats_by_label']['Healthy'] ?? 0));
            $issueCount = max(0, $totalDiag - $healthyDiag);
            $diagSub1 = $issueCount > 0
                ? "Dari {$totalDiag} Total Diagnosis"
                : "Semua {$totalDiag} Diagnosis Sehat";
            $diagWarn = $issueCount > 0;
        } else {
            $issueCount = 0;
            $diagSub1 = 'Belum Ada Diagnosis';
            $diagWarn = false;
        }

        return [
            'harvest' => [
                'value' => $harvestValue,
                'unit' => $harvestUnit,
                'sub1' => $harvestSub1,
            ],
            'active' => [
                'value' => $totalLubang > 0 ? number_format($totalLubang, 0, ',', '.') : (string) $totalBatches,
                'unit' => $totalLubang > 0 ? 'Lubang' : 'Batch',
                'sub1' => "{$totalBatches} Batch Aktif",
                'sub2' => $activeSub2,
            ],
            'nutrient' => [
                'value' => $nutrientValue,
                'unit' => $nutrientUnit,
                'sub1' => $nutrientSub1,
                'sub1_warn' => $lowStockCount > 0,
                'sub2' => implode(' • ', $nutrientSub2Parts),
            ],
            'diagnosis' => [
                'value' => (string) $issueCount,
                'unit' => 'Kasus',
                'sub1' => $diagSub1,
                'sub1_warn' => $diagWarn,
            ],
        ];
    }
}
