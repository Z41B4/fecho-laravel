<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ContaController extends Controller
{
    public function cadastrar(Request $request)
    {
        $request->merge(['email' => $request->string('email')->lower()->toString()]);
        $dados = $request->validate([
            'papel' => 'required|in:freelancer,empresa',
            'name' => 'required|string|min:2|max:60',
            'email' => 'required|email|max:150|unique:users,email',
            'password' => 'required|string|min:8|max:72|confirmed',
        ], [
            'email.unique' => 'Este e-mail já tem uma conta.',
            'password.confirmed' => 'As senhas não coincidem.',
            'password.min' => 'Escolha uma senha com no mínimo 8 caracteres.',
            'email.email' => 'Informe um e-mail válido.',
            'name.min' => 'Informe o seu nome.',
            'required' => 'Preencha todos os campos.',
        ]);
        $conta = new User(collect($dados)->except('papel')->all());
        $conta->papel = $dados['papel'];
        $conta->save();
        Auth::login($conta);
        $request->session()->regenerate();

        return to_route('inicio');
    }

    public function entrar(Request $request)
    {
        $dados = $request->validate(['email' => 'required|email', 'password' => 'required|string'],
            ['required' => 'Informe seu e-mail e senha.', 'email' => 'Informe um e-mail válido.']);
        $dados['email'] = mb_strtolower($dados['email']);
        if (! Auth::attempt($dados)) {
            return back()->withInput($request->only('email'))->withErrors(['email' => 'E-mail ou senha incorretos.']);
        }
        $request->session()->regenerate();

        return redirect()->intended('/');
    }

    public function sair(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return to_route('login');
    }
}
