/**
 * FunTech 社群網站 - 好友頁面 JavaScript
 * 處理使用者搜尋、接受/拒絕/取消好友申請等功能
 */

/* =============================================
   使用者搜尋
   ============================================= */

/**
 * 送出搜尋請求，並將結果渲染至搜尋結果容器
 * @param {Event} e - form submit 事件
 */
function searchUsers(e) {
    e.preventDefault();

    const keyword   = document.querySelector('.search-input').value.trim();
    const container = document.getElementById('searchResults');

    if (!keyword) return;

    // 顯示載入中
    container.innerHTML = '<p class="text-muted small">搜尋中...</p>';

    fetch('friend_api.php?action=search&keyword=' + encodeURIComponent(keyword))
        .then(res => res.json())
        .then(data => {
            if (!data.success) {
                container.innerHTML = '<p class="text-danger small">' + (data.message || '搜尋失敗') + '</p>';
                return;
            }

            if (data.users.length === 0) {
                container.innerHTML = '<p class="text-muted small">找不到符合的使用者</p>';
                return;
            }

            // 渲染搜尋結果
            let html = '';
            data.users.forEach(user => {
                const avatarSrc = user.avatar || 'images/default-avatar.png';

                // 依好友狀態產生不同的操作按鈕
                let actionBtn = '';
                if (user.friendStatus === 'accepted') {
                    actionBtn = '<span class="badge bg-success">✓ 已是好友</span>';
                } else if (user.friendStatus === 'pending') {
                    if (user.isSender) {
                        actionBtn = `<button class="btn btn-sm btn-secondary" disabled>已送出邀請</button>`;
                    } else {
                        actionBtn = `
                            <button class="btn btn-sm btn-primary me-1"
                                    onclick="acceptFromSearch(${user.id})">接受</button>
                            <button class="btn btn-sm btn-outline-danger"
                                    onclick="rejectFromSearch(${user.id})">拒絕</button>`;
                    }
                } else {
                    actionBtn = `
                        <button class="btn btn-sm btn-outline-primary"
                                onclick="sendFriendRequest(${user.id}, this)">
                            加為好友
                        </button>`;
                }

                html += `
                    <div class="search-result-item" id="search-user-${user.id}">
                        <div class="d-flex align-items-center gap-2">
                            <img src="${escHtml(avatarSrc)}" alt="Avatar"
                                 class="rounded-circle"
                                 style="width:40px;height:40px;object-fit:cover;"
                                 onerror="this.src='images/default-avatar.png'">
                            <div>
                                <div class="result-username">${escHtml(user.username)}</div>
                            </div>
                        </div>
                        <div class="d-flex align-items-center gap-2">
                            <!-- 個人頁連結 -->
                            <a href="profile.php?id=${user.id}"
                               class="view-profile-link btn btn-sm btn-outline-secondary">
                                查看個人頁
                            </a>
                            <!-- 好友操作按鈕 -->
                            <div class="friend-action" id="action-${user.id}">
                                ${actionBtn}
                            </div>
                        </div>
                    </div>`;
            });

            container.innerHTML = html;
        })
        .catch(() => {
            container.innerHTML = '<p class="text-danger small">搜尋失敗，請稍後再試</p>';
        });
}

/* =============================================
   搜尋結果中的好友操作（不重整頁面，只更新按鈕狀態）
   ============================================= */

/**
 * 從搜尋結果中送出好友邀請
 * @param {number} targetId  - 目標使用者 ID
 * @param {Element} btn      - 觸發按鈕（用於更新狀態）
 */
function sendFriendRequest(targetId, btn) {
    postFriendAction('send', { target_id: targetId })
        .then(data => {
            if (data.success) {
                // 更新按鈕為「已送出邀請」
                const actionDiv = document.getElementById('action-' + targetId);
                if (actionDiv) {
                    actionDiv.innerHTML = '<button class="btn btn-sm btn-secondary" disabled>已送出邀請</button>';
                }
            } else {
                alert(data.message || '操作失敗');
            }
        });
}

/**
 * 從搜尋結果接受好友邀請
 * @param {number} requesterId
 */
function acceptFromSearch(requesterId) {
    postFriendAction('accept', { user_id: requesterId })
        .then(data => {
            if (data.success) {
                const actionDiv = document.getElementById('action-' + requesterId);
                if (actionDiv) {
                    actionDiv.innerHTML = '<span class="badge bg-success">✓ 已是好友</span>';
                }
                // 同步更新好友列表區塊（重新整理頁面）
                location.reload();
            } else {
                alert(data.message || '操作失敗');
            }
        });
}

/**
 * 從搜尋結果拒絕好友邀請
 * @param {number} requesterId
 */
function rejectFromSearch(requesterId) {
    postFriendAction('reject', { user_id: requesterId })
        .then(data => {
            if (data.success) {
                const actionDiv = document.getElementById('action-' + requesterId);
                if (actionDiv) {
                    actionDiv.innerHTML = `
                        <button class="btn btn-sm btn-outline-primary"
                                onclick="sendFriendRequest(${requesterId}, this)">
                            加為好友
                        </button>`;
                }
                location.reload();
            } else {
                alert(data.message || '操作失敗');
            }
        });
}

/* =============================================
   好友列表頁的申請區操作（頁面上已載入的按鈕觸發）
   ============================================= */

/**
 * 接受好友邀請（好友頁面申請列表中使用）
 * @param {number} requesterId - 申請者 ID（PHP 傳入）
 */
function acceptFriendRequest(requesterId) {
    postFriendAction('accept', { user_id: requesterId })
        .then(data => {
            if (data.success) {
                location.reload();
            } else {
                alert(data.message || '操作失敗');
            }
        });
}

/**
 * 拒絕好友邀請（好友頁面申請列表中使用）
 * @param {number} requesterId - 申請者 ID
 */
function rejectFriendRequest(requesterId) {
    postFriendAction('reject', { user_id: requesterId })
        .then(data => {
            if (data.success) {
                location.reload();
            } else {
                alert(data.message || '操作失敗');
            }
        });
}

/**
 * 取消已送出的好友申請（好友頁面已送出列表中使用）
 * @param {number} targetId - 對方 ID
 */
function cancelFriendRequest(targetId) {
    postFriendAction('cancel', { target_id: targetId })
        .then(data => {
            if (data.success) {
                location.reload();
            } else {
                alert(data.message || '操作失敗');
            }
        });
}

/* =============================================
   共用工具函式
   ============================================= */

/**
 * 通用好友 API POST 請求
 * @param {string} action  - API 動作
 * @param {object} payload - 要送出的資料
 * @returns {Promise<object>}
 */
function postFriendAction(action, payload) {
    const formData = new FormData();
    Object.entries(payload).forEach(([k, v]) => formData.append(k, v));

    return fetch('friend_api.php?action=' + action, {
        method: 'POST',
        body: formData
    }).then(res => res.json());
}

/**
 * HTML 特殊字元跳脫（防止 XSS）
 * @param {string} str
 * @returns {string}
 */
function escHtml(str) {
    if (!str) return '';
    return str
        .replace(/&/g,  '&amp;')
        .replace(/</g,  '&lt;')
        .replace(/>/g,  '&gt;')
        .replace(/"/g,  '&quot;')
        .replace(/'/g,  '&#039;');
}
