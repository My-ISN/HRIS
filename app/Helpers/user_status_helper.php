<?php 

if(!function_exists('getStatusBadge')) {
    function getStatusBadge($status) {
        $badges = [
            'online' => '<span class="badge bg-success">Online</span>',
            'away' => '<span class="badge bg-warning">Away</span>',
            'offline' => '<span class="badge bg-secondary">Offline</span>'
        ];
        return $badges[$status] ?? '';
    }
}