<?php

namespace App\Services;

use App\Models\ImportBatch;
use App\Models\MemberProfile;
use App\Models\Membership;
use App\Models\MembershipCategory;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Two-step migration of an existing member register: preview/validate, then
 * staff-confirmed commit. Deduplicates on member number and normalised e-mail.
 * Imports historical periods only; never fabricates invoices or receipts.
 */
class MemberImporter
{
    public const COLUMNS = ['member_no', 'email', 'first_name', 'last_name', 'phone', 'region', 'city', 'institution', 'profession', 'specialty', 'category', 'status', 'period_start', 'period_end'];

    public function preview(UploadedFile $file, User $by): ImportBatch
    {
        $handle = fopen($file->getRealPath(), 'r');
        $header = fgetcsv($handle);
        if (! $header) {
            throw new RuntimeException('The file is empty.');
        }
        $header = array_map(fn ($h) => Str::snake(trim(preg_replace('/^\xEF\xBB\xBF/', '', (string) $h))), $header);
        $missing = array_diff(['email', 'first_name', 'last_name', 'category'], $header);
        if ($missing) {
            throw new RuntimeException('Missing required columns: '.implode(', ', $missing));
        }

        $categories = MembershipCategory::pluck('id', 'slug');
        $rows = [];
        $seenEmails = [];
        $seenNos = [];
        $line = 1;
        while (($data = fgetcsv($handle)) !== false) {
            $line++;
            if (count(array_filter($data, fn ($v) => trim((string) $v) !== '')) === 0) {
                continue;
            }
            if (count($rows) >= 5000) {
                throw new RuntimeException('Maximum 5,000 rows per batch.');
            }
            $row = array_combine($header, array_pad(array_map(fn ($v) => trim((string) $v), $data), count($header), ''));
            $row = array_intersect_key($row, array_flip(self::COLUMNS));
            $row['email'] = User::normalizeEmail($row['email'] ?? '');
            $errors = Validator::make($row, [
                'email' => ['required', 'email'],
                'first_name' => ['required', 'max:80'],
                'last_name' => ['required', 'max:80'],
                'member_no' => ['nullable', 'max:30'],
                'region' => ['nullable', 'in:'.implode(',', config('society.regions'))],
                'status' => ['nullable', 'in:active,expired,suspended,resigned'],
                'period_start' => ['nullable', 'date', 'required_with:period_end'],
                'period_end' => ['nullable', 'date', 'after_or_equal:period_start', 'required_with:period_start'],
            ])->errors()->all();
            if (! isset($categories[$row['category'] ?? ''])) {
                $errors[] = 'Unknown category "'.($row['category'] ?? '').'"';
            }

            $conflicts = [];
            if (isset($seenEmails[$row['email']])) {
                $conflicts[] = 'Duplicate e-mail in file (line '.$seenEmails[$row['email']].')';
            }
            if (! empty($row['member_no']) && isset($seenNos[$row['member_no']])) {
                $conflicts[] = 'Duplicate member number in file (line '.$seenNos[$row['member_no']].')';
            }
            $existingUser = User::where('email', $row['email'])->with('profile')->first();
            $existingNo = ! empty($row['member_no']) ? MemberProfile::where('member_no', $row['member_no'])->first() : null;
            if ($existingNo && (! $existingUser || $existingNo->user_id !== $existingUser->id)) {
                $conflicts[] = 'Member number already belongs to another account';
            }
            if ($existingUser && $existingUser->profile?->member_no && ! empty($row['member_no']) && $existingUser->profile->member_no !== $row['member_no']) {
                $conflicts[] = 'E-mail exists with different member number '.$existingUser->profile->member_no;
            }
            if ($existingUser && $existingUser->membership()->exists()) {
                $conflicts[] = 'Account already has a membership record';
            }
            $seenEmails[$row['email']] = $line;
            if (! empty($row['member_no'])) {
                $seenNos[$row['member_no']] = $line;
            }

            $rows[] = ['line' => $line, 'data' => $row, 'errors' => $errors, 'conflicts' => $conflicts, 'action' => $existingUser ? 'update' : 'create'];
        }
        fclose($handle);

        $batch = ImportBatch::create([
            'original_name' => Str::limit($file->getClientOriginalName(), 180, ''),
            'status' => 'previewed',
            'row_count' => count($rows),
            'valid_count' => collect($rows)->filter(fn ($r) => ! $r['errors'] && ! $r['conflicts'])->count(),
            'conflict_count' => collect($rows)->filter(fn ($r) => $r['errors'] || $r['conflicts'])->count(),
            'rows' => $rows,
            'uploaded_by' => $by->id,
        ]);
        AuditLogger::record('import.previewed', $batch, ['rows' => $batch->row_count, 'valid' => $batch->valid_count]);

        return $batch;
    }

    public function commit(ImportBatch $batch, User $by): int
    {
        if ($batch->status !== 'previewed') {
            throw new RuntimeException('This batch has already been processed.');
        }
        $categories = MembershipCategory::pluck('id', 'slug');
        $count = 0;

        DB::transaction(function () use ($batch, $by, $categories, &$count) {
            foreach ($batch->rows as $r) {
                if ($r['errors'] || $r['conflicts']) {
                    continue;
                }
                $d = $r['data'];
                $user = User::firstOrCreate(['email' => $d['email']], [
                    'name' => trim($d['first_name'].' '.$d['last_name']),
                    'password' => Str::random(40), // member sets own password via reset link
                ]);
                $profile = $user->profile ?? $user->profile()->make();
                $profile->fill(collect($d)->only(['first_name', 'last_name', 'phone', 'region', 'city', 'institution', 'profession', 'specialty'])->filter()->all());
                $profile->user_id = $user->id;
                if (! empty($d['member_no']) && ! $profile->member_no) {
                    $profile->member_no = $d['member_no'];
                }
                $profile->save();

                if (! empty($d['period_start'])) {
                    $end = Carbon::parse($d['period_end']);
                    $status = $d['status'] ?: ($end->isPast() ? 'expired' : 'active');
                    $membership = Membership::create([
                        'user_id' => $user->id,
                        'membership_category_id' => $categories[$d['category']],
                        'status' => $status === 'active' && $end->isPast() ? 'expired' : $status,
                        'starts_on' => $d['period_start'],
                        'ends_on' => $end->toDateString(),
                        'activation_reason' => 'Imported in batch #'.$batch->id,
                        'verification_token' => Str::random(40),
                    ]);
                    $membership->periods()->create([
                        'membership_category_id' => $categories[$d['category']],
                        'starts_on' => $d['period_start'],
                        'ends_on' => $end->toDateString(),
                        'source' => 'import',
                    ]);
                    if (! $profile->member_no) {
                        $profile->member_no = Sequence::formatted(config('society.numbering.member_prefix'), 'member');
                        $profile->save();
                    }
                }
                $count++;
            }
            $batch->update(['status' => 'committed', 'imported_count' => $count, 'committed_by' => $by->id, 'committed_at' => now()]);
            AuditLogger::record('import.committed', $batch, ['imported' => $count]);
        });

        return $count;
    }
}
