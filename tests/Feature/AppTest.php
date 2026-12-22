<?php

namespace Tests\Feature;

use App\Http\Controllers\ExcelController;
use App\Models\AuditLog;
use App\Models\Department;
use App\Models\Employee;
use App\Models\QuotaRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class AppTest extends TestCase
{
    use RefreshDatabase;

    private function dept(int $n = 1, array $q = []): Department
    {
        return Department::create($q + ['number' => $n, 'name' => "$n-kafedra", 'quota_professor' => 1, 'quota_dotsent' => 2, 'quota_katta' => 0, 'quota_assistent' => 0]);
    }

    private function user(string $role, ?Department $d = null): User
    {
        return User::create([
            'name' => ucfirst($role), 'email' => $role.uniqid().'@test.uz', 'password' => 'password',
            'role' => $role, 'department_id' => $role === 'mudir' ? $d?->id : null,
        ]);
    }

    private function emp(Department $d, array $o = []): Employee
    {
        return $d->employees()->create($o + ['full_name' => 'Test Xodim', 'position' => 'dotsent', 'employment' => 'asosiy', 'rate' => 1, 'phone' => '+998900000000', 'email' => 'x@y.uz']);
    }

    public function test_data_pages_require_login(): void
    {
        $d = $this->dept();
        $this->emp($d);
        foreach (['/', '/statistika', "/kafedra/{$d->id}", "/kafedra/{$d->id}/chop", "/kafedra/{$d->id}/rasm"] as $url) {
            $this->get($url)->assertRedirect('/kirish');
        }
        $this->get('/kirish')->assertOk();
        $this->actingAs($this->user('kuzatuvchi'))->get("/kafedra/{$d->id}")->assertOk()->assertSee('Test Xodim')->assertSee('+998900000000');
    }

    public function test_hidden_and_inactive_staff_not_shown_to_viewers(): void
    {
        $d = $this->dept();
        $this->emp($d, ['full_name' => 'Yashirin Odam', 'is_public' => false]);
        $this->emp($d, ['full_name' => 'Nofaol Odam', 'is_active' => false]);
        $this->actingAs($this->user('kuzatuvchi'))->get("/kafedra/{$d->id}")->assertDontSee('Yashirin Odam')->assertDontSee('Nofaol Odam');
    }

    public function test_guests_cannot_write_or_export(): void
    {
        $d = $this->dept();
        $this->post("/kafedra/{$d->id}/xodim", [])->assertRedirect('/kirish');
        $this->get('/eksport')->assertRedirect('/kirish');
        $this->get('/jurnal')->assertRedirect('/kirish');
    }

    public function test_role_scope_and_admin_only_routes(): void
    {
        $d1 = $this->dept(1);
        $d2 = $this->dept(2);
        $payload = ['full_name' => 'Yangi', 'position' => 'dotsent', 'employment' => 'asosiy', 'rate' => 0.5];

        $head = $this->user('mudir', $d1);
        $this->actingAs($head)->post("/kafedra/{$d1->id}/xodim", $payload)->assertSessionHasNoErrors()->assertRedirect();
        $this->actingAs($head)->post("/kafedra/{$d2->id}/xodim", $payload)->assertForbidden();
        $foreign = $this->emp($d2);
        $this->actingAs($head)->put("/xodim/{$foreign->id}", $payload)->assertForbidden();
        $this->actingAs($head)->delete("/xodim/{$foreign->id}")->assertForbidden();

        $quota = ['name' => 'X', 'quota_professor' => 5, 'quota_dotsent' => 5, 'quota_katta' => 5, 'quota_assistent' => 5];
        foreach (['mudir' => $head, 'moderator' => $this->user('moderator'), 'kuzatuvchi' => $this->user('kuzatuvchi')] as $u) {
            $this->actingAs($u)->put("/kafedra/{$d1->id}/kvota", $quota)->assertForbidden();
            $this->actingAs($u)->get('/foydalanuvchilar')->assertForbidden();
            $this->actingAs($u)->get('/jurnal')->assertForbidden();
        }
        $this->actingAs($this->user('kuzatuvchi'))->post("/kafedra/{$d1->id}/xodim", $payload)->assertForbidden();
        $this->actingAs($this->user('admin'))->put("/kafedra/{$d1->id}/kvota", $quota + ["number" => $d1->number])->assertRedirect();
        $this->assertEquals(5, $d1->fresh()->quota_professor);
    }

    public function test_quota_counts_only_active_main_and_part_time_in_four_positions(): void
    {
        $d = $this->dept(1, ['quota_dotsent' => 2.5]);
        $this->emp($d, ['rate' => 1]);                                   // sanaladi
        $this->emp($d, ['employment' => 'orindosh', 'rate' => 0.5]);     // sanaladi
        $this->emp($d, ['employment' => 'soatbay', 'rate' => 1]);        // yo'q
        $this->emp($d, ['position' => 'mudir', 'rate' => 1]);            // yo'q
        $this->emp($d, ['is_active' => false, 'rate' => 1]);             // yo'q
        $gone = $this->emp($d, ['rate' => 1]);
        $gone->delete();                                                  // arxiv: yo'q

        $row = app(\App\Services\QuotaService::class)->forDepartment($d);
        $this->assertEquals(1.5, $row['positions']['dotsent']['occupied']);
        $this->assertEquals('under', $row['positions']['dotsent']['status']);
        $this->assertEquals('under', $row['status']); // professor 0/1 ham to'lmagan
        $this->assertEquals('over', app(\App\Services\QuotaService::class)->status(1, 1.25));
        $this->assertEquals('full', app(\App\Services\QuotaService::class)->status(2.5, 2.5));
    }

    public function test_overflow_blocks_head_but_only_warns_moderator(): void
    {
        $d = $this->dept(1, ['quota_dotsent' => 1]);
        $this->emp($d, ['rate' => 1]);
        $payload = ['full_name' => 'Ortiqcha', 'position' => 'dotsent', 'employment' => 'asosiy', 'rate' => 0.5];

        $this->actingAs($this->user('mudir', $d))->post("/kafedra/{$d->id}/xodim", $payload)->assertSessionHasErrors('rate');
        $this->assertDatabaseMissing('employees', ['full_name' => 'Ortiqcha']);

        $this->actingAs($this->user('moderator'))->post("/kafedra/{$d->id}/xodim", $payload)->assertSessionHas('warn');
        $this->assertDatabaseHas('employees', ['full_name' => 'Ortiqcha']);

        // soatbay kvotaga sanalmaydi: mudir qo'sha oladi
        $this->actingAs($this->user('mudir', $d))->post("/kafedra/{$d->id}/xodim", ['employment' => 'soatbay', 'full_name' => 'Soatbay'] + $payload)->assertSessionHasNoErrors();
    }

    public function test_archive_restore_and_audit_trail(): void
    {
        $d = $this->dept();
        $admin = $this->user('admin');
        $e = $this->emp($d);

        $this->actingAs($admin)->delete("/xodim/{$e->id}")->assertRedirect();
        $this->assertSoftDeleted('employees', ['id' => $e->id]);
        $this->actingAs($admin)->get("/kafedra/{$d->id}?arxiv=1")->assertSee('Test Xodim');
        $this->get("/kafedra/{$d->id}")->assertDontSee('Test Xodim');

        $this->actingAs($admin)->post("/xodim/{$e->id}/tiklash")->assertRedirect();
        $this->assertNotSoftDeleted('employees', ['id' => $e->id]);

        $this->actingAs($admin)->put("/xodim/{$e->id}", ['full_name' => 'Yangi Ism', 'position' => 'dotsent', 'employment' => 'asosiy', 'rate' => 1, 'is_active' => 1, 'is_public' => 1]);
        foreach (['employee.created', 'employee.archived', 'employee.restored', 'employee.updated'] as $a) {
            $this->assertTrue(AuditLog::where('action', $a)->exists(), "$a jurnalda yo'q");
        }
        $log = AuditLog::where('action', 'employee.updated')->latest('id')->first();
        $this->assertEquals('Test Xodim', $log->changes['old']['full_name']);
        $this->assertEquals('Yangi Ism', $log->changes['new']['full_name']);
        $this->assertStringContainsString($admin->email, $log->user_label);
        $this->actingAs($admin)->get('/jurnal')->assertOk()->assertSee('employee.updated');
    }

    public function test_quota_request_flow(): void
    {
        $d = $this->dept(1);
        $head = $this->user('mudir', $d);
        $this->actingAs($head)->post("/kafedra/{$d->id}/kvota-sorov", ['quota_professor' => 3, 'quota_dotsent' => 4, 'quota_katta' => 1, 'quota_assistent' => 1, 'reason' => 'Yangi yo\'nalish ochildi'])->assertSessionHasNoErrors();
        $req = QuotaRequest::first();
        $this->assertEquals('pending', $req->status);
        $this->assertEquals(1, $d->fresh()->quota_professor); // hali o'zgarmagan

        $this->actingAs($head)->post("/sorovlar/{$req->id}", ['decision' => 'approve'])->assertForbidden();
        $this->actingAs($this->user('admin'))->post("/sorovlar/{$req->id}", ['decision' => 'approve'])->assertRedirect();
        $this->assertEquals(3, $d->fresh()->quota_professor);
        $this->assertEquals('approved', $req->fresh()->status);
        $this->assertTrue(AuditLog::where('action', 'quota.approved')->exists());
    }

    public function test_snapshot_and_history(): void
    {
        $d = $this->dept(1);
        $this->emp($d);
        $admin = $this->user('admin');
        $this->actingAs($admin)->post('/tarix', ['label' => '2026 boshi'])->assertRedirect();
        $this->emp($d, ['full_name' => 'Keyin kelgan']);
        $this->actingAs($admin)->get('/tarix')->assertRedirect('/sorovlar');
        $this->actingAs($admin)->get('/sorovlar')->assertOk()->assertSee('2026 boshi');
        $this->actingAs($this->user('moderator'))->get('/sorovlar')->assertOk();
        $this->actingAs($this->user('kuzatuvchi'))->get('/sorovlar')->assertForbidden();
    }

    public function test_import_preview_then_confirm_and_formula_safety(): void
    {
        $d = $this->dept(1);
        $head = $this->user('mudir', $d);
        $book = new Spreadsheet();
        $s = $book->getActiveSheet();
        $s->fromArray(['F.I.Sh.', 'Lavozim', 'Ish turi', 'Stavka'], null, 'A1');
        $s->fromArray(['Yaxshi Odam', 'Dotsent', 'Asosiy', 1], null, 'A2');
        $s->fromArray(['Xato Odam', 'Noma\'lum', 'Asosiy', 1], null, 'A3');
        $s->fromArray(['Ingliz Odam', 'Professor', 'Part-time (internal)', 0.5], null, 'A4');
        $path = sys_get_temp_dir().'/imp_test.xlsx';
        (new Xlsx($book))->save($path);

        $this->actingAs($head)->post("/kafedra/{$d->id}/import", ['file' => new UploadedFile($path, 'x.xlsx', null, null, true)])
            ->assertRedirect("/kafedra/{$d->id}/import/korish");
        $this->assertEquals(0, Employee::count()); // hali yozilmagan
        $this->get("/kafedra/{$d->id}/import/korish")->assertOk()->assertSee('Xato Odam');
        $this->post("/kafedra/{$d->id}/import/tasdiq")->assertRedirect();
        $this->assertEquals(['Yaxshi Odam', 'Ingliz Odam'], Employee::orderBy('id')->pluck('full_name')->all());
        $this->assertEquals('orindosh', Employee::where('full_name', 'Ingliz Odam')->value('employment'));

        $other = $this->dept(2);
        $this->post("/kafedra/{$other->id}/import/tasdiq")->assertForbidden();

        $this->assertSame("'=SUM(A1)", ExcelController::safe('=SUM(A1)'));
        $this->assertSame("'@cmd", ExcelController::safe('@cmd'));
        $this->assertSame('Oddiy', ExcelController::safe('Oddiy'));
        $this->assertSame(5, ExcelController::safe(5));
    }

    public function test_exports_work_for_logged_in_users(): void
    {
        $d = $this->dept();
        $this->emp($d, ['full_name' => '=HYPERLINK("x")']);
        $u = $this->user('kuzatuvchi');
        foreach (['/eksport', '/eksport/statistika', "/kafedra/{$d->id}/eksport", "/kafedra/{$d->id}/shablon"] as $url) {
            $this->actingAs($u)->get($url)->assertOk()->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        }
        $this->actingAs($u)->get('/eksport/zaxira')->assertForbidden();
        $this->actingAs($this->user('admin'))->get('/eksport/zaxira')->assertOk();
    }

    public function test_image_is_stored_in_database_and_served(): void
    {
        $d = $this->dept();
        $file = UploadedFile::fake()->image('cover.png', 1600, 900);
        $this->actingAs($this->user('admin'))->post("/kafedra/{$d->id}/rasm", ['image' => $file])->assertSessionHasNoErrors();
        $this->assertNotNull($d->fresh()->image);
        $res = $this->get("/kafedra/{$d->id}/rasm")->assertOk()->assertHeader('content-type', 'image/jpeg');
        [$w] = getimagesizefromstring($res->getContent());
        $this->assertLessThanOrEqual(1000, $w);

        $this->actingAs($this->user('admin'))->post("/kafedra/{$d->id}/rasm", ['remove' => 1]);
        $this->assertNull($d->fresh()->image);
        $this->get("/kafedra/{$d->id}/rasm")->assertNotFound();

        $this->actingAs($this->user('kuzatuvchi'))->post("/kafedra/{$d->id}/rasm", ['image' => $file])->assertForbidden();
    }

    public function test_login_rate_limit_and_audit(): void
    {
        $u = $this->user('admin');
        for ($i = 0; $i < 5; $i++) {
            $this->post('/kirish', ['email' => $u->email, 'password' => 'xato']);
        }
        $this->post('/kirish', ['email' => $u->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->assertTrue(AuditLog::where('action', 'auth.failed')->count() >= 5);
        $this->assertTrue(AuditLog::where('action', 'auth.locked')->exists());
    }

    public function test_login_logout_and_password_policy(): void
    {
        $u = $this->user('admin');
        $this->post('/kirish', ['email' => $u->email, 'password' => 'password'])->assertRedirect('/boshqaruv');
        $this->assertAuthenticatedAs($u);
        $this->put('/profil', ['name' => 'A', 'current_password' => 'password', 'password' => 'qisqa1', 'password_confirmation' => 'qisqa1'])->assertSessionHasErrors('password');
        $this->put('/profil', ['name' => 'A', 'current_password' => 'password', 'password' => 'UzunParol2026x', 'password_confirmation' => 'UzunParol2026x'])->assertSessionHasNoErrors();
        $this->post('/chiqish')->assertRedirect('/');
        $this->assertGuest();
        $this->assertFalse(AuditLog::whereNotNull('changes')->where('action', 'like', 'auth%')->exists());
    }

    public function test_unchecked_checkbox_marks_employee_inactive(): void
    {
        $d = $this->dept(1, ['quota_dotsent' => 1]);
        $admin = $this->user('admin');
        $this->actingAs($admin)->post("/kafedra/{$d->id}/xodim", ['full_name' => 'Ketgan', 'position' => 'dotsent', 'employment' => 'asosiy', 'rate' => 1, 'is_active' => '0', 'is_public' => '1']);
        $this->assertFalse(Employee::first()->is_active);
        $this->assertEquals(0, app(\App\Services\QuotaService::class)->forDepartment($d)['positions']['dotsent']['occupied']);
    }

    public function test_seeder_loads_quota_table_with_correct_totals(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);
        $this->seed(\Database\Seeders\DatabaseSeeder::class); // qayta ishlasa buzilmaydi

        $this->assertEquals(14, Department::count());
        $this->assertEqualsWithDelta(55.25, Department::sum('quota_professor'), 0.001);
        $this->assertEqualsWithDelta(107.75, Department::sum('quota_dotsent'), 0.001);
        $this->assertEqualsWithDelta(94.5, Department::sum('quota_katta'), 0.001);
        $this->assertEqualsWithDelta(72.5, Department::sum('quota_assistent'), 0.001);
        $this->assertEqualsWithDelta(330.0, Department::all()->sum(fn ($d) => $d->quota_professor + $d->quota_dotsent + $d->quota_katta + $d->quota_assistent), 0.001);
        $this->assertEquals('Charm va poyabzal muhandisligi', Department::where('number', 7)->value('name'));
        $this->assertEquals(22.0, Department::where('number', 13)->first()->only(['quota_professor', 'quota_dotsent', 'quota_katta', 'quota_assistent']) ? array_sum(Department::where('number', 13)->first()->only(['quota_professor', 'quota_dotsent', 'quota_katta', 'quota_assistent'])) : 0);
    }

    public function test_seeder_updates_old_placeholder_rows_but_keeps_admin_edits(): void
    {
        Department::create(['number' => 3, 'name' => '3-kafedra']);
        Department::create(['number' => 5, 'name' => 'Admin yozgan nom', 'quota_professor' => 9]);
        $this->seed(\Database\Seeders\DatabaseSeeder::class);

        $this->assertEquals('Iqtisodiyot va menejment', Department::where('number', 3)->value('name'));
        $this->assertEquals(6, Department::where('number', 3)->value('quota_professor'));
        $this->assertEquals('Admin yozgan nom', Department::where('number', 5)->value('name'));
        $this->assertEquals(9, Department::where('number', 5)->value('quota_professor'));
    }

    public function test_locales_have_all_keys(): void
    {
        $uz = array_keys(\Illuminate\Support\Arr::dot(include lang_path('uz/app.php')));
        foreach (['ru', 'en'] as $l) {
            $this->assertSame([], array_values(array_diff($uz, array_keys(\Illuminate\Support\Arr::dot(include lang_path("$l/app.php"))))), "$l da kalitlar yetishmaydi");
        }
        foreach (['uz', 'ru', 'en'] as $l) {
            $this->actingAs($this->user('kuzatuvchi'))->withSession(['locale' => $l])->get('/statistika')->assertOk();
        }
    }

    public function test_admin_pages_open_for_admin_only(): void
    {
        $this->dept(1);
        $admin = $this->user('admin');
        foreach (['/boshqaruv', '/server', '/zaxira', '/sozlamalar', '/foydalanuvchilar', '/jurnal', '/sorovlar'] as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
            $this->actingAs($this->user('moderator'))->get($url)->assertStatus($url === '/sorovlar' ? 200 : 403);
        }
        auth()->logout();
        $this->get('/server')->assertRedirect('/kirish');
    }

    public function test_settings_change_counting_rules(): void
    {
        $d = $this->dept(1, ['quota_dotsent' => 2]);
        $this->emp($d, ['position' => 'dotsent', 'employment' => 'soatbay', 'rate' => 0.5]);
        $q = app(\App\Services\QuotaService::class);
        $this->assertEquals(0, $q->forDepartment($d)['occupied']);
        \App\Models\Setting::put('include_hourly', '1');
        $this->assertEquals(0.5, $q->forDepartment($d)['occupied']);

        $admin = $this->user('admin');
        $this->actingAs($admin)->put('/sozlamalar', ['site_name' => 'Test sayt', 'academic_year' => '2027-2028'])->assertSessionHasNoErrors();
        $this->assertEquals('Test sayt', \App\Models\Setting::get('site_name'));
        $this->assertEquals('0', \App\Models\Setting::get('include_hourly'));   // belgilanmagan toggle o'chadi
        $this->actingAs($admin)->put('/sozlamalar', ['site_name' => 'X', 'academic_year' => 'noto\'g\'ri'])->assertSessionHasErrors('academic_year');
    }

    public function test_backup_create_download_and_restore(): void
    {
        $d = $this->dept(3, ['name' => 'Asl kafedra']);
        $this->emp($d, ['full_name' => 'Asl Xodim']);
        $admin = $this->user('admin');
        $this->actingAs($admin)->post('/zaxira')->assertRedirect();
        $b = \App\Models\Backup::first();
        $this->assertEquals('ok', $b->status);
        $this->assertGreaterThan(1000, $b->size);
        $this->actingAs($admin)->get("/zaxira/{$b->id}/yuklash")->assertOk();

        // ma'lumotni buzamiz, keyin tiklaymiz
        \App\Models\Employee::query()->forceDelete();
        $d->update(['name' => 'Buzilgan']);
        $this->actingAs($admin)->post("/zaxira/{$b->id}/tiklash", ['password' => 'xato-parol'])->assertSessionHasErrors('password');
        $this->assertEquals('Buzilgan', $d->fresh()->name);

        $this->actingAs($admin)->post("/zaxira/{$b->id}/tiklash", ['password' => 'password'])->assertSessionHasNoErrors();
        $this->assertEquals('Asl kafedra', $d->fresh()->name);
        $this->assertEquals(['Asl Xodim'], \App\Models\Employee::pluck('full_name')->all());
        $this->assertTrue(\App\Models\Backup::where('note', 'like', 'Tiklashdan oldingi%')->exists()); // avval joriy holat saqlangan
        $this->assertTrue(AuditLog::where('action', 'backup.restored')->exists());
    }

    public function test_demo_seeder_matches_design_and_can_be_cleared(): void
    {
        $this->seed();
        $q = app(\App\Services\QuotaService::class);
        $t = $q->totals($q->rows());
        $this->assertEquals(330, $t['quota']);
        $this->assertEquals(314, $t['occupied']);
        $rows = $q->rows();
        $this->assertEquals([9, 4, 1], [$rows->where('status', 'under')->count(), $rows->where('status', 'full')->count(), $rows->where('status', 'over')->count()]);

        $this->actingAs(User::where('role', 'admin')->first())->post('/sozlamalar/namuna-ochirish')->assertRedirect();
        $this->assertEquals(0, \App\Models\Employee::withTrashed()->count());
        $this->seed(); // qayta seed namunani qaytarmaydi
        $this->assertEquals(0, \App\Models\Employee::count());
    }

    public function test_request_stats_are_recorded(): void
    {
        $this->actingAs($this->user('kuzatuvchi'))->get('/')->assertOk();
        $this->assertEquals(1, (int) \Illuminate\Support\Facades\DB::table('request_stats')->sum('hits'));
    }

    public function test_admin_creates_edits_and_deletes_department(): void
    {
        $admin = $this->user('admin');
        $payload = ['number' => 20, 'name' => 'Yangi kafedra', 'quota_professor' => 1, 'quota_dotsent' => 2, 'quota_katta' => 3, 'quota_assistent' => 4, 'color' => '#112233'];
        $this->actingAs($this->user('moderator'))->post('/kafedralar', $payload)->assertForbidden();
        $this->actingAs($admin)->post('/kafedralar', $payload)->assertRedirect();
        $d = Department::where('number', 20)->firstOrFail();
        $this->actingAs($admin)->post('/kafedralar', $payload)->assertSessionHasErrors('number'); // takroriy raqam

        $this->actingAs($admin)->put("/kafedra/{$d->id}/kvota", ['number' => 21, 'name' => 'Nomi o\'zgardi'] + $payload)->assertSessionHasNoErrors();
        $this->assertEquals([21, 'Nomi o\'zgardi'], [$d->fresh()->number, $d->fresh()->name]);

        $this->emp($d);
        $this->actingAs($admin)->delete("/kafedra/{$d->id}")->assertSessionHasErrors('delete'); // xodimi bor
        \App\Models\Employee::query()->forceDelete();
        $this->actingAs($admin)->delete("/kafedra/{$d->id}")->assertRedirect('/');
        $this->assertNull(Department::find($d->id));
    }

    public function test_degree_tiers_and_salary(): void
    {
        $d = $this->dept(1, ['quota_dotsent' => 5]);
        $admin = $this->user('admin');
        $base = ['full_name' => 'Maoshli', 'position' => 'dotsent', 'employment' => 'asosiy', 'rate' => 0.5];

        // jadvaldagi daraja: maosh = bazaviy x stavka
        $this->actingAs($admin)->post("/kafedra/{$d->id}/xodim", $base + ['degree' => 'phd'])->assertSessionHasNoErrors();
        $e = Employee::where('full_name', 'Maoshli')->first();
        $this->assertEquals(['phd', 5715290], [$e->degree, $e->salary]); // 11 430 579 x 0,5

        // lavozimga mos kelmaydigan daraja eng quyi darajaga tushadi; qo'lda kiritilgan oylik saqlanadi
        $this->actingAs($admin)->put("/xodim/{$e->id}", array_merge($base, ['position' => 'assistent', 'degree' => 'dsc', 'salary' => 1234567]))->assertSessionHasNoErrors();
        $e->refresh();
        $this->assertEquals(['none', 1234567], [$e->degree, $e->salary]);

        // jadvalsiz lavozimda daraja yo'q
        $this->actingAs($admin)->post("/kafedra/{$d->id}/xodim", ['full_name' => 'Laborant', 'position' => 'laborant', 'employment' => 'asosiy', 'rate' => 1, 'degree' => 'phd'])->assertSessionHasNoErrors();
        $this->assertNull(Employee::where('full_name', 'Laborant')->first()->degree);

        // oylikni faqat boshqaruvchi ko'radi
        $this->actingAs($this->user('kuzatuvchi'))->get("/kafedra/{$d->id}")->assertOk()->assertDontSee('1 234 567');
        $this->actingAs($admin)->get("/kafedra/{$d->id}")->assertSee('1 234 567');

        $this->assertEquals('phd', \App\Support\Pay::normalize('dotsent', 'PhD'));
        $this->assertEquals('dsc', \App\Support\Pay::normalize('professor', 'DSc'));
        $this->assertEquals('one', \App\Support\Pay::normalize('assistent', 'PhD'));
    }
}
