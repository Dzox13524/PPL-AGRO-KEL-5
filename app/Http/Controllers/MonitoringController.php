<?php

namespace App\Http\Controllers;

use App\Services\BackendApi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\View\View;

class MonitoringController extends Controller
{
    private const ACTIVE_STATUSES = ['pembibitan', 'pertumbuhan', 'siap_panen'];

    public function index(Request $request): View|RedirectResponse
    {
        $auth = AuthController::resolveAuthFromRequest($request);
        if ($auth['token'] === null) {
            return redirect()->route('login');
        }

        $plants = [];
        $diagnosisStats = [];
        $apiError = null;

        try {
            $plantsRes = BackendApi::get('/plants', ['per_page' => 100], $request, $auth['token']);
            if ($plantsRes->status() === 401) {
                return $this->redirectUnauthorized($request);
            }
            if ($plantsRes->successful() && is_array($plantsRes->json('data'))) {
                $plants = $this->filterNonDeletedPlants($plantsRes->json('data'));
            } else {
                $apiError = $plantsRes->json('message') ?? 'Gagal memuat data tanaman. Silakan coba lagi.';
            }

            $diagRes = BackendApi::get('/diagnosis/stats', [], $request, $auth['token']);
            if ($diagRes->successful() && is_array($diagRes->json('data'))) {
                $diagnosisStats = $diagRes->json('data');
            }
        } catch (\Throwable) {
            $apiError = 'Tidak dapat terhubung ke layanan server. Silakan coba lagi.';
        }

        $plantCharts = [];
        $growthLogs = [];

        foreach ($plants as $plant) {
            $pid = $plant['id'] ?? null;
            if (!is_numeric($pid)) {
                continue;
            }
            $plantId = (int) $pid;
            $records = [];
            $historyMeta = [];

            if ($apiError === null) {
                try {
                    $histRes = BackendApi::get("/plants/{$plantId}/growth-history", [], $request, $auth['token']);
                    if ($histRes->successful()) {
                        $records = is_array($histRes->json('data')) ? $histRes->json('data') : [];
                        $historyMeta = is_array($histRes->json('meta')) ? $histRes->json('meta') : [];
                    }
                } catch (\Throwable) {
                    // Lanjutkan memuat tanaman lain.
                }
            }

            $plantCharts[$plantId] = [
                'records' => $records,
                'meta' => $historyMeta,
                'svg' => $this->buildSvgModel($records),
            ];

            foreach ($records as $rec) {
                $growthLogs[] = array_merge($rec, [
                    'kode_tanaman' => $plant['kode_tanaman'] ?? '-',
                    'nama_tanaman' => $plant['nama'] ?? 'Selada',
                    'varietas' => $plant['varietas'] ?? '-',
                    'plant_status' => $plant['status'] ?? 'pertumbuhan',
                    'keterangan_tanaman' => $plant['keterangan'] ?? '-',
                ]);
            }
        }

        usort($growthLogs, function ($a, $b) {
            $cmp = strcmp((string) ($b['tanggal_pengamatan'] ?? ''), (string) ($a['tanggal_pengamatan'] ?? ''));
            return $cmp !== 0 ? $cmp : ((int) ($b['id'] ?? 0) <=> (int) ($a['id'] ?? 0));
        });

        $metrics = $this->computeSummary($plants, $growthLogs, $diagnosisStats);
        $firstPlant = $metrics['active_plants'][0] ?? ($plants[0] ?? null);
        $firstPlantId = $firstPlant && isset($firstPlant['id']) ? (int) $firstPlant['id'] : null;

        return view('karyawan.monitoring.index', [
            'plants' => $plants,
            'plantCharts' => $plantCharts,
            'growthLogs' => $growthLogs,
            'firstPlant' => $firstPlant,
            'firstPlantId' => $firstPlantId,
            'metrics' => $metrics,
            'diagnosisStats' => $diagnosisStats,
            'apiError' => $apiError,
        ]);
    }

