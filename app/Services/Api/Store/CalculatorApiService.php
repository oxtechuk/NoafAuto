<?php

declare(strict_types=1);

namespace App\Services\Api\Store;

use App\Models\CalculatorBank;
use App\Models\CalculatorLead;
use App\Models\Car;
use App\Models\ContactSource;
use App\Models\Lead;
use App\Services\AttributionHelper;
use App\Services\BookingAssignmentService;
use App\Services\TwilioOtpService;
use Illuminate\Database\Eloquent\Collection;

final class CalculatorApiService
{
    public function saveLead(array $data): CalculatorLead
    {
        $carIds = $data['car_ids'] ?? [];
        $primaryCarId = $carIds[0] ?? null;

        $utmSource = $data['utm_source'] ?? null;
        $utmMedium = $data['utm_medium'] ?? null;
        $referrer = $data['referrer'] ?? null;
        $clickId = $data['click_id'] ?? null;

        $resolvedChannel = AttributionHelper::resolveChannel($utmSource, $utmMedium, $referrer, $clickId, 'Calculator');
        $channel = (! empty($data['marketing_channel']) && $data['marketing_channel'] !== 'مباشر (Direct Traffic)' && $resolvedChannel === 'مباشر (Direct Traffic)')
            ? $data['marketing_channel']
            : $resolvedChannel;

        $payload = [
            'name' => $data['name'],
            'phone' => $data['phone'],
            'car_id' => $primaryCarId,
            'details' => [
                'email' => $data['email'] ?? null,
                'city' => $data['city'],
                'salary' => $data['salary'],
                'monthly_obligations' => $data['monthly_obligations'],
                'monthly_installment' => $data['monthly_installment'] ?? null,
                'down_payment' => $data['down_payment'] ?? null,
                'period_months' => $data['period_months'] ?? null,
                'employer_type' => $data['employer_type'] ?? null,
                'employer_name' => $data['employer_name'] ?? null,
                'years_of_service' => $data['years_of_service'] ?? null,
                'has_mortgage_loan' => $data['has_mortgage_loan'] ?? false,
                'has_personal_loan' => $data['has_personal_loan'] ?? false,
                'has_traffic_violations' => $data['has_traffic_violations'] ?? false,
                'has_simah_default' => $data['has_simah_default'] ?? false,
                'preferred_bank_id' => $data['preferred_bank_id'] ?? null,
                'car_ids' => $carIds,
                'preferred_color' => $data['preferred_color'] ?? null,
                'notes' => $data['notes'] ?? null,
                'is_submitted' => ! empty($data['is_submitted']),
                'utm_source' => $utmSource,
                'utm_medium' => $utmMedium,
                'utm_campaign' => $data['utm_campaign'] ?? null,
                'click_id' => $clickId,
                'marketing_channel' => $channel,
            ],
        ];

        $probe = new CalculatorLead(['phone' => $data['phone']]);
        $recentDraft = CalculatorLead::where('phone', $probe->phone)
            ->where('created_at', '>=', now()->subHour())
            ->latest()
            ->first();

        if ($recentDraft && empty($recentDraft->details['is_submitted'])) {
            $recentDraft->update($payload);
            $updated = $recentDraft->fresh();
            $this->syncCrmLead($updated, $primaryCarId, $data, $channel);

            return $updated;
        }

        $lead = CalculatorLead::create($payload);
        $this->syncCrmLead($lead, $primaryCarId, $data, $channel);

        return $lead;
    }

    public function sendOtp(string $phone): array
    {
        $otpService = app(TwilioOtpService::class);

        $result = $otpService->sendOtp($phone);

        return [
            'success' => $result['success'] ?? false,
            'message' => $result['message'] ?? 'OTP sent',
        ];
    }

    public function verifyOtp(string $phone, string $code): bool
    {
        $otpService = app(TwilioOtpService::class);

        $result = $otpService->verifyOtp($phone, $code);

        return $result['success'] ?? false;
    }

    public function createLeadFromVerified(string $name, string $phone): CalculatorLead
    {
        $calculatorLead = CalculatorLead::create([
            'name' => $name,
            'phone' => $phone,
            'details' => [
                'page' => 'calculator_page',
                'otp_verified_at' => now()->toISOString(),
            ],
        ]);

        $this->syncCrmLead($calculatorLead, null, [], 'Calculator');

        return $calculatorLead;
    }

