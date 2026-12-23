<?php

namespace Tests\Feature;

use App\Models\AcademicSession;
use App\Models\AdmissionApplication;
use App\Models\OnlinePayment;
use App\Models\SchoolClass;
use App\Models\User;
use App\Services\SiteSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AdmissionPaymentTest extends TestCase
{
    use RefreshDatabase;

    private SchoolClass $class;

    protected function setUp(): void
    {
        parent::setUp();
        AcademicSession::create(['name' => '2026', 'is_current' => true]);
        $this->class = SchoolClass::create(['name' => 'Six', 'position' => 6]);
    }

    private function payload(): array
    {
        return [
            'name' => 'Paid Applicant',
            'gender' => 'female',
            'date_of_birth' => '2015-01-02',
            'father_name' => 'Guardian',
            'father_phone' => '01811111111',
            'school_class_id' => $this->class->id,
        ];
    }

    private function enableSsl(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->post('/settings/payments', [
                'gateway' => 'sslcommerz',
                'enabled' => true,
                'sandbox' => true,
                'fields' => ['store_id' => 'test', 'store_password' => 'secret'],
            ])->assertSessionHas('success');
    }

    public function test_fee_toggle_off_completes_application_without_payment(): void
    {
        app(SiteSettings::class)->set(['admission_fee_required' => '0', 'admission_fee' => '500']);

        $this->post('/apply', $this->payload())->assertRedirect();
        $application = AdmissionApplication::firstOrFail();

        $this->assertTrue($application->isComplete());
        $this->get(route('apply.print', $application->public_token))->assertOk();
    }

    public function test_required_fee_needs_gateway_and_verified_payment_before_completion(): void
    {
        app(SiteSettings::class)->set(['admission_fee_required' => '1', 'admission_fee' => '500']);
        $this->post('/apply', $this->payload())->assertSessionHasErrors('payment');
        $this->assertDatabaseCount('admission_applications', 0);

        $this->enableSsl();
        Http::fake([
            'sandbox.sslcommerz.com/gwprocess/*' => Http::response(['status' => 'SUCCESS', 'GatewayPageURL' => 'https://sandbox.sslcommerz.com/pay/admission']),
            'sandbox.sslcommerz.com/validator/*' => fn () => Http::response([
                'status' => 'VALID',
                'tran_id' => OnlinePayment::latest('id')->first()->tran_id,
                'amount' => '500.00',
                'currency_amount' => '500.00',
                'bank_tran_id' => 'ADM-BANK-1',
            ]),
        ]);

        $this->post('/apply', $this->payload())->assertRedirect();
        $application = AdmissionApplication::firstOrFail();
        $this->assertFalse($application->isComplete());
        $this->get(route('apply.print', $application->public_token))->assertForbidden();

        $this->post(route('apply.pay', $application->public_token), ['gateway' => 'sslcommerz'])
            ->assertRedirect('https://sandbox.sslcommerz.com/pay/admission');

        $cancelled = OnlinePayment::firstOrFail();
        $this->post("/pay/return/{$cancelled->tran_id}/cancel");
        $this->assertSame('cancelled', $cancelled->fresh()->status);
        $this->assertFalse($application->fresh()->isComplete());

        $this->post(route('apply.pay', $application->public_token), ['gateway' => 'sslcommerz'])
            ->assertRedirect('https://sandbox.sslcommerz.com/pay/admission');
        $online = OnlinePayment::latest('id')->firstOrFail();
        $this->post("/pay/return/{$online->tran_id}/success", ['val_id' => 'VAL1', 'tran_id' => $online->tran_id]);
        $this->post("/pay/return/{$online->tran_id}/success", ['val_id' => 'VAL1', 'tran_id' => $online->tran_id]);

        $application->refresh();
        $this->assertTrue($application->isComplete());
        $this->assertSame(500.0, (float) $application->fee_paid);
        $this->assertSame('ADM-BANK-1', $application->payment_reference);
        $this->assertDatabaseCount('transactions', 1);
        $this->get(route('apply.print', $application->public_token))->assertOk();
        $this->get(route('apply.pdf', $application->public_token))
            ->assertOk()->assertHeader('content-type', 'application/pdf');
    }

    public function test_unpaid_application_cannot_be_approved_but_manual_full_payment_completes_it(): void
    {
        app(SiteSettings::class)->set(['admission_fee_required' => '1', 'admission_fee' => '500']);
        $this->enableSsl();
        $this->post('/apply', $this->payload());
        $application = AdmissionApplication::firstOrFail();
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post("/admissions/{$application->id}/approve", [
            'academic_session_id' => AcademicSession::first()->id,
        ])->assertSessionHas('error');

        $this->actingAs($admin)->post("/admissions/{$application->id}/pay", [
            'amount' => 500,
            'method' => 'cash',
            'paid_on' => '2026-10-16',
        ])->assertSessionHas('success');

        $this->assertTrue($application->fresh()->isComplete());
    }

    public function test_surokkha_payment_stays_open_until_the_gateway_marks_it_paid(): void
    {
        app(SiteSettings::class)->set(['admission_fee_required' => '1', 'admission_fee' => '300']);
        $this->actingAs(User::factory()->admin()->create())->post('/settings/payments', [
            'gateway' => 'surokkhapay',
            'enabled' => true,
            'sandbox' => false,
            'fields' => ['api_key' => 'spk_test', 'api_secret' => 'secret'],
        ])->assertSessionHas('success');

        Http::fake([
            'surokkhait.com/api/surokkha-pay/v1/create-payment' => Http::response([
                'success' => true,
                'payment_url' => 'https://surokkhait.com/pay/INV1',
                'invoice_id' => 'INV1',
            ]),
            'surokkhait.com/api/surokkha-pay/v1/verify-payment' => Http::sequence()
                ->push(['success' => true, 'status' => 'PENDING', 'invoice_id' => 'INV1', 'amount' => '300.00'])
                ->push(['success' => true, 'status' => 'COMPLETED', 'invoice_id' => 'INV1', 'amount' => '300.00']),
        ]);

        $this->post('/apply', $this->payload())->assertRedirect();
        $application = AdmissionApplication::firstOrFail();
        $this->post(route('apply.pay', $application->public_token), ['gateway' => 'surokkhapay'])
            ->assertRedirect('https://surokkhait.com/pay/INV1');

        $online = OnlinePayment::firstOrFail();
        $this->get("/pay/return/{$online->tran_id}/success?invoice_id=INV1");
        $this->assertSame('pending', $online->fresh()->status);
        $this->assertFalse($application->fresh()->isComplete());
        $this->get(route('apply.print', $application->public_token))->assertForbidden();

        $this->get(route('apply.status', $application->public_token));
        $this->assertTrue($application->fresh()->isComplete());
        $this->get(route('apply.print', $application->public_token))->assertOk();
    }
}
