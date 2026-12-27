<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\File;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Driver types: "Receipt printer driver, Windows". The admin creates the entry once and replaces its file on updates.
 * Visitors always download it under the entry's name, from the same link.
 */
class DriverController extends Controller
{
    private const MAX_KB = 204800;

    /**
     * Files served from the public disk. Never html/svg/php/js: anything there is reachable at /storage
     * on the main origin. Stored under a random name with this validated extension (not a guessed one).
     */
    public const EXTENSIONS = [
        'exe', 'msi', 'zip', 'rar', '7z', 'gz', 'tar', 'cab', 'pdf', 'txt', 'bin', 'hex', 'img', 'dmg',
        'pkg', 'apk', 'deb', 'rpm', 'inf', 'doc', 'docx', 'xls', 'xlsx', 'csv',
    ];

    public function index(): View
    {
        $drivers = File::driverTypes()->orderBy('kind')->orderBy('printer_type')->orderBy('name')->get();

        return view('admin.drivers.index', compact('drivers'));
    }

    public function create(): View
    {
        return $this->form(new File(['kind' => 'driver', 'printer_type' => 'receipt', 'os' => ['windows']]));
    }

    public function store(Request $request): RedirectResponse
    {
        $driver = new File;
        $this->save($request, $driver);

        return redirect()->route('admin.drivers.index')->with('success', "«{$driver->name}» yaratildi");
    }

    public function edit(File $driver): View
    {
        abort_unless($driver->kind, 404);

        return $this->form($driver);
    }

    public function update(Request $request, File $driver): RedirectResponse
    {
        abort_unless($driver->kind, 404);
        $this->save($request, $driver);

        return redirect()->route('admin.drivers.index')->with('success', "«{$driver->name}» yangilandi");
    }

    public function destroy(File $driver): RedirectResponse
    {
        abort_unless($driver->kind, 404);
        $path = $driver->file_path;
        $driver->delete();
        if ($path) {
            Storage::disk('public')->delete($path);
        }

        return redirect()->route('admin.drivers.index')->with('success', "«{$driver->name}» o'chirildi");
    }

    /** Removes only the file from the server; the entry, its name and its link stay for the next upload. */
    public function destroyFile(File $driver): RedirectResponse
    {
        abort_unless($driver->kind, 404);
        $path = $driver->file_path;
        $driver->forceFill(['file_path' => null, 'file_name' => null, 'file_size' => null, 'file_type' => null, 'file_updated_at' => null])->save();
        if ($path) {
            Storage::disk('public')->delete($path);
        }

        return back()->with('success', "«{$driver->name}» fayli serverdan o'chirildi. Yozuv saqlanib qoldi.");
    }

    private function form(File $driver): View
    {
        $maxMb = (int) floor(min(self::MAX_KB * 1024, UploadedFile::getMaxFilesize()) / 1048576);

        return view('admin.drivers.form', compact('driver', 'maxMb'));
    }

    private function save(Request $request, File $driver): void
    {
        $data = $request->validate([
            // The name is also the download's file name, so characters that file systems reject are not allowed.
            'name'         => ['required', 'string', 'max:150', 'not_regex:/[\\\\\/:*?"<>|%\x00-\x1F]/', Rule::unique('files', 'name')->whereNotNull('kind')->ignore($driver->id)],
            'kind'         => ['required', Rule::in(File::KINDS)],
            'printer_type' => ['required', Rule::in(File::PRINTER_TYPES)],
            'os'           => ['required', 'array', 'min:1'],
            'os.*'         => [Rule::in(array_keys(File::OS))],
            'version'      => ['nullable', 'string', 'max:50'],
            'description'  => ['nullable', 'string', 'max:2000'],
            'file'         => ['nullable', 'file', 'max:'.self::MAX_KB, 'extensions:'.implode(',', self::EXTENSIONS)],
        ], [
            'name.not_regex' => 'Nomda \ / : * ? " < > | % belgilari bo\'lmasligi kerak.',
            'name.unique'    => 'Bunday nomli drayver allaqachon bor.',
            'os.required'    => 'Kamida bitta operatsion tizimni tanlang.',
        ]);
        unset($data['file']);
        $data['os'] = array_values($data['os']);

        $old = null;
        if ($upload = $request->file('file')) {
            $ext = strtolower($upload->getClientOriginalExtension());
            $path = $upload->storeAs('downloads', Str::random(40).'.'.$ext, 'public');
            abort_unless($path, 500, 'Faylni saqlab bo\'lmadi');
            $old = $driver->file_path;
            $data += ['file_path' => $path, 'file_size' => $upload->getSize(), 'file_type' => $ext, 'file_updated_at' => now()];
        }

        $driver->fill($data);
        $driver->file_name = $driver->file_path ? $driver->name.'.'.$driver->file_type : null;
        $driver->save();

        // The old file goes only once the new one is saved, so the link never breaks.
        if ($old) {
            Storage::disk('public')->delete($old);
        }
    }
}
