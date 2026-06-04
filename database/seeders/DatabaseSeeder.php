<?php

namespace Database\Seeders;

use App\Models\Employee;
use App\Models\Shift;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(UserSeeder::class);
        $day   = Shift::firstOrCreate(['name' => 'Day (9-6)'],     ['start_time' => '09:00:00', 'end_time' => '18:00:00']);
        $eve   = Shift::firstOrCreate(['name' => 'Evening (2-10)'], ['start_time' => '14:00:00', 'end_time' => '22:00:00']);
        $night = Shift::firstOrCreate(['name' => 'Night (10-6)'],   ['start_time' => '22:00:00', 'end_time' => '06:00:00']);

        $samples = [
            ['AS0001', 'Aarav',  'Sharma',  'Engineering', 'Software Engineer', $day->id],
            ['AS0002', 'Diya',   'Patel',   'Engineering', 'Senior Engineer',   $day->id],
            ['AS0003', 'Rohan',  'Verma',   'Operations',  'Operations Lead',   $eve->id],
            ['AS0004', 'Ishita', 'Gupta',   'HR',          'HR Manager',        $day->id],
            ['AS0005', 'Kabir',  'Iyer',    'Security',    'Security Officer',  $night->id],
        ];

        foreach ($samples as [$code, $first, $last, $dept, $desig, $shiftId]) {
            Employee::firstOrCreate(
                ['employee_code' => $code],
                [
                    'first_name' => $first, 'last_name' => $last,
                    'email' => strtolower("{$first}.{$last}@atlas.test"),
                    'department' => $dept, 'designation' => $desig,
                    'date_of_joining' => now()->subMonths(rand(1, 24))->toDateString(),
                    'shift_id' => $shiftId, 'is_active' => true,
                ]
            );
        }
    }
}
