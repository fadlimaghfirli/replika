<?php

use App\Enums\UserRole;
use App\Models\ArticleType;
use App\Models\BookType;
use App\Models\User;
use Database\Seeders\MasterDataSeeder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->withoutVite();
});

it('mengarahkan tamu ke login dan admin yang belum terverifikasi ke verifikasi', function () {
    $this->get('/admin/data-master')->assertRedirect(route('login'));

    $admin = User::factory()->withRole(UserRole::Admin)->create(['email_verified_at' => null]);

    $this->actingAs($admin)->get('/admin/data-master')->assertRedirect(route('verification.notice'));
});

it('menolak akses baca dan tulis selain admin', function (UserRole $role) {
    $this->actingAs(User::factory()->withRole($role)->create());
    $item = BookType::query()->create(['name' => 'Monograf']);
    $url = '/admin/data-master/jenis-buku';

    $this->get('/admin/data-master')->assertForbidden();
    $this->post($url)->assertForbidden();
    $this->put($url.'/'.$item->id)->assertForbidden();
    $this->patch($url.'/'.$item->id.'/status', ['is_active' => false])->assertForbidden();
    $this->delete($url.'/'.$item->id)->assertForbidden();

    expect($item->refresh()->is_active)->toBeTrue();
})->with([
    'mahasiswa' => [UserRole::from('mahasiswa')],
    'dosen' => [UserRole::from('dosen')],
]);

it('menampilkan lima kartu dan sepuluh baris per halaman', function () {
    $this->actingAs(User::factory()->withRole(UserRole::Admin)->create());
    $this->seed(MasterDataSeeder::class);

    $this->get('/admin/data-master')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('admin/master-data/index')
        ->has('groups', 5)
        ->where('groups.0.count', 12)
        ->where('groups.1.count', 2)
        ->where('groups.2.count', 4)
        ->where('groups.3.count', 8)
        ->where('groups.4.count', 5)
        ->where('filters.group', 'bidang-keilmuan')
        ->where('entries.total', 12)
        ->where('entries.last_page', 2)
        ->has('entries.data', 10)
        ->where('entries.data.0.name', 'Rekayasa Perangkat Lunak')
    );

    $this->get('/admin/data-master?page=2')->assertInertia(fn (Assert $page) => $page
        ->where('entries.current_page', 2)
        ->has('entries.data', 2)
    );
});

it('mengelola tiap kelompok dan tetap mempertahankan slug saat nama berubah', function (string $group, string $table) {
    $this->actingAs(User::factory()->withRole(UserRole::Admin)->create());
    $index = '/admin/data-master?group='.$group;
    $url = '/admin/data-master/'.$group;
    $data = [
        'name' => 'Contoh Baru',
        'description' => 'Keterangan',
        'sort_order' => 4,
        'is_active' => true,
        'slug' => 'abaikan',
    ];

    $this->from($index)->post($url, $data)->assertSessionHasNoErrors()->assertRedirect($index);
    $this->assertDatabaseHas($table, ['slug' => 'contoh-baru', 'sort_order' => 4]);
    $id = DB::table($table)->where('slug', 'contoh-baru')->value('id');
    $item = $url.'/'.$id;

    $this->from($index)->put($item, $data)->assertSessionHasNoErrors()->assertRedirect($index);
    $data['name'] = 'Nama Baru';
    $this->from($index)->put($item, $data)->assertSessionHasNoErrors()->assertRedirect($index);
    $this->assertDatabaseHas($table, ['id' => $id, 'name' => 'Nama Baru', 'slug' => 'contoh-baru']);

    $this->from($index)->patch($item.'/status', ['is_active' => false, 'name' => 'Abaikan'])
        ->assertSessionHasNoErrors()->assertRedirect($index);
    $this->assertDatabaseHas($table, ['id' => $id, 'name' => 'Nama Baru', 'is_active' => false]);

    $this->from($index)->delete($item)->assertSessionHasNoErrors()->assertRedirect($index);
    $this->assertDatabaseMissing($table, ['id' => $id]);
})->with([
    ['bidang-keilmuan', 'fields_of_study'],
    ['jenis-artikel', 'article_types'],
    ['jenis-buku', 'book_types'],
    ['jenis-hki', 'intellectual_property_types'],
    ['indeksasi-publikasi', 'indexings'],
]);

