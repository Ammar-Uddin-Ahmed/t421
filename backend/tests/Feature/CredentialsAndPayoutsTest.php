<?php

namespace Tests\Feature;

use App\Enums\CredentialStatus;
use App\Enums\PayoutStatus;
use App\Filament\Resources\TutorCredentials\Pages\ListTutorCredentials;
use App\Filament\Resources\TutorPayouts\Pages\ListTutorPayouts;
use App\Filament\Tutor\Resources\Credentials\Pages\CreateCredential;
use App\Filament\Tutor\Resources\Credentials\Pages\ListCredentials;
use App\Filament\Tutor\Resources\Payouts\Pages\ListPayouts;
use App\Models\Cohort;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\TutorCredential;
use App\Models\TutorPayout;
use App\Models\User;
use App\Services\CredentialService;
use App\Services\PayoutService;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\Concerns\CreatesCatalog;
use Tests\TestCase;

/** F-062 tutor credential checks and the test-mode tutor payouts ledger. */
class CredentialsAndPayoutsTest extends TestCase
{
    use CreatesCatalog;
    use RefreshDatabase;

    private function credential(User $tutor, array $overrides = []): TutorCredential
    {
        $credential = new TutorCredential(['kind' => 'degree', 'title' => 'BA Arabic', 'issuer' => 'King Saud University', 'document_path' => 'tutor-credentials/ba.pdf', ...$overrides]);
        $credential->tutor_id = $tutor->id;
        $credential->save();

        return $credential->refresh();
    }

    private function order(Cohort $cohort, string $subtotal, string $paidAt): Order
    {
        return Order::create([
            'number' => 'ORD-'.uniqid(), 'user_id' => User::factory()->student()->create()->id,
            'course_id' => $cohort->course_id, 'cohort_id' => $cohort->id,
            'subtotal' => $subtotal, 'vat_rate' => 15, 'vat_amount' => round($subtotal * 0.15, 2), 'total' => round($subtotal * 1.15, 2),
            'currency' => 'SAR', 'status' => 'paid', 'paid_at' => $paidAt,
        ]);
    }

    public function test_tutors_send_credentials_that_stay_pending_until_an_admin_checks_them(): void
    {
        Storage::fake('local');
        $tutor = User::factory()->tutor()->create();
        Filament::setCurrentPanel('tutor');
        $this->actingAs($tutor);

        Livewire::test(CreateCredential::class)
            ->fillForm([
                'kind' => 'teaching_certificate', 'title' => 'CELTA', 'issuer' => 'Cambridge',
                'document_path' => UploadedFile::fake()->create('celta.pdf', 100, 'application/pdf'),
            ])->call('create')->assertHasNoFormErrors();

        $credential = TutorCredential::sole();
        $this->assertSame($tutor->id, $credential->tutor_id);
        $this->assertSame(CredentialStatus::Pending, $credential->status);
        $this->assertStringStartsWith('tutor-credentials/', $credential->document_path);
        $this->assertFalse(app(CredentialService::class)->isVerified($tutor));

        $other = $this->credential(User::factory()->tutor()->create());
        Livewire::test(ListCredentials::class)->assertCanSeeTableRecords([$credential])->assertCanNotSeeTableRecords([$other]);
    }

    public function test_admins_verify_or_reject_and_only_current_verified_credentials_count(): void
    {
        $tutor = User::factory()->tutor()->create();
        $admin = User::factory()->admin()->create();
        $credential = $this->credential($tutor);

        Filament::setCurrentPanel('admin');
        $this->actingAs($admin);
        Livewire::test(ListTutorCredentials::class)
            ->assertCanSeeTableRecords([$credential])
            ->callTableAction('verify', $credential, ['notes' => 'Checked with the university']);

        $this->assertSame(CredentialStatus::Verified, $credential->refresh()->status);
        $this->assertSame($admin->id, $credential->reviewed_by);
        $this->assertTrue(app(CredentialService::class)->isVerified($tutor));

        Livewire::test(ListTutorCredentials::class)->callTableAction('reject', $credential, ['notes' => 'Document unreadable']);
        $this->assertSame(CredentialStatus::Rejected, $credential->refresh()->status);
        $this->assertFalse(app(CredentialService::class)->isVerified($tutor));

        $expired = $this->credential($tutor, ['expires_on' => now()->subDay()->toDateString()]);
        app(CredentialService::class)->verify($expired, $admin);
        $this->assertFalse(app(CredentialService::class)->isVerified($tutor));
    }

