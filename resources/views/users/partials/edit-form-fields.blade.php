@include('users.partials.form-main-fields', array_merge(compact(
    'user', 'roles', 'departments', 'routeZones', 'factories',
    'canAssignRoles', 'canAssignDepartments', 'canChangeUserCode', 'canChangeWorkRoutes',
    'fc', 'fl', 'fh', 'fe', 'fg'
), ['isCreate' => false]))
