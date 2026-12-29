<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\PromoCode;
use App\Models\Application;
use App\Models\Payment;
use App\Mail\NewApplicationAdminMail;
use App\Mail\PromoCodeUsedInfluencerMail;
use App\Mail\ApplicationConfirmationStudentMail;
use App\Services\WeflexfyPaymentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

class ApplyController extends Controller
{
    public function index()
    {
        $courses = Course::where('is_active', true)->orderBy('id')->get();
        return view('apply', compact('courses'));
    }

    public function validateCode(Request $request)
    {
        $request->validate([
            'code' => 'required|string',
            'course_id' => 'required|exists:courses,id',
            'location' => 'required|in:Kigali,Rubavu,Nairobi,Mombasa,Dar es Salaam',
        ]);

        $course = Course::findOrFail($request->course_id);
        $location = $request->location;
        $originalPrice = $course->getPriceForLocation($location);
        $currency = $course->getCurrencyForLocation($location);

        $codeStr = strtoupper(trim($request->code));
        $promoCode = PromoCode::with('coursePrices')->where('code', $codeStr)->first();

        if (!$promoCode || !$promoCode->isValid()) {
            return response()->json([
                'valid' => false,
                'message' => 'Invalid, inactive, or expired promo code.',
            ], 422);
        }

        if (!$promoCode->isValidForCourse($course->id, $currency)) {
            return response()->json([
                'valid' => false,
                'message' => 'This promo code does not apply to the selected program in this location.',
            ], 422);
        }

        $pricing = $promoCode->calculatePricing($originalPrice, $course->id, $currency);

        return response()->json([
            'valid' => true,
            'code' => $promoCode->code,
            'discount_type' => $pricing['discount_type'],
            'discount_percent' => $pricing['discount_percent'],
            'fixed_price' => $pricing['fixed_price'],
            'discount_amount' => $pricing['discount_amount'],
            'original_price' => $pricing['original_price'],
            'final_price' => $pricing['final_price'],
            'currency' => $currency,
            'message' => $promoCode->appliedMessage($pricing, $currency),
        ]);
    }

