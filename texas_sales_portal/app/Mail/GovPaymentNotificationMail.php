<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class GovPaymentNotificationMail extends Mailable
{
    use Queueable, SerializesModels;

    public $applicant;
    public $application;

    /**
     * Create a new message instance.
     *
     * @return void
     */
    public function __construct($applicant, $application)
    {
        $this->applicant = $applicant;
        $this->application = $application;
    }

    /**
     * Build the message.
     *
     * @return $this
     */
    public function build()
    {
        return $this->subject('New Government Payment Recorded for Visa Application')
                    ->html("
                        <h2>Government Payment Details Recorded</h2>
                        <p>A government payment has been recorded for a Visa Application.</p>
                        <table style='border-collapse: collapse; width: 100%; max-width: 600px;'>
                            <tr>
                                <th style='text-align: left; padding: 8px; border: 1px solid #ddd; background-color: #f2f2f2;'>Application ID</th>
                                <td style='padding: 8px; border: 1px solid #ddd;'>TXNVIS{$this->application->id}</td>
                            </tr>
                            <tr>
                                <th style='text-align: left; padding: 8px; border: 1px solid #ddd; background-color: #f2f2f2;'>Applicant Name</th>
                                <td style='padding: 8px; border: 1px solid #ddd;'>{$this->applicant->f_name} {$this->applicant->l_name}</td>
                            </tr>
                            <tr>
                                <th style='text-align: left; padding: 8px; border: 1px solid #ddd; background-color: #f2f2f2;'>Passport No</th>
                                <td style='padding: 8px; border: 1px solid #ddd;'>{$this->applicant->passport_no}</td>
                            </tr>
                            <tr>
                                <th style='text-align: left; padding: 8px; border: 1px solid #ddd; background-color: #f2f2f2;'>Govt Reference No</th>
                                <td style='padding: 8px; border: 1px solid #ddd;'>{$this->applicant->visa_app_id}</td>
                            </tr>
                            <tr>
                                <th style='text-align: left; padding: 8px; border: 1px solid #ddd; background-color: #f2f2f2;'>Government Fee Amount</th>
                                <td style='padding: 8px; border: 1px solid #ddd;'>{$this->applicant->govt_fee_amount}</td>
                            </tr>
                            <tr>
                                <th style='text-align: left; padding: 8px; border: 1px solid #ddd; background-color: #f2f2f2;'>Govt Fee Transaction No</th>
                                <td style='padding: 8px; border: 1px solid #ddd;'>{$this->applicant->govt_fee_transaction_no}</td>
                            </tr>
                        </table>
                        <br>
                        <p>Please check the Accounts Portal for details.</p>
                    ");
    }
}
