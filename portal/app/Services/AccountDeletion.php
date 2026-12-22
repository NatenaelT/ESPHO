<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Deleting an account. People with invoices or receipts keep a closed, anonymised
 * account so the financial records stay complete; everyone else is removed.
 */
class AccountDeletion
{
    public static function delete(User $user, User $by): string
    {
        SessionTracker::endAllFor($user, $by);
        $hasFinance = $user->invoices()->exists() || $user->receipts()->exists();
        $label = $user->name.' <'.$user->email.'>';
        if ($hasFinance) {
            DB::transaction(function () use ($user) {
                $user->roles()->detach();
                $user->profile?->update(['first_name' => 'Deleted', 'middle_name' => null, 'last_name' => 'member', 'phone' => null, 'city' => null, 'license_number' => null, 'directory_opt_in' => false, 'communications_opt_in' => false]);
                $user->forceFill([
                    'name' => 'Deleted member #'.$user->id, 'email' => 'deleted-'.$user->id.'@invalid.local', 'password' => Str::random(60),
                    'account_state' => 'closed', 'telegram_chat_id' => null, 'telegram_username' => null, 'remember_token' => null,
                ])->save();
                $user->membership?->update(['status' => 'resigned']);
            });
            AuditLogger::record('member.anonymised', $user, ['was' => $label]);
            $msg = 'Account closed and personal details removed. Invoices and receipts are kept for the accounts.';
        } else {
            AuditLogger::record('member.deleted', null, ['user_id' => $user->id, 'was' => $label]);
            $user->delete();
            $msg = 'Member deleted.';
        }

        return $msg;
    }
}
