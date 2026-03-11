<?php

use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;

});
Broadcast::channel('sector.{sectorName}', function ($user, $sectorName) {
    return $user->role ==='cashier' && $user->sector === $sectorName;
});
