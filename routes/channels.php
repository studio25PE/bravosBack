<?php

use Illuminate\Support\Facades\Broadcast;

/**
 * Default user channel
 */
Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (string) $user->id === (string) $id;
});

/**
 * User private channel for notifications
 */
Broadcast::channel('user.{userId}', function ($user, $userId) {
    return (string) $user->id === (string) $userId;
});

/**
 * Company channel for company-wide notifications
 */
Broadcast::channel('company.{companyId}', function ($user, $companyId) {
    return $user->companies->contains('id', $companyId);
});
