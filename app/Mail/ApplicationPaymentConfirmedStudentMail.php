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
        $amount = number_format($this->application->final_price) . ' RWF';

        return new Content(
            htmlString: "
            <div style='font-family: Arial, sans-serif; padding: 20px; color: #333;'>
                <h2 style='color: #059669;'>Payment confirmed</h2>
                <p>Dear {$name}, we have confirmed your tuition payment for application <strong>{$reference}</strong>.</p>
                <p><strong>Amount:</strong> {$amount}</p>
                <p>Your application is now marked paid. The admissions team will contact you about your course start details.</p>
                <p style='font-size: 12px; color: #666;'>Diva House Beauty Academy</p>
            </div>
            ",
        );
    }
}
