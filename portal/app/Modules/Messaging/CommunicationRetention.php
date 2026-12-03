<?php

namespace App\Modules\Messaging;

use DirectoryIterator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use OutOfBoundsException;

final class CommunicationRetention
{
    public function __construct(private MessageFiles $files) {}

    public function tick(int|float $deadline): void
    {
        $now = now();
        $expire = $now->copy()->subDays(CommunicationSettings::get('report_days'));
        DB::table('message_reports')->where('resolved_at', '<', $expire)->limit(80)->delete();
        DB::table('notifications')->where('created_at', '<', $now->copy()->subDays(CommunicationSettings::get('notice_days')))->limit(250)->delete();
        DB::transaction(static function () use ($expire): void {
            $ids = DB::table('notification_deliveries')->whereIn('state', ['sent', 'failed', 'skipped', 'uncertain'])
                ->where('updated_at', '<', $expire)->limit(60)->lockForUpdate()->pluck('id');
            DB::table('notifications')->whereIn('delivery_id', $ids)->update(['mail_due_at' => null]);
            DB::table('notification_deliveries')->whereIn('id', $ids)->delete();
        });
        $pending = DB::table('message_attachments')->whereNull('message_id')->where('created_at', '<', $now->copy()->subDay())->limit(20)->get(['public_id', 'thread_id']);
        foreach ($pending as $file) {
            if (hrtime(true) >= $deadline) {
                return;
            }
            $key = DB::transaction(static function () use ($file): ?string {
                DB::table('message_threads')->where('id', $file->thread_id)->lockForUpdate()->first();
                $query = DB::table('message_attachments')->where('public_id', $file->public_id)->whereNull('message_id');
                $key = (clone $query)->value('file_key');
                $query->delete();

                return $key;
            });
            if ($key) {
                $this->files->remove($key);
            }
        }
        $idle = DB::table('message_threads as t')->whereNull('t.retiring_at')->where('t.activity_at', '<', $now->copy()->subDays(CommunicationSettings::get('thread_days')))
            ->whereNotExists(static fn ($q) => $q->selectRaw('1')->from('message_reports as r')->whereColumn('r.thread_id', 't.id'))
            ->orderBy('t.activity_at')->limit(4)->pluck('t.id');
        $retiring = DB::table('message_threads')->whereNotNull('retiring_at')->orderBy('retiring_at')->limit(4)->pluck('id');
        foreach ($retiring->concat($idle) as $id) {
            if (hrtime(true) >= $deadline) {
                return;
            }
            $this->purge($id);
        }
        $this->orphanFiles($deadline);
    }

    private function purge(int $threadId): void
    {
        $keys = DB::transaction(static function () use ($threadId): array {
            $thread = DB::table('message_threads')->where('id', $threadId)->lockForUpdate()->first();
            if (! $thread || DB::table('message_reports')->where('thread_id', $threadId)->exists()
                || ($thread->retiring_at === null && $thread->activity_at >= now()->subDays(CommunicationSettings::get('thread_days'))->toDateTimeString())) {
                return [];
            }
            if (! $thread->retiring_at) {
                DB::table('message_threads')->where('id', $threadId)->update(['retiring_at' => now()]);
            }
            $files = DB::table('message_attachments')->where('thread_id', $threadId)->limit(30)->get(['public_id', 'file_key']);
            if ($files->isNotEmpty()) {
                DB::table('message_attachments')->whereIn('public_id', $files->pluck('public_id'))->delete();

                return $files->pluck('file_key')->all();
            }
            $removed = DB::table('messages')->where('thread_id', $threadId)->limit(100)->delete();
            if ($removed < 100) {
                DB::table('message_threads')->where('id', $threadId)->delete();
            }

            return [];
        }, 3);
        foreach ($keys as $key) {
            $this->files->remove($key);
        }
    }

    private function orphanFiles(int|float $deadline): void
    {
        $shard = str_pad(dechex(intdiv(now()->timestamp, 300) % 256), 2, '0', STR_PAD_LEFT);
        $folder = MessageFiles::directory().'/'.$shard;
        if (! is_dir($folder)) {
            return;
        }
        $cursor = 'message-media-scan:'.$shard;
        $offset = (int) Cache::get($cursor, 0);
        $items = new DirectoryIterator($folder);
        try {
            $items->seek($offset);
        } catch (OutOfBoundsException) {
            $items->rewind();
            $offset = 0;
        }
        $keys = [];
        $visited = 0;
        $threshold = now()->subDay()->timestamp;
        for (; $items->valid() && $visited < 160 && hrtime(true) < $deadline; $items->next(), $visited++) {
            if ($items->isFile() && $items->getMTime() < $threshold && preg_match('/\A([0-9a-f]{32})-(240|1280)\.webp\z/D', $items->getFilename(), $match)) {
                $keys[$match[1]] = true;
            }
        }
        Cache::put($cursor, $items->valid() ? $offset + $visited : 0, now()->addDays(3));
        $present = DB::table('message_attachments')->whereIn('file_key', array_keys($keys))->pluck('file_key')->all();
        foreach (array_diff(array_keys($keys), $present) as $key) {
            $this->files->remove($key);
        }
    }
}
