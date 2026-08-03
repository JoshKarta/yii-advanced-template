<?php
use yii\helpers\Html;
use yii\helpers\Url;
use yii\widgets\Pjax;

$this->title = 'Manage Roles';
?>

<div class="roles-index">
    <div class="row">
        <div class="col-12">
            <!-- Header Card -->
            <div class="card border-0 shadow-sm rounded-4 mb-4">
                <div class="card-body p-4">
                    <div class="d-flex flex-wrap align-items-center justify-content-between">
                        <div>
                            <h4 class="fw-bold mb-0">
                                <i class="fas fa-user-tag text-primary me-2"></i><?= Html::encode($this->title) ?>
                            </h4>
                            <p class="text-muted small mb-0">Manage user roles, their descriptions, and instance
                                metadata.</p>
                        </div>
                        <div>
                            <button class="btn btn-primary rounded-pill px-4" id="create-role-btn">
                                <i class="fas fa-plus me-2"></i>New Role
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Table Card -->
            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-body p-0">
                    <?php Pjax::begin(['id' => 'roles-pjax', 'timeout' => 5000, 'enablePushState' => false]); ?>
                    <div class="table-responsive rounded-4 overflow-hidden">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-4">Role Name</th>
                                    <th>Description</th>
                                    <th>Instance</th>
                                    <th class="text-end pe-4" style="width: 140px;">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($roles)): ?>
                                    <tr>
                                        <td colspan="4" class="text-center py-5 text-muted">
                                            <i class="fas fa-inbox fa-3x d-block mb-3"></i>
                                            <p class="mb-0">No roles defined yet.</p>
                                            <small>Click "New Role" to create your first one.</small>
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($roles as $role):
                                        $data = json_decode($role->data, true);
                                        $instance = $data['instance'] ?? '';
                                        ?>
                                        <tr data-name="<?= Html::encode($role->name) ?>">
                                            <td class="ps-4">
                                                <code class="fw-bold text-dark"><?= Html::encode($role->name) ?></code>
                                            </td>
                                            <td>
                                                <?= Html::encode($role->description) ?: '<span class="text-muted fst-italic">No description</span>' ?>
                                            </td>
                                            <td>
                                                <?php if ($instance): ?>
                                                    <span class="badge bg-info bg-opacity-25 text-dark">
                                                        <?= Html::encode($instance) ?>
                                                    </span>
                                                <?php else: ?>
                                                    <span class="text-muted fst-italic">—</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="text-end pe-4">
                                                <button class="btn btn-sm btn-outline-primary edit-role-btn me-1"
                                                    data-name="<?= Html::encode($role->name) ?>"
                                                    data-description="<?= Html::encode($role->description) ?>"
                                                    data-instance="<?= Html::encode($instance) ?>" title="Edit role">
                                                    <i class="fas fa-pen"></i>
                                                </button>
                                                <button class="btn btn-sm btn-outline-danger delete-role-btn"
                                                    data-name="<?= Html::encode($role->name) ?>" title="Delete role">
                                                    <i class="fas fa-trash-alt"></i>
                                                </button>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php Pjax::end(); ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Create/Edit Modal -->
<div class="modal fade" id="role-modal" tabindex="-1" aria-labelledby="roleModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold" id="roleModalLabel">
                    <i class="fas fa-edit me-2 text-primary"></i><span id="modal-title-text">Role</span>
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body pt-0">
                <form id="role-form" class="mt-3">
                    <input type="hidden" id="role-old-name" value="">

                    <!-- Role Name -->
                    <div class="mb-3">
                        <label for="role-name" class="form-label fw-semibold">Role Name</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light"><i class="fas fa-tag"></i></span>
                            <input type="text" id="role-name" class="form-control" placeholder="e.g., editor" required>
                        </div>
                        <small class="text-muted">Only lowercase letters and underscores.</small>
                    </div>

                    <!-- Description -->
                    <div class="mb-3">
                        <label for="role-description" class="form-label fw-semibold">Description</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light"><i class="fas fa-align-left"></i></span>
                            <input type="text" id="role-description" class="form-control"
                                placeholder="Brief description">
                        </div>
                    </div>

                    <!-- Instance -->
                    <div class="mb-3">
                        <label for="role-instance" class="form-label fw-semibold">Instance</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light"><i class="fas fa-building"></i></span>
                            <input type="text" id="role-instance" class="form-control" placeholder="e.g., CBVS">
                        </div>
                        <small class="text-muted">Will be stored in uppercase automatically.</small>
                    </div>
                </form>
            </div>
            <div class="modal-footer border-0 pt-0">
                <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary rounded-pill px-4" id="save-role-btn">
                    <i class="fas fa-save me-2"></i>Save
                </button>
            </div>
        </div>
    </div>
