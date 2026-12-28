<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ProducerMessage;
use App\Notifications\ProducerAnswered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** What the manufacturer's representative wrote. */
class ProducerMessageController extends Controller
{
    public function index(): View
    {
        return view('admin.producer-messages.index', [
            'messages' => ProducerMessage::with('user')->orderByRaw('read_at is not null')->latest('id')->paginate(30),
        ]);
    }

    public function show(ProducerMessage $message): View
    {
        if (! $message->read_at) {
            $message->update(['read_at' => now()]);
        }

        return view('admin.producer-messages.show', compact('message'));
    }

    public function reply(Request $request, ProducerMessage $message): RedirectResponse
    {
        $data = $request->validate(['reply' => ['required', 'string', 'max:3000']], [], ['reply' => 'javob']);
        $message->update($data + ['replied_at' => now()]);
        $message->user?->notify(new ProducerAnswered($message));

        return redirect()->route('admin.producer-messages.show', $message)->with('success', 'Javob saqlandi');
    }
}