    /**
     * Record calculator visitors in CRM Leads (without creating a Booking) so `/admin/leads`
     * lists all clients (requests + calculator) while `/admin/bookings` stays request-only.
     *
     * @param  array<string, mixed>  $data
     */
    private function syncCrmLead(CalculatorLead $calculatorLead, ?int $carId, array $data, string $channel): void
    {
        $source = ContactSource::firstOrCreate(
            ['name' => 'حاسبة التمويل'],
            ['is_active' => true]
        );

        $summaryParts = array_filter([
            ! empty($data['city']) ? 'المدينة: '.$data['city'] : null,
            isset($data['salary']) && (float) $data['salary'] > 0 ? 'الراتب: '.$data['salary'].' ر.س' : null,
            isset($data['monthly_obligations']) && (float) $data['monthly_obligations'] > 0 ? 'الالتزامات: '.$data['monthly_obligations'].' ر.س' : null,
            isset($data['down_payment']) ? 'الدفعة الأولى: '.$data['down_payment'].' ر.س' : null,
            ! empty($data['period_months']) ? 'المدة: '.$data['period_months'].' شهر' : null,
            ! empty($data['monthly_installment']) ? 'القسط المقدّر: '.$data['monthly_installment'].' ر.س' : null,
            ! empty($data['preferred_color']) ? 'اللون: '.$data['preferred_color'] : null,
        ]);

        $attributes = [
            'client_name' => $calculatorLead->name,
            'client_phone' => $calculatorLead->phone,
            'client_email' => $data['email'] ?? null,
            'subject' => 'حاسبة التمويل',
            'country' => $data['city'] ?? null,
            'contact_source_id' => $source->id,
            'car_id' => $carId,
            'status_details' => $summaryParts !== [] ? implode(' | ', $summaryParts) : 'عميل عبر حاسبة التمويل',
            'utm_source' => $data['utm_source'] ?? null,
            'utm_medium' => $data['utm_medium'] ?? null,
            'utm_campaign' => $data['utm_campaign'] ?? null,
            'utm_content' => $data['utm_content'] ?? null,
            'utm_term' => $data['utm_term'] ?? null,
            'referrer' => $data['referrer'] ?? null,
            'click_id' => $data['click_id'] ?? null,
            'marketing_channel' => $channel,
        ];

        $existingLead = Lead::where('client_phone', $calculatorLead->phone)
            ->where('contact_source_id', $source->id)
            ->where('created_at', '>=', now()->subHour())
            ->latest()
            ->first();

        if ($existingLead) {
            $existingLead->update($attributes);

            return;
        }

        $lead = Lead::create($attributes + [
            'status' => 'new',
            'started_at' => now(),
        ]);

        try {
            app(BookingAssignmentService::class)->autoAssignLead($lead);
        } catch (\Throwable $e) {
            logger()->warning('Auto assignment failed for calculator lead '.$lead->id.': '.$e->getMessage());
        }
    }

    /** @return Collection<int, CalculatorBank> */
    public function banks(): Collection
    {
        return CalculatorBank::query()->activeOrdered()->get();
    }

    public function calculate(int $carId, float $downPaymentPct, int $periodMonths, ?int $bankId = null): array
    {
        $car = Car::findOrFail($carId);

        $bank = null;
        if ($bankId) {
            $bank = CalculatorBank::find($bankId);
        }

        if (! $bank) {
            $bank = CalculatorBank::query()->where('is_active', true)->orderBy('sort_order')->first()
                ?? CalculatorBank::query()->first();
        }

        $carPrice = (float) ($car->current_price ?? $car->cash_price);
        $downPaymentAmount = round($carPrice * $downPaymentPct / 100);
        $loanAmount = max(0, $carPrice - $downPaymentAmount);
        $annualRate = $bank ? (float) $bank->annual_rate : 4.5;
        $monthlyRate = $annualRate / 12 / 100;

        if ($monthlyRate > 0 && $periodMonths > 0) {
            $compounded = pow(1 + $monthlyRate, $periodMonths);
            $denom = $compounded - 1;
            $monthlyPayment = $denom > 0 ? round($loanAmount * ($monthlyRate * $compounded) / $denom) : round($loanAmount / $periodMonths);
        } elseif ($periodMonths > 0) {
            $monthlyPayment = round($loanAmount / $periodMonths);
        } else {
            $monthlyPayment = 0;
        }

        $totalPayment = $monthlyPayment * $periodMonths;
        $totalInterest = $totalPayment - $loanAmount;

        return [
            'car_price' => $carPrice,
            'down_payment_amount' => $downPaymentAmount,
            'down_payment_percentage' => $downPaymentPct,
            'loan_amount' => $loanAmount,
            'monthly_payment' => $monthlyPayment,
            'period_months' => $periodMonths,
            'total_payment' => $totalPayment,
            'total_interest' => max(0, $totalInterest),
            'annual_rate' => $annualRate,
            'bank' => [
                'id' => $bank?->id ?? 0,
                'name' => $bank?->name ?? 'البنك الافتراضي',
            ],
        ];
    }
}
