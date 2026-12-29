<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PatientFormTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        // The core tables come from the installer's SQL dump, so build the minimum here, in memory only.
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        $tables = [
            'users' => ['f_name', 'l_name'],
            'patients' => ['f_name', 'l_name', 'gender', 'dob', 'phone'],
            'appointments' => ['doct_id', 'patient_id'],
            'roles' => ['name'],
            'users_role_assign' => ['user_id', 'role_id'],
            'permission' => ['name'],
            'role_permission' => ['role_id', 'permission_id'],
        ];
        foreach ($tables as $name => $columns) {
            Schema::create($name, function ($table) use ($columns) {
                $table->id();
                foreach ($columns as $column) {
                    str_ends_with($column, '_id') ? $table->integer($column) : $table->string($column)->nullable();
                }
            });
        }
        (require database_path('migrations/2026_12_29_000001_create_patient_forms_table.php'))->up();

        DB::table('users')->insert([['id' => 1, 'f_name' => 'A'], ['id' => 2, 'f_name' => 'D'], ['id' => 3, 'f_name' => 'P']]);
        DB::table('patients')->insert([['id' => 10, 'f_name' => 'One'], ['id' => 11, 'f_name' => 'Two']]);
        DB::table('roles')->insert([['id' => 1, 'name' => 'Admin'], ['id' => 2, 'name' => 'Doctor']]);
        DB::table('users_role_assign')->insert([['user_id' => 1, 'role_id' => 1], ['user_id' => 2, 'role_id' => 2]]);
        DB::table('permission')->insert([['id' => 1, 'name' => 'FILE_VIEW'], ['id' => 2, 'name' => 'FILE_UPDATE']]);
        DB::table('role_permission')->insert([['role_id' => 2, 'permission_id' => 1], ['role_id' => 2, 'permission_id' => 2]]);
        DB::table('appointments')->insert(['doct_id' => 2, 'patient_id' => 10]);
    }

    private function actAs(int $id): void
    {
        $user = new User;
        $user->id = $id;
        Sanctum::actingAs($user);
    }

    private function save(array $overrides = [])
    {
        return $this->postJson('/api/v1/save_patient_form', $overrides + [
            'patient_id' => 10, 'form_key' => 'orthopedic', 'data' => '{"diagnosis":"ألم"}', 'version' => 0,
        ]);
    }

    public function test_doctor_saves_and_reads_own_patient_form(): void
    {
        $this->actAs(2);
        $this->save()->assertOk()->assertJson(['version' => 1]);
        $this->save(['data' => '{"diagnosis":"x"}', 'version' => 1])->assertOk()->assertJson(['version' => 2]);
        $this->getJson('/api/v1/get_patient_forms/patient/10')->assertOk()
            ->assertJsonPath('patient.f_name', 'One')
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.data.diagnosis', 'x')
            ->assertJsonPath('data.0.updated_by_f_name', 'D');
    }

    public function test_stale_version_is_rejected_without_overwriting(): void
    {
        $this->actAs(2);
        $this->save()->assertOk();
        $this->save(['data' => '{"diagnosis":"stale"}'])->assertStatus(409);
        $this->assertStringContainsString('ألم', DB::table('patient_forms')->value('data'));
    }

    public function test_access_is_limited(): void
    {
        $this->getJson('/api/v1/get_patient_forms/patient/10')->assertStatus(401);
        $this->actAs(2);
        $this->getJson('/api/v1/get_patient_forms/patient/11')->assertStatus(403);
        $this->save(['patient_id' => 11])->assertStatus(403);
        $this->actAs(3);
        $this->getJson('/api/v1/get_patient_forms/patient/10')->assertStatus(403);
        $this->save()->assertStatus(403);
        $this->actAs(1);
        $this->save(['patient_id' => 11])->assertOk();
        $this->save(['patient_id' => 99])->assertStatus(404);
    }

    public function test_invalid_input_is_rejected(): void
    {
        $this->actAs(1);
        $this->save(['form_key' => 'other'])->assertStatus(422);
        $this->save(['data' => 'not json'])->assertStatus(422);
        $this->save(['data' => '[1]'])->assertStatus(422);
        $this->assertSame(0, DB::table('patient_forms')->count());
    }
}
