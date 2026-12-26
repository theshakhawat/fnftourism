<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\VisaApplicant;
use App\Models\VisaApplication;
use App\Models\VisaApplicationDocument;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class VisaApplicationController extends Controller
{
    /**
     * The traveler's visa applications, newest first.
     */
    public function index(Request $request): Response
    {
        $applications = $request->user()->visaApplications()
            ->withCount('documents')
            ->latest()
            ->latest('id')
            ->paginate(10)
            ->through(fn (VisaApplication $application) => [
                'reference' => $application->reference,
                'visa' => $application->visa_name,
                'travelers' => $application->travelers,
                'total' => $application->total_amount,
                'documents_count' => $application->documents_count,
                'status' => $application->status->value,
                'status_label' => $application->status->label(),
                'applied_at' => $application->created_at->format('j M Y'),
            ]);

        return Inertia::render('User/VisaApplications', ['applications' => $applications]);
    }

    /**
     * One application, with its travelers and documents.
     */
    public function show(Request $request, VisaApplication $visaApplication): Response
    {
        $this->ensureOwnedBy($request, $visaApplication);
        $visaApplication->load(['applicants.documents', 'visa']);

        return Inertia::render('User/VisaApplicationDetails', [
            'application' => [
                'reference' => $visaApplication->reference,
                'visa' => $visaApplication->visa_name,
                'visa_url' => $visaApplication->visa?->is_published ? route('visas.show', $visaApplication->visa, absolute: false) : null,
                'travelers' => $visaApplication->travelers,
                'unit_price' => $visaApplication->unit_price,
                'total' => $visaApplication->total_amount,
                'travel_date' => $visaApplication->travel_date?->format('l, j F Y'),
                'message' => $visaApplication->message,
                'status' => $visaApplication->status->value,
                'status_label' => $visaApplication->status->label(),
                'applied_at' => $visaApplication->created_at->format('j M Y, g:i A'),
            ],
            'applicants' => $visaApplication->applicants
                ->map(fn (VisaApplicant $applicant) => [
                    'position' => $applicant->position,
                    'name' => $applicant->name,
                    'phone' => $applicant->phone,
                    'email' => $applicant->email,
                    'documents' => $applicant->documents
                        ->groupBy('requirement')
                        ->map(fn ($files, string $requirement) => [
                            'title' => $requirement,
                            'files' => $files->map(fn (VisaApplicationDocument $document) => $document->original_name)->values()->all(),
                        ])
                        ->values()
                        ->all(),
                ])
                ->all(),
        ]);
    }

    /**
     * Travelers only see their own applications.
     */
    private function ensureOwnedBy(Request $request, VisaApplication $visaApplication): void
    {
        abort_unless($visaApplication->user_id === $request->user()->id, 404);
    }
}
