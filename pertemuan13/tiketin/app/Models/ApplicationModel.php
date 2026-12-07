<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Model bawaan CI4-StarterPanel untuk data pengguna dan menu sidebar.
 */
class ApplicationModel extends Model
{
    public function getUser(?string $username = null, ?int $userID = null): ?array
    {
        $builder = $this->db->table('users')
            ->select('users.*, users.id AS userID, user_role.role_name')
            ->join('user_role', 'users.role = user_role.id');

        if ($userID) {
            $builder->where('users.id', $userID);
        } elseif ($username) {
            $builder->where('users.username', $username);
        } else {
            return null;
        }

        return $builder->get()->getRowArray();
    }

    /** Kategori menu yang boleh dilihat suatu peran, urut sesuai id. */
    public function getAccessMenuCategory(?int $role): array
    {
        if (! $role) {
            return [];
        }

        return $this->db->table('user_menu_category')
            ->select('user_menu_category.*, user_menu_category.id AS menuCategoryID')
            ->join('user_access', 'user_menu_category.id = user_access.menu_category_id')
            ->where('user_access.role_id', $role)
            ->orderBy('user_menu_category.id')
            ->get()->getResultArray();
    }

    public function getUserRole(?int $role = null): array
    {
        if ($role) {
            return $this->db->table('user_role')->where('id', $role)->get()->getRowArray() ?? [];
        }

        return $this->db->table('user_role')->orderBy('id')->get()->getResultArray();
    }
}
