<!DOCTYPE html>
<html lang="en">
<head>
    <title>Admin Users - Srishringarr</title>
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
            padding: 0.5rem 1rem;
            font-size: 0.82rem;
            font-weight: 600;
            border: 1px solid #0f172a;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 0.45rem;
            transition: background 0.15s;
        }
        .btn-primary-slate:hover {
            background: #1e293b;
        }
        .btn-secondary-slate {
            background: #ffffff;
            color: #334155;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 0.4rem 0.75rem;
            font-size: 0.78rem;
            font-weight: 500;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            text-decoration: none;
            transition: background 0.15s;
        }
        .btn-secondary-slate:hover {
            background: #f8fafc;
        }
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
    </style>
</head>
<body class="font-sans text-slate-900" style="background: #f8fafc;">
    <div class="flex min-h-screen overflow-hidden">
        <?php include __DIR__ . '/../partials/sidebar.php'; ?>

        <div class="flex-1 flex flex-col min-w-0 overflow-hidden">
            <?php $pageTitle = 'Admin Users'; include __DIR__ . '/../partials/topbar.php'; ?>

            <main class="flex-1 overflow-y-auto p-6 lg:p-7">
                <div class="max-w-6xl mx-auto space-y-6">

                    <!-- Page Header -->
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                        <div>
                            <h2 class="text-lg font-bold text-slate-900 tracking-tight">Admin Users &amp; Active Sessions</h2>
                            <p class="text-xs text-slate-500 mt-0.5">Manage admin accounts, login alert emails, and single-device JWT sessions.</p>
                        </div>
                        <div class="neutral-badge">
                            <span class="w-1.5 h-1.5 rounded-full bg-slate-600"></span>
                            <span><?php echo count($users); ?> Total Accounts</span>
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

                    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

                        <!-- Add / Edit User Form -->
                        <div class="lg:col-span-4 shadcn-card p-5">
                            <div class="flex items-center justify-between mb-4 pb-3 border-b border-slate-200">
                                <div class="flex items-center gap-2.5">
                                    <div class="w-8 h-8 rounded-lg flex items-center justify-center" style="background: #f1f5f9; border: 1px solid #e2e8f0; color: #475569;">
                                        <i class="fa-solid <?php echo $editUser ? 'fa-user-pen' : 'fa-user-plus'; ?> text-xs"></i>
                                    </div>
                                    <div>
                                        <h3 class="text-sm font-bold text-slate-900">
                                            <?php echo $editUser ? 'Edit Admin User' : 'Add Admin User'; ?>
                                        </h3>
                                        <p class="text-[11px] text-slate-500">
                                            <?php echo $editUser ? 'Update account details or password' : 'Create a new admin login'; ?>
                                        </p>
                                    </div>
                                </div>
                                <?php if ($editUser): ?>
                                    <a href="index.php?controller=user" class="btn-secondary-slate">Cancel</a>
                                <?php endif; ?>
                            </div>

                            <form method="POST" action="index.php?controller=user&action=save" class="space-y-4">
                                <?php if ($editUser): ?>
                                    <input type="hidden" name="id" value="<?php echo (int)$editUser['id']; ?>">
                                <?php endif; ?>

                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Username</label>
                                    <input
                                        type="text"
                                        name="username"
                                        class="shadcn-input"
                                        required
                                        placeholder="e.g. rajani_admin"
                                        value="<?php echo htmlspecialchars($editUser['username'] ?? ''); ?>"
                                    >
                                </div>

                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Alert Email</label>
                                    <input
                                        type="email"
                                        name="email"
                                        class="shadcn-input"
                                        placeholder="admin@srishringarr.com"
                                        value="<?php echo htmlspecialchars($editUser['email'] ?? ''); ?>"
                                    >
                                    <p class="text-[11px] text-slate-400 mt-1">Receives login security alert notifications.</p>
                                </div>

                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">
                                        <?php echo $editUser ? 'New Password (optional)' : 'Password'; ?>
                                    </label>
                                    <input
                                        type="password"
                                        name="password"
                                        class="shadcn-input"
                                        <?php echo $editUser ? '' : 'required'; ?>
                                        minlength="6"
                                        placeholder="<?php echo $editUser ? 'Leave blank to keep current' : 'Minimum 6 characters'; ?>"
                                    >
                                </div>

                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Status</label>
                                    <select name="status" class="shadcn-input">
                                        <option value="active" <?php echo (($editUser['status'] ?? 'active') === 'active') ? 'selected' : ''; ?>>Active</option>
                                        <option value="inactive" <?php echo (($editUser['status'] ?? '') === 'inactive') ? 'selected' : ''; ?>>Inactive</option>
                                    </select>
                                </div>

                                <div class="pt-2">
                                    <button type="submit" class="btn-primary-slate w-full justify-center">
                                        <i class="fa-solid fa-check text-xs"></i>
                                        <span><?php echo $editUser ? 'Update User' : 'Create User'; ?></span>
                                    </button>
                                </div>
                            </form>
                        </div>

                        <!-- Users List Table -->
                        <div class="lg:col-span-8 shadcn-card overflow-hidden">
                            <div class="p-4 border-b border-slate-200 flex items-center justify-between">
                                <h3 class="text-sm font-bold text-slate-900">Registered Admin Accounts</h3>
                                <span class="text-xs text-slate-500">Single-device JWT enforced</span>
                            </div>

                            <div class="overflow-x-auto">
                                <table class="w-full text-left border-collapse">
                                    <thead>
                                        <tr class="border-b border-slate-200 text-[11px] font-semibold uppercase tracking-wider text-slate-500" style="background: #f8fafc;">
                                            <th class="py-3 px-4">User</th>
                                            <th class="py-3 px-4">Status</th>
                                            <th class="py-3 px-4">Active Device / Last Login</th>
                                            <th class="py-3 px-4 text-right">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-200 text-sm">
                                        <?php foreach ($users as $u):
                                            $isSelf = ((int)$u['id'] === (int)($currentUser['id'] ?? 0));
                                            $hasActiveSession = !empty($u['active_jti']);
                                        ?>
                                        <tr class="hover:bg-slate-50/70 transition-colors">
                                            <td class="py-3.5 px-4">
                                                <div class="flex items-center gap-2.5">
                                                    <div class="w-8 h-8 rounded-lg flex items-center justify-center text-xs font-bold" style="background: #f1f5f9; border: 1px solid #e2e8f0; color: #475569;">
                                                        <?php echo htmlspecialchars(strtoupper(substr($u['username'], 0, 2))); ?>
                                                    </div>
                                                    <div>
                                                        <div class="font-semibold text-slate-900 flex items-center gap-1.5">
                                                            <span><?php echo htmlspecialchars($u['username']); ?></span>
                                                            <?php if ($isSelf): ?>
                                                                <span class="neutral-badge text-[10px]">You</span>
                                                            <?php endif; ?>
                                                        </div>
                                                        <div class="text-xs text-slate-500">
                                                            <?php echo htmlspecialchars($u['email'] ?: 'No email set'); ?>
                                                        </div>
                                                    </div>
                                                </div>
                                            </td>

                                            <td class="py-3.5 px-4">
                                                <span class="neutral-badge">
                                                    <span class="w-1.5 h-1.5 rounded-full <?php echo $u['status'] === 'active' ? 'bg-slate-800' : 'bg-slate-400'; ?>"></span>
                                                    <?php echo ucfirst(htmlspecialchars($u['status'])); ?>
                                                </span>
                                            </td>

                                            <td class="py-3.5 px-4">
                                                <?php if ($hasActiveSession): ?>
                                                    <div class="text-xs font-medium text-slate-900">
                                                        Signed in • <?php echo htmlspecialchars($u['active_ip'] ?? 'Unknown IP'); ?>
                                                    </div>
                                                    <div class="text-[11px] text-slate-500 truncate max-w-[220px]" title="<?php echo htmlspecialchars($u['active_device'] ?? ''); ?>">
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

                                            <td class="py-3.5 px-4 text-right">
                                                <div class="inline-flex items-center gap-1.5">
                                                    <a href="index.php?controller=user&edit_id=<?php echo (int)$u['id']; ?>" class="btn-secondary-slate" title="Edit User">
                                                        <i class="fa-solid fa-pen text-[11px]"></i>
                                                        <span>Edit</span>
                                                    </a>

                                                    <?php if ($hasActiveSession && !$isSelf): ?>
                                                        <a href="index.php?controller=user&action=forceLogout&id=<?php echo (int)$u['id']; ?>"
                                                           onclick="return confirm('Sign out active device for <?php echo htmlspecialchars($u['username'], ENT_QUOTES); ?>?')"
                                                           class="btn-secondary-slate" title="Force Sign Out">
                                                            <i class="fa-solid fa-right-from-bracket text-[11px]"></i>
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
                </div>
            </main>
        </div>
    </div>

    <?php include __DIR__ . '/../partials/scripts.php'; ?>
</body>
</html>
