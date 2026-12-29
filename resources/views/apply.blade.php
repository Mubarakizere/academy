<!DOCTYPE html>
<html lang="en" class="scroll-smooth">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Apply for Next Intake | Diva House Beauty Academy</title>
    <meta name="description"
        content="Submit your student intake application for Lashes Artistry or Pro Makeup Masterclass at Diva House Beauty Academy in Kigali (Rwanda), Nairobi (Kenya), or Mombasa (Kenya).">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Outfit:wght@600;700;800;900&display=swap"
        rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        [x-cloak] { display: none !important; }
        body { font-family: 'Inter', sans-serif; }
        h1, h2, h3, .font-heading { font-family: 'Outfit', sans-serif; }
    </style>
</head>

<body class="antialiased bg-slate-50/50 text-slate-900 selection:bg-yellow-400 selection:text-slate-950">

    {{-- ====== APPLICATION PAGE WRAPPER ====== --}}
    @php
        $coursesJson = $courses->map(function($c) {
            return [
                'id' => $c->id,
                'name' => $c->name,
                'slug' => $c->slug,
                'price_rwf' => $c->price_rwf,
                'price_kes' => $c->price_kes,
                'price_tzs' => $c->price_tzs,
            ];
        })->values();
    @endphp

    <div class="min-h-screen flex flex-col bg-slate-50/50" x-data="{
        step: 1,
        coursesData: {{ json_encode($coursesJson) }},
        selectedCourseId: {{ $courses->first() ? $courses->first()->id : 'null' }},
        location: 'Kigali',
        schedule: 'fulltime',
        fullName: '',
        email: '',
        phoneCode: '+250',
        phone: '',
        experience: 'Beginner',
        notes: '',
        promoCode: '',
        appliedPromoCode: '',
        promoApplied: false,
        promoLoading: false,
        promoMessage: '',
        discountType: 'percent',
        fixedPrice: null,
        discountAmount: 0,
        finalPrice: 0,
        originalPrice: 0,
        currency: 'RWF',
        submitted: false,
        submitting: false,
        retrying: false,
        viewState: 'form',
        resultData: null,
        checkoutStatus: 'waiting',
        checkoutMessage: '',
        pollTimer: null,
        successNotifiedAt: null,

        get currentCourse() {
            return this.coursesData.find(c => c.id === this.selectedCourseId) || this.coursesData[0];
        },

        stopPolling() {
            if (this.pollTimer) {
                clearInterval(this.pollTimer);
                this.pollTimer = null;
            }
        },

        startPolling() {
            this.stopPolling();
            if (!this.resultData?.status_url) return;
            this.pollTimer = setInterval(() => this.pollPaymentStatus(), 3000);
        },

        async pollPaymentStatus(manual = false) {
            if (!this.resultData?.status_url) return;
            try {
                const res = await fetch(this.resultData.status_url, {
                    headers: { 'Accept': 'application/json' }
                });
                if (!res.ok) return;
                const data = await res.json();
                if (data.payment_status === 'paid') {
                    this.stopPolling();
                    this.checkoutStatus = 'paid';
                    this.viewState = 'congratulations';
                    window.scrollTo({ top: 0, behavior: 'smooth' });
                    return;
                }
                if (data.payment_status === 'failed') {
                    this.stopPolling();
                    this.checkoutStatus = 'failed';
                    this.checkoutMessage = data.failure_reason || 'The payment was declined or cancelled. Please try again.';
                    this.viewState = 'failed';
                    window.scrollTo({ top: 0, behavior: 'smooth' });
                    return;
                }
                if (manual && data.payment_status === 'pending') {
                    this.checkoutMessage = 'Still awaiting final confirmation from the payment gateway. Please wait a moment and click Check Now again.';
                }
            } catch (e) {
                if (manual) {
                    this.checkoutMessage = 'Unable to reach status server right now. Check your email or wait a moment.';
                }
            }
        },

        async retryPayment() {
            if (!this.resultData?.retry_url) return;
            this.retrying = true;
            try {
                const res = await fetch(this.resultData.retry_url, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content
                    }
                });
                const data = await res.json();
                if (res.ok && data.payment_status === 'paid') {
                    this.stopPolling();
                    this.checkoutStatus = 'paid';
                    this.viewState = 'congratulations';
                } else if (res.ok && data.iframe_url) {
                    this.resultData.iframe_url = data.iframe_url;
                    this.resultData.checkout_error = null;
                    this.checkoutStatus = 'waiting';
                    this.checkoutMessage = '';
                    this.successNotifiedAt = null;
                    this.viewState = 'payment';
                    this.startPolling();
                    window.scrollTo({ top: 0, behavior: 'smooth' });
                } else {
                    this.checkoutStatus = 'failed';
                    this.checkoutMessage = data.checkout_error || 'Online checkout could not be restarted. Please try again or contact admissions.';
                    this.viewState = 'failed';
                }
            } catch (e) {
                this.checkoutMessage = 'Connection error while restarting payment. Please try again.';
            } finally {
                this.retrying = false;
            }
        },

        updatePricing() {
            const isKenya = this.location === 'Nairobi' || this.location === 'Mombasa';
            const isTanzania = this.location === 'Dar es Salaam';
            this.currency = isKenya ? 'KES' : (isTanzania ? 'TZS' : 'RWF');
            this.originalPrice = this.currentCourse
                ? (isKenya ? this.currentCourse.price_kes : (isTanzania ? this.currentCourse.price_tzs : this.currentCourse.price_rwf))
                : (isKenya ? 30000 : (isTanzania ? 650000 : 350000));
            if (!this.promoApplied) {
                this.finalPrice = this.originalPrice;
                this.discountAmount = 0;
                this.discountType = 'percent';
                this.fixedPrice = null;
            } else {
                this.validatePromo();
            }
        },

        async validatePromo() {
            if (!this.promoCode) {
                this.promoApplied = false;
                this.appliedPromoCode = '';
                this.promoMessage = '';
                this.discountType = 'percent';
                this.fixedPrice = null;
                this.updatePricing();
                return;
            }
            this.promoLoading = true;
            this.promoMessage = '';
            try {
                const res = await fetch('{{ route('apply.validate-code') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content
                    },
                    body: JSON.stringify({
                        code: this.promoCode,
                        course_id: this.selectedCourseId,
                        location: this.location
                    })
                });
                const data = await res.json();
                if (res.ok && data.valid) {
                    this.promoApplied = true;
                    this.appliedPromoCode = data.code || this.promoCode.trim().toUpperCase();
                    this.discountType = data.discount_type || 'percent';
                    this.fixedPrice = data.fixed_price ?? null;
                    this.discountAmount = data.discount_amount;
                    this.finalPrice = data.final_price;
                    this.originalPrice = data.original_price;
                    this.currency = data.currency;
                    this.promoMessage = data.message;
                } else {
                    this.promoApplied = false;
                    this.appliedPromoCode = '';
                    this.discountType = 'percent';
                    this.fixedPrice = null;
                    this.discountAmount = 0;
                    this.finalPrice = this.originalPrice;
                    this.promoMessage = data.message || 'Invalid promo code';
                }
            } catch (err) {
                this.promoMessage = 'Error validating code. Please try again.';
            } finally {
                this.promoLoading = false;
            }
        },

        async submitForm() {
            if (!this.fullName || !this.email || !this.phone) {
                alert('Please fill out all required contact fields (Name, Email, and Phone).');
                return;
            }
            this.submitting = true;
            try {
                const res = await fetch('{{ route('apply.submit') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content
                    },
                    body: JSON.stringify({
                        full_name: this.fullName,
                        email: this.email,
                        phone_code: this.phoneCode,
                        phone: this.phone,
                        course_id: this.selectedCourseId,
                        location: this.location,
                        schedule: this.schedule,
                        experience: this.experience,
                        notes: this.notes,
                        promo_code: this.promoApplied ? this.appliedPromoCode : ''
                    })
                });
                const data = await res.json();
                if (res.ok && data.success) {
                    this.resultData = data;
                    this.submitted = true;
                    this.successNotifiedAt = null;
                    if (Number(data.final_price) === 0 || data.payment_status === 'paid') {
                        this.checkoutStatus = 'paid';
                        this.viewState = 'congratulations';
                    } else if (data.payment_mode === 'manual_contact') {
                        this.checkoutStatus = 'manual_contact';
                        this.checkoutMessage = '';
                        this.viewState = 'manual_contact';
                    } else if (data.iframe_url) {
                        this.checkoutStatus = 'waiting';
                        this.checkoutMessage = '';
                        this.viewState = 'payment';
                        this.startPolling();
                    } else {
                        this.checkoutStatus = 'failed';
                        this.checkoutMessage = data.checkout_error || 'Online checkout could not start. Admissions will contact you to help complete payment.';
                        this.viewState = 'failed';
                    }
                    window.scrollTo({ top: 0, behavior: 'smooth' });
                } else {
                    alert(data.message || 'Submission failed. Please check form fields.');
                }
            } catch (err) {
                alert('Submission error. Please check your internet connection.');
            } finally {
                this.submitting = false;
            }
        }
    }" x-init="
        updatePricing();
        $watch('location', () => updatePricing());
        $watch('selectedCourseId', () => updatePricing());
        window.addEventListener('message', (event) => {
            if (!resultData?.iframe_url || event.source !== $refs.paymentFrame?.contentWindow) return;
            let isTrustedOrigin = false;
            try {
                const originUrl = new URL(event.origin);
                const iframeOrigin = new URL(resultData.iframe_url).origin;
                isTrustedOrigin = event.origin === iframeOrigin || (
                    originUrl.protocol === 'https:' &&
                    (originUrl.hostname === 'weflexfy.com' || originUrl.hostname.endsWith('.weflexfy.com'))
                );
            } catch (e) {
                isTrustedOrigin = false;
            }
            if (!isTrustedOrigin || event.data?.type !== 'PAYMENT_STATUS') return;
            if (event.data.status === 'init') {
                if (checkoutStatus === 'waiting') checkoutStatus = 'ready';
            } else if (event.data.status === 'success') {
                checkoutStatus = 'verifying';
                checkoutMessage = 'Payment submitted! Confirming your payment status...';
                successNotifiedAt = Date.now();
                pollPaymentStatus(true);
            } else if (event.data.status === 'failed') {
                stopPolling();
                checkoutStatus = 'failed';
                checkoutMessage = 'Your payment was not completed or was declined. Please try again.';
                viewState = 'failed';
                window.scrollTo({ top: 0, behavior: 'smooth' });
            } else if (event.data.status === 'close') {
                if (checkoutStatus !== 'verifying' && checkoutStatus !== 'paid') {
                    pollPaymentStatus();
                    checkoutStatus = 'closed';
                    checkoutMessage = 'Payment window was closed before completing payment.';
                }
            }
        });
    ">
        {{-- ====== NAVBAR & COMPACT PAGE HEADER (HIDDEN DURING PAYMENT) ====== --}}
        <div x-show="!submitted || viewState !== 'payment'">
            <x-navbar />

            <section class="bg-gradient-to-b from-amber-100/50 via-amber-50/20 to-slate-50 py-4 sm:py-5 border-b border-slate-200/80">
                <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 text-center sm:text-left">
                    <div>
                        <h1 class="text-xl sm:text-2xl font-extrabold text-slate-900 font-heading tracking-tight">
                            Apply for Upcoming Intake
                        </h1>
                        <p class="text-slate-600 text-xs font-medium">
                            Select your program, campus &amp; schedule in 2 quick steps.
                        </p>
                    </div>
                    <div class="inline-flex items-center self-center sm:self-auto gap-1.5 bg-yellow-400 text-slate-950 rounded-full px-3 py-1 font-extrabold text-[10px] uppercase tracking-wider shadow-xs shrink-0">
                        <span class="w-1.5 h-1.5 rounded-full bg-slate-950 animate-pulse"></span>
                        <span>Open · Rwanda, Kenya &amp; Tanzania</span>
                    </div>
                </div>
            </section>
        </div>

        <section :class="submitted && viewState === 'payment' ? 'flex-1 flex items-center justify-center py-4' : 'py-5 sm:py-7 flex-1'">
        <div :class="submitted && viewState === 'payment' ? 'w-full max-w-[505px] mx-auto px-2' : 'w-full max-w-4xl mx-auto px-4 sm:px-6 lg:px-8'">

            {{-- STEP 3A: CLEAN WEFLEXFY PAYMENT FRAME ONLY --}}
            <div x-show="submitted && viewState === 'payment'" x-cloak class="w-full max-w-[505px] mx-auto">
                <div x-show="checkoutStatus === 'closed'" x-cloak class="bg-white rounded-2xl p-6 border border-slate-200 shadow-lg text-center space-y-4">
                    <p class="text-sm font-bold text-slate-900">Checkout window was closed</p>
                    <p class="text-xs text-slate-600" x-text="checkoutMessage"></p>
                    <div class="flex justify-center gap-3">
                        <button type="button" @click="retryPayment()" :disabled="retrying" class="px-5 py-2.5 rounded-xl bg-yellow-400 hover:bg-yellow-300 text-slate-950 text-xs font-extrabold uppercase">
                            <span x-show="!retrying">Reopen Payment</span>
                            <span x-show="retrying" x-cloak>Loading...</span>
                        </button>
                    </div>
                </div>

                <iframe x-show="checkoutStatus !== 'closed'" x-ref="paymentFrame" :src="resultData?.iframe_url" title="Secure Weflexfy checkout" class="w-full h-[650px] sm:h-[670px] rounded-2xl border-0 bg-transparent block" allow="payment *" referrerpolicy="strict-origin-when-cross-origin"></iframe>
            </div>

            {{-- STEP 3B: PAYMENT FAILED STATE --}}
            <div x-show="submitted && viewState === 'failed'" x-cloak class="bg-white rounded-3xl p-8 sm:p-12 border border-rose-200 shadow-xl text-center space-y-6">
                <div class="w-20 h-20 bg-rose-100 text-rose-700 rounded-full flex items-center justify-center mx-auto text-3xl font-extrabold shadow-inner">
                    ✕
                </div>
                <div class="space-y-2">
                    <span class="text-xs font-extrabold uppercase tracking-widest bg-rose-50 text-rose-700 px-3 py-1 rounded-full border border-rose-200">
                        Payment Not Completed
                    </span>
                    <h2 class="text-3xl sm:text-4xl font-extrabold text-slate-900 font-heading" x-text="resultData?.checkout_error ? 'Online Checkout Unavailable' : 'Payment Failed'">
                    </h2>
                    <p class="text-slate-600 text-sm sm:text-base max-w-lg mx-auto font-medium leading-relaxed" x-text="checkoutMessage || 'We could not complete your tuition payment. Your application is saved so you can retry payment below.'">
                    </p>
                </div>

                <div class="bg-slate-50 rounded-2xl p-6 border border-slate-200/80 text-left max-w-md mx-auto space-y-2.5 text-xs">
                    <div class="flex justify-between border-b border-slate-200/60 pb-2">
                        <span class="text-slate-500 font-semibold">Reference Number:</span>
                        <strong class="text-amber-600 font-bold font-mono" x-text="resultData ? resultData.reference_no : ''"></strong>
                    </div>
                    <div class="flex justify-between border-b border-slate-200/60 pb-2">
                        <span class="text-slate-500 font-semibold">Program:</span>
                        <strong class="text-slate-900 font-bold" x-text="currentCourse ? currentCourse.name : ''"></strong>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-500 font-semibold">Payable Amount:</span>
                        <strong class="text-rose-700 font-extrabold" x-text="(resultData ? Number(resultData.final_price).toLocaleString() : 0) + ' ' + currency"></strong>
                    </div>
                </div>

                <div class="bg-sky-50 border border-sky-200 rounded-2xl p-4 text-left max-w-md mx-auto text-xs text-sky-950 leading-relaxed">
                    <strong>Application Saved:</strong> Your reference number is reserved. Complete tuition payment below to confirm your seat and receive your confirmation email, or contact admissions on WhatsApp (<strong x-text="phoneCode + ' ' + phone"></strong>).
                </div>

                <div class="pt-2 flex flex-wrap justify-center gap-4">
                    <button type="button" @click="retryPayment()" :disabled="retrying" class="inline-flex items-center gap-2 bg-yellow-400 hover:bg-yellow-300 text-slate-950 font-extrabold px-8 py-3.5 rounded-xl shadow-md text-xs uppercase tracking-wider">
                        <span x-show="!retrying">Try Payment Again →</span>
                        <span x-show="retrying" x-cloak>Starting Checkout...</span>
                    </button>
                    <a href="{{ route('home') }}" class="inline-flex items-center gap-2 bg-slate-100 hover:bg-slate-200 text-slate-900 font-extrabold px-8 py-3.5 rounded-xl text-xs uppercase tracking-wider">
                        Return to Homepage
                    </a>
                </div>
            </div>

            {{-- STEP 3C: CONGRATULATIONS STATE (SHOWN ONLY AFTER PAYMENT SUCCESS OR ZERO TUITION) --}}
            <div x-show="submitted && viewState === 'congratulations'" x-cloak class="bg-white rounded-3xl p-8 sm:p-12 border border-emerald-200 shadow-xl text-center space-y-6">
                <div class="w-20 h-20 bg-emerald-100 text-emerald-700 rounded-full flex items-center justify-center mx-auto text-3xl font-extrabold shadow-inner">
                    ✓
                </div>
                <div class="space-y-2">
                    <span class="text-xs font-extrabold uppercase tracking-widest bg-emerald-50 text-emerald-700 px-3 py-1 rounded-full border border-emerald-200" x-text="resultData && Number(resultData.final_price) === 0 ? 'Tuition Covered · Seat Confirmed' : 'Payment Successful · Seat Confirmed'">
                    </span>
                    <h2 class="text-3xl sm:text-4xl font-extrabold text-slate-900 font-heading">
                        Congratulations, <span x-text="fullName"></span>!
                    </h2>
                    <p class="text-slate-600 text-sm sm:text-base max-w-lg mx-auto font-medium leading-relaxed">
                        Your tuition payment for application <strong class="text-amber-600" x-text="resultData ? resultData.reference_no : ''"></strong> is complete and your seat is reserved.
                    </p>
                </div>

                <div class="bg-slate-50 rounded-2xl p-6 border border-slate-200/80 text-left max-w-md mx-auto space-y-3 text-xs">
                    <div class="flex justify-between border-b border-slate-200/60 pb-2">
                        <span class="text-slate-500 font-semibold">Reference Number:</span>
                        <strong class="text-amber-600 font-bold" x-text="resultData ? resultData.reference_no : ''"></strong>
                    </div>
                    <div class="flex justify-between border-b border-slate-200/60 pb-2">
                        <span class="text-slate-500 font-semibold">Program:</span>
                        <strong class="text-slate-900 font-bold" x-text="currentCourse ? currentCourse.name : ''"></strong>
                    </div>
                    <div class="flex justify-between border-b border-slate-200/60 pb-2">
                        <span class="text-slate-500 font-semibold">Campus Location:</span>
                        <strong class="text-slate-900 font-bold" x-text="location + ' Studio'"></strong>
                    </div>
                    <div class="flex justify-between border-b border-slate-200/60 pb-2">
                        <span class="text-slate-500 font-semibold">Schedule Track:</span>
                        <strong class="text-slate-900 font-bold" x-text="schedule === 'fulltime' ? 'Full-Time Weekday' : (schedule === 'evening' ? 'Evening Masterclass' : 'Weekend Intensive')"></strong>
                    </div>
                    
                    {{-- Financial Breakdown --}}
                    <div class="pt-2 border-t border-slate-200 space-y-1.5">
                        <div class="flex justify-between">
                            <span class="text-slate-500 font-semibold">Original Tuition:</span>
                            <span class="text-slate-900 font-bold" x-text="(resultData ? Number(resultData.original_price).toLocaleString() : 0) + ' ' + currency"></span>
                        </div>
                        <template x-if="resultData && resultData.discount_amount > 0">
                            <div class="flex justify-between text-emerald-600">
                                <span class="font-semibold">Promo Discount Applied:</span>
                                <span class="font-bold" x-text="'- ' + Number(resultData.discount_amount).toLocaleString() + ' ' + currency"></span>
                            </div>
                        </template>
                        <div class="flex justify-between pt-1 text-sm border-t border-slate-200">
                            <span class="text-slate-900 font-extrabold">Total Tuition Paid:</span>
                            <strong class="text-emerald-600 font-extrabold" x-text="(resultData ? Number(resultData.final_price).toLocaleString() : 0) + ' ' + currency"></strong>
                        </div>
                    </div>
                </div>

                <div class="bg-emerald-50/80 rounded-2xl p-4 border border-emerald-200 text-left max-w-md mx-auto space-y-1">
                    <p class="text-xs font-bold text-emerald-900">Check Your Email (Inbox &amp; Spam)</p>
                    <p class="text-[11px] text-emerald-800 leading-relaxed font-medium">
                        We sent your confirmation receipt to <strong x-text="email"></strong>. Please check both your <strong>Inbox</strong> and <strong>Spam / Junk folder</strong> so you don’t miss your studio onboarding details.
                    </p>
                </div>

                <div class="pt-4 flex flex-wrap justify-center gap-4">
                    <a href="{{ route('home') }}" class="inline-flex items-center gap-2 bg-slate-950 hover:bg-slate-900 text-white font-extrabold px-8 py-3.5 rounded-xl shadow-md text-xs uppercase tracking-wider">
                        Return to Homepage
                    </a>
                    <a href="{{ route('courses') }}" class="inline-flex items-center gap-2 bg-slate-100 hover:bg-slate-200 text-slate-900 font-extrabold px-8 py-3.5 rounded-xl text-xs uppercase tracking-wider">
                        View Course Details
                    </a>
                </div>
            </div>

            {{-- STEP 3D: MANUAL LOCAL PAYMENT INSTRUCTIONS (NON-RWANDA) --}}
            <div x-show="submitted && viewState === 'manual_contact'" x-cloak class="bg-white rounded-3xl p-8 sm:p-12 border border-amber-200 shadow-xl text-center space-y-6">
                <div class="w-20 h-20 bg-amber-100 text-amber-700 rounded-full flex items-center justify-center mx-auto text-3xl font-extrabold shadow-inner">
                    ✓
                </div>
                <div class="space-y-2">
                    <span class="text-xs font-extrabold uppercase tracking-widest bg-amber-50 text-amber-800 px-3 py-1 rounded-full border border-amber-200">
                        Application Received · Local Payment
                    </span>
                    <h2 class="text-3xl sm:text-4xl font-extrabold text-slate-900 font-heading">
                        Thank you, <span x-text="fullName"></span>!
                    </h2>
                    <p class="text-slate-600 text-sm sm:text-base max-w-lg mx-auto font-medium leading-relaxed">
                        Your application <strong class="text-amber-600" x-text="resultData ? resultData.reference_no : ''"></strong> for <strong class="text-slate-900" x-text="location + ' Studio'"></strong> has been saved.
                    </p>
                </div>

                <div class="bg-slate-50 rounded-2xl p-6 border border-slate-200/80 text-left max-w-md mx-auto space-y-3 text-xs">
                    <div class="flex justify-between border-b border-slate-200/60 pb-2">
                        <span class="text-slate-500 font-semibold">Reference Number:</span>
                        <strong class="text-amber-600 font-bold font-mono" x-text="resultData ? resultData.reference_no : ''"></strong>
                    </div>
                    <div class="flex justify-between border-b border-slate-200/60 pb-2">
                        <span class="text-slate-500 font-semibold">Program:</span>
                        <strong class="text-slate-900 font-bold" x-text="currentCourse ? currentCourse.name : ''"></strong>
                    </div>
                    <div class="flex justify-between border-b border-slate-200/60 pb-2">
                        <span class="text-slate-500 font-semibold">Campus Location:</span>
                        <strong class="text-slate-900 font-bold" x-text="location + ' Studio'"></strong>
                    </div>
                    <div class="pt-2 border-t border-slate-200 space-y-1.5">
                        <div class="flex justify-between">
                            <span class="text-slate-500 font-semibold">Original Tuition:</span>
                            <span class="text-slate-900 font-bold" x-text="(resultData ? Number(resultData.original_price).toLocaleString() : 0) + ' ' + currency"></span>
                        </div>
                        <template x-if="resultData && resultData.discount_amount > 0">
                            <div class="flex justify-between text-emerald-600">
                                <span class="font-semibold">Promo Discount Applied:</span>
                                <span class="font-bold" x-text="'- ' + Number(resultData.discount_amount).toLocaleString() + ' ' + currency"></span>
                            </div>
                        </template>
                        <div class="flex justify-between pt-1 text-sm border-t border-slate-200">
                            <span class="text-slate-900 font-extrabold">Total Tuition Due:</span>
                            <strong class="text-amber-700 font-extrabold" x-text="(resultData ? Number(resultData.final_price).toLocaleString() : 0) + ' ' + currency"></strong>
                        </div>
                    </div>
                </div>

                <div class="bg-amber-50 border border-amber-200 rounded-2xl p-5 text-left max-w-md mx-auto text-xs text-amber-950 leading-relaxed space-y-3">
                    <p class="font-extrabold text-sm text-slate-900">How to Complete Your Payment</p>
                    <p>
                        Please contact our admissions team on <strong class="text-slate-900">+254 118 465 054</strong> or <strong class="text-slate-900">+250 780 159 059</strong> with your Reference Number (<strong class="font-mono text-amber-700" x-text="resultData ? resultData.reference_no : ''"></strong>) so we can guide you on how to send your payment locally and confirm your seat.
                    </p>
                    <div class="flex flex-wrap gap-2 pt-1">
                        <a href="tel:+254118465054" class="inline-flex items-center gap-1.5 bg-slate-900 hover:bg-slate-800 text-white font-extrabold px-3.5 py-2 rounded-xl text-[11px] uppercase tracking-wider">
                            Call +254 118 465 054
                        </a>
                        <a href="tel:+250780159059" class="inline-flex items-center gap-1.5 bg-slate-900 hover:bg-slate-800 text-white font-extrabold px-3.5 py-2 rounded-xl text-[11px] uppercase tracking-wider">
                            Call +250 780 159 059
                        </a>
                        <a :href="'https://wa.me/254118465054?text=' + encodeURIComponent('Hello Diva House Academy, I just submitted application ' + (resultData ? resultData.reference_no : '') + ' for ' + location + ' Studio (' + (resultData ? Number(resultData.final_price).toLocaleString() : 0) + ' ' + currency + '). Please guide me on how to pay.')"
                            target="_blank" rel="noopener"
                            class="inline-flex items-center gap-1.5 bg-emerald-600 hover:bg-emerald-500 text-white font-extrabold px-3.5 py-2 rounded-xl text-[11px] uppercase tracking-wider">
                            WhatsApp (+254)
                        </a>
                        <a :href="'https://wa.me/250780159059?text=' + encodeURIComponent('Hello Diva House Academy, I just submitted application ' + (resultData ? resultData.reference_no : '') + ' for ' + location + ' Studio (' + (resultData ? Number(resultData.final_price).toLocaleString() : 0) + ' ' + currency + '). Please guide me on how to pay.')"
                            target="_blank" rel="noopener"
                            class="inline-flex items-center gap-1.5 bg-emerald-600 hover:bg-emerald-500 text-white font-extrabold px-3.5 py-2 rounded-xl text-[11px] uppercase tracking-wider">
                            WhatsApp (+250)
                        </a>
                    </div>
                </div>

                <div class="pt-2 flex flex-wrap justify-center gap-4">
                    <a href="{{ route('home') }}" class="inline-flex items-center gap-2 bg-slate-100 hover:bg-slate-200 text-slate-900 font-extrabold px-8 py-3.5 rounded-xl text-xs uppercase tracking-wider">
                        Return to Homepage
                    </a>
                </div>
            </div>

            {{-- MAIN FORM CONTAINER --}}
            <div x-show="!submitted" class="bg-white rounded-2xl sm:rounded-3xl border border-slate-200/80 shadow-lg p-5 sm:p-7 space-y-5">
                
                {{-- Step Progress Bar --}}
                <div class="flex items-center justify-between pb-4 border-b border-slate-100">
                    <div class="flex items-center gap-2.5">
                        <span :class="step === 1 ? 'bg-yellow-400 text-slate-950 font-extrabold' : 'bg-emerald-500 text-white font-extrabold'"
                            class="w-7 h-7 rounded-full flex items-center justify-center text-xs shadow-xs">
                            <template x-if="step === 1"><span>1</span></template>
                            <template x-if="step === 2"><span>✓</span></template>
                        </span>
                        <div>
                            <p class="text-xs font-bold text-slate-900 font-heading">Step 1: Program & Location</p>
                            <p class="text-[11px] text-slate-500 hidden sm:block">Select course, studio, & schedule</p>
                        </div>
                    </div>

                    <div class="w-10 sm:w-24 h-0.5 bg-slate-200"></div>

                    <div class="flex items-center gap-2.5">
                        <span :class="step === 2 ? 'bg-yellow-400 text-slate-950 font-extrabold' : 'bg-slate-200 text-slate-500 font-bold'"
                            class="w-7 h-7 rounded-full flex items-center justify-center text-xs">
                            2
                        </span>
                        <div>
                            <p class="text-xs font-bold text-slate-900 font-heading">Step 2: Contact & Pricing</p>
                            <p class="text-[11px] text-slate-500 hidden sm:block">Details & promo discounts</p>
                        </div>
                    </div>
                </div>

                {{-- STEP 1: PROGRAM & LOCATION SELECTOR --}}
                <div x-show="step === 1" class="space-y-5">
                    
                    {{-- Course Selection Cards --}}
                    <div class="space-y-2.5">
                        <label class="block text-xs font-extrabold text-slate-900 uppercase tracking-wider font-heading">
                            1. Select Masterclass Program *
                        </label>
                        <div class="grid gap-3 @if($courses->count() >= 3) sm:grid-cols-2 lg:grid-cols-3 @else sm:grid-cols-2 @endif">
                            @forelse($courses as $c)
                            <div @click="selectedCourseId = {{ $c->id }}"
                                :class="selectedCourseId === {{ $c->id }} ? 'border-amber-400 bg-amber-50/40 ring-2 ring-amber-400/50 shadow-sm' : 'border-slate-200 bg-white hover:border-slate-300'"
                                class="cursor-pointer rounded-xl border p-3.5 transition-all flex flex-col justify-between space-y-2.5 group">
                                <div class="space-y-1.5">
                                    <div class="flex items-center justify-between">
                                        <div class="flex items-center gap-1.5">
                                            <span class="text-[10px] font-extrabold uppercase bg-yellow-400 text-slate-950 px-2 py-0.5 rounded-full">Certified</span>
                                            @if($c->duration)
                                                <span class="text-[10px] font-bold uppercase bg-slate-100 text-slate-700 px-2 py-0.5 rounded-full">{{ $c->duration }}</span>
                                            @endif
                                        </div>
                                        <span x-show="selectedCourseId === {{ $c->id }}" class="w-4 h-4 rounded-full bg-amber-500 text-white font-extrabold text-[9px] flex items-center justify-center">✓</span>
                                    </div>
                                    <h3 class="text-base font-bold text-slate-900 font-heading leading-snug">{{ $c->name }}</h3>
                                    @if($c->description)
                                        <p class="text-[11px] text-slate-600 font-medium leading-snug line-clamp-2">
                                            {{ $c->description }}
                                        </p>
                                    @endif
                                </div>
                                <div class="pt-2 flex items-center justify-between border-t border-slate-100/80">
                                    <span class="text-xs font-extrabold text-slate-900"
                                        x-text="(location === 'Nairobi' || location === 'Mombasa') ? '{{ number_format($c->price_kes) }} KES' : (location === 'Dar es Salaam' ? '{{ number_format($c->price_tzs) }} TZS' : '{{ number_format($c->price_rwf) }} RWF')">
                                        {{ number_format($c->price_rwf) }} RWF
                                    </span>
                                    <span class="text-[10px] font-bold text-amber-700">Studio Kit Included →</span>
                                </div>
                            </div>
                            @empty
                            <div class="sm:col-span-2 rounded-2xl border border-amber-200 bg-amber-50 p-5 text-center text-sm font-semibold text-amber-900">
                                No programs are currently open for online booking. Please contact admissions.
                            </div>
                            @endforelse
                        </div>
                    </div>

                    {{-- Location Selection --}}
                    <div class="space-y-2.5">
                        <label class="block text-xs font-extrabold text-slate-900 uppercase tracking-wider font-heading">
                            2. Select Preferred Studio Campus *
                        </label>
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                            <button type="button" @click="location = 'Kigali'; phoneCode = '+250'"
                                :class="location === 'Kigali' ? 'bg-slate-950 text-white font-extrabold shadow-sm border-slate-950' : 'bg-slate-50 text-slate-700 border-slate-200 hover:bg-slate-100 font-semibold'"
                                class="p-3 rounded-xl border text-left transition-all space-y-0.5">
                                <div class="flex items-center justify-between">
                                    <span class="text-[10px] font-bold text-amber-400 uppercase">Rwanda Hub</span>
                                    <span class="text-[10px] bg-slate-800 text-amber-300 font-extrabold px-1.5 py-0.5 rounded">RWF</span>
                                </div>
                                <span class="text-sm font-bold font-heading block">Kigali Studio</span>
                            </button>

                            <button type="button" @click="location = 'Rubavu'; phoneCode = '+250'"
                                :class="location === 'Rubavu' ? 'bg-slate-950 text-white font-extrabold shadow-sm border-slate-950' : 'bg-slate-50 text-slate-700 border-slate-200 hover:bg-slate-100 font-semibold'"
                                class="p-3 rounded-xl border text-left transition-all space-y-0.5">
                                <div class="flex items-center justify-between">
                                    <span class="text-[10px] font-bold text-amber-400 uppercase">Rwanda Hub</span>
                                    <span class="text-[10px] bg-slate-800 text-amber-300 font-extrabold px-1.5 py-0.5 rounded">RWF</span>
                                </div>
                                <span class="text-sm font-bold font-heading block">Rubavu Studio</span>
                            </button>

                            <button type="button" @click="location = 'Nairobi'; phoneCode = '+254'"
                                :class="location === 'Nairobi' ? 'bg-slate-950 text-white font-extrabold shadow-sm border-slate-950' : 'bg-slate-50 text-slate-700 border-slate-200 hover:bg-slate-100 font-semibold'"
                                class="p-3 rounded-xl border text-left transition-all space-y-0.5">
                                <div class="flex items-center justify-between">
                                    <span class="text-[10px] font-bold text-amber-400 uppercase">Kenya Flagship</span>
                                    <span class="text-[10px] bg-slate-800 text-amber-300 font-extrabold px-1.5 py-0.5 rounded">KES</span>
                                </div>
                                <span class="text-sm font-bold font-heading block">Nairobi Hub</span>
                                <span class="text-[10px] opacity-75 block">Bihi Towers, Moi Avenue</span>
                            </button>

                            <button type="button" @click="location = 'Mombasa'; phoneCode = '+254'"
                                :class="location === 'Mombasa' ? 'bg-slate-950 text-white font-extrabold shadow-sm border-slate-950' : 'bg-slate-50 text-slate-700 border-slate-200 hover:bg-slate-100 font-semibold'"
                                class="p-3 rounded-xl border text-left transition-all space-y-0.5">
                                <div class="flex items-center justify-between">
                                    <span class="text-[10px] font-bold text-amber-400 uppercase">Kenya Coastal</span>
                                    <span class="text-[10px] bg-slate-800 text-amber-300 font-extrabold px-1.5 py-0.5 rounded">KES</span>
                                </div>
                                <span class="text-sm font-bold font-heading block">Mombasa Hub</span>
                                <span class="text-[10px] opacity-75 block">Bamburi Fisheries</span>
                            </button>

                            <button type="button" @click="location = 'Dar es Salaam'; phoneCode = '+255'"
                                :class="location === 'Dar es Salaam' ? 'bg-slate-950 text-white font-extrabold shadow-sm border-slate-950' : 'bg-slate-50 text-slate-700 border-slate-200 hover:bg-slate-100 font-semibold'"
                                class="p-3 rounded-xl border text-left transition-all space-y-0.5">
                                <div class="flex items-center justify-between">
                                    <span class="text-[10px] font-bold text-amber-400 uppercase">Tanzania Hub</span>
                                    <span class="text-[10px] bg-slate-800 text-amber-300 font-extrabold px-1.5 py-0.5 rounded">TZS</span>
                                </div>
                                <span class="text-sm font-bold font-heading block">Dar es Salaam Hub</span>
                                <span class="text-[10px] opacity-75 block">Mbuyuni</span>
                            </button>
                        </div>
                    </div>

                    {{-- Schedule Preference --}}
                    <div class="space-y-2.5">
                        <label class="block text-xs font-extrabold text-slate-900 uppercase tracking-wider font-heading">
                            3. Select Class Schedule Track *
                        </label>
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <label @click="schedule = 'fulltime'"
                                :class="schedule === 'fulltime' ? 'border-amber-400 bg-amber-50/40 text-slate-900 font-bold' : 'border-slate-200 bg-slate-50 text-slate-700'"
                                class="cursor-pointer p-3 rounded-xl border flex items-center gap-2.5 text-xs transition-all">
                                <input type="radio" name="schedule" value="fulltime" x-model="schedule" class="text-amber-500 focus:ring-amber-400">
                                <div>
                                    <span class="block font-bold">Full-Time Weekday</span>
                                    <span class="text-[11px] text-slate-500">Mon - Thu</span>
                                </div>
                            </label>

                            <label @click="schedule = 'evening'"
                                :class="schedule === 'evening' ? 'border-amber-400 bg-amber-50/40 text-slate-900 font-bold' : 'border-slate-200 bg-slate-50 text-slate-700'"
                                class="cursor-pointer p-3 rounded-xl border flex items-center gap-2.5 text-xs transition-all">
                                <input type="radio" name="schedule" value="evening" x-model="schedule" class="text-amber-500 focus:ring-amber-400">
                                <div>
                                    <span class="block font-bold">Evening Masterclass</span>
                                    <span class="text-[11px] text-slate-500">Flexible Evening</span>
                                </div>
                            </label>

                            <label @click="schedule = 'weekend'"
                                :class="schedule === 'weekend' ? 'border-amber-400 bg-amber-50/40 text-slate-900 font-bold' : 'border-slate-200 bg-slate-50 text-slate-700'"
                                class="cursor-pointer p-3 rounded-xl border flex items-center gap-2.5 text-xs transition-all">
                                <input type="radio" name="schedule" value="weekend" x-model="schedule" class="text-amber-500 focus:ring-amber-400">
                                <div>
                                    <span class="block font-bold">Weekend Intensive</span>
                                    <span class="text-[11px] text-slate-500">Sat &amp; Sun</span>
                                </div>
                            </label>
                        </div>
                    </div>

                    {{-- Next Step Button --}}
                    <div class="pt-2 flex justify-end">
                        <button type="button" @click="if (selectedCourseId) step = 2" :disabled="!selectedCourseId"
                            :class="!selectedCourseId ? 'opacity-50 cursor-not-allowed' : 'hover:bg-yellow-300'"
                            class="inline-flex items-center gap-2 bg-yellow-400 text-slate-950 font-extrabold px-6 py-3 rounded-xl shadow-md transition-all text-xs uppercase tracking-wider">
                            <span>Continue to Step 2 →</span>
                        </button>
                    </div>
                </div>

                {{-- STEP 2: STUDENT CONTACT & PROMO PRICING --}}
                <div x-show="step === 2" class="space-y-4">
                    <div class="space-y-0.5">
                        <h3 class="text-base font-bold text-slate-900 font-heading">Student Contact & Tuition Summary</h3>
                        <p class="text-xs text-slate-500">Enter your contact details and apply a promo code if you have one.</p>
                    </div>

                    <div class="space-y-3 text-xs">
                        <div class="grid sm:grid-cols-2 gap-3">
                            {{-- Full Name --}}
                            <div>
                                <label class="block font-bold text-slate-700 mb-1 uppercase tracking-wider">Full Name *</label>
                                <input type="text" x-model="fullName" placeholder="e.g. Keza Grace / Amina Wanjiku" required
                                    class="w-full rounded-xl border-slate-300 p-2.5 text-sm focus:ring-amber-400 focus:border-amber-400 bg-slate-50/50">
                            </div>

                            {{-- Email Address --}}
                            <div>
                                <label class="block font-bold text-slate-700 mb-1 uppercase tracking-wider">Email Address *</label>
                                <input type="email" x-model="email" placeholder="student@example.com" required
                                    class="w-full rounded-xl border-slate-300 p-2.5 text-sm focus:ring-amber-400 focus:border-amber-400 bg-slate-50/50">
                            </div>
                        </div>

                        <div class="grid sm:grid-cols-2 gap-3">
                            {{-- WhatsApp / Phone --}}
                            <div>
                                <label class="block font-bold text-slate-700 mb-1 uppercase tracking-wider">WhatsApp / Phone Number *</label>
                                <div class="flex gap-2">
                                    <input type="tel" x-model="phoneCode" placeholder="+250" aria-label="Phone country calling code" pattern="\+[1-9][0-9]{0,3}" maxlength="5" required
                                        class="w-20 rounded-xl border-slate-300 p-2.5 text-xs font-bold bg-slate-100 text-slate-800">
                                    <input type="tel" x-model="phone" placeholder="Phone number" required
                                        class="flex-1 rounded-xl border-slate-300 p-2.5 text-sm focus:ring-amber-400 focus:border-amber-400 bg-slate-50/50">
                                </div>
                            </div>

                            {{-- Previous Experience --}}
                            <div>
                                <label class="block font-bold text-slate-700 mb-1 uppercase tracking-wider">Prior Beauty Experience Level</label>
                                <select x-model="experience" class="w-full rounded-xl border-slate-300 p-2.5 text-xs font-semibold bg-slate-50/50">
                                    <option value="Beginner">Complete Beginner (No prior experience)</option>
                                    <option value="Self-Taught">Self-Taught / Enthusiast</option>
                                    <option value="Practicing">Practicing Beauty Technician (Upskilling)</option>
                                </select>
                            </div>
                        </div>

                        {{-- Additional Notes --}}
                        <div>
                            <label class="block font-bold text-slate-700 mb-1 uppercase tracking-wider">Questions or Additional Notes (Optional)</label>
                            <textarea x-model="notes" rows="2" placeholder="Tell us any specific questions or preferred start dates..."
                                class="w-full rounded-xl border-slate-300 p-2.5 text-xs focus:ring-amber-400 focus:border-amber-400 bg-slate-50/50"></textarea>
                        </div>

                        {{-- PROMO CODE BOX --}}
                        <div class="bg-amber-50/50 p-3.5 rounded-xl border border-amber-200/80 space-y-2">
                            <label class="block font-bold text-slate-900 uppercase tracking-wider flex items-center justify-between">
                                <span>Have a Promo Code?</span>
                                <span class="text-[10px] bg-yellow-400 text-slate-950 font-extrabold px-2 py-0.5 rounded-full">Special Pricing Available</span>
                            </label>

                            <div class="flex gap-2">
                                <input type="text" x-model="promoCode" placeholder="Enter Code (e.g. DIVA2026 / KEZA10)"
                                    @keyup.enter="validatePromo()"
                                    @input="if (promoApplied && promoCode.trim().toUpperCase() !== appliedPromoCode) { promoApplied = false; appliedPromoCode = ''; promoMessage = ''; updatePricing(); }"
                                    class="flex-1 rounded-xl border-slate-300 p-2.5 text-xs uppercase tracking-wider font-extrabold focus:ring-amber-400 focus:border-amber-400 bg-white">
                                <button type="button" @click="validatePromo()" :disabled="promoLoading"
                                    class="bg-slate-950 hover:bg-slate-900 text-white font-extrabold px-4 py-2.5 rounded-xl transition-all text-xs uppercase tracking-wider">
                                    <span x-show="!promoLoading">Apply Code</span>
                                    <span x-show="promoLoading" x-cloak>Validating...</span>
                                </button>
                            </div>

                            {{-- Promo Code Status Feedback --}}
                            <div x-show="promoMessage" x-cloak class="text-xs font-semibold">
                                <p :class="promoApplied ? 'text-emerald-700 font-bold bg-emerald-50 px-3 py-1 rounded-lg border border-emerald-200 inline-block' : 'text-rose-600 bg-rose-50 px-3 py-1 rounded-lg border border-rose-200 inline-block'" x-text="promoMessage"></p>
                            </div>
                        </div>

                        {{-- DYNAMIC DUAL PRICE BREAKDOWN BOX --}}
                        <div class="bg-slate-950 text-white p-4 rounded-xl space-y-2 shadow-md">
                            <div class="flex items-center justify-between border-b border-slate-800 pb-3">
                                <div>
                                    <h4 class="text-sm font-bold font-heading text-white">Tuition Price Calculation</h4>
                                    <p class="text-[11px] text-slate-400" x-text="location + ' Studio (' + currency + ')'"></p>
                                </div>
                                <span class="text-xs font-extrabold uppercase bg-amber-400 text-slate-950 px-3 py-1 rounded-full" x-text="currency"></span>
                            </div>

                            <div class="space-y-2 text-xs">
                                <div class="flex justify-between text-slate-400">
                                    <span>Base Tuition:</span>
                                    <span class="font-bold text-slate-200" x-text="Number(originalPrice).toLocaleString() + ' ' + currency"></span>
                                </div>

                                <div x-show="promoApplied && discountAmount > 0" x-cloak class="flex justify-between text-emerald-400 font-semibold">
                                    <span x-text="discountType === 'fixed_price' ? 'Special Promo Price Savings:' : 'Promo Discount:'"></span>
                                    <span class="font-extrabold" x-text="'- ' + Number(discountAmount).toLocaleString() + ' ' + currency"></span>
                                </div>

                                <div x-show="promoApplied && discountType === 'fixed_price'" x-cloak class="flex justify-between text-amber-300 font-semibold">
                                    <span>Promo Set Tuition Price:</span>
                                    <span class="font-extrabold" x-text="Number(finalPrice).toLocaleString() + ' ' + currency"></span>
                                </div>

                                <div class="flex justify-between items-center pt-3 border-t border-slate-800 text-sm sm:text-base">
                                    <span class="font-bold text-white">Final Payable Tuition:</span>
                                    <strong class="text-yellow-400 font-extrabold font-heading text-lg sm:text-xl" x-text="Number(finalPrice).toLocaleString() + ' ' + currency"></strong>
                                </div>

                                <div x-show="currency !== 'RWF'" x-cloak class="mt-2 rounded-lg bg-amber-400/10 border border-amber-400/30 px-3 py-2 text-[11px] text-amber-200 leading-relaxed">
                                    <strong class="text-amber-300" x-text="currency === 'KES' ? 'Local Payment (Kenya):' : 'Local Payment (Tanzania):'"></strong> After submitting your application, please contact <strong class="text-white">+254 118 465 054</strong> or <strong class="text-white">+250 780 159 059</strong> for local payment instructions.
                                </div>
                            </div>
                        </div>

                    </div>

                    {{-- Form Action Buttons --}}
                    <div class="pt-3 flex items-center justify-between border-t border-slate-100">
                        <button type="button" @click="step = 1"
                            class="px-5 py-2.5 rounded-xl text-xs font-bold text-slate-600 bg-slate-100 hover:bg-slate-200 transition-colors uppercase tracking-wider">
                            ← Back to Step 1
                        </button>
                        <button type="button" @click="submitForm()" :disabled="submitting"
                            class="inline-flex items-center gap-2 bg-yellow-400 hover:bg-yellow-300 text-slate-950 font-extrabold px-7 py-3 rounded-xl shadow-md transition-all text-xs uppercase tracking-wider">
                            <span x-show="!submitting">Submit Application →</span>
                            <span x-show="submitting" x-cloak>Submitting Application...</span>
                        </button>
                    </div>
                </div>

            </div>
        </div>
        </section>

    {{-- ====== FOOTER ====== --}}
    <footer x-show="!submitted || viewState !== 'payment'" class="bg-slate-950 text-slate-400 py-16 border-t border-slate-800/80">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-10 mb-12">
                {{-- Brand Info --}}
                <div class="space-y-4 md:col-span-1">
                    <a href="{{ route('home') }}" class="flex items-center gap-3">
                        <img src="{{ asset('images/logo.png') }}" alt="Diva House Beauty Academy Logo" class="h-10 w-auto object-contain">
                        <div>
                            <span class="text-base font-bold text-white font-heading">DIVA HOUSE BEAUTY ACADEMY</span>
                            <p class="text-xs text-yellow-400 font-semibold">East Africa Regional Training Hubs</p>
                        </div>
                    </a>
                    <p class="text-xs text-slate-400 leading-relaxed font-medium">
                        Empowering aspiring beauty professionals with hands-on certification masterclasses in Lashes Artistry and Pro Makeup across Rwanda (Kigali) and Kenya (Nairobi & Mombasa).
                    </p>
                </div>

                {{-- Quick Links --}}
                <div class="space-y-3">
                    <h4 class="text-xs font-bold text-white uppercase tracking-wider font-heading">Academy</h4>
                    <ul class="space-y-2 text-xs font-medium">
                        <li><a href="{{ route('home') }}" class="hover:text-yellow-400 transition-colors">Home</a></li>
                        <li><a href="{{ route('courses') }}" class="hover:text-yellow-400 transition-colors">Training Courses</a></li>
                        <li><a href="{{ route('campuses') }}" class="hover:text-yellow-400 transition-colors">Campuses (RW & KE)</a></li>
                        <li><a href="{{ route('certifications') }}" class="hover:text-yellow-400 transition-colors">Certification</a></li>
                        <li><a href="{{ route('apply') }}" class="hover:text-yellow-400 transition-colors">Apply for Intake</a></li>
                        <li><a href="{{ route('login') }}" class="hover:text-yellow-400 transition-colors">Student Portal</a></li>
                    </ul>
                </div>

                {{-- Locations --}}
                <div class="space-y-3">
                    <h4 class="text-xs font-bold text-white uppercase tracking-wider font-heading">Hub Locations</h4>
                    <ul class="space-y-2 text-xs font-medium text-slate-400">
                        <li><strong class="text-slate-200">Rwanda:</strong> Kigali &amp; Rubavu Campuses</li>
                        <li><strong class="text-slate-200">Kenya:</strong> Nairobi (Bihi Towers, Moi Avenue)</li>
                        <li><strong class="text-slate-200">Kenya:</strong> Mombasa (Bamburi Fisheries)</li>
                        <li><strong class="text-slate-200">Tanzania:</strong> Dar es Salaam (Mbuyuni)</li>
                    </ul>
                </div>

                {{-- Contact & Phone Numbers --}}
                <div class="space-y-3">
                    <h4 class="text-xs font-bold text-white uppercase tracking-wider font-heading">Admissions & Contact</h4>
                    <div class="space-y-3 text-xs font-medium">
                        <div class="flex flex-col space-y-0.5">
                            <span class="text-slate-400 text-[11px]">Kenya Hub (Nairobi & Mombasa):</span>
                            <a href="tel:+254118465054" class="text-yellow-400 font-bold hover:underline text-sm">+254 118 465 054</a>
                        </div>
                        <div class="flex flex-col space-y-0.5">
                            <span class="text-slate-400 text-[11px]">Rwanda Hub (Kigali):</span>
                            <a href="tel:+250780159059" class="text-yellow-400 font-bold hover:underline text-sm">+250 780 159 059</a>
                        </div>
                    </div>
                </div>
            </div>

            <div class="pt-8 border-t border-slate-800/80 flex flex-col sm:flex-row items-center justify-between gap-4">
                <p class="text-xs text-slate-500 font-medium">&copy; {{ date('Y') }} Diva House Beauty Academy. All rights reserved.</p>
                <p class="text-xs text-slate-500 font-medium">Lashes Artistry & Pro Makeup Certification Programs</p>
            </div>
        </div>
    </footer>
    </div>

</body>

</html>
