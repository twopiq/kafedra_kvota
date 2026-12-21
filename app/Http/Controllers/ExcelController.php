<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\Employee;
use App\Services\QuotaService;
use App\Support\Audit;
use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class ExcelController extends Controller
{
    private function headers(): array
    {
        return [__('app.col_name'), __('app.col_position'), __('app.col_employment'), __('app.col_rate'), __('app.col_degree'), __('app.col_phone'), __('app.col_email')];
    }

    private function employeeRow(Employee $e): array
    {
        return [$e->full_name, __('app.pos.'.$e->position), __('app.emp.'.$e->employment), $e->rate, $e->degree, $e->phone, $e->email];
    }

    /** Excel formulasi (=, +, -, @) sifatida ishlamasligi uchun matnni xavfsizlash. */
    public static function safe(mixed $v): mixed
    {
        return (is_string($v) && $v !== '' && preg_match('/^[=+\-@\t\r]/', $v)) ? "'".$v : $v;
    }

    private function put($sheet, array $row, int $r): void
    {
        $sheet->fromArray(array_map([self::class, 'safe'], $row), null, 'A'.$r);
    }

    private function style($sheet, int $cols, int $row = 1): void
    {
        $range = 'A'.$row.':'.chr(64 + $cols).$row;
        $sheet->getStyle($range)->getFont()->setBold(true);
        $sheet->getStyle($range)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('DBEAFE');
        for ($i = 1; $i <= $cols; $i++) {
            $sheet->getColumnDimensionByColumn($i)->setAutoSize(true);
        }
    }

    private function download(Spreadsheet $book, string $name)
    {
        return response()->streamDownload(function () use ($book) {
            (new Xlsx($book))->save('php://output');
        }, $name, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    public function exportDepartment(Department $department)
    {
        Audit::record('export.department', $department->name, 'department', $department->id, $department->id);
        $book = new Spreadsheet();
        $sheet = $book->getActiveSheet()->setTitle(mb_substr($department->number.'-kafedra', 0, 30));
        $this->put($sheet, $this->headers(), 1);
        $r = 2;
        foreach ($department->employees()->orderBy('full_name')->get() as $e) {
            $this->put($sheet, $this->employeeRow($e), $r++);
        }
        $this->style($sheet, 7);

        return $this->download($book, 'kafedra-'.$department->number.'.xlsx');
    }

    public function exportAll()
    {
        Audit::record('export.all');
        $book = new Spreadsheet();
        $sheet = $book->getActiveSheet()->setTitle(__('app.all_staff'));
        $this->put($sheet, array_merge([__('app.department')], $this->headers()), 1);
        $r = 2;
        foreach (Employee::with('department')->orderBy('department_id')->orderBy('full_name')->get() as $e) {
            $this->put($sheet, array_merge([$e->department->number.'. '.$e->department->name], $this->employeeRow($e)), $r++);
        }
        $this->style($sheet, 8);

        return $this->download($book, 'xodimlar.xlsx');
    }

    public function exportStats(QuotaService $quota)
    {
        Audit::record('export.stats');
        $rows = $quota->rows();
        $book = new Spreadsheet();
        $sheet = $book->getActiveSheet()->setTitle(__('app.stats'));
        $head = ['№', __('app.department')];
        foreach (array_keys(QuotaService::MAP) as $p) {
            $head[] = __('app.pos.'.$p).' ('.__('app.quota').')';
            $head[] = __('app.pos.'.$p).' ('.__('app.occupied').')';
        }
        array_push($head, __('app.quota'), __('app.occupied'), __('app.difference'), __('app.status'));
        $this->put($sheet, $head, 1);
        $r = 2;
        foreach ($rows as $row) {
            $line = [$row['department']->number, $row['department']->name];
            foreach ($row['positions'] as $p) {
                $line[] = $p['quota'];
                $line[] = $p['occupied'];
            }
            array_push($line, $row['quota'], $row['occupied'], $row['diff'], __('app.st.'.$row['status']));
            $this->put($sheet, $line, $r++);
        }
        $t = $quota->totals($rows);
        $line = ['', __('app.total')];
        foreach ($t['positions'] as $p) {
            $line[] = $p['quota'];
            $line[] = $p['occupied'];
        }
        array_push($line, $t['quota'], $t['occupied'], $t['diff'], '');
        $this->put($sheet, $line, $r);
        $sheet->getStyle('A'.$r.':L'.$r)->getFont()->setBold(true);
        $this->style($sheet, 12);

        return $this->download($book, 'statistika.xlsx');
    }

    public function template(Department $department)
    {
        $book = new Spreadsheet();
        $sheet = $book->getActiveSheet();
        $this->put($sheet, $this->headers(), 1);
        $this->put($sheet, ['Aliyev Vali Karimovich', __('app.pos.dotsent'), __('app.emp.asosiy'), 1, 'PhD', '+998901234567', 'vali@example.uz'], 2);
        $this->style($sheet, 7);

        return $this->download($book, 'shablon.xlsx');
    }

    /** 1-qadam: faylni o'qib, sessiyaga saqlaydi va oldindan ko'rsatadi. */
    public function import(Request $request, Department $department)
    {
        abort_unless($request->user()->canManage($department), 403);
        $request->validate(['file' => 'required|file|mimes:xlsx,xls|max:5120']);

        try {
            $rows = IOFactory::load($request->file('file')->getRealPath())->getActiveSheet()->toArray(null, true, true, false);
        } catch (\Throwable $e) {
            return back()->withErrors(['file' => __('app.import_bad_file')]);
        }
        $rows = array_slice($rows, 1, 501);
        if (count($rows) > 500) {
            return back()->withErrors(['file' => __('app.import_too_many')]);
        }

        $posMap = $this->reverseMap('pos', Employee::POSITIONS);
        $empMap = $this->reverseMap('emp', Employee::EMPLOYMENTS);
        $parsed = [];

        foreach ($rows as $i => $row) {
            $name = trim((string) ($row[0] ?? ''));
            if ($name === '') {
                continue;
            }
            $errors = [];
            $pos = $posMap[$this->norm((string) ($row[1] ?? ''))] ?? null;
            $emp = $empMap[$this->norm((string) ($row[2] ?? ''))] ?? 'asosiy';
            $rate = (float) str_replace(',', '.', (string) ($row[3] ?? 1));
            $email = trim((string) ($row[6] ?? ''));
            if (! $pos) {
                $errors[] = __('app.err_position');
            }
            if ($rate < 0.05 || $rate > 2) {
                $errors[] = __('app.err_rate');
            }
            if ($email !== '' && ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $errors[] = __('app.err_email');
            }
            $parsed[] = [
                'line' => $i + 2,
                'errors' => $errors,
                'data' => [
                    'full_name' => mb_substr($name, 0, 150), 'position' => $pos, 'employment' => $emp, 'rate' => $rate,
                    'degree' => ($row[4] ?? null) ? mb_substr((string) $row[4], 0, 100) : null,
                    'phone' => ($row[5] ?? null) ? mb_substr((string) $row[5], 0, 40) : null,
                    'email' => $email !== '' && ! $errors ? $email : null,
                ],
            ];
        }

        if (! $parsed) {
            return back()->withErrors(['file' => __('app.import_empty')]);
        }
        session(['import_preview' => ['department_id' => $department->id, 'rows' => $parsed]]);

        return redirect()->route('import.preview', $department);
    }

    public function preview(Request $request, Department $department)
    {
        abort_unless($request->user()->canManage($department), 403);
        $p = session('import_preview');
        abort_unless($p && $p['department_id'] === $department->id, 404);

        return view('departments.import-preview', ['department' => $department, 'rows' => $p['rows']]);
    }

    /** 2-qadam: xatosiz qatorlarni bazaga yozadi. */
    public function confirm(Request $request, Department $department)
    {
        abort_unless($request->user()->canManage($department), 403);
        $p = session()->pull('import_preview');
        abort_unless($p && $p['department_id'] === $department->id, 404);

        $added = 0;
        $skipped = 0;
        foreach ($p['rows'] as $row) {
            if ($row['errors']) {
                $skipped++;

                continue;
            }
            $department->employees()->create($row['data']);
            $added++;
        }
        Audit::record('import', $department->name.": +$added, o'tkazib yuborildi $skipped", 'department', $department->id, $department->id);

        return redirect()->route('departments.show', $department)->with('ok', __('app.import_done', ['added' => $added, 'skipped' => $skipped]));
    }

    public function cancel(Request $request, Department $department)
    {
        session()->forget('import_preview');

        return redirect()->route('departments.show', $department);
    }

    /** To'liq zaxira nusxa (admin): kafedralar, kvotalar, barcha xodimlar (arxivdagilar ham). */
    public function backup()
    {
        Audit::record('export.backup');
        $book = new Spreadsheet();
        $d = $book->getActiveSheet()->setTitle('Kafedralar');
        $this->put($d, ['number', 'name', 'quota_professor', 'quota_dotsent', 'quota_katta', 'quota_assistent', 'color'], 1);
        $r = 2;
        foreach (Department::orderBy('number')->get() as $x) {
            $this->put($d, [$x->number, $x->name, (float) $x->quota_professor, (float) $x->quota_dotsent, (float) $x->quota_katta, (float) $x->quota_assistent, $x->color], $r++);
        }
        $e = $book->createSheet()->setTitle('Xodimlar');
        $this->put($e, ['department_number', 'full_name', 'position', 'employment', 'rate', 'degree', 'phone', 'email', 'notes', 'is_active', 'is_public', 'archived'], 1);
        $r = 2;
        foreach (Employee::withTrashed()->with('department')->orderBy('department_id')->orderBy('id')->get() as $x) {
            $this->put($e, [$x->department->number, $x->full_name, $x->position, $x->employment, $x->rate, $x->degree, $x->phone, $x->email, $x->notes, (int) $x->is_active, (int) $x->is_public, $x->deleted_at ? 1 : 0], $r++);
        }

        return $this->download($book, 'zaxira-'.now()->format('Y-m-d').'.xlsx');
    }

    private function norm(string $s): string
    {
        return mb_strtolower(trim(preg_replace('/\s+/u', ' ', str_replace(['’', '‘', '`', "'"], "'", $s))));
    }

    /** Barcha tillardagi nomlar + kalitning o'zi => kalit */
    private function reverseMap(string $group, array $keys): array
    {
        $map = [];
        foreach ($keys as $k) {
            $map[$this->norm($k)] = $k;
            foreach (['uz', 'ru', 'en'] as $loc) {
                $map[$this->norm(__('app.'.$group.'.'.$k, [], $loc))] = $k;
            }
        }

        return $map;
    }
}
