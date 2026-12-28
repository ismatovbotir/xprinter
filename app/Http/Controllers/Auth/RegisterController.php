<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Notifications\NewRegistration;
use App\Rules\UzPhone;
use App\Services\Leads;
use App\Services\TelegramAccountOffer;
use Illuminate\Foundation\Auth\RegistersUsers;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

class RegisterController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Register Controller
    |--------------------------------------------------------------------------
    |
    | This controller handles the registration of new users as well as their
    | validation and creation. By default this controller uses a trait to
    | provide this functionality without requiring any additional code.
    |
    */

    use RegistersUsers;

    public function __construct()
    {
        $this->middleware('guest');
        $this->middleware('throttle:5,1')->only('register');
    }

    protected function validator(array $data)
    {
        return Validator::make($data, [
            'name'     => ['required', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'phone'    => ['required', new UzPhone],
            'email'    => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'password' => ['required', 'string', Password::defaults(), 'confirmed'],
            'lang'     => ['nullable', 'in:uz,ru,en'],
        ]);
    }

    protected function create(array $data)
    {
        $user = User::create([
            'name'     => $data['name'],
            'last_name' => $data['last_name'],
            'phone'    => Leads::normalizePhone($data['phone']),
            'email'    => $data['email'],
            'password' => Hash::make($data['password']),
            'role'     => 'owner',
            'lang'     => $data['lang'] ?? 'uz',
        ]);
        TelegramAccountOffer::send($user);
        Notification::send(User::where('role', 'admin')->get(), new NewRegistration($user));

        return $user;
    }

    protected function redirectTo(): string
    {
        return auth()->user()?->redirectPath() ?? '/';
    }
}