it('memvalidasi masukan dan membatasi keunikan nama per kelompok', function () {
    $this->actingAs(User::factory()->withRole(UserRole::Admin)->create());
    $url = '/admin/data-master/jenis-artikel';
    $data = ['name' => 'Jurnal', 'sort_order' => 0, 'is_active' => true];

    BookType::query()->create(['name' => 'Jurnal']);
    $this->post($url, $data)->assertSessionHasNoErrors();
    $this->post($url, $data)->assertSessionHasErrors('name');
    $this->post($url, [
        'name' => '  ',
        'sort_order' => 65536,
        'description' => str_repeat('a', 2001),
        'is_active' => 'x',
    ])->assertSessionHasErrors(['name', 'description', 'sort_order', 'is_active']);

    $entry = ArticleType::query()->create(['name' => 'Prosiding']);
    $this->put($url.'/'.$entry->id, $data)->assertSessionHasErrors('name');
    $this->patch($url.'/'.$entry->id.'/status', ['is_active' => 'x'])->assertSessionHasErrors('is_active');
    expect($entry->refresh()->name)->toBe('Prosiding');
});

it('mencari nama secara literal dan menyaring status dalam kelompok yang dipilih', function () {
    $this->actingAs(User::factory()->withRole(UserRole::Admin)->create());
    BookType::query()->create(['name' => 'Buku 100%', 'is_active' => false]);
    BookType::query()->create(['name' => 'Buku 100', 'is_active' => false]);
    BookType::query()->create(['name' => 'Buku 50%']);

    $this->get('/admin/data-master?group=jenis-buku&q=%25&status=inactive')
        ->assertInertia(fn (Assert $page) => $page
            ->where('groups.2.count', 3)
            ->where('entries.total', 1)
            ->where('entries.data.0.name', 'Buku 100%')
        );
});

it('mengembalikan halaman di luar batas ke halaman terakhir tanpa kehilangan filter', function () {
    $this->actingAs(User::factory()->withRole(UserRole::Admin)->create());
    $this->seed(MasterDataSeeder::class);

    $this->get('/admin/data-master?group=jenis-buku&q=Ajar&status=active&page=2')
        ->assertRedirect(route('admin.master-data.index', [
            'group' => 'jenis-buku', 'q' => 'Ajar', 'status' => 'active', 'page' => 1,
        ]));
});

it('menolak kelompok di luar daftar dan id yang tidak ditemukan', function () {
    $this->actingAs(User::factory()->withRole(UserRole::Admin)->create());

    $this->get('/admin/data-master?group=users')->assertNotFound();
    $this->post('/admin/data-master/users')->assertNotFound();
    $this->delete('/admin/data-master/jenis-buku/999999')->assertNotFound();
});

it('memblokir penghapusan kategori yang masih dirujuk', function () {
    if (DB::connection()->getDriverName() !== 'sqlite') {
        $this->markTestSkipped('Tabel pengujian sementara ini hanya digunakan pada SQLite.');
    }

    $this->actingAs(User::factory()->withRole(UserRole::Admin)->create());
    $entry = BookType::query()->create(['name' => 'Monograf']);

    Schema::create('test_book_references', function (Blueprint $table) {
        $table->foreignId('book_type_id')->constrained('book_types')->restrictOnDelete();
    });

    try {
        DB::table('test_book_references')->insert(['book_type_id' => $entry->id]);

        $this->from('/admin/data-master?group=jenis-buku')
            ->delete('/admin/data-master/jenis-buku/'.$entry->id)
            ->assertSessionHasErrors('deletion');

        $this->assertDatabaseHas('book_types', ['id' => $entry->id]);
    } finally {
        Schema::dropIfExists('test_book_references');
    }
});
