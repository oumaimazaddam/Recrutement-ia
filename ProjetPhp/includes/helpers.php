<?php
// includes/helpers.php

function statutConfig(string $s): array {
    return match($s) {
        'en_attente' => [
            'label' => 'En attente',
            'bg'    => 'bg-amber-100',
            'text'  => 'text-amber-700',
            'dot'   => 'bg-amber-400',
            'icon'  => 'fa-clock'
        ],
        'entretien'  => [
            'label' => 'Entretien',
            'bg'    => 'bg-indigo-100',
            'text'  => 'text-indigo-700',
            'dot'   => 'bg-indigo-400',
            'icon'  => 'fa-calendar-check'
        ],
        'accepte'    => [
            'label' => 'Accepté',
            'bg'    => 'bg-emerald-100',
            'text'  => 'text-emerald-700',
            'dot'   => 'bg-emerald-400',
            'icon'  => 'fa-check'
        ],
        'refuse'     => [
            'label' => 'Refusé',
            'bg'    => 'bg-red-100',
            'text'  => 'text-red-600',
            'dot'   => 'bg-red-400',
            'icon'  => 'fa-xmark'
        ],
        default      => [
            'label' => ucfirst($s),
            'bg'    => 'bg-gray-100',
            'text'  => 'text-gray-600',
            'dot'   => 'bg-gray-400',
            'icon'  => 'fa-circle'
        ],
    };
}

function scoreColor(int $score): string {
    if ($score >= 80) return 'text-emerald-600 bg-emerald-50';
    if ($score >= 60) return 'text-indigo-600 bg-indigo-50';
    if ($score >= 40) return 'text-amber-600 bg-amber-50';
    return 'text-red-500 bg-red-50';
}
// ✅ Dans helpers.php — remplacer la déclaration par :
if (!function_exists('statutConfig')) {
    function statutConfig(string $s): array {
        return match($s) {
            'en_attente' => ['label'=>'En attente','bg'=>'bg-amber-100','text'=>'text-amber-700','dot'=>'bg-amber-400'],
            'entretien'  => ['label'=>'Entretien', 'bg'=>'bg-indigo-100','text'=>'text-indigo-700','dot'=>'bg-indigo-400'],
            'accepte'    => ['label'=>'Accepté',   'bg'=>'bg-emerald-100','text'=>'text-emerald-700','dot'=>'bg-emerald-400'],
            'refuse'     => ['label'=>'Refusé',    'bg'=>'bg-red-100','text'=>'text-red-600','dot'=>'bg-red-400'],
            default      => ['label'=>ucfirst($s), 'bg'=>'bg-gray-100','text'=>'text-gray-600','dot'=>'bg-gray-400'],
        };
    }
}