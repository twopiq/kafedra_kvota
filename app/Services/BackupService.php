<?php

namespace App\Services;

use App\Models\Backup;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Setting;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class BackupService
{
    private const DEPT_HEAD = ['number', 'name', 'quota_professor', 'quota_dotsent', 'quota_katta', 'quota_assistent', 'color'];
    private const EMP_HEAD = ['department_number', 'full_name', 'position', 'employment', 'rate', 'degree', 'phone', 'email', 'notes', 'is_active', 'is_public', 'archived', 'salary'];

    public function spreadsheet(): Spreadsheet
    {
        $book = new Spreadsheet();
        $d = $book->getActiveSheet()->setTitle('Kafedralar');
        $d->fromArray(self::DEPT_HEAD, null, 'A1');
        $r = 2;
        foreach (Department::orderBy('number')->get() as $x) {
            $d->fromArray($this->safe([$x->number, $x->name, (float) $x->quota_professor, (float) $x->quota_dotsent, (float) $x->quota_katta, (float) $x->quota_assistent, $x->color]), null, 'A'.$r++);
        }
        $e = $book->createSheet()->setTitle('Xodimlar');
        $e->fromArray(self::EMP_HEAD, null, 'A1');
        $r = 2;
        foreach (Employee::withTrashed()->with('department')->orderBy('department_id')->orderBy('id')->get() as $x) {
            $e->fromArray($this->safe([$x->department->number, $x->full_name, $x->position, $x->employment, $x->rate, $x->degree, $x->phone, $x->email, $x->notes, (int) $x->is_active, (int) $x->is_public, $x->deleted_at ? 1 : 0, $x->salary]), null, 'A'.$r++);
        }

        return $book;
    }

    private function safe(array $row): array
    {
        return array_map(fn ($v) => \App\Http\Controllers\ExcelController::safe($v), $row);
    }

    public function bytes(): string
    {
        ob_start();
        (new Xlsx($this->spreadsheet()))->save('php://output');

        return ob_get_clean();
    }

    public function create(string $method = 'manual', ?User $user = null, ?string $note = null): Backup
    {
        try {
            $bytes = $this->bytes();
            $b = Backup::create(['method' => $method, 'size' => strlen($bytes), 'data' => base64_encode($bytes), 'user_id' => $user?->id, 'note' => $note]);
        } catch (\Throwable $e) {
            report($e);
            $b = Backup::create(['method' => $method, 'status' => 'failed', 'user_id' => $user?->id, 'note' => mb_substr($e->getMessage(), 0, 250)]);
        }
        $this->prune();

        return $b;
    }

    /** Oxirgi 24 soat ichida zaxira bo'lmasa, avtomatik yaratadi. */
    public function ensureDaily(): void
    {
        if (! Backup::where('status', 'ok')->where('created_at', '>=', now()->subDay())->exists()) {
            $this->create('auto');
        }
    }

    public function prune(): void
    {
        $days = max(1, (int) Setting::get('backup_retention_days', '30'));
        Backup::where('created_at', '<', now()->subDays($days))->delete();
    }

    /** Zaxiradan tiklash: avval joriy holat nusxalanadi, keyin hammasi bitta tranzaksiyada almashtiriladi. */
    public function restore(Backup $backup, User $user): array
    {
        $tmp = tempnam(sys_get_temp_dir(), 'bk');
        file_put_contents($tmp, base64_decode((string) $backup->data));
        try {
            $book = IOFactory::load($tmp);
        } finally {
            @unlink($tmp);
        }
        $depts = $book->getSheetByName('Kafedralar')?->toArray(null, true, true, false);
        $emps = $book->getSheetByName('Xodimlar')?->toArray(null, true, true, false);
        if (! $depts || ! $emps || array_slice($depts[0], 0, count(self::DEPT_HEAD)) !== self::DEPT_HEAD || array_slice($emps[0], 0, 12) !== array_slice(self::EMP_HEAD, 0, 12)) {
            throw new \RuntimeException('Zaxira fayli formati noto\'g\'ri.');
        }

        $this->create('auto', $user, 'Tiklashdan oldingi holat');

        return DB::transaction(function () use ($depts, $emps) {
            $byNumber = [];
            foreach (array_slice($depts, 1) as $row) {
                if ($row[0] === null || $row[0] === '') {
                    continue;
                }
                $d = Department::updateOrCreate(['number' => (int) $row[0]], [
                    'name' => ltrim((string) $row[1], "'"), 'quota_professor' => (float) $row[2], 'quota_dotsent' => (float) $row[3],
                    'quota_katta' => (float) $row[4], 'quota_assistent' => (float) $row[5], 'color' => $row[6] ?: '#4B32E0',
                ]);
                $byNumber[$d->number] = $d->id;
            }
            Employee::withTrashed()->get()->each->forceDelete();
            $n = 0;
            foreach (array_slice($emps, 1) as $row) {
                if (! isset($byNumber[(int) $row[0]]) || trim((string) $row[1]) === '') {
                    continue;
                }
                $e = Employee::create([
                    'department_id' => $byNumber[(int) $row[0]], 'full_name' => ltrim((string) $row[1], "'"), 'position' => $row[2], 'employment' => $row[3],
                    'rate' => (float) $row[4], 'degree' => $row[5] ?: null, 'salary' => isset($row[12]) && $row[12] !== '' ? (int) $row[12] : null, 'phone' => $row[6] ?: null, 'email' => $row[7] ?: null, 'notes' => $row[8] ?: null,
                    'is_active' => (bool) $row[9], 'is_public' => (bool) $row[10],
                ]);
                if ((int) $row[11] === 1) {
                    $e->delete();
                }
                $n++;
            }

            return ['departments' => count($byNumber), 'employees' => $n];
        });
    }
}
