<?php
use yii\helpers\Html;
use yii\helpers\Url;
use kartik\select2\Select2;

$this->title = 'Manage Permissions & Inheritance';

// Display sync notification
if (isset($syncAdded)) {
    $message = $syncAdded > 0
        ? "{$syncAdded} new route(s) were added as permissions."
        : "No new routes found. Permissions are up to date.";
    $icon = $syncAdded > 0 ? 'success' : 'info';
    $this->registerJs("
        $(document).ready(function() {
            Swal.fire({
                icon: '$icon',
                title: 'Routes Synced',
                text: '$message',
                timer: 3000,
                showConfirmButton: true
            });
        });
    ");
}

// Get role from URL query parameter
$selectedRoleParam = Yii::$app->request->get('role');
$selectedRole = null;
if ($selectedRoleParam && isset($roles[$selectedRoleParam])) {
    $selectedRole = $selectedRoleParam;
}

// Register required assets
$this->registerJsFile('https://code.jquery.com/jquery-3.6.0.min.js', ['position' => \yii\web\View::POS_HEAD]);
$this->registerJsFile('https://cdn.jsdelivr.net/npm/sweetalert2@11', ['position' => \yii\web\View::POS_HEAD]);
$this->registerCssFile('https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css');
?>

<div class="assign-routes-to-role">
    <div class="card rounded-4">
        <div class="card-body" style="padding: 20px;">
            <div class="row">
                <div class="col-md-8">
                    <h3><i class="fas fa-link text-primary"></i> Manage Role Permissions & Inheritance</h3>
                    <p class="text-muted">Select a role, then manage its direct route permissions and parent roles.</p>
                    <hr>
                </div>
                <div class="col-md-4 text-end">
                    <a href="<?= Url::to(['rescan-routes']) ?>" class="btn btn-warning rounded-3">
                        <i class="fas fa-sync"></i> Rescan Routes
                    </a>
                </div>
            </div>

            <div class="row">
                <div class="col-md-6">
                    <div class="form-group">
                        <label>Select Role</label>
                        <?= Select2::widget([
                            'name' => 'role',
                            'value' => $selectedRole,
                            'data' => array_combine(array_keys($roles), array_map(function ($r) {
                                                        return $r->name . ' - ' . $r->description;
                                                    }, $roles)),
                            'options' => ['placeholder' => 'Choose a role ...', 'id' => 'role-select'],
                            'pluginOptions' => ['allowClear' => true, 'theme' => 'krajee', 'width' => '100%'],
                            'pluginEvents' => [
                                'change' => 'function() { loadRoleData($(this).val()); }'
                            ]
                        ]) ?>
                    </div>
                </div>
            </div>

            <div id="role-data-container" style="display: none;">
                <!-- Tabs: Permissions and Inheritance -->
                <ul class="nav nav-tabs" id="roleTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" id="permissions-tab" data-bs-toggle="tab"
                            data-bs-target="#permissions-pane" type="button" role="tab">
                            <i class="fas fa-key"></i> Route Permissions
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="inheritance-tab" data-bs-toggle="tab"
                            data-bs-target="#inheritance-pane" type="button" role="tab">
                            <i class="fas fa-sitemap"></i> Role Inheritance
                        </button>
                    </li>
                </ul>
                <div class="tab-content mt-3" id="roleTabsContent">
                    <!-- Route Permissions Pane -->
                    <div class="tab-pane fade show active" id="permissions-pane" role="tabpanel">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="card rounded-3">
                                    <div class="card-header d-flex justify-content-between align-items-center">
                                        <span>Available Routes</span>
                                        <input type="search" id="search-available" class="form-control input-sm"
                                            placeholder="Filter..." style="width: 180px;">
                                    </div>
                                    <div id="available-routes-list" class="routes-list"></div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="card rounded-3">
                                    <div class="card-header d-flex justify-content-between align-items-center">
                                        <span>Assigned Routes</span>
                                        <input type="search" id="search-assigned" class="form-control input-sm"
                                            placeholder="Filter..." style="width: 180px;">
                                    </div>
                                    <div id="assigned-routes-list" class="routes-list"></div>
                                </div>
                            </div>
                        </div>
                        <div class="text-center mt-3">
                            <button id="save-permissions" class="btn btn-outline-primary rounded-3" disabled>
                                <i class="fas fa-save"></i> Save Permissions
                            </button>
                        </div>
                    </div>

                    <!-- Role Inheritance Pane -->
                    <div class="tab-pane fade" id="inheritance-pane" role="tabpanel">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="card rounded-3">
                                    <div class="card-header d-flex justify-content-between align-items-center">
                                        <span>Available Parent Roles</span>
                                        <input type="search" id="search-available-parents" class="form-control input-sm"
                                            placeholder="Filter..." style="width: 180px;">
                                    </div>
                                    <div id="available-parents-list" class="routes-list"></div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="card rounded-3">
                                    <div class="card-header d-flex justify-content-between align-items-center">
                                        <span>Assigned Parent Roles</span>
                                        <input type="search" id="search-assigned-parents" class="form-control input-sm"
                                            placeholder="Filter..." style="width: 180px;">
                                    </div>
                                    <div id="assigned-parents-list" class="routes-list"></div>
                                </div>
                            </div>
                        </div>
                        <div class="text-center mt-3">
                            <button id="save-inheritance" class="btn btn-outline-primary rounded-3" disabled>
                                <i class="fas fa-save"></i> Save Inheritance
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    let currentRole = null;
    let allRoutes = [];
    let availableRoutes = [];
    let assignedRoutes = [];
    let allRoles = [];
    let availableParents = [];
    let assignedParents = [];

    function loadRoleData(roleName) {
        if (!roleName) {
            $('#role-data-container').hide();
            return;
        }
        currentRole = roleName;
        Swal.fire({
            title: 'Loading...',
            text: 'Please wait',
            allowOutsideClick: false,
            didOpen: () => Swal.showLoading()
        });

        // Load both in parallel
        $.when(
            loadPermissions(roleName),
            loadParents(roleName)
        ).done(function (permissionsRes, parentsRes) {
            Swal.close();
            // Check both responses for success flag
            if (permissionsRes[0] && permissionsRes[0].success && parentsRes[0] && parentsRes[0].success) {
                // Data already stored inside the load functions
                $('#role-data-container').show();
                $('#save-permissions').prop('disabled', false);
                $('#save-inheritance').prop('disabled', false);
            } else {
                let errMsg = '';
                if (!permissionsRes[0] || !permissionsRes[0].success) {
                    errMsg += 'Permissions: ' + (permissionsRes[0]?.message || 'unknown error') + '\n';
                }
                if (!parentsRes[0] || !parentsRes[0].success) {
                    errMsg += 'Inheritance: ' + (parentsRes[0]?.message || 'unknown error');
                }
                Swal.fire('Error', 'Failed to load data:\n' + errMsg, 'error');
            }
        }).fail(function (jqXHR, textStatus, errorThrown) {
            Swal.close();
            let errorMsg = 'Could not load data.\nStatus: ' + textStatus;
            if (jqXHR && jqXHR.responseText) {
                errorMsg += '\nResponse: ' + jqXHR.responseText.substring(0, 200);
            }
            console.error('AJAX Error:', errorMsg);
            Swal.fire('Error', errorMsg, 'error');
        });
    }

    function loadPermissions(roleName) {
        return $.ajax({
            url: '<?= Url::to(['get-role-routes']) ?>',
            type: 'GET',
            data: { role: roleName },
            dataType: 'json'
        }).done(function (res) {
            if (res.success) {
                allRoutes = res.allRoutes;
                availableRoutes = res.availableRoutes;
                assignedRoutes = res.assignedRoutes;
                renderPermissionLists();
            } else {
                console.error('Permissions error:', res.message);
            }
        }).fail(function (jqXHR) {
            console.error('Permissions AJAX failed:', jqXHR.responseText);
        });
    }

    function loadParents(roleName) {
        return $.ajax({
            url: '<?= Url::to(['get-role-parents']) ?>',
            type: 'GET',
            data: { role: roleName },
            dataType: 'json'
        }).done(function (res) {
            if (res.success) {
                allRoles = res.allRoles;
                availableParents = res.availableParents;
                assignedParents = res.assignedParents;
                renderParentLists();
            } else {
                console.error('Parents error:', res.message);
            }
        }).fail(function (jqXHR) {
            console.error('Parents AJAX failed:', jqXHR.responseText);
        });
    }

    // ---- Permission Lists ----
    function renderPermissionLists() {
        renderList('available-routes-list', availableRoutes, 'route');
        renderList('assigned-routes-list', assignedRoutes, 'route');
        attachDragEvents('#available-routes-list, #assigned-routes-list', moveRoute);
        attachSearch('#search-available', '#available-routes-list');
        attachSearch('#search-assigned', '#assigned-routes-list');
    }

    // ---- Parent Lists ----
    function renderParentLists() {
        renderList('available-parents-list', availableParents, 'role');
        renderList('assigned-parents-list', assignedParents, 'role');
        attachDragEvents('#available-parents-list, #assigned-parents-list', moveParent);
        attachSearch('#search-available-parents', '#available-parents-list');
        attachSearch('#search-assigned-parents', '#assigned-parents-list');
    }

    function renderList(containerId, items, type) {
        const $container = $('#' + containerId);
        $container.empty();
        if (items.length === 0) {
            $container.html('<div class="text-muted p-3">No items found.</div>');
            return;
        }
        for (let item of items) {
            const $item = $(`
                <div class="route-item" data-item="${item}" draggable="true">
                    <div><code>${escapeHtml(item)}</code></div>
                    <div class="route-desc">${type === 'route' ? (allRoutes[item]?.description || '') : ''}</div>
                </div>
            `);
            $container.append($item);
        }
    }

    function escapeHtml(text) {
        if (!text) return '';
        return text.replace(/[&<>]/g, function (m) {
            if (m === '&') return '&amp;';
            if (m === '<') return '&lt;';
            if (m === '>') return '&gt;';
            return m;
        });
    }

    function attachDragEvents(selector, moveCallback) {
        $(selector).off('dragstart').on('dragstart', '.route-item', function (e) {
            e.originalEvent.dataTransfer.setData('text/plain', $(this).data('item'));
            $(this).addClass('dragging');
        }).on('dragend', '.route-item', function () {
            $(this).removeClass('dragging');
        });

        $(selector).off('dragover').on('dragover', function (e) {
            e.preventDefault();
            $(this).addClass('drag-over');
        }).off('dragleave').on('dragleave', function () {
            $(this).removeClass('drag-over');
        }).off('drop').on('drop', function (e) {
            e.preventDefault();
            $(this).removeClass('drag-over');
            const item = e.originalEvent.dataTransfer.getData('text/plain');
            const targetId = $(this).attr('id');
            moveCallback(item, targetId);
        });
    }

    function moveRoute(item, targetId) {
        const toAvailable = (targetId === 'available-routes-list');
        if (toAvailable && !assignedRoutes.includes(item)) return;
        if (!toAvailable && !availableRoutes.includes(item)) return;
        if (toAvailable) {
            assignedRoutes = assignedRoutes.filter(r => r !== item);
            availableRoutes.push(item);
        } else {
            availableRoutes = availableRoutes.filter(r => r !== item);
            assignedRoutes.push(item);
        }
        availableRoutes.sort();
        assignedRoutes.sort();
        renderPermissionLists();
    }

    function moveParent(item, targetId) {
        const toAvailable = (targetId === 'available-parents-list');
        if (toAvailable && !assignedParents.includes(item)) return;
        if (!toAvailable && !availableParents.includes(item)) return;
        if (toAvailable) {
            assignedParents = assignedParents.filter(r => r !== item);
            availableParents.push(item);
        } else {
            availableParents = availableParents.filter(r => r !== item);
            assignedParents.push(item);
        }
        availableParents.sort();
        assignedParents.sort();
        renderParentLists();
    }

    function attachSearch(searchSelector, listSelector) {
        $(searchSelector).off('keyup').on('keyup', function () {
            const term = $(this).val().toLowerCase();
            $(listSelector + ' .route-item').each(function () {
                const text = $(this).find('code').text().toLowerCase();
                $(this).toggle(text.indexOf(term) > -1);
            });
        });
    }

    // ---- Save buttons ----
    $('#save-permissions').click(function () {
        if (!currentRole) return;
        Swal.fire({ title: 'Saving...', text: 'Please wait', allowOutsideClick: false, didOpen: () => Swal.showLoading() });
        $.ajax({
            url: '<?= Url::to(['save-role-routes']) ?>',
            type: 'POST',
            data: { role: currentRole, routes: assignedRoutes },
            dataType: 'json',
            success: function (res) {
                Swal.close();
                if (res.success) {
                    Swal.fire('Success', res.message, 'success');
                } else {
                    Swal.fire('Error', res.message, 'error');
                }
            },
            error: () => { Swal.close(); Swal.fire('Error', 'Failed to save', 'error'); }
        });
    });

    $('#save-inheritance').click(function () {
        if (!currentRole) return;
        Swal.fire({ title: 'Saving...', text: 'Please wait', allowOutsideClick: false, didOpen: () => Swal.showLoading() });
        $.ajax({
            url: '<?= Url::to(['save-role-parents']) ?>',
            type: 'POST',
            data: { role: currentRole, parents: assignedParents },
            dataType: 'json',
            success: function (res) {
                Swal.close();
                if (res.success) {
                    Swal.fire('Success', res.message, 'success');
                } else {
                    Swal.fire('Error', res.message, 'error');
                }
            },
            error: () => { Swal.close(); Swal.fire('Error', 'Failed to save', 'error'); }
        });
    });

    // Preselect role if set in URL
    $(document).ready(function () {
        const preselectedRole = '<?= $selectedRole ?>';
        if (preselectedRole) {
            $('#role-select').val(preselectedRole);
            loadRoleData(preselectedRole);
        }
    });
</script>

<style>
    .card {
        background: white;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
        margin-bottom: 20px;
    }

    .card-header {
        background: #f5f5f5;
        padding: 10px;
        border-bottom: 1px solid #ddd;
        font-weight: bold;
    }

    .routes-list {
        min-height: 300px;
        max-height: 400px;
        overflow-y: auto;
        padding: 10px;
        background: #f8f9fa;
        border-radius: 0 0 8px 8px;
    }

    .route-item {
        padding: 8px;
        margin: 5px 0;
        background: white;
        border: 1px solid #ddd;
        border-radius: 6px;
        cursor: move;
    }

    .route-item.dragging {
        opacity: 0.5;
    }

    .drag-over {
        background: #e3f2fd !important;
        border: 2px dashed #2196f3 !important;
    }

    .route-desc {
        font-size: 11px;
        color: #666;
    }

    .input-sm {
        padding: 4px 8px;
        font-size: 12px;
    }
</style>