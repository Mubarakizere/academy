<?php

namespace App\Livewire\Admin;

use Livewire\Component;
use Livewire\WithPagination;
use App\Models\Application;
use App\Mail\ApplicationPaymentConfirmedStudentMail;
use App\Mail\CommissionVerifiedInfluencerMail;
use App\Services\WeflexfyPaymentService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class ApplicationIndex extends Component
{
    use WithPagination;

    public string $search = '';
    public string $filterLocation = '';
    public string $filterStatus = '';

    public ?int $payoutModalAppId = null;
    public string $payoutReference = '';

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function verifyPayment(int $applicationId)
    {
        $application = Application::findOrFail($applicationId);

        $application->update([
            'payment_status' => 'verified_paid',
            'payout_status' => $application->influencer_id ? 'confirmed' : 'unearned',
            'verified_at' => now(),
            'verified_by' => auth()->id(),
        ]);

        $application->payments()->latest()->first()?->update([
            'status' => 'succeeded',
            'payment_method' => 'MANUAL',
            'paid_at' => now(),
        ]);

        // Send payment confirmed email to student
        if ($application->email) {
            try {
                Mail::to($application->email)->send(new ApplicationPaymentConfirmedStudentMail($application));
            } catch (\Exception $e) {
                logger()->error('Failed sending student payment confirmed mail: ' . $e->getMessage());
            }
        }

        // Send email to influencer if applicable
        if ($application->influencer && $application->influencer->email) {
            try {
                Mail::to($application->influencer->email)->send(new CommissionVerifiedInfluencerMail($application, 'verified'));
            } catch (\Exception $e) {
                logger()->error('Failed sending influencer verified mail: ' . $e->getMessage());
            }
        }

        session()->flash('success', "Payment for {$application->reference_no} ({$application->full_name}) has been verified.");
    }

    public function syncGatewayStatus(int $applicationId, WeflexfyPaymentService $payments)
    {
        $application = Application::with('latestPayment')->findOrFail($applicationId);
        $payment = $application->latestPayment;

        if (!$payment || !$payment->request_token) {
            session()->flash('error', "No Weflexfy request token found for {$application->reference_no}.");

            return;
        }

        $status = $payments->syncPaymentStatus($payment);
        $application->refresh();

        if ($status === 'succeeded' || $application->payment_status === 'verified_paid') {
            session()->flash('success', "Gateway confirmed payment for {$application->reference_no} ({$application->full_name}).");
        } elseif ($status === 'failed') {
            session()->flash('error', "Weflexfy reported that payment for {$application->reference_no} failed or was declined.");
        } else {
            session()->flash('error', "Weflexfy reports {$application->reference_no} is still pending.");
        }
    }

    public function openPayoutModal(int $applicationId)
    {
        $this->payoutModalAppId = $applicationId;
        $this->payoutReference = '';
    }

    public function closePayoutModal()
    {
        $this->payoutModalAppId = null;
        $this->payoutReference = '';
    }

    public function recordPayout()
    {
        if (!$this->payoutModalAppId) return;

        $this->validate([
            'payoutReference' => 'required|string|max:255',
        ]);

        $application = Application::findOrFail($this->payoutModalAppId);

        $application->update([
            'payout_status' => 'transferred',
            'payout_transferred_at' => now(),
            'payout_reference' => $this->payoutReference,
        ]);

        // Send email to influencer
        if ($application->influencer && $application->influencer->email) {
            try {
                Mail::to($application->influencer->email)->send(new CommissionVerifiedInfluencerMail($application, 'transferred'));
            } catch (\Exception $e) {
                logger()->error('Failed sending influencer payout transferred mail: ' . $e->getMessage());
            }
        }

        session()->flash('success', "Payout transferred ref recorded for {$application->reference_no}.");
        $this->closePayoutModal();
    }

    public function deleteApplication(int $applicationId): void
    {
        $application = Application::with('promoCode')->findOrFail($applicationId);
        $reference = $application->reference_no;
        $studentName = $application->full_name;

        DB::transaction(function () use ($application): void {
            if ($application->promoCode && $application->promoCode->times_used > 0) {
                $application->promoCode->decrement('times_used');
            }

            $application->payments()->delete();
            $application->delete();
        });

        session()->flash('success', "Application {$reference} ({$studentName}) has been deleted.");
    }

    public function render()
    {
        $query = Application::with(['course', 'promoCode', 'influencer', 'verifier', 'latestPayment'])
            ->orderBy('created_at', 'desc');

        if ($this->search) {
            $query->where(function($q) {
                $q->where('reference_no', 'like', "%{$this->search}%")
                  ->orWhere('full_name', 'like', "%{$this->search}%")
                  ->orWhere('email', 'like', "%{$this->search}%")
                  ->orWhere('phone', 'like', "%{$this->search}%");
            });
        }

        if ($this->filterLocation) {
            $query->where('location', $this->filterLocation);
        }

        if ($this->filterStatus) {
            $query->where('payment_status', $this->filterStatus);
        }

        $applications = $query->paginate(15);

        return view('livewire.admin.application-index', compact('applications'))
            ->layout('layouts.admin', ['header' => 'Student Applications & Commission Verification']);
    }
}
