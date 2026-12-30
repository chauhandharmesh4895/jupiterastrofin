<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MailCredential;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MailCredentialController extends Controller
{
    public function edit(): View
    {
        return view('admin.mail-credentials.edit', [
            'mailCredential' => MailCredential::query()->first() ?? new MailCredential,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $mailCredential = MailCredential::query()->first();
        $passwordRequired = blank($mailCredential?->getRawOriginal('mail_password'));

        $data = $request->validate([
            'mail_mailer' => ['required', 'string', Rule::in(['smtp', 'sendmail'])],
            'mail_host' => ['required', 'string', 'max:191'],
            'mail_port' => ['required', 'string', 'max:191'],
            'mail_username' => ['required', 'string', 'max:191'],
            'mail_password' => [$passwordRequired ? 'required' : 'nullable', 'string', 'max:191'],
            'mail_encryption' => ['required', 'string', Rule::in(['tls', 'ssl'])],
            'mail_from_address' => ['required', 'email', 'max:191'],
            'mail_from_name' => ['required', 'string', 'max:191'],
            'status' => ['required', Rule::in([0, 1])],
        ]);

        if (blank($data['mail_password'] ?? null)) {
            unset($data['mail_password']);
        }

        $mailCredential ??= new MailCredential;
        $mailCredential->fill($data);
        $mailCredential->status = (int) $data['status'];
        $mailCredential->save();

        return back()->with('success', 'Mail credentials updated successfully.');
    }
}