    private function buildSvgModel(array $records): array
    {
        $points = [];
        $allVals = [4.0];

        foreach ($records as $rec) {
            if (!isset($rec['tinggi_cm']) || !is_numeric($rec['tinggi_cm'])) {
                continue;
            }
            $hVal = (float) $rec['tinggi_cm'];
            $idealVal = isset($rec['ideal_height_cm']) && is_numeric($rec['ideal_height_cm']) ? (float) $rec['ideal_height_cm'] : null;
            $allVals[] = $hVal;
            if ($idealVal !== null) {
                $allVals[] = $idealVal;
            }
            $points[] = [
                'hst' => (int) ($rec['umur_tanaman'] ?? 0),
                'tinggi_cm' => $hVal,
                'ideal_cm' => $idealVal,
                'berat_gram' => isset($rec['berat_gram']) && is_numeric($rec['berat_gram']) ? (float) $rec['berat_gram'] : null,
            ];
        }

        $maxVal = max($allVals);
        $step = $maxVal <= 8 ? 2 : 5;
        $maxY = max($step * 4, (int) (ceil($maxVal / $step) * $step));
        $yTicks = [
            ['y' => 40, 'label' => $maxY . ' cm'],
            ['y' => 95, 'label' => round($maxY * 0.75) . ' cm'],
            ['y' => 150, 'label' => round($maxY * 0.5) . ' cm'],
            ['y' => 205, 'label' => round($maxY * 0.25) . ' cm'],
            ['y' => 260, 'label' => '0'],
        ];

        $n = count($points);
        if ($n === 0) {
            return ['has_data' => false, 'y_ticks' => $yTicks, 'points' => [], 'actual_path' => '', 'ideal_path' => ''];
        }

        $xStart = 90.0;
        $xEnd = 820.0;
        $yTop = 40.0;
        $yBottom = 260.0;
        $coords = [];
        $idealCoords = [];

        foreach ($points as $i => $pt) {
            $x = $n === 1 ? ($xStart + $xEnd) / 2.0 : $xStart + ($i / ($n - 1)) * ($xEnd - $xStart);
            $y = $yBottom - (($pt['tinggi_cm'] / $maxY) * ($yBottom - $yTop));
            $coords[] = [
                'x' => round($x, 1),
                'y' => round($y, 1),
                'label' => 'Hari ' . $pt['hst'],
                'tinggi_cm' => $pt['tinggi_cm'],
                'is_last' => $i === $n - 1,
            ];
            if ($pt['ideal_cm'] !== null) {
                $iy = $yBottom - (($pt['ideal_cm'] / $maxY) * ($yBottom - $yTop));
                $idealCoords[] = ['x' => round($x, 1), 'y' => round($iy, 1)];
            }
        }

        $actualPath = '';
        foreach ($coords as $i => $c) {
            $actualPath .= ($i === 0 ? 'M ' : ' L ') . $c['x'] . ' ' . $c['y'];
        }

        $idealPath = '';
        foreach ($idealCoords as $i => $ic) {
            $idealPath .= ($i === 0 ? 'M ' : ' L ') . $ic['x'] . ' ' . $ic['y'];
        }

        return [
            'has_data' => true,
            'y_ticks' => $yTicks,
            'points' => $coords,
            'actual_path' => $actualPath,
            'ideal_path' => $idealPath,
        ];
    }

