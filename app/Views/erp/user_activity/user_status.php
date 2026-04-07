<!DOCTYPE html>
<html>
<head>
    <title>Siapa yang Online</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .online-list {
            background: #fff;
            border-radius: 8px;
            padding: 20px;
            max-width: 320px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.12);
        }
        
        .user-card {
            display: flex;
            align-items: center;
            padding: 12px;
            border-radius: 4px;
            transition: background 0.2s;
            margin-bottom: 10px;
        }
        
        .user-card:hover {
            background: #f8f9fa;
        }
        
        .avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            margin-right: 12px;
            position: relative;
        }
        
        .status-dot {
            width: 12px;
            height: 12px;
            border-radius: 50%;
            border: 2px solid white;
            position: absolute;
            bottom: 0;
            right: 0;
        }
        
        .online { background: #34a853; }
        .away   { background: #fbbc05; }
        .offline{ background: #5f6368; }
        
        .user-info {
            flex-grow: 1;
        }
        
        .username {
            font-weight: 500;
            color: #202124;
            margin-bottom: 2px;
        }
        
        .status-text {
            font-size: 0.875rem;
            color: #5f6368;
        }
    </style>
</head>
<body>
    <div class="container mt-5">
        <div class="online-list">
            <h6 class="mb-3" style="color: #5f6368; font-weight: 500;">SEDANG ONLINE</h6>
            
            <?php if(isset($users) && !empty($users)): ?>
                <?php foreach ($users as $user): ?>
                    <div class="user-card">
                        <div class="avatar">
                            <img src="/uploads/profile/<?= $user['profile_photo'] ? $user['profile_photo'] : 'default.png' ?>" 
                                 class="avatar-img" 
                                 alt="<?= $user['username'] ?>"
                                 style="width: 100%; height: 100%; object-fit: cover;">
                            <div class="status-dot <?= $user['status'] ?>"></div>
                        </div>
                        <div class="user-info">
                            <div class="username"><?= $user['username'] ?></div>
                            <div class="status-text">
                                <?php 
                                    if ($user['status'] === 'online') {
                                        echo 'Sedang online';
                                    } elseif ($user['status'] === 'away') {
                                        echo 'Tidak aktif';
                                    } else {
                                        echo 'Offline';
                                    }
                                ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p>Tidak ada data user.</p>
            <?php endif; ?>
        </div>
    </div>

    <script>
        // Fungsi untuk melakukan refresh data online users via API
        function refreshOnlineList() {
            fetch('<?= site_url('user-status/api') ?>')
                .then(response => response.json())
                .then(data => {
                    const container = document.querySelector('.online-list');
                    let html = `<h6 class="mb-3" style="color: #5f6368; font-weight: 500;">SEDANG ONLINE</h6>`;
                    
                    data.forEach(user => {
                        html += `
                            <div class="user-card">
                                <div class="avatar">
                                    <img src="/uploads/profile/${user.profile_photo ? user.profile_photo : 'default.png'}" 
                                         class="avatar-img" 
                                         alt="${user.username}"
                                         style="width: 100%; height: 100%; object-fit: cover;">
                                    <div class="status-dot ${user.status}"></div>
                                </div>
                                <div class="user-info">
                                    <div class="username">${user.username}</div>
                                    <div class="status-text">
                                        ${user.status === 'online' ? 'Sedang online' : 
                                          user.status === 'away' ? 'Tidak aktif' : 'Offline'}
                                    </div>
                                </div>
                            </div>
                        `;
                    });
                    
                    container.innerHTML = html;
                })
                .catch(err => console.error('Error fetching data:', err));
        }

        // Refresh data setiap 30 detik
        setInterval(refreshOnlineList, 30000);
    </script>
</body>
</html>
