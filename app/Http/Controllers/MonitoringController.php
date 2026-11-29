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

        $metrics = $this->computeSummary($plants, $growthLogs, $plantCharts);
        $firstPlant = $metrics['active_plants'][0] ?? ($plants[0] ?? null);
        $firstPlantId = $firstPlant && isset($firstPlant['id']) ? (int) $firstPlant['id'] : null;

        return view('karyawan.monitoring.index', [
            'plants' => $plants,
            'plantCharts' => $plantCharts,
            'growthLogs' => $growthLogs,
            'firstPlant' => $firstPlant,
            'firstPlantId' => $firstPlantId,
            'metrics' => $metrics,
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

    private function computeSummary(array $plants, array $growthLogs, array $plantCharts = []): array
    {
        $activePlants = array_values(array_filter(
            $plants,
            fn ($p) => in_array((string) ($p['status'] ?? ''), self::ACTIVE_STATUSES, true)
        ));

        $unrecordedCount = 0;
        $phVals = [];
        $ecVals = [];

        foreach ($activePlants as $p) {
            $pid = (int) ($p['id'] ?? 0);
            $chartRecords = $plantCharts[$pid]['records'] ?? [];
            $latest = count($chartRecords) > 0
                ? $chartRecords[count($chartRecords) - 1]
                : (is_array($p['latest_growth_record'] ?? null) ? $p['latest_growth_record'] : null);

            if ($latest === null && count($chartRecords) === 0) {
                $unrecordedCount++;
            }

            if ($latest) {
                $ph = is_numeric($latest['ph_air'] ?? null) ? (float) $latest['ph_air'] : null;
                $ec = is_numeric($latest['ec'] ?? null) ? (float) $latest['ec'] : null;
                if ($ph !== null) {
                    $phVals[] = $ph;
                }
                if ($ec !== null) {
                    $ecVals[] = $ec;
                }
            }
        }

        $activeCount = count($activePlants);
        if ($activeCount === 0) {
            $batchSub1 = 'Belum ada batch aktif';
            $batchWarn = false;
        } elseif ($unrecordedCount > 0) {
            $batchSub1 = "{$unrecordedCount} Batch Belum Dicatat";
            $batchWarn = true;
        } else {
            $batchSub1 = 'Semua Batch Tercatat';
            $batchWarn = false;
        }

        $logsCount = count($growthLogs);
        if ($logsCount > 0 && !empty($growthLogs[0]['tanggal_pengamatan'])) {
            try {
                $logsSub1 = 'Terakhir: ' . \Carbon\Carbon::parse($growthLogs[0]['tanggal_pengamatan'])->format('d M Y, H:i');
            } catch (\Throwable) {
                $logsSub1 = 'Tercatat pada sistem';
            }
        } elseif ($logsCount > 0) {
            $logsSub1 = 'Tercatat pada sistem';
        } else {
            $logsSub1 = 'Belum ada catatan';
        }

        if (count($phVals) > 0) {
            $avgPh = array_sum($phVals) / count($phVals);
            $phValue = number_format($avgPh, 1, '.', '');
            $isPhOk = $avgPh >= 5.5 && $avgPh <= 6.5;
            $phSub1 = $isPhOk ? 'Optimal (5.5–6.5)' : 'Perlu Penyesuaian';
            $phWarn = !$isPhOk;
        } else {
            $phValue = '-';
            $phSub1 = 'Belum ada data pH';
            $phWarn = false;
        }

        if (count($ecVals) > 0) {
            $avgEc = array_sum($ecVals) / count($ecVals);
            $ecValue = number_format($avgEc, 2, '.', '');
            $isEcOk = $avgEc >= 0.8 && $avgEc <= 1.8;
            $ecSub1 = $isEcOk ? 'Optimal (0.8–1.8)' : 'Perlu Cek Nutrisi';
            $ecWarn = !$isEcOk;
        } else {
            $ecValue = '-';
            $ecSub1 = 'Belum ada data EC';
            $ecWarn = false;
        }

        return [
            'active_count' => $activeCount,
            'batch_sub1' => $batchSub1,
            'batch_warn' => $batchWarn,
            'logs_count' => $logsCount,
            'logs_sub1' => $logsSub1,
            'ph_value' => $phValue,
            'ph_sub1' => $phSub1,
            'ph_warn' => $phWarn,
            'ec_value' => $ecValue,
            'ec_sub1' => $ecSub1,
            'ec_warn' => $ecWarn,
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

