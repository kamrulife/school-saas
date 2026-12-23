<?php

namespace Tests\Feature;

use App\Models\AcademicSession;
use App\Models\Invoice;
use App\Models\OnlinePayment;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class OnlinePaymentTest extends TestCase
{
    use RefreshDatabase;

    private Student $student;

    private User $user;

    private Invoice $invoice;

    protected function setUp(): void
    {
        parent::setUp();

        $session = AcademicSession::create(['name' => '2026', 'is_current' => true]);
        $class = SchoolClass::create(['name' => 'Six', 'position' => 6]);
        $this->user = User::factory()->student()->create();
        $this->student = Student::create([
            'name' => 'Rafi Ahmed', 'gender' => 'male', 'date_of_birth' => '2014-05-10',
            'father_name' => 'Karim', 'father_phone' => '01711111111',
            'emergency_name' => 'Karim', 'emergency_phone' => '01711111111',
            'academic_session_id' => $session->id, 'school_class_id' => $class->id,
            'roll_no' => 1, 'status' => 'active', 'user_id' => $this->user->id,
        ]);
        $this->invoice = Invoice::create([
            'invoice_no' => 'INV-2026-0001', 'student_id' => $this->student->id, 'title' => 'Tuition',
            'amount' => 1500, 'discount' => 0, 'paid' => 0, 'status' => 'unpaid',
        ]);
    }

    private function enable(string $gateway, array $fields): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->post('/settings/payments', ['gateway' => $gateway, 'enabled' => true, 'sandbox' => true, 'fields' => $fields])
            ->assertSessionHas('success');
    }

    public function test_sslcommerz_payment_is_verified_and_recorded_once(): void
    {
        Http::fake([
            'sandbox.sslcommerz.com/gwprocess/*' => Http::response(['status' => 'SUCCESS', 'GatewayPageURL' => 'https://sandbox.sslcommerz.com/pay/abc']),
            'sandbox.sslcommerz.com/validator/*' => function ($request) {
                $tran = OnlinePayment::first()->tran_id;

                return Http::response(['status' => 'VALID', 'tran_id' => $tran, 'amount' => '1500.00', 'currency_amount' => '1500.00', 'bank_tran_id' => 'BANK123']);
            },
        ]);
        $this->enable('sslcommerz', ['store_id' => 'test', 'store_password' => 'secret']);

        $this->actingAs($this->user)->get('/portal')
            ->assertInertia(fn ($p) => $p->where('paymentGateways.0.key', 'sslcommerz')->where('invoices.0.id', $this->invoice->id));

        $this->actingAs($this->user)->post('/portal/pay', ['invoice_id' => $this->invoice->id, 'gateway' => 'sslcommerz'])
            ->assertRedirect('https://sandbox.sslcommerz.com/pay/abc');

        $online = OnlinePayment::firstOrFail();
        $this->assertSame('pending', $online->status);
        $this->assertSame(1500.0, $online->amount);

        $this->post("/pay/return/{$online->tran_id}/success", ['val_id' => 'VAL1', 'tran_id' => $online->tran_id])
            ->assertRedirect(route('payments.done', $online->tran_id));
        $this->post("/pay/return/{$online->tran_id}/success", ['val_id' => 'VAL1', 'tran_id' => $online->tran_id]);

        $this->assertSame('paid', $online->fresh()->status);
        $this->assertSame('paid', $this->invoice->fresh()->status);
        $this->assertDatabaseCount('payments', 1);
        $this->assertDatabaseHas('payments', ['invoice_id' => $this->invoice->id, 'method' => 'sslcommerz', 'reference' => 'BANK123']);

        $this->get(route('payments.done', $online->tran_id))->assertRedirect()->assertSessionHas('success');
    }

    public function test_bkash_payment_and_cancel_and_access_rules(): void
    {
        Http::fake([
            'tokenized.sandbox.bka.sh/*/token/grant' => Http::response(['id_token' => 'TOKEN']),
            'tokenized.sandbox.bka.sh/*/create' => Http::response(['paymentID' => 'PAY1', 'bkashURL' => 'https://sandbox.bka.sh/checkout/PAY1']),
            'tokenized.sandbox.bka.sh/*/execute' => function () {
                return Http::response(['transactionStatus' => 'Completed', 'trxID' => 'TRX9', 'amount' => '1500', 'merchantInvoiceNumber' => OnlinePayment::latest('id')->first()->tran_id]);
            },
        ]);
        $this->enable('bkash', ['username' => 'u', 'password' => 'p', 'app_key' => 'k', 'app_secret' => 's']);

        $other = User::factory()->student()->create();
        $this->actingAs($other)->post('/portal/pay', ['invoice_id' => $this->invoice->id, 'gateway' => 'bkash'])->assertForbidden();

        $this->actingAs($this->user)->post('/portal/pay', ['invoice_id' => $this->invoice->id, 'gateway' => 'bkash'])
            ->assertRedirect('https://sandbox.bka.sh/checkout/PAY1');
        $cancelled = OnlinePayment::latest('id')->first();
        $this->get("/pay/return/{$cancelled->tran_id}/success?paymentID=PAY1&status=cancel");
        $this->assertSame('failed', $cancelled->fresh()->status);
        $this->assertSame('unpaid', $this->invoice->fresh()->status);

        $this->actingAs($this->user)->post('/portal/pay', ['invoice_id' => $this->invoice->id, 'gateway' => 'bkash']);
        $online = OnlinePayment::latest('id')->first();
        $this->get("/pay/return/{$online->tran_id}/success?paymentID=PAY1&status=success");

        $this->assertSame('paid', $online->fresh()->status);
        $this->assertSame('TRX9', $online->fresh()->bank_tran_id);
        $this->assertSame('paid', $this->invoice->fresh()->status);
    }

    public function test_nagad_encrypted_checkout(): void
    {
        $opts = ['private_key_bits' => 2048];
        $cnf = dirname(PHP_BINARY).'/extras/ssl/openssl.cnf';
        if (PHP_OS_FAMILY === 'Windows' && is_file($cnf)) {
            $opts['config'] = $cnf;
        }
        $merchant = openssl_pkey_new($opts);
        if (! $merchant) {
            $this->markTestSkipped('OpenSSL cannot generate keys on this machine.');
        }
        openssl_pkey_export($merchant, $merchantPrivate, null, $opts);
        $merchantPublic = openssl_pkey_get_details($merchant)['key'];
        $pg = openssl_pkey_new($opts);
        $pgPublic = openssl_pkey_get_details($pg)['key'];
        $bare = fn (string $pem) => preg_replace('/-----[^-]+-----|\s+/', '', $pem);

        Http::fake([
            '*/check-out/initialize/*' => function ($request) use ($pg, $merchantPublic) {
                openssl_private_decrypt(base64_decode($request['sensitiveData']), $plain, $pg);
                $challenge = json_decode($plain, true)['challenge'];
                openssl_public_encrypt(json_encode(['paymentReferenceId' => 'REF1', 'challenge' => $challenge]), $enc, $merchantPublic);

                return Http::response(['sensitiveData' => base64_encode($enc), 'signature' => 'x']);
            },
            '*/check-out/complete/REF1' => Http::response(['status' => 'Success', 'callBackUrl' => 'https://sandbox.mynagad.com/pay/REF1']),
            '*/verify/payment/REF1' => fn () => Http::response(['status' => 'Success', 'amount' => '1500', 'orderId' => OnlinePayment::first()->tran_id, 'issuerPaymentRefNo' => 'NG77']),
        ]);
        $this->enable('nagad', ['merchant_id' => '683002007104225', 'merchant_number' => '01711111111', 'public_key' => $bare($pgPublic), 'private_key' => $bare($merchantPrivate)]);

        $this->actingAs($this->user)->post('/portal/pay', ['invoice_id' => $this->invoice->id, 'gateway' => 'nagad'])
            ->assertRedirect('https://sandbox.mynagad.com/pay/REF1');

        $online = OnlinePayment::first();
        $this->get("/pay/return/{$online->tran_id}/success?payment_ref_id=REF1&status=Success");

        $this->assertSame('paid', $online->fresh()->status);
        $this->assertSame('NG77', $online->fresh()->bank_tran_id);
    }

    public function test_admin_can_switch_a_gateway_off_and_on(): void
    {
        $this->enable('aamarpay', ['store_id' => 'aamarpaytest', 'signature_key' => 'key']);
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post('/settings/payments/toggle', ['gateway' => 'aamarpay', 'enabled' => false])->assertSessionHas('success');
        $this->actingAs($this->user)->get('/portal')->assertInertia(fn ($p) => $p->where('paymentGateways', []));

        $this->actingAs($admin)->post('/settings/payments/toggle', ['gateway' => 'aamarpay', 'enabled' => true])->assertSessionHas('success');
        $this->actingAs($admin)->post('/settings/payments/toggle', ['gateway' => 'aamarpay', 'sandbox' => false])->assertSessionHas('success');
        $this->actingAs($this->user)->get('/portal')->assertInertia(fn ($p) => $p
            ->where('paymentGateways.0.key', 'aamarpay')
            ->where('paymentGateways.0.sandbox', false));
        $this->actingAs($admin)->get('/settings/payments')->assertInertia(fn ($p) => $p->where('gateways.2.fields.1.value', 'key'));
    }

    public function test_surokkha_pay_is_verified_before_it_is_recorded(): void
    {
        Http::fake([
            'surokkhait.com/api/surokkha-pay/v1/create-payment' => Http::response(['success' => true, 'payment_url' => 'https://surokkhait.com/pay/INV1', 'invoice_id' => 'INV1']),
            'surokkhait.com/api/surokkha-pay/v1/verify-payment' => Http::response(['status' => 'COMPLETED', 'amount' => 1500, 'invoice_id' => 'INV1']),
        ]);
        $this->enable('surokkhapay', ['api_key' => 'spk_test', 'api_secret' => 'secret']);

        $this->actingAs($this->user)->post('/portal/pay', ['invoice_id' => $this->invoice->id, 'gateway' => 'surokkhapay'])
            ->assertRedirect('https://surokkhait.com/pay/INV1');

        $online = OnlinePayment::firstOrFail();
        $this->assertSame('INV1', $online->gateway_ref);

        $body = json_encode(['invoice_id' => 'INV1', 'metadata' => ['order_id' => $online->tran_id]]);
        $this->call('POST', '/pay/ipn/surokkhapay', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_X_SUROKKHAPAY_SIGNATURE' => 'invalid',
        ], $body)->assertOk();
        $this->assertSame('pending', $online->fresh()->status);

        $this->get('/pay/return/'.$online->tran_id.'/success?invoice_id=INV1')->assertRedirect();
        $this->assertSame('paid', $online->fresh()->status);
        $this->assertDatabaseCount('payments', 1);
    }

    public function test_disabled_or_incomplete_gateway_cannot_be_used(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->post('/settings/payments', ['gateway' => 'nagad', 'enabled' => true, 'sandbox' => true, 'fields' => ['merchant_id' => '123']])
            ->assertSessionHas('error');

        $this->actingAs($this->user)->post('/portal/pay', ['invoice_id' => $this->invoice->id, 'gateway' => 'nagad'])
            ->assertSessionHas('error');
        $this->assertDatabaseCount('online_payments', 0);
    }
}
