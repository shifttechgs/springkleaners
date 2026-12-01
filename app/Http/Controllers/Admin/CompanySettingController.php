<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Mail\BankingDetailsChangedMail;
use App\Models\User;
use App\Support\Company;
use App\Support\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;
use Throwable;

class CompanySettingController extends Controller
{
    public function edit(): View
    {
        return view('admin.company-settings.edit', [
            'name' => Company::name(),
            'address' => implode("\n", Company::addressLines()),
            'regNo' => Company::regNo(),
            'cell' => Company::cell(),
            'email' => Company::email(),
            'accountHolder' => Company::accountHolder(),
            'accountType' => Company::accountType(),
            'bankName' => Company::bankName(),
            'branchCode' => Company::branchCode(),
            'accountNo' => Company::accountNo(),
            'referenceNote' => Company::referenceNote(),
            'reviewUrl' => Company::reviewUrl(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'address' => 'required|string|max:1000',
            'reg_no' => 'nullable|string|max:100',
            'cell' => 'required|string|max:50',
            'email' => 'required|email|max:255',
            'account_holder' => 'required|string|max:150',
            'account_type' => 'nullable|string|max:50',
            'bank_name' => 'required|string|max:100',
            'branch_code' => 'required|string|max:20',
            'account_no' => 'required|string|max:50',
            'reference_note' => 'nullable|string|max:255',
            'review_url' => 'nullable|url|max:2000',
        ]);

        // What clients see on documents right now (defaults included), to compare against after saving.
        $bankingBefore = $this->bankingSnapshot();

        Setting::set('company_name', $data['name']);
        Setting::set('company_address', $data['address']);
        Setting::set('company_reg_no', $data['reg_no'] ?? '');
        Setting::set('company_cell', $data['cell']);
        Setting::set('company_email', $data['email']);
        Setting::set('banking_account_holder', $data['account_holder']);
        Setting::set('banking_account_type', $data['account_type'] ?? '');
        Setting::set('banking_bank_name', $data['bank_name']);
        Setting::set('banking_branch_code', $data['branch_code']);
        Setting::set('banking_account_no', $data['account_no']);
        Setting::set('banking_reference_note', $data['reference_note'] ?? '');
        Setting::set('review_url', $data['review_url'] ?? '');

        $this->reportBankingChanges($request, $bankingBefore, $this->bankingSnapshot());

        return back()->with('status', 'Business details updated.');
    }

    /** Banking rows as printed on quotes and invoices, keyed by label. */
    private function bankingSnapshot(): array
    {
        return [
            'Account holder' => Company::accountHolder(),
            'Account type' => Company::accountType(),
            'Bank' => Company::bankName(),
            'Branch code' => Company::branchCode(),
            'Account number' => Company::accountNo(),
        ];
    }

    /**
     * A changed bank account redirects every future payment, so tell every admin (including whoever made the
     * change) and keep a log line. Account numbers are masked: the email only has to show that it changed.
     */
    private function reportBankingChanges(Request $request, array $before, array $after): void
    {
        $changes = [];
        foreach ($after as $label => $new) {
            $old = (string) ($before[$label] ?? '');
            $new = (string) $new;
            if ($old !== $new) {
                $changes[] = $label === 'Account number'
                    ? ['label' => $label, 'old' => static::maskAccountNumber($old), 'new' => static::maskAccountNumber($new)]
                    : ['label' => $label, 'old' => $old, 'new' => $new];
            }
        }

        if (! $changes) {
            return;
        }

        $user = $request->user();
        Log::warning('Banking details changed.', [
            'user_id' => $user->id,
            'fields' => array_column($changes, 'label'),
            'ip' => $request->ip(),
        ]);

        $mail = new BankingDetailsChangedMail(
            changedBy: $user->name,
            changedByEmail: $user->email,
            changedAt: now('Africa/Johannesburg')->format('j M Y, H:i'),
            ip: $request->ip(),
            changes: $changes,
        );

        // One by one, so a bad address never stops the other admins hearing about it.
        $admins = User::where('role', UserRole::Admin->value)->whereNotNull('password')->pluck('email');
        foreach ($admins as $email) {
            try {
                Mail::to($email)->send(clone $mail);
            } catch (Throwable $e) {
                Log::critical('Could not email an admin about a banking details change.', ['email' => $email, 'error' => $e->getMessage()]);
            }
        }
    }

    /** "1195899688" → "••••9688" */
    public static function maskAccountNumber(string $number): string
    {
        $digits = preg_replace('/\s+/', '', $number);

        return strlen($digits) > 4 ? '••••'.substr($digits, -4) : $digits;
    }
}
