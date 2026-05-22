<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>TELEGRAM GAME SHOP - ADMIN PORTAL</title>
    
    <!-- Premium Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Outfit:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    
    <!-- FontAwesome for Premium Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <!-- Premium Vanilla CSS Styling -->
    <style>
        :root {
            --bg-base: #0b0c16;
            --bg-surface: rgba(20, 22, 41, 0.7);
            --bg-surface-hover: rgba(29, 31, 56, 0.85);
            --border-glow: rgba(123, 97, 255, 0.2);
            --border-glow-active: rgba(123, 97, 255, 0.45);
            
            --primary: #7b61ff;
            --primary-glow: rgba(123, 97, 255, 0.5);
            --secondary: #00f0ff;
            --secondary-glow: rgba(0, 240, 255, 0.4);
            
            --text-main: #f3f4f6;
            --text-muted: #9ca3af;
            
            --success: #059669;
            --success-glow: rgba(5, 150, 105, 0.3);
            --danger: #dc2626;
            --danger-glow: rgba(220, 38, 38, 0.3);
            --warning: #d97706;
            
            --transition-smooth: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            --font-display: 'Outfit', sans-serif;
            --font-body: 'Inter', sans-serif;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            background-color: var(--bg-base);
            color: var(--text-main);
            font-family: var(--font-body);
            min-height: 100vh;
            overflow-x: hidden;
            background-image: 
                radial-gradient(circle at 10% 20%, rgba(123, 97, 255, 0.15) 0%, transparent 40%),
                radial-gradient(circle at 90% 80%, rgba(0, 240, 255, 0.12) 0%, transparent 40%);
            background-attachment: fixed;
        }

        /* Container Layout */
        .wrapper {
            max-width: 1440px;
            margin: 0 auto;
            padding: 2rem;
        }

        /* Glowing Header */
        header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2.5rem;
            background: var(--bg-surface);
            border: 1px solid var(--border-glow);
            padding: 1.5rem 2rem;
            border-radius: 16px;
            backdrop-filter: blur(12px);
            box-shadow: 0 8px 32px 0 rgba(0, 0, 0, 0.37);
        }

        .logo-section h1 {
            font-family: var(--font-display);
            font-size: 1.8rem;
            font-weight: 800;
            letter-spacing: 1px;
            background: linear-gradient(135deg, var(--text-main) 30%, var(--primary) 70%, var(--secondary) 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .logo-section h1 i {
            color: var(--secondary);
            filter: drop-shadow(0 0 8px var(--secondary-glow));
        }

        .system-status {
            display: flex;
            align-items: center;
            gap: 1.5rem;
        }

        .pulse-indicator {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 0.85rem;
            font-weight: 600;
            color: var(--secondary);
            background: rgba(0, 240, 255, 0.1);
            padding: 0.4rem 0.8rem;
            border-radius: 50px;
            border: 1px solid rgba(0, 240, 255, 0.2);
        }

        .pulse-dot {
            width: 8px;
            height: 8px;
            background-color: var(--secondary);
            border-radius: 50%;
            animation: pulse-animation 1.5s infinite;
        }

        @keyframes pulse-animation {
            0% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(0, 240, 255, 0.7); }
            70% { transform: scale(1); box-shadow: 0 0 0 8px rgba(0, 240, 255, 0); }
            100% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(0, 240, 255, 0); }
        }

        /* Analytics Stats Grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2.5rem;
        }

        .stat-card {
            background: var(--bg-surface);
            border: 1px solid var(--border-glow);
            border-radius: 16px;
            padding: 1.5rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            backdrop-filter: blur(12px);
            transition: var(--transition-smooth);
            position: relative;
            overflow: hidden;
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 4px;
            background: linear-gradient(90deg, var(--primary), var(--secondary));
            opacity: 0;
            transition: var(--transition-smooth);
        }

        .stat-card:hover {
            transform: translateY(-5px);
            border-color: var(--border-glow-active);
            box-shadow: 0 12px 24px -10px var(--primary-glow);
        }

        .stat-card:hover::before {
            opacity: 1;
        }

        .stat-info h3 {
            font-size: 0.9rem;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 0.5rem;
            font-weight: 500;
        }

        .stat-info p {
            font-family: var(--font-display);
            font-size: 1.8rem;
            font-weight: 700;
            color: var(--text-main);
        }

        .stat-icon {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.4rem;
            background: rgba(123, 97, 255, 0.1);
            color: var(--primary);
            border: 1px solid rgba(123, 97, 255, 0.2);
            transition: var(--transition-smooth);
        }

        .stat-card:hover .stat-icon {
            background: var(--primary);
            color: white;
            box-shadow: 0 0 15px var(--primary-glow);
        }

        /* Tabs Management Section */
        .management-section {
            background: var(--bg-surface);
            border: 1px solid var(--border-glow);
            border-radius: 20px;
            padding: 2rem;
            backdrop-filter: blur(12px);
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.4);
        }

        .tabs-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
            padding-bottom: 1.25rem;
            margin-bottom: 2rem;
            flex-wrap: wrap;
            gap: 1rem;
        }

        .tabs-list {
            display: flex;
            gap: 0.5rem;
            flex-wrap: wrap;
        }

        .tab-btn {
            background: transparent;
            border: 1px solid transparent;
            color: var(--text-muted);
            padding: 0.6rem 1.2rem;
            border-radius: 10px;
            cursor: pointer;
            font-weight: 600;
            font-size: 0.95rem;
            font-family: var(--font-display);
            display: flex;
            align-items: center;
            gap: 0.5rem;
            transition: var(--transition-smooth);
        }

        .tab-btn:hover {
            color: var(--text-main);
            background: rgba(255, 255, 255, 0.04);
        }

        .tab-btn.active {
            color: var(--primary);
            background: rgba(123, 97, 255, 0.1);
            border-color: rgba(123, 97, 255, 0.25);
            box-shadow: 0 0 15px -3px rgba(123, 97, 255, 0.3);
        }

        /* Search input */
        .search-container {
            position: relative;
        }

        .search-container input {
            background: rgba(255, 255, 255, 0.04);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 10px;
            color: var(--text-main);
            padding: 0.6rem 1rem 0.6rem 2.5rem;
            outline: none;
            font-size: 0.9rem;
            width: 260px;
            transition: var(--transition-smooth);
        }

        .search-container input:focus {
            border-color: var(--primary);
            box-shadow: 0 0 10px var(--primary-glow);
            background: rgba(255, 255, 255, 0.07);
        }

        .search-container i {
            position: absolute;
            left: 1rem;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-muted);
        }

        /* Tables & Lists Styling */
        .tab-pane {
            display: none;
            animation: fadeIn 0.4s ease;
        }

        .tab-pane.active {
            display: block;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .table-responsive {
            width: 100%;
            overflow-x: auto;
            border-radius: 12px;
            border: 1px solid rgba(255, 255, 255, 0.05);
        }

        table {
            width: 100%;
            border-collapse: collapse;
            text-align: left;
        }

        th {
            background: rgba(255, 255, 255, 0.03);
            color: var(--text-muted);
            font-weight: 600;
            font-size: 0.85rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            padding: 1rem 1.5rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
        }

        td {
            padding: 1.1rem 1.5rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.04);
            font-size: 0.9rem;
            vertical-align: middle;
        }

        tr:last-child td {
            border-bottom: none;
        }

        tr {
            transition: var(--transition-smooth);
        }

        tr:hover td {
            background: rgba(255, 255, 255, 0.015);
        }

        /* Custom Badges */
        .badge {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            padding: 0.3rem 0.75rem;
            border-radius: 50px;
            font-size: 0.75rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .badge-success { background: rgba(5, 150, 105, 0.15); color: #34d399; border: 1px solid rgba(5, 150, 105, 0.3); }
        .badge-danger { background: rgba(220, 38, 38, 0.15); color: #f87171; border: 1px solid rgba(220, 38, 38, 0.3); }
        .badge-warning { background: rgba(217, 119, 6, 0.15); color: #fbbf24; border: 1px solid rgba(217, 119, 6, 0.3); }
        .badge-info { background: rgba(59, 130, 246, 0.15); color: #60a5fa; border: 1px solid rgba(59, 130, 246, 0.3); }

        /* Action Buttons */
        .btn {
            background: var(--primary);
            color: white;
            border: none;
            padding: 0.5rem 1rem;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            font-size: 0.85rem;
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            transition: var(--transition-smooth);
            text-decoration: none;
        }

        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 12px var(--primary-glow);
        }

        .btn-outline {
            background: transparent;
            border: 1px solid rgba(255, 255, 255, 0.15);
            color: var(--text-main);
        }

        .btn-outline:hover {
            background: rgba(255, 255, 255, 0.05);
            border-color: rgba(255, 255, 255, 0.3);
            box-shadow: none;
        }

        .btn-danger {
            background: var(--danger);
        }

        .btn-danger:hover {
            box-shadow: 0 5px 12px var(--danger-glow);
        }

        .btn-success {
            background: var(--success);
        }

        .btn-success:hover {
            box-shadow: 0 5px 12px var(--success-glow);
        }

        .btn-icon {
            padding: 0.5rem;
            border-radius: 8px;
            font-size: 0.9rem;
        }

        /* Modal Overlays */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.6);
            backdrop-filter: blur(8px);
            z-index: 1000;
            align-items: center;
            justify-content: center;
            animation: fadeIn 0.3s ease;
        }

        .modal.active {
            display: flex;
        }

        .modal-content {
            background: #0f101f;
            border: 1px solid var(--border-glow-active);
            border-radius: 20px;
            padding: 2rem;
            width: 90%;
            max-width: 480px;
            box-shadow: 0 15px 50px rgba(0, 0, 0, 0.6);
            position: relative;
            animation: slideUp 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        @keyframes slideUp {
            from { transform: translateY(30px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }

        .modal-title {
            font-family: var(--font-display);
            font-size: 1.4rem;
            font-weight: 700;
            margin-bottom: 1.5rem;
            color: var(--text-main);
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
            padding-bottom: 0.75rem;
        }

        .form-group {
            margin-bottom: 1.25rem;
        }

        .form-group label {
            display: block;
            font-size: 0.85rem;
            color: var(--text-muted);
            margin-bottom: 0.5rem;
            font-weight: 500;
        }

        .form-group input, .form-group select {
            width: 100%;
            background: rgba(255, 255, 255, 0.04);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 8px;
            color: var(--text-main);
            padding: 0.7rem 1rem;
            outline: none;
            font-size: 0.9rem;
            transition: var(--transition-smooth);
        }

        .form-group input:focus, .form-group select:focus {
            border-color: var(--primary);
            box-shadow: 0 0 10px var(--primary-glow);
        }

        .modal-actions {
            display: flex;
            justify-content: flex-end;
            gap: 0.75rem;
            margin-top: 2rem;
        }

        /* Toast Notifications */
        .toast-container {
            position: fixed;
            bottom: 2rem;
            right: 2rem;
            z-index: 1100;
            display: flex;
            flex-direction: column;
            gap: 0.75rem;
        }

        .toast {
            background: rgba(15, 16, 31, 0.95);
            border: 1px solid var(--border-glow);
            border-left: 4px solid var(--primary);
            border-radius: 10px;
            padding: 1rem 1.5rem;
            color: var(--text-main);
            font-size: 0.9rem;
            font-weight: 500;
            min-width: 280px;
            display: flex;
            align-items: center;
            gap: 0.75rem;
            box-shadow: 0 10px 25px rgba(0,0,0,0.5);
            backdrop-filter: blur(8px);
            animation: slideIn 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            transition: var(--transition-smooth);
        }

        .toast.success { border-left-color: var(--success); }
        .toast.error { border-left-color: var(--danger); }

        @keyframes slideIn {
            from { transform: translateX(100%); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }

        /* Custom Scrollbar */
        ::-webkit-scrollbar { width: 8px; height: 8px; }
        ::-webkit-scrollbar-track { background: var(--bg-base); }
        ::-webkit-scrollbar-thumb { background: rgba(123, 97, 255, 0.3); border-radius: 4px; }
        ::-webkit-scrollbar-thumb:hover { background: rgba(123, 97, 255, 0.5); }
    </style>
</head>
<body>

    <div class="wrapper">
        
        <!-- HEADER -->
        <header>
            <div class="logo-section">
                <h1><i class="fa-solid fa-gamepad"></i> TELEGRAM GAME SHOP BOT</h1>
            </div>
            <div class="system-status">
                <div class="pulse-indicator">
                    <div class="pulse-dot"></div>
                    WEBHOOK ACTIVE
                </div>
            </div>
        </header>

        <!-- ANALYTICS CARDS -->
        <section class="stats-grid">
            <div class="stat-card">
                <div class="stat-info">
                    <h3>Total Revenue</h3>
                    <p>${{ $stats['total_revenue'] }}</p>
                </div>
                <div class="stat-icon" style="color: var(--secondary); background: rgba(0, 240, 255, 0.1); border-color: rgba(0, 240, 255, 0.2);">
                    <i class="fa-solid fa-sack-dollar"></i>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-info">
                    <h3>Active Users</h3>
                    <p>{{ $stats['total_users'] }}</p>
                </div>
                <div class="stat-icon">
                    <i class="fa-solid fa-users"></i>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-info">
                    <h3>Total Orders</h3>
                    <p>{{ $stats['total_orders'] }}</p>
                </div>
                <div class="stat-icon" style="color: #fbbf24; background: rgba(251, 191, 36, 0.1); border-color: rgba(251, 191, 36, 0.2);">
                    <i class="fa-solid fa-cart-shopping"></i>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-info">
                    <h3>Fulfillment Rate</h3>
                    <p>{{ $stats['completion_rate'] }}%</p>
                </div>
                <div class="stat-icon" style="color: var(--success); background: rgba(5, 150, 105, 0.1); border-color: rgba(5, 150, 105, 0.2);">
                    <i class="fa-solid fa-circle-check"></i>
                </div>
            </div>
        </section>

        <!-- PORTAL MANAGEMENT GRID -->
        <main class="management-section">
            
            <!-- TABS & ACTIONS -->
            <div class="tabs-header">
                <div class="tabs-list">
                    <button class="tab-btn active" onclick="switchTab('users-tab', this)">
                        <i class="fa-solid fa-user-gear"></i> Manage Users
                    </button>
                    <button class="tab-btn" onclick="switchTab('orders-tab', this)">
                        <i class="fa-solid fa-receipt"></i> Orders Queue
                    </button>
                    <button class="tab-btn" onclick="switchTab('payments-tab', this)">
                        <i class="fa-solid fa-money-bill-transfer"></i> Payments Logs
                    </button>
                    <button class="tab-btn" onclick="switchTab('services-tab', this)">
                        <i class="fa-solid fa-cubes"></i> Services & Stock
                    </button>
                    <button class="tab-btn" onclick="switchTab('ledger-tab', this)">
                        <i class="fa-solid fa-file-invoice"></i> Ledger Ledger
                    </button>
                </div>
                <div class="search-container">
                    <i class="fa-solid fa-magnifying-glass"></i>
                    <input type="text" id="table-search" placeholder="Quick Search records..." onkeyup="filterTable()">
                </div>
            </div>

            <!-- TABS CONTAINER -->
            <div class="tabs-content">
                
                <!-- 1. USERS TAB -->
                <div class="tab-pane active" id="users-tab">
                    <div class="table-responsive">
                        <table id="users-table">
                            <thead>
                                <tr>
                                    <th>Telegram ID</th>
                                    <th>Display Name</th>
                                    <th>Username</th>
                                    <th>Language</th>
                                    <th>Wallet Balance</th>
                                    <th>Referrals</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($users as $user)
                                <tr>
                                    <td><code>{{ $user->id }}</code></td>
                                    <td><strong>{{ $user->first_name }} {{ $user->last_name }}</strong></td>
                                    <td>{{ $user->username ? '@'.$user->username : 'N/A' }}</td>
                                    <td><span class="badge badge-info">{{ strtoupper($user->language) }}</span></td>
                                    <td><strong>${{ number_format($user->wallet->balance ?? 0.00, 2) }}</strong></td>
                                    <td><i class="fa-solid fa-user-plus text-muted"></i> {{ $user->referrals_count }}</td>
                                    <td>
                                        <span class="badge {{ $user->status === 'active' ? 'badge-success' : 'badge-danger' }}" id="status-badge-{{ $user->id }}">
                                            {{ $user->status }}
                                        </span>
                                    </td>
                                    <td>
                                        <button class="btn {{ $user->status === 'active' ? 'btn-danger' : 'btn-success' }} btn-icon" onclick="toggleUserStatus({{ $user->id }}, this)">
                                            <i class="fa-solid {{ $user->status === 'active' ? 'fa-ban' : 'fa-check' }}"></i>
                                        </button>
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- 2. ORDERS QUEUE TAB -->
                <div class="tab-pane" id="orders-tab">
                    <div class="table-responsive">
                        <table id="orders-table">
                            <thead>
                                <tr>
                                    <th>Order Code</th>
                                    <th>User</th>
                                    <th>Service</th>
                                    <th>Player ID</th>
                                    <th>Zone ID</th>
                                    <th>Price</th>
                                    <th>Method</th>
                                    <th>Status</th>
                                    <th>Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($orders as $ord)
                                <tr>
                                    <td><code>{{ $ord->order_code }}</code></td>
                                    <td>{{ $ord->telegramUser->first_name }} ({{ $ord->telegram_user_id }})</td>
                                    <td><strong>{{ $ord->service->name_en }}</strong></td>
                                    <td><code>{{ $ord->player_id }}</code></td>
                                    <td><code>{{ $ord->zone_id ?? 'N/A' }}</code></td>
                                    <td><strong>${{ number_format($ord->price_usd, 2) }}</strong></td>
                                    <td><span class="badge badge-info">{{ strtoupper($ord->payment_method) }}</span></td>
                                    <td>
                                        <span class="badge {{ $ord->status === 'completed' ? 'badge-success' : ($ord->status === 'cancelled' ? 'badge-danger' : 'badge-warning') }}">
                                            {{ $ord->status }}
                                        </span>
                                    </td>
                                    <td><small>{{ $ord->created_at->format('Y-m-d H:i') }}</small></td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- 3. PAYMENTS LOGS TAB -->
                <div class="tab-pane" id="payments-tab">
                    <div class="table-responsive">
                        <table id="payments-table">
                            <thead>
                                <tr>
                                    <th>Payment Code</th>
                                    <th>User</th>
                                    <th>Amount</th>
                                    <th>Currency</th>
                                    <th>Type</th>
                                    <th>Status</th>
                                    <th>Date</th>
                                    <th>Bank Reference</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($payments as $pay)
                                <tr>
                                    <td><code>{{ $pay->payment_code }}</code></td>
                                    <td>{{ $pay->telegramUser->first_name }} ({{ $pay->telegram_user_id }})</td>
                                    <td><strong>${{ number_format($pay->amount, 2) }}</strong></td>
                                    <td><span class="badge badge-info">{{ $pay->currency }}</span></td>
                                    <td><small>{{ strtoupper($pay->type) }}</small></td>
                                    <td>
                                        <span class="badge {{ $pay->status === 'paid' ? 'badge-success' : ($pay->status === 'expired' ? 'badge-danger' : 'badge-warning') }}" id="pay-badge-{{ $pay->id }}">
                                            {{ $pay->status }}
                                        </span>
                                    </td>
                                    <td><small>{{ $pay->created_at->format('Y-m-d H:i') }}</small></td>
                                    <td><code>{{ $pay->txn_id ?? 'PNDG/NONE' }}</code></td>
                                    <td>
                                        @if($pay->status === 'pending')
                                        <button class="btn btn-success btn-icon" onclick="verifyPaymentManually({{ $pay->id }}, this)">
                                            <i class="fa-solid fa-signature"></i> Force Approve
                                        </button>
                                        @else
                                        <span class="badge badge-success"><i class="fa-solid fa-lock"></i> Finalized</span>
                                        @endif
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- 4. SERVICES & STOCK TAB -->
                <div class="tab-pane" id="services-tab">
                    <div class="table-responsive">
                        <table id="services-table">
                            <thead>
                                <tr>
                                    <th>Category</th>
                                    <th>Service Name (EN / KH)</th>
                                    <th>Price (USD)</th>
                                    <th>Stock Status</th>
                                    <th>System Type</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($services as $svc)
                                <tr id="service-row-{{ $svc->id }}">
                                    <td><span class="badge badge-info">{{ strtoupper($svc->category->slug) }}</span></td>
                                    <td>
                                        <strong>{{ $svc->name_en }}</strong><br>
                                        <small class="text-muted">{{ $svc->name_kh }}</small>
                                    </td>
                                    <td><strong id="svc-price-text-{{ $svc->id }}">${{ number_format($svc->price_usd, 2) }}</strong></td>
                                    <td>
                                        <span id="svc-stock-text-{{ $svc->id }}">
                                            @if($svc->is_auto_stock)
                                            <span class="badge badge-success"><i class="fa-solid fa-infinity"></i> Infinite</span>
                                            @else
                                            <strong style="color: {{ $svc->stock_count > 0 ? '#34d399' : '#f87171' }}">{{ $svc->stock_count }} items</strong>
                                            @endif
                                        </span>
                                    </td>
                                    <td><small>{{ $svc->is_auto_stock ? 'Auto stock (Fulfillment)' : 'Manual Stock count' }}</small></td>
                                    <td>
                                        <button class="btn btn-outline btn-icon" onclick="openEditModal({{ $svc->id }}, '{{ $svc->name_en }}', {{ $svc->price_usd }}, {{ $svc->stock_count }}, {{ $svc->is_auto_stock ? 1 : 0 }})">
                                            <i class="fa-solid fa-pen-to-square"></i> Configure
                                        </button>
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- 5. LEDGER TAB -->
                <div class="tab-pane" id="ledger-tab">
                    <div class="table-responsive">
                        <table id="ledger-table">
                            <thead>
                                <tr>
                                    <th>Ledger ID</th>
                                    <th>User ID</th>
                                    <th>Description</th>
                                    <th>Amount</th>
                                    <th>Direction</th>
                                    <th>Type</th>
                                    <th>Logged Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($transactions as $txn)
                                <tr>
                                    <td><code>TXN-{{ str_pad($txn->id, 6, '0', STR_PAD_LEFT) }}</code></td>
                                    <td>{{ $txn->telegram_user_id }}</td>
                                    <td>{{ $txn->description }}</td>
                                    <td>
                                        <strong style="color: {{ $txn->direction === 'in' ? '#34d399' : '#f87171' }}">
                                            {{ $txn->direction === 'in' ? '+' : '-' }}${{ number_format($txn->amount, 2) }}
                                        </strong>
                                    </td>
                                    <td>
                                        <span class="badge {{ $txn->direction === 'in' ? 'badge-success' : 'badge-danger' }}">
                                            {{ strtoupper($txn->direction) }}
                                        </span>
                                    </td>
                                    <td><span class="badge badge-info">{{ strtoupper($txn->type) }}</span></td>
                                    <td><small>{{ $txn->created_at->format('Y-m-d H:i:s') }}</small></td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

            </div>
        </main>
    </div>

    <!-- EDIT SERVICE MODAL -->
    <div class="modal" id="edit-service-modal">
        <div class="modal-content">
            <h2 class="modal-title" id="modal-service-title">Edit Service Configurations</h2>
            
            <input type="hidden" id="edit-service-id">

            <div class="form-group">
                <label for="edit-price">Service Price (USD $)</label>
                <input type="number" id="edit-price" step="0.01" min="0.01">
            </div>

            <div class="form-group">
                <label for="edit-stock-type">Stock Allocation</label>
                <select id="edit-stock-type" onchange="toggleStockInput()">
                    <option value="1">Infinite / Auto STOCK</option>
                    <option value="0">Manual Inventory Stock Count</option>
                </select>
            </div>

            <div class="form-group" id="edit-stock-count-group">
                <label for="edit-stock-count">Stock Count</label>
                <input type="number" id="edit-stock-count" min="0" step="1">
            </div>

            <div class="modal-actions">
                <button class="btn btn-outline" onclick="closeModal()">Cancel</button>
                <button class="btn btn-success" onclick="saveServiceConfig()">Save Configuration</button>
            </div>
        </div>
    </div>

    <!-- TOAST NOTIFICATION CONTAINER -->
    <div class="toast-container" id="toast-holder"></div>

    <!-- PAGE CORE LOGIC SCRIPTS -->
    <script>
        // Tab switching controller
        function switchTab(tabId, btn) {
            // Hide all tab panes
            const panes = document.querySelectorAll('.tab-pane');
            panes.forEach(pane => pane.classList.remove('active'));
            
            // Deactivate all tab buttons
            const buttons = document.querySelectorAll('.tab-btn');
            buttons.forEach(b => b.classList.remove('active'));

            // Show selected pane and activate button
            document.getElementById(tabId).classList.add('active');
            btn.classList.add('active');

            // Reset search filter
            document.getElementById('table-search').value = '';
            filterTable();
        }

        // Global Table Searching filter
        function filterTable() {
            const query = document.getElementById('table-search').value.toLowerCase();
            const activePane = document.querySelector('.tab-pane.active');
            const table = activePane.querySelector('table');
            const rows = table.querySelectorAll('tbody tr');

            rows.forEach(row => {
                const text = row.textContent.toLowerCase();
                if (text.includes(query)) {
                    row.style.display = '';
                } else {
                    row.style.display = 'none';
                }
            });
        }

        // Trigger Notification toast
        function showNotification(message, type = 'success') {
            const container = document.getElementById('toast-holder');
            const toast = document.createElement('div');
            toast.className = `toast ${type}`;
            
            const icon = type === 'success' ? 'fa-circle-check' : 'fa-circle-exclamation';
            toast.innerHTML = `<i class="fa-solid ${icon}"></i> <span>${message}</span>`;
            
            container.appendChild(toast);

            setTimeout(() => {
                toast.style.opacity = '0';
                toast.style.transform = 'translateY(15px)';
                setTimeout(() => toast.remove(), 300);
            }, 4000);
        }

        // AJAX: Toggle User Active/Ban status
        function toggleUserStatus(userId, btn) {
            btn.disabled = true;
            
            fetch(`/admin/users/${userId}/toggle-status`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                }
            })
            .then(res => res.json())
            .then(data => {
                if(data.success) {
                    const badge = document.getElementById(`status-badge-${userId}`);
                    badge.textContent = data.status;
                    badge.className = `badge ${data.status === 'active' ? 'badge-success' : 'badge-danger'}`;
                    
                    btn.className = `btn ${data.status === 'active' ? 'btn-danger' : 'btn-success'} btn-icon`;
                    btn.innerHTML = `<i class="fa-solid ${data.status === 'active' ? 'fa-ban' : 'fa-check'}"></i>`;
                    
                    showNotification(data.message, 'success');
                } else {
                    showNotification(data.message, 'error');
                }
            })
            .catch(err => {
                showNotification('Network connection error occurred.', 'error');
            })
            .finally(() => {
                btn.disabled = false;
            });
        }

        // AJAX: Manual verify pending payment override
        function verifyPaymentManually(paymentId, btn) {
            if(!confirm('Are you sure you want to verify this payment manually? Balance will be credited instantly.')) {
                return;
            }
            btn.disabled = true;

            fetch(`/admin/payments/${paymentId}/verify`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                }
            })
            .then(res => res.json())
            .then(data => {
                if(data.success) {
                    const badge = document.getElementById(`pay-badge-${paymentId}`);
                    badge.className = 'badge badge-success';
                    badge.textContent = 'paid';
                    
                    const parentTd = btn.parentNode;
                    parentTd.innerHTML = '<span class="badge badge-success"><i class="fa-solid fa-lock"></i> Finalized</span>';
                    
                    showNotification(data.message, 'success');
                    
                    // Reload dashboard stats silently or prompt refresh
                    setTimeout(() => window.location.reload(), 1000);
                } else {
                    showNotification(data.message, 'error');
                    btn.disabled = false;
                }
            })
            .catch(err => {
                showNotification('Internal server communication failure.', 'error');
                btn.disabled = false;
            });
        }

        // Modal triggers
        function openEditModal(serviceId, name, price, stockCount, isAuto) {
            document.getElementById('edit-service-id').value = serviceId;
            document.getElementById('modal-service-title').textContent = `Configure: ${name}`;
            document.getElementById('edit-price').value = price;
            document.getElementById('edit-stock-type').value = isAuto;
            document.getElementById('edit-stock-count').value = stockCount;
            
            toggleStockInput();
            document.getElementById('edit-service-modal').classList.add('active');
        }

        function toggleStockInput() {
            const type = document.getElementById('edit-stock-type').value;
            const group = document.getElementById('edit-stock-count-group');
            if(type === "1") {
                group.style.display = 'none';
            } else {
                group.style.display = 'block';
            }
        }

        function closeModal() {
            document.getElementById('edit-service-modal').classList.remove('active');
        }

        // AJAX: Save updated service configuration (pricing, stock limits)
        function saveServiceConfig() {
            const serviceId = document.getElementById('edit-service-id').value;
            const price = parseFloat(document.getElementById('edit-price').value);
            const isAuto = parseInt(document.getElementById('edit-stock-type').value);
            const stockCount = parseInt(document.getElementById('edit-stock-count').value);

            if(isNaN(price) || price <= 0) {
                showNotification('Please enter a valid price.', 'error');
                return;
            }

            fetch(`/admin/services/${serviceId}/update`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                },
                body: JSON.stringify({
                    price_usd: price,
                    is_auto_stock: isAuto,
                    stock_count: isAuto ? 0 : stockCount
                })
            })
            .then(res => res.json())
            .then(data => {
                if(data.success) {
                    // Update frontend table states directly
                    document.getElementById(`svc-price-text-${serviceId}`).textContent = `$${price.toFixed(2)}`;
                    
                    const stockSpan = document.getElementById(`svc-stock-text-${serviceId}`);
                    if(isAuto === 1) {
                        stockSpan.innerHTML = '<span class="badge badge-success"><i class="fa-solid fa-infinity"></i> Infinite</span>';
                    } else {
                        stockSpan.innerHTML = `<strong style="color: ${stockCount > 0 ? '#34d399' : '#f87171'}">${stockCount} items</strong>`;
                    }

                    closeModal();
                    showNotification(data.message, 'success');
                } else {
                    showNotification(data.message, 'error');
                }
            })
            .catch(err => {
                showNotification('Network save failure.', 'error');
            });
        }
    </script>
</body>
</html>
