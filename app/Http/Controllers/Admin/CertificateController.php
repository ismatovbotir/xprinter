<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\CompanyCertificate;
use App\Notifications\XprinterStatusChanged;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Xprinter certificates of a dealer. Only the super admin gives them. */
class CertificateController extends Controller
{
    public function store(Request $request, Company $company): RedirectResponse
    {
        abort_unless($company->isApproved(), 404);

        $data = $request->validateWithBag('certificate', [
            'title' => ['required', 'string', 'max:200'],
            'number' => ['nullable', 'string', 'max:100'],
            'valid_until' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:today'],
            'file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:10240'],
        ], [], ['title' => 'nomi', 'number' => 'raqami', 'valid_until' => 'amal qilish muddati', 'file' => 'fayl']);

        $file = $request->file('file');
        $certificate = $company->certificates()->create([
            'user_id' => $request->user()->id,
            'file' => $file->store('certificates', 'local'),   // not public: the dealer and the admin open it
            'file_name' => mb_substr($file->getClientOriginalName(), -200),
        ] + $data);
        Notification::send($company->users()->where('role', 'owner')->get(), new XprinterStatusChanged($company, $certificate));

        return redirect()->to(route('admin.companies.show', $company).'#certificates')->with('success', 'Sertifikat biriktirildi');
    }

    public function file(Company $company, int $certificate): StreamedResponse
    {
        return $this->find($company, $certificate)->download();
    }

    public function destroy(Company $company, int $certificate): RedirectResponse
    {
        $certificate = $this->find($company, $certificate);
        $certificate->delete();
        Storage::disk('local')->delete($certificate->file);

        return redirect()->to(route('admin.companies.show', $company).'#certificates')->with('success', "Sertifikat o'chirildi");
    }

    private function find(Company $company, int $id): CompanyCertificate
    {
        return $company->certificates()->findOrFail($id);
    }
}
