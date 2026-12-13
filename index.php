<?php
declare(strict_types=1);
session_start();
require __DIR__ . '/config.php';
$portal = defined('APP_PORTAL') ? APP_PORTAL : 'customer';
$assetPrefix = defined('APP_PORTAL') ? '../' : '';

function e(?string $v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function redirect(string $to = 'index.php'): void { header('Location: ' . $to); exit; }
function user(): ?array { return $_SESSION['user'] ?? null; }
function is_staff(): bool { return in_array(user()['role'] ?? '', ['staff','admin'], true); }
function is_admin(): bool { return (user()['role'] ?? '') === 'admin'; }
function csrf_field(): string { return '<input type="hidden" name="csrf" value="' . e($_SESSION['csrf'] ?? '') . '">'; }
function flash(string $message, string $type = 'success'): void { $_SESSION['flash'] = [$message, $type]; }
function require_login(): void { if (!user()) { flash('Please sign in to continue.', 'error'); redirect(); } }

if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
$pdo = null;
$db_error = null;
try { $pdo = db(); } catch (Throwable $ex) { $db_error = 'Database connection failed. Check the settings in config.php and confirm that database.sql has been imported.'; }

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $pdo) {
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        http_response_code(419); exit('Your session expired. Refresh the page and try again.');
    }
    $action = $_POST['action'] ?? '';
    try {
        if ($action === 'register') {
            $name = trim($_POST['name'] ?? '');
            $email = strtolower(trim($_POST['email'] ?? ''));
            $password = $_POST['password'] ?? '';
            if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 8) {
                throw new RuntimeException('Enter your name, a valid email and a password of at least 8 characters.');
            }
            $stmt = $pdo->prepare('INSERT INTO users (name,email,password) VALUES (?,?,?)');
            $stmt->execute([$name,$email,password_hash($password, PASSWORD_DEFAULT)]);
            session_regenerate_id(true);
            $_SESSION['user'] = ['id'=>(int)$pdo->lastInsertId(),'name'=>$name,'email'=>$email,'role'=>'customer'];
            flash('Your account is ready. You can now submit a service request.');
            redirect();
        }
        if ($action === 'login') {
            $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ?');
            $stmt->execute([strtolower(trim($_POST['email'] ?? ''))]);
            $account = $stmt->fetch();
            if ($portal === 'admin' && (!$account || $account['role'] !== 'admin')) throw new RuntimeException('Administrator access required.');
            if ($portal === 'staff' && (!$account || !in_array($account['role'], ['staff','admin'], true))) throw new RuntimeException('Staff access required.');
            if ($portal === 'customer' && $account && $account['role'] !== 'customer') throw new RuntimeException('Please use your dedicated staff or administrator portal.');
            if (!$account || !password_verify($_POST['password'] ?? '', $account['password'])) {
                throw new RuntimeException('The email or password is incorrect.');
            }
            session_regenerate_id(true);
            $_SESSION['user'] = ['id'=>(int)$account['id'],'name'=>$account['name'],'email'=>$account['email'],'role'=>$account['role']];
            flash('Welcome back, ' . $account['name'] . '.');
            if ($account['role'] === 'admin') redirect($portal === 'customer' ? 'admin/' : 'index.php');
            if ($account['role'] === 'staff') redirect($portal === 'customer' ? 'staff/' : 'index.php');
            redirect('index.php');
        }
        if ($action === 'logout') { $_SESSION = []; session_destroy(); redirect(); }
        require_login();
        if ($action === 'create_user') {
            if (!is_admin()) throw new RuntimeException('Administrator access required.');
            $name=trim($_POST['name'] ?? '');
            $email=strtolower(trim($_POST['email'] ?? ''));
            $password=$_POST['password'] ?? '';
            $role=$_POST['role'] ?? 'staff';
            if ($name==='' || !filter_var($email,FILTER_VALIDATE_EMAIL) || strlen($password)<10 || !in_array($role,['staff','admin'],true)) {
                throw new RuntimeException('Enter a name, valid email, password of at least 10 characters and valid role.');
            }
            $stmt=$pdo->prepare('INSERT INTO users (name,email,password,role) VALUES (?,?,?,?)');
            $stmt->execute([$name,$email,password_hash($password,PASSWORD_DEFAULT),$role]);
            flash(ucfirst($role).' account created successfully.');
            redirect('?view=admin_users');
        }
        if ($action === 'change_role') {
            if (!is_admin()) throw new RuntimeException('Administrator access required.');
            $target=(int)($_POST['user_id'] ?? 0);
            $role=$_POST['role'] ?? '';
            if (!in_array($role,['customer','staff','admin'],true)) throw new RuntimeException('Invalid role selected.');
            if ($target === (int)user()['id']) throw new RuntimeException('You cannot change your own administrator role.');
            $check=$pdo->prepare('SELECT id,role FROM users WHERE id=?'); $check->execute([$target]); $targetUser=$check->fetch();
            if (!$targetUser) throw new RuntimeException('User not found.');
            if ($targetUser['role']==='admin' && $role!=='admin') {
                $admins=(int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='admin'")->fetchColumn();
                if ($admins<=1) throw new RuntimeException('The system must always have at least one administrator.');
            }
            $pdo->prepare('UPDATE users SET role=? WHERE id=?')->execute([$role,$target]);
            flash('User role updated.');
            redirect('?view=admin_users');
        }
        if ($action === 'create_request') {
            $title = trim($_POST['title'] ?? '');
            $category = trim($_POST['category'] ?? '');
            $description = trim($_POST['description'] ?? '');
            $priority = $_POST['priority'] ?? 'Normal';
            if ($title === '' || $category === '' || strlen($description) < 10) throw new RuntimeException('Complete all fields. Description must contain at least 10 characters.');
            if (!in_array($priority, ['Low','Normal','High','Urgent'], true)) $priority = 'Normal';
            $ref = 'SR-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
            $stmt = $pdo->prepare('INSERT INTO requests (reference_code,customer_id,title,category,description,priority) VALUES (?,?,?,?,?,?)');
            $stmt->execute([$ref,user()['id'],$title,$category,$description,$priority]);
            $id = (int)$pdo->lastInsertId();
            $pdo->prepare('INSERT INTO request_updates (request_id,user_id,update_type,message) VALUES (?,?,?,?)')->execute([$id,user()['id'],'status','Request submitted.']);
            flash('Request submitted. Your reference is ' . $ref . '.');
            redirect('?view=request&id=' . $id);
        }
        if ($action === 'update_request') {
            $id = (int)($_POST['request_id'] ?? 0);
            $stmt = $pdo->prepare('SELECT * FROM requests WHERE id=?'); $stmt->execute([$id]); $req = $stmt->fetch();
            if (!$req || (!is_staff() && (int)$req['customer_id'] !== user()['id'])) throw new RuntimeException('You do not have permission to update this request.');
            $comment = trim($_POST['comment'] ?? '');
            if ($comment !== '') $pdo->prepare('INSERT INTO request_updates (request_id,user_id,update_type,message) VALUES (?,?,?,?)')->execute([$id,user()['id'],'comment',$comment]);
            if (is_staff()) {
                $status = $_POST['status'] ?? $req['status'];
                $allowed = ['Submitted','Under Review','In Progress','Awaiting Customer','Resolved','Closed'];
                if (!in_array($status,$allowed,true)) throw new RuntimeException('Invalid status selected.');
                if ($status !== $req['status']) {
                    $pdo->prepare('UPDATE requests SET status=? WHERE id=?')->execute([$status,$id]);
                    $pdo->prepare('INSERT INTO request_updates (request_id,user_id,update_type,message) VALUES (?,?,?,?)')->execute([$id,user()['id'],'status','Status changed to ' . $status . '.']);
                }
                if (is_admin() && isset($_POST['assigned_to'])) {
                    $staffId = (int)$_POST['assigned_to'];
                    if ($staffId > 0) {
                        $check = $pdo->prepare("SELECT id FROM users WHERE id=? AND role IN ('staff','admin')"); $check->execute([$staffId]);
                        if (!$check->fetch()) throw new RuntimeException('Selected assignee is not a staff member.');
                    } else $staffId = null;
                    if ($staffId != $req['assigned_to']) {
                        $pdo->prepare('UPDATE requests SET assigned_to=? WHERE id=?')->execute([$staffId,$id]);
                        $pdo->prepare('INSERT INTO request_updates (request_id,user_id,update_type,message) VALUES (?,?,?,?)')->execute([$id,user()['id'],'assignment',$staffId ? 'Request assigned to staff member #' . $staffId . '.' : 'Request unassigned.']);
                    }
                }
            }
            flash('Request updated.');
            redirect('?view=request&id=' . $id);
        }
    } catch (PDOException $ex) {
        $message = $ex->getCode() === '23000' ? 'That email address is already registered.' : 'The action could not be completed. Please check your entries and try again.';
        flash($message,'error'); redirect();
    } catch (RuntimeException $ex) { flash($ex->getMessage(),'error'); redirect(); }
}

