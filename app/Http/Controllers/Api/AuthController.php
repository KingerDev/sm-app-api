<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    /**
     * Nájde používateľa podľa prihlasovacieho mena a overí heslo.
     *
     * Meno chodí v poli `username`; `email` berieme od starších inštalácií
     * appky a webu, ktoré o mene ešte nevedia. Hodnota sa porovná s menom aj
     * s e-mailom, takže kto si pamätá e-mail, prihlási sa ním ďalej.
     */
    private function attempt(Request $request): User
    {
        $data = $request->validate([
            'username' => 'required_without:email|nullable|string|max:255',
            'email'    => 'required_without:username|nullable|string|max:255',
            'password' => 'required|string',
        ]);

        $login = mb_strtolower(trim($data['username'] ?? $data['email']));

        $user = User::whereRaw('LOWER(username) = ?', [$login])
            ->orWhereRaw('LOWER(email) = ?', [$login])
            ->first();

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            // Chyba ide pod oboma kľúčmi: nová appka číta `username`, staršia `email`.
            $message = 'Nesprávne meno alebo heslo.';
            throw ValidationException::withMessages(['username' => $message, 'email' => $message]);
        }

        return $user;
    }

    public function login(Request $request): JsonResponse
    {
        Auth::login($this->attempt($request), remember: true);

        if ($request->hasSession()) {
            $request->session()->regenerate();
        }

        return response()->json($request->user());
    }

    /**
     * Token-based login pre natívnu (React Native) appku.
     * Vráti Sanctum personal access token + usera. Web verzia naďalej
     * používa cookie session cez login().
     */
    public function token(Request $request): JsonResponse
    {
        $user = $this->attempt($request);
        $device = $request->validate(['device' => 'nullable|string'])['device'] ?? 'mobile';

        return response()->json([
            'token' => $user->createToken($device)->plainTextToken,
            'user'  => $user,
        ]);
    }

    /**
     * Zmena prihlasovacieho mena a/alebo hesla. Vždy s aktuálnym heslom —
     * odomknutý telefón na stole nemá stačiť na to, aby niekto účet prebral.
     */
    public function updateAccount(Request $request): JsonResponse
    {
        $user = $request->user();

        // Meno sa ukladá malými písmenami, tak ho tak aj kontrolujeme — inak by
        // „Sandrika" prešla popri už obsadenej „sandrika".
        if (is_string($request->input('username'))) {
            $request->merge(['username' => mb_strtolower(trim($request->input('username')))]);
        }

        $data = $request->validate([
            'current_password' => 'required|string',
            'username'         => [
                'sometimes', 'required', 'string', 'min:2', 'max:30',
                'regex:/^[a-z0-9._-]+$/',
                Rule::unique('users', 'username')->ignore($user->id),
            ],
            'password'         => 'sometimes|required|string|min:8|max:255',
        ], [
            'username.regex'  => 'Meno môže mať len písmená bez diakritiky, číslice, bodku, pomlčku a podčiarkovník.',
            'username.min'    => 'Meno musí mať aspoň 2 znaky.',
            'username.max'    => 'Meno môže mať najviac 30 znakov.',
            'username.unique' => 'Toto meno je už obsadené.',
            'password.min'    => 'Heslo musí mať aspoň 8 znakov.',
        ]);

        if (! Hash::check($data['current_password'], $user->password)) {
            throw ValidationException::withMessages(['current_password' => 'Aktuálne heslo nesedí.']);
        }

        if (isset($data['username'])) {
            $user->username = $data['username'];
        }
        if (isset($data['password'])) {
            $user->password = $data['password'];
        }
        $user->save();

        return response()->json($user);
    }

    /**
     * Zruší aktuálny token (natívna appka). Ak ide o session (web),
     * spadne do vetvy nižšie.
     */
    public function tokenLogout(Request $request): JsonResponse
    {
        $token = $request->user()?->currentAccessToken();
        if ($token && method_exists($token, 'delete')) {
            $token->delete();
        }

        return response()->json(null, 204);
    }

    public function logout(Request $request): JsonResponse
    {
        Auth::guard('web')->logout();

        if ($request->hasSession()) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return response()->json(null, 204);
    }

    public function user(Request $request): JsonResponse
    {
        return response()->json($request->user());
    }
}
