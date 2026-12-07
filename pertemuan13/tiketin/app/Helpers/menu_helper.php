<?php

/**
 * Helper sidebar CI4-StarterPanel. Menu tampil sesuai baris user_access peran.
 */
function getMenu($menu_category_id, $role)
{
    return db_connect()->table('user_menu')
        ->select('user_menu.*, user_menu.id AS menu_id')
        ->join('user_access', 'user_menu.id = user_access.menu_id')
        ->where(['user_menu.menu_category' => $menu_category_id, 'user_access.role_id' => $role])
        ->orderBy('user_menu.sort', 'ASC')
        ->get()->getResultArray();
}

function getSubMenu($menu_id, $role)
{
    return db_connect()->table('user_submenu')
        ->select('user_submenu.*')
        ->join('user_access', 'user_submenu.id = user_access.submenu_id')
        ->where(['user_submenu.menu' => $menu_id, 'user_access.role_id' => $role])
        ->orderBy('user_submenu.id', 'ASC')
        ->get()->getResultArray();
}
