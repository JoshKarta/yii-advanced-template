<?php

namespace backend\controllers;

use common\models\User;
use Yii;
use yii\filters\VerbFilter;
use yii\web\Response;

class AdminController extends \yii\web\Controller
{

    public function behaviors()
    {
        return [
            'access' => [
                'class' => \yii\filters\AccessControl::class,
                'rules' => [
                    // Admin role can do anything
                    [
                        'allow' => true,
                        'roles' => ['admin'],
                    ],
                    // For other users, we could add additional rules, 
                    // but you're using dynamic permission checks in actions,
                    // so we can just deny everything else by default.
                    // [
                    //     'allow' => false,
                    // ],
                ],
            ],
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'user-delete' => ['POST'],
                ],
            ],
        ];
    }

    public function actionIndex()
    {
        return $this->render('index');
    }

    public function actionScanRoutes()
    {
        return $this->render('scan-routes');
    }

    /**
     * List all roles
     */
    public function actionRoles()
    {
        $auth = Yii::$app->authManager;
        $roles = $auth->getRoles();

        return $this->render('roles', [
            'roles' => $roles,
        ]);
    }

    /**
     * Permissions page – auto‑sync routes and show notification.
     */
    public function actionPermissions()
    {
        // 1. Sync routes to permissions
        $added = Yii::$app->routeService->syncRoutesToDb();

        // 2. Get all roles for the dropdown
        $auth = Yii::$app->authManager;
        $roles = $auth->getRoles();

        // 3. Pass sync result to view
        return $this->render('permissions', [
            'roles' => $roles,
            'syncAdded' => $added,
        ]);
    }

    /**
     * AJAX: Get available and assigned routes for a role.
     */
    public function actionGetRoleRoutes($role)
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        $auth = Yii::$app->authManager;

        $roleObj = $auth->getRole($role);
        if (!$roleObj) {
            return ['success' => false, 'message' => 'Role not found.'];
        }

        // All routes (permissions)
        $allRoutePermissions = $auth->getPermissions(); // all permissions
        // We only want permissions that are route strings (you can filter if you use prefix)
        // For simplicity, we assume all permissions are routes. If you have other permissions, you need to distinguish.
        // Better: store routes with a prefix like 'route:' – adjust accordingly.
        // Here we treat all permissions as routes (if that's your design).
        $allRoutes = array_keys($allRoutePermissions);

        // Get assigned permissions for the role
        $assignedPermissions = $auth->getPermissionsByRole($role);
        $assignedRoutes = array_keys($assignedPermissions);

        // Available = all routes minus assigned
        $availableRoutes = array_diff($allRoutes, $assignedRoutes);

        // Sort
        sort($allRoutes);
        sort($availableRoutes);
        sort($assignedRoutes);

        // For additional info (http methods, description) you might fetch from somewhere,
        // but we'll return the simple arrays.

        return [
            'success' => true,
            'allRoutes' => $allRoutes,
            'availableRoutes' => $availableRoutes,
            'assignedRoutes' => $assignedRoutes,
        ];
    }

    /**
     * AJAX: Save assigned routes for a role.
     */
    public function actionSaveRoleRoutes()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        $auth = Yii::$app->authManager;

        $roleName = Yii::$app->request->post('role');
        $routes = Yii::$app->request->post('routes', []);

        $role = $auth->getRole($roleName);
        if (!$role) {
            return ['success' => false, 'message' => 'Role not found.'];
        }

        // Get all current permissions for the role
        $currentPermissions = $auth->getPermissionsByRole($roleName);
        $currentRouteNames = array_keys($currentPermissions);

        // Determine which to add and which to remove
        $toAdd = array_diff($routes, $currentRouteNames);
        $toRemove = array_diff($currentRouteNames, $routes);

        // Apply changes
        foreach ($toAdd as $route) {
            $permission = $auth->getPermission($route);
            if ($permission) {
                $auth->addChild($role, $permission);
            }
        }
        foreach ($toRemove as $route) {
            $permission = $auth->getPermission($route);
            if ($permission) {
                $auth->removeChild($role, $permission);
            }
        }

        // Invalidate cache
        Yii::$app->routeService->clearRoleRoutesCache($roleName);
        return ['success' => true, 'message' => 'Assignments saved successfully.'];
    }

    /**
     * AJAX: Create role via modal
     */
    public function actionAjaxCreateRole()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        $auth = Yii::$app->authManager;

        $name = trim(Yii::$app->request->post('name'));
        $description = trim(Yii::$app->request->post('description'));
        $instance = trim(Yii::$app->request->post('instance'));

        if (!$name) {
            return ['success' => false, 'message' => 'Role name cannot be empty.'];
        }
        if (!preg_match('/^[a-z_]+$/', $name)) {
            return ['success' => false, 'message' => 'Role name can only contain lowercase letters and underscores.'];
        }
        if ($auth->getRole($name)) {
            return ['success' => false, 'message' => 'Role "' . $name . '" already exists.'];
        }

        $role = $auth->createRole($name);
        $role->description = $description;
        // Store instance in data
        $role->data = json_encode(['instance' => strtoupper($instance)]);

        if ($auth->add($role)) {
            return [
                'success' => true,
                'message' => 'Role created successfully.',
                'role' => [
                    'name' => $role->name,
                    'description' => $role->description,
                    'instance' => $instance,
                ]
            ];
        }
        return ['success' => false, 'message' => 'Failed to create role.'];
    }

    /**
     * AJAX: Update a role.
     */
    public function actionAjaxUpdateRole()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        $auth = Yii::$app->authManager;

        $oldName = Yii::$app->request->post('oldName');
        $newName = trim(Yii::$app->request->post('name'));
        $description = trim(Yii::$app->request->post('description'));
        $instance = trim(Yii::$app->request->post('instance'));

        $role = $auth->getRole($oldName);
        if (!$role) {
            return ['success' => false, 'message' => 'Role not found.'];
        }
        if (!$newName) {
            return ['success' => false, 'message' => 'Role name cannot be empty.'];
        }
        if (!preg_match('/^[a-z_]+$/', $newName)) {
            return ['success' => false, 'message' => 'Role name can only contain lowercase letters and underscores.'];
        }

        // Prepare data (instance)
        $data = json_decode($role->data, true) ?: [];
        $data['instance'] = strtoupper($instance);
        $newData = json_encode($data);

        if ($oldName !== $newName) {
            if ($auth->getRole($newName)) {
                return ['success' => false, 'message' => 'Role "' . $newName . '" already exists.'];
            }
            // Create new role
            $newRole = $auth->createRole($newName);
            $newRole->description = $description;
            $newRole->data = $newData;
            $auth->add($newRole);

            // Move children and assignments...
            foreach ($auth->getChildren($oldName) as $child) {
                $auth->addChild($newRole, $child);
            }
            foreach ($auth->getUserIdsByRole($oldName) as $userId) {
                $auth->assign($newRole, $userId);
            }
            $auth->remove($role);
            Yii::$app->routeService->clearRoleRoutesCache($newName);
        } else {
            $role->description = $description;
            $role->data = $newData;
            $auth->update($oldName, $role);
        }

        return ['success' => true, 'message' => 'Role updated.'];
    }

    /**
     * AJAX: Delete a role.
     */
    public function actionAjaxDeleteRole()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        $auth = Yii::$app->authManager;
        $name = Yii::$app->request->post('name');

        $role = $auth->getRole($name);
        if (!$role) {
            return ['success' => false, 'message' => 'Role not found.'];
        }

        // Invalidate cache
        Yii::$app->routeService->clearRoleRoutesCache($role->name);

        // Remove all children and assignments first? Yii's remove() does that automatically.
        if ($auth->remove($role)) {
            return ['success' => true, 'message' => 'Role deleted.'];
        }
        return ['success' => false, 'message' => 'Failed to delete role.'];
    }

    public function actionRescanRoutes()
    {
        Yii::$app->routeService->clearCache();
        $added = Yii::$app->routeService->syncRoutesToDb();
        Yii::$app->session->setFlash('success', "Rescanned: $added new routes added.");
        return $this->redirect(['permissions']);
    }

    public function actionListRoutes()
    {
        return Yii::$app->routeService->getAllRoutes();
    }

    /**
     * AJAX: Get available and assigned parent roles for a role.
     */
    public function actionGetRoleParents($role)
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        $auth = Yii::$app->authManager;

        $roleObj = $auth->getRole($role);
        if (!$roleObj) {
            return ['success' => false, 'message' => 'Role not found.'];
        }

        // Get all roles except the current one
        $allRoles = $auth->getRoles();
        $allRoleNames = array_keys($allRoles);
        $allRoleNames = array_diff($allRoleNames, [$role]);

        // Get parent roles (roles that have this role as a child)
        $parentNames = (new \yii\db\Query())
            ->select(['parent'])
            ->from('auth_item_child')
            ->where(['child' => $role])
            ->column();

        // Available = all roles minus already assigned parents
        $availableParents = array_diff($allRoleNames, $parentNames);

        return [
            'success' => true,
            'allRoles' => array_values($allRoleNames),
            'availableParents' => array_values($availableParents),
            'assignedParents' => array_values($parentNames),
        ];
    }

    /**
     * AJAX: Save assigned parent roles for a role.
     */
    public function actionSaveRoleParents()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        $auth = Yii::$app->authManager;

        $roleName = Yii::$app->request->post('role');
        $parents = Yii::$app->request->post('parents', []);

        $role = $auth->getRole($roleName);
        if (!$role) {
            return ['success' => false, 'message' => 'Role not found.'];
        }

        // Get current parent roles from database (roles that have this role as child)
        $currentParentNames = (new \yii\db\Query())
            ->select(['parent'])
            ->from('auth_item_child')
            ->where(['child' => $roleName])
            ->column();

        // Determine which to add and which to remove
        $toAdd = array_diff($parents, $currentParentNames);
        $toRemove = array_diff($currentParentNames, $parents);

        // Apply changes (parent -> child)
        foreach ($toAdd as $parentName) {
            $parentRole = $auth->getRole($parentName);
            if ($parentRole) {
                $auth->addChild($parentRole, $role);
            }
        }
        foreach ($toRemove as $parentName) {
            $parentRole = $auth->getRole($parentName);
            if ($parentRole) {
                $auth->removeChild($parentRole, $role);
            }
        }

        // Invalidate cache (if the method exists)
        if (method_exists(Yii::$app->routeService, 'clearRoleRoutesCache')) {
            Yii::$app->routeService->clearRoleRoutesCache($roleName);
        }

        return ['success' => true, 'message' => 'Parent roles updated successfully.'];
    }
}
