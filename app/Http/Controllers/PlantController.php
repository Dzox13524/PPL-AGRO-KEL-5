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
        $phaseCounts = [
            'pembibitan' => 0,
            'pertumbuhan' => 0,
            'siap_panen' => 0,
        ];
        $nearestDays = null;
        $nearestPlantName = null;
        $readyCount = 0;
        $readyPlantName = null;

        foreach ($activePlants as $p) {
            $lubang = $this->extractLubangCount($p['keterangan'] ?? null);
            $totalLubang += $lubang;

            $status = (string) ($p['status'] ?? '');
            if (array_key_exists($status, $phaseCounts)) {
                $phaseCounts[$status]++;
            }

            if (isset($p['hari_menuju_panen']) && is_numeric($p['hari_menuju_panen'])) {
                $days = (int) $p['hari_menuju_panen'];
                $plantName = $this->resolvePlantLabel($p);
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

        $phaseParts = [];
        if ($phaseCounts['pembibitan'] > 0) {
            $phaseParts[] = "{$phaseCounts['pembibitan']} Pembibitan";
        }
        if ($phaseCounts['pertumbuhan'] > 0) {
            $phaseParts[] = "{$phaseCounts['pertumbuhan']} Pertumbuhan";
        }
        if ($phaseCounts['siap_panen'] > 0) {
            $phaseParts[] = "{$phaseCounts['siap_panen']} Siap Panen";
        }
        $batchSub1 = count($phaseParts) > 0 ? implode(' • ', $phaseParts) : 'Belum ada batch aktif';

        if ($readyCount > 0) {
            $panenValue = (string) $readyCount;
            $panenUnit = 'Batch';
            $panenSub1 = $readyCount === 1 && $readyPlantName !== null
                ? "Siap Panen ({$readyPlantName})"
                : 'Siap Panen Sekarang';
        } elseif ($nearestDays !== null) {
            $panenValue = (string) $nearestDays;
            $panenUnit = 'Hari Lagi';
            $panenSub1 = $nearestPlantName ?? 'Jadwal Terdekat';
        } else {
            $panenValue = '-';
            $panenUnit = '';
            $panenSub1 = 'Belum Ada Jadwal';
        }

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
            'active_count' => count($activePlants),
            'finished_count' => count($finishedPlants),
            'batch_sub1' => $batchSub1,
            'populasi_value' => $totalLubang > 0 ? number_format($totalLubang, 0, ',', '.') : (string) count($activePlants),
            'populasi_unit' => $totalLubang > 0 ? 'Lubang' : 'Batch',
            'populasi_sub1' => count($activePlants) . ' Batch Aktif',
            'panen_value' => $panenValue,
            'panen_unit' => $panenUnit,
            'panen_sub1' => $panenSub1,
            'diag_value' => (string) $issueCount,
            'diag_unit' => 'Kasus',
            'diag_sub1' => $diagSub1,
            'diag_warn' => $diagWarn,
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
