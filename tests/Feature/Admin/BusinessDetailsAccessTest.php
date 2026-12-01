<?php

namespace Tests\Feature\Admin;

use App\Mail\BankingDetailsChangedMail;
use App\Models\User;
use App\Support\Company;
use App\Support\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/** The bank account on Business Details is printed on every quote and invoice, so changing it is admin-only and loud. */
class BusinessDetailsAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
    }

    private function details(array $overrides = []): array
    {
        return [
            'name' => Company::name(), 'address' => implode("\n", Company::addressLines()), 'reg_no' => Company::regNo(),
            'cell' => Company::cell(), 'email' => Company::email(),
            'account_holder' => Company::accountHolder(), 'account_type' => Company::accountType(),
            'bank_name' => Company::bankName(), 'branch_code' => Company::branchCode(), 'account_no' => Company::accountNo(),
            'reference_note' => Company::referenceNote(), 'review_url' => Company::reviewUrl(),
            ...$overrides,
        ];
    }

    public function test_staff_cannot_open_or_change_business_details(): void
    {
        $staff = User::factory()->create(['role' => 'staff']);
        $before = Company::accountNo();

        $this->actingAs($staff)->get(route('admin.company-settings.edit'))->assertForbidden();
        $this->actingAs($staff)->put(route('admin.company-settings.update'), $this->details(['account_no' => '9999999999']))->assertForbidden();

        $this->assertSame($before, Company::accountNo());
        Mail::assertNothingSent();
    }

    public function test_staff_do_not_see_the_business_details_tab(): void
    {
        $staff = User::factory()->create(['role' => 'staff']);
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($staff)->get(route('admin.profile.edit'))->assertOk()->assertDontSee('Business Details');
        $this->actingAs($admin)->get(route('admin.profile.edit'))->assertOk()->assertSee('Business Details');
    }

    public function test_changing_the_bank_account_emails_every_admin_with_masked_numbers(): void
    {
        $changer = User::factory()->create(['role' => 'admin', 'name' => 'Changer']);
        User::factory()->create(['role' => 'admin', 'email' => 'owner@example.com']);
        User::factory()->create(['role' => 'admin', 'email' => 'invited@example.com', 'password' => null]);
        User::factory()->create(['role' => 'staff', 'email' => 'staff@example.com']);
        Setting::set('banking_account_no', '1195899688');

        $this->actingAs($changer)->put(route('admin.company-settings.update'), $this->details(['account_no' => '6200123456', 'bank_name' => 'FNB']))
            ->assertSessionHasNoErrors();

        Mail::assertSent(BankingDetailsChangedMail::class, 2);
        Mail::assertSent(BankingDetailsChangedMail::class, fn ($m) => $m->hasTo('owner@example.com'));
        Mail::assertSent(BankingDetailsChangedMail::class, fn ($m) => $m->hasTo($changer->email));
        Mail::assertNotSent(BankingDetailsChangedMail::class, fn ($m) => $m->hasTo('staff@example.com') || $m->hasTo('invited@example.com'));

        Mail::assertSent(BankingDetailsChangedMail::class, function (BankingDetailsChangedMail $m) {
            $html = $m->render();

            return $m->changedBy === 'Changer'
                && str_contains($html, '••••9688') && str_contains($html, '••••3456')
                && ! str_contains($html, '1195899688') && ! str_contains($html, '6200123456')
                && str_contains($html, 'FNB');
        });
    }

    public function test_saving_without_a_banking_change_sends_nothing(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->put(route('admin.company-settings.update'), $this->details(['name' => 'SpringKleaners (Pty) Ltd', 'cell' => '+27 81 000 0000']))
            ->assertSessionHasNoErrors();

        $this->assertSame('SpringKleaners (Pty) Ltd', Setting::get('company_name'));
        Mail::assertNothingSent();
    }
}
