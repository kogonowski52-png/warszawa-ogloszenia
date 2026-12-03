<?php

namespace App\Modules\Messaging;

use App\Modules\Listings\Listing;
use App\Modules\Users\User;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use stdClass;

final class MessageViews
{
    /** @param array{q?:string,filter?:string,cursor?:string} $filters
     * @return array{threads:CursorPaginator<int,stdClass>,offers:array<int,Listing>}
     */
    public function inbox(User $actor, array $filters): array
    {
        $query = $this->inboxQuery($actor, $filters);
        $threads = $query->orderByDesc('inbox_activity')->orderByDesc('inbox_thread')->cursorPaginate(16)->appends($filters);
        $offers = Listing::publicCatalog()->whereIn('listings.id', array_column($threads->items(), 'listing_id'))->get()->keyBy('id')->all();

        return ['threads' => $threads, 'offers' => $offers];
    }

    /** @return list<array<string,mixed>> */
    public function latest(User $actor): array
    {
        return $this->inboxQuery($actor, [])->orderByDesc('inbox_activity')->orderByDesc('inbox_thread')->limit(8)->get()
            ->map(static fn (stdClass $row): array => ['id' => $row->public_id, 'url' => route('messages.show', $row->public_id),
                'peer' => $row->peer_name, 'preview' => $row->preview ?: ($row->last_position ? 'Zdjęcie' : 'Nowa rozmowa'),
                'count' => max((int) $row->unread_count, (int) $row->manual_unread),
                'date' => CarbonImmutable::parse($row->inbox_activity)->setTimezone(config('portal.display_timezone'))->format('d.m')])->all();
    }

    /** @param array{q?:string,filter?:string} $filters */
    private function inboxQuery(User $actor, array $filters): Builder
    {
        $filter = $filters['filter'] ?? 'active';
        $query = DB::table('message_members as m')->join('message_threads as t', 't.id', '=', 'm.thread_id')
            ->join('users as peer', static fn ($join) => $join->whereRaw('peer.id = IF(t.owner_id = m.user_id,t.initiator_id,t.owner_id)'))
            ->leftJoin('company_profiles as company', 'company.user_id', '=', 'peer.id')
            ->leftJoin('company_sites as business', 'business.id', '=', 't.company_site_id')
            ->leftJoin('messages as last', static fn ($join) => $join->on('last.thread_id', '=', 't.id')->on('last.position', '=', 't.last_position'))
            ->where('m.user_id', $actor->id)->whereNull('t.retiring_at')
            ->where(static fn ($q) => $q->whereNull('t.company_site_id')->orWhere('t.initiator_id', $actor->id))->where(static fn ($offer) => $offer->where('t.last_position', '>', 0)->orWhere('t.initiator_id', $actor->id));
        if ($filter === 'archived') {
            $query->whereNotNull('m.archived_at');
        } else {
            $query->whereNull('m.archived_at');
        }
        if ($filter === 'unread') {
            $query->where(static fn ($row) => $row->where('m.unread_count', '>', 0)->orWhere('m.manual_unread', true));
        } elseif ($filter === 'important') {
            $query->where('m.important', true);
        }
        if (! empty($filters['q'])) {
            $term = '%'.addcslashes($filters['q'], '\\%_').'%';
            preg_match_all('/[\p{L}\p{N}]{3,30}/u', $filters['q'], $words);
            $tokens = implode(' ', array_map(static fn ($word) => '+'.$word.'*', array_slice($words[0], 0, 5)));
            if ($tokens !== '') {
                $matchingThreads = DB::table('messages as candidate')
                    ->join('message_members as participant', 'participant.thread_id', '=', 'candidate.thread_id')
                    ->where('participant.user_id', $actor->id)->whereRaw('MATCH(candidate.body) AGAINST (? IN BOOLEAN MODE)', [$tokens])
                    ->select('candidate.thread_id')->distinct();
                $query->leftJoinSub($matchingThreads, 'text_match', 'text_match.thread_id', '=', 't.id');
            }
            $query->where(static function ($results) use ($term, $tokens): void {
                $results->where('t.listing_title', 'like', $term)->orWhere('peer.name', 'like', $term)->orWhere('company.name', 'like', $term);
                if ($tokens !== '') {
                    $results->orWhereNotNull('text_match.thread_id');
                }
            });
        }
        $query->select('t.public_id', 't.listing_id', 't.listing_title', 't.last_position', 'm.unread_count', 'm.manual_unread', 'm.muted', 'm.important', 'm.archived_at', 't.company_site_id',
            'm.thread_id as inbox_thread', 'm.activity_at as inbox_activity')
            ->selectRaw('COALESCE(business.name,company.name,peer.name) as peer_name,LEFT(last.body,100) as preview');

        return $query;
    }

