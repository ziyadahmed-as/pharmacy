<?php

namespace App\Livewire\Auth;

use App\Actions\Auth\LogIn as LogInAction;
use App\Support\LoginThrottle;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

class Login extends Component
{
    public string $username = '';

    public string $password = '';

    public bool $remember = false;

    protected function rules(): array
    {
        return [
            'username' => ['required', 'string', 'max:100'],
            'password' => ['required', 'string'],
        ];
    }

    public function login(LogInAction $logIn)
    {
        $this->validate();

        // Rate limit per username/email + IP at configured threshold (default 5 wrong attempts).
        $ip = (string) request()->ip();
        if (LoginThrottle::tooManyAttempts($this->username, $ip)) {
            $this->addError('username', __('auth.too_many_attempts', ['seconds' => LoginThrottle::availableIn($this->username, $ip)]));

            return;
        }

        try {
            $result = $logIn->execute($this->username, $this->password, $this->remember);
            LoginThrottle::clear($this->username, $ip);

            return redirect()->to($result['redirect']);
        } catch (ValidationException $e) {
            LoginThrottle::hit($this->username, $ip);
            $this->reset('password');
            $this->addError('username', collect($e->errors())->flatten()->first());
        }
    }

    public function render()
    {
        return view('livewire.auth.login')
            ->layout('layouts.guest', ['title' => __('auth.login_title')]);
    }
}
