<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SqlPanel - 数据库管理</title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600&family=JetBrains+Mono&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg: #1a1d21;
            --card-bg: #2b3035;
            --border: #3d444d;
            --accent: #20a53a; /* aaPanel Green */
            --accent-hover: #1b8a31;
            --text: #d1d5db;
            --text-dim: #9ca3af;
            --danger: #d94e4e;
            --link: #4daaf9;
        }

        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            background: var(--bg);
            color: var(--text);
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            font-size: 14px;
        }

        .container { padding: 20px; max-width: 1400px; margin: 0 auto; }

        /* Top Bar */
        .top-info {
            background: #212529;
            padding: 10px 15px;
            border-radius: 6px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 15px;
            font-size: 13px;
        }
        .toggle-switch {
            width: 36px;
            height: 18px;
            background: #4e545d;
            border-radius: 10px;
            position: relative;
            cursor: pointer;
            transition: background 0.3s;
        }
        .toggle-switch::after {
            content: '';
            position: absolute;
            width: 14px;
            height: 14px;
            background: white;
            border-radius: 50%;
            top: 2px;
            left: 2px;
            transition: left 0.3s;
        }
        .toggle-switch.active { background: var(--accent); }
        .toggle-switch.active::after { left: 20px; }

        /* Action Buttons */
        .action-bar {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
            flex-wrap: wrap;
            align-items: center;
        }
        .btn {
            padding: 7px 15px;
            border-radius: 4px;
            cursor: pointer;
            font-size: 13px;
            transition: all 0.2s;
            border: 1px solid var(--border);
            display: inline-flex;
            align-items: center;
            gap: 6px;
            color: #dcdfe6;
            background: #343a40;
            text-decoration: none;
        }
        .btn-green {
            background: var(--accent);
            border-color: var(--accent);
            color: #fff;
        }
        .btn-green:hover { background: var(--accent-hover); }
        .btn:hover { background: #3d444d; }

        /* Status Bar with Controls */
        .status-btn {
            background: #1a1d21;
            padding: 4px 12px;
            border-radius: 15px;
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 13px;
            border: 1px solid var(--border);
            position: relative;
            cursor: pointer; /* 改为手型提示 */
        }
        /* 核心修复：增加一个透明的伪元素层，填补按钮与菜单之间的空隙 */
        .status-btn::after {
            content: '';
            position: absolute;
            top: 100%;
            left: 0;
            width: 100%;
            height: 10px; /* 填补 10px 的缝隙 */
        }
        .status-menu {
            position: absolute;
            top: calc(100% + 5px); /* 保持一点视觉间距 */
            right: 0;
            background: #2c3138;
            border: 1px solid var(--border);
            border-radius: 4px;
            padding: 5px;
            display: none;
            flex-direction: column;
            gap: 2px;
            z-index: 1000;
            box-shadow: 0 4px 12px rgba(0,0,0,0.5);
            animation: menuFadeIn 0.2s ease;
        }
        @keyframes menuFadeIn {
            from { opacity: 0; transform: translateY(-5px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .status-btn:hover .status-menu { display: flex; }
        .status-menu button {
            background: transparent;
            border: none;
            color: #fff;
            padding: 5px 15px;
            text-align: left;
            cursor: pointer;
            font-size: 12px;
            border-radius: 2px;
            white-space: nowrap;
        }
        .status-menu button:hover { background: var(--accent); }
        .status-dot { width: 8px; height: 8px; border-radius: 50%; }
        .status-dot.active { background: #2ecc71; box-shadow: 0 0 5px #2ecc71; }
        .status-dot.stopped { background: #e74c3c; box-shadow: 0 0 5px #e74c3c; }

        /* Search & Export */
        .filter-bar {
            background: #212529;
            padding: 12px;
            border-radius: 6px 6px 0 0;
            border: 1px solid var(--border);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .search-box {
            position: relative;
            width: 200px;
        }
        .search-box input {
            width: 100%;
            background: #1a1d21;
            border: 1px solid var(--border);
            padding: 6px 30px 6px 10px;
            border-radius: 4px;
            color: #fff;
            font-size: 13px;
        }

        /* Table */
        .table-container {
            border: 1px solid var(--border);
            border-top: none;
            background: #212529;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        th {
            background: #2b3035;
            color: var(--text-dim);
            font-weight: normal;
            font-size: 12px;
            padding: 12px 10px;
            text-align: left;
            border-bottom: 1px solid var(--border);
        }
        td {
            padding: 12px 10px;
            border-bottom: 1px solid var(--border);
            vertical-align: middle;
        }
        tr:hover td { background: #2c3238; }

        .pass-cell { display: flex; align-items: center; gap: 8px; font-family: 'JetBrains Mono', monospace; }
        .icon-btn { cursor: pointer; color: var(--text-dim); }
        .icon-btn:hover { color: #fff; }

        .link-group { display: flex; gap: 8px; font-size: 13px; }
        .link-btn { color: var(--link); cursor: pointer; text-decoration: none; }
        .link-btn:hover { text-decoration: underline; }
        .link-btn.danger { color: #f56c6c; }

        .notes { color: var(--text-dim); font-size: 12px; cursor: pointer; }
        .notes:hover { color: #fff; background: rgba(255,255,255,0.05); }

        /* Modal Overlay */
        #modal-overlay {
            position: fixed;
            top: 0; left: 0; width: 100%; height: 100%;
            background: rgba(0,0,0,0.6);
            display: none;
            justify-content: center;
            align-items: center;
            z-index: 1000;
        }
        .modal {
            background: #2b3035;
            width: 450px;
            border-radius: 8px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.5);
            overflow: hidden;
            display: flex;
            flex-direction: column;
            max-height: 90vh; /* 按窗口高度初始化 */
        }
        .modal-header { padding: 15px 20px; background: #212529; border-bottom: 1px solid var(--border); display: flex; justify-content: space-between; align-items: center; flex-shrink: 0; }
        .modal-body { padding: 20px; overflow-y: auto; flex-grow: 1; }
        .modal-footer { padding: 15px 20px; text-align: right; background: #212529; border-top: 1px solid var(--border); flex-shrink: 0; }

        /* Pagination in Modal */
        .modal-pagination {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 5px;
            margin-top: 15px;
            padding-top: 10px;
            border-top: 1px solid rgba(255,255,255,0.05);
        }
        .page-btn {
            padding: 3px 8px;
            background: #1a1d21;
            border: 1px solid var(--border);
            color: var(--text-dim);
            cursor: pointer;
            border-radius: 3px;
            font-size: 11px;
            min-width: 28px;
            text-align: center;
        }
        .page-btn.active {
            background: var(--accent);
            border-color: var(--accent);
            color: #fff;
        }
        .page-btn:hover:not(.active) {
            border-color: var(--accent);
        }
        .page-btn.disabled { opacity: 0.3; cursor: not-allowed; pointer-events: none; }
        .modal-action-bar { padding: 10px 15px; display: flex; align-items: center; gap: 10px; }
        .modal-search { background: #1a1d21; border: 1px solid var(--border); border-radius: 4px; padding: 6px 10px; color: #fff; font-size: 12px; width: 220px; }
        .modal-size-select {
            background: #1a1d21;
            border: 1px solid var(--border);
            color: var(--text-dim);
            font-size: 11px;
            padding: 2px 8px;
            border-radius: 4px;
            margin-left: 10px;
            cursor: pointer;
            outline: none;
        }
        .modal-size-select:hover { border-color: var(--accent); }

        .form-item { margin-bottom: 15px; }
        .form-item label { display: block; margin-bottom: 8px; color: var(--text-dim); font-size: 13px; }
        .form-item input, .form-item select, .form-item textarea {
            width: 100%;
            background: #1a1d21;
            border: 1px solid var(--border);
            padding: 8px 12px;
            border-radius: 4px;
            color: #fff;
            outline: none;
        }

        /* Login */
        #login-overlay { position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: var(--bg); z-index: 10000; display: flex; justify-content: center; align-items: center; }
        .login-card { background: #212529; padding: 40px; border-radius: 8px; width: 350px; border: 1px solid var(--border); }

        .pagination { padding: 15px; display: flex; justify-content: flex-end; align-items: center; gap: 10px; color: var(--text-dim); }

        /* Table Layout Fixes */
        .main-table { table-layout: fixed; width: 100%; }
        .main-table th, .main-table td { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        
        .col-cb { width: 40px; }
        .col-name { width: 15%; }
        .col-user { width: 12%; }
        .col-pass { width: 18%; }
        .col-size { width: 80px; }
        .col-backup { width: 140px; }
        .col-note { width: auto; }
        .col-ops { width: 120px; text-align: right; }

        /* Inline Input */
        .inline-input {
            background: #1a1d21;
            border: 1px solid var(--accent);
            color: #fff;
            padding: 2px 5px;
            width: 90%;
            border-radius: 2px;
            outline: none;
            font-size: 12px;
        }

        /* Log Console */
        .log-console {
            background: #1e2227;
            color: #abb2bf;
            padding: 15px;
            border-radius: 4px;
            font-family: 'JetBrains Mono', monospace;
            font-size: 12px;
            line-height: 1.6;
            white-space: pre-wrap;
            height: 400px;
            overflow-y: auto;
            border: 1px solid var(--border);
        }
        .log-item {
            padding: 8px 0;
            border-bottom: 1px solid rgba(255,255,255,0.05);
            font-size: 12px;
        }
        .log-time { color: var(--text-dim); margin-right: 10px; }
        .log-action { color: var(--accent); font-weight: 600; margin-right: 10px; }

        /* Modal Table Enhancements */
        .modal-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 12px;
            color: #ccc;
        }
        .modal-table th {
            background: #2b3035;
            padding: 8px 10px;
            color: var(--text-dim);
            border-bottom: 1px solid var(--border);
        }
        .modal-table td {
            padding: 8px 10px;
            border-bottom: 1px solid var(--border);
        }
        .modal-table tr:hover td { background: rgba(255,255,255,0.03); }

        /* 离线行样式：保持可读性，但通过滤镜提示 */
        .row-offline {
            opacity: 0.7;
            filter: grayscale(0.8);
            transition: all 0.3s;
        }
        .row-offline:hover {
            opacity: 0.9;
            filter: grayscale(0.4);
        }
    </style>
</head>
<body>

    <div id="login-overlay">
        <div class="login-card">
            <h2 style="margin-bottom:25px; text-align:center;">SqlPanel 登录</h2>
            <div class="form-item">
                <input type="password" id="login-pass" placeholder="请输入面板密码" onkeypress="if(event.keyCode==13) login()">
            </div>
            <button class="btn btn-green" style="width:100%; justify-content:center; margin-top:10px;" onclick="login()">查 询</button>
        </div>
    </div>

    <div class="container">
        <!-- 自动备份条 -->
        <div class="top-info">
            <span style="color:var(--text-dim)">ℹ️ 自动备份数据库</span>
            <div class="toggle-switch" id="auto-backup-toggle" onclick="toggleAutoBackup()"></div>
            <span id="auto-backup-info" style="font-size:12px; color:var(--text-dim)"></span>
            <a href="javascript:showAutoBackupSettings();" style="color:var(--link); text-decoration:none;">[自动备份设置]</a>
            <a href="javascript:runAutoBackupNow();" style="color:var(--link); text-decoration:none;">[手动触发一次]</a>
        </div>

        <!-- 按钮组 -->
        <div class="action-bar">
            <button class="btn btn-green" onclick="showAddModal()">添加数据库</button>
            <button class="btn" onclick="showRootPassModal()">Root密码</button>
            <button class="btn" onclick="showPanelSettingsModal()">面板设置</button>
            <button class="btn" onclick="window.open('/phpmyadmin', '_blank')">phpMyAdmin</button>
            <button class="btn" onclick="showLogsModal()">日志</button>
            
            <div class="status-btn" style="margin-left:auto">
                <div class="status-dot" id="mysql-dot"></div>
                <span id="mysql-text">检测中...</span>
                <div class="status-menu">
                    <button onclick="manageService('start')">启动</button>
                    <button onclick="manageService('stop')">停止</button>
                    <button onclick="manageService('restart')">重启</button>
                </div>
            </div>
        </div>

        <!-- 过滤与列表 -->
        <div class="filter-bar">
            <div style="display:flex; gap:10px;">
                <select style="background:#1a1d21; border:1px solid var(--border); color:#fff; padding:5px 10px; border-radius:4px;">
                    <option>全部</option>
                </select>
                <div class="search-box">
                    <input type="text" placeholder="数据库搜索" id="db-search" oninput="filterList()">
                </div>
            </div>
            <div style="color:var(--text-dim); font-size:12px;">
                需求反馈
            </div>
        </div>

        <div class="table-container">
            <table class="main-table">
                <thead>
                    <tr>
                        <th class="col-cb"><input type="checkbox"></th>
                        <th class="col-name">数据库名称</th>
                        <th class="col-user">用户名</th>
                        <th class="col-pass">密码</th>
                        <th class="col-size">大小</th>
                        <th class="col-backup">备份</th>
                        <th class="col-note">备注</th>
                        <th class="col-ops">操作</th>
                    </tr>
                </thead>
                <tbody id="db-list">
                    <!-- JS 填充 -->
                </tbody>
            </table>
            
            <div class="pagination">
                <span>共 <b id="total-count">0</b> 条</span>
                <button class="btn" disabled>&lt;</button>
                <span class="btn btn-green" style="padding:4px 10px">1</span>
                <button class="btn" disabled>&gt;</button>
            </div>
        </div>
    </div>

    <!-- 通用弹窗 -->
    <div id="modal-overlay">
        <div class="modal">
            <div class="modal-header">
                <h3 id="modal-title">标题</h3>
                <span style="cursor:pointer; font-size:20px;" onclick="closeModal()">&times;</span>
            </div>
            <div class="modal-body" id="modal-content">
                <!-- 内容 -->
            </div>
            <div class="modal-footer">
                <button class="btn" onclick="closeModal()">取消</button>
                <button class="btn btn-green" id="modal-confirm-btn">确定</button>
            </div>
        </div>
    </div>

    <script>
        const API = 'api.php';
        let fullData = [];
        let isEngineOnline = true; // 全局引擎状态

        function checkEngine() {
            if (!isEngineOnline) {
                alert('⚠️ MySQL 引擎当前处于停止状态，请先在右上角启动引擎后再执行此操作。');
                return false;
            }
            return true;
        }

        function renderModalPagination(totalPages, currentPage, funcTemplate, currentSize = 0, sizeFunc = '') {
            if (totalPages <= 1 && !sizeFunc) return '';
            let html = '<div class="modal-pagination" style="margin-top:0; border-top:none; padding-top:0;">';
            
            if (totalPages > 1) {
                // Previous Arrow
                const prevCall = currentPage > 1 ? funcTemplate.replace('%p%', currentPage - 1) : '';
                html += `<span class="page-btn ${currentPage === 1 ? 'disabled' : ''}" onclick="${prevCall}">&lt;</span>`;

                for (let i = 1; i <= totalPages; i++) {
                    const callFunc = funcTemplate.replace('%p%', i);
                    html += `<span class="page-btn ${i === currentPage ? 'active' : ''}" onclick="${callFunc}">${i}</span>`;
                }

                // Next Arrow
                const nextCall = currentPage < totalPages ? funcTemplate.replace('%p%', currentPage + 1) : '';
                html += `<span class="page-btn ${currentPage === totalPages ? 'disabled' : ''}" onclick="${nextCall}">&gt;</span>`;
            }

            if (sizeFunc) {
                const sizes = [10, 20, 50, 100];
                const onchangeCode = sizeFunc.replace('%s%', 'this.value');
                html += `<select class="modal-size-select" onchange="${onchangeCode}">`;
                sizes.forEach(s => {
                    html += `<option value="${s}" ${currentSize == s ? 'selected' : ''}>${s} / page</option>`;
                });
                html += `</select>`;
            }

            html += '</div>';
            return html;
        }

        async function request(action, method = 'GET', data = null) {
            const url = `${API}?action=${action}`;
            const options = { method };
            if (data) {
                const formData = new FormData();
                for (const key in data) formData.append(key, data[key]);
                options.body = formData;
            }
            try {
                const resp = await fetch(url, options);
                const res = await resp.json();
                if (res.code === 403) {
                    document.getElementById('login-overlay').style.display = 'flex';
                    return null;
                }
                return res;
            } catch(e) { return null; }
        }

        async function login() {
            const pass = document.getElementById('login-pass').value;
            const res = await request('login', 'POST', { password: pass });
            if (res && res.code === 200) {
                document.getElementById('login-overlay').style.display = 'none';
                init();
            } else alert('密码错误');
        }

        async function init() {
            await updateStatus();
            await loadAutoBackupState();
            await loadList();
        }

        let autoBackupConfig = { enabled: false, retention: 3, interval: 12, start_hour: 3, next_run_time: '' };

        async function loadAutoBackupState() {
            const res = await request('auto_backup_get');
            if (res && res.code === 200) {
                autoBackupConfig = res.data;
                const toggle = document.getElementById('auto-backup-toggle');
                const info = document.getElementById('auto-backup-info');
                if (autoBackupConfig.enabled) toggle.classList.add('active');
                else toggle.classList.remove('active');
                // 显示简化版的下轮时间
                const shortNext = autoBackupConfig.next_run_time ? autoBackupConfig.next_run_time.substring(5, 16) : '-';
                info.innerText = `(下轮: ${shortNext} / 间隔: ${autoBackupConfig.interval}h)`;
            }
        }

        async function toggleAutoBackup() {
            autoBackupConfig.enabled = !autoBackupConfig.enabled;
            const res = await request('auto_backup_set', 'POST', {
                enabled: autoBackupConfig.enabled,
                retention: autoBackupConfig.retention,
                interval: autoBackupConfig.interval,
                start_hour: autoBackupConfig.start_hour
            });
            if (res.code === 200) loadAutoBackupState();
        }

        function showAutoBackupSettings() {
            const overlay = document.getElementById('modal-overlay');
            document.getElementById('modal-title').innerText = '自动备份设置';
            document.getElementById('modal-content').innerHTML = `
                <div class="form-item">
                    <label>备份保留份数 (1-30)</label>
                    <input type="number" id="backup-retention-val" value="${autoBackupConfig.retention}" min="1" max="30">
                    <p style="font-size:11px; color:var(--text-dim); margin-top:4px;">* 达到限制后，系统会删除该库最旧的备份文件。</p>
                </div>
                <div class="form-item" style="margin-top:15px;">
                    <label>起始备份点 (0-23点)</label>
                    <input type="number" id="backup-start-val" value="${autoBackupConfig.start_hour}" min="0" max="23">
                    <p style="font-size:11px; color:var(--text-dim); margin-top:4px;">* 每日第一个备份点的起始小时。例如设为 3，则从凌晨 3 点开始计算循环。</p>
                </div>
                <div class="form-item" style="margin-top:15px;">
                    <label>备份间隔时间 (小时)</label>
                    <input type="number" id="backup-interval-val" value="${autoBackupConfig.interval}" min="1" max="168">
                    <p style="font-size:11px; color:var(--text-dim); margin-top:4px;">* 两次自动备份之间的最短间隔。如果是 24，则每 24 小时执行一次。</p>
                </div>
                <div style="margin-top:15px; padding:10px; background:#1a1d21; border-radius:4px; font-size:12px; color:var(--accent)">
                    预计下一次自动备份时间：<br><b>${autoBackupConfig.next_run_time || '未设置'}</b>
                </div>
                <div style="margin-top:15px; padding:10px; background:rgba(77, 170, 249, 0.1); border:1px solid rgba(77, 170, 249, 0.3); border-radius:4px;">
                    <label style="color:var(--link); font-size:11px; margin-bottom:5px; display:block;">外部定时任务触发 URL (用于计划任务):</label>
                    <div style="background:#000; padding:8px; border-radius:4px; font-family:'JetBrains Mono', monospace; font-size:11px; color:#fff; word-break:break-all; border:1px solid var(--border);">
                        ${window.location.protocol}//${window.location.host}${window.location.pathname.replace(/\/[^\/]*$/, '/api.php')}?action=auto&key=p8x9w2v1n4m7
                    </div>
                </div>
            `;
            document.getElementById('modal-confirm-btn').onclick = async () => {
                const ret = document.getElementById('backup-retention-val').value;
                const inv = document.getElementById('backup-interval-val').value;
                const sta = document.getElementById('backup-start-val').value;
                const res = await request('auto_backup_set', 'POST', {
                    enabled: autoBackupConfig.enabled,
                    retention: ret,
                    interval: inv,
                    start_hour: sta
                });
                if(res.code === 200) { closeModal(); loadAutoBackupState(); }
            };
            overlay.style.display = 'flex';
        }

        async function runAutoBackupNow() {
            if(!confirm('确定现在立即执行一次全库自动备份吗？')) return;
            const res = await request('auto&key=p8x9w2v1n4m7&force=true');
            if (res && res.log) {
                document.getElementById('modal-title').innerText = '备份任务执行情况';
                document.getElementById('modal-content').innerHTML = res.log;
                const overlay = document.getElementById('modal-overlay');
                overlay.querySelector('.modal').style.width = '700px'; // 适中宽度
                document.getElementById('modal-confirm-btn').onclick = () => {
                    overlay.style.display = 'none';
                    overlay.querySelector('.modal').style.width = '450px'; // 恢复默认宽
                    loadList();
                };
                overlay.style.display = 'flex';
            } else if (res && res.msg) {
                alert(res.msg);
                loadList();
            }
        }

        async function updateStatus() {
            const res = await request('get_status');
            const dot = document.getElementById('mysql-dot');
            const text = document.getElementById('mysql-text');
            if(res && res.code === 200) {
                if(res.running) {
                    dot.className = 'status-dot active';
                    text.innerText = 'Mysql 运行中';
                    text.style.color = ''; // Reset color if it was red
                } else {
                    dot.className = 'status-dot stopped';
                    text.innerText = 'Mysql 已停止';
                    text.style.color = 'var(--danger)';
                }
            } else {
                dot.className = 'status-dot'; // Neutral state if status can't be fetched
                text.innerText = '状态未知';
                text.style.color = 'var(--text-dim)';
            }
        }

        async function manageService(type) {
            const dot = document.getElementById('mysql-dot');
            const text = document.getElementById('mysql-text');
            text.innerText = '正在执行...';
            text.style.color = 'var(--text)';
            dot.className = 'status-dot'; 
            const res = await request('manage_service', 'POST', { type });
            if (res && res.code === 200) {
                // 执行完操作后，等待一会确立状态并刷新列表
                setTimeout(async () => {
                    await updateStatus();
                    await loadList();
                }, 2000);
            } else {
                alert('服务操作失败：' + (res && res.out ? res.out.join('\n') : '未知错误'));
                updateStatus();
            }
        }

        async function loadList() {
            const res = await request('list_db');
            if (!res || res.code !== 200) return;
            fullData = res.data;
            isEngineOnline = !(res.is_offline || false); // 更新全局状态
            renderList(fullData, res.is_offline || false);
        }

        function renderList(data, isOffline = false) {
            const tbody = document.getElementById('db-list');
            document.getElementById('total-count').innerText = data.length;
            
            let html = isOffline ? `
                <tr>
                    <td colspan="8">
                        <div style="background:rgba(231, 76, 60, 0.1); border:1px solid rgba(231, 76, 60, 0.3); padding:20px; border-radius:4px; text-align:center; margin:10px 0;">
                            <div style="color:#e74c3c; font-size:15px; font-weight:bold; margin-bottom:10px;">⚠️ MySQL 引擎当前处于停止状态</div>
                            <div style="color:var(--text-dim); font-size:12px; margin-bottom:15px;">
                                面板已切入“离线备忘模式”，显示的是最近保存的数据库快照。统计信息及操作目前受限。
                            </div>
                            <button class="btn btn-green" onclick="manageService('start')">立即尝试启动 MySQL</button>
                        </div>
                    </td>
                </tr>
            ` : '';

            html += data.map(db => `
                <tr class="${isOffline ? 'row-offline' : ''}">
                    <td class="col-cb"><input type="checkbox" ${isOffline ? 'disabled' : ''}></td>
                    <td class="col-name" style="color:#fff" title="${db.db_name}">${db.db_name}</td>
                    <td class="col-user" title="${db.user || ''}">${db.user || '<span style="color:var(--text-dim)">-</span>'}</td>
                    <td class="col-pass">
                        ${db.pass ? `
                        <div class="pass-cell">
                            <span data-real="${db.pass}">**********</span>
                            <span class="icon-btn" onclick="togglePass(this)">👁️</span>
                            <span class="icon-btn" onclick="copyText('${db.pass}')">📋</span>
                        </div>` : '<span style="color:var(--text-dim)">-</span>'}
                    </td>
                    <td class="col-size" style="color:var(--text-dim)">${db.size}</td>
                    <td class="col-backup">
                        <div class="link-group" style="font-size:12px;">
                            <span class="link-btn" onclick="${isOffline ? '' : `showBackupManager('${db.db_name}')`}">
                                ${db.backups_count > 0 ? '有备份('+db.backups_count+')' : '无备份'}
                            </span>
                            <span style="color:var(--border)">|</span>
                            <span class="link-btn" onclick="${isOffline ? '' : `showImportManager('${db.db_name}')`}">导入</span>
                        </div>
                    </td>
                    <td class="col-note notes" onclick="${isOffline ? '' : `inlineEdit(this, 'db', '${db.db_name}')`}" title="点击编辑备注">
                        ${db.note === '（点击编辑备注）' ? '<span style="color:#4e545d">编辑笔记</span>' : db.note}
                    </td>
                    <td class="col-ops">
                        <div class="link-group" style="justify-content:flex-end">
                            ${db.user ? `<span class="link-btn" onclick="${isOffline ? '' : `changePassModal('${db.user}')`}">改密</span>` : ''}
                            <span class="link-btn danger" onclick="${isOffline ? '' : `deleteDB('${db.db_name}')`}">删除</span>
                        </div>
                    </td>
                </tr>
            `).join('');
            tbody.innerHTML = html;
        }

        function togglePass(el) {
            const span = el.previousElementSibling;
            if (span.innerText === '**********') {
                span.innerText = span.getAttribute('data-real');
                el.innerText = '👓';
            } else {
                span.innerText = '**********';
                el.innerText = '👁️';
            }
        }

        function copyText(text) {
            navigator.clipboard.writeText(text);
            // 简单的淡入淡出提示可以后续加，先实现功能
            // alert('已复制到剪贴板');
        }

        function inlineEdit(el, type, id) {
            if (el.querySelector('input')) return;
            const oldVal = el.innerText.trim() === '编辑笔记' ? '' : el.innerText.trim();
            el.innerHTML = `<input type="text" class="inline-input" value="${oldVal}">`;
            const input = el.querySelector('input');
            input.focus();
            
            const save = async () => {
                const newVal = input.value.trim();
                if (newVal !== oldVal) {
                    const action = type === 'db' ? 'set_note' : 'set_backup_note';
                    const key = type === 'db' ? 'name' : 'file';
                    const res = await request(action, 'POST', { [key]: id, note: newVal });
                    if (res && res.code === 200) {
                        el.innerHTML = newVal || '<span style="color:#4e545d">编辑笔记</span>';
                        if (type === 'db') loadList(); // 刷新大表以同步
                    }
                } else {
                    el.innerHTML = oldVal || '<span style="color:#4e545d">编辑笔记</span>';
                }
            };

            input.onblur = save;
            input.onkeydown = (e) => { if(e.key === 'Enter') save(); };
        }

        function filterList() {
            const kw = document.getElementById('db-search').value.toLowerCase();
            const filtered = fullData.filter(d => d.db_name.toLowerCase().includes(kw));
            renderList(filtered);
        }

        // --- 模态框逻辑 ---
        function showAddModal() {
            const overlay = document.getElementById('modal-overlay');
            document.getElementById('modal-title').innerText = '添加数据库';
            document.getElementById('modal-content').innerHTML = `
                <div class="form-item">
                    <label>数据库名称</label>
                    <input type="text" id="new-dbname" placeholder="sql_db_name">
                </div>
                <div class="form-item">
                    <label>用户名 (默认同名)</label>
                    <input type="text" id="new-user" placeholder="sql_user_name">
                </div>
                <div class="form-item">
                    <label>密码</label>
                    <input type="text" id="new-pass" value="${Math.random().toString(36).slice(-10)}">
                </div>
                <div class="form-item">
                    <label>编码</label>
                    <select id="new-charset">
                        <option value="utf8mb4">utf8mb4</option>
                        <option value="utf8">utf8</option>
                    </select>
                </div>
            `;
            const dbInp = document.getElementById('new-dbname');
            dbInp.oninput = () => document.getElementById('new-user').value = dbInp.value;

            document.getElementById('modal-confirm-btn').onclick = async () => {
                const res = await request('create_db', 'POST', {
                    name: dbInp.value, user: document.getElementById('new-user').value,
                    pass: document.getElementById('new-pass').value, charset: document.getElementById('new-charset').value
                });
                if(res.code===200) { closeModal(); loadList(); } else alert(res.msg);
            };
            overlay.style.display = 'flex';
        }

        async function showBackupManager(dbName, page = 1, keyword = '', pageSize = 10) {
            if(!checkEngine()) return;
            const overlay = document.getElementById('modal-overlay');
            const modal = overlay.querySelector('.modal');
            modal.style.width = '900px'; 
            document.getElementById('modal-title').innerText = `数据库备份详细信息 [${dbName}]`;
            document.getElementById('modal-content').innerHTML = `<div style="text-align:center;padding:20px;">正在加载...</div>`;
            overlay.style.display = 'flex';

            const res = await request('list_backups&db=' + dbName);
            let items = res.data || [];
            
            if (keyword) {
                items = items.filter(i => i.filename.toLowerCase().includes(keyword.toLowerCase()) || (i.note && i.note.toLowerCase().includes(keyword.toLowerCase())));
            }

            const total = items.length;
            const totalPages = Math.ceil(total / pageSize);
            const start = (page - 1) * pageSize;
            const pageData = items.slice(start, start + pageSize);

            let html = `
                <div class="modal-action-bar">
                    <button class="btn btn-green" onclick="backupNow('${dbName}')">备 份</button>
                    <div style="flex-grow:1"></div>
                    <input type="text" class="modal-search" placeholder="搜索备份或备注..." value="${keyword}" 
                        onkeyup="if(event.keyCode==13) showBackupManager('${dbName}', 1, this.value, ${pageSize})">
                    <div style="color:var(--text-dim); font-size:12px;">自动存储路径: G:/xampp/mysql/backups</div>
                </div>
                <div style="background:#212529; border:1px solid var(--border); border-radius:4px; margin:0 15px;">
                    <table class="modal-table">
                        <thead>
                            <tr>
                                <th width="30"><input type="checkbox"></th>
                                <th>文件名</th>
                                <th>类型</th>
                                <th>文件大小</th>
                                <th>备份时间</th>
                                <th>备注</th>
                                <th style="text-align:right">操作</th>
                            </tr>
                        </thead>
                        <tbody>`;
            if(pageData.length === 0) {
                html += `<tr><td colspan="7" style="text-align:center;padding:20px;color:var(--text-dim)">暂无备份记录</td></tr>`;
            } else {
                pageData.forEach(item => {
                    html += `
                    <tr>
                        <td><input type="checkbox"></td>
                        <td style="color:var(--link); max-width:200px; overflow:hidden; text-overflow:ellipsis;" title="/backups/${item.filename}">/backups/${item.filename}</td>
                        <td>local disk</td>
                        <td>${item.size}</td>
                        <td>${item.time}</td>
                        <td class="notes" onclick="inlineEdit(this, 'backup', '${item.filename}')">
                            ${item.note === '-' || item.note === '' || !item.note ? '<span style="color:#4e545d">编辑笔记</span>' : item.note}
                        </td>
                        <td style="text-align:right">
                            <div class="link-group" style="justify-content:flex-end">
                                <span class="link-btn" onclick="importBackup('${dbName}', '${item.filename}')">恢复</span>
                                <span class="link-btn" onclick="window.open('api.php?action=download_backup&file=${item.filename}')">下载</span>
                                <span class="link-btn danger" onclick="deleteBackup('${item.filename}', '${dbName}')">删除</span>
                            </div>
                        </td>
                    </tr>`;
                });
            }
            html += `</tbody></table>
                    <div style="padding:10px; display:flex; justify-content:space-between; align-items:center;">
                        <div style="color:var(--text-dim); font-size:11px;">共 ${total} 条数据 ${keyword ? '(已过滤)' : ''}</div>
                        ${renderModalPagination(totalPages, page, `showBackupManager('${dbName}', %p%, '${keyword}', ${pageSize})`, pageSize, `showBackupManager('${dbName}', 1, '${keyword}', %s%)`)}
                    </div>
                </div>`;
            document.getElementById('modal-content').innerHTML = html;
            document.getElementById('modal-confirm-btn').style.display = 'none';
        }

        async function editBackupNote(file, db, old) {
            const note = prompt('修改备份备注:', old === '-' ? '' : old);
            if(note !== null) {
                await request('set_backup_note', 'POST', { file, note });
                showBackupManager(db);
            }
        }

        async function showImportManager(dbName, page = 1, keyword = '', pageSize = 10) {
            const overlay = document.getElementById('modal-overlay');
            const modal = overlay.querySelector('.modal');
            modal.style.width = '900px'; 
            document.getElementById('modal-title').innerText = `从文件导入数据库 [${dbName}]`;
            document.getElementById('modal-content').innerHTML = `正在加载...`;
            overlay.style.display = 'flex';

            const res = await request('list_backups'); 
            let items = res.data || [];

            if (keyword) {
                items = items.filter(i => i.filename.toLowerCase().includes(keyword.toLowerCase()) || (i.note && i.note.toLowerCase().includes(keyword.toLowerCase())));
            }

            const total = items.length;
            const totalPages = Math.ceil(total / pageSize);
            const start = (page - 1) * pageSize;
            const pageData = items.slice(start, start + pageSize);

            let html = `
                <div class="modal-action-bar" style="justify-content:space-between">
                    <div style="display:flex; gap:10px;">
                        <button class="btn btn-outline" onclick="triggerUpload()">从本地上传</button>
                        <button class="btn btn-outline" onclick="showImportManager('${dbName}')">刷新列表</button>
                    </div>
                    <div style="display:flex; gap:10px;">
                        <input type="text" class="modal-search" placeholder="搜索备份文件名..." value="${keyword}" 
                            onkeyup="if(event.keyCode==13) showImportManager('${dbName}', 1, this.value, ${pageSize})">
                    </div>
                </div>
                <div style="background:#212529; border:1px solid var(--border); border-radius:4px; margin:0 15px;">
                    <table class="modal-table">
                        <thead>
                            <tr>
                                <th>文件名</th>
                                <th>修改时间</th>
                                <th>大小</th>
                                <th>备注</th>
                                <th style="text-align:right">操作</th>
                            </tr>
                        </thead>
                        <tbody>`;
            if(pageData.length === 0) {
                html += `<tr><td colspan="5" style="text-align:center;padding:20px;color:var(--text-dim)">暂无记录</td></tr>`;
            } else {
                pageData.forEach(item => {
                    html += `
                    <tr>
                        <td style="color:var(--text);">${item.filename}</td>
                        <td>${item.time}</td>
                        <td>${item.size}</td>
                        <td class="notes" style="font-size:11px;" onclick="inlineEdit(this, 'backup', '${item.filename}')">
                            ${item.note === '-' || item.note === '' || !item.note ? '<span style="color:#4e545d">编辑</span>' : item.note}
                        </td>
                        <td style="text-align:right">
                            <div class="link-group" style="justify-content:flex-end">
                                <span class="link-btn" onclick="importBackup('${dbName}', '${item.filename}')">导入</span>
                                <span class="link-btn danger" onclick="deleteBackup('${item.filename}', 'all', '${dbName}')">删除</span>
                            </div>
                        </td>
                    </tr>`;
                });
            }
            html += `</tbody></table>
                    <div style="padding:10px; display:flex; justify-content:space-between; align-items:center;">
                        <div style="color:var(--text-dim); font-size:11px;">共 ${total} 条数据 ${keyword ? '(已过滤)' : ''}</div>
                        <div class="modal-pagination">
                            ${renderModalPagination(totalPages, page, `showImportManager('${dbName}', %p%, '${keyword}', ${pageSize})`, pageSize, `showImportManager('${dbName}', 1, '${keyword}', %s%)`)}
                        </div>
                    </div>
                </div>
                <div style="padding:15px; font-size:12px; color:var(--text-dim); line-height:1.8;">
                    <p>• 只有支持 sql, zip, (tar.gz|gz|tgz)</p>
                    <p>• zip, tar.gz 存档的结构：test.sql必须包含在test.zip或test.tar.gz中</p>
                    <p>• 如果文件超大，您还可以使用SFTP工具将数据库文件上传到 G:/xampp/mysql/backups</p>
                </div>
                <input type="file" id="upload-input" style="display:none" onchange="handleFileSelected('${dbName}')">
            `;
            document.getElementById('modal-content').innerHTML = html;
            document.getElementById('modal-confirm-btn').style.display = 'none';
        }

        function triggerUpload() {
            document.getElementById('upload-input').click();
        }

        async function handleFileSelected(dbName) {
            const input = document.getElementById('upload-input');
            const file = input.files[0];
            if(!file) return;
            
            const formData = new FormData();
            formData.append('file', file);
            
            const resp = await fetch(API + '?action=upload_backup', { method: 'POST', body: formData });
            const res = await resp.json();
            if(res.code === 200) showImportManager(dbName);
            else alert(res.msg);
        }

        async function backupNow(name) {
            if(!checkEngine()) return;
            const res = await request('backup&name=' + name);
            if(res.code === 200) {
                if (res.log) {
                    document.getElementById('modal-title').innerText = '备份详情报告';
                    document.getElementById('modal-content').innerHTML = res.log;
                    document.getElementById('modal-confirm-btn').onclick = () => {
                        document.getElementById('modal-overlay').style.display = 'none';
                        showBackupManager(name);
                    };
                    document.getElementById('modal-overlay').style.display = 'flex';
                } else {
                    showBackupManager(name);
                }
            }
            loadList();
        }

        async function importBackup(db, file) {
            if(!checkEngine()) return;
            if(!confirm('确定要导入此备份吗？当前数据将被覆盖！')) return;
            const res = await request('import_backup', 'POST', { db, file });
            if (res.log) {
                showImportLog(res.log);
            } else {
                alert(res.msg);
            }
        }

        function showImportLog(logText) {
            const overlay = document.getElementById('modal-overlay');
            const modal = overlay.querySelector('.modal');
            modal.style.width = '700px'; 
            document.getElementById('modal-title').innerText = '显示日志';
            document.getElementById('modal-content').innerHTML = `
                <div style="margin-bottom:15px">
                    <button class="btn" onclick="closeModal()">刷新</button>
                </div>
                <div class="log-console">${logText}</div>
            `;
            document.getElementById('modal-confirm-btn').style.display = 'none';
            overlay.style.display = 'flex';
        }

        async function showLogsModal() {
            const overlay = document.getElementById('modal-overlay');
            const modal = overlay.querySelector('.modal');
            modal.style.width = '700px'; 
            document.getElementById('modal-title').innerText = '面板操作日志';
            document.getElementById('modal-content').innerHTML = `
                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:15px; padding:0 5px;">
                    <div style="color:var(--text-dim); font-size:12px;">记录最近 500 条操作记录</div>
                    <button class="btn btn-outline danger" style="padding:4px 12px; font-size:12px;" onclick="clearLogs()">清空日志</button>
                </div>
                <div id="logs-list-container" style="max-height:450px; overflow-y:auto; padding-right:10px;">正在加载...</div>
            `;
            overlay.style.display = 'flex';

            const res = await request('get_logs');
            const container = document.getElementById('logs-list-container');
            let html = '';
            if (!res.data || res.data.length === 0) {
                html += '<p style="text-align:center; padding:20px; color:var(--text-dim);">暂无日志记录</p>';
            } else {
                res.data.forEach(item => {
                    html += `
                    <div class="log-item">
                        <span class="log-time">${item.time}</span>
                        <span class="log-action">[${item.action}]</span>
                        <span style="color:#fff">${item.target}</span>
                        <div style="color:var(--text-dim); font-size:11px; margin-top:3px">${item.msg}</div>
                    </div>`;
                });
            }
            container.innerHTML = html;
            document.getElementById('modal-confirm-btn').style.display = 'none';
        }

        async function clearLogs() {
            if(!confirm('确定要清空所有面板操作日志吗？此操作不可撤销。')) return;
            const res = await request('clear_logs');
            if(res.code === 200) showLogsModal();
        }

        async function deleteBackup(file, mode, dbName) {
            if(!confirm('确定要删除此备份吗？')) return;
            const res = await request('delete_backup', 'POST', { file });
            if(res.code===200) {
                if(mode === 'all') showImportManager(dbName); else showBackupManager(mode);
                loadList();
            }
        }

        async function deleteDB(name) {
            if(!confirm(`确定要物理删除数据库 [${name}] 吗？`)) return;
            const res = await request('delete_db', 'POST', { name });
            if(res.code===200) loadList();
        }

        async function showRootPassModal() {
            if(!checkEngine()) return;
            const overlay = document.getElementById('modal-overlay');
            const [res, env] = await Promise.all([request('get_root_pass'), request('check_env_support')]);
            
            const envStatus = env.exec && env.mysql 
                ? '<span style="color:#2ecc71">● 系统层支持已就绪</span>' 
                : `<span style="color:#e74c3c">● 环境暂时受限 (${!env.exec ? 'exec函数禁用' : 'mysql.exe未找到'})</span>`;

            document.getElementById('modal-title').innerText = '修改 MySQL Root 密码';
            document.getElementById('modal-content').innerHTML = `
                <div style="margin-bottom:15px; font-size:12px; padding:8px; background:rgba(255,255,255,0.03); border-radius:4px;">
                    环境状态: ${envStatus}
                </div>
                <div class="form-item">
                    <label>MySQL Root 新密码</label>
                    <input type="text" id="root-pass-val" value="${res.pass}">
                </div>
                <p style="font-size:12px; color:var(--text-dim); margin-bottom:10px;">* 系统将尝试通过 CLI 执行强制改密，并同步更新“面板密码本”。</p>
                <div id="root-exec-log" style="display:none; margin-top:15px;">
                    <label style="font-size:12px; color:var(--accent)">执行过程：</label>
                    <div class="log-console" style="height:150px; margin-top:5px; font-size:11px; padding:10px;">正在连接...</div>
                </div>
            `;
            document.getElementById('modal-confirm-btn').onclick = async () => {
                const pass = document.getElementById('root-pass-val').value;
                const logBox = document.getElementById('root-exec-log');
                logBox.style.display = 'block';
                const console = logBox.querySelector('.log-console');
                console.innerText = '> 正在调用系统层改密接口...\n';
                
                const setRes = await request('set_root_pass', 'POST', { pass });
                if(setRes.code === 200) { 
                    console.innerText = setRes.logs || '执行完毕';
                    if(setRes.msg.includes('成功')) setTimeout(() => { alert(setRes.msg); closeModal(); }, 1200); 
                } else {
                    alert('接口请求失败');
                }
            };
            overlay.style.display = 'flex';
        }

        async function showPanelSettingsModal() {
            const overlay = document.getElementById('modal-overlay');
            const res = await request('get_panel_settings');
            const data = res.data;
            document.getElementById('modal-title').innerText = '面板综合设置';
            document.getElementById('modal-content').innerHTML = `
                <div class="form-item">
                    <label>面板登录密码</label>
                    <input type="text" id="set-panel-pass" value="${data.panel_password}">
                </div>
                <div class="form-item" style="margin-top:15px">
                    <label>数据库访问用户 (Config)</label>
                    <input type="text" id="set-db-user" value="${data.db_user}">
                </div>
                <div class="form-item">
                    <label>数据库访问密码 (Config)</label>
                    <input type="text" id="set-db-pass" value="${data.db_pass}">
                </div>
                <p style="font-size:11px; color:var(--text-dim)">* 数据库账号用于面板管理，修改后需确保数据库权限正确。</p>
            `;
            document.getElementById('modal-confirm-btn').onclick = async () => {
                const pp = document.getElementById('set-panel-pass').value;
                const du = document.getElementById('set-db-user').value;
                const dp = document.getElementById('set-db-pass').value;
                const saveRes = await request('set_panel_settings', 'POST', { panel_pass: pp, db_user: du, db_pass: dp });
                if(saveRes.code === 200) { alert('设置已更新'); closeModal(); location.reload(); }
            };
            overlay.style.display = 'flex';
        }

        async function changePassModal(user) {
            const overlay = document.getElementById('modal-overlay');
            document.getElementById('modal-title').innerText = `修改 [${user}] 的密码`;
            document.getElementById('modal-content').innerHTML = `
                <div class="form-item">
                    <label>用户名</label>
                    <input type="text" value="${user}" readonly style="opacity:0.6">
                </div>
                <div class="form-item">
                    <label>新密码</label>
                    <input type="text" id="change-pass-val" value="${Math.random().toString(36).slice(-10)}">
                </div>
            `;
            document.getElementById('modal-confirm-btn').onclick = async () => {
                const res = await request('change_pass', 'POST', { user, pass: document.getElementById('change-pass-val').value });
                if(res.code===200) { alert('修改成功'); closeModal(); loadList(); }
            };
            overlay.style.display = 'flex';
        }

        function closeModal() {
            document.getElementById('modal-overlay').style.display = 'none';
            document.getElementById('modal-confirm-btn').style.display = 'inline-flex';
            const modal = document.querySelector('.modal');
            if(modal) modal.style.width = '450px'; 
        }

        window.onload = () => {
             request('list_db').then(res => {
                 if(res) {
                     document.getElementById('login-overlay').style.display = 'none';
                     init();
                 }
             });
        };
    </script>
</body>
</html>
