<?php

namespace App\Http\Controllers\Producer;

use App\Http\Controllers\Controller;
use App\Models\ProducerMessage;
use App\Models\User;
use App\Notifications\ProducerWrote;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Messages of the manufacturer's representative to the super admin, and the answers. */
class MessageController extends Controller
{
    public function index(Request $request): View
    {
        return view('producer.messages.index', [
            'messages' => ProducerMessage::where('user_id', $request->user()->id)->latest('id')->paginate(20),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'type' => ['required', Rule::in(array_keys(ProducerMessage::TYPES))],
            'subject' => ['required', 'string', 'max:200'],
            'body' => ['required', 'string', 'max:5000'],
            'file' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf,doc,docx,xls,xlsx,zip', 'max:10240'],
        ], [], __('producer_messages.fields'));

        $file = $request->file('file');
        $message = ProducerMessage::create([
            'user_id' => $request->user()->id,
            'file' => $file?->store('producer-messages', 'local'),   // not public: only the author and the admin open it
            'file_name' => $file ? mb_substr($file->getClientOriginalName(), -200) : null,
        ] + $data);

        Notification::send(User::where('role', 'admin')->get(), new ProducerWrote($message));

        return redirect()->route('producer.messages.index')->with('success', __('producer_messages.sent'));
    }

    public function file(Request $request, ProducerMessage $message): StreamedResponse
    {
        abort_unless($request->user()->isAdmin() || $message->user_id === $request->user()->id, 404);
        abort_unless($message->file && Storage::disk('local')->exists($message->file), 404);

        return Storage::disk('local')->download($message->file, preg_replace('~[/\\\\%]~', '-', $message->file_name));
    }
}