if (user()) {
    $role = user()['role'] ?? 'customer';
    if ($portal === 'customer' && $role === 'admin') redirect('admin/');
    if ($portal === 'customer' && $role === 'staff') redirect('staff/');
    if ($portal === 'admin' && $role !== 'admin') redirect('../index.php');
    if ($portal === 'staff' && !in_array($role, ['staff','admin'], true)) redirect('../index.php');
}
$flash = $_SESSION['flash'] ?? null; unset($_SESSION['flash']);
$view = $_GET['view'] ?? 'dashboard';
$requests = []; $selected = null; $updates = []; $staff = []; $managedUsers = []; $needsBootstrap = false;

if ($pdo && user()) {
    if ($view === 'admin_users' && is_admin()) {
        $managedUsers=$pdo->query('SELECT id,name,email,role,created_at FROM users ORDER BY created_at DESC')->fetchAll();
    } elseif ($view === 'admin_users' && !is_admin()) {
        flash('Administrator access required.','error'); redirect();
    } elseif ($view === 'request' && isset($_GET['id'])) {
        $sql = 'SELECT r.*, c.name AS customer_name, c.email AS customer_email, s.name AS staff_name FROM requests r JOIN users c ON c.id=r.customer_id LEFT JOIN users s ON s.id=r.assigned_to WHERE r.id=?';
        $stmt=$pdo->prepare($sql); $stmt->execute([(int)$_GET['id']]); $selected=$stmt->fetch();
        if ($selected && !is_staff() && (int)$selected['customer_id'] !== user()['id']) $selected=null;
        if ($selected) {
            $stmt=$pdo->prepare('SELECT u.name,u.role,x.update_type,x.message,x.created_at FROM request_updates x JOIN users u ON u.id=x.user_id WHERE x.request_id=? ORDER BY x.created_at DESC,x.id DESC');
            $stmt->execute([$selected['id']]); $updates=$stmt->fetchAll();
        }
        if (is_admin()) $staff=$pdo->query("SELECT id,name FROM users WHERE role IN ('staff','admin') ORDER BY name")->fetchAll();
    } else {
        if (is_staff()) {
            $requests=$pdo->query('SELECT r.*,u.name AS customer_name FROM requests r JOIN users u ON u.id=r.customer_id ORDER BY r.updated_at DESC')->fetchAll();
        } else {
            $stmt=$pdo->prepare('SELECT * FROM requests WHERE customer_id=? ORDER BY updated_at DESC'); $stmt->execute([user()['id']]); $requests=$stmt->fetchAll();
        }
    }
}
function badge(string $status): string { return strtolower(str_replace(' ','-', $status)); }
?>
<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title><?=e(APP_NAME)?> — Service Request Management</title><link rel="stylesheet" href="<?=e($assetPrefix)?>assets/style.css"></head>
<body>
<header class="topbar"><a class="brand" href="index.php"><span class="brand-mark">S</span> ServiceDesk</a><?php if(user()): ?><nav><a href="index.php">Dashboard</a><?php if(is_admin()): ?><a href="?view=admin_users">User management</a><?php endif; ?><a href="?view=new">New request</a><span class="user-chip"><?=e(user()['name'])?> · <?=e(user()['role'])?></span><form method="post" class="inline"><?=csrf_field()?><input type="hidden" name="action" value="logout"><button class="link-button">Sign out</button></form></nav><?php endif; ?></header>
<main class="container">
<?php if($db_error): ?><section class="notice error"><h2>Database setup required</h2><p><?=e($db_error)?></p><p>See the setup instructions in the repository README.</p></section>
<?php elseif($flash): ?><div class="notice <?=e($flash[1])?>"><?=e($flash[0])?></div><?php endif; ?>
<?php if(!$pdo): ?>
<div class="hero"><p class="eyebrow">SERVICE REQUEST PORTAL</p><h1>Get the help you need,<br><span>without the back-and-forth.</span></h1><p>Submit a request, follow its progress and keep every update in one place.</p></div>
<?php elseif(!user()): ?>
<div class="auth-layout"><section class="hero"><p class="eyebrow">SERVICE REQUEST PORTAL</p><h1>Support that keeps<br><span>moving forward.</span></h1><p>Submit service requests, track progress and stay informed from one simple workspace.</p><div class="feature-list"><p>✓ Track every request with a unique reference</p><p>✓ See status changes and staff updates</p><p>✓ Keep a clear history of conversations</p></div></section>
<section class="auth-card"><?php if($portal === 'customer'): ?><div class="tabs"><button class="tab active" data-target="login-panel">Sign in</button><button class="tab" data-target="register-panel">Create account</button></div><?php else: ?><h2><?= $portal === 'admin' ? 'Administrator sign in' : 'Staff sign in' ?></h2><?php endif; ?>
<div id="login-panel"><h2>Welcome back</h2><p class="muted"><?= $portal === 'admin' ? 'Administrator sign-in.' : ($portal === 'staff' ? 'Staff workspace sign-in.' : 'Sign in to manage your service requests.') ?></p><form method="post"><?=csrf_field()?><input type="hidden" name="action" value="login"><label>Email address<input type="email" name="email" required autocomplete="email"></label><label>Password<input type="password" name="password" required autocomplete="current-password"></label><button class="btn primary full">Sign in</button></form><?php if($portal === 'customer'): ?><p class="muted portal-links"><a href="admin/">Administrator portal</a> · <a href="staff/">Staff portal</a></p><?php elseif($portal === 'admin'): ?><p class="muted portal-links"><a href="../staff/">Staff portal</a> · <a href="../index.php">Customer portal</a></p><?php elseif($portal === 'staff'): ?><p class="muted portal-links"><a href="../admin/">Administrator portal</a> · <a href="../index.php">Customer portal</a></p><?php endif; ?></div>

