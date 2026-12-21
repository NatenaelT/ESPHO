<?php

namespace Database\Seeders;

use App\Models\NotificationTemplate;
use Illuminate\Database\Seeder;

/** Production-safe: default communication templates (editable by society administrators). */
class TemplateSeeder extends Seeder
{
    public function run(): void
    {
        $t = [
            ['application_needs_correction', 'Application needs correction', 'Your membership application needs an update', "Thank you for applying. The membership officer has asked for the following correction:\n\n{reason}\n\nPlease update your application and resubmit it."],
            ['application_rejected', 'Application rejected', 'Your membership application', "We have reviewed your application and are unable to approve it at this time.\n\nReason: {reason}\n\nYou may contact the society if you have questions."],
            ['application_approved', 'Application approved – invoice issued', 'Your membership application is approved', "Congratulations, your application has been approved.\n\nInvoice {invoice_number} for {amount} has been issued. Your membership becomes active once payment is verified."],
            ['payment_received', 'Payment received', 'Payment received – receipt {receipt_number}', "We have received and verified your payment of {amount} for invoice {invoice_number}.\n\nYour receipt number is {receipt_number}. You can download your receipt and membership card from the member portal."],
            ['renewal_reminder', 'Renewal reminder', 'Your membership expires in {days} day(s)', "Your membership expires on {expiry_date}.\n\nRenewal invoice {invoice_number} for {amount} is ready in the member portal."],
            ['membership_expired', 'Membership expired', 'Your membership has expired', "Your membership period has ended. Renew from the member portal to restore member access."],
            ['manual_payment_rejected', 'Bank transfer not accepted', 'Bank transfer for invoice {invoice_number}', "We could not verify the bank transfer submitted for invoice {invoice_number}.\n\nReason: {reason}"],
            ['staff_application_submitted', 'Staff: application submitted', 'New membership application from {applicant}', 'A membership application from {applicant} is awaiting review.'],
            ['staff_profile_verification', 'Staff: credential change', 'Credential change to verify: {member}', '{member} changed the following professional details: {fields}. Please verify.'],
            ['staff_manual_payment', 'Staff: bank transfer submitted', 'Bank transfer submitted for {invoice_number}', 'A member submitted bank transfer evidence for invoice {invoice_number}.'],
            ['staff_approval_needed', 'Staff: approval needed', 'Approval needed: {item}', '{item} is waiting for independent finance approval.'],
            ['staff_payment_exception', 'Staff: payment exception', 'Payment exception: {reference}', 'Payment attempt {reference} needs manual review: {reason}.'],
            ['staff_contact_message', 'Staff: new message', 'New message: {subject}', 'A new message "{subject}" was received from {from}.'],
            ['staff_contribution_submitted', 'Staff: knowledge-hub submission', 'New {type} to review: {title}', '{member} submitted "{title}" to the knowledge hub. Please review it.'],
            ['contribution_approved', 'Knowledge hub: submission published', 'Your {type} is published', 'Thank you for contributing to the knowledge hub. "{title}" has been reviewed and is now published.'],
            ['contribution_changes', 'Knowledge hub: changes requested', 'Changes requested: {title}', "The reviewer asked for the following changes to \"{title}\":\n\n{note}\n\nPlease update it and submit it again."],
            ['contribution_rejected', 'Knowledge hub: not accepted', 'Your submission: {title}', "Thank you for your submission. \"{title}\" was not accepted for the knowledge hub.\n\nReason: {note}"],
        ];
        foreach ($t as [$key, $name, $subject, $body]) {
            NotificationTemplate::firstOrCreate(['key' => $key], ['name' => $name, 'subject' => $subject, 'body' => $body, 'send_email' => true, 'send_in_app' => ! str_starts_with($key, 'staff_') || true]);
        }
    }
}
