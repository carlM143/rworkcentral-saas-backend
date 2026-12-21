<?php

namespace App\Observers;

use App\Models\TenantUserEmail;
use App\Models\User;
use Illuminate\Database\Connection;
use Illuminate\Database\Events\TransactionRolledBack;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Keeps the central email -> tenant lookup in sync with tenant users.
 * Does nothing outside an initialized tenant context.
 *
 * The lookup lives in the central database, so it is NOT covered by a
 * transaction on the tenant connection. Laravel 11 has no rollback callback,
 * so this is done by hand:
 *  - a claim is inserted in creating/updating (a conflict still aborts with 422
 *    before the user is written);
 *  - if that happens inside a tenant transaction, it is remembered in $pending
 *    and forgotten again by an afterCommit callback;
 *  - handleRollback() (listening to TransactionRolledBack, registered in
 *    AppServiceProvider) releases every claim whose transaction level was rolled back;
 *  - the OLD email (change) and the email of a deleted user are released only
 *    after commit, so a rollback leaves them in place.
 */
class TenantUserEmailObserver
{
    /** @var array<int, array{conn: string, level: int, email: string, tenant: string}> */
    private static array $pending = [];

    private static int $seq = 0;

    public function creating(User $user): void
    {
        if (! tenancy()->initialized) {
            return;
        }

        $this->claim($user, $user->email);
    }

    public function updating(User $user): void
    {
        if (! tenancy()->initialized || ! $user->isDirty('email')) {
            return;
        }

        $this->claim($user, $user->email);
    }

    public function updated(User $user): void
    {
        if (! tenancy()->initialized || ! $user->wasChanged('email')) {
            return;
        }

        $old = $user->getOriginal('email');
        if ($old !== null && TenantUserEmail::normalize($old) !== TenantUserEmail::normalize($user->email)) {
            $tenantId = tenant('id');
            $user->getConnection()->afterCommit(fn () => TenantUserEmail::release($old, $tenantId));
        }
    }

    public function deleted(User $user): void
    {
        if (! tenancy()->initialized) {
            return;
        }

        $email = $user->email;
        $tenantId = tenant('id');
        $user->getConnection()->afterCommit(fn () => TenantUserEmail::release($email, $tenantId));
    }

    /** Listener for TransactionRolledBack: undo claims made in the rolled back levels. */
    public static function handleRollback(TransactionRolledBack $event): void
    {
        $conn = $event->connection;
        $level = $conn->transactionLevel();

        foreach (self::$pending as $id => $claim) {
            if ($claim['conn'] !== $conn->getName() || $claim['level'] <= $level) {
                continue;
            }

            unset(self::$pending[$id]);

            try {
                TenantUserEmail::release($claim['email'], $claim['tenant']);
            } catch (Throwable $e) {
                Log::error('Could not release an email claim after a rollback', [
                    'tenant_id' => $claim['tenant'],
                    'exception' => $e,
                ]);
            }
        }
    }

    private function claim(User $user, string $email): void
    {
        $tenantId = tenant('id');

        if (! TenantUserEmail::claim($email, $tenantId)) {
            return; // already ours: nothing to undo
        }

        /** @var Connection $conn */
        $conn = $user->getConnection();
        $level = $conn->transactionLevel();

        if ($level === 0) {
            return;
        }

        $id = ++self::$seq;
        self::$pending[$id] = [
            'conn' => $conn->getName(),
            'level' => $level,
            'email' => $email,
            'tenant' => $tenantId,
        ];
        $conn->afterCommit(function () use ($id) {
            unset(self::$pending[$id]);
        });
    }
}
