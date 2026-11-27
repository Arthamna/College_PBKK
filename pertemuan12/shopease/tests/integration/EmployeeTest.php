<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Models\EmployeeModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\Test\FeatureTestTrait;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\ShopTestCase;

final class EmployeeTest extends ShopTestCase
{
    use FeatureTestTrait;

    private function employee(array $changes = []): array
    {
        return array_replace([
            'employee_code' => 'EMP-001',
            'full_name'     => 'Alya Putri',
            'email'         => 'alya@example.test',
            'phone'         => '',
            'job_title'     => 'Staf Operasional',
            'department'    => 'Operasional',
            'joined_on'     => '2026-11-01',
            'status'        => 'active',
        ], $changes);
    }

    private function asAdmin(): self
    {
        // Feature requests share services; each real HTTP request gets a fresh pager.
        \Config\Services::resetSingle('pager');

        return $this->withSession(['user_id' => $this->staffId(), 'name' => 'Administrator', 'role' => 'administrator']);
    }

    private function postForm(string $path, array $data = [])
    {
        return $this->post($path, $data + [csrf_token() => csrf_hash()]);
    }

    public function testEmptyDirectoryAndCreateForm(): void
    {
        $list = $this->asAdmin()->get('admin/employees');
        $list->assertStatus(200);
        $list->assertSee('Belum ada karyawan');
        $this->asAdmin()->get('admin/employees/new')->assertSee('Simpan karyawan');
    }

    public function testEmployeeMigrationPreservesExistingRecords(): void
    {
        $this->placeOrder();
        $before = [];
        foreach (['users', 'products', 'orders'] as $table) {
            $before[$table] = $this->db->table($table)->orderBy('id')->get()->getResultArray();
        }

        $migration = new \App\Database\Migrations\CreateEmployees(\Config\Database::forge('tests'));
        $migration->down();
        $migration->up();

        $this->assertTrue($this->db->tableExists('employees'));
        foreach ($before as $table => $records) {
            $this->assertSame($records, $this->db->table($table)->orderBy('id')->get()->getResultArray());
        }
    }

    public function testCreateReadUpdateDeleteAndKeepAccountsSeparate(): void
    {
        $users = $this->db->table('users')->countAllResults();
        $this->asAdmin()->postForm('admin/employees', $this->employee([
            'employee_code' => ' emp-001 ', 'email' => ' ALYA@example.test ',
        ]))->assertRedirectTo(site_url('admin/employees'));

        $employee = model(EmployeeModel::class)->first();
        $this->assertSame('EMP-001', $employee['employee_code']);
        $this->assertSame('alya@example.test', $employee['email']);
        $this->assertNull($employee['phone']);
        $this->assertNotEmpty($employee['created_at']);
        $id = (int) $employee['id'];
        $this->asAdmin()->get('admin/employees/' . $id)->assertSee('Alya Putri');
        $this->asAdmin()->get('admin/employees/' . $id . '/edit')->assertSee('EMP-001');

        // The record's own code/email must remain valid on update.
        $this->asAdmin()->postForm('admin/employees/' . $id, $this->employee([
            'full_name' => 'Alya Putri Wijaya', 'status' => 'inactive',
        ]))->assertRedirectTo(site_url('admin/employees'));
        $saved = model(EmployeeModel::class)->find($id);
        $this->assertSame('Alya Putri Wijaya', $saved['full_name']);
        $this->assertSame('inactive', $saved['status']);

        $this->asAdmin()->postForm('admin/employees/' . $id . '/delete')->assertRedirectTo(site_url('admin/employees'));
        $this->assertNull(model(EmployeeModel::class)->find($id));
        $this->assertSame($users, $this->db->table('users')->countAllResults());
    }

    #[DataProvider('invalidEmployees')]
    public function testInvalidInputDoesNotCreateEmployee(array $changes, string $field): void
    {
        $result = $this->asAdmin()->postForm('admin/employees', $this->employee($changes));
        $result->assertRedirectTo(site_url('admin/employees/new'));
        $result->assertSessionHas('errors');
        $this->assertArrayHasKey($field, session('errors'));
        $this->assertSame(0, model(EmployeeModel::class)->countAllResults());
        $this->assertSame($this->employee($changes)['full_name'], old('full_name'));
    }

