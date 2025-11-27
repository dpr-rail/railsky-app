<?php

namespace App\Session;

use Illuminate\Session\DatabaseSessionHandler;
use Illuminate\Support\Facades\DB;

/**
 * Custom DatabaseSessionHandler that ALWAYS uses the central database connection,
 * regardless of tenancy context.
 */
class CentralDatabaseSessionHandler extends DatabaseSessionHandler
{
    /**
     * Get the database connection for the session.
     */
    protected function getConnection()
    {
        // ALWAYS use the central 'pgsql' connection, never the tenant connection
        return DB::connection('pgsql');
    }

    /**
     * Perform a query to retrieve a session.
     */
    public function read($sessionId): string
    {
        $session = (object) $this->getConnection()
            ->table($this->table)
            ->where('id', $sessionId)
            ->first();

        if ($session) {
            if (isset($session->last_activity) && $session->last_activity < time() - $this->minutes * 60) {
                return '';
            }

            return base64_decode($session->payload ?? '');
        }

        return '';
    }

    /**
     * Perform an insert operation on the session table.
     */
    public function write($sessionId, $data): bool
    {
        $payload = base64_encode($data);

        if ($this->exists($sessionId)) {
            return $this->performUpdate($sessionId, $payload);
        }

        return $this->performInsert($sessionId, $payload);
    }

    /**
     * Check if a session exists.
     */
    protected function exists($sessionId): bool
    {
        return $this->getConnection()
            ->table($this->table)
            ->where('id', $sessionId)
            ->exists();
    }

    /**
     * Perform an update operation.
     */
    protected function performUpdate($sessionId, $payload): bool
    {
        return $this->getConnection()
            ->table($this->table)
            ->where('id', $sessionId)
            ->update([
                'payload' => $payload,
                'last_activity' => time(),
                'user_id' => auth()->id(),
                'ip_address' => request()->ip(),
                'user_agent' => request()->header('User-Agent'),
            ]) > 0;
    }

    /**
     * Perform an insert operation.
     */
    protected function performInsert($sessionId, $payload): bool
    {
        return $this->getConnection()
            ->table($this->table)
            ->insert([
                'id' => $sessionId,
                'user_id' => auth()->id(),
                'ip_address' => request()->ip(),
                'user_agent' => substr((string) request()->header('User-Agent'), 0, 500),
                'payload' => $payload,
                'last_activity' => time(),
            ]);
    }

    /**
     * Destroy a session.
     */
    public function destroy($sessionId): bool
    {
        $this->getConnection()
            ->table($this->table)
            ->where('id', $sessionId)
            ->delete();

        return true;
    }

    /**
     * Perform the session garbage collection.
     */
    public function gc($lifetime): int
    {
        return $this->getConnection()
            ->table($this->table)
            ->where('last_activity', '<=', time() - $lifetime)
            ->delete();
    }
}
