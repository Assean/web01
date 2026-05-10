/**
 * FunTech 社群網站 - 個人頁面 JavaScript
 * 處理頭像上傳、簡介編輯、文章發表、好友互動等功能
 */

/* =============================================
   頭像上傳
   ============================================= */

/**
 * 觸發頭像上傳
 * 使用者點擊頭像時由 PHP 內嵌的 onclick 呼叫此函式
 */
function uploadAvatar(input) {
    const file = input.files[0];
    if (!file) return;

    const formData = new FormData();
    formData.append('avatar', file);

    fetch('api.php?action=upload_avatar', {
        method: 'POST',
        body: formData
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            // 即時更新頁面上的頭像圖片
            document.getElementById('profileAvatar').src = data.avatar + '?t=' + Date.now();
        } else {
            alert('頭像上傳失敗');
        }
    })
    .catch(() => {
        alert('頭像上傳失敗');
    });
}

/* =============================================
   簡介編輯
   ============================================= */

/**
 * 切換簡介為可編輯狀態
 */
function editBio() {
    const bioEl    = document.getElementById('profileBio');
    const bioInput = document.getElementById('bioInput');
    if (!bioEl || !bioInput) return;

    // 將目前簡介文字填入 textarea
    const currentText = bioEl.textContent.trim();
    bioInput.value = (currentText === '尚未填寫自我介紹') ? '' : currentText;

    // 隱藏段落，顯示輸入框
    bioEl.classList.add('d-none');
    bioInput.classList.remove('d-none');
    bioInput.focus();
}

/**
 * 儲存簡介（按 Enter 時觸發，由 PHP 模板的 onkeypress 呼叫）
 */
function saveBio() {
    const bioEl    = document.getElementById('profileBio');
    const bioInput = document.getElementById('bioInput');
    if (!bioEl || !bioInput) return;

    const newBio = bioInput.value.trim();
    const formData = new FormData();
    formData.append('bio', newBio);

    fetch('api.php?action=update_bio', {
        method: 'POST',
        body: formData
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            // 即時更新簡介顯示文字
            bioEl.textContent = newBio || '尚未填寫自我介紹';
            bioEl.classList.remove('d-none');
            bioInput.classList.add('d-none');
        } else {
            alert('簡介更新失敗');
        }
    })
    .catch(() => {
        alert('簡介更新失敗');
    });
}

/**
 * 點擊頁面其他區域時取消編輯（失焦儲存）
 */
document.addEventListener('click', function(e) {
    const bioInput = document.getElementById('bioInput');
    const bioEl    = document.getElementById('profileBio');

    if (bioInput && !bioInput.classList.contains('d-none')) {
        if (!bioInput.contains(e.target) && e.target !== bioEl) {
            saveBio();
        }
    }
});

/* =============================================
   文章發表
   ============================================= */

/**
 * 顯示發表文章表單區塊
 */
function showNewPostForm() {
    const section = document.getElementById('newPostSection');
    if (section) {
        section.style.display = 'block';
        section.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
}

/**
 * 隱藏發表文章表單
 */
function hideNewPostForm() {
    const section = document.getElementById('newPostSection');
    if (section) {
        section.style.display = 'none';
        document.getElementById('articleForm').reset();
    }
}

/**
 * 送出新文章
 * @param {Event} e - form submit 事件
 */
function submitArticle(e) {
    e.preventDefault();

    const title   = document.querySelector('.article-title-input').value.trim();
    const content = document.querySelector('.article-content-input').value.trim();

    if (!title || !content) {
        alert('標題和內容不能為空');
        return;
    }

    const formData = new FormData();
    formData.append('title',   title);
    formData.append('content', content);

    fetch('api.php?action=create_article', {
        method: 'POST',
        body: formData
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            // 依規格：alert 顯示「發表成功」後導向新文章頁
            alert('發表成功');
            window.location.href = 'article.php?id=' + data.article_id;
        } else {
            alert(data.message || '發表失敗，請稍後再試');
        }
    })
    .catch(() => {
        alert('發表失敗，請稍後再試');
    });
}

/* =============================================
   好友操作（在別人的個人頁使用）
   ============================================= */

/**
 * 送出好友邀請
 * @param {number} targetId - 目標使用者 ID
 */
function sendFriendRequest(targetId) {
    postFriendAction('send', { target_id: targetId })
        .then(data => {
            if (data.success) {
                location.reload();
            } else {
                alert(data.message || '操作失敗');
            }
        });
}

/**
 * 接受好友邀請（從個人頁面的好友互動區）
 * @param {number} requesterId - 申請者 ID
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
 * 拒絕好友邀請（從個人頁面的好友互動區）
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
 * 取消已送出的好友申請（從個人頁面）
 * @param {number} targetId - 目標使用者 ID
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

/**
 * 移除好友
 * @param {number} targetId - 好友 ID
 */
function removeFriend(targetId) {
    if (!confirm('確定要移除這位好友嗎？')) return;

    postFriendAction('remove', { target_id: targetId })
        .then(data => {
            if (data.success) {
                location.reload();
            } else {
                alert(data.message || '操作失敗');
            }
        });
}

/**
 * 通用好友 API POST 請求
 * @param {string} action  - API 動作
 * @param {object} payload - POST 資料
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