    public function submit(Request $request, WeflexfyPaymentService $payments)
    {
        $validated = $request->validate([
            'full_name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'phone_code' => ['required', 'string', 'max:5', 'regex:/^\+[1-9][0-9]{0,3}$/'],
            'phone' => ['required', 'string', 'max:20', 'regex:/^(?=(?:.*\d){6,})[0-9+\-\s().]{6,20}$/'],
            'course_id' => 'required|exists:courses,id',
            'location' => 'required|in:Kigali,Rubavu,Nairobi,Mombasa,Dar es Salaam',
            'schedule' => 'required|in:fulltime,evening,weekend',
            'experience' => 'nullable|string',
            'notes' => 'nullable|string',
            'promo_code' => 'nullable|string',
        ]);

        $course = Course::findOrFail($validated['course_id']);
        $location = $validated['location'];
        $originalPrice = $course->getPriceForLocation($location);
        $currency = $course->getCurrencyForLocation($location);

        $discountAmount = 0;
        $finalPrice = $originalPrice;
        $promoCodeObj = null;
        $influencerId = null;
        $commissionAmount = 0;

        if (!empty($validated['promo_code'])) {
            $codeStr = strtoupper(trim($validated['promo_code']));
            $candidatePromo = PromoCode::with('coursePrices')->where('code', $codeStr)->first();

            if ($candidatePromo && $candidatePromo->isValidForCourse($course->id, $currency)) {
                $promoCodeObj = $candidatePromo;
                $pricing = $promoCodeObj->calculatePricing($originalPrice, $course->id, $currency);
                $discountAmount = $pricing['discount_amount'];
                $finalPrice = $pricing['final_price'];

                $influencerId = $promoCodeObj->isFixedPrice() ? null : $promoCodeObj->influencer_id;
                $commissionPercent = $promoCodeObj->isFixedPrice() ? 0.0 : (float) $promoCodeObj->commission_percent;
                $commissionAmount = $influencerId
                    ? (int) round(($finalPrice * $commissionPercent) / 100)
                    : 0;

                // Increment usage counter
                $promoCodeObj->increment('times_used');
            }
        }

        // Generate unique reference number
        $refNo = 'DH-' . date('Y') . '-' . strtoupper(Str::random(6));

        $application = Application::create([
            'reference_no' => $refNo,
            'full_name' => $validated['full_name'],
            'email' => $validated['email'],
            'phone_code' => $validated['phone_code'],
            'phone' => $validated['phone'],
            'course_id' => $course->id,
            'location' => $location,
            'schedule' => $validated['schedule'],
            'experience' => $validated['experience'] ?? 'Beginner',
            'notes' => $validated['notes'] ?? null,
            'currency' => $currency,
            'original_price' => $originalPrice,
            'discount_amount' => $discountAmount,
            'final_price' => $finalPrice,
            'promo_code_id' => $promoCodeObj ? $promoCodeObj->id : null,
            'influencer_id' => $influencerId,
            'commission_amount' => $commissionAmount,
            'payment_status' => 'pending_verification',
            'payout_status' => 'unearned',
        ]);

        $iframeUrl = null;
        $checkoutError = null;
        $requiresOnlineCheckout = ($currency === 'RWF');

        if ($application->final_price > 0) {
            if ($requiresOnlineCheckout) {
                $payment = null;

                try {
                    $payment = Payment::create([
                        'application_id' => $application->id,
                        'provider' => 'weflexfy',
                        'currency' => 'RWF',
                        'amount' => $application->final_price,
                        'status' => 'initiating',
                    ]);
                    $checkout = $payments->initiate($application, $payment);
                    $iframeUrl = $checkout['iframe_url'];
                } catch (\Throwable $e) {
                    $payment?->update([
                        'status' => 'failed',
                        'failure_reason' => 'Checkout could not be initiated.',
                    ]);
                    $checkoutError = 'Online checkout could not start. Admissions will contact you to help complete payment.';
                    logger()->error('WeFlexfy checkout initiation failed.', [
                        'application_reference' => $application->reference_no,
                        'payment_id' => $payment?->id,
                        'error' => $e->getMessage(),
                    ]);
                }
            } else {
                $payments->sendMailSafely(
                    fn () => Mail::to(config('mail.from.address', 'admissions@divahouse.com'))->send(new NewApplicationAdminMail($application)),
                    'admin notification (manual local payment)',
                    $refNo
                );
            }
        } else {
            $application->update([
                'payment_status' => 'verified_paid',
                'payout_status' => $application->influencer_id ? 'confirmed' : 'unearned',
                'verified_at' => now(),
            ]);
        }

        // Send confirmation emails only after tuition is verified/paid (never before checkout payment succeeds)
        if ($application->payment_status === 'verified_paid') {
            $payments->sendMailSafely(
                fn () => Mail::to($application->email)->send(new ApplicationConfirmationStudentMail($application, null)),
                'student confirmation',
                $refNo
            );

            $payments->sendMailSafely(
                fn () => Mail::to(config('mail.from.address', 'admissions@divahouse.com'))->send(new NewApplicationAdminMail($application)),
                'admin notification',
                $refNo
            );

            if ($application->influencer && $application->influencer->email) {
                $payments->sendMailSafely(
                    fn () => Mail::to($application->influencer->email)->send(new PromoCodeUsedInfluencerMail($application)),
                    'influencer referral',
                    $refNo
                );
            }
        }

        $statusUrl = URL::temporarySignedRoute('apply.status', now()->addHours(24), ['reference' => $application->reference_no], absolute: false);
        $retryUrl = URL::temporarySignedRoute('apply.retry', now()->addHours(24), ['reference' => $application->reference_no], absolute: false);

        return response()->json([
            'success' => true,
            'reference_no' => $application->reference_no,
            'full_name' => $application->full_name,
            'email' => $application->email,
            'course_name' => $course->name,
            'location' => $application->location,
            'schedule' => $application->schedule,
            'currency' => $application->currency,
            'original_price' => $application->original_price,
            'discount_amount' => $application->discount_amount,
            'final_price' => $application->final_price,
            'payment_status' => $application->payment_status === 'verified_paid' ? 'paid' : 'pending',
            'payment_mode' => $requiresOnlineCheckout ? 'online' : 'manual_contact',
            'iframe_url' => $iframeUrl,
            'checkout_error' => $checkoutError,
            'status_url' => $statusUrl,
            'retry_url' => $retryUrl,
        ]);
    }

