<?php

use App\Modules\Cms\Cms;
use App\Modules\Cms\CmsAdmin;
use App\Modules\Cms\CmsFeedFetcher;
use App\Modules\Cms\CmsFeeds;
use App\Modules\Cms\CmsNewsletterWork;
use App\Modules\Cms\CmsRead;
use App\Modules\Cms\CmsWorkflow;
use App\Modules\Cms\SendCmsNewsletter;
use App\Modules\Users\User;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;

require dirname(__DIR__).'/portal/vendor/autoload.php';
$app = require dirname(__DIR__).'/portal/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
if (! $app->environment('testing') || config('database.connections.mysql.database') !== 'wu15_benchmark'
    || DB::table('cms_entries')->exists() || DB::table('users')->exists()) {
    throw new RuntimeException('Wymagana odizolowana pusta baza wu15_benchmark.');
}
config(['cache.default'=>'array','cms.test_mail'=>true]);
Queue::fake([SendCmsNewsletter::class]);
$rows = (int) (getenv('WU15_BENCH_ROWS') ?: 100000);
if ($rows < 1000 || $rows > 100000) {
    throw new RuntimeException('Nieprawidłowa skala pomiaru.');
}
$actor = User::forceCreate(['name'=>'Konto pomiarowe CMS','email'=>'cms-benchmark@example.test','email_verified_at'=>now(),'password'=>Str::random(50)]);
$actor->roles()->attach(DB::table('roles')->where('slug','administrator')->value('id'));
$owner = $actor->id;
$start = hrtime(true);
DB::statement('CREATE TABLE cms_bench_digits (digit INT PRIMARY KEY) ENGINE=InnoDB');
DB::statement('INSERT INTO cms_bench_digits VALUES (0),(1),(2),(3),(4),(5),(6),(7),(8),(9)');
DB::statement('CREATE TABLE cms_bench_numbers (n INT PRIMARY KEY) ENGINE=InnoDB');
DB::statement('INSERT INTO cms_bench_numbers SELECT 1+a.digit+10*b.digit+100*c.digit+1000*d.digit+10000*e.digit
    FROM cms_bench_digits a CROSS JOIN cms_bench_digits b CROSS JOIN cms_bench_digits c
    CROSS JOIN cms_bench_digits d CROSS JOIN cms_bench_digits e');
DB::statement("INSERT INTO cms_categories(id,slug,label) SELECT n,CONCAT('temat-',n),CONCAT('Temat ',n) FROM cms_bench_numbers WHERE n<=120");
DB::statement("INSERT INTO cms_tags(id,slug,label) SELECT n,CONCAT('tag-',n),CONCAT('Tag ',n) FROM cms_bench_numbers WHERE n<=500");
DB::statement("INSERT INTO portal_media(id,public_id,kind,label,alt_text,licence,file_key,width,height,bytes,digest,created_at)
    SELECT n,CONCAT('03',LPAD(n,24,'0')),'image',CONCAT('Zdjęcie ',n),'Opis zdjęcia','Syntetyczne',MD5(CONCAT('image',n)),
    1600,970,52000,SHA2(CONCAT('image',n),256),UTC_TIMESTAMP() FROM cms_bench_numbers WHERE n<=2500");
DB::statement("INSERT INTO cms_entries(id,public_id,type,owner_id,version,draft_title,state,correction_at,published_at,created_at,updated_at)
    SELECT n,CONCAT('04',LPAD(n,24,'0')),IF(MOD(n,5)=0,'event','news'),?,5,CONCAT('Materiał do pomiaru ',n),
    IF(MOD(n,11)=0,'review','published'),IF(MOD(n,10)=0,DATE_ADD(UTC_TIMESTAMP(),INTERVAL MOD(n,28) DAY),NULL),
    UTC_TIMESTAMP()-INTERVAL 1 DAY,UTC_TIMESTAMP()-INTERVAL 10 DAY,UTC_TIMESTAMP()-INTERVAL 1 DAY
    FROM cms_bench_numbers WHERE n<=?",[$owner,$rows]);
$body = Cms::json(['title'=>'Materiał z laboratorium','lead'=>'Krótka zapowiedź wprowadzająca do treści.',
    'blocks'=>[['type'=>'paragraph','text'=>'Opis technik montażu i termomodernizacji w domach. Dane syntetyczne.']]]);
DB::statement('INSERT INTO cms_versions(entry_id,number,actor_id,body,created_at)
    SELECT n,d.digit+1,?,?,UTC_TIMESTAMP() FROM cms_bench_numbers CROSS JOIN cms_bench_digits d WHERE n<=? AND d.digit<5',[$owner,$body,$rows]);
DB::statement("INSERT INTO cms_publications(entry_id,revision_id,section,slug,type,category_id,cover_id,title,summary,search_text,content_digest,event_state,event_starts,
    first_published_at,updated_content_at)
    SELECT e.id,v.id,IF(e.type='event','wydarzenia','aktualnosci'),CONCAT('material-',e.id),e.type,1+MOD(e.id,120),1+MOD(e.id,2500),
    e.draft_title,'Zapowiedź materiału syntetycznego.',IF(MOD(e.id,7)=0,'termomodernizacja montaż kotła','budownictwo renowacja wnętrz'),SHA2(e.draft_title,256),
    IF(e.type='event','upcoming',NULL),IF(e.type='event',DATE_ADD(UTC_TIMESTAMP(),INTERVAL MOD(e.id,28) DAY),NULL),
    e.published_at,e.updated_at FROM cms_entries e JOIN cms_versions v ON v.entry_id=e.id AND v.number=5");
DB::statement('INSERT INTO cms_publication_tags(tag_id,entry_id) SELECT 1+MOD(entry_id,500),entry_id FROM cms_publications');
DB::statement("INSERT INTO cms_subscribers(id,public_id,email_digest,email_cipher,purposes,locations,consent_version,requested_at,confirmed_at)
    SELECT n,CONCAT('05',LPAD(n,24,'0')),SHA2(CONCAT('subscriber',n),256),?,JSON_ARRAY(MOD(n,120)+1),JSON_ARRAY(),'test',
    UTC_TIMESTAMP()-INTERVAL 4 DAY,UTC_TIMESTAMP()-INTERVAL 3 DAY FROM cms_bench_numbers WHERE n<=?",
    [Illuminate\Support\Facades\Crypt::encryptString('benchmark-newsletter@example.test'),$rows]);
DB::statement("INSERT INTO cms_events(entry_id,actor_id,version,action,detail,created_at)
    SELECT n,?,d.digit+1,'revision.saved','Pomiar',UTC_TIMESTAMP()-INTERVAL 1 DAY
    FROM cms_bench_numbers CROSS JOIN cms_bench_digits d WHERE n<=? AND d.digit<4",[$owner,$rows]);
$issue = DB::table('cms_newsletters')->insertGetId(['public_id'=>(string)Str::ulid(),'created_by'=>$owner,'subject'=>'Wcześniejszy numer pomiarowy',
    'body'=>Cms::json(['Treść techniczna.']),'state'=>'complete','scheduled_at'=>now()->subDay(),'created_at'=>now()->subDays(2)]);
DB::statement("INSERT INTO cms_newsletter_deliveries(newsletter_id,subscriber_id,state,subscriber_version,updated_at)
    SELECT ?,n,'accepted',1,UTC_TIMESTAMP() FROM cms_bench_numbers WHERE n<=?",[$issue,$rows]);
DB::statement("INSERT INTO cms_newsletter_links(subscriber_id,digest,purpose,access_version,expires_at,created_at)
    SELECT n,SHA2(CONCAT('old-link',n),256),'confirm',1,UTC_TIMESTAMP()-INTERVAL 2 DAY,UTC_TIMESTAMP()-INTERVAL 3 DAY
    FROM cms_bench_numbers WHERE n<=?",[$rows]);
$prepared = round((hrtime(true)-$start)/1e9,2);

function cmsSample(callable $task): array
{
    $samples=[];
    for ($i=0;$i<24;$i++) {
        $started=hrtime(true);
        $task($i);
        $samples[]=(hrtime(true)-$started)/1e6;
    }
    sort($samples);
    return ['samples'=>24,'p50_ms'=>round($samples[11],3),'p95_ms'=>round($samples[22],3),'max_ms'=>round(max($samples),3)];
}

$request = Request::create('https://localhost/admin/redakcja');
$request->setUserResolver(static fn () => $actor);
$workflow = app(CmsWorkflow::class);
$template = ['title'=>'Nowy materiał testowy','lead'=>'Opis z laboratorium.',
    'blocks'=>[['type'=>'paragraph','text'=>'Próba zapisu wersji oraz dołączenia źródła.']]];
$measured = [
    'list' => cmsSample(fn () => CmsRead::filter([], 'aktualnosci')->limit(15)->get()),
    'detail' => cmsSample(function (int $n): void {
        $article = CmsRead::find('aktualnosci','material-'.(5*$n+1));
        Cms::decode(DB::table('cms_versions')->where('id',$article->revision_id)->value('body'));
    }),
    'search' => cmsSample(fn () => CmsRead::filter(['q'=>'termomodernizacja'])->limit(15)->get()),
    'calendar' => cmsSample(fn () => CmsRead::upcoming()->limit(28)->get()),
    'admin_cold' => cmsSample(function () use ($request): void {
        Cache::forget('cms.dashboard.counts.all');
        app(CmsAdmin::class)->dashboard($request);
    }),
    'admin_warm' => cmsSample(fn () => app(CmsAdmin::class)->dashboard($request)),
    'version' => cmsSample(function (int $n) use ($workflow,$actor,$template): void {
        $item = $workflow->create($actor,'article',array_replace($template,['title'=>'Próba wersji numer '.$n]));
        $workflow->save($actor,$item->public_id,1,['lead'=>'Poprawiona treść do pomiaru.']);
    }),
    'schedule' => cmsSample(function (int $n) use ($workflow,$actor,$template): void {
        $item = $workflow->create($actor,'article',array_replace($template,['title'=>'Próba harmonogramu numer '.$n]));
        $workflow->change($actor,$item->public_id,1,'submit');
        $workflow->change($actor,$item->public_id,1,'approve');
        $workflow->change($actor,$item->public_id,1,'schedule',at:CarbonImmutable::now('UTC')->addHour());
        DB::table('cms_entries')->where('id',$item->id)->update(['scheduled_at'=>now()->subMinute()]);
        $workflow->tick(hrtime(true)+1_000_000_000);
    }),
];
$issue = DB::table('cms_newsletters')->insertGetId(['public_id'=>(string)Str::ulid(),'created_by'=>$owner,'subject'=>'Partie i kolejka pomiarowa',
    'body'=>Cms::json(['Treść wyłącznie do pomiaru.']),'state'=>'scheduled','scheduled_at'=>now(),'created_at'=>now()]);
$measured['newsletter'] = cmsSample(function () use ($issue): void {
    app(CmsNewsletterWork::class)->tick(hrtime(true)+400_000_000);
    DB::table('cms_newsletter_deliveries')->where('newsletter_id',$issue)->where('state','queued')->update(['state'=>'skipped']);
});
$source = DB::table('cms_sources')->insertGetId(['name'=>'Źródło testowe','url'=>'https://publisher.example.org/feed','licence'=>'Syntetyczne',
    'usage_rules'=>'Próba lokalna','kind'=>'feed','active'=>true]);
$fetcher = new class implements CmsFeedFetcher
{
    public function read(string $url,int $timeoutMilliseconds): string
    {
        $id = (string) Str::ulid();

        return '<rss version="2.0"><channel><item><title>Temat z pomiaru</title><link>https://publisher.example.org/'.$id.'</link><guid>'.$id.'</guid></item></channel></rss>';
    }
};
$feed = new CmsFeeds($fetcher);
$measured['rss'] = cmsSample(function () use ($feed,$source): void {
    DB::table('cms_sources')->where('id',$source)->update(['next_at'=>null]);
    $feed->pull(DB::table('cms_sources')->find($source),1500);
});
$measured['retention'] = cmsSample(fn () => app(CmsNewsletterWork::class)->prune());
echo json_encode(['mysql'=>DB::selectOne('SELECT VERSION() AS version')->version,'php'=>PHP_VERSION,'seed_seconds'=>$prepared,
    'rows'=>['articles'=>$rows,'versions'=>5*$rows,'subscribers'=>$rows,'events'=>5*$rows,'media'=>2500,'categories'=>120,'tags'=>500],
    'scenarios'=>$measured],JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR).PHP_EOL;
