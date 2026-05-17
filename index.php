<?php
session_start();

/* ===== ADMIN CONFIG ===== */
$ADMIN_PASSWORD = "Admin@NewDawn2026";

/* ===== DATABASE CONNECTION ===== */
$host   = "localhost";
$user   = "root";
$pass   = "";
$dbname = "new_dawn_db";
$conn   = new mysqli($host, $user, $pass);
$conn->query("CREATE DATABASE IF NOT EXISTS $dbname");
$conn->select_db($dbname);

// Create / upgrade volunteers table
$conn->query("CREATE TABLE IF NOT EXISTS volunteers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100),
    email VARCHAR(100) UNIQUE,
    phone VARCHAR(20),
    skills TEXT,
    amount DECIMAL(12,2) DEFAULT 0.00,
    receipt_path VARCHAR(255),
    reg_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

// Add missing columns to existing tables
$columns = ['receipt_path' => "VARCHAR(255) DEFAULT '' AFTER skills",
            'amount'       => "DECIMAL(12,2) DEFAULT 0.00 AFTER skills"];
foreach ($columns as $col => $def) {
    $chk = $conn->query("SHOW COLUMNS FROM volunteers LIKE '$col'");
    if ($chk->num_rows === 0) {
        $conn->query("ALTER TABLE volunteers ADD COLUMN $col $def");
    }
}

// Ensure UNIQUE on email
$idx = $conn->query("SHOW INDEX FROM volunteers WHERE Key_name = 'email'");
if ($idx->num_rows === 0) {
    $conn->query("ALTER IGNORE TABLE volunteers ADD UNIQUE (email)");
}

/* ===== ROUTING ===== */
$page = isset($_GET['page']) ? $_GET['page'] : 'home';

/* ===========================
   ADMIN SECTION
=========================== */
if ($page === 'admin') {

    // Logout
    if (isset($_GET['logout'])) {
        session_destroy();
        header("Location: index.php?page=admin");
        exit();
    }

    // Login attempt
    $admin_error = "";
    if (isset($_POST['admin_login'])) {
        if ($_POST['password'] === $ADMIN_PASSWORD) {
            $_SESSION['ndac_admin'] = true;
        } else {
            $admin_error = "Invalid password. Please try again.";
        }
    }

    // Not logged in → show login page
    if (empty($_SESSION['ndac_admin'])): ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0">
    <title>Admin Login – All Star</title>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@300;400;500;600;700&family=Playfair+Display:wght@700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        *, *::before, *::after { margin:0; padding:0; box-sizing:border-box; }
        body {
            font-family: 'DM Sans', sans-serif;
            background: #0d2e1c;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1rem;
            position: relative;
            overflow: hidden;
        }
        /* Animated background mesh */
        body::before {
            content: '';
            position: absolute;
            inset: 0;
            background:
                radial-gradient(ellipse 80% 60% at 20% 20%, rgba(0,137,80,0.35) 0%, transparent 60%),
                radial-gradient(ellipse 60% 80% at 80% 80%, rgba(0,107,63,0.25) 0%, transparent 60%);
            animation: meshShift 8s ease-in-out infinite alternate;
        }
        body::after {
            content: '';
            position: absolute;
            inset: 0;
            background-image: url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%23ffffff' fill-opacity='0.03'%3E%3Cpath d='M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E");
        }
        @keyframes meshShift {
            from { transform: scale(1) rotate(0deg); }
            to { transform: scale(1.1) rotate(3deg); }
        }
        .login-card {
            background: rgba(255,255,255,0.97);
            padding: clamp(2rem, 6vw, 3rem);
            border-radius: 24px;
            box-shadow: 0 40px 100px rgba(0,0,0,0.4), 0 0 0 1px rgba(255,255,255,0.1);
            width: 100%;
            max-width: 390px;
            text-align: center;
            position: relative;
            z-index: 1;
            animation: cardIn 0.6s cubic-bezier(0.34, 1.56, 0.64, 1) forwards;
        }
       @keyframes cardIn {
            from { opacity: 0; transform: translateY(40px) scale(0.95); }
            to { opacity: 1; transform: translateY(0) scale(1); }
        }
        .lock-icon {
            width: 64px; height: 64px;
            background: linear-gradient(135deg, #008950, #006b3f);
            border-radius: 18px;
            display: flex; align-items: center; justify-content: center;
            font-size: 1.5rem; color: #fff;
            margin: 0 auto 1rem;
            box-shadow: 0 8px 24px rgba(0,137,80,0.4);
            animation: iconPulse 2s ease-in-out infinite;
        }
        @keyframes iconPulse {
            0%, 100% { box-shadow: 0 8px 24px rgba(0,137,80,0.4); }
            50% { box-shadow: 0 8px 36px rgba(0,137,80,0.65); }
        }
        .login-logo {
            font-family: 'Playfair Display', serif;
            font-size: clamp(1.4rem, 5vw, 1.9rem);
            font-weight: 800;
            color: #0d2e1c;
            letter-spacing: -0.5px;
        }
        .login-sub { color: #888; font-size: 0.82rem; margin-bottom: 2rem; margin-top: 0.3rem; letter-spacing: 0.3px; }
        .input-wrap { position: relative; margin-bottom: 1.2rem; }
        .input-wrap i { position: absolute; left: 1rem; top: 50%; transform: translateY(-50%); color: #aaa; font-size: 0.9rem; }
        .input-wrap input {
            width: 100%; padding: 0.9rem 1rem 0.9rem 2.8rem;
            border: 1.5px solid #e8e8e8; border-radius: 12px;
            font-size: 0.93rem;
            font-family: 'DM Sans', sans-serif;
            background: #fafafa;
            transition: all 0.3s; -webkit-appearance: none;
        }
        .input-wrap input:focus { outline: none; border-color: #008950; background: #fff; box-shadow: 0 0 0 4px rgba(0,137,80,0.08); }
        .btn-login {
            background: linear-gradient(135deg, #008950, #006b3f);
            color: #fff; border: none; width: 100%; padding: 0.95rem;
            border-radius: 12px; cursor: pointer; font-weight: 700;
            font-size: 0.95rem; font-family: 'DM Sans', sans-serif;
            transition: all 0.3s;
            box-shadow: 0 6px 20px rgba(0,137,80,0.35);
            letter-spacing: 0.3px;
        }
        .btn-login:hover { transform: translateY(-2px); box-shadow: 0 10px 28px rgba(0,137,80,0.45); }
        .btn-login:active { transform: translateY(0); }
        .error-msg {
            background: #fff0f0; color: #c0392b; padding: 0.75rem 1rem; border-radius: 10px;
            margin-bottom: 1rem; font-size: 0.84rem;
            text-align: left; display: flex; align-items: center; gap: 0.5rem;
            border: 1px solid rgba(192,57,43,0.15);
            animation: shake 0.4s ease;
        }
       @keyframes shake {
            0%, 100% { transform: translateX(0); }
            25% { transform: translateX(-6px); }
            75% { transform: translateX(6px); }
        }
        .back-link { display: inline-flex; align-items: center; gap: 0.4rem; margin-top: 1.3rem; font-size: 0.82rem; color: #008950; text-decoration: none; font-weight: 500; }
        .back-link:hover { text-decoration: underline; }
    </style>
</head>
<body>
    <div class="login-card">
        <div class="lock-icon"><i class="fas fa-shield-halved"></i></div>
        <div class="login-logo">All Star</div>
        <div class="login-sub">Admin Dashboard &middot; Restricted Access</div>
        <?php if ($admin_error): ?>
            <div class="error-msg"><i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($admin_error); ?></div>
        <?php endif; ?>
        <form method="POST">
            <div class="input-wrap">
                <i class="fas fa-lock"></i>
                <input type="password" name="password" placeholder="Admin Password" required autofocus>
            </div>
            <button type="submit" name="admin_login" class="btn-login">
                <i class="fas fa-right-to-bracket"></i> Access Dashboard
            </button>
        </form>
        <a href="index.php" class="back-link"><i class="fas fa-arrow-left"></i> Back to Website</a>
    </div>
</body>
</html>
<?php exit(); endif;

    /* ===== AUTHENTICATED DASHBOARD ===== */

    // Handle Delete
    if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
        $del_id = intval($_GET['delete']);
        $res = $conn->query("SELECT receipt_path FROM volunteers WHERE id=$del_id");
        if ($res && $row = $res->fetch_assoc()) {
            if (!empty($row['receipt_path']) && file_exists($row['receipt_path'])) {
                unlink($row['receipt_path']);
            }
        }
        $conn->query("DELETE FROM volunteers WHERE id=$del_id");
        $conn->query("SET @counter = 0");
        $conn->query("UPDATE volunteers SET id = (@counter := @counter + 1) ORDER BY reg_date ASC");
        $max_row = $conn->query("SELECT MAX(id) as m FROM volunteers")->fetch_assoc();
        $next = (!empty($max_row['m'])) ? $max_row['m'] + 1 : 1;
        $conn->query("ALTER TABLE volunteers AUTO_INCREMENT = $next");
        header("Location: index.php?page=admin&deleted=1");
        exit();
    }

    $delete_msg = isset($_GET['deleted'])
        ? "<div class='flash success-flash'><i class='fas fa-check-circle'></i> Record deleted successfully.</div>"
        : "";

    $result       = $conn->query("SELECT * FROM volunteers ORDER BY reg_date DESC");
    $total        = $result->num_rows;
    $with_receipt = $conn->query("SELECT COUNT(*) as c FROM volunteers WHERE receipt_path != '' AND receipt_path IS NOT NULL")->fetch_assoc()['c'];
    $today_count  = $conn->query("SELECT COUNT(*) as c FROM volunteers WHERE DATE(reg_date)=CURDATE()")->fetch_assoc()['c'];
    $total_amount = $conn->query("SELECT SUM(amount) as s FROM volunteers")->fetch_assoc()['s'];
    $total_amount = $total_amount ? number_format($total_amount, 2) : '0.00';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0">
    <title>Admin Dashboard – New Dawn</title>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@300;400;500;600;700&family=Playfair+Display:wght@700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #008950; --secondary: #ff6b00; --danger: #dc2626;
            --topbar: #0d2e1c; --bg: #f4f7f5; --card: #ffffff;
            --text: #1a1a1a; --muted: #6b7280; --border: #e5e7eb;
            --shadow: rgba(0,0,0,0.07); --input-bg: #f9f9f9;
        }
        body.dark {
            --bg: #111827; --card: #1f2937; --text: #f9fafb;
            --muted: #9ca3af; --border: #374151; --shadow: rgba(0,0,0,0.45); --input-bg: #2a2a2a;
        }
        *, *::before, *::after { margin:0; padding:0; box-sizing:border-box; }
        html { -webkit-text-size-adjust: 100%; }
        body { font-family: 'DM Sans', sans-serif; background: var(--bg); color: var(--text); transition: background 0.3s, color 0.3s; }
        img { max-width:100%; display:block; }

        .topbar {
            background: var(--topbar); color: #fff;
            padding: 0 clamp(1rem, 4%, 2rem); height: 60px;
            display: flex; align-items: center; justify-content: space-between;
            position: sticky; top: 0; z-index: 100; gap: 0.8rem;
        }
        .topbar-brand {
            font-family: 'Playfair Display', serif;
            font-size: clamp(1rem, 4vw, 1.3rem); font-weight: 800; color: #4ade80; white-space: nowrap; flex-shrink: 0;
        }
        .topbar-brand span { color: #fff; }
        .topbar-right { display: flex; align-items: center; gap: 0.5rem; flex-shrink: 0; }
        .btn-top {
            background: rgba(255,255,255,0.1); color: #fff;
            border: 1px solid rgba(255,255,255,0.2);
            padding: 0.45rem clamp(0.6rem, 2vw, 1rem); border-radius: 8px;
            cursor: pointer; font-size: clamp(0.72rem, 2vw, 0.85rem);
            font-family: 'DM Sans', sans-serif; text-decoration: none;
            display: inline-flex; align-items: center; gap: 0.35rem;
            transition: all 0.2s; white-space: nowrap;
        }
        .btn-top:hover { background: rgba(255,255,255,0.2); transform: translateY(-1px); }
        .dark-toggle-btn {
            background: rgba(255,255,255,0.1); border: 1px solid rgba(255,255,255,0.2);
            color: #fff; width: 34px; height: 34px; border-radius: 50%;
            cursor: pointer; display: flex; align-items: center; justify-content: center;
            font-size: 0.88rem; transition: 0.2s; flex-shrink: 0;
        }
        .dark-toggle-btn:hover { background: rgba(255,255,255,0.25); }

        .container { max-width: 1300px; margin: 0 auto; padding: clamp(1rem, 3vw, 2rem); }

        .stats-row {
            display: grid; grid-template-columns: repeat(4, 1fr);
            gap: clamp(0.8rem, 2vw, 1.5rem); margin-bottom: clamp(1rem, 3vw, 2rem);
        }
        .stat-card {
            background: var(--card); border-radius: 16px;
            padding: clamp(1rem, 3vw, 1.5rem); box-shadow: 0 4px 15px var(--shadow);
            display: flex; align-items: center; gap: clamp(0.6rem, 2vw, 1rem);
            border-left: 4px solid var(--primary); transition: all 0.35s;
            animation: statCardIn 0.5s cubic-bezier(0.34,1.56,0.64,1) both;
        }
        .stat-card:nth-child(1) { animation-delay: 0.05s; }
        .stat-card:nth-child(2) { animation-delay: 0.12s; }
        .stat-card:nth-child(3) { animation-delay: 0.19s; }
        .stat-card:nth-child(4) { animation-delay: 0.26s; }
        @keyframes statCardIn {
            from { opacity: 0; transform: translateY(20px) scale(0.96); }
            to { opacity: 1; transform: translateY(0) scale(1); }
        }
        .stat-card:hover { transform: translateY(-4px); box-shadow: 0 12px 30px var(--shadow); }
        .stat-icon {
            width: clamp(38px, 6vw, 50px); height: clamp(38px, 6vw, 50px);
            background: rgba(0,137,80,0.12); border-radius: 12px;
            display: flex; align-items: center; justify-content: center;
            font-size: clamp(1rem, 3vw, 1.4rem); color: var(--primary); flex-shrink: 0;
            transition: 0.3s;
        }
        .stat-card:hover .stat-icon { transform: scale(1.1) rotate(-5deg); }
        .stat-num { font-size: clamp(1.3rem, 4vw, 2rem); font-weight: 700; color: var(--primary); line-height: 1; font-family: 'Playfair Display', serif; }
        .stat-label { font-size: clamp(0.62rem, 1.8vw, 0.78rem); color: var(--muted); margin-top: 0.15rem; font-weight: 500; }

        .table-card { background: var(--card); border-radius: 18px; box-shadow: 0 4px 20px var(--shadow); overflow: hidden; transition: background 0.3s; animation: fadeUp 0.5s 0.3s both; }
        @keyframes fadeUp { from { opacity:0; transform:translateY(20px); } to { opacity:1; transform:translateY(0); } }
        .table-header {
            padding: clamp(1rem, 3vw, 1.5rem) clamp(1rem, 3vw, 2rem);
            border-bottom: 1px solid var(--border);
            display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 0.8rem;
        }
        .table-header h2 { font-size: clamp(0.95rem, 2.5vw, 1.1rem); font-weight: 700; }
        .search-box {
            border: 1.5px solid var(--border); border-radius: 10px;
            padding: 0.5rem 0.9rem; font-size: clamp(0.78rem, 2vw, 0.88rem);
            background: var(--input-bg); color: var(--text);
            width: clamp(150px, 30vw, 220px); font-family: 'DM Sans', sans-serif;
            transition: all 0.3s; -webkit-appearance: none;
        }
        .search-box:focus { outline: none; border-color: var(--primary); box-shadow: 0 0 0 3px rgba(0,137,80,0.1); }
        .table-scroll { overflow-x: auto; -webkit-overflow-scrolling: touch; }

        table { width: 100%; border-collapse: collapse; min-width: 750px; }
        thead th {
            background: var(--primary); color: #fff;
            padding: clamp(0.7rem, 2vw, 1rem) clamp(0.7rem, 2vw, 1.2rem);
            text-align: left; font-size: clamp(0.68rem, 1.8vw, 0.82rem);
            text-transform: uppercase; letter-spacing: 0.8px; white-space: nowrap; font-weight: 600;
        }
        tbody td {
            padding: clamp(0.7rem, 2vw, 1rem) clamp(0.7rem, 2vw, 1.2rem);
            border-bottom: 1px solid var(--border);
            font-size: clamp(0.78rem, 2vw, 0.88rem); vertical-align: middle;
            transition: background 0.2s;
        }
        tbody tr:last-child td { border-bottom: none; }
        tbody tr { transition: all 0.2s; }
        tbody tr:hover { background: rgba(0,137,80,0.04); transform: scale(1.002); }

        .badge-id { background: rgba(0,137,80,0.1); color: var(--primary); padding: 0.18rem 0.55rem; border-radius: 20px; font-size: 0.75rem; font-weight: 700; white-space: nowrap; }
        .td-name { font-weight: 600; white-space: nowrap; max-width: 150px; overflow: hidden; text-overflow: ellipsis; }
        .td-email { max-width: 160px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .td-skills { max-width: 140px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .amount-badge { background: rgba(0,137,80,0.1); color: var(--primary); font-weight: 700; padding: 0.18rem 0.55rem; border-radius: 20px; font-size: 0.78rem; white-space: nowrap; }
        .no-amount { color: var(--muted); font-size: 0.78rem; }

        .action-btns { display: flex; gap: 0.4rem; flex-wrap: wrap; }
        .btn-view, .btn-delete {
            padding: 0.38rem 0.75rem; border-radius: 8px; border: none; cursor: pointer;
            font-size: clamp(0.7rem, 1.8vw, 0.8rem); font-family: 'DM Sans', sans-serif;
            font-weight: 600; display: inline-flex; align-items: center; gap: 0.28rem;
            text-decoration: none; transition: all 0.2s; white-space: nowrap;
        }
        .btn-view { background: rgba(0,137,80,0.12); color: var(--primary); }
        .btn-view:hover { background: var(--primary); color: #fff; transform: translateY(-2px); }
        .btn-delete { background: rgba(220,38,38,0.1); color: var(--danger); }
        .btn-delete:hover { background: var(--danger); color: #fff; transform: translateY(-2px); }

        .has-receipt { color: var(--primary); font-size: 0.78rem; font-weight: 600; display: flex; align-items: center; gap: 0.3rem; white-space: nowrap; }
        .no-receipt { color: var(--muted); font-size: 0.78rem; }

        .flash { padding: 0.8rem 1.2rem; border-radius: 10px; margin-bottom: 1.2rem; display: flex; align-items: center; gap: 0.5rem; font-size: clamp(0.82rem, 2vw, 0.9rem); animation: fadeIn 0.4s ease; }
        .success-flash { background: #d1fae5; color: #065f46; }
        @keyframes fadeIn { from { opacity:0; transform:translateY(-10px); } to { opacity:1; transform:translateY(0); } }

        .empty-state { text-align: center; padding: 3rem 1rem; color: var(--muted); }
        .empty-state i { font-size: 2.5rem; margin-bottom: 0.8rem; opacity: 0.4; }

        .modal-overlay { display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.65); z-index: 2000; align-items: center; justify-content: center; padding: 1rem; backdrop-filter: blur(4px); }
        .modal-overlay.open { display: flex; }
        .modal {
            background: var(--card); border-radius: 20px;
            padding: clamp(1.5rem, 5vw, 2rem); width: 100%; max-width: 600px;
            position: relative; box-shadow: 0 30px 80px rgba(0,0,0,0.3);
            max-height: 90vh; overflow-y: auto;
            animation: modalIn 0.3s cubic-bezier(0.34,1.56,0.64,1); transition: background 0.3s;
        }
        @keyframes modalIn { from { opacity:0; transform:translateY(30px) scale(0.94); } to { opacity:1; transform:translateY(0) scale(1); } }
        .modal-close {
            position: absolute; top: 1rem; right: 1rem;
            background: var(--border); border: none; width: 32px; height: 32px;
            border-radius: 50%; cursor: pointer; font-size: 0.9rem; color: var(--muted);
            display: flex; align-items: center; justify-content: center; transition: all 0.2s;
        }
        .modal-close:hover { background: var(--danger); color: #fff; transform: rotate(90deg); }
        .modal h3 { color: var(--primary); margin-bottom: 1.2rem; font-size: clamp(1rem, 3vw, 1.2rem); padding-right: 2rem; font-family: 'Playfair Display', serif; }
        .detail-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 1rem; }
        .detail-item { background: var(--input-bg); border-radius: 10px; padding: 0.75rem 1rem; transition: background 0.3s; }
        .detail-item.full { grid-column: 1 / -1; }
        .detail-label { font-size: 0.7rem; color: var(--muted); text-transform: uppercase; font-weight: 600; letter-spacing: 0.8px; margin-bottom: 0.25rem; }
        .detail-value { font-size: clamp(0.82rem, 2.2vw, 0.93rem); word-break: break-word; font-weight: 500; }
        .receipt-section { margin-top: 0.5rem; }
        .receipt-section .detail-label { font-size: 0.7rem; color: var(--muted); text-transform: uppercase; font-weight: 600; letter-spacing: 0.5px; margin-bottom: 0.6rem; }
        .modal-receipt-img { width: 100%; border-radius: 12px; border: 1px solid var(--border); margin-top: 0.4rem; }
        .modal-receipt-pdf { display: inline-flex; align-items: center; gap: 0.5rem; color: var(--secondary); font-weight: 700; text-decoration: none; font-size: 0.9rem; padding: 0.6rem 1rem; background: rgba(255,107,0,0.08); border-radius: 10px; margin-top: 0.4rem; transition: all 0.2s; }
        .modal-receipt-pdf:hover { background: rgba(255,107,0,0.15); }
        .view-full-link { display: inline-block; margin-top: 0.5rem; font-size: 0.78rem; color: var(--primary); }

        .confirm-modal { max-width: 380px; text-align: center; }
        .confirm-modal .danger-icon { font-size: clamp(2rem, 6vw, 3rem); color: var(--danger); margin-bottom: 0.8rem; animation: dangerPulse 1s ease-in-out infinite; }
        @keyframes dangerPulse { 0%,100% { transform:scale(1); } 50% { transform:scale(1.08); } }
        .confirm-modal h3 { color: var(--text); font-family: 'Playfair Display', serif; }
        .confirm-modal p { font-size: clamp(0.82rem, 2vw, 0.9rem); color: var(--muted); margin: 0.8rem 0 1.5rem; line-height: 1.55; }
        .confirm-btns { display: flex; gap: 0.8rem; justify-content: center; flex-wrap: wrap; }
        .btn-cancel { padding: 0.7rem clamp(1rem, 4vw, 1.5rem); border-radius: 10px; border: 1.5px solid var(--border); background: none; color: var(--text); cursor: pointer; font-family: 'DM Sans', sans-serif; font-weight: 600; font-size: 0.9rem; transition: all 0.2s; }
        .btn-cancel:hover { background: var(--border); }
        .btn-confirm-del { padding: 0.7rem clamp(1rem, 4vw, 1.5rem); border-radius: 10px; border: none; background: var(--danger); color: #fff; cursor: pointer; font-family: 'DM Sans', sans-serif; font-weight: 700; font-size: 0.9rem; text-decoration: none; display: inline-flex; align-items: center; gap: 0.4rem; transition: all 0.2s; }
        .btn-confirm-del:hover { background: #b91c1c; transform: translateY(-2px); }

        @media (max-width: 960px) { .stats-row { grid-template-columns: repeat(2, 1fr); } }
        @media (max-width: 600px) { .stats-row { grid-template-columns: 1fr 1fr; } .table-header { flex-direction: column; align-items: flex-start; } .search-box { width: 100%; } .detail-grid { grid-template-columns: 1fr; } }
        @media (max-width: 420px) { .stats-row { grid-template-columns: 1fr; } .btn-top { padding: 0.4rem 0.6rem; } }
        @media (min-width: 601px) { .btn-top span { display: inline; } }
        @media (max-width: 600px) { .btn-top span { display: none; } }
    </style>
</head>
<body>

<div class="topbar">
    <div class="topbar-brand">ALL <span>STAR</span> <span style="font-family:'DM Sans',sans-serif;font-weight:300;font-size:0.8em;opacity:0.6;margin-left:0.3rem;">&middot; Admin</span></div>
    <div class="topbar-right">
        <button class="dark-toggle-btn" id="dark-toggle" title="Toggle Dark Mode">
            <i class="fas fa-moon" id="theme-icon"></i>
        </button>
        <a href="index.php" class="btn-top" target="_blank">
            <i class="fas fa-globe"></i> <span>View Site</span>
        </a>
        <a href="index.php?page=admin&logout" class="btn-top" onclick="return confirm('Log out?')">
            <i class="fas fa-right-from-bracket"></i> <span>Logout</span>
        </a>
    </div>
</div>

<div class="container">
    <?php echo $delete_msg; ?>

    <div class="stats-row">
        <div class="stat-card">
            <div class="stat-icon"><i class="fas fa-users"></i></div>
            <div>
                <div class="stat-num"><?php echo $total; ?></div>
                <div class="stat-label">Total Volunteers</div>
            </div>
        </div>
        <div class="stat-card" style="border-left-color:var(--secondary);">
            <div class="stat-icon" style="background:rgba(255,107,0,0.12);color:var(--secondary);"><i class="fas fa-receipt"></i></div>
            <div>
                <div class="stat-num" style="color:var(--secondary);"><?php echo $with_receipt; ?></div>
                <div class="stat-label">With Receipts</div>
            </div>
        </div>
        <div class="stat-card" style="border-left-color:#6366f1;">
            <div class="stat-icon" style="background:rgba(99,102,241,0.12);color:#6366f1;"><i class="fas fa-calendar-check"></i></div>
            <div>
                <div class="stat-num" style="color:#6366f1;"><?php echo $today_count; ?></div>
                <div class="stat-label">Joined Today</div>
            </div>
        </div>
        <div class="stat-card" style="border-left-color:#f59e0b;">
            <div class="stat-icon" style="background:rgba(245,158,11,0.12);color:#f59e0b;"><i class="fas fa-naira-sign"></i></div>
            <div>
                <div class="stat-num" style="color:#f59e0b;font-size:clamp(1rem,3vw,1.5rem);">&#8358;<?php echo $total_amount; ?></div>
                <div class="stat-label">Total Donations</div>
            </div>
        </div>
    </div>

    <div class="table-card">
        <div class="table-header">
            <h2><i class="fas fa-table" style="color:var(--primary);margin-right:0.5rem;"></i> Volunteer Database</h2>
            <input class="search-box" type="search" id="search-input" placeholder="Search...">
        </div>
        <div class="table-scroll">
            <table id="volunteers-table">
                <thead>
                    <tr>
                        <th>ID</th><th>Name</th><th>Email</th><th>Phone</th><th>Skills</th>
                        <th>Amount (&#8358;)</th><th>Receipt</th><th>Date</th><th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php
                $result->data_seek(0);
                while ($row = $result->fetch_assoc()):
                    $has_receipt = !empty($row['receipt_path']) && file_exists($row['receipt_path']);
                    $is_pdf = $has_receipt && strtolower(pathinfo($row['receipt_path'], PATHINFO_EXTENSION)) === 'pdf';
                    $donated = (!empty($row['amount']) && $row['amount'] > 0);
                ?>
                <tr>
                    <td><span class="badge-id">#<?php echo $row['id']; ?></span></td>
                    <td class="td-name"><?php echo htmlspecialchars($row['name']); ?></td>
                    <td class="td-email"><?php echo htmlspecialchars($row['email']); ?></td>
                    <td style="white-space:nowrap;"><?php echo htmlspecialchars($row['phone'] ?: '—'); ?></td>
                    <td class="td-skills" title="<?php echo htmlspecialchars($row['skills']); ?>"><?php echo htmlspecialchars($row['skills'] ?: '—'); ?></td>
                    <td>
                        <?php if ($donated): ?>
                            <span class="amount-badge">&#8358;<?php echo number_format($row['amount'], 2); ?></span>
                        <?php else: ?>
                            <span class="no-amount">—</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ($has_receipt): ?>
                            <span class="has-receipt"><i class="fas fa-file-check"></i> Yes</span>
                        <?php else: ?>
                            <span class="no-receipt">None</span>
                        <?php endif; ?>
                    </td>
                    <td style="white-space:nowrap;"><?php echo date('M d, Y', strtotime($row['reg_date'])); ?></td>
                    <td>
                        <div class="action-btns">
                            <button class="btn-view"
                                onclick="openViewModal(
                                    '<?php echo addslashes(htmlspecialchars($row['name'])); ?>',
                                    '<?php echo addslashes(htmlspecialchars($row['email'])); ?>',
                                    '<?php echo addslashes(htmlspecialchars($row['phone'] ?: '—')); ?>',
                                    '<?php echo addslashes(htmlspecialchars($row['skills'] ?: '—')); ?>',
                                    '<?php echo addslashes($row['reg_date']); ?>',
                                    '<?php echo $has_receipt ? addslashes($row['receipt_path']) : ''; ?>',
                                    <?php echo $is_pdf ? 'true' : 'false'; ?>,
                                    '<?php echo number_format((float)$row['amount'], 2, '.', ''); ?>'
                                )">
                                <i class="fas fa-eye"></i> View
                            </button>
                            <button class="btn-delete"
                                onclick="confirmDelete(<?php echo $row['id']; ?>, '<?php echo addslashes(htmlspecialchars($row['name'])); ?>')">
                                <i class="fas fa-trash"></i> Delete
                            </button>
                        </div>
                    </td>
                </tr>
                <?php endwhile; ?>
                <?php if ($total === 0): ?>
                <tr><td colspan="9">
                    <div class="empty-state">
                        <i class="fas fa-users-slash"></i>
                        <p>No volunteers registered yet.</p>
                    </div>
                </td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- VIEW MODAL -->
<div class="modal-overlay" id="view-modal">
    <div class="modal">
        <button class="modal-close" onclick="closeModal('view-modal')"><i class="fas fa-xmark"></i></button>
        <h3><i class="fas fa-user-circle" style="margin-right:0.5rem;"></i> Volunteer Details</h3>
        <div class="detail-grid">
            <div class="detail-item"><div class="detail-label">Full Name</div><div class="detail-value" id="m-name"></div></div>
            <div class="detail-item"><div class="detail-label">Registered</div><div class="detail-value" id="m-date"></div></div>
            <div class="detail-item"><div class="detail-label">Email</div><div class="detail-value" id="m-email"></div></div>
            <div class="detail-item"><div class="detail-label">Phone</div><div class="detail-value" id="m-phone"></div></div>
            <div class="detail-item"><div class="detail-label">Donation Amount</div><div class="detail-value" id="m-amount"></div></div>
            <div class="detail-item full"><div class="detail-label">Skills / Message</div><div class="detail-value" id="m-skills" style="white-space:pre-wrap;"></div></div>
        </div>
        <div class="receipt-section">
            <div class="detail-label">Donation Receipt</div>
            <div id="m-receipt-content"></div>
        </div>
    </div>
</div>

<!-- DELETE CONFIRM MODAL -->
<div class="modal-overlay" id="delete-modal">
    <div class="modal confirm-modal">
        <div class="danger-icon"><i class="fas fa-triangle-exclamation"></i></div>
        <h3>Delete Record?</h3>
        <p>You are about to permanently delete <strong id="del-name"></strong>'s record and their uploaded receipt. This action cannot be undone.</p>
        <div class="confirm-btns">
            <button class="btn-cancel" onclick="closeModal('delete-modal')">Cancel</button>
            <a class="btn-confirm-del" id="del-confirm-link" href="#"><i class="fas fa-trash"></i> Yes, Delete</a>
        </div>
    </div>
</div>

<script>
    const darkBtn = document.getElementById('dark-toggle');
    const icon    = document.getElementById('theme-icon');
    function applyTheme(dark) { document.body.classList.toggle('dark', dark); icon.className = dark ? 'fas fa-sun' : 'fas fa-moon'; }
    applyTheme(localStorage.getItem('ndac_admin_theme') === 'dark');
    darkBtn.addEventListener('click', () => {
        const isDark = document.body.classList.contains('dark');
        localStorage.setItem('ndac_admin_theme', isDark ? 'light' : 'dark');
        applyTheme(!isDark);
    });

    document.getElementById('search-input').addEventListener('input', function() {
        const q = this.value.toLowerCase();
        document.querySelectorAll('#volunteers-table tbody tr').forEach(row => {
            row.style.display = row.textContent.toLowerCase().includes(q) ? '' : 'none';
        });
    });

    function openModal(id)  { document.getElementById(id).classList.add('open'); document.body.style.overflow = 'hidden'; }
    function closeModal(id) { document.getElementById(id).classList.remove('open'); document.body.style.overflow = ''; }
    document.querySelectorAll('.modal-overlay').forEach(el => {
        el.addEventListener('click', e => { if (e.target === el) { el.classList.remove('open'); document.body.style.overflow = ''; } });
    });
    document.addEventListener('keydown', e => {
        if (e.key === 'Escape') { document.querySelectorAll('.modal-overlay.open').forEach(m => { m.classList.remove('open'); document.body.style.overflow = ''; }); }
    });

    function openViewModal(name, email, phone, skills, date, receiptPath, isPdf, amount) {
        document.getElementById('m-name').textContent   = name;
        document.getElementById('m-email').textContent  = email;
        document.getElementById('m-phone').textContent  = phone;
        document.getElementById('m-skills').textContent = skills;
        const amountVal = parseFloat(amount);
        document.getElementById('m-amount').textContent = (amountVal > 0) ? '₦' + amountVal.toLocaleString('en-NG', {minimumFractionDigits:2, maximumFractionDigits:2}) : 'No donation recorded';
        try {
            document.getElementById('m-date').textContent = new Date(date).toLocaleString('en-GB', { day:'numeric', month:'long', year:'numeric', hour:'2-digit', minute:'2-digit' });
        } catch(e) { document.getElementById('m-date').textContent = date; }
        const rc = document.getElementById('m-receipt-content');
        if (receiptPath) {
            if (isPdf) {
                rc.innerHTML = `<a class="modal-receipt-pdf" href="${receiptPath}" target="_blank"><i class="fas fa-file-pdf" style="font-size:1.3rem;"></i> View PDF Receipt</a>`;
            } else {
                rc.innerHTML = `<img src="${receiptPath}" alt="Donation Receipt" class="modal-receipt-img"><a href="${receiptPath}" target="_blank" class="view-full-link"><i class="fas fa-expand" style="margin-right:0.3rem;"></i> Open full size</a>`;
            }
        } else {
            rc.innerHTML = `<p style="color:var(--muted);font-size:0.88rem;margin-top:0.4rem;">No receipt was uploaded.</p>`;
        }
        openModal('view-modal');
    }

    function confirmDelete(id, name) {
        document.getElementById('del-name').textContent = name;
        document.getElementById('del-confirm-link').href = `index.php?page=admin&delete=${id}`;
        openModal('delete-modal');
    }
</script>
</body>
</html>
<?php
    exit();
}

/* ===========================
   PUBLIC WEBSITE SECTION
=========================== */

$status_msg = "";

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['volunteer_submit'])) {
    $name   = htmlspecialchars($_POST['name']);
    $email  = filter_var($_POST['email'], FILTER_SANITIZE_EMAIL);
    $phone  = htmlspecialchars($_POST['phone']);
    $skills = htmlspecialchars($_POST['skills']);
    $amount = isset($_POST['amount']) ? floatval($_POST['amount']) : 0.00;
    if ($amount < 0) $amount = 0.00;

    $check = $conn->prepare("SELECT id FROM volunteers WHERE email = ?");
    $check->bind_param("s", $email);
    $check->execute();
    $check->store_result();

    if ($check->num_rows > 0) {
        $status_msg = "<div class='alert error'><i class='fas fa-exclamation-circle'></i> This email is already registered. Each volunteer can only submit once.</div>";
    } else {
        $receipt_path = "";
        if (!empty($_FILES['receipt']['name'])) {
            $upload_dir = "uploads/receipts/";
            if (!is_dir($upload_dir)) mkdir($upload_dir, 0755, true);
            $allowed = ['jpg','jpeg','png','pdf','webp'];
            $ext = strtolower(pathinfo($_FILES['receipt']['name'], PATHINFO_EXTENSION));
            if (in_array($ext, $allowed) && $_FILES['receipt']['size'] < 5000000) {
                $filename = uniqid('receipt_') . '.' . $ext;
                $dest = $upload_dir . $filename;
                if (move_uploaded_file($_FILES['receipt']['tmp_name'], $dest)) {
                    $receipt_path = $dest;
                }
            }
        }

        $stmt = $conn->prepare("INSERT INTO volunteers (name, email, phone, skills, amount, receipt_path) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssssds", $name, $email, $phone, $skills, $amount, $receipt_path);
        if ($stmt->execute()) {
            $status_msg = "<div class='alert success'><i class='fas fa-check-circle'></i> Thank you, $name! Your application has been received.</div>";
        }
        $stmt->close();
    }
    $check->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0">
    <title>ALL STAR</title>
    <!-- Modern type pairing: Cormorant Garamond (display) + DM Sans (body) -->
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,600;0,700;1,400;1,600&family=DM+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* =========================================================
           CSS CUSTOM PROPERTIES
        ========================================================= */
        :root {
            --primary: #008950;
            --primary-dark: #006b3f;
            --secondary: #ff6b00;
            --accent: #c9a84c;        /* gold accent */
            --nav-bg: #ffffff;
            --nav-text: #1a1a1a;
            --text: #1a1a1a;
            --text-muted: #5a5a5a;
            --light: #f8f6f1;         /* warm off-white */
            --card-bg: #ffffff;
            --section-alt: #f0ede6;   /* warm sand */
            --input-bg: #ffffff;
            --input-border: #ddd;
            --shadow: rgba(0,0,0,0.08);
            --footer-bg: #0d2e1c;
            --font-display: 'Cormorant Garamond', Georgia, serif;
            --font-body: 'DM Sans', sans-serif;
        }
        body.dark-mode {
            --light: #0f1a14;
            --nav-bg: #111e16;
            --nav-text: #e8f0eb;
            --text: #e0ebe4;
            --text-muted: #8aaa94;
            --card-bg: #172212;
            --section-alt: #0d1810;
            --input-bg: #1c2e1f;
            --input-border: #2e4a35;
            --shadow: rgba(0,0,0,0.55);
            --footer-bg: #080f09;
        }

        /* =========================================================
           RESET & BASE
        ========================================================= */
        *, *::before, *::after { margin:0; padding:0; box-sizing:border-box; }
        html { scroll-behavior: smooth; -webkit-text-size-adjust: 100%; }
        body {
            font-family: var(--font-body);
            background-color: var(--light);
            color: var(--text);
            line-height: 1.7;
            overflow-x: hidden;
            transition: background 0.4s, color 0.4s;
        }
        img { max-width: 100%; display: block; height: auto; }
        a { transition: all 0.3s; }

        /* =========================================================
           CUSTOM CURSOR DOT
        ========================================================= */
        .cursor-dot {
            width: 8px; height: 8px;
            background: var(--primary);
            border-radius: 50%;
            position: fixed;
            top: 0; left: 0;
            pointer-events: none;
            z-index: 9999;
            transform: translate(-50%, -50%);
            transition: transform 0.05s, opacity 0.3s;
            opacity: 0;
        }
        .cursor-ring {
            width: 32px; height: 32px;
            border: 2px solid rgba(0,137,80,0.5);
            border-radius: 50%;
            position: fixed;
            top: 0; left: 0;
            pointer-events: none;
            z-index: 9998;
            transform: translate(-50%, -50%);
            transition: transform 0.12s cubic-bezier(0.34,1.56,0.64,1), opacity 0.3s;
            opacity: 0;
        }
        @media (hover: hover) {
            .cursor-dot, .cursor-ring { opacity: 1; }
        }

        /* =========================================================
           PAGE LOADER
        ========================================================= */
        #page-loader {
            position: fixed; inset: 0;
            background: #0d2e1c;
            z-index: 10000;
            display: flex; align-items: center; justify-content: center;
            flex-direction: column; gap: 1.2rem;
            transition: opacity 0.6s ease, visibility 0.6s ease;
        }
        #page-loader.loaded { opacity: 0; visibility: hidden; }
        .loader-logo {
            font-family: var(--font-display);
            font-size: 2.2rem; font-weight: 700; color: #fff;
            letter-spacing: 4px;
            animation: loaderPulse 1.2s ease-in-out infinite;
        }
        .loader-bar {
            width: 120px; height: 3px;
            background: rgba(255,255,255,0.15);
            border-radius: 99px; overflow: hidden;
        }
        .loader-bar-inner {
            height: 100%; width: 0;
            background: linear-gradient(90deg, var(--primary), #4ade80);
            border-radius: 99px;
            animation: loaderFill 1.2s ease forwards;
        }
        @keyframes loaderPulse { 0%,100%{opacity:1;} 50%{opacity:0.5;} }
        @keyframes loaderFill { to { width: 100%; } }

        /* =========================================================
           NAVIGATION
        ========================================================= */
        nav {
            background: var(--nav-bg);
            display: flex; align-items: center;
            justify-content: space-between;
            padding: 0 5%;
            height: 72px;
            position: fixed; inset: 0 0 auto 0; z-index: 1000;
            box-shadow: 0 2px 20px var(--shadow);
            transition: background 0.4s, box-shadow 0.4s;
            gap: 1rem;
        }
        nav.scrolled {
            box-shadow: 0 4px 30px rgba(0,0,0,0.12);
            height: 64px;
        }
        .logo {
            font-family: var(--font-display);
            font-size: clamp(1.3rem, 4.5vw, 1.8rem);
            font-weight: 700;
            color: var(--primary);
            text-decoration: none;
            white-space: nowrap;
            flex-shrink: 0;
            letter-spacing: 2px;
            position: relative;
        }
        .logo::after {
            content: '';
            position: absolute; bottom: -3px; left: 0;
            width: 0; height: 2px;
            background: var(--primary);
            transition: width 0.4s ease;
        }
        .logo:hover::after { width: 100%; }

        .nav-center {
            display: flex; list-style: none;
            gap: clamp(0.8rem, 2vw, 2.2rem);
            align-items: center; flex: 1; justify-content: flex-end;
            padding-right: 1rem;
        }
        .nav-center a {
            text-decoration: none; color: var(--nav-text);
            font-weight: 500; font-size: clamp(0.78rem, 1.5vw, 0.9rem);
            white-space: nowrap; letter-spacing: 0.3px;
            position: relative; padding-bottom: 2px;
        }
        .nav-center a::after {
            content: '';
            position: absolute; bottom: -2px; left: 0;
            width: 0; height: 1.5px;
            background: var(--primary);
            transition: width 0.35s ease;
        }
        .nav-center a:hover::after { width: 100%; }
        .nav-center a:hover { color: var(--primary); }
        .nav-admin-btn {
            background: var(--primary);
            color: #fff !important;
            padding: 0.45rem 1.1rem;
            border-radius: 50px;
            font-size: clamp(0.75rem, 1.4vw, 0.86rem) !important;
            display: inline-flex; align-items: center; gap: 0.35rem;
            box-shadow: 0 4px 14px rgba(0,137,80,0.3);
            transition: all 0.3s !important;
        }
        .nav-admin-btn::after { display: none !important; }
        .nav-admin-btn:hover {
            background: var(--primary-dark) !important;
            color: #fff !important;
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(0,137,80,0.4) !important;
        }
        .nav-actions { display: flex; align-items: center; gap: 0.6rem; flex-shrink: 0; }

        .dark-toggle {
            background: none; border: 1.5px solid var(--primary);
            color: var(--primary); width: 38px; height: 38px;
            border-radius: 50%; cursor: pointer; font-size: 0.88rem;
            display: flex; align-items: center; justify-content: center;
            transition: all 0.3s; flex-shrink: 0;
        }
        .dark-toggle:hover { background: var(--primary); color: #fff; transform: rotate(20deg); }

        .hamburger {
            display: none; flex-direction: column; gap: 5px;
            background: none; border: none; cursor: pointer;
            padding: 4px; flex-shrink: 0;
        }
        .hamburger span {
            width: 24px; height: 2.5px;
            background: var(--nav-text); border-radius: 3px;
            display: block; transition: all 0.3s;
            transform-origin: center;
        }
        .hamburger.open span:nth-child(1) { transform: translateY(7.5px) rotate(45deg); }
        .hamburger.open span:nth-child(2) { opacity: 0; transform: scaleX(0); }
        .hamburger.open span:nth-child(3) { transform: translateY(-7.5px) rotate(-45deg); }

        .mobile-drawer {
            display: none; position: fixed; top: 72px; left: 0; width: 100%;
            background: var(--nav-bg); z-index: 999;
            box-shadow: 0 12px 30px var(--shadow);
            transition: background 0.4s; padding: 0.5rem 0;
            border-top: 1px solid rgba(0,137,80,0.1);
        }
        .mobile-drawer.open { display: block; animation: drawerSlide 0.25s ease; }
        @keyframes drawerSlide { from { opacity:0; transform:translateY(-12px); } to { opacity:1; transform:translateY(0); } }
        .mobile-drawer ul { list-style: none; }
        .mobile-drawer li { border-bottom: 1px solid var(--input-border); }
        .mobile-drawer li:last-child { border: none; }
        .mobile-drawer a {
            display: block; padding: 0.95rem 6%;
            color: var(--nav-text); text-decoration: none;
            font-weight: 500; font-size: 0.97rem; letter-spacing: 0.2px;
            transition: all 0.2s;
        }
        .mobile-drawer a:hover { color: var(--primary); background: rgba(0,137,80,0.04); padding-left: 8%; }

        .page-content { padding-top: 72px; }

        /* =========================================================
           HERO
        ========================================================= */
        .hero {
            min-height: 88vh;
            background: linear-gradient(rgba(0,0,0,0.55), rgba(0,0,0,0.55)),
                        url('images/home.jpg') center/cover no-repeat;
            display: flex; align-items: center; justify-content: center;
            text-align: center; color: #fff;
            padding: clamp(3rem, 8vw, 5rem) 6%;
            position: relative; overflow: hidden;
        }
        /* Subtle animated gradient overlay */
        .hero::before {
            content: '';
            position: absolute; inset: 0;
            background: linear-gradient(135deg, rgba(0,137,80,0.18) 0%, transparent 50%, rgba(0,43,25,0.3) 100%);
            animation: heroShimmer 8s ease-in-out infinite alternate;
        }
        @keyframes heroShimmer {
            from { opacity: 0.6; }
            to { opacity: 1; }
        }
        .hero-inner {
            max-width: 800px; width: 100%;
            position: relative; z-index: 1;
        }
        .hero-eyebrow {
            display: inline-flex; align-items: center; gap: 0.6rem;
            background: rgba(255,255,255,0.12);
            border: 1px solid rgba(255,255,255,0.25);
            backdrop-filter: blur(8px);
            padding: 0.4rem 1rem; border-radius: 50px;
            font-size: clamp(0.72rem, 1.8vw, 0.82rem);
            letter-spacing: 2px; text-transform: uppercase; font-weight: 600;
            margin-bottom: 1.4rem;
            animation: heroFadeIn 0.8s 0.2s both;
        }
        .hero-eyebrow .dot { width: 6px; height: 6px; background: #4ade80; border-radius: 50%; animation: dotBlink 1.5s infinite; }
        @keyframes dotBlink { 0%,100%{opacity:1;} 50%{opacity:0.2;} }
        .hero h1 {
            font-family: var(--font-display);
            font-size: clamp(2.2rem, 7vw, 5rem);
            font-weight: 700;
            line-height: 1.1;
            margin-bottom: 1.2rem;
            letter-spacing: -1px;
            animation: heroFadeIn 0.8s 0.4s both;
        }
        .hero h1 em {
            color: #4ade80;
            font-style: italic;
        }
        .hero p {
            font-size: clamp(0.9rem, 2.5vw, 1.1rem);
            opacity: 0.85; margin-bottom: 2.5rem;
            max-width: 540px; margin-left: auto; margin-right: auto;
            font-weight: 300; line-height: 1.8;
            animation: heroFadeIn 0.8s 0.6s both;
        }
        @keyframes heroFadeIn {
            from { opacity:0; transform:translateY(24px); }
            to { opacity:1; transform:translateY(0); }
        }
        .cta-btns {
            display: flex; flex-wrap: wrap; justify-content: center; gap: 0.9rem;
            animation: heroFadeIn 0.8s 0.8s both;
        }
        .btn {
            padding: 0.9rem 2rem;
            font-family: var(--font-body); font-weight: 600;
            font-size: clamp(0.85rem, 2.2vw, 0.95rem);
            border-radius: 50px; text-decoration: none;
            display: inline-flex; align-items: center; justify-content: center; gap: 0.4rem;
            border: none; cursor: pointer; transition: all 0.3s; min-width: 150px;
            letter-spacing: 0.3px;
        }
        .btn-main {
            background: var(--primary); color: #fff;
            box-shadow: 0 6px 24px rgba(0,137,80,0.4);
        }
        .btn-main:hover {
            background: var(--primary-dark);
            transform: translateY(-3px);
            box-shadow: 0 12px 32px rgba(0,137,80,0.5);
        }
        .btn-side {
            border: 2px solid rgba(255,255,255,0.7);
            color: #fff; background: transparent;
            backdrop-filter: blur(4px);
        }
        .btn-side:hover {
            background: rgba(255,255,255,0.15);
            transform: translateY(-3px);
            border-color: #fff;
        }

        /* Scroll indicator */
        .scroll-cue {
            position: absolute; bottom: 2rem; left: 50%; transform: translateX(-50%);
            display: flex; flex-direction: column; align-items: center; gap: 0.4rem;
            color: rgba(255,255,255,0.6); font-size: 0.72rem; letter-spacing: 2px;
            text-transform: uppercase; font-weight: 500;
            animation: heroFadeIn 1s 1.2s both;
        }
        .scroll-cue .arrow { font-size: 1rem; animation: bounce 1.8s ease-in-out infinite; }
        @keyframes bounce { 0%,100%{transform:translateY(0);} 50%{transform:translateY(8px);} }

        /* =========================================================
           SECTIONS
        ========================================================= */
        section { padding: clamp(56px, 9vw, 90px) clamp(5%, 8%, 10%); }
        .section-header { text-align: center; margin-bottom: clamp(2rem, 5vw, 4rem); }
        .section-tag {
            display: inline-block;
            font-size: 0.72rem; letter-spacing: 3px; text-transform: uppercase;
            color: var(--primary); font-weight: 700; margin-bottom: 0.7rem;
            position: relative;
        }
        .section-tag::before, .section-tag::after {
            content: '—'; margin: 0 0.5rem; opacity: 0.5;
        }
        .section-header h2 {
            font-family: var(--font-display);
            font-size: clamp(1.8rem, 5vw, 3rem);
            color: var(--text); font-weight: 700;
            line-height: 1.15; letter-spacing: -0.5px;
        }
        .section-header h2 span { color: var(--primary); }
        .section-header p {
            font-size: clamp(0.88rem, 2.2vw, 1rem);
            color: var(--text-muted); margin-top: 0.7rem;
            max-width: 500px; margin-left: auto; margin-right: auto;
        }

        /* Divider line */
        .section-divider {
            width: 60px; height: 3px;
            background: linear-gradient(90deg, var(--primary), var(--accent));
            border-radius: 99px; margin: 1rem auto 0;
        }

        /* =========================================================
           ABOUT
        ========================================================= */
        .about-flex { display: flex; gap: clamp(1.5rem, 4vw, 5rem); align-items: center; flex-wrap: wrap; }
        .about-text { flex: 1 1 300px; }
        .about-text h2 {
            font-family: var(--font-display);
            font-size: clamp(1.6rem, 4vw, 2.8rem);
            color: var(--primary); margin-bottom: 1.2rem;
            font-weight: 700; line-height: 1.15; letter-spacing: -0.5px;
        }
        .about-text p {
            font-size: clamp(0.88rem, 2vw, 0.97rem);
            color: var(--text-muted); line-height: 1.85;
        }
        .about-img { flex: 1 1 280px; position: relative; }
        .about-img img {
            border-radius: 20px;
            box-shadow: 12px 12px 0 var(--primary);
            transition: transform 0.4s ease, box-shadow 0.4s ease;
        }
        .about-img:hover img {
            transform: translate(-4px, -4px);
            box-shadow: 16px 16px 0 var(--primary);
        }
        /* decorative badge on about image */
        .about-img::after {
            content: '❝';
            position: absolute; top: -16px; right: -10px;
            font-size: 4rem; color: var(--accent); opacity: 0.25;
            font-family: var(--font-display);
            line-height: 1;
        }
        .btn-back {
            display: inline-flex; align-items: center; gap: 0.5rem;
            margin-top: 1.8rem; background: var(--primary); color: #fff;
            padding: 0.8rem 1.6rem; border-radius: 50px; text-decoration: none;
            font-weight: 600; font-size: 0.9rem; letter-spacing: 0.3px;
            box-shadow: 0 6px 20px rgba(0,137,80,0.3);
            transition: all 0.3s;
        }
        .btn-back:hover { background: var(--primary-dark); transform: translateY(-2px); box-shadow: 0 10px 28px rgba(0,137,80,0.4); }

        /* =========================================================
           PROGRAM CARDS
        ========================================================= */
        .project-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(min(280px, 100%), 1fr));
            gap: clamp(1rem, 3vw, 2.2rem);
        }
        .project-card {
            background: var(--card-bg); border-radius: 20px;
            overflow: hidden; box-shadow: 0 8px 30px var(--shadow);
            transition: all 0.4s cubic-bezier(0.34, 1.2, 0.64, 1);
            position: relative;
        }
        .project-card::before {
            content: '';
            position: absolute; inset: 0;
            background: linear-gradient(to bottom, transparent 50%, rgba(0,0,0,0.55) 100%);
            z-index: 1; opacity: 0; transition: opacity 0.4s;
        }
        .project-card:hover { transform: translateY(-10px); box-shadow: 0 24px 50px var(--shadow); }
        .project-card:hover::before { opacity: 1; }
        .project-card img {
            width: 100%; height: clamp(190px, 26vw, 230px);
            object-fit: cover;
            transition: transform 0.5s ease;
        }
        .project-card:hover img { transform: scale(1.06); }
        .project-content {
            padding: clamp(1.2rem, 3vw, 1.8rem);
            position: relative; z-index: 2;
        }
        .project-content h3 {
            font-family: var(--font-display);
            font-size: clamp(1.1rem, 2.8vw, 1.3rem);
            margin-bottom: 0.5rem; font-weight: 700;
            letter-spacing: -0.2px;
        }
        .project-content p { font-size: clamp(0.83rem, 2vw, 0.9rem); color: var(--text-muted); }
        .project-content a {
            color: var(--primary); text-decoration: none;
            font-weight: 700; display: inline-flex; align-items: center; gap: 0.35rem;
            margin-top: 1rem; font-size: 0.9rem;
            transition: all 0.3s;
        }
        .project-content a:hover { gap: 0.6rem; color: var(--primary-dark); }
        .project-content a i { transition: transform 0.3s; }
        .project-content a:hover i { transform: translateX(4px); }

        /* =========================================================
           BANK INFO BOX
        ========================================================= */
        .bank-info-box {
            background: linear-gradient(135deg, #0d2e1c 0%, #006b3f 50%, #008950 100%);
            color: #fff; border-radius: 24px;
            padding: clamp(2rem, 6vw, 3rem) clamp(1.5rem, 7vw, 4rem);
            margin: 2rem auto 0; max-width: 580px; width: 100%;
            text-align: center;
            box-shadow: 0 20px 60px rgba(0,43,25,0.35);
            position: relative; overflow: hidden;
        }
        .bank-info-box::before {
            content: '';
            position: absolute; top: -60px; right: -60px;
            width: 200px; height: 200px;
            background: rgba(255,255,255,0.04);
            border-radius: 50%;
        }
        .bank-info-box::after {
            content: '';
            position: absolute; bottom: -80px; left: -40px;
            width: 250px; height: 250px;
            background: rgba(255,255,255,0.03);
            border-radius: 50%;
        }
        .bank-info-box h3 {
            font-family: var(--font-display);
            font-size: clamp(1.1rem, 3.5vw, 1.5rem);
            margin-bottom: 1.2rem; font-weight: 700;
            letter-spacing: 1px;
            position: relative; z-index: 1;
        }
        .bank-detail {
            display: flex; justify-content: center; align-items: baseline;
            flex-wrap: wrap; gap: 0.3rem 0.8rem; margin: 0.65rem 0;
            position: relative; z-index: 1;
        }
        .bank-detail .label { opacity: 0.68; font-size: clamp(0.75rem, 2vw, 0.85rem); font-weight: 400; }
        .bank-detail .value { font-size: clamp(1rem, 3vw, 1.2rem); font-weight: 700; letter-spacing: 3px; font-family: var(--font-display); }
        .bank-detail .bank-name-val { font-size: clamp(0.9rem, 2.5vw, 1.05rem); font-weight: 700; }
        .bank-divider { border: none; border-top: 1px solid rgba(255,255,255,0.18); margin: 1.2rem 0; position: relative; z-index: 1; }
        .bank-note { font-size: clamp(0.76rem, 2vw, 0.84rem); opacity: 0.7; line-height: 1.6; position: relative; z-index: 1; }

        /* =========================================================
           VOLUNTEER FORM
        ========================================================= */
        .form-container {
            background: var(--card-bg);
            padding: clamp(1.8rem, 6vw, 3.5rem);
            border-radius: 24px;
            box-shadow: 0 16px 60px var(--shadow);
            max-width: 700px; width: 100%; margin: 0 auto;
            transition: background 0.4s;
            border: 1px solid rgba(0,137,80,0.08);
        }
        .form-group { margin-bottom: 1.3rem; }
        .form-group label {
            display: block; font-size: 0.82rem;
            font-weight: 600; margin-bottom: 0.45rem;
            color: var(--text); letter-spacing: 0.2px;
        }
        .form-group input, .form-group textarea {
            width: 100%; padding: 0.9rem 1.1rem;
            border: 1.5px solid var(--input-border);
            border-radius: 12px; background: var(--input-bg);
            color: var(--text); font-family: var(--font-body);
            font-size: clamp(0.85rem, 2.2vw, 0.93rem);
            transition: all 0.3s; -webkit-appearance: none;
        }
        .form-group input:focus, .form-group textarea:focus {
            outline: none; border-color: var(--primary);
            box-shadow: 0 0 0 4px rgba(0,137,80,0.1);
            background: var(--input-bg);
        }
        .form-group textarea { resize: vertical; min-height: 110px; }

        .input-prefix-wrap { position: relative; }
        .input-prefix-wrap .prefix {
            position: absolute; left: 1.1rem; top: 50%;
            transform: translateY(-50%); font-weight: 700;
            color: var(--primary); font-size: 1rem; pointer-events: none;
        }
        .input-prefix-wrap input { padding-left: 2.3rem; }

        .file-upload-area {
            border: 2px dashed var(--input-border);
            border-radius: 14px; padding: clamp(1.2rem, 4vw, 1.8rem) 1rem;
            text-align: center; cursor: pointer;
            transition: all 0.3s; background: var(--input-bg);
        }
        .file-upload-area:hover, .file-upload-area.drag-over {
            border-color: var(--primary);
            background: rgba(0,137,80,0.04);
            transform: scale(1.01);
        }
        .file-upload-area i { font-size: clamp(1.6rem, 5vw, 2.2rem); color: var(--primary); margin-bottom: 0.5rem; }
        .file-upload-area p { font-size: clamp(0.8rem, 2vw, 0.9rem); color: var(--text-muted); }
        .file-upload-area input[type="file"] { display: none; }
        #file-name-display { font-size: 0.8rem; color: var(--primary); margin-top: 0.5rem; font-weight: 600; word-break: break-all; }

        .submit-btn {
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
            color: #fff; border: none; padding: 1rem 2rem; width: 100%;
            border-radius: 12px; cursor: pointer; font-weight: 700;
            font-size: clamp(0.9rem, 2.5vw, 1rem); font-family: var(--font-body);
            transition: all 0.3s; margin-top: 0.5rem; letter-spacing: 0.3px;
            box-shadow: 0 6px 20px rgba(0,137,80,0.3);
        }
        .submit-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 12px 30px rgba(0,137,80,0.45);
        }
        .submit-btn:active { transform: translateY(0); }

        .alert {
            padding: 1rem 1.2rem; border-radius: 12px; margin-bottom: 1.5rem;
            display: flex; align-items: flex-start; gap: 0.6rem;
            font-size: clamp(0.83rem, 2.2vw, 0.92rem); line-height: 1.6;
            animation: alertIn 0.4s cubic-bezier(0.34,1.56,0.64,1);
        }
        @keyframes alertIn { from { opacity:0; transform:translateY(-12px) scale(0.97); } to { opacity:1; transform:translateY(0) scale(1); } }
        .success { background: #d4edda; color: #0a5222; border: 1px solid rgba(10,82,34,0.15); }
        .error   { background: #fde8e8; color: #7a1111; border: 1px solid rgba(122,17,17,0.15); }

        /* =========================================================
           SCROLL REVEAL (JS-driven)
        ========================================================= */
        .reveal {
            opacity: 0; transform: translateY(36px);
            transition: opacity 0.7s ease, transform 0.7s cubic-bezier(0.34,1.2,0.64,1);
        }
        .reveal.visible { opacity: 1; transform: translateY(0); }
        .reveal-left { opacity:0; transform:translateX(-40px); transition: opacity 0.7s ease, transform 0.7s cubic-bezier(0.34,1.2,0.64,1); }
        .reveal-left.visible { opacity:1; transform:translateX(0); }
        .reveal-right { opacity:0; transform:translateX(40px); transition: opacity 0.7s ease, transform 0.7s cubic-bezier(0.34,1.2,0.64,1); }
        .reveal-right.visible { opacity:1; transform:translateX(0); }
        .delay-1 { transition-delay: 0.1s; }
        .delay-2 { transition-delay: 0.2s; }
        .delay-3 { transition-delay: 0.3s; }

        /* =========================================================
           FOOTER
        ========================================================= */
        footer {
            background: var(--footer-bg); color: #fff;
            padding: clamp(3rem, 8vw, 5rem) 6% 2rem;
            transition: background 0.4s;
            position: relative; overflow: hidden;
        }
        footer::before {
            content: 'ALL STAR';
            position: absolute; bottom: -20px; left: 50%; transform: translateX(-50%);
            font-family: var(--font-display);
            font-size: clamp(5rem, 18vw, 14rem);
            font-weight: 700; color: rgba(255,255,255,0.03);
            white-space: nowrap; letter-spacing: 8px;
            pointer-events: none;
        }
        .footer-inner { max-width: 600px; margin: 0 auto; text-align: center; position: relative; z-index: 1; }
        .footer-logo {
            font-family: var(--font-display);
            font-size: clamp(1.4rem, 5vw, 2rem);
            font-weight: 700; color: #fff; letter-spacing: 3px;
            margin-bottom: 0.5rem;
        }
        .footer-tagline { font-size: 0.82rem; color: rgba(255,255,255,0.45); margin-bottom: 2rem; letter-spacing: 0.5px; }
        .social-links {
            display: flex; justify-content: center; flex-wrap: wrap;
            gap: clamp(0.8rem, 3vw, 1.4rem); margin-bottom: 2rem;
        }
        .social-links a {
            width: 44px; height: 44px;
            background: rgba(255,255,255,0.07);
            border: 1px solid rgba(255,255,255,0.12);
            border-radius: 50%; color: #fff;
            display: flex; align-items: center; justify-content: center;
            font-size: 1rem; transition: all 0.3s;
        }
        .social-links a:hover {
            background: var(--primary);
            border-color: var(--primary);
            transform: translateY(-5px);
            box-shadow: 0 8px 20px rgba(0,137,80,0.4);
        }
        .footer-copy { font-size: clamp(0.72rem, 2vw, 0.82rem); color: rgba(255,255,255,0.4); line-height: 1.7; }
        .footer-divider { border: none; border-top: 1px solid rgba(255,255,255,0.1); margin: 1.5rem 0; }

        /* =========================================================
           RESPONSIVE
        ========================================================= */
        @media (max-width: 820px) { .nav-center { display: none; } .hamburger { display: flex; } }
        @media (max-width: 640px) {
            .hero { min-height: 80vh; }
            .cta-btns { flex-direction: column; align-items: center; }
            .cta-btns .btn { width: min(85%, 300px); }
            .about-flex { flex-direction: column; }
            .about-img { width: 100%; }
        }
        @media (max-width: 480px) {
            nav { padding: 0 4%; }
            section { padding: 48px 4%; }
            .project-grid { grid-template-columns: 1fr; }
            .project-card img { height: 195px; }
            .bank-info-box { border-radius: 16px; }
            .form-container { border-radius: 16px; padding: 1.5rem; }
        }
        @media (max-width: 360px) {
            .logo { font-size: 1.1rem; }
            .dark-toggle { width: 32px; height: 32px; font-size: 0.8rem; }
        }

        /* =========================================================
           PROGRESS BAR (reading progress)
        ========================================================= */
        #progress-bar {
            position: fixed; top: 0; left: 0; height: 3px;
            background: linear-gradient(90deg, var(--primary), #4ade80, var(--accent));
            z-index: 2000; width: 0%; transition: width 0.1s linear;
            border-radius: 0 3px 3px 0;
        }
    </style>
</head>
<body>

<!-- PAGE LOADER -->
<div id="page-loader">
    <div class="loader-logo">ALL STAR</div>
    <div class="loader-bar"><div class="loader-bar-inner"></div></div>
</div>

<!-- READING PROGRESS BAR -->
<div id="progress-bar"></div>

<!-- CUSTOM CURSOR -->
<div class="cursor-dot" id="cursor-dot"></div>
<div class="cursor-ring" id="cursor-ring"></div>

<nav id="main-nav">
    <a href="index.php" class="logo">ALL STAR FOUNDATION</a>
    <ul class="nav-center" id="desktop-nav">
        <li><a href="index.php">Home</a></li>
        <li><a href="index.php?page=scholarship">Scholarship</a></li>
        <li><a href="index.php?page=mentorship">Mentorship</a></li>
        <li><a href="index.php?page=equality">Gender Equality</a></li>
        <li><a href="index.php?page=admin" class="nav-admin-btn"><i class="fas fa-shield-halved"></i> Admin</a></li>
    </ul>
    <div class="nav-actions">
        <button class="dark-toggle" id="dark-toggle-btn" aria-label="Toggle dark mode">
            <i class="fas fa-moon" id="theme-icon"></i>
        </button>
        <button class="hamburger" id="hamburger-btn" aria-label="Open menu" aria-expanded="false">
            <span></span><span></span><span></span>
        </button>
    </div>
</nav>

<div class="mobile-drawer" id="mobile-drawer" role="navigation" aria-label="Mobile menu">
    <ul>
        <li><a href="index.php">Home</a></li>
        <li><a href="index.php?page=scholarship">Scholarship</a></li>
        <li><a href="index.php?page=mentorship">Mentorship</a></li>
        <li><a href="index.php?page=equality">Gender Equality</a></li>
        <li><a href="index.php?page=admin" style="color:var(--primary);"><i class="fas fa-shield-halved" style="margin-right:0.4rem;"></i> Admin</a></li>
    </ul>
</div>

<div class="page-content">

<?php if ($page == 'home'): ?>

    <!-- HERO -->
    <header class="hero">
        <div class="hero-inner">
            <div class="hero-eyebrow">
                <span class="dot"></span>
                Non-Governmental Organization
            </div>
            <h1>Giving Every Child<br><em>a Brighter Future</em></h1>
            <p>Empowering the next generation through education, mentorship, and community-driven development.</p>
            <div class="cta-btns">
                <a href="#volunteer" class="btn btn-main"><i class="fas fa-hands-helping"></i> Join the Cause</a>
                <a href="#about" class="btn btn-side"><i class="fas fa-play-circle"></i> Our Story</a>
            </div>
        </div>
        <div class="scroll-cue">
            <span>Scroll</span>
            <i class="fas fa-chevron-down arrow"></i>
        </div>
    </header>

    <!-- MISSION / ABOUT -->
    <section id="about">
        <div class="about-flex">
            <div class="about-text reveal-left">
                <h2>About Us</h2>
                <p>We are a non-governmental organization dedicated to making a meaningful impact in communities through compassion, service, and sustainable development initiatives. Our focus is on helping individuals and families facing poverty, unemployment, lack of education, and limited access to basic needs.</p>
                <br>
                <p>Through partnerships, volunteer efforts, and community-driven programs, we work to empower people with the resources, skills, and support they need to live healthier, stronger, and more independent lives. We believe that every person deserves dignity, opportunity, and a chance to succeed.</p>
            </div>
        </div>
    </section>

    <!-- DONATE -->
    <section id="donate" style="background:var(--section-alt);">
        <div class="section-header reveal">
            <div class="section-tag">Give</div>
            <h2>Support Our <span>Cause</span></h2>
            <p>Make a donation via bank transfer and upload your receipt when registering.</p>
            <div class="section-divider"></div>
        </div>
        <div class="bank-info-box reveal">
            <h3><i class="fas fa-hand-holding-heart" style="margin-right:0.6rem;"></i> Donation Account</h3>
            <hr class="bank-divider">
            <div class="bank-detail"><span class="label">Bank Name:</span><span class="bank-name-val">First Bank</span></div>
            <div class="bank-detail"><span class="label">Account Number:</span><span class="value">XXXXXXXXXXX</span></div>
            <div class="bank-detail"><span class="label">Account Name:</span><span class="bank-name-val">ALL STAR FOUNDATION</span></div>
            <hr class="bank-divider">
            <p class="bank-note">After payment, upload your receipt and enter the donated amount in the volunteer form below.</p>
        </div>
    </section>

    <!-- PROGRAMS -->
    <section style="background:var(--section-alt); padding-top:0;">
        <div class="section-header reveal" style="padding-top:clamp(56px,9vw,90px);">
            <div class="section-tag">Programs</div>
            <h2>What We <span>Offer</span></h2>
            <div class="section-divider"></div>
        </div>
        <div class="project-grid">
            <div class="project-card reveal delay-1">
                <img src="images/education.jpg" alt="Scholarships" loading="lazy">
                <div class="project-content">
                    <h3>Scholarships</h3>
                    <p>Providing financial aid to underprivileged children and youth.</p>
                    <a href="index.php?page=scholarship">Learn More <i class="fas fa-arrow-right"></i></a>
                </div>
            </div>
            <div class="project-card reveal delay-2">
                <img src="images/donation ngo.jpg" alt="Mentorship" loading="lazy">
                <div class="project-content">
                    <h3>Mentorship</h3>
                    <p>Guiding children and adults through life skills workshops.</p>
                    <a href="index.php?page=mentorship">Learn More <i class="fas fa-arrow-right"></i></a>
                </div>
            </div>
            <div class="project-card reveal delay-3">
                <img src="images/equality.jpg" alt="Gender Equality" loading="lazy">
                <div class="project-content">
                    <h3>Gender Equality</h3>
                    <p>Advocating for inclusive, equitable environments for all.</p>
                    <a href="index.php?page=equality">Learn More <i class="fas fa-arrow-right"></i></a>
                </div>
            </div>
        </div>
    </section>

<?php elseif ($page == 'scholarship'): ?>
    <section>
        <div class="section-header reveal">
            <div class="section-tag">Education</div>
            <h2>Our Scholarship <span>Program</span></h2>
            <div class="section-divider"></div>
        </div>
        <div class="about-flex">
            <div class="about-text reveal-left">
                <p>Our Scholarship Program is dedicated to providing educational opportunities to talented and hardworking individuals who face financial difficulties. We believe that education is one of the most powerful tools for breaking the cycle of poverty and creating a brighter future for individuals, families, and communities.</p><br>
                <p>Many young people have dreams of becoming doctors, lawyers, engineers, teachers, entrepreneurs, and leaders, but lack the financial support needed to continue their education. Through our scholarship initiative, we aim to remove those barriers by offering assistance for tuition fees, learning materials, examination registrations, school uniforms, technology resources, and other educational needs.</p><br>
                <p>Our scholarship program is designed not only to support academic excellence but also to encourage personal growth, leadership, creativity, and community service. We seek to empower students who show determination, passion, and the willingness to make a positive difference in society.</p><br>
                <p>The program supports students at different educational levels, including primary school, secondary school, vocational training, and higher education institutions. We also provide special support for students from underserved communities, orphans, persons with disabilities, and individuals affected by social or economic hardship.</p>
                <a href="index.php" class="btn-back"><i class="fas fa-arrow-left"></i> Back to Home</a>
            </div>
            <div class="about-img reveal-right">
                <img src="images/my donation.jpg" alt="Scholarship" >
            </div>
        </div>
    </section>

<?php elseif ($page == 'mentorship'): ?>
    <section>
        <div class="section-header reveal">
            <div class="section-tag">Guidance</div>
            <h2>Mentorship &amp; <span>Growth</span></h2>
            <div class="section-divider"></div>
        </div>
        <div class="about-flex">
            <div class="about-text reveal-left">
                <p>Our Mentorship Program is focused on guiding, inspiring, and empowering individuals to discover their potential and achieve personal and professional success. We understand that many young people and aspiring professionals need direction, encouragement, and access to experienced mentors who can help them navigate life's challenges and opportunities.</p><br>
                <p>The mentorship initiative connects participants with skilled professionals, community leaders, educators, entrepreneurs, and volunteers who are passionate about sharing knowledge, experience, and practical guidance. Through one-on-one mentoring sessions, workshops, career talks, and leadership training, mentees gain valuable insights that help them grow academically, emotionally, and professionally.</p><br>
                <p>Our program emphasizes character development, confidence building, communication skills, career planning, leadership, entrepreneurship, and personal responsibility. We aim to create a supportive environment where individuals feel encouraged to ask questions, learn new skills, and build meaningful relationships.</p>
                <a href="index.php" class="btn-back"><i class="fas fa-arrow-left"></i> Back to Home</a>
            </div>
            <div class="about-img reveal-right">
                <img src="images/empowerment.jpg" alt="Mentorship" >
            </div>
        </div>
    </section>

<?php elseif ($page == 'equality'): ?>
    <section>
        <div class="section-header reveal">
            <div class="section-tag">Inclusion</div>
            <h2>Gender <span>Equality</span></h2>
            <div class="section-divider"></div>
        </div>
        <div class="about-flex">
            <div class="about-text reveal-left">
                <p>We are committed to promoting equality, inclusion, fairness, and respect for every individual regardless of gender, age, ethnicity, religion, disability, social background, or economic status. We believe that every person deserves equal opportunities, equal treatment, and the freedom to reach their full potential.</p><br>
                <p>Our organization works to address discrimination, inequality, social exclusion, and barriers that prevent people from accessing education, healthcare, employment opportunities, and community participation. We actively promote programs and initiatives that encourage unity, diversity, empowerment, and social justice.</p><br>
                <p>We recognize that many individuals and communities face challenges due to poverty, gender inequality, disability, lack of access to resources, and societal limitations. Through advocacy, awareness campaigns, educational programs, and community support services, we aim to create a society where everyone feels valued, respected, and included.</p>
                <a href="index.php" class="btn-back"><i class="fas fa-arrow-left"></i> Back to Home</a>
            </div>
            <div class="about-img reveal-right">
                <img src="images/another.jpg" alt="Equality" loading= "lazy" >
            </div>
        </div>
    </section>
<?php endif; ?>

<!-- VOLUNTEER FORM (home only) -->
<?php if ($page == 'home'): ?>
<section id="volunteer">
    <div class="section-header reveal">
        <div class="section-tag">Get Involved</div>
        <h2>Become a <span>Volunteer</span></h2>
        <p>Join our community and help us make a difference.</p>
        <div class="section-divider"></div>
    </div>
    <?php echo $status_msg; ?>
    <div class="form-container reveal">
        <form method="POST" enctype="multipart/form-data">
            <div class="form-group">
                <label>Full Name</label>
                <input type="text" name="name" placeholder="e.g. Chukwuemeka Obi" required autocomplete="name">
            </div>
            <div class="form-group">
                <label>Email Address</label>
                <input type="email" name="email" placeholder="e.g. you@email.com" required autocomplete="email">
            </div>
            <div class="form-group">
                <label>Phone Number <span style="opacity:0.5;font-weight:400;">(required)</span></label>
                <input type="tel" name="phone" placeholder="e.g. 08012345678" required autocomplete="tel">
            </div>
            <div class="form-group">
                <label>Your Skills / Message</label>
                <textarea name="skills" placeholder="Tell us about your skills or why you want to volunteer..."></textarea>
            </div>
            <div class="form-group">
                <label>Donation Amount <span style="opacity:0.5;font-weight:400;">(optional — enter 0 if not donating)</span></label>
                <div class="input-prefix-wrap">
                    <span class="prefix">&#8358;</span>
                    <input type="number" name="amount" min="0" step="0.01" placeholder="0.00" autocomplete="off">
                </div>
            </div>
            <div class="form-group">
                <label>Upload Donation Receipt <span style="opacity:0.5;font-weight:400;">(optional &middot; JPG, PNG, PDF &middot; max 5MB)</span></label>
                <div class="file-upload-area" id="upload-area">
                    <i class="fas fa-cloud-upload-alt"></i>
                    <p>Tap to choose or drag &amp; drop your receipt</p>
                    <input type="file" id="receipt-file" name="receipt" accept=".jpg,.jpeg,.png,.pdf,.webp">
                    <div id="file-name-display"></div>
                </div>
            </div>
            <button type="submit" name="volunteer_submit" class="submit-btn">
                <i class="fas fa-paper-plane" style="margin-right:0.5rem;"></i> Submit Application
            </button>
        </form>
    </div>
</section>
<?php endif; ?>

</div><!-- /page-content -->

<footer>
    <div class="footer-inner">
        <div class="footer-logo">ALL STAR</div>
        <p class="footer-tagline">giving every child a brighter future</p>
        <div class="social-links">
            <a href="https://www.facebook.com/profile.php?id=61585769046636" target="_blank" rel="noopener" aria-label="Facebook"><i class="fab fa-facebook-f"></i></a>
            <a href="https://www.instagram.com/ugwubugaty?igsh=MWQxdnA0OXB6MXZzMA==" target="_blank" rel="noopener" aria-label="Instagram"><i class="fab fa-instagram"></i></a>
            <a href="https://x.com/ebuka9861839258" target="_blank" rel="noopener" aria-label="Twitter"><i class="fab fa-x-twitter"></i></a>
            <a href="https://www.linkedin.com/in/ugwu-kyrian-242756345?utm_source=share_via&utm_content=profile&utm_medium=member_android" target="_blank" rel="noopener" aria-label="LinkedIn"><i class="fab fa-linkedin-in"></i></a>
            <a href="https://wa.me/2348027558472" target="_blank" rel="noopener" aria-label="WhatsApp"><i class="fab fa-whatsapp"></i></a>
            <a href="https://youtube.com/@ugwukyrian8771?si=KEkK9fTlN9BaOAzQ" target="_blank" rel="noopener" aria-label="YouTube"><i class="fab fa-youtube"></i></a>
        </div>
        <hr class="footer-divider">
        <p class="footer-copy">&copy;2026 Giving Every Child a bright future. All Rights Reserved.</p>
    </div>
</footer>

<script>
/* =========================================================
   PAGE LOADER
========================================================= */
window.addEventListener('load', () => {
    setTimeout(() => {
        document.getElementById('page-loader').classList.add('loaded');
    }, 900);
});

/* =========================================================
   CUSTOM CURSOR
========================================================= */
const cursorDot  = document.getElementById('cursor-dot');
const cursorRing = document.getElementById('cursor-ring');
let ringX = 0, ringY = 0, dotX = 0, dotY = 0;

document.addEventListener('mousemove', e => {
    dotX = e.clientX; dotY = e.clientY;
    cursorDot.style.left = dotX + 'px';
    cursorDot.style.top  = dotY + 'px';
});
function animateRing() {
    ringX += (dotX - ringX) * 0.18;
    ringY += (dotY - ringY) * 0.18;
    cursorRing.style.left = ringX + 'px';
    cursorRing.style.top  = ringY + 'px';
    requestAnimationFrame(animateRing);
}
animateRing();

document.querySelectorAll('a, button, .project-card, .file-upload-area').forEach(el => {
    el.addEventListener('mouseenter', () => cursorRing.style.transform = 'translate(-50%,-50%) scale(1.8)');
    el.addEventListener('mouseleave', () => cursorRing.style.transform = 'translate(-50%,-50%) scale(1)');
});

/* =========================================================
   NAV SCROLL EFFECT
========================================================= */
const mainNav = document.getElementById('main-nav');
window.addEventListener('scroll', () => {
    mainNav.classList.toggle('scrolled', window.scrollY > 60);
    // Progress bar
    const scrollTop    = document.documentElement.scrollTop;
    const scrollHeight = document.documentElement.scrollHeight - document.documentElement.clientHeight;
    const progress     = (scrollTop / scrollHeight) * 100;
    document.getElementById('progress-bar').style.width = progress + '%';
}, { passive: true });

/* =========================================================
   HAMBURGER
========================================================= */
const hamburgerBtn = document.getElementById('hamburger-btn');
const mobileDrawer = document.getElementById('mobile-drawer');
hamburgerBtn.addEventListener('click', () => {
    const open = mobileDrawer.classList.toggle('open');
    hamburgerBtn.classList.toggle('open', open);
    hamburgerBtn.setAttribute('aria-expanded', open);
});
mobileDrawer.querySelectorAll('a').forEach(link => {
    link.addEventListener('click', () => {
        mobileDrawer.classList.remove('open');
        hamburgerBtn.classList.remove('open');
        hamburgerBtn.setAttribute('aria-expanded', 'false');
    });
});
document.addEventListener('click', e => {
    if (!hamburgerBtn.contains(e.target) && !mobileDrawer.contains(e.target)) {
        mobileDrawer.classList.remove('open');
        hamburgerBtn.classList.remove('open');
        hamburgerBtn.setAttribute('aria-expanded', 'false');
    }
});

/* =========================================================
   DARK MODE
========================================================= */
const darkBtn   = document.getElementById('dark-toggle-btn');
const themeIcon = document.getElementById('theme-icon');
function applyTheme(dark) {
    document.body.classList.toggle('dark-mode', dark);
    themeIcon.className = dark ? 'fas fa-sun' : 'fas fa-moon';
}
applyTheme(localStorage.getItem('ndac_theme') === 'dark');
darkBtn.addEventListener('click', () => {
    const isDark = document.body.classList.contains('dark-mode');
    localStorage.setItem('ndac_theme', isDark ? 'light' : 'dark');
    applyTheme(!isDark);
});

/* =========================================================
   SCROLL REVEAL (Intersection Observer)
========================================================= */
const revealEls = document.querySelectorAll('.reveal, .reveal-left, .reveal-right');
const observer  = new IntersectionObserver((entries) => {
    entries.forEach(entry => {
        if (entry.isIntersecting) {
            entry.target.classList.add('visible');
            observer.unobserve(entry.target);
        }
    });
}, { threshold: 0.12, rootMargin: '0px 0px -40px 0px' });
revealEls.forEach(el => observer.observe(el));

/* =========================================================
   FILE UPLOAD
========================================================= */
const uploadArea  = document.getElementById('upload-area');
const fileInput   = document.getElementById('receipt-file');
const fileDisplay = document.getElementById('file-name-display');
if (uploadArea && fileInput) {
    uploadArea.addEventListener('click', () => fileInput.click());
    fileInput.addEventListener('change', () => { fileDisplay.textContent = fileInput.files[0]?.name || ''; });
    uploadArea.addEventListener('dragover', e => { e.preventDefault(); uploadArea.classList.add('drag-over'); });
    uploadArea.addEventListener('dragleave', () => uploadArea.classList.remove('drag-over'));
    uploadArea.addEventListener('drop', e => {
        e.preventDefault(); uploadArea.classList.remove('drag-over');
        const dt = e.dataTransfer;
        if (dt.files.length) { fileInput.files = dt.files; fileDisplay.textContent = dt.files[0].name; }
    });
}

/* =========================================================
   SMOOTH ANCHOR SCROLL (compensate for fixed nav)
========================================================= */
document.querySelectorAll('a[href^="#"]').forEach(anchor => {
    anchor.addEventListener('click', function(e) {
        const target = document.querySelector(this.getAttribute('href'));
        if (target) {
            e.preventDefault();
            const offset = 80;
            const top = target.getBoundingClientRect().top + window.scrollY - offset;
            window.scrollTo({ top, behavior: 'smooth' });
        }
    });
});
</script>
</body>
</html>