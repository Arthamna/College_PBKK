<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\EmployeeModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;

class EmployeeController extends BaseController
{
    public function index(): string
    {
        $employees = model(EmployeeModel::class);

        return view('admin/employees/index', [
            'employees' => $employees->orderBy('full_name')->orderBy('id')->paginate(15),
            'pager'     => $employees->pager,
        ]);
    }

    public function new(): string
    {
        return view('admin/employees/form', ['employee' => null]);
    }

    public function create(): RedirectResponse
    {
        $employees = model(EmployeeModel::class);

        if (! $employees->insert($this->payload())) {
            return redirect()->to(site_url('admin/employees/new'))->withInput()->with('errors', $employees->errors());
        }

        return $this->back('admin/employees', 'Karyawan ditambahkan.');
    }

    public function show(int $id): string
    {
        return view('admin/employees/show', ['employee' => $this->find($id)]);
    }

    public function edit(int $id): string
    {
        return view('admin/employees/form', ['employee' => $this->find($id)]);
    }

    public function update(int $id): RedirectResponse
    {
        $this->find($id);
        $employees = model(EmployeeModel::class);

        if (! $employees->update($id, $this->payload() + ['id' => $id])) {
            return redirect()->to(site_url('admin/employees/' . $id . '/edit'))->withInput()->with('errors', $employees->errors());
        }

        return $this->back('admin/employees', 'Karyawan diperbarui.');
    }

    public function delete(int $id): RedirectResponse
    {
        $this->find($id);
        model(EmployeeModel::class)->delete($id);

        return $this->back('admin/employees', 'Karyawan dihapus.');
    }

    /** @return array<string, mixed> */
    private function find(int $id): array
    {
        return model(EmployeeModel::class)->find($id) ?? throw PageNotFoundException::forPageNotFound();
    }

    /** @return array<string, string|null> */
    private function payload(): array
    {
        $data = [];

        foreach (['employee_code', 'full_name', 'email', 'phone', 'job_title', 'department', 'joined_on', 'status'] as $field) {
            $value = $this->request->getPost($field);
            $data[$field] = is_string($value) ? trim($value) : '';
        }

        $data['employee_code'] = strtoupper($data['employee_code']);
        $data['email'] = mb_strtolower($data['email']);
        $data['phone'] = $data['phone'] === '' ? null : $data['phone'];

        return $data;
    }
}