    public function status(Request $request, string $reference, WeflexfyPaymentService $payments)
    {
        if (!$request->hasValidSignature(false)) {
            abort(403);
        }

        $application = Application::where('reference_no', $reference)
            ->with('latestPayment')
            ->firstOrFail();

        $latestPayment = $application->latestPayment;

        if (
            $application->payment_status !== 'verified_paid'
            && $latestPayment
            && in_array($latestPayment->status, ['pending', 'initiating'], true)
            && $latestPayment->request_token
        ) {
            $payments->syncPaymentStatus($latestPayment);
            $application->refresh()->load('latestPayment');
            $latestPayment = $application->latestPayment;
        }

        if ($application->payment_status === 'verified_paid') {
            $state = 'paid';
        } elseif ($latestPayment?->status === 'failed') {
            $state = 'failed';
        } else {
            $state = 'pending';
        }

        return response()->json([
            'reference_no' => $application->reference_no,
            'payment_status' => $state,
            'iframe_url' => $latestPayment?->iframe_url,
            'payment_method' => $latestPayment?->payment_method,
            'failure_reason' => $latestPayment?->failure_reason,
        ]);
    }

    public function retryPayment(Request $request, string $reference, WeflexfyPaymentService $payments)
    {
        if (!$request->hasValidSignature(false)) {
            abort(403);
        }

        $application = Application::where('reference_no', $reference)
            ->with('latestPayment')
            ->firstOrFail();

        $latestPayment = $application->latestPayment;
        if (
            $application->payment_status !== 'verified_paid'
            && $latestPayment
            && in_array($latestPayment->status, ['pending', 'initiating'], true)
            && $latestPayment->request_token
        ) {
            $payments->syncPaymentStatus($latestPayment);
            $application->refresh();
        }

        if ($application->payment_status === 'verified_paid' || $application->final_price <= 0) {
            return response()->json([
                'success' => true,
                'payment_status' => 'paid',
                'iframe_url' => null,
                'checkout_error' => null,
            ]);
        }

        if ($application->currency !== 'RWF') {
            return response()->json([
                'success' => false,
                'payment_status' => 'manual_contact',
                'iframe_url' => null,
                'checkout_error' => 'Please contact our admissions team at +254 118 465 054 or +250 780 159 059 for local payment instructions.',
            ], 422);
        }

        $payment = null;
        $iframeUrl = null;
        $checkoutError = null;

        try {
            $payment = Payment::create([
                'application_id' => $application->id,
                'provider' => 'weflexfy',
                'currency' => 'RWF',
                'amount' => $application->final_price,
                'status' => 'initiating',
            ]);
            $checkout = $payments->initiate($application, $payment);
            $iframeUrl = $checkout['iframe_url'];
        } catch (\Throwable $e) {
            $payment?->update([
                'status' => 'failed',
                'failure_reason' => 'Checkout could not be initiated.',
            ]);
            $checkoutError = 'Online checkout could not start. Admissions will contact you to help complete payment.';
            logger()->error('WeFlexfy checkout retry failed.', [
                'application_reference' => $application->reference_no,
                'payment_id' => $payment?->id,
                'error' => $e->getMessage(),
            ]);
        }

        return response()->json([
            'success' => $iframeUrl !== null,
            'payment_status' => $iframeUrl ? 'pending' : 'failed',
            'iframe_url' => $iframeUrl,
            'checkout_error' => $checkoutError,
        ]);
    }
}
