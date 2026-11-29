<?php

namespace App\Http\Controllers;

use App\Services\BackendApi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\View\View;

class DiagnosisController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        $auth = AuthController::resolveAuthFromRequest($request);
        if ($auth['token'] === null) {
            return redirect()->route('login');
        }

        $plants = [];
        $activePlants = [];
        $diagnoses = [];
        $apiError = null;

        try {
            $plantsRes = BackendApi::get('/plants', ['per_page' => 100, 'brief' => 'true'], $request, $auth['token']);
            if ($plantsRes->status() === 401) {
                return $this->redirectUnauthorized($request);
            }
            if ($plantsRes->successful() && is_array($plantsRes->json('data'))) {
                $plants = $this->filterNonDeletedPlants($plantsRes->json('data'));
                $activePlants = $this->filterActivePlants($plants);
            } else {
                $activePlants = [];
                $apiError = $plantsRes->json('message') ?? 'Gagal memuat data tanaman. Silakan coba lagi.';
            }

            $histRes = BackendApi::get('/diagnosis/history', ['per_page' => 100], $request, $auth['token']);
            if ($histRes->status() === 401) {
                return $this->redirectUnauthorized($request);
            }
            if ($histRes->successful()) {
                $diagnoses = is_array($histRes->json('data')) ? $histRes->json('data') : [];
            }
        } catch (\Throwable) {
            $apiError = 'Tidak dapat terhubung ke layanan server. Silakan coba lagi.';
        }

        return view('karyawan.diagnosis.index', [
            'plants' => $plants,
            'activePlants' => $activePlants,
            'diagnoses' => $diagnoses,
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
}
