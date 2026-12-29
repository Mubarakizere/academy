<?php

namespace App\Livewire\Admin;

use App\Mail\ApplicationPaymentConfirmedStudentMail;
use App\Mail\CommissionVerifiedInfluencerMail;
use App\Models\Application;
use App\Services\WeflexfyPaymentService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Livewire\Component;
use Livewire\WithPagination;

class ApplicationIndex extends Component
{
    use WithPagination;

    public string $search = '';
    public string $filterLocation = '';
    public string $filterStatus = '';

    public array $selectedIds = [];
    public bool $selectAll = false;

    public ?int $payoutModalAppId = null;
    public string $payoutReference = '';

    public ?int $deleteModalAppId = null;
    public string $deleteModalRef = '';
    public string $deleteModalName = '';
    public bool $showBulkDeleteModal = false;

    public function updatingSearch(): void
    {
        $this->resetSelection();
        $this->resetPage();
    }

    public function updatingFilterLocation(): void
    {
        $this->resetSelection();
        $this->resetPage();
    }

    public function updatingFilterStatus(): void
    {
        $this->resetSelection();
        $this->resetPage();
    }

    public function updatedSelectAll(bool $value): void
    {
        if ($value) {
            $this->selectedIds = $this->filteredQuery()
                ->paginate(15)
                ->pluck('id')
                ->map(fn ($id) => (string) $id)
                ->all();
        } else {
            $this->selectedIds = [];
        }
    }

    public function updatedSelectedIds(): void
    {
        $this->selectAll = false;
    }

    public function verifyPayment(int $applicationId): void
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

        if ($application->email) {
            try {
                Mail::to($application->email)->send(new ApplicationPaymentConfirmedStudentMail($application));
            } catch (\Exception $e) {
                logger()->error('Failed sending student payment confirmed mail: ' . $e->getMessage());
            }
        }

        if ($application->influencer && $application->influencer->email) {
            try {
                Mail::to($application->influencer->email)->send(new CommissionVerifiedInfluencerMail($application, 'verified'));
            } catch (\Exception $e) {
                logger()->error('Failed sending influencer verified mail: ' . $e->getMessage());
            }
        }

        session()->flash('success', "Payment for {$application->reference_no} ({$application->full_name}) has been verified.");
    }

    public function syncGatewayStatus(int $applicationId, WeflexfyPaymentService $payments): void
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

    public function openPayoutModal(int $applicationId): void
    {
        $this->payoutModalAppId = $applicationId;
        $this->payoutReference = '';
    }

    public function closePayoutModal(): void
    {
        $this->payoutModalAppId = null;
        $this->payoutReference = '';
    }

    public function recordPayout(): void
    {
        if (!$this->payoutModalAppId) {
            return;
        }

        $this->validate([
            'payoutReference' => 'required|string|max:255',
        ]);

        $application = Application::findOrFail($this->payoutModalAppId);

        $application->update([
            'payout_status' => 'transferred',
            'payout_transferred_at' => now(),
            'payout_reference' => $this->payoutReference,
        ]);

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

    public function openDeleteModal(int $applicationId): void
    {
        $application = Application::findOrFail($applicationId);
        $this->deleteModalAppId = $application->id;
        $this->deleteModalRef = $application->reference_no;
        $this->deleteModalName = $application->full_name;
    }

    public function closeDeleteModal(): void
    {
        $this->deleteModalAppId = null;
        $this->deleteModalRef = '';
        $this->deleteModalName = '';
    }

    public function confirmDelete(): void
    {
        if (!$this->deleteModalAppId) {
            return;
        }

        $this->deleteApplication($this->deleteModalAppId);
        $this->closeDeleteModal();
    }

    public function deleteApplication(int $applicationId): void
    {
        $application = Application::with('promoCode')->findOrFail($applicationId);
        $reference = $application->reference_no;
        $studentName = $application->full_name;

        $this->performDelete($application);

        $this->selectedIds = array_values(array_diff($this->selectedIds, [(string) $applicationId]));
        session()->flash('success', "Application {$reference} ({$studentName}) has been deleted.");
    }

    public function openBulkDeleteModal(): void
    {
        if (empty($this->selectedIds)) {
            return;
        }

        $this->showBulkDeleteModal = true;
    }

    public function closeBulkDeleteModal(): void
    {
        $this->showBulkDeleteModal = false;
    }

    public function confirmBulkDelete(): void
    {
        $ids = array_values(array_unique(array_map('intval', $this->selectedIds)));
        if (empty($ids)) {
            $this->closeBulkDeleteModal();
            return;
        }

        $applications = Application::with('promoCode')->whereIn('id', $ids)->get();
        $deletedCount = 0;

        DB::transaction(function () use ($applications, &$deletedCount): void {
            foreach ($applications as $application) {
                $this->performDelete($application);
                $deletedCount++;
            }
        });

        $this->resetSelection();
        $this->closeBulkDeleteModal();
        session()->flash('success', "{$deletedCount} " . ($deletedCount === 1 ? 'application has' : 'applications have') . ' been deleted.');
    }

    private function performDelete(Application $application): void
    {
        DB::transaction(function () use ($application): void {
            if ($application->promoCode && $application->promoCode->times_used > 0) {
                $application->promoCode->decrement('times_used');
            }

            $application->payments()->delete();
            $application->delete();
        });
    }

    private function resetSelection(): void
    {
        $this->selectedIds = [];
        $this->selectAll = false;
    }

    private function filteredQuery()
    {
        $query = Application::with(['course', 'promoCode', 'influencer', 'verifier', 'latestPayment'])
            ->orderBy('created_at', 'desc');

        if ($this->search) {
            $query->where(function ($q) {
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

        return $query;
    }

    public function render()
    {
        $applications = $this->filteredQuery()->paginate(15);

        return view('livewire.admin.application-index', compact('applications'))
            ->layout('layouts.admin', ['header' => 'Applications']);
    }
}
