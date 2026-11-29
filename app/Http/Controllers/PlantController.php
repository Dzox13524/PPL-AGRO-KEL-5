<?php

namespace App\Http\Controllers;

use App\Services\BackendApi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\View\View;

class PlantController extends Controller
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

        $metrics = $this->computeMetrics($plants, $diagnosisStats);

        return view('karyawan.tanaman.index', [
            'plants' => $plants,
            'diagnosisStats' => $diagnosisStats,
            'metrics' => $metrics,
            'apiError' => $apiError,
        ]);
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

    private function computeMetrics(array $plants, array $diagnosisStats): array
    {
        $activePlants = array_values(array_filter(
            $plants,
            fn ($p) => in_array((string) ($p['status'] ?? ''), self::ACTIVE_STATUSES, true)
        ));
        $finishedPlants = array_values(array_filter(
            $plants,
            fn ($p) => !in_array((string) ($p['status'] ?? ''), self::ACTIVE_STATUSES, true)
        ));

        $totalLubang = 0;
        $estimatedTargetGrams = 0.0;
        $actualBiomassGrams = 0.0;
        $nearestPlant = null;
        $minDays = null;
        $readyCount = 0;

        $phVals = [];
        $optimalBatches = 0;
        $measuredBatches = 0;

        foreach ($activePlants as $p) {
            $lubang = $this->extractLubangCount($p['keterangan'] ?? null);
            $totalLubang += $lubang;

            $latest = is_array($p['latest_growth_record'] ?? null) ? $p['latest_growth_record'] : null;
            $berat = $latest && isset($latest['berat_gram']) && is_numeric($latest['berat_gram'])
                ? (float) $latest['berat_gram']
                : 0.0;
            $mult = $lubang > 0 ? $lubang : 1;
            if ($berat > 0) {
                $actualBiomassGrams += $berat * $mult;
            }
            $estimatedTargetGrams += max($berat, 170.0) * $mult;

            if (isset($p['hari_menuju_panen']) && is_numeric($p['hari_menuju_panen'])) {
                $days = (int) $p['hari_menuju_panen'];
                if ($days <= 0) {
                    $readyCount++;
                }
                if ($minDays === null || $days < $minDays) {
                    $minDays = $days;
                    $nearestPlant = $p;
                }
            }

            if ($latest) {
                $ph = isset($latest['ph_air']) && is_numeric($latest['ph_air']) ? (float) $latest['ph_air'] : null;
                $ec = isset($latest['ec']) && is_numeric($latest['ec']) ? (float) $latest['ec'] : null;
                if ($ph !== null) {
                    $phVals[] = $ph;
                }
                if ($ph !== null || $ec !== null) {
                    $measuredBatches++;
                    $phOk = $ph === null || ($ph >= 5.5 && $ph <= 6.5);
                    $ecOk = $ec === null || ($ec >= 0.8 && $ec <= 1.8);
                    if ($phOk && $ecOk) {
                        $optimalBatches++;
                    }
                }
            }
        }

        $estKg = $estimatedTargetGrams / 1000.0;

        if ($readyCount > 0) {
            $batchSub1 = "{$readyCount} Batch Siap Panen";
        } elseif ($minDays !== null) {
            $batchSub1 = "Panen {$minDays} Hari Lagi";
        } else {
            $batchSub1 = 'Belum Ada Jadwal';
        }

        $totalDiag = (int) ($diagnosisStats['total'] ?? 0);
        if ($totalDiag > 0) {
            $healthyDiag = (int) ($diagnosisStats['healthy_count'] ?? ($diagnosisStats['stats_by_label']['Healthy'] ?? 0));
            $healthPct = isset($diagnosisStats['health_percentage'])
                ? (float) $diagnosisStats['health_percentage']
                : round(($healthyDiag / $totalDiag) * 100, 1);
            $healthSub1 = $healthPct >= 80 ? 'Kondisi Prima' : 'Perlu Penanganan';
        } elseif ($measuredBatches > 0) {
            $healthPct = round(($optimalBatches / $measuredBatches) * 100, 1);
            $healthSub1 = $optimalBatches === $measuredBatches ? 'Kualitas Air Optimal' : 'Perlu Cek Air';
        } else {
            $healthPct = 0.0;
            $healthSub1 = 'Belum Ada Pengamatan';
        }

        $nearestLabel = 'Belum ada tanaman';
        if ($nearestPlant) {
            $namaNear = trim((string) ($nearestPlant['nama'] ?? ''));
            $kodeNear = trim((string) ($nearestPlant['kode_tanaman'] ?? ''));
            if ($namaNear !== '') {
                $nearestLabel = $namaNear;
            } elseif ($kodeNear !== '' && stripos($kodeNear, 'demo') === false) {
                $nearestLabel = $kodeNear;
            } else {
                $nearestLabel = 'Tanaman';
            }
        }

        return [
            'active_count' => count($activePlants),
            'finished_count' => count($finishedPlants),
            'batch_sub1' => $batchSub1,
            'populasi_value' => $totalLubang > 0 ? number_format($totalLubang, 0, ',', '.') : (string) count($activePlants),
            'populasi_unit' => $totalLubang > 0 ? 'Lubang' : 'Batch',
            'populasi_sub1' => count($activePlants) . ' Batch Aktif',
            'panen_value' => $estKg >= 1000 ? number_format($estKg / 1000.0, 2, '.', '') : number_format($estKg, 1, '.', ''),
            'panen_unit' => $estKg >= 1000 ? 'Ton' : 'kg',
            'panen_sub1' => $nearestLabel,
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
