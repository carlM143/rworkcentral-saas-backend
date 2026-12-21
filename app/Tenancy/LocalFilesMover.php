<?php

namespace App\Tenancy;


/**
 * Moves everything in the private `local` disk root (except `tenants/` and
 * top-level dotfiles such as .gitignore) into `{root}/tenants/{code}/`.
 * Used once, by tenants:adopt-current. Safe to run again: a second run finds
 * nothing to move. Never overwrites: a file that already exists at the target
 * is left where it is and counted as skipped.
 */
class LocalFilesMover
{
    /** @return array{moved:int, skipped:int} */
    public function move(string $root, string $code): array
    {
        $result = ['moved' => 0, 'skipped' => 0];
        $root = rtrim($root, '/\\');

        if (! is_dir($root)) {
            return $result;
        }

        $target = $root.'/tenants/'.$code;

        foreach (scandir($root) as $name) {
            if ($name === '.' || $name === '..' || $name === 'tenants' || str_starts_with($name, '.')) {
                continue;
            }

            if (! is_dir($target)) {
                mkdir($target, 0777, true);
            }
            $this->moveEntry($root.'/'.$name, $target.'/'.$name, $result);
        }

        return $result;
    }

    private function moveEntry(string $from, string $to, array &$result): void
    {
        if (is_dir($from) && ! is_link($from)) {
            if (! is_dir($to)) {
                mkdir($to, 0777, true);
            }

            foreach (scandir($from) as $name) {
                if ($name !== '.' && $name !== '..') {
                    $this->moveEntry($from.'/'.$name, $to.'/'.$name, $result);
                }
            }

            if (count(scandir($from)) === 2) {
                rmdir($from); // only when empty (nothing was skipped inside)
            }

            return;
        }

        if (file_exists($to)) {
            $result['skipped']++;

            return;
        }

        if (! rename($from, $to)) {
            throw new \RuntimeException("Could not move {$from} to {$to}.");
        }

        $result['moved']++;
    }
}
