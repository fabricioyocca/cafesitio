<?php

namespace Tests\Feature;

use App\Exceptions\DatabaseTransferException;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Takeaway;
use App\Services\DatabaseTransfer;
use App\Support\EnvironmentFile;
use Illuminate\Database\Connection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Tests\TestCase;

class DatabaseTransferTest extends TestCase
{
    use RefreshDatabase;

    private string $folder;

    private Connection $target;

    protected function setUp(): void
    {
        parent::setUp();

        $this->folder = sys_get_temp_dir().'/manina-test-'.Str::random(12);
        File::makeDirectory($this->folder);
        touch("{$this->folder}/nueva.sqlite");
        config(['database.connections.nueva' => [...config('database.connections.sqlite'), 'url' => null, 'database' => "{$this->folder}/nueva.sqlite"]]);
        $this->artisan('migrate', ['--database' => 'nueva', '--force' => true]);
        $this->target = DB::connection('nueva');
    }

    protected function tearDown(): void
    {
        DB::purge('nueva');
        File::deleteDirectory($this->folder);

        parent::tearDown();
    }

    public function test_every_row_reaches_the_new_database(): void
    {
        $order = Order::factory()->create(['total' => 7000]);
        $order->update(['payment_id' => Payment::factory()->for($order->guest->session, 'session')->create()->id]);
        Takeaway::factory()->draft()->create(['cart' => [['product_id' => 3, 'note' => 'Sin azúcar']]]);

        $copied = app(DatabaseTransfer::class)->transfer(DB::connection(), $this->target);

        $this->assertSame([1, 1, 1], [$copied['orders'], $copied['payments'], $copied['takeaways']]);
        $this->assertSame([$order->id, $order->payment_id], [$this->target->table('orders')->value('id'), $this->target->table('orders')->value('payment_id')]);
        $this->assertSame('Sin azúcar', json_decode($this->target->table('takeaways')->value('cart'), true)[0]['note']);
    }

    public function test_database_with_data_is_never_overwritten(): void
    {
        $this->target->table('users')->insert(['name' => 'Otra persona', 'email' => 'otra@manina.com', 'password' => 'x']);

        $this->assertThrows(fn () => app(DatabaseTransfer::class)->transfer(DB::connection(), $this->target), DatabaseTransferException::class);

        $this->assertSame(1, $this->target->table('users')->count());
    }

    public function test_only_the_given_values_of_the_environment_change(): void
    {
        $path = "{$this->folder}/entorno";
        File::put($path, "APP_NAME=Manina\nDB_CONNECTION=sqlite\n# DB_HOST=localhost\nOTRO=valor\$1\n");
        chmod($path, 0600);

        EnvironmentFile::set($path, ['DB_CONNECTION' => 'mysql', 'DB_HOST' => '127.0.0.1', 'DB_PASSWORD' => 'a$1b']);

        $this->assertSame("APP_NAME=Manina\nDB_CONNECTION=mysql\nDB_HOST=127.0.0.1\nOTRO=valor\$1\nDB_PASSWORD=a\$1b\n", File::get($path));
        $this->assertSame(0600, fileperms($path) & 0777);
    }

    public function test_site_that_already_uses_mysql_is_left_alone(): void
    {
        $default = config('database.default');
        config(['database.connections.otra' => [...config('database.connections.mysql'), 'database' => 'x'], 'database.default' => 'otra']);

        $this->artisan('base:pasar-a-mysql')->assertFailed();

        config(['database.default' => $default]);
    }
}