    public static function invalidEmployees(): array
    {
        return [
            'required name' => [['full_name' => ''], 'full_name'],
            'required code' => [['employee_code' => ''], 'employee_code'],
            'invalid code'  => [['employee_code' => 'EMP 001'], 'employee_code'],
            'long name'     => [['full_name' => str_repeat('A', 121)], 'full_name'],
            'email'         => [['email' => 'invalid'], 'email'],
            'phone'         => [['phone' => 'abcdef'], 'phone'],
            'job title'     => [['job_title' => ''], 'job_title'],
            'department'    => [['department' => ''], 'department'],
            'invalid date'  => [['joined_on' => '2026-02-30'], 'joined_on'],
            'empty date'    => [['joined_on' => ''], 'joined_on'],
            'status'        => [['status' => 'administrator'], 'status'],
            'array input'   => [['email' => ['invalid']], 'email'],
        ];
    }

    public function testDuplicateCodeAndEmailRejectedForCreateAndUpdate(): void
    {
        $employees = model(EmployeeModel::class);
        $first = (int) $employees->insert($this->employee());
        $second = (int) $employees->insert($this->employee(['employee_code' => 'EMP-002', 'email' => 'bima@example.test']));

        foreach (['employee_code', 'email'] as $field) {
            $data = $this->employee(['employee_code' => 'EMP-003', 'email' => 'citra@example.test']);
            $data[$field] = $this->employee()[$field];
            $this->asAdmin()->postForm('admin/employees', $data)->assertSessionHas('errors');
            $this->assertArrayHasKey($field, session('errors'));
            $this->asAdmin()->postForm('admin/employees/' . $second, $data)->assertSessionHas('errors');
            $this->assertArrayHasKey($field, session('errors'));
        }

        $this->assertSame(2, $employees->countAllResults());
        $this->assertSame('EMP-002', $employees->find($second)['employee_code']);
        $this->assertNotNull($employees->find($first));
    }

    #[DataProvider('forbiddenRoles')]
    public function testOtherRolesCannotReadOrWrite(string $email): void
    {
        $id = (int) model(EmployeeModel::class)->insert($this->employee());
        $session = ['user_id' => $this->staffId($email)];

        foreach (['admin/employees', 'admin/employees/new', 'admin/employees/' . $id, 'admin/employees/' . $id . '/edit'] as $path) {
            $this->withSession($session)->get($path)->assertStatus(403);
        }
        foreach (['admin/employees', 'admin/employees/' . $id, 'admin/employees/' . $id . '/delete'] as $path) {
            $this->withSession($session)->postForm($path, $this->employee())->assertStatus(403);
        }
        $this->assertSame(1, model(EmployeeModel::class)->countAllResults());
        $this->assertSame('Alya Putri', model(EmployeeModel::class)->find($id)['full_name']);
    }

    public static function forbiddenRoles(): array
    {
        return [['customer@shopease.test'], ['operator@shopease.test']];
    }

    public function testGuestMustLoginAndCannotCreateEmployee(): void
    {
        $this->withSession([])->get('admin/employees')->assertRedirectTo(site_url('login'));
        $this->withSession([])->postForm('admin/employees', $this->employee())->assertRedirectTo(site_url('login'));
        $this->assertSame(0, model(EmployeeModel::class)->countAllResults());
    }

    #[DataProvider('missingRecords')]
    public function testUnknownEmployeeReturns404(string $method, string $path): void
    {
        $this->expectException(PageNotFoundException::class);
        $this->expectExceptionCode(404);
        $this->asAdmin();
        $method === 'GET' ? $this->get($path) : $this->postForm($path, $this->employee());
    }

    public static function missingRecords(): array
    {
        return [
            ['GET', 'admin/employees/999999'],
            ['GET', 'admin/employees/999999/edit'],
            ['POST', 'admin/employees/999999'],
            ['POST', 'admin/employees/999999/delete'],
        ];
    }

    public function testDirectoryPaginatesAndEscapesOutput(): void
    {
        for ($i = 1; $i <= 16; $i++) {
            model(EmployeeModel::class)->insert($this->employee([
                'employee_code' => sprintf('EMP-%03d', $i),
                'email' => 'staff' . $i . '@example.test',
                'full_name' => sprintf('Karyawan %02d', $i),
            ]));
        }

        $first = $this->asAdmin()->get('admin/employees');
        $first->assertSee('Karyawan 01');
        $first->assertDontSee('Karyawan 16');
        $this->asAdmin()->get('admin/employees?page=2')->assertSee('Karyawan 16');

        $id = (int) model(EmployeeModel::class)->insert($this->employee([
            'employee_code' => 'EMP-XSS', 'email' => 'escape@example.test', 'full_name' => '<script>alert(1)</script>',
        ]));
        foreach (['admin/employees', 'admin/employees/' . $id, 'admin/employees/' . $id . '/edit'] as $path) {
            $body = (string) $this->asAdmin()->get($path)->getBody();
            $this->assertStringNotContainsString('<script>alert(1)</script>', $body);
            $this->assertStringContainsString('&lt;script&gt;', $body);
        }
    }
}
