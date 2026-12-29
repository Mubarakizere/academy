<?php

namespace App\Mail;

use App\Models\Application;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ApplicationPaymentConfirmedStudentMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Application $application)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Payment Confirmed [{$this->application->reference_no}] - Diva House Beauty Academy",
        );
    }

    public function content(): Content
    {
        $name = e($this->application->full_name);
        $reference = e($this->application->reference_no);
        $courseName = e($this->application->course ? $this->application->course->name : 'Beauty Program');
        $location = e($this->application->location);
        $currency = $this->application->currency ?: 'RWF';
        $amount = number_format($this->application->final_price) . " {$currency}";

        return new Content(
            htmlString: "
            <div style='font-family: Arial, sans-serif; padding: 20px; color: #333;'>
                <h2 style='color: #059669;'>Congratulations! Payment Confirmed ✓</h2>
                <p>Dear {$name}, we have confirmed your tuition payment for <strong>{$courseName}</strong> ({$location} Studio).</p>
                <p><strong>Reference Number:</strong> {$reference}</p>
                <p><strong>Amount Paid:</strong> {$amount}</p>
                <p>Your seat is officially reserved. Our admissions team will contact you shortly with your class schedule and onboarding details.</p>
                <p style='font-size: 12px; color: #666;'>Diva House Beauty Academy - Rwanda &amp; Kenya Hubs</p>
            </div>
            ",
        );
    }
}