    private function computeSummary(array $plants, array $growthLogs, array $diagnosisStats): array
    {
        $activePlants = array_values(array_filter(
            $plants,
            fn ($p) => in_array((string) ($p['status'] ?? ''), self::ACTIVE_STATUSES, true)
        ));

        $totalLubang = 0;
        $estGrams = 0.0;
        $minDays = null;
        $nearest = null;
        $readyCount = 0;
        $optimalWater = 0;
        $measuredWater = 0;

        foreach ($activePlants as $p) {
            $lubang = 0;
            if (preg_match('/(\d+)\s*lubang/i', (string) ($p['keterangan'] ?? ''), $m)) {
                $lubang = (int) $m[1];
                $totalLubang += $lubang;
            }
            $latest = is_array($p['latest_growth_record'] ?? null) ? $p['latest_growth_record'] : null;
            $berat = $latest && is_numeric($latest['berat_gram'] ?? null) ? (float) $latest['berat_gram'] : 0.0;
            $mult = $lubang > 0 ? $lubang : 1;
            $estGrams += max($berat, 170.0) * $mult;

            if (is_numeric($p['hari_menuju_panen'] ?? null)) {
                $d = (int) $p['hari_menuju_panen'];
                if ($d <= 0) {
                    $readyCount++;
                }
                if ($minDays === null || $d < $minDays) {
                    $minDays = $d;
                    $nearest = $p;
                }
            }

            if ($latest) {
                $ph = is_numeric($latest['ph_air'] ?? null) ? (float) $latest['ph_air'] : null;
                $ec = is_numeric($latest['ec'] ?? null) ? (float) $latest['ec'] : null;
                if ($ph !== null || $ec !== null) {
                    $measuredWater++;
                    if (($ph === null || ($ph >= 5.5 && $ph <= 6.5)) && ($ec === null || ($ec >= 0.8 && $ec <= 1.8))) {
                        $optimalWater++;
                    }
                }
            }
        }

        $totalDiag = (int) ($diagnosisStats['total'] ?? 0);
        if ($totalDiag > 0) {
            $healthy = (int) ($diagnosisStats['healthy_count'] ?? ($diagnosisStats['stats_by_label']['Healthy'] ?? 0));
            $healthPct = isset($diagnosisStats['health_percentage'])
                ? (float) $diagnosisStats['health_percentage']
                : round(($healthy / $totalDiag) * 100, 1);
            $healthSub1 = $healthPct >= 80 ? 'Kondisi Prima' : 'Perlu Penanganan';
        } elseif ($measuredWater > 0) {
            $healthPct = round(($optimalWater / $measuredWater) * 100, 1);
            $healthSub1 = $optimalWater === $measuredWater ? 'Kualitas Air Optimal' : 'Perlu Cek Air';
        } else {
            $healthPct = 0.0;
            $healthSub1 = 'Belum Ada Data';
        }

        $estKg = $estGrams / 1000.0;

        $nearestName = 'Belum ada tanaman';
        if ($nearest) {
            $namaNear = trim((string) ($nearest['nama'] ?? ''));
            $kodeNear = trim((string) ($nearest['kode_tanaman'] ?? ''));
            if ($namaNear !== '') {
                $nearestName = $namaNear;
            } elseif ($kodeNear !== '' && stripos($kodeNear, 'demo') === false) {
                $nearestName = $kodeNear;
            } else {
                $nearestName = 'Tanaman';
            }
        }

        return [
            'active_count' => count($activePlants),
            'batch_sub1' => $readyCount > 0 ? "{$readyCount} Batch Siap Panen" : ($minDays !== null ? "Panen {$minDays} Hari Lagi" : 'Belum Ada Jadwal'),
            'populasi_value' => $totalLubang > 0 ? number_format($totalLubang, 0, ',', '.') : (string) count($activePlants),
            'populasi_unit' => $totalLubang > 0 ? 'Lubang' : 'Batch',
            'populasi_sub1' => count($activePlants) . ' Batch Aktif',
            'panen_value' => $estKg >= 1000 ? number_format($estKg / 1000.0, 2, '.', '') : number_format($estKg, 1, '.', ''),
            'panen_unit' => $estKg >= 1000 ? 'Ton' : 'kg',
            'panen_sub1' => $nearestName,
            'health_value' => number_format($healthPct, 1, '.', ''),
            'health_sub1' => $healthSub1,
            'active_plants' => $activePlants,
        ];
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
}

