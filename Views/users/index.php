<!DOCTYPE html>
<html lang="en">
<head>
    <title>Admin Users &amp; Roles - Srishringarr</title>
    <?php include __DIR__ . '/../partials/head.php'; ?>
    <style>
        .shadcn-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.03);
        }
        .shadcn-input {
            width: 100%;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 0.5rem 0.75rem;
            font-size: 0.85rem;
            color: #0f172a;
            outline: none;
            transition: border-color 0.15s, box-shadow 0.15s;
        }
        .shadcn-input:focus {
            border-color: #0f172a;
            box-shadow: 0 0 0 3px rgba(15, 23, 42, 0.08);
        }
        .btn-primary-slate {
            background: #0f172a;
            color: #ffffff;
            border-radius: 8px;
            padding: 0.55rem 1rem;
            font-size: 0.82rem;
            font-weight: 600;
            border: 1px solid #0f172a;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 0.45rem;
            transition: background 0.15s;
        }
        .btn-primary-slate:hover { background: #1e293b; }
        .btn-secondary-slate {
            background: #ffffff;
            color: #334155;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 0.38rem 0.72rem;
            font-size: 0.76rem;
            font-weight: 500;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            text-decoration: none;
            transition: background 0.15s;
        }
        .btn-secondary-slate:hover { background: #f8fafc; }
        .neutral-badge {
            background: #f1f5f9;
            border: 1px solid #e2e8f0;
            color: #475569;
            font-size: 0.72rem;
            font-weight: 600;
            padding: 0.2rem 0.55rem;
            border-radius: 9999px;
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
        }
        .perm-item {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.35rem 0.5rem;
            border-radius: 6px;
            font-size: 0.78rem;
            color: #334155;
            cursor: pointer;
            transition: background 0.12s;
        }
        .perm-item:hover { background: #ffffff; }
        .modal-backdrop {
            position: fixed;
            inset: 0;
            z-index: 60;
            background: rgba(15, 23, 42, 0.48);
            backdrop-filter: blur(3px);
            display: none;
            align-items: center;
            justify-content: center;
            padding: 1rem;
        }
        .modal-backdrop.is-open {
            display: flex;
        }
    </style>
</head>
<body class="font-sans text-slate-900" style="background: #f8fafc;">
    <div class="flex min-h-screen overflow-hidden">
        <?php include __DIR__ . '/../partials/sidebar.php'; ?>

        <div class="flex-1 flex flex-col min-w-0 overflow-hidden">
            <?php $pageTitle = 'Admin Users & Roles'; include __DIR__ . '/../partials/topbar.php'; ?>

            <main class="flex-1 overflow-y-auto p-6 lg:p-7">
                <div class="max-w-7xl mx-auto space-y-6">

                    <!-- Page Header -->
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                        <div>
                            <h2 class="text-lg font-bold text-slate-900 tracking-tight">Users, Roles &amp; Permissions</h2>
                            <p class="text-xs text-slate-500 mt-0.5">WordPress-style role capabilities, deliverable email verification (OTP + link), and single-device JWT sessions.</p>
                        </div>
                        <div class="flex items-center gap-3">
                            <div class="neutral-badge">
                                <span class="w-1.5 h-1.5 rounded-full bg-slate-600"></span>
                                <span><?php echo count($users); ?> Total Accounts</span>
                            </div>
                            <button type="button" onclick="openCreateModal()" class="btn-primary-slate">
                                <i class="fa-solid fa-user-plus text-xs"></i>
                                <span>Add Admin User</span>
                            </button>
                        </div>
                    </div>

                    <?php if (!empty($_GET['success'])): ?>
                    <div class="shadcn-card p-3.5 flex items-center gap-2.5 text-sm text-slate-800 bg-white">
                        <i class="fa-solid fa-circle-check text-slate-700"></i>
                        <span><?php echo htmlspecialchars($_GET['success']); ?></span>
                    </div>
                    <?php endif; ?>

                    <?php if (!empty($_GET['error'])): ?>
                    <div class="shadcn-card p-3.5 flex items-center gap-2.5 text-sm text-red-700" style="border-color: #fecaca; background: #fef2f2;">
                        <i class="fa-solid fa-circle-exclamation"></i>
                        <span><?php echo htmlspecialchars($_GET['error']); ?></span>
                    </div>
                    <?php endif; ?>

                    <!-- Full-Width Users Table -->
                    <div class="shadcn-card overflow-hidden">
                        <div class="p-4 border-b border-slate-200 flex items-center justify-between">
                            <h3 class="text-sm font-bold text-slate-900">Registered Accounts</h3>
                            <span class="text-xs text-slate-500">Email verification + Single-device JWT</span>
                        </div>

                        <div class="overflow-x-auto">
                            <table class="w-full text-left border-collapse">
                                <thead>
                                    <tr class="border-b border-slate-200 text-[11px] font-semibold uppercase tracking-wider text-slate-500" style="background: #f8fafc;">
                                        <th class="py-3 px-5">User &amp; Verification</th>
                                        <th class="py-3 px-5">Role &amp; Permissions</th>
                                        <th class="py-3 px-5">Active Device / Last Login</th>
                                        <th class="py-3 px-5 text-right">Actions</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-200 text-sm">
                                    <?php foreach ($users as $u):
                                        $isSelf = ((int)$u['id'] === (int)($currentUser['id'] ?? 0));
                                        $hasActiveSession = !empty($u['active_jti']);
                                        $isVerified = ((int)($u['email_verified'] ?? 0) === 1);
                                        $uRole = $u['role'] ?? 'editor';
                                        $uRoleLabel = $roles[$uRole]['label'] ?? ucfirst($uRole);
                                        $capCount = count($u['effective_permissions'] ?? []);
                                        $userJson = htmlspecialchars(json_encode([
                                            'id'          => (int)$u['id'],
                                            'username'    => $u['username'],
                                            'email'       => $u['email'] ?? '',
                                            'role'        => $uRole,
                                            'status'      => $u['status'] ?? 'active',
                                            'permissions' => $u['effective_permissions'] ?? [],
                                        ]), ENT_QUOTES, 'UTF-8');
                                    ?>
                                    <tr class="hover:bg-slate-50/70 transition-colors align-top">
                                        <td class="py-4 px-5">
                                            <div class="flex items-start gap-3">
                                                <div class="w-9 h-9 rounded-lg flex items-center justify-center text-xs font-bold shrink-0" style="background: #f1f5f9; border: 1px solid #e2e8f0; color: #475569;">
                                                    <?php echo htmlspecialchars(strtoupper(substr($u['username'], 0, 2))); ?>
                                                </div>
                                                <div>
                                                    <div class="font-semibold text-slate-900 flex items-center gap-1.5 flex-wrap">
                                                        <span><?php echo htmlspecialchars($u['username']); ?></span>
                                                        <?php if ($isSelf): ?>
                                                            <span class="neutral-badge text-[10px]">You</span>
                                                        <?php endif; ?>
                                                    </div>
                                                    <div class="text-xs text-slate-500 mt-0.5">
                                                        <?php echo htmlspecialchars($u['email'] ?: 'No email set'); ?>
                                                    </div>
                                                    <div class="mt-2 flex items-center gap-1.5 flex-wrap">
                                                        <span class="neutral-badge text-[10px]">
                                                            <span class="w-1.5 h-1.5 rounded-full <?php echo $isVerified ? 'bg-slate-800' : 'bg-amber-500'; ?>"></span>
                                                            <?php echo $isVerified ? 'Verified' : 'Pending Verification'; ?>
                                                        </span>
                                                        <span class="neutral-badge text-[10px]">
                                                            <?php echo ucfirst(htmlspecialchars($u['status'])); ?>
                                                        </span>
                                                    </div>

                                                    <?php if (!$isVerified): ?>
                                                    <form method="POST" action="index.php?controller=user&action=verifyOtp" class="mt-2.5 flex items-center gap-1.5">
                                                        <input type="hidden" name="id" value="<?php echo (int)$u['id']; ?>">
                                                        <input type="text" name="otp" maxlength="6" pattern="[0-9]{6}" required placeholder="6-digit OTP"
                                                               class="shadcn-input py-1 px-2 text-xs font-mono" style="width: 110px;">
                                                        <button type="submit" class="btn-secondary-slate">Verify OTP</button>
                                                        <a href="index.php?controller=user&action=resendVerification&id=<?php echo (int)$u['id']; ?>" class="btn-secondary-slate" title="Resend Verification Email">
                                                            <i class="fa-solid fa-paper-plane text-[10px]"></i>
                                                        </a>
                                                    </form>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </td>

                                        <td class="py-4 px-5">
                                            <div class="font-semibold text-xs text-slate-900"><?php echo htmlspecialchars($uRoleLabel); ?></div>
                                            <div class="text-[11px] text-slate-500 mt-0.5"><?php echo $capCount; ?> capabilities enabled</div>
                                        </td>

                                        <td class="py-4 px-5">
                                            <?php if ($hasActiveSession): ?>
                                                <div class="text-xs font-medium text-slate-900">
                                                    Signed in • <?php echo htmlspecialchars($u['active_ip'] ?? 'Unknown IP'); ?>
                                                </div>
                                                <div class="text-[11px] text-slate-500 truncate max-w-[260px]" title="<?php echo htmlspecialchars($u['active_device'] ?? ''); ?>">
                                                    <?php echo htmlspecialchars($u['active_device'] ?? 'Browser'); ?>
                                                </div>
                                                <div class="text-[11px] text-slate-400">
                                                    Since <?php echo htmlspecialchars($u['active_login_at'] ?? $u['last_login'] ?? ''); ?>
                                                </div>
                                            <?php else: ?>
                                                <div class="text-xs text-slate-500">Offline</div>
                                                <?php if (!empty($u['last_login'])): ?>
                                                    <div class="text-[11px] text-slate-400">Last: <?php echo htmlspecialchars($u['last_login']); ?></div>
                                                <?php endif; ?>
                                            <?php endif; ?>
                                        </td>

                                        <td class="py-4 px-5 text-right">
                                            <div class="inline-flex items-center gap-1.5">
                                                <button type="button" onclick='openEditModal(<?php echo $userJson; ?>)' class="btn-secondary-slate" title="Edit User & Role">
                                                    <i class="fa-solid fa-pen text-[11px]"></i>
                                                    <span>Edit</span>
                                                </button>

                                                <?php if ($hasActiveSession && !$isSelf): ?>
                                                    <a href="index.php?controller=user&action=forceLogout&id=<?php echo (int)$u['id']; ?>"
                                                       onclick="return confirm('Sign out active device for <?php echo htmlspecialchars($u['username'], ENT_QUOTES); ?>?')"
                                                       class="btn-secondary-slate" title="Force Sign Out">
                                                        <i class="fa-solid fa-right-from-bracket text-[11px]"></i>
                                                        <span class="hidden md:inline">Sign Out</span>
                                                    </a>
                                                <?php endif; ?>

                                                <?php if (!$isSelf): ?>
                                                    <a href="index.php?controller=user&action=delete&id=<?php echo (int)$u['id']; ?>"
                                                       onclick="return confirm('Delete admin user <?php echo htmlspecialchars($u['username'], ENT_QUOTES); ?>?')"
                                                       class="btn-secondary-slate text-red-600" title="Delete User">
                                                        <i class="fa-solid fa-trash text-[11px]"></i>
                                                    </a>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                </div>
            </main>
        </div>
    </div>

    <!-- Create / Edit Admin User Modal -->
    <div id="userModal" class="modal-backdrop" onclick="if (event.target === this) closeUserModal();">
        <div class="shadcn-card w-full max-w-xl max-h-[90vh] flex flex-col overflow-hidden shadow-xl">
            <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-lg flex items-center justify-center" style="background: #f1f5f9; border: 1px solid #e2e8f0; color: #475569;">
                        <i id="modalIcon" class="fa-solid fa-user-plus text-xs"></i>
                    </div>
                    <div>
                        <h3 id="modalTitle" class="text-sm font-bold text-slate-900">Create Admin User</h3>
                        <p id="modalSubtitle" class="text-[11px] text-slate-500">Sends OTP &amp; verification email before login</p>
                    </div>
                </div>
                <button type="button" onclick="closeUserModal()" class="btn-secondary-slate" aria-label="Close modal">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <form method="POST" action="index.php?controller=user&action=save" class="p-5 space-y-4 overflow-y-auto">
                <input type="hidden" name="id" id="modalUserId" value="">

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Username</label>
                        <input type="text" name="username" id="modalUsername" class="shadcn-input" required placeholder="e.g. rajani_editor">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Status</label>
                        <select name="status" id="modalStatus" class="shadcn-input">
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Valid Email Address <span class="text-red-500">*</span></label>
                    <input type="email" name="email" id="modalEmail" class="shadcn-input" required placeholder="name@yourdomain.com">
                    <p class="text-[11px] text-slate-400 mt-1">Validated for real domain MX records. A 6-digit OTP &amp; activation link will be emailed.</p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    <div>
                        <label id="modalPasswordLabel" class="block text-xs font-semibold text-slate-700 mb-1.5">Password</label>
                        <input type="password" name="password" id="modalPassword" class="shadcn-input" minlength="6" placeholder="Minimum 6 characters">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Role</label>
                        <select name="role" id="roleSelector" class="shadcn-input" onchange="applyRolePreset(this.value)">
                            <?php foreach ($roles as $roleKey => $roleMeta): ?>
                                <option value="<?php echo htmlspecialchars($roleKey); ?>">
                                    <?php echo htmlspecialchars($roleMeta['label']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <p id="roleDescription" class="text-[11px] text-slate-500 -mt-2"></p>

                <!-- Capabilities Matrix -->
                <div class="border border-slate-200 rounded-lg p-3" style="background: #f8fafc;">
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-xs font-semibold text-slate-800">Capabilities &amp; Permissions</span>
                        <span class="text-[10px] text-slate-500">Customizes access</span>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-1 max-h-52 overflow-y-auto pr-1">
                        <?php foreach ($capabilities as $capKey => $capLabel): ?>
                            <label class="perm-item">
                                <input type="checkbox"
                                       name="permissions[]"
                                       value="<?php echo htmlspecialchars($capKey); ?>"
                                       class="cap-checkbox rounded border-slate-300 text-slate-900 focus:ring-0">
                                <span><?php echo htmlspecialchars($capLabel); ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="pt-2 flex items-center justify-end gap-2.5 border-t border-slate-200">
                    <button type="button" onclick="closeUserModal()" class="btn-secondary-slate">Cancel</button>
                    <button type="submit" class="btn-primary-slate">
                        <i class="fa-solid fa-check text-xs"></i>
                        <span id="modalSubmitText">Create User &amp; Send Verification</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        const rolePresets = <?php echo json_encode($roles); ?>;
        const initialEditUser = <?php echo $editUser ? json_encode([
            'id'          => (int)$editUser['id'],
            'username'    => $editUser['username'],
            'email'       => $editUser['email'] ?? '',
            'role'        => $editUser['role'] ?? 'editor',
            'status'      => $editUser['status'] ?? 'active',
            'permissions' => $editUser['effective_permissions'] ?? [],
        ]) : 'null'; ?>;

        function applyRolePreset(roleKey) {
            const preset = rolePresets[roleKey];
            if (!preset) return;
            const descEl = document.getElementById('roleDescription');
            if (descEl) descEl.textContent = preset.description || '';
            const caps = new Set(preset.capabilities || []);
            document.querySelectorAll('.cap-checkbox').forEach(cb => {
                cb.checked = caps.has(cb.value);
            });
        }

        function openCreateModal() {
            document.getElementById('modalUserId').value = '';
            document.getElementById('modalUsername').value = '';
            document.getElementById('modalEmail').value = '';
            document.getElementById('modalStatus').value = 'active';
            document.getElementById('modalPassword').value = '';
            document.getElementById('modalPassword').required = true;
            document.getElementById('modalPassword').placeholder = 'Minimum 6 characters';
            document.getElementById('modalPasswordLabel').textContent = 'Password';
            document.getElementById('modalTitle').textContent = 'Create Admin User';
            document.getElementById('modalSubtitle').textContent = 'Sends OTP & verification email before login';
            document.getElementById('modalSubmitText').textContent = 'Create User & Send Verification';
            document.getElementById('modalIcon').className = 'fa-solid fa-user-plus text-xs';
            document.getElementById('roleSelector').value = 'editor';
            applyRolePreset('editor');
            document.getElementById('userModal').classList.add('is-open');
        }

        function openEditModal(user) {
            document.getElementById('modalUserId').value = user.id;
            document.getElementById('modalUsername').value = user.username || '';
            document.getElementById('modalEmail').value = user.email || '';
            document.getElementById('modalStatus').value = user.status || 'active';
            document.getElementById('modalPassword').value = '';
            document.getElementById('modalPassword').required = false;
            document.getElementById('modalPassword').placeholder = 'Leave blank to keep current';
            document.getElementById('modalPasswordLabel').textContent = 'New Password (optional)';
            document.getElementById('modalTitle').textContent = 'Edit User & Role';
            document.getElementById('modalSubtitle').textContent = 'Update role, permissions, or email';
            document.getElementById('modalSubmitText').textContent = 'Save Changes';
            document.getElementById('modalIcon').className = 'fa-solid fa-user-pen text-xs';
            const role = user.role || 'editor';
            document.getElementById('roleSelector').value = role;
            const descEl = document.getElementById('roleDescription');
            if (descEl && rolePresets[role]) descEl.textContent = rolePresets[role].description || '';
            const caps = new Set(user.permissions || []);
            document.querySelectorAll('.cap-checkbox').forEach(cb => {
                cb.checked = caps.has(cb.value);
            });
            document.getElementById('userModal').classList.add('is-open');
        }

        function closeUserModal() {
            document.getElementById('userModal').classList.remove('is-open');
        }

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') closeUserModal();
        });

        if (initialEditUser) {
            openEditModal(initialEditUser);
        }
    </script>
    <?php include __DIR__ . '/../partials/scripts.php'; ?>
</body>
</html>