<?php if($portal === 'customer'): ?><div id="register-panel" hidden><h2>Create your account</h2><p class="muted">New customers can register here.</p><form method="post"><?=csrf_field()?><input type="hidden" name="action" value="register"><label>Full name<input name="name" required maxlength="120"></label><label>Email address<input type="email" name="email" required></label><label>Password<input type="password" name="password" required minlength="8"></label><button class="btn primary full">Create account</button></form></div><?php endif; ?></section></div>
<?php elseif($view==='admin_users' && is_admin()): ?>
<div class="page-heading"><p class="eyebrow">ADMINISTRATION</p><h1>User management</h1><p>Create staff and administrator accounts, and manage existing user roles.</p></div>
<div class="admin-grid"><section class="panel"><h2>Create an account</h2><p class="muted">Only administrators can create staff or additional administrator accounts.</p><form method="post"><?=csrf_field()?><input type="hidden" name="action" value="create_user"><label>Full name<input name="name" required maxlength="120"></label><label>Email address<input type="email" name="email" required></label><label>Temporary password (minimum 10 characters)<input type="password" name="password" required minlength="10"></label><label>Account role<select name="role"><option value="staff">Staff</option><option value="admin">Administrator</option></select></label><button class="btn primary">Create account</button></form></section>
<section class="panel"><h2>Account permissions</h2><p class="muted">Customers can submit and track requests. Staff can process requests. Administrators can manage users and assign requests.</p><div class="role-note"><strong>Customer</strong><span>Submit and track own requests</span></div><div class="role-note"><strong>Staff</strong><span>Review and process all requests</span></div><div class="role-note"><strong>Administrator</strong><span>Full request and user management</span></div></section></div>
<section class="panel table-panel"><div class="panel-heading"><div><h2>Registered users</h2><p class="muted"><?=count($managedUsers)?> accounts</p></div><input id="userSearch" class="search" placeholder="Search users..."></div><div class="table-wrap"><table id="usersTable"><thead><tr><th>Name</th><th>Email</th><th>Current role</th><th>Joined</th><th>Change role</th></tr></thead><tbody><?php foreach($managedUsers as $person): ?><tr><td><strong><?=e($person['name'])?></strong></td><td><?=e($person['email'])?></td><td><span class="role-pill"><?=e(ucfirst($person['role']))?></span></td><td><?=e(date('M j, Y',strtotime($person['created_at'])))?></td><td><?php if((int)$person['id']===(int)user()['id']): ?><span class="muted">Your account</span><?php else: ?><form method="post" class="role-form"><?=csrf_field()?><input type="hidden" name="action" value="change_role"><input type="hidden" name="user_id" value="<?=$person['id']?>"><select name="role"><?php foreach(['customer'=>'Customer','staff'=>'Staff','admin'=>'Administrator'] as $value=>$label): ?><option value="<?=$value?>" <?=$person['role']===$value?'selected':''?>><?=$label?></option><?php endforeach; ?></select><button class="btn secondary">Save</button></form><?php endif; ?></td></tr><?php endforeach; ?></tbody></table></div></section>
<?php elseif($view==='new' && !is_staff()): ?>
<div class="page-heading"><p class="eyebrow">CUSTOMER WORKSPACE</p><h1>Submit a service request</h1><p>Tell us what you need. You can track progress from your dashboard.</p></div><section class="panel form-panel"><form method="post"><?=csrf_field()?><input type="hidden" name="action" value="create_request"><div class="form-grid"><label>Request title<input name="title" maxlength="160" placeholder="e.g. Website access issue" required></label><label>Category<select name="category" required><option value="">Choose a category</option><option>Technical Support</option><option>Account & Access</option><option>Billing</option><option>Maintenance</option><option>General Enquiry</option><option>Other</option></select></label><label>Priority<select name="priority"><option>Normal</option><option>Low</option><option>High</option><option>Urgent</option></select></label></div><label>Description<textarea name="description" rows="6" minlength="10" placeholder="Describe the issue or service you need..." required></textarea></label><div class="actions"><a class="btn secondary" href="index.php">Cancel</a><button class="btn primary">Submit request</button></div></form></section>
<?php elseif($view==='new' && is_staff()): ?><div class="notice error">Staff and administrators process requests from the dashboard; only customer accounts can submit new requests.</div>
<?php elseif($view==='request' && $selected): ?>
<a class="back-link" href="index.php">← Back to dashboard</a><div class="detail-heading"><div><p class="eyebrow"><?=e($selected['reference_code'])?></p><h1><?=e($selected['title'])?></h1><p class="muted"><?=e($selected['category'])?> · Submitted <?=e(date('M j, Y',strtotime($selected['created_at'])))?></p></div><span class="status <?=e(badge($selected['status']))?>"><?=e($selected['status'])?></span></div>
<div class="detail-grid"><section class="panel"><h2>Request details</h2><p class="description"><?=nl2br(e($selected['description']))?></p><div class="meta-grid"><div><small>Priority</small><strong><?=e($selected['priority'])?></strong></div><div><small>Customer</small><strong><?=e($selected['customer_name'])?></strong></div><div><small>Assigned to</small><strong><?=e($selected['staff_name'] ?: 'Not assigned')?></strong></div></div></section>
<section class="panel"><h2>Activity & updates</h2><?php if(!$updates): ?><p class="muted">No updates yet.</p><?php else: ?><div class="timeline"><?php foreach($updates as $up): ?><article class="timeline-item"><strong><?=e($up['name'])?> <small><?=e($up['update_type'])?></small></strong><p><?=nl2br(e($up['message']))?></p><time><?=e(date('M j, Y · g:i a',strtotime($up['created_at'])))?></time></article><?php endforeach; ?></div><?php endif; ?></section></div>
<section class="panel update-panel"><h2><?=is_staff()?'Process this request':'Add a comment'?></h2><form method="post"><?=csrf_field()?><input type="hidden" name="action" value="update_request"><input type="hidden" name="request_id" value="<?=e((string)$selected['id'])?>"><?php if(is_staff()): ?><div class="form-grid"><label>Update status<select name="status"><?php foreach(['Submitted','Under Review','In Progress','Awaiting Customer','Resolved','Closed'] as $s): ?><option <?=$selected['status']===$s?'selected':''?>><?=e($s)?></option><?php endforeach; ?></select></label><?php if(is_admin()): ?><label>Assign to<select name="assigned_to"><option value="0">Unassigned</option><?php foreach($staff as $person): ?><option value="<?=$person['id']?>" <?=$selected['assigned_to']==$person['id']?'selected':''?>><?=e($person['name'])?></option><?php endforeach; ?></select></label><?php endif; ?></div><?php endif; ?><label>Comment / update<textarea name="comment" rows="3" placeholder="Add information or a progress update..."></textarea></label><button class="btn primary">Save update</button></form></section>
<?php elseif($view==='request'): ?><div class="notice error">Request not found or you do not have permission to view it.</div>
<?php else: ?>
<div class="page-heading heading-row"><div><p class="eyebrow"><?=is_staff()?'OPERATIONS WORKSPACE':'CUSTOMER WORKSPACE'?></p><h1><?=is_staff()?'Request management':'Your service requests'?></h1><p><?=is_staff()?'Review incoming requests and keep work moving.':'Submit a new request and follow its progress.'?></p></div><a class="btn primary" href="?view=new">＋ New request</a></div>
<div class="stats"><div class="stat-card"><small>Total requests</small><strong><?=count($requests)?></strong></div><div class="stat-card"><small>Open / active</small><strong><?=count(array_filter($requests,fn($r)=>!in_array($r['status'],['Resolved','Closed'],true)))?></strong></div><div class="stat-card"><small>Resolved</small><strong><?=count(array_filter($requests,fn($r)=>in_array($r['status'],['Resolved','Closed'],true)))?></strong></div></div>
<section class="panel table-panel"><div class="panel-heading"><div><h2>Request list</h2><p class="muted"><?=is_staff()?'All customer requests':'Your submitted requests'?></p></div><input id="requestSearch" class="search" placeholder="Search requests..."></div>
<?php if(!$requests): ?><div class="empty"><div class="empty-icon">▤</div><h3>No requests yet</h3><p>Your requests will appear here after submission.</p><a class="btn primary" href="?view=new">Submit your first request</a></div><?php else: ?><div class="table-wrap"><table id="requestsTable"><thead><tr><th>Reference</th><th>Request</th><?php if(is_staff()): ?><th>Customer</th><?php endif; ?><th>Priority</th><th>Status</th><th>Last updated</th><th></th></tr></thead><tbody><?php foreach($requests as $r): ?><tr><td class="reference"><?=e($r['reference_code'])?></td><td><strong><?=e($r['title'])?></strong><small class="cell-sub"><?=e($r['category'])?></small></td><?php if(is_staff()): ?><td><?=e($r['customer_name'])?></td><?php endif; ?><td><?=e($r['priority'])?></td><td><span class="status <?=e(badge($r['status']))?>"><?=e($r['status'])?></span></td><td><?=e(date('M j, Y',strtotime($r['updated_at'])))?></td><td><a class="table-link" href="?view=request&id=<?=$r['id']?>">View →</a></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?></section>
<?php endif; ?>
</main><footer>ServiceDesk · Service Request Management System · Built with PHP & MySQL</footer><script src="<?=e($assetPrefix)?>assets/app.js"></script></body></html>
