<?php $title = 'Customers'; $page = 'customers'; require __DIR__ . '/_top.php';
$list = all("SELECT u.*, COALESCE(s.n,0) n, COALESCE(s.spent,0) spent FROM users u LEFT JOIN (SELECT user_id, COUNT(*) n, SUM(CASE WHEN status IN ('paid','packed','shipped','completed') THEN total_price ELSE 0 END) spent FROM orders GROUP BY user_id) s ON s.user_id=u.user_id ORDER BY u.user_id DESC"); ?>
<h1>Customers</h1><table class="t"><tr><th>Nama</th><th>Email</th><th>WhatsApp</th><th>Role</th><th>Pesanan</th><th>Belanja</th><th>Bergabung</th></tr>
<?php foreach ($list as $u): ?><tr><td><b><?= e($u['name']) ?></b></td><td><?= e($u['email']) ?></td><td><?= e($u['phone']) ?></td><td><span class="badge <?= $u['role'] === 'admin' ? 'info' : '' ?>"><?= e($u['role']) ?></span></td><td><?= (int)$u['n'] ?></td><td><?= rp($u['spent']) ?></td><td class="small"><?= e(date('d M Y', strtotime($u['created_at']))) ?></td></tr><?php endforeach; ?></table>
<?php require __DIR__ . '/_bottom.php';
