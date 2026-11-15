<?php

namespace App\Modules\Triage\Controllers;

use App\Exceptions\AppointmentAlreadyCompletedException;
use App\Exceptions\StorageUnavailableException;
use App\Models\User;
use App\Modules\Triage\DTO\ClinicalAttentionData;
use App\Modules\Triage\Models\Appointment;
use App\Modules\Triage\Models\Cie10;
use App\Modules\Triage\Services\ClinicalAttentionService;
use App\Modules\Triage\Support\ClinicalAttentionRules;
use App\Services\ClinicalReportStorage;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class DoctorController extends Controller
{
    public function index(Request $request)
    {
        $fecha = $request->input('fecha', Carbon::today()->toDateString());

        $appointments = Appointment::with(['user', 'doctor', 'vitalSigns'])
            ->whereDate('appointment_date', $fecha)
            ->orderBy('appointment_date')
            ->paginate(10)
            ->withQueryString();

        return view('triage.doctor.index', compact('fecha', 'appointments'));
    }

    public function history($user_id)
    {
        $patient = User::findOrFail($user_id);

        $appointments = Appointment::with(['doctor', 'vitalSigns', 'prescriptions', 'diagnoses'])
            ->where('user_id', $user_id)
            ->orderBy('appointment_date', 'desc')
            ->get();

        return view('triage.patients.history', compact('patient', 'appointments'));
    }

    public function attend(Appointment $appointment)
    {
        if ($appointment->status === 'completed') {
            return redirect()
                ->route('triage.doctor.index')
                ->with('success', 'Esta cita ya fue completada.');
        }

        $appointment->load(['user', 'doctor', 'vitalSigns']);

        return view('triage.doctor.attend', compact('appointment'));
    }

    public function store(Request $request, Appointment $appointment)
    {
        if ($appointment->status === 'completed') {
            abort(409, 'Esta cita ya fue completada y no puede modificarse.');
        }

        $validated = $request->validate(
            ClinicalAttentionRules::rules(),
            ClinicalAttentionRules::messages(),
        );

        try {
            $appointment = app(ClinicalAttentionService::class)->complete(
                $appointment,
                ClinicalAttentionData::fromArray($validated),
            );
        } catch (AppointmentAlreadyCompletedException) {
            abort(409, 'Esta cita ya fue completada y no puede modificarse.');
        }

        try {
            $appointment->refresh()->loadMissing(['user', 'doctor', 'vitalSigns', 'prescriptions', 'diagnoses']);
            $pdfContent = Pdf::loadView('triage.pdf.formulario002', compact('appointment'))->output();

            $storage = app(ClinicalReportStorage::class);
            $path = $storage->path($appointment);

            $storage->put($path, $pdfContent);

            $appointment->update(['report_path' => $path]);
        } catch (StorageUnavailableException $e) {
            Log::error("SFTP upload failed for appointment {$appointment->id}: ".$e->getMessage());
        } catch (\Throwable $e) {
            Log::error("PDF generation or SFTP upload failed for appointment {$appointment->id}: ".$e->getMessage());
        }

        return redirect()->route('triage.doctor.index')
            ->with('success', '¡Consulta guardada exitosamente! La cita ha sido finalizada.');
    }

    public function searchCie10(Request $request)
    {
        $request->validate([
            'q' => 'required|string|min:2',
        ]);

        $query = $request->input('q');

        $results = Cie10::where(function ($q) use ($query) {
            $q->where('description', 'LIKE', "%{$query}%")
                ->orWhere('code', 'LIKE', "%{$query}%");
        })
            ->limit(10)
            ->get(['code', 'description']);

        return response()->json($results);
    }

    public function searchMedications(Request $request)
    {
        $validated = $request->validate([
            'q' => 'required|string|min:2',
        ]);

        $query = $validated['q'];

        $medications = DB::table('triage_medications')
            ->where(function ($q) use ($query) {
                $q->where('generic_name', 'LIKE', "%{$query}%")
                    ->orWhere('concentration', 'LIKE', "%{$query}%")
                    ->orWhere('form', 'LIKE', "%{$query}%");
            })
            ->orderBy('generic_name')
            ->limit(10)
            ->get(['id', 'generic_name', 'concentration', 'form', 'route', 'controlled'])
            ->map(fn ($medication) => [
                'id' => $medication->id,
                'generic_name' => $medication->generic_name,
                'concentration' => $medication->concentration,
                'form' => $medication->form,
                'route' => $medication->route,
                'controlled' => (bool) $medication->controlled,
                'controlled_warning' => (bool) $medication->controlled,
            ]);

        return response()->json($medications);
    }

    public function pdf(Appointment $appointment)
    {
        $appointment->load(['user', 'doctor', 'vitalSigns', 'prescriptions', 'diagnoses']);

        $pdf = Pdf::loadView('triage.pdf.formulario002', compact('appointment'));

        return $pdf->download('formulario002.pdf');
    }
}
