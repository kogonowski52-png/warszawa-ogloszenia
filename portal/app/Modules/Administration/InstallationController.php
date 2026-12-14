<?php

namespace App\Modules\Administration;

use App\Modules\Core\PortalInstallation;
use App\Modules\Users\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class InstallationController
{
    public function show(): View
    {
        return view('admin.maintenance', ['state' => PortalInstallation::state()]);
    }

    public function save(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'enabled' => 'required|boolean', 'message' => 'required_if:enabled,1|nullable|string|max:500',
            'end' => 'nullable|date_format:Y-m-d\TH:i',
        ]);
        $until = isset($data['end']) ? Carbon::createFromFormat('Y-m-d\TH:i', $data['end'], 'Europe/Warsaw')->utc() : null;
        if ($request->boolean('enabled') && $until !== null && ($until->isPast() || $until->gt(now()->addDays(30)))) {
            throw ValidationException::withMessages(['end' => 'Termin musi przypadać w ciągu najbliższych 30 dni.']);
        }
        /** @var User $actor */
        $actor = $request->user();
        DB::transaction(static function () use ($request, $data, $until, $actor): void {
            PortalInstallation::lock();
            DB::table('portal_installation')->where('id', 1)->update([
                'maintenance_enabled' => $request->boolean('enabled'),
                'maintenance_message' => $data['message'] ?? null,
                'maintenance_ends_at' => $until,
            ]);
            AdminAudit::record($actor, 'installation.maintenance', 'installation', 'local', [
                'enabled' => $request->boolean('enabled'), 'ends_at' => $until?->toIso8601String(), 'message_changed' => isset($data['message']),
            ]);
        }, 3);
        PortalInstallation::forget();

        return to_route('admin.maintenance')->with('notice', 'Zapisano tryb konserwacji tej instalacji.');
    }

    public function backups(): View
    {
        $records = DB::table('admin_backup_records as b')->leftJoin('users as u', 'u.id', '=', 'b.actor_id')
            ->latest('b.id')->simplePaginate(20, ['b.*', 'u.name as operator']);

        return view('admin.backups', compact('records'));
    }

    public function registerBackup(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'scope' => 'required|in:database,files,full', 'date' => 'required|date_format:Y-m-d\TH:i',
            'bytes' => 'required|integer|min:1|max:10995116277760', 'sha256' => 'required|regex:/\A[0-9a-f]{64}\z/i',
            'checked' => 'accepted',
        ]);
        $date = Carbon::createFromFormat('Y-m-d\TH:i', $data['date'], 'Europe/Warsaw')->utc();
        if ($date->gt(now())) {
            throw ValidationException::withMessages(['date' => 'Podaj datę wykonanej kopii.']);
        }
        /** @var User $actor */
        $actor = $request->user();
        DB::transaction(static function () use ($data, $date, $actor): void {
            PortalInstallation::lock();
            $digest = strtolower($data['sha256']);
            if (DB::table('admin_backup_records')->where(['scope' => $data['scope'], 'sha256' => $digest])->exists()) {
                throw ValidationException::withMessages(['sha256' => 'Ta kopia jest już zarejestrowana.']);
            }
            $id = DB::table('admin_backup_records')->insertGetId([
                'actor_id' => $actor->id, 'scope' => $data['scope'], 'backup_at' => $date,
                'declared_bytes' => $data['bytes'], 'sha256' => $digest, 'checked_at' => now(),
            ]);
            AdminAudit::record($actor, 'backup.register', 'backup', (string) $id, ['scope' => $data['scope'], 'bytes' => (int) $data['bytes']]);
        }, 3);

        return to_route('admin.backups')->with('notice', 'Dodano metadane zweryfikowanej kopii.');
    }
}
