<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\PartnerTerm;
use App\Models\User;
use App\Notifications\PartnerTermsPublished;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PartnerTermController extends Controller
{
    private const LANGS = ['uz', 'ru', 'en'];

    public function index(): View
    {
        $terms = PartnerTerm::withCount('agreements')->latest('id')->get();
        $current = PartnerTerm::current();
        $approved = Company::where('status', 'approved')->count();
        $pendingCompanies = $current
            ? Company::where('status', 'approved')->whereDoesntHave('agreements', fn ($q) => $q->where('partner_term_id', $current->id))->get()
            : collect();

        return view('admin.terms.index', compact('terms', 'current', 'approved', 'pendingCompanies'));
    }

    public function create(): View
    {
        // Start from the latest version so the admin edits instead of retyping.
        $source = PartnerTerm::with('translations')->latest('id')->first();

        return view('admin.terms.form', ['term' => null, 'source' => $source, 'suggestedVersion' => $this->nextVersion($source?->version)]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        $term = DB::transaction(function () use ($data) {
            $term = PartnerTerm::create(['version' => $data['version'], 'changes' => $data['changes'] ?? null, 'status' => 'draft']);
            $this->saveTranslations($term, $data);

            return $term;
        });

        return redirect()->route('admin.terms.edit', $term)->with('success', "Qoralama v{$term->version} saqlandi");
    }

    public function edit(PartnerTerm $term): View
    {
        $term->load('translations');

        return view('admin.terms.form', ['term' => $term, 'source' => $term, 'suggestedVersion' => $term->version]);
    }

    public function update(Request $request, PartnerTerm $term): RedirectResponse
    {
        abort_if($term->isPublished(), 403, "E'lon qilingan versiyani o'zgartirib bo'lmaydi. Yangi versiya yarating.");

        $data = $this->validated($request, $term);

        DB::transaction(function () use ($term, $data) {
            $term->update(['version' => $data['version'], 'changes' => $data['changes'] ?? null]);
            $this->saveTranslations($term, $data);
        });

        return redirect()->route('admin.terms.edit', $term)->with('success', 'Qoralama saqlandi');
    }

    public function publish(PartnerTerm $term): RedirectResponse
    {
        abort_if($term->isPublished(), 422);
        abort_if($term->translations()->count() < count(self::LANGS), 422, 'Uchala tildagi matn kerak.');

        $term->publish();

        $owners = User::where('role', 'owner')
            ->whereHas('company', fn ($q) => $q->where('status', 'approved'))
            ->get();
        Notification::send($owners, new PartnerTermsPublished($term));

        return redirect()->route('admin.terms.index')
            ->with('success', "v{$term->version} e'lon qilindi. {$owners->count()} ta kompaniya egasiga xabar yuborildi.");
    }

    public function destroy(PartnerTerm $term): RedirectResponse
    {
        abort_if($term->isPublished(), 403, "E'lon qilingan versiya — yuridik yozuv, o'chirilmaydi.");

        $term->delete();

        return redirect()->route('admin.terms.index')->with('success', "Qoralama o'chirildi");
    }

    private function validated(Request $request, ?PartnerTerm $term = null): array
    {
        $rules = [
            'version' => ['required', 'string', 'max:20', 'regex:/^[0-9A-Za-z.\-]+$/', Rule::unique('partner_terms', 'version')->ignore($term?->id)],
            'changes' => ['nullable', 'string', 'max:1000'],
        ];
        foreach (self::LANGS as $lang) {
            $rules["title_$lang"] = ['required', 'string', 'max:255'];
            $rules["body_$lang"] = ['required', 'string', 'max:100000'];
        }

        return $request->validate($rules);
    }

    private function saveTranslations(PartnerTerm $term, array $data): void
    {
        foreach (self::LANGS as $lang) {
            $term->translations()->updateOrCreate(['lang' => $lang], [
                'title' => $data["title_$lang"],
                'body' => $data["body_$lang"],
            ]);
        }
    }

    private function nextVersion(?string $version): string
    {
        if (! $version || ! preg_match('/^(\d+)\.(\d+)$/', $version, $m)) {
            return $version ? $version.'-2' : '1.0';
        }

        return $m[1].'.'.($m[2] + 1);
    }
}
