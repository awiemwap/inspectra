<?php
namespace App\Enums;

enum TenantRole: string
{
    case Owner = 'owner';
    case Admin = 'admin';
    case Supervisor = 'supervisor';
    case Inspector = 'inspector';
    case Viewer = 'viewer';
}
