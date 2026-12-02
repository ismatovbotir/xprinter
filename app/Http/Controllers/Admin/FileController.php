<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\File;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class FileController extends Controller
{
    /**
     * Files served from the public disk. Never html/svg/php/js: anything there is reachable at /storage
     * on the main origin. Stored under a random name with this validated extension (not a guessed one).
     */
    public const EXTENSIONS = [
        'exe', 'msi', 'zip', 'rar', '7z', 'gz', 'tar', 'cab', 'pdf', 'txt', 'bin', 'hex', 'img', 'dmg',
        'pkg', 'apk', 'deb', 'rpm', 'inf', 'doc', 'docx', 'xls', 'xlsx', 'csv',
    ];

    private function storeUpload(\Illuminate\Http\UploadedFile $upload): array
    {
        $ext = strtolower($upload->getClientOriginalExtension());

        return [
            'file_path' => $upload->storeAs('downloads', \Illuminate\Support\Str::random(40) . '.' . $ext, 'public'),
            'file_name' => basename($upload->getClientOriginalName()),
            'file_size' => $upload->getSize(),
            'file_type' => $ext,
        ];
    }

    public function index(): View
    {
        $files = File::latest()->paginate(20);
        return view('admin.files.index', compact('files'));
    }

    public function create(): View
    {
        return view('admin.files.form');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name'        => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'version'     => ['nullable', 'string', 'max:50'],
            'os'          => ['nullable', 'array'],
            'os.*'        => [\Illuminate\Validation\Rule::in(array_keys(File::OS))],
            'file'        => ['required', 'file', 'max:51200', 'extensions:' . implode(',', self::EXTENSIONS)],
        ]);

        $data['os'] = array_values($data['os'] ?? []);

        if ($request->hasFile('file')) {
            $data = array_merge($data, $this->storeUpload($request->file('file')));

            File::create($data);
        }

        return redirect()->route('admin.files.index')->with('success', "«{$data['name']}» yuklandi");
    }

    public function edit(File $file): View
    {
        return view('admin.files.form', compact('file'));
    }

    public function update(Request $request, File $file): RedirectResponse
    {
        $data = $request->validate([
            'name'        => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'version'     => ['nullable', 'string', 'max:50'],
            'os'          => ['nullable', 'array'],
            'os.*'        => [\Illuminate\Validation\Rule::in(array_keys(File::OS))],
            'file'        => ['nullable', 'file', 'max:51200', 'extensions:' . implode(',', self::EXTENSIONS)],
        ]);

        $data['os'] = array_values($data['os'] ?? []);

        if ($request->hasFile('file')) {
            if ($file->file_path) {
                Storage::disk('public')->delete($file->file_path);
            }
            $data = array_merge($data, $this->storeUpload($request->file('file')));
        }

        $file->update($data);

        return redirect()->route('admin.files.index')->with('success', "«{$file->name}» yangilandi");
    }

    public function destroy(File $file): RedirectResponse
    {
        $name = $file->name;
        if ($file->file_path) {
            Storage::disk('public')->delete($file->file_path);
        }
        $file->delete();

        return redirect()->route('admin.files.index')->with('success', "«{$name}» o'chirildi");
    }
}