    public function test_tutors_cannot_set_their_own_status_and_admins_cannot_check_their_own(): void
    {
        $tutor = User::factory()->tutor()->create();
        $credential = $this->credential($tutor, ['status' => 'verified']);
        $this->assertSame(CredentialStatus::Pending, $credential->status);

        $this->expectException(HttpException::class);
        app(CredentialService::class)->verify($credential, $tutor);
    }

    public function test_course_page_and_api_show_tutors_with_checked_credentials(): void
    {
        $cohort = $this->createCohort();
        $course = $cohort->course;

        $this->get(route('courses.show', $course))->assertOk()->assertDontSee('data-testid="verified-tutor"', false);
        $this->getJson(route('api.v1.courses.show', $course))->assertJsonPath('data.cohorts.0.tutor.verified', false);

        app(CredentialService::class)->verify($this->credential($cohort->tutor), User::factory()->admin()->create());

        $this->get(route('courses.show', $course))->assertSee('data-testid="verified-tutor"', false)->assertSee('Credentials checked');
        $this->getJson(route('api.v1.courses.show', $course))->assertJsonPath('data.cohorts.0.tutor.verified', true);
    }

    public function test_payouts_are_calculated_per_tutor_from_paid_orders_minus_refunds_excluding_vat(): void
    {
        config(['lisan.payouts.tutor_share_percent' => 70]);
        $cohort = $this->createCohort();
        $otherCohort = $this->createCohort();
        $this->order($cohort, '1000.00', '2026-11-05 10:00:00');
        $refunded = $this->order($cohort, '500.00', '2026-11-10 10:00:00');
        $this->order($otherCohort, '800.00', '2026-11-20 10:00:00');
        $this->order($cohort, '999.00', '2026-10-31 23:00:00'); // previous month

        $payment = Payment::create(['order_id' => $refunded->id, 'gateway' => 'sandbox', 'amount' => '575.00', 'status' => 'refunded']);
        Refund::create(['order_id' => $refunded->id, 'payment_id' => $payment->id, 'amount' => '115.00', 'status' => 'completed', 'processed_at' => '2026-11-12 10:00:00']);

        app(PayoutService::class)->generate('2026-11');

        $payout = TutorPayout::query()->where('tutor_id', $cohort->tutor_id)->sole();
        $this->assertSame('2026-11', $payout->period);
        $this->assertEquals(1400.00, (float) $payout->gross); // 1000 + 500 - 100 (115 incl. VAT)
        $this->assertEquals(980.00, (float) $payout->amount);
        $this->assertSame(2, $payout->orders_count);
        $this->assertSame('test', $payout->mode);
        $this->assertEquals(560.00, (float) TutorPayout::query()->where('tutor_id', $otherCohort->tutor_id)->sole()->amount);

        $this->expectException(ValidationException::class);
        app(PayoutService::class)->generate('2026-13');
    }

    public function test_admins_approve_and_mark_paid_in_test_mode_and_settled_rows_are_never_recalculated(): void
    {
        $cohort = $this->createCohort();
        $this->order($cohort, '1000.00', now()->subMonth()->startOfMonth()->addDays(2)->toDateTimeString());
        $period = now()->subMonth()->format('Y-m');
        $admin = User::factory()->admin()->create();

        Filament::setCurrentPanel('admin');
        $this->actingAs($admin);
        Livewire::test(ListTutorPayouts::class)->callAction('generate', ['period' => $period])->assertHasNoActionErrors();
        $payout = TutorPayout::sole();

        Livewire::test(ListTutorPayouts::class)->callTableAction('approve', $payout);
        $this->assertSame(PayoutStatus::Approved, $payout->refresh()->status);

        Livewire::test(ListTutorPayouts::class)->callTableAction('paid', $payout);
        $payout->refresh();
        $this->assertSame(PayoutStatus::Paid, $payout->status);
        $this->assertStringStartsWith('TEST-', $payout->reference);

        $amount = $payout->amount;
        $this->order($cohort, '5000.00', now()->subMonth()->startOfMonth()->addDays(3)->toDateTimeString());
        app(PayoutService::class)->generate($period);
        $this->assertEquals($amount, $payout->refresh()->amount);

        Filament::setCurrentPanel('tutor');
        $this->actingAs($cohort->tutor);
        Livewire::test(ListPayouts::class)->assertCanSeeTableRecords([$payout])->assertSee('Nothing has been paid');
        $this->actingAs(User::factory()->tutor()->create());
        Livewire::test(ListPayouts::class)->assertCanNotSeeTableRecords([$payout]);
    }
}