    /** @return array{messages:list<array<string,mixed>>,older:bool,more:bool,read:int,seen:int,forced:bool,position:int} */
    public function history(stdClass $thread, User $actor, ?int $before = null, ?int $after = null): array
    {
        $limit = $after !== null ? 10 : 24;
        $rows = DB::table('messages as m')->leftJoin('messages as quoted', static fn ($join) => $join->on('m.thread_id', '=', 'quoted.thread_id')->on('m.reply_position', '=', 'quoted.position'))
            ->where('m.thread_id', $thread->id)
            ->when($before !== null, static fn ($query) => $query->where('m.position', '<', $before))
            ->when($after !== null, static fn ($query) => $query->where('m.position', '>', $after))
            ->orderBy('m.position', $after !== null ? 'asc' : 'desc')->limit($limit + 1)
            ->get(['m.*', DB::raw('LEFT(quoted.body,140) AS quote')]);
        $window = $rows->take($limit);
        if ($after === null) {
            $window = $window->reverse();
        }
        $files = DB::table('message_attachments')->whereIn('message_id', $window->pluck('id'))->orderBy('public_id')->get(['message_id', 'public_id'])->groupBy('message_id');
        $read = (int) DB::table('message_members')->where(['thread_id' => $thread->id, 'user_id' => Conversations::peer($thread, $actor->id)])->value('read_position');
        $messages = $window->values()->map(static function (stdClass $row) use ($actor, $files, $thread): array {
            $attachments = [];
            foreach ($files->get($row->id, []) as $file) {
                $attachments[] = self::attachment($thread->public_id, $file->public_id);
            }

            return ['position' => (int) $row->position, 'mine' => $row->sender_id === $actor->id, 'text' => $row->body,
                'quote' => $row->reply_position ? ($row->quote ?: 'Zdjęcie') : null, 'reply' => $row->reply_position,
                'warn' => (bool) $row->flagged, 'time' => self::time($row->created_at), 'attachments' => $attachments];
        })->all();

        return ['messages' => $messages, 'older' => $after === null && $rows->count() > $limit, 'more' => $after !== null && $rows->count() > $limit,
            'read' => $read, 'seen' => (int) $thread->read_position, 'forced' => (bool) $thread->manual_unread, 'position' => (int) $thread->last_position];
    }

    /** @return array{id:string,thumb:string,url:string,download:string} */
    public static function attachment(string $thread, string $file): array
    {
        return ['id' => $file, 'thumb' => route('messages.file', [$thread, $file, 'miniatura']),
            'url' => route('messages.file', [$thread, $file, 'podglad']), 'download' => route('messages.file', [$thread, $file, 'pobierz'])];
    }

    public static function time(string $value): string
    {
        return CarbonImmutable::parse($value, 'UTC')->setTimezone(config('portal.display_timezone'))->locale('pl')->isoFormat('D MMM YYYY, HH:mm');
    }

    /** @return array{messages:int,notifications:int} */
    public static function badges(int $actor): array
    {
        $messages = DB::table('message_members as members')->join('message_threads as t', 't.id', '=', 'members.thread_id')
            ->where('members.user_id', $actor)->whereNull('members.archived_at')->whereNull('t.retiring_at')
            ->where(static fn ($q) => $q->whereNull('t.company_site_id')->orWhere('t.initiator_id', $actor))
            ->selectRaw('COALESCE(SUM(GREATEST(unread_count,manual_unread)),0) AS unread')->value('unread');
        $unread = DB::table('notifications')->where(['user_id' => $actor, 'in_app' => true])->whereNull('archived_at')->whereNull('read_at')->limit(100)->select('id');
        $notices = DB::query()->fromSub($unread, 'unread')->count();

        return ['messages' => (int) $messages, 'notifications' => $notices];
    }
}