</div>

<?php
// Register assets
$this->registerJsFile('https://code.jquery.com/jquery-3.6.0.min.js', ['position' => \yii\web\View::POS_HEAD]);
$this->registerJsFile('https://cdn.jsdelivr.net/npm/sweetalert2@11', ['position' => \yii\web\View::POS_HEAD]);
$this->registerCssFile('https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css');

$createUrl = Url::to(['ajax-create-role']);
$updateUrl = Url::to(['ajax-update-role']);
$deleteUrl = Url::to(['ajax-delete-role']);

$js = <<<JS
$(function() {
    let modal = new bootstrap.Modal(document.getElementById('role-modal'));
    let form = document.getElementById('role-form');
    let saveBtn = $('#save-role-btn');
    let oldNameField = $('#role-old-name');
    let nameField = $('#role-name');
    let descField = $('#role-description');
    let instanceField = $('#role-instance');
    let modalTitle = $('#modal-title-text');

    // Create
    $('#create-role-btn').click(function() {
        form.reset();
        oldNameField.val('');
        instanceField.val('');
        modalTitle.text('Create Role');
        modal.show();
    });

    // Edit
    $(document).on('click', '.edit-role-btn', function() {
        let name = $(this).data('name');
        let desc = $(this).data('description') || '';
        let instance = $(this).data('instance') || '';
        oldNameField.val(name);
        nameField.val(name);
        descField.val(desc);
        instanceField.val(instance);
        modalTitle.text('Edit Role');
        modal.show();
    });

    // Save
    saveBtn.click(function() {
        let oldName = oldNameField.val();
        let name = nameField.val().trim();
        let description = descField.val().trim();
        let instance = instanceField.val().trim();

        if (!name) {
            Swal.fire('Error', 'Role name is required.', 'error');
            return;
        }

        let url = oldName ? '$updateUrl' : '$createUrl';
        let data = {
            name: name,
            description: description,
            instance: instance,
            oldName: oldName
        };

        saveBtn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-2"></i>Saving...');
        $.post(url, data, function(res) {
            saveBtn.prop('disabled', false).html('<i class="fas fa-save me-2"></i>Save');
            if (res.success) {
                Swal.fire('Success', res.message, 'success').then(() => {
                    modal.hide();
                    $.pjax.reload({container: '#roles-pjax'});
                });
            } else {
                Swal.fire('Error', res.message, 'error');
            }
        }, 'json').fail(() => {
            saveBtn.prop('disabled', false).html('<i class="fas fa-save me-2"></i>Save');
            Swal.fire('Error', 'Could not save role.', 'error');
        });
    });

    // Delete
    $(document).on('click', '.delete-role-btn', function() {
        let name = $(this).data('name');
        Swal.fire({
            title: 'Delete Role?',
            text: 'This will remove the role and all its assignments.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Yes, delete',
            reverseButtons: true
        }).then((result) => {
            if (result.isConfirmed) {
                $.post('$deleteUrl', {name: name}, function(res) {
                    if (res.success) {
                        Swal.fire('Deleted', res.message, 'success').then(() => {
                            $.pjax.reload({container: '#roles-pjax'});
                        });
                    } else {
                        Swal.fire('Error', res.message, 'error');
                    }
                }, 'json');
            }
        });
    });

    // Reset save button on modal hide
    $('#role-modal').on('hidden.bs.modal', function() {
        saveBtn.prop('disabled', false).html('<i class="fas fa-save me-2"></i>Save');
    });
});
JS;
$this->registerJs($js);
?>