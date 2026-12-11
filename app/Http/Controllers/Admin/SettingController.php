<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Semester;
use App\Models\AcademicYear;
use App\Models\SystemSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SettingController extends Controller
{
    public function edit()
    {
        return view('admin.settings', [
            'currentSemester' => Semester::where('is_current', true)->first(),
            'currentAcademicYear' => AcademicYear::where('is_current', true)->first(),
            'programHeadName' => SystemSetting::valueFor('program_head_name', 'PRINCESS LEA ANN D. CALINA, MSIT'),
            'maintenanceMode' => SystemSetting::valueFor('maintenance_mode', '0') === '1',
        ]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'semester' => ['nullable', 'integer', 'in:1,2,3'],
            'academic_year' => [
                'nullable',
                'regex:/^\d{4}-\d{4}$/',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (! preg_match('/^(\d{4})-(\d{4})$/', (string) $value, $matches)) {
                        return;
                    }
                    if ((int) $matches[2] !== (int) $matches[1] + 1) {
                        $fail('The academic year must contain two consecutive years, for example 2026-2027.');
                    }
                },
            ],
            'program_head_name' => ['nullable', 'string', 'max:255'],
            'maintenance_mode' => ['nullable', 'boolean'],
        ]);
        if (array_key_exists('program_head_name', $data)) {
            $name = trim((string) $data['program_head_name']);
            if ($name === '') {
                return back()->withErrors(['program_head_name' => 'Enter the program head name.'])->withInput();
            }
            SystemSetting::updateOrCreate(['key' => 'program_head_name'], ['value' => $name]);
        }
        if (array_key_exists('maintenance_mode', $data)) {
            SystemSetting::updateOrCreate(['key' => 'maintenance_mode'], ['value' => $data['maintenance_mode'] ? '1' : '0']);
        }
        if (! array_key_exists('semester', $data) && ! array_key_exists('academic_year', $data)) {
            return redirect()->route('admin.settings.edit')->with('success', 'Settings updated.');
        }

        DB::transaction(function () use ($data) {
            if (array_key_exists('semester', $data)) {
                $label = Semester::LABELS[(int) $data['semester']];
                Semester::query()->orderBy('id')->lockForUpdate()->get();
                Semester::query()->update(['is_current' => false]);
                Semester::firstOrCreate(['name' => $label])->update(['is_current' => true]);
            }
            if (array_key_exists('academic_year', $data)) {
                AcademicYear::query()->orderBy('id')->lockForUpdate()->get();
                AcademicYear::query()->update(['is_current' => false]);
                AcademicYear::firstOrCreate(['name' => $data['academic_year']])->update(['is_current' => true]);
            }
        });

        return redirect()->route('admin.settings.edit')->with('success', 'Academic period settings updated.');
    }
}
