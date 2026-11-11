<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Media Permissions
    |--------------------------------------------------------------------------
    |
    | Define all permissions for the Media Manager plugin.
    | These will be prefixed with 'media.' namespace.
    |
    | Structure follows the Blog plugin pattern:
    | - resource-based grouping (files, folders, settings)
    | - consistent action naming (view, create, edit, delete, etc.)
    |
    */

    'view',
    'files.view',
    'files.upload',
    'files.edit',
    'files.delete',
    'files.download',
    'files.restore',
    'files.force_delete',
    'folders.view',
    'folders.create',
    'folders.edit',
    'folders.delete',
    'folders.restore',
    'folders.force_delete',
    'settings.view',
    'settings.update',
];
