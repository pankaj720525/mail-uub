<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateImapConnectionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check();
    }

    public function rules(): array
    {
        return [
            'password' => ['nullable', 'string'],
            'imap_host' => ['required', 'string', 'max:255'],
            'imap_port' => ['required', 'integer', 'min:1', 'max:65535'],
            'encryption' => ['required', 'in:ssl,tls,notls,ssl/novalidate-cert,tls/novalidate-cert,notls/novalidate-cert'],
            'status' => ['sometimes', 'in:connected,disconnected,error'],
        ];
    }
}
