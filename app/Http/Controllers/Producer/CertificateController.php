<?php

namespace App\Http\Controllers\Producer;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\CompanyCertificate;
use App\Notifications\ProducerDecision;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Certificates of a dealer, given by the manufacturer's representative. The dealer is known only by its code. */
class CertificateController extends Controller
{
    public function store(Request $request, Company $company): RedirectResponse
    {
        abort_unless($company->isApproved(), 404);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'number' => ['nullable', 'string', 'max:100'],
            'valid_until' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:today'],
            'file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:10240'],
        ], [], __('certificates.fields'));

        $file = $request->file('file');
        $certificate = $company->certificates()->create([
            'user_id' => $request->user()->id,
            'file' => $file->store('certificates', 'local'),   // not public: the producer, the dealer and the admin open it
            'file_name' => mb_substr($file->getClientOriginalName(), -200),
        ] + $data);
        Notification::send($company->users()->where('role', 'owner')->get(), new ProducerDecision($company, $certificate));

        return redirect()->route('producer.partners.show', $company)->with('success', __('certificates.added'));
    }

    public function file(Company $company, CompanyCertificate $certificate): StreamedResponse
    {
        abort_unless($company->isApproved() && $certificate->company_id === $company->id, 404);

        return $certificate->download();
    }

    public function destroy(Company $company, CompanyCertificate $certificate): RedirectResponse
    {
        abort_unless($company->isApproved() && $certificate->company_id === $company->id, 404);

        $certificate->delete();
        Storage::disk('local')->delete($certificate->file);

        return redirect()->route('producer.partners.show', $company)->with('success', __('certificates.removed'));
    }
}
